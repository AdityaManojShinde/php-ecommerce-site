/**
 * Profile Page - View and edit user profile.
 */

document.addEventListener('DOMContentLoaded', () => {
    if (!requireAuth()) return;
    loadProfile();
});

async function loadProfile() {
    const container = document.getElementById('profile-content');

    try {
        const data = await apiGetProfile();
        const user = data.user;

        container.innerHTML = `
            <form id="profile-form">
                <div class="form-group">
                    <label for="name">Full Name</label>
                    <input type="text" id="name" value="${user.name}" required>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <div class="email-display">${user.email}</div>
                </div>
                <div class="form-group">
                    <label for="phone">Phone</label>
                    <input type="text" id="phone" value="${user.phone || ''}" placeholder="Your phone number">
                </div>
                <div class="form-group">
                    <label for="address">Address</label>
                    <input type="text" id="address" value="${user.address || ''}" placeholder="Street address">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="city">City</label>
                        <input type="text" id="city" value="${user.city || ''}" placeholder="City">
                    </div>
                    <div class="form-group">
                        <label for="state">State</label>
                        <input type="text" id="state" value="${user.state || ''}" placeholder="State">
                    </div>
                </div>
                <div class="form-group">
                    <label for="zip">ZIP Code</label>
                    <input type="text" id="zip" value="${user.zip || ''}" placeholder="ZIP code">
                </div>
                <button type="submit" class="btn-save" id="save-btn">Save Changes</button>
            </form>
            <p class="profile-meta">Member since ${formatDate(user.created_at)}</p>
        `;

        document.getElementById('profile-form').addEventListener('submit', handleSave);
    } catch (err) {
        container.innerHTML = `<p style="color:var(--color-danger)">${err.message}</p>`;
    }
}

async function handleSave(e) {
    e.preventDefault();

    const btn = document.getElementById('save-btn');
    btn.disabled = true;
    btn.textContent = 'Saving...';

    const profileData = {
        name: document.getElementById('name').value.trim(),
        phone: document.getElementById('phone').value.trim(),
        address: document.getElementById('address').value.trim(),
        city: document.getElementById('city').value.trim(),
        state: document.getElementById('state').value.trim(),
        zip: document.getElementById('zip').value.trim()
    };

    try {
        const data = await apiUpdateProfile(profileData);
        // Update stored user name
        const user = getUser();
        if (user) {
            user.name = data.user.name;
            setUser(user);
        }
        showToast('Profile updated!', 'success');
    } catch (err) {
        showToast(err.message, 'error');
    } finally {
        btn.disabled = false;
        btn.textContent = 'Save Changes';
    }
}
