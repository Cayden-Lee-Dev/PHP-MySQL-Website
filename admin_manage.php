<?php
/* ==========================================================================
   EGL204 / EGL205 Web Development Project
   Admin Master List & Pit Maintenance Page (admin_manage.php)
   ========================================================================== */

require_once 'db.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// 1. Security Check: Redirect if not logged in or NOT admin role
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

$message = "";
$error = "";

// 2. Action Handler 1: Cancel/Delete Reservation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_reservation') {
    $res_id = intval($_POST['res_id']);
    try {
        $stmt = $pdo->prepare("DELETE FROM `reservations` WHERE `id` = :id");
        $stmt->execute(['id' => $res_id]);
        $message = "Reservation ID #$res_id cancelled successfully.";
    } catch (PDOException $e) {
        $error = "Error cancelling reservation: " . $e->getMessage();
    }
}

// 3. Action Handler 2: Delete BBQ Pit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_pit') {
    $pit_id = intval($_POST['pit_id']);
    try {
        $stmt = $pdo->prepare("DELETE FROM `bbq_pits` WHERE `id` = :id");
        $stmt->execute(['id' => $pit_id]);
        $message = "BBQ Pit ID #$pit_id deleted successfully.";
    } catch (PDOException $e) {
        $error = "Error deleting BBQ Pit: " . $e->getMessage();
    }
}

// 4. Action Handler 3: Insert New BBQ Pit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'insert_pit') {
    $pit_name = trim($_POST['name']);
    $pit_location = trim($_POST['location']);
    $pit_area = $_POST['area'];
    $pit_price = floatval($_POST['price']);
    $pit_image = $_POST['image'];
    $pit_description = trim($_POST['description']);

    if (empty($pit_name) || empty($pit_location) || empty($pit_price)) {
        $error = "Failed to insert: Pit Name, Location, and Price are required fields.";
    } else {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO `bbq_pits` (`name`, `location`, `area`, `price`, `image`, `description`)
                VALUES (:name, :location, :area, :price, :image, :description)
            ");
            $stmt->execute([
                'name' => $pit_name,
                'location' => $pit_location,
                'area' => $pit_area,
                'price' => $pit_price,
                'image' => $pit_image,
                'description' => !empty($pit_description) ? $pit_description : 'No description.'
            ]);
            $message = "BBQ Pit '$pit_name' added successfully.";
        } catch (PDOException $e) {
            $error = "Error adding BBQ pit: " . $e->getMessage();
        }
    }
}

// 5. Query Data: Fetch Pits and Active Reservations
try {
    $pits = $pdo->query("SELECT * FROM `bbq_pits` ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);

    // Fetch active/upcoming reservations for each pit to determine status
    $activeResStmt = $pdo->query("
        SELECT r.*, u.username as booked_by
        FROM `reservations` r
        JOIN `users` u ON r.user_id = u.id
        WHERE r.date >= CURDATE()
        ORDER BY r.date ASC, r.time ASC
    ");
    $activeReservations = $activeResStmt->fetchAll(PDO::FETCH_ASSOC);

    $pitReservations = [];
    foreach ($activeReservations as $res) {
        $pitReservations[$res['pit_id']][] = $res;
    }
} catch (PDOException $e) {
    $pits = [];
    $pitReservations = [];
}

// 6. Query Data: Fetch All System Reservations
try {
    $reservations = $pdo->query("
        SELECT r.*, p.name as pit_name, p.location as pit_location, p.area as pit_area, u.username as booked_by
        FROM `reservations` r
        JOIN `bbq_pits` p ON r.pit_id = p.id
        JOIN `users` u ON r.user_id = u.id
        ORDER BY r.date DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $reservations = [];
}

// 7. Scan Images folder for image selector dropdown
$image_folder = __DIR__ . '/Images';
$image_files = [];
if (is_dir($image_folder)) {
    $files = scandir($image_folder);
    foreach ($files as $file) {
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'])) {
            $image_files[] = $file;
        }
    }
}
sort($image_files);

include_once 'header.php';
?>

<div class="master-list-container">
    <div class="reservation-header" style="max-width: 1400px; width: 95%; margin: 0 auto 40px;">
        <h1 class="reservation-page-title" style="font-size: 3rem;">Master List</h1>
    </div>

    <!-- Alert Notifications -->
    <?php if (!empty($message)): ?>
        <div class="success-box" style="max-width: 1400px; width: 95%; margin: 0 auto 25px;">
            <p><?php echo htmlspecialchars($message); ?></p>
        </div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <div class="error-box" style="max-width: 1400px; width: 95%; margin: 0 auto 25px;">
            <p><?php echo htmlspecialchars($error); ?></p>
        </div>
    <?php endif; ?>

    <!-- 1. Reservations Maintenance List -->
    <div class="master-list-wrapper" style="max-width: 1400px; width: 95%; margin: 0 auto 50px;">
        <h2 style="font-size: 2.2rem; margin-bottom: 25px;">All Bookings Maintenance</h2>
        <?php if (!empty($reservations)): ?>
            <?php foreach ($reservations as $res): ?>
                <div class="master-row-card">
                    <div class="master-card-left">
                        <h3 class="booking-pit-name" style="margin-bottom: 5px;">
                            <?php echo htmlspecialchars($res['pit_name']); ?> 
                            <span class="booked-by-span">(Booked by: <?php echo htmlspecialchars($res['booked_by']); ?>)</span>
                        </h3>
                        <div class="master-details-row">
                            <span>Date of the event: <strong><?php echo htmlspecialchars($res['date']); ?></strong></span>
                            <span class="detail-divider">|</span>
                            <span>Time of the event: <strong><?php echo htmlspecialchars($res['time']); ?></strong></span>
                            <span class="detail-divider">|</span>
                            <span>Area of the event: <strong><?php echo htmlspecialchars($res['pit_location']); ?> (<?php echo htmlspecialchars($res['pit_area']); ?>)</strong></span>
                        </div>
                        <div class="master-addons-row" style="margin-top: 10px;">
                            <span class="addons-label" style="font-weight: 700; color: #888;">Any add-ons for the event:</span>
                            <span class="addons-value"><?php echo htmlspecialchars($res['addons']); ?></span>
                        </div>
                    </div>
                    
                    <div class="master-card-right">
                        <div class="master-price-box">
                            <span class="price-label" style="font-size: 0.85rem; color: #888; font-weight: 700; text-transform: uppercase;">Price of event</span>
                            <span class="price-value" style="font-size: 1.4rem; font-weight: 800; color: #B35924;">$<?php echo number_format($res['total_price'], 2); ?></span>
                        </div>
                        
                        <form action="admin_manage.php" method="POST" onsubmit="return confirm('Are you sure you want to cancel this reservation?');" style="margin: 0;">
                            <input type="hidden" name="action" value="delete_reservation">
                            <input type="hidden" name="res_id" value="<?php echo $res['id']; ?>">
                            <button type="submit" class="cancel-booking-btn">Cancel</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="no-bookings-placeholder" style="margin-bottom: 50px;">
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

    <!-- 2. BBQ Pits Maintenance Table Section -->
    <div class="admin-tables-section" style="max-width: 1400px; width: 95%; margin: 40px auto 50px; border-top: 2px solid #222; padding-top: 40px;">
        <div class="section-header-row" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; flex-wrap: wrap; gap: 15px; max-width: 1200px; margin-left: auto; margin-right: auto; width: 100%;">
            <h2 style="font-size: 2.2rem; margin: 0;">All BBQ Pits Maintenance</h2>
            <button id="openInsertModal" style="width: auto; padding: 12px 25px; border-radius: 50px; background-color: #B35924; color: #fff; border: none; font-size: 1.05rem; font-weight: 700; cursor: pointer; transition: all 0.3s ease;">Insert New BBQ Pit</button>
        </div>
        
        <!-- Insert BBQ Pit Modal Pop-up -->
        <div id="insertModal" class="modal-backdrop" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.85); backdrop-filter: blur(5px); z-index: 1000; align-items: center; justify-content: center;">
            <div class="admin-form-card no-scrollbar" style="max-width: 680px; width: 90%; position: relative; max-height: 90vh; overflow-y: auto; background-color: #000; border: 3px solid #fff; border-radius: 24px; padding: 24px 28px; -ms-overflow-style: none; scrollbar-width: none;">
                <button id="closeInsertModal" style="position: absolute; top: 18px; right: 20px; background: none; border: none; color: #fff; cursor: pointer; padding: 5px;" aria-label="Close modal">
                    <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="18" y1="6" x2="6" y2="18" />
                        <line x1="6" y1="6" x2="18" y2="18" />
                    </svg>
                </button>
                
                <h3 style="font-size: 1.4rem; color: #B35924; margin-bottom: 18px; border-bottom: 2px solid #222; padding-bottom: 10px; padding-right: 35px;">Insert New BBQ Pit</h3>
                <form action="admin_manage.php" method="POST" class="profile-form">
                    <input type="hidden" name="action" value="insert_pit">

                    <div class="form-row-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                        <div class="form-group" style="display: flex; flex-direction: column; gap: 6px;">
                            <label for="pit_name_input" style="font-weight: 600; color: #fff;">Pit Name</label>
                            <input type="text" name="name" id="pit_name_input" required placeholder="e.g. Pasir Ris Park Pit 5" style="border: 2px solid #fff; border-radius: 16px; padding: 10px 16px; background:#000; color:#fff;">
                        </div>
                        <div class="form-group" style="display: flex; flex-direction: column; gap: 6px;">
                            <label for="location" style="font-weight: 600; color: #fff;">Specific Location</label>
                            <input type="text" name="location" id="location" required placeholder="e.g. Near Boardwalk" style="border: 2px solid #fff; border-radius: 16px; padding: 10px 16px; background:#000; color:#fff;">
                        </div>
                    </div>

                    <div class="form-row-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                        <div class="form-group" style="display: flex; flex-direction: column; gap: 6px;">
                            <label for="area" style="font-weight: 600; color: #fff;">Region Area</label>
                            <select name="area" id="area" required style="border: 2px solid #fff; border-radius: 16px; padding: 10px 16px; background:#000; color:#fff;">
                                <option value="North">North</option>
                                <option value="South">South</option>
                                <option value="East">East</option>
                                <option value="West">West</option>
                            </select>
                        </div>
                        <div class="form-group" style="display: flex; flex-direction: column; gap: 6px;">
                            <label for="pit_price_input" style="font-weight: 600; color: #fff;">Base Price ($)</label>
                            <input type="number" name="price" id="pit_price_input" required step="0.01" min="0" placeholder="20.00" style="border: 2px solid #fff; border-radius: 16px; padding: 10px 16px; background:#000; color:#fff;">
                        </div>
                    </div>

                    <div class="form-group" style="margin-bottom: 15px; display: flex; flex-direction: column; gap: 6px;">
                        <label for="image" style="font-weight: 600; color: #fff;">Choose Image File Name</label>
                        <select name="image" id="image" required style="border: 2px solid #fff; border-radius: 16px; padding: 10px 16px; background:#000; color:#fff;">
                            <?php if (!empty($image_files)): ?>
                                <?php foreach ($image_files as $img_file): ?>
                                    <option value="<?php echo htmlspecialchars($img_file); ?>"><?php echo htmlspecialchars($img_file); ?></option>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <option value="">No images found in Images/ folder</option>
                            <?php endif; ?>
                        </select>
                    </div>

                    <div class="form-group" style="margin-bottom: 20px; display: flex; flex-direction: column; gap: 6px;">
                        <label for="description" style="font-weight: 600; color: #fff;">Description</label>
                        <textarea name="description" id="description" rows="2" placeholder="Brief description of the pit" style="border: 2px solid #fff; border-radius: 16px; padding: 10px 16px; background:#000; color:#fff; font-family:inherit;"></textarea>
                    </div>

                    <button type="submit" class="admin-action-btn" style="background-color: #B35924; color: #ffffff; border: none; border-radius: 50px; padding: 12px 20px; font-size: 1.15rem; font-weight: 700; cursor: pointer; transition: all 0.3s ease; width: 100%;">Insert BBQ Pit</button>
                </form>
            </div>
        </div>

        <!-- BBQ Pits Table -->
        <div class="table-container" style="max-width: 1200px; margin: 0 auto; width: 100%;">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Location</th>
                        <th>Area</th>
                        <th>Price</th>
                        <th>Availability Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($pits)): ?>
                        <?php foreach ($pits as $p): 
                            $resList = isset($pitReservations[$p['id']]) ? $pitReservations[$p['id']] : [];
                            $isBooked = !empty($resList);
                        ?>
                            <tr>
                                <td><?php echo $p['id']; ?></td>
                                <td><strong><?php echo htmlspecialchars($p['name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($p['location']); ?></td>
                                <td><?php echo htmlspecialchars($p['area']); ?></td>
                                <td class="table-price" style="color: #B35924; font-weight: 700;">$<?php echo number_format($p['price'], 2); ?></td>
                                <td>
                                    <?php if ($isBooked): ?>
                                        <span style="display: inline-flex; align-items: center; gap: 6px; background: rgba(231, 76, 60, 0.15); color: #ff6b6b; border: 1px solid rgba(231, 76, 60, 0.4); padding: 4px 12px; border-radius: 50px; font-size: 0.8rem; font-weight: 700;">
                                            <span style="width: 7px; height: 7px; background-color: #ff6b6b; border-radius: 50%; display: inline-block;"></span>
                                            Booked (<?php echo count($resList); ?> Active)
                                        </span>
                                        <div style="margin-top: 8px; display: flex; flex-direction: column; gap: 6px; min-width: 220px;">
                                            <?php foreach ($resList as $r): ?>
                                                <div style="background: #111111; border: 1px solid #282828; border-radius: 10px; padding: 8px 12px; font-size: 0.82rem;">
                                                    <div style="display: flex; align-items: center; gap: 6px; color: #ffffff; font-weight: 600; margin-bottom: 4px; flex-wrap: wrap;">
                                                        <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="#B35924" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink: 0;">
                                                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
                                                            <line x1="16" y1="2" x2="16" y2="6"/>
                                                            <line x1="8" y1="2" x2="8" y2="6"/>
                                                            <line x1="3" y1="10" x2="21" y2="10"/>
                                                        </svg>
                                                        <span><?php echo htmlspecialchars($r['date']); ?></span>
                                                        <span style="color: #555;">•</span>
                                                        <span style="color: #B35924; font-size: 0.78rem; font-weight: 700;"><?php echo htmlspecialchars($r['time']); ?></span>
                                                    </div>
                                                    <div style="display: flex; align-items: center; gap: 6px; color: #aaaaaa; font-size: 0.78rem;">
                                                        <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="#888888" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink: 0;">
                                                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                                                            <circle cx="12" cy="7" r="4"/>
                                                        </svg>
                                                        <span>Booked by <strong style="color: #ffffff; font-weight: 700;"><?php echo htmlspecialchars($r['booked_by']); ?></strong></span>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php else: ?>
                                        <span style="display: inline-flex; align-items: center; gap: 6px; background: rgba(46, 204, 113, 0.15); color: #2ecc71; border: 1px solid rgba(46, 204, 113, 0.4); padding: 4px 12px; border-radius: 50px; font-size: 0.8rem; font-weight: 700;">
                                            <span style="width: 7px; height: 7px; background-color: #2ecc71; border-radius: 50%; display: inline-block;"></span>
                                            Available
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <form action="admin_manage.php" method="POST" onsubmit="return confirm('Are you sure you want to delete this BBQ pit?');" style="margin:0;">
                                        <input type="hidden" name="action" value="delete_pit">
                                        <input type="hidden" name="pit_id" value="<?php echo $p['id']; ?>">
                                        <button type="submit" class="table-action-btn delete-btn" style="background-color: #B35924; color: #fff; border: none; padding: 8px 16px; border-radius: 8px; cursor: pointer; font-weight:700; transition: background 0.3s ease;">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="table-empty" style="text-align: center; padding: 25px; color: #888;">No BBQ Pits in the system.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Control Script -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
    $(document).ready(function() {
        // Open Modal
        $('#openInsertModal').on('click', function() {
            $('#insertModal').css('display', 'flex');
            $('body').css('overflow', 'hidden');
        });

        // Close Modal
        $('#closeInsertModal').on('click', function() {
            $('#insertModal').css('display', 'none');
            $('body').css('overflow', 'auto');
        });

        // Close Modal by clicking backdrop
        $('#insertModal').on('click', function(e) {
            if (e.target === this) {
                $('#insertModal').css('display', 'none');
                $('body').css('overflow', 'auto');
            }
        });
    });
</script>

<?php
include_once 'footer.php';
?>
