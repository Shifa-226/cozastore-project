<?php
session_start();
require_once '../config/db.php';

// Security check
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

if (isset($_GET['id'])) {
    $id = $_GET['id'];

    try {
        // 1. Fetch file name first to remove the image file from your images folder
        $img_sql = "SELECT image FROM products WHERE id = :id";
        $img_stmt = $pdo->prepare($img_sql);
        $img_stmt->execute(['id' => $id]);
        $product = $img_stmt->fetch();

        if ($product && !empty($product['image'])) {
            $image_path = "../assests/images/" . $product['image'];
            if (file_exists($image_path)) {
                unlink($image_path); // Erases old file asset from storage
            }
        }

        // 2. Wipe row out of database
        $sql = "DELETE FROM products WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['id' => $id]);

    } catch (PDOException $e) {
        // Fail silently
    }
}

// Automatically route back to the inventory panel view
header("Location: dashboard.php");
exit();