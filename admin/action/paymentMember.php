<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: ../Login/admin_login.php");
    exit;
}
include '../../db/connection.php';

$user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;

// Fetch member info (use new member_data table)
$member = null;
if ($user_id) {
    $stmt = $conn->prepare("SELECT member_id, fullname, contact, plan, dor, expiration_date FROM member_data WHERE member_id=?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $member = $result->fetch_assoc();
    $stmt->close();
}

// 🗑 Handle Delete Action (use monthly_payments)
if (isset($_GET['delete'])) {
    $delete_id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM monthly_payments WHERE id=? AND user_id=?");
    $stmt->bind_param("ii", $delete_id, $user_id);
    $stmt->execute();
    $stmt->close();
    header("Location: paymentMember.php?user_id=$user_id&msg=deleted");
    exit;
}

// 💰 Handle Payment Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $member) {
    $plan = $_POST['plan'];
    $amount = $_POST['amount'];
    $paid_date = $_POST['paid_date'];

    // Insert payment record into monthly_payments
    $stmt = $conn->prepare("INSERT INTO monthly_payments (user_id, plan, amount, paid_date) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("isis", $user_id, $plan, $amount, $paid_date);
    $stmt->execute();
    $stmt->close();

    // Calculate new expiration date
    $expiration_date = '';
    if (!empty($paid_date) && !empty($plan) && $plan > 0) {
        $expDateObj = new DateTime($paid_date);
        $expDateObj->modify("+{$plan} months");
        $expiration_date = $expDateObj->format('Y-m-d');
    }

    // Update dor and expiration_date in member_data table
    $stmt2 = $conn->prepare("UPDATE member_data SET dor=?, plan=?, expiration_date=? WHERE member_id=?");
    $plan_str = (string)$plan;
    $stmt2->bind_param("sssi", $paid_date, $plan_str, $expiration_date, $user_id);
    $stmt2->execute();
    $stmt2->close();

    $success = "Payment recorded successfully and registration/expiration date updated.";
}

// 📅 Fetch Payment History (use monthly_payments)
$payments = [];
if ($user_id) {
    $stmt = $conn->prepare("SELECT * FROM monthly_payments WHERE user_id=? ORDER BY paid_date DESC");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $payments[] = $row;
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Member Payment</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/payment.css">
</head>

<body>
    <div class="container mt-5">
        <h2>Member Payment</h2>

        <?php if ($member): ?>
            <div class="mb-3">
                <strong>Name:</strong> <?= htmlspecialchars($member['fullname']) ?><br>
                <strong>Contact:</strong> <?= htmlspecialchars($member['contact']) ?><br>
                <strong>Current Plan:</strong> <?= htmlspecialchars($member['plan']) ?> Month(s)
            </div>

            <?php if (isset($success))
                echo "<div class='alert alert-success'>$success</div>"; ?>
            <?php if (isset($_GET['msg']) && $_GET['msg'] === 'deleted')
                echo "<div class='alert alert-warning'>Payment record deleted successfully.</div>"; ?>

            <form method="post" class="row g-3 mb-4">
                <div class="col-md-4">
                    <label class="form-label">Plan (Months)</label>
                    <select name="plan" class="form-select" required>
                        <option value="">Select Months</option>
                        <?php for ($i = 1; $i <= 12; $i++): ?>
                            <option value="<?= $i ?>"><?= $i ?> Month<?= $i > 1 ? 's' : '' ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Amount</label>
                    <input type="number" name="amount" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Paid Date</label>
                    <input type="date" name="paid_date" class="form-control" required value="<?= date('Y-m-d') ?>">
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary">Record Payment</button>
                    <a href="../members.php" class="btn btn-secondary">Back to Members</a>
                </div>
            </form>

            <h4>Payment History</h4>
            <table class="table table-bordered align-middle">
                <thead class="table-dark text-center">
                    <tr>
                        <th>Plan (Months)</th>
                        <th>Amount</th>
                        <th>Paid Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($payments) === 0): ?>
                        <tr>
                            <td colspan="4" class="text-center">No payment records.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($payments as $pay): ?>
                            <tr class="text-center">
                                <td><?= htmlspecialchars($pay['plan']) ?></td>
                                <td>₱<?= htmlspecialchars($pay['amount']) ?></td>
                                <td><?= htmlspecialchars($pay['paid_date']) ?></td>
                                <td>
                                    <a href="paymentMember.php?user_id=<?= $user_id ?>&delete=<?= $pay['id'] ?>"
                                        class="btn btn-danger btn-sm"
                                        onclick="return confirm('Are you sure you want to delete this payment?');">
                                        Delete
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="alert alert-danger">Member not found.</div>
        <?php endif; ?>
    </div>
</body>
</html>