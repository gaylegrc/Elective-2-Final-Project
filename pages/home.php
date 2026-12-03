<?php
require_once __DIR__ . '/../php/auth_check.php';

function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

$isAdmin = (current_user_role() === 'admin');

// K-pop groups sold in the shop (cover = image in images/albums/, page = its POS page)
$groups = [
    ['name' => 'SEVENTEEN', 'cover' => 'fml.jpg', 'album' => 'FML', 'page' => 'svt_page.php'],
    ['name' => 'EXO', 'cover' => 'xoxo.jpg', 'album' => 'XOXO', 'page' => 'exo_page.php'],
    ['name' => 'NCT', 'cover' => 'regular_irregular.jpg', 'album' => 'NCT 127 Regular-Irregular', 'page' => 'nct_page.php'],
    ['name' => 'TXT', 'cover' => 'star.jpg', 'album' => 'The Dream Chapter: STAR', 'page' => 'txt_page.php'],
    ['name' => 'DAY6', 'cover' => 'fourever.jpeg', 'album' => 'Fourever', 'page' => 'day6_page.php'],
];

// What the system can do (each card opens that page in the display area)
$features = [
    ['title' => 'Employee Registration', 'file' => 'employee_registration.php', 'tone' => 'blue',
     'text' => 'Add employees with their photo, contact details and address.'],
    ['title' => 'Employee Report',       'file' => 'employee_report.php',       'tone' => 'blue',
     'text' => 'See every registered employee and search by employee number.'],
    ['title' => 'Payroll',               'file' => 'payroll.php',               'tone' => 'pink',
     'text' => 'Compute pay for each cut-off, with SSS, PhilHealth, Pag-IBIG and income tax.'],
    ['title' => 'Payroll Report',        'file' => 'payroll_report.php',        'tone' => 'pink',
     'text' => 'Review every saved payroll record.'],
    ['title' => 'POS',                   'file' => 'svt_page.php',              'tone' => 'blue',
     'text' => 'Sell albums at the counter: pick an album, apply a discount, work out the change and check out.'],
    ['title' => 'POS Sales Report',      'file' => 'pos_sales_report.php',      'tone' => 'blue',
     'text' => 'Look back at every sale that was recorded.'],
    ['title' => 'User Account',          'file' => 'user_account.php',          'tone' => 'pink',
     'text' => 'Create and manage the accounts that can log in.'],
    ['title' => 'User Account Report',   'file' => 'user_account_report.php',   'tone' => 'pink',
     'text' => 'See who has an account and whether it is active.'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home | Asheury Rose Hallyu Records</title>
    <link rel="stylesheet" href="../css/home.css">
</head>
<body class="home_body">

    <!-- Banner -->
    <img class="home_banner" src="../images/banner.jpeg" alt="Asheury Rose Hallyu Records - Your Destination for All Things K-Pop and Albums">

    <p class="home_welcome">
        Welcome, <strong><?php echo h($_SESSION['username']); ?></strong>!
        You are logged in as <?php echo h($_SESSION['user_type']); ?>.
        <?php if ($isAdmin): ?>
            Use the menu on the left, or the cards below, to get started.
        <?php else: ?>
            Use the menu on the left to get started.
        <?php endif; ?>
    </p>

    <?php if ($isAdmin): ?>
    <!-- Introduction -->
    <section class="home_intro">
        <img class="home_logo" src="../images/logo-with-name.jpeg" alt="Asheury Rose Hallyu Records logo">
        <div class="home_intro_text">
            <h1>Welcome to Asheury Rose Hallyu Records</h1>
            <p class="home_lead">Your destination for all things K-pop and albums.</p>
            <p>
                Asheury Rose Hallyu Records is a K-pop album store, and this website is
                how the store runs from day to day.
            </p>
            <p>
                Register your employees and keep their records, work out each cut-off's
                payroll, ring up album sales at the counter, and decide who is allowed to
                log in. Everything is saved in one place, with a report for each part.
            </p>
        </div>
    </section>

    <!-- Shop by group -->
    <section class="home_section">
        <h2>Shop by group</h2>
        <p class="home_section_note">Albums from five K-pop groups are on the shelves. Choose a group to open its POS page.</p>
        <div class="group_grid">
            <?php foreach ($groups as $g): ?>
            <a class="group_card" href="<?php echo h($g['page']); ?>">
                <img src="../images/albums/<?php echo h($g['cover']); ?>" alt="<?php echo h($g['album']); ?> album cover" loading="lazy">
                <span><?php echo h($g['name']); ?></span>
            </a>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- What you can do here -->
    <section class="home_section">
        <h2>What you can do here</h2>
        <div class="feature_grid">
            <?php foreach ($features as $f): ?>
            <a class="feature_card feature_<?php echo h($f['tone']); ?>" href="<?php echo h($f['file']); ?>">
                <h3><?php echo h($f['title']); ?></h3>
                <p><?php echo h($f['text']); ?></p>
            </a>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

</body>
</html>