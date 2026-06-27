<?php
// index.php - Main entry router for MediCare

require_once __DIR__ . '/auth.php';

if (isLoggedIn()) {
    header("Location: dashboard.php");
} else {
    header("Location: login.php");
}
exit;
?>
