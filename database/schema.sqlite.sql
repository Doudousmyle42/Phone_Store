-- Phone Store — schéma SQLite (développement local). Même structure que schema.mysql.sql.
PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS products (
  id                INTEGER PRIMARY KEY AUTOINCREMENT,
  slug              TEXT NOT NULL UNIQUE,
  name              TEXT NOT NULL,
  brand             TEXT NOT NULL,
  category          TEXT NOT NULL,
  price             INTEGER NOT NULL CHECK (price >= 0),
  old_price         INTEGER NULL,
  stock             INTEGER NOT NULL DEFAULT 0 CHECK (stock >= 0),
  badge             TEXT NULL,
  short_description TEXT NOT NULL DEFAULT '',
  description       TEXT NULL,
  specs             TEXT NULL,
  is_active         INTEGER NOT NULL DEFAULT 1,
  is_demo           INTEGER NOT NULL DEFAULT 0,
  created_at        TEXT NOT NULL,
  updated_at        TEXT NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_products_category ON products (category);
CREATE INDEX IF NOT EXISTS idx_products_brand ON products (brand);

CREATE TABLE IF NOT EXISTS product_images (
  id          INTEGER PRIMARY KEY AUTOINCREMENT,
  product_id  INTEGER NOT NULL REFERENCES products (id) ON DELETE CASCADE,
  filename    TEXT NOT NULL,
  position    INTEGER NOT NULL DEFAULT 0,
  created_at  TEXT NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_images_product ON product_images (product_id);

CREATE TABLE IF NOT EXISTS orders (
  id                INTEGER PRIMARY KEY AUTOINCREMENT,
  number            TEXT NOT NULL UNIQUE,
  public_token      TEXT NOT NULL UNIQUE,
  customer_name     TEXT NOT NULL,
  customer_phone    TEXT NOT NULL,
  customer_email    TEXT NULL,
  delivery_mode     TEXT NOT NULL,
  delivery_address  TEXT NULL,
  delivery_fee      INTEGER NOT NULL DEFAULT 0,
  subtotal          INTEGER NOT NULL,
  total             INTEGER NOT NULL,
  payment_method    TEXT NOT NULL,
  payment_reference TEXT NULL,
  status            TEXT NOT NULL DEFAULT 'nouvelle',
  customer_note     TEXT NULL,
  admin_note        TEXT NULL,
  created_at        TEXT NOT NULL,
  updated_at        TEXT NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_orders_status ON orders (status);

CREATE TABLE IF NOT EXISTS order_items (
  id            INTEGER PRIMARY KEY AUTOINCREMENT,
  order_id      INTEGER NOT NULL REFERENCES orders (id) ON DELETE CASCADE,
  product_id    INTEGER NULL REFERENCES products (id) ON DELETE SET NULL,
  product_name  TEXT NOT NULL,
  unit_price    INTEGER NOT NULL,
  quantity      INTEGER NOT NULL,
  line_total    INTEGER NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_items_order ON order_items (order_id);

CREATE TABLE IF NOT EXISTS settings (
  setting_key   TEXT PRIMARY KEY,
  setting_value TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS admin_users (
  id             INTEGER PRIMARY KEY AUTOINCREMENT,
  username       TEXT NOT NULL UNIQUE,
  password_hash  TEXT NOT NULL,
  created_at     TEXT NOT NULL,
  last_login_at  TEXT NULL
);

CREATE TABLE IF NOT EXISTS login_attempts (
  id            INTEGER PRIMARY KEY AUTOINCREMENT,
  ip            TEXT NOT NULL,
  username      TEXT NOT NULL,
  attempted_at  INTEGER NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_attempts_ip ON login_attempts (ip, attempted_at);
CREATE INDEX IF NOT EXISTS idx_attempts_user ON login_attempts (username, attempted_at);

CREATE TABLE IF NOT EXISTS rate_limits (
  id        INTEGER PRIMARY KEY AUTOINCREMENT,
  bucket    TEXT NOT NULL,
  ip        TEXT NOT NULL,
  hit_at    INTEGER NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_rate_limits ON rate_limits (bucket, ip, hit_at);
