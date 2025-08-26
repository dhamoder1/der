-- Pet Adoption Database Structure
CREATE DATABASE IF NOT EXISTS pet;
USE pet;

-- Users table (existing)
CREATE TABLE IF NOT EXISTS `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL UNIQUE,
  `username` varchar(50) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','user') NOT NULL DEFAULT 'user',
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `address` text DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Categories table
CREATE TABLE IF NOT EXISTS `categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `icon` varchar(50) DEFAULT '🐾',
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Pets table
CREATE TABLE IF NOT EXISTS `pets` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `breed` varchar(100) NOT NULL,
  `age` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `description` text NOT NULL,
  `user_id` int(11) NOT NULL,
  `status` enum('available','sold','pending') DEFAULT 'available',
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Pet images table
CREATE TABLE IF NOT EXISTS `pet_images` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `pet_id` int(11) NOT NULL,
  `image_path` varchar(255) NOT NULL,
  `is_primary` tinyint(1) DEFAULT 0,
  `uploaded_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`pet_id`) REFERENCES `pets`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Donations table
CREATE TABLE IF NOT EXISTS `donations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `donor_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `message` text DEFAULT NULL,
  `payment_status` enum('pending','completed','failed') DEFAULT 'pending',
  `payment_id` varchar(255) DEFAULT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Transactions table (for pet purchases)
CREATE TABLE IF NOT EXISTS `transactions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `pet_id` int(11) NOT NULL,
  `buyer_id` int(11) NOT NULL,
  `seller_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` enum('card','paypal','bank_transfer','upi') DEFAULT 'card',
  `payment_status` enum('pending','completed','failed','refunded') DEFAULT 'pending',
  `transaction_id` varchar(255) DEFAULT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`pet_id`) REFERENCES `pets`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`buyer_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`seller_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Insert sample categories
INSERT INTO `categories` (`name`, `description`, `icon`) VALUES
('Dogs', 'Loyal and friendly canine companions', '🐶'),
('Cats', 'Independent and graceful feline friends', '🐱'),
('Birds', 'Colorful and melodious avian pets', '🐦'),
('Fish', 'Beautiful aquatic creatures for your aquarium', '🐠'),
('Small Animals', 'Hamsters, rabbits, guinea pigs and more', '🐹'),
('Reptiles', 'Scaly friends including snakes and lizards', '🐍');

-- Insert sample users (update existing)
INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`) VALUES 
(1, 'der dharmesh', 'der@gmail.com', '$2y$10$pI0UidWz8wqWxnM5h2ilhur5/8QVaDzbiclWyQWKpPPW9Kj12nK/m', 'admin'),
(2, 'bhammar shamlu', 'bhammar@gmail.com', '$2y$10$r9DzQNJQL4RtaPm08uE2e.M.P5BvTuI.YJv7AyEv2tvD4uHA06iF', 'admin')
ON DUPLICATE KEY UPDATE name=VALUES(name), email=VALUES(email), password=VALUES(password), role=VALUES(role);

-- Insert sample pets
INSERT INTO `pets` (`name`, `breed`, `age`, `category_id`, `price`, `description`, `user_id`) VALUES
('Max', 'Golden Retriever', 2, 1, 250.00, 'Friendly and well-trained golden retriever. Loves playing fetch!', 2),
('Luna', 'Siamese', 1, 2, 150.00, 'Beautiful siamese cat with blue eyes. Very affectionate.', 2),
('Charlie', 'Budgerigar', 1, 3, 50.00, 'Colorful budgie that loves to sing and interact.', 2),
('Bubbles', 'Goldfish', 0, 4, 15.00, 'Healthy goldfish for your aquarium. Comes with care instructions.', 2);

-- Create indexes for better performance
CREATE INDEX idx_pets_category ON pets(category_id);
CREATE INDEX idx_pets_status ON pets(status);
CREATE INDEX idx_pets_user ON pets(user_id);
CREATE INDEX idx_transactions_buyer ON transactions(buyer_id);
CREATE INDEX idx_transactions_seller ON transactions(seller_id);
CREATE INDEX idx_donations_user ON donations(user_id);

-- --------------------------------------------------------
-- Admin Settings table (for donation QR, UPI, bank details, etc.)
CREATE TABLE IF NOT EXISTS `settings` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `key` VARCHAR(100) NOT NULL UNIQUE,
  `value` TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Seed default keys
INSERT INTO `settings` (`key`, `value`) VALUES
('donation_qr', NULL),
('upi_id', ''),
('bank_name', ''),
('account_number', ''),
('ifsc', ''),
('card_last4', '')
ON DUPLICATE KEY UPDATE value = VALUES(value);
