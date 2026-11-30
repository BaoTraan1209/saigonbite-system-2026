<template id="reports-template">

    <div class="report-management">

        <div class="report-heading">
            <div>
                <h2>Management Reports</h2>
                <p>Monitor business and operational performance</p>
            </div>

            <button id="refresh-reports">
                Refresh Reports
            </button>
        </div>

        <div class="report-filters">
            <label>From <input id="report-from" type="date"></label>
            <label>To <input id="report-to" type="date"></label>
        </div>

        <div id="report-message"></div>

        <div class="report-stats">

            <div class="report-stat">
                <span>Total Revenue</span>
                <strong id="report-revenue">0 VND</strong>
            </div>

            <div class="report-stat">
                <span>Total Orders</span>
                <strong id="report-orders">0</strong>
            </div>

            <div class="report-stat">
                <span>Completed Orders</span>
                <strong id="report-completed">0</strong>
            </div>

            <div class="report-stat">
                <span>Delivery Success Rate</span>
                <strong id="report-success-rate">—</strong>
            </div>

        </div>

        <div class="report-section">

            <h3>Order Status Report</h3>

            <div id="order-status-report"></div>

        </div>

        <div class="report-section">

            <h3>Hub Workload Report</h3>

            <div id="hub-workload-report"></div>

        </div>

        <div class="report-section">

            <h3>Delivery Performance Report</h3>

            <div id="delivery-performance-report"></div>

        </div>

    </div>

</template>
