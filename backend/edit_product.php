<?php
session_start();
require_once '../config/db.php'; 

// 1. Enforce Admin Security Authentication
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// 2. Validate that an ID parameter was passed in the URL string
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: manage_products.php");
    exit();
}

$product_id = intval($_GET['id']);
$message = "";
$message_type = "";

// 3. Process Form Updates on Post Submit Request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $sku = trim($_POST['sku']);
    $price = floatval($_POST['price']);
    $description = trim($_POST['description']);
    $status = isset($_POST['status']) ? intval($_POST['status']) : 0;
    
    $sizes = isset($_POST['sizes']) ? $_POST['sizes'] : [];
    $colors = isset($_POST['colors']) ? $_POST['colors'] : [];

    // Simple backend validations
    if (empty($name) || empty($sku) || $price <= 0) {
        $message = "Product name, unique SKU, and a valid price greater than 0 are required.";
        $message_type = "danger";
    } else {
        try {
            $pdo->beginTransaction();

            // Check SKU uniqueness (excluding this product itself)
            $skuCheck = $pdo->prepare("SELECT id FROM products WHERE sku = :sku AND id != :id");
            $skuCheck->execute(['sku' => $sku, 'id' => $product_id]);
            
            if ($skuCheck->rowCount() > 0) {
                throw new Exception("The SKU code entered already belongs to another active stock product profile.");
            }

            // Handle optional new image upload replacement
            $image_name = $_POST['existing_image']; // Fallback to current image by default
            
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $fileTmpPath = $_FILES['image']['tmp_name'];
                $fileName = $_FILES['image']['name'];
                $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                
                $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
                if (in_array($fileExtension, $allowedExtensions)) {
                    // Generate a new clean timestamped file name string
                    $image_name = time() . '_' . uniqid() . '.' . $fileExtension;
                    $uploadFileDir = '../uploads/products/';
                    
                    if (!move_uploaded_file($fileTmpPath, $uploadFileDir . $image_name)) {
                        throw new Exception("Failed to move the newly uploaded image file to the server folder.");
                    }
                    
                    // Optional clean up: Delete the old physical image asset if replacing it
                    if (!empty($_POST['existing_image'])) {
                        $oldImgPath = $uploadFileDir . $_POST['existing_image'];
                        if (file_exists($oldImgPath)) {
                            unlink($oldImgPath);
                        }
                    }
                } else {
                    throw new Exception("Invalid file type extensions. Only JPG, JPEG, PNG, and WEBP formats are supported.");
                }
            }

            // Update core table entry settings
            $updateProd = $pdo->prepare("UPDATE products SET name = :name, sku = :sku, price = :price, description = :description, image = :image, status = :status WHERE id = :id");
            $updateProd->execute([
                'name' => $name,
                'sku' => $sku,
                'price' => $price,
                'description' => $description,
                'image' => $image_name,
                'status' => $status,
                'id' => $product_id
            ]);

            // Sync Sizes: Wipe out old array variations values and re-insert chosen boxes
            $delSizes = $pdo->prepare("DELETE FROM product_sizes WHERE product_id = :id");
            $delSizes->execute(['id' => $product_id]);
            
            if (!empty($sizes)) {
                $sizeStmt = $pdo->prepare("INSERT INTO product_sizes (product_id, size_name) VALUES (:product_id, :size_name)");
                foreach ($sizes as $size) {
                    $sizeStmt->execute(['product_id' => $product_id, 'size_name' => $size]);
                }
            }

            // Sync Colors: Wipe out old entries and re-insert current checked values
            $delColors = $pdo->prepare("DELETE FROM product_colors WHERE product_id = :id");
            $delColors->execute(['id' => $product_id]);
            
            if (!empty($colors)) {
                $colorStmt = $pdo->prepare("INSERT INTO product_colors (product_id, color_name) VALUES (:product_id, :color_name)");
                foreach ($colors as $color) {
                    $colorStmt->execute(['product_id' => $product_id, 'color_name' => $color]);
                }
            }

            $pdo->commit();
            $message = "Product inventory profile and operational variant configurations updated successfully!";
            $message_type = "success";
            
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $message = "Update Error: " . $e->getMessage();
            $message_type = "danger";
        }
    }
}

// 4. Fetch the existing record and all available master variants to pre-populate form elements
try {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = :id");
    $stmt->execute(['id' => $product_id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$product) {
        header("Location: manage_products.php");
        exit();
    }
    
    // Grab active sizes checked rows for this product
    $sizeQuery = $pdo->prepare("SELECT size_name FROM product_sizes WHERE product_id = :id");
    $sizeQuery->execute(['id' => $product_id]);
    $currentSizes = $sizeQuery->fetchAll(PDO::FETCH_COLUMN); // Returns a clean flat array like ['S', 'M']
    
    // Grab active colors checked rows for this product
    $colorQuery = $pdo->prepare("SELECT color_name FROM product_colors WHERE product_id = :id");
    $colorQuery->execute(['id' => $product_id]);
    $currentColors = $colorQuery->fetchAll(PDO::FETCH_COLUMN); // Returns a clean flat array like ['Red', 'Black']

    $allSizesQuery = $pdo->query("SELECT size_name FROM sizes ORDER BY FIELD(size_name, 'XS', 'S', 'M', 'L', 'XL', 'XXL')");
    $allSizes = $allSizesQuery->fetchAll(PDO::FETCH_COLUMN);

    // --- DYNAMIC SMALLEST-TO-LARGEST SORT ADDED HERE ---
    $sizeOrder = ['XS', 'S', 'M', 'L', 'XL', 'XXL', 'XXXL'];
    usort($allSizes, function($a, $b) use ($sizeOrder) {
        $posA = array_search($a, $sizeOrder);
        $posB = array_search($b, $sizeOrder);
        
        // Fallback if size isn't found
        if ($posA === false) return 1;
        if ($posB === false) return -1;
        
        return $posA - $posB;
    });
    // ---------------------------------------------------

    $allColorsQuery = $pdo->query("SELECT color_name FROM colors"); // Adjust table/column to match your colors table
    $allColors = $allColorsQuery->fetchAll(PDO::FETCH_COLUMN);

} catch (PDOException $e) {
    die("Database Fetch Breakdown Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Edit Existing Product</title>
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
                    <a href="manage_products.php" class="nav-link active"><i class="fa-solid fa-box-open me-3"></i>Manage Products</a>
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

<div class="bg-light flex-grow-1">

<div class="container mt-5 mb-5" style="max-width: 750px;">
    <div class="mb-3">
        <a href="manage_products.php" class="text-decoration-none">← Back to Store Inventory List</a>
    </div>

    <?php if (!empty($message)): ?>
        <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
            <?php echo $message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="card shadow-sm border-0">
        <div class="card-header bg-primary text-white py-3">
            <h4 class="mb-0">Modify Product Profile Configuration</h4>
        </div>
        <div class="card-body p-4">
            <form action="" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="existing_image" value="<?php echo htmlspecialchars($product['image']); ?>">

                <div class="row mb-3">
                    <div class="col-md-8">
                        <label class="form-label fw-semibold">Product Title / Name</label>
                        <input type="text" name="name" class="form-repeat form-control" value="<?php echo htmlspecialchars($product['name']); ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">SKU Code</label>
                        <input type="text" name="sku" class="form-control font-monospace" value="<?php echo htmlspecialchars($product['sku']); ?>" required>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Price ($)</label>
                        <input type="number" step="0.01" name="price" class="form-control" value="<?php echo htmlspecialchars($product['price']); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Catalog Visibility Status</label>
                        <select name="status" class="form-select">
                            <option value="1" <?php echo $product['status'] == 1 ? 'selected' : ''; ?>>Active / Display in Catalog</option>
                            <option value="0" <?php echo $product['status'] == 0 ? 'selected' : ''; ?>>Disabled / Hide out of Stock</option>
                        </select>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Product Description</label>
                    <textarea name="description" class="form-control" rows="4"><?php echo htmlspecialchars($product['description']); ?></textarea>
                </div>

                <div class="card bg-light border-0 p-3 mb-3">
                <div class="row">
                    <div class="col-md-6">
                        <label class="form-label d-block fw-bold mb-2">Available Sizes</label>
                        <?php foreach ($allSizes as $sizeOption): ?>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="checkbox" name="sizes[]" value="<?php echo $sizeOption; ?>" id="size_<?php echo $sizeOption; ?>"
                                    <?php echo in_array($sizeOption, $currentSizes) ? 'checked' : ''; ?>>
                                <label class="form-check-label me-2" for="size_<?php echo $sizeOption; ?>"><?php echo $sizeOption; ?></label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label d-block fw-bold mb-2">Available Colors</label>
                        <?php foreach ($allColors as $colorOption): ?>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="checkbox" name="colors[]" value="<?php echo $colorOption; ?>" id="color_<?php echo $colorOption; ?>"
                                    <?php echo in_array($colorOption, $currentColors) ? 'checked' : ''; ?>>
                                <label class="form-check-label me-2" for="color_<?php echo $colorOption; ?>"><?php echo $colorOption; ?></label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
                <div class="mb-4">
                    <label class="form-label fw-semibold">Product Image File (Leave blank to preserve current asset image)</label>
                    <input type="file" name="image" class="form-control mb-2">
                    <small class="text-muted d-block mb-2">Current file:</small>
                    <img src="../uploads/products/<?php echo htmlspecialchars($product['image'] ? $product['image'] : 'placeholder.jpg'); ?>" 
                           class="img-thumbnail rounded shadow-sm" style="width: 80px; height: 80px; object-fit: cover;">
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2.5 fw-semibold">Save Changes & Sync Stock</button>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>