-- --------------------------------------------------------
-- Database: `findme_ccis_new`
-- --------------------------------------------------------
CREATE DATABASE findme_ccis_new;
USE findme_ccis_new;

-- 1. Table for Course Definitions
CREATE TABLE courses (
    course_id INT AUTO_INCREMENT PRIMARY KEY,
    course_code VARCHAR(10) UNIQUE NOT NULL, -- e.g., BSIT, BSCS
    course_name VARCHAR(100) NOT NULL
);

-- Initial Course Data
INSERT INTO courses (course_code, course_name) VALUES
('BSIT', 'BS Information Technology'),
('BSCS', 'BS Computer Science');

-- 2. Table for User Accounts (Students and Administrators)
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    student_id CHAR(9) UNIQUE NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    course_id INT NULL, 
    user_role ENUM('Student', 'Admin') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (course_id) REFERENCES courses(course_id)
);

-- 3. Table for Item Categories (used for Lost/Found types)
CREATE TABLE categories (
    category_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) UNIQUE NOT NULL
);

-- Initial Category Data
INSERT INTO categories (name) VALUES
('Electronics'),
('Personal Items'),
('Clothing'),
('Accessories'),
('Documents'),
('Books'),
('Other');


-- 4. Table for Reported Items (Lost and Found Posts)
CREATE TABLE items (
    item_id INT AUTO_INCREMENT PRIMARY KEY,
    
    name VARCHAR(150) NOT NULL,
    category_id INT NOT NULL,
    description TEXT NOT NULL,
    image_url VARCHAR(255),
    
    date_reported DATE NOT NULL,
    last_known_location VARCHAR(150) NOT NULL,
    item_status ENUM('Lost', 'Found') NOT NULL,
    verification_status ENUM('Pending', 'Approved', 'Rejected') NOT NULL DEFAULT 'Pending',
    
    rejection_reason VARCHAR(255) NULL,
    
    reported_by_user_id INT NOT NULL,
    -- FIX: Corrected typo from BOOLEEDAN to BOOLEAN
    is_claimed BOOLEAN NOT NULL DEFAULT FALSE,
    
    FOREIGN KEY (category_id) REFERENCES categories(category_id),
    FOREIGN KEY (reported_by_user_id) REFERENCES users(user_id)
);


-- 5. Table for Claim Requests
CREATE TABLE claims (
    claim_id INT AUTO_INCREMENT PRIMARY KEY,
    item_id INT NOT NULL,
    claimed_by_user_id INT NOT NULL,
    
    claimer_full_name VARCHAR(100) NOT NULL,
    claimer_email VARCHAR(100) NOT NULL,
    proof_description TEXT,
    proof_photo_url VARCHAR(255),
    
    claim_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    claim_status ENUM('Pending', 'Verified', 'Rejected', 'Resolved') NOT NULL DEFAULT 'Pending',
    
    FOREIGN KEY (item_id) REFERENCES items(item_id),
    FOREIGN KEY (claimed_by_user_id) REFERENCES users(user_id)
);