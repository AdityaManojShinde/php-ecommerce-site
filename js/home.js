/**
 * Homepage - Load categories and trending products.
 */

document.addEventListener('DOMContentLoaded', async () => {
    loadCategories();
    loadTrending();
});

async function loadCategories() {
    const grid = document.getElementById('categories-grid');
    try {
        const data = await apiGetCategories();
        grid.innerHTML = data.categories.map(cat => `
            <a href="pages/shop.html?category=${cat.slug}" class="category-card">
                <h3>${cat.name}</h3>
                <span>${cat.product_count} product${cat.product_count !== 1 ? 's' : ''}</span>
            </a>
        `).join('');
    } catch {
        grid.innerHTML = '<p style="color:var(--color-muted)">Could not load categories.</p>';
    }
}

async function loadTrending() {
    const grid = document.getElementById('trending-grid');
    try {
        const data = await apiGetProducts({ limit: 6, sort: 'newest' });
        grid.innerHTML = data.products.map(p => productCard(p)).join('');
    } catch {
        grid.innerHTML = '<p style="color:var(--color-muted)">Could not load products.</p>';
    }
}
