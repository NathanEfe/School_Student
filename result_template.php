<?php
include 'db_connect.php';
// Fetch skills from DB
$skills = [];
$skillsRes = $conn->query("SELECT skill_name FROM skills ORDER BY id");
while ($row = $skillsRes->fetch_assoc()) {
    $skills[] = $row['skill_name'];
}

// Fetch behaviours from DB
$behaviours = [];
$behavioursRes = $conn->query("SELECT behaviour_name FROM behaviours ORDER BY id");
while ($row = $behavioursRes->fetch_assoc()) {
    $behaviours[] = $row['behaviour_name'];
}
$skill_ratings = array_fill(0, count($skills), 0);
$behaviour_ratings = array_fill(0, count($behaviours), 0);

session_start();
if (!isset($_SESSION["student_id"])) {
  header("Location: login/login.php");
  exit;
}
include 'assets/inc/header.php';
error_reporting(E_ALL);
ini_set('display_errors', 1);
include 'db_connect.php';

$student_id = $_POST['student_id'] ?? '';
$term       = trim($_POST['term'] ?? '');
$session    = trim($_POST['session'] ?? '');
$class_id   = trim($_POST['class_id'] ?? '');

$allTermsSelected = $term === '' || in_array(strtolower($term), ['all', 'all terms']);

// Basic validation
if (empty($student_id)) {
  die("No student ID provided.");
}

// Fetch student
$sql = "SELECT s.name, s.gender, s.date_of_birth, c.class_name, s.student_id, s.class_id
        FROM jss2_students_records s
        JOIN classes c ON s.class_id = c.class_id
        WHERE s.student_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $student_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
  die("Student not found.");
}
$row = $result->fetch_assoc();
$student = [
  'name' => $row['name'],
  'gender' => $row['gender'],
  'date_of_birth' => $row['date_of_birth'],
  'class_name' => $row['class_name'],
  'student_id' => $row['student_id'],
  'age' => (new DateTime())->diff(new DateTime($row['date_of_birth']))->y,
  'session' => $session,
  'term' => $term,
  'class_id' => $row['class_id'],
];
$class_id = $row['class_id'];
$stmt->close();

// Fetch subjects
$subjects = [];
$subRes = $conn->query("SELECT subject_name FROM jss2_subjects ORDER BY id");
while ($subRow = $subRes->fetch_assoc()) {
  $subjects[] = $subRow['subject_name'];
}

// Init scores structure
$scores = [];
foreach ($subjects as $s) {
  $scores[$s] = [
    'test1' => '',
    'test2' => '',
    'exam'  => '',
    'total' => null,
    'term1' => null,
    'term2' => null,
    'term3' => null,
    'grand_total' => null,
    'average' => null,
    'position' => '',
    'remark' => ''
  ];
}

// ----------------- Fetch subject rows and populate scores -----------------
if ($allTermsSelected) {
  $sql = "SELECT sub.subject_name, r.term, r.first_ca, r.second_ca, r.exam, r.total, r.grade
            FROM results r
            JOIN jss2_subjects sub ON r.subject = sub.id
            WHERE r.student_id = ? AND r.session = ?
            ORDER BY sub.id, FIELD(r.term,'1st','2nd','3rd')";
  $resStmt = $conn->prepare($sql);
  $resStmt->bind_param("ss", $student_id, $session);
} else {
  $sql = "SELECT sub.subject_name, r.term, r.first_ca, r.second_ca, r.exam, r.total, r.grade
            FROM results r
            JOIN jss2_subjects sub ON r.subject = sub.id
            WHERE r.student_id = ? AND r.session = ? AND r.term = ?
            ORDER BY sub.id";
  $resStmt = $conn->prepare($sql);
  $resStmt->bind_param("sss", $student_id, $session, $term);
}
$resStmt->execute();
$res = $resStmt->get_result();

while ($row = $res->fetch_assoc()) {
  $subName = $row['subject_name'];
  $termRaw = strtolower($row['term'] ?? '');

  if (!isset($scores[$subName])) continue;

  if ($allTermsSelected) {
    // Map term totals
    if (preg_match('/(^|\D)1(\D|$)|first/i', $termRaw)) {
      $scores[$subName]['term1'] = is_numeric($row['total']) ? (float)$row['total'] : $scores[$subName]['term1'];
      // store grade if you want term-level grades (optional)
    } elseif (preg_match('/(^|\D)2(\D|$)|second/i', $termRaw)) {
      $scores[$subName]['term2'] = is_numeric($row['total']) ? (float)$row['total'] : $scores[$subName]['term2'];
    } elseif (preg_match('/(^|\D)3(\D|$)|third/i', $termRaw)) {
      // store third term total and copy its test/exam into display columns
      $scores[$subName]['term3'] = is_numeric($row['total']) ? (float)$row['total'] : $scores[$subName]['term3'];

      // copy third-term tests/exam/total into the display test columns
      $scores[$subName]['test1'] = is_numeric($row['first_ca']) ? (float)$row['first_ca'] : ($scores[$subName]['test1'] ?? '');
      $scores[$subName]['test2'] = is_numeric($row['second_ca']) ? (float)$row['second_ca'] : ($scores[$subName]['test2'] ?? '');
      $scores[$subName]['exam']  = is_numeric($row['exam']) ? (float)$row['exam'] : ($scores[$subName]['exam'] ?? '');
      $scores[$subName]['total'] = is_numeric($row['total']) ? (float)$row['total'] : $scores[$subName]['total'];
      // do NOT use this grade for AllTerms remark — we'll set Pass/Fail below
    }
  } else {
    // Single-term: show tests/exam/total for the selected term and use DB grade for remark
    $scores[$subName]['test1'] = is_numeric($row['first_ca']) ? (float)$row['first_ca'] : ($scores[$subName]['test1'] ?? '');
    $scores[$subName]['test2'] = is_numeric($row['second_ca']) ? (float)$row['second_ca'] : ($scores[$subName]['test2'] ?? '');
    $scores[$subName]['exam']  = is_numeric($row['exam']) ? (float)$row['exam'] : ($scores[$subName]['exam'] ?? '');
    $scores[$subName]['total'] = is_numeric($row['total']) ? (float)$row['total'] : $scores[$subName]['total'];
    // Teacher's remark for a specific term should be the grade column from DB:
    $scores[$subName]['remark'] = $row['grade'] ?? '';
  }

  // compute grand_total & average (numerical) from per-term totals (works for allTerms or single-term)
  $termTotals = array_filter([
    $scores[$subName]['term1'],
    $scores[$subName]['term2'],
    $scores[$subName]['term3']
  ], 'is_numeric');

  $scores[$subName]['grand_total'] = count($termTotals) ? array_sum($termTotals) : null;
  $scores[$subName]['average'] = count($termTotals) ? round($scores[$subName]['grand_total'] / count($termTotals), 2) : null;
}
$resStmt->close();

// Add teacher remark (Pass/Fail) only when All Terms is selected, based on average >= 40
// foreach ($subjects as $sub) {
//   if ($allTermsSelected) {
//     if (is_numeric($scores[$sub]['average'])) {
//       $scores[$sub]['remark'] = $scores[$sub]['average'] >= 40 ? 'Pass' : 'Fail';
//     } else {
//       $scores[$sub]['remark'] = ''; // no data
//     }
//   }
//   // For single-term we keep the DB grade already stored in remark above
// }


//Add teacher remark to show the Remark based on grade
foreach($subjects as $sub){
  if($allTermsSelected){
    if (is_numeric($scores[$sub]['average'])) {
      if ($scores[$sub]['average'] >= 80) {
        $scores[$sub]['remark'] = "Distinction";
      }
      elseif($scores[$sub]['average'] >= 70) {
        $scores[$sub]['remark'] = "Very Good";
      } 
      elseif ($scores[$sub]['average'] >= 60) {
        $scores[$sub]['remark'] = "Good";
      } 
      elseif ($scores[$sub]['average'] >= 40) {
        $scores[$sub]['remark'] = "Pass";
      } 
      elseif ($scores[$sub]['average'] < 40) {
        $scores[$sub]['remark'] = "Fail";
      }
      }
    } else {
      $scores[$sub]['remark'] = ''; // no data
    }
  }

// ----------------- Calculate per-subject position -----------------
foreach ($subjects as $sub) {
  if ($allTermsSelected) {
    $posSql = "
            SELECT s.student_id, SUM(r.total) AS score
            FROM results r
            JOIN jss2_students_records s ON r.student_id = s.student_id
            WHERE r.subject = (SELECT id FROM jss2_subjects WHERE subject_name = ?)
              AND r.session = ?
              AND s.class_id = ?
            GROUP BY s.student_id
            ORDER BY score DESC";
    $posStmt = $conn->prepare($posSql);
    $posStmt->bind_param("sss", $sub, $session, $class_id);
  } else {
    $posSql = "
            SELECT s.student_id, r.total AS score
            FROM results r
            JOIN jss2_students_records s ON r.student_id = s.student_id
            WHERE r.subject = (SELECT id FROM jss2_subjects WHERE subject_name = ?)
              AND r.term = ?
              AND r.session = ?
              AND s.class_id = ?
            ORDER BY score DESC";
    $posStmt = $conn->prepare($posSql);
    $posStmt->bind_param("ssss", $sub, $term, $session, $class_id);
  }

  $posStmt->execute();
  $posRes = $posStmt->get_result();

  $position = 1;
  $lastTotal = null;
  $sameRankCount = 0;

  while ($r = $posRes->fetch_assoc()) {
    $compareVal = $r['score'] ?? null;
    if (!is_numeric($compareVal)) {
      continue;
    }
    $compareVal = (float)$compareVal;

    if ($lastTotal !== null && $compareVal < $lastTotal) {
      $position += $sameRankCount + 1;
      $sameRankCount = 0;
    } elseif ($lastTotal !== null && $compareVal == $lastTotal) {
      $sameRankCount++;
    }

    $studentTotal = $allTermsSelected
      ? ($scores[$sub]['grand_total'] ?? null)
      : ($scores[$sub]['total'] ?? null);

    if (is_numeric($studentTotal) && $compareVal == (float)$studentTotal) {
      $scores[$sub]['position'] = $position;
      break;
    }

    $lastTotal = $compareVal;
  }

  $posStmt->close();
}

// Add suffix to position (1st, 2nd, 3rd, etc.)
foreach ($subjects as $sub) {
  if (!empty($scores[$sub]['position']) && is_numeric($scores[$sub]['position'])) {
    $pos = (int)$scores[$sub]['position'];
    $suffix = 'th';
    if ($pos % 10 == 1 && $pos % 100 != 11) $suffix = 'st';
    elseif ($pos % 10 == 2 && $pos % 100 != 12) $suffix = 'nd';
    elseif ($pos % 10 == 3 && $pos % 100 != 13) $suffix = 'rd';
    $scores[$sub]['position'] = $pos . $suffix;
  } else {
    $scores[$sub]['position'] = $scores[$sub]['position'] ?? '';
  }
}

// ----------------- Overall class ranking (average) -----------------
if ($allTermsSelected) {
  $overallSql = "
        SELECT s.student_id,
               AVG(r.total) AS avg_score
        FROM results r
        JOIN jss2_students_records s ON r.student_id = s.student_id
        WHERE r.session = ? AND s.class_id = ?
        GROUP BY s.student_id
        ORDER BY avg_score DESC";
  $overallStmt = $conn->prepare($overallSql);
  $overallStmt->bind_param("ss", $session, $class_id);
} else {
  $overallSql = "
        SELECT s.student_id,
               AVG(r.total) AS avg_score
        FROM results r
        JOIN jss2_students_records s ON r.student_id = s.student_id
        WHERE r.term = ? AND r.session = ? AND s.class_id = ?
        GROUP BY s.student_id
        ORDER BY avg_score DESC";
  $overallStmt = $conn->prepare($overallSql);
  $overallStmt->bind_param("sss", $term, $session, $class_id);
}

$overallStmt->execute();
$overallRes = $overallStmt->get_result();

$overallPosition = '-';
$rank = 0;
$positionIndex = 0;
$prevAvg = null;

while ($row = $overallRes->fetch_assoc()) {
  $positionIndex++;
  $avg = (float)($row['avg_score'] ?? 0.0);

  if ($prevAvg === null) {
    $rank = 1;
  } elseif ($avg < $prevAvg) {
    $rank = $positionIndex;
  }

  if ($row['student_id'] === $student_id) {
    $overallPosition = $rank;
    break;
  }

  $prevAvg = $avg;
}
$overallStmt->close();

if (is_numeric($overallPosition)) {
  $pos = (int)$overallPosition;
  $suffix = 'th';
  if ($pos % 10 == 1 && $pos % 100 != 11) $suffix = 'st';
  elseif ($pos % 10 == 2 && $pos % 100 != 12) $suffix = 'nd';
  elseif ($pos % 10 == 3 && $pos % 100 != 13) $suffix = 'rd';
  $overallPosition = $pos . $suffix;
}

// Calculate number of students in class
$numSql = "SELECT s.student_id FROM jss2_students_records s WHERE s.class_id = ? ORDER BY s.student_id ASC";
$numStmt = $conn->prepare($numSql);
$numStmt->bind_param("s", $class_id);
$numStmt->execute();
$numRes = $numStmt->get_result();
$studentNumbers = [];
while ($r = $numRes->fetch_assoc()) {
  $studentNumbers[] = $r['student_id'];
}
$numStmt->close();
$numInClass = count($studentNumbers);

//Display current position from array (1-based)
$currentStudentPosition = array_search($student_id, $studentNumbers);
if ($currentStudentPosition !== false) {
  $currentStudentPosition = $currentStudentPosition + 1;
} else {
  $currentStudentPosition = '';
}

//Calculate Absent
$timesAbsent = 0;
$absentSql = "SELECT COUNT(*) AS absent_count FROM attendance WHERE student_id = ? AND class_id = ? AND status = 'Absent'";
$absentStmt = $conn->prepare($absentSql);
$absentStmt->bind_param("ss", $student_id, $class_id);
$absentStmt->execute();
$absentRes = $absentStmt->get_result();
if ($rr = $absentRes->fetch_assoc()) {
  $timesAbsent = (int)$rr['absent_count'];
}
$absentStmt->close();

// ----------------- Grand total & average for display footer -----------------
$grandTotal = 0;
$subjectCount = 0;
foreach ($subjects as $sub) {
  if ($allTermsSelected) {
    $val = $scores[$sub]['grand_total'] ?? null;
  } else {
    $val = $scores[$sub]['total'] ?? null;
  }
  if (is_numeric($val)) {
    $grandTotal += (float)$val;
    $subjectCount++;
  }
}
$averageTotal = $subjectCount > 0 ? round($grandTotal / $subjectCount, 2) : 0;
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8" />
  <title>Student Result</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link rel="stylesheet" href="result_template.css">
</head>

<body>

  <h3 class="mb-4">View Result</h3>

  <div class="card">
    <div class="card-header bg-primary text-white p-4">
      <span>
        Result for <?= htmlspecialchars($student['name']) ?>, Class: <?= htmlspecialchars($student['class_name']) ?>, <?= htmlspecialchars($session) ?> Session, Term: <?= ($allTermsSelected ? 'All Terms' : htmlspecialchars($term) ." Term") ?>
      </span>
    </div>
    <div class="card-body">
      <div class="table-responsive">
        <div class="sheet">
          <!-- LETTERHEAD -->
          <div class="letterhead">
            <div class="school-title">DELTA STATE UNIVERSITY SECONDARY SCHOOL</div>
            <div class="school-sub">P.M.B. 1, ABRAKA - NIGERIA</div>
            <img src="assets/images/delsulogo.jpg" alt="logo">
            <div class="report-title">JUNIOR SECONDARY SCHOOL TERMINAL / ANNUAL REPORT</div>
          </div>

          <!-- STUDENT METADATA -->
          <div class="meta">
            <div class="meta-row">
              <div class="label">Name of Student:</div>
              <div class="value"><?= htmlspecialchars($student['name']) ?></div>
              <div class="label">Gender:</div>
              <div class="value" style="flex:0 0 60px;"><?= htmlspecialchars($student['gender']) ?></div>
              <div class="label">Age:</div>
              <div class="value" style="flex:0 0 60px;"><?= htmlspecialchars($student['age']) ?></div>
            </div>

            <div class="meta-row">
              <div class="label">Class:</div>
              <div class="value"><?= htmlspecialchars($student['class_name']) ?></div>
              <div class="label">Term:</div>
              <div class="value" style="flex:0 0 120px;"><?= $allTermsSelected ? 'All Terms' : htmlspecialchars($term) ?></div>
              <div class="label">Year:</div>
              <div class="value" style="flex:0 0 80px;"><?= htmlspecialchars($session) ?></div>
            </div>

            <div class="meta-row">
              <div class="label">Admission No</div>
              <div class="value"><?= htmlspecialchars($student['student_id']) ?></div>
              <div class="label">Position in Exam</div>
              <div class="value"><?= htmlspecialchars($overallPosition) ?></div>
              <div class="label">No in class</div>
              <div class="value"><?= htmlspecialchars($currentStudentPosition) ?></div>
              <div class="label">No of Times Absent</div>
              <div class="value"><?= htmlspecialchars($timesAbsent) ?></div>
            </div>

            <!-- MAIN TABLE AREA -->
            <div class="main">
              <!-- LEFT: scores -->
              <div class="scores">
                <table class="results table-striped table-bordered table-sm align-middle" aria-label="Results table">
                  <thead class="table-light">
                    <tr>
                      <th scope="col" class="medium">SUBJECTS</th>
                      <th scope="col">1st Test (20%)</th>
                      <th scope="col">2nd Test (20%)</th>
                      <th scope="col">Exam (60%)</th>
                      <th scope="col">Total Mark</th>
                      <th scope="col">1st Term</th>
                      <th scope="col">2nd Term</th>
                      <th scope="col">3rd Term</th>
                      <th scope="col">Total</th>
                      <th scope="col">Average</th>
                      <th scope="col">Position</th>
                      <th scope="col">Teacher's Remarks</th>
                      <th scope="col">Sign</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($subjects as $sub):
                      $rowTest1  = $scores[$sub]['test1'] ?? '';
                      $rowTest2  = $scores[$sub]['test2'] ?? '';
                      $rowExam   = $scores[$sub]['exam'] ?? '';
                      $rowTotal  = $scores[$sub]['total'] ?? '';
                      $rowT1     = $scores[$sub]['term1'] ?? '';
                      $rowT2     = $scores[$sub]['term2'] ?? '';
                      $rowT3     = $scores[$sub]['term3'] ?? '';
                      $rowGTotal = $scores[$sub]['grand_total'] ?? '';
                      $rowAvg    = $scores[$sub]['average'] ?? '';
                      $rowPos    = $scores[$sub]['position'] ?? '';
                      $rowRemark = $scores[$sub]['remark'] ?? '';
                    ?>
                      <tr>
                        <td class="subject"><?= htmlspecialchars($sub) ?></td>
                        <td><?= $rowTest1 !== '' ? htmlspecialchars($rowTest1) : '-' ?></td>
                        <td><?= $rowTest2 !== '' ? htmlspecialchars($rowTest2) : '-' ?></td>
                        <td><?= $rowExam !== '' ? htmlspecialchars($rowExam) : '-' ?></td>
                        <td><?= is_numeric($rowTotal) ? htmlspecialchars($rowTotal) : '-' ?></td>
                        <td><?= is_numeric($rowT1) ? htmlspecialchars($rowT1) : '-' ?></td>
                        <td><?= is_numeric($rowT2) ? htmlspecialchars($rowT2) : '-' ?></td>
                        <td><?= is_numeric($rowT3) ? htmlspecialchars($rowT3) : '-' ?></td>
                        <td><?= is_numeric($rowGTotal) ? htmlspecialchars($rowGTotal) : '-' ?></td>
                        <td><?= is_numeric($rowAvg) ? htmlspecialchars($rowAvg) : '-' ?></td>
                        <td><?= $rowPos !== '' ? htmlspecialchars($rowPos) : '-' ?></td>
                        <td class="text-left"><?= $rowRemark !== '' ? htmlspecialchars($rowRemark) : '-' ?></td>
                        <td></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div><!-- /.table-responsive -->
              <!-- RIGHT: Skills & Behaviour panel — must be a sibling of .scores -->
              <div class="panel">
                <div class="box">
                  <h4>SKILL</h4>
                  <table class="ratings">
                    <thead>
                      <tr>
                        <th style="width:50%;">Skill</th>
                        <th style="width:50%;text-align:center">5 4 3 2 1</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php foreach ($skills as $i => $skill): ?>
                        <tr>
                          <td><?= htmlspecialchars($skill) ?></td>
                          <td style="text-align:center;">
                            <?php for ($r = 5; $r >= 1; $r--): ?>
                              <span style="display:inline-block;width:18px;height:18px;border:1px solid #333;margin:0 3px;<?php if (!empty($skill_ratings[$i]) && $skill_ratings[$i] == $r) echo 'background:#333;color:#fff;'; ?>"></span>
                            <?php endfor; ?>
                          </td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>

                <div class="box">
                  <h4>BEHAVIOUR</h4>
                  <table class="ratings">
                    <thead>
                      <tr>
                        <th style="width:50%;">Behaviour</th>
                        <th style="width:50%;text-align:center">5 4 3 2 1</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php foreach ($behaviours as $i => $b): ?>
                        <tr>
                          <td><?= htmlspecialchars($b) ?></td>
                          <td style="text-align:center;">
                            <?php for ($r = 5; $r >= 1; $r--): ?>
                              <span style="display:inline-block;width:18px;height:18px;border:1px solid #333;margin:0 3px;<?php if (!empty($behaviour_ratings[$i]) && $behaviour_ratings[$i] == $r) echo 'background:#333;color:#fff;'; ?>"></span>
                            <?php endfor; ?>
                          </td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>

                <div class="box">
                  <strong>KEY TO RATINGS</strong>
                  <ol style="margin:4px 0 0 16px; padding:0; font-size:12px;">
                    <li>Maintains an excellent degree of observable traits</li>
                    <li>Maintains high level of observable traits</li>
                    <li>Acceptable level of observable traits</li>
                    <li>Shows minimal regard for observable traits</li>
                    <li>Has no regard for the observable</li>
                  </ol>
                </div>
              </div>

            </div><!-- /.main -->
          </div><!-- /.meta -->
        </div> <!-- sheet -->
      </div> <!-- table-responsive -->

<?php


// ---------- Teacher summary & date ----------

// Initialize
$displaySummary = 'No teacher summary available.';
$dateValue = '';

// If All Terms selected -> use teacher_all_terms_remark (most recent non-empty)
if ($allTermsSelected) {
    $sql = "SELECT teacher_all_terms_remark AS remark,
                   COALESCE(updated_at, created_at, NOW()) AS date_value
            FROM results
            WHERE student_id = ? 
              AND session = ? 
              AND COALESCE(teacher_all_terms_remark, '') <> ''
            ORDER BY COALESCE(updated_at, created_at) DESC
            LIMIT 1";
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param('ss', $student_id, $session);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($r = $res->fetch_assoc()) {
            $displaySummary = trim($r['remark'] ?? '') ?: $displaySummary;
            $dateValue = $r['date_value'] ?? '';
        }
        $stmt->close();
    }
}
 else {
    // Specific term selected -> use teacher_summary for that term
    $termForSummary = $term;

    $sql = "SELECT teacher_summary AS remark, updated_at
            FROM results
            WHERE student_id = ? AND session = ? AND term = ?
            ORDER BY COALESCE(updated_at, created_at) DESC
            LIMIT 1";
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param('sss', $student_id, $session, $termForSummary);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($r = $res->fetch_assoc()) {
            $displaySummary = trim($r['remark'] ?? '') ?: $displaySummary;
            $dateValue = $r['updated_at'] ?? $r['created_at'] ?? '';
        }
        $stmt->close();
    }
}

// Format date for display (12-hour format): e.g. 3 Oct, 2025 12:40 AM
if (!empty($dateValue)) {
    $dateValue = date('j M, Y', strtotime($dateValue));
}
?>

      <div class="meta-row w-100 justify-content-end">
        <div>
          <div><strong>Grand Total: <span class="value"><?= htmlspecialchars($grandTotal) ?></span></strong></div>
          <div><strong>Average: <span class="value"><?= htmlspecialchars($averageTotal) ?></span></strong></div>
        </div>
      </div>
    <div class="form-teacher mt-4 meta-row">
          <div>FORM TEACHER SUMMARY</div>
              <div class="value"><?php echo (htmlspecialchars($displaySummary)) ?></div>
          <div>Date</div>
              <div class="value"><?php echo (htmlspecialchars($dateValue)); ?></div>
    </div>
    <div class="principal mt-4 meta-row">
          <div>PRINCIPAL'S REMARKS</div>
              <div class="value"></div>
    </div>
        <div class="meta-row">
          <div>DATE</div>
              <div class="value"></div>
        </div>
    </div>
    </div>
  </div>
</body>

</html>
<?php include 'assets/inc/footer.php'; ?>