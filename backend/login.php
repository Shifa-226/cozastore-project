<?php
session_start();

// FIX: If the admin is already logged in, redirect them directly to the dashboard
if (isset($_SESSION['admin_id'])) {
    header("Location: dashboard.php");
    exit();
}

require_once '../config/db.php';

$message = "";
$message_type = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email    = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $message = "Please fill in all fields.";
        $message_type = "danger";
    } else {
        try {
            // Fetch credentials inside the 'admins' table
            $sql = "SELECT * FROM admins WHERE email = :email";
            $stmt = $pdo->prepare($sql);
            $stmt->execute(['email' => $email]);
            $admin = $stmt->fetch();

            // Direct plain-text comparison for the admin portal login
            if ($admin && $admin['password'] === $password) {
                
                // Set the session keys your dashboard will look for
                $_SESSION['admin_id'] = $admin['id']; 
                $_SESSION['admin_name'] = $admin['name']; // Displays their name on the dashboard
                
                // Redirect to the dashboard
                header("Location: dashboard.php");
                exit();
            } else {
                $message = "Invalid Admin email or password!";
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
    <title>Admin Portal - Sign In</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-dark">

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card shadow-lg mt-5">
                <div class="card-header bg-dark text-white text-center">
                    <h4>Admin Portal Sign-In</h4>
                </div>
                <div class="card-body p-4">
                    
                    <?php if (!empty($message)): ?>
                        <div class="alert alert-<?php echo $message_type; ?>" role="alert">
                            <?php echo $message; ?>
                        </div>
                    <?php endif; ?>

                    <form action="login.php" method="POST">
                        <div class="mb-3">
                            <label class="form-label">Admin Email</label>
                            <input type="email" name="email" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <button type="submit" class="btn btn-dark w-100">Access Dashboard</button>
                    </form>

                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>