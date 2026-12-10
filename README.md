# VELORA — Beyond the Scent.

A luxury perfume e-commerce website built with PHP, MySQL, HTML, CSS, and JavaScript.

VELORA is a modern online fragrance store featuring an elegant shopping experience, product catalog, shopping cart, checkout system, and a dedicated administration dashboard.

## Preview

**VELORA — Luxury Fragrance Store**

A refined interface designed around minimalism, elegance, and a premium shopping experience.

## Features

### Customer Experience
- Elegant and responsive storefront
- Product catalog and product details
- Shopping cart management
- Product categories and filtering
- Favorites functionality
- Customer checkout form
- Order submission and confirmation

### Admin Dashboard
- Secure admin authentication
- Product management (Create, Read, Update, Delete)
- Inventory and stock management
- Order management and status updates
- Low-stock and out-of-stock alerts
- Sales reports
- CSV report exports
- Order details and customer information

## Tech Stack

| Technology | Purpose |
|---|---|
| PHP | Backend development |
| MySQL | Database management |
| HTML5 | Website structure |
| CSS3 | Styling and responsive design |
| JavaScript | Frontend interactions |
| PDO | Secure database operations |
| Git & GitHub | Version control |

## Project Structure

```text
VELORA/
│
├── admin/
│   ├── index.php
│   ├── login.php
│   ├── products.php
│   ├── product-create.php
│   ├── product-edit.php
│   ├── orders.php
│   ├── order-details.php
│   ├── reports.php
│   └── ...
│
├── assets/
│   ├── CSS/
│   │   └── style.css
│   ├── images/
│   └── js/
│       └── main.js
│
├── config/
│   └── products.php
│
├── cart.php
├── checkout.php
├── index.php
├── product.php
├── .htaccess
└── .gitignore
```

## Installation

### Requirements
- PHP 8.0 or later
- MySQL
- Apache
- XAMPP or another local PHP development environment

### Setup

1. Clone the repository:

```bash
git clone https://github.com/AmirRahimiyi/VELORA.git
```

2. Move the project folder into your local server directory.

3. Create a MySQL database named:

```text
velora_db
```

4. Import your database schema and required tables.

5. Configure your database connection locally in:

```text
config/database.php
```

6. Start Apache and MySQL.

7. Open the website:

```text
http://localhost/VELORA/
```

## Security

- PDO prepared statements
- Password hashing and verification
- CSRF protection
- Session-based admin authentication
- Server-side input validation
- Secure image upload validation
- Transaction-based order processing

## Project Status

**Version 1.0 — Initial Release**

VELORA is a completed portfolio project demonstrating full-stack web development with PHP and MySQL.

## Developer

**Amir Rahimi**

GitHub: [@AmirRahimiyi](https://github.com/AmirRahimiyi)

---

*VELORA — Beyond the Scent.*
