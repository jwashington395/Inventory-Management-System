<?php
session_start();
require_once "db_connection.php";
require_once "functions.php";

// If the user is already logged in, this page should not be accessible
if (isset($_SESSION['customer_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error = "";
$info = isset($_GET['registered']) ? "Account created! Please log in." : "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email    = trim($_POST['email'] ?? "");
    $password = $_POST['password'] ?? "";

    try {
        $stmt = $con->prepare("SELECT customer_id, name, password_hash FROM customer WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->bind_result($id, $name, $hash);

        // Compare the typed password with the stored hash
        if ($stmt->fetch() && password_verify($password, $hash)) {
            $stmt->close();

            // New session id after login prevents session fixation
            session_regenerate_id(true);
            $_SESSION['customer_id']    = $id;
            $_SESSION['customer_email'] = $email;
            $_SESSION['customer_name']  = $name;

            header("Location: dashboard.php");
            exit();
        } else {
            $error = "Incorrect email or password. Please try again.";
        }
        $stmt->close();
    } catch (mysqli_sql_exception $ex) {
        $error = "Login is unavailable right now. Please try again.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Customer Login | Inventory System</title>
    <link rel="stylesheet" href="custom_style.css">
</head>
<body>
<div id="content_div">
    <h1>Welcome to the Inventory System</h1>
    <h2>Login with your credentials</h2>
    <?php if ($info !== ""): ?>
        <div class="alert success"><?php echo e($info); ?></div>
    <?php endif; ?>
    <?php if ($error !== ""): ?>
        <div class="alert error"><?php echo e($error); ?></div>
    <?php endif; ?>
    <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
        <input type="email" name="email" placeholder="Enter your email" required><br><br>
        <input type="password" name="password" placeholder="Enter your password" required><br><br>
        <input type="submit" id="submit_btn" name="log_in_btn" value="Log In">
    </form>
    <h3>Not a customer? <a href="registration.php">Register Here!</a></h3>
</div>
</body>
</html>
