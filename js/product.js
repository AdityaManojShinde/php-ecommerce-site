/**
 * Product Detail Page
 */

let selectedSize = '';
let quantity = 1;
let currentProduct = null;

document.addEventListener('DOMContentLoaded', () => {
    const productId = getParam('id');
    const slug = getParam('slug');

    if (!productId && !slug) {
        document.getElementById('product-container').innerHTML = '<p style="text-align:center;padding:3rem">Product not found.</p>';
        return;
    }

    loadProduct(productId, slug);
});

async function loadProduct(id, slug) {
    const container = document.getElementById('product-container');
    try {
        let data;
        if (id) {
            data = await apiGetProduct(id);
        } else {
            data = await apiGetProductBySlug(slug);
        }

        currentProduct = data.product;
        document.title = `${currentProduct.name} - Shoefy`;
        renderProduct(currentProduct);
    } catch (err) {
        container.innerHTML = `<p style="text-align:center;padding:3rem;color:var(--color-danger)">${err.message}</p>`;
    }
}

function renderProduct(product) {
    const container = document.getElementById('product-container');
    const base = getBasePath();

    // Stock status
    let stockClass = 'in-stock';
    let stockText = `In Stock (${product.stock})`;
    if (product.stock === 0) {
        stockClass = 'out-of-stock';
        stockText = 'Out of Stock';
    } else if (product.stock < 10) {
        stockClass = 'low-stock';
        stockText = `Only ${product.stock} left`;
    }

    // Price
    const priceHtml = product.sale_price
        ? `<span class="original">${formatPrice(product.price)}</span>${formatPrice(product.sale_price)}`
        : formatPrice(product.price);

    // Sizes
    const sizesHtml = product.sizes.map(s =>
        `<button type="button" class="size-btn" data-size="${s}">${s}</button>`
    ).join('');

    container.innerHTML = `
        <a href="${base}pages/shop.html?category=${product.category_slug}" class="category-link">&larr; ${product.category_name}</a>
        <div class="product-layout">
            <div class="product-image">
                <img src="${base}${product.image}" alt="${product.name}"
                     onerror="this.src='https://placehold.co/600x500?text=${encodeURIComponent(product.name)}'">
            </div>
            <div class="product-info">
                <span class="brand">${product.brand}</span>
                <h1>${product.name}</h1>
                <div class="price">${priceHtml}</div>
                <p class="description">${product.description}</p>
                <p class="stock ${stockClass}">${stockText}</p>

                <label style="margin-bottom:0.25rem">Size</label>
                <div class="size-picker" id="size-picker">${sizesHtml}</div>

                <label>Quantity</label>
                <div class="qty-row">
                    <button type="button" id="qty-minus">-</button>
                    <span id="qty-display">1</span>
                    <button type="button" id="qty-plus">+</button>
                </div>

                <button class="btn-add-cart" id="add-to-cart-btn" ${product.stock === 0 ? 'disabled style="opacity:0.5"' : ''}>
                    Add to Cart
                </button>
            </div>
        </div>
    `;

    bindProductEvents(product);
}

function bindProductEvents(product) {
    // Size selection
    document.querySelectorAll('.size-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.size-btn').forEach(b => b.classList.remove('selected'));
            btn.classList.add('selected');
            selectedSize = btn.dataset.size;
        });
    });

    // Quantity
    const display = document.getElementById('qty-display');
    document.getElementById('qty-minus').addEventListener('click', () => {
        if (quantity > 1) {
            quantity--;
            display.textContent = quantity;
        }
    });
    document.getElementById('qty-plus').addEventListener('click', () => {
        if (quantity < product.stock) {
            quantity++;
            display.textContent = quantity;
        }
    });

    // Add to cart
    document.getElementById('add-to-cart-btn').addEventListener('click', async () => {
        if (!isLoggedIn()) {
            showToast('Please log in to add items to cart.', 'error');
            setTimeout(() => {
                window.location.href = getBasePath() + 'pages/login.html';
            }, 1000);
            return;
        }

        if (!selectedSize) {
            showToast('Please select a size.', 'error');
            return;
        }

        try {
            await apiAddToCart(product.id, selectedSize, quantity);
            showToast('Added to cart!', 'success');
            updateCartCount();
        } catch (err) {
            showToast(err.message, 'error');
        }
    });
}
