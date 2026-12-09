<?php
session_start();
unset($_SESSION['cart']); // Wipe out the phase 4 cart matrix
header("Location: product-details.php");
exit();
?>