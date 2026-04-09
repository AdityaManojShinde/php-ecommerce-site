/**
 * Shoefy API Layer
 * Central module for all backend API calls, token management, and utilities.
 */

const API_BASE = '/backend/api';

/* ============================================
   Token & User Management (localStorage)
   ============================================ */

function getToken() {
    return localStorage.getItem('shoefy_token');
}

function setToken(token) {
    localStorage.setItem('shoefy_token', token);
}

function removeToken() {
    localStorage.removeItem('shoefy_token');
}

function getUser() {
    const user = localStorage.getItem('shoefy_user');
    return user ? JSON.parse(user) : null;
}

function setUser(user) {
    localStorage.setItem('shoefy_user', JSON.stringify(user));
}

function removeUser() {
    localStorage.removeItem('shoefy_user');
}

function isLoggedIn() {
    return !!getToken();
}

/* ============================================
   Core Fetch Wrapper
   ============================================ */

async function apiFetch(endpoint, options = {}) {
    const url = `${API_BASE}${endpoint}`;
    const headers = {
        'Content-Type': 'application/json',
        ...(options.headers || {})
    };

    const token = getToken();
    if (token) {
        headers['Authorization'] = `Bearer ${token}`;
    }

    try {
        const response = await fetch(url, {
            ...options,
            headers
        });

        const data = await response.json();

        if (!data.success) {
            // Handle expired/invalid tokens
            if (response.status === 401) {
                removeToken();
                removeUser();
            }
            throw new Error(data.message || 'Something went wrong');
        }

        return data.data;
    } catch (error) {
        if (error instanceof SyntaxError) {
            throw new Error('Server error. Please try again.');
        }
        throw error;
    }
}

/* ============================================
   Auth API
   ============================================ */

async function apiRegister(name, email, password) {
    const data = await apiFetch('/auth/register.php', {
        method: 'POST',
        body: JSON.stringify({ name, email, password })
    });
    setToken(data.token);
    setUser(data.user);
    return data;
}

async function apiLogin(email, password) {
    const data = await apiFetch('/auth/login.php', {
        method: 'POST',
        body: JSON.stringify({ email, password })
    });
    setToken(data.token);
    setUser(data.user);
    return data;
}

function apiLogout() {
    removeToken();
    removeUser();
    window.location.href = getBasePath() + 'index.html';
}

async function apiGetProfile() {
    return await apiFetch('/auth/profile.php');
}

async function apiUpdateProfile(profileData) {
    return await apiFetch('/auth/update-profile.php', {
        method: 'PUT',
        body: JSON.stringify(profileData)
    });
}

/* ============================================
   Products API
   ============================================ */

async function apiGetProducts(filters = {}) {
    const params = new URLSearchParams();
    if (filters.category) params.set('category', filters.category);
    if (filters.brand) params.set('brand', filters.brand);
    if (filters.min_price) params.set('min_price', filters.min_price);
    if (filters.max_price) params.set('max_price', filters.max_price);
    if (filters.search) params.set('search', filters.search);
    if (filters.sort) params.set('sort', filters.sort);
    if (filters.page) params.set('page', filters.page);
    if (filters.limit) params.set('limit', filters.limit);

    const query = params.toString();
    return await apiFetch(`/products/list.php${query ? '?' + query : ''}`);
}

async function apiGetProduct(id) {
    return await apiFetch(`/products/detail.php?id=${id}`);
}

async function apiGetProductBySlug(slug) {
    return await apiFetch(`/products/detail.php?slug=${slug}`);
}

async function apiGetCategories() {
    return await apiFetch('/products/categories.php');
}

/* ============================================
   Cart API
   ============================================ */

async function apiGetCart() {
    return await apiFetch('/cart/list.php');
}

async function apiAddToCart(productId, size, quantity = 1) {
    return await apiFetch('/cart/add.php', {
        method: 'POST',
        body: JSON.stringify({ product_id: productId, size, quantity })
    });
}

async function apiUpdateCart(cartItemId, quantity) {
    return await apiFetch('/cart/update.php', {
        method: 'PUT',
        body: JSON.stringify({ cart_item_id: cartItemId, quantity })
    });
}

async function apiRemoveFromCart(cartItemId) {
    return await apiFetch('/cart/remove.php', {
        method: 'DELETE',
        body: JSON.stringify({ cart_item_id: cartItemId })
    });
}

/* ============================================
   Orders API
   ============================================ */

async function apiCreateOrder(shippingData) {
    return await apiFetch('/orders/create.php', {
        method: 'POST',
        body: JSON.stringify(shippingData)
    });
}

async function apiGetOrders(filters = {}) {
    const params = new URLSearchParams();
    if (filters.status) params.set('status', filters.status);
    if (filters.page) params.set('page', filters.page);
    if (filters.limit) params.set('limit', filters.limit);

    const query = params.toString();
    return await apiFetch(`/orders/list.php${query ? '?' + query : ''}`);
}

async function apiGetOrderDetail(id) {
    return await apiFetch(`/orders/detail.php?id=${id}`);
}

/* ============================================
   Utility Helpers
   ============================================ */

function formatPrice(amount) {
    return '$' + parseFloat(amount).toFixed(2);
}

/**
 * Determine the base path relative to the site root.
 * Pages in /pages/ need '../' prefix, root pages use './'.
 */
function getBasePath() {
    const path = window.location.pathname;
    if (path.includes('/pages/')) {
        return '../';
    }
    return './';
}

/**
 * Get a URL parameter by name.
 */
function getParam(name) {
    const params = new URLSearchParams(window.location.search);
    return params.get(name);
}

/**
 * Truncate text to a max length with ellipsis.
 */
function truncate(text, maxLength = 60) {
    if (!text || text.length <= maxLength) return text;
    return text.substring(0, maxLength) + '...';
}

/**
 * Format a date string nicely.
 */
function formatDate(dateStr) {
    const d = new Date(dateStr);
    return d.toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric'
    });
}

/**
 * Capitalize first letter.
 */
function capitalize(str) {
    if (!str) return '';
    return str.charAt(0).toUpperCase() + str.slice(1);
}
