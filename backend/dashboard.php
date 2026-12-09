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

// Fetch counts for dashboard widgets safely
try {
    // 1. Total Products Count
    $prod_stmt = $pdo->query("SELECT COUNT(*) FROM products");
    $total_products = $prod_stmt->fetchColumn();

    // 2. Total Customers Count
    $cust_stmt = $pdo->query("SELECT COUNT(*) FROM users");
    $total_customers = $cust_stmt->fetchColumn();

    // 3. Pending Orders Count
    $pending_stmt = $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'Pending'");
    $pending_orders = $pending_stmt->fetchColumn();

    // 4. Dispatched Orders Count
    $dispatch_stmt = $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'Dispatched'");
    $dispatched_orders = $dispatch_stmt->fetchColumn();

    // 5. Cancelled Orders Count
    $cancel_stmt = $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'Cancelled'");
    $cancelled_orders = $cancel_stmt->fetchColumn();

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
    <title>Admin Dashboard | CozaStore</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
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
                    <a href="dashboard.php" class="nav-link active"><i class="fa-solid fa-chart-pie me-3"></i>Dashboard</a>
                </li>
                <li>
                    <a href="manage_customers.php" class="nav-link"><i class="fa-solid fa-box-open me-3"></i>Manage Customers</a>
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

        <div class="main-content">
            <div class="d-flex justify-content-between align-items-center mb-5">
                <div>
                    <h1 class="fw-bold text-slate-800 m-0">Admin Dashboard</h1>
                    <p class="text-muted m-0 mt-1">Overview of store statistics and order system.</p>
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
                <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show mb-4" role="alert">
                    <?php echo $message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <div class="row g-4">
                <div class="col-xl-4 col-md-6">
                    <a href="manage_products.php" class="card-stat p-4 h-100">
                        <div class="d-flex align-items-center mb-3">
                            <div class="p-3 bg-primary bg-opacity-10 text-primary rounded-3 me-3">
                                <i class="fa-solid fa-box-open fs-3"></i>
                            </div>
                            <div>
                                <span class="text-muted fw-semibold d-block">Total Products</span>
                                <h2 class="fw-bold m-0 text-dark"><?php echo $total_products; ?> <span class="fs-6 fw-normal text-muted">Items</span></h2>
                            </div>
                        </div>
                    </a>
                </div>

                <div class="col-xl-4 col-md-6">
    <a href="manage_customers.php" class="card-stat p-4 h-100 text-decoration-none">
        <div class="d-flex align-items-center mb-3">
            <div class="p-3 bg-success bg-opacity-10 text-success rounded-3 me-3">
                <i class="fa-solid fa-users fs-3"></i>
            </div>
            <div>
                <span class="text-muted fw-semibold d-block">Total Customers</span>
                <h2 class="fw-bold m-0 text-dark"><?php echo $total_customers; ?> <span class="fs-6 fw-normal text-muted">Users</span></h2>
            </div>
        </div>
    </a>
</div>

                <div class="col-xl-4 col-md-6">
                    <a href="all_orders.php" class="card-stat p-4 h-100 border-start border-4 border-warning">
                        <div class="d-flex align-items-center mb-3">
                            <div class="p-3 bg-warning bg-opacity-10 text-warning rounded-3 me-3">
                                <i class="fa-solid fa-clock fs-3"></i>
                            </div>
                            <div>
                                <span class="text-muted fw-semibold d-block">Pending Orders</span>
                                <h2 class="fw-bold m-0 text-dark"><?php echo $pending_orders; ?> <span class="fs-6 fw-normal text-muted">Orders</span></h2>
                            </div>
                        </div>
                    </a>
                </div>

                <div class="col-xl-4 col-md-6">
                    <a href="all_orders.php" class="card-stat p-4 h-100 border-start border-4 border-success">
                        <div class="d-flex align-items-center mb-3">
                            <div class="p-3 bg-success bg-opacity-10 text-success rounded-3 me-3">
                                <i class="fa-solid fa-truck-fast fs-3"></i>
                            </div>
                            <div>
                                <span class="text-muted fw-semibold d-block">Dispatched Orders</span>
                                <h2 class="fw-bold m-0 text-dark"><?php echo $dispatched_orders; ?> <span class="fs-6 fw-normal text-muted">Orders</span></h2>
                            </div>
                        </div>
                    </a>
                </div>

                <div class="col-xl-4 col-md-6">
                    <a href="all_orders.php" class="card-stat p-4 h-100 border-start border-4 border-danger">
                        <div class="d-flex align-items-center mb-3">
                            <div class="p-3 bg-danger bg-opacity-10 text-danger rounded-3 me-3">
                                <i class="fa-solid fa-ban fs-3"></i>
                            </div>
                            <div>
                                <span class="text-muted fw-semibold d-block">Cancelled Orders</span>
                                <h2 class="fw-bold m-0 text-dark"><?php echo $cancelled_orders; ?> <span class="fs-6 fw-normal text-muted">Orders</span></h2>
                            </div>
                        </div>
                    </a>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>