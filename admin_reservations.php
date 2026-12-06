<?php
/* ==========================================================================
   EGL204 / EGL205 Web Development Project
   Admin Reservations View Page (admin_reservations.php)
   ========================================================================== */

require_once 'db.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// 1. Security Check: Redirect if user is not logged in or is NOT an admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

$error = "";

// 2. Fetch all system reservations joined with BBQ pit details and user names
try {
    $stmt = $pdo->query("
        SELECT r.*, p.name as pit_name, p.location as pit_location, p.area as pit_area, u.username as booked_by
        FROM `reservations` r
        JOIN `bbq_pits` p ON r.pit_id = p.id
        JOIN `users` u ON r.user_id = u.id
        ORDER BY r.date DESC, r.time DESC
    ");
    $reservations = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $reservations = [];
    $error = "Error fetching reservations: " . $e->getMessage();
}

include_once 'header.php';
?>

<div class="bookings-page-container">
    <!-- Header with quick navigation link to Master List page -->
    <div class="admin-reservations-header">
        <h1 class="bookings-page-title" style="margin: 0;">See All Reservations</h1>
        <a href="admin_manage.php" class="admin-link-nav">
            <span>Go to Master List</span>
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <line x1="5" y1="12" x2="19" y2="12"></line>
                <polyline points="12 5 19 12 12 19"></polyline>
            </svg>
        </a>
    </div>

    <!-- Error Notice Display -->
    <?php if (!empty($error)): ?>
        <div class="error-box" style="margin: 20px auto; max-width: 900px;">
            <p><?php echo htmlspecialchars($error); ?></p>
        </div>
    <?php endif; ?>

    <!-- List of Reservations Cards -->
    <div class="bookings-list">
        <?php if (!empty($reservations)): ?>
            <?php foreach ($reservations as $res): ?>
                <div class="booking-card admin-card">
                    <div class="booking-card-header admin-card-header">
                        <div>
                            <h3 class="booking-pit-name"><?php echo htmlspecialchars($res['pit_name']); ?></h3>
                            <span class="booking-user-badge">Booked by: <strong><?php echo htmlspecialchars($res['booked_by']); ?></strong></span>
                        </div>
                        <span class="booking-badge"><?php echo htmlspecialchars($res['pit_area']); ?> Region</span>
                    </div>
                    
                    <div class="booking-card-body">
                        <div class="booking-details-grid">
                            <div class="detail-item">
                                <span class="detail-label">Date of event</span>
                                <span class="detail-value"><?php echo htmlspecialchars($res['date']); ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Time of event</span>
                                <span class="detail-value"><?php echo htmlspecialchars($res['time']); ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Area of event</span>
                                <span class="detail-value"><?php echo htmlspecialchars($res['pit_location']); ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Price of event</span>
                                <span class="detail-value price-value">$<?php echo number_format($res['total_price'], 2); ?></span>
                            </div>
                        </div>

                        <div class="booking-addons-row">
                            <span class="detail-label">Add-ons selected</span>
                            <span class="detail-value addons-value"><?php echo htmlspecialchars($res['addons']); ?></span>
                        </div>
                        
                        <div class="booking-addons-row" style="margin-top: 15px; border-top: 1px solid #222; padding-top: 10px;">
                            <span class="detail-label">Contact Details</span>
                            <span class="detail-value">Name: <?php echo htmlspecialchars($res['name']); ?> | Phone: <?php echo htmlspecialchars($res['phone']); ?></span>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="no-bookings-placeholder">
                <div class="placeholder-icon">
                    <svg viewBox="0 0 24 24" width="60" height="60" fill="none" stroke="#aaaaaa" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2" />
                        <line x1="16" y1="2" x2="16" y2="6" />
                        <line x1="8" y1="2" x2="8" y2="6" />
                        <line x1="3" y1="10" x2="21" y2="10" />
                    </svg>
                </div>
                <h3>No Reservations Placed</h3>
                <p>No bookings have been made by users in the system yet.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
include_once 'footer.php';
?>
