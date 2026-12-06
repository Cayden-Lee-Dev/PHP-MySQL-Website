<?php
/* ==========================================================================
   EGL204 / EGL205 Web Development Project
   BBQ Pit Reservation Info & Booking Page (bbqpit_info.php)
   ========================================================================== */

require_once 'db.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// 1. Security Check: Redirect to login if user is not logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['reg_success'] = "Please log in to make a reservation.";
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// 2. Fetch BBQ pit details from URL parameter ?id=X
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: bbqpit.php");
    exit();
}

$pit_id = intval($_GET['id']);

try {
    $stmt = $pdo->prepare("SELECT * FROM `bbq_pits` WHERE `id` = :id");
    $stmt->execute(['id' => $pit_id]);
    $pit = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$pit) {
        header("Location: bbqpit.php");
        exit();
    }
} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}

// 3. Fetch user profile data to pre-fill name and phone
try {
    $userStmt = $pdo->prepare("SELECT * FROM `users` WHERE `id` = :id");
    $userStmt->execute(['id' => $user_id]);
    $profile = $userStmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $profile = [];
}

// 4. Fetch active bookings for this pit to prevent double-booking
try {
    $pitBookingsStmt = $pdo->prepare("SELECT `date`, `time` FROM `reservations` WHERE `pit_id` = :pit_id AND `date` >= CURDATE()");
    $pitBookingsStmt->execute(['pit_id' => $pit_id]);
    $pitBookings = $pitBookingsStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $pitBookings = [];
}

$errors = [];

// 5. Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $booking_date = $_POST['date'];
    $booking_time = $_POST['timing'];
    $contact_name = trim($_POST['name']);
    $contact_phone = trim($_POST['phone']);
    $user_addons_text = trim($_POST['addons_text']);
    
    // Process selected add-on checkboxes
    $selected_addons = [];
    $addon_cost = 0.00;
    
    if (isset($_POST['addon_charcoal'])) {
        $selected_addons[] = "Charcoal & Fire Starter (+$5.00)";
        $addon_cost += 5.00;
    }
    if (isset($_POST['addon_skewers'])) {
        $selected_addons[] = "BBQ Skewers & Wire Mesh (+$7.00)";
        $addon_cost += 7.00;
    }
    if (isset($_POST['addon_cleaning'])) {
        $selected_addons[] = "Post-Event Cleaning (+$15.00)";
        $addon_cost += 15.00;
    }
    
    $base_price = floatval($pit['price']);
    $total_price = $base_price + $addon_cost;

    // Build add-ons string for database
    $addons_compiled = "";
    if (!empty($selected_addons)) {
        $addons_compiled .= implode(", ", $selected_addons);
    }
    if (!empty($user_addons_text)) {
        $addons_compiled .= (!empty($addons_compiled) ? " | Notes: " : "Notes: ") . $user_addons_text;
    }

    // Input validation
    if (empty($booking_date) || empty($booking_time) || empty($contact_name) || empty($contact_phone)) {
        $errors[] = "Please fill in all required fields.";
    }

    // Ensure booking date is not in the past
    $selected_date_obj = new DateTime($booking_date);
    $today_date_obj = new DateTime('today');
    if ($selected_date_obj < $today_date_obj) {
        $errors[] = "Reservation date cannot be in the past.";
    }

    if (empty($errors)) {
        try {
            // Double-booking check: Ensure pit is not already reserved for same date and time slot
            $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM `reservations` WHERE `pit_id` = :pit_id AND `date` = :date AND `time` = :time");
            $checkStmt->execute([
                'pit_id' => $pit_id,
                'date' => $booking_date,
                'time' => $booking_time
            ]);
            
            if ($checkStmt->fetchColumn() > 0) {
                $errors[] = "This BBQ pit is already booked by another person for the selected date and time slot. It cannot be booked by another person. Please select a different timing or date.";
            } else {
                // Insert reservation into database
                $insertStmt = $pdo->prepare("
                    INSERT INTO `reservations` (`user_id`, `pit_id`, `date`, `time`, `name`, `phone`, `addons`, `total_price`)
                    VALUES (:user_id, :pit_id, :date, :time, :name, :phone, :addons, :total_price)
                ");
                $insertStmt->execute([
                    'user_id' => $user_id,
                    'pit_id' => $pit_id,
                    'date' => $booking_date,
                    'time' => $booking_time,
                    'name' => $contact_name,
                    'phone' => $contact_phone,
                    'addons' => !empty($addons_compiled) ? $addons_compiled : 'None',
                    'total_price' => $total_price
                ]);
                
                // Redirect to user's bookings page
                header("Location: bookings.php");
                exit();
            }
        } catch (PDOException $e) {
            $errors[] = "Error processing reservation: " . $e->getMessage();
        }
    }
}

include_once 'header.php';
?>

<div class="reservation-page-container">
    <div class="reservation-header">
        <h1 class="reservation-page-title">BBQ Pit<br>Reservations</h1>
        <div class="pit-badge">
            <div class="badge-title"><?php echo htmlspecialchars($pit['name']); ?></div>
            <div class="badge-location"><?php echo htmlspecialchars($pit['location']); ?></div>
        </div>
    </div>

    <!-- Error Display Box -->
    <?php if (!empty($errors)): ?>
        <div class="error-box" style="margin: 20px auto; max-width: 850px;">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?php echo htmlspecialchars($error); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <!-- Booking Form Card -->
    <div class="reservation-parent-card">
        <form action="bbqpit_info.php?id=<?php echo $pit_id; ?>" method="POST" id="bookingForm" class="profile-form">
            
            <!-- Section 1: Reservation Details (Date, Timing, Name, Phone) -->
            <div class="form-block-section">
                <div class="form-group">
                    <label for="date">Date</label>
                    <input type="date" name="date" id="date" required 
                           min="<?php echo date('Y-m-d'); ?>"
                           value="<?php echo isset($booking_date) ? htmlspecialchars($booking_date) : ''; ?>">
                </div>

                <div class="form-group">
                    <label for="timing">Timing</label>
                    <select name="timing" id="timing" required>
                        <option value="">Select a time slot</option>
                        <option value="8:00 AM - 12:00 PM" <?php echo (isset($booking_time) && $booking_time == '8:00 AM - 12:00 PM') ? 'selected' : ''; ?>>8:00 AM - 12:00 PM</option>
                        <option value="9:00 AM - 1:00 PM" <?php echo (isset($booking_time) && $booking_time == '9:00 AM - 1:00 PM') ? 'selected' : ''; ?>>9:00 AM - 1:00 PM</option>
                        <option value="10:00 AM - 2:00 PM" <?php echo (isset($booking_time) && $booking_time == '10:00 AM - 2:00 PM') ? 'selected' : ''; ?>>10:00 AM - 2:00 PM</option>
                        <option value="11:00 AM - 3:00 PM" <?php echo (isset($booking_time) && $booking_time == '11:00 AM - 3:00 PM') ? 'selected' : ''; ?>>11:00 AM - 3:00 PM</option>
                        <option value="12:00 PM - 4:00 PM" <?php echo (isset($booking_time) && $booking_time == '12:00 PM - 4:00 PM') ? 'selected' : ''; ?>>12:00 PM - 4:00 PM</option>
                        <option value="1:00 PM - 5:00 PM" <?php echo (isset($booking_time) && $booking_time == '1:00 PM - 5:00 PM') ? 'selected' : ''; ?>>1:00 PM - 5:00 PM</option>
                        <option value="2:00 PM - 6:00 PM" <?php echo (isset($booking_time) && $booking_time == '2:00 PM - 6:00 PM') ? 'selected' : ''; ?>>2:00 PM - 6:00 PM</option>
                        <option value="3:00 PM - 7:00 PM" <?php echo (isset($booking_time) && $booking_time == '3:00 PM - 7:00 PM') ? 'selected' : ''; ?>>3:00 PM - 7:00 PM</option>
                        <option value="4:00 PM - 8:00 PM" <?php echo (isset($booking_time) && $booking_time == '4:00 PM - 8:00 PM') ? 'selected' : ''; ?>>4:00 PM - 8:00 PM</option>
                        <option value="5:00 PM - 9:00 PM" <?php echo (isset($booking_time) && $booking_time == '5:00 PM - 9:00 PM') ? 'selected' : ''; ?>>5:00 PM - 9:00 PM</option>
                        <option value="6:00 PM - 10:00 PM" <?php echo (isset($booking_time) && $booking_time == '6:00 PM - 10:00 PM') ? 'selected' : ''; ?>>6:00 PM - 10:00 PM</option>
                        <option value="7:00 PM - 11:00 PM" <?php echo (isset($booking_time) && $booking_time == '7:00 PM - 11:00 PM') ? 'selected' : ''; ?>>7:00 PM - 11:00 PM</option>
                        <option value="8:00 PM - 12:00 AM" <?php echo (isset($booking_time) && $booking_time == '8:00 PM - 12:00 AM') ? 'selected' : ''; ?>>8:00 PM - 12:00 AM</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="name">Name</label>
                    <input type="text" name="name" id="name" required
                           placeholder="Name for booking"
                           value="<?php echo isset($contact_name) ? htmlspecialchars($contact_name) : (isset($profile['username']) ? htmlspecialchars($profile['username']) : ''); ?>">
                </div>

                <div class="form-group">
                    <label for="phone">Phone number</label>
                    <input type="text" name="phone" id="phone" required
                           placeholder="Phone number"
                           value="<?php echo isset($contact_phone) ? htmlspecialchars($contact_phone) : (isset($profile['contact']) ? htmlspecialchars($profile['contact']) : ''); ?>">
                </div>
            </div>

            <!-- Section 2: Optional Add-ons & Notes -->
            <div class="form-block-section">
                <label>Request for any add-ons:</label>
                
                <div class="addon-checkbox-list" style="margin-bottom: 15px;">
                    <label class="addon-checkbox-item">
                        <input type="checkbox" name="addon_charcoal" id="addonCharcoal" class="addon-calc" data-cost="5.00">
                        <span class="addon-label-text">Charcoal & Fire Starter (+$5.00)</span>
                    </label>
                    <label class="addon-checkbox-item">
                        <input type="checkbox" name="addon_skewers" id="addonSkewers" class="addon-calc" data-cost="7.00">
                        <span class="addon-label-text">BBQ Skewers & Wire Mesh (+$7.00)</span>
                    </label>
                    <label class="addon-checkbox-item">
                        <input type="checkbox" name="addon_cleaning" id="addonCleaning" class="addon-calc" data-cost="15.00">
                        <span class="addon-label-text">Post-Event Cleaning Service (+$15.00)</span>
                    </label>
                </div>
                
                <textarea name="addons_text" id="addons_text" rows="4" 
                          placeholder="Enter special requests here..."><?php echo isset($user_addons_text) ? htmlspecialchars($user_addons_text) : ''; ?></textarea>
            </div>

            <!-- Section 3: Summary & Total Price -->
            <div class="form-block-section summary-block">
                <h3 class="form-section-header" style="border: none; padding-left: 0; font-size: 1.35rem; margin-bottom: 15px;">Order Summary</h3>
                
                <div class="summary-rows">
                    <div class="summary-row">
                        <span class="summary-label"><?php echo htmlspecialchars($pit['name']); ?></span>
                        <span class="summary-value">$<?php echo number_format($pit['price'], 2); ?></span>
                    </div>
                    <div id="summaryAddonsList">
                        <!-- Dynamic addons loaded here by JS -->
                    </div>
                    <div class="summary-divider"></div>
                    <div class="summary-row total-row">
                        <span class="summary-label" style="color: #ffffff; font-weight: 700;">Total</span>
                        <span class="summary-value" id="summaryTotal">$<?php echo number_format($pit['price'], 2); ?></span>
                    </div>
                </div>

                <div class="cancellation-policy" style="text-align: left; margin-top: 15px; font-size: 0.82rem; color: #888;">
                    *If you have a change of mind, users can cancel their reservation 48 hours before the reservation gets confirmed
                </div>
            </div>

            <!-- Base price input for JS calculations -->
            <input type="hidden" id="basePrice" value="<?php echo floatval($pit['price']); ?>">

            <div class="checkout-btn-container">
                <button type="submit" class="checkout-btn">Check Out</button>
            </div>
        </form>
    </div>
</div>

<!-- jQuery script to dynamically disable booked time slots for the selected date -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
    var pitBookings = <?php echo json_encode($pitBookings); ?>;
    
    $(document).ready(function() {
        function updateAvailableTimings() {
            var selectedDate = $('#date').val();
            if (!selectedDate) return;
            
            var bookedTimes = [];
            $.each(pitBookings, function(i, b) {
                if (b.date === selectedDate) {
                    bookedTimes.push(b.time);
                }
            });
            
            $('#timing option').each(function() {
                var optVal = $(this).val();
                if (!optVal) return;
                
                var origText = $(this).data('orig-text');
                if (!origText) {
                    origText = $(this).text().replace(' (Already Booked - Unavailable)', '');
                    $(this).data('orig-text', origText);
                }
                
                if (bookedTimes.indexOf(optVal) !== -1) {
                    $(this).prop('disabled', true).text(origText + ' (Already Booked - Unavailable)');
                } else {
                    $(this).prop('disabled', false).text(origText);
                }
            });
        }

        $('#date').on('change input', function() {
            updateAvailableTimings();
        });
        
        updateAvailableTimings();
    });
</script>

<?php
include_once 'footer.php';
?>
