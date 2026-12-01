<?php
require_once __DIR__ . '/../php/auth_check.php';
require_once __DIR__ . '/../php/db_connect.php';

function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function money($v) { return number_format((float)$v, 2); }

// ---------------------------------------------------------------------
// Search button: filter by employee number (blank search = all records)
// ---------------------------------------------------------------------
$search = trim((string)($_GET['emp_no'] ?? ''));
if (strlen($search) > 20) {
    $search = substr($search, 0, 20);
}

$sql = "SELECT p.id, p.employee_number,
               CONCAT_WS(' ', e.first_name, e.middle_name, e.last_name, e.suffix) AS full_name,
               p.basic_income, p.honorarium_income, p.other_income,
               p.gross_income, p.total_deductions, p.net_income, p.paydate
          FROM payroll p
          JOIN employees e ON e.employee_number = p.employee_number";
if ($search !== '') {
    $sql .= ' WHERE p.employee_number LIKE ?';
}
$sql .= ' ORDER BY p.employee_number ASC, p.paydate DESC, p.id DESC';

$stmt = $conn->prepare($sql);
if ($search !== '') {
    // % and _ typed by the user are searched as plain characters
    $like = '%' . addcslashes($search, "%_\\") . '%';
    $stmt->bind_param('s', $like);
}
$stmt->execute();
$result = $stmt->get_result();
$records = [];
while ($row = $result->fetch_assoc()) {
    $records[] = $row;
}
$stmt->close();

// Clicking a row opens that payroll record on the Payroll page.
// Until payroll.php is built, rows open the "coming soon" page instead.
$payrollBuilt = file_exists(__DIR__ . '/payroll.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payroll Report | Asheury Rose Hallyu Records</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../css/employee_report.css">
    <link rel="stylesheet" href="../css/payroll_report.css">
</head>
<body>

    <h1 class="report_title">Employee's Payroll List</h1>
    <p class="report_hint">Click a row to open that payroll record in Payroll.</p>

    <form class="search_form" action="payroll_report.php" method="GET">
        <label for="emp_no">Employee Number:</label>
        <input type="text" class="form-control form-control-sm" id="emp_no" name="emp_no"
               maxlength="20" value="<?php echo h($search); ?>">
        <button type="submit" class="btn btn-danger btn-sm">SEARCH</button>
    </form>

    <div class="table-responsive">
        <table class="table table-sm table-hover report_table">
            <thead>
                <tr>
                    <th>Employee Number</th>
                    <th>Employee Name</th>
                    <th class="num">Basic Income</th>
                    <th class="num">Honorarium Income</th>
                    <th class="num">Other Income</th>
                    <th class="num">Gross Income</th>
                    <th class="num">Total Deduction</th>
                    <th class="num">Net Income</th>
                    <th>Paydate</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($records) === 0): ?>
                <tr class="empty_row">
                    <td colspan="9">
                        <?php echo $search !== ''
                            ? 'No payroll record found for "' . h($search) . '".'
                            : 'No payroll records saved yet.'; ?>
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach ($records as $r):
                    $href = $payrollBuilt
                        ? 'payroll.php?id=' . (int)$r['id']
                        : 'coming_soon.php?page=' . urlencode('Payroll'); ?>
                <tr class="emp_row" data-href="<?php echo h($href); ?>" tabindex="0" title="Open in Payroll">
                    <td><a href="<?php echo h($href); ?>"><?php echo h($r['employee_number']); ?></a></td>
                    <td><?php echo h($r['full_name']); ?></td>
                    <td class="num"><?php echo money($r['basic_income']); ?></td>
                    <td class="num"><?php echo money($r['honorarium_income']); ?></td>
                    <td class="num"><?php echo money($r['other_income']); ?></td>
                    <td class="num"><?php echo money($r['gross_income']); ?></td>
                    <td class="num"><?php echo money($r['total_deductions']); ?></td>
                    <td class="num"><?php echo money($r['net_income']); ?></td>
                    <td><?php echo h($r['paydate']); ?></td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <p class="report_count"><?php echo count($records); ?> payroll record(s) shown</p>

    <!-- Same row-click and search-box behavior as the Employee Report -->
    <script src="../js/employee_report.js"></script>
</body>
</html>
