<?php
session_start();
require_once '../config/db.php';

// Enforce admin security
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$message = "";
$message_type = "";

// Process order status transitions
if (isset($_GET['action']) && isset($_GET['id'])) {
    $action = $_GET['action'];
    $order_id = intval($_GET['id']);

    try {
        $pdo->beginTransaction();
        
        if ($action === 'dispatch') {
            $stmt = $pdo->prepare("UPDATE orders SET status = 'Dispatched', dispatched_at = NOW() WHERE id = :id");
            $stmt->execute(['id' => $order_id]);
            $message = "Order successfully marked as Dispatched.";
        } elseif ($action === 'cancel') {
            $stmt = $pdo->prepare("UPDATE orders SET status = 'Cancelled', cancelled_at = NOW() WHERE id = :id");
            $stmt->execute(['id' => $order_id]);
            $message = "Order successfully marked as Cancelled.";
        }
        
        $pdo->commit();
        $message_type = "success";
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $message = "Error updating order status: " . $e->getMessage();
        $message_type = "danger";
    }
}

// Fetch orders grouped by status categories specified in the PDF
try {
    $stmt_pending = $pdo->query("SELECT o.*, u.first_name, u.last_name FROM orders o JOIN users u ON o.user_id = u.id WHERE o.status = 'Pending' ORDER BY o.created_at DESC");
    $pending_orders = $stmt_pending->fetchAll(PDO::FETCH_ASSOC);

    $stmt_dispatched = $pdo->query("SELECT o.*, u.first_name, u.last_name FROM orders o JOIN users u ON o.user_id = u.id WHERE o.status = 'Dispatched' ORDER BY o.dispatched_at DESC");
    $dispatched_orders = $stmt_dispatched->fetchAll(PDO::FETCH_ASSOC);

    $stmt_cancelled = $pdo->query("SELECT o.*, u.first_name, u.last_name FROM orders o JOIN users u ON o.user_id = u.id WHERE o.status = 'Cancelled' ORDER BY o.cancelled_at DESC");
    $cancelled_orders = $stmt_cancelled->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $message = "Database Error: " . $e->getMessage();
    $message_type = "danger";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Management | Admin Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            background-color: #f8f9fa;
        }
        .sidebar {
            width: 260px;
            min-height: 100vh;
            background-color: #1e293b; /* Premium slate color */
            box-shadow: 4px 0 10px rgba(0,0,0,0.05);
        }
        .sidebar .nav-link {
            color: #94a3b8;
            padding: 10px 18px;
            border-radius: 8px;
            margin-bottom: 4px;
            font-weight: 500;
            font-size: 0.95rem;
            transition: all 0.2s ease;
            text-decoration: none;
            display: block;
        }
        .sidebar .nav-link:hover {
            color: #fff;
            background-color: rgba(255,255,255,0.05);
        }
        .sidebar .nav-link.active {
            background-color: #3b82f6 !important;
            color: #fff !important;
        }
        .main-content {
            flex: 1;
            background-color: #f8fafc;
            padding: 3rem;
        }
        .card-stat {
            border: none;
            border-radius: 12px;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05), 0 2px 4px -1px rgba(0,0,0,0.03);
            transition: transform 0.2s ease;
            background-color: #fff;
            color: inherit; 
            text-decoration: none; 
            display: block;
        }
        .card-stat:hover {
            transform: translateY(-2px);
        }
    </style>
</head>
<body>
    <div class="d-flex">
        <div class="sidebar p-4 d-flex flex-column text-white">
            <div class="d-flex align-items-center mb-4 px-2">
                <i class="fa-solid fa-store text-primary fs-4 me-3"></i>
                <h4 class="m-0 fw-bold tracking-tight">CozaStore</h4>
            </div>
            <span class="text-uppercase text-muted px-2 mb-2 d-block" style="font-size: 10px; font-weight: 700; letter-spacing: 1px;">Core Menu</span>
            <ul class="nav nav-pills flex-column mb-3">
                <li class="nav-item">
                    <a href="dashboard.php" class="nav-link"><i class="fa-solid fa-chart-pie me-3"></i>Dashboard</a>
                </li>
                <li>
                    <a href="manage_customers.php" class="nav-link"><i class="fa-solid fa-box-open me-3"></i>Manage Customers</a>
                </li>
                <li>
                    <a href="manage_products.php" class="nav-link"><i class="fa-solid fa-box-open me-3"></i>Manage Products</a>
                </li>
                <li>
                    <a href="all_orders.php" class="nav-link active"><i class="fa-solid fa-receipt me-3"></i>View Orders</a>
                </li>
                <li>
                    <a href="subscribers.php" class="nav-link"><i class="fa-solid fa-envelope me-3"></i>Subscribers</a>
                </li>
                <li>
                   <a href="add_coupon.php" class="nav-link"><i class="fa-solid fa-ticket me-3"></i>Manage Coupons</a>
                </li>
                <li>
                    <a href="add_product.php" class="nav-link"><i class="fa-solid fa-circle-plus me-3"></i>Add Product</a>
                </li>
                <li>
                    <a href="add_color.php" class="nav-link"><i class="fa-solid fa-palette me-3"></i>Add New Color</a>
                </li>
                <li>
                    <a href="add_size.php" class="nav-link"><i class="fa-solid fa-ruler-combined me-3"></i>Add New Size</a>
                </li>
                <li>
                    <a href="delete_attribute.php" class="nav-link"><i class="fa-solid fa-palette me-3"></i>Delete Size and Color</a>
                </li>
            </ul>
            <hr class="text-muted">
            <ul class="nav nav-pills flex-column">
                <li>
                    <a href="logout.php" class="nav-link text-danger"><i class="fa-solid fa-arrow-right-from-bracket me-3"></i>Logout</a>
                </li>
            </ul>
        </div>

        <div class="main-content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2>Order Management System</h2>
                    <p class="text-muted m-0">Fulfill pending customer orders and review order history logs.</p>
                </div>
                <div class="card card-stat p-3" style="min-width: 200px;">
                    <div class="d-flex align-items-center">
                        <div class="p-3 bg-info bg-opacity-10 text-info rounded-3 me-3">
                            <i class="fa-solid fa-user-shield fs-4"></i>
                        </div>
                        <div>
                            <span class="text-muted d-block small fw-medium">Active Operator</span>
                            <h4 class="fw-bold m-0 mt-1 text-truncate" style="max-width: 160px; font-size:1.1rem;"><?php echo htmlspecialchars($_SESSION['admin_name'] ?? 'Admin'); ?></h4>
                        </div>
                    </div>
                </div>
            </div>

            <?php if (!empty($message)): ?>
                <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
                    <?php echo $message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <ul class="nav nav-tabs mb-4" id="orderTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active fw-bold text-warning" id="pending-tab" data-bs-toggle="tab" data-bs-target="#pending" type="button" role="tab"><i class="fa-solid fa-clock me-2"></i>Pending Orders (<?php echo count($pending_orders); ?>)</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link fw-bold text-success" id="dispatched-tab" data-bs-toggle="tab" data-bs-target="#dispatched" type="button" role="tab"><i class="fa-solid fa-truck-fast me-2"></i>Dispatched (<?php echo count($dispatched_orders); ?>)</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link fw-bold text-danger" id="cancelled-tab" data-bs-toggle="tab" data-bs-target="#cancelled" type="button" role="tab"><i class="fa-solid fa-ban me-2"></i>Cancelled (<?php echo count($cancelled_orders); ?>)</button>
                </li>
            </ul>

            <div class="tab-content" id="orderTabsContent">
                <div class="tab-pane fade show active" id="pending" role="tabpanel">
                    <div class="card shadow-sm border-0 rounded-3">
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table align-middle mb-0 table-hover">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>Order Number</th>
                                            <th>Customer</th>
                                            <th>Amount</th>
                                            <th>Date Placed</th>
                                            <th class="text-end pe-4">Fulfillment Operations</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (!empty($pending_orders)): ?>
                                            <?php foreach ($pending_orders as $o): ?>
                                                <tr>
                                                    <td class="fw-bold"><code><?php echo htmlspecialchars($o['order_number']); ?></code></td>
                                                    <td><?php echo htmlspecialchars($o['first_name'] . ' ' . $o['last_name']); ?></td>
                                                    <td class="fw-bold">$<?php echo number_format($o['total_amount'], 2); ?></td>
                                                    <td><?php echo date('M d, Y H:i', strtotime($o['created_at'])); ?></td>
                                                    <td class="text-end pe-4">
                                                        <a href="order_details.php?id=<?php echo $o['id']; ?>" class="btn btn-sm btn-outline-dark me-1"><i class="fa-regular fa-eye"></i> View Items</a>
                                                        <a href="all_orders.php?action=dispatch&id=<?php echo $o['id']; ?>" class="btn btn-sm btn-success me-1" onclick="return confirm('Dispatch this order?')"><i class="fa-solid fa-truck"></i> Dispatch</a>
                                                        <a href="all_orders.php?action=cancel&id=<?php echo $o['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Cancel this order?')"><i class="fa-solid fa-ban"></i> Cancel</a>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr><td colspan="5" class="text-center py-5 text-muted">No pending orders awaiting fulfillment.</td></tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="tab-pane fade" id="dispatched" role="tabpanel">
                    <div class="card shadow-sm border-0 rounded-3">
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table align-middle mb-0 table-hover">
                                    <thead class="table-success">
                                        <tr>
                                            <th>Order Number</th>
                                            <th>Customer</th>
                                            <th>Amount</th>
                                            <th>Dispatched At</th>
                                            <th class="text-end pe-4">Details</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (!empty($dispatched_orders)): ?>
                                            <?php foreach ($dispatched_orders as $o): ?>
                                                <tr>
                                                    <td class="fw-bold"><code><?php echo htmlspecialchars($o['order_number']); ?></code></td>
                                                    <td><?php echo htmlspecialchars($o['first_name'] . ' ' . $o['last_name']); ?></td>
                                                    <td class="fw-bold">$<?php echo number_format($o['total_amount'], 2); ?></td>
                                                    <td><?php echo date('M d, Y H:i', strtotime($o['dispatched_at'])); ?></td>
                                                    <td class="text-end pe-4">
                                                        <a href="order_details.php?id=<?php echo $o['id']; ?>" class="btn btn-sm btn-outline-success"><i class="fa-regular fa-eye"></i> View</a>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr><td colspan="5" class="text-center py-5 text-muted">No dispatched orders found.</td></tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="tab-pane fade" id="cancelled" role="tabpanel">
                    <div class="card shadow-sm border-0 rounded-3">
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table align-middle mb-0 table-hover">
                                    <thead class="table-danger">
                                        <tr>
                                            <th>Order Number</th>
                                            <th>Customer</th>
                                            <th>Amount</th>
                                            <th>Cancelled At</th>
                                            <th class="text-end pe-4">Details</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (!empty($cancelled_orders)): ?>
                                            <?php foreach ($cancelled_orders as $o): ?>
                                                <tr>
                                                    <td class="fw-bold"><code><?php echo htmlspecialchars($o['order_number']); ?></code></td>
                                                    <td><?php echo htmlspecialchars($o['first_name'] . ' ' . $o['last_name']); ?></td>
                                                    <td class="fw-bold">$<?php echo number_format($o['total_amount'], 2); ?></td>
                                                    <td><?php echo date('M d, Y H:i', strtotime($o['cancelled_at'])); ?></td>
                                                    <td class="text-end pe-4">
                                                        <a href="order_details.php?id=<?php echo $o['id']; ?>" class="btn btn-sm btn-outline-danger"><i class="fa-regular fa-eye"></i> View</a>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr><td colspan="5" class="text-center py-5 text-muted">No cancelled orders found.</td></tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>