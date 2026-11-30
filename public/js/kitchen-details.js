
const page = document.getElementById(
    'order-details-page'
);

const orderId = Number(page.dataset.orderId);
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

const startButton = document.getElementById(
    'start-preparation'
);

let currentOrder = null;

// DISPLAY MESSAGE

function showMessage(message, success = true) {

    const element = document.getElementById(
        'page-message'
    );

    element.textContent = message;

    element.className = success
        ? 'message-success'
        : 'message-error';
}

// LOAD ORDER DETAILS

async function loadOrderDetails() {

    try {

        const response = await fetch(
            '/api/kitchen/orders',
            {
                headers: {
                    'Accept': 'application/json'
                }
            }
        );

        if (!response.ok) {
            throw new Error('Cannot load order details.');
        }

        const data = await response.json();

        const orders = Array.isArray(data)
            ? data
            : data.data;

        if (!Array.isArray(orders)) {
            throw new Error('Invalid order data.');
        }

        currentOrder = orders.find(
            order => Number(order.id) === orderId
        );

        if (!currentOrder) {
            throw new Error('Order not found.');
        }

        renderOrderDetails(currentOrder);

    } catch (error) {

        startButton.disabled = true;

        showMessage(error.message, false);

    }
}

// DISPLAY ORDER INFORMATION

function renderOrderDetails(order) {

    const code =
        `#SB-${String(order.id).padStart(4, '0')}`;

    document.getElementById(
        'order-code'
    ).textContent = `Order ${code}`;

    document.getElementById(
        'order-meta'
    ).textContent = `Hub ${order.hub_id}`;

    document.getElementById(
        'customer-name'
    ).textContent = order.customer_name || '—';

    document.getElementById(
        'delivery-address'
    ).textContent = order.delivery_address || '—';

    document.getElementById(
        'payment-method'
    ).textContent =
        order.payment_method === 'cash'
            ? 'Cash on Delivery'
            : (order.payment_method || '—');

    const labels = {
        submitted: 'Submitted',
        accepted: 'Confirmed',
        preparing: 'Preparing',
        ready: 'Ready'
    };

    const statusLabel =
        labels[order.status] || order.status;

    [
        'order-status',
        'preparation-status'
    ].forEach(id => {

        const badge = document.getElementById(id);

        badge.textContent = statusLabel;

        badge.className =
            `status-badge status-${order.status}`;

    });

    // DISPLAY ORDER ITEMS

    const tbody = document.getElementById(
        'items-body'
    );

    tbody.replaceChildren();

    let totalItems = 0;

    (order.items || []).forEach(item => {

        const row = tbody.insertRow();

        const quantity = Number(
            item.quantity || 0
        );

        totalItems += quantity;

        [
            item.item_name || '—',
            quantity,
            item.notes || '—'
        ].forEach(value => {

            row.insertCell().textContent = value;

        });

    });

    document.getElementById(
        'total-items'
    ).textContent = `Total items: ${totalItems}`;

    // CONTROL START PREPARATION BUTTON

    startButton.disabled =
        order.status !== 'accepted';
    document.getElementById(
        'continue-preparation'
    ).hidden = order.status !== 'preparing';

    if (order.status === 'accepted') {

        startButton.textContent =
            'Start Preparation';

    } else if (order.status === 'preparing') {

        startButton.textContent =
            'Preparation Started';

    } else if (order.status === 'ready') {

        startButton.textContent =
            'Order is Ready';

    } else {

        startButton.textContent =
            'Preparation Unavailable';

    }
}

// UPDATE ORDER STATUS

async function startPreparation() {

    if (!currentOrder ||
        currentOrder.status !== 'accepted') {
        return;
    }

    startButton.disabled = true;

    try {

        const response = await fetch(
            `/api/kitchen/orders/${orderId}/status`,
            {
                method: 'PATCH',

                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    ...(csrfToken ? { 'X-CSRF-TOKEN': csrfToken } : {})
                },

                body: JSON.stringify({
                    status: 'preparing'
                })
            }
        );

        const data = await response.json();

        if (!response.ok) {

            throw new Error(
                data.message ||
                'Cannot start preparation.'
            );

        }

        window.location.href =
            `/kitchen/${orderId}/preparation`;

    } catch (error) {

        showMessage(error.message, false);

        await loadOrderDetails();

    }
}

startButton.addEventListener(
    'click',
    startPreparation
);

// INITIAL LOAD

loadOrderDetails();
