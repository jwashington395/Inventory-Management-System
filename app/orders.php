<?php
require_once "auth.php";

$cid = (int)$_SESSION['customer_id'];
$order_id = (isset($_GET['id']) && ctype_digit((string)$_GET['id'])) ? (int)$_GET['id'] : 0;

$order = null;
$items = [];
$orders = [];

if ($order_id > 0) {
    // Only show an order if it belongs to the logged-in customer
    $found = db_rows(
        $con,
        "SELECT order_id, order_time FROM orders WHERE order_id = ? AND customer_id = ?",
        "ii",
        [$order_id, $cid]
    );
    $order = $found[0] ?? null;

    if ($order) {
        $items = db_rows(
            $con,
            "SELECT p.product_name, p.category, oi.quantity, oi.unit_price,
                    oi.quantity * oi.unit_price AS line_total
             FROM order_items oi
             JOIN products p ON p.product_id = oi.product_id
             WHERE oi.order_id = ?
             ORDER BY p.product_name",
            "i",
            [$order_id]
        );
    }
} else {
    $orders = db_rows(
        $con,
        "SELECT o.order_id, o.order_time,
                COUNT(oi.product_id) AS product_lines,
                COALESCE(SUM(oi.quantity), 0) AS units,
                COALESCE(SUM(oi.quantity * oi.unit_price), 0) AS total
         FROM orders o
         LEFT JOIN order_items oi ON oi.order_id = o.order_id
         WHERE o.customer_id = ?
         GROUP BY o.order_id, o.order_time
         ORDER BY o.order_time DESC",
        "i",
        [$cid]
    );
}

$page_title = $order_id > 0 ? "Order #" . $order_id : "My Orders";
require "header.php";
?>
<?php if ($order_id > 0): ?>
    <?php if (!$order): ?>
        <h1>Order not found</h1>
        <p><a href="orders.php">&larr; Back to my orders</a></p>
    <?php else: ?>
        <h1>Order #<?php echo (int)$order['order_id']; ?></h1>
        <?php if (isset($_GET['placed'])): ?>
            <div class="alert success">Thank you! Your order was placed.</div>
        <?php endif; ?>
        <p class="muted">Placed <?php echo e($order['order_time']); ?></p>
        <div class="table-wrap">
        <table class="data">
            <tr><th>Product</th><th>Category</th><th>Quantity</th><th>Unit price</th><th>Line total</th></tr>
            <?php
            $grand_total = 0;
            foreach ($items as $it):
                $grand_total += (float)$it['line_total'];
            ?>
            <tr>
                <td><?php echo e($it['product_name']); ?></td>
                <td><?php echo e($it['category']); ?></td>
                <td><?php echo (int)$it['quantity']; ?></td>
                <td><?php echo money($it['unit_price']); ?></td>
                <td><?php echo money($it['line_total']); ?></td>
            </tr>
            <?php endforeach; ?>
            <tr class="total-row"><td colspan="4">Order total</td><td><?php echo money($grand_total); ?></td></tr>
        </table>
        </div>
        <p><a href="orders.php">&larr; Back to my orders</a></p>
    <?php endif; ?>
<?php else: ?>
    <h1>My orders</h1>
    <?php if (count($orders) === 0): ?>
        <p class="muted">You haven't placed any orders yet. <a href="place_order.php">Place your first order</a>.</p>
    <?php else: ?>
    <div class="table-wrap">
    <table class="data">
        <tr><th>Order</th><th>Date</th><th>Products</th><th>Units</th><th>Total</th></tr>
        <?php foreach ($orders as $o): ?>
        <tr>
            <td><a href="orders.php?id=<?php echo (int)$o['order_id']; ?>">#<?php echo (int)$o['order_id']; ?></a></td>
            <td><?php echo e($o['order_time']); ?></td>
            <td><?php echo (int)$o['product_lines']; ?></td>
            <td><?php echo (int)$o['units']; ?></td>
            <td><?php echo money($o['total']); ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
    </div>
    <?php endif; ?>
<?php endif; ?>
<?php require "footer.php"; ?>
