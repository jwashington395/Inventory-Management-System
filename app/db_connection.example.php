<?php
// Copy this file to db_connection.php and fill in your own MySQL details.
// db_connection.php is listed in .gitignore so credentials are never committed.
$host     = "localhost";
$username = "root";
$password = "YOUR_MYSQL_PASSWORD";
$database = "inventory_db";

// Make mysqli throw exceptions on errors so they can be caught with try/catch
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $con = mysqli_connect($host, $username, $password, $database);
} catch (mysqli_sql_exception $e) {
    http_response_code(500);
    die("Can not connect DB: " . $e->getMessage());
}

mysqli_select_db($con, $database);
$con->set_charset("utf8mb4");
?>
