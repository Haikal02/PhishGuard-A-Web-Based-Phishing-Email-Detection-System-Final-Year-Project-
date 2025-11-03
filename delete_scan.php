<?php
session_start();
require 'includes/db.php';

if (!isset($_SESSION['user_id']) || !isset($_POST['scan_id'])) {
    header("Location: dashboard.php");
    exit;
}

$scan_id = intval($_POST['scan_id']);
$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("DELETE FROM scans WHERE id = ? AND user_id = ?");
$stmt->execute([$scan_id, $user_id]);

header("Location: dashboard.php?deleted=true");
exit;
