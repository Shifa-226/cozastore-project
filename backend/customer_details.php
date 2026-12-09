<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

require_once '../config/db.php';

$customer_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$customer_id) {
    header("Location: manage_customers.php");
    exit();
}

try {
    $user_stmt = $pdo->prepare("SELECT id, first_name, last_name, email, mobile, created_at FROM users WHERE id = :id");
    $user_stmt->execute(['id' => $customer_id]);
    $customer = $user_stmt->fetch(PDO::FETCH_ASSOC);

    if (!$customer) {
        header("Location: manage_customers.php");
        exit();
    }

    $addr_stmt = $pdo->prepare("SELECT id, full_name, mobile, address1, address2, city, state, pincode FROM addresses WHERE user_id = :user_id");
    $addr_stmt->execute(['user_id' => $customer_id]);
    $addresses = $addr_stmt->fetchAll(PDO::FETCH_ASSOC);

    $order_stmt = $pdo->prepare("SELECT id, order_number, total_amount, status, created_at FROM orders WHERE user_id = :user_id ORDER BY created_at DESC");
    $order_stmt->execute(['user_id' => $customer_id]);
    $orders = $order_stmt->fetchAll(PDO::FETCH_ASSOC);

    // Calculate Summary Stats
    $total_spent = 0;
    $order_count = count($orders);
    $pending_count = 0;
    
    foreach ($orders as $ord) {
        $total_spent += $ord['total_amount'];
        if ($ord['status'] === 'Pending') {
            $pending_count++;
        }
    }

} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Profile | <?php echo htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            background-color: #f8fafc;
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
        .main-grid {
            display: grid;
            grid-template-columns: 320px 1fr;
            gap: 1.5rem;
        }
        @media (max-width: 992px) {
            .main-grid {
                grid-template-columns: 1fr;
            }
        }
        .panel-card {
            background: #ffffff;
            border: 0;
            border-radius: 12px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03);
            transition: transform 0.2s ease;
        }
        .avatar-circle {
            width: 80px;
            height: 80px;
            background: #e0e7ff;
            color: #4f46e5;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            border-radius: 50%;
            margin: 0 auto 1rem;
        }
        .stat-box {
            background: #f8fafc;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            padding: 1rem;
            text-align: center;
        }
        .table-hover tbody tr:hover {
            background-color: #f8fafc;
        }
        .badge-status {
            font-size: 0.85rem;
            padding: 0.4em 0.8em;
            font-weight: 600;
            border-radius: 30px;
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
                    <a href="manage_customers.php" class="nav-link active"><i class="fa-solid fa-box-open me-3"></i>Manage Customers</a>
                </li>
                <li>
                    <a href="manage_products.php" class="nav-link"><i class="fa-solid fa-box-open me-3"></i>Manage Products</a>
                </li>
                <li>
                    <a href="all_orders.php" class="nav-link"><i class="fa-solid fa-receipt me-3"></i>View Orders</a>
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

<div class="py-4">

<div class="container-xl px-4">
    <div class="d-flex justify-content-between align-items-center mb-4 bg-white p-3 rounded-3 shadow-sm border">
        <div>
            <h4 class="fw-bold text-dark mb-0">Customer Overview Details</h4>
            <small class="text-muted">Viewing Account Profile Panel</small>
        </div>
        <a href="manage_customers.php" class="btn btn-outline-dark">
            <i class="fa-solid fa-arrow-left me-2"></i> Back to Customers
        </a>
    </div>

    <div class="main-grid">
        <div class="d-flex flex-column gap-4">
            <div class="panel-card p-4 text-center">
                <div class="avatar-circle">
                    <i class="fa-solid fa-user"></i>
                </div>
                <h5 class="fw-bold text-dark mb-1"><?php echo htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']); ?></h5>
                <p class="text-muted small mb-3"><?php echo htmlspecialchars($customer['email']); ?></p>
                
                <div class="d-flex justify-content-center gap-2 border-top pt-3">
                    <div class="w-50 border-end">
                        <small class="text-muted d-block">Mobile</small>
                        <span class="fw-semibold text-dark small"><?php echo htmlspecialchars($customer['mobile'] ?? 'N/A'); ?></span>
                    </div>
                    <div class="w-50">
                        <small class="text-muted d-block">Joined Date</small>
                        <span class="fw-semibold text-dark small"><?php echo date('d M Y', strtotime($customer['created_at'])); ?></span>
                    </div>
                </div>
            </div>

            <div class="panel-card p-4">
                <h6 class="fw-bold text-dark mb-3"><i class="fa-solid fa-chart-line me-2"></i> Customer's Orders Details</h6>
                <div class="d-flex gap-2">
                    <div class="stat-box flex-fill">
                        <span class="d-block text-muted small">Total Spent</span>
                        <span class="h5 fw-bold text-success mb-0">$<?php echo number_format($total_spent, 2); ?></span>
                    </div>
                    <div class="stat-box flex-fill">
                        <span class="d-block text-muted small">Orders Placed</span>
                        <span class="h5 fw-bold text-dark mb-0"><?php echo $order_count; ?></span>
                    </div>
                    <div class="stat-box flex-fill">
                        <span class="d-block text-muted small">Pending</span>
                        <span class="h5 fw-bold text-warning mb-0"><?php echo $pending_count; ?></span>
                    </div>
                </div>
            </div>

            <div class="panel-card p-4">
                <h6 class="fw-bold text-dark mb-3 border-bottom pb-2"><i class="fa-solid fa-location-dot me-2"></i> Delivery Address Book</h6>
                <?php if (!empty($addresses)): ?>
                    <?php foreach ($addresses as $addr): ?>
                        <div class="bg-light rounded-3 p-3 mb-3 position-relative border border-opacity-50">
                            <?php if (isset($addr['is_default']) && $addr['is_default'] == 1): ?>
                               <span class="badge bg-success position-absolute top-0 end-0 m-2">Default</span>
                            <?php endif; ?>
                            <p class="mb-1 fw-bold text-dark small"><?php echo htmlspecialchars($addr['full_name']); ?></p>
                            <p class="mb-1 text-muted small"><i class="fa-solid fa-phone me-1"></i> <?php echo htmlspecialchars($addr['mobile']); ?></p>
                            <p class="mb-1 text-muted small">
                                <?php 
                                echo htmlspecialchars($addr['address1']);
                                if (!empty($addr['address2'])) echo ', ' . htmlspecialchars($addr['address2']);
                                ?>
                            </p>
                            <p class="mb-0 text-muted small">
                                <?php echo htmlspecialchars($addr['city']) . ', ' . htmlspecialchars($addr['state']) . ' - ' . htmlspecialchars($addr['pincode']); ?>
                            </p>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="text-center py-4 text-muted">
                        <i class="fa-solid fa-house-laptop d-block fs-2 mb-2 opacity-50"></i>
                        <small>No delivery addresses recorded.</small>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="panel-card p-4">
            <h5 class="fw-bold text-dark mb-3"><i class="fa-solid fa-receipt me-2"></i> Client Order Register</h5>
            
            <div class="table-responsive">
                <table class="table align-middle mb-0 table-hover border">
                    <thead class="table-light text-uppercase fs-7">
                        <tr>
                            <th class="ps-3">Order Number</th>
                            <th>Date Ordered</th>
                            <th>Value</th>
                            <th class="text-center">Lifecycle Status</th>
                            <th class="text-end pe-3">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($orders)): ?>
                            <?php foreach ($orders as $ord): ?>
                                <tr>
                                    <td class="ps-3 fw-bold text-dark">#<?php echo htmlspecialchars($ord['order_number']); ?></td>
                                    <td class="text-muted small"><?php echo date('d M Y, h:i A', strtotime($ord['created_at'])); ?></td>
                                    <td class="fw-semibold text-success">$<?php echo number_format($ord['total_amount'], 2); ?></td>
                                    <td class="text-center">
                                        <?php 
                                            $badge = 'bg-secondary';
                                            if ($ord['status'] == 'Pending') $badge = 'bg-warning text-dark';
                                            if ($ord['status'] == 'Dispatched') $badge = 'bg-success';
                                            if ($ord['status'] == 'Cancelled') $badge = 'bg-danger';
                                        ?>
                                        <span class="badge badge-status <?php echo $badge; ?>"><?php echo $ord['status']; ?></span>
                                    </td>
                                    <td class="text-end pe-3">
                                        <a href="order_details.php?id=<?php echo $ord['id']; ?>" class="btn btn-sm btn-outline-dark"><i class="fa-regular fa-eye me-1"></i> Details</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center py-5 text-muted">
                                    <i class="fa-solid fa-basket-shopping d-block display-5 mb-3 opacity-25"></i>
                                    <p class="mb-0 fw-semibold">This customer has not placed any orders yet.</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>