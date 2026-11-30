<?php
require_once __DIR__ . '/../php/auth_check.php';

// Sidebar menu: label => page(s) that belong to it.
// The first file is what opens in the display area. If that file does not
// exist yet, the "coming soon" page is shown instead (so no broken links).
$menu = [
    ['label' => 'Home',                 'files' => ['home.php']],
    ['label' => 'Employee Registration','files' => ['employee_registration.php']],
    ['label' => 'Employee Report',      'files' => ['employee_report.php']],
    ['label' => 'Payroll',              'files' => ['payroll.php']],
    ['label' => 'Payroll Report',       'files' => ['payroll_report.php']],
    ['label' => 'POS',                  'files' => ['svt_page.php', 'exo_page.php', 'nct_page.php', 'txt_page.php', 'day6_page.php']],
    ['label' => 'POS Sales Report',     'files' => ['pos_sales_report.php']],
    ['label' => 'User Account',         'files' => ['user_account.php']],
    ['label' => 'User Account Report',  'files' => ['user_account_report.php']],
];

function menu_href($item) {
    $file = $item['files'][0];
    return file_exists(__DIR__ . '/' . $file)
        ? $file
        : 'coming_soon.php?page=' . urlencode($item['label']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin | Asheury Rose Hallyu Records</title>
    <link rel="stylesheet" href="../css/admin.css">
</head>
<body>
    <div class="layout">

        <nav class="sidebar">
            <h1 class="brand">Asheury Rose Hallyu Records</h1>
            <ul class="menu">
                <?php foreach ($menu as $i => $item): ?>
                <li>
                    <a href="<?php echo htmlspecialchars(menu_href($item)); ?>"
                       target="display_area"
                       data-label="<?php echo htmlspecialchars($item['label']); ?>"
                       data-files="<?php echo htmlspecialchars(implode(',', $item['files'])); ?>"
                       <?php echo $i === 0 ? 'class="active"' : ''; ?>><?php echo htmlspecialchars($item['label']); ?></a>
                </li>
                <?php endforeach; ?>
                <li><a href="../php/logout.php" id="logout_link">Logout</a></li>
            </ul>
        </nav>

        <!-- Display area: the selected page opens here -->
        <main class="display">
            <iframe name="display_area" id="display_area" src="home.php" title="Display area"></iframe>
        </main>

    </div>
    <script src="../js/admin.js"></script>
</body>
</html>
