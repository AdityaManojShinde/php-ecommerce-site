/**
 * Shoefy - Shared App Module
 * Renders navbar, footer, toast, and manages auth-aware UI.
 * Loaded on every page AFTER api.js.
 */

document.addEventListener('DOMContentLoaded', () => {
    renderNavbar();
    renderFooter();
    updateCartCount();
});

/* ============================================
   Navbar
   ============================================ */

function renderNavbar() {
    const base = getBasePath();
    const loggedIn = isLoggedIn();
    const user = getUser();

    const authLinks = loggedIn
        ? `<li><a href="${base}pages/profile.html" class="nav-user-link"><img src="${base}images/icons/user.png" alt="Profile" class="nav-icon">${user?.name || 'Profile'}</a></li>
           <li><a href="${base}pages/orders.html">Orders</a></li>
           <li><a href="#" id="logout-btn">Logout</a></li>`
        : `<li><a href="${base}pages/login.html" class="nav-user-link"><img src="${base}images/icons/user.png" alt="Login" class="nav-icon">Login</a></li>
           <li><a href="${base}pages/register.html">Register</a></li>`;

    const nav = document.createElement('nav');
    nav.innerHTML = `
        <div class="container flex flex-between">
            <a href="${base}index.html" class="logo">Shoefy</a>
            <ul>
                <li><a href="${base}index.html">Home</a></li>
                <li><a href="${base}pages/shop.html">Shop</a></li>
                <li><a href="${base}pages/about.html">About</a></li>
                <li><a href="${base}pages/contact.html">Contact</a></li>
            </ul>
            <div class="nav-right">
                <a href="${base}pages/cart.html" class="cart-badge" id="cart-badge" data-count="0">
                    <img src="${base}images/icons/cart.png" alt="Cart" class="nav-icon">
                </a>
                <ul>${authLinks}</ul>
            </div>
        </div>
    `;

    document.body.prepend(nav);

    // Bind logout
    const logoutBtn = document.getElementById('logout-btn');
    if (logoutBtn) {
        logoutBtn.addEventListener('click', (e) => {
            e.preventDefault();
            apiLogout();
        });
    }
}

/* ============================================
   Footer
   ============================================ */

function renderFooter() {
    const footer = document.createElement('footer');
    footer.innerHTML = `
        <div class="container">
            <p>&copy; ${new Date().getFullYear()} Shoefy. All rights reserved.</p>
        </div>
    `;
    document.body.append(footer);
}

/* ============================================
   Cart Badge
   ============================================ */

async function updateCartCount() {
    const badge = document.getElementById('cart-badge');
    if (!badge) return;

    if (!isLoggedIn()) {
        badge.setAttribute('data-count', '0');
        return;
    }

    try {
        const data = await apiGetCart();
        badge.setAttribute('data-count', data.item_count || 0);
    } catch {
        badge.setAttribute('data-count', '0');
    }
}

/* ============================================
   Toast Notifications
   ============================================ */

function showToast(message, type = '') {
    // Remove existing toast
    const existing = document.querySelector('.toast');
    if (existing) existing.remove();

    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.textContent = message;
    document.body.appendChild(toast);

    // Trigger show
    requestAnimationFrame(() => toast.classList.add('show'));

    // Auto-hide
    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

/* ============================================
   Auth Guard (redirect if not logged in)
   ============================================ */

function requireAuth() {
    if (!isLoggedIn()) {
        const base = getBasePath();
        window.location.href = base + 'pages/login.html';
        return false;
    }
    return true;
}

/* ============================================
   Loading Spinner Helper
   ============================================ */

function showLoading(container) {
    container.innerHTML = '<div style="text-align:center;padding:3rem;color:var(--color-muted)">Loading...</div>';
}

/**
 * Create a product card HTML string.
 */
function productCard(product) {
    const base = getBasePath();
    const price = product.sale_price
        ? `<span style="text-decoration:line-through;color:var(--color-muted);margin-right:0.5rem">${formatPrice(product.price)}</span>${formatPrice(product.sale_price)}`
        : formatPrice(product.price);

    return `
        <a href="${base}pages/product.html?id=${product.id}" class="card" style="text-decoration:none;color:inherit">
            <img src="${base}${product.image}" alt="${product.name}" onerror="this.src='https://placehold.co/400x300?text=${encodeURIComponent(product.name)}'">
            <div class="card-body">
                <span style="font-size:0.8rem;color:var(--color-muted)">${product.brand}</span>
                <div class="card-title">${product.name}</div>
                <div class="card-price">${price}</div>
            </div>
        </a>
    `;
}
