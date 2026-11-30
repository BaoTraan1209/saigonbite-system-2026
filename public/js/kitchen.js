
let orders = [];
let currentFilter = 'all';
let isLoadingOrders = false;
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

// GET ORDERS FROM API

async function loadKitchenOrders() {
    if (isLoadingOrders) return;
    isLoadingOrders = true;

    try {
        const response = await fetch(
            '/api/kitchen/orders',
            {
                cache: 'no-store',
                headers: {
                    'Accept': 'application/json'
                }
            }
        );

        if (!response.ok) {
            throw new Error('Cannot load kitchen orders.');
        }

        const data = await response.json();

        orders = Array.isArray(data)
            ? data
            : data.data;

        if (!Array.isArray(orders)) {
            throw new Error('Invalid order data.');
        }

        updateStatistics();
        renderOrders();

    } catch (error) {
        const tbody = document.getElementById(
            'order-table-body'
        );

        tbody.replaceChildren();

        const row = tbody.insertRow();
        const cell = row.insertCell();

        cell.colSpan = 6;
        cell.textContent = error.message;
    } finally {
        isLoadingOrders = false;
    }
}

// UPDATE STATISTICS

function updateStatistics() {
    document.getElementById(
        'count-submitted'
    ).textContent = orders.filter(
        order => order.status === 'submitted'
    ).length;

    document.getElementById(
        'count-confirmed'
    ).textContent = orders.filter(
        order => order.status === 'accepted'
    ).length;

    document.getElementById(
        'count-preparing'
    ).textContent = orders.filter(
        order => order.status === 'preparing'
    ).length;

    document.getElementById(
        'count-ready'
    ).textContent = orders.filter(
        order => order.status === 'ready'
    ).length;
}

// RENDER ORDER TABLE

function renderOrders() {
    const tbody = document.getElementById(
        'order-table-body'
    );

    const keyword = document.getElementById(
        'search-order'
    ).value.trim().toLowerCase();

    const filteredOrders = orders.filter(order => {
        const matchStatus =
            currentFilter === 'all' ||
            order.status === currentFilter;

        const orderCode =
            `SB-${String(order.id).padStart(4, '0')}`;

        const matchSearch =
            String(order.id).includes(keyword) ||
            orderCode.toLowerCase().includes(keyword);

        return matchStatus && matchSearch;
    });

    tbody.replaceChildren();

    if (filteredOrders.length === 0) {
        const row = tbody.insertRow();
        const cell = row.insertCell();

        cell.colSpan = 6;
        cell.textContent = 'No orders found.';
    }

    filteredOrders.forEach(order => {
        const row = tbody.insertRow();

        const orderCode =
            `#SB-${String(order.id).padStart(4, '0')}`;

        const totalItems = (order.items || []).reduce(
            (total, item) =>
                total + Number(item.quantity || 0),
            0
        );

        const orderTime = order.created_at
            ? new Date(order.created_at)
                .toLocaleString('en-GB')
            : '—';

        const values = [
            orderCode,
            `Hub ${order.hub_id}`,
            `${totalItems} items`,
            orderTime
        ];

        values.forEach(value => {
            row.insertCell().textContent = value;
        });

        const statusCell = row.insertCell();
        const badge = document.createElement('span');

        const statusLabels = {
            submitted: 'Submitted',
            accepted: 'Confirmed',
            preparing: 'Preparing',
            ready: 'Ready'
        };

        badge.className =
            `status-badge status-${order.status}`;

        badge.textContent =
            statusLabels[order.status] || order.status;

        statusCell.appendChild(badge);

        
        const actionCell = row.insertCell();

        if (order.status === 'submitted') {
            const acceptButton = document.createElement('button');
            acceptButton.type = 'button';
            acceptButton.textContent = 'Accept';
            acceptButton.className = 'kitchen-action-button';
            acceptButton.dataset.orderAction = 'accepted';
            acceptButton.dataset.orderId = order.id;
            actionCell.appendChild(acceptButton);

            const rejectButton = document.createElement('button');
            rejectButton.type = 'button';
            rejectButton.textContent = 'Reject';
            rejectButton.className = 'kitchen-action-button danger';
            rejectButton.dataset.orderAction = 'rejected';
            rejectButton.dataset.orderId = order.id;
            actionCell.appendChild(rejectButton);
        }

        const detailsLink = document.createElement('a');

        detailsLink.href = `/kitchen/${order.id}`;

        detailsLink.className = 'details-link';

        detailsLink.textContent = 'View Details →';

        actionCell.appendChild(detailsLink);

    });

    document.getElementById(
        'order-count'
    ).textContent =
        `Showing ${filteredOrders.length} orders`;
}

document.getElementById('order-table-body')
    .addEventListener('click', async event => {
        const button = event.target.closest('[data-order-action]');
        if (!button) return;

        button.disabled = true;
        try {
            const response = await fetch(
                `/api/kitchen/orders/${button.dataset.orderId}/status`,
                {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        ...(csrfToken ? { 'X-CSRF-TOKEN': csrfToken } : {})
                    },
                    body: JSON.stringify({ status: button.dataset.orderAction })
                }
            );
            const data = await response.json();
            if (!response.ok) {
                throw new Error(data.message || 'Cannot update order status.');
            }
            await loadKitchenOrders();
        } catch (error) {
            button.disabled = false;
            alert(error.message);
        }
    });


document.querySelectorAll('.filter-btn')
    .forEach(button => {

        button.addEventListener('click', () => {

            document.querySelectorAll('.filter-btn')
                .forEach(btn =>
                    btn.classList.remove('active')
                );

            button.classList.add('active');

            currentFilter = button.dataset.status;

            renderOrders();
        });
    });



document.getElementById('search-order')
    .addEventListener('input', renderOrders);



loadKitchenOrders();
window.setInterval(() => {
    if (!document.hidden) loadKitchenOrders();
}, 15000);
document.addEventListener('visibilitychange', () => {
    if (!document.hidden) loadKitchenOrders();
});
