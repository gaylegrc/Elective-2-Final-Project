<?php
require_once __DIR__ . '/../php/session_init.php';
require_once __DIR__ . '/../php/db_connect.php';

// Already logged in? Go straight to the Admin page.
if (!empty($_SESSION['user_id'])) {
    header('Location: admin.php');
    exit;
}

$message  = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $message = 'Please enter your username and password.';
    } else {
        $stmt = $conn->prepare(
            'SELECT id, employee_number, username, password, user_type, user_status
               FROM users WHERE username = ? LIMIT 1'
        );
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($user && password_verify($password, $user['password'])) {
            if (strcasecmp(trim($user['user_status']), 'Active') !== 0) {
                $message = 'This account is inactive. Please contact the administrator.';
            } else {
                // Correct login: new session id, remember who is logged in, open Admin page
                session_regenerate_id(true);
                $_SESSION['user_id']         = (int)$user['id'];
                $_SESSION['username']        = $user['username'];
                $_SESSION['user_type']       = $user['user_type'];
                $_SESSION['employee_number'] = $user['employee_number'];
                header('Location: admin.php');
                exit;
            }
        } else {
            // Same message whether the username or the password is wrong
            $message = 'Invalid username or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Asheury Rose Hallyu Records</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../css/login.css">
</head>
<body>

    <div class="login_card">
        <img src="../images/asheury-rose_logo.jpeg" alt="Asheury Rose Hallyu Records" class="login_logo">
        <h1 class="login_title">Asheury Rose Hallyu Records</h1>

        <form id="login_form" class="login_form" action="login.php" method="POST" novalidate>
            <input type="text" id="username" name="username" placeholder="username"
                   value="<?php echo htmlspecialchars($username); ?>" autocomplete="username">
            <input type="password" id="password" name="password" placeholder="password"
                   autocomplete="current-password">
            <button type="submit" class="btn_login">LOG IN</button>
        </form>

        <div class="login_footer">
            <a href="#" id="forgot_link">Forgot Password?</a>
        </div>
    </div>

    <!-- Message passed from PHP to login.js -->
    <div id="login_message" data-message="<?php echo htmlspecialchars($message); ?>" hidden></div>

    <!-- Message box (same style as the POS warning pop-up) -->
    <div class="modal fade" id="messageModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">&#9888; Warning</h5>
                </div>
                <div class="modal-body">
                    <p id="message_text" class="mb-0"></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-danger" data-dismiss="modal">OK</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../js/login.js"></script>
</body>
</html>
