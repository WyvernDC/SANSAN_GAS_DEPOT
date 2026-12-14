-- Upgrade for an existing database. Safe to run more than once.
--  1. Cash and GCash only: removes the "utang" (pay later) payment method.
--  2. Links each member account to a customer record, so sales the admin
--     records for that customer show up in the member's own pages.
--  3. Customers are hidden (is_active = 0) instead of deleted, so sales keep their history.
USE sansan_gas_depot;

-- Activity logging is part of the current application and may be missing on older databases.
CREATE TABLE IF NOT EXISTS activity_logs (
  log_id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED NULL,
  action     VARCHAR(40)  NOT NULL,
  details    VARCHAR(255) NOT NULL DEFAULT '',
  ip         VARCHAR(45)  NULL,
  created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_activity_user FOREIGN KEY (user_id)
    REFERENCES users(user_id) ON DELETE SET NULL ON UPDATE CASCADE,
  INDEX idx_activity_user_date (user_id, created_at),
  INDEX idx_activity_action (action),
  INDEX idx_activity_date (created_at)
) ENGINE=InnoDB;

ALTER TABLE customers
  ADD COLUMN IF NOT EXISTS user_id INT UNSIGNED NULL AFTER customer_type,
  ADD COLUMN IF NOT EXISTS is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER user_id,
  ADD UNIQUE KEY IF NOT EXISTS uq_customers_user (user_id),
  ADD CONSTRAINT fk_customers_user FOREIGN KEY IF NOT EXISTS (user_id)
    REFERENCES users(user_id) ON DELETE SET NULL ON UPDATE CASCADE;

INSERT INTO customers (full_name, customer_type, user_id)
SELECT u.full_name, 'regular', u.user_id
  FROM users u LEFT JOIN customers c ON c.user_id = u.user_id
 WHERE u.role = 'viewer' AND c.customer_id IS NULL;

UPDATE sales SET payment_method = 'cash' WHERE payment_method NOT IN ('cash', 'gcash');
ALTER TABLE sales MODIFY payment_method ENUM('cash','gcash') NOT NULL DEFAULT 'cash';

DROP PROCEDURE IF EXISTS sp_process_sale;

DELIMITER $$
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
  ELSEIF p_payment_method NOT IN ('cash','gcash') THEN
    SET p_sale_id = NULL;
    SET p_message = 'Invalid payment method.';
  ELSEIF p_amount_tendered < 0 THEN
    SET p_sale_id = NULL;
    SET p_message = 'Amount tendered cannot be negative.';
  ELSE
    CALL txn_process_sale(p_user_id, p_customer_id, p_product_id, p_qty,
                          p_discount, p_payment_method, p_amount_tendered,
                          p_sale_id, p_message);
  END IF;
END$$

DELIMITER ;
