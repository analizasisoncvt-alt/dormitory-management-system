<?php
// staff_dashboard.php - Dormitory Staff Homepage and Key Modules (Rent Payments & Maintenance Handling)
require_once 'config.php';

// Access control: Ensure only users with the 'staff' role can access this page
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'staff') {
    header("Location: index.php");
    exit();
}

$msg = "";

// MODULE 1 LOGIC: Record a new monthly rent payment for a tenant
if (isset($_POST['record_payment'])) {
    $tenant_id = (int)$_POST['tenant_id'];
    $amount = (float)$_POST['amount'];
    $payment_month = trim($_POST['payment_month']);
    $status = $_POST['status'];
    $date_paid = ($status === 'Paid') ? date('Y-m-d') : NULL;

    $stmt = $conn->prepare("INSERT INTO payments (tenant_id, amount, payment_month, status, date_paid) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("idsss", $tenant_id, $amount, $payment_month, $status, $date_paid);
    if ($stmt->execute()) {
        $msg = "Payment record successfully saved!";
    }
}

// MODULE 1 LOGIC: Mark an unpaid bill as Paid
if (isset($_GET['mark_paid'])) {
    $payment_id = (int)$_GET['mark_paid'];
    $today = date('Y-m-d');
    $conn->query("UPDATE payments SET status = 'Paid', date_paid = '$today' WHERE id = $payment_id");
    header("Location: staff_dashboard.php");
    exit();
}

// MODULE 2 LOGIC: Update the status of a tenant maintenance request
if (isset($_POST['update_maintenance'])) {
    $req_id = (int)$_POST['req_id'];
    $new_status = $_POST['status'];
    $stmt = $conn->prepare("UPDATE maintenance_requests SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $new_status, $req_id);
    if ($stmt->execute()) {
        $msg = "Maintenance request status updated!";
    }
}

// Fetch tenants, payments, and maintenance requests for display
$tenants = $conn->query("SELECT id, full_name FROM users WHERE role = 'tenant' ORDER BY full_name ASC");
$payments = $conn->query("SELECT payments.*, users.full_name FROM payments JOIN users ON payments.tenant_id = users.id ORDER BY payments.id DESC");
$requests = $conn->query("SELECT maintenance_requests.*, users.full_name FROM maintenance_requests JOIN users ON maintenance_requests.tenant_id = users.id ORDER BY maintenance_requests.created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Staff Dashboard - Dormitory Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-dark bg-dark px-4">
    <span class="navbar-brand mb-0 h1">Dorm Staff Portal - Dormitory System</span>
    <div class="text-white">
        Welcome, <strong><?= htmlspecialchars($_SESSION['full_name']) ?></strong> | 
        <a href="logout.php" class="btn btn-sm btn-outline-light ms-2">Logout</a>
    </div>
</nav>

<div class="container my-4">
    <?php if ($msg): ?>
        <div class="alert alert-success"><?= $msg ?></div>
    <?php endif; ?>

    <!-- MODULE 1: RENT PAYMENT RECORDING -->
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white fw-bold">1. Rent Payment Recording</div>
        <div class="card-body">
            <form method="POST" class="row g-2 mb-3">
                <div class="col-md-3">
                    <select name="tenant_id" class="form-select" required>
                        <option value="">-- Select Tenant --</option>
                        <?php while($t = $tenants->fetch_assoc()): ?>
                            <option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['full_name']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <input type="text" name="payment_month" class="form-control" placeholder="Billing Month (e.g., December 2026)" required>
                </div>
                <div class="col-md-2">
                    <input type="number" step="0.01" name="amount" class="form-control" placeholder="Amount (e.g., 3500)" required>
                </div>
                <div class="col-md-2">
                    <select name="status" class="form-select" required>
                        <option value="Paid">Paid</option>
                        <option value="Unpaid">Unpaid</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" name="record_payment" class="btn btn-primary w-100">+ Save Payment</button>
                </div>
            </form>

            <table class="table table-bordered table-sm mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Tenant Name</th>
                        <th>Billing Month</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Date Paid</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($payments->num_rows > 0): ?>
                        <?php while($p = $payments->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($p['full_name']) ?></td>
                            <td><?= htmlspecialchars($p['payment_month']) ?></td>
                            <td>₱<?= number_format($p['amount'], 2) ?></td>
                            <td>
                                <span class="badge <?= $p['status'] == 'Paid' ? 'bg-success' : 'bg-warning text-dark' ?>">
                                    <?= $p['status'] ?>
                                </span>
                            </td>
                            <td><?= $p['date_paid'] ?? '---' ?></td>
                            <td>
                                <?php if ($p['status'] === 'Unpaid'): ?>
                                    <a href="?mark_paid=<?= $p['id'] ?>" class="btn btn-success btn-sm">Mark as Paid</a>
                                <?php else: ?>
                                    <span class="text-muted small">Completed</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="6" class="text-center text-muted">No payment records found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- MODULE 2: MAINTENANCE REQUEST HANDLING -->
    <div class="card shadow-sm">
        <div class="card-header bg-white fw-bold">2. Maintenance Request Handling</div>
        <div class="card-body">
            <table class="table table-bordered table-sm mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Tenant Name</th>
                        <th>Room</th>
                        <th>Issue Description</th>
                        <th>Date Submitted</th>
                        <th>Current Status</th>
                        <th>Update Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($requests->num_rows > 0): ?>
                        <?php while($req = $requests->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($req['full_name']) ?></td>
                            <td><?= htmlspecialchars($req['room_number']) ?></td>
                            <td><?= htmlspecialchars($req['issue_description']) ?></td>
                            <td><?= date('M d, Y', strtotime($req['created_at'])) ?></td>
                            <td>
                                <span class="badge <?= $req['status'] == 'Resolved' ? 'bg-success' : ($req['status'] == 'In Progress' ? 'bg-info text-dark' : 'bg-secondary') ?>">
                                    <?= $req['status'] ?>
                                </span>
                            </td>
                            <td>
                                <form method="POST" class="d-flex gap-1">
                                    <input type="hidden" name="req_id" value="<?= $req['id'] ?>">
                                    <select name="status" class="form-select form-select-sm">
                                        <option value="Pending" <?= $req['status'] == 'Pending' ? 'selected' : '' ?>>Pending</option>
                                        <option value="In Progress" <?= $req['status'] == 'In Progress' ? 'selected' : '' ?>>In Progress</option>
                                        <option value="Resolved" <?= $req['status'] == 'Resolved' ? 'selected' : '' ?>>Resolved</option>
                                    </select>
                                    <button type="submit" name="update_maintenance" class="btn btn-dark btn-sm">Update</button>
                                </form>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="6" class="text-center text-muted">No maintenance requests submitted yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>