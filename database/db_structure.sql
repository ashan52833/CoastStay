-- =====================================================================
--  VILLA NILA  ·  Coastal Villa & Room Booking System
--  database/db_structure.sql
--  Engine: MySQL 8 / MariaDB 10.4+   Charset: utf8mb4
--  Import:  mysql -u root -p < database/db_structure.sql
-- =====================================================================

DROP DATABASE IF EXISTS villa_nila;
CREATE DATABASE villa_nila CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE villa_nila;

-- ---------------------------------------------------------------------
-- 1. users  ── guests and administrators share one identity table
-- ---------------------------------------------------------------------
CREATE TABLE users (
    user_id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name            VARCHAR(100)  NOT NULL,
    email           VARCHAR(150)  NOT NULL,
    contact_number  VARCHAR(20)   NOT NULL,
    password        VARCHAR(255)  NOT NULL,          -- password_hash() BCRYPT
    role            ENUM('guest','admin') NOT NULL DEFAULT 'guest',
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_users_email (email),
    KEY idx_users_role (role)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 2. rooms  ── room inventory (soft delete via room_status = 'inactive')
-- ---------------------------------------------------------------------
CREATE TABLE rooms (
    room_id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    room_name       VARCHAR(120)  NOT NULL,
    room_type       ENUM('Standard','Deluxe','Suite','Villa') NOT NULL DEFAULT 'Deluxe',
    description     TEXT          NOT NULL,
    price_per_night DECIMAL(10,2) NOT NULL,
    max_guests      TINYINT UNSIGNED NOT NULL DEFAULT 2,
    room_status     ENUM('available','maintenance','inactive') NOT NULL DEFAULT 'available',
    image           VARCHAR(255)  NOT NULL DEFAULT 'assets/img/room-ocean.jpg',
    facilities      VARCHAR(500)  NOT NULL DEFAULT '',
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_rooms_status (room_status),
    KEY idx_rooms_type (room_type),
    CONSTRAINT chk_rooms_price CHECK (price_per_night >= 0),
    CONSTRAINT chk_rooms_guests CHECK (max_guests > 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 3. bookings ── reservations (FK -> users, rooms)
-- ---------------------------------------------------------------------
CREATE TABLE bookings (
    booking_id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id         INT UNSIGNED NOT NULL,
    room_id         INT UNSIGNED NOT NULL,
    guest_name      VARCHAR(100)  NOT NULL,
    guest_email     VARCHAR(150)  NOT NULL,
    guest_phone     VARCHAR(20)   NOT NULL,
    check_in        DATE          NOT NULL,
    check_out       DATE          NOT NULL,
    guests          TINYINT UNSIGNED NOT NULL DEFAULT 1,
    nights          SMALLINT UNSIGNED NOT NULL,
    total_amount    DECIMAL(10,2) NOT NULL,
    special_request VARCHAR(500)  DEFAULT NULL,
    booking_status  ENUM('Pending','Confirmed','Cancelled') NOT NULL DEFAULT 'Pending',
    booking_date    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_bookings_user (user_id),
    KEY idx_bookings_room (room_id),
    KEY idx_bookings_dates (check_in, check_out),
    KEY idx_bookings_status (booking_status),
    CONSTRAINT fk_bookings_user FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_bookings_room FOREIGN KEY (room_id) REFERENCES rooms(room_id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_bookings_dates CHECK (check_out > check_in),
    CONSTRAINT chk_bookings_amount CHECK (total_amount >= 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 4. reviews ── guest reviews & star ratings (extra feature)
-- ---------------------------------------------------------------------
CREATE TABLE reviews (
    review_id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NOT NULL,
    room_id     INT UNSIGNED DEFAULT NULL,
    rating      TINYINT UNSIGNED NOT NULL,
    title       VARCHAR(150) NOT NULL,
    comment     TEXT NOT NULL,
    status      ENUM('visible','hidden') NOT NULL DEFAULT 'visible',
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_reviews_room (room_id),
    CONSTRAINT fk_reviews_user FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_reviews_room FOREIGN KEY (room_id) REFERENCES rooms(room_id)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT chk_reviews_rating CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 5. villa_info ── editable site content for the admin "Settings" screen
-- ---------------------------------------------------------------------
CREATE TABLE villa_info (
    info_key    VARCHAR(60) PRIMARY KEY,
    info_value  VARCHAR(500) NOT NULL
) ENGINE=InnoDB;

-- =====================================================================
--  SAMPLE RECORDS
-- =====================================================================

-- Passwords:  admin@villanila.lk / Admin@123    guest: nimal@example.com / Guest@123
INSERT INTO users (name, email, contact_number, password, role) VALUES
('Villa Nila Admin', 'admin@villanila.lk', '+94 41 225 8800',
 '$2y$12$1UJ33XctU/7dZiQRDH5jU.LFRzdQppdKXuev0WTxDt6O.iQaHOtg2', 'admin'),
('Nimal Perera', 'nimal@example.com', '+94 77 123 4567',
 '$2y$12$Nn4I.kjA/ooAJK1xRvPUnuCWNZygJgd9N9tHsOPIUNwqTy6dUMqj6', 'guest'),
('Sofia Lindqvist', 'sofia@example.com', '+46 70 555 0198',
 '$2y$12$Nn4I.kjA/ooAJK1xRvPUnuCWNZygJgd9N9tHsOPIUNwqTy6dUMqj6', 'guest'),
('James Whitfield', 'james@example.com', '+44 7700 900123',
 '$2y$12$Nn4I.kjA/ooAJK1xRvPUnuCWNZygJgd9N9tHsOPIUNwqTy6dUMqj6', 'guest');

INSERT INTO rooms
(room_name, room_type, description, price_per_night, max_guests, room_status, image, facilities) VALUES
('Ocean Horizon Suite', 'Suite',
 'Perched on the upper deck with a private balcony that frames nothing but the Indian Ocean. Teak floors, a hand-carved king bed draped in linen, an open rain shower and a hammock strung between two palms. Made for slow mornings and long sunsets.',
 245.00, 2, 'available', 'assets/img/room-ocean.jpg',
 'Ocean view|King bed|Private balcony|Air conditioning|Rain shower|Free Wi-Fi|Breakfast included'),

('Garden Courtyard Room', 'Deluxe',
 'A ground-floor hideaway opening onto the villa''s tropical courtyard. Polished cement floors, a low teak bed and doors that stay open all day to the sound of birds and falling frangipani.',
 165.00, 2, 'available', 'assets/img/room-garden.jpg',
 'Garden view|Queen bed|Patio|Air conditioning|Outdoor shower|Free Wi-Fi'),

('Beachfront Family Villa', 'Villa',
 'Our largest residence: a vaulted thatched pavilion with two king beds, a rattan lounge and doors that open straight onto the sand. Ideal for families and friends travelling together.',
 420.00, 5, 'available', 'assets/img/room-family.jpg',
 'Beachfront|2 King beds|Lounge area|Air conditioning|Two bathrooms|Free Wi-Fi|Breakfast included|Kids welcome'),

('Sunrise Loft', 'Standard',
 'A compact, beautifully quiet room on the eastern side of the villa — first light through floor-to-ceiling glass, a platform bed and a private staircase down to the pool deck.',
 125.00, 2, 'available', 'assets/img/room-loft.jpg',
 'Sunrise view|Double bed|Pool access|Air conditioning|Rain shower|Free Wi-Fi'),

('Palm Pool Cabana', 'Deluxe',
 'A detached cabana beside the swimming pool with its own veranda, outdoor daybed and direct pool access. Close enough to hear the surf at night.',
 210.00, 3, 'available', 'assets/img/pool-deck.jpg',
 'Pool access|King bed|Private veranda|Outdoor daybed|Air conditioning|Free Wi-Fi|Breakfast included'),

('Coconut Grove Retreat', 'Suite',
 'Tucked into the coconut grove behind the main villa, this suite trades the ocean horizon for birdsong and dappled light. A deep soaking tub, a writing desk and a private garden shower.',
 195.00, 2, 'available', 'assets/img/room-grove.jpg',
 'Garden view|King bed|Soaking tub|Garden shower|Air conditioning|Free Wi-Fi');

INSERT INTO bookings
(user_id, room_id, guest_name, guest_email, guest_phone, check_in, check_out, guests, nights, total_amount, special_request, booking_status, booking_date) VALUES
-- Upcoming: confirmed
(2, 1, 'Nimal Perera', 'nimal@example.com', '+94 77 123 4567',
 CURDATE() + INTERVAL 12 DAY, CURDATE() + INTERVAL 15 DAY, 2, 3, 735.00,
 'Celebrating an anniversary — late check-in around 9pm.', 'Confirmed', NOW() - INTERVAL 6 DAY),
(4, 2, 'James Whitfield', 'james@example.com', '+44 7700 900123',
 CURDATE() + INTERVAL 5 DAY, CURDATE() + INTERVAL 7 DAY, 2, 2, 330.00,
 NULL, 'Confirmed', NOW() - INTERVAL 9 DAY),
(4, 6, 'James Whitfield', 'james@example.com', '+44 7700 900123',
 CURDATE() + INTERVAL 3 DAY, CURDATE() + INTERVAL 6 DAY, 2, 3, 585.00,
 NULL, 'Confirmed', NOW() - INTERVAL 20 DAY),
-- Upcoming: awaiting admin confirmation
(3, 3, 'Sofia Lindqvist', 'sofia@example.com', '+46 70 555 0198',
 CURDATE() + INTERVAL 20 DAY, CURDATE() + INTERVAL 26 DAY, 4, 6, 2520.00,
 'Two adults and two children. Requesting one extra bed.', 'Pending', NOW() - INTERVAL 2 DAY),
(2, 2, 'Nimal Perera', 'nimal@example.com', '+94 77 123 4567',
 CURDATE() + INTERVAL 26 DAY, CURDATE() + INTERVAL 29 DAY, 2, 3, 495.00,
 NULL, 'Pending', NOW() - INTERVAL 1 DAY),
-- Past: confirmed stays (populate the dashboard history)
(2, 3, 'Nimal Perera', 'nimal@example.com', '+94 77 123 4567',
 CURDATE() - INTERVAL 150 DAY, CURDATE() - INTERVAL 145 DAY, 4, 5, 2100.00,
 NULL, 'Confirmed', NOW() - INTERVAL 165 DAY),
(3, 2, 'Sofia Lindqvist', 'sofia@example.com', '+46 70 555 0198',
 CURDATE() - INTERVAL 125 DAY, CURDATE() - INTERVAL 120 DAY, 2, 5, 825.00,
 NULL, 'Confirmed', NOW() - INTERVAL 140 DAY),
(4, 1, 'James Whitfield', 'james@example.com', '+44 7700 900123',
 CURDATE() - INTERVAL 95 DAY, CURDATE() - INTERVAL 90 DAY, 2, 5, 1225.00,
 'Honeymoon — flowers if possible.', 'Confirmed', NOW() - INTERVAL 110 DAY),
(2, 5, 'Nimal Perera', 'nimal@example.com', '+94 77 123 4567',
 CURDATE() - INTERVAL 62 DAY, CURDATE() - INTERVAL 58 DAY, 2, 4, 840.00,
 NULL, 'Confirmed', NOW() - INTERVAL 75 DAY),
(3, 4, 'Sofia Lindqvist', 'sofia@example.com', '+46 70 555 0198',
 CURDATE() - INTERVAL 34 DAY, CURDATE() - INTERVAL 31 DAY, 1, 3, 375.00,
 NULL, 'Confirmed', NOW() - INTERVAL 45 DAY),
-- Past: cancelled
(3, 4, 'Sofia Lindqvist', 'sofia@example.com', '+46 70 555 0198',
 CURDATE() - INTERVAL 40 DAY, CURDATE() - INTERVAL 37 DAY, 2, 3, 375.00,
 NULL, 'Cancelled', NOW() - INTERVAL 55 DAY);

INSERT INTO reviews (user_id, room_id, rating, title, comment, created_at) VALUES
(2, 1, 5, 'The balcony alone was worth it',
 'We woke up to the ocean every morning. The staff remembered how we took our tea by day two. Easily the calmest week we have had in years.', NOW() - INTERVAL 30 DAY),
(3, 3, 5, 'Perfect with two children',
 'Doors open straight onto the sand, which meant the kids could run out while we finished breakfast. Huge, beautiful room and a genuinely kind team.', NOW() - INTERVAL 18 DAY),
(4, 2, 4, 'Quiet, green and full of birdsong',
 'We booked the garden room to slow down and it worked. Only note: the courtyard can be noisy with the evening rain. Would happily return.', NOW() - INTERVAL 7 DAY);

INSERT INTO villa_info (info_key, info_value) VALUES
('villa_name', 'Villa Nila'),
('tagline', 'A quiet stretch of the Indian Ocean, all to yourself.'),
('address', 'Nila Point, Matara Road, Mirissa 81740, Southern Province, Sri Lanka'),
('phone', '+94 41 225 8800'),
('email', 'stay@villanila.lk'),
('check_in_time', '14:00'),
('check_out_time', '11:00'),
('seasonal_note', 'Dec 20 – Jan 10 and Sinhala & Tamil New Year are peak season (+15%).');
