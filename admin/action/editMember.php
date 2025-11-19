<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: ../Login/admin_login.php");
    exit;
}
include '../config.php'; // adjust path as needed

// Get member ID from URL
if (isset($_GET['id'])) {
    $member_id = intval($_GET['id']);

    // Fetch member data with account info
    $sql = "SELECT md.*, ma.username FROM member_data md INNER JOIN member_accounts ma ON md.account_id = ma.account_id WHERE md.member_id = ?";
    $stmt = $connection->prepare($sql);
    $stmt->bind_param("i", $member_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $member = $result->fetch_assoc();

    if (!$member) { 
        echo "Member not found.";
        exit;
    }
    $account_id = $member['account_id'];
} else {
    echo "Invalid request.";
    exit;
}

$error = "";

// Handle form submission

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = $_POST['fullname'];
    $contact = $_POST['contact'];
    $dor = $_POST['dor'];
    $plan = intval($_POST['plan']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Compute new expiration date
    $expDateObj = new DateTime($dor);
    $expDateObj->modify("+$plan months");
    $expDate = $expDateObj->format('Y-m-d');

    // Password confirmation check
    if (!empty($password) && $password !== $confirm_password) {
        $error = "Passwords do not match!";
    } else {
        // Update member_data
        $sql = "UPDATE member_data SET fullname=?, contact=?, dor=?, plan=?, expiration_date=? WHERE member_id=?";
        $stmt = $connection->prepare($sql);
        $stmt->bind_param("sssisi", $fullname, $contact, $dor, $plan, $expDate, $member_id);
        $success = $stmt->execute();
        $stmt->close();

        // Update password if provided
        if ($success && !empty($password)) {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $sql = "UPDATE member_accounts SET password=? WHERE account_id=?";
            $stmt = $connection->prepare($sql);
            $stmt->bind_param("si", $hashedPassword, $account_id);
            $success = $stmt->execute();
            $stmt->close();
        }

        if (empty($error) && $success) {
            header("Location: ../members.php?msg=updated");
            exit;
        } elseif (empty($error)) {
            $error = "Error updating member.";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Member</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/editMember.css">
    <script>
    async function enrollFingerprint() {
        // Open the fingerprint.html window for scanning
        window.open('../action/fingerPrint.php', 'FingerprintEnroll', 'width=500,height=400');
        // After scanning, instruct user to click "Get Fingerprint" to fetch from clipboard
    }

    async function getFingerprintFromClipboard() {
        try {
            const text = await navigator.clipboard.readText();
            const match = text.match(/^FP:(\d{8}T\d{6}):(.*)$/);
            if (match) {
                // Optionally, check timestamp is within last 2 minutes
                const ts = match[1];
                const now = new Date();
                const year = parseInt(ts.substr(0,4));
                const month = parseInt(ts.substr(4,2))-1;
                const day = parseInt(ts.substr(6,2));
                const hour = parseInt(ts.substr(9,2));
                const min = parseInt(ts.substr(11,2));
                const sec = parseInt(ts.substr(13,2));
                const fpDate = new Date(Date.UTC(year, month, day, hour, min, sec));
                const diff = (now.getTime() - fpDate.getTime())/1000;
                if (diff > 120 || diff < -10) {
                    document.getElementById('fp-status').innerText = "Fingerprint data is too old. Please scan again.";
                    document.getElementById('fp-status').className = "text-danger ms-2";
                    return;
                }
                document.getElementById('fingerprint_template').value = match[2];
                document.getElementById('fp-status').innerText = "Fingerprint enrolled!";
                document.getElementById('fp-status').className = "text-success ms-2";
            } else {
                document.getElementById('fp-status').innerText = "Clipboard does not contain a valid fingerprint template. Please scan your finger first.";
                document.getElementById('fp-status').className = "text-danger ms-2";
            }
        } catch (err) {
            document.getElementById('fp-status').innerText = "Failed to read clipboard: " + err;
            document.getElementById('fp-status').className = "text-danger ms-2";
        }
    }
    </script>
</head>
<body>
<div class="container mt-5">
    <h2>Edit Member</h2>
    <div class="mb-3">
        <strong>Username:</strong> <?php echo htmlspecialchars($member['username']); ?>
    </div>
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <form method="post">
        <div class="mb-3">
            <label>Fullname</label>
            <input type="text" name="fullname" class="form-control" value="<?php echo htmlspecialchars($member['fullname']); ?>" required>
        </div>
        <div class="mb-3">
            <label>Contact</label>
            <input type="text" name="contact" class="form-control" value="<?php echo htmlspecialchars($member['contact']); ?>" required>
        </div>
        <div class="mb-3">
            <label>Registration Date</label>
            <input type="date" name="dor" class="form-control" value="<?php echo htmlspecialchars($member['dor']); ?>" required>
        </div>
        <div class="mb-3">
            <label>Plan (months)</label>
            <input type="number" name="plan" class="form-control" value="<?php echo htmlspecialchars($member['plan']); ?>" required>
        </div>
        <div class="mb-3">
            <label>New Password (leave blank to keep current)</label>
            <input type="password" name="password" class="form-control" placeholder="New Password">
        </div>
        <div class="mb-3">
            <label>Confirm New Password</label>
            <input type="password" name="confirm_password" class="form-control" placeholder="Confirm New Password">
        </div>
        <!-- Fingerprint field removed: not present in new schema -->
        <button type="submit" class="btn btn-primary">Update</button>
        <a href="../members.php" class="btn btn-secondary">Cancel</a>
    </form>
</div>
</body>
</html>