<?php
// index.php - Main Login Page and Role-Based Access Control (RBAC) Redirect
require_once 'config.php';

$error = "";

// Handle login form submission (Server-side logic)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    // Query the database for the user using a prepared statement
    $stmt =$conn->prepare("SELECT id, full_name, password, role FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);$stmt->execute();
    $result =$stmt->get_result();

    if ($row =$result->fetch_assoc()) {
        // Verify password match
        if ($password ===$row['password']) {
            $_SESSION['user_id'] =$row['id'];
            $_SESSION['full_name'] =$row['full_name'];
            $_SESSION['role'] =$row['role'];

            // Redirect user based on their assigned role
            if ($row['role'] === 'admin') { header("Location: admin_dashboard.php"); } elseif ($row['role'] === 'staff') {
                header("Location: staff_dashboard.php");
            } else {
                header("Location: tenant_dashboard.php");
            }
            exit();
        } else {
            $error = "Invalid password!";
        }
    } else {
        $error = "Username not found!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dormitory Management System - Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center justify-content-center" style="height: 100vh;">

<div class="card shadow p-4" style="width: 100%; max-width: 400px;">
    <h4 class="text-center mb-3">Dormitory Management System</h4>
    <p class="text-muted text-center small">Sign in to your account</p>

    <?php if ($error): ?>
        <div class="alert alert-danger py-2"><?= $error ?></div>
    <?php endif; ?>

    <!-- Client-side HTML Form sending credentials to Server-side PHP -->
    <form method="POST" action="index.php">
        <div class="mb-3">
            <label class="form-label">Username</label>
            <input type="text" name="username" class="form-control" required placeholder="e.g., admin / staff / tenant1">
        </div>
        <div class="mb-3">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control" required placeholder="Enter password">
        </div>
        <button type="submit" class="btn btn-primary w-100">Login</button>
    </form>
</div>

</body>
</html>