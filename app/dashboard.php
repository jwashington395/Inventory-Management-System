<?php
require_once "auth.php";

// Log out: destroy all session data and go back to the login page
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['log_out_btn'])) {
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit();
}

$cid = (int)$_SESSION['customer_id'];

// Store-wide numbers
$product_count   = db_value($con, "SELECT COUNT(*) FROM products");
$units_in_stock  = db_value($con, "SELECT COALESCE(SUM(quantity_on_hand), 0) FROM inventory");
$low_stock_count = db_value($con, "SELECT COUNT(*) FROM inventory WHERE quantity_on_hand <= reorder_level");
$warehouse_count = db_value($con, "SELECT COUNT(*) FROM warehouse");
$supplier_count  = db_value($con, "SELECT COUNT(*) FROM suppliers");

// This customer's numbers
$mine = db_rows(
    $con,
    "SELECT COUNT(DISTINCT o.order_id) AS order_count,
            COALESCE(SUM(oi.quantity * oi.unit_price), 0) AS total_spent
     FROM orders o
     LEFT JOIN order_items oi ON oi.order_id = o.order_id
     WHERE o.customer_id = ?",
    "i",
    [$cid]
)[0];

$recent_orders = db_rows(
    $con,
    "SELECT o.order_id, o.order_time,
            COALESCE(SUM(oi.quantity), 0) AS units,
            COALESCE(SUM(oi.quantity * oi.unit_price), 0) AS total
     FROM orders o
     LEFT JOIN order_items oi ON oi.order_id = o.order_id
     WHERE o.customer_id = ?
     GROUP BY o.order_id, o.order_time
     ORDER BY o.order_time DESC
     LIMIT 5",
    "i",
    [$cid]
);

$low_stock = db_rows(
    $con,
    "SELECT w.name AS warehouse, p.product_name, i.quantity_on_hand, i.reorder_level
     FROM inventory i
     JOIN warehouse w ON w.warehouse_id = i.warehouse_id
     JOIN products p  ON p.product_id   = i.product_id
     WHERE i.quantity_on_hand <= i.reorder_level
     ORDER BY (i.quantity_on_hand - i.reorder_level) ASC
     LIMIT 5"
);

$page_title = "Dashboard";
require "header.php";
?>
<h1>Welcome, <?php echo e($_SESSION['customer_name']); ?></h1>
<p class="muted">Signed in as <?php echo e($_SESSION['customer_email']); ?></p>

<div class="cards">
    <div class="card"><div class="num"><?php echo (int)$mine['order_count']; ?></div><div class="label">Your orders</div></div>
    <div class="card"><div class="num"><?php echo money($mine['total_spent']); ?></div><div class="label">Total spent</div></div>
    <div class="card"><div class="num"><?php echo (int)$product_count; ?></div><div class="label">Products</div></div>
    <div class="card"><div class="num"><?php echo number_format((int)$units_in_stock); ?></div><div class="label">Units in stock</div></div>
    <div class="card"><div class="num"><?php echo (int)$warehouse_count; ?></div><div class="label">Warehouses</div></div>
    <div class="card"><div class="num"><?php echo (int)$supplier_count; ?></div><div class="label">Suppliers</div></div>
    <div class="card <?php echo $low_stock_count > 0 ? 'warn' : ''; ?>"><div class="num"><?php echo (int)$low_stock_count; ?></div><div class="label">Low-stock items</div></div>
</div>

<p>
    <a class="btn" href="place_order.php">Place an order</a>
    <a class="btn secondary" href="products.php">Browse products</a>
</p>

<div class="two-col">
    <section>
        <h2>Your recent orders</h2>
        <?php if (count($recent_orders) === 0): ?>
            <p class="muted">You haven't placed any orders yet.</p>
        <?php else: ?>
        <div class="table-wrap">
        <table class="data">
            <tr><th>Order</th><th>Date</th><th>Units</th><th>Total</th></tr>
            <?php foreach ($recent_orders as $o): ?>
            <tr>
                <td><a href="orders.php?id=<?php echo (int)$o['order_id']; ?>">#<?php echo (int)$o['order_id']; ?></a></td>
                <td><?php echo e($o['order_time']); ?></td>
                <td><?php echo (int)$o['units']; ?></td>
                <td><?php echo money($o['total']); ?></td>
            </tr>
            <?php endforeach; ?>
        </table>
        </div>
        <?php endif; ?>
    </section>

    <section>
        <h2>Most urgent restocks</h2>
        <?php if (count($low_stock) === 0): ?>
            <p class="muted">Nothing is below its reorder level.</p>
        <?php else: ?>
        <div class="table-wrap">
        <table class="data">
            <tr><th>Product</th><th>Warehouse</th><th>On hand</th><th>Reorder at</th></tr>
            <?php foreach ($low_stock as $r): ?>
            <tr>
                <td><?php echo e($r['product_name']); ?></td>
                <td><?php echo e($r['warehouse']); ?></td>
                <td><?php echo (int)$r['quantity_on_hand']; ?></td>
                <td><?php echo (int)$r['reorder_level']; ?></td>
            </tr>
            <?php endforeach; ?>
        </table>
        </div>
        <p><a href="inventory.php?low=1">See all low-stock items &rarr;</a></p>
        <?php endif; ?>
    </section>
</div>
<?php require "footer.php"; ?>
