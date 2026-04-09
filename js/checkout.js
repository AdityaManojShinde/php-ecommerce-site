/**
 * Checkout Page - Shipping form, order summary, place order.
 */

document.addEventListener('DOMContentLoaded', () => {
    if (!requireAuth()) return;
    loadCheckout();
});

async function loadCheckout() {
    const container = document.getElementById('checkout-content');

    try {
        const [cartData, profileData] = await Promise.all([
            apiGetCart(),
            apiGetProfile()
        ]);

        if (cartData.items.length === 0) {
            container.innerHTML = `
                <div style="text-align:center;padding:3rem;color:var(--color-muted);grid-column:1/-1">
                    <p>Your cart is empty.</p>
                    <a href="shop.html">Continue Shopping &rarr;</a>
                </div>
            `;
            return;
        }

        const user = profileData.user;

        // Order summary items
        const itemsHtml = cartData.items.map(item => {
            const price = item.sale_price ?? item.price;
            return `
                <div class="item">
                    <span class="name">${item.name} (x${item.quantity})</span>
                    <span>${formatPrice(price * item.quantity)}</span>
                </div>
            `;
        }).join('');

        container.innerHTML = `
            <!-- Shipping Form -->
            <div>
                <form id="checkout-form" class="checkout-form">
                    <h2>Shipping Information</h2>
                    <div class="form-group">
                        <label for="address">Address</label>
                        <input type="text" id="address" placeholder="123 Main Street" value="${user.address || ''}" required>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="city">City</label>
                            <input type="text" id="city" placeholder="Mumbai" value="${user.city || ''}" required>
                        </div>
                        <div class="form-group">
                            <label for="state">State</label>
                            <input type="text" id="state" placeholder="MH" value="${user.state || ''}" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="zip">ZIP Code</label>
                        <input type="text" id="zip" placeholder="400001" value="${user.zip || ''}" required>
                    </div>

                    <h2 style="margin-top:1.5rem">Payment Method</h2>
                    <div class="payment-options">
                        <label><input type="radio" name="payment" value="cod" checked> <span>Cash on Delivery</span></label>
                        <label><input type="radio" name="payment" value="card"> <span>Card</span></label>
                        <label><input type="radio" name="payment" value="upi"> <span>UPI</span></label>
                    </div>

                    <button type="submit" class="btn-place-order" id="place-order-btn">Place Order</button>
                </form>
            </div>

            <!-- Order Summary -->
            <div class="order-summary">
                <h2>Order Summary</h2>
                ${itemsHtml}
                <div class="divider"></div>
                <div class="total">
                    <span>Total</span>
                    <span>${formatPrice(cartData.cart_total)}</span>
                </div>
            </div>
        `;

        document.getElementById('checkout-form').addEventListener('submit', handlePlaceOrder);

    } catch (err) {
        container.innerHTML = `<p style="color:var(--color-danger);text-align:center;grid-column:1/-1">${err.message}</p>`;
    }
}

async function handlePlaceOrder(e) {
    e.preventDefault();

    const address = document.getElementById('address').value.trim();
    const city = document.getElementById('city').value.trim();
    const state = document.getElementById('state').value.trim();
    const zip = document.getElementById('zip').value.trim();
    const payment = document.querySelector('input[name="payment"]:checked').value;

    if (!address || !city || !state || !zip) {
        showToast('Please fill in all shipping fields.', 'error');
        return;
    }

    const btn = document.getElementById('place-order-btn');
    btn.disabled = true;
    btn.textContent = 'Placing order...';

    try {
        const data = await apiCreateOrder({
            shipping_address: address,
            shipping_city: city,
            shipping_state: state,
            shipping_zip: zip,
            payment_method: payment
        });

        showToast('Order placed successfully!', 'success');
        updateCartCount();

        // Redirect to order detail
        setTimeout(() => {
            window.location.href = `order-detail.html?id=${data.order.id}`;
        }, 800);

    } catch (err) {
        showToast(err.message, 'error');
        btn.disabled = false;
        btn.textContent = 'Place Order';
    }
}
