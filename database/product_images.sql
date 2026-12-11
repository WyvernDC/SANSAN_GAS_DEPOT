-- Placeholder product photos (replace through Products and stock > Edit).
-- Safe to run more than once.
USE sansan_gas_depot;

UPDATE products SET image_path = 'assets/img/products/petron-7kg.jpg'
  WHERE product_type IN ('refill', 'new_tank')
    AND (image_path IS NULL OR image_path = '' OR image_path = 'assets/img/placeholder.png');

UPDATE products SET image_path = 'assets/img/products/petron-2-7kg-burner.jpg'
  WHERE sku = 'ACC-STND-01'
    AND (image_path IS NULL OR image_path = '' OR image_path = 'assets/img/placeholder.png');
