<?php
session_start();
require_once '../config/db.php';

// Enforce authentication: if not logged in, redirect to login page
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

try {
    // Fetch logged-in user details from the users table
    $stmt = $pdo->prepare("SELECT first_name, last_name, email, mobile, created_at FROM users WHERE id = :id");
    $stmt->execute(['id' => $user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // Fetch user's saved delivery addresses
    $addr_stmt = $pdo->prepare("SELECT id, full_name, mobile, address1, address2, city, state, pincode, is_default FROM addresses WHERE user_id = :user_id");
    $addr_stmt->execute(['user_id' => $user_id]);
    $addresses = $addr_stmt->fetchAll(PDO::FETCH_ASSOC);

    // Fetch user's order history
    $order_stmt = $pdo->prepare("SELECT id, order_number, total_amount, status, created_at FROM orders WHERE user_id = :user_id ORDER BY created_at DESC");
    $order_stmt->execute(['user_id' => $user_id]);
    $orders = $order_stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - CozaStore</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f4f6f9; font-family: Poppins, sans-serif; }
        .profile-card { background: #fff; border-radius: 10px; border: none; box-shadow: 0 2px 4px rgba(0,0,0,0.05); }
    </style>
</head>
<body class="py-5">

<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="fw-bold">My Account Profile</h3>
        <a href="../frontend/php/index.php" class="btn btn-outline-dark"><i class="fa-solid fa-home me-2"></i>Back to Store</a>
    </div>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="profile-card p-4 text-center mb-4">
                <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-inline-flex p-4 mb-3 fs-1">
                    <i class="fa-solid fa-user"></i>
                </div>
                <h5 class="fw-bold mb-1"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></h5>
                <p class="text-muted small mb-3"><?php echo htmlspecialchars($user['email']); ?></p>
                <div class="border-top pt-3 text-start small">
                    <p class="mb-1"><i class="fa-solid fa-phone me-2 text-muted"></i> <strong>Mobile:</strong> <?php echo htmlspecialchars($user['mobile'] ?? 'N/A'); ?></p>
                    <p class="mb-0"><i class="fa-solid fa-calendar me-2 text-muted"></i> <strong>Joined:</strong> <?php echo date('d M Y', strtotime($user['created_at'])); ?></p>
                </div>
                <div class="mt-4">
                    <a href="../frontend/php/logout.php" class="btn btn-danger btn-sm w-100"><i class="fa-solid fa-right-from-bracket me-2"></i>Sign Out</a>
                </div>
            </div>

            <div class="profile-card p-4">
                <h6 class="fw-bold mb-3 border-bottom pb-2"><i class="fa-solid fa-location-dot me-2"></i>Saved Addresses</h6>
                <?php if (!empty($addresses)): ?>
                    <?php foreach ($addresses as $addr): ?>
                        <div class="border rounded p-3 mb-3 bg-light position-relative small">
                            <?php if (isset($addr['is_default']) && $addr['is_default'] == 1): ?>
                                <span class="badge bg-success position-absolute top-0 end-0 m-2">Default</span>
                            <?php endif; ?>
                            <p class="mb-1 fw-bold"><?php echo htmlspecialchars($addr['full_name']); ?></p>
                            <p class="mb-1 text-muted"><i class="fa-solid fa-phone me-1"></i> <?php echo htmlspecialchars($addr['mobile']); ?></p>
                            <p class="mb-1"><?php echo htmlspecialchars($addr['address1'] . ', ' . $addr['address2']); ?></p>
                            <p class="mb-0"><?php echo htmlspecialchars($addr['city'] . ', ' . $addr['state'] . ' - ' . $addr['pincode']); ?></p>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-muted text-center small mb-0">No saved delivery addresses found.</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="profile-card p-4 h-100">
                <h5 class="fw-bold mb-3"><i class="fa-solid fa-receipt me-2"></i>Order Purchases History</h5>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light small">
                            <tr>
                                <th>Order #</th>
                                <th>Date Placed</th>
                                <th>Grand Total</th>
                                <th class="text-center">Lifecycle Status</th>
                            </tr>
                        </thead>
                        <tbody class="small">
                            <?php if (!empty($orders)): ?>
                                <?php foreach ($orders as $ord): ?>
                                    <tr>
                                        <td class="fw-bold text-dark">#<?php echo htmlspecialchars($ord['order_number']); ?></td>
                                        <td class="text-muted"><?php echo date('d M Y, h:i A', strtotime($ord['created_at'])); ?></td>
                                        <td class="fw-semibold text-success">$<?php echo number_format($ord['total_amount'], 2); ?></td>
                                        <td class="text-center">
                                            <?php 
                                                $badge = 'bg-secondary';
                                                if ($ord['status'] == 'Pending') $badge = 'bg-warning text-dark';
                                                if ($ord['status'] == 'Dispatched') $badge = 'bg-success';
                                                if ($ord['status'] == 'Cancelled') $badge = 'bg-danger';
                                            ?>
                                            <span class="badge <?php echo $badge; ?>"><?php echo htmlspecialchars($ord['status']); ?></span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center py-5 text-muted">You have not placed any orders yet.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>