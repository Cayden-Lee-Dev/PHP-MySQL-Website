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

// Check for registration success message
if (isset($_SESSION['reg_success'])) {
    $success = $_SESSION['reg_success'];
    unset($_SESSION['reg_success']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login_input = trim($_POST['login_input']);
    $password = $_POST['password'];

    if (empty($login_input) || empty($password)) {
        $errors[] = "Please fill in all fields.";
    } else {
        try {
            // Find user by username or email
            $stmt = $pdo->prepare("SELECT * FROM `users` WHERE `username` = :login OR `email` = :login");
            $stmt->execute(['login' => $login_input]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && $password === $user['password']) {
                // Set sessions
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_role'] = $user['role'];

                // Redirect to product page (bbqpit.php)
                header("Location: bbqpit.php");
                exit();
            } else {
                $errors[] = "Incorrect username/email or password.";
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
    <title>BBQ GRILLZ - Sign In</title>
    <!-- Google Fonts Inter -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="./CSS/style.css">
</head>
<body class="auth-body">
    <div class="auth-wrapper">
        <div class="auth-card font-standard">
            <div class="auth-logo">
                <img src="./Images/Logo.png" alt="BBQ GRILLZ Logo">
                <h2>Welcome to BBQ GRILLZ</h2>
            </div>
            
            <!-- Success notice -->
            <?php if (!empty($success)): ?>
                <div class="success-box">
                    <p><?php echo htmlspecialchars($success); ?></p>
                </div>
            <?php endif; ?>

            <!-- Error notice -->
            <?php if (!empty($errors)): ?>
                <div class="error-box">
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form action="login.php" method="POST" class="auth-form">
                <div class="form-group">
                    <label for="login_input">Email address or Username</label>
                    <input type="text" name="login_input" id="login_input" required 
                           placeholder="Enter username or email"
                           value="<?php echo isset($login_input) ? htmlspecialchars($login_input) : ''; ?>">
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" name="password" id="password" required 
                           placeholder="Enter password">
                </div>

                <button type="submit" class="auth-btn">Sign in</button>
            </form>
            
            <div class="auth-footer">
                <a href="register.php" class="auth-link">Create an Account</a>
            </div>
        </div>
    </div>
</body>
</html>
