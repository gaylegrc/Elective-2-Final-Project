<?php
// TXT POS page. Only the album list is here; the page, the buttons and the
// database saving are in php/pos_page.php (shared by all five POS pages).
$pos_group_key   = 'TXT';          // saved in pos_sales.pos_page
$pos_group_title = 'TXT (투모로우바이투게더)';
$pos_page_file   = 'txt_page.php';

// [image file in images/albums/, album name, price]
$albums = [
    ['star.jpg', 'The Dream Chapter: STAR', 855.00],
    ['magic.jpg', 'The Dream Chapter: MAGIC', 920.00],
    ['eternity.jpeg', 'The Dream Chapter: ETERNITY', 1000.00],
    ['blue_hour.jpg', 'minisode1: Blue Hour', 888.00],
    ['freeze.jpeg', 'The Chaos Chapter: FREEZE', 855.00],
    ['fight_or_escape.jpeg', 'The Chaos Chapter: FIGHT OR ESCAPE', 600.00],
    ['thursdays_child.jpeg', 'minisode 2: Thursday\'s Child', 820.00],
    ['temptation.jpg', 'The Name Chapter: TEMPTATION', 600.00],
    ['freefall.jpeg', 'The Name Chapter: FREEFALL', 820.00],
    ['tomorrow.jpeg', 'minisode 3: TOMORROW', 955.00],
    ['sanctuary.jpeg', 'The Star Chapter: SANCTUARY', 900.00],
    ['together.png', 'The Star Chapter: TOGETHER', 900.00],
    ['7th_year.jpg', '7TH YEAR: A Moment of Stillness in the Thorns', 700.00],
];

require __DIR__ . '/../php/pos_page.php';
