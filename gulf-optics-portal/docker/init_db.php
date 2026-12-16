<?php
// Creates / upgrades the Gulf Optics tables on start-up. Works on MySQL and
// MariaDB (the XAMPP-style "ADD COLUMN IF NOT EXISTS" in schema.sql is MariaDB-only,
// so this script checks information_schema instead). Safe to run repeatedly.
require_once __DIR__ . '/../config.php';

$pdo = null;
for ($i = 1; $i <= 30; $i++) {          // MySQL can take a moment to come up
    try { $pdo = get_db(); break; }
    catch (Throwable $e) { fwrite(STDERR, "Waiting for database ($i/30)\n"); sleep(2); }
}
if (!$pdo) { fwrite(STDERR, "Could not connect to the database.\n"); exit(1); }
// get_db() dies with JSON on failure, so reaching here means we're connected.

$pdo->exec("CREATE TABLE IF NOT EXISTS orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_number VARCHAR(50) NOT NULL UNIQUE,
  group_id VARCHAR(64) NULL,
  group_count INT NOT NULL DEFAULT 1,
  customer_name VARCHAR(150) NOT NULL,
  contact_number VARCHAR(30) NULL,
  email VARCHAR(150) NULL,
  order_date DATE NOT NULL,
  order_time TIME NULL,
  delivery_date DATE NOT NULL,
  brand VARCHAR(100) NULL,
  frame_type VARCHAR(50) NOT NULL,
  frame_model VARCHAR(100) NULL,
  frame_photo VARCHAR(255) NULL,
  lens_type VARCHAR(50) NOT NULL,
  lens_colour VARCHAR(50) NULL,
  size VARCHAR(50) NULL,
  material VARCHAR(50) NULL,
  product_quality VARCHAR(50) NULL,
  remarks TEXT NULL,
  accessories VARCHAR(255) NULL,
  case_details VARCHAR(255) NULL,
  r_sph VARCHAR(10) NULL, r_cyl VARCHAR(10) NULL, r_axis VARCHAR(10) NULL,
  r_dist_sph VARCHAR(10) NULL, r_dist_cyl VARCHAR(10) NULL, r_dist_axis VARCHAR(10) NULL,
  r_near_sph VARCHAR(10) NULL, r_near_cyl VARCHAR(10) NULL, r_near_axis VARCHAR(10) NULL, r_near_add VARCHAR(10) NULL,
  l_sph VARCHAR(10) NULL, l_cyl VARCHAR(10) NULL, l_axis VARCHAR(10) NULL,
  l_dist_sph VARCHAR(10) NULL, l_dist_cyl VARCHAR(10) NULL, l_dist_axis VARCHAR(10) NULL,
  l_near_sph VARCHAR(10) NULL, l_near_cyl VARCHAR(10) NULL, l_near_axis VARCHAR(10) NULL, l_near_add VARCHAR(10) NULL,
  cost_price DECIMAL(10,2) NOT NULL DEFAULT 0,
  selling_price DECIMAL(10,2) NOT NULL DEFAULT 0,
  advance_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
  case_cost_price DECIMAL(10,2) NOT NULL DEFAULT 0,
  case_selling_price DECIMAL(10,2) NOT NULL DEFAULT 0,
  status ENUM('Pending','Delivered') NOT NULL DEFAULT 'Pending',
  is_returned TINYINT(1) NOT NULL DEFAULT 0,
  return_date DATE NULL,
  return_time TIME NULL,
  public_token VARCHAR(64) NULL UNIQUE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_status (status),
  INDEX idx_order_date (order_date),
  INDEX idx_returned (is_returned),
  INDEX idx_contact (contact_number),
  INDEX idx_customer (customer_name)
) ENGINE=InnoDB CHARACTER SET utf8mb4");

$pdo->exec("CREATE TABLE IF NOT EXISTS list_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  category ENUM('brand','frame_type','lens_type','color','size','material','accessory','quality') NOT NULL,
  name VARCHAR(100) NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_cat_name (category, name),
  INDEX idx_category (category, is_active)
) ENGINE=InnoDB CHARACTER SET utf8mb4");

$pdo->exec("CREATE TABLE IF NOT EXISTS app_settings (
  setting_key VARCHAR(50) PRIMARY KEY,
  setting_value VARCHAR(255) NOT NULL
) ENGINE=InnoDB CHARACTER SET utf8mb4");

$pdo->exec("CREATE TABLE IF NOT EXISTS order_seq (
  id INT AUTO_INCREMENT PRIMARY KEY,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB CHARACTER SET utf8mb4");

// ---- Upgrade path: add any column an older database is missing ----
$want = [
  'order_time' => 'TIME NULL', 'return_time' => 'TIME NULL',
  'frame_photo' => 'VARCHAR(255) NULL', 'remarks' => 'TEXT NULL',
  'advance_amount' => 'DECIMAL(10,2) NOT NULL DEFAULT 0',
  'group_id' => 'VARCHAR(64) NULL', 'group_count' => 'INT NOT NULL DEFAULT 1',
  'public_token' => 'VARCHAR(64) NULL',
];
foreach (['r','l'] as $e) {
  foreach (['dist','near'] as $z) foreach (['sph','cyl','axis'] as $f) $want["{$e}_{$z}_{$f}"] = 'VARCHAR(10) NULL';
  $want["{$e}_near_add"] = 'VARCHAR(10) NULL';
}
$have = $pdo->query("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders'")->fetchAll(PDO::FETCH_COLUMN);
foreach ($want as $col => $def) {
  if (!in_array($col, $have)) { $pdo->exec("ALTER TABLE orders ADD COLUMN `$col` $def"); echo "Added column $col\n"; }
}
$pdo->exec("UPDATE orders SET order_time = TIME(created_at) WHERE order_time IS NULL");

// ---- Starter dropdown values (first run only) ----
if ((int)$pdo->query("SELECT COUNT(*) FROM list_items")->fetchColumn() === 0) {
  $pdo->exec("INSERT IGNORE INTO list_items (category, name, sort_order) VALUES
    ('frame_type','Full rim',1),('frame_type','Half rim',2),('frame_type','Rimless',3),
    ('frame_type','Sunglasses',4),('frame_type','Sports frame',5),('frame_type','Kids frame',6),
    ('lens_type','Single vision',1),('lens_type','Bifocal',2),('lens_type','Progressive',3),
    ('lens_type','Anti-glare',4),('lens_type','Blue-cut',5),('lens_type','Photochromic',6),
    ('color','Clear',1),('color','Grey',2),('color','Brown',3),('color','Black',4),('color','Blue',5),
    ('brand','Ray-Ban',1),('brand','Oakley',2),('brand','Gucci',3),('brand','Local',4),
    ('size','Small',1),('size','Medium',2),('size','Large',3),
    ('material','Metal',1),('material','Acetate',2),('material','TR90',3),('material','Titanium',4),
    ('accessory','Case',1),('accessory','Cleaning cloth',2),('accessory','Spray',3),('accessory','Screwdriver kit',4),
    ('quality','Premium',1),('quality','Standard',2),('quality','Economy',3)");
  echo "Seeded dropdown lists\n";
}
echo "Database ready.\n";
