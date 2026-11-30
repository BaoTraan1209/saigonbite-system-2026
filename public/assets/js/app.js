const panel = document.querySelector('#panel');

async function api(path, options = {}) {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
    const response = await fetch('/api' + path, {
        ...options,
        cache: 'no-store',
        headers: {
            Accept: 'application/json',
            ...(options.body ? { 'Content-Type': 'application/json' } : {}),
            ...(csrfToken ? { 'X-CSRF-TOKEN': csrfToken } : {}),
            ...options.headers
        }
    });

    const text = await response.text();
    let data = null;
    try {
        data = text ? JSON.parse(text) : null;
    } catch {
        data = { message: text };
    }

    if (!response.ok) {
        const errors = data?.errors ? Object.values(data.errors).flat().join('\n') : '';
        throw new Error(data?.message || errors || `Request failed (${response.status})`);
    }

    return data;
}

function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, character => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;'
    })[character]);
}

function records(result) {
    if (Array.isArray(result)) return result;
    return Array.isArray(result?.data) ? result.data : [];
}

function formatMoney(value) {
    const amount = Number(value);
    return Number.isFinite(amount)
        ? new Intl.NumberFormat(undefined, { style: 'currency', currency: 'VND', maximumFractionDigits: 0 }).format(amount)
        : '—';
}

function formatDate(value) {
    if (!value) return '—';
    const date = new Date(value);
    return Number.isNaN(date.getTime()) ? '—' : date.toLocaleString();
}

function statusBadge(status) {
    const label = String(status || 'Unknown').replaceAll('_', ' ');
    return `<span class="operation-status">${escapeHtml(label)}</span>`;
}

function renderOrders(rows) {
    if (!rows.length) {
        return '<div class="operations-empty"><h3>No orders found</h3><p>New customer orders will appear here after they are submitted.</p></div>';
    }

    return `<div class="operation-record-grid">${rows.map(order => `
        <article class="operation-record">
            <div class="operation-record-heading">
                <h3>Order #${escapeHtml(order.id)}</h3>
                ${statusBadge(order.status)}
            </div>
            <dl>
                <div><dt>Hub</dt><dd>${escapeHtml(order.hub?.name || 'Hub unavailable')}</dd></div>
                <div><dt>Brand</dt><dd>${escapeHtml(order.brand_name || order.brand?.name || '—')}</dd></div>
                <div><dt>Total</dt><dd>${formatMoney(order.total_amount)}</dd></div>
                <div><dt>Payment</dt><dd>${escapeHtml(order.payment_method || '—')}</dd></div>
                <div><dt>Placed</dt><dd>${escapeHtml(formatDate(order.created_at))}</dd></div>
            </dl>
        </article>
    `).join('')}</div>`;
}

function renderDeliveries(rows) {
    if (!rows.length) {
        return '<div class="operations-empty"><h3>No deliveries found</h3><p>Deliveries are created when Kitchen marks an order ready.</p></div>';
    }

    return `<div class="operation-record-grid">${rows.map(delivery => `
        <article class="operation-record">
            <div class="operation-record-heading">
                <h3>Order #${escapeHtml(delivery.order?.id || '—')}</h3>
                ${statusBadge(delivery.status)}
            </div>
            <dl>
                <div><dt>Hub</dt><dd>${escapeHtml(delivery.order?.hub?.name || 'Hub unavailable')}</dd></div>
                <div><dt>Shipper</dt><dd>${escapeHtml(delivery.shipper_name || (delivery.shipper_user_id ? `Account #${delivery.shipper_user_id}` : 'Not assigned'))}</dd></div>
                <div><dt>Cash to collect</dt><dd>${formatMoney(delivery.cod_amount)}</dd></div>
                <div><dt>Cash collected</dt><dd>${formatMoney(delivery.cash_collected)}</dd></div>
                <div><dt>Updated</dt><dd>${escapeHtml(formatDate(delivery.updated_at || delivery.created_at))}</dd></div>
            </dl>
        </article>
    `).join('')}</div>`;
}

function renderKitchenOrders(rows) {
    if (!rows.length) {
        return '<div class="operations-empty"><h3>No active Kitchen orders</h3><p>Orders appear here while they are submitted, accepted, being prepared, or ready. Check that the Kitchen account is assigned to the Hub customers selected.</p></div>';
    }

    return `<div class="operation-record-grid">${rows.map(order => {
        const items = (order.items || []).map(item => {
            const name = item.menu_item?.name || 'Menu item';
            return `${item.quantity || 1} × ${name}`;
        }).join(', ');

        return `
            <article class="operation-record">
                <div class="operation-record-heading">
                    <h3>Order #${escapeHtml(order.id)}</h3>
                    ${statusBadge(order.status)}
                </div>
                <dl>
                    <div><dt>Hub</dt><dd>${escapeHtml(order.hub?.name || 'Hub unavailable')}</dd></div>
                    <div><dt>Brand</dt><dd>${escapeHtml(order.brand_name || order.brand?.name || '—')}</dd></div>
                    <div><dt>Items</dt><dd>${escapeHtml(items || 'No item details')}</dd></div>
                    <div><dt>Placed</dt><dd>${escapeHtml(formatDate(order.created_at))}</dd></div>
                </dl>
            </article>
        `;
    }).join('')}</div>`;
}

async function loadKitchenStaff() {
    const data = await api('/kitchen/staff');
    const hubs = data.hubs || [];
    const staff = data.staff || [];

    panel.innerHTML = `
        <h2>Kitchen Accounts</h2>
        <p class="operations-panel-intro">Each account receives orders for its assigned Hub. Reassign an account if that Hub changes.</p>
        ${staff.length ? `<div class="operation-record-grid">${staff.map(user => `
            <article class="operation-record kitchen-account">
                <div class="operation-record-heading"><h3>${escapeHtml(user.name)}</h3><span>${escapeHtml(user.username)}</span></div>
                <label>
                    <span>Assigned Hub</span>
                    <select data-kitchen-hub="${Number(user.id)}">
                        <option value="">Choose a Hub</option>
                        ${hubs.map(hub => `
                            <option value="${Number(hub.id)}" ${Number(user.hub_id) === Number(hub.id) ? 'selected' : ''}>
                                ${escapeHtml(hub.name)} · ${escapeHtml(hub.status)}
                            </option>
                        `).join('')}
                    </select>
                </label>
                <button type="button" data-save-kitchen="${Number(user.id)}">Save assignment</button>
            </article>
        `).join('')}</div>` : '<div class="operations-empty"><h3>No Kitchen accounts found</h3><p>Create a user with the Kitchen role before assigning a Hub.</p></div>'}
        <p id="kitchen-staff-message" role="status" aria-live="polite"></p>
    `;

    panel.querySelectorAll('[data-save-kitchen]').forEach(button => {
        button.addEventListener('click', async () => {
            const userId = button.dataset.saveKitchen;
            const select = panel.querySelector(`[data-kitchen-hub="${userId}"]`);
            const message = panel.querySelector('#kitchen-staff-message');
            if (!select.value) {
                message.textContent = 'Choose a Hub for this Kitchen account.';
                return;
            }

            button.disabled = true;
            message.textContent = 'Saving assignment…';
            try {
                const user = await api(`/kitchen/staff/${userId}`, {
                    method: 'PATCH',
                    body: JSON.stringify({ hub_id: Number(select.value) })
                });
                message.textContent = `${user.name} now receives orders for ${user.hub.name}.`;
            } catch (error) {
                message.textContent = error.message;
            } finally {
                button.disabled = false;
            }
        });
    });
}

function renderBrands(rows) {
    if (!rows.length) {
        return '<div class="operations-empty"><h3>No Brands found</h3></div>';
    }

    return `<div class="operation-record-grid">${rows.map(brand => `
        <article class="operation-record">
            <div class="operation-record-heading"><h3>${escapeHtml(brand.name || 'Unnamed Brand')}</h3>${statusBadge(brand.status)}</div>
            <p>${escapeHtml(brand.description || 'No description')}</p>
        </article>
    `).join('')}</div>`;
}

async function load(name) {
    panel.innerHTML = '<p>Loading…</p>';

    try {
        if (name === 'orders') {
            panel.innerHTML = '<h2>Orders</h2>' + renderOrders(records(await api('/orders')));
        } else if (name === 'brands') {
            panel.innerHTML = '<h2>Brands</h2>' + renderBrands(records(await api('/brands')));
        } else if (name === 'kitchen') {
            panel.innerHTML = '<h2>Kitchen Orders</h2>' + renderKitchenOrders(records(await api('/kitchen/orders')));
        } else if (name === 'kitchen-staff') {
            await loadKitchenStaff();
        } else if (name === 'deliveries') {
            panel.innerHTML = '<h2>Deliveries</h2>' + renderDeliveries(records(await api('/deliveries')));
        } else if (name === 'hubs') {
            await window.loadHubs();
        } else if (name === 'reports') {
            await window.loadReports();
        }
    } catch (error) {
        const message = document.createElement('p');
        message.className = 'error';
        message.textContent = error.message;
        panel.replaceChildren(message);
    }
}

document.querySelectorAll('.operations-tabs button').forEach(button => {
    button.addEventListener('click', () => {
        document.querySelectorAll('.operations-tabs button').forEach(tab => tab.classList.remove('active'));
        button.classList.add('active');
        load(button.dataset.panel);
    });
});

const activePanel = panel?.dataset.activePanel;
if (activePanel === 'reports' && !document.querySelector('.operations-tabs')) {
    window.loadReports();
} else if (activePanel) {
    document.querySelector(`.operations-tabs [data-panel="${activePanel}"]`)?.click();
}
