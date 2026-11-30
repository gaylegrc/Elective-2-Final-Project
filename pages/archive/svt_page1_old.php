<?php
    // ALBUM LIST
    $albums = [
        ["boys_be.jpeg",           "Boys Be",            813.12],
        ["love_letter.jpeg",       "Love & Letter",      1161.60],
        ["going_seventeen.jpeg",   "Going Seventeen",    987.36],
        ["al1.jpeg",               "Al1",                857.53],
        ["teen_age.png",           "Teen, Age",          1161.60],
        ["directors_cut.jpeg",     "Director's Cut",     1103.52],
        ["ymm_day.jpeg",           "You Make My Day",    1045.44],
        ["ymm_dawn.jpg",           "You Made My Dawn",   1103.52],
        ["ode.png",                "An Ode",             981.56],
        ["henggarae.png",          "Heng:garæ",          865.40],
        ["semicolon.jpeg",         "Semicolon",          935.09],
        ["your_choice.jpeg",       "Your Choice",        1103.52],
        ["attacca.jpeg",           "Attacca",            887.19],
        ["face_the_sun.jpeg",      "Face the Sun",       1144.18],
        ["sector17.jpg",           "Sector 17",          1509.00],
        ["fml.jpg",                "FML",                1161.60],
        ["seventeenth_heaven.png", "Seventeenth Heaven", 1277.76],
        ["17_isrighthere.jpeg",    "17 Is Right Here",   2396.00],
        ["spill_the_feels.jpeg",   "Spill the Feels",    936.00],
        ["hbd.jpg",                "Happy Burst Day",    1058.39],
    ];

    // discount rates
    $discount_rates = [
        "senior"    => 0.20,
        "disc_card" => 0.15,
        "employee"  => 0.10,
        "none"      => 0.00,
    ];

    $allowed_pages = ["main_page.php", "svt_page.php", "exo_page.php", "nct_page.php", "txt_page.php", "day6_page.php"];

    function e($v)     { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
    function money($v) { return number_format((float)$v, 2, '.', ''); }

    // returns an error message, or "" when the item entry is valid
    function validate_item($name, $qty, $price) {
        if ($name === "")                                   return "Please click an album first.";
        if (filter_var($qty, FILTER_VALIDATE_INT) === false || $qty <= 0) return "Quantity must be a whole number greater than 0.";
        if (!is_numeric($price) || $price < 0)              return "Price must be a valid number.";
        return "";
    }

    // SEARCH
    if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["search_btn"])) {
        $dest = $_POST["product_option"] ?? "";
        if (in_array($dest, $allowed_pages, true)) {
            header("Location: " . $dest);
            exit;
        }
    }

    // STATE
    $item_name = $quantity = $price = $cash_given = "";
    $discount_type = "none";
    $discount_amt = $discounted_amt = $change = "";
    $error = "";

    // accumulated totals for the current transaction
    $total_qty = 0;
    $total_discount = 0.00;
    $total_discount_amt = 0.00;
    $paid = 0;  

    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $item_name     = trim($_POST["item_name"] ?? "");
        $quantity      = trim($_POST["qty"] ?? "");
        $price         = trim($_POST["price"] ?? "");
        $cash_given    = trim($_POST["cash_given"] ?? "");
        $discount_type = $_POST["discount_type"] ?? "senior";
        if (!isset($discount_rates[$discount_type])) $discount_type = "none";
        $rate = $discount_rates[$discount_type];

        $total_qty          = (int)($_POST["total_qty"] ?? 0);
        $total_discount     = (float)($_POST["total_discount"] ?? 0);
        $total_discount_amt = (float)($_POST["total_discount_amt"] ?? 0);
        $paid               = (int)($_POST["paid"] ?? 0);

        // a finished (paid) transaction is wiped when a new item starts
        $start_fresh = function () use (&$total_qty, &$total_discount, &$total_discount_amt, &$paid, &$cash_given, &$change) {
            $total_qty = 0; $total_discount = 0.00; $total_discount_amt = 0.00;
            $paid = 0; $cash_given = ""; $change = "";
        };

        // NEW
        if (isset($_POST["new"])) {
            $item_name = $quantity = $price = $cash_given = "";
            $discount_type = "none";
            $total_qty = 0; $total_discount = 0.00; $total_discount_amt = 0.00; $paid = 0;

        // CACNCEL
        } elseif (isset($_POST["cancel"])) {
            $item_name = $quantity = $price = $cash_given = "";

        // SAVE
        } elseif (isset($_POST["save"])) {
            if ($paid) $start_fresh();
            $error = validate_item($item_name, $quantity, $price);
            if ($error === "") {
                $gross          = $quantity * $price;
                $discount_amt   = $gross * $rate;
                $discounted_amt = $gross - $discount_amt;

                $total_qty          += (int)$quantity;
                $total_discount     += $discount_amt;
                $total_discount_amt += $discounted_amt;

                $item_name = $quantity = $price = "";
                $discount_amt = $discounted_amt = "";
                $change = "";
            } else {
                $discount_amt = $discounted_amt = "";
            }

        // CALCULATE CHANGE
        } elseif (isset($_POST["calculate_change"])) {
            if ($item_name !== "" || $quantity !== "" || $price !== "") {
                $error = "Click SAVE to add the current item first.";
            } elseif ($total_discount_amt <= 0) {
                $error = "No items added yet.";
            } elseif (!is_numeric($cash_given)) {
                $error = "Please enter the cash given.";
            } elseif ($cash_given < $total_discount_amt) {
                $error = "Cash given is not enough. Amount due: ₱" . number_format($total_discount_amt, 2);
            } else {
                $change = $cash_given - $total_discount_amt;
                $paid = 1;
            }
        }
    }

    // format numbers for display
    if ($discount_amt   !== "") $discount_amt   = money($discount_amt);
    if ($discounted_amt !== "") $discounted_amt = money($discounted_amt);
    if ($change         !== "") $change         = money($change);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hallyu Groove Records</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
    <link rel="stylesheet" href="CSS/kpop.css">
    <style>
        .pic_option { cursor: pointer; }
        .pic_option.selected { outline: 3px solid #dc3545; border-radius: 6px; }
        .input_box input.active_field { box-shadow: 0 0 0 2px #007bff; }
        .error_msg { color: #dc3545; font-weight: bold; padding-left: 20px; }
    </style>
</head>
<body>
    <div class="container">
        <form action="" method="POST" id="pos_form">
        <h1 class="text-center" style="padding-top:40px; padding-bottom:10px; font-family:Georgia; font-weight:bold;">Hallyu Groove Records</h1>
        <h2 class="text-center" style="padding-top:20px; padding-bottom:10px; font-family:Impact;">SEVENTEEN (세븐틴)</h2>
        <div style="margin-top:30px; margin-bottom:10px">
            <button id="search" type="submit" name="search_btn" class="btn btn-danger" style="padding:5px; margin-bottom:5px; margin-left:40px; width:130px">SEARCH</button>
            <select id="product_option" name="product_option" style="width:250px; height:36px; padding:5px">
                <option value="main_page.php">---------------select group</option>
                <option value="svt_page.php" selected>SEVENTEEN (세븐틴)</option>
                <option value="exo_page.php">EXO (엑소)</option>
                <option value="nct_page.php">NCT (엔시티)</option>
                <option value="txt_page.php">TXT (투모로우바이투게더)</option>
                <option value="day6_page.php">DAY6 (데이식스)</option>
            </select>
        </div>

        <div class="pic_group">
            <?php foreach ($albums as $i => $a): ?>
            <div class="pic_option album_tile<?php echo ($item_name === $a[1]) ? ' selected' : ''; ?>" data-name="<?php echo e($a[1]); ?>" data-price="<?php echo money($a[2]); ?>">
                <div><img src="albums/<?php echo e($a[0]); ?>" alt="<?php echo e($a[1]); ?>"></div>
                <span class="pic_price">₱<?php echo number_format($a[2], 2); ?></span>
                <label><?php echo e($a[1]); ?></label>
            </div>
            <?php endforeach; ?>
        </div>

        <div style="display:flex; align-items:flex-start; flex-wrap:wrap;">
            <div class="order_details_col">
                <h5 class="text-left" style="padding-top:10px; padding-left:20px; font-weight:bold;">Order Details:</h5>
                <?php if ($error): ?><div class="error_msg"><?php echo e($error); ?></div><?php endif; ?>
                <div style="width:100%; text-align:left; padding-left:10px; margin-bottom:50px;">
                    <div class="input_box">
                        <span>Name of an item:</span>
                        <input type="text" name="item_name" id="item_name" value="<?php echo e($item_name); ?>">
                    </div>
                    <div class="input_box">
                        <span>Quantity:</span>
                        <input type="text" name="qty" id="qty" value="<?php echo e($quantity); ?>">
                    </div>
                    <div class="input_box">
                        <span>Price:</span>
                        <input type="text" name="price" id="price" value="<?php echo e($price); ?>">
                    </div>
                    <div class="input_box">
                        <span>Discount Amount:</span>
                        <input type="text" id="discount_amt" value="<?php echo e($discount_amt); ?>" disabled>
                    </div>
                    <div class="input_box">
                        <span>Discounted Amount:</span>
                        <input type="text" id="discounted_amt" value="<?php echo e($discounted_amt); ?>" disabled>
                    </div>
                    <div class="input_box">
                        <span>Total Quantity:</span>
                        <input type="text" id="total_qty" value="<?php echo e($total_qty); ?>" disabled>
                    </div>
                    <div class="input_box">
                        <span>Total Discount Given:</span>
                        <input type="text" id="total_discount" value="<?php echo money($total_discount); ?>" disabled>
                    </div>
                    <div class="input_box">
                        <span>Total Discounted Amount:</span>
                        <input type="text" id="total_discount_amt" value="<?php echo money($total_discount_amt); ?>" disabled>
                    </div>
                    <div class="input_box">
                        <span>Cash Given:</span>
                        <input type="text" name="cash_given" id="cash_given" value="<?php echo e($cash_given); ?>">
                    </div>
                    <div class="input_box">
                        <span>Change:</span>
                        <input type="text" id="change" value="<?php echo e($change); ?>" disabled>
                    </div>
                </div>

                <input type="hidden" name="total_qty" id="h_total_qty" value="<?php echo e($total_qty); ?>">
                <input type="hidden" name="total_discount" id="h_total_discount" value="<?php echo money($total_discount); ?>">
                <input type="hidden" name="total_discount_amt" id="h_total_discount_amt" value="<?php echo money($total_discount_amt); ?>">
                <input type="hidden" name="paid" id="h_paid" value="<?php echo (int)$paid; ?>">
            </div>

            <div class="discount_col">
                <h5 class="text-left" style="padding-top:10px; font-weight:bold;">Order Discount Options:</h5>
                <div class="option_row" style="margin-bottom:15px; padding-left:30px;">
                    <div class="discount_option">
                        <input type="radio" name="discount_type" id="optradio_A" value="senior" <?php echo $discount_type=="senior" ? "checked" : ""; ?>>
                        <label for="optradio_A">Senior Citizen</label>
                    </div>
                    <div class="discount_option">
                        <input type="radio" name="discount_type" id="optradio_B" value="disc_card" <?php echo $discount_type=="disc_card" ? "checked" : ""; ?>>
                        <label for="optradio_B">With Disc. Card</label>
                    </div>
                    <div class="discount_option">
                        <input type="radio" name="discount_type" id="optradio_C" value="employee" <?php echo $discount_type=="employee" ? "checked" : ""; ?>>
                        <label for="optradio_C">Employee Disc.</label>
                    </div>
                    <div class="discount_option">
                        <input type="radio" name="discount_type" id="optradio_D" value="none" <?php echo $discount_type=="none" ? "checked" : ""; ?>>
                        <label for="optradio_D">No Discount</label>
                    </div>
                </div>

                <div class="pos_controls">
                    <div class="action_row">
                        <button type="submit" id="btn_calculate_change" name="calculate_change" class="btn btn-primary btn_process">CALCULATE CHANGE</button>
                        <button type="submit" id="btn_save" name="save" class="btn btn-success btn_process">SAVE</button>
                        <button type="submit" id="btn_new" name="new" class="btn btn-danger btn_process">NEW</button>
                        <button type="submit" id="btn_cancel" name="cancel" class="btn btn-warning btn_process">CANCEL</button>
                    </div>

                    <div class="numpad_row">
                        <button type="button" id="numpad_enter" class="numpad_enter">ENTER</button>
                        <div class="numpad_grid">
                            <button type="button" class="numpad_btn" data-value="7">7</button>
                            <button type="button" class="numpad_btn" data-value="8">8</button>
                            <button type="button" class="numpad_btn" data-value="9">9</button>
                            <button type="button" class="numpad_btn" data-value="4">4</button>
                            <button type="button" class="numpad_btn" data-value="5">5</button>
                            <button type="button" class="numpad_btn" data-value="6">6</button>
                            <button type="button" class="numpad_btn" data-value="1">1</button>
                            <button type="button" class="numpad_btn" data-value="2">2</button>
                            <button type="button" class="numpad_btn" data-value="3">3</button>
                            <button type="button" class="numpad_btn" data-value="0">0</button>
                            <button type="button" class="numpad_btn" data-value=".">.</button>
                            <button type="button" class="numpad_btn numpad_delete" id="numpad_delete" data-value="x">x</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        </form>
    </div>

<script>
$(function () {
    var rates    = <?php echo json_encode($discount_rates); ?>;
    var editable = '#item_name, #qty, #price, #cash_given';
    var targetId = 'qty';          
    var busy     = false;

    function setTarget(id) {
        targetId = id;
        $(editable).removeClass('active_field');
        $('#' + id).addClass('active_field');
    }

    function defaultTarget() { setTarget($('#item_name').val() === '' ? 'cash_given' : 'qty'); }

    function syncSelected() {
        var n = $('#item_name').val();
        $('.album_tile').each(function () {
            $(this).toggleClass('selected', n !== '' && $(this).data('name') === n);
        });
    }
    defaultTarget();

    $(document).on('focusin', editable, function () { setTarget(this.id); });

    // live preview of Discount Amount and Discounted Amount
    function recompute() {
        var qty   = parseInt($('#qty').val(), 10);
        var price = parseFloat($('#price').val());
        var rate  = rates[$('input[name="discount_type"]:checked').val()] || 0;
        if ($('#item_name').val() !== '' && qty > 0 && !isNaN(price)) {
            var gross = qty * price;
            var disc  = gross * rate;
            $('#discount_amt').val(disc.toFixed(2));
            $('#discounted_amt').val((gross - disc).toFixed(2));
        } else {
            $('#discount_amt, #discounted_amt').val('');
        }
    }
    $(document).on('input', '#qty, #price, #item_name', recompute);
    $(document).on('change', 'input[name="discount_type"]', recompute);

    // clicking an album fills Name, Quantity and Price, then previews the amounts
    $(document).on('click', '.album_tile', function () {
        var name  = $(this).data('name');
        var price = $(this).data('price');

        // a finished (paid) transaction is wiped when a new item starts
        if ($('#h_paid').val() === '1') {
            $('#h_total_qty').val(0);
            $('#h_total_discount, #h_total_discount_amt').val('0.00');
            $('#h_paid').val(0);
            $('#total_qty').val(0);
            $('#total_discount, #total_discount_amt').val('0.00');
            $('#cash_given, #change').val('');
        }
        $('.error_msg').remove();

        var qty = parseInt($('#qty').val(), 10);
        if ($('#item_name').val() === name && qty > 0) {
            $('#qty').val(qty + 1);                 // same album again: +1
        } else {
            $('#item_name').val(name);
            $('#price').val(price);
            $('#qty').val(1);
        }
        syncSelected();
        recompute();
        setTarget('qty');
    });

    // numpad keeps focus on the input while being clicked
    $(document).on('mousedown', '.numpad_btn, #numpad_enter', function (e) { e.preventDefault(); });

    $(document).on('click', '.numpad_btn', function () {
        var key = $(this).data('value').toString();
        var $t  = $('#' + targetId);
        var cur = $t.val();
        if (key === 'x') {
            cur = cur.slice(0, -1);
        } else if (key === '.') {
            if (cur.indexOf('.') !== -1) return;
            cur = (cur === '' ? '0' : cur) + '.';
        } else {
            cur += key;
        }
        $t.val(cur).trigger('input');
    });

    function pressEnter() {
        var order = ['qty', 'price', 'cash_given'];
        var i = order.indexOf(targetId);
        if (i === -1 || i === order.length - 1) {
            $('#btn_calculate_change').click();
        } else {
            setTarget(order[i + 1]);
        }
    }
    $(document).on('click', '#numpad_enter', pressEnter);
    $(document).on('keydown', '#pos_form', function (e) {
        if (e.key === 'Enter' && e.target.tagName === 'INPUT' && e.target.type === 'text') {
            e.preventDefault();
            pressEnter();
        }
    });

    function fallbackSubmit(name) {            
        $('<input type="hidden" value="1">').attr('name', name).appendTo('#pos_form');
        $('#pos_form')[0].submit();
    }

    function postAction(name) {
        if (busy) return;
        busy = true;
        var fd = new FormData($('#pos_form')[0]);
        fd.append(name, '1');

        fetch(window.location.href, { method: 'POST', body: fd })
            .then(function (r) { return r.text(); })
            .then(function (html) {
                var doc  = new DOMParser().parseFromString(html, 'text/html');
                var left = doc.querySelector('.order_details_col');
                var right = doc.querySelector('.discount_col');
                if (!left || !right) { busy = false; fallbackSubmit(name); return; }
                $('.order_details_col').html(left.innerHTML);
                $('.discount_col').html(right.innerHTML);
                syncSelected();
                defaultTarget();
                busy = false;
            })
            .catch(function () { busy = false; fallbackSubmit(name); });
    }

    $(document).on('submit', '#pos_form', function (e) {
        var sub = e.originalEvent && e.originalEvent.submitter;
        if (sub && sub.name === 'search_btn') return;   
        e.preventDefault();
        if (sub && sub.name) postAction(sub.name);
    });
});
</script>
</body>
</html>