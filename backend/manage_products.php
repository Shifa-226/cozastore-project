<?php
// Force error reporting to display on the screen
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

// Relative path adjusted to find your database configuration file from the admin/ folder
require_once '../config/db.php';

// Enforce Admin Security Authentication
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$message = "";
$message_type = "";

// Process Deletion Requests Safely via URL GET Parameter
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);

    try {
        // Wrap deletion in a database transaction to prevent broken relation records
        $pdo->beginTransaction();

        // 1. Remove the image file from uploads directory to keep server clean
        $imgQuery = $pdo->prepare("SELECT image FROM products WHERE id = :id");
        $imgQuery->execute(['id' => $delete_id]);
        $prodImg = $imgQuery->fetch(PDO::FETCH_ASSOC);

        if ($prodImg && !empty($prodImg['image'])) {
            $file_path = "../uploads/products/" . $prodImg['image'];
            if (file_exists($file_path)) {
                unlink($file_path);
            }
        }

        // 2. Delete child relations first to satisfy foreign key constraints
        $delSizes = $pdo->prepare("DELETE FROM product_sizes WHERE product_id = :id");
        $delSizes->execute(['id' => $delete_id]);

        $delColors = $pdo->prepare("DELETE FROM product_colors WHERE product_id = :id");
        $delColors->execute(['id' => $delete_id]);

        // 3. Delete the parent product record
        $delProd = $pdo->prepare("DELETE FROM products WHERE id = :id");
        $delProd->execute(['id' => $delete_id]);

        $pdo->commit();
        
        $message = "Product deleted successfully!";
        $message_type = "success";

    } catch (Exception $e) {
        $pdo->rollBack();
        $message = "Error deleting product: " . $e->getMessage();
        $message_type = "danger";
    }
}

// Fetch all products for inventory management listing
try {
    $stmt = $pdo->query("SELECT * FROM products ORDER BY created_at DESC");
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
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
    <title>Product Management | CozaStore Admin</title>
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
                    <a href="dashboard.php" class="nav-link "><i class="fa-solid fa-chart-pie me-3"></i>Dashboard</a>
                </li>
                <li>
                    <a href="manage_customers.php" class="nav-link"><i class="fa-solid fa-box-open me-3"></i>Manage Customers</a>
                </li>
                <li>
                    <a href="manage_products.php" class="nav-link active"><i class="fa-solid fa-box-open me-3"></i>Manage Products</a>
                </li>
                <li>
                    <a href="all_orders.php" class="nav-link "><i class="fa-solid fa-receipt me-3"></i>View Orders</a>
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
                    <h2>Manage Store Products</h2>
                    <p class="text-muted m-0">Add, edit, or remove catalog items from your system.</p>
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

            <div class="card shadow-sm border-0 rounded-3 mt-4">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0 table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th>Image</th>
                                    <th>Product Name</th>
                                    <th>SKU</th>
                                    <th>Price</th>
                                    <th>Status</th>
                                    <th class="text-end pe-4">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($products)): ?>
                                    <?php foreach ($products as $row): ?>
                                        <tr>
                                            <td>
                                                <?php if (!empty($row['image']) && file_exists("../uploads/products/" . $row['image'])): ?>
                                                    <img src="../uploads/products/<?php echo htmlspecialchars($row['image']); ?>" alt="Product" class="rounded" style="width: 50px; height: 50px; object-fit: cover;">
                                                <?php else: ?>
                                                    <img src="https://placehold.co/50x50?text=No+Img" alt="No Image" class="rounded" style="width: 50px; height: 50px; object-fit: cover;">
                                                <?php endif; ?>
                                            </td>
                                            <td class="fw-bold"><?php echo htmlspecialchars($row['name']); ?></td>
                                            <td><code><?php echo htmlspecialchars($row['sku']); ?></code></td>
                                            <td>$<?php echo number_format($row['price'], 2); ?></td>
                                            <td>
                                                <?php if ($row['status'] == 1): ?>
                                                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-20 px-2 py-1">Active</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-20 px-2 py-1">Disabled</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-end pe-4">
                                                <div class="btn-group btn-group-sm" role="group">
                                                    <a href="edit_product.php?id=<?php echo $row['id']; ?>" class="btn btn-outline-primary px-3">Edit</a>
                                                    <a href="manage_products.php?delete_id=<?php echo $row['id']; ?>" class="btn btn-outline-danger px-3" 
                                                       onclick="return confirm('Are you certain you want to permanently delete this product listing along with all associated variants from the database? This action is permanent.');">
                                                        Delete
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="text-center py-5 text-muted">
                                            <p class="mb-1 fw-semibold">No store stock inventory matches found inside your schema tables.</p>
                                        </td>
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