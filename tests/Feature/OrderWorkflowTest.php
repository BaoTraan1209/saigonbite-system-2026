<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\CustomerAddress;
use App\Models\Delivery;
use App\Models\Hub;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_review_preview_returns_server_calculated_totals_without_creating_order(): void
    {
        $this->signInAs('customer');
        [$hub, $brand, $item] = $this->createCatalog();

        $this->postJson('/api/orders/preview', [
            'hub_id' => $hub->id,
            'brand_id' => $brand->id,
            'customer_name' => 'Nguyen Van A',
            'customer_phone' => '0900000000',
            'delivery_address' => 'District 1',
            'payment_method' => 'COD',
            'items' => [['menu_item_id' => $item->id, 'quantity' => 2]],
        ])->assertOk()
            ->assertJsonPath('subtotal', '130000.00')
            ->assertJsonPath('delivery_fee', '15000.00')
            ->assertJsonPath('total_amount', '145000.00');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_order_is_priced_and_completed_through_kitchen_and_delivery(): void
    {
        $this->signInAs('customer');
        [$hub, $brand, $item] = $this->createCatalog();

        $response = $this->postJson('/api/orders', [
            'hub_id' => $hub->id,
            'brand_id' => $brand->id,
            'customer_name' => 'Nguyen Van A',
            'customer_phone' => '0900000000',
            'delivery_address' => 'District 1',
            'payment_method' => 'CASH_ON_DELIVERY',
            'idempotency_key' => '620c9a0e-a45f-4a03-9292-b2c9fc008f83',
            'items' => [
                ['menu_item_id' => $item->id, 'quantity' => 2],
            ],
        ])->assertCreated()
            ->assertJsonPath('status', 'submitted')
            ->assertJsonPath('payment_method', 'COD')
            ->assertJsonPath('subtotal', '130000.00')
            ->assertJsonPath('items.0.line_total', '130000.00');

        $orderId = $response->json('id');
        $this->assertDatabaseHas('orders', [
            'id' => $orderId,
            'payment_status' => 'unpaid',
            'total_amount' => 145000,
        ]);
        $this->assertDatabaseMissing('deliveries', ['order_id' => $orderId]);

        $this->signInAs('admin');
        foreach (['accepted', 'preparing', 'ready'] as $status) {
            $this->patchJson("/api/kitchen/orders/{$orderId}/status", [
                'status' => $status,
            ])->assertOk()->assertJsonPath('status', $status);
        }

        $deliveryId = Delivery::where('order_id', $orderId)->value('id');
        $this->assertNotNull($deliveryId);
        $this->patchJson("/api/deliveries/{$deliveryId}/status", [
            'status' => 'assigned',
            'shipper_name' => 'Tran Van B',
            'shipper_phone' => '0911111111',
        ])->assertOk()->assertJsonPath('status', 'assigned');
        $this->patchJson("/api/deliveries/{$deliveryId}/status", [
            'status' => 'picked_up',
        ])->assertOk()->assertJsonPath('order.status', 'delivering');
        $this->patchJson("/api/deliveries/{$deliveryId}/status", [
            'status' => 'delivered',
            'cash_collected' => 145000,
        ])->assertOk()->assertJsonPath('order.status', 'completed');
        $this->assertDatabaseHas('orders', ['id' => $orderId, 'payment_status' => 'paid']);
    }

    public function test_new_order_flows_from_kitchen_inbox_to_shipper_inbox(): void
    {
        $this->signInAs('customer');
        [$hub, $brand, $item] = $this->createCatalog();

        $order = $this->postJson('/api/orders', [
            'hub_id' => $hub->id,
            'brand_id' => $brand->id,
            'customer_name' => 'Nguyen Van A',
            'customer_phone' => '0900000000',
            'delivery_address' => 'District 1',
            'payment_method' => 'COD',
            'idempotency_key' => '620c9a0e-a45f-4a03-9292-b2c9fc008fa1',
            'items' => [['menu_item_id' => $item->id, 'quantity' => 1]],
        ])->assertCreated()->json();

        $this->signInAs('kitchen');
        $this->getJson('/api/kitchen/orders')
            ->assertOk()
            ->assertJsonFragment(['id' => $order['id'], 'status' => 'submitted']);

        foreach (['accepted', 'preparing', 'ready'] as $status) {
            $this->patchJson("/api/kitchen/orders/{$order['id']}/status", [
                'status' => $status,
            ])->assertOk()->assertJsonPath('status', $status);
        }

        $delivery = Delivery::where('order_id', $order['id'])->firstOrFail();
        $shipper = $this->signInAs('delivery');
        $this->getJson('/api/deliveries')
            ->assertOk()
            ->assertJsonFragment(['id' => $delivery->id, 'status' => 'waiting'])
            ->assertJsonMissingPath('0.order.customer_name');

        $this->patchJson("/api/deliveries/{$delivery->id}/status", [
            'status' => 'assigned',
            'shipper_name' => $shipper->name,
            'shipper_phone' => '0911111111',
        ])->assertOk()->assertJsonPath('shipper_user_id', $shipper->id);

        $this->patchJson("/api/deliveries/{$delivery->id}/status", [
            'status' => 'picked_up',
        ])->assertOk()->assertJsonPath('status', 'picked_up');
        $this->get("/deliveries/{$delivery->id}")
            ->assertOk()
            ->assertSee('Confirm Delivery Outcome')
            ->assertSee("/deliveries/{$delivery->id}/result");
        $this->get("/deliveries/{$delivery->id}/result")
            ->assertOk()
            ->assertSee('Confirm Successful Delivery')
            ->assertSee('Report Delivery Failure');

        $this->getJson('/api/deliveries')
            ->assertOk()
            ->assertJsonPath('0.order.id', $order['id'])
            ->assertJsonPath('0.order.customer_name', 'Nguyen Van A');
    }

    public function test_order_rejects_inactive_hubs_and_unavailable_items(): void
    {
        $this->signInAs('customer');
        [$hub, $brand, $item] = $this->createCatalog();
        $hub->update(['status' => 'suspended']);

        $payload = [
            'hub_id' => $hub->id,
            'brand_id' => $brand->id,
            'customer_name' => 'Nguyen Van A',
            'customer_phone' => '0900000000',
            'delivery_address' => 'District 1',
            'payment_method' => 'COD',
            'idempotency_key' => '620c9a0e-a45f-4a03-9292-b2c9fc008f84',
            'items' => [
                ['menu_item_id' => $item->id, 'quantity' => 1],
            ],
        ];
        $this->postJson('/api/orders', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('hub_id');
        $this->assertDatabaseCount('orders', 0);

        $hub->update(['status' => 'active']);
        $hub->menuItems()->updateExistingPivot($item->id, ['is_available' => false]);
        $this->postJson('/api/orders', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('items');
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_order_uses_server_prices_and_idempotency_key_and_only_allows_cod(): void
    {
        $this->signInAs('customer');
        [$hub, $brand, $item] = $this->createCatalog();
        $payload = [
            'hub_id' => $hub->id,
            'brand_id' => $brand->id,
            'customer_name' => 'Nguyen Van A',
            'customer_phone' => '0900000000',
            'delivery_address' => 'District 1',
            'payment_method' => 'COD',
            'idempotency_key' => '620c9a0e-a45f-4a03-9292-b2c9fc008f85',
            'subtotal' => 1,
            'total_amount' => 1,
            'items' => [['menu_item_id' => $item->id, 'quantity' => 1, 'unit_price' => 1]],
        ];

        $first = $this->postJson('/api/orders', $payload)->assertCreated();
        $second = $this->postJson('/api/orders', $payload)->assertCreated();
        $this->assertSame($first->json('id'), $second->json('id'));
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseHas('orders', ['id' => $first->json('id'), 'subtotal' => 65000, 'payment_status' => 'unpaid']);
        $item->update(['price' => 99000]);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $first->json('id'),
            'unit_price' => 65000,
            'line_total' => 65000,
        ]);

        $payload['idempotency_key'] = '620c9a0e-a45f-4a03-9292-b2c9fc008f86';
        $payload['payment_method'] = 'CARD';
        $this->postJson('/api/orders', $payload)->assertUnprocessable()->assertJsonValidationErrors('payment_method');
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_saved_address_is_owned_by_customer_and_order_keeps_address_snapshot(): void
    {
        $customer = $this->signInAs('customer');
        [$hub, $brand, $item] = $this->createCatalog();
        $address = $this->postJson('/api/customers/me/addresses', [
            'recipient_name' => 'Nguyen Van A',
            'phone' => '0900000000',
            'street' => '1 Nguyen Hue',
            'district' => 'District 1',
            'city' => 'Ho Chi Minh City',
            'is_default' => true,
        ])->assertCreated()->json();

        $order = $this->postJson('/api/orders', [
            'hub_id' => $hub->id,
            'brand_id' => $brand->id,
            'address_id' => $address['id'],
            'payment_method' => 'COD',
            'idempotency_key' => '620c9a0e-a45f-4a03-9292-b2c9fc008f87',
            'items' => [['menu_item_id' => $item->id, 'quantity' => 1]],
        ])->assertCreated()->assertJsonPath('customer_address_id', $address['id']);

        CustomerAddress::findOrFail($address['id'])->update(['street' => '99 Changed Street']);
        $this->assertDatabaseHas('orders', [
            'id' => $order->json('id'),
            'delivery_address' => '1 Nguyen Hue, District 1, Ho Chi Minh City',
        ]);

        $other = User::create([
            'name' => 'Other Customer', 'username' => 'other_address_owner',
            'email' => 'other-address-owner@example.test', 'password' => 'test-password', 'role' => 'customer',
        ]);
        $otherAddress = CustomerAddress::create([
            'user_id' => $other->id, 'recipient_name' => 'Other', 'phone' => '0900000001',
            'street' => 'Some street', 'district' => 'District 1', 'city' => 'Ho Chi Minh City',
        ]);
        $this->postJson('/api/orders', [
            'hub_id' => $hub->id, 'brand_id' => $brand->id, 'address_id' => $otherAddress->id,
            'payment_method' => 'COD', 'idempotency_key' => '620c9a0e-a45f-4a03-9292-b2c9fc008f88',
            'items' => [['menu_item_id' => $item->id, 'quantity' => 1]],
        ])->assertUnprocessable()->assertJsonValidationErrors('address_id');
    }

    public function test_menu_availability_is_independent_for_each_hub(): void
    {
        $this->signInAs('customer');
        [$hub, $brand, $item] = $this->createCatalog();
        $secondHub = Hub::create([
            'name' => 'Second Hub', 'address' => 'District 2', 'capacity' => 3, 'status' => 'active',
        ]);
        $secondHub->brands()->attach($brand);

        $this->getJson("/api/menu-items?hub_id={$hub->id}&brand_id={$brand->id}")
            ->assertOk()->assertJsonPath('0.is_available', true);
        $this->getJson("/api/menu-items?hub_id={$secondHub->id}&brand_id={$brand->id}")
            ->assertOk()->assertJsonCount(0);
        $this->postJson('/api/orders', [
            'hub_id' => $secondHub->id,
            'brand_id' => $brand->id,
            'customer_name' => 'Nguyen Van A',
            'customer_phone' => '0900000000',
            'delivery_address' => 'District 2',
            'payment_method' => 'COD',
            'idempotency_key' => '620c9a0e-a45f-4a03-9292-b2c9fc008f89',
            'items' => [['menu_item_id' => $item->id, 'quantity' => 1]],
        ])->assertUnprocessable()->assertJsonValidationErrors('items');
    }

    public function test_invalid_workflow_transitions_are_rejected(): void
    {
        $this->signInAs('admin');
        [$hub, $brand, $item] = $this->createCatalog();
        $order = Order::create([
            'hub_id' => $hub->id,
            'customer_name' => 'Nguyen Van A',
            'customer_phone' => '0900000000',
            'delivery_address' => 'District 1',
            'payment_method' => 'CARD',
            'payment_status' => 'unpaid',
            'subtotal' => 100,
            'delivery_fee' => 0,
            'discount_amount' => 0,
            'total_amount' => 100,
            'status' => 'submitted',
        ]);

        $this->patchJson("/api/kitchen/orders/{$order->id}/status", [
            'status' => 'ready',
        ])->assertUnprocessable()->assertJsonValidationErrors('status');
        $this->assertDatabaseMissing('deliveries', ['order_id' => $order->id]);
    }

    public function test_kitchen_staff_can_only_read_and_update_orders_at_their_hub(): void
    {
        $kitchen = $this->signInAs('kitchen');
        [$hub, $brand, $item] = $this->createCatalog();
        $otherHub = Hub::create([
            'name' => 'Other Kitchen Hub',
            'address' => 'District 2',
            'capacity' => 5,
            'status' => 'active',
        ]);
        $otherHub->brands()->attach($brand);
        $otherHub->menuItems()->attach($item, ['is_available' => true]);
        $this->getJson('/api/kitchen/orders')->assertOk()->assertJsonCount(0);
        $kitchen->update(['hub_id' => $hub->id]);

        $ownOrder = $this->createOrderForHub($hub, $brand);
        $otherOrder = $this->createOrderForHub($otherHub, $brand);

        $this->getJson('/api/kitchen/orders')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $ownOrder->id);
        $this->patchJson("/api/kitchen/orders/{$otherOrder->id}/status", ['status' => 'accepted'])
            ->assertNotFound();
        $this->patchJson("/api/kitchen/orders/{$ownOrder->id}/status", ['status' => 'accepted'])
            ->assertOk()
            ->assertJsonPath('status', 'accepted');
    }

    public function test_admin_can_assign_kitchen_account_to_order_hub(): void
    {
        $admin = $this->signInAs('admin');
        [$hub, $brand] = $this->createCatalog();
        $order = $this->createOrderForHub($hub, $brand);
        $kitchen = User::create([
            'name' => 'Unassigned Kitchen',
            'username' => 'unassigned_kitchen_workflow',
            'email' => 'unassigned-kitchen-workflow@example.test',
            'password' => 'test-password',
            'role' => 'kitchen',
        ]);

        $this->getJson('/api/kitchen/staff')
            ->assertOk()
            ->assertJsonPath('staff.0.hub_id', null);
        $this->patchJson("/api/kitchen/staff/{$kitchen->id}", ['hub_id' => $hub->id])
            ->assertOk()
            ->assertJsonPath('hub_id', $hub->id);

        $this->actingAs($kitchen);
        $this->getJson('/api/kitchen/orders')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $order->id);
    }

    public function test_delivery_staff_only_see_their_jobs_and_customer_details_after_assignment(): void
    {
        $shipper = $this->signInAs('delivery');
        [$hub, $brand] = $this->createCatalog();
        $availableOrder = $this->createOrderForHub($hub, $brand, 'ready');
        $availableDelivery = Delivery::create([
            'order_id' => $availableOrder->id,
            'status' => 'waiting',
        ]);

        $otherShipper = User::create([
            'name' => 'Other Shipper',
            'username' => 'other_shipper',
            'email' => 'other-shipper@example.test',
            'password' => 'test-password',
            'role' => 'delivery',
        ]);
        $otherOrder = $this->createOrderForHub($hub, $brand, 'delivering');
        $otherDelivery = Delivery::create([
            'order_id' => $otherOrder->id,
            'shipper_user_id' => $otherShipper->id,
            'status' => 'assigned',
        ]);

        $this->getJson('/api/deliveries')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonMissingPath('0.order.customer_name');
        $this->getJson("/api/deliveries/{$otherDelivery->id}")->assertNotFound();
        $this->patchJson("/api/deliveries/{$otherDelivery->id}/status", ['status' => 'picked_up'])
            ->assertNotFound();

        $this->patchJson("/api/deliveries/{$availableDelivery->id}/status", [
            'status' => 'assigned',
            'shipper_name' => $shipper->name,
            'shipper_phone' => '0900000000',
        ])->assertOk()
            ->assertJsonPath('shipper_user_id', $shipper->id)
            ->assertJsonPath('order.customer_name', 'Nguyen Van A');
    }

    public function test_hub_stops_accepting_orders_at_capacity_not_at_the_busy_threshold(): void
    {
        $this->signInAs('customer');
        [$hub, $brand, $item] = $this->createCatalog();
        $hub->update(['capacity' => 2, 'busy_threshold' => 1]);
        $this->createOrderForHub($hub, $brand);

        $this->getJson("/api/hubs/{$hub->id}")
            ->assertOk()
            ->assertJsonPath('workload_level', 'busy')
            ->assertJsonPath('accepting_orders', true);

        $this->postJson('/api/orders', [
            'hub_id' => $hub->id,
            'brand_id' => $brand->id,
            'customer_name' => 'Another Customer',
            'customer_phone' => '0900000001',
            'delivery_address' => 'District 1',
            'payment_method' => 'COD',
            'idempotency_key' => '620c9a0e-a45f-4a03-9292-b2c9fc008f90',
            'items' => [['menu_item_id' => $item->id, 'quantity' => 1]],
        ])->assertCreated();

        $this->postJson('/api/orders', [
            'hub_id' => $hub->id,
            'brand_id' => $brand->id,
            'customer_name' => 'Third Customer',
            'customer_phone' => '0900000002',
            'delivery_address' => 'District 1',
            'payment_method' => 'COD',
            'idempotency_key' => '620c9a0e-a45f-4a03-9292-b2c9fc008f91',
            'items' => [['menu_item_id' => $item->id, 'quantity' => 1]],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('hub_id');
    }

    public function test_failed_delivery_updates_order_and_prevents_deleting_ordered_items(): void
    {
        $this->signInAs('admin');
        [$hub, $brand, $item] = $this->createCatalog();
        $order = Order::create([
            'hub_id' => $hub->id,
            'customer_name' => 'Nguyen Van A',
            'customer_phone' => '0900000000',
            'delivery_address' => 'District 1',
            'payment_method' => 'COD',
            'payment_status' => 'unpaid',
            'subtotal' => 65000,
            'delivery_fee' => 0,
            'discount_amount' => 0,
            'total_amount' => 65000,
            'status' => 'ready',
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'menu_item_id' => $item->id,
            'item_name' => $item->name,
            'quantity' => 1,
            'unit_price' => 65000,
            'line_total' => 65000,
        ]);
        $this->deleteJson("/api/menu-items/{$item->id}")
            ->assertOk()->assertJsonPath('is_active', false);
        $this->assertDatabaseHas('menu_items', ['id' => $item->id, 'is_active' => false]);

        $delivery = Delivery::create([
            'order_id' => $order->id,
            'status' => 'waiting',
            'cod_amount' => 65000,
        ]);
        $this->patchJson("/api/deliveries/{$delivery->id}/status", [
            'status' => 'assigned',
        ])->assertOk();
        $this->patchJson("/api/deliveries/{$delivery->id}/status", [
            'status' => 'picked_up',
        ])->assertOk();
        $this->patchJson("/api/deliveries/{$delivery->id}/status", [
            'status' => 'failed',
        ])->assertUnprocessable()->assertJsonValidationErrors('failure_reason');
        $this->patchJson("/api/deliveries/{$delivery->id}/status", [
            'status' => 'failed',
            'failure_reason' => 'Customer unavailable',
        ])->assertOk()->assertJsonPath('order.status', 'delivery_failed');
    }

    public function test_hubs_catalog_and_date_filtered_reports_are_available(): void
    {
        $this->signInAs('admin');
        $brand = Brand::create(['name' => 'Saigon Bowl', 'status' => 'active']);
        $this->postJson('/api/hubs', [
            'name' => 'District 1 Hub',
            'address' => 'District 1',
            'capacity' => 5,
            'brand_ids' => [$brand->id],
        ])->assertCreated()
            ->assertJsonPath('status', 'draft')
            ->assertJsonPath('brands.0.id', $brand->id);

        $hub = Hub::firstOrFail();
        $this->patchJson("/api/hubs/{$hub->id}/status", [
            'status' => 'active',
        ])->assertOk()->assertJsonPath('status', 'active');
        $this->getJson('/api/hubs?available=1')->assertOk()->assertJsonPath('0.current_load', 0);

        $item = MenuItem::create([
            'brand_id' => $brand->id,
            'name' => 'Chicken Rice Bowl',
            'price' => 65000,
            'is_available' => true,
        ]);
        $hub->menuItems()->attach($item, ['is_available' => true]);
        $this->getJson("/api/brands?hub_id={$hub->id}")
            ->assertOk()->assertJsonPath('0.id', $brand->id);
        $this->getJson("/api/menu-items?hub_id={$hub->id}&brand_id={$brand->id}")
            ->assertOk()->assertJsonPath('0.id', $item->id);

        $order = Order::create([
            'hub_id' => $hub->id,
            'customer_name' => 'Nguyen Van A',
            'customer_phone' => '0900000000',
            'delivery_address' => 'District 1',
            'payment_method' => 'CARD',
            'payment_status' => 'unpaid',
            'subtotal' => 65000,
            'delivery_fee' => 0,
            'discount_amount' => 0,
            'total_amount' => 65000,
            'status' => 'completed',
        ]);
        Delivery::create([
            'order_id' => $order->id,
            'status' => 'delivered',
            'cod_amount' => 0,
            'delivered_at' => now(),
        ]);
        $order->forceFill(['created_at' => now()->subDays(2)])->save();
        $this->getJson('/api/reports/summary?from=2000-01-01&to=2999-12-31')
            ->assertOk()
            ->assertJsonPath('sales', 65000)
            ->assertJsonPath('delivery_performance.0.status', 'delivered');
        $today = now()->toDateString();
        $this->getJson("/api/reports/summary?from={$today}&to={$today}")
            ->assertOk()
            ->assertJsonPath('sales', 65000);
        $this->getJson('/api/reports/summary?from=2026-01-02&to=2026-01-01')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('to');
    }

    private function createCatalog(): array
    {
        $brand = Brand::create([
            'name' => 'Saigon Bowl',
            'status' => 'active',
        ]);
        $hub = Hub::create([
            'name' => 'District 1 Hub',
            'address' => 'District 1',
            'capacity' => 5,
            'status' => 'active',
        ]);
        $hub->brands()->attach($brand);
        $item = MenuItem::create([
            'brand_id' => $brand->id,
            'name' => 'Chicken Rice Bowl',
            'price' => 65000,
            'is_available' => true,
        ]);
        $hub->menuItems()->attach($item, ['is_available' => true]);

        return [$hub, $brand, $item];
    }

    private function createOrderForHub(Hub $hub, Brand $brand, string $status = 'submitted'): Order
    {
        return Order::create([
            'hub_id' => $hub->id,
            'brand_id' => $brand->id,
            'customer_name' => 'Nguyen Van A',
            'customer_phone' => '0900000000',
            'delivery_address' => 'District 1',
            'payment_method' => 'COD',
            'payment_status' => 'unpaid',
            'subtotal' => 65000,
            'delivery_fee' => 15000,
            'discount_amount' => 0,
            'total_amount' => 80000,
            'status' => $status,
        ]);
    }

    private function signInAs(string $role): User
    {
        static $sequence = 0;
        $sequence++;
        $user = User::create([
            'name' => ucfirst($role).' Test',
            'username' => $role.'_workflow_'.$sequence,
            'email' => $role.'_workflow_'.$sequence.'@example.test',
            'password' => 'test-password',
            'role' => $role,
        ]);
        $this->actingAs($user);
        return $user;
    }
}
