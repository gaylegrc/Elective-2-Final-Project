<?php
require_once __DIR__ . '/../php/auth_check.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home | Asheury Rose Hallyu Records</title>
    <link rel="stylesheet" href="../css/home.css">
</head>
<body>
    <h1 class="page_title">Asheury Rose Hallyu Records</h1>
    <p class="page_tagline">Your one-stop shop for K-pop albums.</p>

    <div class="welcome_card">
        <h2>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>!</h2>
        <p>Logged in as <?php echo htmlspecialchars($_SESSION['user_type']); ?>. Choose a menu item on the left to get started.</p>
    </div>
</body>
</html>
