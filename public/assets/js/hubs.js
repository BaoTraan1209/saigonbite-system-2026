window.loadHubs = async function () {

    const panel = document.querySelector('#panel');

    panel.innerHTML = document.querySelector(
        '#hubs-template'
    ).innerHTML;

    const root = panel.querySelector('.hub-management');
    const find = selector => root.querySelector(selector);

    const list = find('#hub-list');
    const form = find('#hub-form');
    const dialog = find('#hub-dialog');
    const detailDialog = find('#hub-detail-dialog');
    const brandSelect = find('#hub-brand-ids');

    let hubs = [];

    const brands = await api('/brands');
    brandSelect.innerHTML = brands.map(brand =>
        `<option value="${Number(brand.id)}">${escape(brand.name)}</option>`
    ).join('');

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

    function showError(error) {
        find('#hub-message').textContent = error.message;
    }

    // Load Hub từ Backend
    async function refresh() {

        hubs = await api('/hubs');

        find('#total-hubs').textContent = hubs.length;

        find('#active-hubs').textContent = hubs.filter(
            hub => hub.status === 'active'
        ).length;

        find('#busy-hubs').textContent = hubs.filter(
            hub => hub.workload_level === 'busy'
        ).length;

        render();
    }

    // Hiển thị danh sách Hub
    function render() {

        const keyword = find('#hub-search')
            .value.toLowerCase();

        const status = find('#hub-filter').value;

        const filtered = hubs.filter(hub => {

            const matchesName = hub.name
                .toLowerCase()
                .includes(keyword);

            const matchesStatus =
                !status || hub.status === status;

            return matchesName && matchesStatus;
        });

        if (!filtered.length) {
            list.innerHTML = '<p>No hubs found.</p>';
            return;
        }

        list.innerHTML = filtered.map(hub => {

            const percentage =
                Number(hub.workload_percentage) || 0;

            const level = ['quiet', 'normal', 'busy']
                .includes(hub.workload_level)
                ? hub.workload_level : 'quiet';

            const status = escape(hub.status);

            return `
                <article class="hub-card">

                    <div class="hub-card-header">
                        <h3>${escape(hub.name)}</h3>

                        <span class="hub-status ${status}">
                            ${status}
                        </span>
                    </div>

                    <p class="hub-address">
                        ${escape(hub.address)}
                    </p>

                    <div class="hub-capacity">
                        <span>Kitchen Capacity</span>

                        <strong>
                            ${Number(hub.workload_count) || 0}
                            / ${Number(hub.capacity)} orders
                        </strong>
                    </div>

                    <div class="hub-progress">
                        <div
                            class="hub-progress-fill ${level}"
                            style="width:${Math.max(0, Math.min(percentage, 100))}%">
                        </div>
                    </div>

                    <div class="hub-workload">
                        ${level} — ${percentage}%
                    </div>

                    <div class="hub-actions">

                        <button
                            data-action="view"
                            data-id="${Number(hub.id)}">
                            View
                        </button>

                        ${hub.status !== 'archived' ? `
                            <button
                                data-action="edit"
                                data-id="${Number(hub.id)}">
                                Edit
                            </button>
                        ` : ''}

                        ${hub.status === 'active' ? `
                            <button
                                class="danger"
                                data-action="deactivate"
                                data-id="${Number(hub.id)}">
                                Deactivate
                            </button>
                        ` : ''}

                        ${['draft', 'suspended'].includes(hub.status) ? `
                            <button
                                data-action="activate"
                                data-id="${Number(hub.id)}">
                                Activate
                            </button>
                        ` : ''}

                    </div>

                </article>
            `;
        }).join('');
    }

    // New Hub
    find('#btn-new-hub').onclick = () => {

        form.reset();

        form.elements.id.value = '';

        find('#hub-form-title').textContent = 'New Hub';

        dialog.showModal();
    };

    // View Hub
    async function viewHub(id) {

        const hub = await api(`/hubs/${id}`);

        find('#hub-detail-content').innerHTML = `
            <p><b>Name:</b> ${escape(hub.name)}</p>
            <p><b>Address:</b> ${escape(hub.address)}</p>
            <p><b>Phone:</b> ${escape(hub.phone || 'N/A')}</p>
            <p><b>Status:</b> ${escape(hub.status)}</p>
            <p><b>Capacity:</b> ${escape(hub.capacity)}</p>
            <p><b>Current Load:</b> ${escape(hub.workload_count)}</p>
            <p><b>Workload:</b> ${escape(hub.workload_level)}</p>
            <p><b>Quiet Threshold:</b> ${escape(hub.quiet_threshold)}%</p>
            <p><b>Busy Threshold:</b> ${escape(hub.busy_threshold)}%</p>
            <p><b>Brands:</b> ${escape((hub.brands || []).map(brand => brand.name).join(', ') || 'None')}</p>
        `;

        detailDialog.showModal();
    }

    // Edit Hub
    async function editHub(id) {

        const hub = await api(`/hubs/${id}`);

        form.elements.id.value = hub.id;
        form.elements.name.value = hub.name;
        form.elements.address.value = hub.address;
        form.elements.phone.value = hub.phone ?? '';
        form.elements.capacity.value = hub.capacity;

        form.elements.quiet_threshold.value =
            hub.quiet_threshold ?? 30;

        form.elements.busy_threshold.value =
            hub.busy_threshold ?? 90;
        Array.from(brandSelect.options).forEach(option => {
            option.selected = (hub.brands || []).some(brand => Number(brand.id) === Number(option.value));
        });

        find('#hub-form-title').textContent = 'Edit Hub';

        dialog.showModal();
    }

    // Thay đổi trạng thái
    async function changeStatus(id, status) {

        const confirmed = confirm(
            `Confirm changing hub status to ${status}?`
        );

        if (!confirmed) return;

        await api(`/hubs/${id}/status`, {
            method: 'PATCH',
            body: JSON.stringify({ status })
        });

        await refresh();
    }

    // Xử lý các button
    list.onclick = async event => {

        const button = event.target.closest('[data-action]');

        if (!button) return;

        const id = button.dataset.id;

        try {

            find('#hub-message').textContent = '';

            switch (button.dataset.action) {

                case 'view':
                    await viewHub(id);
                    break;

                case 'edit':
                    await editHub(id);
                    break;

                case 'deactivate':
                    await changeStatus(id, 'suspended');
                    break;

                case 'activate':
                    await changeStatus(id, 'active');
                    break;
            }

        } catch (error) {
            showError(error);
        }
    };

    // Create / Update Hub
    form.onsubmit = async event => {

        event.preventDefault();

        const data = Object.fromEntries(
            new FormData(form)
        );

        const id = data.id;

        delete data.id;

        data.capacity = Number(data.capacity);

        data.quiet_threshold =
            Number(data.quiet_threshold);

        data.busy_threshold =
            Number(data.busy_threshold);
        data.brand_ids = Array.from(brandSelect.selectedOptions, option => Number(option.value));

        if (data.quiet_threshold >= data.busy_threshold) {
            alert('Quiet threshold must be lower than Busy threshold.');
            return;
        }

        try {

            await api(id ? `/hubs/${id}` : '/hubs', {
                method: id ? 'PUT' : 'POST',
                body: JSON.stringify(data)
            });

            dialog.close();

            find('#hub-message').textContent = '';

            await refresh();

        } catch (error) {
            alert(error.message);
        }
    };

    find('#cancel-hub').onclick = () => dialog.close();

    find('#close-hub-detail').onclick =
        () => detailDialog.close();

    find('#hub-search').oninput = render;

    find('#hub-filter').onchange = render;

    await refresh();
};
