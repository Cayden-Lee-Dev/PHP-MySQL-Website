<?php
require_once 'db.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$errors = [];
$success = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $contact = trim($_POST['contact']);
    $dob = $_POST['dob'];
    $address = isset($_POST['address']) ? trim($_POST['address']) : '';
    $postal = isset($_POST['postal']) ? trim($_POST['postal']) : '';

    // Server-side validation
    if (empty($username) || empty($email) || empty($password) || empty($confirm_password) || empty($contact) || empty($dob)) {
        $errors[] = "All required fields must be filled.";
    }

    if (strlen($username) < 3 || strlen($username) > 21) {
        $errors[] = "Username must be between 3 and 21 characters.";
    }

    if (!preg_match('/^\d{8}$/', $contact)) {
        $errors[] = "Contact number must be exactly 8 digits.";
    }

    // Password check: 8-32 characters, 1 number, 1 special character
    if (strlen($password) < 8 || strlen($password) > 32) {
        $errors[] = "Password must be between 8 and 32 characters.";
    } elseif (!preg_match('/[0-9]/', $password) || !preg_match('/[^A-Za-z0-9]/', $password)) {
        $errors[] = "Password must contain at least one number and one special character.";
    }

    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match.";
    }

    // Age validation (must be 18 years or older)
    $dobDate = new DateTime($dob);
    $today = new DateTime();
    $age = $today->diff($dobDate)->y;
    if ($age < 18) {
        $errors[] = "You must be at least 18 years old to register.";
    }

    // Postal code check: only digits if address is provided
    if (!empty($address) && !empty($postal) && !preg_match('/^\d+$/', $postal)) {
        $errors[] = "Postal code must contain only digits if an address is provided.";
    }

    // Check uniqueness in database
    if (empty($errors)) {
        try {
            // Check username
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM `users` WHERE `username` = :username");
            $stmt->execute(['username' => $username]);
            if ($stmt->fetchColumn() > 0) {
                $errors[] = "Username is already taken.";
            }

            // Check email
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM `users` WHERE `email` = :email");
            $stmt->execute(['email' => $email]);
            if ($stmt->fetchColumn() > 0) {
                $errors[] = "Email is already registered.";
            }

            // Insert if no errors
            if (empty($errors)) {
                $insertStmt = $pdo->prepare("
                    INSERT INTO `users` (`username`, `email`, `password`, `contact`, `dob`, `address`, `postal`) 
                    VALUES (:username, :email, :password, :contact, :dob, :address, :postal)
                ");
                $insertStmt->execute([
                    'username' => $username,
                    'email' => $email,
                    'password' => $password,
                    'contact' => $contact,
                    'dob' => $dob,
                    'address' => !empty($address) ? $address : null,
                    'postal' => !empty($postal) ? $postal : null
                ]);

                $_SESSION['reg_success'] = "Account created successfully! Please sign in.";
                header("Location: login.php");
                exit();
            }
        } catch (PDOException $e) {
            $errors[] = "Database error: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BBQ GRILLZ - Create Account</title>
    <!-- Google Fonts Inter -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="./CSS/style.css">
</head>
<body class="auth-body">
    <div class="auth-wrapper">
        <div class="auth-card">
            <a href="login.php" class="back-link">
                <span class="back-arrow">&#9664;</span> Back To Sign In
            </a>
            
            <div class="auth-logo">
                <img src="./Images/Logo.png" alt="BBQ GRILLZ Logo">
                <h2>BBQ GRILLZ</h2>
            </div>
            
            <h3 class="auth-subtitle">Create your new account</h3>

            <!-- Server-side errors display -->
            <?php if (!empty($errors)): ?>
                <div class="error-box">
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <!-- Client-side errors container -->
            <div class="error-box" id="clientErrors" style="display:none;">
                <ul id="errorList"></ul>
            </div>

            <form action="register.php" method="POST" class="auth-form" id="registerForm">
                <div class="form-row-grid">
                    <div class="form-group">
                        <label for="username">Username *</label>
                        <input type="text" name="username" id="username" required 
                               placeholder="Min 3, max 21 characters"
                               value="<?php echo isset($username) ? htmlspecialchars($username) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label for="contact">Contact Number *</label>
                        <input type="text" name="contact" id="contact" required 
                               placeholder="8-digit mobile number"
                               value="<?php echo isset($contact) ? htmlspecialchars($contact) : ''; ?>">
                    </div>
                </div>

                <div class="form-row-grid">
                    <div class="form-group">
                        <label for="postal">Postal Code</label>
                        <input type="text" name="postal" id="postal" 
                               placeholder="Digits only"
                               value="<?php echo isset($postal) ? htmlspecialchars($postal) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label for="dob">Date Of Birth *</label>
                        <input type="date" name="dob" id="dob" required
                               value="<?php echo isset($dob) ? htmlspecialchars($dob) : ''; ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label for="address">Residential Address (Optional)</label>
                    <textarea name="address" id="address" rows="3" placeholder="Enter your address"><?php echo isset($address) ? htmlspecialchars($address) : ''; ?></textarea>
                </div>

                <div class="form-group">
                    <label for="email">Email Address *</label>
                    <input type="email" name="email" id="email" required 
                           placeholder="Enter your email"
                           value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>">
                </div>

                <div class="form-group">
                    <label for="password">Password *</label>
                    <input type="password" name="password" id="password" required 
                           placeholder="Min 8 characters, at least 1 number & 1 special character">
                </div>

                <div class="form-group">
                    <label for="confirm_password">Confirm Password *</label>
                    <input type="password" name="confirm_password" id="confirm_password" required 
                           placeholder="Re-type your password">
                </div>

                <button type="submit" class="auth-btn">Sign Up</button>
            </form>
        </div>
    </div>

    <!-- Load jQuery (Brief says ONLY jQuery is allowed) -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#registerForm').on('submit', function(e) {
                var errors = [];
                var username = $.trim($('#username').val());
                var contact = $.trim($('#contact').val());
                var postal = $.trim($('#postal').val());
                var address = $.trim($('#address').val());
                var email = $.trim($('#email').val());
                var password = $('#password').val();
                var confirmPassword = $('#confirm_password').val();
                var dob = $('#dob').val();

                // 1. Username length check
                if (username.length < 3 || username.length > 21) {
                    errors.push("Username must be between 3 and 21 characters.");
                }

                // 2. Mobile number digits check
                if (!/^\d{8}$/.test(contact)) {
                    errors.push("Contact number must be exactly 8 digits.");
                }

                // 3. Password constraints
                if (password.length < 8 || password.length > 32) {
                    errors.push("Password must be between 8 and 32 characters.");
                } else {
                    var hasNum = /[0-9]/.test(password);
                    var hasSpecial = /[^A-Za-z0-9]/.test(password);
                    if (!hasNum || !hasSpecial) {
                        errors.push("Password must contain at least one number and one special character.");
                    }
                }

                // 4. Password confirmation check
                if (password !== confirmPassword) {
                    errors.push("Passwords do not match.");
                }

                // 5. Date of Birth minimum age check
                if (dob) {
                    var dobDate = new Date(dob);
                    var today = new Date();
                    var age = today.getFullYear() - dobDate.getFullYear();
                    var m = today.getMonth() - dobDate.getMonth();
                    if (m < 0 || (m === 0 && today.getDate() < dobDate.getDate())) {
                        age--;
                    }
                    if (age < 18) {
                        errors.push("You must be at least 18 years old to register.");
                    }
                }

                // 6. Postal code digits-only check if address is furnished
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
</body>
</html>
