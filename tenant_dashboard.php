<?php
// tenant_dashboard.php - Tenant Homepage and Key Modules (Room & Billing Status, Maintenance Request Submission)
require_once 'config.php';

// Access control: Ensure only users with the 'tenant' role can access this page
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'tenant') {
    header("Location: index.php");
    exit();
}

$tenant_id = $_SESSION['user_id'];
$msg = "";

// Fetch tenant's assigned room information
$user_query = $conn->query("SELECT users.*, rooms.room_number, rooms.capacity, rooms.monthly_rate 
                            FROM users 
                            LEFT JOIN rooms ON users.room_id = rooms.id 
                            WHERE users.id = $tenant_id");
$tenant_info = $user_query->fetch_assoc();

// MODULE 2 LOGIC: Submit a new maintenance request
if (isset($_POST['submit_request'])) {
    $room_number = $tenant_info['room_number'] ?? 'Unassigned';
    $issue_description = trim($_POST['issue_description']);

    $stmt = $conn->prepare("INSERT INTO maintenance_requests (tenant_id, room_number, issue_description) VALUES (?, ?, ?)");
    $stmt->bind_param("iss", $tenant_id, $room_number, $issue_description);
    if ($stmt->execute()) {
        $msg = "Maintenance request submitted successfully!";
    }
}

// Fetch tenant's payment history and submitted maintenance requests
$payments = $conn->query("SELECT * FROM payments WHERE tenant_id = $tenant_id ORDER BY id DESC");
$requests = $conn->query("SELECT * FROM maintenance_requests WHERE tenant_id = $tenant_id ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Tenant Dashboard - Dormitory Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-dark bg-success px-4">
    <span class="navbar-brand mb-0 h1">Tenant Portal - Dormitory System</span>
    <div class="text-white">
        Welcome, <strong><?= htmlspecialchars($_SESSION['full_name']) ?></strong> | 
        <a href="logout.php" class="btn btn-sm btn-outline-light ms-2">Logout</a>
    </div>
</nav>

<div class="container my-4">
    <?php if ($msg): ?>
        <div class="alert alert-success"><?= $msg ?></div>
    <?php endif; ?>

    <!-- MODULE 1: MY ROOM & BILLING STATUS -->
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white fw-bold">1. My Room & Billing Status</div>
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-md-4">
                    <div class="p-3 border rounded bg-white">
                        <small class="text-muted">Assigned Room</small>
                        <h5 class="mb-0"><?= $tenant_info['room_number'] ? htmlspecialchars($tenant_info['room_number']) : 'Not Assigned' ?></h5>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="p-3 border rounded bg-white">
                        <small class="text-muted">Room Capacity</small>
                        <h5 class="mb-0"><?= $tenant_info['capacity'] ? $tenant_info['capacity'] . ' Persons' : 'N/A' ?></h5>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="p-3 border rounded bg-white">
                        <small class="text-muted">Monthly Rent Rate</small>
                        <h5 class="mb-0"><?= $tenant_info['monthly_rate'] ? '₱' . number_format($tenant_info['monthly_rate'], 2) : 'N/A' ?></h5>
                    </div>
                </div>
            </div>

            <h6 class="fw-bold">My Payment History</h6>
            <table class="table table-bordered table-sm mb-0">
                <thead class="table-light">
                    <tr>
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
                            <td><?= htmlspecialchars($p['payment_month']) ?></td>
                            <td>₱<?= number_format($p['amount'], 2) ?></td>
                            <td>
                                <span class="badge <?= $p['status'] == 'Paid' ? 'bg-success' : 'bg-warning text-dark' ?>">
                                    <?= $p['status'] ?>
                                </span>
                            </td>
                            <td><?= $p['date_paid'] ?? '---' ?></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="4" class="text-center text-muted">No billing records found yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- MODULE 2: SUBMIT MAINTENANCE REQUEST -->
    <div class="card shadow-sm">
        <div class="card-header bg-white fw-bold">2. Submit Maintenance Request</div>
        <div class="card-body">
            <form method="POST" class="mb-3">
                <div class="mb-2">
                    <label class="form-label">Describe the issue in your room (e.g., broken faucet, busted light bulb):</label>
                    <textarea name="issue_description" class="form-control" rows="2" required placeholder="Type your maintenance concern here..."></textarea>
                </div>
                <button type="submit" name="submit_request" class="btn btn-success">Submit Request</button>
            </form>

            <h6 class="fw-bold">My Submitted Requests</h6>
            <table class="table table-bordered table-sm mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Room</th>
                        <th>Issue Description</th>
                        <th>Date Submitted</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($requests->num_rows > 0): ?>
                        <?php while($req = $requests->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($req['room_number']) ?></td>
                            <td><?= htmlspecialchars($req['issue_description']) ?></td>
                            <td><?= date('M d, Y', strtotime($req['created_at'])) ?></td>
                            <td>
                                <span class="badge <?= $req['status'] == 'Resolved' ? 'bg-success' : ($req['status'] == 'In Progress' ? 'bg-info text-dark' : 'bg-secondary') ?>">
                                    <?= $req['status'] ?>
                                </span>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="4" class="text-center text-muted">You have not submitted any maintenance requests.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>