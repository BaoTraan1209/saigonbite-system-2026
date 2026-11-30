window.loadReports = async function () {

    const panel = document.querySelector('#panel');

    panel.innerHTML = document.querySelector(
        '#reports-template'
    ).innerHTML;

    const root = panel.querySelector('.report-management');
    const find = selector => root.querySelector(selector);

    function escape(value) {
        return String(value ?? '').replace(
            /[&<>"']/g,
            char => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;'
            })[char]
        );
    }

    function money(value) {

        return new Intl.NumberFormat('vi-VN', {
            style: 'currency',
            currency: 'VND'
        }).format(Number(value) || 0);
    }

    function sum(rows) {

        return rows.reduce(
            (total, row) => total + Number(row.total || 0),
            0
        );
    }

    function countStatus(rows, status) {

        return sum(
            rows.filter(row => row.status === status)
        );
    }

    // Biểu đồ trạng thái
    function renderBars(rows) {

        if (!rows.length) {
            return '<p>No records found.</p>';
        }

        const total = sum(rows);

        return rows.map(row => {

            const percentage = total > 0
                ? Number(row.total) / total * 100
                : 0;

            return `
                <div class="report-bar-row">

                    <div class="report-bar-label">
                        <span>${escape(row.status)}</span>
                        <strong>${Number(row.total)}</strong>
                    </div>

                    <div class="report-bar">
                        <div
                            class="report-bar-fill"
                            style="width:${percentage}%">
                        </div>
                    </div>

                </div>
            `;
        }).join('');
    }

    // Báo cáo công suất Hub
    function renderWorkload(hubs) {

        if (!hubs.length) {
            return '<p>No hubs found.</p>';
        }

        return hubs.map(hub => {

            const percentage =
                Number(hub.workload_percentage) || 0;

            const level = ['quiet', 'normal', 'busy']
                .includes(hub.workload_level)
                ? hub.workload_level : 'quiet';

            return `
                <div class="report-bar-row">

                    <div class="report-bar-label">

                        <span>${escape(hub.name)}</span>

                        <strong>
                            ${Number(hub.current_load) || 0}
                            / ${Number(hub.capacity)}
                            — ${percentage}%
                        </strong>

                    </div>

                    <div class="report-bar">
                        <div
                            class="report-bar-fill ${level}"
                            style="width:${Math.max(0, Math.min(percentage, 100))}%">
                        </div>
                    </div>

                    <p>Workload: ${level}</p>

                </div>
            `;
        }).join('');
    }

    // Gọi API báo cáo
    async function refresh() {

        try {

            find('#report-message').textContent = '';
            const from = find('#report-from').value;
            const to = find('#report-to').value;
            if (from && to && from > to) {
                throw new Error('The start date must be on or before the end date.');
            }
            const params = new URLSearchParams();
            if (from) params.set('from', from);
            if (to) params.set('to', to);
            const query = params.toString();
            const data = await api('/reports/summary' + (query ? `?${query}` : ''));

            const orders = data.orders_by_status || [];
            const hubs = data.hub_workload || [];
            const deliveries = data.delivery_performance || [];

            const totalOrders = sum(orders);

            const completed = countStatus(
                orders,
                'completed'
            );

            const delivered = countStatus(
                deliveries,
                'delivered'
            );

            const failed = countStatus(
                deliveries,
                'failed'
            );

            const finished = delivered + failed;

            const successRate = finished > 0
                ? (delivered / finished * 100).toFixed(1) + '%'
                : '—';

            find('#report-revenue').textContent =
                money(data.sales);

            find('#report-orders').textContent =
                totalOrders;

            find('#report-completed').textContent =
                completed;

            find('#report-success-rate').textContent =
                successRate;

            find('#order-status-report').innerHTML =
                renderBars(orders);

            find('#hub-workload-report').innerHTML =
                renderWorkload(hubs);

            find('#delivery-performance-report').innerHTML =
                renderBars(deliveries);

        } catch (error) {

            find('#report-message').textContent =
                error.message;
        }
    }

    find('#refresh-reports').onclick = refresh;

    await refresh();
};
