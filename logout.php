<?php
session_start();

// Unset all session variables
$_SESSION = [];

// Destroy the session completely
session_destroy();

// Redirect with logout success flag
header("Location: login.php?logged_out=true");
exit;
