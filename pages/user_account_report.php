<?php
require_once __DIR__ . '/../php/auth_check.php';
require_once __DIR__ . '/../php/db_connect.php';

function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

// ---------------------------------------------------------------------
// Search button: employee number or username (blank search = all accounts)
// ---------------------------------------------------------------------
$search = trim((string)($_GET['search'] ?? ''));
if (strlen($search) > 50) {
    $search = substr($search, 0, 50);
}

// The password column is never read: passwords cannot appear on this page
$sql = "SELECT u.id, u.employee_number, u.username, u.user_type, u.user_status,
               CONCAT_WS(' ', e.first_name, e.middle_name, e.last_name, e.suffix) AS full_name,
               e.department, e.designation
          FROM users u
          JOIN employees e ON e.employee_number = u.employee_number";
if ($search !== '') {
    $sql .= ' WHERE u.employee_number LIKE ? OR u.username LIKE ?';
}
$sql .= ' ORDER BY u.employee_number ASC';

$stmt = $conn->prepare($sql);
if ($search !== '') {
    // % and _ typed by the user are searched as plain characters
    $like = '%' . addcslashes($search, "%_\\") . '%';
    $stmt->bind_param('ss', $like, $like);
}
$stmt->execute();
$result = $stmt->get_result();
$accounts = [];
while ($row = $result->fetch_assoc()) {
    $accounts[] = $row;
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Account Report | Asheury Rose Hallyu Records</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../css/employee_report.css">
    <link rel="stylesheet" href="../css/user_account_report.css">
</head>
<body>

    <h1 class="report_title">User Accounts List</h1>
    <p class="report_hint">Click a row to open that account in User Account.</p>

    <form class="search_form" action="user_account_report.php" method="GET">
        <label for="search">Employee Number / Username:</label>
        <input type="text" class="form-control form-control-sm" id="search" name="search"
               maxlength="50" value="<?php echo h($search); ?>">
        <button type="submit" class="btn btn-danger btn-sm">SEARCH</button>
    </form>

    <div class="table-responsive">
        <table class="table table-sm table-hover report_table">
            <thead>
                <tr>
                    <th>Employee Number</th>
                    <th>Employee Name</th>
                    <th>Username</th>
                    <th>Department</th>
                    <th>Designation</th>
                    <th>User Type</th>
                    <th>User Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($accounts) === 0): ?>
                <tr class="empty_row">
                    <td colspan="7">
                        <?php echo $search !== ''
                            ? 'No user account found for "' . h($search) . '".'
                            : 'No user accounts yet.'; ?>
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach ($accounts as $a):
                    $href = 'user_account.php?id=' . (int)$a['id'];
                    $inactive = (strcasecmp(trim((string)$a['user_status']), 'Active') !== 0); ?>
                <tr class="emp_row<?php echo $inactive ? ' inactive_row' : ''; ?>" data-href="<?php echo h($href); ?>" tabindex="0" title="Open in User Account">
                    <td><a href="<?php echo h($href); ?>"><?php echo h($a['employee_number']); ?></a></td>
                    <td><?php echo h($a['full_name']); ?></td>
                    <td><?php echo h($a['username']); ?></td>
                    <td><?php echo h($a['department']); ?></td>
                    <td><?php echo h($a['designation']); ?></td>
                    <td><?php echo h($a['user_type']); ?></td>
                    <td><?php echo h($a['user_status']); ?></td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <p class="report_count"><?php echo count($accounts); ?> account(s) shown</p>

    <!-- Same row-click and search-box behavior as the other reports -->
    <script src="../js/employee_report.js"></script>
</body>
</html>
