<?php
require_once 'db.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Security Check: Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['reg_success'] = "Please log in to view your profile.";
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$errors = [];
$success = "";

// Fetch current user details
try {
    $stmt = $pdo->prepare("SELECT * FROM `users` WHERE `id` = :id");
    $stmt->execute(['id' => $user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        header("Location: logout.php");
        exit();
    }
} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $contact = trim($_POST['contact']);
    $address = isset($_POST['address']) ? trim($_POST['address']) : '';
    $postal = isset($_POST['postal']) ? trim($_POST['postal']) : '';

    // Validation
    if (empty($email) || empty($contact)) {
        $errors[] = "Email address and contact number are required.";
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }

    if (!preg_match('/^\d{8}$/', $contact)) {
        $errors[] = "Contact number must be exactly 8 digits.";
    }

    if (!empty($address) && !empty($postal) && !preg_match('/^\d+$/', $postal)) {
        $errors[] = "Postal code must contain only digits if an address is provided.";
    }

    // Check unique email (except for current user)
    if (empty($errors)) {
        try {
            $emailStmt = $pdo->prepare("SELECT COUNT(*) FROM `users` WHERE `email` = :email AND `id` != :id");
            $emailStmt->execute(['email' => $email, 'id' => $user_id]);
            
            if ($emailStmt->fetchColumn() > 0) {
                $errors[] = "This email is already in use by another account.";
            }

            if (empty($errors)) {
                // Update profile
                $updateStmt = $pdo->prepare("
                    UPDATE `users` 
                    SET `email` = :email, `contact` = :contact, `address` = :address, `postal` = :postal 
                    WHERE `id` = :id
                ");
                $updateStmt->execute([
                    'email' => $email,
                    'contact' => $contact,
                    'address' => !empty($address) ? $address : null,
                    'postal' => !empty($postal) ? $postal : null,
                    'id' => $user_id
                ]);

                // Update session email
                $_SESSION['user_email'] = $email;
                $success = "Profile details updated successfully!";
                
                // Refresh local user data
                $user['email'] = $email;
                $user['contact'] = $contact;
                $user['address'] = $address;
                $user['postal'] = $postal;
            }
        } catch (PDOException $e) {
            $errors[] = "Database error: " . $e->getMessage();
        }
    }
}

include_once 'header.php';
?>

<div class="profile-page-container">
    <!-- Header placed outside the card, left-aligned -->
    <h1 class="profile-page-title">Your Profile</h1>

    <div class="profile-card">
        <!-- Feedback Messages -->
        <?php if (!empty($success)): ?>
            <div class="success-box" style="margin-bottom: 25px;">
                <p><?php echo htmlspecialchars($success); ?></p>
            </div>
        <?php endif; ?>
        <?php if (!empty($errors)): ?>
            <div class="error-box" style="margin-bottom: 25px;">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <!-- Client-side Validation Error Box -->
        <div class="error-box" id="clientErrors" style="display:none; margin-bottom: 25px;">
            <ul id="errorList"></ul>
        </div>

        <form action="account.php" method="POST" id="profileForm" class="profile-form">
            <!-- Non-editable Name (Username) in input format -->
            <div class="form-group">
                <label for="username_display">Name</label>
                <input type="text" id="username_display" readonly disabled 
                       class="readonly-input" 
                       value="<?php echo htmlspecialchars($user['username']); ?>">
            </div>

            <!-- Editable Email Address -->
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" name="email" id="email" required
                       placeholder="Enter your email address"
                       value="<?php echo htmlspecialchars($user['email']); ?>">
            </div>

            <!-- Editable Contact Number -->
            <div class="form-group">
                <label for="contact">Contact Number</label>
                <input type="text" name="contact" id="contact" required
                       placeholder="Enter 8-digit mobile number"
                       value="<?php echo htmlspecialchars($user['contact']); ?>">
            </div>

            <!-- Editable Residential Address -->
            <div class="form-group">
                <label for="address">Residential Address</label>
                <textarea name="address" id="address" rows="1" 
                          placeholder="Enter residential address"><?php echo htmlspecialchars($user['address']); ?></textarea>
            </div>

            <!-- Editable Postal Code -->
            <div class="form-group">
                <label for="postal">Postal Code</label>
                <input type="text" name="postal" id="postal"
                       placeholder="Enter postal code"
                       value="<?php echo htmlspecialchars($user['postal']); ?>">
            </div>

            <!-- Centered Save Changes Button Container -->
            <div class="profile-btn-container">
                <button type="submit" class="profile-save-btn">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<!-- Load jQuery (Brief says ONLY jQuery is allowed) -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
    $(document).ready(function() {
        $('#profileForm').on('submit', function(e) {
            var errors = [];
            var email = $.trim($('#email').val());
            var contact = $.trim($('#contact').val());
            var address = $.trim($('#address').val());
            var postal = $.trim($('#postal').val());

            // 1. Email validation
            var emailReg = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailReg.test(email)) {
                errors.push("Please enter a valid email address.");
            }

            // 2. Contact validation (exactly 8 digits)
            if (!/^\d{8}$/.test(contact)) {
                errors.push("Contact number must be exactly 8 digits.");
            }

            // 3. Postal code validation (digits only if address is furnished)
            if (address && postal) {
                if (!/^\d+$/.test(postal)) {
                    errors.push("Postal code must contain only digits if an address is provided.");
                }
            }

            if (errors.length > 0) {
                e.preventDefault();
                $('#errorList').empty();
                $.each(errors, function(index, value) {
                    $('#errorList').append('<li>' + value + '</li>');
                });
                $('#clientErrors').fadeIn(300);
                $('html, body').animate({ scrollTop: 0 }, 'slow');
            }
        });
    });
</script>

<?php
include_once 'footer.php';
?>
