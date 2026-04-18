<?php
// setup_db.php - Run this script once to set up the database schema
require_once 'config/database.php';

try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            role ENUM('student', 'staff', 'admin') NOT NULL,
            id_number VARCHAR(100) NOT NULL UNIQUE,
            first_name VARCHAR(100) NOT NULL,
            last_name VARCHAR(100) NOT NULL,
            email VARCHAR(200) NOT NULL UNIQUE,
            phone VARCHAR(20) NOT NULL,
            department VARCHAR(150),
            study_level VARCHAR(50) DEFAULT NULL,
            password VARCHAR(255) NOT NULL,
            status ENUM('active', 'suspended') DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        );
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS categories (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL UNIQUE
        );
    ");

    // Insert Default Categories
    $pdo->exec("
        INSERT IGNORE INTO categories (name) VALUES 
        ('Textbooks'), ('Electronics'), ('Furniture'), 
        ('Bicycles'), ('Clothing'), ('Others');
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS auctions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            category_id INT NOT NULL,
            title VARCHAR(255) NOT NULL,
            description TEXT NOT NULL,
            item_condition ENUM('New', 'Good', 'Fair', 'Poor') NOT NULL,
            starting_price DECIMAL(10, 2) NOT NULL,
            reserve_price DECIMAL(10, 2) DEFAULT NULL,
            start_date DATETIME NOT NULL,
            end_date DATETIME NOT NULL,
            pickup_location VARCHAR(255) NOT NULL,
            status ENUM('pending', 'active', 'closed', 'sold', 'cancelled', 'expired') DEFAULT 'pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
        );
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS auction_images (
            id INT AUTO_INCREMENT PRIMARY KEY,
            auction_id INT NOT NULL,
            image_path VARCHAR(255) NOT NULL,
            FOREIGN KEY (auction_id) REFERENCES auctions(id) ON DELETE CASCADE
        );
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS bids (
            id INT AUTO_INCREMENT PRIMARY KEY,
            auction_id INT NOT NULL,
            user_id INT NOT NULL,
            amount DECIMAL(10, 2) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (auction_id) REFERENCES auctions(id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        );
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS watchlists (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            auction_id INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (auction_id) REFERENCES auctions(id) ON DELETE CASCADE,
            UNIQUE KEY unique_watch (user_id, auction_id)
        );
    ");

    // Insert Default Admin
    // Using simple password 'admin123' for testing
    $adminPassword = password_hash('admin123', PASSWORD_DEFAULT);
    $pdo->exec("
        INSERT IGNORE INTO users (role, id_number, first_name, last_name, email, phone, department, password)
        VALUES ('admin', 'ADMIN-001', 'System', 'Administrator', 'admin@ksp.edu.ng', '08000000000', 'IT', '$adminPassword');
    ");

    echo "Database setup completed successfully!";
} catch(PDOException $e) {
    echo "Database setup failed: " . $e->getMessage();
}
?>
