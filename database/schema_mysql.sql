-- Smart Hostel database schema (MySQL / MariaDB)
-- Create the database first:  CREATE DATABASE hostel_db CHARACTER SET utf8mb4;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('student', 'warden', 'admin') NOT NULL DEFAULT 'student',
    gender ENUM('male', 'female') NULL,
    student_id VARCHAR(30) NULL UNIQUE,
    department VARCHAR(60) NULL,
    phone VARCHAR(30) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS hostels (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(80) NOT NULL UNIQUE,
    gender ENUM('male', 'female') NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS rooms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    hostel_id INT NOT NULL,
    number VARCHAR(10) NOT NULL,
    floor INT NOT NULL,
    room_type ENUM('single', 'double', 'triple') NOT NULL,
    capacity INT NOT NULL,
    monthly_fee INT NOT NULL,
    has_ac TINYINT(1) NOT NULL DEFAULT 0,
    attached_bath TINYINT(1) NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    UNIQUE KEY uq_room (hostel_id, number),
    FOREIGN KEY (hostel_id) REFERENCES hostels(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS applications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    preferred_type ENUM('single', 'double', 'triple') NOT NULL,
    preferred_floor INT NOT NULL,
    max_budget INT NOT NULL,
    needs_ac TINYINT(1) NOT NULL DEFAULT 0,
    needs_attached_bath TINYINT(1) NOT NULL DEFAULT 0,
    sleep_schedule ENUM('early', 'late') NOT NULL,
    study_style ENUM('quiet', 'social') NOT NULL,
    note TEXT NULL,
    status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    room_id INT NULL,
    decision_note TEXT NULL,
    created_at DATETIME NOT NULL,
    decided_at DATETIME NULL,
    FOREIGN KEY (student_id) REFERENCES users(id),
    FOREIGN KEY (room_id) REFERENCES rooms(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS allocations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    room_id INT NOT NULL,
    application_id INT NULL,
    start_date DATETIME NOT NULL,
    end_date DATETIME NULL,
    active TINYINT(1) NOT NULL DEFAULT 1,
    FOREIGN KEY (student_id) REFERENCES users(id),
    FOREIGN KEY (room_id) REFERENCES rooms(id),
    FOREIGN KEY (application_id) REFERENCES applications(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS complaints (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    room_id INT NULL,
    category ENUM('electrical', 'plumbing', 'furniture', 'cleaning', 'internet', 'other') NOT NULL,
    description TEXT NOT NULL,
    status ENUM('open', 'in_progress', 'resolved') NOT NULL DEFAULT 'open',
    response TEXT NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    FOREIGN KEY (student_id) REFERENCES users(id),
    FOREIGN KEY (room_id) REFERENCES rooms(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS visitors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    visitor_name VARCHAR(120) NOT NULL,
    relation VARCHAR(40) NULL,
    phone VARCHAR(30) NULL,
    check_in DATETIME NOT NULL,
    check_out DATETIME NULL,
    logged_by INT NULL,
    FOREIGN KEY (student_id) REFERENCES users(id),
    FOREIGN KEY (logged_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    message VARCHAR(255) NOT NULL,
    created_at DATETIME NOT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB
