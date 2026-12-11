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
('LPG-011-R', 'Sansan Gas 11kg Refill', 11.00, 'refill', 950.00, 820.00, 45, 10, 'assets/img/placeholder.png'),
('LPG-005-R', 'Sansan Gas 5kg Refill', 5.00, 'refill', 480.00, 400.00, 30, 10, 'assets/img/placeholder.png'),
('LPG-002-R', 'Sansan Gas 2.5kg Refill', 2.50, 'refill', 260.00, 210.00, 12, 10, 'assets/img/placeholder.png'),
('LPG-050-R', 'Sansan Gas 50kg Refill', 50.00, 'refill', 4200.00, 3700.00, 6, 3, 'assets/img/placeholder.png'),
('LPG-011-N', 'Sansan Gas 11kg New Tank', 11.00, 'new_tank', 1650.00, 1400.00, 15, 5, 'assets/img/placeholder.png'),
('LPG-005-N', 'Sansan Gas 5kg New Tank', 5.00, 'new_tank', 980.00, 850.00, 10, 5, 'assets/img/placeholder.png'),
('ACC-REG-01', 'High-Pressure Regulator', 0.00, 'accessory', 350.00, 250.00, 25, 8, 'assets/img/placeholder.png'),
('ACC-HOSE-01', 'Rubber Hose 1.5m', 0.00, 'accessory', 180.00, 120.00, 40, 10, 'assets/img/placeholder.png'),
('ACC-CLMP-01', 'Hose Clamp (pair)', 0.00, 'accessory', 45.00, 25.00, 60, 15, 'assets/img/placeholder.png'),
('ACC-STND-01', 'Gas Stove Single Burner', 0.00, 'accessory', 899.00, 700.00, 4, 5, 'assets/img/placeholder.png');

-- Placeholder product photos (replace through Products and stock > Edit).
-- Safe to run more than once.
UPDATE products SET image_path = 'assets/img/products/petron-7kg.jpg'
  WHERE product_type IN ('refill', 'new_tank')
    AND (image_path IS NULL OR image_path = '' OR image_path = 'assets/img/placeholder.png');

UPDATE products SET image_path = 'assets/img/products/petron-2-7kg-burner.jpg'
  WHERE sku = 'ACC-STND-01'
    AND (image_path IS NULL OR image_path = '' OR image_path = 'assets/img/placeholder.png');
