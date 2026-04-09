/**
 * Orders List Page
 */

let ordersFilter = { status: '', page: 1 };

document.addEventListener('DOMContentLoaded', () => {
    if (!requireAuth()) return;
    bindStatusFilter();
    loadOrders();
});

function bindStatusFilter() {
    document.querySelectorAll('#status-filter button').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('#status-filter button').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            ordersFilter.status = btn.dataset.status;
            ordersFilter.page = 1;
            loadOrders();
        });
    });
}

async function loadOrders() {
    const container = document.getElementById('orders-list');
    showLoading(container);

    try {
        const data = await apiGetOrders(ordersFilter);

        if (data.orders.length === 0) {
            container.innerHTML = '<p style="text-align:center;padding:2rem;color:var(--color-muted)">No orders found.</p>';
            document.getElementById('pagination').innerHTML = '';
            return;
        }

        container.innerHTML = data.orders.map(order => `
            <a href="order-detail.html?id=${order.id}" class="order-card">
                <div>
                    <div class="order-id">Order #${order.id}</div>
                    <div class="order-meta">${formatDate(order.created_at)} &middot; ${order.item_count} item${order.item_count !== 1 ? 's' : ''} &middot; ${order.shipping_city}</div>
                </div>
                <div style="display:flex;align-items:center;gap:1rem">
                    <span class="status-badge ${order.status}">${order.status}</span>
                    <span class="order-total">${formatPrice(order.total)}</span>
                </div>
            </a>
        `).join('');

        renderOrdersPagination(data.pagination);
    } catch (err) {
        container.innerHTML = `<p style="color:var(--color-danger);text-align:center">${err.message}</p>`;
    }
}

function renderOrdersPagination(pagination) {
    const container = document.getElementById('pagination');
    if (pagination.total_pages <= 1) {
        container.innerHTML = '';
        return;
    }

    let html = '';
    html += `<button ${pagination.page <= 1 ? 'disabled' : ''} onclick="goToOrdersPage(${pagination.page - 1})">&laquo; Prev</button>`;
    for (let i = 1; i <= pagination.total_pages; i++) {
        html += `<button class="${i === pagination.page ? 'active' : ''}" onclick="goToOrdersPage(${i})">${i}</button>`;
    }
    html += `<button ${pagination.page >= pagination.total_pages ? 'disabled' : ''} onclick="goToOrdersPage(${pagination.page + 1})">Next &raquo;</button>`;
    container.innerHTML = html;
}

function goToOrdersPage(page) {
    ordersFilter.page = page;
    loadOrders();
    window.scrollTo({ top: 0, behavior: 'smooth' });
}
