<?php
// Homepage: redirects the user to the appropriate page
session_start();

if (!isset($_SESSION['customer_id'])) {
    header("Location: login.php");
    exit();
} else {
    header("Location: dashboard.php");
    exit();
}
?>
