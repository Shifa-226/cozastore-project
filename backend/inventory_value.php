<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

require_once '../config/db.php';

try {
    $stmt = $pdo->query("SELECT id, name, sku, price FROM products ORDER BY id DESC");
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $total_value = 0;
    foreach ($products as $prod) {
        $total_value += $prod['price'];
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
    <title>Inventory Valuation Breakdown | CozaStore</title>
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
            background-color: #f8fafc;
            padding: 3rem;
        }
        .calculation-card {
            background: #ffffff;
            border-radius: 12px;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
            border: 1px solid #e2e8f0;
        }
        .table th {
            background-color: #f1f5f9;
            color: #475569;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 0.5px;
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
                <a href="manage_products.php" class="nav-link"><i class="fa-solid fa-box-open me-3"></i>Manage Products</a>
            </li>
            <li>
                <a href="../customer/my-orders.php" class="nav-link"><i class="fa-solid fa-receipt me-3"></i>View Orders</a>
            </li>
            <li>
                <a href="subscribers.php" class="nav-link"><i class="fa-solid fa-envelope me-3"></i>Subscribers</a>
            </li>
            <li>
                <a href="add_coupon.php" class="nav-link"><i class="fa-solid fa-ticket me-3"></i>Manage Coupons</a>
            </li>
            <li>
                <a href="add_product.php" class="nav-link"><i class="fa-solid fa-circle-plus me-2"></i>Add Product</a>
            </li>
            <li>
                <a href="manage_size&color.php" class="nav-link"><i class="fa-solid fa-list me-2"></i>Manage Attributes</a>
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
        <div class="mb-4">
            <h2 class="fw-bold text-slate-800 mb-1">Accumulated Inventory Calculation</h2>
            <p class="text-muted small m-0">Detailed list of all catalog items contributing to the inventory sum.</p>
        </div>

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="calculation-card p-4">
                    <h5 class="fw-bold mb-3 text-secondary">Product Price List</h5>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>SKU</th>
                                    <th class="text-end">Price</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($products)): ?>
                                    <?php foreach ($products as $prod): ?>
                                        <tr>
                                            <td class="fw-semibold"><?php echo htmlspecialchars($prod['name']); ?></td>
                                            <td><span class="badge bg-light text-dark border font-monospace"><?php echo htmlspecialchars($prod['sku'] ?? 'N/A'); ?></span></td>
                                            <td class="text-end fw-bold">$<?php echo number_format($prod['price'], 2); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="3" class="text-center py-4 text-muted">No products found.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card border-0 rounded-4 shadow-sm bg-success text-white p-4 mb-4">
                    <div class="card-body p-0">
                        <div class="mb-3 opacity-75">
                            <i class="fa-solid fa-calculator fs-2"></i>
                        </div>
                        <span class="d-block mb-1 opacity-75 fw-medium">Summation Formula</span>
                        <h6 class="font-monospace small mb-3">∑ Price<sub>product(1...n)</sub></h6>
                        <hr class="opacity-50">
                        <span class="d-block small opacity-75 mb-1">Total Accumulated Value</span>
                        <h2 class="fw-bold mb-0">$<?php echo number_format($total_value, 2); ?></h2>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>