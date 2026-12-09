<?php
session_start();
require_once 'config/db.php';

// Enforce authentication: if not logged in, redirect to login page
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

$order_id = filter_input(INPUT_GET, 'id', FILTER_SANITIZE_NUMBER_INT);
if (!$order_id) {
    header("Location: profile.php");
    exit();
}

$wishlist_count = 0;
try {
    // JOIN products to only count wishlist items where the product status is active (status = 1)
    $count_stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM wishlist w
        JOIN products p ON w.product_id = p.id
        WHERE w.user_id = :user_id AND p.status = 1
    ");
    $count_stmt->execute([':user_id' => $user_id]);
    $wishlist_count = (int)$count_stmt->fetchColumn();
} catch (PDOException $e) {
    $wishlist_count = 0; // Fallback on error
}

$cart_count = 0;
if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    $cart_count = count($_SESSION['cart'] );
    
    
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
        header("Location: profile.php");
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
    <link rel="icon" type="image/png" href="images/icons/favicon.png"/>
    <link rel="stylesheet" type="text/css" href="vendor/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" type="text/css" href="fonts/font-awesome-4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" type="text/css" href="fonts/iconic/css/material-design-iconic-font.min.css">
    <link rel="stylesheet" type="text/css" href="fonts/linearicons-v1.0.0/icon-font.min.css">
    <link rel="stylesheet" type="text/css" href="vendor/animate/animate.css">
    <link rel="stylesheet" type="text/css" href="vendor/css-hamburgers/hamburgers.min.css">
    <link rel="stylesheet" type="text/css" href="vendor/animsition/css/animsition.min.css">
    <link rel="stylesheet" type="text/css" href="vendor/select2/select2.min.css">
    <link rel="stylesheet" type="text/css" href="vendor/perfect-scrollbar/perfect-scrollbar.css">
    <link rel="stylesheet" type="text/css" href="css/util.css">
    <link rel="stylesheet" type="text/css" href="css/main.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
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
<body class="animsition">

    <header class="header-v4">
        <div class="container-menu-desktop">
            <div class="top-bar">
                <div class="content-topbar flex-sb-m h-full container">
                    <div class="left-top-bar">
                        Free shipping for standard order over $100
                    </div>
                    <div class="right-top-bar flex-w h-full">
                        <a href="#" class="flex-c-m trans-04 p-lr-25">Help & FAQs</a>
                        <a href="#" class="flex-c-m trans-04 p-lr-25">My Account</a>
                        <a href="#" class="flex-c-m trans-04 p-lr-25">EN</a>
                        <a href="#" class="flex-c-m trans-04 p-lr-25">USD</a>
                    </div>
                </div>
            </div>

            <div class="wrap-menu-desktop how-shadow1">
                <nav class="limiter-menu-desktop container">
                    <a href="index.php" class="logo">
                        <img src="images/icons/logo-01.png" alt="IMG-LOGO">
                    </a>

                    <div class="menu-desktop">
                        <ul class="main-menu">
                            <li><a href="index.php">Home</a></li>
                            <li><a href="product.php">Shop</a></li>
                            <li><a href="blog.php">Blog</a></li>
                            <li><a href="about.php">About</a></li>
                            <li><a href="contact.php">Contact</a></li>
                        </ul>
                    </div>
                    <!-- Icon header -->

						<?php
                            // Make sure session tracking is active to read session variables
                            if (session_status() === PHP_SESSION_NONE) {
                               session_start();
                            }

                            // 1. Calculate live cart item count from session array
                            $cart_count = 0;
                            if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
                               foreach ($_SESSION['cart'] as $item) {
                                    $cart_count += isset($item['quantity']) ? (int)$item['quantity'] : 1;
                                }
                            }

                            // 2. FIXED: Fetch dynamic live wishlist count directly from Database table 
                            $wishlist_count = 0;
                            if (isset($_SESSION['user_id'])) {
                               $user_id = $_SESSION['user_id'];
                               try {
                                   $count_stmt = $pdo->prepare("SELECT COUNT(*) FROM wishlist WHERE user_id = :user_id");
                                   $count_stmt->execute([':user_id' => $user_id]); // Added colon ':' to match parameter
                                   $wishlist_count = (int)$count_stmt->fetchColumn();
                                } catch (PDOException $e) {
                                   $wishlist_count = 0;
                                }
                            }
                        ?>

                        <div class="wrap-icon-header flex-w flex-r-m">
                            <a href="shoping-cart.php" class="icon-header-item cl2 hov-cl1 trans-04 p-l-22 p-r-11 icon-header-noti js-show-cart" data-notify="<?php echo $cart_count; ?>">
                               <i class="zmdi zmdi-shopping-cart"></i>
                            </a>

                            <a href="wishlist.php" class="dis-block icon-header-item cl2 hov-cl1 trans-04 p-l-22 p-r-11 icon-header-noti" data-notify="<?php echo $wishlist_count; ?>">
                               <i class="zmdi zmdi-favorite-outline"></i>
                            </a>
							<div>
                        <ul class="main-menu menu-session">
                            <li>
                                <a href="profile.php" class="icon-header-item cl2 hov-cl1 trans-04 p-l-5 p-r-11" style="font-size: 24px;">
                                   <i class="zmdi zmdi-account"></i>
                                </a>
                                <ul class="sub-menu">
                                    <li><a href="profile.php">My Profile</a></li>
                                    <li><a href="customer/my-orders.php">Purchase History</a></li>
                                    <li><a href="customer/logout.php">Logout</a></li>
                                </ul>
                            </li>
                        </ul>
                    </div>
							
                        </div>
					</div>
				</nav>
			</div>	
		</div>

         <div class="wrap-header-mobile">
            <div class="logo-mobile">
                <a href="index.php"><img src="images/icons/logo-01.png" alt="IMG-LOGO"></a>
            </div>
            <div class="btn-show-menu-mobile hamburger hamburger--squeeze">
                <span class="hamburger-box"><span class="hamburger-inner"></span></span>
            </div>
        </div>

        <div class="menu-mobile">
            <ul class="main-menu-m">
                <li><a href="index.php">Home</a></li>
                <li><a href="product.php">Shop</a></li>
                <li><a href="blog.php">Blog</a></li>
                <li><a href="about.php">About</a></li>
                <li><a href="contact.php">Contact</a></li>
            </ul>
        </div>
</header>
    

<div class="py-5">
<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h4 class="fw-bold text-dark mb-1">Order Details</h4>
                    <p class="text-muted small">Order Reference: #<?php echo htmlspecialchars($order['order_number']); ?></p>
                </div>
                <div>
                    <a href="profile.php" class="btn btn-outline-dark me-2"><i class="fa-solid fa-arrow-left me-2"></i>Back to Profile</a>
                    <a href="index.php" class="btn btn-dark"><i class="fa-solid fa-home me-2"></i>Back to Store</a>
                </div>
            </div>

    <div class="row g-4">
                <div class="col-lg-8">
                    <div class="card border-0 shadow-sm rounded-3 h-100 p-4">
                        <h5 class="fw-bold mb-3"><i class="fa-solid fa-box-open me-2 text-primary"></i>Purchased Items</h5>
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead class="table-light small">
                                    <tr>
                                        <th>Product</th>
                                        <th>Details</th>
                                        <th class="text-center">Quantity</th>
                                        <th class="text-end">Price</th>
                                        <th class="text-end">Total</th>
                                    </tr>
                                </thead>
                                <tbody class="small">
                                    <?php 
                                    $subtotal = 0;
                                    if (!empty($items)): 
                                        foreach ($items as $item): 
                                            $item_total = $item['quantity'] * $item['price'];
                                            $subtotal += $item_total;
                                    ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center gap-2">
                                                        
                                                        <img src="<?php echo !empty($item['image']) ? 'uploads/products/' . htmlspecialchars($item['image']) : 'images/icons/product-default.png'; ?>" alt="<?php echo htmlspecialchars($item['product_name']); ?>" style="width: 50px; height: 50px; object-fit: cover;" class="rounded border">
                                                        <span class="fw-semibold text-dark"><?php echo htmlspecialchars($item['product_name']); ?></span>
                                                    </div>
                                                </td>
                                                <td>
                                                    <?php if(!empty($item['size'])): ?>
                                                        <span class="d-block"><strong>Size:</strong> <?php echo htmlspecialchars($item['size']); ?></span>
                                                    <?php endif; ?>
                                                    <?php if(!empty($item['color'])): ?>
                                                        <span class="d-block"><strong>Color:</strong> <?php echo htmlspecialchars($item['color']); ?></span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-center"><?php echo $item['quantity']; ?></td>
                                                <td class="text-end text-muted">$<?php echo number_format($item['price'], 2); ?></td>
                                                <td class="text-end fw-semibold text-dark">$<?php echo number_format($item_total, 2); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="5" class="text-center py-5 text-muted">No items found for this order.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                                <?php if (!empty($items)): ?>
                                    <tfoot class="table-light">
                                        <tr>
                                            <td colspan="4" class="text-end fw-bold">Subtotal:</td>
                                            <td class="text-end fw-bold text-dark">$<?php echo number_format($subtotal, 2); ?></td>
                                        </tr>
                                        <tr>
                                            <td colspan="4" class="text-end fw-bold text-success">Grand Total:</td>
                                            <td class="text-end fw-bold text-success">$<?php echo number_format($order['total_amount'], 2); ?></td>
                                        </tr>
                                    </tfoot>
                                <?php endif; ?>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="card border-0 shadow-sm rounded-3 p-4 mb-4">
                        <h6 class="fw-bold border-bottom pb-2 mb-3"><i class="fa-solid fa-clock-rotate-left me-2"></i>Order Status</h6>
                        <?php 
                            $badge = 'bg-secondary';
                            if ($order['status'] == 'Pending') $badge = 'bg-warning text-dark';
                            if ($order['status'] == 'Dispatched') $badge = 'bg-success';
                            if ($order['status'] == 'Cancelled') $badge = 'bg-danger';
                        ?>
                        <div class="d-flex align-items-center justify-content-between">
                            <span class="text-muted small">Current State:</span>
                            <span class="badge <?php echo $badge; ?> fs-6 py-2 px-3"><?php echo htmlspecialchars($order['status']); ?></span>
                        </div>
                        <p class="text-muted small mt-2 mb-0"><i class="fa-solid fa-calendar-days me-2"></i>Placed on: <?php echo date('d M Y, h:i A', strtotime($order['created_at'])); ?></p>
                    </div>

                    <div class="card border-0 shadow-sm rounded-3 p-4">
                        <h6 class="fw-bold border-bottom pb-2 mb-3"><i class="fa-solid fa-truck me-2"></i>Shipping Address</h6>
                        <?php if ($order['full_name']): ?>
                            <p class="mb-1 fw-bold text-dark"><?php echo htmlspecialchars($order['full_name']); ?></p>
                            <p class="mb-1 text-muted small"><i class="fa-solid fa-phone me-1"></i> <?php echo htmlspecialchars($order['mobile']); ?></p>
                            <p class="mb-1 small"><?php echo htmlspecialchars($order['address1']); ?><?php echo !empty($order['address2']) ? ', ' . htmlspecialchars($order['address2']) : ''; ?></p>
                            <p class="mb-0 small"><?php echo htmlspecialchars($order['city'] . ', ' . $order['state'] . ' - ' . $order['pincode']); ?></p>
                        <?php else: ?>
                            <p class="text-muted text-center small mb-0">No shipping information attached.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>

    <div class="btn-back-to-top" id="myBtn">
        <span class="symbol-btn-back-to-top"><i class="zmdi zmdi-chevron-up"></i></span>
    </div>

    <script src="vendor/jquery/jquery-3.2.1.min.js"></script>
    <script src="vendor/animsition/js/animsition.min.js"></script>
    <script src="vendor/bootstrap/js/popper.js"></script>
    <script src="vendor/bootstrap/js/bootstrap.min.js"></script>
    <script src="vendor/select2/select2.min.js"></script>
    <script src="vendor/perfect-scrollbar/perfect-scrollbar.min.js"></script>
    <script>
        $('.js-pscroll').each(function(){
            $(this).css('position','relative');
            $(this).css('overflow','hidden');
            var ps = new PerfectScrollbar(this, {
                wheelSpeed: 1,
                scrollingThreshold: 1000,
                wheelPropagation: false,
            });
            $(window).on('resize', function(){
                ps.update();
            })
        });
    </script>
    <script src="js/main.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>