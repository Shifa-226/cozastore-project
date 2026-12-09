<?php
// 1. Start session & check admin authentication
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

require_once '../config/db.php';

// 2. Validate and sanitize the order ID from the URL
$order_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$order_id) {
    header("Location: dashboard.php");
    exit();
}

try {
    // 3. Fetch order details along with shipping address info
    $order_query = "SELECT o.id, o.order_number, o.total_amount, o.status, o.created_at, 
                           a.full_name, a.mobile, a.address1, a.address2, a.city, a.state, a.pincode
                    FROM orders o
                    LEFT JOIN addresses a ON o.address_id = a.id
                    WHERE o.id = :id";
    
    $order_stmt = $pdo->prepare($order_query);
    $order_stmt->execute(['id' => $order_id]);
    $order = $order_stmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        header("Location: dashboard.php");
        exit();
    }

    // 4. Fetch the products associated with this order
    $items_query = "SELECT oi.product_id, oi.size, oi.color, oi.quantity, oi.price, p.name AS product_name, p.image
                    FROM order_items oi
                    LEFT JOIN products p ON oi.product_id = p.id
                    WHERE oi.order_id = :order_id";
                    
    $items_stmt = $pdo->prepare($items_query);
    $items_stmt->execute(['order_id' => $order_id]);
    $items = $items_stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Details #<?php echo htmlspecialchars($order['order_number']); ?></title>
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

<div class="py-5">

<div class="container">
    <div class="mb-4 d-flex justify-content-between align-items-center">
        <a href="javascript:history.back()" class="btn btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-2"></i> Go Back
        </a>
        <h4 class="fw-bold m-0 text-secondary">Order Reference: #<?php echo htmlspecialchars($order['order_number']); ?></h4>
    </div>

    <div class="row g-4">
        <div class="col-xl-4 col-lg-5">
            <div class="invoice-card p-4 mb-4">
                <h5 class="fw-bold text-dark mb-3 border-bottom pb-2"><i class="fa-solid fa-truck me-2"></i> Delivery Address</h5>
                <p class="mb-1 fw-bold text-secondary"><?php echo htmlspecialchars($order['full_name']); ?></p>
                <p class="mb-1 text-muted"><i class="fa-solid fa-phone-alt me-2"></i><?php echo htmlspecialchars($order['mobile']); ?></p>
                <p class="mb-1 text-muted">
                    <?php 
                    echo htmlspecialchars($order['address1']); 
                    if (!empty($order['address2'])) echo ', ' . htmlspecialchars($order['address2']);
                    ?>
                </p>
                <p class="mb-1 text-muted">
                    <?php 
                    echo htmlspecialchars($order['city']) . ', ' . htmlspecialchars($order['state']) . ' - ' . htmlspecialchars($order['pincode']);
                    ?>
                </p>
            </div>

            <div class="invoice-card p-4">
                <h5 class="fw-bold text-dark mb-3 border-bottom pb-2"><i class="fa-solid fa-receipt me-2"></i> Payment Summary</h5>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Order Status</span>
                    <span class="badge bg-<?php 
                        echo ($order['status'] == 'Pending') ? 'warning' : 
                             (($order['status'] == 'Dispatched') ? 'success' : 'danger'); 
                    ?> fs-6"><?php echo $order['status']; ?></span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Date Placed</span>
                    <span class="fw-semibold text-dark"><?php echo date('d M Y, h:i A', strtotime($order['created_at'])); ?></span>
                </div>
                <hr>
                <div class="d-flex justify-content-between">
                    <span class="fw-bold text-dark fs-5">Grand Total:</span>
                    <span class="fw-bold text-success fs-4">$<?php echo number_format($order['total_amount'], 2); ?></span>
                </div>
            </div>
        </div>

        <div class="col-xl-8 col-lg-7">
            <div class="invoice-card p-4 h-100">
                <h5 class="fw-bold text-dark mb-3 border-bottom pb-2"><i class="fa-solid fa-basket-shopping me-2"></i> Ordered Items</h5>
                
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Product Details</th>
                                <th class="text-center">Size / Color</th>
                                <th class="text-center">Quantity</th>
                                <th class="text-end">Price</th>
                                <th class="text-end">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $item): 
                                // Set image path logic
                                $img_src = (!empty($item['image'])) ? "../uploads/products/" . trim($item['image']) : "../uploads/products/placeholder.jpg";
                            ?>
                               <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <img src="<?php echo htmlspecialchars($img_src); ?>" 
                                                 alt="Product Image" 
                                                 style="width: 50px; height: 50px; object-fit: cover; border-radius: 4px;" 
                                                 class="border me-3" 
                                                 onerror="this.src='../uploads/products/placeholder.jpg';">
                                            <div>
                                                <p class="fw-bold mb-0 text-dark"><?php echo htmlspecialchars($item['product_name'] ?? 'Product #' . $item['product_id']); ?></p>
                                                <small class="text-muted">ID: #<?php echo $item['product_id']; ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <?php if(!empty($item['size'])): ?>
                                            <span class="badge bg-secondary"><?php echo htmlspecialchars($item['size']); ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                        
                                        <?php if(!empty($item['color'])): ?>
                                            <span class="badge bg-dark"><?php echo htmlspecialchars($item['color']); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center fw-bold text-secondary"><?php echo $item['quantity']; ?></td>
                                    <td class="text-end text-muted">$<?php echo number_format($item['price'], 2); ?></td>
                                    <td class="text-end fw-bold text-dark">$<?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
                               </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="table-light">
                            <tr>
                                <td colspan="4" class="text-end fw-bold">Subtotal:</td>
                                <td class="text-end fw-bold text-dark">$<?php echo number_format($order['total_amount'], 2); ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>