<?php
session_start();
require 'includes/db.php';
require 'includes/functions.php';

if (!isset($_SESSION['email'])) {
    header("Location: login.php");
    exit;
}

$email = $_SESSION['email'];

// Generate new OTP
$otp = generateOTP();
$otp_expires_at = date('Y-m-d H:i:s', strtotime('+5 minutes'));

// Update in DB
$stmt = $pdo->prepare("UPDATE users SET otp = ?, otp_expires_at = ? WHERE email = ?");
$stmt->execute([$otp, $otp_expires_at, $email]);

// Send email
sendOTPEmail($email, $otp);

$_SESSION['otp_attempts'] = 0;

$_SESSION['resend'] = "A new OTP has been sent to your email.";
header("Location: verify_otp.php");
exit;
