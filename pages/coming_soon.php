<?php
require_once __DIR__ . '/../php/auth_check.php';
// Shown by the Admin page for menu items whose page has not been built yet.
$page = trim($_GET['page'] ?? 'This page');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Coming Soon | Asheury Rose Hallyu Records</title>
    <link rel="stylesheet" href="../css/home.css">
</head>
<body>
    <h1 class="page_title"><?php echo htmlspecialchars($page); ?></h1>
    <p class="page_tagline">Coming soon.</p>
    <div class="welcome_card">
        <h2>Not available yet</h2>
        <p>This page has not been built yet.</p>
    </div>
</body>
</html>
