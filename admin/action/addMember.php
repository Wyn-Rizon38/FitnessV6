<?php
session_start();
include '../../db/connection.php';
// Ensure compatibility with different connection variable names
if (!isset($connection) && isset($conn)) {
    $connection = $conn;
}

// Restrict access to logged-in admins
if (!isset($_SESSION['admin_logged_in']) || !isset($_SESSION['admin_username'])) {
    header("Location: ../Login/admin_login.php");
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = trim($_POST['fullname']);
    $contact = trim($_POST['contact']);
    $dor = trim($_POST['dor']); // registration / date of registration
    $plan = intval($_POST['plan']);
    $gender = trim($_POST['gender']);
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Basic validation
    if ($password !== $confirm_password) {
        $error = "Passwords do not match!";
    } elseif (empty($fullname) || empty($username) || empty($dor) || $plan <= 0) {
        $error = "Please fill required fields (fullname, username, registration date, plan).";
    } else {
        // Check duplicate username in member_accounts
        $check = $connection->prepare("SELECT account_id FROM member_accounts WHERE username = ?");
        if (!$check) {
            $error = "Database error: " . $connection->error;
        } else {
            $check->bind_param("s", $username);
            $check->execute();
            $check->store_result();
            if ($check->num_rows > 0) {
                $error = "Username already exists. Please choose another.";
                $check->close();
            } else {
                $check->close();

                // Hash password
                $password_hashed = password_hash($password, PASSWORD_DEFAULT);

                // Compute expiration_date based on dor + plan months
                $expiration_date = null;
                try {
                    $expDateObj = new DateTime($dor);
                    if ($plan > 0) {
                        $expDateObj->modify("+{$plan} months");
                        $expiration_date = $expDateObj->format('Y-m-d');
                    }
                } catch (Exception $e) {
                    $expiration_date = null;
                }

                // Use transaction: insert into member_accounts then member_data
                $connection->begin_transaction();
                $ok = true;

                // Insert account
                $insAcc = $connection->prepare("INSERT INTO member_accounts (username, password) VALUES (?, ?)");
                if (!$insAcc) {
                    $ok = false;
                    $error = "DB error (account): " . $connection->error;
                } else {
                    $insAcc->bind_param("ss", $username, $password_hashed);
                    if (!$insAcc->execute()) {
                        $ok = false;
                        $error = "Failed to create account: " . $insAcc->error;
                    }
                    $insAcc->close();
                }

                if ($ok) {
                    $account_id = $connection->insert_id;

                    // Insert member_data (member_id is AUTO_INCREMENT)
                    $insData = $connection->prepare("INSERT INTO member_data (account_id, fullname, gender, dor, expiration_date, plan, contact, weight, height) VALUES (?, ?, ?, ?, ?, ?, ?, NULL, NULL)");
                    if (!$insData) {
                        $ok = false;
                        $error = "DB error (member data): " . $connection->error;
                    } else {
                        // store plan as string per schema; keep numeric value
                        $plan_val = (string) $plan;
                        $insData->bind_param("issssss", $account_id, $fullname, $gender, $dor, $expiration_date, $plan_val, $contact);
                        if (!$insData->execute()) {
                            $ok = false;
                            $error = "Failed to create member data: " . $insData->error;
                        }
                        $insData->close();
                    }
                }

                if ($ok) {
                    $connection->commit();
                    header("Location: ../members.php?msg=added");
                    exit;
                } else {
                    $connection->rollback();
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Add Member</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="css/addMember.css" rel="stylesheet">
</head>
<body>
<div class="container mt-5">
    <h2>Add Member</h2>
    <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    <form method="post" novalidate>
        <div class="mb-3">
            <label class="form-label">Fullname *</label>
            <input type="text" name="fullname" class="form-control" required value="<?php echo isset($fullname) ? htmlspecialchars($fullname) : ''; ?>">
        </div>
        <div class="mb-3">
            <label class="form-label">Contact Number</label>
            <input type="text" name="contact" class="form-control" value="<?php echo isset($contact) ? htmlspecialchars($contact) : ''; ?>">
        </div>
        <div class="mb-3">
            <label class="form-label">Registration Date (DOR) *</label>
            <input type="date" name="dor" class="form-control" required value="<?php echo isset($dor) ? htmlspecialchars($dor) : ''; ?>">
        </div>
        <div class="mb-3">
            <label class="form-label">Plan (months) *</label>
            <input type="number" name="plan" class="form-control" min="1" required value="<?php echo isset($plan) ? htmlspecialchars($plan) : ''; ?>">
        </div>
        <div class="mb-3">
            <label class="form-label">Gender</label>
            <select name="gender" class="form-select">
                <option value="">Select gender</option>
                <option value="Male" <?php if(isset($gender) && $gender == 'Male') echo 'selected'; ?>>Male</option>
                <option value="Female" <?php if(isset($gender) && $gender == 'Female') echo 'selected'; ?>>Female</option>
                <option value="Other" <?php if(isset($gender) && $gender == 'Other') echo 'selected'; ?>>Other</option>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label">Username *</label>
            <input type="text" name="username" class="form-control" required value="<?php echo isset($username) ? htmlspecialchars($username) : ''; ?>">
        </div>
        <div class="mb-3">
            <label class="form-label">Password *</label>
            <input type="password" name="password" class="form-control" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Confirm Password *</label>
            <input type="password" name="confirm_password" class="form-control" required>
        </div>
        <button type="submit" class="btn btn-success">Add Member</button>
        <a href="../members.php" class="btn btn-secondary">Cancel</a>
    </form>
</div>
</body>
</html>