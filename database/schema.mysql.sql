-- Phone Store — schéma MySQL / MariaDB (OVH mutualisé). Encodage utf8mb4.
-- Les dates sont fournies par PHP au format 'Y-m-d H:i:s' (compatibilité SQLite).
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS products (
  id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  slug              VARCHAR(160) NOT NULL,
  name              VARCHAR(160) NOT NULL,
  brand             VARCHAR(30)  NOT NULL,
  category          VARCHAR(30)  NOT NULL,
  price             INT UNSIGNED NOT NULL,
  old_price         INT UNSIGNED NULL,
  stock             INT UNSIGNED NOT NULL DEFAULT 0,
  badge             VARCHAR(20)  NULL,
  short_description VARCHAR(255) NOT NULL DEFAULT '',
  description       TEXT NULL,
  specs             TEXT NULL,
  is_active         TINYINT(1) NOT NULL DEFAULT 1,
  is_demo           TINYINT(1) NOT NULL DEFAULT 0,
  created_at        DATETIME NOT NULL,
  updated_at        DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_products_slug (slug),
  KEY idx_products_category (category),
  KEY idx_products_brand (brand)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS product_images (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  product_id  INT UNSIGNED NOT NULL,
  filename    VARCHAR(100) NOT NULL,
  position    INT UNSIGNED NOT NULL DEFAULT 0,
  created_at  DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_images_product (product_id),
  CONSTRAINT fk_images_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS orders (
  id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  number            VARCHAR(20)  NOT NULL,
  public_token      CHAR(32)     NOT NULL,
  customer_name     VARCHAR(120) NOT NULL,
  customer_phone    VARCHAR(30)  NOT NULL,
  customer_email    VARCHAR(160) NULL,
  delivery_mode     VARCHAR(30)  NOT NULL,
  delivery_address  TEXT NULL,
  delivery_fee      INT UNSIGNED NOT NULL DEFAULT 0,
  subtotal          INT UNSIGNED NOT NULL,
  total             INT UNSIGNED NOT NULL,
  payment_method    VARCHAR(20)  NOT NULL,
  payment_reference VARCHAR(60)  NULL,
  status            VARCHAR(20)  NOT NULL DEFAULT 'nouvelle',
  customer_note     TEXT NULL,
  admin_note        TEXT NULL,
  created_at        DATETIME NOT NULL,
  updated_at        DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_orders_number (number),
  UNIQUE KEY uq_orders_token (public_token),
  KEY idx_orders_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS order_items (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id      INT UNSIGNED NOT NULL,
  product_id    INT UNSIGNED NULL,
  product_name  VARCHAR(160) NOT NULL,
  unit_price    INT UNSIGNED NOT NULL,
  quantity      INT UNSIGNED NOT NULL,
  line_total    INT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  KEY idx_items_order (order_id),
  CONSTRAINT fk_items_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE,
  CONSTRAINT fk_items_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS settings (
  setting_key   VARCHAR(60) NOT NULL,
  setting_value TEXT NOT NULL,
  PRIMARY KEY (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admin_users (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username       VARCHAR(60)  NOT NULL,
  password_hash  VARCHAR(255) NOT NULL,
  created_at     DATETIME NOT NULL,
  last_login_at  DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_admin_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_attempts (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  ip            VARCHAR(45) NOT NULL,
  username      VARCHAR(60) NOT NULL,
  attempted_at  INT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  KEY idx_attempts_ip (ip, attempted_at),
  KEY idx_attempts_user (username, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rate_limits (
  id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  bucket    VARCHAR(30) NOT NULL,
  ip        VARCHAR(45) NOT NULL,
  hit_at    INT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  KEY idx_rate_limits (bucket, ip, hit_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
