<?php
// Force error reporting to be active for development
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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = trim($_POST['name']);
    $sku   = trim($_POST['sku']);
    $price = trim($_POST['price']);
    $desc  = trim($_POST['description']);
    $status = isset($_POST['status']) ? 1 : 0;
    
    // Variant arrays
    $sizes  = isset($_POST['sizes']) ? $_POST['sizes'] : [];
    $colors = isset($_POST['colors']) ? $_POST['colors'] : [];

    // Image upload handling
    $image_name = "";
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath   = $_FILES['image']['tmp_name'];
        $fileName      = $_FILES['image']['name'];
        $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        // Allow specific image extensions
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
        if (in_array($fileExtension, $allowedExtensions)) {
            $newFileName = md5(time() . $fileName) . '.' . $fileExtension;
            $uploadFileDir = '../uploads/products/';
            
            // Ensure uploads directory exists
            if (!is_dir($uploadFileDir)) {
                mkdir($uploadFileDir, 0755, true);
            }

            $dest_path = $uploadFileDir . $newFileName;
            if(move_uploaded_file($fileTmpPath, $dest_path)) {
                $image_name = $newFileName;
            }
        }
    }

    if (!empty($name) && !empty($sku) && is_numeric($price)) {
        try {
            $pdo->beginTransaction();

            // 1. Insert product into main database table
            $stmt = $pdo->prepare("INSERT INTO products (name, sku, price, description, image, status) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$name, $sku, $price, $desc, $image_name, $status]);
            $product_id = $pdo->lastInsertId();

            // 2. Insert associated sizes
            if (!empty($sizes)) {
                $size_stmt = $pdo->prepare("INSERT INTO product_sizes (product_id, size_name) VALUES (?, ?)");
                foreach ($sizes as $size_name) {
                    $size_stmt->execute([$product_id, $size_name]);
                }
            }

            // 3. Insert associated colors
            if (!empty($colors)) {
                $color_stmt = $pdo->prepare("INSERT INTO product_colors (product_id, color_name) VALUES (?, ?)");
                foreach ($colors as $color_name) {
                    $color_stmt->execute([$product_id, $color_name]);
                }
            }

            $pdo->commit();
            $message = "Product added successfully!";
            $message_type = "success";
        } catch (PDOException $e) {
            $pdo->rollBack();
            $message = "Database Error: " . $e->getMessage();
            $message_type = "danger";
        }
    } else {
        $message = "Please fill in all required fields properly.";
        $message_type = "warning";
    }
}

// Fetch sizes and colors dynamically from lookup tables per PDF phase 1
$sizes_list = [];
$colors_list = [];
try {
    $sizes_list = $pdo->query("SELECT * FROM sizes ORDER BY size_name ASC")->fetchAll(PDO::FETCH_ASSOC);
    
    // --- DYNAMIC SMALLEST-TO-LARGEST SORT ADDED HERE FOR SIZES LISTING ---
    $sizeOrder = ['XS', 'S', 'M', 'L', 'XL', 'XXL', 'XXXL'];
    usort($sizes_list, function($a, $b) use ($sizeOrder) {
        $posA = array_search($a['size_name'], $sizeOrder);
        $posB = array_search($b['size_name'], $sizeOrder);
        
        // Fallback if size isn't found in array
        if ($posA === false) return 1;
        if ($posB === false) return -1;
        
        return $posA - $posB;
    });
    // ---------------------------------------------------------------------

    $colors_list = $pdo->query("SELECT * FROM colors ORDER BY color_name ASC")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Silent fail or handle error
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Product | CozaStore Admin</title>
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
                    <a href="dashboard.php" class="nav-link"><i class="fa-solid fa-chart-pie me-3"></i>Dashboard</a>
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
                    <a href="add_product.php" class="nav-link active"><i class="fa-solid fa-circle-plus me-3"></i>Add Product</a>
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
                    <h2><i class="fa-solid fa-circle-plus me-2"></i>Add New Product</h2>
                    <p class="text-muted m-0">Publish new merchandise item to your inventory database.</p>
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

            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body p-4">
                    <form action="add_product.php" method="POST" enctype="multipart/form-data">
                        <div class="row g-3">
                            <div class="col-12">
                                <label for="name" class="form-label fw-bold">Product Title/Name</label>
                                <input type="text" name="name" id="name" class="form-control" placeholder="e.g. Premium Cotton Shirt" required>
                            </div>

                            <div class="col-md-6">
                                <label for="sku" class="form-label fw-bold">SKU</label>
                                <input type="text" name="sku" id="sku" class="form-control" placeholder="e.g. CZ-SHIRT-001" required>
                            </div>

                            <div class="col-md-6">
                                <label for="price" class="form-label fw-bold">Price ($)</label>
                                <input type="number" name="price" id="price" class="form-control" step="0.01" min="0" placeholder="0.00" required>
                            </div>

                            <div class="col-12">
                                <label for="description" class="form-label fw-bold">Description</label>
                                <textarea name="description" id="description" rows="4" class="form-control" placeholder="Product details..."></textarea>
                            </div>

                            <div class="col-md-6">
                                <div class="p-3 border rounded-3 bg-light h-100">
                                    <label class="form-label fw-bold d-block mb-2">Available Sizes</label>
                                    <?php if (!empty($sizes_list)): ?>
                                        <div class="d-flex flex-wrap gap-3">
                                            <?php foreach ($sizes_list as $size): ?>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="sizes[]" value="<?php echo $size['id']; ?>" id="size_<?php echo $size['id']; ?>">
                                                    <label class="form-check-label" for="size_<?php echo $size['id']; ?>">
                                                        <?php echo htmlspecialchars($size['size_name']); ?>
                                                    </label>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php else: ?>
                                        <p class="text-muted small mb-0">No sizes defined yet. Go to <a href="add_size.php">Add New Size</a> to set them up.</p>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="p-3 border rounded-3 bg-light h-100">
                                    <label class="form-label fw-bold d-block mb-2">Available Colors</label>
                                    <?php if (!empty($colors_list)): ?>
                                        <div class="d-flex flex-wrap gap-3">
                                            <?php foreach ($colors_list as $color): ?>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="colors[]" value="<?php echo $color['id']; ?>" id="color_<?php echo $color['id']; ?>">
                                                    <label class="form-check-label" for="color_<?php echo $color['id']; ?>">
                                                        <?php echo htmlspecialchars($color['color_name']); ?>
                                                    </label>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php else: ?>
                                        <p class="text-muted small mb-0">No colors defined yet. Go to <a href="add_color.php">Add New Color</a> to set them up.</p>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="col-12">
                                <label for="image" class="form-label fw-bold">Product Main Image</label>
                                <input type="file" name="image" id="image" class="form-control">
                            </div>

                            <div class="col-12">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="status" id="status" value="1" checked>
                                    <label class="form-check-label fw-bold" for="status">Publish Status (Active instantly in catalog)</label>
                                </div>
                            </div>

                            <div class="col-12 mt-4">
                                <button type="submit" class="btn btn-dark btn-lg px-4"><i class="fa-solid fa-cloud-arrow-up me-2"></i>Save Product</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>