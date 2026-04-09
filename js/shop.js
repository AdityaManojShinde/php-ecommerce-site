/**
 * Shop Page - Filtering, search, sort, pagination.
 */

let currentFilters = {
    category: '',
    min_price: '',
    max_price: '',
    search: '',
    sort: 'newest',
    page: 1
};

document.addEventListener('DOMContentLoaded', () => {
    // Load initial category from URL if present
    currentFilters.category = getParam('category') || '';
    currentFilters.search = getParam('search') || '';

    loadCategoryFilters();
    loadProducts();
    bindEvents();
});

async function loadCategoryFilters() {
    const container = document.getElementById('category-filters');
    try {
        const data = await apiGetCategories();
        let html = `<label><input type="radio" name="category" value="" ${!currentFilters.category ? 'checked' : ''}> All</label>`;
        data.categories.forEach(cat => {
            html += `<label><input type="radio" name="category" value="${cat.slug}" ${currentFilters.category === cat.slug ? 'checked' : ''}> ${cat.name} (${cat.product_count})</label>`;
        });
        container.innerHTML = html;

        // Bind category change
        container.querySelectorAll('input[name="category"]').forEach(radio => {
            radio.addEventListener('change', () => {
                currentFilters.category = radio.value;
                currentFilters.page = 1;
                loadProducts();
            });
        });
    } catch {
        container.innerHTML = '<p>Could not load categories.</p>';
    }
}

async function loadProducts() {
    const grid = document.getElementById('products-grid');
    showLoading(grid);

    try {
        const data = await apiGetProducts(currentFilters);
        if (data.products.length === 0) {
            grid.innerHTML = '<p style="color:var(--color-muted);grid-column:1/-1;text-align:center;padding:2rem">No products found.</p>';
        } else {
            grid.innerHTML = data.products.map(p => productCard(p)).join('');
        }
        renderPagination(data.pagination);
    } catch {
        grid.innerHTML = '<p style="color:var(--color-danger)">Failed to load products.</p>';
    }
}

function renderPagination(pagination) {
    const container = document.getElementById('pagination');
    if (pagination.total_pages <= 1) {
        container.innerHTML = '';
        return;
    }

    let html = '';
    html += `<button ${pagination.page <= 1 ? 'disabled' : ''} onclick="goToPage(${pagination.page - 1})">&laquo; Prev</button>`;
    for (let i = 1; i <= pagination.total_pages; i++) {
        html += `<button class="${i === pagination.page ? 'active' : ''}" onclick="goToPage(${i})">${i}</button>`;
    }
    html += `<button ${pagination.page >= pagination.total_pages ? 'disabled' : ''} onclick="goToPage(${pagination.page + 1})">Next &raquo;</button>`;
    container.innerHTML = html;
}

function goToPage(page) {
    currentFilters.page = page;
    loadProducts();
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function bindEvents() {
    // Search
    let searchTimer;
    const searchInput = document.getElementById('search-input');
    searchInput.value = currentFilters.search;
    searchInput.addEventListener('input', () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => {
            currentFilters.search = searchInput.value.trim();
            currentFilters.page = 1;
            loadProducts();
        }, 400);
    });

    // Sort
    const sortSelect = document.getElementById('sort-select');
    sortSelect.addEventListener('change', () => {
        currentFilters.sort = sortSelect.value;
        currentFilters.page = 1;
        loadProducts();
    });

    // Price filters
    document.querySelectorAll('input[name="price"]').forEach(radio => {
        radio.addEventListener('change', () => {
            const val = radio.value;
            if (val) {
                const [min, max] = val.split('-');
                currentFilters.min_price = min;
                currentFilters.max_price = max;
            } else {
                currentFilters.min_price = '';
                currentFilters.max_price = '';
            }
            currentFilters.page = 1;
            loadProducts();
        });
    });
}
