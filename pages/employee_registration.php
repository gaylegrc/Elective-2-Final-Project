<?php
require_once __DIR__ . '/../php/auth_check.php';
require_once __DIR__ . '/../php/db_connect.php';

// ---------------------------------------------------------------------
// Settings
// ---------------------------------------------------------------------
const PHOTO_DIR_REL   = 'images/employees/';       // relative to the project root
const PHOTO_MAX_BYTES = 2 * 1024 * 1024;           // 2 MB
$projectRoot = realpath(__DIR__ . '/..');
$photoDirAbs = $projectRoot . '/images/employees';

function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

// Number of characters in a UTF-8 text (does not need the mbstring extension)
function text_length($s) { return (int)preg_match_all('/./us', (string)$s); }

function select_options(array $options, $selected, $placeholder = '') {
    $html = $placeholder !== '' ? '<option value="">' . h($placeholder) . '</option>' : '';
    foreach ($options as $value => $label) {
        $sel = ((string)$value === (string)$selected) ? ' selected' : '';
        $html .= '<option value="' . h($value) . '"' . $sel . '>' . h($label) . '</option>';
    }
    return $html;
}

// Drop-down choices (value => label)
function as_list(array $l) { return array_combine($l, $l); }
$choices = [
    'gender'                      => as_list(['Male', 'Female', 'Other']),
    'nationality'                 => as_list(['Filipino', 'American', 'Chinese', 'Japanese', 'Korean', 'Other']),
    'civil_status'                => ['S' => 'S - Single', 'M' => 'M - Married', 'LS' => 'LS - Legally Separated', 'W' => 'W - Widowed'],
    'qualified_dependents_status' => as_list(['S or ME', 'S1 or ME1', 'S2 or ME2', 'S3 or ME3', 'S4 or ME4']),
    'social_media'                => as_list(['Facebook', 'Instagram', 'X (Twitter)', 'TikTok', 'LinkedIn', 'Viber', 'Telegram', 'Other']),
    'country'                     => as_list(['Philippines', 'United States', 'Japan', 'South Korea', 'China', 'Singapore', 'Other']),
];

// Text/select fields that map 1:1 to columns of the employees table
$fields = [
    'first_name', 'middle_name', 'last_name', 'suffix', 'date_of_birth', 'gender', 'nationality',
    'civil_status', 'department', 'designation', 'qualified_dependents_status', 'employee_status',
    'paydate', 'employee_number', 'contact_no', 'email', 'social_media', 'social_media_account',
    'address_line1', 'address_line2', 'city_municipality', 'state_province', 'country', 'zip_code',
];

$labels = [
    'first_name' => 'first name', 'middle_name' => 'middle name', 'last_name' => 'last name',
    'suffix' => 'suffix', 'date_of_birth' => 'date of birth', 'gender' => 'gender',
    'nationality' => 'nationality', 'civil_status' => 'civil status', 'department' => 'department',
    'designation' => 'designation', 'qualified_dependents_status' => 'qualified dependents status',
    'employee_status' => 'employee status', 'paydate' => 'pay date', 'employee_number' => 'employee number',
    'contact_no' => 'contact number', 'email' => 'email', 'social_media' => 'social media',
    'social_media_account' => 'social media account ID/No.', 'address_line1' => 'address line 1',
    'address_line2' => 'address line 2', 'city_municipality' => 'city/municipality',
    'state_province' => 'state/province', 'country' => 'country', 'zip_code' => 'zip code',
];

// Maximum lengths (same as the database columns)
$maxLen = [
    'first_name' => 60, 'middle_name' => 60, 'last_name' => 60, 'suffix' => 10, 'department' => 80,
    'designation' => 80, 'employee_status' => 40, 'employee_number' => 20, 'contact_no' => 20,
    'email' => 120, 'social_media_account' => 120, 'address_line1' => 150, 'address_line2' => 150,
    'city_municipality' => 80, 'state_province' => 80, 'zip_code' => 10,
];

// Starting (blank) form
$form = array_fill_keys($fields, '');
$form['nationality'] = 'Filipino';
$form['country']     = 'Philippines';
$form['id']          = '';
$form['picture_path'] = '';

$message     = '';
$messageType = 'error';

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

// Message saved by a successful Save (shown after the redirect)
if (!empty($_SESSION['emp_flash'])) {
    $message     = $_SESSION['emp_flash'];
    $messageType = 'success';
    unset($_SESSION['emp_flash']);
}

// ---------------------------------------------------------------------
// Open an existing employee (Employee Report: click a row -> ?emp=NUMBER)
// ---------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && isset($_GET['emp']) && $_GET['emp'] !== '') {
    $stmt = $conn->prepare('SELECT * FROM employees WHERE employee_number = ? LIMIT 1');
    $stmt->bind_param('s', $_GET['emp']);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($row) {
        foreach ($fields as $f) {
            $form[$f] = (string)($row[$f] ?? '');
        }
        $form['id']           = (string)$row['id'];
        $form['picture_path'] = (string)($row['picture_path'] ?? '');
    } else {
        $message = 'Employee not found.';
    }
}

// ---------------------------------------------------------------------
// Save button
// ---------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $error = '';

    // A photo bigger than the server's post limit arrives as an empty POST
    if (empty($_POST) && !empty($_SERVER['CONTENT_LENGTH'])) {
        $error = 'The photo must be 2 MB or smaller.';
    } elseif (!hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
        $error = 'Your session has expired. Please try again.';
    }

    foreach ($fields as $f) {
        $form[$f] = trim((string)($_POST[$f] ?? ''));
    }
    if ($form['nationality'] === '') { $form['nationality'] = 'Filipino'; }
    if ($form['country'] === '')     { $form['country']     = 'Philippines'; }

    // Editing an existing record? (the id comes from the form, the old photo from the database)
    $editId  = ctype_digit((string)($_POST['id'] ?? '')) ? (int)$_POST['id'] : 0;
    $oldPath = '';
    if ($editId > 0) {
        $stmt = $conn->prepare('SELECT picture_path FROM employees WHERE id = ?');
        $stmt->bind_param('i', $editId);
        $stmt->execute();
        $existing = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($existing) {
            $oldPath = (string)($existing['picture_path'] ?? '');
            $form['id'] = (string)$editId;
        } else {
            $editId = 0;                      // record no longer exists: save as a new employee
        }
    }
    $form['picture_path'] = $oldPath;

    // ---- Validation (one message at a time, in the same order as the page) ----
    $nameRe = "/^[\\p{L} .'-]+$/u";
    $checks = [
        ['first_name',      true],
        ['middle_name',     false],
        ['last_name',       true],
        ['suffix',          false],
        ['date_of_birth',   false],
        ['civil_status',    true],
        ['department',      true],
        ['designation',     true],
        ['employee_status', true],
        ['employee_number', true],
        ['contact_no',      false],
        ['email',           false],
        ['zip_code',        false],
    ];
    $selectFields = ['civil_status'];

    if ($error === '') {
        foreach ($checks as $c) {
            list($f, $required) = $c;
            $v = $form[$f];
            if ($v === '') {
                if ($required) {
                    $error = (in_array($f, $selectFields, true) ? 'Please select the ' : 'Please enter the ') . $labels[$f] . '.';
                    break;
                }
                continue;
            }
            if (isset($maxLen[$f]) && text_length($v) > $maxLen[$f]) {
                $error = 'The ' . $labels[$f] . ' is too long (maximum ' . $maxLen[$f] . ' characters).';
            } elseif (in_array($f, ['first_name', 'middle_name', 'last_name'], true) && !preg_match($nameRe, $v)) {
                $error = 'The ' . $labels[$f] . " may only contain letters, spaces, periods, apostrophes and hyphens.";
            } elseif ($f === 'suffix' && !preg_match('/^[A-Za-z0-9.]+$/', $v)) {
                $error = 'The suffix is not valid (example: Jr., Sr., III).';
            } elseif ($f === 'date_of_birth') {
                $d = DateTime::createFromFormat('Y-m-d', $v);
                if (!$d || $d->format('Y-m-d') !== $v) {
                    $error = 'Please enter a valid date of birth.';
                } elseif ($v > date('Y-m-d')) {
                    $error = 'The date of birth cannot be in the future.';
                }
            } elseif ($f === 'civil_status' && !array_key_exists($v, $choices['civil_status'])) {
                $error = 'Please select a valid civil status.';
            } elseif ($f === 'employee_number' && !preg_match('/^[A-Za-z0-9-]+$/', $v)) {
                $error = 'The employee number may only contain letters, numbers and hyphens.';
            } elseif ($f === 'contact_no' && !preg_match('/^[0-9+()\\- ]{7,20}$/', $v)) {
                $error = 'Please enter a valid contact number.';
            } elseif ($f === 'email' && !filter_var($v, FILTER_VALIDATE_EMAIL)) {
                $error = 'Please enter a valid email address.';
            } elseif ($f === 'zip_code' && !preg_match('/^[A-Za-z0-9 -]{3,10}$/', $v)) {
                $error = 'Please enter a valid zip code.';
            }
            if ($error !== '') { break; }
        }
    }

    // Remaining checks that only apply when a value was entered
    if ($error === '') {
        foreach (['gender', 'nationality', 'qualified_dependents_status', 'social_media', 'country'] as $f) {
            if ($form[$f] !== '' && !array_key_exists($form[$f], $choices[$f])) {
                $error = 'Please select a valid ' . $labels[$f] . '.';
                break;
            }
        }
    }
    if ($error === '') {
        if ($form['paydate'] !== '') {
            $d = DateTime::createFromFormat('Y-m-d', $form['paydate']);
            if (!$d || $d->format('Y-m-d') !== $form['paydate']) { $error = 'Please enter a valid pay date.'; }
        }
        foreach (['address_line1', 'address_line2', 'city_municipality', 'state_province', 'social_media_account'] as $f) {
            if ($error === '' && text_length($form[$f]) > $maxLen[$f]) {
                $error = 'The ' . $labels[$f] . ' is too long (maximum ' . $maxLen[$f] . ' characters).';
            }
        }
    }

    // ---- Photo check ----
    $newPhotoTmp = null;
    $newPhotoExt = '';
    if ($error === '' && isset($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE) {
        $up = $_FILES['photo'];
        if ($up['error'] === UPLOAD_ERR_INI_SIZE || $up['error'] === UPLOAD_ERR_FORM_SIZE) {
            $error = 'The photo must be 2 MB or smaller.';
        } elseif ($up['error'] !== UPLOAD_ERR_OK) {
            $error = 'The photo could not be uploaded. Please try again.';
        } elseif ($up['size'] > PHOTO_MAX_BYTES) {
            $error = 'The photo must be 2 MB or smaller.';
        } else {
            // Decide the type from the file's real content, not its name
            $info    = @getimagesize($up['tmp_name']);
            $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
            if (!$info || !isset($allowed[$info['mime']])) {
                $error = 'Please choose a JPG, PNG, GIF or WEBP image.';
            } else {
                $newPhotoTmp = $up['tmp_name'];
                $newPhotoExt = $allowed[$info['mime']];
            }
        }
    }

    // ---- Save to the database ----
    if ($error === '') {
        $newPath = null;
        if ($newPhotoTmp !== null) {
            if (!is_dir($photoDirAbs)) { @mkdir($photoDirAbs, 0755, true); }
            $safeNo   = preg_replace('/[^A-Za-z0-9-]/', '', $form['employee_number']);
            $fileName = 'emp_' . $safeNo . '_' . bin2hex(random_bytes(4)) . '.' . $newPhotoExt;
            if (move_uploaded_file($newPhotoTmp, $photoDirAbs . '/' . $fileName)) {
                $newPath = PHOTO_DIR_REL . $fileName;
            } else {
                $error = 'The photo could not be saved. Please try again.';
            }
        }
    }

    if ($error === '') {
        $data = [];
        foreach ($fields as $f) {
            $data[$f] = ($form[$f] === '') ? null : $form[$f];       // empty optional fields -> NULL
        }
        if ($newPath !== null) { $data['picture_path'] = $newPath; }

        try {
            if ($editId > 0) {
                $set = implode(', ', array_map(function ($c) { return "$c = ?"; }, array_keys($data)));
                $stmt = $conn->prepare("UPDATE employees SET $set WHERE id = ?");
                $values = array_values($data);
                $values[] = $editId;
                $stmt->bind_param(str_repeat('s', count($data)) . 'i', ...$values);
            } else {
                $cols = implode(', ', array_keys($data));
                $marks = implode(', ', array_fill(0, count($data), '?'));
                $stmt = $conn->prepare("INSERT INTO employees ($cols) VALUES ($marks)");
                $values = array_values($data);
                $stmt->bind_param(str_repeat('s', count($data)), ...$values);
            }
            $stmt->execute();
            $stmt->close();

            // Replaced photo: delete the old file (only files inside images/employees/)
            if ($newPath !== null && $oldPath !== '' && strpos($oldPath, PHOTO_DIR_REL) === 0) {
                $oldFile = $photoDirAbs . '/' . basename($oldPath);
                if (is_file($oldFile)) { @unlink($oldFile); }
            }

            $_SESSION['emp_flash'] = 'Saved successfully';
            header('Location: employee_registration.php');
            exit;
        } catch (mysqli_sql_exception $e) {
            if ($newPath !== null) { @unlink($photoDirAbs . '/' . basename($newPath)); }
            if ((int)$e->getCode() === 1062) {
                $error = 'Employee number already exists.';
            } else {
                error_log('Employee save failed: ' . $e->getMessage());
                $error = 'The employee could not be saved. Please try again.';
            }
        }
    }

    $message     = $error;
    $messageType = 'error';
}

$photoSrc = '../images/default_avatar.svg';
if ($form['picture_path'] !== '' && is_file($projectRoot . '/' . $form['picture_path'])) {
    $photoSrc = '../' . $form['picture_path'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Registration | Asheury Rose Hallyu Records</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../css/employee_registration.css">
</head>
<body>

    <p class="store_name">Asheury Rose Hallyu Records</p>
    <h1 class="form_title">Employee Personal Information</h1>

    <form id="emp_form" action="employee_registration.php" method="POST" enctype="multipart/form-data" novalidate>
        <input type="hidden" name="csrf" value="<?php echo h($_SESSION['csrf']); ?>">
        <input type="hidden" name="id" id="emp_id" value="<?php echo h($form['id']); ?>">

        <!-- Photo and personal details -->
        <div class="form_section">
            <div class="row">
                <div class="col-md-2 photo_col text-center">
                    <div class="photo_box">
                        <img id="photo_preview" src="<?php echo h($photoSrc); ?>"
                             data-default="../images/default_avatar.svg" alt="Employee photo">
                    </div>
                    <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/gif,image/webp">
                </div>
                <div class="col-md-10">
                    <div class="form-row">
                        <div class="form-group col-md-3">
                            <label for="first_name">First Name</label>
                            <input type="text" class="form-control" id="first_name" name="first_name" maxlength="60" value="<?php echo h($form['first_name']); ?>">
                        </div>
                        <div class="form-group col-md-3">
                            <label for="middle_name">Middle Name</label>
                            <input type="text" class="form-control" id="middle_name" name="middle_name" maxlength="60" value="<?php echo h($form['middle_name']); ?>">
                        </div>
                        <div class="form-group col-md-4">
                            <label for="last_name">Last Name</label>
                            <input type="text" class="form-control" id="last_name" name="last_name" maxlength="60" value="<?php echo h($form['last_name']); ?>">
                        </div>
                        <div class="form-group col-md-2">
                            <label for="suffix">Suffix</label>
                            <input type="text" class="form-control" id="suffix" name="suffix" maxlength="10" value="<?php echo h($form['suffix']); ?>">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-3">
                            <label for="date_of_birth">Date of Birth</label>
                            <input type="date" class="form-control" id="date_of_birth" name="date_of_birth"
                                   max="<?php echo date('Y-m-d'); ?>" value="<?php echo h($form['date_of_birth']); ?>">
                        </div>
                        <div class="form-group col-md-3">
                            <label for="gender">Gender</label>
                            <select class="form-control" id="gender" name="gender" data-default="">
                                <?php echo select_options($choices['gender'], $form['gender'], '-- select one --'); ?>
                            </select>
                        </div>
                        <div class="form-group col-md-3">
                            <label for="nationality">Nationality</label>
                            <select class="form-control" id="nationality" name="nationality" data-default="Filipino">
                                <?php echo select_options($choices['nationality'], $form['nationality']); ?>
                            </select>
                        </div>
                        <div class="form-group col-md-3">
                            <label for="civil_status">Civil Status</label>
                            <select class="form-control" id="civil_status" name="civil_status" data-default="">
                                <?php echo select_options($choices['civil_status'], $form['civil_status'], '-- select one --'); ?>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Work details -->
        <div class="form_section">
            <div class="form-row">
                <div class="form-group col-md-5">
                    <label for="department">Department</label>
                    <input type="text" class="form-control" id="department" name="department" maxlength="80" value="<?php echo h($form['department']); ?>">
                </div>
                <div class="form-group col-md-4">
                    <label for="designation">Designation</label>
                    <input type="text" class="form-control" id="designation" name="designation" maxlength="80" value="<?php echo h($form['designation']); ?>">
                </div>
                <div class="form-group col-md-3">
                    <label for="qualified_dependents_status">Qualified Dep. Status</label>
                    <select class="form-control" id="qualified_dependents_status" name="qualified_dependents_status" data-default="">
                        <?php echo select_options($choices['qualified_dependents_status'], $form['qualified_dependents_status'], '-- select one --'); ?>
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group col-md-6">
                    <label for="employee_status">Employee Status</label>
                    <input type="text" class="form-control" id="employee_status" name="employee_status" maxlength="40"
                           list="employee_status_list" value="<?php echo h($form['employee_status']); ?>">
                    <datalist id="employee_status_list">
                        <option value="Permanent"><option value="Probationary"><option value="Contractual"><option value="Part Time">
                    </datalist>
                </div>
                <div class="form-group col-md-3">
                    <label for="paydate">Paydate</label>
                    <input type="date" class="form-control" id="paydate" name="paydate" value="<?php echo h($form['paydate']); ?>">
                </div>
                <div class="form-group col-md-3">
                    <label for="employee_number">Employee Number</label>
                    <input type="text" class="form-control" id="employee_number" name="employee_number" maxlength="20" value="<?php echo h($form['employee_number']); ?>">
                </div>
            </div>
        </div>

        <!-- Contact info -->
        <h2 class="section_heading">Contact Info</h2>
        <div class="form_section">
            <div class="form-row">
                <div class="form-group col-md-6">
                    <label for="contact_no">Contact No.</label>
                    <input type="text" class="form-control" id="contact_no" name="contact_no" maxlength="20" value="<?php echo h($form['contact_no']); ?>">
                </div>
                <div class="form-group col-md-6">
                    <label for="email">Email</label>
                    <input type="email" class="form-control" id="email" name="email" maxlength="120" value="<?php echo h($form['email']); ?>">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group col-md-6">
                    <label for="social_media">Other (Social Media)</label>
                    <select class="form-control" id="social_media" name="social_media" data-default="">
                        <?php echo select_options($choices['social_media'], $form['social_media'], '-- select one --'); ?>
                    </select>
                </div>
                <div class="form-group col-md-6">
                    <label for="social_media_account">Social Media Account ID/No.</label>
                    <input type="text" class="form-control" id="social_media_account" name="social_media_account" maxlength="120" value="<?php echo h($form['social_media_account']); ?>">
                </div>
            </div>
        </div>

        <!-- Address -->
        <h2 class="section_heading">Address</h2>
        <div class="form_section">
            <div class="form-group">
                <label for="address_line1">Address Line 1</label>
                <input type="text" class="form-control" id="address_line1" name="address_line1" maxlength="150" value="<?php echo h($form['address_line1']); ?>">
            </div>
            <div class="form-group">
                <label for="address_line2">Address Line 2</label>
                <input type="text" class="form-control" id="address_line2" name="address_line2" maxlength="150" value="<?php echo h($form['address_line2']); ?>">
            </div>
            <div class="form-row">
                <div class="form-group col-md-6">
                    <label for="city_municipality">City/Municipality</label>
                    <input type="text" class="form-control" id="city_municipality" name="city_municipality" maxlength="80" value="<?php echo h($form['city_municipality']); ?>">
                </div>
                <div class="form-group col-md-6">
                    <label for="state_province">State/Province</label>
                    <input type="text" class="form-control" id="state_province" name="state_province" maxlength="80" value="<?php echo h($form['state_province']); ?>">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group col-md-6">
                    <label for="country">Country</label>
                    <select class="form-control" id="country" name="country" data-default="Philippines">
                        <?php echo select_options($choices['country'], $form['country']); ?>
                    </select>
                </div>
                <div class="form-group col-md-3">
                    <label for="zip_code">Zip Code</label>
                    <input type="text" class="form-control" id="zip_code" name="zip_code" maxlength="10" value="<?php echo h($form['zip_code']); ?>">
                </div>
            </div>
            <div class="form-group">
                <label for="picture_path">Picture Path</label>
                <input type="text" class="form-control" id="picture_path" value="<?php echo h($form['picture_path']); ?>" readonly>
            </div>
        </div>

        <div class="form_buttons">
            <button type="submit" id="save_button" class="btn btn-primary">Save</button>
            <button type="button" id="cancel_button" class="btn btn-outline-secondary">Cancel</button>
        </div>
    </form>

    <!-- Message passed from PHP to employee_registration.js -->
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
    <script src="../js/employee_registration.js"></script>
</body>
</html>
