
const page = document.getElementById(
    'delivery-details-page'
);

const deliveryId = Number(page.dataset.deliveryId);
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

const assignButton = document.getElementById(
    'assign-shipper'
);

const pickupButton = document.getElementById(
    'confirm-pickup'
);

const resultLink = document.getElementById(
    'delivery-result-link'
);

const shipperName = document.getElementById(
    'shipper-name'
);

const shipperPhone = document.getElementById(
    'shipper-phone'
);

let currentDelivery = null;
let isSaving = false;


function showMessage(message, success = true) {

    const element = document.getElementById(
        'page-message'
    );

    element.textContent = message;

    element.className = success
        ? 'message-success'
        : 'message-error';

}



function formatMoney(amount) {

    return Number(amount || 0).toLocaleString(
        'vi-VN'
    ) + ' ₫';

}



async function loadDeliveryDetails() {

    try {

        const response = await fetch(
            '/api/deliveries',
            {
                headers: {
                    'Accept': 'application/json'
                }
            }
        );

        if (!response.ok) {
            throw new Error(
                'Cannot load delivery details.'
            );
        }

        const data = await response.json();

        const deliveries = Array.isArray(data)
            ? data
            : data.data;

        if (!Array.isArray(deliveries)) {
            throw new Error('Invalid delivery data.');
        }

        currentDelivery = deliveries.find(
            delivery =>
                Number(delivery.id) === deliveryId
        );

        if (!currentDelivery ||
            !currentDelivery.order) {

            throw new Error('Delivery not found.');

        }

        renderDeliveryDetails();

    } catch (error) {

        currentDelivery = null;

        updateButtons();

        showMessage(error.message, false);

    }

}



function renderDeliveryDetails() {

    const delivery = currentDelivery;
    const order = delivery.order;

    const code =
        `#SB-${String(order.id).padStart(4, '0')}`;

    document.getElementById(
        'order-code'
    ).textContent = `Order ${code}`;

    document.getElementById(
        'order-meta'
    ).textContent =
        `Prepared at Hub ${order.hub_id}`;

    document.getElementById(
        'order-total'
    ).textContent =
        formatMoney(order.total_amount);

    document.getElementById(
        'payment-method'
    ).textContent =
        ['cash', 'cod', 'cash_on_delivery'].includes(
            String(order.payment_method || '').toLowerCase()
        )
            ? 'Cash on Delivery'
            : (order.payment_method || '—');

    document.getElementById(
        'customer-name'
    ).textContent =
        order.customer_name || '—';

    document.getElementById(
        'customer-phone'
    ).textContent =
        order.customer_phone || '—';

    document.getElementById(
        'delivery-address'
    ).textContent =
        order.delivery_address || '—';

    document.getElementById(
        'order-notes'
    ).textContent =
        order.notes || '—';

    // DELIVERY STATUS

    const labels = {
        waiting: 'Ready',
        assigned: 'Assigned',
        picked_up: 'Delivering',
        delivered: 'Delivered',
        failed: 'Failed'
    };

    [
        'delivery-status',
        'pickup-status'
    ].forEach(id => {

        const badge = document.getElementById(id);

        badge.className =
            `status-badge status-${delivery.status}`;

        badge.textContent =
            labels[delivery.status] ||
            delivery.status;

    });

    shipperName.value =
        delivery.shipper_name || '';

    shipperPhone.value =
        delivery.shipper_phone || '';

    const descriptions = {

        waiting:
            'Assign a shipper before pickup.',

        assigned:
            'The shipper can now confirm pickup.',

        picked_up:
            'The order is currently being delivered.',

        delivered:
            'This order has been delivered.',

        failed:
            'The delivery has failed.'

    };

    document.getElementById(
        'pickup-description'
    ).textContent =
        descriptions[delivery.status] || '';

    updateButtons();

}



function updateButtons() {

    const status = currentDelivery?.status;

    const orderReady =
        currentDelivery?.order?.status === 'ready';

    const canAssign =
        status === 'waiting' && orderReady;

    const canPickup =
        status === 'assigned' && orderReady;

    shipperName.disabled =
        isSaving || !canAssign;

    shipperPhone.disabled =
        isSaving || !canAssign;

    assignButton.disabled =
        isSaving || !canAssign;

    pickupButton.disabled =
        isSaving || !canPickup;

    resultLink.hidden =
        status !== 'picked_up';

    assignButton.textContent =
        currentDelivery?.shipper_name
            ? 'Shipper Assigned'
            : 'Assign Shipper';

    pickupButton.textContent =
        ['picked_up', 'delivered'].includes(status)
            ? 'Pickup Confirmed'
            : 'Confirm Pickup';

}



async function updateDeliveryStatus(payload) {

    const response = await fetch(
        `/api/deliveries/${deliveryId}/status`,
        {
            method: 'PATCH',

            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                ...(csrfToken ? { 'X-CSRF-TOKEN': csrfToken } : {})
            },

            body: JSON.stringify(payload)
        }
    );

    const data = await response.json();

    if (!response.ok) {

        throw new Error(
            data.message ||
            'Cannot update delivery.'
        );

    }

    return data;

}



async function assignShipper() {

    if (assignButton.disabled) {
        return;
    }

    const name = shipperName.value.trim();
    const phone = shipperPhone.value.trim();

    if (!name || !phone) {

        showMessage(
            'Please enter shipper name and phone.',
            false
        );

        return;

    }

    isSaving = true;

    updateButtons();

    try {

        await updateDeliveryStatus({
            status: 'assigned',
            shipper_name: name,
            shipper_phone: phone
        });

        showMessage(
            'Shipper assigned successfully.'
        );

        await loadDeliveryDetails();

    } catch (error) {

        showMessage(error.message, false);

    } finally {

        isSaving = false;

        updateButtons();

    }

}



async function confirmPickup() {

    if (pickupButton.disabled) {
        return;
    }

    isSaving = true;

    updateButtons();

    try {

        await updateDeliveryStatus({
            status: 'picked_up'
        });

        window.location.href = `/deliveries/${deliveryId}/result`;

    } catch (error) {

        showMessage(error.message, false);

    } finally {

        isSaving = false;

        updateButtons();

    }

}


assignButton.addEventListener(
    'click',
    assignShipper
);

pickupButton.addEventListener(
    'click',
    confirmPickup
);

// INITIAL LOAD

loadDeliveryDetails();
