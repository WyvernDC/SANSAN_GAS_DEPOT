# Product Requirements Document (PRD)

## San-San Gas Depot — LPG Sales and Inventory Management System

| Document information | Details |
|---|---|
| Document type | Product Requirements Document |
| Version | 1.0 |
| Status | Draft for development |
| Product | San-San Gas Depot |
| Product category | Web-based sales, inventory, and operations management system |
| Target database | MySQL 8 / MariaDB 10.4+ |
| Storage engine | InnoDB |
| Character set | utf8mb4 |

---

## 1. Product Overview

San-San Gas Depot is a web-based system intended to centralize the daily operations of an LPG retail business. It provides a single application for managing products, stock quantities, customers, suppliers, sales records, supplier restocks, and operational reports.

The system replaces scattered or manual record-keeping with structured records stored in a relational database. It helps authorized staff record sales, monitor inventory movement, identify products that need replenishment, and review the business's sales history.

The application will include role-based access for the Owner, Staff, and Viewer. Database transactions will protect important operations so that related records are saved together or reverted when an operation fails.

## 2. Problem Statement

The depot needs a consistent way to manage its products and operational records. Relying on manual notes or disconnected records can make it difficult to:

- Know the current quantity of each LPG product and accessory.
- Identify products that have reached or fallen below their reorder levels.
- Record sales and determine which products were included in each sale.
- Track supplier deliveries and the quantities added to inventory.
- Review previous sales, restocks, and stock adjustments.
- Identify which staff member performed an operation.
- Produce daily sales and low-stock reports without manually combining records.

San-San Gas Depot will address these problems through a centralized web application backed by a relational database.

## 3. Product Goals

1. Centralize product, customer, supplier, sales, and inventory records.
2. Maintain accurate stock quantities as sales, restocks, voids, and adjustments are recorded.
3. Provide clear records of stock entering and leaving the depot.
4. Make daily sales activity and low-stock products easy to review.
5. Restrict application features according to the user's assigned role.
6. Preserve an audit trail for important changes and operational activities.
7. Demonstrate reliable database operations using transactions, stored procedures, triggers, and functions.

## 4. Success Metrics

The project will be considered successful when:

- Authorized users can sign in and access only the modules permitted by their roles.
- Product, customer, supplier, and user records can be created, viewed, updated, and managed.
- A completed sale creates its sale header and item records and updates inventory correctly.
- A failed sale does not leave incomplete sale records or an incorrect stock quantity.
- A restock creates the appropriate supplier-delivery records and increases inventory correctly.
- Voiding an eligible sale restores the related stock only once.
- The application displays a sales ledger, a daily sales report, and a low-stock report.
- Stock movements and relevant changes can be traced to their records and responsible users where available.
- All 12 required database objects are called through application features and can be demonstrated during testing.

## 5. Target Users and Roles

### 5.1 Owner

The Owner is responsible for overseeing the depot and maintaining the system.

**Proposed permissions:**
- View the dashboard and all reports.
- Manage user accounts and assign roles.
- Manage products, customers, and suppliers.
- Record sales and supplier restocks.
- Review the sales ledger and stock movement history.
- Void eligible sales.
- Review audit logs.

### 5.2 Staff

Staff members handle routine depot operations.

**Proposed permissions:**
- View operational dashboard information.
- View product availability.
- Manage customer records as permitted by the Owner.
- Record sales.
- Record supplier restocks.
- Review sales and stock records needed for daily work.
- They cannot manage Owner accounts or change system-level access settings.

### 5.3 Viewer

A Viewer needs access to information but does not perform operational changes.

**Proposed permissions:**
- View dashboard information.
- View products, customers, suppliers, sales records, inventory history, and reports.
- Export reports where the Owner permits it.
- Cannot create, edit, delete, restock, sell, or void records.

> Role permissions above are the proposed application policy. They should be confirmed by the project owner before final implementation.

## 6. Scope

### 6.1 In Scope

- User authentication and session management.
- Role-based access control for Owner, Staff, and Viewer.
- Dashboard with operational summaries.
- Product catalog management.
- Inventory quantity monitoring and stock movement history.
- Customer management.
- Supplier management.
- Sales recording through a point-of-sale (POS) interface.
- Sale details containing one or more product lines.
- Sales ledger with search and date/status filters.
- Sale voiding with inventory restoration.
- Supplier restock recording with one or more product lines.
- Daily sales reporting.
- Low-stock and reorder reporting.
- Audit history for selected changes.
- CSV export for the sales ledger and reports.
- Database transaction, stored procedure, trigger, and function integration.

### 6.2 Out of Scope

- Online ordering by customers.
- Customer-facing mobile application.
- Delivery dispatch and live driver tracking.
- Supplier portal or external supplier integrations.
- Multi-branch inventory synchronization.
- Barcode scanner or receipt-printer hardware integration.
- Automated SMS, email, or messaging notifications.
- Advanced accounting, payroll, and tax filing.

## 7. Functional Requirements

### 7.1 Authentication and User Management

**FR-01 — User sign-in**  
The system shall allow an active user to sign in using a unique username and password.

**FR-02 — Secure password storage**  
The system shall store password hashes rather than plain-text passwords.

**FR-03 — User status**  
The system shall prevent inactive accounts from signing in.

**FR-04 — User administration**  
Users with the required permission shall be able to create, view, update, activate, and deactivate user accounts and assign one of the supported roles: Owner, Staff, or Viewer.

**FR-05 — Session control**  
The system shall provide logout functionality and prevent unauthenticated users from opening protected modules.

### 7.2 Dashboard

**FR-06 — Operational summary**  
The dashboard shall present useful summary information, such as the number of active products, current inventory status, low-stock products, recent sales, and recent restocks.

**FR-07 — Navigation**  
The dashboard shall provide role-appropriate navigation to the modules available to the signed-in user.

### 7.3 Product Management

**FR-08 — Product records**  
Authorized users shall be able to create, view, and update product records.

**FR-09 — Product information**  
A product record shall support:
- SKU or product code.
- Product name.
- LPG size in kilograms.
- Product type: refill, new tank, or accessory.
- Selling unit price.
- Cost price.
- Current stock quantity.
- Reorder level.
- Product image path.
- Active/inactive status.
- Last updated date and time.

**FR-10 — Unique SKU**  
The system shall reject duplicate SKUs.

**FR-11 — Product deactivation**  
Products with historical sales or stock records should be deactivated instead of permanently deleted so that historical records remain understandable.

### 7.4 Inventory Management

**FR-12 — Current stock**  
The system shall display the current quantity available for each active product.

**FR-13 — Stock validation**  
The system shall prevent a sale from being completed when the requested quantity is greater than the available stock.

**FR-14 — Stock movement history**  
The system shall record inventory movements with the product, movement type, quantity, reference information, date, responsible user where available, and notes.

**FR-15 — Movement types**  
The system shall support the movement types defined in the database: sale, restock, void return, and adjustment.

**FR-16 — Low-stock identification**  
A product shall be considered low in stock when its current quantity is less than or equal to its configured reorder level.

**FR-17 — Stock adjustment**  
Authorized users shall be able to record an inventory adjustment with a quantity and an explanatory note. The operation shall preserve a stock movement record.

### 7.5 Customer Management

**FR-18 — Customer records**  
Authorized users shall be able to create, view, and update customer records.

**FR-19 — Customer information**  
A customer record shall support the customer's name, phone number, address, customer type, and creation date.

**FR-20 — Customer types**  
The system shall support Walk-in, Regular, and Reseller customer types.

**FR-21 — Walk-in sales**  
The system shall allow a sale to be recorded without selecting a registered customer. Such sales shall be identifiable as Walk-in sales in the ledger.

### 7.6 Supplier Management

**FR-22 — Supplier records**  
Authorized users shall be able to create, view, and update supplier records.

**FR-23 — Supplier information**  
A supplier record shall support supplier name, contact person, phone number, address, active/inactive status, and creation date.

**FR-24 — Supplier deactivation**  
The system shall allow a supplier to be deactivated without removing historical restock records.

### 7.7 Sales Recording (POS)

**FR-25 — POS interface**  
The system shall provide an interface for authorized staff to record a sale.

**FR-26 — Product selection**  
The POS shall allow the user to search for and select active products.

**FR-27 — Cart management**  
The POS shall allow the user to add multiple products to a sale, update quantities, and remove items before saving the sale.

**FR-28 — Sale calculations**  
The system shall calculate each line total, the subtotal, any permitted discount, and the final sale total using decimal-safe calculations.

**FR-29 — Sale validation**  
Before saving, the system shall validate that the cart contains at least one item, quantities are positive, products are active, and sufficient stock is available.

**FR-30 — Sale record**  
A completed sale shall have a unique invoice number, sale date and time, the responsible user, an optional customer, subtotal, discount, total amount, status, and associated sale-item records.

**FR-31 — Inventory deduction**  
After a sale is successfully recorded, the system shall deduct the sold quantities from inventory and create corresponding stock movement records.

**FR-32 — Atomic sale processing**  
The sale header, sale items, stock deductions, and stock movement records shall be treated as one atomic operation. If any required step fails, the operation shall be rolled back.

**FR-33 — Sale details**  
Authorized users shall be able to open a sale and review its invoice number, date, customer, staff member, product lines, quantities, unit prices, line totals, subtotal, discount, final total, and status.

### 7.8 Sales Ledger and Voiding

**FR-34 — Sales ledger**  
The system shall provide a ledger of sales with invoice number, date, customer, staff member, product details, quantities, totals, and status.

**FR-35 — Ledger search and filters**  
Users shall be able to search by invoice number or customer and filter by date range and sale status.

**FR-36 — Ledger export**  
Authorized users shall be able to export the filtered ledger to CSV.

**FR-37 — Sale voiding**  
Users with the required permission shall be able to void an eligible completed sale.

**FR-38 — Stock restoration**  
When a sale is voided, the system shall restore the quantities from its sale items and create corresponding void-return stock movement records.

**FR-39 — Prevent repeated voiding**  
The system shall prevent a sale that is already voided from being voided again.

**FR-40 — Void audit**  
The system shall record the sale status change in the audit history, including the responsible user where available.

### 7.9 Supplier Restocking

**FR-41 — Restock entry**  
Authorized users shall be able to record a delivery received from a supplier.

**FR-42 — Restock details**  
A restock shall contain the supplier, responsible user, date and time, total cost, and one or more restock item lines.

**FR-43 — Restock item details**  
Each restock item shall identify the product, received quantity, unit cost, and line total.

**FR-44 — Inventory increase**  
A successfully saved restock shall increase the stock quantity of each included product and create corresponding stock movement records.

**FR-45 — Atomic restocking**  
The restock header, restock items, product quantity updates, and stock movement records shall be committed together. If a required step fails, the operation shall be rolled back.

### 7.10 Reports and Audit History

**FR-46 — Daily sales report**  
The system shall generate a report for a selected date showing sale records, invoice number, customer, staff member, subtotal, discount, total, and status.

**FR-47 — Daily summary**  
The daily report shall provide the completed sales total, transaction count, and average sale value for the selected date.

**FR-48 — Low-stock report**  
The system shall list active products whose stock quantity is less than or equal to their reorder level.

**FR-49 — Reorder suggestion**  
The low-stock report shall display the current quantity, reorder level, and a suggested reorder quantity based on the configured product values.

**FR-50 — Audit history**  
Authorized users shall be able to review recorded changes, including the affected table and record, action, field, old value, new value, responsible user where available, and timestamp.

## 8. Business Rules

1. Each username and SKU must be unique.
2. Only active users may sign in.
3. Only authorized roles may perform create, update, restock, sale, or void operations.
4. Product stock quantity must never become negative.
5. Sale and restock quantities must be greater than zero.
6. A sale must contain at least one sale item.
7. A sale cannot include an inactive or nonexistent product.
8. A sale cannot reduce stock below zero.
9. A sale's line total is calculated from quantity multiplied by unit price.
10. The sale total is calculated from the subtotal less the permitted discount; the discount cannot make the final total negative.
11. A successful sale reduces inventory once for each sale item.
12. A successful restock increases inventory once for each restock item.
13. Voiding a completed sale restores the quantities originally deducted by that sale.
14. A voided sale cannot be voided again.
15. Low-stock status is based on each product's configured reorder level, not a single hard-coded quantity.
16. Historical sales and inventory records must remain available for reporting and audit purposes.
17. All money-related database values shall use DECIMAL data types rather than FLOAT or DOUBLE.
18. Important multi-step operations shall use database transactions so that incomplete operations do not leave inconsistent data.

## 9. Data Requirements and Database Structure

The relational database shall be named `sansan_gas_depot` and use MySQL 8 or MariaDB 10.4+ with InnoDB and utf8mb4.

### 9.1 Core Tables

| Table | Purpose | Main information |
|---|---|---|
| `users` | Application accounts | Username, password hash, full name, role, active status, creation date |
| `customers` | Customer directory | Name, phone, address, customer type, creation date |
| `suppliers` | Supplier directory | Supplier name, contact person, phone, address, active status |
| `products` | Product catalog and inventory | SKU, name, LPG size, type, prices, stock quantity, reorder level, image, active status |
| `sales` | Sale header | Invoice number, customer, staff user, sale date, subtotal, discount, total, status |
| `sale_items` | Products included in a sale | Sale, product, quantity, unit price, line total |
| `stock_movements` | Inventory movement history | Product, movement type, quantity, reference, user, date, notes |
| `restocks` | Supplier delivery header | Supplier, staff user, restock date, total cost |
| `restock_items` | Products included in a restock | Restock, product, quantity, unit cost, line total |
| `audit_logs` | Record of selected changes | Table, record, action, field, old/new values, user, timestamp |

### 9.2 Database View

`vw_sales_ledger` shall provide a combined ledger view by joining the sale header and item records with product, customer, and user information. The ledger screen and CSV export shall use this view where appropriate.

### 9.3 Relationship Requirements

- One user may process many sales.
- One customer may be associated with many sales; a sale may also be a Walk-in sale without a customer record.
- One sale contains one or more sale items.
- One product may appear in many sale items.
- One supplier may be associated with many restocks.
- One user may record many restocks.
- One restock contains one or more restock items.
- One product may appear in many restock items.
- One product may have many stock movement records.
- A user may be associated with many stock movement records.

## 10. Required Database Logic (12 Objects)

The project requires exactly 12 named database objects grouped into four categories. Each object must be connected to a real application feature and demonstrated through the user interface.

### 10.1 Transaction Workflows (3)

| Object / workflow | Application feature | Expected behavior |
|---|---|---|
| `txn_process_sale` | POS — Save Sale | Save the sale and its item lines, deduct stock, write stock movements, then commit. Roll back the complete operation if a required step fails. |
| `txn_restock_product` | Restocking — Save Restock | Save supplier delivery details, increase stock, record movements, then commit. Roll back if a required step fails. |
| `txn_void_sale` | Sales Ledger — Void Sale | Mark an eligible sale as voided, restore its sold quantities, write movement and audit records, then commit. Prevent repeat voiding. |

These workflows shall use transaction control such as `START TRANSACTION`, `COMMIT`, and `ROLLBACK` inside the relevant MySQL procedures. They are application workflows implemented with database transaction statements, not standalone `CREATE TRANSACTION` objects.

### 10.2 Stored Procedures (3)

| Stored procedure | Application feature | Expected behavior |
|---|---|---|
| `sp_process_sale` | POS — Save Sale | Validate the sales input and call the sale transaction workflow. |
| `sp_generate_daily_sales_report` | Reports — Daily Sales | Return sale details and summary statistics for a selected date. |
| `sp_low_stock_report` | Reports — Low Stock | Return active products at or below their reorder levels and show suggested reorder quantities. |

### 10.3 Triggers (3)

| Trigger | Database event | Expected behavior |
|---|---|---|
| `trg_sale_items_before_insert` | Before inserting a sale item | Validate product availability and quantity, reject insufficient stock, and calculate the line total. |
| `trg_sale_items_after_insert` | After inserting a sale item | Deduct the product quantity and create a sale stock movement record. |
| `trg_products_before_update` | Before updating a product | Reject invalid stock or price values and record relevant price changes in the audit log. |

### 10.4 Functions (3)

| Function | Application feature | Expected behavior |
|---|---|---|
| `fn_compute_line_total` | POS and restock calculations | Return quantity multiplied by unit price or unit cost, rounded to two decimal places. |
| `fn_is_low_stock` | Inventory and low-stock report | Return whether a product's stock quantity is less than or equal to its reorder level. |
| `fn_get_daily_total` | Daily sales report | Return the sum of completed sales for the selected date. |

### 10.5 Database Integration Requirements

- The application shall call the database objects through the relevant Save, Void, and Report actions.
- The application shall display success or failure messages returned by the database operation.
- A successful test shall demonstrate a committed operation.
- A failed validation or database operation shall demonstrate a rollback with no partial sale, restock, or void result.
- Stock shall only be deducted once. If `trg_sale_items_after_insert` performs the deduction, the calling procedure shall not also deduct the same quantity.
- Operations that read or update stock during sales should lock the relevant product rows during the transaction to reduce conflicts from simultaneous users.
- The application shall set the current application user context on the same database connection before invoking triggers that rely on `@app_user_id`.

## 11. User Interface Requirements

The system shall use a clear, consistent, responsive web interface suitable for a desktop or laptop used at the depot. The interface should prioritize quick access to common daily tasks.

### 11.1 Main Navigation

The navigation should provide access to the following modules according to the user's role:

- Dashboard
- POS / New Sale
- Sales Ledger
- Products
- Inventory / Stock Movements
- Customers
- Suppliers
- Restocking
- Reports
- User Management
- Audit Logs
- Logout

### 11.2 General Interface Behavior

- Forms shall show required fields and validation messages.
- Tables shall support search, sorting, and relevant filters.
- Destructive or irreversible actions shall require confirmation.
- Success and error messages shall explain the result of the attempted operation.
- Empty states shall explain when no records are available.
- The layout shall adapt to common desktop, tablet, and mobile screen widths.

## 12. Non-Functional Requirements

### 12.1 Security

- Passwords shall be securely hashed.
- All database queries that accept user input shall use prepared statements or equivalent parameter binding.
- The server shall validate user input; client-side validation alone is insufficient.
- Every protected route and action shall enforce role permissions on the server.
- Database credentials shall not be exposed in browser code or public files.
- Session identifiers shall be renewed after authentication and invalidated on logout.

### 12.2 Data Integrity

- Related operational tables shall use foreign keys where appropriate.
- Transactional tables shall use InnoDB.
- Database constraints and server-side validation shall reject invalid quantities and values.
- A failed multi-step operation shall not leave partial records or incorrect inventory.
- Historical records shall be retained when products, suppliers, or users are deactivated.

### 12.3 Performance

The following are proposed project targets for a local deployment with a normal academic demonstration dataset:

- Common pages should load within approximately 3 seconds.
- Product and customer searches should return results within approximately 2 seconds.
- Standard daily and low-stock reports should return within approximately 5 seconds.
- Long tables should use pagination rather than loading an unlimited number of records at once.

### 12.4 Reliability and Usability

- The system shall provide understandable validation and error messages.
- The system shall preserve data after a successful database commit.
- The application shall not report success before the database operation completes successfully.
- The interface shall use consistent field labels, date formats, and number formats.

### 12.5 Maintainability

- Application code shall be organized by module or responsibility.
- Database connection settings shall be stored outside publicly accessible application code.
- Database creation scripts and required objects shall be version-controlled with the project.
- Important database operations shall have clear names and documented input/output behavior.

## 13. Key User Workflows

### 13.1 Record a Sale

1. Staff signs in.
2. Staff opens the POS module.
3. Staff selects a registered customer or chooses Walk-in.
4. Staff searches for products and adds one or more items to the cart.
5. The system displays available stock and calculates line totals, subtotal, discount, and final total.
6. Staff reviews the cart and submits the sale.
7. The server validates the request and calls the sale database workflow.
8. The database records the sale and its items, deducts stock, records stock movements, and commits the transaction.
9. The application displays the generated invoice number and sale summary.

### 13.2 Record a Supplier Restock

1. Staff opens the Restocking module.
2. Staff selects the supplier.
3. Staff adds one or more delivered products, quantities, and unit costs.
4. The system calculates line totals and the restock total cost.
5. Staff submits the restock.
6. The database records the restock and its item lines, increases product quantities, records stock movements, and commits the transaction.
7. The application displays the restock confirmation.

### 13.3 Void a Sale

1. An authorized user opens the Sales Ledger.
2. The user searches for and opens a completed sale.
3. The user selects the Void action and confirms it.
4. The database verifies that the sale exists and has not already been voided.
5. The database restores the quantities from the sale items, records stock movements, updates the sale status, writes an audit record, and commits the transaction.
6. The ledger displays the updated voided status.

### 13.4 Review Low Stock

1. An authorized user opens Reports.
2. The user selects Low Stock.
3. The system calls `sp_low_stock_report`.
4. The report displays products at or below their reorder level, current stock, reorder level, and suggested reorder quantity.

## 14. Acceptance Criteria

The MVP is acceptable when all of the following can be demonstrated:

- [ ] A user can sign in, sign out, and access role-authorized modules.
- [ ] Owner, Staff, and Viewer roles have distinct access permissions.
- [ ] Product records can be created, viewed, updated, searched, and deactivated.
- [ ] Customer and supplier records can be managed.
- [ ] Current stock quantities are displayed accurately.
- [ ] A POS sale can contain multiple product lines.
- [ ] A successful sale creates the expected sale and sale-item records.
- [ ] Each sale item reduces the corresponding product stock exactly once.
- [ ] A failed sale due to invalid quantity or insufficient stock leaves no partial sale and does not change inventory.
- [ ] Stock movement records are created for sales and restocks.
- [ ] A restock can contain multiple product lines and increases each product's stock correctly.
- [ ] A failed restock leaves no partial restock and does not change inventory.
- [ ] A completed sale can be voided by an authorized user.
- [ ] Voiding restores the sold quantities and cannot be repeated for the same sale.
- [ ] The sales ledger can be searched, filtered, and exported to CSV.
- [ ] The daily sales report shows the selected day's records and summary.
- [ ] The low-stock report identifies products using their configured reorder levels.
- [ ] Relevant changes can be reviewed in the audit log.
- [ ] The 3 transaction workflows, 3 stored procedures, 3 triggers, and 3 functions are invoked by application features.
- [ ] Testing demonstrates both a successful COMMIT and a failed ROLLBACK.

## 15. Assumptions and Constraints

- The system is intended initially for one LPG depot location.
- The initial database target is MySQL 8 or MariaDB 10.4+ using InnoDB.
- The supplied schema uses XAMPP as a possible local development environment; the final web framework and deployment configuration must match the implementation selected by the development team.
- Each completed sale is associated with a staff user and may optionally be associated with a customer.
- The database supports product quantities as integer values. Fractional inventory quantities would require a schema and validation change.
- The initial database draft has single-product input parameters in `txn_process_sale` and `sp_process_sale`, and single-product input parameters in `txn_restock_product`. To meet the POS and restock requirements for multiple item lines, the implementation must update these interfaces to accept a collection of lines or use another approach that keeps all lines within one transaction.
- The current sale-item trigger performs the stock deduction. The transaction workflow must not repeat that deduction.
- The current triggers use `@app_user_id` for user attribution. The application must set that variable for the active database connection before invoking the related operations.
- Role permissions in this PRD are proposed behavior and should be finalized before implementation.

## 16. Suggested Development Phases

### Phase 1 — Foundation
- Set up the project and database connection.
- Create the database schema and seed initial Owner account.
- Implement sign-in, logout, session handling, and role authorization.
- Build shared layout and navigation.

### Phase 2 — Master Data
- Implement product management.
- Implement customer management.
- Implement supplier management.
- Implement user management and role restrictions.

### Phase 3 — Inventory Operations
- Implement stock movement history.
- Implement supplier restocking.
- Integrate `txn_restock_product` and the relevant database logic.
- Implement inventory adjustments and low-stock indicators.

### Phase 4 — Sales Operations
- Implement the POS cart and multi-item sale workflow.
- Integrate `sp_process_sale` and `txn_process_sale`.
- Integrate the sale-item triggers and line-total function.
- Implement the sales ledger and sale voiding.

### Phase 5 — Reports and Audit
- Implement the daily sales report.
- Implement the low-stock report.
- Implement CSV export.
- Implement audit log viewing.

### Phase 6 — Testing and Demonstration
- Test all CRUD features and role restrictions.
- Test successful sale, restock, and void operations.
- Test invalid inputs and insufficient stock.
- Demonstrate transaction COMMIT and ROLLBACK behavior.
- Verify that all 12 database objects are invoked from the web application.

## 17. Definition of Done

The project is complete when the application implements the in-scope modules, the database contains the required tables and view, all 12 required database objects are integrated with real application actions, the acceptance criteria have been tested, and the development team can demonstrate the main workflows and transaction outcomes.

---

**End of Document**
