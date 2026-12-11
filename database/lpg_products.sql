-- LPG-only product list: the six products sold at the depot.
-- Older products are deactivated (hidden from the site, POS and admin), not deleted,
-- so past sales and stock history stay intact. Safe to run more than once.
-- Prices, cost and stock below are starting values: set the real ones in Products and stock > Edit.
USE sansan_gas_depot;

UPDATE products SET is_active = 0
  WHERE sku NOT IN ('PTN-011-R', 'PTN-007-R', 'PTN-027-B', 'PWK-027-R', 'PRY-011-R', 'PWK-027-B');

INSERT INTO products
(sku, product_name, size_kg, product_type, unit_price, cost_price, stock_qty, reorder_level, image_path) VALUES
('PTN-011-R', 'Petron Gasul 11 kg',               11.00, 'refill',    950.00,  820.00, 20, 5, 'assets/img/products/petron-gasul-11kg.png'),
('PTN-007-R', 'Petron Gasul 7 kg',                 7.00, 'refill',    650.00,  560.00, 20, 5, 'assets/img/products/petron-gasul-7kg.png'),
('PTN-027-B', 'Petron Gasul 2.7 kg with burner',   2.70, 'new_tank', 1350.00, 1150.00, 10, 3, 'assets/img/products/petron-gasul-2-7kg-burner.png'),
('PWK-027-R', 'Powerkalan 2.7 kg',                 2.70, 'refill',    270.00,  220.00, 20, 5, 'assets/img/products/powerkalan-2-7kg.png'),
('PRY-011-R', 'Prycegas 11 kg',                   11.00, 'refill',    900.00,  780.00, 20, 5, 'assets/img/products/prycegas-11kg.png'),
('PWK-027-B', 'Powerkalan 2.7 kg with burner',     2.70, 'new_tank', 1200.00, 1000.00, 10, 3, 'assets/img/products/powerkalan-2-7kg-burner.png')
ON DUPLICATE KEY UPDATE product_name = VALUES(product_name), size_kg = VALUES(size_kg),
  product_type = VALUES(product_type), image_path = VALUES(image_path), is_active = 1;
