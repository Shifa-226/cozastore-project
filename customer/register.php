<?php
// 1. Include the database connection bridge
require_once '../config/db.php';

$message = "";
$message_type = "";

// 2. Check if the user clicked the "Register" button
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Get data from form input fields
    $first_name = trim($_POST['first_name']);
    $last_name  = trim($_POST['last_name']);
    $email      = trim($_POST['email']);
    $mobile     = trim($_POST['mobile']);
    $password   = $_POST['password'];

    // 3. Simple Validation: Check if any fields are empty
    if (empty($first_name) || empty($last_name) || empty($email) || empty($mobile) || empty($password)) {
        $message = "All fields are required!";
        $message_type = "danger";
    } else {
        try {
            // 4. Check if the Email or Mobile number already exists in the database
            $check_sql = "SELECT id FROM users WHERE email = :email OR mobile = :mobile";
            $check_stmt = $pdo->prepare($check_sql);
            $check_stmt->execute(['email' => $email, 'mobile' => $mobile]);

            if ($check_stmt->rowCount() > 0) {
                $message = "Email or Mobile number is already registered!";
                $message_type = "danger";
            } else {
                // 5. Hash the password securely as requested by the PDF project rule
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);

                // 6. Insert the new user into the database table
                $insert_sql = "INSERT INTO users (first_name, last_name, email, mobile, password, status) 
                               VALUES (:first_name, :last_name, :email, :mobile, :password, 1)";
                
                $insert_stmt = $pdo->prepare($insert_sql);
                $insert_stmt->execute([
                    'first_name' => $first_name,
                    'last_name'  => $last_name,
                    'email'      => $email,
                    'mobile'     => $mobile,
                    'password'   => $hashed_password
                ]);

                $message = "Registration successful! You can now log in.";
                $message_type = "success";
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