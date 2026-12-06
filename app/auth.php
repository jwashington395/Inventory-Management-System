<?php
// Include at the top of every page that requires a logged-in customer
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/db_connection.php";
require_once __DIR__ . "/functions.php";

// If the user is not logged in, this page should not be accessible
if (!isset($_SESSION['customer_id'])) {
    header("Location: login.php");
    exit();
}
?>
