/**
 * Cart Page - Display items, update quantities, remove, checkout link.
 */

document.addEventListener('DOMContentLoaded', () => {
    if (!requireAuth()) return;
    loadCart();
});

async function loadCart() {
    const container = document.getElementById('cart-content');
    try {
        const data = await apiGetCart();

        if (data.items.length === 0) {
            container.innerHTML = `
                <div class="empty-cart">
                    <p>Your cart is empty.</p>
                    <a href="shop.html">Continue Shopping &rarr;</a>
                </div>
            `;
            return;
        }

        const base = getBasePath();

        let rows = data.items.map(item => {
            const effectivePrice = item.sale_price ?? item.price;
            return `
                <tr>
                    <td>
                        <div class="item-info">
                            <img src="${base}${item.image}" alt="${item.name}"
                                 onerror="this.src='https://placehold.co/64x64?text=Shoe'">
                            <div>
                                <div class="item-name"><a href="product.html?id=${item.product_id}">${item.name}</a></div>
                                <div class="item-meta">${item.brand} &middot; Size ${item.size}</div>
                            </div>
                        </div>
                    </td>
                    <td>${formatPrice(effectivePrice)}</td>
                    <td>
                        <div class="qty-ctrl">
                            <button onclick="changeQty(${item.id}, ${item.quantity - 1}, ${item.stock})">-</button>
                            <span>${item.quantity}</span>
                            <button onclick="changeQty(${item.id}, ${item.quantity + 1}, ${item.stock})">+</button>
                        </div>
                    </td>
                    <td>${formatPrice(item.line_total)}</td>
                    <td><button class="remove-btn" onclick="removeItem(${item.id})">Remove</button></td>
                </tr>
            `;
        }).join('');

        container.innerHTML = `
            <table class="cart-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Price</th>
                        <th>Qty</th>
                        <th>Total</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>${rows}</tbody>
            </table>
            <div class="cart-summary">
                <div class="cart-summary-box">
                    <div class="row"><span>Items</span><span>${data.item_count}</span></div>
                    <div class="row total"><span>Total</span><span>${formatPrice(data.cart_total)}</span></div>
                    <a href="checkout.html"><button class="btn-checkout">Proceed to Checkout</button></a>
                </div>
            </div>
        `;
    } catch (err) {
        container.innerHTML = `<p style="color:var(--color-danger);text-align:center">${err.message}</p>`;
    }
}

async function changeQty(cartItemId, newQty, maxStock) {
    if (newQty < 1) return;
    if (newQty > maxStock) {
        showToast(`Only ${maxStock} in stock.`, 'error');
        return;
    }

    try {
        await apiUpdateCart(cartItemId, newQty);
        loadCart();
        updateCartCount();
    } catch (err) {
        showToast(err.message, 'error');
    }
}

async function removeItem(cartItemId) {
    try {
        await apiRemoveFromCart(cartItemId);
        showToast('Item removed.', 'success');
        loadCart();
        updateCartCount();
    } catch (err) {
        showToast(err.message, 'error');
    }
}
