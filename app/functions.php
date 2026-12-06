<?php
// Shared helpers used by the pages and by the REST API

class OutOfStockException extends RuntimeException {}

// Escape text for safe output in HTML
function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function money($value): string
{
    return $value === null ? "N/A" : "$" . number_format((float)$value, 2);
}

// The products table has no price column, so a product's list price is the
// highest unit_price ever charged for it in order_items.
// Use inside a query where products is aliased as p.
const LIST_PRICE_SQL = "(SELECT MAX(oi.unit_price) FROM order_items oi WHERE oi.product_id = p.product_id)";

// Run a prepared SELECT and return all rows as associative arrays
function db_rows(mysqli $con, string $sql, string $types = "", array $params = []): array
{
    $stmt = $con->prepare($sql);
    if ($types !== "") {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $rows;
}

// Run a prepared SELECT and return the first column of the first row
function db_value(mysqli $con, string $sql, string $types = "", array $params = [])
{
    $rows = db_rows($con, $sql, $types, $params);
    if (count($rows) === 0) {
        return null;
    }
    return array_values($rows[0])[0];
}

/**
 * Create a customer order and take the stock out of the warehouses.
 *
 * $items = [ ['product_id' => 3, 'quantity' => 2, 'unit_price' => 19.99 (optional)], ... ]
 * Returns the new order_id.
 * Throws InvalidArgumentException (bad input) or OutOfStockException (not enough stock).
 * Everything happens in one transaction, so a failure leaves the database unchanged.
 */
function create_order(mysqli $con, int $customer_id, array $items): int
{
    if (count($items) === 0) {
        throw new InvalidArgumentException("An order needs at least one item.");
    }

    // Validate every line and merge duplicate products
    $lines = [];
    foreach ($items as $item) {
        if (!is_array($item)) {
            throw new InvalidArgumentException("Each item must be an object with product_id and quantity.");
        }
        $pid = filter_var($item['product_id'] ?? null, FILTER_VALIDATE_INT);
        $qty = filter_var($item['quantity'] ?? null, FILTER_VALIDATE_INT);
        if ($pid === false || $pid < 1 || $qty === false || $qty < 1 || $qty > 10000) {
            throw new InvalidArgumentException("Each item needs a valid product_id and a quantity between 1 and 10000.");
        }

        $price = $item['unit_price'] ?? null;
        if ($price !== null && $price !== "") {
            if (!is_numeric($price) || (float)$price < 0) {
                throw new InvalidArgumentException("unit_price must be a non-negative number.");
            }
            $price = round((float)$price, 2);
        } else {
            $price = null;
        }

        if (isset($lines[$pid])) {
            $lines[$pid]['quantity'] += $qty;
        } else {
            $lines[$pid] = ['quantity' => $qty, 'unit_price' => $price];
        }
    }
    ksort($lines); // consistent lock order helps avoid deadlocks

    $con->begin_transaction();
    try {
        $stmt = $con->prepare("INSERT INTO orders (customer_id, order_time) VALUES (?, NOW())");
        $stmt->bind_param("i", $customer_id);
        $stmt->execute();
        $order_id = (int)$con->insert_id;
        $stmt->close();

        $info = $con->prepare(
            "SELECT p.product_name, " . LIST_PRICE_SQL . " AS list_price FROM products p WHERE p.product_id = ?"
        );
        $stock = $con->prepare(
            "SELECT warehouse_id, quantity_on_hand FROM inventory
             WHERE product_id = ? AND quantity_on_hand > 0
             ORDER BY quantity_on_hand DESC, warehouse_id FOR UPDATE"
        );
        $deduct = $con->prepare(
            "UPDATE inventory SET quantity_on_hand = quantity_on_hand - ? WHERE warehouse_id = ? AND product_id = ?"
        );
        $addItem = $con->prepare(
            "INSERT INTO order_items (order_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)"
        );

        foreach ($lines as $pid => $line) {
            $qty = $line['quantity'];

            $info->bind_param("i", $pid);
            $info->execute();
            $product = $info->get_result()->fetch_assoc();
            if (!$product) {
                throw new InvalidArgumentException("Product $pid does not exist.");
            }

            $price = $line['unit_price'] ?? $product['list_price'];
            if ($price === null) {
                throw new InvalidArgumentException("No price is available for " . $product['product_name'] . ".");
            }
            $price = (float)$price;

            // Take stock from the warehouses that hold the most first
            $stock->bind_param("i", $pid);
            $stock->execute();
            $warehouses = $stock->get_result()->fetch_all(MYSQLI_ASSOC);

            $remaining = $qty;
            foreach ($warehouses as $w) {
                if ($remaining <= 0) {
                    break;
                }
                $take = min($remaining, (int)$w['quantity_on_hand']);
                $wid = (int)$w['warehouse_id'];
                $deduct->bind_param("iii", $take, $wid, $pid);
                $deduct->execute();
                $remaining -= $take;
            }
            if ($remaining > 0) {
                throw new OutOfStockException("Not enough stock for " . $product['product_name'] . ".");
            }

            $addItem->bind_param("iiid", $order_id, $pid, $qty, $price);
            $addItem->execute();
        }

        $con->commit();
        return $order_id;
    } catch (Throwable $ex) {
        $con->rollback();
        throw $ex;
    }
}
?>
