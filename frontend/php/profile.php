
<?php
session_start();
require_once '../../config/db.php';

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../customer/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Wishlist count
$wishlist_count = 0;

try {
    $count_stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM wishlist w
        JOIN products p ON w.product_id = p.id
        WHERE w.user_id = :user_id AND p.status = 1
    ");
    $count_stmt->execute(['user_id' => $user_id]);
    $wishlist_count = (int)$count_stmt->fetchColumn();
} catch (PDOException $e) {
    $wishlist_count = 0;
}

// Cart count
$cart_count = 0;

if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $cart_count += isset($item['quantity']) ? (int)$item['quantity'] : 1;
    }
}

// Messages
$profile_error = '';
$profile_success = '';
$address_error = '';
$address_success = '';

// Handle profile update
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    ($_POST['profile_action'] ?? '') === 'update_profile'
) {
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $mobile = trim($_POST['mobile'] ?? '');

    if (
        $first_name === '' ||
        $last_name === '' ||
        $email === '' ||
        $mobile === ''
    ) {
        $profile_error = 'Please fill in all profile fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $profile_error = 'Please enter a valid email address.';
    } else {
        try {
            $check_email = $pdo->prepare("
                SELECT id FROM users
                WHERE email = ? AND id != ?
            ");
            $check_email->execute([$email, $user_id]);

            if ($check_email->fetch()) {
                $profile_error = 'This email address is already registered.';
            } else {
                $update_stmt = $pdo->prepare("
                    UPDATE users
                    SET first_name = ?, last_name = ?, email = ?, mobile = ?
                    WHERE id = ?
                ");

                $update_stmt->execute([
                    $first_name,
                    $last_name,
                    $email,
                    $mobile,
                    $user_id
                ]);

                $_SESSION['user_name'] = $first_name . ' ' . $last_name;
                $_SESSION['user_email'] = $email;

                header("Location: profile.php?profile_updated=1");
                exit();
            }
        } catch (PDOException $e) {
            $profile_error = 'Unable to update profile. Please try again.';
        }
    }
}

if (isset($_GET['profile_updated'])) {
    $profile_success = 'Profile details updated successfully.';
}

// Address form values
$form_values = [
    'id' => '',
    'full_name' => '',
    'mobile' => '',
    'address1' => '',
    'address2' => '',
    'city' => '',
    'state' => '',
    'pincode' => '',
    'country' => ''
];

// Handle adding or updating an address
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['address_action'])) {

    $action = $_POST['address_action'];

    foreach ($form_values as $key => $value) {
        if ($key !== 'id') {
            $form_values[$key] = trim($_POST[$key] ?? '');
        }
    }

    $required_fields = [
        'full_name', 'mobile', 'address1',
        'city', 'state', 'pincode', 'country'
    ];

    foreach ($required_fields as $field) {
        if ($form_values[$field] === '') {
            $address_error = 'Please fill in all required address fields.';
            break;
        }
    }

    if ($address_error === '') {
        try {
            if ($action === 'add') {

                $sql = "INSERT INTO addresses
                    (user_id, full_name, mobile, address1, address2,
                     city, state, pincode, country)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    $user_id,
                    $form_values['full_name'],
                    $form_values['mobile'],
                    $form_values['address1'],
                    $form_values['address2'],
                    $form_values['city'],
                    $form_values['state'],
                    $form_values['pincode'],
                    $form_values['country']
                ]);

            } elseif ($action === 'update') {

                $address_id = (int)($_POST['address_id'] ?? 0);

                $sql = "UPDATE addresses SET
                    full_name = ?,
                    mobile = ?,
                    address1 = ?,
                    address2 = ?,
                    city = ?,
                    state = ?,
                    pincode = ?,
                    country = ?
                    WHERE id = ? AND user_id = ?";

                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    $form_values['full_name'],
                    $form_values['mobile'],
                    $form_values['address1'],
                    $form_values['address2'],
                    $form_values['city'],
                    $form_values['state'],
                    $form_values['pincode'],
                    $form_values['country'],
                    $address_id,
                    $user_id
                ]);

                if ($stmt->rowCount() === 0) {
                    $check = $pdo->prepare("
                        SELECT id FROM addresses
                        WHERE id = ? AND user_id = ?
                    ");
                    $check->execute([$address_id, $user_id]);

                    if (!$check->fetch()) {
                        throw new Exception('Address not found.');
                    }
                }

            } else {
                throw new Exception('Invalid address action.');
            }

            header("Location: profile.php?address_saved=1");
            exit();

        } catch (Exception $e) {
            $address_error = 'Unable to save the address. Please try again.';
        }
    }
}

// Fetch user, addresses and orders
try {
    $stmt = $pdo->prepare("
        SELECT first_name, last_name, email, mobile, created_at
        FROM users
        WHERE id = :id
    ");
    $stmt->execute(['id' => $user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        session_destroy();
        header("Location: ../../customer/login.php");
        exit();
    }

    // Fetch saved addresses
    $addr_stmt = $pdo->prepare("
        SELECT id, full_name, mobile, address1, address2,
               city, state, pincode, country
        FROM addresses
        WHERE user_id = :user_id
        ORDER BY id DESC
    ");
    $addr_stmt->execute(['user_id' => $user_id]);
    $addresses = $addr_stmt->fetchAll(PDO::FETCH_ASSOC);

    // Fetch address selected for editing
    $edit_address = null;

    if (isset($_GET['edit_address'])) {
        $edit_id = (int)$_GET['edit_address'];

        $edit_stmt = $pdo->prepare("
            SELECT id, full_name, mobile, address1, address2,
                   city, state, pincode, country
            FROM addresses
            WHERE id = :id AND user_id = :user_id
        ");

        $edit_stmt->execute([
            'id' => $edit_id,
            'user_id' => $user_id
        ]);

        $edit_address = $edit_stmt->fetch(PDO::FETCH_ASSOC);

        if (!$edit_address) {
            $address_error = 'Address not found.';
        }
    }

    // Fetch orders
    $order_stmt = $pdo->prepare("
        SELECT id, order_number, total_amount, status, created_at
        FROM orders
        WHERE user_id = :user_id
        ORDER BY created_at DESC
    ");
    $order_stmt->execute(['user_id' => $user_id]);
    $orders = $order_stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

// Prepare address form values
$is_editing = !empty($edit_address) ||
    ($_SERVER['REQUEST_METHOD'] === 'POST' &&
     ($_POST['address_action'] ?? '') === 'update');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $is_editing) {
    $form_values = $edit_address;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['address_action'])) {
    $form_values['id'] = (int)($_POST['address_id'] ?? 0);
}

if (isset($_GET['address_saved'])) {
    $address_success = 'Your delivery address has been saved successfully.';
}

// Decide when to show forms
$show_profile_form = !empty($profile_error);

$show_address_form =
    isset($_GET['add_address']) ||
    $is_editing ||
    ($address_error !== '');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - CozaStore</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" type="image/png" href="../../assests/images/icons/favicon.png"/>
    <link rel="stylesheet" href="../../assests/vendor/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="../../assests/fonts/font-awesome-4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="../../assests/fonts/iconic/css/material-design-iconic-font.min.css">
    <link rel="stylesheet" href="../../assests/fonts/linearicons-v1.0.0/icon-font.min.css">
    <link rel="stylesheet" href="../../assests/vendor/animate/animate.css">
    <link rel="stylesheet" href="../../assests/vendor/css-hamburgers/hamburgers.min.css">
    <link rel="stylesheet" href="../../assests/vendor/animsition/css/animsition.min.css">
    <link rel="stylesheet" href="../../assests/vendor/select2/select2.min.css">
    <link rel="stylesheet" href="../../assests/vendor/perfect-scrollbar/perfect-scrollbar.css">
    <link rel="stylesheet" href="../../assests/css/util.css">
    <link rel="stylesheet" href="../../assests/css/main.css">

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
                    <a href="contact.php" class="flex-c-m trans-04 p-lr-25">Help & FAQs</a>
                    <a href="profile.php" class="flex-c-m trans-04 p-lr-25">My Account</a>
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

                <div class="wrap-icon-header flex-w flex-r-m">
                    <a href="shoping-cart.php"
                       class="icon-header-item cl2 hov-cl1 trans-04 p-l-22 p-r-11 icon-header-noti js-show-cart"
                       data-notify="<?php echo $cart_count; ?>">
                        <i class="zmdi zmdi-shopping-cart"></i>
                    </a>

                    <a href="wishlist.php"
                       class="dis-block icon-header-item cl2 hov-cl1 trans-04 p-l-22 p-r-11 icon-header-noti"
                       data-notify="<?php echo $wishlist_count; ?>">
                        <i class="zmdi zmdi-favorite-outline"></i>
                    </a>

                    <a href="profile.php"
                       class="icon-header-item cl2 hov-cl1 trans-04 p-l-5 p-r-11"
                       style="font-size: 24px;">
                        <i class="zmdi zmdi-account"></i>
                    </a>
                </div>
            </nav>
        </div>
    </div>

    <div class="wrap-header-mobile">
        <div class="logo-mobile">
            <a href="index.php">
                <img src="../../assests/images/icons/logo-01.png" alt="IMG-LOGO">
            </a>
        </div>

        <div class="btn-show-menu-mobile hamburger hamburger--squeeze">
            <span class="hamburger-box">
                <span class="hamburger-inner"></span>
            </span>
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
                <p class="text-muted small mb-0">
                    Welcome back, securely manage your profile, addresses, and track your purchases.
                </p>
            </div>

            <a href="index.php" class="btn btn-outline-dark rounded-pill px-4 py-2">
                <i class="fa-solid fa-home me-2"></i>Back to Store
            </a>
        </div>

        <div class="row g-4">

            <!-- PROFILE DETAILS -->
            <div class="col-xl-3 col-lg-4">
                <div class="profile-card p-4 text-center h-100 bg-white d-flex flex-column justify-content-between">

                    <div>
                        <div class="bg-primary-subtle text-primary rounded-circle d-inline-flex align-items-center justify-content-center mb-4 shadow-sm"
                             style="width: 85px; height: 85px; font-size: 2.5rem;">
                            <i class="zmdi zmdi-account"></i>
                        </div>

                        <h4 class="fw-bold mb-1 text-dark">
                            <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>
                        </h4>

                        <p class="text-muted small mb-4">
                            <?php echo htmlspecialchars($user['email']); ?>
                        </p>

                        <div class="text-start bg-light p-3 rounded-3 small border border-light-subtle mb-4">

                            <div class="d-flex align-items-center mb-2">
                                <i class="fa-solid fa-phone text-primary me-2 fa-fw"></i>
                                <div>
                                    <span class="d-block text-muted x-small">Mobile Number</span>
                                    <span class="fw-semibold text-dark">
                                        <?php echo htmlspecialchars($user['mobile'] ?? 'N/A'); ?>
                                    </span>
                                </div>
                            </div>

                            <div class="d-flex align-items-center">
                                <i class="fa-solid fa-calendar-days text-primary me-2 fa-fw"></i>
                                <div>
                                    <span class="d-block text-muted x-small">Member Since</span>
                                    <span class="fw-semibold text-dark">
                                        <?php echo date('d M Y', strtotime($user['created_at'])); ?>
                                    </span>
                                </div>
                            </div>

                        </div>

                        <?php if ($profile_success): ?>
                            <div class="alert alert-success small">
                                <?php echo htmlspecialchars($profile_success); ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($profile_error): ?>
                            <div class="alert alert-danger small">
                                <?php echo htmlspecialchars($profile_error); ?>
                            </div>
                        <?php endif; ?>

                        <button class="btn btn-outline-primary rounded-pill w-100 mb-3"
                                type="button"
                                data-bs-toggle="collapse"
                                data-bs-target="#editProfileForm">
                            <i class="fa-solid fa-pen me-2"></i>Edit Profile
                        </button>

                        <div class="collapse <?php echo $show_profile_form ? 'show' : ''; ?>"
                             id="editProfileForm">

                            <form method="POST" action="profile.php#editProfileForm" class="text-start">

                                <input type="hidden" name="profile_action" value="update_profile">

                                <div class="mb-3">
                                    <label class="form-label small fw-semibold">First Name</label>
                                    <input type="text" name="first_name" class="form-control"
                                           value="<?php echo htmlspecialchars($_POST['first_name'] ?? $user['first_name']); ?>"
                                           required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label small fw-semibold">Last Name</label>
                                    <input type="text" name="last_name" class="form-control"
                                           value="<?php echo htmlspecialchars($_POST['last_name'] ?? $user['last_name']); ?>"
                                           required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label small fw-semibold">Email</label>
                                    <input type="email" name="email" class="form-control"
                                           value="<?php echo htmlspecialchars($_POST['email'] ?? $user['email']); ?>"
                                           required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label small fw-semibold">Mobile Number</label>
                                    <input type="text" name="mobile" class="form-control"
                                           value="<?php echo htmlspecialchars($_POST['mobile'] ?? $user['mobile']); ?>"
                                           required>
                                </div>

                                <button type="submit" class="btn btn-primary rounded-pill w-100 mb-2">
                                    Save Changes
                                </button>

                                <button type="button" class="btn btn-light rounded-pill w-100"
                                        data-bs-toggle="collapse"
                                        data-bs-target="#editProfileForm">
                                    Cancel
                                </button>

                            </form>
                        </div>
                    </div>

                    <a href="logout.php" class="btn btn-outline-danger rounded-pill py-2 w-100 mt-auto">
                        <i class="fa-solid fa-right-from-bracket me-2"></i>Sign Out Securely
                    </a>

                </div>
            </div>

            <!-- DELIVERY ADDRESSES -->
            <div class="col-xl-4 col-lg-4">
                <div class="profile-card p-4 bg-white h-100">

                    <div class="d-flex align-items-center justify-content-between mb-4 border-bottom pb-3">
                        <h5 class="fw-bold text-dark m-0">
                            <i class="fa-solid fa-location-dot me-2 text-primary"></i>
                            Delivery Addresses
                        </h5>

                        <span class="badge bg-primary rounded-pill">
                            <?php echo count($addresses); ?> Saved
                        </span>
                    </div>

                    <?php if ($address_success): ?>
                        <div class="alert alert-success small">
                            <?php echo htmlspecialchars($address_success); ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($address_error): ?>
                        <div class="alert alert-danger small">
                            <?php echo htmlspecialchars($address_error); ?>
                        </div>
                    <?php endif; ?>

                    <div class="overflow-auto pe-1 mb-3" style="max-height: 280px;">

                        <?php if (!empty($addresses)): ?>

                            <?php foreach ($addresses as $addr): ?>

                                <div class="border rounded-3 p-3 mb-3 bg-light small shadow-sm">

                                    <p class="mb-1 fw-bold text-dark">
                                        <?php echo htmlspecialchars($addr['full_name']); ?>
                                    </p>

                                    <p class="mb-2 text-muted">
                                        <i class="fa-solid fa-phone me-1 fa-xs"></i>
                                        <?php echo htmlspecialchars($addr['mobile']); ?>
                                    </p>

                                    <p class="mb-1 text-secondary">
                                        <?php echo htmlspecialchars($addr['address1']); ?>
                                        <?php if (!empty($addr['address2'])): ?>
                                            , <?php echo htmlspecialchars($addr['address2']); ?>
                                        <?php endif; ?>
                                    </p>

                                    <p class="mb-1 text-secondary">
                                        <?php echo htmlspecialchars($addr['city'] . ', ' . $addr['state'] . ' - ' . $addr['pincode']); ?>
                                    </p>

                                    <p class="mb-2 text-secondary">
                                        <?php echo htmlspecialchars($addr['country']); ?>
                                    </p>

                                    <a href="profile.php?edit_address=<?php echo (int)$addr['id']; ?>#address-form"
                                       class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                        <i class="fa-solid fa-pen me-1"></i>Edit
                                    </a>

                                </div>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <div class="text-center py-4 text-muted">
                                <i class="fa-regular fa-address-book fa-3x mb-3 opacity-50"></i>
                                <p class="small mb-0">No delivery addresses saved yet.</p>
                            </div>

                        <?php endif; ?>

                    </div>

                    <button type="button"
                            class="btn btn-outline-primary rounded-pill w-100 mb-3"
                            onclick="window.location.href='profile.php?add_address=1#address-form'">
                        <i class="fa-solid fa-plus me-2"></i>Add New Address
                    </button>

                    <?php if ($show_address_form): ?>

                        <hr>

                        <h6 class="fw-bold text-dark mb-3" id="address-form">
                            <?php echo $is_editing ? 'Edit Delivery Address' : 'Add New Delivery Address'; ?>
                        </h6>

                        <form method="POST" action="profile.php#address-form">

                            <input type="hidden" name="address_action"
                                   value="<?php echo $is_editing ? 'update' : 'add'; ?>">

                            <?php if ($is_editing): ?>
                                <input type="hidden" name="address_id"
                                       value="<?php echo (int)$form_values['id']; ?>">
                            <?php endif; ?>

                            <div class="mb-2">
                                <label class="form-label small fw-semibold">Full Name *</label>
                                <input type="text" name="full_name" class="form-control"
                                       value="<?php echo htmlspecialchars($form_values['full_name']); ?>"
                                       required>
                            </div>

                            <div class="mb-2">
                                <label class="form-label small fw-semibold">Mobile Number *</label>
                                <input type="text" name="mobile" class="form-control"
                                       value="<?php echo htmlspecialchars($form_values['mobile']); ?>"
                                       required>
                            </div>

                            <div class="mb-2">
                                <label class="form-label small fw-semibold">Address *</label>
                                <input type="text" name="address1" class="form-control"
                                       value="<?php echo htmlspecialchars($form_values['address1']); ?>"
                                       required>
                            </div>

                            <div class="mb-2">
                                <label class="form-label small fw-semibold">Address 2</label>
                                <input type="text" name="address2" class="form-control"
                                       value="<?php echo htmlspecialchars($form_values['address2']); ?>">
                            </div>

                            <div class="row">
                                <div class="col-6 mb-2">
                                    <label class="form-label small fw-semibold">City *</label>
                                    <input type="text" name="city" class="form-control"
                                           value="<?php echo htmlspecialchars($form_values['city']); ?>"
                                           required>
                                </div>

                                <div class="col-6 mb-2">
                                    <label class="form-label small fw-semibold">State *</label>
                                    <input type="text" name="state" class="form-control"
                                           value="<?php echo htmlspecialchars($form_values['state']); ?>"
                                           required>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-6 mb-2">
                                    <label class="form-label small fw-semibold">Pincode *</label>
                                    <input type="text" name="pincode" class="form-control"
                                           value="<?php echo htmlspecialchars($form_values['pincode']); ?>"
                                           required>
                                </div>

                                <div class="col-6 mb-2">
                                    <label class="form-label small fw-semibold">Country *</label>
                                    <input type="text" name="country" class="form-control"
                                           value="<?php echo htmlspecialchars($form_values['country']); ?>"
                                           required>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary rounded-pill w-100 mt-3">
                                <i class="fa-solid fa-save me-2"></i>
                                <?php echo $is_editing ? 'Update Address' : 'Save Address'; ?>
                            </button>

                            <a href="profile.php"
                               class="btn btn-outline-secondary rounded-pill w-100 mt-2">
                                Cancel
                            </a>

                        </form>

                    <?php endif; ?>

                </div>
            </div>

            <!-- RECENT ORDERS -->
            <div class="col-xl-5 col-lg-12">
                <div class="profile-card p-4 bg-white h-100 d-flex flex-column justify-content-between">

                    <div class="d-flex align-items-center justify-content-between mb-4 border-bottom pb-3">
                        <h5 class="fw-bold text-dark m-0">
                            <i class="fa-solid fa-receipt me-2 text-primary"></i>Recent Order Purchases
                        </h5>

                        <a href="../../customer/my-orders.php"
                           class="btn btn-sm btn-dark rounded-pill px-3">
                            View Full History
                        </a>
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

                                    <?php foreach (array_slice($orders, 0, 6) as $ord): ?>

                                        <tr>
                                            <td class="fw-bold text-dark">
                                                #<?php echo htmlspecialchars($ord['order_number']); ?>
                                            </td>

                                            <td class="text-muted">
                                                <?php echo date('d M Y, h:i A', strtotime($ord['created_at'])); ?>
                                            </td>

                                            <td class="fw-semibold text-success">
                                                $<?php echo number_format($ord['total_amount'], 2); ?>
                                            </td>

                                            <td class="text-center">
                                                <?php
                                                $badge = 'bg-secondary';

                                                if ($ord['status'] == 'Pending') {
                                                    $badge = 'bg-warning text-dark';
                                                }

                                                if ($ord['status'] == 'Dispatched') {
                                                    $badge = 'bg-success';
                                                }

                                                if ($ord['status'] == 'Cancelled') {
                                                    $badge = 'bg-danger';
                                                }
                                                ?>

                                                <span class="badge <?php echo $badge; ?> rounded-pill px-2 py-1">
                                                    <?php echo htmlspecialchars($ord['status']); ?>
                                                </span>
                                            </td>

                                            <td class="text-center">
                                                <a href="frontend_order details.php?id=<?php echo (int)$ord['id']; ?>"
                                                   class="btn btn-outline-dark btn-sm rounded-pill px-3">
                                                    Open
                                                </a>
                                            </td>
                                        </tr>

                                    <?php endforeach; ?>

                                </tbody>
                            </table>
                        </div>

                        <?php if (count($orders) > 6): ?>
                            <div class="alert alert-light small py-2 mb-0 mt-3 text-center border">
                                Showing 6 most recent orders out of
                                <strong><?php echo count($orders); ?></strong> total purchases.
                            </div>
                        <?php endif; ?>

                    <?php else: ?>

                        <div class="text-center py-5 my-auto">
                            <div class="bg-primary-subtle text-primary rounded-circle d-inline-flex align-items-center justify-content-center mb-3 shadow-sm"
                                 style="width: 80px; height: 80px; font-size: 2rem;">
                                <i class="zmdi zmdi-receipt"></i>
                            </div>

                            <h5 class="fw-bold text-dark mb-2">No Order Purchases Found</h5>

                            <p class="text-muted small mb-4 mx-auto" style="max-width: 420px;">
                                Access your complete order history, easily track current shipments,
                                view invoices, and manage returns all in one dedicated place.
                            </p>

                            <a href="index.php" class="btn btn-dark rounded-pill px-5 py-3 shadow">
                                Explore Store Now
                            </a>
                        </div>

                    <?php endif; ?>

                </div>
            </div>

        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>

<div class="btn-back-to-top" id="myBtn">
    <span class="symbol-btn-back-to-top">
        <i class="zmdi zmdi-chevron-up"></i>
    </span>
</div>

<script src="../../assests/vendor/jquery/jquery-3.2.1.min.js"></script>
<script src="../../assests/vendor/animsition/js/animsition.min.js"></script>
<script src="../../assests/vendor/bootstrap/js/popper.js"></script>
<script src="../../assests/vendor/bootstrap/js/bootstrap.min.js"></script>
<script src="../../assests/vendor/select2/select2.min.js"></script>
<script src="../../assests/vendor/perfect-scrollbar/perfect-scrollbar.min.js"></script>

<script>
    $('.js-pscroll').each(function() {
        $(this).css('position', 'relative');
        $(this).css('overflow', 'hidden');

        var ps = new PerfectScrollbar(this, {
            wheelSpeed: 1,
            scrollingThreshold: 1000,
            wheelPropagation: false
        });

        $(window).on('resize', function() {
            ps.update();
        });
    });
</script>

<script src="../../assests/js/main.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
