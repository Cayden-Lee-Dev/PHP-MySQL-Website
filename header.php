<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
$current_page = basename($_SERVER['PHP_SELF']);
$is_logged_in = isset($_SESSION['user_id']);
$user_role = isset($_SESSION['user_role']) ? $_SESSION['user_role'] : '';
$session_username = isset($_SESSION['username']) ? $_SESSION['username'] : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BBQ GRILLZ - Book Your BBQ Pit Today</title>
    <!-- Google Fonts Inter -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="./CSS/style.css">
</head>
<body class="<?php echo $is_logged_in ? 'logged-in role-' . htmlspecialchars($user_role) : 'guest'; ?>">
    <header class="header">
        <div class="header-container">
            <a href="index.php" class="logo">
                <img src="./Images/Logo.png" alt="BBQ GRILLZ Logo" class="logo-img">
                <div class="logo-text">
                    <span class="logo-bbq">BBQ</span>
                    <span class="logo-grillz">GRILLZ</span>
                </div>
            </a>

            <!-- Hamburger menu for mobile -->
            <button class="menu-toggle" id="menuToggle" aria-label="Toggle navigation">
                <span></span>
                <span></span>
                <span></span>
            </button>

            <nav class="nav" id="navMenu">
                <ul class="nav-list">
                    <li class="nav-item">
                        <a href="index.php" class="nav-link <?php echo ($current_page == 'index.php') ? 'active' : ''; ?>">Home</a>
                    </li>
                    <li class="nav-item">
                        <a href="bbqpit.php" class="nav-link <?php echo ($current_page == 'bbqpit.php') ? 'active' : ''; ?>">BBQ Pits</a>
                    </li>
                    <li class="nav-item">
                        <a href="account.php" class="nav-link <?php echo ($current_page == 'account.php') ? 'active' : ''; ?>">Account</a>
                    </li>
                    <?php if (!$is_logged_in || $user_role !== 'admin'): ?>
                        <li class="nav-item">
                            <a href="bookings.php" class="nav-link <?php echo ($current_page == 'bookings.php') ? 'active' : ''; ?>">Bookings</a>
                        </li>
                    <?php endif; ?>
                    <?php if ($is_logged_in && $user_role === 'admin'): ?>
                        <li class="nav-item">
                            <a href="admin_reservations.php" class="nav-link <?php echo ($current_page == 'admin_reservations.php') ? 'active' : ''; ?>">Reservations (Admin)</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>

            <div class="header-user-actions">
                <?php if ($is_logged_in): ?>
                    <span class="user-greeting">Hi, <?php echo htmlspecialchars($session_username); ?>!</span>
                    <a href="logout.php" class="logout-btn">Logout</a>
                <?php endif; ?>
                <a href="login.php" class="profile-btn" aria-label="Profile">
                    <svg viewBox="0 0 24 24" width="30" height="30" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
                        <circle cx="12" cy="7" r="4" />
                    </svg>
                </a>
            </div>
        </div>
    </header>
