<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Handle Deletion

if (isset($_GET['action']) && $_GET['action'] == 'delete') {
    $id = intval($_GET['id']);
    $type = $_GET['type']; // 'color' or 'size'

    if ($type === 'color') {
        $stmt = $pdo->prepare("DELETE FROM colors WHERE id = ?");
        $stmt->execute([$id]);
    } elseif ($type === 'size') {
        $stmt = $pdo->prepare("DELETE FROM sizes WHERE id = ?");
        $stmt->execute([$id]);
    }
    header("Location: delete_attribute.php?msg=Deleted successfully");
    exit();
}

// Fetch all attributes (Corrected tables per PDF specs)

$colors = $pdo->query("SELECT * FROM colors ORDER BY color_name ASC")->fetchAll(PDO::FETCH_ASSOC);
$sizes  = $pdo->query("SELECT * FROM sizes ORDER BY size_name ASC")->fetchAll(PDO::FETCH_ASSOC);

// --- DYNAMIC SMALLEST-TO-LARGEST SORT ADDED HERE FOR SIZES LISTING ---
$sizeOrder = ['XS', 'S', 'M', 'L', 'XL', 'XXL', 'XXXL'];
usort($sizes, function($a, $b) use ($sizeOrder) {
    $posA = array_search($a['size_name'], $sizeOrder);
    $posB = array_search($b['size_name'], $sizeOrder);
    
    // Fallback if size isn't found in array
    if ($posA === false) return 1;
    if ($posB === false) return -1;
    
    return $posA - $posB;
});
// ---------------------------------------------------------------------
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Attributes | CozaStore</title>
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
                    <a href="delete_attribute.php" class="nav-link active"><i class="fa-solid fa-palette me-3"></i>Delete Size and Color</a>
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
        <h2 class="fw-bold mb-4">Manage Global Attributes</h2>
        
        <?php if(isset($_GET['msg'])): ?>
            <div class="alert alert-success"><?php echo $_GET['msg']; ?></div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-md-6">
                <div class="card p-4">
                    <h5 class="fw-bold text-primary mb-3"><i class="fa-solid fa-palette me-2"></i>Registered Colors</h5>
                    <ul class="list-group">
                        <?php foreach($colors as $color): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <?php echo htmlspecialchars($color['color_name']); ?>
                                <a href="delete_attribute.php?action=delete&type=color&id=<?php echo $color['id']; ?>" 
                                   class="btn btn-sm btn-outline-danger" 
                                   onclick="return confirm('Remove color completely? It will detach from products using it.');">
                                    <i class="fa-solid fa-trash"></i>
                                </a>
                            </li>
                        <?php endforeach; ?>
                        <?php if(empty($colors)): ?>
                            <li class="list-group-item text-muted">No colors found.</li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card p-4">
                    <h5 class="fw-bold text-success mb-3"><i class="fa-solid fa-ruler-combined me-2"></i>Registered Sizes</h5>
                    <ul class="list-group">
                        <?php foreach($sizes as $size): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <?php echo htmlspecialchars($size['size_name']); ?>
                                <a href="delete_attribute.php?action=delete&type=size&id=<?php echo $size['id']; ?>" 
                                   class="btn btn-sm btn-outline-danger" 
                                   onclick="return confirm('Remove size completely? It will detach from products using it.');">
                                    <i class="fa-solid fa-trash"></i>
                                </a>
                            </li>
                        <?php endforeach; ?>
                        <?php if(empty($sizes)): ?>
                            <li class="list-group-item text-muted">No sizes found.</li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>