<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/functions.php';

if (isset($_SESSION['user_id'])) {
    try {
        logActivity($pdo, $_SESSION['user_id'], 'logout', 'User logged out', null, 'logout.php');
    } catch (Exception $e) {
    }
}

session_destroy();
header("Location: login.php");
exit();
?>