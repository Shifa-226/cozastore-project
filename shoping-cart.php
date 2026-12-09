<?php
// CRITICAL: This must be the absolute first line to read session memory!
session_start();

// Include your database connection
require_once 'config/db.php'; 

// --- SMART AUTH CHECK ---
if (isset($_SESSION['user_id'])) {
    $check_id = $_SESSION['user_id'];
    
    try {
        $auth_stmt = $pdo->prepare("SELECT id FROM users WHERE id = :id");
        $auth_stmt->execute(['id' => $check_id]);
        $user_exists = $auth_stmt->fetch();

        if ($user_exists) {
            $checkout_url = "customer/checkout.php";
        } else {
            unset($_SESSION['user_id']);
            unset($_SESSION['user_name']);
            unset($_SESSION['user_email']);
            $checkout_url = "customer/login.php?redirect=checkout";
        }
    } catch (PDOException $e) {
        $checkout_url = "customer/login.php?redirect=checkout";
    }
} else {
    $checkout_url = "customer/login.php?redirect=checkout";
}
// --- END SMART AUTH CHECK ---

// Dynamic Counters for the Header Layout
$cart_count = 0;
if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $cart_count += isset($item['quantity']) ? (int)$item['quantity'] : 1;
    }
}

$wishlist_count = 0;
try {
    if (isset($_SESSION['user_id'])) {
        $user_id = $_SESSION['user_id'];
        $count_stmt = $pdo->prepare("SELECT COUNT(*) FROM wishlist WHERE user_id = :user_id");
        $count_stmt->execute(['user_id' => $user_id]);
        $wishlist_count = (int)$count_stmt->fetchColumn();
    } elseif (isset($_SESSION['wishlist'])) {
        $wishlist_count = count($_SESSION['wishlist']);
    }
} catch (PDOException $e) {
    $wishlist_count = 0;
}

// Handle Quantity Updates Action via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_cart'])) {
    if (!empty($_SESSION['cart']) && isset($_POST['cart_qty'])) {
        foreach ($_POST['cart_qty'] as $key => $new_qty) {
            $key = intval($key);
            $new_qty = intval($new_qty);
            if (isset($_SESSION['cart'][$key]) && $new_qty > 0) {
                $_SESSION['cart'][$key]['quantity'] = $new_qty;
            }
        }
    }
    header("Location: shoping-cart.php");
    exit();
}

// Handle Item Removal Action
if (isset($_GET['action']) && $_GET['action'] === 'remove') {
    $remove_key = intval($_GET['key']);
    if (isset($_SESSION['cart'][$remove_key])) {
        unset($_SESSION['cart'][$remove_key]);
        $_SESSION['cart'] = array_values($_SESSION['cart']); // Re-index array
    }
    header("Location: shoping-cart.php");
    exit();
}
// --- COUPON LOGIC & AVAILABLE COUPONS ---
$coupon_msg = '';
$coupon_status = '';

if (isset($_GET['remove_coupon'])) {
    unset($_SESSION['coupon']);
    header("Location: shoping-cart.php");
    exit();
}

// Handles BOTH manual "Apply coupon" input AND one-click "Apply" button from the available list
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['apply_coupon']) || isset($_POST['apply_coupon_code']))) {
    $code = !empty($_POST['apply_coupon_code'])
        ? strtoupper(trim($_POST['apply_coupon_code']))
        : strtoupper(trim($_POST['coupon'] ?? ''));

    if ($code === '') {
        $coupon_msg = 'Please enter a coupon code.';
        $coupon_status = 'danger';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM coupons WHERE UPPER(code) = :code AND status = 1 LIMIT 1");
        $stmt->execute([':code' => $code]);
        $coupon = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$coupon) {
            unset($_SESSION['coupon']);
            $coupon_msg = 'Invalid or inactive coupon code.';
            $coupon_status = 'danger';
        } elseif (!empty($coupon['expiry_date']) && $coupon['expiry_date'] < date('Y-m-d')) {
            unset($_SESSION['coupon']);
            $coupon_msg = 'This coupon has expired.';
            $coupon_status = 'danger';
        } else {
            $_SESSION['coupon'] = $coupon;
            $coupon_msg = 'Coupon "' . htmlspecialchars($coupon['code']) . '" applied!';
            $coupon_status = 'success';
        }
    }
}

// Fetch all active, non-expired coupons to display to the customer
$available_coupons = [];
try {
    $cp_stmt = $pdo->query("
        SELECT * FROM coupons 
        WHERE status = 1 AND (expiry_date IS NULL OR expiry_date >= CURDATE()) 
        ORDER BY min_order ASC, discount_value DESC
    ");
    $available_coupons = $cp_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $available_coupons = [];
}
// --- END COUPON LOGIC ---
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Shopping Cart</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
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
</head>
<body class="animsition">

    <!-- Header -->
	<header class="header-v4">
        <div class="container-menu-desktop">
            <div class="top-bar">
                <div class="content-topbar flex-sb-m h-full container">
                    <div class="left-top-bar">
                        Free shipping for standard order over $100
                    </div>
                    <div class="right-top-bar flex-w h-full">
                        <a href="#" class="flex-c-m trans-04 p-lr-25">Help & FAQs</a>
                        <a href="profile.php" class="flex-c-m trans-04 p-lr-25">My Account</a>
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
                    <div class="wrap-icon-header flex-w flex-r-m">
                        <div class="active-menu icon-header-item cl2 hov-cl1 trans-04 p-l-22 p-r-11 icon-header-noti js-show-cart" data-notify="<?php echo $cart_count; ?>">
                           <i class="zmdi zmdi-shopping-cart"></i>
                        </div>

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
                </nav>
            </div>
        </div>

        <div class="wrap-header-mobile">
            <div class="logo-mobile">
                <a href="index.php"><img src="images/icons/logo-01.png" alt="IMG-LOGO"></a>
            </div>
            <div class="wrap-icon-header flex-w flex-r-m m-r-15">
                <div class="icon-header-item cl2 hov-cl1 trans-04 p-r-11 p-l-10 icon-header-noti js-show-cart" data-notify="<?php echo $cart_count; ?>">
                    <i class="zmdi zmdi-shopping-cart"></i>
                </div>
                <a href="wishlist.php" class="dis-block icon-header-item cl2 hov-cl1 trans-04 p-r-11 p-l-10 icon-header-noti" data-notify="<?php echo $wishlist_count; ?>">
                    <i class="zmdi zmdi-favorite-outline"></i>
                </a>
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

    <div class="bg0 p-t-40 p-b-85">
        <div class="container">
            <?php if (!empty($_SESSION['cart'])): ?>
                <form action="shoping-cart.php" method="POST">
                    <div class="row">
                        <div class="col-lg-10 col-xl-7 m-lr-auto m-b-50">
                            <div class="m-l-25 m-r--38 m-lr-0-xl">
                                <div class="wrap-table-shopping-cart">
                                    <table class="table-shopping-cart">
                                        <tr class="table_head">
                                            <th class="column-1">Product</th>
                                            <th class="column-2"></th>
                                            <th class="column-3">Price</th>
                                            <th class="column-4">Quantity</th>
                                            <th class="column-5">Total</th>
                                            <th class="column-6" style="padding-right: 20px; text-align: center;">Action</th>
                                        </tr>
                                        <?php
                                        $grand_total = 0;
                                        foreach ($_SESSION['cart'] as $key => $item):
                                            $prod_id = isset($item['product_id']) ? intval($item['product_id']) : (isset($item['id']) ? intval($item['id']) : 0);
                                            if ($prod_id > 0):
                                                // Fetch latest product details from DB if not already stored in session
                                                $db_prod = false;
                                                if (!isset($item['name']) || !isset($item['price']) || !isset($item['image'])) {
                                                    try {
                                                        $p_stmt = $pdo->prepare("SELECT name, price, image FROM products WHERE id = :id LIMIT 1");
                                                        $p_stmt->execute([':id' => $prod_id]);
                                                        $db_prod = $p_stmt->fetch(PDO::FETCH_ASSOC);
                                                    } catch (PDOException $e) {
                                                        $db_prod = false;
                                                    }
                                                }

                                                $item_name  = isset($item['name']) ? $item['name'] : ($db_prod ? $db_prod['name'] : 'Product #' . $prod_id);
                                                $item_price = isset($item['price']) ? floatval($item['price']) : ($db_prod ? floatval($db_prod['price']) : 0);
                                                $item_image = isset($item['image']) ? trim($item['image']) : ($db_prod && !empty($db_prod['image']) ? trim($db_prod['image']) : 'placeholder.jpg');
                                                $item_qty   = isset($item['quantity']) ? max(1, intval($item['quantity'])) : 1;
                                                $item_size  = isset($item['size']) ? $item['size'] : '';
                                                $item_color = isset($item['color']) ? $item['color'] : '';

                                                $subtotal = $item_price * $item_qty;
                                                $grand_total += $subtotal;
                                        ?>
                                        <tr class="table_row">
                                            <td class="column-1">
                                                <div class="how-itemcart1">
                                                     <img src="uploads/products/<?php echo rawurlencode($item_image); ?>" alt="IMG">
                                                </div>
                                            </td>
                                            <td class="column-2">
                                                <a href="customer/product_details.php?id=<?php echo $prod_id; ?>" class="stext-104 cl4 hov-cl1 trans-04">
                                                    <?php echo htmlspecialchars($item_name); ?>
                                                </a>
                                                <?php if ($item_size !== '' || $item_color !== ''): ?>
                                                    <small class="d-block text-muted">
                                                        <?php if ($item_size !== '') echo 'Size: ' . htmlspecialchars($item_size); ?>
                                                        <?php if ($item_size !== '' && $item_color !== '') echo ' | '; ?>
                                                        <?php if ($item_color !== '') echo 'Color: ' . htmlspecialchars($item_color); ?>
                                                    </small>
                                                <?php endif; ?>
                                            </td>
                                            <td class="column-3">$<?php echo number_format($item_price, 2); ?></td>
                                            <td class="column-4">
                                                <div class="wrap-num-product flex-w m-l-auto m-r-auto">
                                                    <div class="btn-num-product-down cl8 hov-cl1 trans-04 flex-c-m">
                                                        <i class="fs-16 zmdi zmdi-minus"></i>
                                                    </div>
                                                    <input class="mtext-104 cl3 txt-center num-product" type="number" name="cart_qty[<?php echo $key; ?>]" value="<?php echo $item_qty; ?>" min="1">
                                                    <div class="btn-num-product-up cl8 hov-cl1 trans-04 flex-c-m">
                                                        <i class="fs-16 zmdi zmdi-plus"></i>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="column-5">$<?php echo number_format($subtotal, 2); ?></td>
                                            <td class="column-6" style="padding-right: 20px; text-align: center;">
                                                <a href="shoping-cart.php?action=remove&key=<?php echo $key; ?>" class="fs-18 cl2 hov-cl1 trans-04">
                                                    <i class="fa fa-trash"></i>
                                                </a>
                                            </td>
                                        </tr>
                                        <?php
                                            endif;
                                        endforeach;
                                        ?>
                                    </table>
                                </div>

                                <div class="flex-w flex-sb-m bor15 p-t-18 p-b-15 p-lr-40 p-lr-15-sm">
                                    <div class="flex-w flex-m m-r-20 m-tb-5">
                                        <input class="stext-104 cl2 plh4 size-117 bor13 p-lr-20 m-r-10 m-tb-5" type="text" name="coupon" placeholder="Coupon Code">
                                        <button type="button" class="flex-c-m stext-101 cl2 size-118 bg8 bor13 hov-btn3 p-lr-15 trans-04 pointer m-tb-5">Apply coupon</button>
                                    </div>
                                    <button type="submit" name="update_cart" class="flex-c-m stext-101 cl2 size-119 bg8 bor13 hov-btn3 p-lr-15 trans-04 pointer m-tb-10">Update Cart</button>
                                </div>
                            </div>
                        </div>

                        <div class="col-sm-10 col-lg-7 col-xl-5 m-lr-auto m-b-50">
                            <div class="bor10 p-lr-40 p-t-30 p-b-40 m-l-63 m-r-40 m-lr-0-xl p-lr-15-sm">
                                <h4 class="mtext-109 cl2 p-b-30">Cart Totals</h4>
                                <div class="flex-w flex-t bor12 p-b-13">
                                    <div class="size-208"><span class="stext-110 cl2">Subtotal:</span></div>
                                    <div class="size-209"><span class="mtext-110 cl2">$<?php echo number_format($grand_total, 2); ?></span></div>
                                </div>
                                <div class="flex-w flex-t p-t-27 p-b-33">
                                    <div class="size-208"><span class="mtext-101 cl2">Total:</span></div>
                                    <div class="size-209 p-t-1"><span class="mtext-110 cl2">$<?php echo number_format($grand_total, 2); ?></span></div>
                                </div>

                                <a href="<?php echo $checkout_url; ?>" class="flex-c-m stext-101 cl0 size-116 bg3 bor14 hov-btn3 p-lr-15 trans-04 pointer text-decoration-none">
                                    Proceed to Checkout
                                </a>
                            </div>
                        </div>
                    </div>
                </form>
            <?php else: ?>
                <div class="text-center py-5">
                    <i class="zmdi zmdi-shopping-basket cl4 p-b-15" style="font-size: 60px;"></i>
                    <h5 class="mtext-105 cl2">Your cart is currently empty!</h5>
                    <a href="index.php" class="flex-c-m stext-101 cl0 size-116 bg3 bor14 hov-btn3 p-lr-15 trans-04 pointer m-t-20" style="max-width: 250px; margin-left: auto; margin-right: auto;">Continue Shopping</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

   <!-- Footer -->
	<footer class="bg3 p-t-75 p-b-32">
		<div class="container">
			<div class="row">
				<div class="col-sm-6 col-lg-3 p-b-50">
					<h4 class="stext-301 cl0 p-b-30">Categories</h4>
					<ul>
						<li class="p-b-10"><a href="index.php?category=women" class="stext-107 cl7 hov-cl1 trans-04">Women</a></li>
						<li class="p-b-10"><a href="index.php?category=men" class="stext-107 cl7 hov-cl1 trans-04">Men</a></li>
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
							<button class="flex-c-m stext-101 cl0 size-103 bg1 bor1 hov-btn2 p-lr-15 trans-04">
								Subscribe
							</button>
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
					Copyright ©<script>document.write(new Date().getFullYear());</script> All rights reserved | Made with <i class="fa fa-heart-o" aria-hidden="true"></i> by <a href="https://colorlib.com" target="_blank">Colorlib</a> & distributed by <a href="https://themewagon.com" target="_blank">ThemeWagon</a>
				</p>
			</div>
		</div>
	</footer>

	<div class="btn-back-to-top" id="myBtn">
		<span class="symbol-btn-back-to-top"><i class="zmdi zmdi-chevron-up"></i></span>
	</div>

<!--===============================================================================================-->	
	<script src="vendor/jquery/jquery-3.2.1.min.js"></script>
<!--===============================================================================================-->
	<script src="vendor/animsition/js/animsition.min.js"></script>
<!--===============================================================================================-->
	<script src="vendor/bootstrap/js/popper.js"></script>
	<script src="vendor/bootstrap/js/bootstrap.min.js"></script>
<!--===============================================================================================-->
	<script src="vendor/select2/select2.min.js"></script>
	<script>
		$(".js-select2").each(function(){
			$(this).select2({
				minimumResultsForSearch: 20,
				dropdownParent: $(this).next('.dropDownSelect2')
			});
		})
	</script>
<!--===============================================================================================-->
	<script src="vendor/daterangepicker/moment.min.js"></script>
	<script src="vendor/daterangepicker/daterangepicker.js"></script>
<!--===============================================================================================-->
	<script src="vendor/slick/slick.min.js"></script>
	<script src="js/slick-custom.js"></script>
<!--===============================================================================================-->
	<script src="vendor/parallax100/parallax100.js"></script>
	<script>
        $('.parallax100').parallax100();
	</script>
<!--===============================================================================================-->
	<script src="vendor/MagnificPopup/jquery.magnific-popup.min.js"></script>
	<script>
		$('.gallery-lb').each(function() {
			$(this).magnificPopup({
		        delegate: 'a',
		        type: 'image',
		        gallery: { enabled:true },
		        mainClass: 'mfp-fade'
		    });
		});
	</script>
<!--===============================================================================================-->
	<script src="vendor/isotope/isotope.pkgd.min.js"></script>
<!--===============================================================================================-->
	<script src="vendor/sweetalert/sweetalert.min.js"></script>
<!--===============================================================================================-->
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
<!--===============================================================================================-->
	<script src="js/main.js"></script>

</body>
</html>