<?php
// Page header + navigation. Set $page_title before including this file.
$page_title = $page_title ?? "Inventory System";
$current_page = basename($_SERVER['PHP_SELF']);
$nav_links = [
    "dashboard.php"   => "Dashboard",
    "products.php"    => "Products",
    "place_order.php" => "Place Order",
    "orders.php"      => "My Orders",
    "inventory.php"   => "Inventory",
    "warehouses.php"  => "Warehouses",
    "suppliers.php"   => "Suppliers",
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo e($page_title); ?> | Inventory System</title>
    <link rel="stylesheet" href="custom_style.css">
</head>
<body>
<nav class="topnav">
    <span class="brand">Inventory System</span>
    <?php foreach ($nav_links as $file => $label): ?>
        <a href="<?php echo $file; ?>" class="<?php echo $current_page === $file ? 'active' : ''; ?>"><?php echo $label; ?></a>
    <?php endforeach; ?>
    <span class="spacer"></span>
    <span class="who"><?php echo e($_SESSION['customer_name']); ?></span>
    <form method="POST" action="dashboard.php" class="logout-form">
        <input type="submit" name="log_out_btn" value="Log Out">
    </form>
</nav>
<main class="container">
