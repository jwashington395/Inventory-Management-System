<?php
/**
 * REST API for the inventory system.
 *
 * URL pattern:   api.php?resource=<name>[&id=<number>]
 * Methods:       GET (read), POST (create), PUT (update), DELETE (delete)
 * Body:          JSON (Content-Type: application/json) for POST and PUT
 * Responses:     JSON  {"status": true|false, "data": ..., "message": ...}
 *
 * Open (no key):  GET on products, warehouses, suppliers, inventory
 * Needs header    X-API-Key: <API_KEY>   for everything else
 *                 (customers, orders, and every POST / PUT / DELETE)
 *
 * Open  api.php  with no parameters for a list of the endpoints.
 */

header("Content-Type: application/json; charset=utf-8");

require_once "db_connection.php";
require_once "functions.php";

const API_KEY = "inventory-demo-key";   // change this before sharing the project

// ---------- Response helpers ----------
function respond(int $code, array $body): void
{
    http_response_code($code);
    echo json_encode($body, JSON_UNESCAPED_SLASHES);
    exit;
}

function ok($data = null, int $code = 200, string $message = ""): void
{
    $body = ["status" => true];
    if ($message !== "") {
        $body["message"] = $message;
    }
    if ($data !== null) {
        $body["data"] = $data;
    }
    respond($code, $body);
}

function fail(int $code, string $message): void
{
    respond($code, ["status" => false, "message" => $message]);
}

// Required text field from the request body
function text_field(array $in, string $key, int $max): string
{
    $v = $in[$key] ?? null;
    if (!is_string($v) || trim($v) === "" || mb_strlen(trim($v)) > $max) {
        fail(400, "'$key' is required (text, up to $max characters)");
    }
    return trim($v);
}

// Required non-negative integer field from the request body
function int_field(array $in, string $key): int
{
    $v = filter_var($in[$key] ?? null, FILTER_VALIDATE_INT);
    if ($v === false || $v < 0) {
        fail(400, "'$key' is required (whole number, 0 or more)");
    }
    return $v;
}

function email_field(array $in): string
{
    $email = text_field($in, "email", 100);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        fail(400, "'email' must be a valid email address");
    }
    return $email;
}

function require_id(?int $id): int
{
    if ($id === null) {
        fail(400, "This request needs an id, e.g. ?resource=...&id=1");
    }
    return $id;
}

function not_allowed(): void
{
    fail(405, "Method not allowed for this resource");
}

// ---------- Resource: products ----------
function handle_products(mysqli $con, string $method, ?int $id, array $in): void
{
    switch ($method) {
        case "GET":
            $sql = "SELECT p.product_id, p.product_name, p.category,
                           COALESCE(SUM(i.quantity_on_hand), 0) AS total_stock,
                           " . LIST_PRICE_SQL . " AS price
                    FROM products p
                    LEFT JOIN inventory i ON i.product_id = p.product_id";
            $types = "";
            $params = [];
            if ($id !== null) {
                $sql .= " WHERE p.product_id = ?";
                $types = "i";
                $params = [$id];
            } elseif (!empty($_GET["category"])) {
                $sql .= " WHERE p.category = ?";
                $types = "s";
                $params = [(string)$_GET["category"]];
            }
            $sql .= " GROUP BY p.product_id, p.product_name, p.category ORDER BY p.product_id";
            $rows = db_rows($con, $sql, $types, $params);
            if ($id !== null) {
                if (!$rows) {
                    fail(404, "Product not found");
                }
                ok($rows[0]);
            }
            ok($rows);
            break;

        case "POST":
            $name = text_field($in, "product_name", 100);
            $category = text_field($in, "category", 50);
            $stmt = $con->prepare("INSERT INTO products (product_name, category) VALUES (?, ?)");
            $stmt->bind_param("ss", $name, $category);
            $stmt->execute();
            ok(["product_id" => $con->insert_id], 201, "Product created");
            break;

        case "PUT":
            $id = require_id($id);
            $name = text_field($in, "product_name", 100);
            $category = text_field($in, "category", 50);
            if (!db_rows($con, "SELECT product_id FROM products WHERE product_id = ?", "i", [$id])) {
                fail(404, "Product not found");
            }
            $stmt = $con->prepare("UPDATE products SET product_name = ?, category = ? WHERE product_id = ?");
            $stmt->bind_param("ssi", $name, $category, $id);
            $stmt->execute();
            ok(null, 200, "Product updated");
            break;

        case "DELETE":
            $id = require_id($id);
            $stmt = $con->prepare("DELETE FROM products WHERE product_id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            if ($stmt->affected_rows === 0) {
                fail(404, "Product not found");
            }
            ok(null, 200, "Product deleted");
            break;

        default:
            not_allowed();
    }
}

// ---------- Resource: customers (never returns password hashes) ----------
function handle_customers(mysqli $con, string $method, ?int $id, array $in): void
{
    switch ($method) {
        case "GET":
            if ($id !== null) {
                $rows = db_rows($con, "SELECT customer_id, name, email FROM customer WHERE customer_id = ?", "i", [$id]);
                if (!$rows) {
                    fail(404, "Customer not found");
                }
                ok($rows[0]);
            }
            ok(db_rows($con, "SELECT customer_id, name, email FROM customer ORDER BY customer_id"));
            break;

        case "POST":
            $name = text_field($in, "name", 100);
            $email = email_field($in);
            $password = $in["password"] ?? "";
            if (!is_string($password) || strlen($password) < 8) {
                fail(400, "'password' is required (at least 8 characters)");
            }
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $con->prepare("INSERT INTO customer (name, email, password_hash) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $name, $email, $hash);
            $stmt->execute();
            ok(["customer_id" => $con->insert_id], 201, "Customer created");
            break;

        case "PUT":
            $id = require_id($id);
            $name = text_field($in, "name", 100);
            $email = email_field($in);
            if (!db_rows($con, "SELECT customer_id FROM customer WHERE customer_id = ?", "i", [$id])) {
                fail(404, "Customer not found");
            }
            if (isset($in["password"])) {
                if (!is_string($in["password"]) || strlen($in["password"]) < 8) {
                    fail(400, "'password' must be at least 8 characters");
                }
                $hash = password_hash($in["password"], PASSWORD_DEFAULT);
                $stmt = $con->prepare("UPDATE customer SET name = ?, email = ?, password_hash = ? WHERE customer_id = ?");
                $stmt->bind_param("sssi", $name, $email, $hash, $id);
            } else {
                $stmt = $con->prepare("UPDATE customer SET name = ?, email = ? WHERE customer_id = ?");
                $stmt->bind_param("ssi", $name, $email, $id);
            }
            $stmt->execute();
            ok(null, 200, "Customer updated");
            break;

        case "DELETE":
            $id = require_id($id);
            $stmt = $con->prepare("DELETE FROM customer WHERE customer_id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            if ($stmt->affected_rows === 0) {
                fail(404, "Customer not found");
            }
            ok(null, 200, "Customer deleted");
            break;

        default:
            not_allowed();
    }
}

// ---------- Resource: orders ----------
function handle_orders(mysqli $con, string $method, ?int $id, array $in): void
{
    switch ($method) {
        case "GET":
            $sql = "SELECT o.order_id, o.customer_id, c.name AS customer_name, o.order_time,
                           COALESCE(SUM(oi.quantity * oi.unit_price), 0) AS total
                    FROM orders o
                    JOIN customer c ON c.customer_id = o.customer_id
                    LEFT JOIN order_items oi ON oi.order_id = o.order_id";
            $types = "";
            $params = [];
            if ($id !== null) {
                $sql .= " WHERE o.order_id = ?";
                $types = "i";
                $params = [$id];
            } elseif (isset($_GET["customer_id"]) && ctype_digit((string)$_GET["customer_id"])) {
                $sql .= " WHERE o.customer_id = ?";
                $types = "i";
                $params = [(int)$_GET["customer_id"]];
            }
            $sql .= " GROUP BY o.order_id, o.customer_id, c.name, o.order_time ORDER BY o.order_time DESC";
            $rows = db_rows($con, $sql, $types, $params);

            if ($id !== null) {
                if (!$rows) {
                    fail(404, "Order not found");
                }
                $order = $rows[0];
                $order["items"] = db_rows(
                    $con,
                    "SELECT oi.product_id, p.product_name, oi.quantity, oi.unit_price,
                            oi.quantity * oi.unit_price AS line_total
                     FROM order_items oi
                     JOIN products p ON p.product_id = oi.product_id
                     WHERE oi.order_id = ?
                     ORDER BY p.product_name",
                    "i",
                    [$id]
                );
                ok($order);
            }
            ok($rows);
            break;

        case "POST":
            // { "customer_id": 1, "items": [ {"product_id": 3, "quantity": 2, "unit_price": 59.99}, ... ] }
            // unit_price is optional; the product's list price is used when it is left out.
            $customer_id = filter_var($in["customer_id"] ?? null, FILTER_VALIDATE_INT);
            if ($customer_id === false || $customer_id < 1) {
                fail(400, "'customer_id' is required (whole number)");
            }
            $items = $in["items"] ?? null;
            if (!is_array($items) || count($items) === 0) {
                fail(400, "'items' is required (a non-empty list of {product_id, quantity})");
            }
            $order_id = create_order($con, $customer_id, $items);
            ok(["order_id" => $order_id], 201, "Order created and stock updated");
            break;

        default:
            not_allowed();
    }
}

// ---------- Resource: inventory ----------
function handle_inventory(mysqli $con, string $method, ?int $id, array $in): void
{
    switch ($method) {
        case "GET":
            $where = [];
            $types = "";
            $params = [];
            foreach (["warehouse_id", "product_id"] as $col) {
                if (isset($_GET[$col]) && ctype_digit((string)$_GET[$col])) {
                    $where[] = "i.$col = ?";
                    $types .= "i";
                    $params[] = (int)$_GET[$col];
                }
            }
            if (isset($_GET["low"]) && $_GET["low"] === "1") {
                $where[] = "i.quantity_on_hand <= i.reorder_level";
            }
            $rows = db_rows(
                $con,
                "SELECT i.warehouse_id, w.name AS warehouse_name, i.product_id, p.product_name,
                        i.quantity_on_hand, i.reorder_level
                 FROM inventory i
                 JOIN warehouse w ON w.warehouse_id = i.warehouse_id
                 JOIN products p  ON p.product_id   = i.product_id"
                . (count($where) ? " WHERE " . implode(" AND ", $where) : "")
                . " ORDER BY i.warehouse_id, i.product_id",
                $types,
                $params
            );
            ok($rows);
            break;

        case "PUT":
            // api.php?resource=inventory&warehouse_id=1&product_id=2
            // body: { "quantity_on_hand": 120, "reorder_level": 40 }   (creates the row if it does not exist)
            $wid = filter_var($_GET["warehouse_id"] ?? null, FILTER_VALIDATE_INT);
            $pid = filter_var($_GET["product_id"] ?? null, FILTER_VALIDATE_INT);
            if ($wid === false || $wid < 1 || $pid === false || $pid < 1) {
                fail(400, "PUT inventory needs ?warehouse_id=...&product_id=... in the URL");
            }
            $qty = int_field($in, "quantity_on_hand");
            $reorder = int_field($in, "reorder_level");
            $stmt = $con->prepare(
                "INSERT INTO inventory (warehouse_id, product_id, quantity_on_hand, reorder_level)
                 VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE quantity_on_hand = VALUES(quantity_on_hand),
                                         reorder_level    = VALUES(reorder_level)"
            );
            $stmt->bind_param("iiii", $wid, $pid, $qty, $reorder);
            $stmt->execute();
            ok(null, 200, "Inventory saved");
            break;

        default:
            not_allowed();
    }
}

// ---------- Resource: warehouses (read only) ----------
function handle_warehouses(mysqli $con, string $method, ?int $id, array $in): void
{
    if ($method !== "GET") {
        not_allowed();
    }
    $sql = "SELECT w.warehouse_id, w.name, w.phone, w.address, w.city, w.state,
                   COUNT(i.product_id) AS products_stocked,
                   COALESCE(SUM(i.quantity_on_hand), 0) AS total_units
            FROM warehouse w
            LEFT JOIN inventory i ON i.warehouse_id = w.warehouse_id";
    $types = "";
    $params = [];
    if ($id !== null) {
        $sql .= " WHERE w.warehouse_id = ?";
        $types = "i";
        $params = [$id];
    }
    $sql .= " GROUP BY w.warehouse_id, w.name, w.phone, w.address, w.city, w.state ORDER BY w.warehouse_id";
    $rows = db_rows($con, $sql, $types, $params);
    if ($id !== null) {
        if (!$rows) {
            fail(404, "Warehouse not found");
        }
        ok($rows[0]);
    }
    ok($rows);
}

// ---------- Resource: suppliers (read only) ----------
function handle_suppliers(mysqli $con, string $method, ?int $id, array $in): void
{
    if ($method !== "GET") {
        not_allowed();
    }
    if ($id !== null) {
        $rows = db_rows($con, "SELECT supplier_id, name, phone, email FROM suppliers WHERE supplier_id = ?", "i", [$id]);
        if (!$rows) {
            fail(404, "Supplier not found");
        }
        $supplier = $rows[0];
        $supplier["products"] = db_rows(
            $con,
            "SELECT sp.product_id, p.product_name, p.category, sp.supply_price
             FROM supplier_products sp
             JOIN products p ON p.product_id = sp.product_id
             WHERE sp.supplier_id = ?
             ORDER BY p.product_name",
            "i",
            [$id]
        );
        ok($supplier);
    }
    ok(db_rows($con, "SELECT supplier_id, name, phone, email FROM suppliers ORDER BY supplier_id"));
}

// ---------- Router ----------
$method   = $_SERVER["REQUEST_METHOD"];
$resource = strtolower(trim($_GET["resource"] ?? ""));

$id = null;
if (isset($_GET["id"])) {
    $id = filter_var($_GET["id"], FILTER_VALIDATE_INT);
    if ($id === false || $id < 1) {
        fail(400, "Invalid id");
    }
}

// JSON body (falls back to form fields so Postman form-data also works for POST)
$input = json_decode(file_get_contents("php://input"), true);
if (!is_array($input)) {
    $input = $_POST;
}

$handlers = [
    "products"   => "handle_products",
    "customers"  => "handle_customers",
    "orders"     => "handle_orders",
    "inventory"  => "handle_inventory",
    "warehouses" => "handle_warehouses",
    "suppliers"  => "handle_suppliers",
];

if ($resource === "") {
    ok([
        "name"      => "Inventory System REST API",
        "usage"     => "api.php?resource=<name>[&id=<number>]",
        "resources" => [
            "products"   => "GET, POST, PUT, DELETE",
            "customers"  => "GET, POST, PUT, DELETE (needs X-API-Key)",
            "orders"     => "GET, POST (needs X-API-Key)",
            "inventory"  => "GET, PUT (PUT needs X-API-Key)",
            "warehouses" => "GET",
            "suppliers"  => "GET",
        ],
        "note"      => "Everything except GET on products, inventory, warehouses and suppliers needs an X-API-Key header.",
    ]);
}

if (!isset($handlers[$resource])) {
    fail(404, "Unknown resource '" . $resource . "'");
}

// API key for protected requests
$public_read = $method === "GET" && in_array($resource, ["products", "inventory", "warehouses", "suppliers"], true);
if (!$public_read) {
    $key = $_SERVER["HTTP_X_API_KEY"] ?? "";
    if (!hash_equals(API_KEY, $key)) {
        fail(401, "Missing or invalid X-API-Key header");
    }
}

try {
    $handlers[$resource]($con, $method, $id, $input);
} catch (InvalidArgumentException $ex) {
    fail(400, $ex->getMessage());
} catch (OutOfStockException $ex) {
    fail(409, $ex->getMessage());
} catch (mysqli_sql_exception $ex) {
    switch ((int)$ex->getCode()) {
        case 1062:
            fail(409, "That value already exists (duplicate)");
            break;
        case 1451:
            fail(409, "This record is used by other data and cannot be deleted");
            break;
        case 1452:
            fail(400, "A referenced id (customer, product or warehouse) does not exist");
            break;
        case 3819:
        case 4025:
            fail(400, "A value is outside the allowed range");
            break;
        default:
            fail(500, "Database error");
    }
}
