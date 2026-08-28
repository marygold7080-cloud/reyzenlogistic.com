-- Ryzen Loadboard Database Schema (V2 - With Second Page & Dispatcher Pricing Flow)
CREATE DATABASE IF NOT EXISTS `ryzen_loadboard` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `ryzen_loadboard`;

-- Table: Dealership Leads
CREATE TABLE IF NOT EXISTS `dealership_leads` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `dealership_name` VARCHAR(255) NOT NULL,
    `contact_number` VARCHAR(50) NOT NULL,
    `person_name` VARCHAR(150) NULL,
    `dealership_address` VARCHAR(255) NOT NULL,
    `city` VARCHAR(100) NOT NULL,
    `state` VARCHAR(10) NOT NULL,
    `zip_code` VARCHAR(20) NOT NULL,
    `email` VARCHAR(150) NULL,
    `dialing_date` DATETIME NULL,
    `last_follow_up_date` DATE NULL,
    `status` ENUM(
        'Interested',
        'Not Interested',
        'Busy',
        'Failed to Connect',
        'Voicemail-Message Dropped',
        'Voicemail-Box Full',
        'Need a Quote',
        'Follow Up Next Week',
        'New / Uncontacted'
    ) DEFAULT 'New / Uncontacted',
    `remarks` TEXT NULL,
    `call_count` INT DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table: Quotes (Second Page & Dispatcher Pricing)
CREATE TABLE IF NOT EXISTS `quotes` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `lead_id` INT NULL,
    `quote_number` VARCHAR(50) NOT NULL UNIQUE,
    
    -- Second Page Requested Fields
    `client_name` VARCHAR(150) NULL,
    `client_phone` VARCHAR(50) NULL,
    `dealership_name` VARCHAR(255) NOT NULL,
    `dealership_phone` VARCHAR(50) NULL,
    `email` VARCHAR(150) NULL,
    `vehicle_condition` ENUM('Operable', 'In-Operable', 'Need Loading Assistance') DEFAULT 'Operable',
    `pickup_from_type` ENUM(
        'Dealer to private',
        'private to dealer',
        'action to dealer',
        'dealer to action',
        'private to private',
        'dealer to dealer'
    ) DEFAULT 'dealer to dealer',
    `pickup_zip` VARCHAR(20) NOT NULL,
    `dropoff_zip` VARCHAR(20) NOT NULL,
    `vehicle_ymm` VARCHAR(255) NOT NULL,
    `specific_budget` VARCHAR(100) NULL,
    
    -- Dispatcher (Project Manager) Pricing Fields
    `estimated_miles` INT DEFAULT 0,
    `rate_per_mile` DECIMAL(10, 2) DEFAULT 0.00,
    `dispatcher_quote_amount` DECIMAL(10, 2) DEFAULT 0.00,
    `dispatcher_carrier_pay` DECIMAL(10, 2) DEFAULT 0.00,
    `dispatcher_profit_margin` DECIMAL(10, 2) DEFAULT 0.00,
    `dispatcher_notes` TEXT NULL,
    `trailer_type` VARCHAR(100) DEFAULT 'Open Carrier',
    
    -- Status & Notification Tracking
    `is_dispatcher_priced` TINYINT DEFAULT 0,
    `agent_alert_seen` TINYINT DEFAULT 0,
    `status` ENUM('Pending Dispatcher Review', 'Priced by Dispatcher', 'Sent to Dealership', 'Converted to Load', 'Declined') DEFAULT 'Pending Dispatcher Review',
    
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `priced_at` DATETIME NULL,
    FOREIGN KEY (`lead_id`) REFERENCES `dealership_leads`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table: Loads (Load Board)
CREATE TABLE IF NOT EXISTS `loads` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `load_number` VARCHAR(50) NOT NULL UNIQUE,
    `quote_id` INT NULL,
    `shipper_name` VARCHAR(255) NOT NULL,
    `origin_city` VARCHAR(100) NOT NULL,
    `origin_state` VARCHAR(10) NOT NULL,
    `origin_zip` VARCHAR(20) NOT NULL,
    `dest_city` VARCHAR(100) NOT NULL,
    `dest_state` VARCHAR(10) NOT NULL,
    `dest_zip` VARCHAR(20) NOT NULL,
    `equipment_type` VARCHAR(100) NOT NULL,
    `cargo_details` VARCHAR(255) NOT NULL,
    `weight_lbs` INT DEFAULT 4500,
    `distance_miles` INT NOT NULL,
    `rate_to_carrier` DECIMAL(10, 2) NOT NULL,
    `pickup_date` DATE NOT NULL,
    `delivery_date` DATE NOT NULL,
    `assigned_carrier` VARCHAR(255) NULL,
    `carrier_phone` VARCHAR(50) NULL,
    `carrier_mc_dot` VARCHAR(50) NULL,
    `status` ENUM('Available', 'Booked', 'Dispatched', 'In Transit', 'Delivered', 'Cancelled') DEFAULT 'Available',
    `remarks` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`quote_id`) REFERENCES `quotes`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table: Call Logs & Audio Recordings
CREATE TABLE IF NOT EXISTS `call_logs` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `lead_id` INT NOT NULL,
    `status` VARCHAR(100) NOT NULL,
    `person_name` VARCHAR(150) NULL,
    `email` VARCHAR(150) NULL,
    `remarks` TEXT NULL,
    `follow_up_date` DATE NULL,
    `duration_seconds` INT DEFAULT 0,
    `recording_url` VARCHAR(255) NULL,
    `recording_file_size` INT DEFAULT 0,
    `call_type` VARCHAR(50) DEFAULT 'Outbound Call',
    `called_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`lead_id`) REFERENCES `dealership_leads`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
