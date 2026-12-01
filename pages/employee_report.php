<?php
require_once __DIR__ . '/../php/auth_check.php';
require_once __DIR__ . '/../php/db_connect.php';

function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

// ---------------------------------------------------------------------
// Search button: filter by employee number (blank search = all employees)
// ---------------------------------------------------------------------
$search = trim((string)($_GET['emp_no'] ?? ''));
if (strlen($search) > 20) {
    $search = substr($search, 0, 20);
}

$sql = "SELECT employee_number,
               CONCAT_WS(' ', first_name, middle_name, last_name, suffix) AS full_name,
               date_of_birth, qualified_dependents_status, civil_status,
               department, designation, employee_status
          FROM employees";
if ($search !== '') {
    $sql .= ' WHERE employee_number LIKE ?';
}
$sql .= ' ORDER BY employee_number ASC';

$stmt = $conn->prepare($sql);
if ($search !== '') {
    // % and _ typed by the user are searched as plain characters
    $like = '%' . addcslashes($search, "%_\\") . '%';
    $stmt->bind_param('s', $like);
}
$stmt->execute();
$result = $stmt->get_result();
$employees = [];
while ($row = $result->fetch_assoc()) {
    $employees[] = $row;
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Report | Asheury Rose Hallyu Records</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../css/employee_report.css">
</head>
<body>

    <h1 class="report_title">Company Employee's List</h1>
    <p class="report_hint">Click a row to open that employee in Employee Registration.</p>

    <form class="search_form" action="employee_report.php" method="GET">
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
                    <th>Date of Birth</th>
                    <th>Qual. Dependents</th>
                    <th>Civil Status</th>
                    <th>Department</th>
                    <th>Designation</th>
                    <th>Employee Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($employees) === 0): ?>
                <tr class="empty_row">
                    <td colspan="8">
                        <?php echo $search !== ''
                            ? 'No employee found for "' . h($search) . '".'
                            : 'No employees registered yet.'; ?>
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach ($employees as $e):
                    $href = 'employee_registration.php?emp=' . urlencode($e['employee_number']); ?>
                <tr class="emp_row" data-href="<?php echo h($href); ?>" tabindex="0" title="Open in Employee Registration">
                    <td><a href="<?php echo h($href); ?>"><?php echo h($e['employee_number']); ?></a></td>
                    <td><?php echo h($e['full_name']); ?></td>
                    <td><?php echo h($e['date_of_birth']); ?></td>
                    <td><?php echo h($e['qualified_dependents_status']); ?></td>
                    <td><?php echo h($e['civil_status']); ?></td>
                    <td><?php echo h($e['department']); ?></td>
                    <td><?php echo h($e['designation']); ?></td>
                    <td><?php echo h($e['employee_status']); ?></td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <p class="report_count"><?php echo count($employees); ?> employee(s) shown</p>

    <script src="../js/employee_report.js"></script>
</body>
</html>
