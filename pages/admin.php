<?php
require_once __DIR__ . '/../php/auth_check.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin | Asheury Rose Hallyu Records</title>
</head>
<body style="font-family: Arial, sans-serif; padding: 40px;">
    <!-- PLACEHOLDER: replaced by the real Admin page (sidebar layout) in the next step -->
    <h1>Asheury Rose Hallyu Records</h1>
    <p>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>.</p>
    <p><a href="../php/logout.php">Logout</a></p>
</body>
</html>
