SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';

-- Drop & recreate database
DROP DATABASE IF EXISTS delina_db;
CREATE DATABASE delina_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE delina_db;

-- ============================================================
-- USERS
-- ============================================================
CREATE TABLE users (
    id         INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    first_name VARCHAR(60)      NOT NULL,
    last_name  VARCHAR(60)      NOT NULL DEFAULT '',
    email      VARCHAR(180)     NOT NULL,
    password   VARCHAR(255)     NOT NULL,
    role       ENUM('user','admin') NOT NULL DEFAULT 'user',
    profile_image VARCHAR(255)   NOT NULL DEFAULT '',
    email_verified_at DATETIME   DEFAULT NULL,
    email_verification_token VARCHAR(128) DEFAULT NULL,
    created_at DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email),
    KEY idx_users_verification_token (email_verification_token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE password_resets (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    token_hash VARCHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    used_at DATETIME DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_password_resets_user_id (user_id),
    KEY idx_password_resets_token_hash (token_hash),
    CONSTRAINT fk_password_resets_users FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE remember_tokens (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    selector VARCHAR(32) NOT NULL,
    token_hash VARCHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_remember_selector (selector),
    KEY idx_remember_user_id (user_id),
    CONSTRAINT fk_remember_users FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- PRODUCTS
-- ============================================================
CREATE TABLE products (
    id               INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    name             VARCHAR(100)     NOT NULL,
    tagline          VARCHAR(200)     NOT NULL DEFAULT '',
    description      TEXT,
    price            DECIMAL(10,2)   NOT NULL DEFAULT 0.00,
    stock            INT             NOT NULL DEFAULT 0,
    image            VARCHAR(255)     NOT NULL DEFAULT '',
    category         VARCHAR(60)      NOT NULL DEFAULT 'eau-de-parfum',
    on_sale          TINYINT(1)      NOT NULL DEFAULT 0,
    discount_percent DECIMAL(5,2)    NOT NULL DEFAULT 0.00,
    created_at       DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_products_category (category),
    KEY idx_products_on_sale  (on_sale)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- ORDERS
-- ============================================================
CREATE TABLE orders (
    id             INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    user_id        INT UNSIGNED     NOT NULL,
    full_name      VARCHAR(120)     NOT NULL DEFAULT '',
    email          VARCHAR(180)     NOT NULL DEFAULT '',
    address        TEXT,
    total          DECIMAL(10,2)   NOT NULL DEFAULT 0.00,
    payment_method ENUM('cod','gcash','maya','bank_transfer') NOT NULL DEFAULT 'cod',
    status         ENUM('pending','processing','completed') NOT NULL DEFAULT 'pending',
    created_at     DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_orders_user_id (user_id),
    KEY idx_orders_status  (status),
    CONSTRAINT fk_orders_users FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- ORDER ITEMS
-- ============================================================
CREATE TABLE order_items (
    id         INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    order_id   INT UNSIGNED     NOT NULL,
    product_id INT UNSIGNED     NOT NULL,
    quantity   INT             NOT NULL DEFAULT 1,
    price      DECIMAL(10,2)   NOT NULL DEFAULT 0.00,
    PRIMARY KEY (id),
    KEY idx_order_items_order_id   (order_id),
    KEY idx_order_items_product_id (product_id),
    CONSTRAINT fk_order_items_orders   FOREIGN KEY (order_id)   REFERENCES orders   (id) ON DELETE CASCADE,
    CONSTRAINT fk_order_items_products FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- CONTACT MESSAGES
-- ============================================================
CREATE TABLE contact_messages (
    id         INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    user_id    INT UNSIGNED     DEFAULT NULL,
    name       VARCHAR(120)     NOT NULL,
    email      VARCHAR(180)     NOT NULL,
    subject    VARCHAR(120)     NOT NULL DEFAULT '',
    message    TEXT             NOT NULL,
    read_at    DATETIME         DEFAULT NULL,
    created_at DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_contact_messages_user_id (user_id),
    KEY idx_contact_messages_read (read_at),
    CONSTRAINT fk_contact_messages_users FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- NEWSLETTER SUBSCRIBERS
-- ============================================================
CREATE TABLE newsletter (
    id         INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    user_id    INT UNSIGNED     DEFAULT NULL,
    email      VARCHAR(180)     NOT NULL,
    status     ENUM('subscribed','unsubscribed') NOT NULL DEFAULT 'subscribed',
    created_at DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_newsletter_email (email),
    UNIQUE KEY uq_newsletter_user_id (user_id),
    CONSTRAINT fk_newsletter_users FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE reviews (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    rating TINYINT UNSIGNED NOT NULL,
    title VARCHAR(120) NOT NULL DEFAULT '',
    body TEXT NOT NULL,
    status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'approved',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_reviews_user_product (user_id, product_id),
    KEY idx_reviews_product_status (product_id, status),
    CONSTRAINT fk_reviews_users FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_reviews_products FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE,
    CONSTRAINT chk_reviews_rating CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE wishlist (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_wishlist_user_product (user_id, product_id),
    KEY idx_wishlist_user_id (user_id),
    CONSTRAINT fk_wishlist_users FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_wishlist_products FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- SEED DATA — Admin user
-- password: admin1234  (bcrypt, cost 12)
-- ============================================================
INSERT INTO users (first_name, last_name, email, password, role, email_verified_at) VALUES
('Admin', 'Delina', 'admin@delinastore.com',
 '$2y$12$9e3D5Z/./Qzy1V2SXG6q8.XKW4B.A.BN1BheSKDXLYuHJ/dYE0Wba',
 'admin', NOW());

-- ============================================================
-- SEED DATA — Products (3 Delina variants with real image refs)
-- ============================================================
INSERT INTO products (name, tagline, description, price, stock, image, category, on_sale, discount_percent) VALUES

('Delina',
 'The Original',
 'The first and most iconic of the three. Delina opens with a burst of Turkish rose and rhubarb that feels almost edible — sweet, slightly tart, impossibly feminine. The heart is a lush peony and lychee accord that evolves throughout the day, eventually settling into a warm, skin-close musk that lingers for hours.',
 12500.00, 24,
 '20260429170109_20260429162438_delina.png',
 'eau-de-parfum', 0, 0.00),

('Delina La Rosée',
 'The Fresh Interpretation',
 'La Rosée is Delina distilled to its purest, most luminous form. Where the original is opulent and full-bodied, La Rosée is cool and crystalline — a dewy rose at dawn rather than in full bloom. The opening is green and slightly aquatic, the heart remains true to the damascena rose, and the dry-down is delicate, barely-there musk.',
 13800.00, 15,
 '20260429170144_20260429162446_larosee.png',
 'eau-de-parfum', 1, 10.00),

('Delina Exclusif',
 'The Intense Edition',
 'Exclusif pushes the damascena rose to its outermost limits. This is the version for those who want to be remembered — an intensely concentrated accord of rose, incense, and oud that commands a room without effort. The dry-down is rich, resinous, and extraordinarily long-lasting on skin and fabric alike.',
 15900.00, 8,
 '20260429170153_20260429162453_exclusif.png',
 'eau-de-parfum', 0, 0.00);

INSERT INTO reviews (user_id, product_id, rating, title, body, status) VALUES
(1, 1, 5, 'Magnetic and luminous', 'The rose is plush, modern, and unforgettable. It feels polished from first spray to dry down.', 'approved'),
(1, 2, 5, 'Fresh rose perfection', 'La Rosee is airy and elegant with a dewy trail that is easy to wear every day.', 'approved'),
(1, 3, 5, 'Deep and memorable', 'Exclusif has the richest trail of the collection. Warm, confident, and beautifully long-lasting.', 'approved');

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- MIGRATION: Add payment_method to existing orders table
-- Run this if you already have the orders table without payment_method
-- ============================================================
-- ALTER TABLE orders
--   ADD COLUMN payment_method ENUM('cod','gcash','maya','bank_transfer')
--   NOT NULL DEFAULT 'cod'
--   AFTER total;

