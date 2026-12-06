<?php
/* ==========================================================================
   EGL204 / EGL205 Web Development Project
   Database Connection & Setup (db.php)
   ========================================================================== */

// MySQL Database Credentials
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "bbq_grillz";

try {
    // 1. Connect to MySQL Server
    $pdo = new PDO("mysql:host=$host", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Create Database if it does not exist
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

    // 2. Connect directly to bbq_grillz database
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 3. Create bbq_pits table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `bbq_pits` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `name` VARCHAR(100) NOT NULL,
            `location` VARCHAR(100) NOT NULL,
            `image` VARCHAR(255) NOT NULL,
            `area` VARCHAR(20) NOT NULL,
            `price` DECIMAL(10, 2) NOT NULL,
            `description` TEXT,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB;
    ");

    // 4. Create users table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `users` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `username` VARCHAR(50) NOT NULL UNIQUE,
            `email` VARCHAR(100) NOT NULL UNIQUE,
            `password` VARCHAR(255) NOT NULL,
            `contact` VARCHAR(20) NOT NULL,
            `dob` DATE NOT NULL,
            `address` TEXT DEFAULT NULL,
            `postal` VARCHAR(20) DEFAULT NULL,
            `role` VARCHAR(20) NOT NULL DEFAULT 'user',
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB;
    ");

    // 5. Create reservations table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `reservations` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `user_id` INT NOT NULL,
            `pit_id` INT NOT NULL,
            `date` DATE NOT NULL,
            `time` VARCHAR(50) NOT NULL,
            `name` VARCHAR(100) NOT NULL,
            `phone` VARCHAR(20) NOT NULL,
            `addons` TEXT DEFAULT NULL,
            `total_price` DECIMAL(10, 2) NOT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
            FOREIGN KEY (`pit_id`) REFERENCES `bbq_pits`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB;
    ");

    // 6. Seed sample data if tables are empty
    $checkStmt = $pdo->query("SELECT COUNT(*) FROM `bbq_pits`");
    if ($checkStmt->fetchColumn() == 0) {
        // Clear foreign key checks to safely clear tables
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 0;");
        $pdo->exec("TRUNCATE TABLE `reservations`;");
        $pdo->exec("TRUNCATE TABLE `bbq_pits`;");
        $pdo->exec("TRUNCATE TABLE `users`;");
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");

        // Array of sample BBQ pits
        $pitsData = [
            ['Labrador Nature Reserve', 'Labrador Nature Reserve Pit B', 'lnr-kct-3.jpg', 'South', 22.00, 'A peaceful pit nestled alongside natural cliffs and maritime history.'],
            ['Bedok East Villa', 'Bedok East Villa Lawn', '20230324_151925-01-01_600x600.jpg', 'East', 35.00, 'Premium private chalet BBQ pit experience with wooden flooring and luxury grills.'],
            ['Khatib Deluxe Mancave', 'Khatib Recreation Club', 'MLS39826-scaled-1.jpg', 'North', 45.00, 'Top-tier luxury grill station with marble counters and steel equipment.'],
            ['West Coast Park', 'West Coast Park Pit 7', 'west-coast-park-hero-path.jpg', 'West', 18.00, 'Excellent pit next to massive playgrounds and family activity fields.'],
            ['Pasir ris park', 'Pasir Ris Park Pit 2', 'pasir-ris-park-hero-therapeutic-garden.jpg', 'East', 17.00, 'Cozy pit near the mangrove boardwalk forest and pony ride stables.'],
            ['Changi beach park', 'Changi beach park Pit 11', 'Changi_Beach_Park_5,_Jul_06.jpg', 'East', 16.00, 'Traditional sea-facing pit overlooking the rustic Changi coastline.'],
            ['East Coast Park', 'East Coast Park Pit 15', 'EastCoast.jpg', 'East', 20.00, 'A beautiful seaside BBQ pit surrounded by refreshing breezes and coconut trees.'],
            ['Jurong Lake Garden', 'Jurong Lake Garden Pit 3', 'image1.png', 'West', 25.00, 'A serene nature-surrounded BBQ pit by the lake, perfect for family get-togethers.'],
            ['Sembawang Park', 'Sembawang Park Pit A', 'sembawang-park-hero-lawn.jpg', 'North', 15.00, 'A cozy pit in a historical park close to the beach, offering peace and quiet.']
        ];

        $insertPitStmt = $pdo->prepare("INSERT INTO `bbq_pits` (`name`, `location`, `image`, `area`, `price`, `description`) VALUES (?, ?, ?, ?, ?, ?)");
        foreach ($pitsData as $pit) {
            $insertPitStmt->execute($pit);
        }

        // Array of default users (Admin & Regular User)
        $usersData = [
            ['admin', 'leecayden887@gmail.com', 'Admin', '93430982', '1990-01-01', 'Admin Headquarters', '123456', 'admin'],
            ['user1', 'user@gmail.com', 'User123!', '87654321', '2000-01-01', 'Block 123 Ang Mo Kio Ave 4', '560123', 'user']
        ];

        $insertUserStmt = $pdo->prepare("INSERT INTO `users` (`username`, `email`, `password`, `contact`, `dob`, `address`, `postal`, `role`) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        foreach ($usersData as $usr) {
            $insertUserStmt->execute($usr);
        }
    }

} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}
?>
