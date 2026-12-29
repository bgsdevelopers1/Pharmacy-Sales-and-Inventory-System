-- Pharmacy Sales and Inventory System - Cloudflare D1 (SQLite) Schema
-- NOTE: Do NOT add BEGIN TRANSACTION / COMMIT here; Cloudflare D1 manages transactions automatically.

CREATE TABLE IF NOT EXISTS category_list (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL UNIQUE CHECK (length(trim(name)) > 0)
);

CREATE TABLE IF NOT EXISTS type_list (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL UNIQUE CHECK (length(trim(name)) > 0)
);

CREATE TABLE IF NOT EXISTS supplier_list (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  supplier_name TEXT NOT NULL CHECK (length(trim(supplier_name)) > 0),
  contact TEXT NOT NULL DEFAULT '',
  address TEXT NOT NULL DEFAULT ''
);

CREATE TABLE IF NOT EXISTS customer_list (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL CHECK (length(trim(name)) > 0),
  contact TEXT NOT NULL DEFAULT '',
  address TEXT NOT NULL DEFAULT ''
);

CREATE TABLE IF NOT EXISTS product_list (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  category_id TEXT NOT NULL DEFAULT '',
  type_id INTEGER NOT NULL,
  sku TEXT NOT NULL UNIQUE CHECK (length(trim(sku)) > 0),
  price REAL NOT NULL DEFAULT 0 CHECK (price >= 0),
  name TEXT NOT NULL CHECK (length(trim(name)) > 0),
  measurement TEXT NOT NULL DEFAULT '',
  description TEXT NOT NULL DEFAULT '',
  prescription INTEGER NOT NULL DEFAULT 0 CHECK (prescription IN (0, 1)),
  FOREIGN KEY (type_id) REFERENCES type_list(id) ON UPDATE CASCADE ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS receiving_list (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  ref_no TEXT NOT NULL UNIQUE CHECK (length(trim(ref_no)) > 0),
  supplier_id INTEGER NOT NULL,
  total_amount REAL NOT NULL DEFAULT 0 CHECK (total_amount >= 0),
  date_added TEXT NOT NULL DEFAULT (datetime('now')),
  FOREIGN KEY (supplier_id) REFERENCES supplier_list(id) ON UPDATE CASCADE ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS sales_list (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  ref_no TEXT NOT NULL UNIQUE CHECK (length(trim(ref_no)) > 0),
  customer_id INTEGER NOT NULL DEFAULT 0,
  total_amount REAL NOT NULL DEFAULT 0 CHECK (total_amount >= 0),
  amount_tendered REAL NOT NULL DEFAULT 0 CHECK (amount_tendered >= 0),
  amount_change REAL NOT NULL DEFAULT 0,
  date_updated TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS inventory (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  product_id INTEGER NOT NULL,
  qty REAL NOT NULL CHECK (qty > 0),
  type INTEGER NOT NULL CHECK (type IN (1, 2)),
  stock_from TEXT NOT NULL CHECK (stock_from IN ('receiving', 'Sales')),
  form_id INTEGER NOT NULL,
  expiry_date TEXT DEFAULT NULL,
  expired_confirmed INTEGER NOT NULL DEFAULT 0 CHECK (expired_confirmed IN (0, 1)),
  other_details TEXT NOT NULL DEFAULT '{}',
  remarks TEXT NOT NULL DEFAULT '',
  date_updated TEXT NOT NULL DEFAULT (datetime('now')),
  FOREIGN KEY (product_id) REFERENCES product_list(id) ON UPDATE CASCADE ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS expired_product (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  product_id INTEGER NOT NULL,
  qty REAL NOT NULL CHECK (qty > 0),
  date_expired TEXT NOT NULL,
  date_created TEXT NOT NULL DEFAULT (datetime('now')),
  FOREIGN KEY (product_id) REFERENCES product_list(id) ON UPDATE CASCADE ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS system_settings (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL,
  email TEXT NOT NULL DEFAULT '',
  contact TEXT NOT NULL DEFAULT '',
  cover_img TEXT NOT NULL DEFAULT '',
  about_content TEXT NOT NULL DEFAULT ''
);

CREATE TABLE IF NOT EXISTS users (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL CHECK (length(trim(name)) > 0),
  username TEXT NOT NULL UNIQUE CHECK (length(trim(username)) > 0),
  password TEXT NOT NULL CHECK (length(trim(password)) > 0),
  type INTEGER NOT NULL DEFAULT 2 CHECK (type IN (1, 2))
);

-- Indexes for fast lookups and joins
CREATE INDEX IF NOT EXISTS idx_product_type ON product_list(type_id);
CREATE INDEX IF NOT EXISTS idx_product_name ON product_list(name);
CREATE INDEX IF NOT EXISTS idx_receiving_supplier ON receiving_list(supplier_id);
CREATE INDEX IF NOT EXISTS idx_receiving_date ON receiving_list(date_added);
CREATE INDEX IF NOT EXISTS idx_sales_date ON sales_list(date_updated);
CREATE INDEX IF NOT EXISTS idx_sales_customer ON sales_list(customer_id);
CREATE INDEX IF NOT EXISTS idx_inventory_product_type ON inventory(product_id, type);
CREATE INDEX IF NOT EXISTS idx_inventory_form_type ON inventory(form_id, type);
CREATE INDEX IF NOT EXISTS idx_inventory_expiry ON inventory(expiry_date, expired_confirmed);
CREATE INDEX IF NOT EXISTS idx_expired_product ON expired_product(product_id);
CREATE INDEX IF NOT EXISTS idx_expired_date ON expired_product(date_expired);

-- Seed Data (idempotent with INSERT OR IGNORE)

INSERT OR IGNORE INTO category_list (id, name) VALUES
  (1, 'Vitamins'),
  (2, 'Antipyretics'),
  (3, 'Analgesics'),
  (4, 'Antibiotics'),
  (5, 'Antiseptics'),
  (6, 'Mood Stabilizers'),
  (7, 'CNS'),
  (8, 'Supplements');

INSERT OR IGNORE INTO type_list (id, name) VALUES
  (1, 'Liquid'),
  (2, 'Capsule'),
  (3, 'Drops'),
  (4, 'Inhalers'),
  (5, 'Tablet'),
  (6, 'Syrup');

INSERT OR IGNORE INTO supplier_list (id, supplier_name, contact, address) VALUES
  (1, 'MedCore Pharma Distributors', '+1-555-0142', '240 Health Park Blvd, Suite 12'),
  (2, 'Apex LifeSciences Supply', '+1-555-0188', '88 Wellness Way, Industrial Area'),
  (3, 'CarePlus Wholesale Meds', '+1-555-0195', '15 Central Medical Plaza');

INSERT OR IGNORE INTO customer_list (id, name, contact, address) VALUES
  (1, 'Rahul Sharma', '+91-9810012345', '42 Green Avenue, Sector 7'),
  (2, 'Priya Verma', '+91-9820054321', '18 Lake View Road');

INSERT OR IGNORE INTO product_list (id, category_id, type_id, sku, price, name, measurement, description, prescription) VALUES
  (1, '4', 2, '32563070', 7.00, 'Amoxicillin 250', '250mg', 'Broad-spectrum antibiotic capsule', 1),
  (2, '4', 2, '59118534', 10.00, 'Cephalexin 250', '250mg', 'First-generation cephalosporin antibiotic', 1),
  (3, '2,3', 5, '89612125', 5.00, 'Paracetamol 500', '500mg', 'Fever reducer and mild pain reliever', 0),
  (4, '3', 5, '90433847', 12.00, 'Ibuprofen 400', '400mg', 'Anti-inflammatory analgesic tablet', 0),
  (5, '3', 5, '30410592', 30.00, 'Diclofenac SR', '100mg', 'Sustained-release pain relief tablet', 1),
  (6, '1,8', 5, '15196587', 18.00, 'Pyridoxine 50', '50mg', 'Vitamin B6 daily supplement', 0),
  (7, '1,8', 6, '57429604', 15.00, 'Multivitamin Syrup', '200ml', 'Complete daily vitamin syrup for adults and kids', 0);

INSERT OR IGNORE INTO receiving_list (id, ref_no, supplier_id, total_amount, date_added) VALUES
  (1, '83386962', 1, 9500.00, '2026-11-10 09:30:00'),
  (2, '44120855', 2, 5600.00, '2026-12-05 11:15:00'),
  (3, '95300488', 3, 4500.00, '2026-12-20 14:45:00');

INSERT OR IGNORE INTO sales_list (id, ref_no, customer_id, total_amount, amount_tendered, amount_change, date_updated) VALUES
  (1, '74800422', 0, 200.00, 200.00, 0.00, '2026-12-27 10:15:00'),
  (2, '01966403', 1, 150.00, 200.00, 50.00, '2026-12-29 09:20:00'),
  (3, '16232790', 2, 240.00, 300.00, 60.00, '2026-12-29 11:40:00');

-- Receiving batches (type = 1) with future 2027-2028 expiry dates plus one expired batch
INSERT OR IGNORE INTO inventory (id, product_id, qty, type, stock_from, form_id, expiry_date, expired_confirmed, other_details, remarks, date_updated) VALUES
  (1, 1, 500, 1, 'receiving', 1, '2028-06-30', 0, '{"price":"5","qty":"500"}', 'Stock from Receiving-83386962', '2026-11-10 09:30:00'),
  (2, 2, 400, 1, 'receiving', 1, '2028-04-15', 0, '{"price":"7","qty":"400"}', 'Stock from Receiving-83386962', '2026-11-10 09:30:00'),
  (3, 3, 600, 1, 'receiving', 1, '2028-09-20', 0, '{"price":"3","qty":"600"}', 'Stock from Receiving-83386962', '2026-11-10 09:30:00'),
  (4, 4, 300, 1, 'receiving', 1, '2027-12-31', 0, '{"price":"8","qty":"300"}', 'Stock from Receiving-83386962', '2026-11-10 09:30:00'),
  (5, 5, 200, 1, 'receiving', 2, '2027-10-15', 0, '{"price":"20","qty":"200"}', 'Stock from Receiving-44120855', '2026-12-05 11:15:00'),
  (6, 5, 10,  1, 'receiving', 2, '2026-12-15', 1, '{"price":"18","qty":"10"}',  'Stock from Receiving-44120855', '2026-12-16 08:20:00'),
  (7, 6, 200, 1, 'receiving', 2, '2027-08-30', 0, '{"price":"7.10","qty":"200"}', 'Stock from Receiving-44120855', '2026-12-05 11:15:00'),
  (8, 7, 450, 1, 'receiving', 3, '2028-02-28', 0, '{"price":"10","qty":"450"}', 'Stock from Receiving-95300488', '2026-12-20 14:45:00'),
  -- Sales stock-out rows (type = 2)
  (9,  2, 20, 2, 'Sales', 1, NULL, 0, '{"price":"10","qty":"20"}', 'Stock out from Sales-74800422', '2026-12-27 10:15:00'),
  (10, 3, 10, 2, 'Sales', 2, NULL, 0, '{"price":"5","qty":"10"}',  'Stock out from Sales-01966403', '2026-12-29 09:20:00'),
  (11, 2, 10, 2, 'Sales', 2, NULL, 0, '{"price":"10","qty":"10"}', 'Stock out from Sales-01966403', '2026-12-29 09:20:00'),
  (12, 7, 10, 2, 'Sales', 3, NULL, 0, '{"price":"15","qty":"10"}', 'Stock out from Sales-16232790', '2026-12-29 11:40:00'),
  (13, 3, 18, 2, 'Sales', 3, NULL, 0, '{"price":"5","qty":"18"}',  'Stock out from Sales-16232790', '2026-12-29 11:40:00');

INSERT OR IGNORE INTO expired_product (id, product_id, qty, date_expired, date_created) VALUES
  (1, 5, 10, '2026-12-15', '2026-12-16 08:20:08');

INSERT OR IGNORE INTO system_settings (id, name, email, contact, cover_img, about_content) VALUES
  (1, 'Pharmacy Sales and Inventory System', 'admin@pharmacy.local', '+1-555-0100', '', 'Pharmacy Sales, Stock Receiving, Expiry Tracking, and POS Management System.');

-- Seeded accounts (bcrypt hashes)
-- admin  / Admin@2026   (type = 1, Admin)
-- jsmith / Cashier@2026 (type = 2, Cashier)
INSERT OR IGNORE INTO users (id, name, username, password, type) VALUES
  (1, 'Administrator', 'admin', '$2y$10$tAF/cwOawY/lkf7QLWSYke4ujU/c.Y5jQ0F9MjHiYJGT.sMTvZphu', 1),
  (2, 'John Smith', 'jsmith', '$2y$10$FUvvmFVSjrCTnsbq6oYyPeoSC6glFbVCVsIEPjnMRIu8N/YCCIc3W', 2);
