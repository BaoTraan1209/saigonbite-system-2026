const panel = document.querySelector('#panel');

async function api(path, options = {}) {

    const response = await fetch('/api' + path, {

        headers: {
            'Accept': 'application/json',
            'Content-Type': 'application/json',
            ...(options.headers || {})
        },

        ...options
    });

    const data = await response.json();

    if (!response.ok) {

        throw new Error(
            data.message ||
            JSON.stringify(data.errors || data)
        );
    }

    return data;
}

function table(rows) {

    if (!rows || !rows.length) {
        return '<p>No records found.</p>';
    }

    const cols = Object.keys(rows[0]);

    return `
        <table>

            <thead>
                <tr>
                    ${cols.map(c => `<th>${c}</th>`).join('')}
                </tr>
            </thead>

            <tbody>
                ${rows.map(r => `
                    <tr>
                        ${cols.map(c => `
                            <td>
                                ${typeof r[c] === 'object'
        ? JSON.stringify(r[c])
        : (r[c] ?? '')}
                            </td>
                        `).join('')}
                    </tr>
                `).join('')}
            </tbody>

        </table>
    `;
}

async function load(name) {

    panel.innerHTML = '<p>Loading...</p>';

    try {

        // UC3
        if (name === 'orders') {

            panel.innerHTML =
                '<h2>Orders</h2>' +
                table((await api('/orders')).data || []);
        }

        // UC14
        if (name === 'brands') {

            panel.innerHTML =
                '<h2>Brands</h2>' +
                table(await api('/brands'));
        }

        // UC8
        if (name === 'kitchen') {

            panel.innerHTML =
                '<h2>Kitchen Orders</h2>' +
                table(await api('/kitchen/orders'));
        }

        // UC10
        if (name === 'deliveries') {

            panel.innerHTML =
                '<h2>Deliveries</h2>' +
                table(await api('/deliveries'));
        }

        // UC13
        if (name === 'hubs') {
            await window.loadHubs();
        }

        // UC16
        if (name === 'reports') {
            await window.loadReports();
        }

    } catch (error) {

        const message = document.createElement('p');

        message.className = 'error';
        message.textContent = error.message;

        panel.replaceChildren(message);
    }
}

document.querySelectorAll('nav button').forEach(button => {

    button.addEventListener('click', () => {
        load(button.dataset.panel);
    });

});