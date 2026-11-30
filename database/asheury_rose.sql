-- =====================================================================
-- Asheury Rose Music Store - ECPN02E Final Project
-- Database: asheury_rose_db   (MySQL / MariaDB)
-- Import:   mysql -u root -p < database/asheury_rose.sql
--           (or use phpMyAdmin > Import)
-- Tables:   employees, users, payroll, pos_sales
-- =====================================================================

CREATE DATABASE IF NOT EXISTS asheury_rose_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE asheury_rose_db;

-- ---------------------------------------------------------------------
-- employees  (Employee Registration page + Employee Report)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS employees (
    id                          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    employee_number             VARCHAR(20)  NOT NULL UNIQUE,
    first_name                  VARCHAR(60)  NOT NULL,
    middle_name                 VARCHAR(60)  NULL,
    last_name                   VARCHAR(60)  NOT NULL,
    suffix                      VARCHAR(10)  NULL,
    date_of_birth               DATE         NULL,
    gender                      VARCHAR(20)  NULL,
    nationality                 VARCHAR(40)  NOT NULL DEFAULT 'Filipino',
    civil_status                VARCHAR(20)  NULL,
    department                  VARCHAR(80)  NULL,
    designation                 VARCHAR(80)  NULL,
    qualified_dependents_status VARCHAR(20)  NULL,
    employee_status             VARCHAR(40)  NULL,
    paydate                     DATE         NULL,
    contact_no                  VARCHAR(20)  NULL,
    email                       VARCHAR(120) NULL,
    social_media                VARCHAR(30)  NULL,
    social_media_account        VARCHAR(120) NULL,
    address_line1               VARCHAR(150) NULL,
    address_line2               VARCHAR(150) NULL,
    city_municipality           VARCHAR(80)  NULL,
    state_province              VARCHAR(80)  NULL,
    country                     VARCHAR(60)  NOT NULL DEFAULT 'Philippines',
    zip_code                    VARCHAR(10)  NULL,
    picture_path                VARCHAR(255) NULL,
    created_at                  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at                  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- users  (Login page + User Account page + User Account Report)
-- password is stored HASHED (PHP password_hash), never plain text
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    employee_number VARCHAR(20)  NOT NULL UNIQUE,
    username        VARCHAR(50)  NOT NULL UNIQUE,
    password        VARCHAR(255) NOT NULL,
    user_type       VARCHAR(20)  NOT NULL DEFAULT 'Admin',
    user_status     VARCHAR(20)  NOT NULL DEFAULT 'Active',
    created_at      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_users_employee FOREIGN KEY (employee_number)
        REFERENCES employees (employee_number)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- payroll  (Payroll page + Payroll Report)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS payroll (
    id                       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    employee_number          VARCHAR(20)   NOT NULL,

    -- Basic income
    basic_rate_per_hour      DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    basic_hours_per_cutoff   DECIMAL(8,2)  NOT NULL DEFAULT 0.00,
    basic_income             DECIMAL(12,2) NOT NULL DEFAULT 0.00,

    -- Honorarium income
    honor_rate_per_hour      DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    honor_hours_per_cutoff   DECIMAL(8,2)  NOT NULL DEFAULT 0.00,
    honorarium_income        DECIMAL(12,2) NOT NULL DEFAULT 0.00,

    -- Other income
    other_rate_per_hour      DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    other_hours_per_cutoff   DECIMAL(8,2)  NOT NULL DEFAULT 0.00,
    other_income             DECIMAL(12,2) NOT NULL DEFAULT 0.00,

    gross_income             DECIMAL(12,2) NOT NULL DEFAULT 0.00,

    -- Regular deductions
    sss_contribution         DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    philhealth_contribution  DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    pagibig_contribution     DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    income_tax_contribution  DECIMAL(12,2) NOT NULL DEFAULT 0.00,

    -- Other deductions
    sss_loan                 DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    pagibig_loan             DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    faculty_savings_deposit  DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    faculty_savings_loan     DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    salary_loan              DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    other_loans              DECIMAL(12,2) NOT NULL DEFAULT 0.00,

    total_deductions         DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    net_income               DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    paydate                  DATE          NULL,
    created_at               TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at               TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_payroll_employee FOREIGN KEY (employee_number)
        REFERENCES employees (employee_number)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- pos_sales  (5 POS pages + POS Sales Report)
-- pos_page = which POS page the sale came from (e.g. 'SEVENTEEN')
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS pos_sales (
    sale_id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pos_page           VARCHAR(40)   NULL,
    product_name       VARCHAR(150)  NOT NULL,
    quantity           INT UNSIGNED  NOT NULL DEFAULT 1,
    product_price      DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    discount_option    VARCHAR(30)   NOT NULL DEFAULT 'no discount',
    discount_amount    DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    discounted_amount  DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    cash_given         DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    change_amount      DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    sale_date          TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Starter data so you can log in right away:
--   username: admin     password: admin123
-- CHANGE THIS PASSWORD from the User Account page before submission.
-- ---------------------------------------------------------------------
INSERT IGNORE INTO employees
    (employee_number, first_name, last_name, department, designation, employee_status)
VALUES
    ('10001', 'System', 'Administrator', 'Management', 'Administrator', 'Permanent');

INSERT IGNORE INTO users
    (employee_number, username, password, user_type, user_status)
VALUES
    ('10001', 'admin', '$2y$10$XdLwTPp/1l4Zxn8xukO/se0/UVTWWeIpqDHypdTjW3rGT2OEpZ0uK', 'Admin', 'Active');
