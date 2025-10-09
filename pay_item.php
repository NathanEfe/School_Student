<?php
session_start();
if (!isset($_SESSION["student_id"])) {
    header("Location: login/login.php");
    exit;
}

include 'assets/inc/header.php';
include 'db_connect.php';

$student_id = $_SESSION['student_id'];

$item = $_GET['item'] ?? 'Unknown';

$stmt = $conn->prepare("SELECT amount, payment FROM payment WHERE payment_key = ?");
if (!$stmt) {
    die("Prepare failed: " . $conn->error);
}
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
$stmt->close();

// --- Get available sessions and terms for this student---
$sessions = $conn->query("SELECT DISTINCT session FROM results WHERE student_id = '" . $conn->real_escape_string($student_id) . "' ORDER BY session DESC");
$terms = $conn->query("SELECT DISTINCT term FROM results WHERE student_id = '" . $conn->real_escape_string($student_id) . "' ORDER BY term ASC");

// --- Determine selected session/term---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $session = $_POST['session'] ?? '';
    $term = $_POST['term'] ?? '';
} else {
    $session = $_GET['session'] ?? '';
    $term = $_GET['term'] ?? '';
}

// --- Check if the student has already paid for this item ---
$paid = false;
if ($session !== '' && $term !== '') {
    // check with session & term
    $chk = $conn->prepare("SELECT 1 FROM student_payments WHERE student_id = ? AND item = ? AND session = ? AND term = ? AND status = 'success' LIMIT 1");
    if ($chk) {
        $chk->bind_param("ssss", $student_id, $item, $session, $term);
        $chk->execute();
        $chk_res = $chk->get_result();
        $paid = ($chk_res && $chk_res->num_rows > 0);
        $chk->close();
    }
} else {
    // check without session/term (for fees like acceptance_fee, school_fees)
    $chk = $conn->prepare("SELECT 1 FROM student_payments WHERE student_id = ? AND item = ? AND status = 'success' LIMIT 1");
    if ($chk) {
        $chk->bind_param("ss", $student_id, $item);
        $chk->execute();
        $chk_res = $chk->get_result();
        $paid = ($chk_res && $chk_res->num_rows > 0);
        $chk->close();
    }
}
?>

<?php if ($item == 'school_fees' || $item == 'acceptance_fee' || $item == 'lesson_fee') : ?> 
    <h3 class="mb-4">Pay Now</h3>
    <div class="card shadow-sm">
        <div class="card-header bg-primary text-white">Pay Now</div>
        <div class="card-body">
            <h5>Payment for: <strong><?= htmlspecialchars($itemName) ?></strong></h5>
            <p>Amount: <strong>&#8358;<?= number_format($amount) ?></strong></p>
            <form method="post" action="">
                <div class="row">
                    <div class="col-md-4 mt-4">
                        <label class="form-label">Session</label>
                        <select name="session" class="form-select" required>
                            <option value="">--Select Session--</option>
                            <?php if ($sessions): while ($ss = $sessions->fetch_assoc()): ?>
                                <option value="<?= htmlspecialchars($ss['session']) ?>" <?= ($ss['session'] == $session ? 'selected' : '') ?>>
                                    <?= htmlspecialchars($ss['session']) ?>
                                </option>
                            <?php endwhile; endif; ?>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Term</label>
                        <select name="term" class="form-select" required>
                            <option value="">---Select Term---</option>
                            <?php if ($terms): while ($t = $terms->fetch_assoc()): ?>
                                <option value="<?= htmlspecialchars($t['term']) ?>" <?= ($t['term'] == $term ? 'selected' : '') ?>>
                                    <?= htmlspecialchars($t['term']) ?>
                                </option>
                            <?php endwhile; endif; ?>
                        </select>
                    </div>
                </div>
                <input type="hidden" name="student_id" value="<?= htmlspecialchars($student_id) ?>">
                <input type="hidden" name="item" value="<?= htmlspecialchars($item) ?>">
                <input type="hidden" name="amount" value="<?= htmlspecialchars($amount) ?>">
                <button type="submit" class="btn btn-primary mt-4">Continue to Payment</button>
            </form>
        </div>
    </div>
<?php else: ?>
    <h3 class="mb-4">Pay Now</h3>
    <div class="card mb-4 shadow-sm">
        <div class="card-header bg-primary text-white">Continue to Payment</div>
        <div class="card-body">
            <h5>Payment for: <strong><?= htmlspecialchars($itemName) ?></strong></h5>
            <p>Amount: <strong>&#8358;<?= number_format($amount) ?></strong></p>
            <form method="post" action="">
                <input type="hidden" name="student_id" value="<?= htmlspecialchars($student_id) ?>">
                <input type="hidden" name="item" value="<?= htmlspecialchars($item) ?>">
                <input type="hidden" name="amount" value="<?= htmlspecialchars($amount) ?>">
                <button type="submit" class="btn btn-primary mt-4">Continue to Payment</button>
            </form>
        </div>
    </div>
<?php endif; ?>

<?php
$proceedToPayment = ($_SERVER['REQUEST_METHOD'] === 'POST');
if ($proceedToPayment):
?>
    <div class="container-fluid">
        <div class="card">
            <div class="card-header bg-success text-white">Payment</div>
            <div class="card-body">
                <?php if ($paid): ?>
                    <div class="alert alert-danger">You have already paid the fees for <?php echo $item; ?><?php if ($session && $term) echo " for $session Session - $term Term"; ?>.</div>
                <?php else: ?>
                    <form action="process_payment.php" method="post">
                        <input type="hidden" name="student_id" value="<?= htmlspecialchars($student_id) ?>">
                        <input type="hidden" name="item" value="<?= htmlspecialchars($item) ?>">
                        <input type="hidden" name="amount" value="<?= htmlspecialchars($amount) ?>">
                        <?php if (!empty($session)): ?>
                            <input type="hidden" name="session" value="<?= htmlspecialchars($session) ?>">
                        <?php endif; ?>
                        <?php if (!empty($term)): ?>
                            <input type="hidden" name="term" value="<?= htmlspecialchars($term) ?>">
                        <?php endif; ?>
                        <div class="alert alert-warning">Please note that an extra <span class="alert-link">charge of &#8358;1000 will be applied for bank charges</span></div>
                        <button type="submit" class="btn btn-success">Proceed to Payment</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php
endif;

$conn->close();

include 'assets/inc/footer.php';
?>
