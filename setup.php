<?php
/**
 * SmartQueue - Database Setup Script
 * Run this once to create all tables
 */
require_once __DIR__ . '/config/database.php';

// Try to create database if it doesn't exist
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";port=" . DB_PORT, DB_USER, DB_PASS);
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `" . DB_NAME . "`");
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

$queries = [
    // Users table
    "CREATE TABLE IF NOT EXISTS `users` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `name` VARCHAR(100) NOT NULL,
        `email` VARCHAR(150) UNIQUE NOT NULL,
        `phone` VARCHAR(20) DEFAULT NULL,
        `password` VARCHAR(255) NOT NULL,
        `role` ENUM('admin','staff','customer') DEFAULT 'customer',
        `status` ENUM('active','suspended') DEFAULT 'active',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB",

    // Services table
    "CREATE TABLE IF NOT EXISTS `services` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `name` VARCHAR(100) NOT NULL,
        `description` TEXT,
        `avg_service_time` INT DEFAULT 10 COMMENT 'in minutes',
        `status` ENUM('active','inactive') DEFAULT 'active',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB",

    // Counters table
    "CREATE TABLE IF NOT EXISTS `counters` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `counter_number` INT NOT NULL,
        `service_id` INT NOT NULL,
        `staff_id` INT DEFAULT NULL,
        `status` ENUM('active','inactive') DEFAULT 'active',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`service_id`) REFERENCES `services`(`id`) ON DELETE CASCADE,
        FOREIGN KEY (`staff_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
    ) ENGINE=InnoDB",

    // Tokens table
    "CREATE TABLE IF NOT EXISTS `tokens` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `token_number` VARCHAR(10) NOT NULL,
        `token_seq` INT NOT NULL,
        `service_id` INT NOT NULL,
        `counter_id` INT DEFAULT NULL,
        `customer_id` INT DEFAULT NULL,
        `booking_id` INT DEFAULT NULL,
        `priority` ENUM('normal','senior','disabled','vip','emergency') DEFAULT 'normal',
        `status` ENUM('waiting','serving','completed','skipped','cancelled') DEFAULT 'waiting',
        `cancel_reason` VARCHAR(255) DEFAULT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `called_at` TIMESTAMP NULL DEFAULT NULL,
        `completed_at` TIMESTAMP NULL DEFAULT NULL,
        FOREIGN KEY (`service_id`) REFERENCES `services`(`id`) ON DELETE CASCADE,
        FOREIGN KEY (`counter_id`) REFERENCES `counters`(`id`) ON DELETE SET NULL,
        FOREIGN KEY (`customer_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
    ) ENGINE=InnoDB",

    // Bookings table
    "CREATE TABLE IF NOT EXISTS `bookings` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `customer_id` INT NOT NULL,
        `service_id` INT NOT NULL,
        `booking_date` DATE NOT NULL,
        `time_slot` VARCHAR(20) NOT NULL,
        `status` ENUM('pending','confirmed','completed','cancelled') DEFAULT 'pending',
        `token_id` INT DEFAULT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`customer_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
        FOREIGN KEY (`service_id`) REFERENCES `services`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB",

    // Feedback table
    "CREATE TABLE IF NOT EXISTS `feedback` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `customer_id` INT DEFAULT NULL,
        `token_id` INT DEFAULT NULL,
        `service_id` INT NOT NULL,
        `rating` INT NOT NULL CHECK(rating BETWEEN 1 AND 5),
        `comment` TEXT,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`customer_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
        FOREIGN KEY (`service_id`) REFERENCES `services`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB",

    // Notifications table
    "CREATE TABLE IF NOT EXISTS `notifications` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `token_id` INT NOT NULL,
        `user_id` INT NOT NULL,
        `remind_before` INT DEFAULT 5 COMMENT 'number of people before turn',
        `notified` TINYINT DEFAULT 0,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`token_id`) REFERENCES `tokens`(`id`) ON DELETE CASCADE,
        FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB",

    // Settings table
    "CREATE TABLE IF NOT EXISTS `settings` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `setting_key` VARCHAR(50) UNIQUE NOT NULL,
        `setting_value` TEXT,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB",

    // Default settings
    "INSERT IGNORE INTO `settings` (`setting_key`, `setting_value`) VALUES 
        ('daily_token_reset', '1'),
        ('max_tokens_per_service', '200'),
        ('notification_remind_before', '5'),
        ('working_hours_start', '09:00'),
        ('working_hours_end', '17:00')",

    // Default admin user (password: admin123)
    "INSERT IGNORE INTO `users` (`name`, `email`, `phone`, `password`, `role`) VALUES 
        ('Admin', 'admin@smartqueue.com', '9800000000', '" . password_hash('admin123', PASSWORD_BCRYPT) . "', 'admin')",

    // Sample services
    "INSERT IGNORE INTO `services` (`name`, `description`, `avg_service_time`) VALUES 
        ('General Inquiry', 'General information and inquiries', 5),
        ('Account Services', 'Account opening, closing, and management', 15),
        ('Payment & Bills', 'Bill payments and financial transactions', 10),
        ('Technical Support', 'Technical assistance and troubleshooting', 20)"
];

$success = 0;
$errors = [];

foreach ($queries as $sql) {
    try {
        $pdo->exec($sql);
        $success++;
    } catch (PDOException $e) {
        $errors[] = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SmartQueue - Setup</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: linear-gradient(135deg, #0f172a, #1e293b); min-height: 100vh; display: flex; align-items: center; justify-content: center; color: #e2e8f0; }
        .setup-card { background: rgba(30,41,59,0.9); border: 1px solid rgba(99,102,241,0.3); border-radius: 16px; padding: 40px; max-width: 500px; width: 90%; backdrop-filter: blur(20px); }
        h1 { font-size: 24px; margin-bottom: 20px; color: #818cf8; }
        .result { padding: 12px 16px; border-radius: 8px; margin: 8px 0; }
        .result.success { background: rgba(34,197,94,0.15); border: 1px solid rgba(34,197,94,0.3); color: #4ade80; }
        .result.error { background: rgba(239,68,68,0.15); border: 1px solid rgba(239,68,68,0.3); color: #f87171; }
        .creds { background: rgba(99,102,241,0.1); border: 1px solid rgba(99,102,241,0.3); border-radius: 8px; padding: 16px; margin-top: 16px; }
        .creds p { margin: 4px 0; font-size: 14px; }
        .creds strong { color: #a5b4fc; }
        a.btn { display: inline-block; margin-top: 20px; padding: 10px 24px; background: linear-gradient(135deg, #6366f1, #8b5cf6); color: white; text-decoration: none; border-radius: 8px; font-weight: 600; }
    </style>
</head>
<body>
    <div class="setup-card">
        <h1><i class="fas fa-database"></i> SmartQueue Setup</h1>
        <div class="result success">
            <strong>✅ <?= $success ?></strong> queries executed successfully
        </div>
        <?php if (!empty($errors)): ?>
            <?php foreach ($errors as $err): ?>
                <div class="result error">⚠️ <?= htmlspecialchars($err) ?></div>
            <?php endforeach; ?>
        <?php endif; ?>
        
        <div class="creds">
            <p><strong>Default Admin Login:</strong></p>
            <p>Email: <strong>admin@smartqueue.com</strong></p>
            <p>Password: <strong>admin123</strong></p>
        </div>
        
        <a href="/login.php" class="btn">Go to Login →</a>
    </div>
</body>
</html>
