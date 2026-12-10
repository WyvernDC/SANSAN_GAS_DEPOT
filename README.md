# SANSAN GAS DEPOT

Local PHP 8 + MariaDB/MySQL LPG sales and inventory system.

## Requirements

- XAMPP with Apache, PHP 8, and MariaDB/MySQL
- Modern browser
- Localhost access only

## Install

1. Copy the project folder to `C:\xampp\htdocs\sansan-gas-depot`.
2. Start Apache and MySQL in XAMPP.
3. Open `http://localhost/sansan-gas-depot/install.php`.
4. Enter database credentials and business settings, then run the installer.
5. Delete `install.php` after a successful installation.

For manual setup, copy `config/config.sample.php` to `config/config.php`, set the values, create/import `database/schema.sql`, then import `database/seed.sql`.

## Default logins

| Account | Username | Password | Role |
|---|---|---|---|
| Owner | `owner` | `Sansan@123` | owner |
| Customer | `customer` | `Sansan@123` | viewer with POS access |
| Customer registration | Public `/register.php` | User-selected password | viewer with POS access |

## Database objects

| Object | UI entry |
|---|---|
| `txn_process_sale` | POS Save Sale |
| `txn_restock_product` | Restock Save |
| `txn_void_sale` | Ledger / Void Sale |
| `sp_process_sale` | POS Save Sale |
| `sp_generate_daily_sales_report` | Daily report |
| `sp_low_stock_report` | Low-stock report |
| `trg_sale_items_before_insert` | POS sale item insert |
| `trg_sale_items_after_insert` | POS sale item insert |
| `trg_products_before_update` | Inventory price update |
| `fn_compute_line_total` | POS / stored procedures |
| `fn_get_daily_total` | Daily report |
| `fn_is_low_stock` | Low-stock report |

Screenshots:

![Dashboard placeholder](screenshots/dashboard.png)
![POS placeholder](screenshots/pos.png)
