<?php
// Force error reporting on so you can see exactly what is breaking
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start(); 

// 1. Security Gate Check: Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php?redirect=checkout");
    exit(); 
}

require_once '../config/db.php'; 
$user_id = $_SESSION['user_id'];

// 2. Cart Validation
if (empty($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    header("Location: shoping-cart.php");
    exit();
}

// Define Counter Variables safely with try/catch to avoid white screens
$cart_count = count($_SESSION['cart']);
$wishlist_count = 0; 

try {
    // Wrapped in case wishlist table structure differs
    $count_stmt = $pdo->prepare("SELECT COUNT(*) FROM wishlist WHERE user_id = :user_id");
    $count_stmt->execute(['user_id' => $user_id]);
    $wishlist_count = (int)$count_stmt->fetchColumn();
} catch (PDOException $e) {
    $wishlist_count = 0; // Quiet fallback
}

// Determine active page layout view variables
$view = $_GET['view'] ?? 'list';
$target_address_id = $_GET['address_id'] ?? null;

// Gather database saved addresses list for selection panel
$saved_addresses = [];
try {
    $addr_stmt = $pdo->prepare("SELECT id, full_name, mobile, address1, address2, city, state, pincode, country FROM addresses WHERE user_id = :id ORDER BY id DESC LIMIT 5");
    $addr_stmt->execute(['id' => $user_id]);
    $saved_addresses = $addr_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error_message = "Address retrieval failed: " . $e->getMessage();
}

$grand_total = 0;
try {
    foreach ($_SESSION['cart'] as $cart_item) {
        $stmt = $pdo->prepare("SELECT price FROM products WHERE id = :id");
        $stmt->execute(['id' => $cart_item['product_id']]);
        if ($db_product = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $grand_total += ($db_product['price'] * $cart_item['quantity']);
        }
    }
} catch (PDOException $e) {
    $error_message = "Pricing calculation failed: " . $e->getMessage();
}
// --- ADD THIS COUPON CALCULATION ---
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
// --- END COUPON CALCULATION ---
$order_success = false;
$generated_order_number = "";

// ==========================================
// 3. EXECUTE ORDER ON CLICK EVENT DETECTED
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    try {
        $pdo->beginTransaction();

        // SCENARIO A: Process raw text entries if checking out from the custom address form
        if ($view === 'form') {
            $firstname = trim($_POST['firstname'] ?? '');
            $lastname  = trim($_POST['lastname'] ?? '');
            $full_name = trim($firstname . ' ' . $lastname);
            $mobile    = trim($_POST['phone'] ?? '');
            $address1  = trim($_POST['address'] ?? '');
            $address2  = trim($_POST['address2'] ?? '');
            $city      = trim($_POST['city'] ?? '');
            $state     = trim($_POST['state'] ?? '');
            $pincode   = trim($_POST['pincode'] ?? '');
            $country   = trim($_POST['country'] ?? '');

            // Store the newly typed address into the user's permanent address book
            $addr_sql = "INSERT INTO addresses (user_id, full_name, mobile, address1, address2, city, state, pincode, country) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $addr_stmt = $pdo->prepare($addr_sql);
            $addr_stmt->execute([$user_id, $full_name, $mobile, $address1, $address2, $city, $state, $pincode, $country]);
            $address_id_to_use = $pdo->lastInsertId();
        } else {
            // SCENARIO B: User chose a pre-existing profile card view
            $address_id_to_use = $_POST['address_id'] ?? $target_address_id;
            if (!$address_id_to_use) {
                throw new Exception("Please select or fill a valid shipping destination.");
            }
        }
        // Capture and validate selected payment method
        $payment_method = $_POST['payment_method'] ?? 'COD';
        $allowed_methods = ['COD', 'Card', 'PayPal'];
        if (!in_array($payment_method, $allowed_methods, true)) {
            $payment_method = 'COD';
        }
        $payment_status = ($payment_method === 'COD') ? 'Pending' : 'Paid';
        // Generate an order tracking number
        $order_number = 'ORD-' . strtoupper(bin2hex(random_bytes(5)));
        
        // Insert parent record into main orders table
        $order_sql = "INSERT INTO orders (order_number, user_id, address_id, total_amount, status) VALUES (?, ?, ?, ?, 'Pending')";
        $order_stmt = $pdo->prepare($order_sql);
        $order_stmt->execute([$order_number, $user_id, $address_id_to_use, $final_total]);
        $order_id = $pdo->lastInsertId();

        // Loop over individual elements inside the session cart array
        foreach ($_SESSION['cart'] as $cart_item) {
            $p_stmt = $pdo->prepare("SELECT name, price FROM products WHERE id = :id");
            $p_stmt->execute(['id' => $cart_item['product_id']]);
            $prod_info = $p_stmt->fetch(PDO::FETCH_ASSOC);

            if ($prod_info) {
                $item_stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, price, quantity, size, color) VALUES (?, ?, ?, ?, ?, ?)");
                $item_stmt->execute([
                    $order_id, 
                    $cart_item['product_id'], 
                    $prod_info['price'], 
                    $cart_item['quantity'], 
                    $cart_item['size'] ?? '', 
                    $cart_item['color'] ?? ''
                ]);
            }
        }

        $pdo->commit();
        
        // Clear the cart storage following booking fulfillment 
        $_SESSION['cart'] = [];
        unset($_SESSION['coupon']);
        $generated_order_number = $order_number;
        $order_success = true;

    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error_message = "Order placement transaction failed: " . $e->getMessage();
    }
}

// SMART ROUTING FOR FIRST-TIME USERS
if (!$order_success && empty($saved_addresses) && $view !== 'form') {
    header("Location: checkout.php?view=form&action=new");
    exit();
}

$selected_address = null;
if ($target_address_id) {
    try {
        $addr_match_stmt = $pdo->prepare("SELECT * FROM addresses WHERE id = ? AND user_id = ?");
        $addr_match_stmt->execute([$target_address_id, $user_id]);
        $selected_address = $addr_match_stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $error_message = "Selected address lookup failed: " . $e->getMessage();
    }
}

// Fallback Account Information
$user_first_name = $user_last_name = $user_email = $user_phone = "";
try {
    $user_stmt = $pdo->prepare("SELECT first_name, last_name, email, mobile FROM users WHERE id = :id");
    $user_stmt->execute(['id' => $user_id]);
    if ($user_data = $user_stmt->fetch(PDO::FETCH_ASSOC)) {
        $user_first_name = $user_data['first_name'] ?? '';
        $user_last_name  = $user_data['last_name'] ?? '';
        $user_email      = $user_data['email'] ?? '';
        $user_phone      = $user_data['mobile'] ?? '';
    }
} catch (PDOException $e) {
    // Fallback gracefully without breaking layout initialization
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Secure Checkout Process</title>
    <link rel="icon" type="image/png" href="../images/icons/favicon.png"/>
    <link rel="stylesheet" type="text/css" href="../vendor/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" type="text/css" href="../fonts/font-awesome-4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" type="text/css" href="../fonts/iconic/css/material-design-iconic-font.min.css">
    <link rel="stylesheet" type="text/css" href="../fonts/linearicons-v1.0.0/icon-font.min.css">
    <link rel="stylesheet" type="text/css" href="../vendor/animate/animate.css">
    <link rel="stylesheet" type="text/css" href="../vendor/css-hamburgers/hamburgers.min.css">
    <link rel="stylesheet" type="text/css" href="../vendor/animsition/css/animsition.min.css">
    <link rel="stylesheet" type="text/css" href="../vendor/select2/select2.min.css">
    <link rel="stylesheet" type="text/css" href="../vendor/perfect-scrollbar/perfect-scrollbar.css">
    <link rel="stylesheet" type="text/css" href="../css/util.css">
    <link rel="stylesheet" type="text/css" href="../css/main.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" type="text/css" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f8f9fa; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
        .address-card-container { max-width: 600px; margin: 40px auto; background: #ffffff; border-radius: 16px; padding: 30px; box-shadow: 0 4px 20px rgba(0,0,0,0.04); border: 1px solid #eef0f2; }
        .panel-header { display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #eef0f2; padding-bottom: 15px; margin-bottom: 20px; }
        .address-item-row { display: flex; align-items: center; padding: 16px; border: 1px solid #e9ecef; border-radius: 12px; margin-bottom: 12px; cursor: pointer; transition: all 0.2s ease; background: #fff; text-decoration: none; color: inherit; }
        .address-item-row:hover { border-color: #0d6efd; background-color: #f8faff; }
        .icon-sphere { width: 40px; height: 40px; background: #f1f3f5; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #495057; margin-right: 15px; flex-shrink: 0; }
        .info-block { flex-grow: 1; min-width: 0; }
        .meta-title-line { font-weight: 700; color: #212529; font-size: 15px; margin-bottom: 3px; display: flex; align-items: center; gap: 8px; }
        .badge-recent { color: #198754; font-size: 11px; background: #e8f5e9; padding: 2px 6px; border-radius: 4px; }
        .addr-string-preview { font-size: 13px; color: #5c636a; margin: 0; }
        .add-new-nav-btn { font-size: 14px; font-weight: 600; text-decoration: none; color: #0d6efd; display: inline-flex; align-items: center; gap: 4px; }
    </style>
</head>
<body>
    <div class="animsition">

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
                    <a href="../index.php" class="logo">
                        <img src="../images/icons/logo-01.png" alt="IMG-LOGO">
                    </a>

                    <div class="menu-desktop">
                        <ul class="main-menu">
                            <li><a href="../index.php">Home</a></li>
                            <li><a href="../product.php">Shop</a></li>
                            <li><a href="../blog.php">Blog</a></li>
                            <li><a href="../about.php">About</a></li>
                            <li><a href="../contact.php">Contact</a></li>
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
                            <a href="../shoping-cart.php" class="icon-header-item cl2 hov-cl1 trans-04 p-l-22 p-r-11 icon-header-noti js-show-cart" data-notify="<?php echo $cart_count; ?>">
                               <i class="zmdi zmdi-shopping-cart"></i>
                            </a>

                            <a href="../wishlist.php" class="dis-block icon-header-item cl2 hov-cl1 trans-04 p-l-22 p-r-11 icon-header-noti" data-notify="<?php echo $wishlist_count; ?>">
                               <i class="zmdi zmdi-favorite-outline"></i>
                            </a>
							<div>
                        <ul class="main-menu menu-session">
                            <li>
                                <a href="../profile.php" class="icon-header-item cl2 hov-cl1 trans-04 p-l-5 p-r-11" style="font-size: 24px;">
                                   <i class="zmdi zmdi-account"></i>
                                </a>
                                <ul class="sub-menu">
                                    <li><a href="../profile.php">My Profile</a></li>
                                    <li><a href="my-orders.php">Purchase History</a></li>
                                    <li><a href="../logout.php">Logout</a></li>
                                </ul>
                            </li>
                        </ul>
                    </div>
							
                        </div>
					</div>
				</nav>
			</div>	
		</div>

        <div class="menu-mobile">
            <ul class="main-menu-m">
                <li><a href="../index.php">Home</a></li>
                <li><a href="../product.php">Shop</a></li>
                <li><a href="../blog.php">Blog</a></li>
                <li><a href="../about.php">About</a></li>
                <li><a href="../contact.php">Contact</a></li>
            </ul>
        </div>
    </header>

<div class="container mt-4 pb-5">

    <?php if (!empty($error_message)): ?>
        <div class="alert alert-danger border-0 shadow-sm rounded-3 mx-auto my-3" style="max-width: 600px;">
            <i class="fa-solid fa-triangle-exclamation me-2"></i> <?php echo htmlspecialchars($error_message); ?>
        </div>
    <?php endif; ?>

    <?php if ($order_success): ?>
        <div class="card border-0 shadow-sm p-5 text-center bg-white rounded-4 mx-auto" style="max-width:600px; margin-top:50px;">
            <i class="fa-solid fa-circle-check fa-4x text-success mb-3"></i>
            <h3 class="fw-bold text-success">Order Placed Successfully!</h3>
            <p class="text-muted mt-2">Your reference tracking ID is: <br><strong class="text-dark fs-5"><?php echo htmlspecialchars($generated_order_number); ?></strong></p>
            <div class="mt-4 d-flex justify-content-center gap-3">
                <a href="my-orders.php" class="btn btn-primary rounded-pill px-4 py-2 fw-bold">View My Orders</a>
                <a href="../index.php" class="btn btn-dark rounded-pill px-4 py-2 fw-bold">Back to Homepage</a>
            </div>
        </div>

    <?php else: ?>

        <?php if ($view === 'list'): ?>
            <div class="address-card-container">
                <div class="panel-header">
                    <h5 class="fw-bold m-0 text-dark"><i class="fa-solid fa-address-book me-2 text-secondary"></i>Use a Saved Address</h5>
                    <a href="checkout.php?view=form&action=new" class="add-new-nav-btn"><i class="fa-solid fa-plus"></i> Add new address</a>
                </div>
                <div class="address-list-wrapper">
                    <?php foreach ($saved_addresses as $index => $addr): 
                        $full_string = htmlspecialchars($addr['address1'] . (!empty($addr['address2']) ? ', ' . $addr['address2'] : '') . ', ' . $addr['city'] . ', ' . $addr['state'] . ' ' . $addr['pincode'] . ', ' . $addr['country']);
                    ?>
                        <div class="address-item-row" onclick="location.href='checkout.php?view=summary&address_id=<?php echo $addr['id']; ?>'">
                            <div class="icon-sphere"><i class="fa-solid fa-location-dot"></i></div>
                            <div class="info-block">
                                <div class="meta-title-line">
                                    <span><?php echo htmlspecialchars($addr['full_name']); ?></span>
                                    <?php if ($index === 0): ?><span class="badge-recent">Recent</span><?php endif; ?>
                                </div>
                                <p class="addr-string-preview text-truncate"><?php echo $full_string; ?></p>
                                <small class="text-muted">Phone: <?php echo htmlspecialchars($addr['mobile']); ?></small>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

        <?php else: ?>
            <?php if (!empty($saved_addresses)): ?>
                <div class="mb-3 mx-auto" style="max-width: <?php echo ($view === 'form') ? '1100px' : '550px'; ?>;">
                    <a href="checkout.php?view=list" class="text-decoration-none text-secondary small fw-bold"><i class="fa-solid fa-arrow-left me-1"></i> Back to Address Options</a>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="row g-4 mx-auto" style="max-width: <?php echo ($view === 'form') ? '1100px' : '550px'; ?>;">
                    
                    <?php if ($view === 'form'): 
                        $action = $_GET['action'] ?? 'new';
                        $f_name_val = $user_first_name; $l_name_val = $user_last_name;
                    ?>
                        <div class="col-lg-7">
                            <div class="card shadow-sm border-0 p-4 bg-white rounded-4">
                                <h4 class="fw-bold text-dark border-bottom pb-3 mb-4">Shipping Information</h4>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label text-muted fw-semibold small text-uppercase">First Name *</label>
                                        <input type="text" name="firstname" class="form-control p-2" value="<?php echo htmlspecialchars($f_name_val); ?>" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label text-muted fw-semibold small text-uppercase">Last Name *</label>
                                        <input type="text" name="lastname" class="form-control p-2" value="<?php echo htmlspecialchars($l_name_val); ?>" required>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label text-muted fw-semibold small text-uppercase">Email *</label>
                                        <input type="email" name="email" class="form-control p-2" value="<?php echo htmlspecialchars($user_email); ?>" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label text-muted fw-semibold small text-uppercase">Phone *</label>
                                        <input type="tel" name="phone" class="form-control p-2" value="<?php echo htmlspecialchars($action === 'edit' ? $selected_address['mobile'] : $user_phone); ?>" required>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label text-muted fw-semibold small text-uppercase">Country *</label>
                                    <input type="text" name="country" class="form-control p-2" value="<?php echo htmlspecialchars($selected_address['country'] ?? ''); ?>" required>
                                </div>
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label text-muted fw-semibold small text-uppercase">State *</label>
                                        <input type="text" name="state" class="form-control p-2" value="<?php echo htmlspecialchars($selected_address['state'] ?? ''); ?>" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label text-muted fw-semibold small text-uppercase">City *</label>
                                        <input type="text" name="city" class="form-control p-2" value="<?php echo htmlspecialchars($selected_address['city'] ?? ''); ?>" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label text-muted fw-semibold small text-uppercase">Pincode *</label>
                                        <input type="text" name="pincode" class="form-control p-2" value="<?php echo htmlspecialchars($selected_address['pincode'] ?? ''); ?>" required>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label text-muted fw-semibold small text-uppercase">Street Line 1 *</label>
                                    <input type="text" name="address" class="form-control p-2" value="<?php echo htmlspecialchars($selected_address['address1'] ?? ''); ?>" required>
                                </div>
                                <div class="mb-4">
                                    <label class="form-label text-muted fw-semibold small text-uppercase">Street Line 2</label>
                                    <input type="text" name="address2" class="form-control p-2" value="<?php echo htmlspecialchars($selected_address['address2'] ?? ''); ?>">
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <input type="hidden" name="address_id" value="<?php echo htmlspecialchars($target_address_id); ?>">
                    <?php endif; ?>

                    <div class="<?php echo ($view === 'form') ? 'col-lg-5' : 'col-12'; ?>">
                        <div class="card shadow-sm border-0 p-4 bg-white rounded-4">
                            <h4 class="fw-bold text-dark border-bottom pb-3 mb-3">Your Summary</h4>
                            
                            <?php if ($view === 'summary' && $selected_address): ?>
                                <div class="alert alert-light border p-3 rounded-3 mb-4">
                                    <h6 class="fw-bold mb-1 text-dark"><i class="fa-solid fa-truck me-2 text-secondary"></i>Shipping Destination:</h6>
                                    <p class="small text-muted mb-0">
                                        <strong><?php echo htmlspecialchars($selected_address['full_name']); ?></strong><br>
                                        <?php echo htmlspecialchars($selected_address['address1'] . ', ' . $selected_address['city'] . ', ' . $selected_address['state'] . ' ' . $selected_address['pincode']); ?><br>
                                        Phone: <?php echo htmlspecialchars($selected_address['mobile']); ?>
                                    </p>
                                </div>
                            <?php endif; ?>

                            <div class="order-items-summary-list mb-4">
                                <?php 
                                foreach ($_SESSION['cart'] as $cart_item):
                                    try {
                                        $stmt = $pdo->prepare("SELECT name, price, image FROM products WHERE id = :id");
                                        $stmt->execute(['id' => $cart_item['product_id']]);
                                        if ($db_product = $stmt->fetch(PDO::FETCH_ASSOC)):
                                            $item_total = $db_product['price'] * $cart_item['quantity'];
                                            $image_path = '../uploads/products/' . (!empty($db_product['image']) ? trim($db_product['image']) : 'placeholder.jpg');
                                    ?>
                                        <div class="d-flex justify-content-between align-items-center border-bottom py-3">
                                            <div class="d-flex align-items-center" style="min-width:0; flex:1;">
                                                <div style="width:50px; height:50px; background-color:#f8f9fa; border-radius:6px; margin-right:15px; flex-shrink:0; border:1px solid #e9ecef; overflow:hidden; display:flex; align-items:center; justify-content:center;">
                                                    <?php if (!empty($db_product['image'])): ?>
                                                        <img src="<?php echo htmlspecialchars($image_path); ?>" style="width:100%; height:100%; object-fit:cover;">
                                                    <?php else: ?>
                                                        <div style="font-weight:700; color:#adb5bd;"><?php echo htmlspecialchars(mb_substr($db_product['name'],0,1)); ?></div>
                                                    <?php endif; ?>
                                                </div>
                                                <div style="min-width:0; flex:1;">
                                                    <h6 class="mb-1 fw-bold text-dark text-truncate" style="font-size:14px;"><?php echo htmlspecialchars($db_product['name']); ?></h6>
                                                    <small class="text-muted">Qty: <b><?php echo $cart_item['quantity']; ?></b></small>
                                                </div>
                                            </div>
                                            <span class="fw-bold text-dark">$<?php echo number_format($item_total, 2); ?></span>
                                        </div>
                                    <?php 
                                        endif; 
                                    } catch (PDOException $e) {
                                        echo "<p class='text-danger'>Item load error</p>";
                                    }
                                endforeach; ?>
                            </div>

                            <div class="card shadow-sm border-0 p-3 bg-light rounded-3 mb-4">
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="text-muted small">Subtotal</span>
                                    <span class="fw-bold text-secondary small">$<?php echo number_format($grand_total, 2); ?></span>
                                </div>
                                <?php if ($discount > 0): ?>
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="text-success small">Discount (<?php echo htmlspecialchars($applied_code); ?>)</span>
                                    <span class="fw-bold text-success small">-$<?php echo number_format($discount, 2); ?></span>
                                </div>
                                <?php endif; ?>
                                <div class="d-flex justify-content-between border-top pt-2 mt-1">
                                    <span class="fw-bold text-dark">Total</span>
                                    <span class="text-success fw-bold fs-5">$<?php echo number_format($final_total, 2); ?></span>
                                </div>
                            </div>
                            <!-- Select Payment Method -->
                            <div class="mb-4">
                                <h6 class="fw-bold text-dark mb-2">Select Payment Method</h6>
                                <div class="border rounded-3 p-3 bg-white">
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="radio" name="payment_method" id="payCOD" value="COD" checked>
                                        <label class="form-check-label fw-semibold" for="payCOD">
                                            Cash on Delivery (COD)
                                        </label>
                                    </div>
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="radio" name="payment_method" id="payCard" value="Card">
                                        <label class="form-check-label fw-semibold" for="payCard">
                                            Credit / Debit Card
                                            <img src="../images/icons/icon-pay-02.png" alt="Visa" style="height:18px; margin-left:6px;">
                                            <img src="../images/icons/icon-pay-03.png" alt="MasterCard" style="height:18px;">
                                            <img src="../images/icons/icon-pay-04.png" alt="Amex" style="height:18px;">
                                            <img src="../images/icons/icon-pay-05.png" alt="Discover" style="height:18px;">
                                        </label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="payment_method" id="payPaypal" value="PayPal">
                                        <label class="form-check-label fw-semibold" for="payPaypal">
                                            PayPal
                                            <img src="../images/icons/icon-pay-01.png" alt="PayPal" style="height:18px; margin-left:6px;">
                                        </label>
                                    </div>
                                </div>
                            </div>
                            <button type="submit" name="place_order" class="btn btn-dark w-100 py-3 rounded-pill fw-bold text-uppercase">
                                Confirm &amp; Place Order
                            </button>
                        </div>
                    </div>

                </div>
            </form>
        <?php endif; ?>

    <?php endif; ?>
</div>
<?php include '../includes/footer.php'; ?>

    <div class="btn-back-to-top" id="myBtn">
        <span class="symbol-btn-back-to-top"><i class="zmdi zmdi-chevron-up"></i></span>
    </div>

    <script src="../vendor/jquery/jquery-3.2.1.min.js"></script>
    <script src="../vendor/animsition/js/animsition.min.js"></script>
    <script src="../vendor/bootstrap/js/popper.js"></script>
    <script src="../vendor/bootstrap/js/bootstrap.min.js"></script>
    <script src="../vendor/select2/select2.min.js"></script>
    <script src="../vendor/perfect-scrollbar/perfect-scrollbar.min.js"></script>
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
    <script src="../js/main.js"></script>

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
</body>
</html>