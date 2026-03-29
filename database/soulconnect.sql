-- =============================================
-- soulconnect.sql
-- Run this file in phpMyAdmin to set up the
-- database and all required tables.
--
-- HOW TO IMPORT:
--   1. Open browser → go to http://localhost/phpmyadmin
--   2. Click "New" on the left sidebar
--   3. Database name: soulconnect → Click Create
--   4. Click "Import" tab → Choose this .sql file → Click Go
-- =============================================

-- Create the database (skip if already exists)
CREATE DATABASE IF NOT EXISTS soulconnect
  CHARACTER SET utf8
  COLLATE utf8_general_ci;

-- Use (select) this database
USE soulconnect;

-- =============================================
-- TABLE: users
-- Stores all registered user information
-- =============================================
CREATE TABLE IF NOT EXISTS users (
    id           INT AUTO_INCREMENT PRIMARY KEY,  -- unique ID for each user (auto numbered)
    first_name   VARCHAR(50)  NOT NULL,           -- e.g. "Rahul"
    last_name    VARCHAR(50)  NOT NULL,           -- e.g. "Sharma"
    email        VARCHAR(100) NOT NULL UNIQUE,    -- must be unique; used for login
    mobile       VARCHAR(10)  NOT NULL,           -- 10-digit mobile number
    password     VARCHAR(255) NOT NULL,           -- hashed password (NOT plain text)
    dob          DATE         NOT NULL,           -- date of birth e.g. 1998-05-14
    gender       ENUM('male','female') NOT NULL,  -- only 'male' or 'female' allowed
    profile_pic  VARCHAR(255) DEFAULT NULL,       -- filename of uploaded photo

    -- Profile Details (Step 2)
    religion     VARCHAR(50)  DEFAULT NULL,
    caste        VARCHAR(100) DEFAULT NULL,
    education    VARCHAR(100) DEFAULT NULL,
    occupation   VARCHAR(100) DEFAULT NULL,
    state        VARCHAR(100) DEFAULT NULL,
    city         VARCHAR(100) DEFAULT NULL,
    about_me     TEXT         DEFAULT NULL,       -- long text, no size limit

    -- Timestamps — set automatically by MySQL
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- =============================================
-- TABLE: interests
-- Tracks when one user sends interest to another
-- =============================================
CREATE TABLE IF NOT EXISTS interests (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    sender_id   INT NOT NULL,   -- the user who clicked "Send Interest"
    receiver_id INT NOT NULL,   -- the user who received the interest
    sent_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    -- Foreign keys: both IDs must exist in users table
    FOREIGN KEY (sender_id)   REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE,

    -- Prevent duplicate interests (same sender → same receiver)
    UNIQUE KEY unique_interest (sender_id, receiver_id)
);

-- =============================================
-- Sample test data (optional — for testing)
-- Password for all test users = "Test@1234"
-- (hashed using PHP's password_hash())
-- =============================================

-- Insert 3 sample users so search page shows results
INSERT IGNORE INTO users
    (first_name, last_name, email, mobile, password, dob, gender,
     religion, caste, education, occupation, state, city, about_me)
VALUES
(
    'Priya', 'Sharma',
    'priya@test.com', '9876543210',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', -- Test@1234
    '2000-05-14', 'female',
    'Hindu', 'Brahmin', 'B.Tech / B.E.', 'Software Engineer',
    'Andhra Pradesh', 'Hyderabad',
    'I love coding and travelling. Looking for a caring and understanding partner.'
),
(
    'Arjun', 'Reddy',
    'arjun@test.com', '9123456780',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
    '1997-03-22', 'male',
    'Hindu', 'Yadav', 'MBA', 'Business Manager',
    'Telangana', 'Hyderabad',
    'Entrepreneur at heart. Family-oriented and fun-loving.'
),
(
    'Sneha', 'Nair',
    'sneha@test.com', '9988776655',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
    '1999-11-08', 'female',
    'Hindu', 'Nair', 'MBBS / Doctor', 'Doctor',
    'Karnataka', 'Bangalore',
    'Passionate doctor who loves music and cooking in free time.'
);
