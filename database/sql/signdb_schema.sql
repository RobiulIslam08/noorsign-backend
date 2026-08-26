-- =====================================================================
-- signdb - Signboard Manufacturing Business Database Schema
-- Target: MySQL 8.0+ (phpMyAdmin: http://localhost/phpmyadmin)
-- =====================================================================

CREATE DATABASE IF NOT EXISTS signdb
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE signdb;

SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
-- Table: admins
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS admins;
CREATE TABLE admins (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    username VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    phone VARCHAR(30) NULL,
    photo VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO admins (name, username, password, email, phone, photo) VALUES
('Super Admin', 'admin', '$2y$10$G8GY.caWQrAKaZEJHPuWa.eL/xZToUGZ.a2AwmHXoEAeolrFuVDTy', 'admin@signdb.local', '+8801700000000', NULL);

-- ---------------------------------------------------------------------
-- Table: customers
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS customers;
CREATE TABLE customers (
    customer_id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name       VARCHAR(150) NOT NULL,
    company_name    VARCHAR(150) NULL,
    email           VARCHAR(150) NOT NULL UNIQUE,
    phone           VARCHAR(30)  NOT NULL,
    address         VARCHAR(255) NULL,
    city            VARCHAR(100) NULL,
    postal_code     VARCHAR(20)  NULL,
    created_at      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
                                  ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Table: sign_categories (e.g. Neon Signs, Acrylic Signs, LED Signs)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS sign_categories;
CREATE TABLE sign_categories (
    category_id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_name   VARCHAR(100) NOT NULL UNIQUE,
    description     TEXT NULL,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Table: services (specific offerings, each tied to a sign category)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS services;
CREATE TABLE services (
    service_id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id     INT UNSIGNED NOT NULL,
    service_name    VARCHAR(150) NOT NULL,
    description     TEXT NULL,
    unit            VARCHAR(30) NOT NULL DEFAULT 'per piece', -- e.g. per sq ft, per piece, per hour
    unit_price      DECIMAL(10,2) NOT NULL,
    is_active       TINYINT(1) NOT NULL DEFAULT 1,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_services_category
        FOREIGN KEY (category_id) REFERENCES sign_categories(category_id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Table: invoices (header record per customer order)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS invoices;
CREATE TABLE invoices (
    invoice_id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_id     INT UNSIGNED NOT NULL,
    invoice_number  VARCHAR(30) NOT NULL UNIQUE,
    invoice_date    DATE NOT NULL,
    due_date        DATE NULL,
    status          ENUM('draft','pending','paid','overdue','cancelled') NOT NULL DEFAULT 'pending',
    subtotal        DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    tax_amount      DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    total_amount    DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    notes           TEXT NULL,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                                  ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_invoices_customer
        FOREIGN KEY (customer_id) REFERENCES customers(customer_id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Table: invoice_items (line items linking invoices to services, M:N)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS invoice_items;
CREATE TABLE invoice_items (
    invoice_item_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    invoice_id      INT UNSIGNED NOT NULL,
    service_id      INT UNSIGNED NOT NULL,
    quantity        DECIMAL(10,2) NOT NULL DEFAULT 1.00,
    unit_price      DECIMAL(10,2) NOT NULL,
    line_total      DECIMAL(10,2) GENERATED ALWAYS AS (quantity * unit_price) STORED,
    CONSTRAINT fk_items_invoice
        FOREIGN KEY (invoice_id) REFERENCES invoices(invoice_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_items_service
        FOREIGN KEY (service_id) REFERENCES services(service_id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================================
-- Sample Data
-- =====================================================================

INSERT INTO customers (full_name, company_name, email, phone, address, city, postal_code) VALUES
('Ahmed Khan',      'Khan Traders',        'ahmed.khan@example.com',   '+92-300-1112233', '12 Mall Road',       'Lahore',   '54000'),
('Sara Ali',        'Ali Enterprises',     'sara.ali@example.com',     '+92-321-4445566', '45 Clifton Ave',     'Karachi',  '75600'),
('Bilal Hussain',   NULL,                  'bilal.h@example.com',     '+92-333-7778899', '9 Jinnah Street',    'Islamabad','44000');

INSERT INTO sign_categories (category_name, description) VALUES
('Neon Signs',      'Custom glowing neon and LED-neon signage'),
('Acrylic Signs',   'Laser-cut acrylic and plexiglass display signs'),
('LED Signs',       'Illuminated LED box signs and channel letters'),
('Metal Signs',     'Stainless steel, aluminum and brass signage');

INSERT INTO services (category_id, service_name, description, unit, unit_price) VALUES
(1, 'Custom Neon Sign Design',      'Design and fabrication of custom neon sign', 'per sq ft', 3500.00),
(2, 'Acrylic Nameplate',            'Laser-cut acrylic nameplate for office/home', 'per piece', 1200.00),
(3, 'LED Channel Letters',          '3D illuminated LED channel letter signage', 'per sq ft', 4500.00),
(4, 'Stainless Steel Signboard',    'Brushed steel outdoor signboard', 'per sq ft', 5200.00),
(3, 'LED Box Sign Installation',    'Installation service for LED box signs', 'per piece', 2500.00);

INSERT INTO invoices (customer_id, invoice_number, invoice_date, due_date, status, subtotal, tax_amount, total_amount, notes) VALUES
(1, 'INV-2026-0001', '2026-08-01', '2026-08-15', 'paid',    7000.00, 350.00, 7350.00, 'Neon sign for shop front'),
(2, 'INV-2026-0002', '2026-08-10', '2026-08-24', 'pending', 6900.00, 345.00, 7245.00, 'Acrylic nameplates for office'),
(3, 'INV-2026-0003', '2026-08-15', '2026-08-29', 'draft',   4500.00, 225.00, 4725.00, 'LED channel letters - quote');

INSERT INTO invoice_items (invoice_id, service_id, quantity, unit_price) VALUES
(1, 1, 2.00, 3500.00),
(2, 2, 5.00, 1200.00),
(2, 5, 0.30, 2500.00),
(3, 3, 1.00, 4500.00);
