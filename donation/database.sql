

CREATE DATABASE IF NOT EXISTS `donation_reuse_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `donation_reuse_db`;


DROP TABLE IF EXISTS `contact_messages`;
DROP TABLE IF EXISTS `testimonials`;
DROP TABLE IF EXISTS `blogs`;
DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `certificates`;
DROP TABLE IF EXISTS `reward_points`;
DROP TABLE IF EXISTS `wishlist`;
DROP TABLE IF EXISTS `messages`;
DROP TABLE IF EXISTS `requests`;
DROP TABLE IF EXISTS `donation_images`;
DROP TABLE IF EXISTS `donations`;
DROP TABLE IF EXISTS `ngos`;
DROP TABLE IF EXISTS `users`;

CREATE TABLE `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) UNIQUE NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('donor', 'receiver', 'ngo', 'admin') NOT NULL DEFAULT 'donor',
  `phone` VARCHAR(20) DEFAULT NULL,
  `address` TEXT DEFAULT NULL,
  `city` VARCHAR(100) DEFAULT NULL,
  `profile_pic` VARCHAR(255) DEFAULT 'default_user.png',
  `reward_points` INT DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE `ngos` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `registration_number` VARCHAR(100) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `website` VARCHAR(255) DEFAULT NULL,
  `is_verified` TINYINT DEFAULT 0,
  `documents_path` VARCHAR(255) DEFAULT NULL,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `donations` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `donor_id` INT NOT NULL,
  `title` VARCHAR(150) NOT NULL,
  `description` TEXT NOT NULL,
  `category` ENUM('clothes', 'furniture', 'appliances', 'books', 'toys', 'others') NOT NULL,
  `item_condition` ENUM('new', 'like_new', 'good', 'fair') NOT NULL,
  `quantity` INT DEFAULT 1,
  `pickup_address` TEXT NOT NULL,
  `city` VARCHAR(100) NOT NULL,
  `pickup_date` DATE NOT NULL,
  `status` ENUM('available', 'requested', 'approved', 'delivered', 'spam') NOT NULL DEFAULT 'available',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`donor_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `donation_images` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `donation_id` INT NOT NULL,
  `image_path` VARCHAR(255) NOT NULL,
  FOREIGN KEY (`donation_id`) REFERENCES `donations`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `requests` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `donation_id` INT NOT NULL,
  `requester_id` INT NOT NULL,
  `message` TEXT DEFAULT NULL,
  `status` ENUM('pending', 'approved', 'rejected', 'pickup_scheduled', 'out_for_pickup', 'delivered') NOT NULL DEFAULT 'pending',
  `requested_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`donation_id`) REFERENCES `donations`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`requester_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `messages` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `request_id` INT NOT NULL,
  `sender_id` INT NOT NULL,
  `receiver_id` INT NOT NULL,
  `message` TEXT NOT NULL,
  `is_read` TINYINT DEFAULT 0,
  `sent_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`request_id`) REFERENCES `requests`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`sender_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`receiver_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `wishlist` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `donation_id` INT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `user_wish` (`user_id`, `donation_id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`donation_id`) REFERENCES `donations`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `reward_points` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `points_added` INT NOT NULL,
  `reason` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `certificates` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `donation_id` INT NOT NULL,
  `certificate_code` VARCHAR(50) UNIQUE NOT NULL,
  `issued_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`donation_id`) REFERENCES `donations`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `notifications` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `message` TEXT NOT NULL,
  `is_read` TINYINT DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `blogs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(200) NOT NULL,
  `content` TEXT NOT NULL,
  `author` VARCHAR(100) NOT NULL,
  `image` VARCHAR(255) DEFAULT 'default_blog.jpg',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE `testimonials` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT DEFAULT NULL,
  `name` VARCHAR(100) NOT NULL,
  `role` VARCHAR(100) DEFAULT 'Donor',
  `feedback` TEXT NOT NULL,
  `rating` INT DEFAULT 5,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE `contact_messages` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `subject` VARCHAR(200) DEFAULT NULL,
  `message` TEXT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE INDEX idx_donations_city ON donations(city);
CREATE INDEX idx_donations_category ON donations(category);
CREATE INDEX idx_donations_status ON donations(status);
CREATE INDEX idx_requests_status ON requests(status);



INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `phone`, `address`, `city`, `profile_pic`, `reward_points`) VALUES
(1, 'Administrator', 'admin@shareandcare.org', '$2y$10$Wq9nZk.eB4i2YlA5l6n9UepW0Q2jWb8tZ9Vv9o78J7C6cQ7Oa5.L2', 'admin', '+91 9999999999', 'Sustainability Hub Office', 'New Delhi', 'default_user.png', 0),
(2, 'Aarav Mehta', 'donor@example.com', '$2y$10$Wq9nZk.eB4i2YlA5l6n9UepW0Q2jWb8tZ9Vv9o78J7C6cQ7Oa5.L2', 'donor', '+91 9876543210', 'Flat 402, Green Meadows', 'Mumbai', 'default_user.png', 150),
(3, 'Priya Sharma', 'receiver@example.com', '$2y$10$Wq9nZk.eB4i2YlA5l6n9UepW0Q2jWb8tZ9Vv9o78J7C6cQ7Oa5.L2', 'receiver', '+91 9876543211', 'Sector 15, Vashi', 'Mumbai', 'default_user.png', 0),
(4, 'Save Lives Foundation', 'savelives@ngo.org', '$2y$10$Wq9nZk.eB4i2YlA5l6n9UepW0Q2jWb8tZ9Vv9o78J7C6cQ7Oa5.L2', 'ngo', '+91 22 27894561', 'Building B, Industrial Estate', 'Mumbai', 'default_user.png', 200),
(5, 'Sneha Patel', 'sneha@example.com', '$2y$10$Wq9nZk.eB4i2YlA5l6n9UepW0Q2jWb8tZ9Vv9o78J7C6cQ7Oa5.L2', 'donor', '+91 9898989898', 'Shanti Kunj, Navrangpura', 'Ahmedabad', 'default_user.png', 50),
(6, 'Rohan Das', 'rohan@example.com', '$2y$10$Wq9nZk.eB4i2YlA5l6n9UepW0Q2jWb8tZ9Vv9o78J7C6cQ7Oa5.L2', 'receiver', '+91 9812345678', 'Salt Lake, Sector V', 'Kolkata', 'default_user.png', 0),
(7, 'Rajat', 'rajat@gmail.com', '$2y$10$sYlM7b89EDu6teEomqOwueXtCkKUyvK/Uo8aLUc.3D72xxul3gu5.', 'admin', '+91 9999900000', 'Admin Head Office', 'Mumbai', 'default_user.png', 0);


INSERT INTO `ngos` (`id`, `user_id`, `registration_number`, `description`, `website`, `is_verified`, `documents_path`) VALUES
(1, 4, 'NGO-MUM-2023-9988', 'Save Lives NGO focuses on rehabilitation, disaster relief, and clothing collection drives across central Maharashtra.', 'www.savelivesfoundation.org', 1, 'verified_docs.pdf');

INSERT INTO `donations` (`id`, `donor_id`, `title`, `description`, `category`, `item_condition`, `quantity`, `pickup_address`, `city`, `pickup_date`, `status`) VALUES
(1, 2, 'Warm Winter Jackets', 'A set of 3 winter jackets in excellent condition. Ideal for children aged 10-14 years. Cleaned and sanitized.', 'clothes', 'good', 3, 'Flat 402, Green Meadows', 'Mumbai', '2026-06-05', 'available'),
(2, 2, 'Wooden Study Table', 'Sturdy wooden desk with drawer. Minor scratches but structurally solid. Good for students.', 'furniture', 'good', 1, 'Flat 402, Green Meadows', 'Mumbai', '2026-06-08', 'requested'),
(3, 5, 'Kitchen Blender & Mixer', 'Philips 500W mixer grinder. Fully operational, includes 3 mixing jars. Upgraded to a larger unit, donating this one.', 'appliances', 'like_new', 1, 'Shanti Kunj, Navrangpura', 'Ahmedabad', '2026-06-01', 'available'),
(4, 5, 'Storybooks & Encyclopedia Set', 'Childrens picture books and a complete 8-volume illustrated encyclopedia set. Perfect condition.', 'books', 'new', 8, 'Shanti Kunj, Navrangpura', 'Ahmedabad', '2026-06-03', 'delivered'),
(5, 2, 'Kids Plastic Building Blocks', 'Lego compatible plastic blocks for young children. Encourages creative building. Complete set with box.', 'toys', 'good', 1, 'Flat 402, Green Meadows', 'Mumbai', '2026-06-12', 'available'),
(6, 5, 'Casual Shirts & Trousers Pack', 'A pack of 5 medium-sized shirts and trousers. Cotton material, lightly worn.', 'clothes', 'good', 5, 'Shanti Kunj, Navrangpura', 'Ahmedabad', '2026-06-04', 'available');

INSERT INTO `donation_images` (`id`, `donation_id`, `image_path`) VALUES
(1, 1, 'jackets.jpg'),
(2, 2, 'desk.jpg'),
(3, 3, 'blender.jpg'),
(4, 4, 'books.jpg'),
(5, 5, 'blocks.jpg'),
(6, 6, 'shirts.jpg');

INSERT INTO `requests` (`id`, `donation_id`, `requester_id`, `message`, `status`) VALUES
(1, 2, 3, 'Hello, I am a college student and need a table to study for my exams. I would be very grateful to pick this up.', 'pending'),
(2, 4, 4, 'We would love to request these educational books for our community library in Pune.', 'delivered');

INSERT INTO `messages` (`id`, `request_id`, `sender_id`, `receiver_id`, `message`, `is_read`) VALUES
(1, 1, 3, 2, 'Hello Aarav, I submitted a request for your study table. Is it still available?', 1),
(2, 1, 2, 3, 'Hi Priya, yes it is still available. You are welcome to pick it up on the scheduled date!', 1),
(3, 1, 3, 2, 'Thank you! Can you confirm what time works best?', 0);

INSERT INTO `wishlist` (`id`, `user_id`, `donation_id`) VALUES
(1, 3, 1),
(2, 3, 3);

INSERT INTO `reward_points` (`id`, `user_id`, `points_added`, `reason`) VALUES
(1, 2, 100, 'Donated 8 storybooks to NGO'),
(2, 2, 50, 'Account registration signup bonus'),
(3, 5, 50, 'Account registration signup bonus');

INSERT INTO `certificates` (`id`, `user_id`, `donation_id`, `certificate_code`) VALUES
(1, 5, 4, 'CERT-2026-5F4A8D');

INSERT INTO `blogs` (`id`, `title`, `content`, `author`, `image`) VALUES
(1, 'The Green Closet: Tips to Cycle Clothes', 'Fast fashion generates millions of tons of waste globally. By repairing, donating, and choosing durable fibers, we can divert clothing from landfills and build a truly circular economy. Learn the primary metrics to review before purging your closet.', 'Anjali Sen', 'blog1.jpg'),
(2, 'Restoring Household Furniture Sustainably', 'A little sanding and a coat of eco-friendly wax can breathe new life into wooden desks and chairs. Share your restored home goods with students or community spaces to double their service life.', 'Marcus Taylor', 'blog2.jpg');

INSERT INTO `testimonials` (`id`, `user_id`, `name`, `role`, `feedback`, `rating`) VALUES
(1, 2, 'Aarav Mehta', 'Donor', 'Share&Care has completely transformed how I declutter my home. The pickup calendar is extremely convenient and the timeline tracker makes it transparent.', 5),
(2, 3, 'Priya Sharma', 'Receiver', 'I found a sturdy study table for my engineering exams. The platform is highly polished, secure, and helpful for students like me.', 5);
