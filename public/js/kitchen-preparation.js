
const page = document.getElementById(
    'preparation-page'
);

const orderId = Number(page.dataset.orderId);
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

const readyButton = document.getElementById(
    'mark-ready'
);

const checks = document.querySelectorAll(
    '.prep-check'
);

let currentOrder = null;
let isSaving = false;

// SHOW MESSAGE

function showMessage(message, success = true) {

    const element = document.getElementById(
        'page-message'
    );

    element.textContent = message;

    element.className = success
        ? 'message-success'
        : 'message-error';
}

// LOAD ORDER

async function loadPreparation() {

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
            throw new Error('Cannot load order.');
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

        renderPreparation();

    } catch (error) {

        currentOrder = null;

        checks.forEach(check => {
            check.disabled = true;
        });

        readyButton.disabled = true;

        showMessage(error.message, false);
    }
}

// RENDER PREPARATION STATUS

function renderPreparation() {

    const status = currentOrder.status;

    document.getElementById(
        'order-code'
    ).textContent =
        `Order #SB-${String(orderId).padStart(4, '0')}`;

    const labels = {
        accepted: 'Confirmed',
        preparing: 'Preparing',
        ready: 'Ready'
    };

    const badge = document.getElementById(
        'order-status'
    );

    badge.textContent = labels[status] || status;

    badge.className =
        `status-badge status-${status}`;

    const progress = document.getElementById(
        'progress-fill'
    );

    const description = document.getElementById(
        'preparation-description'
    );

    const steps = [
        document.getElementById('step-confirmed'),
        document.getElementById('step-preparing'),
        document.getElementById('step-ready')
    ];

    steps.forEach(step => {
        step.className = 'progress-step';
    });

    progress.classList.remove('completed');

    if (status === 'accepted') {

        progress.style.width = '33%';

        steps[0].classList.add('current');

        description.textContent =
            'Order is waiting for preparation.';

    } else if (status === 'preparing') {

        progress.style.width = '66%';

        steps[0].classList.add('done');
        steps[1].classList.add('current');

        description.textContent =
            'Food preparation is in progress.';

    } else if (status === 'ready') {

        progress.style.width = '100%';

        progress.classList.add('completed');

        steps.forEach(step => {
            step.classList.add('done');
        });

        description.textContent =
            'Order is ready for shipper pickup.';

        readyButton.textContent =
            'Order is Ready';

    }

    checks.forEach(check => {

        check.disabled = status !== 'preparing';

        if (status === 'ready') {
            check.checked = true;
        }

    });

    updateChecklist();
}

// CHECKLIST VALIDATION

function updateChecklist() {

    const completed = Array.from(checks)
        .filter(check => check.checked)
        .length;

    document.getElementById(
        'checklist-count'
    ).textContent =
        `${completed}/${checks.length} tasks completed`;

    readyButton.disabled =
        isSaving ||
        !currentOrder ||
        currentOrder.status !== 'preparing' ||
        completed !== checks.length;
}

checks.forEach(check => {

    check.addEventListener(
        'change',
        updateChecklist
    );

});

// MARK ORDER READY

async function markReady() {

    if (readyButton.disabled) {
        return;
    }

    isSaving = true;
    readyButton.disabled = true;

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
                    status: 'ready'
                })
            }
        );

        const data = await response.json();

        if (!response.ok) {
            throw new Error(
                data.message ||
                'Cannot mark order ready.'
            );
        }

        showMessage(
            'Order status saved successfully. ' +
            'Ready for shipper pickup.'
        );

        await loadPreparation();

    } catch (error) {

        showMessage(error.message, false);

    } finally {

        isSaving = false;

        updateChecklist();

    }
}

readyButton.addEventListener(
    'click',
    markReady
);

// INITIAL LOAD

loadPreparation();
