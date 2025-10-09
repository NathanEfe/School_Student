<?php
session_start();
if (!isset($_SESSION["student_id"])) {
    header("Location: login/login.php");
    exit;
}

include 'assets/inc/header.php';
include 'db_connect.php';

$student_id = $_SESSION['student_id'];

// Pagination setup
$perPage = 1; 
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $perPage;

// Get total count
$countStmt = $conn->prepare("SELECT COUNT(*) FROM student_payments WHERE student_id = ?");
$countStmt->bind_param("s", $student_id);
$countStmt->execute();
$countStmt->bind_result($totalPayments);
$countStmt->fetch();
$countStmt->close();

$totalPages = ceil($totalPayments / $perPage);

// Fetch paginated results
$stmt = $conn->prepare("
    SELECT id, item, reference, amount, session, term, status, created_at
    FROM student_payments
    WHERE student_id = ?
    ORDER BY created_at DESC
    LIMIT ? OFFSET ?
");
$stmt->bind_param("sii", $student_id, $perPage, $offset);
$stmt->execute();
$result = $stmt->get_result();
?>

<style>
.card.payment-card { border-radius: 8px; }
</style>
<link rel="stylesheet" href="pagination.css">

<div class="container">
    <h3 class="mb-4">Payment History</h3>

    <div class="row g-3">
        <?php if ($result->num_rows === 0): ?>
            <div class="card">
                <div class="card-body flex-column rounded">
                  <div class="alert alert-info">No payments found.</div>
                </div>
            </div>
        <?php else: ?>
            <?php while ($row = $result->fetch_assoc()): 
                $status = strtolower($row['status'] ?? '');
                $badgeClass = 'bg-secondary';
                if ($status === 'success' || $status === 'paid') $badgeClass = 'bg-success';
                elseif ($status === 'pending') $badgeClass = 'bg-warning text-dark';
                elseif ($status === 'failed' || $status === 'error') $badgeClass = 'bg-danger text-white';

                $amount = number_format((float)($row['amount'] ?? 0), 2);
                $created = !empty($row['created_at']) 
                    ? date('j M, Y h:i A', strtotime($row['created_at'])) 
                    : '-';
            ?>
                <div class="col-sm-6 col-md-4 col-lg-3">
                    <div class="card payment-card h-100 shadow-sm">
                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title mb-1"><?= htmlspecialchars($row['item'] ?? '—') ?></h5>
                            <p class="mb-1"><small class="text-muted">Ref: <?= htmlspecialchars($row['reference'] ?? '—') ?></small></p>
                            <p class="mb-2 fw-bold">₦<?= $amount ?></p>

                            <p class="mb-1"><small>Session: <?= htmlspecialchars($row['session'] ?: '—') ?></small></p>
                            <p class="mb-1"><small>Term: <?= htmlspecialchars($row['term'] ?: '—') ?></small></p>

                            <div class="mt-auto d-flex justify-content-between align-items-center">
                                <span class="badge <?= $badgeClass ?>"><?= htmlspecialchars(ucfirst($row['status'] ?? 'unknown')) ?></span>
                                <small class="text-muted"><?= htmlspecialchars($created) ?></small> <br>
                                <a class='btn btn-success btn-sm mt-4' href="print_receipt.php?reference=<?php echo urlencode($row['reference']);?>" target="_blank">Print Receipt</a>

                            </div>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php endif; ?>
    </div>

<!-- Pagination -->
<?php if ($totalPages > 1): ?>
<nav aria-label="Payment history pagination">
  <ul class="pagination justify-content-center mt-4">
    <li class="page-item<?= $page <= 1 ? ' disabled' : '' ?>">
      <a class="page-link" href="?page=<?= $page - 1 ?>" tabindex="-1">Previous</a>
    </li>
    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
      <li class="page-item<?= $i == $page ? ' active' : '' ?>">
        <a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a>
      </li>
    <?php endfor; ?>
    <li class="page-item<?= $page >= $totalPages ? ' disabled' : '' ?>">
      <a class="page-link" href="?page=<?= $page + 1 ?>">Next</a>
    </li>
  </ul>
</nav>
<?php endif; ?>
</div>

<?php
$stmt->close();
$conn->close();
include 'assets/inc/footer.php';
?>
