CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(80) NOT NULL,
    email VARCHAR(160) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('customer', 'admin') NOT NULL DEFAULT 'customer',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS hotels (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(32) NOT NULL UNIQUE,
    name VARCHAR(120) NOT NULL,
    city VARCHAR(64) NOT NULL,
    area VARCHAR(80) NOT NULL,
    stars TINYINT UNSIGNED NOT NULL CHECK (stars BETWEEN 1 AND 5),
    description TEXT NOT NULL,
    amenities TEXT NOT NULL,
    photo TINYINT UNSIGNED NOT NULL CHECK (photo BETWEEN 0 AND 3),
    INDEX hotels_city_stars (city, stars)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS room_types (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    hotel_id INT UNSIGNED NOT NULL,
    name VARCHAR(100) NOT NULL,
    capacity TINYINT UNSIGNED NOT NULL CHECK (capacity > 0),
    nightly_rate INT UNSIGNED NOT NULL CHECK (nightly_rate > 0),
    inventory SMALLINT UNSIGNED NOT NULL,
    UNIQUE KEY room_hotel_name (hotel_id, name),
    CONSTRAINT rooms_hotel_fk FOREIGN KEY (hotel_id) REFERENCES hotels (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bookings (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(16) NOT NULL UNIQUE,
    request_key CHAR(32) NOT NULL UNIQUE,
    user_id INT UNSIGNED NOT NULL,
    room_type_id INT UNSIGNED NOT NULL,
    check_in DATE NOT NULL,
    check_out DATE NOT NULL,
    guests TINYINT UNSIGNED NOT NULL CHECK (guests BETWEEN 1 AND 4),
    nightly_rate INT UNSIGNED NOT NULL,
    arrival TIME NULL,
    discount_code VARCHAR(12) NULL,
    discount INT UNSIGNED NOT NULL DEFAULT 0,
    total BIGINT UNSIGNED NOT NULL,
    status ENUM('Terkonfirmasi', 'Selesai', 'Dibatalkan') NOT NULL DEFAULT 'Terkonfirmasi',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT booking_stay CHECK (check_out > check_in),
    CONSTRAINT bookings_users_fk FOREIGN KEY (user_id) REFERENCES users (id),
    CONSTRAINT bookings_rooms_fk FOREIGN KEY (room_type_id) REFERENCES room_types (id),
    INDEX bookings_inventory (room_type_id, status, check_in, check_out),
    INDEX bookings_customer (user_id, id),
    INDEX bookings_status_dates (status, check_in, check_out)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
