<?php
require_once __DIR__ . '/../php/auth_check.php';
require_once __DIR__ . '/../php/db_connect.php';

function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function money($v) { return number_format((float)$v, 2); }

// ---------------------------------------------------------------------
// Search button: find a sale by its Sale ID (blank search = all sales)
// ---------------------------------------------------------------------
$search = trim((string)($_GET['sale_id'] ?? ''));
if (strlen($search) > 10) {
    $search = substr($search, 0, 10);
}

$sales = [];
// A Sale ID is a whole number: anything else cannot match a sale
if ($search === '' || ctype_digit($search)) {
    $sql = 'SELECT sale_id, pos_page, product_name, quantity, product_price, discount_amount,
                   discounted_amount, discount_option, cash_given, change_amount
              FROM pos_sales';
    if ($search !== '') {
        $sql .= ' WHERE sale_id = ?';
    }
    $sql .= ' ORDER BY sale_id ASC';

    $stmt = $conn->prepare($sql);
    if ($search !== '') {
        $stmt->bind_param('s', $search);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $sales[] = $row;
    }
    $stmt->close();
}

// Clicking a row opens the POS page the sale was made on
$posPages = [
    'SEVENTEEN' => 'svt_page.php',
    'EXO'       => 'exo_page.php',
    'NCT'       => 'nct_page.php',
    'TXT'       => 'txt_page.php',
    'DAY6'      => 'day6_page.php',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POS Sales Report | Asheury Rose Hallyu Records</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../css/employee_report.css">
    <link rel="stylesheet" href="../css/pos_sales_report.css">
</head>
<body>

    <h1 class="report_title">POS Sales List</h1>
    <p class="report_hint">Click a row to open the POS page that sale was made on.</p>

    <form class="search_form" action="pos_sales_report.php" method="GET">
        <label for="sale_id">Sale Id No.:</label>
        <input type="text" class="form-control form-control-sm" id="sale_id" name="sale_id"
               maxlength="10" inputmode="numeric" value="<?php echo h($search); ?>">
        <button type="submit" class="btn btn-danger btn-sm">SEARCH</button>
    </form>

    <div class="table-responsive">
        <table class="table table-sm table-hover report_table">
            <thead>
                <tr>
                    <th>Product Name</th>
                    <th class="num">Quantity</th>
                    <th class="num">Product Price</th>
                    <th class="num">Discount Amount</th>
                    <th class="num">Discounted Amount</th>
                    <th>Discount Option</th>
                    <th class="num">Cash Given</th>
                    <th class="num">Change</th>
                    <th class="num">Sale ID</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($sales) === 0): ?>
                <tr class="empty_row">
                    <td colspan="9">
                        <?php echo $search !== ''
                            ? 'No sale found for "' . h($search) . '".'
                            : 'No sales saved yet.'; ?>
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach ($sales as $s):
                    $file = $posPages[strtoupper(trim((string)$s['pos_page']))] ?? 'svt_page.php';
                    $href = $file . '?sale=' . (int)$s['sale_id']; ?>
                <tr class="emp_row" data-href="<?php echo h($href); ?>" tabindex="0" title="Open in POS">
                    <td><?php echo h($s['product_name']); ?></td>
                    <td class="num"><?php echo (int)$s['quantity']; ?></td>
                    <td class="num"><?php echo money($s['product_price']); ?></td>
                    <td class="num"><?php echo money($s['discount_amount']); ?></td>
                    <td class="num"><?php echo money($s['discounted_amount']); ?></td>
                    <td><?php echo h($s['discount_option']); ?></td>
                    <td class="num"><?php echo money($s['cash_given']); ?></td>
                    <td class="num"><?php echo money($s['change_amount']); ?></td>
                    <td class="num"><a href="<?php echo h($href); ?>"><?php echo (int)$s['sale_id']; ?></a></td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <p class="report_count"><?php echo count($sales); ?> sale(s) shown</p>

    <!-- Same row-click and search-box behavior as the other reports -->
    <script src="../js/employee_report.js"></script>
</body>
</html>
