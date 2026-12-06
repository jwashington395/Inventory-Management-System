<?php
require_once "auth.php";

$warehouse_id = (isset($_GET['warehouse_id']) && ctype_digit((string)$_GET['warehouse_id'])) ? (int)$_GET['warehouse_id'] : 0;
$low_only     = isset($_GET['low']) && $_GET['low'] === "1";

$where  = [];
$types  = "";
$params = [];
if ($warehouse_id > 0) {
    $where[]  = "i.warehouse_id = ?";
    $types   .= "i";
    $params[] = $warehouse_id;
}
if ($low_only) {
    $where[] = "i.quantity_on_hand <= i.reorder_level";
}

$rows = db_rows(
    $con,
    "SELECT w.name AS warehouse, p.product_name, p.category,
            i.quantity_on_hand, i.reorder_level
     FROM inventory i
     JOIN warehouse w ON w.warehouse_id = i.warehouse_id
     JOIN products p  ON p.product_id   = i.product_id"
    . (count($where) ? " WHERE " . implode(" AND ", $where) : "")
    . " ORDER BY w.name, p.product_name",
    $types,
    $params
);

$warehouse_list = db_rows($con, "SELECT warehouse_id, name FROM warehouse ORDER BY name");

$page_title = "Inventory";
require "header.php";
?>
<h1>Inventory</h1>

<form method="GET" action="inventory.php" class="filters">
    <select name="warehouse_id">
        <option value="0">All warehouses</option>
        <?php foreach ($warehouse_list as $w): ?>
            <option value="<?php echo (int)$w['warehouse_id']; ?>" <?php echo $warehouse_id === (int)$w['warehouse_id'] ? "selected" : ""; ?>>
                <?php echo e($w['name']); ?>
            </option>
        <?php endforeach; ?>
    </select>
    <label><input type="checkbox" name="low" value="1" <?php echo $low_only ? "checked" : ""; ?>> Low stock only</label>
    <input type="submit" value="Filter" class="btn">
    <a href="inventory.php">Clear</a>
</form>

<?php if (count($rows) === 0): ?>
    <p class="muted">No inventory rows match.</p>
<?php else: ?>
<p class="muted"><?php echo count($rows); ?> row(s)</p>
<div class="table-wrap">
<table class="data">
    <tr><th>Warehouse</th><th>Product</th><th>Category</th><th>On hand</th><th>Reorder level</th><th>Status</th></tr>
    <?php foreach ($rows as $r):
        $qty = (int)$r['quantity_on_hand'];
        $reorder = (int)$r['reorder_level'];
        if ($qty === 0) {
            $status = '<span class="badge out">Out</span>';
        } elseif ($qty <= $reorder) {
            $status = '<span class="badge low">Reorder</span>';
        } else {
            $status = '<span class="badge ok">OK</span>';
        }
    ?>
    <tr>
        <td><?php echo e($r['warehouse']); ?></td>
        <td><?php echo e($r['product_name']); ?></td>
        <td><?php echo e($r['category']); ?></td>
        <td><?php echo $qty; ?></td>
        <td><?php echo $reorder; ?></td>
        <td><?php echo $status; ?></td>
    </tr>
    <?php endforeach; ?>
</table>
</div>
<?php endif; ?>
<?php require "footer.php"; ?>
