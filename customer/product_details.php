<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1;
}
$user_id = $_SESSION['user_id'];

// Validate product ID from URL
$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($product_id <= 0) {
    header("Location: ../frontend/php/index.php");
    exit;
}

// Handle Add to Cart POST submission on this page
$cart_added_msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    $qty   = isset($_POST['num-product']) ? max(1, (int)$_POST['num-product']) : 1;
    $size  = isset($_POST['size']) ? trim($_POST['size']) : 'M';
    $color = isset($_POST['color']) ? trim($_POST['color']) : 'Default';

    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    $found = false;
    foreach ($_SESSION['cart'] as &$cart_item) {
        if ((int)$cart_item['product_id'] === $product_id && $cart_item['size'] === $size && $cart_item['color'] === $color) {
            $cart_item['quantity'] += $qty;
            $found = true;
            break;
        }
    }
    unset($cart_item);

    if (!$found) {
        $_SESSION['cart'][] = [
            'product_id' => $product_id,
            'quantity'   => $qty,
            'size'       => $size,
            'color'      => $color
        ];
    }
    $cart_added_msg = 'Added to your cart!';
}

// Fetch main product details
$product = false;
try {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = :id AND status = 1 LIMIT 1");
    $stmt->execute([':id' => $product_id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $product = false;
}

if (!$product) {
    header("Location: ../frontend/php/index.php");
    exit;
}

// Prepare product images array
$product_images = [];
if (!empty($product['all_images'])) {
    foreach (explode(',', $product['all_images']) as $img) {
        $trimmed = trim($img);
        if ($trimmed !== '') {
            $product_images[] = $trimmed;
        }
    }
}
if (empty($product_images)) {
    $product_images[] = !empty($product['image']) ? trim($product['image']) : 'placeholder.jpg';
}

// Fetch related products in the same category
$related_products = [];
try {
    $rel_stmt = $pdo->prepare("SELECT * FROM products WHERE status = 1 AND id != :id AND LOWER(category) = LOWER(:category) ORDER BY id DESC LIMIT 4");
    $rel_stmt->execute([
        ':id'       => $product_id,
        ':category' => $product['category']
    ]);
    $related_products = $rel_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $related_products = [];
}

// Live wishlist counter
$wishlist_count = 0;
try {
    $count_stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM wishlist w
        JOIN products p ON w.product_id = p.id
        WHERE w.user_id = :user_id AND p.status = 1
    ");
    $count_stmt->execute([':user_id' => $user_id]);
    $wishlist_count = (int)$count_stmt->fetchColumn();
} catch (PDOException $e) {
    $wishlist_count = 0;
}

// Live cart counter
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
	<title><?php echo htmlspecialchars($product['name']); ?> - Product Details</title>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
<!--===============================================================================================-->	
	<link rel="icon" type="image/png" href="../assests/images/icons/favicon.png"/>
<!--===============================================================================================-->
	<link rel="stylesheet" type="text/css" href="../assests/vendor/bootstrap/css/bootstrap.min.css">
<!--===============================================================================================-->
	<link rel="stylesheet" type="text/css" href="../assests/fonts/font-awesome-4.7.0/css/font-awesome.min.css">
<!--===============================================================================================-->
	<link rel="stylesheet" type="text/css" href="../assests/fonts/iconic/css/material-design-iconic-font.min.css">
<!--===============================================================================================-->
	<link rel="stylesheet" type="text/css" href="../assests/fonts/linearicons-v1.0.0/icon-font.min.css">
<!--===============================================================================================-->
	<link rel="stylesheet" type="text/css" href="../assests/vendor/animate/animate.css">
<!--===============================================================================================-->	
	<link rel="stylesheet" type="text/css" href="../assests/vendor/css-hamburgers/hamburgers.min.css">
<!--===============================================================================================-->
	<link rel="stylesheet" type="text/css" href="../assests/vendor/animsition/css/animsition.min.css">
<!--===============================================================================================-->
	<link rel="stylesheet" type="text/css" href="../assests/vendor/select2/select2.min.css">
<!--===============================================================================================-->	
	<link rel="stylesheet" type="text/css" href="../assests/vendor/daterangepicker/daterangepicker.css">
<!--===============================================================================================-->
	<link rel="stylesheet" type="text/css" href="../assests/vendor/slick/slick.css">
<!--===============================================================================================-->
	<link rel="stylesheet" type="text/css" href="../assests/vendor/MagnificPopup/magnific-popup.css">
<!--===============================================================================================-->
	<link rel="stylesheet" type="text/css" href="../assests/vendor/perfect-scrollbar/perfect-scrollbar.css">
<!--===============================================================================================-->
	<link rel="stylesheet" type="text/css" href="../assests/css/util.css">
	<link rel="stylesheet" type="text/css" href="../assests/css/main.css">
<!--===============================================================================================-->
</head>
<body class="animsition">
	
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
					<a href="../frontend/php/index.php" class="logo">
						<img src="../assests/images/icons/logo-01.png" alt="IMG-LOGO">
					</a>

					<!-- Menu desktop -->
					<div class="menu-desktop">
						<ul class="main-menu">
							<li><a href="../frontend/php/index.php">Home</a></li>
							<li class="active-menu"><a href="../frontend/php/product.php">Shop</a></li>
							<li><a href="../frontend/php/blog.php">Blog</a></li>
							<li><a href="../frontend/php/about.php">About</a></li>
							<li><a href="../frontend/php/contact.php">Contact</a></li>
						</ul>
					</div>	

					<!-- Icon header -->
					<div class="wrap-icon-header flex-w flex-r-m">
						<div class="icon-header-item cl2 hov-cl1 trans-04 p-l-22 p-r-11 icon-header-noti js-show-cart" data-notify="<?php echo $cart_count; ?>">
							<i class="zmdi zmdi-shopping-cart"></i>
						</div>

						<a href="../frontend/php/wishlist.php" class="dis-block icon-header-item cl2 hov-cl1 trans-04 p-l-22 p-r-11 icon-header-noti" data-notify="<?php echo $wishlist_count; ?>">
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
										<li><a href="my-orders.php">Purchase History</a></li>
										<li><a href="../frontend/php/logout.php">Logout</a></li>
									</ul>
								</li>
							</ul>
						</div>
					</div>
				</nav>
			</div>	
		</div>
	</header>

	<!-- Cart Sidebar -->
	<div class="wrap-header-cart js-panel-cart">
		<div class="s-full js-hide-cart"></div>
		<div class="header-cart flex-col-l p-l-65 p-r-25">
			<div class="header-cart-title flex-w flex-sb-m p-b-8">
				<span class="mtext-103 cl2">Your Cart</span>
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
								$c_stmt = $pdo->prepare("SELECT name, price, image FROM products WHERE id = :id");
								$c_stmt->execute([':id' => $cart_item['product_id']]);
								$db_prod = $c_stmt->fetch(PDO::FETCH_ASSOC);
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
								<img src="../uploads/products/<?php echo rawurlencode(trim($imgFile)); ?>" alt="Product Image">
							</div>
							<div class="header-cart-item-txt p-t-8">
								<a href="product_details.php?id=<?php echo intval($cart_item['product_id']); ?>" class="header-cart-item-name m-b-18 hov-cl1 trans-04">
									<?php echo htmlspecialchars($db_prod['name']); ?>
								</a>
								<span class="header-cart-item-info">
									<?php echo $cart_item['quantity']; ?> x $<?php echo number_format($db_prod['price'], 2); ?>
								</span>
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
					<div class="header-cart-buttons flex-w w-full">
						<a href="../frontend/php/shoping-cart.php" class="flex-c-m stext-101 cl0 size-107 bg3 bor2 hov-btn3 p-lr-15 trans-04 m-r-8 m-b-10">
							View Cart
						</a>
						<a href="../frontend/php/shoping-cart.php" class="flex-c-m stext-101 cl0 size-107 bg3 bor2 hov-btn3 p-lr-15 trans-04 m-b-10">
							Check Out
						</a>
					</div>
				</div>
			</div>
		</div>
	</div>

	<!-- Breadcrumb -->
	<div class="container">
		<div class="bread-crumb flex-w p-l-25 p-r-15 p-t-30 p-lr-0-lg">
			<a href="../frontend/php/index.php" class="stext-109 cl8 hov-cl1 trans-04">
				Home
				<i class="fa fa-angle-right m-l-9 m-r-10" aria-hidden="true"></i>
			</a>

			<a href="../frontend/php/index.php?category=<?php echo urlencode(strtolower($product['category'])); ?>" class="stext-109 cl8 hov-cl1 trans-04">
				<?php echo htmlspecialchars(ucfirst($product['category'])); ?>
				<i class="fa fa-angle-right m-l-9 m-r-10" aria-hidden="true"></i>
			</a>

			<span class="stext-109 cl4">
				<?php echo htmlspecialchars($product['name']); ?>
			</span>
		</div>
	</div>

	<!-- Product Detail -->
	<section class="sec-product-detail bg0 p-t-65 p-b-60">
		<div class="container">
			<?php if (!empty($cart_added_msg)): ?>
				<div class="alert alert-success alert-dismissible fade show" role="alert">
					<strong>Success!</strong> <?php echo htmlspecialchars($cart_added_msg); ?>
					<a href="../frontend/php/shoping-cart.php" class="alert-link ml-2">View Cart</a>
				</div>
			<?php endif; ?>

			<div class="row">
				<div class="col-md-6 col-lg-7 p-b-30">
					<div class="p-l-25 p-r-30 p-lr-0-lg">
						<div class="wrap-slick3 flex-sb flex-w">
							<div class="wrap-slick3-dots"></div>
							<div class="wrap-slick3-arrows flex-sb-m flex-w"></div>

							<div class="slick3 gallery-lb">
								<?php foreach ($product_images as $img): ?>
									<?php $encoded_img = '../uploads/products/' . rawurlencode($img); ?>
									<div class="item-slick3" data-thumb="<?php echo $encoded_img; ?>">
										<div class="wrap-pic-w pos-relative">
											<img src="<?php echo $encoded_img; ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" style="max-height: 550px; object-fit: cover;">

											<a class="flex-c-m size-108 how-pos1 bor0 fs-16 cl10 bg0 hov-btn3 trans-04" href="<?php echo $encoded_img; ?>">
												<i class="fa fa-expand"></i>
											</a>
										</div>
									</div>
								<?php endforeach; ?>
							</div>
						</div>
					</div>
				</div>
					
				<div class="col-md-6 col-lg-5 p-b-30">
					<div class="p-r-50 p-t-5 p-lr-0-lg">
						<h4 class="mtext-105 cl2 js-name-detail p-b-14">
							<?php echo htmlspecialchars($product['name']); ?>
						</h4>

						<span class="mtext-106 cl2">
							$<?php echo number_format((float)$product['price'], 2); ?>
						</span>

						<p class="stext-102 cl3 p-t-23">
							<?php echo !empty($product['description']) ? nl2br(htmlspecialchars($product['description'])) : 'High-quality apparel crafted for everyday comfort and timeless style.'; ?>
						</p>
						
						<!-- Options & Add to Cart Form -->
						<form method="POST" action="product_details.php?id=<?php echo $product_id; ?>" class="p-t-33">
							<div class="flex-w flex-r-m p-b-10">
								<div class="size-203 flex-c-m respon6">
									Size
								</div>

								<div class="size-204 respon6-next">
									<div class="rs1-select2 bor8 bg0">
										<select class="js-select2" name="size">
											<option value="S">Size S</option>
											<option value="M" selected>Size M</option>
											<option value="L">Size L</option>
											<option value="XL">Size XL</option>
										</select>
										<div class="dropDownSelect2"></div>
									</div>
								</div>
							</div>

							<div class="flex-w flex-r-m p-b-10">
								<div class="size-203 flex-c-m respon6">
									Color
								</div>

								<div class="size-204 respon6-next">
									<div class="rs1-select2 bor8 bg0">
										<select class="js-select2" name="color">
											<?php if (!empty($product['color'])): ?>
												<option value="<?php echo htmlspecialchars($product['color']); ?>" selected><?php echo htmlspecialchars(ucfirst($product['color'])); ?></option>
											<?php endif; ?>
											<option value="Black">Black</option>
											<option value="Blue">Blue</option>
											<option value="White">White</option>
											<option value="Grey">Grey</option>
										</select>
										<div class="dropDownSelect2"></div>
									</div>
								</div>
							</div>

							<div class="flex-w flex-r-m p-b-10">
								<div class="size-204 flex-w flex-m respon6-next">
									<div class="wrap-num-product flex-w m-r-20 m-tb-10">
										<div class="btn-num-product-down cl8 hov-btn3 trans-04 flex-c-m">
											<i class="fs-16 zmdi zmdi-minus"></i>
										</div>

										<input class="mtext-104 cl3 txt-center num-product" type="number" name="num-product" value="1" min="1">

										<div class="btn-num-product-up cl8 hov-btn3 trans-04 flex-c-m">
											<i class="fs-16 zmdi zmdi-plus"></i>
										</div>
									</div>

									<button type="submit" name="add_to_cart" class="flex-c-m stext-101 cl0 size-101 bg1 bor1 hov-btn1 p-lr-15 trans-04">
										Add to cart
									</button>
								</div>
							</div>	
						</form>

						<!-- Wishlist Link -->
						<div class="flex-w flex-m p-l-100 p-t-40 respon7">
							<div class="flex-m bor9 p-r-10 m-r-11">
								<a href="../frontend/php/wishlist.php?product_id=<?php echo $product_id; ?>" class="fs-14 cl3 hov-cl1 trans-04 lh-10 p-lr-5 p-tb-2 tooltip100" data-tooltip="Add to Wishlist">
									<i class="zmdi zmdi-favorite"></i> Add to Wishlist
								</a>
							</div>
						</div>
					</div>
				</div>
			</div>

			<!-- Description Tab -->
			<div class="bor10 m-t-50 p-t-43 p-b-40">
				<div class="tab01">
					<ul class="nav nav-tabs" role="tablist">
						<li class="nav-item p-b-10">
							<a class="nav-link active" data-toggle="tab" href="#description" role="tab">Description</a>
						</li>
						<li class="nav-item p-b-10">
							<a class="nav-link" data-toggle="tab" href="#information" role="tab">Additional information</a>
						</li>
					</ul>

					<div class="tab-content p-t-43">
						<div class="tab-pane fade show active" id="description" role="tabpanel">
							<div class="how-pos2 p-lr-15-md">
								<p class="stext-102 cl6">
									<?php echo !empty($product['description']) ? nl2br(htmlspecialchars($product['description'])) : 'Designed for modern versatility and comfort.'; ?>
								</p>
							</div>
						</div>

						<div class="tab-pane fade" id="information" role="tabpanel">
							<div class="row">
								<div class="col-sm-10 col-md-8 col-lg-6 m-lr-auto">
									<ul class="p-lr-28 p-lr-15-sm">
										<li class="flex-w flex-t p-b-7">
											<span class="stext-102 cl3 size-205">Category</span>
											<span class="stext-102 cl6 size-206"><?php echo htmlspecialchars(ucfirst($product['category'])); ?></span>
										</li>
										<?php if (!empty($product['color'])): ?>
										<li class="flex-w flex-t p-b-7">
											<span class="stext-102 cl3 size-205">Color</span>
											<span class="stext-102 cl6 size-206"><?php echo htmlspecialchars(ucfirst($product['color'])); ?></span>
										</li>
										<?php endif; ?>
										<li class="flex-w flex-t p-b-7">
											<span class="stext-102 cl3 size-205">Size</span>
											<span class="stext-102 cl6 size-206">S, M, L, XL</span>
										</li>
									</ul>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>

		<div class="bg6 flex-c-m flex-w size-302 m-t-73 p-tb-15">
			<span class="stext-107 cl6 p-lr-25">
				Category: <?php echo htmlspecialchars(ucfirst($product['category'])); ?>
			</span>
		</div>
	</section>

	<!-- Related Products -->
	<?php if (!empty($related_products)): ?>
	<section class="sec-relate-product bg0 p-t-45 p-b-105">
		<div class="container">
			<div class="p-b-45">
				<h3 class="ltext-106 cl5 txt-center">
					Related Products
				</h3>
			</div>

			<div class="row">
				<?php foreach ($related_products as $rel): ?>
					<?php $rel_img = !empty($rel['image']) ? trim($rel['image']) : 'placeholder.jpg'; ?>
					<div class="col-sm-6 col-md-4 col-lg-3 p-b-35">
						<div class="block2">
							<div class="block2-pic hov-img0">
								<img src="../uploads/products/<?php echo rawurlencode($rel_img); ?>" alt="<?php echo htmlspecialchars($rel['name']); ?>" style="height: 330px; object-fit: cover;">

								<a href="product_details.php?id=<?php echo intval($rel['id']); ?>" class="block2-btn flex-c-m stext-103 cl2 size-102 bg0 bor2 hov-btn1 p-lr-15 trans-04">
									Quick View
								</a>
							</div>

							<div class="block2-txt flex-w flex-t p-t-14">
								<div class="block2-txt-child1 flex-col-l">
									<a href="product_details.php?id=<?php echo intval($rel['id']); ?>" class="stext-104 cl4 hov-cl1 trans-04 js-name-b2 p-b-6">
										<?php echo htmlspecialchars($rel['name']); ?>
									</a>

									<span class="stext-105 cl3">
										$<?php echo number_format((float)$rel['price'], 2); ?>
									</span>
								</div>
							</div>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	</section>
	<?php endif; ?>

	<!-- Footer -->
	<?php include '../includes/footer.php'; ?>

	<!-- Back to top -->
	<div class="btn-back-to-top" id="myBtn">
		<span class="symbol-btn-back-to-top"><i class="zmdi zmdi-chevron-up"></i></span>
	</div>

<!--===============================================================================================-->	
	<script src="../assests/vendor/jquery/jquery-3.2.1.min.js"></script>
<!--===============================================================================================-->
	<script src="../assests/vendor/animsition/js/animsition.min.js"></script>
<!--===============================================================================================-->
	<script src="../assests/vendor/bootstrap/js/popper.js"></script>
	<script src="../assests/vendor/bootstrap/js/bootstrap.min.js"></script>
<!--===============================================================================================-->
	<script src="../assests/vendor/select2/select2.min.js"></script>
	<script>
		$(".js-select2").each(function(){
			$(this).select2({
				minimumResultsForSearch: 20,
				dropdownParent: $(this).next('.dropDownSelect2')
			});
		});
	</script>
<!--===============================================================================================-->
	<script src="../assests/vendor/daterangepicker/moment.min.js"></script>
	<script src="../assests/vendor/daterangepicker/daterangepicker.js"></script>
<!--===============================================================================================-->
	<script src="../assests/vendor/slick/slick.min.js"></script>
	<script src="../assests/js/slick-custom.js"></script>
<!--===============================================================================================-->
	<script src="../assests/vendor/parallax100/parallax100.js"></script>
	<script>
		$('.parallax100').parallax100();
	</script>
<!--===============================================================================================-->
	<script src="../assests/vendor/MagnificPopup/jquery.magnific-popup.min.js"></script>
	<script>
		$('.gallery-lb').each(function() {
			$(this).magnificPopup({
				delegate: 'a',
				type: 'image',
				gallery: { enabled: true },
				mainClass: 'mfp-fade'
			});
		});
	</script>
<!--===============================================================================================-->
	<script src="../assests/vendor/isotope/isotope.pkgd.min.js"></script>
<!--===============================================================================================-->
	<script src="../assests/vendor/sweetalert/sweetalert.min.js"></script>
<!--===============================================================================================-->
	<script src="../assests/vendor/perfect-scrollbar/perfect-scrollbar.min.js"></script>
	<script>
		$('.js-pscroll').each(function(){
			$(this).css('position','relative');
			$(this).css('overflow','hidden');
			var ps = new PerfectScrollbar(this, {
				wheelSpeed: 1,
				scrollingThreshold: 1000,
				wheelPropagation: false,
			});
			$(window).on('resize', function(){ ps.update(); });
		});
	</script>
<!--===============================================================================================-->
	<script src="../assests/js/main.js"></script>

</body>
</html>