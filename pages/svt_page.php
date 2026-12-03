<?php
// SEVENTEEN POS page. Only the album list is here; the page, the buttons and the
// database saving are in php/pos_page.php (shared by all five POS pages).
$pos_group_key   = 'SEVENTEEN';          // saved in pos_sales.pos_page
$pos_group_title = 'SEVENTEEN (세븐틴)';
$pos_page_file   = 'svt_page.php';

// [image file in images/albums/, album name, price]
$albums = [
    ['boys_be.jpeg', 'Boys Be', 813.12],
    ['love_letter.jpeg', 'Love & Letter', 1161.60],
    ['going_seventeen.jpeg', 'Going Seventeen', 987.36],
    ['al1.jpeg', 'Al1', 857.53],
    ['teen_age.png', 'Teen, Age', 1161.60],
    ['directors_cut.jpeg', 'Director\'s Cut', 1103.52],
    ['ymm_day.jpeg', 'You Make My Day', 1045.44],
    ['ymm_dawn.jpg', 'You Made My Dawn', 1103.52],
    ['ode.png', 'An Ode', 981.56],
    ['henggarae.png', 'Heng:garæ', 865.40],
    ['semicolon.jpeg', 'Semicolon', 935.09],
    ['your_choice.jpeg', 'Your Choice', 1103.52],
    ['attacca.jpeg', 'Attacca', 887.19],
    ['face_the_sun.jpeg', 'Face the Sun', 1144.18],
    ['sector17.jpg', 'Sector 17', 1509.00],
    ['fml.jpg', 'FML', 1161.60],
    ['seventeenth_heaven.png', 'Seventeenth Heaven', 1277.76],
    ['17_isrighthere.jpeg', '17 Is Right Here', 2396.00],
    ['spill_the_feels.jpeg', 'Spill the Feels', 936.00],
    ['hbd.jpg', 'Happy Burst Day', 1058.39],
];

require __DIR__ . '/../php/pos_page.php';
