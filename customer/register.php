
<?php
session_start();

require_once '../config/db.php';

$message = "";
$message_type = "";

// Keep the original destination, if any
$redirect = (
    isset($_GET['redirect']) && $_GET['redirect'] === 'checkout'
) ? 'checkout' : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $first_name = trim($_POST['first_name'] ?? '');
    $last_name  = trim($_POST['last_name'] ?? '');
    $email      = trim($_POST['email'] ?? '');
    $mobile     = trim($_POST['mobile'] ?? '');
    $password   = $_POST['password'] ?? '';

    // Preserve redirect after form submission
    $redirect = (
        isset($_POST['redirect']) && $_POST['redirect'] === 'checkout'
    ) ? 'checkout' : '';

    if (
        empty($first_name) || empty($last_name) ||
        empty($email) || empty($mobile) || empty($password)
    ) {
        $message = "All fields are required!";
        $message_type = "danger";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email address.";
        $message_type = "danger";

    } else {
        try {
            // Check whether email or mobile already exists
            $check_sql = "SELECT id FROM users
                          WHERE email = :email OR mobile = :mobile";

            $check_stmt = $pdo->prepare($check_sql);
            $check_stmt->execute([
                'email' => $email,
                'mobile' => $mobile
            ]);

            if ($check_stmt->fetch()) {
                $message = "Email or Mobile number is already registered!";
                $message_type = "danger";

            } else {
                $hashed_password = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                $insert_sql = "INSERT INTO users
                    (first_name, last_name, email, mobile, password, status)
                    VALUES
                    (:first_name, :last_name, :email, :mobile, :password, 1)";

                $insert_stmt = $pdo->prepare($insert_sql);

                $insert_stmt->execute([
                    'first_name' => $first_name,
                    'last_name' => $last_name,
                    'email' => $email,
                    'mobile' => $mobile,
                    'password' => $hashed_password
                ]);

                // Automatically log in the newly registered user
                $new_user_id = $pdo->lastInsertId();

                $_SESSION['user_id'] = $new_user_id;
                $_SESSION['user_name'] = $first_name . ' ' . $last_name;
                $_SESSION['user_email'] = $email;

                // Return to checkout if that was the original destination
                if ($redirect === 'checkout') {
                    header("Location: checkout.php");
                } else {
                    header("Location: ../frontend/php/index.php");
                }
                exit();
            }

        } catch (PDOException $e) {
            $message = "Unable to complete registration. Please try again.";
            $message_type = "danger";
        }
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Registration</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white text-center">
                    <h4>Customer Registration</h4>
                </div>
                <div class="card-body p-4">
                    
                    <?php if (!empty($message)): ?>
                        <div class="alert alert-<?php echo $message_type; ?>" role="alert">
                            <?php echo $message; ?>
                        </div>
                    <?php endif; ?>

                    <form action="register.php" method="POST">
                        <div class="mb-3">
                            <label class="form-label">First Name</label>
                            <input type="text" name="first_name" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Last Name</label>
                            <input type="text" name="last_name" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email Address</label>
                            <input type="email" name="email" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Mobile Number</label>
                            <input type="text" name="mobile" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Register</button>
                    </form>
                    
                    <div class="text-center mt-3">
                        <p>Already have an account? <a href="login.php">Login here</a></p>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>