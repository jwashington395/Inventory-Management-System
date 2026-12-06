<?php
require_once "auth.php";

$warehouses = db_rows(
    $con,
    "SELECT w.warehouse_id, w.name, w.phone, w.address, w.city, w.state,
            COUNT(i.product_id) AS products_stocked,
            COALESCE(SUM(i.quantity_on_hand), 0) AS total_units,
            COALESCE(SUM(i.quantity_on_hand <= i.reorder_level), 0) AS low_items
     FROM warehouse w
     LEFT JOIN inventory i ON i.warehouse_id = w.warehouse_id
     GROUP BY w.warehouse_id, w.name, w.phone, w.address, w.city, w.state
     ORDER BY w.name"
);

$page_title = "Warehouses";
require "header.php";
?>
<h1>Warehouses</h1>
<div class="table-wrap">
<table class="data">
    <tr>
        <th>Name</th><th>Address</th><th>Phone</th>
        <th>Products stocked</th><th>Total units</th><th>Low-stock items</th><th></th>
    </tr>
    <?php foreach ($warehouses as $w): ?>
    <tr>
        <td><?php echo e($w['name']); ?></td>
        <td><?php echo e($w['address'] . ", " . $w['city'] . ", " . $w['state']); ?></td>
        <td><?php echo e($w['phone']); ?></td>
        <td><?php echo (int)$w['products_stocked']; ?></td>
        <td><?php echo number_format((int)$w['total_units']); ?></td>
        <td><?php echo (int)$w['low_items'] > 0 ? '<span class="badge low">' . (int)$w['low_items'] . '</span>' : '0'; ?></td>
        <td><a href="inventory.php?warehouse_id=<?php echo (int)$w['warehouse_id']; ?>">View inventory</a></td>
    </tr>
    <?php endforeach; ?>
</table>
</div>
<?php require "footer.php"; ?>
