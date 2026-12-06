<?php
require_once 'db.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Security Check: Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['reg_success'] = "Please log in to view your bookings.";
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = "";
$error = "";

// Handle Cancellation Request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_reservation_id'])) {
    $cancel_id = intval($_POST['cancel_reservation_id']);

    try {
        // Fetch reservation and confirm owner
        $stmt = $pdo->prepare("SELECT r.*, p.name as pit_name FROM `reservations` r JOIN `bbq_pits` p ON r.pit_id = p.id WHERE r.id = :id AND r.user_id = :user_id");
        $stmt->execute(['id' => $cancel_id, 'user_id' => $user_id]);
        $booking = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($booking) {
            // Parse start time (e.g., "9:00 AM - 1:00 PM" -> "9:00 AM")
            $time_slot_start = explode(' - ', $booking['time'])[0];
            $booking_datetime = new DateTime($booking['date'] . ' ' . $time_slot_start);
            $now = new DateTime();

            // Calculate difference in hours
            $diff_seconds = $booking_datetime->getTimestamp() - $now->getTimestamp();
            $diff_hours = $diff_seconds / 3600;

            if ($diff_hours >= 48) {
                // Delete reservation
                $deleteStmt = $pdo->prepare("DELETE FROM `reservations` WHERE `id` = :id");
                $deleteStmt->execute(['id' => $cancel_id]);
                $message = "Your reservation for " . htmlspecialchars($booking['pit_name']) . " on " . htmlspecialchars($booking['date']) . " has been successfully cancelled.";
            } else {
                $error = "Failed to cancel: Reservations can only be cancelled at least 48 hours prior to the event.";
            }
        } else {
            $error = "Reservation not found or unauthorized.";
        }
    } catch (PDOException $e) {
        $error = "Database error processing cancellation: " . $e->getMessage();
    }
}

// Fetch user's bookings from database
try {
    $bookingsStmt = $pdo->prepare("
        SELECT r.*, p.name as pit_name, p.location as pit_location, p.area as pit_area, p.image as pit_image
        FROM `reservations` r
        JOIN `bbq_pits` p ON r.pit_id = p.id
        WHERE r.user_id = :user_id
        ORDER BY r.date ASC, r.time ASC
    ");
    $bookingsStmt->execute(['user_id' => $user_id]);
    $user_bookings = $bookingsStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $user_bookings = [];
    $error = "Error fetching your bookings: " . $e->getMessage();
}

include_once 'header.php';
?>

<div class="bookings-page-container">
    <h1 class="bookings-page-title">Booking History</h1>

    <!-- Success & Error Alert Box -->
    <?php if (!empty($message)): ?>
        <div class="success-box" style="margin: 20px auto; max-width: 900px;">
            <p><?php echo htmlspecialchars($message); ?></p>
        </div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <div class="error-box" style="margin: 20px auto; max-width: 900px;">
            <p><?php echo htmlspecialchars($error); ?></p>
        </div>
    <?php endif; ?>

    <div class="bookings-list">
        <?php if (!empty($user_bookings)): ?>
            <?php foreach ($user_bookings as $booking): ?>
                <?php
                // Check if can cancel (> 48 hours away)
                $time_slot_start = explode(' - ', $booking['time'])[0];
                $booking_datetime = new DateTime($booking['date'] . ' ' . $time_slot_start);
                $now = new DateTime();
                $diff_seconds = $booking_datetime->getTimestamp() - $now->getTimestamp();
                $diff_hours = $diff_seconds / 3600;
                $can_cancel = ($diff_hours >= 48);
                ?>
                <div class="booking-card">
                    <div class="booking-card-header">
                        <h3 class="booking-pit-name"><?php echo htmlspecialchars($booking['pit_name']); ?></h3>
                        <span class="booking-badge"><?php echo htmlspecialchars($booking['pit_area']); ?> Region</span>
                    </div>
                    
                    <div class="booking-card-body">
                        <div class="booking-details-grid">
                            <div class="detail-item">
                                <span class="detail-label">Date of event</span>
                                <span class="detail-value"><?php echo htmlspecialchars($booking['date']); ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Time of event</span>
                                <span class="detail-value"><?php echo htmlspecialchars($booking['time']); ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Area of event</span>
                                <span class="detail-value"><?php echo htmlspecialchars($booking['pit_location']); ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Price of event</span>
                                <span class="detail-value price-value">$<?php echo number_format($booking['total_price'], 2); ?></span>
                            </div>
                        </div>

                        <div class="booking-addons-row">
                            <span class="detail-label">Add-ons selected</span>
                            <span class="detail-value addons-value"><?php echo htmlspecialchars($booking['addons']); ?></span>
                        </div>
                    </div>

                    <div class="booking-card-footer">
                        <?php if ($can_cancel): ?>
                            <form action="bookings.php" method="POST" onsubmit="return confirm('Are you sure you want to cancel this reservation?');">
                                <input type="hidden" name="cancel_reservation_id" value="<?php echo $booking['id']; ?>">
                                <button type="submit" class="cancel-booking-btn">Cancel Reservation</button>
                            </form>
                        <?php else: ?>
                            <button class="cancel-booking-btn disabled" disabled title="Cancellations are only allowed at least 48 hours before commencement.">Cannot Cancel</button>
                        <?php endif; ?>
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
                <h3>No Bookings Found</h3>
                <p>You have not made any BBQ pit reservations yet.</p>
                <a href="bbqpit.php" class="browse-pits-link">Browse Available BBQ Pits</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
include_once 'footer.php';
?>
