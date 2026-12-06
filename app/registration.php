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
$name = "";
$email = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get form data
    $name     = trim($_POST['name'] ?? "");
    $email    = trim($_POST['email'] ?? "");
    $password = $_POST['password'] ?? "";

    if ($name === "" || mb_strlen($name) > 100) {
        $error = "Please enter your name (up to 100 characters).";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 100) {
        $error = "Please enter a valid email address.";
    } elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters.";
    } else {
        try {
            // Is the email already registered?
            $stmt = $con->prepare("SELECT customer_id FROM customer WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $stmt->store_result();
            $exists = $stmt->num_rows > 0;
            $stmt->close();

            if ($exists) {
                $error = "That email is already registered. Please log in.";
            } else {
                // Never store plain-text passwords: store a hash
                $password_hash = password_hash($password, PASSWORD_DEFAULT);

                $stmt = $con->prepare("INSERT INTO customer (name, email, password_hash) VALUES (?, ?, ?)");
                $stmt->bind_param("sss", $name, $email, $password_hash);
                $stmt->execute();
                $stmt->close();

                header("Location: login.php?registered=1");
                exit();
            }
        } catch (mysqli_sql_exception $ex) {
            // 1062 = duplicate entry (two people registering the same email at once)
            if ((int)$ex->getCode() === 1062) {
                $error = "That email is already registered. Please log in.";
            } else {
                $error = "Registration failed. Please try again.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Customer Registration | Inventory System</title>
    <link rel="stylesheet" href="custom_style.css">
</head>
<body>
<div id="content_div">
    <h1>Create Account</h1>
    <?php if ($error !== ""): ?>
        <div class="alert error"><?php echo e($error); ?></div>
    <?php endif; ?>
    <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
        <input type="text" name="name" placeholder="Enter your name" maxlength="100" value="<?php echo e($name); ?>" required><br><br>
        <input type="email" name="email" placeholder="Enter your email" maxlength="100" value="<?php echo e($email); ?>" required><br><br>
        <input type="password" name="password" placeholder="Enter preferred password (8+ characters)" minlength="8" required><br><br>
        <input type="submit" id="submit_btn" name="register_in_btn" value="Register">
    </form>
    <h3>Already a customer? <a href="login.php">Log In Here!</a></h3>
</div>
</body>
</html>
