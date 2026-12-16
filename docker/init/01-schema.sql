SET NAMES utf8mb4;

CREATE DATABASE `users_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE `users_db`;

CREATE TABLE `roles` (
  `role_id` int(11) NOT NULL AUTO_INCREMENT,
  `role_name` varchar(50) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`role_id`),
  UNIQUE KEY `role_name` (`role_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL AUTO_INCREMENT,
  `role_id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `profile_image` varchar(255) DEFAULT NULL,
  `status` enum('active','inactive','pending') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `email` (`email`),
  KEY `role_id` (`role_id`),
  CONSTRAINT `users_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `roles` (`role_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `blood_banks` (
  `bank_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `bank_name` varchar(150) NOT NULL,
  `license_number` varchar(50) NOT NULL,
  `city` varchar(100) NOT NULL,
  `address` varchar(255) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `status` enum('active','inactive','pending','rejected') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`bank_id`),
  UNIQUE KEY `user_id` (`user_id`),
  UNIQUE KEY `license_number` (`license_number`),
  CONSTRAINT `blood_banks_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `donors` (
  `donor_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `blood_type` enum('A+','A-','B+','B-','AB+','AB-','O+','O-') NOT NULL,
  `date_of_birth` date NOT NULL,
  `gender` enum('Male','Female') NOT NULL,
  `weight` decimal(5,2) DEFAULT NULL,
  `city` varchar(100) NOT NULL,
  `address` varchar(255) DEFAULT NULL,
  `last_donation_date` date DEFAULT NULL,
  `is_available` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`donor_id`),
  UNIQUE KEY `user_id` (`user_id`),
  CONSTRAINT `donors_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `hospitals` (
  `hospital_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `hospital_name` varchar(150) NOT NULL,
  `license_number` varchar(50) NOT NULL,
  `hospital_type` enum('Public','Private','Military','University') NOT NULL,
  `city` varchar(100) NOT NULL,
  `address` varchar(255) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `emergency_phone` varchar(20) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `status` enum('active','inactive','pending','rejected') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`hospital_id`),
  UNIQUE KEY `user_id` (`user_id`),
  UNIQUE KEY `license_number` (`license_number`),
  CONSTRAINT `hospitals_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE DATABASE `blood_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE `blood_db`;

CREATE TABLE `appointments` (
  `appointment_id` int(11) NOT NULL AUTO_INCREMENT,
  `donor_id` int(11) NOT NULL,
  `bank_id` int(11) NOT NULL,
  `appointment_date` date NOT NULL,
  `appointment_time` time NOT NULL,
  `status` enum('pending','confirmed','completed','cancelled') NOT NULL DEFAULT 'pending',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`appointment_id`),
  KEY `donor_id` (`donor_id`),
  KEY `bank_id` (`bank_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `audit_logs` (
  `log_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `table_name` varchar(100) DEFAULT NULL,
  `record_id` int(11) DEFAULT NULL,
  `old_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`old_data`)),
  `new_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`new_data`)),
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`log_id`),
  KEY `user_id` (`user_id`),
  KEY `created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `blood_types` (
  `blood_type_id` int(11) NOT NULL AUTO_INCREMENT,
  `blood_group` varchar(3) NOT NULL,
  PRIMARY KEY (`blood_type_id`),
  UNIQUE KEY `blood_group` (`blood_group`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `donations` (
  `donation_id` int(11) NOT NULL AUTO_INCREMENT,
  `donor_id` int(11) NOT NULL,
  `bank_id` int(11) NOT NULL,
  `appointment_id` int(11) DEFAULT NULL,
  `blood_type_id` int(11) NOT NULL,
  `donation_date` datetime NOT NULL,
  `quantity_ml` decimal(8,2) NOT NULL,
  `staff_id` int(11) NOT NULL,
  `status` enum('pending','completed','rejected') NOT NULL DEFAULT 'pending',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`donation_id`),
  UNIQUE KEY `appointment_id` (`appointment_id`),
  KEY `blood_type_id` (`blood_type_id`),
  KEY `donor_id` (`donor_id`),
  KEY `bank_id` (`bank_id`),
  CONSTRAINT `donations_ibfk_1` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`appointment_id`),
  CONSTRAINT `donations_ibfk_2` FOREIGN KEY (`blood_type_id`) REFERENCES `blood_types` (`blood_type_id`),
  CONSTRAINT `CONSTRAINT_1` CHECK (`quantity_ml` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `blood_units` (
  `unit_id` int(11) NOT NULL AUTO_INCREMENT,
  `donation_id` int(11) NOT NULL,
  `bank_id` int(11) NOT NULL,
  `blood_type_id` int(11) NOT NULL,
  `unit_code` varchar(50) NOT NULL,
  `component_type` enum('whole_blood','red_cells','plasma','platelets') NOT NULL,
  `volume_ml` decimal(8,2) NOT NULL,
  `collection_date` date NOT NULL,
  `expiry_date` date NOT NULL,
  `status` enum('quarantine','available','reserved','issued','expired','discarded') NOT NULL DEFAULT 'quarantine',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`unit_id`),
  UNIQUE KEY `unit_code` (`unit_code`),
  KEY `donation_id` (`donation_id`),
  KEY `blood_type_id` (`blood_type_id`),
  KEY `bank_id` (`bank_id`,`blood_type_id`,`status`),
  KEY `expiry_date` (`expiry_date`),
  CONSTRAINT `blood_units_ibfk_1` FOREIGN KEY (`donation_id`) REFERENCES `donations` (`donation_id`),
  CONSTRAINT `blood_units_ibfk_2` FOREIGN KEY (`blood_type_id`) REFERENCES `blood_types` (`blood_type_id`),
  CONSTRAINT `CONSTRAINT_1` CHECK (`volume_ml` > 0),
  CONSTRAINT `CONSTRAINT_2` CHECK (`expiry_date` >= `collection_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `blood_reservations` (
  `reservation_id` int(11) NOT NULL AUTO_INCREMENT,
  `request_id` int(11) NOT NULL,
  `detail_id` int(11) NOT NULL,
  `unit_id` int(11) NOT NULL,
  `reserved_by` int(11) NOT NULL,
  `status` enum('reserved','delivered') NOT NULL DEFAULT 'reserved',
  `reserved_at` timestamp NULL DEFAULT current_timestamp(),
  `delivered_at` datetime DEFAULT NULL,
  PRIMARY KEY (`reservation_id`),
  UNIQUE KEY `unit_id` (`unit_id`),
  KEY `request_id` (`request_id`),
  KEY `detail_id` (`detail_id`),
  CONSTRAINT `blood_reservations_ibfk_1` FOREIGN KEY (`unit_id`) REFERENCES `blood_units` (`unit_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `blood_tests` (
  `test_id` int(11) NOT NULL AUTO_INCREMENT,
  `unit_id` int(11) NOT NULL,
  `test_name` varchar(100) NOT NULL,
  `test_result` enum('pending','passed','failed','inconclusive') NOT NULL DEFAULT 'pending',
  `test_date` datetime DEFAULT NULL,
  `tested_by` int(11) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`test_id`),
  KEY `unit_id` (`unit_id`,`test_name`),
  CONSTRAINT `blood_tests_ibfk_1` FOREIGN KEY (`unit_id`) REFERENCES `blood_units` (`unit_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `inventory_transactions` (
  `transaction_id` int(11) NOT NULL AUTO_INCREMENT,
  `unit_id` int(11) NOT NULL,
  `bank_id` int(11) NOT NULL,
  `request_id` int(11) DEFAULT NULL,
  `transaction_type` enum('added','released','reserved','issued','expired','discarded','reservation_cancelled') NOT NULL,
  `performed_by` int(11) NOT NULL,
  `transaction_date` timestamp NULL DEFAULT current_timestamp(),
  `notes` text DEFAULT NULL,
  PRIMARY KEY (`transaction_id`),
  KEY `unit_id` (`unit_id`),
  KEY `request_id` (`request_id`),
  KEY `bank_id` (`bank_id`),
  CONSTRAINT `inventory_transactions_ibfk_1` FOREIGN KEY (`unit_id`) REFERENCES `blood_units` (`unit_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE DATABASE `requests_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE `requests_db`;

CREATE TABLE `blood_requests` (
  `request_id` int(11) NOT NULL AUTO_INCREMENT,
  `hospital_id` int(11) NOT NULL,
  `bank_id` int(11) NOT NULL,
  `requested_by` int(11) NOT NULL,
  `request_code` varchar(50) NOT NULL,
  `priority` enum('normal','urgent','emergency') NOT NULL DEFAULT 'normal',
  `status` enum('pending','approved','partially_fulfilled','rejected','completed','cancelled') NOT NULL DEFAULT 'pending',
  `reason` text DEFAULT NULL,
  `required_date` datetime DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`request_id`),
  UNIQUE KEY `request_code` (`request_code`),
  KEY `hospital_id` (`hospital_id`),
  KEY `bank_id` (`bank_id`,`status`,`priority`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `request_details` (
  `detail_id` int(11) NOT NULL AUTO_INCREMENT,
  `request_id` int(11) NOT NULL,
  `blood_type_id` int(11) NOT NULL,
  `component_type` enum('whole_blood','red_cells','plasma','platelets') NOT NULL,
  `quantity_requested` int(11) NOT NULL,
  `quantity_approved` int(11) NOT NULL DEFAULT 0,
  `quantity_delivered` int(11) NOT NULL DEFAULT 0,
  `notes` text DEFAULT NULL,
  PRIMARY KEY (`detail_id`),
  UNIQUE KEY `request_id` (`request_id`,`blood_type_id`,`component_type`),
  CONSTRAINT `request_details_ibfk_1` FOREIGN KEY (`request_id`) REFERENCES `blood_requests` (`request_id`),
  CONSTRAINT `CONSTRAINT_1` CHECK (`quantity_requested` > 0),
  CONSTRAINT `CONSTRAINT_2` CHECK (`quantity_approved` >= 0),
  CONSTRAINT `CONSTRAINT_3` CHECK (`quantity_delivered` >= 0),
  CONSTRAINT `CONSTRAINT_4` CHECK (`quantity_approved` <= `quantity_requested`),
  CONSTRAINT `CONSTRAINT_5` CHECK (`quantity_delivered` <= `quantity_approved`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE DATABASE `notifications_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE `notifications_db`;

CREATE TABLE `notifications` (
  `notification_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `title` varchar(150) NOT NULL,
  `message` text NOT NULL,
  `notification_type` enum('emergency','blood_shortage','appointment','request_status','donation','system') NOT NULL DEFAULT 'system',
  `reference_id` int(11) DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `read_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`notification_id`),
  KEY `user_id` (`user_id`,`is_read`),
  KEY `created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
