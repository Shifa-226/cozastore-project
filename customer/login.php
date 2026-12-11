
<?php
session_start();
require_once '../config/db.php';

$message = "";
$message_type = "";

// Validate that the return destination belongs to this website
function getSafeReturn($url) {
    $url = trim($url ?? '');

    if ($url === '') {
        return '';
    }

    // Reject external URLs and unsafe paths
    if (
        preg_match('/^[a-z][a-z0-9+.-]*:/i', $url) ||
        strpos($url, '//') === 0 ||
        strpos($url, '\\') !== false
    ) {
        return '';
    }

    $parts = parse_url($url);

    if ($parts === false || empty($parts['path'])) {
        return '';
    }

    $path = rawurldecode($parts['path']);

    if (
        strpos($path, '//') !== false ||
        preg_match('#(^|/)\.\.?(/|$)#', $path)
    ) {
        return '';
    }

    return $url;
}

// Preserve redirect information from GET or POST
$redirect = (
    ($_POST['redirect'] ?? $_GET['redirect'] ?? '') === 'checkout'
) ? 'checkout' : '';

$return_url = getSafeReturn(
    $_POST['return'] ?? $_GET['return'] ?? ''
);

// Handle login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $message = "Please fill in all fields.";
        $message_type = "danger";

    } else {
        try {
            $sql = "SELECT * FROM users WHERE email = :email";
            $stmt = $pdo->prepare($sql);
            $stmt->execute(['email' => $email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {

                if ($user['status'] == 1) {

                    // Store customer information in session
                    session_regenerate_id(true);

                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
                    $_SESSION['user_email'] = $user['email'];

                    // Return to the original destination
                    if ($redirect === 'checkout') {
                        header("Location: checkout.php");
                    } elseif ($return_url !== '') {
                        header("Location: ../" . ltrim($return_url, '/'));
                    } else {
                        header("Location: ../frontend/php/index.php");
                    }

                    exit();

                } else {
                    $message = "Your account has been deactivated.";
                    $message_type = "danger";
                }

            } else {
                $message = "Invalid email or password!";
                $message_type = "danger";
            }

        } catch (PDOException $e) {
            $message = "Unable to login. Please try again.";
            $message_type = "danger";
        }
    }
}

// Build the Register link while preserving the destination
$register_params = [];

if ($redirect === 'checkout') {
    $register_params['redirect'] = 'checkout';
} elseif ($return_url !== '') {
    $register_params['return'] = $return_url;
}

$register_link = 'register.php';

if (!empty($register_params)) {
    $register_link .= '?' . http_build_query($register_params);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Login</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card shadow-sm mt-5">

                <div class="card-header bg-primary text-white text-center">
                    <h4>Customer Login</h4>
                </div>

                <div class="card-body p-4">

                    <?php if (!empty($message)): ?>
                        <div class="alert alert-<?php echo htmlspecialchars($message_type); ?>" role="alert">
                            <?php echo htmlspecialchars($message); ?>
                        </div>
                    <?php endif; ?>

                    <form action="login.php" method="POST">

                        <input type="hidden" name="redirect"
                               value="<?php echo htmlspecialchars($redirect); ?>">

                        <input type="hidden" name="return"
                               value="<?php echo htmlspecialchars($return_url); ?>">

                        <div class="mb-3">
                            <label class="form-label">Email Address</label>
                            <input type="email" name="email" class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">
                            Sign In
                        </button>

                    </form>

                    <div class="text-center mt-3">
                        <p>
                            Don't have an account?
                            <a href="<?php echo htmlspecialchars($register_link); ?>">
                                Register here
                            </a>
                        </p>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>
