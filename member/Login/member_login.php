<?php
session_start();

require_once '../config_pdo.php';

$error = "";


function member_login($pdo, $username, $password) {
    // Fetch the account record for the given username
    $stmt = $pdo->prepare("SELECT account_id, password FROM member_accounts WHERE username = ?");
    $stmt->execute([$username]);
    $row = $stmt->fetch();

    if ($row) {
        // Verify the password
        if (password_verify($password, $row['password'])) {
            // Retrieve member_id from member_data using account_id
            $account_id = (int) $row['account_id'];
            $stmt2 = $pdo->prepare("SELECT member_id, fullname FROM member_data WHERE account_id = ? LIMIT 1");
            $stmt2->execute([$account_id]);
            $member = $stmt2->fetch();

            // Set session values
            $_SESSION['member_logged_in'] = true;
            $_SESSION['member_username'] = $username;
            if ($member) {
                $_SESSION['member_id'] = (int) $member['member_id'];
                $_SESSION['member_fullname'] = $member['fullname'];
            }

            header("Location: ../dashboard.php");
            exit();
        }
    }
    return "Invalid username or password!";
}

if (isset($_POST['login'])) {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    if ($username == '' || $password == '') {
        $error = 'Username and password are required.';
    } else {
        $error = member_login($pdo, $username, $password);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Member Login - Fitness+</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
        background: url(login_bg.jpg);
        background-repeat: no-repeat;
        background-position: center;
        background-attachement: fixed;
        background-size: cover;
        background-color: #000;
        min-height: 100vh;
    }
    .login-container {
        background: #000;
        border-radius: 16px;
        box-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.2);
        padding: 2.5rem 2rem 2rem 2rem;
        margin-top: 80px;
        color: #fff;
    }
    .login-title {
        font-weight: 700;
        color: #fff;
    }
    .btn-primary {
        background:rgb(17, 183, 20);
        border: none;
    }
    .btn-primary:hover {
        background:rgb(3, 122, 25);
    }
    .form-label {
        color: #fff;
    }
    .form-control {
        color: #fff !important;
        background-color: #222 !important;
        border-color: #444;
    }
    .form-control::placeholder {
        color: #bbb !important;
        opacity: 1;
    }
    </style>
</head>
<body>
<div class="container d-flex justify-content-center align-items-center" style="min-height:100vh;">
    <div class="login-container col-12 col-md-6 col-lg-4">
        <h2 class="mb-4 text-center login-title">Member Login</h2>
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        <form method="post">
            <div class="mb-3">
                <label class="form-label">Username</label>
                <input type="text" name="username" class="form-control" required autofocus>
            </div>
            <div class="mb-3">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <button type="submit" name="login" class="btn btn-primary w-100">Login</button>
        </form>
        <a href="../../admin/Login/admin_login.php" class="btn btn-dark w-100 mt-2">Admin Login</a>
        <!-- <a href="member_register.php" class="btn btn-success w-100 mt-2">Sign Up</a> -->
    </div>
</div>
</body>
</html>
