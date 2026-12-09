<?php
session_start();
require_once 'config/db.php';

// Check or mimic active user session status
if (!isset($_SESSION['user_id'])){
    $_SESSION['user_id'] = 1;
}
$user_id = $_SESSION['user_id'];

// ===================================================
// DYNAMIC FEATURE: CALCULATE LIVE WISHLIST COUNTER (UPDATED)
// ===================================================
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

// === CART COUNTER ===
$cart_count = 0;
if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $cart_count += isset($item['quantity']) ? (int)$item['quantity'] : 1;
    }
}

// 1. Capture filters from the URL query string
$current_cat = isset($_GET['category']) ? strtolower(trim($_GET['category'])) : '';
$sort        = isset($_GET['sort']) ? $_GET['sort'] : 'default';
$price       = isset($_GET['price']) ? $_GET['price'] : 'all';
$color       = isset($_GET['color']) ? $_GET['color'] : 'all';
$search      = isset($_GET['search']) ? trim($_GET['search']) : '';

try {
    // 2. Build the exact database query structure
   // 2. Build the exact database query structure
    $sql = "SELECT p.*, 0 as is_in_wishlist 
            FROM products p
            WHERE p.status = 1";
            
    $params = [];

    // Search filter
    if (!empty($search)){
        $search_words = explode(' ', $search);
        $search_conditions = [];
        
        foreach ($search_words as $index => $word){
            $word = trim($word);
            if(!empty($word)){
                $param_key = ":search_" . $index;
                $search_conditions[] = "(p.name LIKE $param_key OR p.description LIKE $param_key)";
                $params[$param_key] = '%' . $word . '%';
            }
        }
        if(!empty($search_conditions)){
            $sql .= " AND (" . implode(' AND ', $search_conditions) . ")";
        }
    }

    // Filter by Category
    if (!empty($current_cat)) {
        $sql .= " AND LOWER(p.category) = :category";
        $params[':category'] = $current_cat;
    }

    // Filter by Color
    if ($color !== 'all') {
        $sql .= " AND LOWER(p.color) = :color";
        $params[':color'] = strtolower($color);
    }

    // Filter by Price Range
    if ($price !== 'all') {
        if ($price === '200.00+' || $price === '200+') {
            $sql .= " AND p.price >= 200.00";
        } else {
            $ranges = explode('-', $price);
            if (count($ranges) === 2) {
                $sql .= " AND p.price BETWEEN :min_price AND :max_price";
                $params[':min_price'] = (float)$ranges[0];
                $params[':max_price'] = (float)$ranges[1];
            }
        }
    }

    $sql .= " GROUP BY p.id";

    // 3. Define Sorting Rules
    switch ($sort) {
        case 'newness':
            $sql .= " ORDER BY p.id DESC";
            break;
        case 'price-low-to-high':
        case 'price_low_high': 
            $sql .= " ORDER BY p.price ASC";
            break;
        case 'price-high-to-low':
        case 'price_high_low': 
            $sql .= " ORDER BY p.price DESC";
            break;
        default:
            $sql .= " ORDER BY p.id DESC";
            break;
    }
    $sql .= " LIMIT 10";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $db_products = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    echo "<p style='color:red; text-align:center;'>SQL Error: " . $e->getMessage() . "</p>";
    $db_products = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<title>Home</title>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
<!--===============================================================================================-->	
	<link rel="icon" type="image/png" href="images/icons/favicon.png"/>
<!--===============================================================================================-->
	<link rel="stylesheet" type="text/css" href="vendor/bootstrap/css/bootstrap.min.css">
<!--===============================================================================================-->
	<link rel="stylesheet" type="text/css" href="fonts/font-awesome-4.7.0/css/font-awesome.min.css">
<!--===============================================================================================-->
	<link rel="stylesheet" type="text/css" href="fonts/iconic/css/material-design-iconic-font.min.css">
<!--===============================================================================================-->
	<link rel="stylesheet" type="text/css" href="fonts/linearicons-v1.0.0/icon-font.min.css">
<!--===============================================================================================-->
	<link rel="stylesheet" type="text/css" href="vendor/animate/animate.css">
<!--===============================================================================================-->	
	<link rel="stylesheet" type="text/css" href="vendor/css-hamburgers/hamburgers.min.css">
<!--===============================================================================================-->
	<link rel="stylesheet" type="text/css" href="vendor/animsition/css/animsition.min.css">
<!--===============================================================================================-->
	<link rel="stylesheet" type="text/css" href="vendor/select2/select2.min.css">
<!--===============================================================================================-->	
	<link rel="stylesheet" type="text/css" href="vendor/daterangepicker/daterangepicker.css">
<!--===============================================================================================-->
	<link rel="stylesheet" type="text/css" href="vendor/slick/slick.css">
<!--===============================================================================================-->
	<link rel="stylesheet" type="text/css" href="vendor/MagnificPopup/magnific-popup.css">
<!--===============================================================================================-->
	<link rel="stylesheet" type="text/css" href="vendor/perfect-scrollbar/perfect-scrollbar.css">
<!--===============================================================================================-->
	<link rel="stylesheet" type="text/css" href="css/util.css">
	<link rel="stylesheet" type="text/css" href="css/main.css">
<!--===============================================================================================-->
<style>
.user-menu {
    position: relative;
    display: inline-block;
}

.user-dropdown {
    display: none;
    position: absolute;
    top: 100%;
    right: 0;
    background-color: #ffffff;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
    border-radius: 4px;
    width: 150px;
    z-index: 110;
    padding: 10px 0;
}

.user-menu:hover .user-dropdown {
    display: block;
}

.user-dropdown ul {
    list-style: none;
    margin: 0;
    padding: 0;
}

.user-dropdown ul li a {
    display: block;
    padding: 10px 15px;
    color: #333;
    text-decoration: none;
    font-size: 14px;
    transition: background-color 0.3s, color 0.3s;
}

.user-dropdown ul li a:hover {
    background-color: #717fe0;
    color: #fff;
}
</style>
</head>

<body class="animsition">
	
	<!-- Header -->
	<header>
		<!-- Header desktop -->
		<div class="container-menu-desktop">
			<!-- Topbar -->
			<div class="top-bar">
				<div class="content-topbar flex-sb-m h-full container">
					<div class="left-top-bar">
						Free shipping for standard order over $100
					</div>

					<div class="right-top-bar flex-w h-full">
						<a href="#" class="flex-c-m trans-04 p-lr-25">
							Help & FAQs
						</a>

						<a href="#" class="flex-c-m trans-04 p-lr-25">
							My Account
						</a>

						<a href="#" class="flex-c-m trans-04 p-lr-25">
							EN
						</a>

						<a href="#" class="flex-c-m trans-04 p-lr-25">
							USD
						</a>
					</div>
				</div>
			</div>

			<div class="wrap-menu-desktop">
				<nav class="limiter-menu-desktop container">
					
					<!-- Logo desktop -->		
					<a href="index.php" class="logo">
						<img src="images/icons/logo-01.png" alt="IMG-LOGO">
					</a>

					<!-- Menu desktop -->
					<div class="menu-desktop">
						<ul class="main-menu">
							<li class="active-menu">
								<a href="index.php">Home</a>
								<ul class="sub-menu">
									<li><a href="index.php">Homepage 1</a></li>
								</ul>
							</li>

							<li>
								<a href="product.php">Shop</a>
							</li>

							<li>
								<a href="blog.php">Blog</a>
							</li>

							<li>
								<a href="about.php">About</a>
							</li>

							<li>
								<a href="contact.php">Contact</a>
							</li>
						</ul>
					</div>	

					<!-- Icon header -->
                    <div class="wrap-icon-header flex-w flex-r-m">
                        <div class="icon-header-item cl2 hov-cl1 trans-04 p-l-22 p-r-11 icon-header-noti js-show-cart" data-notify="<?php echo $cart_count; ?>">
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

		<!-- Modal Search -->
		<div class="modal-search-header flex-c-m trans-04 js-hide-modal-search">
			<div class="container-search-header">
				<button class="flex-c-m btn-hide-modal-search trans-04 js-hide-modal-search">
					<img src="images/icons/icon-close2.png" alt="CLOSE">
				</button>

				<form class="wrap-search-header flex-w p-l-15" action="index.php" method="GET">
					<button class="flex-c-m trans-04">
						<i class="zmdi zmdi-search"></i>
					</button>
					<input class="plh3" type="text" name="search" placeholder="Search...">
				</form>
			</div>
		</div>
	</header>

	<!-- Cart -->
	<div class="wrap-header-cart js-panel-cart">
		<div class="s-full js-hide-cart"></div>
        <div class="header-cart flex-col-l p-l-65 p-r-25">
            <div class="header-cart-title flex-w flex-sb-m p-b-8">
              <span class="mtext-103 cl2">
				Your Cart
			  </span>
              <div class="fs-35 lh-10 cl2 p-lr-5 pointer hov-cl1 trans-04 js-hide-cart">
                 <i class="zmdi zmdi-close"></i>
              </div>
            </div>
            <div class="header-cart-content flex-w js-pscroll">
                <ul class="header-cart-wrapitem w-full">
                   <?php 
                   $total_price = 0;

                   if (isset($_SESSION['cart']) && !empty($_SESSION['cart'])): 
                     foreach ($_SESSION['cart'] as $cart_item):
                        try {
                            $stmt = $pdo->prepare("SELECT name, price, image FROM products WHERE id = :id");
                            $stmt->execute(['id' => $cart_item['product_id']]);
                            $db_prod = $stmt->fetch(PDO::FETCH_ASSOC);
                        } catch (Exception $e) {
                            $db_prod = false;
                        }

                        if ($db_prod):
                            $subtotal = $db_prod['price'] * $cart_item['quantity'];
                            $total_price += $subtotal;
                            $imgFile = !empty($db_prod['image']) ? $db_prod['image'] : 'placeholder.jpg';
                   ?>
                        <li class="header-cart-item flex-w flex-t m-b-12">
                            <div class="header-cart-item-img">
                               <img src="uploads/products/<?php echo rawurlencode(trim($imgFile)); ?>" alt="Product Image">
                            </div>

                            <div class="header-cart-item-txt p-t-8">
                                <a href="customer/product-detail.php?id=<?php echo $cart_item['product_id']; ?>" class="header-cart-item-name m-b-18 hov-cl1 trans-04">
                                    <?php echo htmlspecialchars($db_prod['name']); ?>
                                </a>

                                <span class="header-cart-item-info">
                                    <?php echo $cart_item['quantity']; ?> x $<?php echo number_format($db_prod['price'], 2); ?>
                                </span>
                                <small class="text-muted d-block text-uppercase" style="font-size: 10px; font-family: monospace;">
                                    Size: <?php echo htmlspecialchars($cart_item['size']); ?> | Color: <?php echo htmlspecialchars($cart_item['color']); ?>
                                </small>
                            </div>
                        </li>
                   <?php 
                        endif;
                     endforeach; 
                   else: 
                   ?>
                        <li class="text-center p-t-20 p-b-20 text-muted">Your cart is currently empty.</li>
                   <?php endif; ?>
                </ul>

                <div class="w-full">
                    <div class="header-cart-total w-full p-tb-40">
                       Total: $<?php echo number_format($total_price, 2); ?>
                    </div>
                </div>

				<div class="header-cart-buttons flex-w w-full">
					<a href="shoping-cart.php" class="flex-c-m stext-101 cl0 size-107 bg3 bor2 hov-btn3 p-lr-15 trans-04 m-r-8 m-b-10">
						View Cart
					</a>

					<a href="shoping-cart.php" class="flex-c-m stext-101 cl0 size-107 bg3 bor2 hov-btn3 p-lr-15 trans-04 m-b-10">
						Check Out
					</a>
				</div>
			</div>
		</div>
	</div>

	<!-- Slider -->
	<section class="section-slide">
		<div class="wrap-slick1">
			<div class="slick1">
				<div class="item-slick1" style="background-image: url(images/slide-01.jpg);">
					<div class="container h-full">
						<div class="flex-col-l-m h-full p-t-100 p-b-30 respon5">
							<div class="layer-slick1 animated visible-false" data-appear="fadeInDown" data-delay="0">
								<span class="ltext-101 cl2 respon2">
									Women Collection 2018
								</span>
							</div>
								
							<div class="layer-slick1 animated visible-false" data-appear="fadeInUp" data-delay="800">
								<h2 class="ltext-201 cl2 p-t-19 p-b-43 respon1">
									NEW SEASON
								</h2>
							</div>
								
							<div class="layer-slick1 animated visible-false" data-appear="zoomIn" data-delay="1600">
								<a href="product.php?category=women" class="flex-c-m stext-101 cl0 size-101 bg1 bor1 hov-btn1 p-lr-15 trans-04">
									Shop Now
								</a>
							</div>
						</div>
					</div>
				</div>

				<div class="item-slick1" style="background-image: url(images/slide-02.jpg);">
					<div class="container h-full">
						<div class="flex-col-l-m h-full p-t-100 p-b-30 respon5">
							<div class="layer-slick1 animated visible-false" data-appear="rollIn" data-delay="0">
								<span class="ltext-101 cl2 respon2">
									Men New-Season
								</span>
							</div>
								
							<div class="layer-slick1 animated visible-false" data-appear="lightSpeedIn" data-delay="800">
								<h2 class="ltext-201 cl2 p-t-19 p-b-43 respon1">
									Jackets & Coats
								</h2>
							</div>
								
							<div class="layer-slick1 animated visible-false" data-appear="slideInUp" data-delay="1600">
								<a href="product.php?category=men" class="flex-c-m stext-101 cl0 size-101 bg1 bor1 hov-btn1 p-lr-15 trans-04">
									Shop Now
								</a>
							</div>
						</div>
					</div>
				</div>

				<div class="item-slick1" style="background-image: url(images/slide-03.jpg);">
					<div class="container h-full">
						<div class="flex-col-l-m h-full p-t-100 p-b-30 respon5">
							<div class="layer-slick1 animated visible-false" data-appear="rotateInDownLeft" data-delay="0">
								<span class="ltext-101 cl2 respon2">
									Men Collection 2018
								</span>
							</div>
								
							<div class="layer-slick1 animated visible-false" data-appear="rotateInUpRight" data-delay="800">
								<h2 class="ltext-201 cl2 p-t-19 p-b-43 respon1">
									New arrivals
								</h2>
							</div>
								
							<div class="layer-slick1 animated visible-false" data-appear="rotateIn" data-delay="1600">
								<a href="product.php?category=men" class="flex-c-m stext-101 cl0 size-101 bg1 bor1 hov-btn1 p-lr-15 trans-04">
									Shop Now
								</a>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
	</section>

	<!-- Banner -->
	<div class="sec-banner bg0 p-t-80 p-b-50">
		<div class="container">
			<div class="row">
				<div class="col-md-6 col-xl-4 p-b-30 m-lr-auto">
					<!-- Block1 -->
					<div class="block1 wrap-pic-w">
						<img src="images/banner-01.jpg" alt="IMG-BANNER">

						<a href="product.php?category=women" class="block1-txt ab-t-l s-full flex-col-l-sb p-lr-38 p-tb-34 trans-03 respon3">
							<div class="block1-txt-child1 flex-col-l">
								<span class="block1-name ltext-102 trans-04 p-b-8">
									Women
								</span>

								<span class="block1-info stext-102 trans-04">
									Spring 2018
								</span>
							</div>

							<div class="block1-txt-child2 p-b-4 trans-05">
								<div class="block1-link stext-101 cl0 trans-09">
									Shop Now
								</div>
							</div>
						</a>
					</div>
				</div>

				<div class="col-md-6 col-xl-4 p-b-30 m-lr-auto">
					<!-- Block1 -->
					<div class="block1 wrap-pic-w">
						<img src="images/banner-02.jpg" alt="IMG-BANNER">

						<a href="product.php?category=men" class="block1-txt ab-t-l s-full flex-col-l-sb p-lr-38 p-tb-34 trans-03 respon3">
							<div class="block1-txt-child1 flex-col-l">
								<span class="block1-name ltext-102 trans-04 p-b-8">
									Men
								</span>

								<span class="block1-info stext-102 trans-04">
									Spring 2018
								</span>
							</div>

							<div class="block1-txt-child2 p-b-4 trans-05">
								<div class="block1-link stext-101 cl0 trans-09">
									Shop Now
								</div>
							</div>
						</a>
					</div>
				</div>
			</div>
		</div>
	</div>

	<!-- Product -->
	<section class="bg0 p-t-23 p-b-140">
		<div class="container">
			<div class="p-b-10">
				<h3 class="ltext-103 cl5">
					Product Overview
				</h3>
			</div>

			<div class="flex-w flex-sb-m p-b-52">
				<div class="flex-w flex-l-m filter-tope-group m-tb-10">
                    <a href="index.php" class="stext-106 cl6 hov10 bor3 trans-04 m-r-32 m-tb-5 <?php echo ($current_cat === '') ? 'how-active1' : ''; ?>">
                      All Products
                    </a>

                    <a href="index.php?category=women" class="stext-106 cl6 hov10 bor3 trans-04 m-r-32 m-tb-5 <?php echo ($current_cat === 'women') ? 'how-active1' : ''; ?>">
                       Women
                    </a>

                    <a href="index.php?category=men" class="stext-106 cl6 hov10 bor3 trans-04 m-r-32 m-tb-5 <?php echo ($current_cat === 'men') ? 'how-active1' : ''; ?>">
                       Men
                    </a>         
                </div>

				<div class="flex-w flex-c-m m-tb-10">
					<div class="flex-c-m stext-106 cl6 size-104 bor4 pointer hov-btn3 trans-04 m-r-8 m-tb-4 js-show-filter">
						<i class="icon-filter cl2 m-r-6 fs-15 trans-04 zmdi zmdi-filter-list"></i>
						<i class="icon-close-filter cl2 m-r-6 fs-15 trans-04 zmdi zmdi-close dis-none"></i>
						 Filter
					</div>
				</div>

				<!-- Filter -->
				<div class="dis-none panel-filter w-full p-t-10">
					<div class="wrap-filter flex-w bg6 w-full p-lr-40 p-t-27 p-lr-15-sm">
						<div class="filter-col1 p-r-15 p-b-27">
							<div class="mtext-102 cl2 p-b-15">
								Sort By
							</div>

							<ul>
								<li class="p-b-6">
									<a href="index.php?sort=default" class="filter-link stext-106 trans-04">
										Default
									</a>
								</li>

								<li class="p-b-6">
									<a href="index.php?sort=popularity" class="filter-link stext-106 trans-04">
										Popularity
									</a>
								</li>

								<li class="p-b-6">
									<a href="index.php?sort=rating" class="filter-link stext-106 trans-04">
										Average rating
									</a>
								</li>

								<li class="p-b-6">
									<a href="index.php?sort=newness" class="filter-link stext-106 trans-04 filter-link-active">
										Newness
									</a>
								</li>

								<li class="p-b-6">
									<a href="index.php?sort=price-low-to-high" class="filter-link stext-106 trans-04">
										Price: Low to High
									</a>
								</li>

								<li class="p-b-6">
									<a href="index.php?sort=price-high-to-low" class="filter-link stext-106 trans-04">
										Price: High to Low
									</a>
								</li>
							</ul>
						</div>

						<div class="filter-col2 p-r-15 p-b-27">
							<div class="mtext-102 cl2 p-b-15">
								Price
							</div>

							<ul>
								<li class="p-b-6">
									<a href="index.php?price=all" class="filter-link stext-106 trans-04 filter-link-active">
										All
									</a>
								</li>

								<li class="p-b-6">
									<a href="index.php?price=0-50" class="filter-link stext-106 trans-04">
										$0.00 - $50.00
									</a>
								</li>

								<li class="p-b-6">
									<a href="index.php?price=50-100" class="filter-link stext-106 trans-04">
										$50.00 - $100.00
									</a>
								</li>

								<li class="p-b-6">
									<a href="index.php?price=100-150" class="filter-link stext-106 trans-04">
										$100.00 - $150.00
									</a>
								</li>

								<li class="p-b-6">
									<a href="index.php?price=150-200" class="filter-link stext-106 trans-04">
										$150.00 - $200.00
									</a>
								</li>

								<li class="p-b-6">
									<a href="index.php?price=200+" class="filter-link stext-106 trans-04">
										$200.00+
									</a>
								</li>
							</ul>
						</div>

						<div class="filter-col3 p-r-15 p-b-27">
							<div class="mtext-102 cl2 p-b-15">
								Color
							</div>

							<ul>
								<li class="p-b-6">
									<span class="fs-15 lh-12 m-r-6" style="color: #222;">
										<i class="zmdi zmdi-circle"></i>
									</span>

									<a href="index.php?color=black" class="filter-link stext-106 trans-04">
										Black
									</a>
								</li>

								<li class="p-b-6">
									<span class="fs-15 lh-12 m-r-6" style="color: #4272d7;">
										<i class="zmdi zmdi-circle"></i>
									</span>

									<a href="index.php?color=blue" class="filter-link stext-106 trans-04 filter-link-active">
										Blue
									</a>
								</li>

								<li class="p-b-6">
									<span class="fs-15 lh-12 m-r-6" style="color: #b3b3b3;">
										<i class="zmdi zmdi-circle"></i>
									</span>

									<a href="index.php?color=grey" class="filter-link stext-106 trans-04">
										Grey
									</a>
								</li>

								<li class="p-b-6">
									<span class="fs-15 lh-12 m-r-6" style="color: #00ad5f;">
										<i class="zmdi zmdi-circle"></i>
									</span>

									<a href="index.php?color=green" class="filter-link stext-106 trans-04">
										Green
									</a>
								</li>

								<li class="p-b-6">
									<span class="fs-15 lh-12 m-r-6" style="color: #fa4251;">
										<i class="zmdi zmdi-circle"></i>
									</span>

									<a href="index.php?color=red" class="filter-link stext-106 trans-04">
										Red
									</a>
								</li>

								<li class="p-b-6">
									<span class="fs-15 lh-12 m-r-6" style="color: #aaa;">
										<i class="zmdi zmdi-circle-o"></i>
									</span>

									<a href="index.php?color=white" class="filter-link stext-106 trans-04">
										White
									</a>
								</li>
							</ul>
						</div>
					</div>
				</div>
			</div>

			<div class="row isotope-grid">
                <?php if (!empty($db_products)): ?>
                    <?php foreach ($db_products as $item): ?>
                        <?php 
                        $clean_category = strtolower(trim($item['category']));
                        $clean_category = str_replace(' ', '-', $clean_category);
                        ?>
                        
                        <div class="col-sm-6 col-md-4 col-lg-3 p-b-35 isotope-item <?php echo htmlspecialchars($clean_category); ?>">
                            <div class="block2">
                                <div class="block2-pic hov-img0">
                                    <?php 
                                    $product_images = !empty($item['all_images']) ? explode(',', $item['all_images']) : [(!empty($item['image']) ? $item['image'] : 'placeholder.jpg')];
                                    $carousel_id = "carouselProduct_" . intval($item['id']);
                                    ?>
                                    
                                    <div id="<?php echo $carousel_id; ?>" class="carousel slide" data-ride="carousel" data-interval="false" style="min-height: 330px; background: #f7f7f7;">
                                        <div class="carousel-inner">
                                            <?php foreach ($product_images as $index => $img): ?>
                                                <div class="carousel-item <?php echo ($index === 0) ? 'active' : ''; ?>">
                                                    <img class="d-block w-100" src="uploads/products/<?php echo rawurlencode(trim($img)); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" style="object-fit: cover; height: 330px;">
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                        <?php if (count($product_images) > 1): ?>
                                            <a class="carousel-control-prev" href="#<?php echo $carousel_id; ?>" role="button" data-slide="prev" style="width: 15%; z-index: 5;">
                                                <span class="carousel-control-prev-icon" aria-hidden="true" style="filter: invert(100%);"></span>
                                            </a>
                                            <a class="carousel-control-next" href="#<?php echo $carousel_id; ?>" role="button" data-slide="next" style="width: 15%; z-index: 5;">
                                                <span class="carousel-control-next-icon" aria-hidden="true" style="filter: invert(100%);"></span>
                                            </a>
                                        <?php endif; ?>
                                    </div>

                                    <a href="customer/product_details.php?id=<?php echo intval($item['id']); ?>" class="block2-btn flex-c-m stext-103 cl2 size-102 bg0 bor2 hov-btn1 p-lr-15 trans-04">
                                        Quick View
                                    </a>
                                </div>

                                <div class="block2-txt flex-w flex-t p-t-14">
                                    <div class="block2-txt-child1 flex-col-l ">
                                        <a href="customer/product_details.php?id=<?php echo intval($item['id']); ?>" class="stext-104 cl4 hov-cl1 trans-04 js-name-b2 p-b-6">
                                            <?php echo htmlspecialchars($item['name']); ?>
                                        </a>
                                        <span class="stext-105 cl3">
                                            $<?php echo number_format($item['price'], 2); ?>
                                        </span>
                                    </div>

                                    <div class="block2-txt-child2 flex-r p-t-3">
                                        <form action="wishlist.php" method="GET" style="display: inline;">
                                            <input type="hidden" name="product_id" value="<?php echo intval($item['id']); ?>">

                                            <?php if (isset($item['is_in_wishlist']) && $item['is_in_wishlist'] == 1): ?>
                                                <input type="hidden" name="action" value="remove_from_shop">
                                                <button type="submit" style="background: none; border: none; padding: 0; cursor: pointer;" class="btn-addwish-b2 dis-block pos-relative">
                                                    <img class="icon-heart2 dis-block trans-04" src="images/icons/icon-heart-02.png" alt="ICON">
                                                </button>
                                            <?php else: ?>
                                                <button type="submit" style="background: none; border: none; padding: 0; cursor: pointer;" class="btn-addwish-b2 dis-block pos-relative">
                                                    <img class="icon-heart1 dis-block trans-04" src="images/icons/icon-heart-01.png" alt="ICON">
                                                    <img class="icon-heart2 dis-block trans-04 ab-t-l" src="images/icons/icon-heart-02.png" alt="ICON">
                                                </button>
                                            <?php endif; ?>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12 text-center p-t-30 p-b-30">
                        <p class="stext-102 cl6">No products found.</p>
                    </div>
                <?php endif; ?>
			</div>

			<!-- Load more -->
			<div class="flex-c-m flex-w w-full p-t-45">
				<a href="product.php" class="flex-c-m stext-101 cl5 size-103 bg2 bor1 hov-btn1 p-lr-15 trans-04">
					Load More
				</a>
			</div>
		</div>
	</section>

	<!-- Footer -->
	<footer class="bg3 p-t-75 p-b-32">
		<div class="container">
			<div class="row">
				<div class="col-sm-6 col-lg-3 p-b-50">
					<h4 class="stext-301 cl0 p-b-30">
						Categories
					</h4>

					<ul>
						<li class="p-b-10">
							<a href="product.php?category=women" class="stext-107 cl7 hov-cl1 trans-04">
								Women
							</a>
						</li>

						<li class="p-b-10">
							<a href="product.php?category=men" class="stext-107 cl7 hov-cl1 trans-04">
								Men
							</a>
						</li>
					</ul>
				</div>

				<div class="col-sm-6 col-lg-3 p-b-50">
					<h4 class="stext-301 cl0 p-b-30">
						Help
					</h4>

					<ul>
						<li class="p-b-10">
							<a href="#" class="stext-107 cl7 hov-cl1 trans-04">
								Track Order
							</a>
						</li>

						<li class="p-b-10">
							<a href="#" class="stext-107 cl7 hov-cl1 trans-04">
								Returns 
							</a>
						</li>

						<li class="p-b-10">
							<a href="#" class="stext-107 cl7 hov-cl1 trans-04">
								Shipping
							</a>
						</li>

						<li class="p-b-10">
							<a href="#" class="stext-107 cl7 hov-cl1 trans-04">
								FAQs
							</a>
						</li>
					</ul>
				</div>

				<div class="col-sm-6 col-lg-3 p-b-50">
					<h4 class="stext-301 cl0 p-b-30">
						GET IN TOUCH
					</h4>

					<p class="stext-107 cl7 size-201">
						Any questions? Let us know in store at 8th floor, 379 Hudson St, New York, NY 10018 or call us on (+1) 96 716 6879
					</p>

					<div class="p-t-27">
						<a href="#" class="fs-18 cl7 hov-cl1 trans-04 m-r-16">
							<i class="fa fa-facebook"></i>
						</a>

						<a href="#" class="fs-18 cl7 hov-cl1 trans-04 m-r-16">
							<i class="fa fa-instagram"></i>
						</a>

						<a href="#" class="fs-18 cl7 hov-cl1 trans-04 m-r-16">
							<i class="fa fa-pinterest-p"></i>
						</a>
					</div>
				</div>

				<div class="col-sm-6 col-lg-3 p-b-50">
					<h4 class="stext-301 cl0 p-b-30">
						Newsletter
					</h4>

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
					<a href="#" class="m-all-1">
						<img src="images/icons/icon-pay-01.png" alt="ICON-PAY">
					</a>

					<a href="#" class="m-all-1">
						<img src="images/icons/icon-pay-02.png" alt="ICON-PAY">
					</a>

					<a href="#" class="m-all-1">
						<img src="images/icons/icon-pay-03.png" alt="ICON-PAY">
					</a>

					<a href="#" class="m-all-1">
						<img src="images/icons/icon-pay-04.png" alt="ICON-PAY">
					</a>

					<a href="#" class="m-all-1">
						<img src="images/icons/icon-pay-05.png" alt="ICON-PAY">
					</a>
				</div>

				<p class="stext-107 cl6 txt-center">
Copyright ©<script>document.write(new Date().getFullYear());</script> All rights reserved | Made with <i class="fa fa-heart-o" aria-hidden="true"></i> by <a href="https://colorlib.com" target="_blank">Colorlib</a> & distributed by <a href="https://themewagon.com" target="_blank">ThemeWagon</a>
				</p>
			</div>
		</div>
	</footer>

	<!-- Back to top -->
	<div class="btn-back-to-top" id="myBtn">
		<span class="symbol-btn-back-to-top">
			<i class="zmdi zmdi-chevron-up"></i>
		</span>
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
		        gallery: {
		        	enabled:true
		        },
		        mainClass: 'mfp-fade'
		    });
		});
	</script>
<!--===============================================================================================-->
	<script src="vendor/isotope/isotope.pkgd.min.js"></script>
<!--===============================================================================================-->
	<script src="vendor/sweetalert/sweetalert.min.js"></script>
	<script>
		$('.js-addwish-b2').on('click', function(e){
            e.preventDefault(); 
            
            var button = $(this);
            var targetUrl = button.attr('href');
            var nameProduct = button.parent().parent().find('.js-name-b2').html();

            $.ajax({
                url: targetUrl,
                type: 'GET',
                success: function(response) {
                    swal(nameProduct, "is added to wishlist !", "success");
                    button.addClass('js-addedwish-b2');
                    button.find('.icon-heart1').addClass('dis-none');
                    button.find('.icon-heart2').removeClass('ab-t-l');
                    button.off('click');
                },
                error: function() {
                    alert("Could not connect to the server to save your item.");
                }
            });
        });

		$('.js-addwish-detail').each(function(){
			var nameProduct = $(this).parent().parent().parent().find('.js-name-detail').html();

			$(this).on('click', function(){
				swal(nameProduct, "is added to wishlist !", "success");
				$(this).addClass('js-addedwish-detail');
				$(this).off('click');
			});
		});

		$('.js-addcart-detail').each(function(){
			var nameProduct = $(this).parent().parent().parent().parent().find('.js-name-detail').html();
			$(this).on('click', function(){
				swal(nameProduct, "is added to cart !", "success");
			});
		});
	</script>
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