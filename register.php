<?php
session_start();
require 'includes/db.php';
require 'includes/functions.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    // Check if user already exists
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->rowCount() > 0) {
        $error = "Email already registered!";
    } else {
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
        $otp = generateOTP();
        $otp_expires_at = date('Y-m-d H:i:s', strtotime('+5 minutes'));

        // Insert new user
        $stmt = $pdo->prepare("INSERT INTO users (email, username, password, otp, otp_expires_at) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$email, $username, $hashedPassword, $otp, $otp_expires_at]);

        // Send OTP email
        sendOTPEmail($email, $otp);

        $_SESSION['email'] = $email;
        header('Location: verify_otp.php');
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Register ‑ PhishGuard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: #f8f9fa;
            font-family: 'Segoe UI', sans-serif;
        }
        .register-box {
            max-width: 480px;
            margin: 80px auto;
            padding: 30px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
        }
        .register-logo {
            font-size: 28px;
            font-weight: 600;
            color: #0d6efd;
            text-align: center;
            margin-bottom: 20px;
        }
        .btn-primary {
            width: 100%;
        }
    </style>
</head>
<body>

    <div class="container">
        <div class="register-box">
            <div class="register-logo">🛡️ PhishGuard Register</div>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="mb-3">
                    <label for="email" class="form-label">📧 Email Address</label>
                    <input type="email" name="email" id="email" class="form-control" placeholder="you@example.com" required>
                </div>

                <div class="mb-3">
                    <label for="username" class="form-label">👤 Username</label>
                    <input type="text" name="username" id="username" class="form-control" placeholder="Your name" required>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">🔑 Password</label>
                    <input type="password" name="password" id="password" class="form-control" placeholder="Choose a strong password" required>
                </div>

                <button type="submit" class="btn btn-primary">Register</button>
            </form>

            <hr>
            <div class="text-center">
                Already have an account? <a href="login.php">Login here</a>
            </div>
        </div>
    </div>

</body>
</html>

