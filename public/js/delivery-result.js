
console.log('Delivery Result JS loaded');


const resultPage = document.getElementById(
    'delivery-result-page'
);
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

function isCashPayment(method) {
    return ['cash', 'cod', 'cash_on_delivery'].includes(
        String(method || '').toLowerCase()
    );
}

if (resultPage) {

    const deliveryId = Number(
        resultPage.dataset.deliveryId
    );

    const codAmountInput = document.getElementById(
        'cod-amount'
    );

    const failureReasonInput = document.getElementById(
        'failure-reason'
    );

    const confirmCodButton = document.getElementById(
        'confirm-cod'
    );

    const confirmSuccessButton = document.getElementById(
        'confirm-success'
    );

    const reportFailureButton = document.getElementById(
        'report-failure'
    );

    const messageElement = document.getElementById(
        'result-message'
    );

    const codSection = document.getElementById(
        'cod-section'
    );

    let currentDelivery = null;
    let codConfirmed = false;
    let isSaving = false;


    function showMessage(message, success = true) {

        messageElement.textContent = message;

        messageElement.className = success
            ? 'message-success'
            : 'message-error';

    }

    

    function formatMoney(amount) {

        return Number(amount || 0).toLocaleString(
            'vi-VN'
        ) + ' ₫';

    }

    function formatDate(date) {

        if (!date) {
            return 'Not available';
        }

        return new Date(date).toLocaleString(
            'vi-VN',
            {
                timeZone: 'Asia/Ho_Chi_Minh'
            }
        );

    }


    function getErrorMessage(data) {

        if (data.errors) {

            return Object.values(data.errors)
                .flat()
                .join(' ');

        }

        return data.message ||
            'An error occurred. Please try again.';

    }


    function updateButtons() {
        
        const status = currentDelivery?.status;

        const isPickedUp = status === 'picked_up';

        const isCash = isCashPayment(currentDelivery?.order?.payment_method);

        const completed = [
            'delivered',
            'failed'
        ].includes(status);

        codSection.hidden = !isCash;

        confirmCodButton.hidden = !isCash;

        codAmountInput.disabled =
            isSaving || !isPickedUp || completed;

        failureReasonInput.disabled =
            isSaving || !isPickedUp || completed;

        confirmCodButton.disabled =
            isSaving || !isPickedUp || completed;

        confirmSuccessButton.disabled =
            isSaving ||
            !isPickedUp ||
            completed ||
            (isCash && !codConfirmed);

        reportFailureButton.disabled =
            isSaving || !isPickedUp || completed;

        if (status === 'delivered') {

            confirmSuccessButton.textContent =
                'Delivery Completed';

            confirmCodButton.textContent =
                'COD Collected';

        }

        if (status === 'failed') {

            reportFailureButton.textContent =
                'Delivery Failed';

        }
        const successSection = document.getElementById(
            'success-section'
        );

        if (successSection) {
            successSection.hidden =
                currentDelivery?.status === 'failed';
        }

    }

    function renderDelivery() {

        const delivery = currentDelivery;
        const order = delivery.order;

        const orderCode =
            '#SB-' + String(order.id).padStart(4, '0');

        document.getElementById(
            'success-order-id'
        ).textContent = orderCode;

        document.getElementById(
            'failed-order-id'
        ).textContent = orderCode;

        document.getElementById(
            'delivery-time'
        ).textContent = formatDate(
            delivery.delivered_at ||
            delivery.picked_up_at
        );

        // COD amount

        if (delivery.cod_amount !== null) {

            codAmountInput.value = delivery.cod_amount;

        }

        // Failure reason

        if (delivery.failure_reason) {

            failureReasonInput.value =
                delivery.failure_reason;

        }

        // Status

        if (delivery.status === 'delivered') {

            showMessage(
                'This order has been delivered successfully.'
            );

        } else if (delivery.status === 'failed') {

            showMessage(
                'This delivery has been reported as failed.',
                false
            );

        } else if (delivery.status !== 'picked_up') {

            showMessage(
                'This order must be picked up before delivery completion.',
                false
            );

        }

        updateButtons();

    }

    async function loadDelivery() {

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

            const data = await response.json();

            if (!response.ok) {

                throw new Error(
                    getErrorMessage(data)
                );

            }

            const deliveries = Array.isArray(data)
                ? data
                : data.data;

            if (!Array.isArray(deliveries)) {

                throw new Error(
                    'Invalid delivery data.'
                );

            }

            currentDelivery = deliveries.find(
                item => Number(item.id) === deliveryId
            );

            if (!currentDelivery || !currentDelivery.order) {

                throw new Error(
                    'Delivery not found.'
                );

            }

            renderDelivery();

        } catch (error) {

            showMessage(error.message, false);

            confirmCodButton.disabled = true;
            confirmSuccessButton.disabled = true;
            reportFailureButton.disabled = true;

        }

    }


    confirmCodButton.addEventListener(
        'click',
        function () {

            if (currentDelivery?.status !== 'picked_up') {
                return;
            }

            const amount = Number(
                codAmountInput.value
            );

            if (
                codAmountInput.value.trim() === '' ||
                !Number.isFinite(amount) ||
                amount <= 0
            ) {

                showMessage(
                    'Please enter a valid COD amount.',
                    false
                );

                return;

            }

            codConfirmed = true;

            showMessage(
                'COD amount entered. Confirm successful delivery to save the collection.'
            );

            updateButtons();

        }
    );


    async function updateDelivery(payload) {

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
                getErrorMessage(data)
            );

        }

        return data;

    }

    confirmSuccessButton.addEventListener(
        'click',
        async function () {

            if (
                currentDelivery?.status !== 'picked_up' ||
                isSaving
            ) {
                return;
            }

            const isCash = isCashPayment(currentDelivery.order.payment_method);

            const payload = {
                status: 'delivered'
            };

            if (isCash) {

                const amount = Number(
                    codAmountInput.value
                );

                if (
                    !codConfirmed ||
                    codAmountInput.value.trim() === '' ||
                    !Number.isFinite(amount) ||
                    amount <= 0
                ) {

                    showMessage(
                        'Please confirm the COD collection first.',
                        false
                    );

                    return;

                }

                payload.cod_amount = amount;

            }

            if (!confirm(
                'Are you sure this order has been delivered successfully?'
            )) {
                return;
            }

            isSaving = true;
            updateButtons();

            try {

                await updateDelivery(payload);

                showMessage(
                    'Delivery completed successfully!'
                );

                await loadDelivery();

            } catch (error) {

                showMessage(error.message, false);

            } finally {

                isSaving = false;
                updateButtons();

            }

        }
    );



    reportFailureButton.addEventListener(
        'click',
        async function () {

            if (
                currentDelivery?.status !== 'picked_up' ||
                isSaving
            ) {
                return;
            }

            const reason = failureReasonInput.value.trim();

            if (!reason) {

                showMessage(
                    'Please enter the delivery failure reason.',
                    false
                );

                return;

            }

            if (!confirm(
                'Are you sure you want to report this delivery as failed?'
            )) {
                return;
            }

            isSaving = true;
            updateButtons();

            try {

                await updateDelivery({
                    status: 'failed',
                    failure_reason: reason
                });

                showMessage(
                    'Delivery failure reported successfully.',
                    false
                );

                await loadDelivery();

            } catch (error) {

                showMessage(error.message, false);

            } finally {

                isSaving = false;
                updateButtons();

            }

        }
    );

    

    if (
        Number.isInteger(deliveryId) &&
        deliveryId > 0
    ) {

        loadDelivery();

    } else {

        showMessage(
            'Invalid delivery ID.',
            false
        );

    }

}
