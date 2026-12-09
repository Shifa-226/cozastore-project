<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once '../config/db.php';

// Enforce Admin Security Authentication
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$message = "";
$message_type = "";

// Handle Delete Coupon
if (isset($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    try {
        $stmt = $pdo->prepare("DELETE FROM coupons WHERE id = ?");
        $stmt->execute([$del_id]);
        $message = "Coupon deleted successfully!";
        $message_type = "success";
    } catch (PDOException $e) {
        $message = "Database Error: " . $e->getMessage();
        $message_type = "danger";
    }
}

// Handle Status Toggle (Active / Inactive)
if (isset($_GET['toggle'])) {
    $toggle_id = (int)$_GET['toggle'];
    try {
        $stmt = $pdo->prepare("UPDATE coupons SET status = IF(status = 1, 0, 1) WHERE id = ?");
        $stmt->execute([$toggle_id]);
        header("Location: add_coupon.php");
        exit();
    } catch (PDOException $e) {
        $message = "Database Error: " . $e->getMessage();
        $message_type = "danger";
    }
}

// Handle Add New Coupon
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_coupon'])) {
    $code           = strtoupper(trim($_POST['code'] ?? ''));
    $discount_type  = ($_POST['discount_type'] === 'fixed') ? 'fixed' : 'percent';
    $discount_value = (float)($_POST['discount_value'] ?? 0);
    $min_order      = (float)($_POST['min_order'] ?? 0);
    $expiry_date    = !empty($_POST['expiry_date']) ? $_POST['expiry_date'] : null;
    $status         = isset($_POST['status']) ? 1 : 0;

    if ($code !== '' && $discount_value > 0) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO coupons (code, discount_type, discount_value, min_order, expiry_date, status) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$code, $discount_type, $discount_value, $min_order, $expiry_date, $status]);
            $message = "Coupon <strong>" . htmlspecialchars($code) . "</strong> created successfully!";
            $message_type = "success";
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                $message = "Coupon code <strong>" . htmlspecialchars($code) . "</strong> already exists!";
                $message_type = "warning";
            } else {
                $message = "Database Error: " . $e->getMessage();
                $message_type = "danger";
            }
        }
    } else {
        $message = "Please enter a valid coupon code and discount amount.";
        $message_type = "warning";
    }
}

// Fetch all existing coupons
$coupons = [];
try {
    $coupons = $pdo->query("SELECT * FROM coupons ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $coupons = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Coupons | CozaStore Admin</title>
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
            background-color: #1e293b;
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
            background-color: #fff;
        }
    </style>
</head>
<body>
    <div class="d-flex">
        <!-- Sidebar -->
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
                    <a href="manage_customers.php" class="nav-link"><i class="fa-solid fa-users me-3"></i>Manage Customers</a>
                </li>
                <li>
                    <a href="manage_products.php" class="nav-link"><i class="fa-solid fa-box-open me-3"></i>Manage Products</a>
                </li>
                <li>
                    <a href="all_orders.php" class="nav-link"><i class="fa-solid fa-receipt me-3"></i>View Orders</a>
                </li>
                <li>
                    <a href="add_product.php" class="nav-link"><i class="fa-solid fa-circle-plus me-3"></i>Add Product</a>
                </li>
                <li>
                    <a href="subscribers.php" class="nav-link"><i class="fa-solid fa-envelope me-3"></i>Subscribers</a>
                </li>
                <li>
                    <a href="add_coupon.php" class="nav-link active"><i class="fa-solid fa-ticket me-3"></i>Manage Coupons</a>
                </li>
                <li>
                    <a href="add_color.php" class="nav-link"><i class="fa-solid fa-palette me-3"></i>Add New Color</a>
                </li>
                <li>
                    <a href="add_size.php" class="nav-link"><i class="fa-solid fa-ruler-combined me-3"></i>Add New Size</a>
                </li>
                <li>
                    <a href="delete_attribute.php" class="nav-link"><i class="fa-solid fa-trash-can me-3"></i>Delete Size and Color</a>
                </li>
            </ul>
            <hr class="text-muted">
            <ul class="nav nav-pills flex-column">
                <li>
                    <a href="logout.php" class="nav-link text-danger"><i class="fa-solid fa-arrow-right-from-bracket me-3"></i>Logout</a>
                </li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2><i class="fa-solid fa-ticket me-2"></i>Manage Coupons</h2>
                    <p class="text-muted m-0">Create discount codes and manage active store promotions.</p>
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

            <!-- Create Coupon Form -->
            <div class="card border-0 shadow-sm rounded-3 mb-4">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3">Create New Coupon</h5>
                    <form action="add_coupon.php" method="POST">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label for="code" class="form-label fw-bold">Coupon Code</label>
                                <input type="text" name="code" id="code" class="form-control text-uppercase" placeholder="e.g. WELCOME15" required>
                            </div>

                            <div class="col-md-4">
                                <label for="discount_type" class="form-label fw-bold">Discount Type</label>
                                <select name="discount_type" id="discount_type" class="form-select">
                                    <option value="percent">Percentage (%)</option>
                                    <option value="fixed">Fixed Amount ($)</option>
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label for="discount_value" class="form-label fw-bold">Discount Value</label>
                                <input type="number" name="discount_value" id="discount_value" class="form-control" step="0.01" min="0.01" placeholder="e.g. 15" required>
                            </div>

                            <div class="col-md-6">
                                <label for="min_order" class="form-label fw-bold">Minimum Order Amount ($)</label>
                                <input type="number" name="min_order" id="min_order" class="form-control" step="0.01" min="0" value="0.00">
                            </div>

                            <div class="col-md-6">
                                <label for="expiry_date" class="form-label fw-bold">Expiry Date (Optional)</label>
                                <input type="date" name="expiry_date" id="expiry_date" class="form-control">
                            </div>

                            <div class="col-12">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="status" id="status" value="1" checked>
                                    <label class="form-check-label fw-bold" for="status">Active (Usable at checkout immediately)</label>
                                </div>
                            </div>

                            <div class="col-12 mt-3">
                                <button type="submit" name="save_coupon" class="btn btn-dark px-4">
                                    <i class="fa-solid fa-plus me-2"></i>Create Coupon
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Existing Coupons Table -->
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3">Existing Coupons</h5>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Code</th>
                                    <th>Discount</th>
                                    <th>Min. Order</th>
                                    <th>Expiry Date</th>
                                    <th>Status</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($coupons)): ?>
                                    <?php foreach ($coupons as $c): ?>
                                        <tr>
                                            <td class="fw-bold font-monospace"><?php echo htmlspecialchars($c['code']); ?></td>
                                            <td>
                                                <?php echo ($c['discount_type'] === 'percent') 
                                                    ? number_format($c['discount_value'], 0) . '% OFF' 
                                                    : '$' . number_format($c['discount_value'], 2) . ' OFF'; ?>
                                            </td>
                                            <td>$<?php echo number_format($c['min_order'], 2); ?></td>
                                            <td><?php echo !empty($c['expiry_date']) ? htmlspecialchars($c['expiry_date']) : 'No Expiry'; ?></td>
                                            <td>
                                                <a href="add_coupon.php?toggle=<?php echo $c['id']; ?>" class="badge text-decoration-none <?php echo $c['status'] ? 'bg-success' : 'bg-secondary'; ?>">
                                                    <?php echo $c['status'] ? 'Active' : 'Inactive'; ?>
                                                </a>
                                            </td>
                                            <td class="text-end">
                                                <a href="add_coupon.php?delete=<?php echo $c['id']; ?>" onclick="return confirm('Delete this coupon?');" class="btn btn-sm btn-outline-danger">
                                                    <i class="fa-solid fa-trash"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-4">No coupons created yet.</td>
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