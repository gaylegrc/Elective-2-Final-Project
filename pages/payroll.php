<?php
require_once __DIR__ . '/../php/auth_check.php';
require_once __DIR__ . '/../php/db_connect.php';
require_once __DIR__ . '/../php/payroll_calc.php';

function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function money_box($v) { return ($v === '' || $v === null) ? '' : number_format((float)$v, 2, '.', ''); }

$projectRoot = realpath(__DIR__ . '/..');

// Number boxes of the form (name => column in the payroll table)
$numberFields = [
    'basic_rate'   => 'basic_rate_per_hour',
    'basic_hours'  => 'basic_hours_per_cutoff',
    'honor_rate'   => 'honor_rate_per_hour',
    'honor_hours'  => 'honor_hours_per_cutoff',
    'other_rate'   => 'other_rate_per_hour',
    'other_hours'  => 'other_hours_per_cutoff',
    'sss_loan'     => 'sss_loan',
    'pagibig_loan' => 'pagibig_loan',
    'fs_deposit'   => 'faculty_savings_deposit',
    'fs_loan'      => 'faculty_savings_loan',
    'salary_loan'  => 'salary_loan',
    'other_loans'  => 'other_loans',
];

function find_employee($conn, $number) {
    $stmt = $conn->prepare(
        'SELECT employee_number, first_name, middle_name, last_name, civil_status,
                qualified_dependents_status, employee_status, designation, department,
                paydate, picture_path
           FROM employees WHERE employee_number = ? LIMIT 1'
    );
    $stmt->bind_param('s', $number);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row ?: null;
}

function valid_date($s) {
    $d = DateTime::createFromFormat('Y-m-d', $s);
    return $d && $d->format('Y-m-d') === $s;
}

// What the form shows
$view = ['id' => '', 'employee_number' => '', 'paydate' => ''] + array_fill_keys(array_keys($numberFields), '');
$emp      = null;     // employee row (information boxes)
$computed = null;     // payroll_compute() result (grey boxes)
$message  = '';
$messageType = 'error';

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}
if (!empty($_SESSION['pay_flash'])) {
    $message     = $_SESSION['pay_flash'];
    $messageType = 'success';
    unset($_SESSION['pay_flash']);
}

// ---------------------------------------------------------------------
// Open a saved payroll record (Payroll Report: click a row -> ?id=)
// ---------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && isset($_GET['id']) && $_GET['id'] !== '') {
    $id = ctype_digit((string)$_GET['id']) ? (int)$_GET['id'] : 0;
    $stmt = $conn->prepare('SELECT * FROM payroll WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $rec = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($rec) {
        $view['id']              = (string)$rec['id'];
        $view['employee_number'] = $rec['employee_number'];
        $view['paydate']         = (string)$rec['paydate'];
        foreach ($numberFields as $name => $col) {
            $view[$name] = money_box($rec[$col]);
        }
        $emp = find_employee($conn, $rec['employee_number']);
        $computed = [
            'basic_income' => $rec['basic_income'], 'honorarium_income' => $rec['honorarium_income'],
            'other_income' => $rec['other_income'], 'gross_income' => $rec['gross_income'],
            'sss' => $rec['sss_contribution'], 'philhealth' => $rec['philhealth_contribution'],
            'pagibig' => $rec['pagibig_contribution'], 'income_tax' => $rec['income_tax_contribution'],
            'total_deductions' => $rec['total_deductions'], 'net_income' => $rec['net_income'],
        ];
    } else {
        $message = 'Payroll record not found.';
    }
}

// ---------------------------------------------------------------------
// Save / Update buttons
// ---------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $error  = '';
    $action = (string)($_POST['action'] ?? '');

    $view['employee_number'] = trim((string)($_POST['employee_number'] ?? ''));
    $view['paydate']         = trim((string)($_POST['paydate'] ?? ''));
    foreach ($numberFields as $name => $col) {
        $view[$name] = trim((string)($_POST[$name] ?? ''));
    }
    $postedId = ctype_digit((string)($_POST['id'] ?? '')) ? (int)$_POST['id'] : 0;
    $view['id'] = $postedId > 0 ? (string)$postedId : '';

    if (!hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
        $error = 'Your session has expired. Please try again.';
    } elseif ($action !== 'save' && $action !== 'update') {
        $error = 'Invalid request.';
    }

    // The existing record (Update only)
    $record = null;
    if ($error === '' && $action === 'update') {
        if ($postedId <= 0) {
            $error = 'Open a saved payroll record from the Payroll Report first, then click UPDATE.';
        } else {
            $stmt = $conn->prepare('SELECT id, employee_number FROM payroll WHERE id = ?');
            $stmt->bind_param('i', $postedId);
            $stmt->execute();
            $record = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if (!$record) {
                $error = 'Payroll record not found.';
            } else {
                $view['employee_number'] = $record['employee_number'];   // the employee of a saved record cannot change
            }
        }
    }
    if ($error === '' && $action === 'save' && $postedId > 0) {
        $error = 'This payroll record is already saved. Click UPDATE to change it, or CANCEL to start a new payroll.';
    }

    // Employee
    if ($error === '') {
        if ($view['employee_number'] === '') {
            $error = 'Please search for an employee first.';
        } elseif (!preg_match('/^[A-Za-z0-9-]{1,20}$/', $view['employee_number']) || !($emp = find_employee($conn, $view['employee_number']))) {
            $emp = null;
            $error = 'Employee not found.';
        }
    } elseif ($view['employee_number'] !== '') {
        $emp = find_employee($conn, $view['employee_number']);
    }

    // Pay date
    if ($error === '') {
        if ($view['paydate'] === '') {
            $error = 'Please enter the pay date.';
        } elseif (!valid_date($view['paydate'])) {
            $error = 'Please enter a valid pay date.';
        }
    }

    // Numbers, then the computation (always done here, on the server)
    $inputs = null;
    if ($error === '') {
        list($inputs, $inputError) = payroll_read_inputs($view);
        if ($inputError !== null) { $error = $inputError; }
    }
    if ($inputs !== null) {
        $computed = payroll_compute($inputs);
    }
    if ($error === '') {
        if ($computed['gross_income'] <= 0) {
            $error = 'Please enter at least one income (rate per hour and number of hours).';
        } elseif ($computed['net_income'] < 0) {
            $error = 'The total deductions cannot be more than the gross income.';
        }
    }

    // One payroll record per employee and pay date
    if ($error === '') {
        $selfId = ($action === 'update') ? (int)$record['id'] : 0;
        $stmt = $conn->prepare('SELECT id FROM payroll WHERE employee_number = ? AND paydate = ? AND id <> ? LIMIT 1');
        $stmt->bind_param('ssi', $view['employee_number'], $view['paydate'], $selfId);
        $stmt->execute();
        $dup = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($dup) {
            $error = 'A payroll record for this employee and pay date already exists. Open it from the Payroll Report to update it.';
        }
    }

    // Write to the payroll table
    if ($error === '') {
        $data = [
            'basic_rate_per_hour'     => $inputs['basic_rate'],
            'basic_hours_per_cutoff'  => $inputs['basic_hours'],
            'basic_income'            => $computed['basic_income'],
            'honor_rate_per_hour'     => $inputs['honor_rate'],
            'honor_hours_per_cutoff'  => $inputs['honor_hours'],
            'honorarium_income'       => $computed['honorarium_income'],
            'other_rate_per_hour'     => $inputs['other_rate'],
            'other_hours_per_cutoff'  => $inputs['other_hours'],
            'other_income'            => $computed['other_income'],
            'gross_income'            => $computed['gross_income'],
            'sss_contribution'        => $computed['sss'],
            'philhealth_contribution' => $computed['philhealth'],
            'pagibig_contribution'    => $computed['pagibig'],
            'income_tax_contribution' => $computed['income_tax'],
            'sss_loan'                => $inputs['sss_loan'],
            'pagibig_loan'            => $inputs['pagibig_loan'],
            'faculty_savings_deposit' => $inputs['fs_deposit'],
            'faculty_savings_loan'    => $inputs['fs_loan'],
            'salary_loan'             => $inputs['salary_loan'],
            'other_loans'             => $inputs['other_loans'],
            'total_deductions'        => $computed['total_deductions'],
            'net_income'              => $computed['net_income'],
            'paydate'                 => $view['paydate'],
        ];
        try {
            if ($action === 'update') {
                $set = implode(', ', array_map(function ($c) { return "$c = ?"; }, array_keys($data)));
                $stmt = $conn->prepare("UPDATE payroll SET $set WHERE id = ?");
                $values = array_values($data);
                $values[] = (int)$record['id'];
                $stmt->bind_param(str_repeat('s', count($data)) . 'i', ...$values);
                $stmt->execute();
                $stmt->close();
                $_SESSION['pay_flash'] = 'Updated successfully';
                header('Location: payroll.php?id=' . (int)$record['id']);
            } else {
                $data = ['employee_number' => $view['employee_number']] + $data;
                $cols  = implode(', ', array_keys($data));
                $marks = implode(', ', array_fill(0, count($data), '?'));
                $stmt = $conn->prepare("INSERT INTO payroll ($cols) VALUES ($marks)");
                $values = array_values($data);
                $stmt->bind_param(str_repeat('s', count($data)), ...$values);
                $stmt->execute();
                $stmt->close();
                $_SESSION['pay_flash'] = 'Saved successfully';
                header('Location: payroll.php');
            }
            exit;
        } catch (mysqli_sql_exception $e) {
            error_log('Payroll save failed: ' . $e->getMessage());
            $error = 'The payroll could not be saved. Please try again.';
        }
    }

    $message     = $error;
    $messageType = 'error';
}

// Information shown for the employee
$info = ['first_name' => '', 'middle_name' => '', 'last_name' => '', 'civil_status' => '',
         'qualified_dependents_status' => '', 'employee_status' => '', 'designation' => '', 'department' => ''];
$photoSrc = '../images/default_avatar.svg';
if ($emp) {
    foreach ($info as $k => $unused) { $info[$k] = (string)$emp[$k]; }
    $rel = (string)$emp['picture_path'];
    if ($rel !== '' && strpos($rel, 'images/employees/') === 0 && is_file($projectRoot . '/' . $rel)) {
        $photoSrc = '../' . $rel;
    }
}
$loadedEmp = $emp ? $emp['employee_number'] : '';
$editing   = ($view['id'] !== '');

$c = function ($key) use ($computed) { return $computed ? money_box($computed[$key]) : ''; };
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payroll | Asheury Rose Hallyu Records</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../css/payroll.css">
</head>
<body>

    <p class="store_name">Asheury Rose Hallyu Records</p>
    <h1 class="form_title">Payroll</h1>
    <?php if ($editing): ?>
    <p class="edit_notice">Editing a saved payroll record. Change the boxes, recompute, then click UPDATE.</p>
    <?php endif; ?>

    <form id="pay_form" action="payroll.php" method="POST" novalidate
          data-loaded-emp="<?php echo h($loadedEmp); ?>" data-editing="<?php echo $editing ? '1' : '0'; ?>">
        <input type="hidden" name="csrf" value="<?php echo h($_SESSION['csrf']); ?>">
        <input type="hidden" name="id" id="record_id" value="<?php echo h($view['id']); ?>">

        <div class="row">
            <!-- ============ LEFT COLUMN ============ -->
            <div class="col-lg-6">
                <h2 class="section_heading">EMPLOYEE BASIC INFO:</h2>
                <div class="photo_box"><img id="photo_preview" src="<?php echo h($photoSrc); ?>" data-default="../images/default_avatar.svg" alt="Employee photo"></div>

                <div class="pay_row">
                    <label for="employee_number">Employee Number:</label>
                    <input type="text" class="form-control form-control-sm" id="employee_number" name="employee_number"
                           maxlength="20" value="<?php echo h($view['employee_number']); ?>" <?php echo $editing ? 'readonly' : ''; ?>>
                </div>
                <div class="pay_row">
                    <label>Search Employee:</label>
                    <div><button type="button" id="search_button" class="btn btn-danger btn-sm">SEARCH</button></div>
                </div>
                <div class="pay_row">
                    <label for="department">Department:</label>
                    <input type="text" class="form-control form-control-sm" id="department" value="<?php echo h($info['department']); ?>" readonly>
                </div>

                <h2 class="section_heading">BASIC INCOME:</h2>
                <div class="pay_row"><label for="basic_rate">Rate / Hour:</label>
                    <input type="number" class="form-control form-control-sm calc_input" id="basic_rate" name="basic_rate" min="0" step="0.01" value="<?php echo h($view['basic_rate']); ?>"></div>
                <div class="pay_row"><label for="basic_hours">No. of Hours / Cut Off:</label>
                    <input type="number" class="form-control form-control-sm calc_input" id="basic_hours" name="basic_hours" min="0" step="0.01" value="<?php echo h($view['basic_hours']); ?>"></div>
                <div class="pay_row"><label for="basic_income">Income / Cut Off:</label>
                    <input type="text" class="form-control form-control-sm" id="basic_income" value="<?php echo h($c('basic_income')); ?>" readonly></div>

                <h2 class="section_heading">HONORARIUM INCOME:</h2>
                <div class="pay_row"><label for="honor_rate">Rate / Hour:</label>
                    <input type="number" class="form-control form-control-sm calc_input" id="honor_rate" name="honor_rate" min="0" step="0.01" value="<?php echo h($view['honor_rate']); ?>"></div>
                <div class="pay_row"><label for="honor_hours">No. of Hours / Cut Off:</label>
                    <input type="number" class="form-control form-control-sm calc_input" id="honor_hours" name="honor_hours" min="0" step="0.01" value="<?php echo h($view['honor_hours']); ?>"></div>
                <div class="pay_row"><label for="honor_income">Income / Cut Off:</label>
                    <input type="text" class="form-control form-control-sm" id="honor_income" value="<?php echo h($c('honorarium_income')); ?>" readonly></div>

                <h2 class="section_heading">OTHER INCOME:</h2>
                <div class="pay_row"><label for="other_rate">Rate / Hour:</label>
                    <input type="number" class="form-control form-control-sm calc_input" id="other_rate" name="other_rate" min="0" step="0.01" value="<?php echo h($view['other_rate']); ?>"></div>
                <div class="pay_row"><label for="other_hours">No. of Hours / Cut Off:</label>
                    <input type="number" class="form-control form-control-sm calc_input" id="other_hours" name="other_hours" min="0" step="0.01" value="<?php echo h($view['other_hours']); ?>"></div>
                <div class="pay_row"><label for="other_income">Income / Cut Off:</label>
                    <input type="text" class="form-control form-control-sm" id="other_income" value="<?php echo h($c('other_income')); ?>" readonly></div>

                <h2 class="section_heading">SUMMARY INCOME:</h2>
                <div class="pay_row"><label for="gross_income">GROSS INCOME:</label>
                    <input type="text" class="form-control form-control-sm" id="gross_income" value="<?php echo h($c('gross_income')); ?>" readonly></div>
                <div class="pay_row"><label for="net_income">NET INCOME:</label>
                    <input type="text" class="form-control form-control-sm" id="net_income" value="<?php echo h($c('net_income')); ?>" readonly></div>
            </div>

            <!-- ============ RIGHT COLUMN ============ -->
            <div class="col-lg-6">
                <div class="pay_row"><label for="first_name">Firstname:</label>
                    <input type="text" class="form-control form-control-sm" id="first_name" value="<?php echo h($info['first_name']); ?>" readonly></div>
                <div class="pay_row"><label for="middle_name">Middle Name:</label>
                    <input type="text" class="form-control form-control-sm" id="middle_name" value="<?php echo h($info['middle_name']); ?>" readonly></div>
                <div class="pay_row"><label for="last_name">Surname:</label>
                    <input type="text" class="form-control form-control-sm" id="last_name" value="<?php echo h($info['last_name']); ?>" readonly></div>
                <div class="pay_row"><label for="civil_status">Civil Status:</label>
                    <input type="text" class="form-control form-control-sm" id="civil_status" value="<?php echo h($info['civil_status']); ?>" readonly></div>
                <div class="pay_row"><label for="qualified_dependents_status">Qualified Dependents Status:</label>
                    <input type="text" class="form-control form-control-sm" id="qualified_dependents_status" value="<?php echo h($info['qualified_dependents_status']); ?>" readonly></div>
                <div class="pay_row"><label for="paydate">Paydate:</label>
                    <input type="date" class="form-control form-control-sm" id="paydate" name="paydate" value="<?php echo h($view['paydate']); ?>"></div>
                <div class="pay_row"><label for="employee_status">Employee Status:</label>
                    <input type="text" class="form-control form-control-sm" id="employee_status" value="<?php echo h($info['employee_status']); ?>" readonly></div>
                <div class="pay_row"><label for="designation">Designation:</label>
                    <input type="text" class="form-control form-control-sm" id="designation" value="<?php echo h($info['designation']); ?>" readonly></div>

                <h2 class="section_heading">REGULAR DEDUCTIONS:</h2>
                <div class="pay_row"><label for="sss">SSS Contribution:</label>
                    <input type="text" class="form-control form-control-sm" id="sss" value="<?php echo h($c('sss')); ?>" readonly></div>
                <div class="pay_row"><label for="philhealth">PhilHealth Contribution:</label>
                    <input type="text" class="form-control form-control-sm" id="philhealth" value="<?php echo h($c('philhealth')); ?>" readonly></div>
                <div class="pay_row"><label for="pagibig">Pagibig Contribution:</label>
                    <input type="text" class="form-control form-control-sm" id="pagibig" value="<?php echo h($c('pagibig')); ?>" readonly></div>
                <div class="pay_row"><label for="income_tax">Income Tax Contribution:</label>
                    <input type="text" class="form-control form-control-sm" id="income_tax" value="<?php echo h($c('income_tax')); ?>" readonly></div>

                <h2 class="section_heading">OTHER DEDUCTIONS:</h2>
                <div class="pay_row"><label for="sss_loan">SSS Loan:</label>
                    <input type="number" class="form-control form-control-sm calc_input" id="sss_loan" name="sss_loan" min="0" step="0.01" value="<?php echo h($view['sss_loan']); ?>"></div>
                <div class="pay_row"><label for="pagibig_loan">Pagibig Loan:</label>
                    <input type="number" class="form-control form-control-sm calc_input" id="pagibig_loan" name="pagibig_loan" min="0" step="0.01" value="<?php echo h($view['pagibig_loan']); ?>"></div>
                <div class="pay_row"><label for="fs_deposit">Faculty Savings Deposit:</label>
                    <input type="number" class="form-control form-control-sm calc_input" id="fs_deposit" name="fs_deposit" min="0" step="0.01" value="<?php echo h($view['fs_deposit']); ?>"></div>
                <div class="pay_row"><label for="fs_loan">Faculty Savings Loan:</label>
                    <input type="number" class="form-control form-control-sm calc_input" id="fs_loan" name="fs_loan" min="0" step="0.01" value="<?php echo h($view['fs_loan']); ?>"></div>
                <div class="pay_row"><label for="salary_loan">Salary Loan:</label>
                    <input type="number" class="form-control form-control-sm calc_input" id="salary_loan" name="salary_loan" min="0" step="0.01" value="<?php echo h($view['salary_loan']); ?>"></div>
                <div class="pay_row"><label for="other_loans">Other Loans:</label>
                    <input type="number" class="form-control form-control-sm calc_input" id="other_loans" name="other_loans" min="0" step="0.01" value="<?php echo h($view['other_loans']); ?>"></div>

                <h2 class="section_heading">DEDUCTION SUMMARY:</h2>
                <div class="pay_row"><label for="total_deductions">Total Deductions:</label>
                    <input type="text" class="form-control form-control-sm" id="total_deductions" value="<?php echo h($c('total_deductions')); ?>" readonly></div>

                <div class="pay_buttons">
                    <button type="button" id="gross_button" class="btn btn-primary btn-sm">GROSS INCOME</button>
                    <button type="button" id="net_button" class="btn btn-primary btn-sm">NET INCOME</button>
                    <button type="submit" id="save_button" name="action" value="save" class="btn btn-info btn-sm">SAVE</button>
                    <button type="submit" id="update_button" name="action" value="update" class="btn btn-info btn-sm">UPDATE</button>
                    <button type="button" id="cancel_button" class="btn btn-warning btn-sm">CANCEL</button>
                </div>
            </div>
        </div>
    </form>

    <!-- Message passed from PHP to payroll.js -->
    <div id="page_message" data-message="<?php echo h($message); ?>" data-type="<?php echo h($messageType); ?>" hidden></div>

    <!-- Message box -->
    <div class="modal fade" id="messageModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header text-white" id="message_header">
                    <h5 class="modal-title" id="message_title"></h5>
                </div>
                <div class="modal-body">
                    <p id="message_text" class="mb-0"></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn" id="message_ok" data-dismiss="modal">OK</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../js/payroll.js"></script>
</body>
</html>
