<?php
session_start();
session_unset();
session_destroy();

echo "<h2>Session Cleared Successfully!</h2>";
echo "<p>All login states have been deleted.</p>";
echo "<a href='shoping-cart.php'>Go back to Shopping Cart</a>";
?>