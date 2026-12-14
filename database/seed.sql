USE sansan_gas_depot;

-- Both accounts use the default password "Sansan@123". Change it after first log in.
INSERT INTO users (username, password_hash, full_name, role, is_active) VALUES
('owner', '$2y$10$HnX6ZDk2/7T9gVK0p.PFgOr/93oAWBtWVx5Ln25Y2RgV/reX.kqPu', 'Sansan Dela Cruz', 'owner', 1),
('customer', '$2y$10$HnX6ZDk2/7T9gVK0p.PFgOr/93oAWBtWVx5Ln25Y2RgV/reX.kqPu', 'Walk-in Customer', 'viewer', 1);

INSERT INTO customers (full_name, phone, address, customer_type) VALUES
('Walk-in Customer', NULL, NULL, 'walk_in'),
('Ricardo Meneses', '09171234567', 'Blk 3 Lot 5, Sampaguita St.', 'regular'),
('Elena Torres', '09181234568', '12 Mabini Ave.', 'regular'),
('Nestor Aquino', '09191234569', '45 Rizal St.', 'regular'),
('Canteen ni Aling Nena', '09201234570', 'Poblacion Market', 'reseller'),
('Bakeshop ni Mang Tony', '09211234571', '7 Luna St.', 'reseller'),
('Carinderia ni Lita', '09221234572', '88 Del Pilar St.', 'reseller'),
('Ferdinand Ramos', '09231234573', 'Unit 2, Acacia St.', 'regular'),
('Jocelyn Padilla', '09241234574', '9 Narra St.', 'regular'),
('Barangay Hall Kitchen', '09251234575', 'Barangay San Roque', 'reseller');

-- Each member account gets its own customer record, so the admin can sell to them at the POS.
INSERT INTO customers (full_name, customer_type, user_id)
SELECT u.full_name, 'regular', u.user_id
  FROM users u LEFT JOIN customers c ON c.user_id = u.user_id
 WHERE u.role = 'viewer' AND c.customer_id IS NULL;

INSERT INTO suppliers (supplier_name, contact_person, phone, address) VALUES
('PetroGas Distribution Inc.', 'Ramon Uy', '0281234567', 'Valenzuela City'),
('LPG Republic Corp.', 'Cecilia Tan', '0282345678', 'Pasig City'),
('Sansan Bulk Supply', 'Sansan Cruz', '0283456789', 'Bulacan'),
('Northern Gas Trading', 'Alfonso Lim', '0284567890', 'Caloocan City'),
('Metro LPG Depot', 'Brenda Go', '0285678901', 'Quezon City'),
('Prime Gas Refilling', 'Edgar Sy', '0286789012', 'Marikina City'),
('Delta Gas Solutions', 'Fely Ong', '0287890123', 'Manila'),
('Sunrise LPG Supply', 'Victor Chan', '0288901234', 'Taguig City'),
('Pacific Gas Traders', 'Nora Dee', '0289012345', 'Makati City'),
('Everest Gas Depot', 'Jun Perez', '0280123456', 'Las Pinas City');

INSERT INTO products
(sku, product_name, size_kg, product_type, unit_price, cost_price, stock_qty, reorder_level, image_path) VALUES
('PTN-011-R', 'Petron Gasul 11 kg',               11.00, 'refill',    950.00,  820.00, 20, 5, 'assets/img/products/petron-gasul-11kg.png'),
('PTN-007-R', 'Petron Gasul 7 kg',                 7.00, 'refill',    650.00,  560.00, 20, 5, 'assets/img/products/petron-gasul-7kg.png'),
('PTN-027-B', 'Petron Gasul 2.7 kg with burner',   2.70, 'new_tank', 1350.00, 1150.00, 10, 3, 'assets/img/products/petron-gasul-2-7kg-burner.png'),
('PWK-027-R', 'Powerkalan 2.7 kg',                 2.70, 'refill',    270.00,  220.00, 20, 5, 'assets/img/products/powerkalan-2-7kg.png'),
('PRY-011-R', 'Prycegas 11 kg',                   11.00, 'refill',    900.00,  780.00, 20, 5, 'assets/img/products/prycegas-11kg.png'),
('PWK-027-B', 'Powerkalan 2.7 kg with burner',     2.70, 'new_tank', 1200.00, 1000.00, 10, 3, 'assets/img/products/powerkalan-2-7kg-burner.png');

