<?php
require_once "auth.php";

$supplier_id = (isset($_GET['id']) && ctype_digit((string)$_GET['id'])) ? (int)$_GET['id'] : 0;

$supplier = null;
$supplied = [];
$suppliers = [];

if ($supplier_id > 0) {
    $found = db_rows($con, "SELECT supplier_id, name, phone, email FROM suppliers WHERE supplier_id = ?", "i", [$supplier_id]);
    $supplier = $found[0] ?? null;

    if ($supplier) {
        $supplied = db_rows(
            $con,
            "SELECT p.product_name, p.category, sp.supply_price
             FROM supplier_products sp
             JOIN products p ON p.product_id = sp.product_id
             WHERE sp.supplier_id = ?
             ORDER BY p.category, p.product_name",
            "i",
            [$supplier_id]
        );
    }
} else {
    $suppliers = db_rows(
        $con,
        "SELECT s.supplier_id, s.name, s.phone, s.email,
                COUNT(sp.product_id) AS products_supplied
         FROM suppliers s
         LEFT JOIN supplier_products sp ON sp.supplier_id = s.supplier_id
         GROUP BY s.supplier_id, s.name, s.phone, s.email
         ORDER BY s.name"
    );
}

$page_title = $supplier ? $supplier['name'] : "Suppliers";
require "header.php";
?>
<?php if ($supplier_id > 0): ?>
    <?php if (!$supplier): ?>
        <h1>Supplier not found</h1>
        <p><a href="suppliers.php">&larr; Back to suppliers</a></p>
    <?php else: ?>
        <h1><?php echo e($supplier['name']); ?></h1>
        <p class="muted"><?php echo e($supplier['phone']); ?> &middot; <?php echo e($supplier['email']); ?></p>
        <h2>Products supplied</h2>
        <?php if (count($supplied) === 0): ?>
            <p class="muted">This supplier doesn't supply any products yet.</p>
        <?php else: ?>
        <div class="table-wrap">
        <table class="data">
            <tr><th>Product</th><th>Category</th><th>Supply price</th></tr>
            <?php foreach ($supplied as $s): ?>
            <tr>
                <td><?php echo e($s['product_name']); ?></td>
                <td><?php echo e($s['category']); ?></td>
                <td><?php echo money($s['supply_price']); ?></td>
            </tr>
            <?php endforeach; ?>
        </table>
        </div>
        <?php endif; ?>
        <p><a href="suppliers.php">&larr; Back to suppliers</a></p>
    <?php endif; ?>
<?php else: ?>
    <h1>Suppliers</h1>
    <div class="table-wrap">
    <table class="data">
        <tr><th>Name</th><th>Phone</th><th>Email</th><th>Products supplied</th><th></th></tr>
        <?php foreach ($suppliers as $s): ?>
        <tr>
            <td><?php echo e($s['name']); ?></td>
            <td><?php echo e($s['phone']); ?></td>
            <td><?php echo e($s['email']); ?></td>
            <td><?php echo (int)$s['products_supplied']; ?></td>
            <td><a href="suppliers.php?id=<?php echo (int)$s['supplier_id']; ?>">View products</a></td>
        </tr>
        <?php endforeach; ?>
    </table>
    </div>
<?php endif; ?>
<?php require "footer.php"; ?>
