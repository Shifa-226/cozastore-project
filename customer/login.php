<?php
// Start a secure user session at the very top
session_start();

// Include the database connection bridge
require_once '../config/db.php';

$message = "";
$message_type = "";

// Check if the user clicked the "Login" button
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email    = trim($_POST['email']);
    $password = $_POST['password'];

    // Simple Validation
    if (empty($email) || empty($password)) {
        $message = "Please fill in all fields.";
        $message_type = "danger";
    } else {
        try {
            // Pull the user records matching the entered email address
            $sql = "SELECT * FROM users WHERE email = :email";
            $stmt = $pdo->prepare($sql);
            $stmt->execute(['email' => $email]);
            $user = $stmt->fetch();

            // If user exists, verify the hashed password
            if ($user && password_verify($password, $user['password'])) {
                
                // Check if account is active (status = 1)
                if ($user['status'] == 1) {
                    // Store vital user data into Session variables
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
                    $_SESSION['user_email'] = $user['email'];

                    // Check if the user came from the shopping cart link
                    if (isset($_GET['redirect']) && $_GET['redirect'] === 'checkout') {
                       // Since login.php and checkout.php are in the same folder, go straight to it
                       header("Location: checkout.php");
                       exit(); // <--- ADDED HERE: Stops script immediately on redirect
                    } else {
                       // Otherwise, step out of the customer folder back to the main homepage
                       header("Location: ../index.php");
                       exit(); // <--- ADDED HERE: Stops script immediately on redirect
                    }
                } else {
                    $message = "Your account has been deactivated.";
                    $message_type = "danger";
                }
            } else {
                // Keep error message generic for enhanced security
                $message = "Invalid email or password!";
                $message_type = "danger";
            }
        } catch (PDOException $e) {
            $message = "Error: " . $e->getMessage();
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
                        <div class="alert alert-<?php echo $message_type; ?>" role="alert">
                            <?php echo $message; ?>
                        </div>
                    <?php endif; ?>

                    <form action="login.php<?php echo isset($_GET['redirect']) ? '?redirect=' . urlencode($_GET['redirect']) : ''; ?>" method="POST">
                        <div class="mb-3">
                            <label class="form-label">Email Address</label>
                            <input type="email" name="email" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Sign In</button>
                    </form>
                    
                    <div class="text-center mt-3">
                        <p>Don't have an account? <a href="register.php">Register here</a></p>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>