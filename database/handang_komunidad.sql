-- ============================================================================
-- Handang Komunidad Database Schema & Initial Seed Data
-- Target Engine: MySQL / MariaDB (XAMPP / phpMyAdmin)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS handangkomunidad
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE handangkomunidad;

-- ----------------------------------------------------------------------------
-- 1. USERS TABLE
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    barangay VARCHAR(100) NOT NULL DEFAULT 'San Pedro',
    role ENUM('Admin', 'Resident') NOT NULL DEFAULT 'Resident',
    bio TEXT NULL,
    avatar LONGBLOB NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------------------
-- 2. USER FOLLOWS TABLE
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS user_follows (
    id INT AUTO_INCREMENT PRIMARY KEY,
    follower_id INT NOT NULL,
    following_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (follower_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (following_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_follow (follower_id, following_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------------------
-- 3. FORUM THREADS / POSTS TABLE
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS forum_threads (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    category VARCHAR(50) NOT NULL DEFAULT 'General',
    barangay VARCHAR(100) NOT NULL DEFAULT 'General',
    attachment LONGBLOB NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------------------
-- 4. FORUM REPLIES / COMMENTS TABLE
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS forum_replies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    thread_id INT NOT NULL,
    user_id INT NOT NULL,
    reply_text TEXT NOT NULL,
    parent_reply_id INT NULL DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (thread_id) REFERENCES forum_threads(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (parent_reply_id) REFERENCES forum_replies(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------------------
-- 5. FORUM REACTIONS TABLE
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS forum_reactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    thread_id INT NOT NULL,
    user_id INT NOT NULL,
    reaction_type VARCHAR(20) NOT NULL DEFAULT 'like',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (thread_id) REFERENCES forum_threads(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_reaction (thread_id, user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------------------
-- 6. DIRECT MESSAGES TABLE
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS direct_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sender_id INT NOT NULL,
    receiver_id INT NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------------------
-- 7. OFFICIAL ADVISORIES TABLE
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS advisories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    municipality VARCHAR(100) NOT NULL DEFAULT 'All Barangays',
    severity VARCHAR(50) NOT NULL DEFAULT 'Notice',
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    attachment LONGBLOB NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------------------
-- 8. EVACUATION SHELTERS & RISK ZONES TABLE
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS evacuation_shelters (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    barangay VARCHAR(100) NOT NULL,
    capacity INT NOT NULL DEFAULT 0,
    contact_number VARCHAR(50) NULL,
    latitude DECIMAL(10, 8) NOT NULL,
    longitude DECIMAL(11, 8) NOT NULL,
    risk_level VARCHAR(20) NOT NULL DEFAULT 'Safe',
    status VARCHAR(50) NOT NULL DEFAULT 'Open',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------------------
-- 9. EMERGENCY HOTLINES TABLE
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS emergency_hotlines (
    id INT AUTO_INCREMENT PRIMARY KEY,
    department VARCHAR(255) NOT NULL,
    barangay VARCHAR(100) NOT NULL DEFAULT 'Morong Wide',
    contact_number VARCHAR(100) NOT NULL,
    description TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================================
-- INITIAL SEED DATA INSERTIONS
-- ============================================================================

-- Initial Admin Account (Password: AdminPass123! hashed via BCRYPT)
INSERT INTO users (username, email, password, barangay, role) VALUES
('admin', 'admin@morong.gov.ph', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9IIC/.og/at2.uheWG/igi', 'San Pedro', 'Admin');

-- Primary Emergency Hotlines
INSERT INTO emergency_hotlines (department, barangay, contact_number, description) VALUES
('MDRRMO Morong Main Office', 'Morong Wide', '(02) 8653-0000 / 0917-135-0541', '24/7 Disaster Preparedness, Flood Monitoring, and Emergency Rescue Dispatch.'),
('Morong Municipal Police Station', 'Morong Wide', '(02) 8653-1111 / 0998-598-5717', 'Local Police Assistance, Law Enforcement, and Crime Emergency Operations.'),
('Bureau of Fire Protection - Morong', 'Morong Wide', '(02) 8653-2222 / 0925-551-9117', 'Fire Emergency Response, Rescue Operations, and First Responder Services.'),
('Morong General Hospital ER', 'Morong Wide', '(02) 8653-3333 / (02) 8653-1284', 'Emergency Room, Ambulance Dispatch, and Trauma Care Services.');

-- Primary Evacuation Shelters & Risk Zones
INSERT INTO evacuation_shelters (name, barangay, capacity, contact_number, latitude, longitude, risk_level, status) VALUES
('Morong Municipal Gym', 'San Pedro', 350, '(02) 8653-0000', 14.51260000, 121.23720000, 'Safe', 'Open'),
('TCMES Evacuation Complex', 'San Pedro', 400, '(02) 8653-1184', 14.51420000, 121.23850000, 'Safe', 'Open'),
('Lagundi Covered Court & Elementary Center', 'Lagundi', 250, '0919-081-7181', 14.52410000, 121.22950000, 'Safe', 'Open'),
('San Guillermo Integrated School Shelter', 'San Guillermo', 300, '0917-135-0541', 14.53800000, 121.25200000, 'Safe', 'Open'),
('Maybancal Elementary Center', 'Maybancal', 200, '(02) 7212-5741', 14.50500000, 121.24100000, 'Safe', 'Open'),
('Brgy. Bombongan Covered Court', 'Bombongan', 180, '0917-135-0541', 14.52900000, 121.24800000, 'Safe', 'Open'),
('Can-Cal-Lan Primary Shelter', 'Can-Cal-Lan', 220, '0917-135-0541', 14.51800000, 121.22600000, 'Safe', 'Open'),
('Brgy. San Jose Evacuation Center', 'San Jose', 250, '(02) 8653-2222', 14.51600000, 121.23400000, 'Safe', 'Open'),
('Brgy. San Juan Shelter', 'San Juan', 200, '(02) 8653-3333', 14.50900000, 121.23900000, 'Safe', 'Open'),
('Maybancal Riverbank Lowland', 'Maybancal', 0, 'N/A', 14.50000000, 121.24200000, 'High', 'Severe Hazard Zone'),
('Sitio Pulo Lowlands', 'Can-Cal-Lan', 0, 'N/A', 14.52030000, 121.25110000, 'High', 'Severe Hazard Zone'),
('Bombongan Mountain Slopes', 'Bombongan', 0, 'N/A', 14.53100000, 121.25000000, 'Moderate', 'Risk Warning');
