<?php
require_once "auth.php";

$q        = trim($_GET['q'] ?? "");
$category = trim($_GET['category'] ?? "");

$where  = [];
$types  = "";
$params = [];
if ($q !== "") {
    $where[]  = "p.product_name LIKE ?";
    $types   .= "s";
    $params[] = "%" . $q . "%";
}
if ($category !== "") {
    $where[]  = "p.category = ?";
    $types   .= "s";
    $params[] = $category;
}

$sql = "SELECT p.product_id, p.product_name, p.category,
               COALESCE(SUM(i.quantity_on_hand), 0) AS total_stock,
               COUNT(DISTINCT i.warehouse_id) AS warehouses,
               " . LIST_PRICE_SQL . " AS price
        FROM products p
        LEFT JOIN inventory i ON i.product_id = p.product_id"
     . (count($where) ? " WHERE " . implode(" AND ", $where) : "")
     . " GROUP BY p.product_id, p.product_name, p.category
        ORDER BY p.category, p.product_name";

$products   = db_rows($con, $sql, $types, $params);
$categories = db_rows($con, "SELECT DISTINCT category FROM products ORDER BY category");

$page_title = "Products";
require "header.php";
?>
<h1>Products</h1>

<form method="GET" action="products.php" class="filters">
    <input type="text" name="q" placeholder="Search products" value="<?php echo e($q); ?>">
    <select name="category">
        <option value="">All categories</option>
        <?php foreach ($categories as $c): ?>
            <option value="<?php echo e($c['category']); ?>" <?php echo $category === $c['category'] ? "selected" : ""; ?>>
                <?php echo e($c['category']); ?>
            </option>
        <?php endforeach; ?>
    </select>
    <input type="submit" value="Filter" class="btn">
    <a href="products.php">Clear</a>
</form>

<?php if (count($products) === 0): ?>
    <p class="muted">No products match your search.</p>
<?php else: ?>
<p class="muted"><?php echo count($products); ?> product(s)</p>
<div class="table-wrap">
<table class="data">
    <tr>
        <th>ID</th><th>Product</th><th>Category</th><th>Price</th>
        <th>Total stock</th><th>Warehouses</th><th>Status</th><th></th>
    </tr>
    <?php foreach ($products as $p):
        $stock = (int)$p['total_stock'];
    ?>
    <tr>
        <td><?php echo (int)$p['product_id']; ?></td>
        <td><?php echo e($p['product_name']); ?></td>
        <td><?php echo e($p['category']); ?></td>
        <td><?php echo money($p['price']); ?></td>
        <td><?php echo $stock; ?></td>
        <td><?php echo (int)$p['warehouses']; ?></td>
        <td><?php echo $stock > 0 ? '<span class="badge ok">In stock</span>' : '<span class="badge out">Out of stock</span>'; ?></td>
        <td>
            <?php if ($stock > 0 && $p['price'] !== null): ?>
                <a href="place_order.php?product_id=<?php echo (int)$p['product_id']; ?>">Order</a>
            <?php endif; ?>
        </td>
    </tr>
    <?php endforeach; ?>
</table>
</div>
<?php endif; ?>
<?php require "footer.php"; ?>
