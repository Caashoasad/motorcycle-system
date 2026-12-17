CREATE DATABASE IF NOT EXISTS motorcycle_delivery_db
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE motorcycle_delivery_db;

-- =========================================
-- 1. USERS
-- =========================================

CREATE TABLE users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(150) UNIQUE,
    phone VARCHAR(30) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','customer','driver','merchant') NOT NULL,
    profile_image VARCHAR(255),
    status ENUM('active','inactive','blocked') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =========================================
-- 2. DRIVER PROFILES
-- =========================================

CREATE TABLE driver_profiles (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL UNIQUE,
    license_number VARCHAR(100) NOT NULL UNIQUE,
    motorcycle_plate VARCHAR(50) NOT NULL UNIQUE,
    motorcycle_model VARCHAR(100),
    availability ENUM('available','busy','offline')
        DEFAULT 'offline',
    verification_status ENUM('pending','approved','rejected')
        DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE,

    INDEX idx_driver_dispatch (verification_status, availability)
) ENGINE=InnoDB;

-- =========================================
-- 3. MERCHANTS
-- =========================================

CREATE TABLE merchants (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL UNIQUE,
    shop_name VARCHAR(150) NOT NULL,
    shop_type ENUM('restaurant','shop') NOT NULL,
    description TEXT,
    address TEXT NOT NULL,
    latitude DECIMAL(10,7),
    longitude DECIMAL(10,7),
    status ENUM('pending','approved','rejected')
        DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE,

    INDEX idx_merchant_status_coords (status, latitude, longitude)
) ENGINE=InnoDB;

-- =========================================
-- 4. CATEGORIES
-- =========================================

CREATE TABLE categories (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =========================================
-- 5. PRODUCTS
-- =========================================

CREATE TABLE products (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    merchant_id BIGINT UNSIGNED NOT NULL,
    category_id BIGINT UNSIGNED,
    product_name VARCHAR(150) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    image VARCHAR(255),
    availability ENUM('available','unavailable')
        DEFAULT 'available',
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    deleted_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (merchant_id) REFERENCES merchants(id)
        ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id)
        ON DELETE SET NULL,

    CHECK (price >= 0),

    INDEX idx_product_merchant (merchant_id, is_active, availability),
    INDEX idx_product_category (category_id)
) ENGINE=InnoDB;

-- =========================================
-- 6. CUSTOMER ADDRESSES
-- =========================================

CREATE TABLE addresses (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    address_name VARCHAR(100),
    full_address TEXT NOT NULL,
    latitude DECIMAL(10,7),
    longitude DECIMAL(10,7),
    is_default BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE,

    INDEX idx_address_user (user_id)
) ENGINE=InnoDB;

-- =========================================
-- 7. ORDERS
-- =========================================

CREATE TABLE orders (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_number VARCHAR(50) NOT NULL UNIQUE,

    customer_id BIGINT UNSIGNED NOT NULL,
    merchant_id BIGINT UNSIGNED NULL,

    order_type ENUM(
        'food_order',
        'shopping_order',
        'parcel_delivery',
        'personal_pickup'
    ) NOT NULL,

    pickup_address TEXT NOT NULL,
    pickup_latitude DECIMAL(10,7),
    pickup_longitude DECIMAL(10,7),

    delivery_address TEXT NOT NULL,
    delivery_latitude DECIMAL(10,7),
    delivery_longitude DECIMAL(10,7),

    pickup_contact_name VARCHAR(150),
    pickup_contact_phone VARCHAR(30),
    delivery_contact_name VARCHAR(150),
    delivery_contact_phone VARCHAR(30),

    subtotal DECIMAL(10,2) DEFAULT 0.00,
    delivery_fee DECIMAL(10,2) DEFAULT 0.00,
    total_amount DECIMAL(10,2) DEFAULT 0.00,

    notes TEXT,

    status ENUM(
        'pending',
        'confirmed',
        'preparing',
        'ready',
        'assigned',
        'picked_up',
        'on_the_way',
        'delivered',
        'cancelled'
    ) DEFAULT 'pending',

    delivered_at DATETIME NULL,
    cancellation_reason TEXT,
    cancelled_by BIGINT UNSIGNED NULL,
    cancelled_at DATETIME NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (customer_id) REFERENCES users(id),
    FOREIGN KEY (merchant_id) REFERENCES merchants(id)
        ON DELETE SET NULL,
    FOREIGN KEY (cancelled_by) REFERENCES users(id)
        ON DELETE SET NULL,

    CHECK (subtotal >= 0),
    CHECK (delivery_fee >= 0),
    CHECK (total_amount >= 0),

    INDEX idx_customer_orders (customer_id, status),
    INDEX idx_merchant_orders (merchant_id, status),
    INDEX idx_order_status (status),
    INDEX idx_order_date (created_at)
) ENGINE=InnoDB;

-- =========================================
-- 8. ORDER ITEMS
-- =========================================

CREATE TABLE order_items (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id BIGINT UNSIGNED NOT NULL,
    product_id BIGINT UNSIGNED NOT NULL,

    product_name VARCHAR(150) NOT NULL,
    quantity INT NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,

    FOREIGN KEY (order_id) REFERENCES orders(id)
        ON DELETE CASCADE,

    FOREIGN KEY (product_id) REFERENCES products(id),

    CHECK (quantity > 0),
    CHECK (unit_price >= 0),
    CHECK (subtotal >= 0),

    INDEX idx_order_items (order_id)
) ENGINE=InnoDB;

-- =========================================
-- 9. DELIVERIES
-- =========================================

CREATE TABLE deliveries (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id BIGINT UNSIGNED NOT NULL UNIQUE,
    driver_id BIGINT UNSIGNED NULL,

    assigned_at DATETIME,
    accepted_at DATETIME,
    picked_up_at DATETIME,
    delivered_at DATETIME,

    distance_km DECIMAL(10,2),

    delivery_status ENUM(
        'pending',
        'assigned',
        'accepted',
        'picked_up',
        'on_the_way',
        'delivered',
        'failed',
        'cancelled'
    ) DEFAULT 'pending',

    failure_reason TEXT,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (order_id) REFERENCES orders(id)
        ON DELETE CASCADE,

    FOREIGN KEY (driver_id) REFERENCES users(id)
        ON DELETE SET NULL,

    CHECK (distance_km IS NULL OR distance_km >= 0),

    INDEX idx_delivery_driver (driver_id, delivery_status)
) ENGINE=InnoDB;

-- =========================================
-- 10A. DRIVER CURRENT LOCATIONS (LIVE DISPATCH)
-- =========================================

CREATE TABLE driver_current_locations (
    driver_id BIGINT UNSIGNED PRIMARY KEY,
    delivery_id BIGINT UNSIGNED NULL,

    latitude DECIMAL(10,7) NOT NULL,
    longitude DECIMAL(10,7) NOT NULL,
    heading SMALLINT NULL,
    speed_kmh DECIMAL(6,2) NULL,

    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (driver_id) REFERENCES users(id)
        ON DELETE CASCADE,

    FOREIGN KEY (delivery_id) REFERENCES deliveries(id)
        ON DELETE SET NULL,

    CHECK (heading IS NULL OR heading BETWEEN 0 AND 360),
    CHECK (speed_kmh IS NULL OR speed_kmh >= 0),

    INDEX idx_current_coords (latitude, longitude)
) ENGINE=InnoDB;

-- =========================================
-- 10B. DRIVER LOCATIONS (HISTORICAL ROUTE LOGS)
-- =========================================

CREATE TABLE driver_locations (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    driver_id BIGINT UNSIGNED NOT NULL,
    delivery_id BIGINT UNSIGNED NULL,

    latitude DECIMAL(10,7) NOT NULL,
    longitude DECIMAL(10,7) NOT NULL,

    recorded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (driver_id) REFERENCES users(id)
        ON DELETE CASCADE,

    FOREIGN KEY (delivery_id) REFERENCES deliveries(id)
        ON DELETE SET NULL,

    INDEX idx_driver_location (driver_id, recorded_at),
    INDEX idx_delivery_location (delivery_id, recorded_at)
) ENGINE=InnoDB;

-- =========================================
-- 11. DRIVER ASSIGNMENT HISTORY
-- =========================================

CREATE TABLE driver_assignment_history (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    delivery_id BIGINT UNSIGNED NOT NULL,
    driver_id BIGINT UNSIGNED NOT NULL,
    assigned_by BIGINT UNSIGNED NULL,

    assignment_status ENUM(
        'assigned',
        'accepted',
        'rejected',
        'cancelled'
    ) DEFAULT 'assigned',

    assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (delivery_id) REFERENCES deliveries(id)
        ON DELETE CASCADE,

    FOREIGN KEY (driver_id) REFERENCES users(id),

    FOREIGN KEY (assigned_by) REFERENCES users(id)
        ON DELETE SET NULL,

    INDEX idx_assignment_delivery (delivery_id),
    INDEX idx_assignment_driver (driver_id)
) ENGINE=InnoDB;

-- =========================================
-- 12. PAYMENTS
-- =========================================

CREATE TABLE payments (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id BIGINT UNSIGNED NOT NULL,

    payment_method ENUM(
        'cash',
        'evc_plus',
        'edahab',
        'golis',
        'other'
    ) NOT NULL,

    amount DECIMAL(10,2) NOT NULL,
    transaction_reference VARCHAR(150) UNIQUE,

    payment_status ENUM(
        'pending',
        'paid',
        'failed',
        'refunded'
    ) DEFAULT 'pending',

    paid_at DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (order_id) REFERENCES orders(id)
        ON DELETE CASCADE,

    CHECK (amount >= 0),

    INDEX idx_payment_order (order_id),
    INDEX idx_payment_status (payment_status)
) ENGINE=InnoDB;

-- =========================================
-- 13. REVIEWS AND RATINGS
-- =========================================

CREATE TABLE reviews (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    order_id BIGINT UNSIGNED NOT NULL,
    customer_id BIGINT UNSIGNED NOT NULL,

    driver_id BIGINT UNSIGNED NULL,
    merchant_id BIGINT UNSIGNED NULL,

    driver_rating TINYINT NULL,
    merchant_rating TINYINT NULL,

    comment TEXT,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (order_id) REFERENCES orders(id)
        ON DELETE CASCADE,

    FOREIGN KEY (customer_id) REFERENCES users(id),

    FOREIGN KEY (driver_id) REFERENCES users(id)
        ON DELETE SET NULL,

    FOREIGN KEY (merchant_id) REFERENCES merchants(id)
        ON DELETE SET NULL,

    UNIQUE (customer_id, order_id),

    CHECK (driver_rating IS NULL OR
        driver_rating BETWEEN 1 AND 5),

    CHECK (merchant_rating IS NULL OR
        merchant_rating BETWEEN 1 AND 5)
) ENGINE=InnoDB;

-- =========================================
-- 14. ORDER STATUS HISTORY
-- =========================================

CREATE TABLE order_status_history (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    order_id BIGINT UNSIGNED NOT NULL,
    status VARCHAR(50) NOT NULL,

    changed_by BIGINT UNSIGNED NULL,
    description TEXT,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (order_id) REFERENCES orders(id)
        ON DELETE CASCADE,

    FOREIGN KEY (changed_by) REFERENCES users(id)
        ON DELETE SET NULL,

    INDEX idx_order_history (order_id, created_at)
) ENGINE=InnoDB;

-- =========================================
-- 15. NOTIFICATIONS
-- =========================================

CREATE TABLE notifications (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    user_id BIGINT UNSIGNED NOT NULL,

    title VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,

    notification_type ENUM(
        'order',
        'delivery',
        'payment',
        'system'
    ) DEFAULT 'system',

    channel ENUM('app','sms') DEFAULT 'app',

    is_read BOOLEAN DEFAULT FALSE,
    sent_at DATETIME,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE,

    INDEX idx_user_notifications (user_id, is_read, created_at)
) ENGINE=InnoDB;

-- =========================================
-- 16. DELIVERY FEE RULES
-- =========================================

CREATE TABLE delivery_fee_rules (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    service_type ENUM(
        'food_order',
        'shopping_order',
        'parcel_delivery',
        'personal_pickup'
    ) NOT NULL,

    base_fee DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    price_per_km DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    min_fee DECIMAL(10,2) NOT NULL DEFAULT 0.00,

    effective_from DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    effective_to DATETIME NULL,

    is_active BOOLEAN DEFAULT TRUE,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CHECK (base_fee >= 0),
    CHECK (price_per_km >= 0),
    CHECK (min_fee >= 0),
    CHECK (effective_to IS NULL OR effective_to >= effective_from),

    INDEX idx_fee_rule_lookup (service_type, is_active, effective_from)
) ENGINE=InnoDB;

-- =========================================
-- 17. SUPPORT MESSAGES
-- =========================================

CREATE TABLE support_messages (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    user_id BIGINT UNSIGNED NOT NULL,
    subject VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,

    status ENUM(
        'open',
        'in_progress',
        'resolved',
        'closed'
    ) DEFAULT 'open',

    admin_response TEXT,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE,

    INDEX idx_support_status (status)
) ENGINE=InnoDB;

-- =========================================
-- 18. ADMIN ACTIVITY LOGS
-- =========================================

CREATE TABLE admin_activity_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    admin_id BIGINT UNSIGNED NOT NULL,

    action VARCHAR(150) NOT NULL,
    description TEXT,

    ip_address VARCHAR(45),

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (admin_id) REFERENCES users(id),

    INDEX idx_admin_activity (admin_id, created_at)
) ENGINE=InnoDB;

-- =========================================
-- DEFAULT DELIVERY FEE RULES
-- =========================================

INSERT INTO delivery_fee_rules
(service_type, base_fee, price_per_km, min_fee, effective_from, is_active)
VALUES
('food_order', 1.00, 0.25, 1.00, CURRENT_TIMESTAMP, TRUE),
('shopping_order', 1.00, 0.25, 1.00, CURRENT_TIMESTAMP, TRUE),
('parcel_delivery', 1.50, 0.30, 1.50, CURRENT_TIMESTAMP, TRUE),
('personal_pickup', 1.50, 0.30, 1.50, CURRENT_TIMESTAMP, TRUE);