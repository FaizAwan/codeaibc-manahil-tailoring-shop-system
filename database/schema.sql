-- ============================================================
-- StitchPK — MySQL schema (MySQL 8 / MariaDB, InnoDB, utf8mb4).
-- Re-runnable: drops child tables first, then parents.
-- Every tenant-owned table carries tenant_id so all queries can
-- be scoped to one shop (multi-tenant isolation).
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS measurements;
DROP TABLE IF EXISTS customers;
DROP TABLE IF EXISTS subscription_payments;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS tenants;
DROP TABLE IF EXISTS plans;
DROP TABLE IF EXISTS contact_messages;
SET FOREIGN_KEY_CHECKS = 1;

-- Subscription plans managed by the super admin.
CREATE TABLE plans (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name          VARCHAR(80)  NOT NULL,
  price_pkr     INT UNSIGNED NOT NULL,
  duration_days INT UNSIGNED NOT NULL DEFAULT 30,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- A tenant = one tailoring shop business.
CREATE TABLE tenants (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name          VARCHAR(120) NOT NULL,
  owner_name    VARCHAR(120) NOT NULL,
  email         VARCHAR(150) NOT NULL UNIQUE,
  phone         VARCHAR(20)  NOT NULL,
  password_hash VARCHAR(255) NOT NULL,           -- bcrypt hash
  status        ENUM('trial','active','unpaid','expired') NOT NULL DEFAULT 'trial',
  trial_ends    DATE NULL,
  paid_until    DATE NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_tenants_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- App users. super_admin has tenant_id NULL (not tenant-scoped).
-- customers link to a row in customers via customer_id.
CREATE TABLE users (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id    INT UNSIGNED NULL,
  customer_id  INT UNSIGNED NULL,
  role         ENUM('super_admin','owner','tailor','customer') NOT NULL,
  name         VARCHAR(120) NOT NULL,
  email        VARCHAR(150) NOT NULL UNIQUE,
  phone        VARCHAR(20)  NULL,
  password_hash VARCHAR(255) NOT NULL,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_users_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
  INDEX idx_users_tenant (tenant_id),
  INDEX idx_users_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Customers of a shop.
CREATE TABLE customers (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id  INT UNSIGNED NOT NULL,
  name       VARCHAR(120) NOT NULL,
  phone      VARCHAR(20)  NOT NULL,
  email      VARCHAR(150) NULL,
  address    VARCHAR(255) NULL,
  notes      VARCHAR(500) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_customers_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
  INDEX idx_customers_tenant (tenant_id),
  INDEX idx_customers_phone (tenant_id, phone)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Measurement cards, one per customer + garment type.
CREATE TABLE measurements (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id    INT UNSIGNED NOT NULL,
  customer_id  INT UNSIGNED NOT NULL,
  garment_type VARCHAR(60) NOT NULL,
  length_cm    DECIMAL(5,1) NULL,
  chest_cm     DECIMAL(5,1) NULL,
  waist_cm     DECIMAL(5,1) NULL,
  hips_cm      DECIMAL(5,1) NULL,
  shoulder_cm  DECIMAL(5,1) NULL,
  sleeve_cm    DECIMAL(5,1) NULL,
  neck_cm      DECIMAL(5,1) NULL,
  inseam_cm    DECIMAL(5,1) NULL,
  notes        VARCHAR(500) NULL,
  date_taken   DATE NOT NULL,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_meas_tenant   FOREIGN KEY (tenant_id)   REFERENCES tenants(id)   ON DELETE CASCADE,
  CONSTRAINT fk_meas_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
  INDEX idx_meas_tenant (tenant_id),
  INDEX idx_meas_customer (customer_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Orders link a customer and (optionally) a measurement card.
CREATE TABLE orders (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id      INT UNSIGNED NOT NULL,
  customer_id    INT UNSIGNED NOT NULL,
  measurement_id INT UNSIGNED NULL,
  description    VARCHAR(500) NOT NULL,
  delivery_date  DATE NOT NULL,
  total_amount   DECIMAL(10,2) NOT NULL DEFAULT 0,
  paid_amount    DECIMAL(10,2) NOT NULL DEFAULT 0,
  status         ENUM('Pending','In Progress','Ready','Delivered','Cancelled') NOT NULL DEFAULT 'Pending',
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_orders_tenant     FOREIGN KEY (tenant_id)      REFERENCES tenants(id)      ON DELETE CASCADE,
  CONSTRAINT fk_orders_customer   FOREIGN KEY (customer_id)    REFERENCES customers(id)    ON DELETE CASCADE,
  CONSTRAINT fk_orders_measurement FOREIGN KEY (measurement_id) REFERENCES measurements(id) ON DELETE SET NULL,
  INDEX idx_orders_tenant (tenant_id),
  INDEX idx_orders_customer (customer_id),
  INDEX idx_orders_status (tenant_id, status),
  INDEX idx_orders_delivery (tenant_id, delivery_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Payments made by customers against orders.
CREATE TABLE payments (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id  INT UNSIGNED NOT NULL,
  order_id   INT UNSIGNED NOT NULL,
  amount     DECIMAL(10,2) NOT NULL,
  method     ENUM('Cash','JazzCash','EasyPaisa','Card','Bank Transfer') NOT NULL,
  status     ENUM('pending','approved','rejected') NOT NULL DEFAULT 'approved',
  paid_at    DATE NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_payments_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
  CONSTRAINT fk_payments_order  FOREIGN KEY (order_id)  REFERENCES orders(id)  ON DELETE CASCADE,
  INDEX idx_payments_tenant (tenant_id),
  INDEX idx_payments_order (order_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Subscription payments from shops to StitchPK.
CREATE TABLE subscription_payments (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id  INT UNSIGNED NOT NULL,
  plan_id    INT UNSIGNED NULL,
  amount     DECIMAL(10,2) NOT NULL,
  method     ENUM('JazzCash','EasyPaisa','Card','Bank Transfer') NOT NULL,
  reference  VARCHAR(120) NULL,
  status     ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_subpay_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
  CONSTRAINT fk_subpay_plan   FOREIGN KEY (plan_id)   REFERENCES plans(id)   ON DELETE SET NULL,
  INDEX idx_subpay_tenant (tenant_id),
  INDEX idx_subpay_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Messages from the public contact form.
CREATE TABLE contact_messages (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name       VARCHAR(100) NOT NULL,
  email      VARCHAR(150) NOT NULL,
  phone      VARCHAR(20)  NULL,
  message    VARCHAR(2000) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;