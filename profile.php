<?php
session_start();
require_once 'config/db.php';

// Enforce authentication: if not logged in, redirect to login page
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$wishlist_count = 0;

try {
    // JOIN products to only count wishlist items where the product status is active (status = 1)
    $count_stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM wishlist w 
        JOIN products p ON w.product_id = p.id 
        WHERE w.user_id = :user_id AND p.status = 1
    ");
    $count_stmt->execute(['user_id' => $user_id]);
    $wishlist_count = (int)$count_stmt->fetchColumn();
} catch (PDOException $e) {
    $wishlist_count = 0; // Fallback on error
}

$cart_count = 0;
if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    $cart_count = count($_SESSION['cart']);
}

try {
    // Fetch logged-in user details from the users table
    $stmt = $pdo->prepare("SELECT first_name, last_name, email, mobile, created_at FROM users WHERE id = :id");
    $stmt->execute(['id' => $user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // Fetch user's saved delivery addresses
    $addr_stmt = $pdo->prepare("SELECT id, full_name, mobile, address1, address2, city, state, pincode FROM addresses WHERE user_id = :user_id");
    $addr_stmt->execute(['user_id' => $user_id]);
    $addresses = $addr_stmt->fetchAll(PDO::FETCH_ASSOC);

    // Fetch user's order history
    $order_stmt = $pdo->prepare("SELECT id, order_number, total_amount, status, created_at FROM orders WHERE user_id = :user_id ORDER BY created_at DESC");
    $order_stmt->execute(['user_id' => $user_id]);
    $orders = $order_stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Database error: ". $e->getMessage()); //
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - CozaStore</title>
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
    <link href="https://fonts.googleapis.com/css?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .profile-card {
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 4px 25px rgba(0,0,0,0.06);
            border: 1px solid rgba(0,0,0,0.05);
            transition: transform 0.2s ease;
        }
        .profile-card:hover {
            transform: translateY(-3px);
        }
        .main-dashboard-container {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        }
        .table-responsive {
            border-radius: 10px;
            overflow: hidden;
        }
        .table th {
            font-weight: 600;
            letter-spacing: 0.5px;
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
                <?php
                if (session_status() === PHP_SESSION_NONE) {
                    session_start();
                }
                $cart_count_nav = 0;
                if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
                    foreach ($_SESSION['cart'] as $item) {
                        $cart_count_nav += isset($item['quantity']) ? (int)$item['quantity']: 1;
                    }
                }
                $wishlist_count_nav = 0;
                if (isset($_SESSION['user_id'])) {
                    $user_id_nav = $_SESSION['user_id'];
                    try {
                        $count_stmt_nav = $pdo->prepare("SELECT COUNT(*) FROM wishlist WHERE user_id = :user_id");
                        $count_stmt_nav->execute(['user_id' => $user_id_nav]); 
                        $wishlist_count_nav = (int)$count_stmt_nav->fetchColumn();
                    } catch (PDOException $e) {
                        $wishlist_count_nav = 0;
                    }
                }
                ?>
                <div class="wrap-icon-header flex-w flex-r-m">
                    <a href="shoping-cart.php" class="icon-header-item cl2 hov-cl1 trans-04 p-l-22 p-r-11 icon-header-noti js-show-cart" data-notify="<?php echo $cart_count_nav; ?>">
                        <i class="zmdi zmdi-shopping-cart"></i>
                    </a>
                    <a href="wishlist.php" class="dis-block icon-header-item cl2 hov-cl1 trans-04 p-l-22 p-r-11 icon-header-noti" data-notify="<?php echo $wishlist_count_nav; ?>">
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
                                    <li><a href="order-history.php">Purchase History</a></li>
                                    <li><a href="logout.php">Logout</a></li>
                                </ul>
                            </li>
                        </ul>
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

<div class="py-5 main-dashboard-container min-vh-100">
    <div class="container-fluid px-4">
        
        <div class="d-flex justify-content-between align-items-center mb-5 bg-white p-4 rounded-4 shadow-sm border border-1 border-light">
            <div>
                <h3 class="fw-bold text-dark mb-1">My Account Dashboard</h3>
                <p class="text-muted small mb-0">Welcome back, securely manage your profile, addresses, and track your purchases.</p>
            </div>
            <a href="index.php" class="btn btn-outline-dark rounded-pill px-4 py-2">
                <i class="fa-solid fa-home me-2"></i>Back to Store
            </a>
        </div>

        <div class="row g-4">
            
            <div class="col-xl-3 col-lg-4">
                <div class="profile-card p-4 text-center h-100 bg-white d-flex flex-column justify-content-between">
                    <div>
                        <div class="bg-primary-subtle text-primary rounded-circle d-inline-flex align-items-center justify-content-center mb-4 shadow-sm" style="width: 85px; height: 85px; font-size: 2.5rem;">
                            <i class="zmdi zmdi-account"></i>
                        </div>
                        <h4 class="fw-bold mb-1 text-dark"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></h4>
                        <p class="text-muted small mb-4"><?php echo htmlspecialchars($user['email']); ?></p>
                        
                        <div class="text-start bg-light p-3 rounded-3 small border border-light-subtle mb-4">
                            <div class="d-flex align-items-center mb-2">
                                <i class="fa-solid fa-phone text-primary me-2 fa-fw"></i>
                                <div>
                                    <span class="d-block text-muted x-small">Mobile Number</span>
                                    <span class="fw-semibold text-dark"><?php echo htmlspecialchars($user['mobile'] ?? 'N/A'); ?></span>
                                </div>
                            </div>
                            <div class="d-flex align-items-center">
                                <i class="fa-solid fa-calendar-days text-primary me-2 fa-fw"></i>
                                <div>
                                    <span class="d-block text-muted x-small">Member Since</span>
                                    <span class="fw-semibold text-dark"><?php echo date('d M Y', strtotime($user['created_at'])); ?></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <a href="logout.php" class="btn btn-outline-danger rounded-pill py-2 w-100 mt-auto">
                        <i class="fa-solid fa-right-from-bracket me-2"></i>Sign Out Securely
                    </a>
                </div>
            </div>

            <div class="col-xl-3 col-lg-4">
                <div class="profile-card p-4 bg-white h-100 d-flex flex-column">
                    <div class="d-flex align-items-center justify-content-between mb-4 border-bottom pb-3">
                        <h5 class="fw-bold text-dark m-0">
                            <i class="fa-solid fa-location-dot me-2 text-primary"></i>Delivery Addresses
                        </h5>
                        <span class="badge bg-primary rounded-pill"><?php echo count($addresses); ?> Saved</span>
                    </div>
                    
                    <div class="overflow-auto flex-grow-1 pe-1" style="max-height: 460px;">
                        <?php if (!empty($addresses)): ?>
                            <?php foreach ($addresses as $addr): ?>
                                <div class="border rounded-3 p-3 mb-3 bg-light border-1 position-relative small shadow-sm">
                                    <?php if (isset($addr['is_default']) && $addr['is_default'] == 1): ?>
                                        <span class="badge bg-success position-absolute top-0 end-0 m-2 rounded-pill">Default</span>
                                    <?php endif; ?>
                                    <p class="mb-1 fw-bold text-dark"><?php echo htmlspecialchars($addr['full_name']); ?></p>
                                    <p class="mb-2 text-muted"><i class="fa-solid fa-phone me-1 fa-xs"></i> <?php echo htmlspecialchars($addr['mobile']); ?></p>
                                    <p class="mb-1 text-secondary"><?php echo htmlspecialchars($addr['address1'] . ', ' . $addr['address2']); ?></p>
                                    <p class="mb-0 text-secondary"><?php echo htmlspecialchars($addr['city'] . ', ' . $addr['state'] . ' - ' . $addr['pincode']); ?></p>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="text-center py-5 text-muted my-auto">
                                <i class="fa-regular fa-address-book fa-3x mb-3 opacity-50"></i>
                                <p class="small mb-0">No delivery addresses saved in system.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="col-xl-6 col-lg-12">
                <div class="profile-card p-4 bg-white h-100 d-flex flex-column justify-content-between">
                    <div class="d-flex align-items-center justify-content-between mb-4 border-bottom pb-3">
                        <h5 class="fw-bold text-dark m-0">
                            <i class="fa-solid fa-receipt me-2 text-primary"></i>Recent Order Purchases
                        </h5>
                        <a href="customer/my-orders.php" class="btn btn-sm btn-dark rounded-pill px-3">View Full History</a>
                    </div>
                    
                    <?php if (!empty($orders)): ?>
                        <div class="table-responsive flex-grow-1 border border-1">
                            <table class="table align-middle mb-0 table-hover">
                                <thead class="table-primary small text-uppercase">
                                    <tr>
                                        <th>Order ID</th>
                                        <th>Date Placed</th>
                                        <th>Total Value</th>
                                        <th class="text-center">Status</th>
                                        <th class="text-center">Details</th>
                                    </tr>
                                </thead>
                                <tbody class="small">
                                    <?php foreach (array_slice($orders, 0, 6) as $ord): // Limit list for clean fit ?>
                                        <tr>
                                            <td class="fw-bold text-dark">#<?php echo htmlspecialchars($ord['order_number']); ?></td>
                                            <td class="text-muted"><?php echo date('d M Y, h:i A', strtotime($ord['created_at'])); ?></td>
                                            <td class="fw-semibold text-success">$<?php echo number_format($ord['total_amount'], 2); ?></td>
                                            <td class="text-center">
                                                <?php 
                                                $badge = 'bg-secondary';
                                                if ($ord['status'] == 'Pending') $badge = 'bg-warning text-dark';
                                                if ($ord['status'] == 'Dispatched') $badge = 'bg-success';
                                                if ($ord['status'] == 'Cancelled') $badge = 'bg-danger';
                                                ?>
                                                <span class="badge <?php echo $badge; ?> rounded-pill px-2 py-1"><?php echo htmlspecialchars($ord['status']); ?></span>
                                            </td>
                                            <td class="text-center">
                                                <a href="frontend_order details.php?id=<?php echo $ord['id']; ?>" class="btn btn-outline-dark btn-sm rounded-pill px-3">Open</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php if(count($orders) > 6): ?>
                            <div class="alert alert-light small py-2 mb-0 mt-3 text-center border">
                                Showing 6 most recent orders out of <strong><?php echo count($orders); ?></strong> total purchases.
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="text-center py-5 my-auto">
                            <div class="bg-primary-subtle text-primary rounded-circle d-inline-flex align-items-center justify-content-center mb-3 shadow-sm" style="width: 80px; height: 80px; font-size: 2rem;">
                                <i class="zmdi zmdi-receipt"></i>
                            </div>
                            <h5 class="fw-bold text-dark mb-2">No Order Purchases Found</h5>
                            <p class="text-muted small mb-4 mx-auto" style="max-width: 420px;">
                                Access your complete order history, easily track current shipments, view invoices, and manage returns all in one dedicated place.
                            </p>
                            <a href="index.php" class="btn btn-dark rounded-pill px-5 py-3 shadow">Explore Store Now</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<footer class="bg3 p-t-75 p-b-32">
    <div class="container">
        <div class="row">
            <div class="col-sm-6 col-lg-3 p-b-50">
                <h4 class="stext-301 cl0 p-b-30">Categories</h4>
                <ul>
                    <li class="p-b-10"><a href="#" class="stext-107 cl7 hov-cl1 trans-04">Women</a></li>
                    <li class="p-b-10"><a href="#" class="stext-107 cl7 hov-cl1 trans-04">Men</a></li>
                    <li class="p-b-10"><a href="#" class="stext-107 cl7 hov-cl1 trans-04">Shoes</a></li>
                    <li class="p-b-10"><a href="#" class="stext-107 cl7 hov-cl1 trans-04">Watches</a></li>
                </ul>
            </div>
            <div class="col-sm-6 col-lg-3 p-b-50">
                <h4 class="stext-301 cl0 p-b-30">Help</h4>
                <ul>
                    <li class="p-b-10"><a href="#" class="stext-107 cl7 hov-cl1 trans-04">Track Order</a></li>
                    <li class="p-b-10"><a href="#" class="stext-107 cl7 hov-cl1 trans-04">Returns</a></li>
                    <li class="p-b-10"><a href="#" class="stext-107 cl7 hov-cl1 trans-04">Shipping</a></li>
                    <li class="p-b-10"><a href="#" class="stext-107 cl7 hov-cl1 trans-04">FAQs</a></li>
                </ul>
            </div>
            <div class="col-sm-6 col-lg-3 p-b-50">
                <h4 class="stext-301 cl0 p-b-30">GET IN TOUCH</h4>
                <p class="stext-107 cl7 size-201">
                    Any questions? Let us know in store at 8th floor, 379 Hudson St, New York, NY 10018 or call us on (+1) 96 716 6879
                </p>
                <div class="p-t-27">
                    <a href="#" class="fs-18 cl7 hov-cl1 trans-04 m-r-16"><i class="fa fa-facebook"></i></a>
                    <a href="#" class="fs-18 cl7 hov-cl1 trans-04 m-r-16"><i class="fa fa-instagram"></i></a>
                    <a href="#" class="fs-18 cl7 hov-cl1 trans-04 m-r-16"><i class="fa fa-pinterest-p"></i></a>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3 p-b-50">
                <h4 class="stext-301 cl0 p-b-30">Newsletter</h4>
                <form>
                    <div class="wrap-input1 w-full p-b-4">
                        <input class="input1 bg-none plh1 stext-107 cl7" type="text" name="email" placeholder="email@example.com">
                        <div class="focus-input1 trans-04"></div>
                    </div>
                    <div class="p-t-18">
                        <button class="flex-c-m stext-101 cl0 size-103 bg1 bor1 hov-btn2 p-lr-15 trans-04">Subscribe</button>
                    </div>
                </form>
            </div>
        </div>
        <div class="p-t-40">
            <div class="flex-c-m flex-w p-b-18">
                <a href="#" class="m-all-1"><img src="images/icons/icon-pay-01.png" alt="ICON-PAY"></a>
                <a href="#" class="m-all-1"><img src="images/icons/icon-pay-02.png" alt="ICON-PAY"></a>
                <a href="#" class="m-all-1"><img src="images/icons/icon-pay-03.png" alt="ICON-PAY"></a>
                <a href="#" class="m-all-1"><img src="images/icons/icon-pay-04.png" alt="ICON-PAY"></a>
                <a href="#" class="m-all-1"><img src="images/icons/icon-pay-05.png" alt="ICON-PAY"></a>
            </div>
            <p class="stext-107 cl6 txt-center">
                Copyright &copy;<script>document.write(new Date().getFullYear());</script> All rights reserved.
            </p>
        </div>
    </div>
</footer>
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
        $(this).css('position', 'relative');
        $(this).css('overflow', 'hidden');
        var ps = new PerfectScrollbar(this, {});
    });
    wheelSpeed: 1;
    scrollingThreshold: 1000;
    wheelPropagation: false;
    $(window).on('resize', function(){
        ps.update();
    });
</script>
<script src="js/main.js"></script>
<script>
    function swapProductView(targetSrc) {
        document.getElementById('masterProductWindow').src = targetSrc;
    }
    document.querySelector('.btn-num-product-down').addEventListener('click', function() {
        let input = this.closest('div').querySelector('.num-product');
        let currentValue = parseInt(input.value) || 1;
        if(currentValue > 1) {
            input.value = currentValue - 1;
        }
    });
    document.querySelector('.btn-num-product-up').addEventListener('click', function() {
        let input = this.closest('div').querySelector('.num-product');
        let currentValue = parseInt(input.value) || 1;
        input.value = currentValue + 1;
    });
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>