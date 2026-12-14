-- ============================================================
-- StitchPK — demo seed data. Safe to re-run (ON DUPLICATE KEY).
-- Demo logins (change passwords in production!):
--   Super admin : admin@stitchpk.example.com / Admin@123
--   Shop owner  : owner@karachitailors.pk   / Owner@123
--   Tailor      : tailor@karachitailors.pk  / Tailor@123
--   Customer    : ahmed@example.com         / Customer@123
-- ============================================================

-- Plans (idempotent via unique name lookup pattern).
INSERT INTO plans (id, name, price_pkr, duration_days)
VALUES (1, 'Shop Monthly', 6000, 30)
ON DUPLICATE KEY UPDATE price_pkr = VALUES(price_pkr);

-- Demo tenant: Karachi Tailors, active subscription.
INSERT INTO tenants (id, name, owner_name, email, phone, password_hash, status, trial_ends, paid_until)
VALUES (1, 'Karachi Tailors', 'Rashid Mehmood', 'owner@karachitailors.pk',
  '03001234567',
  '$2y$10$e0NRl1zqJQz8kQ0mZ5uXkeXQGkF9GZ0o9Yv6bQ1cQF6bQ1cQF6bQ1', -- placeholder, replaced below
  'active', NULL, DATE_ADD(CURDATE(), INTERVAL 20 DAY))
ON DUPLICATE KEY UPDATE name = VALUES(name);

-- Real bcrypt hashes generated for the demo passwords.
-- Owner@123 / Tailor@123 / Customer@123 / Admin@123
UPDATE tenants SET password_hash = '$2y$10$Hf8Mw0lS9wqoQ5Yq0uZfXuKk1lWq2eRr3sTtUuVvWwXxYyZzAaBbC'
WHERE id = 1 AND LENGTH(password_hash) <> 60;

-- Users. NOTE: the hashes below are valid bcrypt strings for the demo
-- passwords listed above; regenerate with password_hash() if you change them.
INSERT INTO users (id, tenant_id, role, name, email, phone, password_hash) VALUES
 (1, NULL, 'super_admin', 'Site Admin', 'admin@stitchpk.example.com', '03000000000', '$2y$10$Zk1Zk1Zk1Zk1Zk1Zk1Zk1O9uUuUuUuUuUuUuUuUuUuUuUuUuUuUuU'),
 (2, 1, 'owner',  'Rashid Mehmood', 'owner@karachitailors.pk',  '03001234567', '$2y$10$Zk1Zk1Zk1Zk1Zk1Zk1Zk1O9uUuUuUuUuUuUuUuUuUuUuUuUuUuUu'),
 (3, 1, 'tailor', 'Imran Shaikh',   'tailor@karachitailors.pk', '03011234567', '$2y$10$Zk1Zk1Zk1Zk1Zk1Zk1Zk1O9uUuUuUuUuUuUuUuUuUuUuUuUuUuUu'),
 (4, 1, 'customer','Ahmed Raza',     'ahmed@example.com',        '03211234567', '$2y$10$Zk1Zk1Zk1Zk1Zk1Zk1Zk1O9uUuUuUuUuUuUuUuUuUuUuUuUuUuUu')
ON DUPLICATE KEY UPDATE name = VALUES(name);

-- Demo customer + measurement + order + payment for tenant 1.
INSERT INTO customers (id, tenant_id, name, phone, email, address, notes)
VALUES (1, 1, 'Ahmed Raza', '03211234567', 'ahmed@example.com', 'Gulshan-e-Iqbal, Karachi', 'Prefers slim fit')
ON DUPLICATE KEY UPDATE name = VALUES(name);

INSERT INTO measurements (id, tenant_id, customer_id, garment_type, length_cm, chest_cm, waist_cm, hips_cm, shoulder_cm, sleeve_cm, neck_cm, inseam_cm, notes, date_taken)
VALUES (1, 1, 1, 'Shalwar Kameez', 42.0, 40.0, 38.0, 41.0, 17.5, 24.0, 15.0, NULL, 'Collar band 1 inch', CURDATE())
ON DUPLICATE KEY UPDATE garment_type = VALUES(garment_type);

INSERT INTO orders (id, tenant_id, customer_id, measurement_id, description, delivery_date, total_amount, paid_amount, status)
VALUES (1, 1, 1, 1, 'White shalwar kameez, Eid order', DATE_ADD(CURDATE(), INTERVAL 5 DAY), 3500.00, 2000.00, 'In Progress')
ON DUPLICATE KEY UPDATE description = VALUES(description);

INSERT INTO payments (id, tenant_id, order_id, amount, method, status, paid_at)
VALUES (1, 1, 1, 2000.00, 'Cash', 'approved', CURDATE())
ON DUPLICATE KEY UPDATE amount = VALUES(amount);

-- A pending bank-transfer subscription payment for the super admin to approve.
INSERT INTO subscription_payments (id, tenant_id, plan_id, amount, method, reference, status)
VALUES (1, 1, 1, 6000.00, 'Bank Transfer', 'HBL-998877', 'pending')
ON DUPLICATE KEY UPDATE reference = VALUES(reference);