CREATE DATABASE IF NOT EXISTS db_guitar_loan_mvvm
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_guitar_loan_mvvm;

CREATE TABLE guitar_types (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(60) NOT NULL UNIQUE,
    description VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE guitars (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    type_id INT UNSIGNED NOT NULL,
    name VARCHAR(150) NOT NULL,
    brand VARCHAR(100) NOT NULL,
    condition_status ENUM('Excellent', 'Good', 'Fair', 'Needs Maintenance') NOT NULL,
    daily_rate DECIMAL(12, 2) NOT NULL CHECK (daily_rate >= 0),
    stock INT UNSIGNED NOT NULL,
    available_stock INT UNSIGNED NOT NULL CHECK (available_stock <= stock),
    image_path VARCHAR(255),
    CONSTRAINT fk_guitars_type FOREIGN KEY (type_id) REFERENCES guitar_types (id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE customers (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    phone VARCHAR(20) NOT NULL,
    address TEXT NOT NULL
) ENGINE=InnoDB;

CREATE TABLE loans (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    guitar_id INT UNSIGNED NOT NULL,
    customer_id INT UNSIGNED NOT NULL,
    loan_date DATE NOT NULL,
    due_date DATE NOT NULL CHECK (due_date >= loan_date),
    return_date DATE CHECK (return_date >= loan_date),
    total_cost DECIMAL(12, 2) NOT NULL CHECK (total_cost >= 0),
    CONSTRAINT fk_loans_guitar FOREIGN KEY (guitar_id) REFERENCES guitars (id) ON DELETE RESTRICT,
    CONSTRAINT fk_loans_customer FOREIGN KEY (customer_id) REFERENCES customers (id) ON DELETE RESTRICT
) ENGINE=InnoDB;

INSERT INTO guitar_types (name, description) VALUES
    ('Acoustic', 'Steel-string acoustic guitars.'),
    ('Electric', 'Solid-body guitars for use with an amplifier.'),
    ('Bass', 'Bass guitars for the lower register.'),
    ('Classical', 'Nylon-string guitars.'),
    ('Other', 'Guitarleles and other guitar models.');

INSERT INTO guitars
    (name, brand, type_id, condition_status, daily_rate, stock, available_stock, image_path)
VALUES
    ('NDX 20 Acoustic', 'Cort', 1, 'Good', 75000.00, 3, 3, 'assets/guitars/cort-d20-acoustic.png'),
    ('RG421 Electric', 'Ibanez', 2, 'Excellent', 125000.00, 2, 2, 'assets/guitars/ibanez-rg421-electric.png'),
    ('TRBX174 Bass', 'Yamaha', 3, 'Good', 100000.00, 2, 2, 'assets/guitars/yamaha-trbx174-bass.png'),
    ('CG122MS Classical', 'Yamaha', 4, 'Fair', 60000.00, 1, 1, 'assets/guitars/yamaha-cg122ms-classical.png'),
    ('Stratocaster', 'Fender', 2, 'Excellent', 140000.00, 2, 2, 'assets/guitars/fender-stratocaster-electric.png'),
    ('Les Paul Standard', 'Gibson', 2, 'Good', 160000.00, 1, 1, 'assets/guitars/gibson-les-paul-electric.png'),
    ('214ce Acoustic', 'Taylor', 1, 'Excellent', 110000.00, 2, 2, 'assets/guitars/taylor-214ce-acoustic.png'),
    ('D-28 Acoustic', 'Martin', 1, 'Good', 130000.00, 1, 1, 'assets/guitars/martin-d28-acoustic.png'),
    ('V7 Bass', 'Sire', 3, 'Excellent', 115000.00, 1, 1, 'assets/guitars/sire-v7-bass.png'),
    ('C5 Classical', 'Cordoba', 4, 'Fair', 65000.00, 2, 2, 'assets/guitars/cordoba-c5-classical.png'),
    ('GL1 Guitarlele', 'Yamaha', 5, 'Needs Maintenance', 30000.00, 1, 1, 'assets/guitars/yamaha-gl1-guitarlele.png');

INSERT INTO customers
    (name, email, phone, address)
VALUES
    ('Hatsune Miku', 'miku@sekai.example.com', '081100000001', 'Crypthon Street No. 1, Shibuya'),
    ('Kanade Yoisaki', 'kanade@sekai.example.com', '081100000002', 'Evening Park No. 2, Shibuya'),
    ('Mafuyu Asahina', 'mafuyu@sekai.example.com', '081100000003', 'Winter Lane No. 3, Shibuya'),
    ('Ena Shinonome', 'ena@sekai.example.com', '081100000004', 'Canvas Road No. 4, Shibuya'),
    ('Mizuki Akiyama', 'mizuki@sekai.example.com', '081100000005', 'Rainbow Alley No. 5, Shibuya'),
    ('Hoshino Ichika', 'ichika@sekai.example.com', '081100000006', 'Star Stage No. 6, Shibuya'),
    ('Saki Tenma', 'saki@sekai.example.com', '081100000007', 'Sunny Garden No. 7, Shibuya'),
    ('Shiho Hinomori', 'shiho@sekai.example.com', '081100000008', 'Bass Line No. 8, Shibuya'),
    ('Kohane Azusawa', 'kohane@sekai.example.com', '081100000009', 'Wave Street No. 9, Shibuya'),
    ('Tsukasa Tenma', 'tsukasa@sekai.example.com', '081100000010', 'Wonder Stage No. 10, Shibuya');

INSERT INTO loans (guitar_id, customer_id, loan_date, due_date, return_date, total_cost) VALUES
    (1, 1, CURRENT_DATE - INTERVAL 1 DAY, CURRENT_DATE + INTERVAL 2 DAY, NULL, 225000.00),
    (2, 2, CURRENT_DATE - INTERVAL 2 DAY, CURRENT_DATE + INTERVAL 1 DAY, NULL, 375000.00),
    (5, 3, CURRENT_DATE - INTERVAL 1 DAY, CURRENT_DATE + INTERVAL 2 DAY, NULL, 420000.00),
    (1, 4, CURRENT_DATE - INTERVAL 6 DAY, CURRENT_DATE - INTERVAL 3 DAY, NULL, 225000.00),
    (7, 5, CURRENT_DATE - INTERVAL 7 DAY, CURRENT_DATE - INTERVAL 4 DAY, NULL, 330000.00),
    (6, 6, CURRENT_DATE - INTERVAL 5 DAY, CURRENT_DATE - INTERVAL 2 DAY, NULL, 480000.00),
    (3, 2, CURRENT_DATE - INTERVAL 12 DAY, CURRENT_DATE - INTERVAL 9 DAY, CURRENT_DATE - INTERVAL 9 DAY, 300000.00),
    (4, 1, CURRENT_DATE - INTERVAL 10 DAY, CURRENT_DATE - INTERVAL 8 DAY, CURRENT_DATE - INTERVAL 9 DAY, 120000.00),
    (10, 7, CURRENT_DATE - INTERVAL 9 DAY, CURRENT_DATE - INTERVAL 6 DAY, CURRENT_DATE - INTERVAL 6 DAY, 195000.00),
    (11, 8, CURRENT_DATE - INTERVAL 7 DAY, CURRENT_DATE - INTERVAL 4 DAY, CURRENT_DATE - INTERVAL 4 DAY, 90000.00);

UPDATE guitars
SET available_stock = stock - (
    SELECT COUNT(*) FROM loans WHERE guitar_id = guitars.id AND return_date IS NULL
);
