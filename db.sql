-- =====================================================================
-- SANSAN GAS DEPOT - LPG Sales & Inventory Management System
-- Database : MySQL 8 / MariaDB 10.4+  (XAMPP)
-- Engine   : InnoDB, utf8mb4
-- Import   : phpMyAdmin > Import, or  mysql -u root < schema.sql
-- =====================================================================

DROP DATABASE IF EXISTS sansan_gas_depot;
CREATE DATABASE sansan_gas_depot
  CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE sansan_gas_depot;

SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
-- 1. USERS
-- ---------------------------------------------------------------------
CREATE TABLE users (
  user_id       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username      VARCHAR(50)  NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  full_name     VARCHAR(100) NOT NULL,
  role          ENUM('owner','staff','viewer') NOT NULL DEFAULT 'viewer',
  is_active     TINYINT(1)   NOT NULL DEFAULT 1,
  created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_users_role (role)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 2. CUSTOMERS
-- ---------------------------------------------------------------------
CREATE TABLE customers (
  customer_id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name     VARCHAR(100) NOT NULL,
  phone         VARCHAR(20)  NULL,
  address       VARCHAR(255) NULL,
  customer_type ENUM('walk_in','regular','reseller') NOT NULL DEFAULT 'walk_in',
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_customers_name (full_name)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 3. SUPPLIERS
-- ---------------------------------------------------------------------
CREATE TABLE suppliers (
  supplier_id    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  supplier_name  VARCHAR(100) NOT NULL,
  contact_person VARCHAR(100) NULL,
  phone          VARCHAR(20)  NULL,
  address        VARCHAR(255) NULL,
  is_active      TINYINT(1) NOT NULL DEFAULT 1,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 4. PRODUCTS  (inventory)
-- ---------------------------------------------------------------------
CREATE TABLE products (
  product_id    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  sku           VARCHAR(30)  NOT NULL UNIQUE,
  product_name  VARCHAR(100) NOT NULL,
  size_kg       DECIMAL(6,2) NOT NULL,
  product_type  ENUM('refill','new_tank','accessory') NOT NULL DEFAULT 'refill',
  unit_price    DECIMAL(10,2) NOT NULL CHECK (unit_price >= 0),
  cost_price    DECIMAL(10,2) NOT NULL DEFAULT 0 CHECK (cost_price >= 0),
  stock_qty     INT NOT NULL DEFAULT 0 CHECK (stock_qty >= 0),
  reorder_level INT NOT NULL DEFAULT 5 CHECK (reorder_level >= 0),
  image_path    VARCHAR(255) NOT NULL DEFAULT 'assets/img/placeholder.png',
  is_active     TINYINT(1) NOT NULL DEFAULT 1,
  updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
                ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_products_name  (product_name),
  INDEX idx_products_stock (stock_qty)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 5. SALES (header)
-- ---------------------------------------------------------------------
CREATE TABLE sales (
  sale_id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  invoice_no      VARCHAR(25) NOT NULL UNIQUE,
  customer_id     INT UNSIGNED NULL,
  user_id         INT UNSIGNED NOT NULL,
  sale_date       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  subtotal        DECIMAL(12,2) NOT NULL DEFAULT 0,
  discount        DECIMAL(12,2) NOT NULL DEFAULT 0 CHECK (discount >= 0),
  total_amount    DECIMAL(12,2) NOT NULL DEFAULT 0,
  payment_method  ENUM('cash','gcash','utang') NOT NULL DEFAULT 'cash',
  amount_tendered DECIMAL(12,2) NOT NULL DEFAULT 0,
  change_due      DECIMAL(12,2) NOT NULL DEFAULT 0,
  status          ENUM('completed','voided') NOT NULL DEFAULT 'completed',
  CONSTRAINT fk_sales_customer FOREIGN KEY (customer_id)
    REFERENCES customers(customer_id) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_sales_user FOREIGN KEY (user_id)
    REFERENCES users(user_id) ON DELETE RESTRICT ON UPDATE CASCADE,
  INDEX idx_sales_date   (sale_date),
  INDEX idx_sales_status (status)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 6. SALE ITEMS (detail)
-- ---------------------------------------------------------------------
CREATE TABLE sale_items (
  sale_item_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  sale_id      INT UNSIGNED NOT NULL,
  product_id   INT UNSIGNED NOT NULL,
  qty          INT NOT NULL CHECK (qty > 0),
  unit_price   DECIMAL(10,2) NOT NULL,
  line_total   DECIMAL(12,2) NOT NULL DEFAULT 0,
  CONSTRAINT fk_items_sale FOREIGN KEY (sale_id)
    REFERENCES sales(sale_id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_items_product FOREIGN KEY (product_id)
    REFERENCES products(product_id) ON DELETE RESTRICT ON UPDATE CASCADE,
  INDEX idx_items_sale    (sale_id),
  INDEX idx_items_product (product_id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 7. STOCK MOVEMENTS (audit trail of every in/out)
-- ---------------------------------------------------------------------
CREATE TABLE stock_movements (
  movement_id    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id     INT UNSIGNED NOT NULL,
  movement_type  ENUM('sale','restock','void_return','adjustment') NOT NULL,
  qty            INT NOT NULL,
  reference_table VARCHAR(30) NULL,
  reference_id   INT UNSIGNED NULL,
  user_id        INT UNSIGNED NULL,
  movement_date  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  notes          VARCHAR(255) NULL,
  CONSTRAINT fk_mov_product FOREIGN KEY (product_id)
    REFERENCES products(product_id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_mov_user FOREIGN KEY (user_id)
    REFERENCES users(user_id) ON DELETE SET NULL ON UPDATE CASCADE,
  INDEX idx_mov_product (product_id),
  INDEX idx_mov_date    (movement_date)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 8. RESTOCKS (supplier deliveries)
-- ---------------------------------------------------------------------
CREATE TABLE restocks (
  restock_id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  supplier_id  INT UNSIGNED NOT NULL,
  user_id      INT UNSIGNED NOT NULL,
  restock_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  total_cost   DECIMAL(12,2) NOT NULL DEFAULT 0,
  CONSTRAINT fk_restock_supplier FOREIGN KEY (supplier_id)
    REFERENCES suppliers(supplier_id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_restock_user FOREIGN KEY (user_id)
    REFERENCES users(user_id) ON DELETE RESTRICT ON UPDATE CASCADE,
  INDEX idx_restock_date (restock_date)
) ENGINE=InnoDB;

CREATE TABLE restock_items (
  restock_item_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  restock_id      INT UNSIGNED NOT NULL,
  product_id      INT UNSIGNED NOT NULL,
  qty             INT NOT NULL CHECK (qty > 0),
  unit_cost       DECIMAL(10,2) NOT NULL DEFAULT 0,
  line_total      DECIMAL(12,2) NOT NULL DEFAULT 0,
  CONSTRAINT fk_ritems_restock FOREIGN KEY (restock_id)
    REFERENCES restocks(restock_id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_ritems_product FOREIGN KEY (product_id)
    REFERENCES products(product_id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 9. AUDIT LOGS (written by triggers)
-- ---------------------------------------------------------------------
CREATE TABLE audit_logs (
  log_id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  table_name VARCHAR(50) NOT NULL,
  record_id  INT UNSIGNED NOT NULL,
  action     ENUM('INSERT','UPDATE','DELETE') NOT NULL,
  field_name VARCHAR(50) NULL,
  old_value  VARCHAR(255) NULL,
  new_value  VARCHAR(255) NULL,
  changed_by INT UNSIGNED NULL,
  changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_audit_table (table_name, record_id),
  INDEX idx_audit_date  (changed_at)
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- 10. LEDGER VIEW (used by the ledger screen & CSV export)
-- ---------------------------------------------------------------------
CREATE VIEW vw_sales_ledger AS
SELECT s.sale_id,
       s.invoice_no,
       DATE(s.sale_date)                        AS sale_date,
       s.sale_date                              AS sold_at,
       COALESCE(c.full_name,'Walk-in')          AS customer_name,
       u.full_name                              AS cashier,
       p.product_name,
       si.qty,
       si.unit_price,
       si.line_total,
       s.discount,
       s.total_amount,
       s.payment_method,
       s.status
FROM sales s
JOIN sale_items si ON si.sale_id   = s.sale_id
JOIN products   p  ON p.product_id = si.product_id
JOIN users      u  ON u.user_id    = s.user_id
LEFT JOIN customers c ON c.customer_id = s.customer_id;

-- =====================================================================
--                      DATABASE OBJECTS  (12)
-- =====================================================================
DELIMITER $$

-- ---------------------------------------------------------------------
-- FUNCTIONS (3)
-- ---------------------------------------------------------------------
CREATE FUNCTION fn_compute_line_total(p_qty INT, p_unit_price DECIMAL(10,2))
RETURNS DECIMAL(12,2)
DETERMINISTIC
RETURN ROUND(p_qty * p_unit_price, 2)$$

CREATE FUNCTION fn_is_low_stock(p_product_id INT)
RETURNS TINYINT
READS SQL DATA
BEGIN
  DECLARE v_low TINYINT;
  SELECT IF(stock_qty <= reorder_level, 1, 0)
    INTO v_low FROM products WHERE product_id = p_product_id;
  RETURN IFNULL(v_low, 0);
END$$

CREATE FUNCTION fn_get_daily_total(p_date DATE)
RETURNS DECIMAL(12,2)
READS SQL DATA
BEGIN
  DECLARE v_total DECIMAL(12,2);
  SELECT IFNULL(SUM(total_amount),0) INTO v_total
    FROM sales
   WHERE DATE(sale_date) = p_date AND status = 'completed';
  RETURN v_total;
END$$

-- ---------------------------------------------------------------------
-- TRIGGERS (3) - 2 different events: BEFORE INSERT / AFTER INSERT /
--                BEFORE UPDATE
-- ---------------------------------------------------------------------

-- (1) Validate stock & auto-compute line total BEFORE a sale line
CREATE TRIGGER trg_sale_items_before_insert
BEFORE INSERT ON sale_items
FOR EACH ROW
BEGIN
  DECLARE v_stock INT DEFAULT NULL;
  DECLARE v_price DECIMAL(10,2) DEFAULT NULL;

  SELECT stock_qty, unit_price INTO v_stock, v_price
    FROM products WHERE product_id = NEW.product_id;

  IF v_stock IS NULL THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Product does not exist.';
  END IF;

  IF v_stock < NEW.qty THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Insufficient stock. Sale rolled back.';
  END IF;

  IF NEW.unit_price IS NULL OR NEW.unit_price <= 0 THEN
    SET NEW.unit_price = v_price;
  END IF;

  SET NEW.line_total = fn_compute_line_total(NEW.qty, NEW.unit_price);
END$$

-- (2) Deduct stock and log the movement AFTER a sale line
CREATE TRIGGER trg_sale_items_after_insert
AFTER INSERT ON sale_items
FOR EACH ROW
BEGIN
  UPDATE products
     SET stock_qty = stock_qty - NEW.qty
   WHERE product_id = NEW.product_id;

  INSERT INTO stock_movements
    (product_id, movement_type, qty, reference_table, reference_id,
     user_id, notes)
  VALUES
    (NEW.product_id, 'sale', -NEW.qty, 'sale_items', NEW.sale_item_id,
     @app_user_id, CONCAT('Sold on sale #', NEW.sale_id));
END$$

-- (3) Block negative stock and audit any price change
CREATE TRIGGER trg_products_before_update
BEFORE UPDATE ON products
FOR EACH ROW
BEGIN
  IF NEW.stock_qty < 0 THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Stock cannot go below zero.';
  END IF;

  IF NEW.unit_price <= 0 THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Unit price must be greater than zero.';
  END IF;

  IF NEW.unit_price <> OLD.unit_price THEN
    INSERT INTO audit_logs
      (table_name, record_id, action, field_name, old_value,
       new_value, changed_by)
    VALUES
      ('products', OLD.product_id, 'UPDATE', 'unit_price',
       OLD.unit_price, NEW.unit_price, @app_user_id);
  END IF;
END$$

-- ---------------------------------------------------------------------
-- TRANSACTIONS (3)
-- ---------------------------------------------------------------------

-- TXN 1: process a sale (single line). Rolls back on any failure.
CREATE PROCEDURE txn_process_sale(
  IN  p_user_id        INT UNSIGNED,
  IN  p_customer_id    INT UNSIGNED,
  IN  p_product_id     INT UNSIGNED,
  IN  p_qty            INT,
  IN  p_discount       DECIMAL(12,2),
  IN  p_payment_method VARCHAR(20),
  IN  p_amount_tendered DECIMAL(12,2),
  OUT p_sale_id        INT UNSIGNED,
  OUT p_message        VARCHAR(150)
)
BEGIN
  DECLARE v_price    DECIMAL(10,2) DEFAULT NULL;
  DECLARE v_stock    INT DEFAULT NULL;
  DECLARE v_subtotal DECIMAL(12,2);
  DECLARE v_total    DECIMAL(12,2);
  DECLARE v_invoice  VARCHAR(25);
  DECLARE v_next     INT;

  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    SET p_sale_id = NULL;
    SET p_message = 'Transaction failed and was rolled back.';
  END;

  START TRANSACTION;

    SELECT unit_price, stock_qty INTO v_price, v_stock
      FROM products
     WHERE product_id = p_product_id AND is_active = 1
     FOR UPDATE;

    IF v_price IS NULL THEN
      ROLLBACK;
      SET p_message = 'Product not found or inactive.';
    ELSEIF v_stock < p_qty THEN
      ROLLBACK;
      SET p_message = 'Insufficient stock. Transaction rolled back.';
    ELSE
      SET v_subtotal = fn_compute_line_total(p_qty, v_price);
      SET v_total    = v_subtotal - IFNULL(p_discount, 0);

      IF v_total < 0 THEN
        ROLLBACK;
        SET p_message = 'Discount cannot exceed the subtotal.';
      ELSEIF p_amount_tendered < v_total THEN
        ROLLBACK;
        SET p_message = 'Insufficient payment. Transaction rolled back.';
      ELSE
        SELECT COALESCE(MAX(sale_id),0) + 1 INTO v_next FROM sales;
        SET v_invoice = CONCAT('INV-', DATE_FORMAT(NOW(),'%Y%m%d'), '-',
                               LPAD(v_next, 4, '0'));

        INSERT INTO sales
          (invoice_no, customer_id, user_id, subtotal, discount,
           total_amount, payment_method, amount_tendered, change_due)
        VALUES
          (v_invoice, p_customer_id, p_user_id, v_subtotal,
           IFNULL(p_discount,0), v_total, p_payment_method,
           p_amount_tendered, p_amount_tendered - v_total);

        SET p_sale_id = LAST_INSERT_ID();

        INSERT INTO sale_items (sale_id, product_id, qty, unit_price)
        VALUES (p_sale_id, p_product_id, p_qty, v_price);

        COMMIT;
        SET p_message = CONCAT('Sale completed: ', v_invoice);
      END IF;
    END IF;
END$$

-- TXN 2: receive a supplier delivery
CREATE PROCEDURE txn_restock_product(
  IN  p_supplier_id INT UNSIGNED,
  IN  p_product_id  INT UNSIGNED,
  IN  p_qty         INT,
  IN  p_unit_cost   DECIMAL(10,2),
  IN  p_user_id     INT UNSIGNED,
  OUT p_restock_id  INT UNSIGNED,
  OUT p_message     VARCHAR(150)
)
BEGIN
  DECLARE v_total DECIMAL(12,2);

  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    SET p_restock_id = NULL;
    SET p_message = 'Restock failed and was rolled back.';
  END;

  IF p_qty <= 0 THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Restock quantity must be greater than zero.';
  END IF;

  SET v_total = fn_compute_line_total(p_qty, p_unit_cost);

  START TRANSACTION;

    INSERT INTO restocks (supplier_id, user_id, total_cost)
    VALUES (p_supplier_id, p_user_id, v_total);
    SET p_restock_id = LAST_INSERT_ID();

    INSERT INTO restock_items (restock_id, product_id, qty, unit_cost, line_total)
    VALUES (p_restock_id, p_product_id, p_qty, p_unit_cost, v_total);

    UPDATE products
       SET stock_qty  = stock_qty + p_qty,
           cost_price = p_unit_cost
     WHERE product_id = p_product_id;

    INSERT INTO stock_movements
      (product_id, movement_type, qty, reference_table, reference_id,
       user_id, notes)
    VALUES
      (p_product_id, 'restock', p_qty, 'restocks', p_restock_id,
       p_user_id, 'Supplier delivery');

    COMMIT;
    SET p_message = 'Restock completed successfully.';
END$$

-- TXN 3: void a sale and return the stock
CREATE PROCEDURE txn_void_sale(
  IN  p_sale_id INT UNSIGNED,
  IN  p_user_id INT UNSIGNED,
  OUT p_message VARCHAR(150)
)
BEGIN
  DECLARE v_status VARCHAR(20);
  DECLARE v_done   INT DEFAULT 0;
  DECLARE v_prod   INT UNSIGNED;
  DECLARE v_qty    INT;

  DECLARE cur_items CURSOR FOR
    SELECT product_id, qty FROM sale_items WHERE sale_id = p_sale_id;
  DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_done = 1;

  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    SET p_message = 'Void failed and was rolled back.';
  END;

  SELECT status INTO v_status FROM sales WHERE sale_id = p_sale_id;

  IF v_status IS NULL THEN
    SET p_message = 'Sale not found.';
  ELSEIF v_status = 'voided' THEN
    SET p_message = 'This sale has already been voided.';
  ELSE
    START TRANSACTION;

      OPEN cur_items;
      read_loop: LOOP
        FETCH cur_items INTO v_prod, v_qty;
        IF v_done = 1 THEN
          LEAVE read_loop;
        END IF;

        UPDATE products
           SET stock_qty = stock_qty + v_qty
         WHERE product_id = v_prod;

        INSERT INTO stock_movements
          (product_id, movement_type, qty, reference_table, reference_id,
           user_id, notes)
        VALUES
          (v_prod, 'void_return', v_qty, 'sales', p_sale_id, p_user_id,
           CONCAT('Voided sale #', p_sale_id));
      END LOOP;
      CLOSE cur_items;

      UPDATE sales SET status = 'voided' WHERE sale_id = p_sale_id;

      INSERT INTO audit_logs
        (table_name, record_id, action, field_name, old_value,
         new_value, changed_by)
      VALUES
        ('sales', p_sale_id, 'UPDATE', 'status', 'completed', 'voided',
         p_user_id);

      COMMIT;
      SET p_message = 'Sale voided and stock restored.';
  END IF;
END$$

-- ---------------------------------------------------------------------
-- STORED PROCEDURES (3)
-- ---------------------------------------------------------------------

-- SP 1: business-facing sale entry point. Validates the cashier's input
--       and delegates the atomic work to txn_process_sale().
CREATE PROCEDURE sp_process_sale(
  IN  p_user_id         INT UNSIGNED,
  IN  p_customer_id     INT UNSIGNED,
  IN  p_product_id      INT UNSIGNED,
  IN  p_qty             INT,
  IN  p_discount        DECIMAL(12,2),
  IN  p_payment_method  VARCHAR(20),
  IN  p_amount_tendered DECIMAL(12,2),
  OUT p_sale_id         INT UNSIGNED,
  OUT p_message         VARCHAR(150)
)
BEGIN
  IF p_qty IS NULL OR p_qty <= 0 THEN
    SET p_sale_id = NULL;
    SET p_message = 'Quantity must be at least 1.';
  ELSEIF p_payment_method NOT IN ('cash','gcash','utang') THEN
    SET p_sale_id = NULL;
    SET p_message = 'Invalid payment method.';
  ELSEIF p_payment_method <> 'utang' AND p_amount_tendered < 0 THEN
    SET p_sale_id = NULL;
    SET p_message = 'Amount tendered cannot be negative.';
  ELSE
    CALL txn_process_sale(p_user_id, p_customer_id, p_product_id, p_qty,
                          p_discount, p_payment_method, p_amount_tendered,
                          p_sale_id, p_message);
  END IF;
END$$

-- SP 2: daily sales report (used by the Reports screen)
CREATE PROCEDURE sp_generate_daily_sales_report(IN p_date DATE)
BEGIN
  SELECT s.sale_id, s.invoice_no, s.sale_date,
         COALESCE(c.full_name,'Walk-in') AS customer,
         u.full_name AS cashier,
         s.subtotal, s.discount, s.total_amount,
         s.payment_method, s.status
    FROM sales s
    LEFT JOIN customers c ON c.customer_id = s.customer_id
    JOIN users u         ON u.user_id     = s.user_id
   WHERE DATE(s.sale_date) = p_date
   ORDER BY s.sale_date;

  SELECT fn_get_daily_total(p_date)              AS grand_total,
         COUNT(*)                                AS transaction_count,
         IFNULL(AVG(total_amount),0)             AS average_sale
    FROM sales
   WHERE DATE(sale_date) = p_date AND status = 'completed';
END$$

-- SP 3: low-stock / reorder report (uses fn_is_low_stock)
CREATE PROCEDURE sp_low_stock_report()
BEGIN
  SELECT p.product_id, p.sku, p.product_name, p.size_kg,
         p.stock_qty, p.reorder_level,
         fn_is_low_stock(p.product_id) AS is_low_stock,
         (p.reorder_level * 2 - p.stock_qty) AS suggested_reorder_qty,
         p.cost_price
    FROM products p
   WHERE p.is_active = 1
     AND fn_is_low_stock(p.product_id) = 1
   ORDER BY p.stock_qty ASC;
END$$

DELIMITER ;

-- =====================================================================
--                          SAMPLE DATA
-- =====================================================================

-- NOTE: every sample account below uses the default password "Sansan@123".
-- Change it after first log in (Admin > Members > Edit).

INSERT INTO users (username, password_hash, full_name, role, is_active) VALUES
('owner',   '$2y$10$HnX6ZDk2/7T9gVK0p.PFgOr/93oAWBtWVx5Ln25Y2RgV/reX.kqPu', 'Sansan Dela Cruz',  'owner',  1),
('staff1',  '$2y$10$HnX6ZDk2/7T9gVK0p.PFgOr/93oAWBtWVx5Ln25Y2RgV/reX.kqPu', 'Maria Santos',      'staff',  1),
('staff2',  '$2y$10$HnX6ZDk2/7T9gVK0p.PFgOr/93oAWBtWVx5Ln25Y2RgV/reX.kqPu', 'Jose Ramirez',      'staff',  1),
('staff3',  '$2y$10$HnX6ZDk2/7T9gVK0p.PFgOr/93oAWBtWVx5Ln25Y2RgV/reX.kqPu', 'Liza Fernandez',    'staff',  1),
('staff4',  '$2y$10$HnX6ZDk2/7T9gVK0p.PFgOr/93oAWBtWVx5Ln25Y2RgV/reX.kqPu', 'Mark Villanueva',   'staff',  1),
('viewer1', '$2y$10$HnX6ZDk2/7T9gVK0p.PFgOr/93oAWBtWVx5Ln25Y2RgV/reX.kqPu', 'Ana Reyes',         'viewer', 1),
('viewer2', '$2y$10$HnX6ZDk2/7T9gVK0p.PFgOr/93oAWBtWVx5Ln25Y2RgV/reX.kqPu', 'Pedro Cruz',        'viewer', 1),
('viewer3', '$2y$10$HnX6ZDk2/7T9gVK0p.PFgOr/93oAWBtWVx5Ln25Y2RgV/reX.kqPu', 'Rosa Lim',          'viewer', 1),
('viewer4', '$2y$10$HnX6ZDk2/7T9gVK0p.PFgOr/93oAWBtWVx5Ln25Y2RgV/reX.kqPu', 'Carlo Bautista',    'viewer', 1),
('viewer5', '$2y$10$HnX6ZDk2/7T9gVK0p.PFgOr/93oAWBtWVx5Ln25Y2RgV/reX.kqPu', 'Grace Domingo',     'viewer', 0);

INSERT INTO customers (full_name, phone, address, customer_type) VALUES
('Walk-in Customer',      NULL,           NULL,                       'walk_in'),
('Ricardo Meneses',       '09171234567',  'Blk 3 Lot 5, Sampaguita St.','regular'),
('Elena Torres',          '09181234568',  '12 Mabini Ave.',            'regular'),
('Nestor Aquino',         '09191234569',  '45 Rizal St.',              'regular'),
('Canteen ni Aling Nena', '09201234570',  'Poblacion Market',          'reseller'),
('Bakeshop ni Mang Tony', '09211234571',  '7 Luna St.',                'reseller'),
('Carinderia ni Lita',    '09221234572',  '88 Del Pilar St.',          'reseller'),
('Ferdinand Ramos',       '09231234573',  'Unit 2, Acacia St.',        'regular'),
('Jocelyn Padilla',       '09241234574',  '9 Narra St.',               'regular'),
('Barangay Hall Kitchen', '09251234575',  'Barangay San Roque',        'reseller');

INSERT INTO suppliers (supplier_name, contact_person, phone, address) VALUES
('PetroGas Distribution Inc.', 'Ramon Uy',      '0281234567', 'Valenzuela City'),
('LPG Republic Corp.',         'Cecilia Tan',   '0282345678', 'Pasig City'),
('Sansan Bulk Supply',         'Sansan Cruz',   '0283456789', 'Bulacan'),
('Northern Gas Trading',       'Alfonso Lim',   '0284567890', 'Caloocan City'),
('Metro LPG Depot',            'Brenda Go',     '0285678901', 'Quezon City'),
('Prime Gas Refilling',        'Edgar Sy',      '0286789012', 'Marikina City'),
('Delta Gas Solutions',        'Fely Ong',      '0287890123', 'Manila'),
('Sunrise LPG Supply',         'Victor Chan',   '0288901234', 'Taguig City'),
('Pacific Gas Traders',        'Nora Dee',      '0289012345', 'Makati City'),
('Everest Gas Depot',          'Jun Perez',     '0280123456', 'Las Pinas City');

INSERT INTO products
(sku, product_name, size_kg, product_type, unit_price, cost_price,
 stock_qty, reorder_level, image_path) VALUES
('LPG-011-R', 'Sansan Gas 11kg Refill',      11.00, 'refill',    950.00,  820.00, 45, 10, 'assets/img/placeholder.png'),
('LPG-005-R', 'Sansan Gas 5kg Refill',        5.00, 'refill',    480.00,  400.00, 30, 10, 'assets/img/placeholder.png'),
('LPG-002-R', 'Sansan Gas 2.5kg Refill',      2.50, 'refill',    260.00,  210.00, 12, 10, 'assets/img/placeholder.png'),
('LPG-050-R', 'Sansan Gas 50kg Refill',      50.00, 'refill',   4200.00, 3700.00,  6,  3, 'assets/img/placeholder.png'),
('LPG-011-N', 'Sansan Gas 11kg New Tank',    11.00, 'new_tank', 1650.00, 1400.00, 15,  5, 'assets/img/placeholder.png'),
('LPG-005-N', 'Sansan Gas 5kg New Tank',      5.00, 'new_tank',  980.00,  850.00, 10,  5, 'assets/img/placeholder.png'),
('ACC-REG-01', 'High-Pressure Regulator',     0.00, 'accessory',  350.00,  250.00, 25,  8, 'assets/img/placeholder.png'),
('ACC-HOSE-01','Rubber Hose 1.5m',            0.00, 'accessory',  180.00,  120.00, 40, 10, 'assets/img/placeholder.png'),
('ACC-CLMP-01','Hose Clamp (pair)',           0.00, 'accessory',   45.00,   25.00, 60, 15, 'assets/img/placeholder.png'),
('ACC-STND-01','Gas Stove Single Burner',     0.00, 'accessory',  899.00,  700.00,  4,  5, 'assets/img/placeholder.png');

-- Sample completed sales (created directly for seed purposes)
INSERT INTO sales
(invoice_no, customer_id, user_id, sale_date, subtotal, discount,
 total_amount, payment_method, amount_tendered, change_due) VALUES
('INV-20261101-0001', 2, 2, '2026-11-01 08:15:00',  950.00,  0.00,  950.00, 'cash',  1000.00,  50.00),
('INV-20261101-0002', 5, 2, '2026-11-01 10:40:00', 4800.00, 50.00, 4750.00, 'gcash', 4750.00,   0.00),
('INV-20261102-0003', 3, 3, '2026-11-02 09:05:00',  480.00,  0.00,  480.00, 'cash',   500.00,  20.00),
('INV-20261102-0004', 1, 3, '2026-11-02 14:30:00',  350.00,  0.00,  350.00, 'cash',   350.00,   0.00),
('INV-20261103-0005', 6, 2, '2026-11-03 07:50:00', 4200.00,  0.00, 4200.00, 'utang', 4200.00,   0.00),
('INV-20261103-0006', 4, 4, '2026-11-03 16:20:00',  260.00,  0.00,  260.00, 'cash',   300.00,  40.00),
('INV-20261104-0007', 7, 4, '2026-11-04 11:10:00', 1650.00,100.00, 1550.00, 'cash',  1600.00,  50.00),
('INV-20261104-0008', 2, 5, '2026-11-04 18:45:00',  950.00,  0.00,  950.00, 'gcash',  950.00,   0.00),
('INV-20261105-0009', 8, 5, '2026-11-05 12:05:00',  180.00,  0.00,  180.00, 'cash',   200.00,  20.00),
('INV-20261105-0010', 9, 3, '2026-11-05 15:35:00',  480.00,  0.00,  480.00, 'cash',   500.00,  20.00);

INSERT INTO sale_items (sale_id, product_id, qty, unit_price, line_total) VALUES
(1, 1, 1,  950.00,  950.00),
(2, 1, 5,  950.00, 4750.00),
(3, 2, 1,  480.00,  480.00),
(4, 7, 1,  350.00,  350.00),
(5, 4, 1, 4200.00, 4200.00),
(6, 3, 1,  260.00,  260.00),
(7, 5, 1, 1650.00, 1650.00),
(8, 1, 1,  950.00,  950.00),
(9, 8, 1,  180.00,  180.00),
(10,2, 1,  480.00,  480.00);

-- Keep stock consistent with the seeded sales
UPDATE products SET stock_qty = stock_qty - 6 WHERE product_id = 1;
UPDATE products SET stock_qty = stock_qty - 1 WHERE product_id = 2;
UPDATE products SET stock_qty = stock_qty - 1 WHERE product_id = 3;
UPDATE products SET stock_qty = stock_qty - 1 WHERE product_id = 4;
UPDATE products SET stock_qty = stock_qty - 1 WHERE product_id = 5;
UPDATE products SET stock_qty = stock_qty - 1 WHERE product_id = 7;
UPDATE products SET stock_qty = stock_qty - 1 WHERE product_id = 8;

INSERT INTO stock_movements
(product_id, movement_type, qty, reference_table, reference_id, user_id, notes) VALUES
(1,'sale', -1,'sale_items', 1, 2,'Seed data'),
(1,'sale', -5,'sale_items', 2, 2,'Seed data'),
(2,'sale', -1,'sale_items', 3, 3,'Seed data'),
(7,'sale', -1,'sale_items', 4, 3,'Seed data'),
(4,'sale', -1,'sale_items', 5, 2,'Seed data'),
(3,'sale', -1,'sale_items', 6, 4,'Seed data'),
(5,'sale', -1,'sale_items', 7, 4,'Seed data'),
(1,'sale', -1,'sale_items', 8, 5,'Seed data'),
(8,'sale', -1,'sale_items', 9, 5,'Seed data'),
(2,'sale', -1,'sale_items',10, 3,'Seed data');

-- =====================================================================
-- END OF SCHEMA
-- =====================================================================