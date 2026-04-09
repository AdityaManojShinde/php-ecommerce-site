/**
 * Order Detail Page
 */

document.addEventListener('DOMContentLoaded', () => {
    if (!requireAuth()) return;

    const orderId = getParam('id');
    if (!orderId) {
        document.getElementById('order-detail-content').innerHTML = '<p style="text-align:center;padding:3rem">Order ID is required.</p>';
        return;
    }

    loadOrderDetail(orderId);
});

async function loadOrderDetail(orderId) {
    const container = document.getElementById('order-detail-content');

    try {
        const data = await apiGetOrderDetail(orderId);
        const order = data.order;
        const base = getBasePath();

        document.title = `Order #${order.id} - Shoefy`;

        const itemsRows = order.items.map(item => `
            <tr>
                <td>
                    <div class="item-info">
                        <img src="${base}${item.image || ''}" alt="${item.product_name}"
                             onerror="this.src='https://placehold.co/48x48?text=Shoe'">
                        <div>
                            <strong>${item.product_name}</strong>
                            <div style="font-size:0.85rem;color:var(--color-muted)">Size: ${item.size}</div>
                        </div>
                    </div>
                </td>
                <td>${formatPrice(item.price)}</td>
                <td>${item.quantity}</td>
                <td>${formatPrice(item.line_total)}</td>
            </tr>
        `).join('');

        container.innerHTML = `
            <a href="orders.html" class="back-link">&larr; Back to Orders</a>
            <div class="order-header">
                <div>
                    <h1>Order #${order.id}</h1>
                    <span style="color:var(--color-muted)">${formatDate(order.created_at)}</span>
                </div>
                <span class="status-badge ${order.status}">${order.status}</span>
            </div>

            <div class="info-grid">
                <div class="info-box">
                    <h3>Shipping Address</h3>
                    <p>${order.shipping_address}</p>
                    <p>${order.shipping_city}, ${order.shipping_state} ${order.shipping_zip}</p>
                </div>
                <div class="info-box">
                    <h3>Payment</h3>
                    <p>${capitalize(order.payment_method === 'cod' ? 'Cash on Delivery' : order.payment_method)}</p>
                </div>
            </div>

            <table class="items-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Price</th>
                        <th>Qty</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    ${itemsRows}
                    <tr class="total-row">
                        <td colspan="3" style="text-align:right">Order Total</td>
                        <td>${formatPrice(order.total)}</td>
                    </tr>
                </tbody>
            </table>
        `;
    } catch (err) {
        container.innerHTML = `<p style="color:var(--color-danger);text-align:center;padding:3rem">${err.message}</p>`;
    }
}
