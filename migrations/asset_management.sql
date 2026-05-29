-- Asset Management System Schema
-- Table for Asset Categories
CREATE TABLE IF NOT EXISTS `asset_categories` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL UNIQUE,
    `description` TEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table for Assets
CREATE TABLE IF NOT EXISTS `assets` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `asset_code` VARCHAR(50) NOT NULL UNIQUE,
    `name` VARCHAR(100) NOT NULL,
    `category_id` INT,
    `brand` VARCHAR(100),
    `serial_number` VARCHAR(100) UNIQUE,
    `purchase_date` DATE,
    `warranty_end_date` DATE,
    `status` ENUM('Available', 'Assigned', 'Maintenance', 'Damaged', 'Retired') DEFAULT 'Available',
    `description` TEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`category_id`) REFERENCES `asset_categories`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table for Asset Assignments
CREATE TABLE IF NOT EXISTS `asset_assignments` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `asset_id` INT NOT NULL,
    `employee_id` INT NOT NULL,
    `assigned_by` INT NOT NULL,
    `assigned_date` DATE NOT NULL,
    `expected_return_date` DATE,
    `return_date` DATE,
    `notes` TEXT,
    `status` ENUM('Active', 'Returned') DEFAULT 'Active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`asset_id`) REFERENCES `assets`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`employee_id`) REFERENCES `employees`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`assigned_by`) REFERENCES `admins`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table for Asset Issue Reports
CREATE TABLE IF NOT EXISTS `asset_issue_reports` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `asset_id` INT NOT NULL,
    `employee_id` INT NOT NULL,
    `issue_description` TEXT NOT NULL,
    `report_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `status` ENUM('Pending', 'In-Progress', 'Resolved') DEFAULT 'Pending',
    `resolution_notes` TEXT,
    `resolved_at` TIMESTAMP NULL,
    FOREIGN KEY (`asset_id`) REFERENCES `assets`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`employee_id`) REFERENCES `employees`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Indexing for performance
CREATE INDEX idx_asset_status ON assets(status);
CREATE INDEX idx_assignment_status ON asset_assignments(status);
CREATE INDEX idx_issue_status ON asset_issue_reports(status);

-- Seed some initial categories
INSERT IGNORE INTO `asset_categories` (`name`, `description`) VALUES 
('Laptops', 'Office laptops and workstations'),
('Monitors', 'Desktop monitors and displays'),
('Phones', 'Company provided mobile phones'),
('Furniture', 'Office chairs, desks, etc.'),
('Peripherals', 'Keyboards, mice, webcams');
