# Inventory Management System

A web application for tracking products, warehouses, suppliers and customer orders, built for the
Introduction to Database Systems and Lab course at Auburn University at Montgomery.

Customers can register and log in, browse products, place orders and review their order history.
Stock, warehouse and supplier data is available on dedicated pages and through a REST API.

## Tech stack

| Layer | Technology |
|---|---|
| Languages | PHP 8, SQL (MySQL dialect), HTML5, CSS3 |
| Framework | None (plain PHP with the `mysqli` extension) |
| Database | MySQL (also works with the MariaDB bundled in XAMPP) |
| Web server | Apache (XAMPP) |

## Features

- Customer registration and login with hashed passwords and PHP sessions
- Dashboard with stock totals, recent orders and restock alerts
- Product search and category filter, with stock levels and prices
- Order placement that deducts stock from warehouses inside a database transaction
- Order history with per-order detail
- Read-only inventory, warehouse and supplier views
- REST API for products, customers, orders, inventory, warehouses and suppliers

## Database

Eight tables: `customer`, `suppliers`, `warehouse`, `products`, `orders`, `order_items`,
`supplier_products`, `inventory`.

| Relationship | Between | Cardinality |
|---|---|---|
| places | customer and orders | one to many |
| has | orders and products | many to many (via `order_items`) |
| supplies | suppliers and products | many to many (via `supplier_products`) |
| stores | warehouse and products | many to many (via `inventory`) |

<!-- Add your ERD image to docs/ and uncomment the next line -->
<!-- ![ERD](docs/erd.png) -->

## Repository structure

```
inventory-management-system/
├── app/                      PHP application (pages, API, stylesheet)
│   ├── api.php               REST API
│   ├── db_connection.example.php
│   └── ...
├── database/
│   ├── schema.sql            Creates inventory_db and all tables
│   ├── data/                 Sample data, one file per table (load in order 01 to 08)
│   └── set_test_passwords.sql
├── docs/
│   └── screenshots/          UI screenshots for this README and the report
├── .gitignore
└── README.md
```

## Getting started

1. Install [XAMPP](https://www.apachefriends.org/) and start **Apache** and **MySQL**.
2. Copy the `app/` folder into XAMPP's `htdocs` directory (for example `C:\xampp\htdocs\inventory_app`).
3. In that copy, duplicate `db_connection.example.php` as `db_connection.php` and enter your MySQL password.
4. In MySQL Workbench (or phpMyAdmin), run the scripts in this order:
   1. `database/schema.sql`
   2. `database/data/01_customer.sql` through `08_order_items.sql`
   3. `database/set_test_passwords.sql`
5. Open `http://localhost/inventory_app/` in a browser.

**Test login:** any sample customer email, for example `mei.jenkins1@example.com`, with the password `password123`.

## REST API

Endpoint format: `app/api.php?resource=NAME[&id=NUMBER]`. Request and response bodies are JSON.

| Resource | Methods |
|---|---|
| `products` | GET, POST, PUT, DELETE |
| `customers` | GET, POST, PUT, DELETE |
| `orders` | GET, POST |
| `inventory` | GET, PUT |
| `warehouses`, `suppliers` | GET |

Reading products, inventory, warehouses and suppliers is open. Everything else needs the header
`X-API-Key` (the demo key is set at the top of `api.php`; change it before deploying anywhere public).

Example:

```
GET  http://localhost/inventory_app/api.php?resource=products&id=3

POST http://localhost/inventory_app/api.php?resource=orders
X-API-Key: inventory-demo-key
{"customer_id": 1, "items": [{"product_id": 3, "quantity": 2}]}
```

## Screenshots

<!-- Save screenshots in docs/screenshots/ and update the file names below -->
<!-- ![Login page](docs/screenshots/Screenshot 2026-12-05 233611.png) -->
<!-- ![Dashboard](docs/screenshots/Screenshot 2026-12-05 233638.png) -->

## Known limitations

- Products have no price column; a product's price is the highest `unit_price` ever charged for it.
- No staff or admin role, no order cancellation, no CSRF tokens.

## Author

Jeffrey Washington, Auburn University at Montgomery
