<?php
// admin_dashboard.php - Administrator Homepage and Key Modules
require_once 'config.php';

// Access control: Ensure only users with the 'admin' role can access this page
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

$msg = "";

// MODULE 1 LOGIC: Add a new dormitory room (Create)
if (isset($_POST['add_room'])) {
    $room_number = trim($_POST['room_number']);
    $capacity = (int)$_POST['capacity'];
    $monthly_rate = (float)$_POST['monthly_rate'];

    $stmt = $conn->prepare("INSERT INTO rooms (room_number, capacity, monthly_rate) VALUES (?, ?, ?)");
    $stmt->bind_param("sid", $room_number, $capacity, $monthly_rate);
    if ($stmt->execute()) {
        $msg = "Successfully added $room_number!";
    }
}

// MODULE 1 LOGIC: Delete an existing room (Delete)
if (isset($_GET['delete_room'])) {
    $id = (int)$_GET['delete_room'];
    $conn->query("DELETE FROM rooms WHERE id = $id");
    header("Location: admin_dashboard.php");
    exit();
}

// MODULE 2 LOGIC: Create a new Staff or Tenant account and assign a room
if (isset($_POST['add_user'])) {
    $full_name = trim($_POST['full_name']);
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $role = $_POST['role'];
    $room_id = !empty($_POST['room_id']) ? (int)$_POST['room_id'] : NULL;

    $stmt = $conn->prepare("INSERT INTO users (full_name, username, password, role, room_id) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssi", $full_name, $username, $password, $role, $room_id);
    if ($stmt->execute()) {
        $msg = "Successfully created account for $full_name!";
    }
}

// Fetch all records from database to display in tables (Read)
$rooms = $conn->query("SELECT * FROM rooms ORDER BY room_number ASC");
$users = $conn->query("SELECT users.*, rooms.room_number FROM users LEFT JOIN rooms ON users.room_id = rooms.id ORDER BY users.role ASC");
$payments = $conn->query("SELECT payments.*, users.full_name FROM payments JOIN users ON payments.tenant_id = users.id ORDER BY payments.id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - Dormitory Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-dark bg-primary px-4">
    <span class="navbar-brand mb-0 h1">Admin Portal - Dormitory System</span>
    <div class="text-white">
        Welcome, <strong><?= htmlspecialchars($_SESSION['full_name']) ?></strong> | 
        <a href="logout.php" class="btn btn-sm btn-outline-light ms-2">Logout</a>
    </div>
</nav>

<div class="container my-4">
    <?php if ($msg): ?>
        <div class="alert alert-success"><?= $msg ?></div>
    <?php endif; ?>

    <!-- MODULE 1: ROOM MANAGEMENT -->
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white fw-bold">1. Room Management (Add & View Rooms)</div>
        <div class="card-body">
            <form method="POST" class="row g-2 mb-3">
                <div class="col-md-3">
                    <input type="text" name="room_number" class="form-control" placeholder="Room Number (e.g., Room 103)" required>
                </div>
                <div class="col-md-3">
                    <input type="number" name="capacity" class="form-control" placeholder="Capacity (e.g., 4)" required>
                </div>
                <div class="col-md-3">
                    <input type="number" step="0.01" name="monthly_rate" class="form-control" placeholder="Monthly Rate (e.g., 3500)" required>
                </div>
                <div class="col-md-3">
                    <button type="submit" name="add_room" class="btn btn-primary w-100">+ Add Room</button>
                </div>
            </form>

            <table class="table table-bordered table-sm mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Room Number</th>
                        <th>Capacity</th>
                        <th>Monthly Rate</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($r = $rooms->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($r['room_number']) ?></td>
                        <td><?= $r['capacity'] ?> persons</td>
                        <td>₱<?= number_format($r['monthly_rate'], 2) ?></td>
                        <td><span class="badge bg-success"><?= $r['status'] ?></span></td>
                        <td>
                            <a href="?delete_room=<?= $r['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this room?')">Delete</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- MODULE 2: TENANT & USER MANAGEMENT -->
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white fw-bold">2. Tenant & User Management (Create Accounts & Assign Room)</div>
        <div class="card-body">
            <form method="POST" class="row g-2 mb-3">
                <div class="col-md-3">
                    <input type="text" name="full_name" class="form-control" placeholder="Full Name" required>
                </div>
                <div class="col-md-2">
                    <input type="text" name="username" class="form-control" placeholder="Username" required>
                </div>
                <div class="col-md-2">
                    <input type="text" name="password" class="form-control" placeholder="Password" required>
                </div>
                <div class="col-md-2">
                    <select name="role" class="form-select" required>
                        <option value="tenant">Tenant</option>
                        <option value="staff">Dorm Staff</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="room_id" class="form-select">
                        <option value="">-- No Room (If Staff/Admin) --</option>
                        <?php 
                        $room_opts = $conn->query("SELECT id, room_number FROM rooms");
                        while($ro = $room_opts->fetch_assoc()): 
                        ?>
                            <option value="<?= $ro['id'] ?>"><?= htmlspecialchars($ro['room_number']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-1">
                    <button type="submit" name="add_user" class="btn btn-success w-100">Add</button>
                </div>
            </form>

            <table class="table table-bordered table-sm mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Full Name</th>
                        <th>Username</th>
                        <th>Role</th>
                        <th>Assigned Room</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($u = $users->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($u['full_name']) ?></td>
                        <td><?= htmlspecialchars($u['username']) ?></td>
                        <td><span class="badge bg-secondary text-uppercase"><?= $u['role'] ?></span></td>
                        <td><?= $u['room_number'] ? htmlspecialchars($u['room_number']) : 'N/A' ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- MODULE 3: PAYMENT & BILLING OVERVIEW -->
    <div class="card shadow-sm">
        <div class="card-header bg-white fw-bold">3. Payment & Billing Overview</div>
        <div class="card-body">
            <table class="table table-bordered table-sm mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Tenant Name</th>
                        <th>Billing Month</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Date Paid</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($payments->num_rows > 0): ?>
                        <?php while($p = $payments->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($p['full_name']) ?></td>
                            <td><?= htmlspecialchars($p['payment_month']) ?></td>
                            <td>₱<?= number_format($p['amount'], 2) ?></td>
                            <td><span class="badge <?= $p['status'] == 'Paid' ? 'bg-success' : 'bg-warning text-dark' ?>"><?= $p['status'] ?></span></td>
                            <td><?= $p['date_paid'] ?? '---' ?></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5" class="text-center text-muted">No payment records found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>