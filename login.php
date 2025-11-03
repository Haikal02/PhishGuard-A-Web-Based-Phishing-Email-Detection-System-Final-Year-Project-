<?php
session_start();
require 'includes/db.php';
require 'includes/functions.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    // Check user credentials
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        // Generate new OTP
        $otp = generateOTP();
        $otp_expires_at = date('Y-m-d H:i:s', strtotime('+5 minutes'));

        // Update OTP in database
        $stmt = $pdo->prepare("UPDATE users SET otp = ?, otp_expires_at = ? WHERE email = ?");
        $stmt->execute([$otp, $otp_expires_at, $email]);

        // Send OTP to email
        sendOTPEmail($email, $otp);

        $_SESSION['email'] = $email;
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];

        header("Location: verify_otp.php");
        exit;
    } else {
        $error = "Invalid email or password.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login ‑ PhishGuard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: #f8f9fa;
            font-family: 'Segoe UI', sans-serif;
        }
        .login-box {
            max-width: 450px;
            margin: 80px auto;
            padding: 30px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
        }
        .login-logo {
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
        <div class="login-box">
            <div class="login-logo">🔐 PhishGuard Login</div>

            <?php if (isset($_GET['logged_out']) && $_GET['logged_out'] === 'true'): ?>
                <div class="alert alert-success">✅ You have successfully logged out.</div>
            <?php endif; ?>

            <?php if (isset($_GET['timeout']) && $_GET['timeout'] === 'true'): ?>
                <div class="alert alert-warning">⚠️ You were logged out due to inactivity.</div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="mb-3">
                    <label for="email" class="form-label">📧 Email Address</label>
                    <input type="email" name="email" class="form-control" id="email" placeholder="you@example.com" required>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">🔑 Password</label>
                    <input type="password" name="password" class="form-control" id="password" placeholder="Your secure password" required>
                </div>

                <button type="submit" class="btn btn-primary">Login</button>
            </form>

            <hr>
            <div class="text-center">
                Don't have an account? <a href="register.php">Register here</a>
            </div>
        </div>
    </div>

</body>
</html>

