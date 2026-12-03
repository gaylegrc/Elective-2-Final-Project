<?php
// EXO POS page. Only the album list is here; the page, the buttons and the
// database saving are in php/pos_page.php (shared by all five POS pages).
$pos_group_key   = 'EXO';          // saved in pos_sales.pos_page
$pos_group_title = 'EXO (엑소)';
$pos_page_file   = 'exo_page.php';

// [image file in images/albums/, album name, price]
$albums = [
    ['xoxo.jpg', 'XOXO', 900.00],
    ['growl.jpg', 'Growl', 955.00],
    ['miracles.jpg', 'Miracles in December', 820.00],
    ['overdose.jpg', 'Overdose', 700.00],
    ['exodus.jpg', 'EXODUS', 880.00],
    ['love_me_right.jpg', 'Love Me Right', 1000.00],
    ['sing_for_you.jpg', 'Sing For You', 720.00],
    ['exact.jpg', 'EX\'ACT', 988.00],
    ['lotto.png', 'Lotto', 988.00],
    ['for_life.jpg', 'For Life', 700.00],
    ['war.jpg', 'The War', 850.00],
    ['power_of_music.jpg', 'The Power of Music', 950.00],
    ['universe.jpeg', 'Universe', 1000.00],
    ['countdown.jpeg', 'Countdown', 1000.00],
    ['dont_mess_up_my_tempo.png', 'Don\'t Mess Up My Tempo', 1200.00],
    ['love_shot.jpg', 'Love Shot', 1200.00],
    ['obsession.png', 'OBSESSION', 1200.00],
    ['dont_fight_the_feeling.jpg', 'Don\'t Fight the Feeling', 2455.00],
    ['exist.jpg', 'EXIST', 855.00],
    ['reverxe.jpg', 'REVERXE', 2455.00],
];

require __DIR__ . '/../php/pos_page.php';
