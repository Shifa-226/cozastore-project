<?php
session_start();
require_once 'config/db.php'; 

// ==========================================
// SECURITY GUARD: REDIRECT IF NOT REGISTERED/LOGGED IN
// ==========================================
if (!isset($_SESSION['user_id'])) {
    header("Location: register.php"); 
    exit();
}

$user_id = $_SESSION['user_id'];

// ==========================================
// HANDLE ADD TO CART FROM WISHLIST PAGE
// ==========================================
if (isset($_GET['action']) && $_GET['action'] == 'add_to_cart' && isset($_GET['product_id'])) {
    $product_id = intval($_GET['product_id']);
    header("Location: customer/product_details.php?id=" . $product_id);
    exit();
}

// ==========================================
// HANDLE ADDING PRODUCT (Pure PHP Redirect)
// ==========================================
if (isset($_GET['product_id']) && !isset($_GET['action'])) {
    $product_id = intval($_GET['product_id']);

    try {
        $check = $pdo->prepare("SELECT id FROM wishlist WHERE user_id = :user_id AND product_id = :product_id");
        $check->execute([':user_id' => $user_id, ':product_id' => $product_id]);
        
        if ($check->rowCount() === 0) {
            $insert = $pdo->prepare("INSERT INTO wishlist (user_id, product_id) VALUES (:user_id, :product_id)");
            $insert->execute([':user_id' => $user_id, ':product_id' => $product_id]);
        }
    } catch (PDOException $e) {
        die("Database Error: " . $e->getMessage()); 
    }

    header("Location: wishlist.php");
    exit();
}

// ==========================================
// HANDLE REMOVING FROM WISHLIST PAGE 
// ==========================================
if (isset($_GET['action']) && $_GET['action'] == 'remove' && isset($_GET['id'])) {
    $wishlist_id = intval($_GET['id']);
    
    try {
        $delete_stmt = $pdo->prepare("DELETE FROM wishlist WHERE id = :id AND user_id = :user_id");
        $delete_stmt->execute([':id' => $wishlist_id, ':user_id' => $user_id]);
    } catch (PDOException $e) {
        // Fail silently
    }
    
    header("Location: wishlist.php");
    exit();
}

// ==========================================
// FETCH WISHLIST ITEMS DIRECTLY FROM PRODUCTS
// ==========================================
try {
    $query = "SELECT 
                w.id AS wishlist_id, 
                p.id AS product_id, 
                p.name, 
                p.price,
                p.image AS primary_image
              FROM wishlist w 
              JOIN products p ON w.product_id = p.id 
              WHERE w.user_id = :user_id AND p.status = 1
              ORDER BY w.id DESC";
              
    $stmt = $pdo->prepare($query);
    $stmt->execute([':user_id' => $user_id]);
    $wishlist_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $wishlist_items = [];
}

// ==========================================
// LIVE COUNTERS
// ==========================================
$wishlist_count = count($wishlist_items);

$cart_count = 0;
if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $cart_count += isset($item['quantity']) ? (int)$item['quantity'] : 1;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Wishlist - CozaStore</title>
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
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Poppins', sans-serif; }
        body { background-color: #f9fafb; color: #333; padding-top: 40px; padding-bottom: 60px; -webkit-font-smoothing: antialiased; }
        .container { max-width: 1200px; margin: 0 auto; }
        
        /* Top Navigation Header Bar */
        .wishlist-header { display: flex; justify-content: space-between; align-items: center; margin-top: 40px; margin-bottom: 40px; padding-bottom: 20px; border-bottom: 1px solid #eaeaea; }
        .wishlist-header h2 { font-size: 30px; font-weight: 700; color: #111; letter-spacing: -0.5px; position: relative; }
        .wishlist-header h2::after { content: ''; position: absolute; left: 0; bottom: -21px; width: 60px; height: 3px; background-color: #717fe0; }
        .home-btn { display: inline-flex; align-items: center; background-color: #222; color: #fff; text-decoration: none; padding: 11px 24px; border-radius: 30px; font-weight: 600; font-size: 13px; text-transform: uppercase; letter-spacing: 0.8px; transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1); box-shadow: 0 4px 12px rgba(0,0,0,0.08); }
        .home-btn:hover { background-color: #717fe0; color: #fff; text-decoration: none; transform: translateY(-2px); box-shadow: 0 6px 20px rgba(113, 127, 224, 0.3); }
        
        /* Premium E-commerce Responsive Grid Layout */
        .wishlist-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(270px, 1fr)); gap: 30px; margin-bottom: 50px; }
        .product-card { background: #fff; border-radius: 20px; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.02); display: flex; flex-direction: column; transition: all 0.4s cubic-bezier(0.165, 0.84, 0.44, 1); border: 1px solid #f0f0f0; position: relative; }
        .product-card:hover { transform: translateY(-8px); box-shadow: 0 20px 40px rgba(0,0,0,0.08); border-color: #e5e7eb; }
        
        /* Image Display Wrapper Box */
        .image-wrapper { position: relative; width: 100%; height: 350px; overflow: hidden; background-color: #f6f6f6; display: flex; align-items: center; justify-content: center; }
        .product-img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.8s cubic-bezier(0.15, 1, 0.3, 1); }
        .product-card:hover .product-img { transform: scale(1.06); }
        
        /* NO-IMAGE TYPOGRAPHY PLACEMENT */
        .no-img-fallback { width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #f3f4f6 0%, #e5e7eb 100%); color: #a1a5b0; font-size: 84px; font-weight: 700; text-transform: uppercase; letter-spacing: -2px; user-select: none; }
        
        /* Quick Remove Icon on Top Right Corner of Image */
        .quick-remove-btn { position: absolute; top: 15px; right: 15px; background: rgba(255, 255, 255, 0.95); color: #444; text-decoration: none; width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 20px; font-weight: 400; transition: all 0.25s ease; z-index: 10; box-shadow: 0 4px 12px rgba(0,0,0,0.08); backdrop-filter: blur(4px); }
        .quick-remove-btn:hover { background: #e64c3c; color: #fff; text-decoration: none; transform: scale(1.1) rotate(90deg); }
        
        /* Information Text Section */
        .product-info { padding: 22px 22px 0 22px; display: flex; flex-direction: column; }
        .product-title { font-size: 15px; font-weight: 500; color: #555; margin-bottom: 8px; text-decoration: none; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; transition: color 0.2s ease; letter-spacing: -0.2px; }
        .product-card:hover .product-title { color: #111; }
        .product-price { font-size: 17px; font-weight: 600; color: #111; margin-bottom: 20px; }
        
        /* Dynamic Action Buttons Group */
        .action-buttons { display: flex; flex-direction: column; gap: 8px; padding: 0 22px 22px 22px; margin-top: auto; }
        .cart-btn { display: block; text-align: center; background-color: #717fe0; color: #fff; text-decoration: none; padding: 13px 0; border-radius: 30px; font-size: 13px; font-weight: 600; transition: all 0.3s ease; box-shadow: 0 4px 14px rgba(113, 127, 224, 0.25); text-transform: uppercase; letter-spacing: 0.8px; }
        .cart-btn:hover { background-color: #222; color: #fff; text-decoration: none; box-shadow: 0 4px 14px rgba(34, 34, 34, 0.25); transform: translateY(-1px); }
        .remove-btn { display: block; text-align: center; color: #999; text-decoration: none; font-size: 13px; font-weight: 500; padding: 6px 0; transition: color 0.2s ease; margin-top: 2px; }
        .remove-btn:hover { color: #e64c3c; text-decoration: none; }
        
        /* Empty State Screen styling layout */
        .empty-message { background: #fff; padding: 90px 40px; border-radius: 20px; text-align: center; grid-column: 1 / -1; border: 1px solid #f0f0f0; box-shadow: 0 10px 30px rgba(0,0,0,0.01); }
        .empty-icon { font-size: 64px; color: #d1d5db; margin-bottom: 20px; }
        .empty-message p { font-size: 18px; color: #666; margin-bottom: 25px; font-weight: 400; }
        .empty-message .home-btn { padding: 13px 36px; }
    </style>
</head>
<body>
    <div class="animsition">

    <!-- Header -->
	<header class="header-v4">
		<div class="container-menu-desktop">
			<!-- Topbar -->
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
					<!-- Logo desktop -->		
					<a href="index.php" class="logo">
						<img src="images/icons/logo-01.png" alt="IMG-LOGO">
					</a>

					<!-- Menu desktop -->
					<div class="menu-desktop">
						<ul class="main-menu">
							<li>
								<a href="index.php">Home</a>
								<ul class="sub-menu">
									<li><a href="index.php">Homepage</a></li>
								</ul>
							</li>
							<li><a href="product.php">Shop</a></li>
							<li><a href="blog.php">Blog</a></li>
							<li><a href="about.php">About</a></li>
							<li><a href="contact.php">Contact</a></li>
						</ul>
					</div>

                    <!-- Icon header -->
                    <div class="wrap-icon-header flex-w flex-r-m">
                        <a href="shoping-cart.php" class="icon-header-item cl2 hov-cl1 trans-04 p-l-22 p-r-11 icon-header-noti" data-notify="<?php echo $cart_count; ?>">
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
                </nav>
            </div>
        </div>

        <!-- Header Mobile -->
		<div class="wrap-header-mobile">
			<div class="logo-mobile">
				<a href="index.php"><img src="images/icons/logo-01.png" alt="IMG-LOGO"></a>
			</div>

			<div class="wrap-icon-header flex-w flex-r-m m-r-15">
				<a href="shoping-cart.php" class="icon-header-item cl2 hov-cl1 trans-04 p-r-11 p-l-10 icon-header-noti" data-notify="<?php echo $cart_count; ?>">
					<i class="zmdi zmdi-shopping-cart"></i>
				</a>

				<a href="wishlist.php" class="dis-block icon-header-item cl2 hov-cl1 trans-04 p-r-11 p-l-10 icon-header-noti" data-notify="<?php echo $wishlist_count; ?>">
					<i class="zmdi zmdi-favorite-outline"></i>
				</a>
				<a href="profile.php" class="icon-header-item cl2 hov-cl1 trans-04 p-r-11 p-l-22">
                    <i class="zmdi zmdi-account"></i>
                </a>
			</div>

			<div class="btn-show-menu-mobile hamburger hamburger--squeeze">
				<span class="hamburger-box">
					<span class="hamburger-inner"></span>
				</span>
			</div>
		</div>

		<!-- Menu Mobile -->
		<div class="menu-mobile">
			<ul class="topbar-mobile">
				<li><div class="left-top-bar">Free shipping for standard order over $100</div></li>
				<li>
					<div class="right-top-bar flex-w h-full">
						<a href="#" class="flex-c-m p-lr-10 trans-04">Help & FAQs</a>
						<a href="profile.php" class="flex-c-m p-lr-10 trans-04">My Account</a>
						<a href="#" class="flex-c-m p-lr-10 trans-04">EN</a>
						<a href="#" class="flex-c-m p-lr-10 trans-04">USD</a>
					</div>
				</li>
			</ul>

			<ul class="main-menu-m">
				<li><a href="index.php">Home</a></li>
				<li><a href="product.php">Shop</a></li>
				<li><a href="blog.php">Blog</a></li>
				<li><a href="about.php">About</a></li>
				<li><a href="contact.php">Contact</a></li>
			</ul>
		</div>
    </header>

<div class="container">
    <div class="wishlist-header">
        <h2>My Wishlist</h2>
        <a href="index.php" class="home-btn">← Back to Home</a>
    </div>

    <div class="wishlist-grid">
        <?php if (empty($wishlist_items)): ?>
            <div class="empty-message">
                <div class="empty-icon"><i class="zmdi zmdi-favorite-outline"></i></div>
                <p>Your wishlist is currently empty!</p>
                <a href="index.php" class="home-btn">Explore Shop</a>
            </div>
        <?php else: ?>
           <?php foreach ($wishlist_items as $item):
               $raw_img  = !empty($item['primary_image']) ? trim($item['primary_image']) : '';
               $disk_path = 'uploads/products/' . $raw_img;
               $web_path  = 'uploads/products/' . rawurlencode($raw_img);
               $has_valid_image = ($raw_img !== '' && file_exists($disk_path));
               $first_letter = !empty($item['name']) ? strtoupper(substr($item['name'], 0, 1)) : 'P';
            ?>
            <div class="product-card">
                <div class="image-wrapper">
                    <?php if ($has_valid_image): ?>
                        <a href="customer/product_details.php?id=<?php echo intval($item['product_id']); ?>" style="display:block; width:100%; height:100%;">
                            <img src="<?php echo htmlspecialchars($web_path); ?>" class="product-img" alt="<?php echo htmlspecialchars($item['name']); ?>">
                        </a>
                    <?php else: ?>
                        <div class="no-img-fallback">
                            <?php echo htmlspecialchars($first_letter); ?>
                        </div>
                    <?php endif; ?>
                    
                    <a href="wishlist.php?action=remove&id=<?php echo intval($item['wishlist_id']); ?>" class="quick-remove-btn" onclick="return confirm('Remove from Wishlist?');">×</a>
                </div>

                <div class="product-info">
                    <a href="customer/product_details.php?id=<?php echo intval($item['product_id']); ?>" class="product-title" title="<?php echo htmlspecialchars($item['name']); ?>">
                        <?php echo htmlspecialchars($item['name']); ?>
                    </a>
                    <div class="product-price">$<?php echo number_format((float)$item['price'], 2); ?></div>
                </div>
                
                <div class="action-buttons">
                    <a href="wishlist.php?action=add_to_cart&product_id=<?php echo intval($item['product_id']); ?>" class="cart-btn">
                        Add To Cart
                    </a>
                    <a href="wishlist.php?action=remove&id=<?php echo intval($item['wishlist_id']); ?>" class="remove-btn" onclick="return confirm('Remove this item?');">
                        Remove
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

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
                Copyright ©<script>document.write(new Date().getFullYear());</script> All rights reserved.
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
        $(this).css('position','relative');
        $(this).css('overflow','hidden');
        var ps = new PerfectScrollbar(this, {
            wheelSpeed: 1,
            scrollingThreshold: 1000,
            wheelPropagation: false,
        });
        $(window).on('resize', function(){
            ps.update();
        });
    });
</script>
<script src="js/main.js"></script>
</div>
</body>
</html>