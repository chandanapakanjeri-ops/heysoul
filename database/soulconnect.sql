CREATE DATABASE IF NOT EXISTS soulconnect
USE soulconnect;
-- TABLE: users
-- Stores all registered user information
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

-- TABLE: interests
-- Tracks when one user sends interest to another
-- status column added directly here:
--   'pending'  = waiting for receiver to respond
--   'accepted' = receiver accepted the interest
--   'rejected' = receiver rejected the interest
CREATE TABLE IF NOT EXISTS interests (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    sender_id   INT NOT NULL,                                          -- who sent interest
    receiver_id INT NOT NULL,                                          -- who received interest
    status      ENUM('pending','accepted','rejected') DEFAULT 'pending', -- response status
    sent_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    -- Foreign keys: both IDs must exist in users table
    FOREIGN KEY (sender_id)   REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE,

    -- Prevent duplicate interests (same sender → same receiver)
    UNIQUE KEY unique_interest (sender_id, receiver_id)
);




