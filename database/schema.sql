-- =====================================================
-- Bella Tavola - Database Schema
-- File: database/schema.sql
-- Engine: MySQL / MariaDB (XAMPP)
-- =====================================================

DROP DATABASE IF EXISTS bella_tavola;

CREATE DATABASE bella_tavola
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE bella_tavola;

-- -----------------------------------------------------
-- Admins: staff who can log into the admin panel
-- -----------------------------------------------------
CREATE TABLE admins (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    username      VARCHAR(50)  NOT NULL,
    email         VARCHAR(120) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    last_login    DATETIME     NULL,
    created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_admins_username (username),
    UNIQUE KEY uq_admins_email (email)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Categories: Pizza, Pasta, Antipasti, etc.
-- -----------------------------------------------------
CREATE TABLE categories (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    slug       VARCHAR(50)  NOT NULL,
    name_en    VARCHAR(80)  NOT NULL,
    name_it    VARCHAR(80)  NOT NULL,
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    UNIQUE KEY uq_categories_slug (slug)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Menu items: the dishes
-- -----------------------------------------------------
CREATE TABLE menu_items (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    category_id    INT UNSIGNED NOT NULL,
    name_en        VARCHAR(120) NOT NULL,
    name_it        VARCHAR(120) NOT NULL,
    description_en TEXT         NULL,
    description_it TEXT         NULL,
    price          DECIMAL(6,2) NOT NULL,
    image          VARCHAR(255) NULL,
    is_vegetarian  TINYINT(1)   NOT NULL DEFAULT 0,
    is_spicy       TINYINT(1)   NOT NULL DEFAULT 0,
    is_gluten_free TINYINT(1)   NOT NULL DEFAULT 0,
    is_featured    TINYINT(1)   NOT NULL DEFAULT 0,
    is_available   TINYINT(1)   NOT NULL DEFAULT 1,
    sort_order     SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    created_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
                                ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_menu_category (category_id),
    KEY idx_menu_featured (is_featured),
    CONSTRAINT fk_menu_category
        FOREIGN KEY (category_id) REFERENCES categories (id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Reservations: table bookings
-- -----------------------------------------------------
CREATE TABLE reservations (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name             VARCHAR(100) NOT NULL,
    email            VARCHAR(120) NOT NULL,
    phone            VARCHAR(30)  NOT NULL,
    reservation_date DATE         NOT NULL,
    reservation_time TIME         NOT NULL,
    guests           TINYINT UNSIGNED NOT NULL,
    notes            TEXT         NULL,
    status           ENUM('pending','confirmed','cancelled')
                     NOT NULL DEFAULT 'pending',
    language         CHAR(2)      NOT NULL DEFAULT 'en',
    created_at       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_res_datetime (reservation_date, reservation_time),
    KEY idx_res_status (status)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Contact messages: submissions from the contact form
-- -----------------------------------------------------
CREATE TABLE contact_messages (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name       VARCHAR(100) NOT NULL,
    email      VARCHAR(120) NOT NULL,
    subject    VARCHAR(150) NOT NULL,
    message    TEXT         NOT NULL,
    is_read    TINYINT(1)   NOT NULL DEFAULT 0,
    created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_msg_read (is_read)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Testimonials: guest reviews shown on the home page
-- -----------------------------------------------------
CREATE TABLE testimonials (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    author_name VARCHAR(100) NOT NULL,
    quote_en    TEXT         NOT NULL,
    quote_it    TEXT         NOT NULL,
    rating      TINYINT UNSIGNED NOT NULL DEFAULT 5,
    is_visible  TINYINT(1)   NOT NULL DEFAULT 1,
    created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Gallery images
-- -----------------------------------------------------
CREATE TABLE gallery_images (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    filename   VARCHAR(255) NOT NULL,
    alt_en     VARCHAR(200) NOT NULL,
    alt_it     VARCHAR(200) NOT NULL,
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS login_attempts (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    ip           VARCHAR(45)  NOT NULL,
    username     VARCHAR(50)  NOT NULL,
    attempted_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_attempts_ip_time (ip, attempted_at)
) ENGINE=InnoDB;