
let deliveries = [];
let currentFilter = 'available';
let isLoadingDeliveries = false;



async function loadDeliveries() {
    if (isLoadingDeliveries) return;
    isLoadingDeliveries = true;

    try {

        const response = await fetch(
            '/api/deliveries',
            {
                cache: 'no-store',
                headers: {
                    'Accept': 'application/json'
                }
            }
        );

        if (!response.ok) {
            throw new Error('Cannot load deliveries.');
        }

        const data = await response.json();

        deliveries = Array.isArray(data)
            ? data
            : data.data;

        if (!Array.isArray(deliveries)) {
            throw new Error('Invalid delivery data.');
        }

        updateStatistics();

        renderDeliveries();

    } catch (error) {

        const tbody = document.getElementById(
            'delivery-table-body'
        );

        tbody.replaceChildren();

        const row = tbody.insertRow();
        const cell = row.insertCell();

        cell.colSpan = 6;
        cell.textContent = error.message;
    } finally {
        isLoadingDeliveries = false;
    }
}


function isAvailable(delivery) {

    return (
        ['waiting', 'assigned'].includes(
            delivery.status
        ) &&
        delivery.order?.status === 'ready'
    );

}


function updateStatistics() {

    const waiting = deliveries.filter(
        isAvailable
    ).length;

    const delivering = deliveries.filter(
        delivery => delivery.status === 'picked_up'
    ).length;

    document.getElementById(
        'count-waiting'
    ).textContent = waiting;

    document.getElementById(
        'count-delivering'
    ).textContent = delivering;

}


function renderDeliveries() {

    const tbody = document.getElementById(
        'delivery-table-body'
    );

    const keyword = document.getElementById(
        'search-delivery'
    ).value.trim().toLowerCase();

    const filteredDeliveries = deliveries.filter(
        delivery => {

            const order = delivery.order;

            if (!order) {
                return false;
            }

            let matchStatus;

            if (currentFilter === 'available') {

                matchStatus = isAvailable(delivery);

            } else if (currentFilter === 'all') {

                matchStatus = true;

            } else {

                matchStatus =
                    delivery.status === currentFilter;

            }

            const orderCode =
                `SB-${String(order.id).padStart(4, '0')}`;

            const matchSearch =
                String(order.id).includes(keyword) ||
                orderCode.toLowerCase().includes(keyword);

            return matchStatus && matchSearch;

        }
    );

    tbody.replaceChildren();

    if (filteredDeliveries.length === 0) {

        const row = tbody.insertRow();
        const cell = row.insertCell();

        cell.colSpan = 6;
        cell.textContent = 'No deliveries found.';

    }

    filteredDeliveries.forEach(delivery => {

        const order = delivery.order;

        const row = tbody.insertRow();

        const orderCode =
            `#SB-${String(order.id).padStart(4, '0')}`;

        const readyTime = delivery.created_at
            ? new Date(delivery.created_at)
                .toLocaleString('en-GB', {
                    timeZone: 'Asia/Ho_Chi_Minh'
                })
            : '—';

        const paymentMethod =
            ['cash', 'cod', 'cash_on_delivery'].includes(
                String(order.payment_method || '').toLowerCase()
            )
                ? 'COD'
                : order.payment_method === 'online'
                    ? 'Online'
                    : (order.payment_method || '—');

        const values = [
            orderCode,
            `Hub ${order.hub_id}`,
            readyTime,
            paymentMethod
        ];

        values.forEach(value => {

            row.insertCell().textContent = value;

        });


        const statusCell = row.insertCell();

        const badge = document.createElement('span');

        const labels = {
            waiting: 'Ready',
            assigned: 'Assigned',
            picked_up: 'Delivering',
            delivered: 'Delivered',
            failed: 'Failed'
        };

        badge.className =
            `status-badge status-${delivery.status}`;

        badge.textContent =
            labels[delivery.status] || delivery.status;

        statusCell.appendChild(badge);

        // ACTION

        
        const actionCell = row.insertCell();

        const detailsLink = document.createElement('a');

        detailsLink.href = `/deliveries/${delivery.id}`;

        detailsLink.className = 'details-link';

        detailsLink.textContent = 'View Details →';

        actionCell.appendChild(detailsLink);


    });

    document.getElementById(
        'delivery-count'
    ).textContent =
        `Showing ${filteredDeliveries.length} orders`;

}

// ==================================
// FILTER BUTTONS
// ==================================

document.querySelectorAll('.filter-btn')
    .forEach(button => {

        button.addEventListener('click', () => {

            document.querySelectorAll('.filter-btn')
                .forEach(btn =>
                    btn.classList.remove('active')
                );

            button.classList.add('active');

            currentFilter = button.dataset.status;

            renderDeliveries();

        });

    });

// ==================================
// SEARCH
// ==================================

document.getElementById('search-delivery')
    .addEventListener('input', renderDeliveries);

// ==================================
// INITIAL LOAD
// ==================================

loadDeliveries();
window.setInterval(() => {
    if (!document.hidden) loadDeliveries();
}, 15000);
document.addEventListener('visibilitychange', () => {
    if (!document.hidden) loadDeliveries();
});
