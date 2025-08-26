<?php
// db.php - Database schema bootstrap and additional setup
// Use the connection from config.php
require_once __DIR__ . '/config.php';

// Ensure required tables exist (only if they don't already)
try {
    // Check if categories table exists
    $check = $conn->query("SHOW TABLES LIKE 'categories'");
    if ($check->rowCount() === 0) {
        $conn->exec("
        CREATE TABLE categories (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL UNIQUE,
            icon VARCHAR(100) NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");
    }

    // Check if pets table exists
    $check = $conn->query("SHOW TABLES LIKE 'pets'");
    if ($check->rowCount() === 0) {
        $conn->exec("
        CREATE TABLE pets (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            breed VARCHAR(100) NOT NULL,
            age INT(11) NOT NULL,
            category_id INT(11) NOT NULL,
            price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            description TEXT NOT NULL,
            user_id INT(11) NOT NULL,
            status ENUM('available','sold','pending') DEFAULT 'available',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");
    }

    // Check if donations table exists
    $check = $conn->query("SHOW TABLES LIKE 'donations'");
    if ($check->rowCount() === 0) {
        $conn->exec("
        CREATE TABLE donations (
            id INT AUTO_INCREMENT PRIMARY KEY,
            donor_name VARCHAR(120) NOT NULL,
            email VARCHAR(180) NOT NULL,
            method VARCHAR(40) NOT NULL,
            amount DECIMAL(10,2) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");
    }

    // Check if users table exists (from pet.sql)
    $check = $conn->query("SHOW TABLES LIKE 'users'");
    if ($check->rowCount() === 0) {
        // Create users table if it doesn't exist
        $conn->exec("
        CREATE TABLE users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            email VARCHAR(100) NOT NULL UNIQUE,
            username VARCHAR(50) DEFAULT NULL,
            password VARCHAR(255) NOT NULL,
            role ENUM('admin','user') NOT NULL DEFAULT 'user',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            address TEXT DEFAULT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");
    }

    // Seed categories if empty
    $existing = $conn->query("SELECT COUNT(*) AS c FROM categories")->fetch();
    if ((int)$existing['c'] === 0) {
        $seed = $conn->prepare("INSERT INTO categories(name, icon) VALUES 
            ('Dogs','🐶'),('Cats','🐱'),('Birds','🐦'),('Rabbits','🐰'),('Fish','🐟')");
        $seed->execute();
    }

} catch (PDOException $e) {
    // Silently fail - tables might already exist
    error_log("Database setup error: " . $e->getMessage());
}
?>
