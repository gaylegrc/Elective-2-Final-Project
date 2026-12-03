<?php
// NCT POS page. Only the album list is here; the page, the buttons and the
// database saving are in php/pos_page.php (shared by all five POS pages).
$pos_group_key   = 'NCT';          // saved in pos_sales.pos_page
$pos_group_title = 'NCT (엔시티)';
$pos_page_file   = 'nct_page.php';

// [image file in images/albums/, album name, price]
$albums = [
    ['regular_irregular.jpg', 'NCT 127 Regular-Irregular', 955.00],
    ['neo_zone.jpg', 'NCT 127 Neo Zone', 1255.00],
    ['sticker.png', 'Sticker', 620.00],
    ['2baddies.png', '2 Baddies', 2200.00],
    ['fact_check.jpeg', 'Fact Check', 955.00],
    ['walk.jpeg', 'Walk', 550.00],
    ['blingy.jpg', 'Blingy', 950.00],
    ['we_young.jpg', 'We Young', 800.00],
    ['we_go_up.jpg', 'We Go Up', 888.00],
    ['we_boom.jpg', 'We Boom', 1000.00],
    ['reload.jpeg', 'Reload', 1255.00],
    ['hot_sauce.jpeg', 'Hot Sauce', 500.00],
    ['hello_future.jpeg', 'Hello Future', 935.09],
    ['glitch_mode.jpeg', 'Glitch Mode', 655.00],
    ['candy.jpeg', 'Candy', 1000.00],
    ['beatbox.jpeg', 'Beatbox', 700.00],
    ['istj.jpg', 'ISTJ', 1230.00],
    ['dreamscape.jpeg', 'DREAMSCAPE', 2200.00],
    ['empathy.jpeg', 'NCT 2018 Empathy', 1288.00],
    ['resonance1.jpg', 'NCT 2020 Resonance Pt. 1', 1200.00],
];

require __DIR__ . '/../php/pos_page.php';
