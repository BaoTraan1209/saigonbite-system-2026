<template id="hubs-template">

    <div class="hub-management">

        <div class="hub-heading">
            <div>
                <h2>Hub Management</h2>
                <p>Manage hubs and kitchen capacity</p>
            </div>

            <button id="btn-new-hub">+ New Hub</button>
        </div>

        <div class="hub-stats">

            <div class="hub-stat">
                <span>Total Hubs</span>
                <strong id="total-hubs">0</strong>
            </div>

            <div class="hub-stat">
                <span>Active Hubs</span>
                <strong id="active-hubs">0</strong>
            </div>

            <div class="hub-stat">
                <span>Busy Hubs</span>
                <strong id="busy-hubs">0</strong>
            </div>

        </div>

        <div class="hub-toolbar">
            <input
                    type="search"
                    id="hub-search"
                    placeholder="Search hubs..."
            >

            <select id="hub-filter">
                <option value="">All statuses</option>
                <option value="active">Active</option>
                <option value="draft">Draft</option>
                <option value="suspending">Suspending</option>
                <option value="suspended">Suspended</option>
                <option value="archived">Archived</option>
            </select>
        </div>

        <div id="hub-message"></div>

        <div id="hub-list"></div>

        <!-- Create / Edit Hub -->
        <dialog id="hub-dialog">

            <h2 id="hub-form-title">New Hub</h2>

            <form id="hub-form">

                <input type="hidden" name="id">

                <label>Hub Name</label>
                <input name="name" required maxlength="150">

                <label>Address</label>
                <input name="address" required>

                <label>Phone</label>
                <input name="phone" maxlength="30">

                <label for="hub-brand-ids">Assigned Brands</label>
                <select id="hub-brand-ids" name="brand_ids" multiple size="4"></select>
                <small>Newly assigned brands inherit each menu item’s current availability.</small>

                <label>Kitchen Capacity</label>
                <input
                        name="capacity"
                        type="number"
                        min="1"
                        required
                >

                <label>Quiet Threshold (%)</label>
                <input
                        name="quiet_threshold"
                        type="number"
                        min="0"
                        max="99"
                        value="30"
                        required
                >

                <label>Busy Threshold (%)</label>
                <input
                        name="busy_threshold"
                        type="number"
                        min="1"
                        max="100"
                        value="90"
                        required
                >

                <div class="hub-actions">
                    <button type="button" id="cancel-hub">
                        Cancel
                    </button>

                    <button type="submit">
                        Save Hub
                    </button>
                </div>

            </form>

        </dialog>

        <!-- View Hub -->
        <dialog id="hub-detail-dialog">
            <h2>Hub Details</h2>
            <div id="hub-detail-content"></div>
            <button id="close-hub-detail">Close</button>
        </dialog>
    </div>
</template>
