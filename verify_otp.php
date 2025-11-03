<?php
session_start();
require 'includes/db.php';

if (!isset($_SESSION['email'])) {
    header("Location: login.php");
    exit;
}

$email = $_SESSION['email'];
$error = '';
$success = '';
$showWarningModal = false;

// Initialize attempts if not set
if (!isset($_SESSION['otp_attempts'])) {
    $_SESSION['otp_attempts'] = 0;
}

if (isset($_SESSION['resend'])) {
    $success = $_SESSION['resend'];
    unset($_SESSION['resend']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $otp_input = trim($_POST['otp']);

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user) {
        $db_otp = $user['otp'];
        $otp_expiry = strtotime($user['otp_expires_at']);

        if ($otp_input === $db_otp && time() < $otp_expiry) {
            $stmt = $pdo->prepare("UPDATE users SET is_verified = 1, otp = NULL, otp_expires_at = NULL WHERE email = ?");
            $stmt->execute([$email]);

            $_SESSION['verified'] = true;
            unset($_SESSION['otp_attempts']);
            header("Location: dashboard.php");
            exit;
        } else {
            $_SESSION['otp_attempts']++;

            $error = "Invalid or expired OTP.";

            // 👇 Set flag to show warning modal after 2 failed attempts
            if ($_SESSION['otp_attempts'] == 2) {
                $showWarningModal = true;
            }
        }
    } else {
        $error = "User not found.";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Verify OTP - PhishGuard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <script>
        let countdown = 300; // 5 minutes
        const timer = setInterval(() => {
            const minutes = Math.floor(countdown / 60);
            const seconds = countdown % 60;
            document.getElementById("otp-timer").innerText = `${minutes}:${seconds.toString().padStart(2, '0')}`;
            countdown--;
            if (countdown < 0) clearInterval(timer);
        }, 1000);
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</head>
<body class="bg-light d-flex align-items-center" style="height: 100vh;">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white text-center">
                        <h4>🔐 OTP Verification</h4>
                    </div>
                    <div class="card-body">
                        <?php if ($success): ?>
                            <div class="alert alert-success"><?= $success ?></div>
                        <?php endif; ?>
                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?= $error ?></div>
                        <?php endif; ?>

                        <p class="text-muted">
                            An OTP has been sent to <strong><?= htmlspecialchars($email) ?></strong>.
                            <br>Time remaining: <span id="otp-timer" class="fw-bold text-danger">5:00</span>
                        </p>

                        <form method="POST" class="mt-3">
                            <div class="mb-3">
                                <label for="otp" class="form-label">Enter OTP:</label>
                                <input type="text" class="form-control" name="otp" id="otp" required <?= $_SESSION['otp_attempts'] >= 3 ? 'disabled' : '' ?>>
                            </div>
                            <button type="submit" class="btn btn-success w-100" <?= $_SESSION['otp_attempts'] >= 3 ? 'disabled' : '' ?>>✅ Verify</button>
                        </form>

                        <?php if ($_SESSION['otp_attempts'] >= 3): ?>
                            <div class="alert alert-warning mt-3">🚫 You’ve reached the maximum attempts. Please <a href="resend_otp.php">resend OTP</a>.</div>
                        <?php endif; ?>

                        <div class="mt-3 text-center">
                            <a href="resend_otp.php" class="btn btn-sm btn-outline-secondary">🔁 Resend OTP</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

        <!-- Warning Modal -->
        <div class="modal fade" id="warningModal" tabindex="-1" aria-labelledby="warningModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content border-warning">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title" id="warningModalLabel">⚠️ Warning</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                You have entered the wrong OTP twice. One more failed attempt will disable the input. Please check your email carefully.
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-warning" data-bs-dismiss="modal">Okay</button>
            </div>
            </div>
        </div>
        </div>
</body>    
    <?php if ($showWarningModal): ?>
<script>
    const warningModal = new bootstrap.Modal(document.getElementById('warningModal'));
    warningModal.show();
</script>
<?php endif; ?>
</html>
