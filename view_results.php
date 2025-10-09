<?php 
session_start();
if (!isset($_SESSION["student_id"])) {
    header("Location: login/login.php");
    exit;
}

include('assets/inc/header.php'); 
include 'db_connect.php';

$student_id = $_SESSION['student_id'];

// Optional filters (if you want student to choose)
$session = $_GET['session'] ?? '';
$term    = $_GET['term'] ?? '';

// Build WHERE
$where = ["r.student_id = '$student_id'"];
if ($session != '') $where[] = "r.session = '$session'";
if ($term != '')    $where[] = "r.term = '$term'";
$whereSQL = "WHERE " . implode(" AND ", $where);

// Query
$sql = "SELECT r.student_id, s.name, c.class_name, sub.subject_name, 
               r.term, r.session, r.first_ca, r.second_ca, r.exam, 
               r.total, r.grade
        FROM results r
        JOIN jss2_students_records s ON r.student_id = s.student_id
        JOIN classes c ON r.class = c.class_id
        JOIN jss2_subjects sub ON r.subject = sub.id
        $whereSQL
        ORDER BY sub.id";
$res = $conn->query($sql);

// Sessions & terms dropdown (if you want student to filter)
$sessions = $conn->query("SELECT DISTINCT session FROM results WHERE student_id='$student_id' ORDER BY session DESC");
$terms    = $conn->query("SELECT DISTINCT term FROM results WHERE student_id='$student_id' ORDER BY term ASC");
?>

<h3>My Results</h3>

<!-- Filter Form -->
<div class="card mt-4">
<div class="card-header bg-primary text-white">Filter Results</div>
  <div class="card-body">
    <form method="get" class="row g-3">
      <div class="col-md-4">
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
          <option value="">All Terms</option>
          <?php while ($t = $terms->fetch_assoc()): ?>
            <option value="<?= $t['term'] ?>" <?= ($t['term'] == $term ? 'selected' : '') ?>>
              <?= htmlspecialchars($t['term']) ?>
            </option>
          <?php endwhile; ?>
        </select>
      </div>
      <div class="col-md-2 d-flex align-items-end mt-4">
        <button type="submit" class="btn btn-primary w-100">Filter</button>
      </div>
    </form>
  </div>
</div>

<?php $allTermsSelected = $term === '' || in_array(strtolower($term), ['all', 'all terms']); ?>
<!-- Results Table -->
<?php if($session || $term): ?>
<div class="card mt-4">
  <div class="card-header bg-success text-white">Results For <?= htmlspecialchars($session) ?> Session,  Term: <?= ($allTermsSelected ? 'All Terms' : htmlspecialchars($term) . " Term")?></div>
  <div class="card-body">
    <?php if ($res->num_rows > 0): ?>
        <form action="result_template.php" method="post">
            <input type="hidden" name="student_id" value="<?= htmlspecialchars($student_id) ?>">
            <input type="hidden" name="session" value="<?= htmlspecialchars($session) ?>">
            <input type="hidden" name="term" value="<?= htmlspecialchars($term) ?>">
            <button type="submit" class="btn btn-success mb-3">View Result</button>
        </form>
    <?php else: ?>
        <div class="alert alert-warning">No results found.</div>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>


<?php include('assets/inc/footer.php'); ?>
