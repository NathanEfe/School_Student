<?php
session_start();

if (!isset($_SESSION["student_id"])) {
    header("Location: login/login.php");
    exit;
}

include 'assets/inc/header.php';
include 'db_connect.php';

$student_id = $_SESSION['student_id'];

// Get payment item
$item = $_GET['item'] ?? 'Unknown';
$session = $_POST['session'];
$term = $_POST['term'];

// Get payment info from database
$stmt = $conn->prepare("SELECT amount, payment FROM payment WHERE payment_key = ?");
$stmt->bind_param("s", $item);
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $amount = $row['amount'];
    $itemName = $row['payment'];
} else {
    $amount = 0;
    $itemName = ucfirst(str_replace('_', ' ', $item));
}

$sessions = $conn->query("SELECT DISTINCT session FROM results WHERE student_id='$student_id' ORDER BY session DESC");
$terms    = $conn->query("SELECT DISTINCT term FROM results WHERE student_id='$student_id' ORDER BY term ASC");

// ================= FILTER HANDLING ===================
$session   = $_GET['session'] ?? '';
$term = $_GET['term'] ?? '';

// Check if student has paid for the current session/term/item
$studentPaidSQL = $conn->prepare("SELECT student_id, item, amount, session, term, status FROM student_payments WHERE student_id = ? AND session = ? AND term = ? AND item = ? AND status = 'success' LIMIT 1");
$studentPaidSQL->bind_param("ssss", $student_id, $session, $term, $item);
$studentPaidSQL->execute();
$studentPaidResult = $studentPaidSQL->get_result();
$hasPaid = $studentPaidResult->num_rows > 0;

$stmt->close();
$conn->close();
?>

<?php if ($item == 'school_fees') : ?>
    <h3 class="mb-4">Pay Now</h3>
    <div class="card shadow-sm">
        <div class="card-header bg-primary text-white">Pay Now</div>
        <div class="card-body">
            <h5>Payment for: <strong><?= htmlspecialchars($itemName) ?></strong></h5>
            <p>Amount: <strong>&#8358;<?= number_format($amount) ?></strong></p>

            <?php if ($amount > 0): ?>
                <?php if ($hasPaid): ?>
                    <div class="alert alert-danger">
                        You have already paid for this session/term.
                    </div>
                <?php else: ?>
                    <form method="post" action="process_payment.php">
                        <div class="col-md-4 mt-4">
                            <label class="form-label">Session</label>
                            <select name="session" class="form-select" required>
                                <option value="">--Select Session--</option>
                                <?php while ($ss = $sessions->fetch_assoc()): ?>
                                    <option value="<?= $ss['session'] ?>" <?= ($ss['session'] == $session ? 'selected' : '') ?>>
                                        <?= htmlspecialchars($ss['session']) ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Term</label>
                            <select name="term" class="form-select">
                                <option value="">---Select Term---</option>
                                <?php while ($t = $terms->fetch_assoc()): ?>
                                    <option value="<?= $t['term'] ?>" <?= ($t['term'] == $term ? 'selected' : '') ?>>
                                        <?= htmlspecialchars($t['term']) ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <input type="hidden" name="student_id" value="<?= htmlspecialchars($student_id) ?>">
                        <input type="hidden" name="item" value="<?= htmlspecialchars($item) ?>">
                        <input type="hidden" name="amount" value="<?= htmlspecialchars($amount) ?>">
                        <button type="submit" class="btn btn-primary mt-4">Pay Now</button>
                    </form>
                <?php endif; ?>
            <?php else: ?>
                <div class="alert alert-warning">Invalid payment item selected.</div>
            <?php endif; ?>
        </div>
    </div>
<?php else: ?>
    <h3 class="mb-4">Pay Now</h3>
    <div class="card mb-4 shadow-sm">
        <div class="card-body">
            <h5>Payment for: <strong><?= htmlspecialchars($itemName) ?></strong></h5>
            <p>Amount: <strong>&#8358;<?= number_format($amount) ?></strong></p>

            <?php if ($amount > 0): ?>
                <?php if ($hasPaid): ?>
                    <div class="alert alert-danger">
                        You have already paid for this item.
                    </div>
                <?php else: ?>
                    <form method="post" action="process_payment.php">
                        <input type="text" name="student_id" value="<?= htmlspecialchars($student_id) ?>" hidden>
                        <input type="text" name="item" value="<?= htmlspecialchars($item) ?>" hidden>
                        <input type="text" name="amount" value="<?= htmlspecialchars($amount) ?>" hidden>
                        <button type="submit" class="btn btn-primary">Pay Now</button>
                    </form>
                <?php endif; ?>
            <?php else: ?>
                <div class="alert alert-warning">Invalid payment item selected.</div>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php if ($session && $term): ?>
    <div class="container-fluid">
        <div class="card">
            <div class="card-header">Payment</div>
            <div class="card-body">
                <?php if ($hasPaid): ?>
                    <div class="alert alert-danger">
                        You have already paid for the selected term/session.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php
include 'assets/inc/footer.php';
?>
