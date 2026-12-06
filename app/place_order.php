<?php
require_once "auth.php";

$cid     = (int)$_SESSION['customer_id'];
$error   = "";
$prefill = [];

// Link from the products page: ?product_id=5 pre-fills a quantity of 1
if (isset($_GET['product_id']) && ctype_digit((string)$_GET['product_id'])) {
    $prefill[(int)$_GET['product_id']] = 1;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $items = [];
    $posted = (isset($_POST['qty']) && is_array($_POST['qty'])) ? $_POST['qty'] : [];
    foreach ($posted as $pid => $qty) {
        $qty = (int)$qty;
        if ($qty > 0) {
            $items[] = ['product_id' => (int)$pid, 'quantity' => $qty];
            $prefill[(int)$pid] = $qty;
        }
    }

    if (count($items) === 0) {
        $error = "Enter a quantity for at least one product.";
    } else {
        try {
            $order_id = create_order($con, $cid, $items);
            header("Location: orders.php?id=" . $order_id . "&placed=1");
            exit();
        } catch (InvalidArgumentException | OutOfStockException $ex) {
            $error = $ex->getMessage();
        } catch (mysqli_sql_exception $ex) {
            $error = "Sorry, your order could not be saved. Please try again.";
        }
    }
}

// Products that can be ordered: in stock and with a known price
$products = db_rows(
    $con,
    "SELECT p.product_id, p.product_name, p.category,
            COALESCE(SUM(i.quantity_on_hand), 0) AS total_stock,
            " . LIST_PRICE_SQL . " AS price
     FROM products p
     LEFT JOIN inventory i ON i.product_id = p.product_id
     GROUP BY p.product_id, p.product_name, p.category
     HAVING total_stock > 0 AND price IS NOT NULL
     ORDER BY p.category, p.product_name"
);

$page_title = "Place Order";
require "header.php";
?>
<h1>Place an order</h1>
<p class="muted">Enter a quantity next to each product you want. Stock is taken from the warehouses that hold the most.</p>

<?php if ($error !== ""): ?>
    <div class="alert error"><?php echo e($error); ?></div>
<?php endif; ?>

<form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
<div class="table-wrap">
<table class="data">
    <tr><th>Product</th><th>Category</th><th>Price</th><th>Available</th><th>Quantity</th></tr>
    <?php foreach ($products as $p):
        $pid = (int)$p['product_id'];
        $available = (int)$p['total_stock'];
    ?>
    <tr>
        <td><?php echo e($p['product_name']); ?></td>
        <td><?php echo e($p['category']); ?></td>
        <td><?php echo money($p['price']); ?></td>
        <td><?php echo $available; ?></td>
        <td>
            <input type="number" class="qty" name="qty[<?php echo $pid; ?>]"
                   min="0" max="<?php echo $available; ?>"
                   value="<?php echo (int)($prefill[$pid] ?? 0); ?>">
        </td>
    </tr>
    <?php endforeach; ?>
</table>
</div>
<p><input type="submit" class="btn" value="Place order"></p>
</form>
<?php require "footer.php"; ?>
