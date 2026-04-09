# Shoefy – Minimal E‑Commerce Shoe Store

A lightweight full‑stack example of an online shoe shop built with **PHP + SQLite** on the backend and **HTML/CSS/JavaScript** on the frontend. The project demonstrates a clean, modular architecture, a simple REST‑style API, and a modern, responsive UI (modern & minimal design with a blue accent).

---

## 📂 Project Structure

```
php-ecommerce-site/
├─ backend/                 # PHP backend (API)
│   ├─ api/                 # 14 endpoint scripts (auth, products, cart, orders)
│   │   ├─ auth/            # register, login, profile, update‑profile
│   │   ├─ cart/            # add, list, update, remove
│   │   ├─ orders/          # create, list, detail
│   │   └─ products/        # list, detail, categories
│   ├─ config/              # cors.php, database.php (PDO singleton)
│   ├─ database/            # schema.sql & seed.php (SQLite seed data)
│   ├─ helpers/             # response.php, validate.php
│   ├─ middleware/          # auth.php (token validation)
│   └─ init.php             # initialise DB from schema.sql
├─ css/                     # Global stylesheet (style.css)
├─ images/                  # Category shoe images (sneakers.png, running_shoe.png, formal.png, casual.png)
├─ js/                     # Front‑end logic
│   ├─ api.js               # API wrapper, token handling, helpers
│   ├─ app.js               # Navbar, footer, toast, cart badge, helpers
│   ├─ home.js              # Homepage – hero, categories, trending
│   ├─ shop.js              # Shop page – filters, search, pagination
│   ├─ product.js           # Product detail – size picker, add‑to‑cart
│   ├─ cart.js              # Cart UI – qty controls, remove, checkout link
│   ├─ checkout.js          # Checkout form, order creation
│   ├─ auth.js              # Login & registration handling
│   ├─ orders.js            # My‑orders page – status filter, pagination
│   ├─ order-detail.js      # Single order view
│   └─ profile.js           # User profile view/edit
├─ pages/                  # HTML pages (except index.html)
│   ├─ cart.html
│   ├─ checkout.html
│   ├─ login.html
│   ├─ order-detail.html
│   ├─ orders.html
│   ├─ product.html
│   ├─ profile.html
│   ├─ register.html
│   └─ shop.html
├─ index.html               # Home page (hero, categories, trending)
└─ README.md                # ← you are reading it now!
```

---

## ⚙️ Backend (PHP + SQLite)

### Database

- **SQLite** file: `backend/database/shoefy.db`
- **Schema** (`schema.sql`):
  - `users`, `sessions` (token auth)
  - `categories`, `products`
  - `cart_items`
  - `orders`, `order_items`
- **Seed data** (`seed.php`): creates four categories (Sneakers, Running, Formal, Casual) and 10 sample shoes. Each product now uses the real images located in `images/` (e.g. `images/sneakers.png`).

### API Endpoints (all under `/backend/api/`)

| Area         | Method | Endpoint                   | Purpose                                                                                 |
| ------------ | ------ | -------------------------- | --------------------------------------------------------------------------------------- |
| **Auth**     | POST   | `/auth/register.php`       | Register a new user – returns JWT‑like token                                            |
|              | POST   | `/auth/login.php`          | Login – returns token                                                                   |
|              | GET    | `/auth/profile.php`        | Retrieve current user profile                                                           |
|              | PUT    | `/auth/update-profile.php` | Update name/phone/address etc.                                                          |
| **Products** | GET    | `/products/list.php`       | List products with filters (`category`, `brand`, `search`, `price`, `sort`, pagination) |
|              | GET    | `/products/detail.php`     | Single product by `id` or `slug`                                                        |
|              | GET    | `/products/categories.php` | List all categories with product counts                                                 |
| **Cart**     | GET    | `/cart/list.php`           | Get authenticated user's cart                                                           |
|              | POST   | `/cart/add.php`            | Add product (size + qty)                                                                |
|              | PUT    | `/cart/update.php`         | Change quantity                                                                         |
|              | DELETE | `/cart/remove.php`         | Remove item                                                                             |
| **Orders**   | POST   | `/orders/create.php`       | Checkout – creates order from cart, reduces stock                                       |
|              | GET    | `/orders/list.php`         | List user's orders (filter by status)                                                   |
|              | GET    | `/orders/detail.php`       | Full order detail                                                                       |

All endpoints return JSON with the standard structure:

```json
{ "success": true, "data": { … } }
```

Errors use `"success": false` and a `message` field.

### How it works

1. **`init.php`** runs once to create the SQLite DB and apply `schema.sql`.
2. **`seed.php`** populates categories, products and links each product to its category image.
3. **`auth.php`** middleware validates the `Authorization: Bearer <token>` header, loads the user and checks token expiry.
4. CRUD operations are performed with prepared statements – no raw SQL concatenation.

---

## 🎨 Frontend (HTML / CSS / JS)

### Design

- **Modern & minimal** – white background, primary accent **blue** (`#2563eb`).
- Responsive grid layout, card‑based product display, smooth hover effects.
- Toast notifications for success / error feedback.

### Core JS modules

| File              | Responsibility                                                                                              |
| ----------------- | ----------------------------------------------------------------------------------------------------------- |
| `api.js`          | Central API wrapper, token storage (`localStorage`), helper utilities (`formatPrice`, `getParam`, etc.)     |
| `app.js`          | Renders navbar (logo, nav links, cart badge, auth‑aware menu), footer, global toast, `requireAuth()` helper |
| `home.js`         | Loads categories & trending products on the home page                                                       |
| `shop.js`         | Handles category filters, price range, search, sort, pagination                                             |
| `product.js`      | Shows product details, size selection, quantity, add‑to‑cart                                                |
| `cart.js`         | Cart view – qty +/- controls, remove, cart summary                                                          |
| `checkout.js`     | Shipping form, payment method, order creation                                                               |
| `auth.js`         | Login & registration form submission                                                                        |
| `orders.js`       | My‑orders list with status filter and pagination                                                            |
| `order-detail.js` | Detailed view of a single order                                                                             |
| `profile.js`      | View / edit user profile                                                                                    |

All pages include `api.js` then `app.js` (shared UI) followed by the page‑specific script.

### Pages

- `index.html` – hero banner, category cards, trending products.
- `pages/shop.html` – full catalog with sidebar filters and pagination.
- `pages/product.html` – product detail, size picker, add‑to‑cart.
- `pages/cart.html` – cart overview, qty updates, remove items.
- `pages/checkout.html` – shipping address + payment, place order.
- `pages/orders.html` – list of orders, status filter.
- `pages/order-detail.html` – detailed order view.
- `pages/profile.html` – view / edit profile.
- `pages/login.html` & `pages/register.html` – authentication.

All images are referenced relative to the site root (e.g. `images/sneakers.png`). The frontend automatically prefixes with `../` when a page lives inside the `pages/` folder – handled by `getBasePath()` in `api.js`.

---

## 🚀 Getting Started

### Prerequisites

- PHP 8.5+ (or any recent PHP version with SQLite extension enabled)
- Git (optional, for cloning)
- A modern browser (Chrome, Firefox, Edge, Safari)

### Installation

```bash
# Clone (or copy) the project
git clone <repo‑url> php-ecommerce-site
cd php-ecommerce-site

# Install SQLite extension if not present (already enabled in the repository)
# php -m | grep sqlite   # should show pdo_sqlite and sqlite3

# Initialise the DB
php backend/init.php

# Populate seed data (categories, products, images)
php backend/database/seed.php
```

The SQLite file `backend/database/shoefy.db` will be created and filled.

### Run the Development Server

```bash
php -S localhost:8000
```

Open <http://localhost:8000> in a browser.

### Quick Test Flow

1. **Register** a new user (`/pages/register.html`).
2. **Browse** products via the Shop page or home‑page cards.
3. **Add** a shoe to the cart (choose size, quantity).
4. **View** the cart, adjust quantities, then **checkout**.
5. After placing the order you can see it in **My Orders**.
6. **Edit** your profile on the Profile page.

---

## 🛠️ Development & Extensibility

- **Add new API routes** – create a new file under `backend/api/`, include `config/cors.php`, `config/database.php`, and `helpers/response.php`. Use `apiFetch` in `api.js` to call it.
- **New UI pages** – add an HTML file in `pages/`, a corresponding JS module, and register any navigation links in `app.js`.
- **Styling** – extend `css/style.css` or add component‑specific CSS inside the page `<style>` blocks.
- **Authentication** – token handling is centralised in `api.js`; any new protected endpoint should check the token via the `Authorization` header.

---

## 📄 License & Credits

- This example project is released under the **MIT License** – feel free to copy, modify, and use it in your own projects.
- Shoe images are located in the `images/` folder and are used under the appropriate category.
- This Project was Created By **Aditya Shinde**

---

Enjoy building with Shoefy! 🚀
