<?php
/**
 * pos_page.php - the POS page shared by the five group pages
 * (svt_page.php, exo_page.php, nct_page.php, txt_page.php, day6_page.php).
 *
 * Each group page only sets these variables and then includes this file:
 *     $pos_group_key    'SEVENTEEN'            (saved in pos_sales.pos_page)
 *     $pos_group_title  'SEVENTEEN (세븐틴)'
 *     $pos_page_file    'svt_page.php'
 *     $albums           [ [image file, album name, price], ... ]
 *
 * Buttons:
 *   CALCULATE CHANGE  works out the change for the saved items
 *   SAVE              adds the current item to the order (shown in "Saved Items")
 *   NEW               starts a new order (clears everything)
 *   CANCEL            clears the item being typed and the cash given
 *   CHECKOUT          records the order in the pos_sales table (POS Sales Report)
 *
 * The saved items live in the PHP session (not in the browser), so the sale that
 * is recorded at CHECKOUT is always the one the server worked out.
 */
require_once __DIR__ . '/auth_check.php';      // login required (also starts the session)
require_once __DIR__ . '/db_connect.php';

function e($v)     { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function money($v) { return number_format((float)$v, 2, '.', ''); }      // 1234.50  (for the boxes)
function peso($v)  { return number_format((float)$v, 2); }               // 1,234.50 (for messages and the list)
// lower case for comparing album names (works with or without the mbstring extension)
function fold($s)  { return function_exists('mb_strtolower') ? mb_strtolower((string)$s, 'UTF-8') : strtolower((string)$s); }

// ---------------------------------------------------------------------
// Settings
// ---------------------------------------------------------------------
$discount_rates = ['senior' => 0.20, 'disc_card' => 0.15, 'employee' => 0.10, 'none' => 0.00];
// how each discount is written in the POS Sales Report
$discount_labels = ['senior' => 'senior citizen', 'disc_card' => 'with discount card',
                    'employee' => 'employee discount', 'none' => 'no discount'];

$group_pages = [
    'svt_page.php'  => 'SEVENTEEN (세븐틴)',
    'exo_page.php'  => 'EXO (엑소)',
    'nct_page.php'  => 'NCT (엔시티)',
    'txt_page.php'  => 'TXT (투모로우바이투게더)',
    'day6_page.php' => 'DAY6 (데이식스)',
];

// album name (lower case) => [file, name, price]
$catalog = [];
foreach ($albums as $a) { $catalog[fold($a[1])] = $a; }

// ---------------------------------------------------------------------
// The order being built (kept in the session, one order per group page)
// ---------------------------------------------------------------------
function pos_fresh($group) {
    return ['group' => $group, 'lines' => [], 'calculated' => false,
            'cash' => 0.0, 'change' => 0.0, 'done' => false, 'sale_ids' => []];
}
function pos_totals(array $order) {
    $qty = 0; $discount = 0.0; $discounted = 0.0;
    foreach ($order['lines'] as $l) {
        $qty += $l['qty'];
        $discount += $l['discount'];
        $discounted += $l['discounted'];
    }
    return [$qty, round($discount, 2), round($discounted, 2)];
}
function pos_amounts($qty, $price, $rate) {
    $gross    = round($qty * $price, 2);
    $discount = round($gross * $rate, 2);
    return [$discount, round($gross - $discount, 2)];
}

$is_post = ($_SERVER['REQUEST_METHOD'] === 'POST');

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}
// A normal page load always starts a new order
if (!$is_post || !isset($_SESSION['pos']) || $_SESSION['pos']['group'] !== $pos_group_key) {
    $_SESSION['pos'] = pos_fresh($pos_group_key);
}
$order = &$_SESSION['pos'];

// Form boxes
$item_name = $quantity = $price = $cash_given = '';
$discount_type = 'none';
$message = '';
$message_type = 'error';

// ---------------------------------------------------------------------
// Buttons
// ---------------------------------------------------------------------
if ($is_post) {
    // SEARCH: open another group's POS page
    if (isset($_POST['search_btn'])) {
        $dest = (string)($_POST['product_option'] ?? '');
        if (isset($group_pages[$dest])) {
            header('Location: ' . $dest);
            exit;
        }
    } else {
        $item_name     = trim((string)($_POST['item_name'] ?? ''));
        $quantity      = trim((string)($_POST['qty'] ?? ''));
        $price         = trim((string)($_POST['price'] ?? ''));
        $cash_given    = trim((string)($_POST['cash_given'] ?? ''));
        $discount_type = (string)($_POST['discount_type'] ?? 'none');
        if (!isset($discount_rates[$discount_type])) { $discount_type = 'none'; }
        $rate = $discount_rates[$discount_type];

        $action = '';
        foreach (['calculate_change', 'save', 'new', 'cancel', 'checkout'] as $name) {
            if (isset($_POST[$name])) { $action = $name; break; }
        }
        $entry_open = ($item_name !== '' || $quantity !== '' || $price !== '');   // an item is typed but not saved

        if (!hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
            $message = 'Your session has expired. Please reload the page.';

        // ---------------- NEW ----------------
        } elseif ($action === 'new') {
            $order = pos_fresh($pos_group_key);
            $item_name = $quantity = $price = $cash_given = '';
            $discount_type = 'none';

        // ---------------- CANCEL ----------------
        } elseif ($action === 'cancel') {
            if ($order['done']) {                       // nothing left to cancel after a checkout: start fresh
                $order = pos_fresh($pos_group_key);
                $discount_type = 'none';
            } else {
                $order['calculated'] = false; $order['cash'] = 0.0; $order['change'] = 0.0;
            }
            $item_name = $quantity = $price = $cash_given = '';

        // ---------------- SAVE (add the item to the order) ----------------
        } elseif ($action === 'save') {
            $album = ($item_name !== '') ? ($catalog[fold($item_name)] ?? null) : null;
            if ($item_name === '') {
                $message = 'Please click an album first.';
            } elseif ($album === null) {
                $message = 'Please click an album from the list.';
            } elseif (!preg_match('/^\d+$/', $quantity) || (int)$quantity < 1 || (int)$quantity > 999) {
                $message = 'Quantity must be a whole number from 1 to 999.';
            } elseif (!preg_match('/^\d+(\.\d{1,2})?$/', $price) || (float)$price > 1000000) {
                $message = 'Price must be a valid amount.';
            } else {
                if ($order['done']) { $order = pos_fresh($pos_group_key); }      // a finished sale is wiped when a new item starts
                $qty  = (int)$quantity;
                $unit = round((float)$price, 2);
                $name = $album[1];

                $merged = false;
                foreach ($order['lines'] as $i => $l) {
                    // same album, price and discount: add to the same line
                    if ($l['name'] === $name && abs($l['price'] - $unit) < 0.001 && $l['type'] === $discount_type) {
                        $q = $l['qty'] + $qty;
                        list($d, $net) = pos_amounts($q, $unit, $rate);
                        $order['lines'][$i]['qty'] = $q;
                        $order['lines'][$i]['discount'] = $d;
                        $order['lines'][$i]['discounted'] = $net;
                        $merged = true;
                        break;
                    }
                }
                if (!$merged) {
                    list($d, $net) = pos_amounts($qty, $unit, $rate);
                    $order['lines'][] = ['name' => $name, 'qty' => $qty, 'price' => $unit,
                                         'type' => $discount_type, 'discount' => $d, 'discounted' => $net];
                }
                // the saved items changed, so the change must be worked out again
                $order['calculated'] = false; $order['cash'] = 0.0; $order['change'] = 0.0;
                $item_name = $quantity = $price = '';
            }

        // ---------------- CALCULATE CHANGE ----------------
        } elseif ($action === 'calculate_change') {
            list($t_qty, $t_disc, $t_due) = pos_totals($order);
            if ($order['done']) {
                $message = 'This order is already checked out. Click NEW to start another order.';
            } elseif ($entry_open) {
                $message = 'Click SAVE to add the current item first.';
            } elseif (count($order['lines']) === 0) {
                $message = 'No items added yet.';
            } elseif ($cash_given === '') {
                $message = 'Please enter the cash given.';
            } elseif (!preg_match('/^\d+(\.\d{1,2})?$/', $cash_given) || (float)$cash_given > 100000000) {
                $message = 'Cash given must be a valid amount.';
            } elseif (round((float)$cash_given, 2) < $t_due) {
                $message = 'Cash given is not enough. Amount due: ₱' . peso($t_due);
            } else {
                $order['calculated'] = true;
                $order['cash']   = round((float)$cash_given, 2);
                $order['change'] = round((float)$cash_given - $t_due, 2);
            }

        // ---------------- CHECKOUT (record the sale) ----------------
        } elseif ($action === 'checkout') {
            list($t_qty, $t_disc, $t_due) = pos_totals($order);
            if ($order['done']) {
                $message = 'This order is already checked out. Click NEW to start another order.';
            } elseif ($entry_open) {
                $message = 'Click SAVE to add the current item first.';
            } elseif (count($order['lines']) === 0) {
                $message = 'No items added yet.';
            } elseif (!$order['calculated']) {
                $message = 'Please click CALCULATE CHANGE first.';
            } elseif (!preg_match('/^\d+(\.\d{1,2})?$/', $cash_given) || round((float)$cash_given, 2) !== $order['cash']) {
                $message = 'The cash given changed. Click CALCULATE CHANGE again.';
            } else {
                try {
                    $conn->begin_transaction();
                    $stmt = $conn->prepare(
                        'INSERT INTO pos_sales (pos_page, product_name, quantity, product_price, discount_option,
                                                discount_amount, discounted_amount, cash_given, change_amount)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
                    );
                    $ids = [];
                    foreach ($order['lines'] as $l) {
                        $p   = money($l['price']);
                        $da  = money($l['discount']);
                        $net = money($l['discounted']);
                        $cash = money($order['cash']);
                        $chg  = money($order['change']);
                        $opt  = $discount_labels[$l['type']];
                        $stmt->bind_param('ssissssss', $pos_group_key, $l['name'], $l['qty'], $p, $opt, $da, $net, $cash, $chg);
                        $stmt->execute();
                        $ids[] = (int)$conn->insert_id;
                    }
                    $stmt->close();
                    $conn->commit();

                    $order['done'] = true;
                    $order['sale_ids'] = $ids;
                    $message = 'Checkout successful! Sale ID: ' . implode(', ', $ids) . '. Thank you for shopping.';
                    $message_type = 'success';
                } catch (mysqli_sql_exception $ex) {
                    try { $conn->rollback(); } catch (mysqli_sql_exception $ignore) {}
                    error_log('POS checkout failed: ' . $ex->getMessage());
                    $message = 'The sale could not be saved. Please try again.';
                }
            }
        }
    }
}

// ---------------------------------------------------------------------
// What the page shows
// ---------------------------------------------------------------------
list($total_qty, $total_discount, $total_discounted) = pos_totals($order);
$shows_result = ($order['calculated'] || $order['done']);
$cash_box   = $shows_result ? money($order['cash'])   : $cash_given;
$change_box = $shows_result ? money($order['change']) : '';

// preview of the item being typed
$discount_amt = $discounted_amt = '';
if ($item_name !== '' && preg_match('/^\d+$/', $quantity) && (int)$quantity > 0 && is_numeric($price)) {
    list($pd, $pn) = pos_amounts((int)$quantity, (float)$price, $discount_rates[$discount_type]);
    $discount_amt = money($pd);
    $discounted_amt = money($pn);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POS | Asheury Rose Hallyu Records</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
    <link rel="stylesheet" href="../css/kpop.css">
    <link rel="stylesheet" href="../css/pos.css">
</head>
<body>
    <div class="container">
        <form action="<?php echo e($pos_page_file); ?>" method="POST" id="pos_form"
              data-rates="<?php echo e(json_encode($discount_rates)); ?>">
        <input type="hidden" name="csrf" value="<?php echo e($_SESSION['csrf']); ?>">
        <h1 class="text-center" style="padding-top:40px; padding-bottom:10px; font-family:Georgia; font-weight:bold;">Asheury Rose Hallyu Records</h1>
        <h2 class="text-center" style="padding-top:20px; padding-bottom:10px; font-family:Impact;"><?php echo e($pos_group_title); ?></h2>
        <div style="margin-top:30px; margin-bottom:10px">
            <button id="search" type="submit" name="search_btn" class="btn btn-danger" style="padding:5px; margin-bottom:5px; margin-left:40px; width:130px">SEARCH</button>
            <select id="product_option" name="product_option" style="width:250px; height:36px; padding:5px">
                <?php foreach ($group_pages as $file => $title): ?>
                <option value="<?php echo e($file); ?>"<?php echo $file === $pos_page_file ? ' selected' : ''; ?>><?php echo e($title); ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="pic_group">
            <?php foreach ($albums as $a): ?>
            <div class="pic_option album_tile<?php echo ($item_name !== '' && fold($item_name) === fold($a[1])) ? ' selected' : ''; ?>" data-name="<?php echo e($a[1]); ?>" data-price="<?php echo money($a[2]); ?>">
                <div><img src="../images/albums/<?php echo e($a[0]); ?>" alt="<?php echo e($a[1]); ?>"></div>
                <span class="pic_price">₱<?php echo peso($a[2]); ?></span>
                <label><?php echo e($a[1]); ?></label>
            </div>
            <?php endforeach; ?>
        </div>

        <div style="display:flex; align-items:flex-start; flex-wrap:wrap;">
            <div class="order_details_col">
                <h5 class="text-left" style="padding-top:10px; padding-left:20px; font-weight:bold;">Order Details:</h5>
                <?php if ($message !== ''): ?><div class="pos_msg pos_msg_<?php echo e($message_type); ?>"><?php echo e($message); ?></div><?php endif; ?>
                <div style="width:100%; text-align:left; padding-left:10px; margin-bottom:20px;">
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
                        <input type="text" id="discount_amt" value="<?php echo e($discount_amt); ?>" readonly>
                    </div>
                    <div class="input_box">
                        <span>Discounted Amount:</span>
                        <input type="text" id="discounted_amt" value="<?php echo e($discounted_amt); ?>" readonly>
                    </div>
                    <div class="input_box">
                        <span>Total Quantity:</span>
                        <input type="text" id="total_qty" value="<?php echo (int)$total_qty; ?>" readonly>
                    </div>
                    <div class="input_box">
                        <span>Total Discount Given:</span>
                        <input type="text" id="total_discount" value="<?php echo money($total_discount); ?>" readonly>
                    </div>
                    <div class="input_box">
                        <span>Total Discounted Amount:</span>
                        <input type="text" id="total_discount_amt" value="<?php echo money($total_discounted); ?>" readonly>
                    </div>
                    <div class="input_box">
                        <span>Cash Given:</span>
                        <input type="text" name="cash_given" id="cash_given" value="<?php echo e($cash_box); ?>">
                    </div>
                    <div class="input_box">
                        <span>Change:</span>
                        <input type="text" id="change" value="<?php echo e($change_box); ?>" readonly>
                    </div>
                </div>

                <input type="hidden" id="h_done" value="<?php echo $order['done'] ? '1' : '0'; ?>">

                <div class="order_items" id="order_items">
                    <h6>Saved Items:</h6>
                    <?php if (count($order['lines']) === 0): ?>
                    <p class="order_items_empty">No items saved yet.</p>
                    <?php else: ?>
                    <table class="table table-sm order_items_table">
                        <thead><tr><th>Item</th><th class="num">Qty</th><th class="num">Price</th><th>Discount</th><th class="num">Amount</th></tr></thead>
                        <tbody>
                            <?php foreach ($order['lines'] as $l): ?>
                            <tr>
                                <td><?php echo e($l['name']); ?></td>
                                <td class="num"><?php echo (int)$l['qty']; ?></td>
                                <td class="num"><?php echo peso($l['price']); ?></td>
                                <td><?php echo e($discount_labels[$l['type']]); ?></td>
                                <td class="num"><?php echo peso($l['discounted']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php endif; ?>
                </div>
            </div>

            <div class="discount_col">
                <h5 class="text-left" style="padding-top:10px; font-weight:bold;">Order Discount Options:</h5>
                <div class="option_row" style="margin-bottom:15px; padding-left:30px;">
                    <div class="discount_option">
                        <input type="radio" name="discount_type" id="optradio_A" value="senior" <?php echo $discount_type === 'senior' ? 'checked' : ''; ?>>
                        <label for="optradio_A">Senior Citizen</label>
                    </div>
                    <div class="discount_option">
                        <input type="radio" name="discount_type" id="optradio_B" value="disc_card" <?php echo $discount_type === 'disc_card' ? 'checked' : ''; ?>>
                        <label for="optradio_B">With Disc. Card</label>
                    </div>
                    <div class="discount_option">
                        <input type="radio" name="discount_type" id="optradio_C" value="employee" <?php echo $discount_type === 'employee' ? 'checked' : ''; ?>>
                        <label for="optradio_C">Employee Disc.</label>
                    </div>
                    <div class="discount_option">
                        <input type="radio" name="discount_type" id="optradio_D" value="none" <?php echo $discount_type === 'none' ? 'checked' : ''; ?>>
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

                    <div class="checkout_row">
                        <button type="submit" id="btn_checkout" name="checkout" class="btn btn-dark btn_process btn_checkout_wide">CHECKOUT</button>
                    </div>
                </div>
            </div>
        </div>
        </form>
    </div>

    <script src="../js/pos.js"></script>
</body>
</html>
