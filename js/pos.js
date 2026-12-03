// POS pages: click an album (red box), numpad, live discount preview, and the
// CALCULATE CHANGE / SAVE / NEW / CANCEL / CHECKOUT buttons (sent without reloading the page).
$(function () {
    var rates    = JSON.parse($('#pos_form').attr('data-rates') || '{}');
    var editable = '#item_name, #qty, #price, #cash_given';
    var targetId = 'qty';          // box the numpad is typing into
    var busy     = false;          // a button was pressed and the server has not answered yet
    var lastSubmit = '';           // name of the last submit button that was clicked

    var EMPTY_ITEMS = '<h6>Saved Items:</h6><p class="order_items_empty">No items saved yet.</p>';

    function setTarget(id) {
        targetId = id;
        $(editable).removeClass('active_field');
        $('#' + id).addClass('active_field');
    }

    function defaultTarget() { setTarget($('#item_name').val() === '' ? 'cash_given' : 'qty'); }

    // red box around the album named in "Name of an item"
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

        // a checked-out order is wiped on screen when a new item starts
        if ($('#h_done').val() === '1') {
            $('#h_done').val(0);
            $('#total_qty').val(0);
            $('#total_discount, #total_discount_amt').val('0.00');
            $('#cash_given, #change').val('');
            $('#order_items').html(EMPTY_ITEMS);
        }
        $('.pos_msg').remove();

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

    // ENTER moves Quantity -> Price -> Cash Given, then presses CALCULATE CHANGE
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

    // If the page cannot be updated in place, send the form the normal way
    function fallbackSubmit(name) {
        $('<input type="hidden" value="1">').attr('name', name).appendTo('#pos_form');
        $('#pos_form')[0].submit();
    }

    // Send a button press to the server and show the answer without reloading
    function postAction(name) {
        if (busy) return;
        busy = true;
        var fd = new FormData($('#pos_form')[0]);
        fd.append(name, '1');

        fetch(window.location.href, { method: 'POST', body: fd, credentials: 'same-origin' })
            .then(function (r) { return r.text(); })
            .then(function (html) {
                var doc   = new DOMParser().parseFromString(html, 'text/html');
                var left  = doc.querySelector('.order_details_col');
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

    $(document).on('click', '#pos_form button[type="submit"]', function () { lastSubmit = this.name; });

    $(document).on('submit', '#pos_form', function (e) {
        var sub  = e.originalEvent && e.originalEvent.submitter;
        var name = (sub && sub.name) ? sub.name : lastSubmit;
        if (name === 'search_btn') return;          // SEARCH opens the other page normally
        e.preventDefault();
        if (name) postAction(name);
    });
});
