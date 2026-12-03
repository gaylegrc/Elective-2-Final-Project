<?php
require_once __DIR__ . '/../php/auth_check.php';
require_once __DIR__ . '/../php/db_connect.php';

function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function select_options(array $options, $selected, $placeholder = '') {
    $html = $placeholder !== '' ? '<option value="">' . h($placeholder) . '</option>' : '';
    foreach ($options as $o) {
        $html .= '<option value="' . h($o) . '"' . ($o === $selected ? ' selected' : '') . '>' . h($o) . '</option>';
    }
    return $html;
}

$projectRoot = realpath(__DIR__ . '/..');
$userTypes   = ['Admin', 'HR' ,'Accountant', 'IT', 'Cashier'];
$userStatuses = ['Active', 'Inactive'];

function find_employee($conn, $number) {
    $stmt = $conn->prepare(
        'SELECT employee_number, first_name, middle_name, last_name, suffix, department,
                designation, picture_path
           FROM employees WHERE employee_number = ? LIMIT 1'
    );
    $stmt->bind_param('s', $number);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row ?: null;
}

// What the form shows
$view = ['id' => '', 'employee_number' => '', 'username' => '', 'user_type' => '', 'user_status' => 'Active'];
$emp         = null;
$message     = '';
$messageType = 'error';

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}
if (!empty($_SESSION['acct_flash'])) {
    $message     = $_SESSION['acct_flash'];
    $messageType = 'success';
    unset($_SESSION['acct_flash']);
}

// ---------------------------------------------------------------------
// Open an existing account (User Account Report: click a row -> ?id=)
// ---------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && isset($_GET['id']) && $_GET['id'] !== '') {
    $id = ctype_digit((string)$_GET['id']) ? (int)$_GET['id'] : 0;
    $stmt = $conn->prepare('SELECT id, employee_number, username, user_type, user_status FROM users WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $acct = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($acct) {
        $view['id']              = (string)$acct['id'];
        $view['employee_number'] = $acct['employee_number'];
        $view['username']        = $acct['username'];
        $view['user_type']       = $acct['user_type'];
        $view['user_status']     = $acct['user_status'];
        $emp = find_employee($conn, $acct['employee_number']);
    } else {
        $message = 'User account not found.';
    }
}

// ---------------------------------------------------------------------
// Save and Delete buttons
// ---------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $error  = '';
    $action = (string)($_POST['action'] ?? '');

    $view['employee_number'] = trim((string)($_POST['employee_number'] ?? ''));
    $view['username']        = trim((string)($_POST['username'] ?? ''));
    $view['user_type']       = trim((string)($_POST['user_type'] ?? ''));
    $view['user_status']     = trim((string)($_POST['user_status'] ?? ''));
    $password = (string)($_POST['password'] ?? '');      // never shown again
    $confirm  = (string)($_POST['confirm_password'] ?? '');
    $postedId = ctype_digit((string)($_POST['id'] ?? '')) ? (int)$_POST['id'] : 0;
    $view['id'] = $postedId > 0 ? (string)$postedId : '';
    $myId = (int)$_SESSION['user_id'];

    if (!hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
        $error = 'Your session has expired. Please try again.';
    } elseif ($action !== 'save' && $action !== 'delete') {
        $error = 'Invalid request.';
    }

    // The saved account being edited or deleted
    $acct = null;
    if ($error === '' && ($action === 'delete' || $postedId > 0)) {
        if ($postedId <= 0) {
            $error = 'Open a saved account from the User Account Report first, then click DELETE.';
        } else {
            $stmt = $conn->prepare('SELECT id, employee_number, username FROM users WHERE id = ?');
            $stmt->bind_param('i', $postedId);
            $stmt->execute();
            $acct = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if (!$acct) {
                $error = 'User account not found.';
            } else {
                $view['employee_number'] = $acct['employee_number'];   // the employee of an account cannot change
            }
        }
    }

    // ---------------- DELETE ----------------
    if ($error === '' && $action === 'delete') {
        if ((int)$acct['id'] === $myId) {
            $error = 'You cannot delete the account you are logged in with.';
        } else {
            try {
                $stmt = $conn->prepare('DELETE FROM users WHERE id = ?');
                $stmt->bind_param('i', $acct['id']);
                $stmt->execute();
                $stmt->close();
                $_SESSION['acct_flash'] = 'Deleted successfully';
                header('Location: user_account.php');
                exit;
            } catch (mysqli_sql_exception $e) {
                error_log('Account delete failed: ' . $e->getMessage());
                $error = 'The account could not be deleted. Please try again.';
            }
        }
    }

    // ---------------- SAVE ----------------
    if ($action === 'save') {
        // Employee
        if ($error === '') {
            if ($view['employee_number'] === '') {
                $error = 'Please enter the employee number and click SEARCH to load the employee.';
            } elseif (!preg_match('/^[A-Za-z0-9-]{1,20}$/', $view['employee_number']) || !($emp = find_employee($conn, $view['employee_number']))) {
                $emp = null;
                $error = 'Employee not found.';
            }
        } elseif ($view['employee_number'] !== '') {
            $emp = find_employee($conn, $view['employee_number']);
        }

        // Username, password, type and status (one message at a time, in page order)
        if ($error === '') {
            $isNew = ($postedId <= 0);
            if ($view['username'] === '') {
                $error = 'Please enter the username.';
            } elseif (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $view['username'])) {
                $error = 'The username must be 3 to 50 characters: letters, numbers, dots, underscores or hyphens.';
            } elseif ($isNew && $password === '') {
                $error = 'Please enter the password.';
            } elseif ($password !== '' && (strlen($password) < 8 || strlen($password) > 72)) {
                $error = 'The password must be 8 to 72 characters.';
            } elseif (($isNew || $password !== '' || $confirm !== '') && $confirm === '') {
                $error = 'Please confirm the password.';
            } elseif (($isNew || $password !== '' || $confirm !== '') && $password !== $confirm) {
                $error = 'The passwords do not match.';
            } elseif ($view['user_type'] === '') {
                $error = 'Please select the user type.';
            } elseif (!in_array($view['user_type'], $userTypes, true)) {
                $error = 'Please select a valid user type.';
            } elseif ($view['user_status'] === '') {
                $error = 'Please select the user status.';
            } elseif (!in_array($view['user_status'], $userStatuses, true)) {
                $error = 'Please select a valid user status.';
            } elseif (!$isNew && (int)$acct['id'] === $myId && $view['user_status'] !== 'Active') {
                $error = 'You cannot set the account you are logged in with to Inactive.';
            }
        }

        // Duplicates
        if ($error === '') {
            $selfId = ($postedId > 0) ? $postedId : 0;
            $stmt = $conn->prepare('SELECT id FROM users WHERE username = ? AND id <> ? LIMIT 1');
            $stmt->bind_param('si', $view['username'], $selfId);
            $stmt->execute();
            $dupUser = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if ($dupUser) {
                $error = 'Username already exists.';
            } elseif ($postedId <= 0) {
                $stmt = $conn->prepare('SELECT id FROM users WHERE employee_number = ? LIMIT 1');
                $stmt->bind_param('s', $view['employee_number']);
                $stmt->execute();
                $dupEmp = $stmt->get_result()->fetch_assoc();
                $stmt->close();
                if ($dupEmp) { $error = 'This employee already has a user account.'; }
            }
        }

        // Write to the users table
        if ($error === '') {
            try {
                if ($postedId > 0) {
                    if ($password !== '') {
                        $hash = password_hash($password, PASSWORD_DEFAULT);
                        $stmt = $conn->prepare('UPDATE users SET username = ?, password = ?, user_type = ?, user_status = ? WHERE id = ?');
                        $stmt->bind_param('ssssi', $view['username'], $hash, $view['user_type'], $view['user_status'], $postedId);
                    } else {
                        $stmt = $conn->prepare('UPDATE users SET username = ?, user_type = ?, user_status = ? WHERE id = ?');
                        $stmt->bind_param('sssi', $view['username'], $view['user_type'], $view['user_status'], $postedId);
                    }
                    $stmt->execute();
                    $stmt->close();
                    if ($postedId === $myId) {                       // keep the logged-in session in step
                        $_SESSION['username']  = $view['username'];
                        $_SESSION['user_type'] = $view['user_type'];
                    }
                    $_SESSION['acct_flash'] = 'Updated successfully';
                    header('Location: user_account.php?id=' . $postedId);
                } else {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $conn->prepare('INSERT INTO users (employee_number, username, password, user_type, user_status) VALUES (?, ?, ?, ?, ?)');
                    $stmt->bind_param('sssss', $view['employee_number'], $view['username'], $hash, $view['user_type'], $view['user_status']);
                    $stmt->execute();
                    $stmt->close();
                    $_SESSION['acct_flash'] = 'Saved successfully';
                    header('Location: user_account.php');
                }
                exit;
            } catch (mysqli_sql_exception $e) {
                if ((int)$e->getCode() === 1062) {
                    $error = 'Username already exists.';
                } else {
                    error_log('Account save failed: ' . $e->getMessage());
                    $error = 'The account could not be saved. Please try again.';
                }
            }
        }
    }

    $message     = $error;
    $messageType = 'error';
}

// Employee information shown (grey boxes and photo)
$info = ['first_name' => '', 'middle_name' => '', 'last_name' => '', 'suffix' => '', 'department' => '', 'designation' => ''];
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Account | Asheury Rose Hallyu Records</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../css/user_account.css">
</head>
<body>

    <div class="account_card">
        <h1 class="account_title">User Account Information</h1>
        <?php if ($editing): ?>
        <p class="edit_notice">Editing a saved account. Leave both password boxes empty to keep the current password.</p>
        <?php endif; ?>

        <form id="acct_form" action="user_account.php" method="POST" novalidate
              data-loaded-emp="<?php echo h($loadedEmp); ?>" data-editing="<?php echo $editing ? '1' : '0'; ?>">
            <input type="hidden" name="csrf" value="<?php echo h($_SESSION['csrf']); ?>">
            <input type="hidden" name="id" id="record_id" value="<?php echo h($view['id']); ?>">

            <div class="form_panel">
                <div class="row">
                    <div class="col-md-2 text-center">
                        <div class="photo_box"><img id="photo_preview" src="<?php echo h($photoSrc); ?>" data-default="../images/default_avatar.svg" alt="Employee photo"></div>
                    </div>
                    <div class="col-md-10">
                        <div class="form-row">
                            <div class="form-group col-md-3">
                                <label for="first_name">First Name</label>
                                <input type="text" class="form-control" id="first_name" value="<?php echo h($info['first_name']); ?>" readonly>
                            </div>
                            <div class="form-group col-md-3">
                                <label for="middle_name">Middle Name</label>
                                <input type="text" class="form-control" id="middle_name" value="<?php echo h($info['middle_name']); ?>" readonly>
                            </div>
                            <div class="form-group col-md-3">
                                <label for="last_name">Last Name</label>
                                <input type="text" class="form-control" id="last_name" value="<?php echo h($info['last_name']); ?>" readonly>
                            </div>
                            <div class="form-group col-md-3">
                                <label for="suffix">Suffix</label>
                                <input type="text" class="form-control" id="suffix" value="<?php echo h($info['suffix']); ?>" readonly>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label for="department">Department</label>
                                <input type="text" class="form-control" id="department" value="<?php echo h($info['department']); ?>" readonly>
                            </div>
                            <div class="form-group col-md-6">
                                <label for="designation">Designation</label>
                                <input type="text" class="form-control" id="designation" value="<?php echo h($info['designation']); ?>" readonly>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label for="username">Username</label>
                        <input type="text" class="form-control" id="username" name="username" maxlength="50"
                               autocomplete="off" value="<?php echo h($view['username']); ?>">
                    </div>
                    <div class="form-group col-md-4">
                        <label for="password">Password</label>
                        <input type="password" class="form-control" id="password" name="password" maxlength="72" autocomplete="new-password">
                    </div>
                    <div class="form-group col-md-4">
                        <label for="confirm_password">Confirm Password</label>
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" maxlength="72" autocomplete="new-password">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label for="user_type">User Type</label>
                        <select class="form-control" id="user_type" name="user_type" data-default="">
                            <?php echo select_options($userTypes, $view['user_type'], '-- select one --'); ?>
                        </select>
                    </div>
                    <div class="form-group col-md-4">
                        <label for="user_status">User Status</label>
                        <select class="form-control" id="user_status" name="user_status" data-default="Active">
                            <?php echo select_options($userStatuses, $view['user_status']); ?>
                        </select>
                    </div>
                    <div class="form-group col-md-4">
                        <label for="employee_number">Employee Number</label>
                        <div class="input-group">
                            <input type="text" class="form-control" id="employee_number" name="employee_number" maxlength="20"
                                   value="<?php echo h($view['employee_number']); ?>" <?php echo $editing ? 'readonly' : ''; ?>>
                            <div class="input-group-append">
                                <button type="button" id="search_button" class="btn btn-danger">SEARCH</button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="account_buttons">
                    <button type="submit" id="save_button" name="action" value="save" class="btn btn-primary">Save</button>
                    <button type="submit" id="delete_button" name="action" value="delete" class="btn btn-warning">Delete</button>
                    <button type="button" id="cancel_button" class="btn btn-outline-secondary">Cancel</button>
                </div>
            </div>
        </form>
    </div>

    <!-- Message passed from PHP to user_account.js -->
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
    <script src="../js/user_account.js"></script>
</body>
</html>
