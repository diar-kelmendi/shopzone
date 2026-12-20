-- ShopZone: full database setup.
-- Safe to run again: it only creates what is missing and never deletes data.
-- A demo category or product is added only when none with the same name exists,
-- so running it again adds no duplicates, but it does add back a demo product or
-- category that was deleted. The demo admin is added only while there is no admin.
-- Run it again after updating the project: the section "Updates" below adds new
-- columns and indexes, and gives the first six demo products their illustrations.

SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS ecommerce_diar
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ecommerce_diar;

CREATE TABLE IF NOT EXISTS users (
  id INT NOT NULL AUTO_INCREMENT,
  username VARCHAR(100) NOT NULL,
  email VARCHAR(190) NOT NULL,
  password VARCHAR(255) NOT NULL,
  role ENUM('user','admin') NOT NULL DEFAULT 'user',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email),
  UNIQUE KEY uq_users_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS categories (
  id INT NOT NULL AUTO_INCREMENT,
  name VARCHAR(100) NOT NULL,
  description TEXT NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Deleting a category leaves its products uncategorized.
CREATE TABLE IF NOT EXISTS products (
  id INT NOT NULL AUTO_INCREMENT,
  name VARCHAR(255) NOT NULL,
  description TEXT NULL,
  price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  image VARCHAR(500) NULL,
  category_id INT NULL,
  stock INT UNSIGNED NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_products_category (category_id),
  KEY idx_products_name (name),
  KEY idx_products_price (price),
  KEY idx_products_created (created_at),
  CONSTRAINT fk_products_category FOREIGN KEY (category_id)
    REFERENCES categories (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- user_id is NULL when the customer deleted their account: the order stays, without a person.
CREATE TABLE IF NOT EXISTS orders (
  id INT NOT NULL AUTO_INCREMENT,
  user_id INT NULL,
  total_price DECIMAL(10,2) NOT NULL,
  status ENUM('pending','processing','shipped','delivered') NOT NULL DEFAULT 'pending',
  email_failed TINYINT(1) NOT NULL DEFAULT 0, -- 1 = the last email to the customer was not sent
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_orders_user (user_id),
  CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Deleting a product keeps the order line, with its quantity and price.
CREATE TABLE IF NOT EXISTS order_items (
  id INT NOT NULL AUTO_INCREMENT,
  order_id INT NOT NULL,
  product_id INT NULL,
  quantity INT NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (id),
  KEY idx_items_order (order_id),
  KEY idx_items_product (product_id),
  CONSTRAINT fk_items_order FOREIGN KEY (order_id)
    REFERENCES orders (id) ON DELETE CASCADE,
  CONSTRAINT fk_items_product FOREIGN KEY (product_id)
    REFERENCES products (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- user_id is only set when the sender was logged in.
CREATE TABLE IF NOT EXISTS contact_messages (
  id INT NOT NULL AUTO_INCREMENT,
  user_id INT NULL,
  name VARCHAR(150) NOT NULL,
  email VARCHAR(190) NOT NULL,
  subject VARCHAR(255) NOT NULL,
  message TEXT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_messages_user (user_id),
  CONSTRAINT fk_messages_user FOREIGN KEY (user_id)
    REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- One review per customer and product, only for delivered orders (checked in PHP)
CREATE TABLE IF NOT EXISTS reviews (
  id INT NOT NULL AUTO_INCREMENT,
  product_id INT NOT NULL,
  user_id INT NOT NULL,
  rating TINYINT UNSIGNED NOT NULL,
  comment TEXT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_reviews_product_user (product_id, user_id),
  KEY idx_reviews_user (user_id),
  CONSTRAINT chk_reviews_rating CHECK (rating BETWEEN 1 AND 5),
  CONSTRAINT fk_reviews_product FOREIGN KEY (product_id)
    REFERENCES products (id) ON DELETE CASCADE,
  CONSTRAINT fk_reviews_user FOREIGN KEY (user_id)
    REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Failed logins, counted per email and per IP address
CREATE TABLE IF NOT EXISTS login_attempts (
  scope ENUM('email','ip') NOT NULL,
  value VARCHAR(190) NOT NULL,
  failures INT UNSIGNED NOT NULL DEFAULT 0,
  last_attempt DATETIME NOT NULL,
  locked_until DATETIME NULL,
  PRIMARY KEY (scope, value)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- How many messages someone sent to the AI assistant this hour, per account or IP
-- address. Only the count is kept here, never the chat itself.
CREATE TABLE IF NOT EXISTS assistant_usage (
  scope ENUM('user','ip') NOT NULL,
  value VARCHAR(64) NOT NULL,
  messages INT UNSIGNED NOT NULL DEFAULT 0,
  window_start DATETIME NOT NULL,
  PRIMARY KEY (scope, value)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Updates for a database made with an earlier version of this file.
-- UNSIGNED makes the database refuse a stock below 0.
UPDATE products SET stock = 0 WHERE stock < 0;
ALTER TABLE products MODIFY stock INT UNSIGNED NOT NULL DEFAULT 0;

SET @add_username_key = IF(
  (SELECT COUNT(*) FROM information_schema.statistics
   WHERE table_schema = DATABASE() AND table_name = 'users' AND index_name = 'uq_users_username') = 0,
  'ALTER TABLE users ADD UNIQUE KEY uq_users_username (username)',
  'DO 0'
);
PREPARE add_username_key FROM @add_username_key;
EXECUTE add_username_key;
DEALLOCATE PREPARE add_username_key;

-- Orders stay when a customer deletes their account
ALTER TABLE orders MODIFY user_id INT NULL;

-- Contact messages remember which account sent them
SET @add_message_user = IF(
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = DATABASE() AND table_name = 'contact_messages' AND column_name = 'user_id') = 0,
  'ALTER TABLE contact_messages
     ADD COLUMN user_id INT NULL AFTER id,
     ADD KEY idx_messages_user (user_id),
     ADD CONSTRAINT fk_messages_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE',
  'DO 0'
);
PREPARE add_message_user FROM @add_message_user;
EXECUTE add_message_user;
DEALLOCATE PREPARE add_message_user;

-- Orders remember when the last email to the customer could not be sent
SET @add_email_failed = IF(
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = DATABASE() AND table_name = 'orders' AND column_name = 'email_failed') = 0,
  'ALTER TABLE orders ADD COLUMN email_failed TINYINT(1) NOT NULL DEFAULT 0 AFTER status',
  'DO 0'
);
PREPARE add_email_failed FROM @add_email_failed;
EXECUTE add_email_failed;
DEALLOCATE PREPARE add_email_failed;

-- Indexes for sorting the shop by name, price and date
SET @add_products_name = IF(
  (SELECT COUNT(*) FROM information_schema.statistics
   WHERE table_schema = DATABASE() AND table_name = 'products' AND index_name = 'idx_products_name') = 0,
  'ALTER TABLE products ADD KEY idx_products_name (name)',
  'DO 0'
);
PREPARE add_products_name FROM @add_products_name;
EXECUTE add_products_name;
DEALLOCATE PREPARE add_products_name;

SET @add_products_price = IF(
  (SELECT COUNT(*) FROM information_schema.statistics
   WHERE table_schema = DATABASE() AND table_name = 'products' AND index_name = 'idx_products_price') = 0,
  'ALTER TABLE products ADD KEY idx_products_price (price)',
  'DO 0'
);
PREPARE add_products_price FROM @add_products_price;
EXECUTE add_products_price;
DEALLOCATE PREPARE add_products_price;

SET @add_products_created = IF(
  (SELECT COUNT(*) FROM information_schema.statistics
   WHERE table_schema = DATABASE() AND table_name = 'products' AND index_name = 'idx_products_created') = 0,
  'ALTER TABLE products ADD KEY idx_products_created (created_at)',
  'DO 0'
);
PREPARE add_products_created FROM @add_products_created;
EXECUTE add_products_created;
DEALLOCATE PREPARE add_products_created;

-- The first six demo products show drawings made for this project. Older copies of
-- this database stored photo links (from Unsplash, later in assets/images/photos).
UPDATE products SET image = 'illustrations/laptop-slate.svg' WHERE image = 'photos/gaming-laptop.jpg' OR image LIKE 'https://images.unsplash.com/photo-1603302576837-37561b2e2302%';
UPDATE products SET image = 'illustrations/smartphone-navy.svg' WHERE image = 'photos/iphone.jpg' OR image LIKE 'https://images.unsplash.com/photo-1616348436168-de43ad0db179%';
UPDATE products SET image = 'illustrations/headphones-black.svg' WHERE image = 'photos/wireless-headphones.jpg' OR image LIKE 'https://images.unsplash.com/photo-1618366712010-f4ae9c647dcb%';
UPDATE products SET image = 'illustrations/tshirt-white.svg' WHERE image = 'photos/white-tshirt.jpg' OR image LIKE 'https://images.unsplash.com/photo-1521572163474-6864f9cf17ab%';
UPDATE products SET image = 'illustrations/shoe-green.svg' WHERE image = 'photos/green-shoe.jpg' OR image LIKE 'https://images.unsplash.com/photo-1560343090-f0409e92791a%';
UPDATE products SET image = 'illustrations/lamp-white.svg' WHERE image = 'photos/ceiling-lamp.jpg' OR image LIKE 'https://images.unsplash.com/photo-1513506003901-1e6a229e2d15%';

-- Demo admin (the password is stored only as a hash)
INSERT INTO users (username, email, password, role)
SELECT 'Admin', 'admin@example.com', '$2y$10$nUznf.0vT350rBJoU.QQleRB8aD0IIikhiuKwCWv3JZfVgigAk90y', 'admin'
FROM (SELECT COUNT(*) AS n FROM users WHERE role = 'admin' OR email = 'admin@example.com' OR username = 'Admin') AS existing
WHERE existing.n = 0;

-- Demo categories: each one is added when no category has that name
INSERT INTO categories (name, description)
SELECT d.name, d.description FROM (
  SELECT 1 AS pos, 'Electronics' AS name, 'Laptops, phones and audio' AS description
  UNION ALL SELECT 2, 'Clothing', 'Clothes and shoes'
  UNION ALL SELECT 3, 'Home', 'Lighting and things for the house'
  UNION ALL SELECT 4, 'Computer Accessories', 'Mice, keyboards, monitors and storage'
  UNION ALL SELECT 5, 'Kitchen', 'Cooking, coffee and tableware'
  UNION ALL SELECT 6, 'Sports & Outdoors', 'Balls, fitness and camping'
  UNION ALL SELECT 7, 'Office & School', 'Notebooks, pens and desk items'
  UNION ALL SELECT 8, 'Bags & Travel', 'Backpacks, suitcases and travel items'
  UNION ALL SELECT 9, 'Games & Toys', 'Board games, puzzles and toys'
) AS d
WHERE NOT EXISTS (SELECT 1 FROM categories c WHERE c.name = d.name)
ORDER BY d.pos;

-- Demo products: each one is added when no product has that name.
-- Brand and product names belong to their owners; the prices are made up for the demo.
INSERT INTO products (name, description, price, image, category_id, stock)
SELECT d.name, d.description, d.price, d.image,
       (SELECT MIN(c.id) FROM categories c WHERE c.name = d.category),
       d.stock
FROM (
  SELECT 1 AS pos, 'Gaming Laptop 15"' AS name, 'Demo product: 15-inch gaming laptop with a fast display.' AS description, 1299.00 AS price, 'illustrations/laptop-slate.svg' AS image, 'Electronics' AS category, 8 AS stock
  UNION ALL SELECT 2, 'iPhone 128 GB', 'Demo product: smartphone with 128 GB of storage.', 799.00, 'illustrations/smartphone-navy.svg', 'Electronics', 15
  UNION ALL SELECT 3, 'Wireless Headphones', 'Demo product: over-ear wireless headphones.', 199.99, 'illustrations/headphones-black.svg', 'Electronics', 25
  UNION ALL SELECT 4, 'White T-Shirt', 'Demo product: plain white cotton T-shirt.', 19.99, 'illustrations/tshirt-white.svg', 'Clothing', 50
  UNION ALL SELECT 5, 'Green Suede Shoes', 'Demo product: lace-up suede shoes.', 89.90, 'illustrations/shoe-green.svg', 'Clothing', 12
  UNION ALL SELECT 6, 'Ceiling Lamp', 'Demo product: white pendant lamp.', 49.50, 'illustrations/lamp-white.svg', 'Home', 20
  UNION ALL SELECT 7, 'Samsung Galaxy S25', 'Demo product: Android smartphone.', 829.00, 'illustrations/smartphone-slate.svg', 'Electronics', 55
  UNION ALL SELECT 8, 'Levi''s 501 Original Jeans', 'Demo product: straight-leg denim jeans with a button fly.', 89.00, 'illustrations/jeans-navy.svg', 'Clothing', 3
  UNION ALL SELECT 9, 'Philips Hue White E27 Bulb', 'Demo product: smart LED bulb that can be controlled with an app.', 17.99, 'illustrations/bulb-white.svg', 'Home', 60
  UNION ALL SELECT 10, 'Logitech MX Master 3S', 'Demo product: wireless mouse with quiet clicks.', 99.99, 'illustrations/mouse-slate.svg', 'Computer Accessories', 35
  UNION ALL SELECT 11, 'Bialetti Moka Express, 6 Cups', 'Demo product: aluminium stovetop coffee maker for 6 cups.', 39.90, 'illustrations/mokapot-slate.svg', 'Kitchen', 44
  UNION ALL SELECT 12, 'Wilson Evolution Basketball, Size 7', 'Demo product: indoor basketball.', 69.99, 'illustrations/basketball-amber.svg', 'Sports & Outdoors', 56
  UNION ALL SELECT 13, 'Moleskine Classic Notebook, Large, Ruled', 'Demo product: hard-cover ruled notebook with an elastic closure.', 22.50, 'illustrations/notebook-black.svg', 'Office & School', 49
  UNION ALL SELECT 14, 'Eastpak Padded Pak''r Backpack', 'Demo product: backpack with a padded back.', 55.00, 'illustrations/backpack-navy.svg', 'Bags & Travel', 2
  UNION ALL SELECT 15, 'Rubik''s Cube 3x3', 'Demo product: classic 3x3 puzzle cube.', 11.99, 'illustrations/puzzlecube-black.svg', 'Games & Toys', 34
  UNION ALL SELECT 16, 'Google Pixel 9', 'Demo product: Android smartphone.', 699.00, 'illustrations/smartphone-teal.svg', 'Electronics', 5
  UNION ALL SELECT 17, 'Slim Fit Jeans', 'Demo product: slim fit stretch jeans.', 39.99, 'illustrations/jeans-slate.svg', 'Clothing', 17
  UNION ALL SELECT 18, 'LED Bulbs, 4-Pack', 'Demo product: four warm white LED bulbs.', 9.99, 'illustrations/bulb-amber.svg', 'Home', 5
  UNION ALL SELECT 19, 'Wireless Mouse', 'Demo product: simple wireless mouse.', 19.99, 'illustrations/mouse-rose.svg', 'Computer Accessories', 10
  UNION ALL SELECT 20, 'Drip Coffee Maker', 'Demo product: filter coffee machine with a glass jug.', 49.99, 'illustrations/coffeemaker-black.svg', 'Kitchen', 2
  UNION ALL SELECT 21, 'Football, Size 5', 'Demo product: football for training and matches.', 24.99, 'illustrations/football-white.svg', 'Sports & Outdoors', 7
  UNION ALL SELECT 22, 'Spiral Notebooks A4, 3-Pack', 'Demo product: three spiral notebooks with lined paper.', 8.99, 'illustrations/spiralnotebook-teal.svg', 'Office & School', 7
  UNION ALL SELECT 23, 'School Backpack', 'Demo product: backpack with two compartments.', 34.99, 'illustrations/backpack-rose.svg', 'Bags & Travel', 5
  UNION ALL SELECT 24, 'UNO Card Game', 'Demo product: card game for 2 to 10 players.', 9.99, 'illustrations/cards-rose.svg', 'Games & Toys', 42
  UNION ALL SELECT 25, 'iPhone 16', 'Demo product: smartphone with iOS.', 829.00, 'illustrations/smartphone-rose.svg', 'Electronics', 17
  UNION ALL SELECT 26, 'Chino Trousers', 'Demo product: cotton chino trousers.', 44.00, 'illustrations/jeans-amber.svg', 'Clothing', 36
  UNION ALL SELECT 27, 'Desk Lamp', 'Demo product: LED desk lamp with an adjustable arm.', 34.99, 'illustrations/desklamp-navy.svg', 'Home', 27
  UNION ALL SELECT 28, 'Mechanical Keyboard', 'Demo product: mechanical keyboard with backlit keys.', 79.00, 'illustrations/keyboard-black.svg', 'Computer Accessories', 20
  UNION ALL SELECT 29, 'Electric Kettle', 'Demo product: 1.7-litre electric kettle.', 29.99, 'illustrations/kettle-white.svg', 'Kitchen', 3
  UNION ALL SELECT 30, 'Volleyball', 'Demo product: soft volleyball for indoor and beach play.', 29.99, 'illustrations/volleyball-navy.svg', 'Sports & Outdoors', 0
  UNION ALL SELECT 31, 'Pilot G2 Gel Pens, 4-Pack', 'Demo product: four retractable gel pens.', 7.49, 'illustrations/pen-black.svg', 'Office & School', 5
  UNION ALL SELECT 32, 'Samsonite Carry-On Spinner Suitcase', 'Demo product: carry-on suitcase with four wheels.', 179.00, 'illustrations/suitcase-black.svg', 'Bags & Travel', 26
  UNION ALL SELECT 33, 'Catan Board Game', 'Demo product: board game for 3 to 4 players.', 44.99, 'illustrations/boardgame-amber.svg', 'Games & Toys', 0
  UNION ALL SELECT 34, 'Basic Android Phone 64 GB', 'Demo product: simple Android smartphone with 64 GB of storage.', 149.00, 'illustrations/smartphone-black.svg', 'Electronics', 59
  UNION ALL SELECT 35, 'Nike Air Force 1 ''07', 'Demo product: low-top leather sneakers.', 115.00, 'illustrations/sneaker-white.svg', 'Clothing', 39
  UNION ALL SELECT 36, 'Floor Lamp', 'Demo product: tall floor lamp with a fabric shade.', 79.00, 'illustrations/floorlamp-amber.svg', 'Home', 8
  UNION ALL SELECT 37, 'Wireless Keyboard', 'Demo product: slim wireless keyboard.', 34.99, 'illustrations/keyboard-white.svg', 'Computer Accessories', 16
  UNION ALL SELECT 38, 'Toaster', 'Demo product: toaster for two slices.', 34.99, 'illustrations/toaster-rose.svg', 'Kitchen', 13
  UNION ALL SELECT 39, 'Tennis Racket', 'Demo product: light tennis racket for beginners.', 79.00, 'illustrations/racket-rose.svg', 'Sports & Outdoors', 48
  UNION ALL SELECT 40, 'Ballpoint Pens, 10-Pack', 'Demo product: ten blue ballpoint pens.', 3.99, 'illustrations/pen-navy.svg', 'Office & School', 0
  UNION ALL SELECT 41, 'Large Hard-Shell Suitcase', 'Demo product: large suitcase with a hard shell.', 119.00, 'illustrations/suitcase-teal.svg', 'Bags & Travel', 24
  UNION ALL SELECT 42, 'Wooden Chess Set', 'Demo product: wooden chess board with pieces.', 34.99, 'illustrations/chess-amber.svg', 'Games & Toys', 32
  UNION ALL SELECT 43, 'Sony WH-1000XM5', 'Demo product: over-ear wireless headphones with noise cancelling.', 329.00, 'illustrations/headphones-slate.svg', 'Electronics', 0
  UNION ALL SELECT 44, 'Adidas Stan Smith', 'Demo product: low-top leather tennis sneakers.', 99.00, 'illustrations/sneaker-green.svg', 'Clothing', 35
  UNION ALL SELECT 45, 'Scented Candle', 'Demo product: scented candle in a glass jar.', 14.99, 'illustrations/candle-plum.svg', 'Home', 0
  UNION ALL SELECT 46, 'Samsung T7 Portable SSD 1 TB', 'Demo product: portable SSD with USB-C.', 109.00, 'illustrations/drive-navy.svg', 'Computer Accessories', 16
  UNION ALL SELECT 47, 'Blender', 'Demo product: blender for smoothies and soups.', 59.00, 'illustrations/blender-teal.svg', 'Kitchen', 30
  UNION ALL SELECT 48, 'Tennis Balls, 3-Pack', 'Demo product: three tennis balls.', 6.99, 'illustrations/tennisball-green.svg', 'Sports & Outdoors', 0
  UNION ALL SELECT 49, 'Highlighters, 6-Pack', 'Demo product: six highlighters in different colours.', 5.99, 'illustrations/highlighter-amber.svg', 'Office & School', 32
  UNION ALL SELECT 50, 'Laptop Sleeve 14"', 'Demo product: padded sleeve for 14-inch laptops.', 19.99, 'illustrations/sleeve-slate.svg', 'Bags & Travel', 55
  UNION ALL SELECT 51, 'Jigsaw Puzzle, 1000 Pieces', 'Demo product: jigsaw puzzle with 1000 pieces.', 16.99, 'illustrations/puzzle-teal.svg', 'Games & Toys', 43
  UNION ALL SELECT 52, 'AirPods Pro 2', 'Demo product: wireless in-ear earbuds with noise cancelling and a charging case.', 229.00, 'illustrations/earbuds-white.svg', 'Electronics', 1
  UNION ALL SELECT 53, 'Converse Chuck Taylor All Star High Top', 'Demo product: high-top canvas sneakers.', 65.00, 'illustrations/hightop-black.svg', 'Clothing', 36
  UNION ALL SELECT 54, 'Throw Pillow', 'Demo product: square cushion with a removable cover.', 19.99, 'illustrations/pillow-teal.svg', 'Home', 11
  UNION ALL SELECT 55, 'External Hard Drive 2 TB', 'Demo product: portable hard drive with USB.', 79.00, 'illustrations/drive-black.svg', 'Computer Accessories', 45
  UNION ALL SELECT 56, 'Non-Stick Frying Pan 28 cm', 'Demo product: non-stick frying pan.', 27.99, 'illustrations/pan-black.svg', 'Kitchen', 39
  UNION ALL SELECT 57, 'Yoga Mat', 'Demo product: non-slip yoga mat with a strap.', 24.99, 'illustrations/yogamat-plum.svg', 'Sports & Outdoors', 49
  UNION ALL SELECT 58, 'Coloured Pencils, 24 Pack', 'Demo product: 24 coloured pencils.', 9.99, 'illustrations/pencils-rose.svg', 'Office & School', 3
  UNION ALL SELECT 59, 'Canvas Tote Bag', 'Demo product: cotton canvas bag with two handles.', 14.99, 'illustrations/tote-amber.svg', 'Bags & Travel', 34
  UNION ALL SELECT 60, 'Playing Cards', 'Demo product: deck of 52 playing cards and jokers.', 4.99, 'illustrations/cards-navy.svg', 'Games & Toys', 57
  UNION ALL SELECT 61, 'Wireless Earbuds', 'Demo product: Bluetooth in-ear earbuds with a charging case.', 39.99, 'illustrations/earbuds-navy.svg', 'Electronics', 37
  UNION ALL SELECT 62, 'Running Shoes', 'Demo product: light running shoes with a soft sole.', 59.99, 'illustrations/sneaker-rose.svg', 'Clothing', 56
  UNION ALL SELECT 63, 'Fleece Blanket', 'Demo product: soft fleece blanket for the sofa.', 29.99, 'illustrations/blanket-rose.svg', 'Home', 47
  UNION ALL SELECT 64, 'USB Flash Drive 64 GB', 'Demo product: small USB flash drive.', 12.99, 'illustrations/usbstick-rose.svg', 'Computer Accessories', 14
  UNION ALL SELECT 65, 'Cooking Pot 5 L', 'Demo product: stainless steel pot with a lid.', 39.00, 'illustrations/pot-slate.svg', 'Kitchen', 18
  UNION ALL SELECT 66, 'Dumbbells, 2 x 5 kg', 'Demo product: two 5 kg dumbbells.', 39.99, 'illustrations/dumbbell-black.svg', 'Sports & Outdoors', 0
  UNION ALL SELECT 67, 'Casio fx-991EX Calculator', 'Demo product: scientific calculator for school.', 24.99, 'illustrations/calculator-black.svg', 'Office & School', 18
  UNION ALL SELECT 68, 'Duffel Bag', 'Demo product: sports and travel bag.', 39.99, 'illustrations/duffel-navy.svg', 'Bags & Travel', 13
  UNION ALL SELECT 69, 'Memory Card Game', 'Demo product: picture pairs game for children.', 12.99, 'illustrations/cards-green.svg', 'Games & Toys', 35
  UNION ALL SELECT 70, 'Wired Earphones', 'Demo product: in-ear earphones with a cable.', 12.99, 'illustrations/earbuds-rose.svg', 'Electronics', 0
  UNION ALL SELECT 71, 'Ankle Boots', 'Demo product: leather ankle boots.', 99.00, 'illustrations/boot-amber.svg', 'Clothing', 1
  UNION ALL SELECT 72, 'Cotton Bed Sheet Set', 'Demo product: cotton bed sheet set.', 39.00, 'illustrations/blanket-navy.svg', 'Home', 4
  UNION ALL SELECT 73, '24-inch Monitor', 'Demo product: 24-inch Full HD monitor.', 139.00, 'illustrations/monitor-slate.svg', 'Computer Accessories', 57
  UNION ALL SELECT 74, 'Chef''s Knife', 'Demo product: kitchen knife with a 20 cm blade.', 24.99, 'illustrations/knife-black.svg', 'Kitchen', 0
  UNION ALL SELECT 75, 'Jump Rope', 'Demo product: adjustable jump rope.', 9.99, 'illustrations/jumprope-rose.svg', 'Sports & Outdoors', 0
  UNION ALL SELECT 76, 'Desk Organizer', 'Demo product: holder for pens and small office items.', 17.99, 'illustrations/organizer-slate.svg', 'Office & School', 28
  UNION ALL SELECT 77, 'Crossbody Bag', 'Demo product: small bag with a long strap.', 32.00, 'illustrations/shoulderbag-rose.svg', 'Bags & Travel', 2
  UNION ALL SELECT 78, 'Building Blocks, 500 Pieces', 'Demo product: box of plastic building blocks.', 29.99, 'illustrations/blocks-rose.svg', 'Games & Toys', 25
  UNION ALL SELECT 79, 'Kindle Paperwhite', 'Demo product: e-reader with a built-in light.', 159.99, 'illustrations/ereader-black.svg', 'Electronics', 1
  UNION ALL SELECT 80, 'Leather Loafers', 'Demo product: slip-on leather loafers.', 79.00, 'illustrations/shoe-black.svg', 'Clothing', 40
  UNION ALL SELECT 81, 'Wall Clock', 'Demo product: round wall clock with a quiet movement.', 24.99, 'illustrations/clock-black.svg', 'Home', 5
  UNION ALL SELECT 82, '27-inch Monitor', 'Demo product: 27-inch monitor for work and games.', 229.00, 'illustrations/monitor-black.svg', 'Computer Accessories', 41
  UNION ALL SELECT 83, 'Wooden Cutting Board', 'Demo product: wooden board for cutting food.', 18.99, 'illustrations/cuttingboard-amber.svg', 'Kitchen', 4
  UNION ALL SELECT 84, 'Resistance Bands, Set of 5', 'Demo product: five exercise bands of different strengths.', 19.99, 'illustrations/bands-teal.svg', 'Sports & Outdoors', 2
  UNION ALL SELECT 85, 'Stapler', 'Demo product: desk stapler for up to 20 sheets.', 11.99, 'illustrations/stapler-rose.svg', 'Office & School', 12
  UNION ALL SELECT 86, 'Travel Wallet', 'Demo product: wallet for passports, cards and tickets.', 24.99, 'illustrations/wallet-black.svg', 'Bags & Travel', 6
  UNION ALL SELECT 87, 'Teddy Bear', 'Demo product: soft teddy bear.', 19.99, 'illustrations/teddy-amber.svg', 'Games & Toys', 26
  UNION ALL SELECT 88, '10-inch Tablet 64 GB', 'Demo product: Android tablet with a 10-inch screen.', 229.00, 'illustrations/tablet-teal.svg', 'Electronics', 39
  UNION ALL SELECT 89, 'Black T-Shirt', 'Demo product: plain black cotton T-shirt.', 19.99, 'illustrations/tshirt-black.svg', 'Clothing', 33
  UNION ALL SELECT 90, 'Ceramic Plant Pot', 'Demo product: ceramic pot for indoor plants.', 16.99, 'illustrations/plantpot-amber.svg', 'Home', 39
  UNION ALL SELECT 91, 'HD Webcam', 'Demo product: webcam with a built-in microphone.', 49.99, 'illustrations/webcam-black.svg', 'Computer Accessories', 47
  UNION ALL SELECT 92, 'Ceramic Mugs, Set of 4', 'Demo product: four ceramic mugs.', 22.00, 'illustrations/mug-teal.svg', 'Kitchen', 2
  UNION ALL SELECT 93, 'Insulated Water Bottle 750 ml', 'Demo product: steel bottle that keeps drinks cold or hot.', 24.99, 'illustrations/bottle-teal.svg', 'Sports & Outdoors', 32
  UNION ALL SELECT 94, 'Sticky Notes, 6 Pads', 'Demo product: six pads of sticky notes.', 6.49, 'illustrations/stickynotes-amber.svg', 'Office & School', 3
  UNION ALL SELECT 95, 'Neck Pillow', 'Demo product: soft travel pillow.', 16.99, 'illustrations/neckpillow-plum.svg', 'Bags & Travel', 34
  UNION ALL SELECT 96, 'Remote Control Car', 'Demo product: toy car with a remote control.', 39.99, 'illustrations/rccar-rose.svg', 'Games & Toys', 2
  UNION ALL SELECT 97, 'iPad (10th generation)', 'Demo product: tablet with a 10.9-inch screen.', 349.00, 'illustrations/tablet-plum.svg', 'Electronics', 1
  UNION ALL SELECT 98, 'Striped T-Shirt', 'Demo product: cotton T-shirt with stripes.', 22.00, 'illustrations/tshirt-navy.svg', 'Clothing', 0
  UNION ALL SELECT 99, 'Bath Towel Set', 'Demo product: two bath towels and two hand towels.', 34.00, 'illustrations/towel-teal.svg', 'Home', 51
  UNION ALL SELECT 100, 'USB-C Hub', 'Demo product: hub that adds USB, HDMI and card reader ports.', 34.99, 'illustrations/hub-slate.svg', 'Computer Accessories', 39
  UNION ALL SELECT 101, 'Dinner Plates, Set of 6', 'Demo product: six white dinner plates.', 34.99, 'illustrations/plate-navy.svg', 'Kitchen', 5
  UNION ALL SELECT 102, 'Two-Person Tent', 'Demo product: light camping tent for two people.', 119.00, 'illustrations/tent-green.svg', 'Sports & Outdoors', 57
  UNION ALL SELECT 103, 'Ring Binder A4', 'Demo product: ring binder for A4 paper.', 4.99, 'illustrations/binder-navy.svg', 'Office & School', 23
  UNION ALL SELECT 104, 'Packing Cubes, Set of 4', 'Demo product: four zip bags that keep a suitcase tidy.', 22.99, 'illustrations/cubes-teal.svg', 'Bags & Travel', 5
  UNION ALL SELECT 105, 'Kite', 'Demo product: kite with a tail and line.', 15.99, 'illustrations/kite-teal.svg', 'Games & Toys', 18
  UNION ALL SELECT 106, '14-inch Laptop 8 GB RAM', 'Demo product: light 14-inch laptop for school and office work.', 549.00, 'illustrations/laptop-navy.svg', 'Electronics', 39
  UNION ALL SELECT 107, 'Polo Shirt', 'Demo product: short-sleeved cotton polo shirt.', 29.99, 'illustrations/tshirt-teal.svg', 'Clothing', 28
  UNION ALL SELECT 108, 'Picture Frame', 'Demo product: picture frame for a 13 x 18 cm photo.', 12.99, 'illustrations/frame-black.svg', 'Home', 17
  UNION ALL SELECT 109, 'Laptop Stand', 'Demo product: aluminium stand that raises a laptop.', 29.99, 'illustrations/laptopstand-slate.svg', 'Computer Accessories', 22
  UNION ALL SELECT 110, 'Glass Food Containers, Set of 3', 'Demo product: glass containers with lids.', 26.99, 'illustrations/container-green.svg', 'Kitchen', 9
  UNION ALL SELECT 111, 'Sleeping Bag', 'Demo product: sleeping bag for camping in summer.', 59.00, 'illustrations/sleepingbag-navy.svg', 'Sports & Outdoors', 17
  UNION ALL SELECT 112, 'Office Chair', 'Demo product: office chair with wheels and adjustable height.', 129.00, 'illustrations/chair-black.svg', 'Office & School', 15
  UNION ALL SELECT 113, 'Luggage Tags, 2-Pack', 'Demo product: two tags with a name card.', 7.99, 'illustrations/luggagetag-amber.svg', 'Bags & Travel', 47
  UNION ALL SELECT 114, 'Yo-Yo', 'Demo product: wooden yo-yo.', 5.99, 'illustrations/yoyo-plum.svg', 'Games & Toys', 5
  UNION ALL SELECT 115, 'MacBook Air 13" M3', 'Demo product: thin 13-inch laptop with macOS.', 1099.00, 'illustrations/laptop-rose.svg', 'Electronics', 15
  UNION ALL SELECT 116, 'Hoodie', 'Demo product: soft cotton hoodie with a front pocket.', 44.99, 'illustrations/hoodie-slate.svg', 'Clothing', 49
  UNION ALL SELECT 117, 'Round Wall Mirror', 'Demo product: round mirror with a metal frame.', 59.00, 'illustrations/mirror-amber.svg', 'Home', 25
  UNION ALL SELECT 118, 'Large Mouse Pad', 'Demo product: large cloth mouse pad.', 14.99, 'illustrations/mousepad-navy.svg', 'Computer Accessories', 31
  UNION ALL SELECT 119, 'Cutlery Set, 24 Pieces', 'Demo product: stainless steel cutlery for six people.', 39.99, 'illustrations/cutlery-slate.svg', 'Kitchen', 0
  UNION ALL SELECT 120, 'Hiking Backpack 30 L', 'Demo product: 30-litre backpack for day hikes.', 69.00, 'illustrations/backpack-green.svg', 'Sports & Outdoors', 45
  UNION ALL SELECT 121, 'Whiteboard 60 x 40 cm', 'Demo product: small whiteboard with a pen tray.', 29.99, 'illustrations/whiteboard-slate.svg', 'Office & School', 10
  UNION ALL SELECT 122, 'Dice Set', 'Demo product: set of six dice.', 6.99, 'illustrations/dice-rose.svg', 'Games & Toys', 38
  UNION ALL SELECT 123, 'Bluetooth Speaker', 'Demo product: small portable Bluetooth speaker.', 49.99, 'illustrations/speaker-teal.svg', 'Electronics', 26
  UNION ALL SELECT 124, 'Zip Hoodie', 'Demo product: hoodie with a full zip.', 49.99, 'illustrations/hoodie-rose.svg', 'Clothing', 7
  UNION ALL SELECT 125, 'Storage Basket', 'Demo product: woven basket for storage.', 21.99, 'illustrations/basket-amber.svg', 'Home', 58
  UNION ALL SELECT 126, 'USB Microphone', 'Demo product: USB microphone with a desk stand.', 69.00, 'illustrations/microphone-black.svg', 'Computer Accessories', 5
  UNION ALL SELECT 127, 'Wooden Spoon Set', 'Demo product: three wooden spoons for cooking.', 12.99, 'illustrations/cutlery-amber.svg', 'Kitchen', 0
  UNION ALL SELECT 128, 'Bike Helmet', 'Demo product: bike helmet with air vents.', 49.00, 'illustrations/helmet-rose.svg', 'Sports & Outdoors', 2
  UNION ALL SELECT 129, 'Pencil Case', 'Demo product: pencil case with a zip.', 9.99, 'illustrations/pencilcase-plum.svg', 'Office & School', 0
  UNION ALL SELECT 130, 'Wooden Toy Train', 'Demo product: wooden train with wagons.', 34.99, 'illustrations/train-navy.svg', 'Games & Toys', 19
  UNION ALL SELECT 131, 'JBL Flip 6', 'Demo product: portable Bluetooth speaker.', 109.00, 'illustrations/speaker-rose.svg', 'Electronics', 51
  UNION ALL SELECT 132, 'Knit Sweater', 'Demo product: warm knitted sweater.', 54.00, 'illustrations/sweater-amber.svg', 'Clothing', 2
  UNION ALL SELECT 133, 'Kitchen Scale', 'Demo product: digital kitchen scale.', 19.99, 'illustrations/scale-white.svg', 'Kitchen', 47
  UNION ALL SELECT 134, 'Camping Lantern', 'Demo product: LED camping lantern.', 22.99, 'illustrations/lantern-green.svg', 'Sports & Outdoors', 40
  UNION ALL SELECT 135, 'Frisbee', 'Demo product: flying disc for the park.', 9.99, 'illustrations/frisbee-amber.svg', 'Games & Toys', 14
  UNION ALL SELECT 136, 'Smart Speaker', 'Demo product: speaker with a voice assistant and Wi-Fi.', 59.00, 'illustrations/speaker-slate.svg', 'Electronics', 38
  UNION ALL SELECT 137, 'Rain Jacket', 'Demo product: light waterproof jacket with a hood.', 79.00, 'illustrations/jacket-teal.svg', 'Clothing', 9
  UNION ALL SELECT 138, 'Oven Mitts, Pair', 'Demo product: two heat-resistant oven mitts.', 11.99, 'illustrations/mitt-rose.svg', 'Kitchen', 54
  UNION ALL SELECT 139, 'Swimming Goggles', 'Demo product: swimming goggles with an adjustable strap.', 14.99, 'illustrations/goggles-navy.svg', 'Sports & Outdoors', 17
  UNION ALL SELECT 140, 'Plush Dinosaur', 'Demo product: soft toy dinosaur.', 17.99, 'illustrations/teddy-green.svg', 'Games & Toys', 30
  UNION ALL SELECT 141, 'Smartwatch', 'Demo product: smartwatch with step counter and notifications.', 129.00, 'illustrations/smartwatch-black.svg', 'Electronics', 35
  UNION ALL SELECT 142, 'Winter Puffer Jacket', 'Demo product: padded winter jacket.', 129.00, 'illustrations/jacket-navy.svg', 'Clothing', 0
  UNION ALL SELECT 143, 'Fitness Tracker', 'Demo product: slim fitness band that counts steps.', 49.00, 'illustrations/smartwatch-teal.svg', 'Electronics', 30
  UNION ALL SELECT 144, 'Denim Jacket', 'Demo product: classic denim jacket.', 69.00, 'illustrations/jacket-slate.svg', 'Clothing', 30
  UNION ALL SELECT 145, '55-inch 4K TV', 'Demo product: 55-inch smart TV with a 4K screen.', 449.00, 'illustrations/tv-black.svg', 'Electronics', 36
  UNION ALL SELECT 146, 'Summer Dress', 'Demo product: light cotton summer dress.', 49.00, 'illustrations/dress-plum.svg', 'Clothing', 28
  UNION ALL SELECT 147, 'Digital Camera', 'Demo product: compact digital camera with zoom.', 279.00, 'illustrations/camera-black.svg', 'Electronics', 59
  UNION ALL SELECT 148, 'Baseball Cap', 'Demo product: cotton cap with an adjustable strap.', 17.99, 'illustrations/cap-rose.svg', 'Clothing', 19
  UNION ALL SELECT 149, 'Action Camera', 'Demo product: small action camera with a waterproof case.', 99.00, 'illustrations/actioncam-slate.svg', 'Electronics', 37
  UNION ALL SELECT 150, 'Beanie', 'Demo product: knitted winter hat.', 14.99, 'illustrations/beanie-teal.svg', 'Clothing', 33
  UNION ALL SELECT 151, 'Power Bank 10,000 mAh', 'Demo product: portable battery to charge a phone on the go.', 29.99, 'illustrations/powerbank-navy.svg', 'Electronics', 4
  UNION ALL SELECT 152, 'Wool Scarf', 'Demo product: soft wool scarf.', 24.99, 'illustrations/scarf-rose.svg', 'Clothing', 30
  UNION ALL SELECT 153, 'USB-C Charger 30 W', 'Demo product: wall charger with one USB-C port.', 19.99, 'illustrations/charger-white.svg', 'Electronics', 5
  UNION ALL SELECT 154, 'Leather Belt', 'Demo product: leather belt with a metal buckle.', 29.00, 'illustrations/belt-amber.svg', 'Clothing', 8
  UNION ALL SELECT 155, 'Portable Radio', 'Demo product: small FM radio with a handle.', 34.99, 'illustrations/radio-amber.svg', 'Electronics', 3
  UNION ALL SELECT 156, 'Sports Socks, 3 Pairs', 'Demo product: three pairs of cotton sports socks.', 12.99, 'illustrations/socks-white.svg', 'Clothing', 47
) AS d
WHERE NOT EXISTS (SELECT 1 FROM products p WHERE p.name = d.name)
ORDER BY d.pos;
