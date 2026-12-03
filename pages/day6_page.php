<?php
// DAY6 POS page. Only the album list is here; the page, the buttons and the
// database saving are in php/pos_page.php (shared by all five POS pages).
$pos_group_key   = 'DAY6';          // saved in pos_sales.pos_page
$pos_group_title = 'DAY6 (데이식스)';
$pos_page_file   = 'day6_page.php';

// [image file in images/albums/, album name, price]
$albums = [
    ['day.jpeg', 'The Day', 730.00],
    ['daydream.jpeg', 'Daydream', 755.00],
    ['sunrise.jpg', 'Sunrise', 900.00],
    ['moonrise.jpeg', 'Moonrise', 888.00],
    ['shoot_me.jpg', 'Shoot Me: Youth Part 1', 888.00],
    ['remember_us.jpeg', 'Remember Us: Youth Part 2', 820.00],
    ['gravity.jpg', 'The Book of Us: Gravity', 888.00],
    ['entropy.jpeg', 'The Book of Us: Entropy', 880.00],
    ['demon.jpeg', 'The Book of Us: The Demon', 1000.00],
    ['negentropy.jpeg', 'The Book of Us: Negentropy', 755.00],
    ['fourever.jpeg', 'Fourever', 600.00],
    ['band_aid.jpeg', 'Band Aid', 655.00],
    ['decade.jpg', 'The DECADE', 800.00],
];

require __DIR__ . '/../php/pos_page.php';
