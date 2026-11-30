<?php
session_start();

// MASTER ALBUM DATA FOR MULTIPLE GROUPS
$albums = [
    // SEVENTEEN
    ["name" => "FML", "file" => "fml.jpg", "price" => 1161.60, "year" => 2023, "songs" => 6, "artist" => "SEVENTEEN (세븐틴)",
     "desc" => "A record-breaking 10th mini-album delivering comfort and resilience through double title tracks."],
    ["name" => "Seventeenth Heaven", "file" => "seventeenth_heaven.png", "price" => 1277.76, "year" => 2023, "songs" => 8, "artist" => "SEVENTEEN (세븐틴)",
     "desc" => "The 11th mini-album capturing a festival-like atmosphere of happiness, featuring \"God of Music\"."],
    ["name" => "17 Is Right Here", "file" => "17_isrighthere.jpeg", "price" => 2396.00, "year" => 2024, "songs" => 33, "artist" => "SEVENTEEN (세븐틴)",
     "desc" => "A massive first Korean compilation album summarizing their legendary career journey."],
    ["name" => "Spill the Feels", "file" => "spill_the_feels.jpeg", "price" => 936.00, "year" => 2024, "songs" => 6, "artist" => "SEVENTEEN (세븐틴)",
     "desc" => "The 12th mini-album focusing on emotional honesty and vulnerability."],
    ["name" => "Happy Burst Day", "file" => "hbd.jpg", "price" => 1058.39, "year" => 2025, "songs" => 17, "artist" => "SEVENTEEN (세븐틴)",
     "desc" => "Milestone 5th studio album celebrating a decade together."],

    // EXO
    ["name" => "Love Shot", "file" => "love_shot.jpg", "price" => 1200.00, "year" => 2018, "songs" => 15, "artist" => "EXO (엑소)",
     "desc" => "The repackaged 5th studio album highlighting sleek visuals and the addictive title track."],
    ["name" => "OBSESSION", "file" => "obsession.png", "price" => 1200.00, "year" => 2019, "songs" => 10, "artist" => "EXO (엑소)",
     "desc" => "A dark, conceptual 6th studio album exploring a showdown between EXO and their evil clones."],
    ["name" => "Don't Fight the Feeling", "file" => "dont_fight_the_feeling.jpg", "price" => 2455.00, "year" => 2021, "songs" => 5, "artist" => "EXO (엑소)",
     "desc" => "A special 9th anniversary mini-album delivering a futuristic, cheerful synth-pop vibe."],
    ["name" => "EXIST", "file" => "exist.jpg", "price" => 855.00, "year" => 2023, "songs" => 9, "artist" => "EXO (엑소)",
     "desc" => "The emotional 7th studio album highlighting smooth R&B vocals and pre-release favorites."],
    ["name" => "REVERXE", "file" => "reverxe.jpg", "price" => 2455.00, "year" => 2025, "songs" => 8, "artist" => "EXO (엑소)",
     "desc" => "An innovative project album showcasing mature musical growth and genre-bending sounds."],

    // NCT
    ["name" => "Walk", "file" => "walk.jpeg", "price" => 550.00, "year" => 2024, "songs" => 11, "artist" => "NCT (엔시티)",
     "desc" => "A versatile 6th full-length album marking their musical journey step-by-step."],
    ["name" => "Blingy", "file" => "blingy.jpg", "price" => 950.00, "year" => 2016, "songs" => 6, "artist" => "NCT (엔시티)",
     "desc" => "An upbeat and refreshing early release capturing youth energy."],
    ["name" => "ISTJ", "file" => "istj.jpg", "price" => 1230.00, "year" => 2023, "songs" => 10, "artist" => "NCT (엔시티)",
     "desc" => "The 3rd full-length studio album exploring personality types through energetic dance anthems."],
    ["name" => "DREAMSCAPE", "file" => "dreamscape.jpeg", "price" => 2200.00, "year" => 2024, "songs" => 11, "artist" => "NCT (엔시티)",
     "desc" => "A dreamy conceptual studio album completing their youth trilogy."],
    ["name" => "NCT 2020 Resonance Pt. 1", "file" => "resonance1.jpg", "price" => 1200.00, "year" => 2020, "songs" => 13, "artist" => "NCT (엔시티)",
     "desc" => "A massive collaborative studio album showcasing the collective power of members."],

    // TXT
    ["name" => "The Name Chapter: FREEFALL", "file" => "freefall.jpeg", "price" => 820.00, "year" => 2023, "songs" => 10, "artist" => "TXT (투모로우바이투게더)",
     "desc" => "The 3rd full-length studio album representing the reality of facing the world head-on."],
    ["name" => "minisode 3: TOMORROW", "file" => "tomorrow.jpeg", "price" => 955.00, "year" => 2024, "songs" => 7, "artist" => "TXT (투모로우바이투게더)",
     "desc" => "A nostalgic mini-album looking back at past promises and looking forward to the future."],
    ["name" => "The Star Chapter: SANCTUARY", "file" => "sanctuary.jpeg", "price" => 900.00, "year" => 2024, "songs" => 6, "artist" => "TXT (투모로우바이투게더)",
     "desc" => "A romantic mini-album celebrating the safety and warmth found in love."],
    ["name" => "The Star Chapter: TOGETHER", "file" => "together.png", "price" => 900.00, "year" => 2025, "songs" => 7, "artist" => "TXT (투모로우바이투게더)",
     "desc" => "A sentimental continuity album focusing on deep bonds, unity, and shared dreams."],
    ["name" => "7TH YEAR: A Moment of Stillness in the Thorns", "file" => "7th_year.jpg", "price" => 700.00, "year" => 2026, "songs" => 8, "artist" => "TXT (투모로우바이투게더)",
     "desc" => "A milestone celebratory anniversary album commemorating seven years of growth."],
];

// DISCOUNT RATES
$discount_rates = [
    "senior" => 0.20,
    "disc_card" => 0.15,
    "employee" => 0.10,
    "none" => 0.00,
];

// ORDER TOTALS 
function fresh_totals() {
    return ["qty" => 0, "discount" => 0.00, "discounted" => 0.00];
}
// Start a fresh order on a normal page load
if ($_SERVER["REQUEST_METHOD"] !== "POST" || !isset($_SESSION["totals"])) {
    $_SESSION["totals"]     = fresh_totals();
    $_SESSION["paid"]       = false;
    $_SESSION["order_item"] = "";
}

// Number formatting helpers
function fmt($n) {
    return ($n === "" || $n === null) ? "" : number_format((float)$n, 2);
}

function clean_num($v) {
    $v = str_replace(",", "", trim((string)$v));
    return is_numeric($v) ? (float)$v : "";
}

// FORM VARIABLES
$item_name = "";
$quantity = "";
$price = "";
$cash_given = "";
$discount_type = "none";

$discount_amt = "";
$discounted_amt = "";
$change = "";

$message = "";
$message_type = "danger";

// BUTTONS
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $item_name = trim($_POST["item_name"] ?? "");
    $quantity = trim($_POST["qty"] ?? "");
    $price = trim($_POST["price"] ?? "");
    $cash_given = trim($_POST["cash_given"] ?? "");
    $discount_type = $_POST["discount_type"] ?? "none";
    if (!isset($discount_rates[$discount_type])) {
        $discount_type = "none";
    }

    // CALCULATE button
    if (isset($_POST["calculate"])) {

        if ($item_name === "") {
            $message = "Please choose an item.";
        } elseif (!is_numeric($quantity) || $quantity <= 0 || floor($quantity) != $quantity) {
            $message = "Quantity must be a whole number greater than 0.";
        } elseif (!is_numeric($price) || $price <= 0) {
            $message = "Price must be a number greater than 0.";
        } else {

            if ($_SESSION["paid"]) {
                $_SESSION["totals"]= fresh_totals();
                $_SESSION["paid"] = false;
                $_SESSION["order_item"] = "";
                $cash_given = "";
            }

            // only one type of album per transaction
            if ($_SESSION["order_item"] !== "" && strcasecmp($_SESSION["order_item"], $item_name) !== 0) {
                $message = "Only one type of album can be bought per transaction. "
                         . "This order is for \"" . $_SESSION["order_item"] . "\". "
                         . "Press NEW or CANCEL to start another transaction.";
            } else {
                $quantity = (int)$quantity;
                $price = (float)$price;

                $subtotal = $quantity * $price;
                $discount_amt = $subtotal * $discount_rates[$discount_type];
                $discounted_amt = $subtotal - $discount_amt;

                $_SESSION["totals"] = [
                    "qty" => $quantity,
                    "discount" => $discount_amt,
                    "discounted" => $discounted_amt,
                ];
                $_SESSION["order_item"] = $item_name;

            }
        }

    // CHECKOUT button
    } elseif (isset($_POST["checkout"])) {

        $discount_amt   = clean_num($_POST["discount_amt"] ?? "");
        $discounted_amt = clean_num($_POST["discounted_amt"] ?? "");

        $amount_due = $_SESSION["totals"]["discounted"];

        if ($_SESSION["paid"]) {
            $message = "This order is already paid. Press NEW to start another order.";
        } elseif ($amount_due <= 0) {
            $message = "Nothing to check out. Please press CALCULATE first.";
        } elseif (!is_numeric($cash_given) || $cash_given < 0) {
            $message = "Cash given must be a valid amount.";
        } elseif (round((float)$cash_given, 2) < round($amount_due, 2)) {
            $message = "Cash given is not enough. Amount due: ₱" . number_format($amount_due, 2);
        } else {
            $cash_given = (float)$cash_given;
            $change = $cash_given - $amount_due;
            $_SESSION["paid"] = true;

            $message = "Checkout successful! Thank you for shopping.";
            $message_type = "success";
        }

    // NEW and CANCEL buttons
    } elseif (isset($_POST["new"]) || isset($_POST["cancel"])) {
        $_SESSION["totals"]     = fresh_totals();
        $_SESSION["paid"]       = false;
        $_SESSION["order_item"] = "";
        $item_name = $quantity = $price = $cash_given = "";
        $discount_type = "none";

        if (isset($_POST["cancel"])) {
            $message      = "Order details cleared.";
            $message_type = "warning";
        }
    }
}

$total_qty = $_SESSION["totals"]["qty"];
$total_discount = $_SESSION["totals"]["discount"];
$total_discount_amt = $_SESSION["totals"]["discounted"];

// LOCK FEATURE
$locked_item = (!$_SESSION["paid"] && $_SESSION["totals"]["qty"] > 0) ? $_SESSION["order_item"] : "";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hallyu Groove Records</title>
    <!-- Latest compiled and minified CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">

    <!-- jQuery library -->
    <script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.slim.min.js"></script>

    <!-- Popper JS -->
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>

    <!-- Latest compiled JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>

    <!-- CSS Script -->
    <link rel="stylesheet" href="../CSS/kpop.css">
</head>
<body>

    <div class="container">
        <form action="main_page.php" method="POST">
        <h1 class="text-center" style="padding-top:40px; padding-bottom:10px; font-family:Georgia; font-weight:bold;">Hallyu Groove Records</h1>
        <h2 class="text-center" style="padding-top:20px; padding-bottom:10px; font-family:Impact;">Featured</h2>
        <div style="margin-top:30px; margin-bottom:10px">
            <button id="search" type="button" name="search_btn" class="btn btn-danger" style="padding:5px; margin-bottom:5px; margin-left:40px; width:130px"
                    onclick="window.location.href = document.getElementById('group_option').value">SEARCH</button>
            <select id="group_option" name="group_option"  style="width:250px; height:36px; padding:5px">
                <option value="main_page.php" selected>---------------select group</option>
                <option value="svt_page.php">SEVENTEEN (세븐틴)</option>
                <option value="exo_page.php">EXO (엑소)</option>
                <option value="nct_page.php">NCT (엔시티)</option>
                <option value="txt_page.php">TXT (투모로우바이투게더)</option>
                <option value="day6_page.php">DAY6 (데이식스)</option>
            </select>
        </div>

        <!-- Album Grid -->
        <div class="pic_group">
            <?php foreach ($albums as $a): ?>
            <div class="pic_option"
                 data-name="<?php echo htmlspecialchars($a["name"]); ?>"
                 data-img="../images/albums/<?php echo htmlspecialchars($a["file"]); ?>"
                 data-year="<?php echo $a["year"]; ?>"
                 data-artist="<?php echo htmlspecialchars($a["artist"]); ?>"
                 data-songs="<?php echo $a["songs"]; ?>"
                 data-price="<?php echo number_format($a["price"], 2, ".", ""); ?>"
                 data-desc="<?php echo htmlspecialchars($a["desc"]); ?>">
                <div><img src="../images/albums/<?php echo htmlspecialchars($a["file"]); ?>" alt="<?php echo htmlspecialchars($a["name"]); ?>"></div>
                <span class="pic_price">₱<?php echo number_format($a["price"], 2); ?></span>
                <label class="<?php echo (strlen($a["name"]) > 18) ? 'wrapped-label' : ''; ?>"><?php echo htmlspecialchars($a["name"]); ?></label>
            </div>
            <?php endforeach; ?>
        </div>

        <?php if ($message !== "" && $message_type !== "danger"): ?>
            <div class="alert alert-<?php echo $message_type; ?> mt-3" role="alert">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <div style="display:flex; align-items:flex-start; flex-wrap:wrap;">
            <div class="order_details_col">
                <h5 class="text-left" style="padding-top:10px; padding-left:20px; font-weight:bold;">Order Details:</h5>
                <div style="width:100%; text-align:left; padding-left:10px; margin-bottom:50px;">
                    <div class="input_box">
                        <span>Name of an item:</span>
                        <input type="text" name="item_name" id="item_name" value="<?php echo htmlspecialchars($item_name); ?>">
                    </div>
                    <div class="input_box">
                        <span>Quantity:</span>
                        <input type="text" name="qty" id="qty" value="<?php echo htmlspecialchars($quantity); ?>">
                        <button type="button" id="qty_minus" class="btn btn-sm btn-outline-danger" style="margin-left:6px; width:30px; padding:0; font-weight:bold;" title="Decrease quantity">&minus;</button>
                        <button type="button" id="qty_plus" class="btn btn-sm btn-outline-success" style="margin-left:4px; width:30px; padding:0; font-weight:bold;" title="Increase quantity">+</button>
                    </div>
                    <div class="input_box">
                        <span>Price:</span>
                        <input type="text" name="price" id="price" value="<?php echo htmlspecialchars($price); ?>">
                    </div>
                    <div class="input_box">
                        <span>Discount Amount:</span>
                        <input type="text" name="discount_amt" id="discount_amt" value="<?php echo fmt($discount_amt); ?>" readonly>
                    </div>
                    <div class="input_box">
                        <span>Discounted Amount:</span>
                        <input type="text" name="discounted_amt" id="discounted_amt" value="<?php echo fmt($discounted_amt); ?>" readonly>
                    </div>
                    <div class="input_box">
                        <span>Total Quantity:</span>
                        <input type="text" name="total_qty" id="total_qty" value="<?php echo $total_qty; ?>" readonly>
                    </div>
                    <div class="input_box">
                        <span>Total Discount Given:</span>
                        <input type="text" name="total_discount" id="total_discount" value="<?php echo fmt($total_discount); ?>" readonly>
                    </div>
                    <div class="input_box">
                        <span>Total Discounted Amount:</span>
                        <input type="text" name="total_discount_amt" id="total_discount_amt" value="<?php echo fmt($total_discount_amt); ?>" readonly>
                    </div>
                    <div class="input_box">
                        <span>Cash Given:</span>
                        <input type="text" name="cash_given" id="cash_given" value="<?php echo htmlspecialchars($cash_given); ?>">
                    </div>
                    <div class="input_box">
                        <span>Change:</span>
                        <input type="text" name="change" id="change" value="<?php echo fmt($change); ?>" readonly>
                    </div>
                </div>
            </div>

            <div class="discount_col">
                <h5 class="text-left" style="padding-top:10px; font-weight:bold;">Order Discount Options:</h5>
                <div class="option_row" style="margin-bottom:15px; padding-left:30px;">
                    <div class="discount_option">
                        <input type="radio" name="discount_type" id="optradio_A" value="senior" <?php echo $discount_type == "senior" ? "checked" : ""; ?>>
                        <label for="optradio_A">Senior Citizen</label>
                    </div>
                    <div class="discount_option">
                        <input type="radio" name="discount_type" id="optradio_B" value="disc_card" <?php echo $discount_type == "disc_card" ? "checked" : ""; ?>>
                        <label for="optradio_B">With Disc. Card</label>
                    </div>
                    <div class="discount_option">
                        <input type="radio" name="discount_type" id="optradio_C" value="employee" <?php echo $discount_type == "employee" ? "checked" : ""; ?>>
                        <label for="optradio_C">Employee Disc.</label>
                    </div>
                    <div class="discount_option">
                        <input type="radio" name="discount_type" id="optradio_D" value="none" <?php echo $discount_type == "none" ? "checked" : ""; ?>>
                        <label for="optradio_D">No Discount</label>
                    </div>
                </div>

                <div class="pos_controls">
                    <div class="action_row">
                        <button type="submit" id="btn_calculate" name="calculate" class="btn btn-primary btn_process">CALCULATE</button>
                        <button type="submit" id="btn_new" name="new" class="btn btn-danger btn_process">NEW</button>
                        <button type="submit" id="btn_cancel" name="cancel" class="btn btn-warning btn_process">CANCEL</button>
                        <button type="submit" id="btn_checkout" name="checkout" class="btn btn-dark btn_process">CHECKOUT</button>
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

    <!-- Warning Pop-up -->
    <div class="modal fade" id="warningModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">&#9888; Warning</h5>
                </div>
                <div class="modal-body">
                    <p id="warning_text" class="mb-0"></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-danger" data-dismiss="modal">OK</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Album Details Pop-up -->
    <div class="modal fade" id="albumModal" tabindex="-1" role="dialog" aria-labelledby="m_name" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="m_title">Album Details</h5>
                </div>
                <div class="modal-body album_detail">
                    <div class="text-center mb-3"><img id="m_img" src="" alt=""></div>
                    <p><strong>Album:</strong> <span id="m_name"></span></p>
                    <p><strong>Year:</strong> <span id="m_year"></span></p>
                    <p><strong>Artist:</strong> <span id="m_artist"></span></p>
                    <p><strong>Number of songs:</strong> <span id="m_songs"></span></p>
                    <p><strong>Description:</strong> <span id="m_desc"></span></p>
                    <p><strong>Price:</strong> ₱<span id="m_price"></span></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-success" id="m_buy">Buy</button>
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

<script>
    // Scroll position after the form submits
    (function () {
        var KEY = "svt_scroll_y";
        if ("scrollRestoration" in history) {
            history.scrollRestoration = "manual";
        }

        try {
            var saved = sessionStorage.getItem(KEY);
            if (saved !== null) {
                sessionStorage.removeItem(KEY);
                window.scrollTo(0, parseInt(saved, 10));
            }
        } catch (e) {}

        document.querySelector("form").addEventListener("submit", function (e) {
            var which = (e.submitter && e.submitter.name) ? e.submitter.name : "";
            try {
                if (which === "new") {
                    sessionStorage.removeItem(KEY);          // start at the top
                } else {
                    sessionStorage.setItem(KEY, window.scrollY);  // keep position
                }
            } catch (err) {}
        });
    })();

    // Warning pop-up
    <?php if ($message !== "" && $message_type === "danger"): ?>
    document.getElementById("warning_text").textContent = <?php echo json_encode($message); ?>;
    $("#warningModal").modal("show");
    <?php endif; ?>

    // Album pop-up
    var selectedAlbum = null;
    var orderItem = <?php echo json_encode($locked_item); ?>;   

    document.querySelectorAll(".pic_option").forEach(function (card) {
        card.addEventListener("click", function () {
            selectedAlbum = card;
            document.getElementById("m_price").textContent  = Number(card.dataset.price).toLocaleString("en-US", {minimumFractionDigits: 2});
            document.getElementById("m_name").textContent   = card.dataset.name;
            document.getElementById("m_year").textContent   = card.dataset.year;
            document.getElementById("m_artist").textContent = card.dataset.artist;
            document.getElementById("m_songs").textContent  = card.dataset.songs;
            document.getElementById("m_desc").textContent   = card.dataset.desc;
            var img = document.getElementById("m_img");
            img.src = card.dataset.img;
            img.alt = card.dataset.name;
            $("#albumModal").modal("show");
        });
    });

    // Buy button
    document.getElementById("m_buy").addEventListener("click", function () {
        if (!selectedAlbum) return;

        // only one type of album per transaction
        if (orderItem !== "" && orderItem.toLowerCase() !== selectedAlbum.dataset.name.toLowerCase()) {
            $("#albumModal").one("hidden.bs.modal", function () {
                document.getElementById("warning_text").textContent =
                    "Only one type of album can be bought per transaction. This order is for \"" + orderItem +
                    "\". Press NEW or CANCEL to start another transaction.";
                $("#warningModal").modal("show");
            });
            $("#albumModal").modal("hide");
            return;
        }

        document.getElementById("item_name").value = selectedAlbum.dataset.name;
        document.getElementById("price").value     = selectedAlbum.dataset.price;
        document.getElementById("qty").value       = 1;   // default quantity
        document.getElementById("discount_amt").value   = "";
        document.getElementById("discounted_amt").value = "";
        $("#albumModal").modal("hide");
        document.getElementById("qty").focus();           
    });

    // Quantity + and - buttons
    function changeQty(step) {
        var box = document.getElementById("qty");
        var n = parseInt(box.value, 10);
        if (isNaN(n)) n = 0;
        box.value = Math.max(1, n + step);   // never goes below 1
    }
    document.getElementById("qty_plus").addEventListener("click", function () { changeQty(1); });
    document.getElementById("qty_minus").addEventListener("click", function () { changeQty(-1); });

    // Numpad
    var editable = ["item_name", "qty", "price", "cash_given"];
    var activeInput = document.getElementById("qty");

    editable.forEach(function (id) {
        document.getElementById(id).addEventListener("focus", function () {
            activeInput = this;
        });
    });

    document.querySelectorAll(".numpad_btn").forEach(function (btn) {
        btn.addEventListener("mousedown", function (e) { e.preventDefault(); });
        btn.addEventListener("click", function () {
            if (!activeInput) return;
            var v = btn.dataset.value;
            if (v === "x") {
                activeInput.value = activeInput.value.slice(0, -1);
            } else {
                activeInput.value += v;
            }
            activeInput.focus();
        });
    });

    // ENTER button
    var enterBtn = document.getElementById("numpad_enter");
    enterBtn.addEventListener("mousedown", function (e) { e.preventDefault(); });
    enterBtn.addEventListener("click", function () {
        var i = editable.indexOf(activeInput ? activeInput.id : "");
        var next = document.getElementById(editable[(i + 1) % editable.length]);
        next.focus();
    });

    // Group dropdown
    $("select").click(function () {
        var open = $(this).data("isopen");
        if (open) {
            window.location.href = $(this).val();
        }
        $(this).data("isopen", !open);
    });
</script>

</body>
</html>