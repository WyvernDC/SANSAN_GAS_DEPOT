# SANSAN GAS DEPOT

Local PHP 8 + MariaDB/MySQL LPG sales and inventory system.

## Requirements

- XAMPP with Apache, PHP 8, and MariaDB/MySQL
- Modern browser
- Localhost access only

## Install

1. Copy the project folder anywhere under `C:\xampp\htdocs\` (any folder name works; links are built from the folder's location, or set `base_url` in `config/config.php`).
2. Start Apache and MySQL in XAMPP.
3. Open `http://localhost/<your-folder>/install.php`.
4. Enter database credentials and business settings, then run the installer.

The installer locks itself once `config/config.php` exists: opening it again shows "Already installed" and changes nothing. To reinstall, delete `config/config.php` first. Pointing it at an existing database keeps that data and its passwords; it only adds missing tables.

The installer adds the activity log table and applies `database/upgrade.sql` to existing databases. To switch an existing database to the six LPG products, run `database/lpg_products.sql`; older products are hidden, not deleted, so sales history stays.

For manual setup, copy `config/config.sample.php` to `config/config.php`, set the values, then create/import `database/schema.sql` into a fresh install. It contains both the database structure and starter data, and drops/recreates `sansan_gas_depot`; do not import it over a database containing data.

## Pages

| Page | Who |
|---|---|
| Landing page: today's prices, about, the depot (hours, open or closed), gas safety, questions, contact support (`index.php`) | Everyone |
| Sign in / sign up | Everyone |
| My orders: a member's own orders and receipts (`modules/ledger.php`) | Members |
| Dashboard: depot figures and 30-day sales graph, or a member's own orders and spending | Signed in |
| Members: search, add, edit, activate/deactivate (`modules/users/`) | Admin (owner) |
| Activity log: logins, sales, voids, restocks, member changes (`modules/activity/`) | Admin sees all; members see their own |

Landing page text (tagline, intro, hours, hotline, address, email) can be changed in `config/config.php` under a `landing` array. Set `open_hour` and `close_hour` (24-hour) for the open/closed sign in the header.

Product photos live in `assets/img/products/`. The ones shipped are placeholders; upload your own per product in Products and stock > Edit.

## Default logins

| Account | Username | Password | Role |
|---|---|---|---|
| Owner | `owner` | `Sansan@123` | owner |
| Customer | `customer` | `Sansan@123` | viewer (member: own orders and receipts, no POS) |
| Customer registration | Public `/register.php` | User-selected password | viewer (member, no POS) |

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
