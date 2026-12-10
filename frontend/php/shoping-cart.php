<?php
// CRITICAL: This must be the absolute first line to read session memory!
session_start();

// Include your database connection
require_once '../../config/db.php'; 

// --- SMART AUTH CHECK ---
if (isset($_SESSION['user_id'])) {
    $check_id = $_SESSION['user_id'];
    
    try {
        $auth_stmt = $pdo->prepare("SELECT id FROM users WHERE id = :id");
        $auth_stmt->execute(['id' => $check_id]);
        $user_exists = $auth_stmt->fetch();

        if ($user_exists) {
            $checkout_url = "../../customer/checkout.php";
        } else {
            unset($_SESSION['user_id']);
            unset($_SESSION['user_name']);
            unset($_SESSION['user_email']);
            $checkout_url = "../../customer/login.php?redirect=checkout";
        }
    } catch (PDOException $e) {
        $checkout_url = "../../customer/login.php?redirect=checkout";
    }
} else {
    $checkout_url = "../../customer/login.php?redirect=checkout";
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
        $count_stmt = $pdo->prepare("
            SELECT COUNT(*) 
            FROM wishlist w
            JOIN products p ON w.product_id = p.id
            WHERE w.user_id = :user_id AND p.status = 1
        ");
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

// Handles one-click "Apply" button from the Available Coupons list
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['apply_coupon_code'])) {
    $code = strtoupper(trim($_POST['apply_coupon_code']));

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
    <link rel="icon" type="image/png" href="../../assests/images/icons/favicon.png"/>
    <link rel="stylesheet" type="text/css" href="../../assests/vendor/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" type="text/css" href="../../assests/fonts/font-awesome-4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" type="text/css" href="../../assests/fonts/iconic/css/material-design-iconic-font.min.css">
    <link rel="stylesheet" type="text/css" href="../../assests/fonts/linearicons-v1.0.0/icon-font.min.css">
    <link rel="stylesheet" type="text/css" href="../../assests/vendor/animate/animate.css">
    <link rel="stylesheet" type="text/css" href="../../assests/vendor/css-hamburgers/hamburgers.min.css">
    <link rel="stylesheet" type="text/css" href="../../assests/vendor/animsition/css/animsition.min.css">
    <link rel="stylesheet" type="text/css" href="../../assests/vendor/select2/select2.min.css">
    <link rel="stylesheet" type="text/css" href="../../assests/vendor/perfect-scrollbar/perfect-scrollbar.css">
    <link rel="stylesheet" type="text/css" href="../../assests/css/util.css">
	<link rel="stylesheet" type="text/css" href="../../assests/css/main.css">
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
                        <a href="../../customer/profile.php" class="flex-c-m trans-04 p-lr-25">My Account</a>
                        <a href="#" class="flex-c-m trans-04 p-lr-25">EN</a>
                        <a href="#" class="flex-c-m trans-04 p-lr-25">USD</a>
                    </div>
                </div>
            </div>

            <div class="wrap-menu-desktop how-shadow1">
                <nav class="limiter-menu-desktop container">
                    <a href="index.php" class="logo">
                        <img src="../../assests/images/icons/logo-01.png" alt="IMG-LOGO">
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
                                    <a href="../../customer/profile.php" class="icon-header-item cl2 hov-cl1 trans-04 p-l-5 p-r-11" style="font-size: 24px;">
                                       <i class="zmdi zmdi-account"></i>
                                    </a>
                                    <ul class="sub-menu">
                                        <li><a href="../../customer/profile.php">My Profile</a></li>
                                        <li><a href="../../customer/my-orders.php">Purchase History</a></li>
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
                <a href="index.php"><img src="../../assests/images/icons/logo-01.png" alt="IMG-LOGO"></a>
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
                                                     <img src="../../uploads/products/<?php echo rawurlencode($item_image); ?>" alt="IMG">
                                                </div>
                                            </td>
                                            <td class="column-2">
                                                <a href="../../customer/product_details.php?id=<?php echo $prod_id; ?>" class="stext-104 cl4 hov-cl1 trans-04">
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

                                <div class="flex-w flex-r-m bor15 p-t-18 p-b-15 p-lr-40 p-lr-15-sm">
                                    <button type="submit" name="update_cart" class="flex-c-m stext-101 cl2 size-119 bg8 bor13 hov-btn3 p-lr-15 trans-04 pointer m-tb-10">Update Cart</button>
                                </div>
                            </div>
                        </div>

                        <?php
                        // Calculate Discount & Final Total
                        $discount = 0;
                        $applied_code = '';

                        if (isset($_SESSION['coupon']) && $grand_total > 0) {
                            $c = $_SESSION['coupon'];
                            if ($grand_total >= (float)$c['min_order']) {
                                $applied_code = $c['code'];
                                if ($c['discount_type'] === 'percent') {
                                    $discount = ($grand_total * (float)$c['discount_value']) / 100;
                                } else {
                                    $discount = min($grand_total, (float)$c['discount_value']);
                                }
                            } else {
                                unset($_SESSION['coupon']);
                            }
                        }

                        $final_total = max(0, $grand_total - $discount);
                        ?>

                        <div class="col-sm-10 col-lg-7 col-xl-5 m-lr-auto m-b-50">
                            <div class="bor10 p-lr-40 p-t-30 p-b-40 m-l-63 m-r-40 m-lr-0-xl p-lr-15-sm">
                                <h4 class="mtext-109 cl2 p-b-30">Cart Totals</h4>

                                <div class="flex-w flex-t bor12 p-b-13">
                                    <div class="size-208"><span class="stext-110 cl2">Subtotal:</span></div>
                                    <div class="size-209"><span class="mtext-110 cl2">$<?php echo number_format($grand_total, 2); ?></span></div>
                                </div>

                                <?php if ($discount > 0): ?>
                                <div class="flex-w flex-t bor12 p-t-15 p-b-13">
                                    <div class="size-208"><span class="stext-110 text-success">Discount (<?php echo htmlspecialchars($applied_code); ?>):</span></div>
                                    <div class="size-209">
                                        <span class="mtext-110 text-success">-$<?php echo number_format($discount, 2); ?></span>
                                        <a href="shoping-cart.php?remove_coupon=1" class="text-danger small d-block">[Remove]</a>
                                    </div>
                                </div>
                                <?php endif; ?>

                                <div class="flex-w flex-t p-t-27 p-b-33">
                                    <div class="size-208"><span class="mtext-101 cl2">Total:</span></div>
                                    <div class="size-209 p-t-1"><span class="mtext-110 cl2">$<?php echo number_format($final_total, 2); ?></span></div>
                                </div>

                                <!-- Available Coupons Box -->
                                <?php if (!empty($available_coupons)): ?>
                                <div class="bor12 p-t-20 p-b-20 m-b-25">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="mtext-101 cl2" style="font-size: 15px;">
                                            <i class="fa fa-tag mr-1"></i> Available Coupons (<?php echo count($available_coupons); ?>)
                                        </span>
                                    </div>

                                    <?php if (!empty($coupon_msg)): ?>
                                        <div class="text-<?php echo $coupon_status; ?> mb-2 small fw-bold">
                                            <?php echo $coupon_msg; ?>
                                        </div>
                                    <?php endif; ?>

                                    <div style="max-height: 260px; overflow-y: auto; padding-right: 4px;">
                                        <?php foreach ($available_coupons as $cp): 
                                            $min_order     = (float)$cp['min_order'];
                                            $is_eligible   = ($grand_total >= $min_order);
                                            $is_applied    = (isset($_SESSION['coupon']['code']) && strtoupper($_SESSION['coupon']['code']) === strtoupper($cp['code']));
                                            $amount_needed = max(0, $min_order - $grand_total);

                                            $offer_text = ($cp['discount_type'] === 'percent')
                                                ? number_format($cp['discount_value'], 0) . '% OFF'
                                                : '$' . number_format($cp['discount_value'], 2) . ' OFF';
                                        ?>
                                        <div class="p-3 mb-2 rounded border <?php echo $is_applied ? 'border-success bg-light' : ($is_eligible ? 'bg-white' : 'bg-light'); ?>" style="<?php echo !$is_eligible ? 'opacity: 0.72;' : ''; ?>">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div>
                                                    <span class="badge <?php echo $is_eligible ? 'badge-dark' : 'badge-secondary'; ?> px-2 py-1" style="font-size: 12px; letter-spacing: 0.5px;">
                                                        <?php echo htmlspecialchars($cp['code']); ?>
                                                    </span>
                                                    <strong class="ml-2 text-dark" style="font-size: 14px;"><?php echo $offer_text; ?></strong>
                                                </div>

                                                <div>
                                                    <?php if ($is_applied): ?>
                                                        <span class="badge badge-success px-2 py-1"><i class="fa fa-check"></i> Applied</span>
                                                    <?php elseif ($is_eligible): ?>
                                                        <button type="submit" name="apply_coupon_code" value="<?php echo htmlspecialchars($cp['code']); ?>" class="btn btn-sm btn-dark px-3" style="border-radius: 20px; font-size: 12px;">
                                                            Apply
                                                        </button>
                                                    <?php else: ?>
                                                        <button type="button" class="btn btn-sm btn-outline-secondary px-2" disabled style="border-radius: 20px; font-size: 11px; cursor: not-allowed;">
                                                            Not Eligible
                                                        </button>
                                                    <?php endif; ?>
                                                </div>
                                            </div>

                                            <div class="mt-2 d-flex justify-content-between align-items-center" style="font-size: 12px;">
                                                <?php if ($is_eligible): ?>
                                                    <span class="text-success">
                                                        <i class="fa fa-check-circle"></i> Valid for this order
                                                        <?php if ($min_order > 0) echo '(Min. $' . number_format($min_order, 2) . ')'; ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="text-danger">
                                                        <i class="fa fa-info-circle"></i> Add <strong>$<?php echo number_format($amount_needed, 2); ?></strong> more to unlock (Min. $<?php echo number_format($min_order, 2); ?>)
                                                    </span>
                                                <?php endif; ?>

                                                <?php if (!empty($cp['expiry_date'])): ?>
                                                    <span class="text-muted">Exp: <?php echo date('d M Y', strtotime($cp['expiry_date'])); ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                <?php endif; ?>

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
	<?php include '../../includes/footer.php'; ?>

	<div class="btn-back-to-top" id="myBtn">
		<span class="symbol-btn-back-to-top"><i class="zmdi zmdi-chevron-up"></i></span>
	</div>

<!--===============================================================================================-->	
	<script src="../../assests/vendor/jquery/jquery-3.2.1.min.js"></script>
<!--===============================================================================================-->
	<script src="../../assests/vendor/animsition/js/animsition.min.js"></script>
<!--===============================================================================================-->
	<script src="../../assests/vendor/bootstrap/js/popper.js"></script>
	<script src="../../assests/vendor/bootstrap/js/bootstrap.min.js"></script>
<!--===============================================================================================-->
	<script src="../../assests/vendor/select2/select2.min.js"></script>
	<script>
		$(".js-select2").each(function(){
			$(this).select2({
				minimumResultsForSearch: 20,
				dropdownParent: $(this).next('.dropDownSelect2')
			});
		})
	</script>
<!--===============================================================================================-->
	<script src="../../assests/vendor/daterangepicker/moment.min.js"></script>
	<script src="../../assests/vendor/daterangepicker/daterangepicker.js"></script>
<!--===============================================================================================-->
	<script src="../../assests/vendor/slick/slick.min.js"></script>
	<script src="../../assests/js/slick-custom.js"></script>
<!--===============================================================================================-->
	<script src="../../assests/vendor/parallax100/parallax100.js"></script>
	<script>
        $('.parallax100').parallax100();
	</script>
<!--===============================================================================================-->
	<script src="../../assests/vendor/MagnificPopup/jquery.magnific-popup.min.js"></script>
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
	<script src="../../assests/vendor/isotope/isotope.pkgd.min.js"></script>
<!--===============================================================================================-->
	<script src="../../assests/vendor/sweetalert/sweetalert.min.js"></script>
<!--===============================================================================================-->
	<script src="../../assests/vendor/perfect-scrollbar/perfect-scrollbar.min.js"></script>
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
	<script src="../../assests/js/main.js"></script>

</body>
</html>