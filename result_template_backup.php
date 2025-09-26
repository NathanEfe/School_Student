<?php 
session_start();
if (!isset($_SESSION["student_id"])) {
    header("Location: login/login.php");
    exit;
}
include 'assets/inc/header.php';?>
<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include 'db_connect.php';

$student_id = $_POST['student_id'] ?? '';
$term       = trim($_POST['term'] ?? '');
$session    = trim($_POST['session'] ?? '');
$class_id   = trim($_POST['class_id'] ?? '');

$allTermsSelected = $term === '' || in_array(strtolower($term), ['all','all terms']);


if (!empty($student_id)) {
  $sql = "SELECT s.name, s.gender, s.date_of_birth, c.class_name, s.student_id, s.class_id
          FROM jss2_students_records s
          JOIN classes c ON s.class_id = c.class_id
          WHERE s.student_id = ?";

  $stmt = $conn->prepare($sql);
  $stmt->bind_param("s", $student_id);
  $stmt->execute();
  $result = $stmt->get_result();

  if ($result->num_rows > 0) {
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
  } else {
    die("Student not found.");
  }
} else {
  die("No student ID provided.");
}

// Fetch subjects
$subjects = [];
$subRes = $conn->query("SELECT subject_name FROM jss2_subjects ORDER BY id");
while ($subRow = $subRes->fetch_assoc()) {
  $subjects[] = $subRow['subject_name'];
}

// Init scores
$scores = [];
foreach ($subjects as $s) {
  $scores[$s] = [
    'test1' => '',
    'test2' => '',
    'exam'  => '',
    'total' => '',
    'term1' => '',
    'term2' => '',
    'term3' => '',
    'grand_total' => '',
    'average' => '',
    'position' => '',
    'remark' => ''
  ];
}

// // Subject results
// if ($allTermsSelected) {
//     $sql = "SELECT sub.subject_name, r.term, r.first_ca, r.second_ca, r.exam, r.total, r.grade
//             FROM results r
//             JOIN jss2_subjects sub ON r.subject = sub.id
//             WHERE r.student_id = ? AND r.session = ?
//             ORDER BY sub.id, FIELD(r.term,'1st','2nd','3rd')";
//     $stmt = $conn->prepare($sql);
//     $stmt->bind_param("ss", $student_id, $session);
// } else {
//     $sql = "SELECT sub.subject_name, r.term, r.first_ca, r.second_ca, r.exam, r.total, r.grade
//             FROM results r
//             JOIN jss2_subjects sub ON r.subject = sub.id
//             WHERE r.student_id = ? AND r.session = ? AND r.term = ?
//             ORDER BY sub.id";
//     $stmt = $conn->prepare($sql);
//     $stmt->bind_param("sss", $student_id, $session, $term);
// }
// $stmt->execute();
// $res = $stmt->get_result();


// while ($row = $res->fetch_assoc()) {
//     $subName = $row['subject_name'];
// $termRaw = strtolower($row['term']);

//     if (isset($scores[$subName])) {
// $termRaw = strtolower($row['term']);
// if (preg_match('/1\b|first/', $termRaw)) { $scores[$subName]['term1'] = (int)$row['total']; }
// elseif (preg_match('/2\b|second/', $termRaw)) { $scores[$subName]['term2'] = (int)$row['total']; }
// elseif (preg_match('/3\b|third/', $termRaw)) { $scores[$subName]['term3'] = (int)$row['total']; }

//         // Build grand total & average
//         $termTotals = array_filter([
//             $scores[$subName]['term1'],
//             $scores[$subName]['term2'],
//             $scores[$subName]['term3']
//         ]);

//         $scores[$subName]['grand_total'] = array_sum($termTotals);
//         $scores[$subName]['average'] = count($termTotals) > 0 ? round($scores[$subName]['grand_total'] / count($termTotals), 2) : '-';

//         // Add teacher's remark (for All Terms only)
// if ($allTermsSelected) {
//     if (is_numeric($scores[$subName]['average'])) {
//         $scores[$subName]['remark'] = $scores[$subName]['average'] >= 40 ? 'Pass' : 'Fail';
//     }
//   }
//     }
// }



// Skills & behaviour (you can store ratings 5..1)
// $skills = ['Handwriting', 'Fluency', 'Games', 'Sports', 'Gymnastics', 'Drawing & Painting', 'Crafts', 'Musical Skills'];
// $behaviours = [
//   'Attendance at Class',
//   'Punctuality',
//   'Reliability',
//   'Neatness',
//   'Politeness',
//   'Honesty',
//   'Relationship with Staff',
//   'Relationship with other Students',
//   'Self Control',
//   'Spirit of Co-operation',
//   'Sense of Responsibility',
//   'Attentiveness',
//   'Initiative',
//   'Organisational Ability',
//   'Perseverance'
// ];
// $skill_ratings = array_fill(0, count($skills), 0); // fill with actual values 5..1
// $behaviour_ratings = array_fill(0, count($behaviours), 0);

//Calculate position for a subject for a term
foreach ($subjects as $sub) {
  // Fetch all totals for this subject in the same class, term, session
  if($allTermsSelected){
      $posSql = "SELECT s.student_id, SUM(r.total) AS subject_sum
           FROM results r
           JOIN jss2_students_records s ON r.student_id = s.student_id
           WHERE r.subject = (SELECT id FROM jss2_subjects WHERE subject_name = ?)
             AND r.session = ?
             AND s.class_id = ?
           GROUP BY s.student_id
           ORDER BY subject_sum DESC";

$posStmt = $conn->prepare($posSql);
$posStmt->bind_param("sss", $sub, $session, $class_id);

  }else {
    // posSql for single term (4 placeholders)
$posSql = "SELECT r.total
           FROM results r
           JOIN jss2_students_records s ON r.student_id = s.student_id
           WHERE r.subject = (SELECT id FROM jss2_subjects WHERE subject_name = ?)
             AND s.class_id = (SELECT class_id FROM jss2_students_records WHERE student_id = ?)
             AND r.term = ?
             AND r.session = ?
           ORDER BY r.total DESC";

$posStmt = $conn->prepare($posSql);
$posStmt->bind_param("ssss", $sub, $student_id, $term, $session);

  }

  
  // $posStmt = $conn->prepare($posSql);
  // $posStmt->bind_param("ssss", $sub, $student_id, $term, $session);
  $posStmt->execute();
  $posRes = $posStmt->get_result();

$position = 1;
$lastTotal = null;
$sameRankCount = 0;

while ($r = $posRes->fetch_assoc()) {
    $compareVal = $r['subject_sum'] ?? $r['total'] ?? null;

    if ($lastTotal !== null && $compareVal < $lastTotal) {
        $position += $sameRankCount + 1;
        $sameRankCount = 0;
    } elseif ($lastTotal !== null && $compareVal == $lastTotal) {
        $sameRankCount++;
    }

    $studentTotal = $allTermsSelected 
        ? ($scores[$sub]['grand_total'] ?? null) 
        : ($scores[$sub]['total'] ?? null);

    if ($studentTotal !== null && $compareVal == $studentTotal) {
        $scores[$sub]['position'] = $position;
        break;
    }

    $lastTotal = $compareVal;
}

}

//Add suffix to position
foreach ($subjects as $sub) {
  if (!empty($scores[$sub]['position'])) {
    $pos = $scores[$sub]['position'];
    $suffix = 'th';
    if ($pos % 10 == 1 && $pos % 100 != 11) {
      $suffix = 'st';
    } elseif ($pos % 10 == 2 && $pos % 100 != 12) {
      $suffix = 'nd';
    } elseif ($pos % 10 == 3 && $pos % 100 != 13) {
      $suffix = 'rd';
    }
    $scores[$sub]['position'] = $pos . $suffix;
  }
}


//Debug before check
// if ($class_id === 'Unknown' || empty($class_id)) {
//     die("Class ID is missing. Cannot calculate overall position.");
// }


// ---------- Calculate the OverallPosition ----------
$overallPosition = '-';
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

// Fill scores array. For All Terms we store term1/2/3 and also copy the tests/exam/total of the 3rd term into test1/test2/exam/total for display.
while ($row = $res->fetch_assoc()) {
    $subName = $row['subject_name'];
    $termRaw = strtolower($row['term'] ?? '');

    if (!isset($scores[$subName])) continue;

    if ($allTermsSelected) {
        // map the term totals
        if (preg_match('/(^|\D)1(\D|$)|first/', $termRaw)) {
            $scores[$subName]['term1'] = is_numeric($row['total']) ? (float)$row['total'] : $scores[$subName]['term1'];
        } elseif (preg_match('/(^|\D)2(\D|$)|second/', $termRaw)) {
            $scores[$subName]['term2'] = is_numeric($row['total']) ? (float)$row['total'] : $scores[$subName]['term2'];
        } elseif (preg_match('/(^|\D)3(\D|$)|third/', $termRaw)) {
            // store third term total and also show its tests/exam as the "term's" test/exam columns
            $scores[$subName]['term3'] = is_numeric($row['total']) ? (float)$row['total'] : $scores[$subName]['term3'];

            // copy third-term test/exam into the display test fields
            $scores[$subName]['test1'] = $row['first_ca'] ?? $scores[$subName]['test1'];
            $scores[$subName]['test2'] = $row['second_ca'] ?? $scores[$subName]['test2'];
            $scores[$subName]['exam']  = $row['exam'] ?? $scores[$subName]['exam'];
            $scores[$subName]['total'] = is_numeric($row['total']) ? (float)$row['total'] : $scores[$subName]['total'];
            $scores[$subName]['remark'] = isset($row['grade']) ? $row['grade'] : $scores[$subName]['grade'];

        } else {
            // unknown term string — ignore or log
        }

        // optionally keep grade per term if you want (not used for Pass/Fail here)
        // $scores[$subName]['grades'][] = $row['grade'] ?? null;

    } else {
        // single term: show tests/exam/total only for the chosen term
        $scores[$subName]['test1'] = $row['first_ca'] ?? $scores[$subName]['test1'];
        $scores[$subName]['test2'] = $row['second_ca'] ?? $scores[$subName]['test2'];
        $scores[$subName]['exam']  = $row['exam'] ?? $scores[$subName]['exam'];
        $scores[$subName]['total'] = is_numeric($row['total']) ? (float)$row['total'] : $scores[$subName]['total'];
        $scores[$subName]['remark'] = $row['grade'] ?? '';

        // leave term1/term2/term3 empty
    }

    // Recalculate grand_total & average for that subject (works whether terms are present or not)
    $termTotals = array_filter([
        $scores[$subName]['term1'],
        $scores[$subName]['term2'],
        $scores[$subName]['term3']
    ], 'is_numeric');

    $scores[$subName]['grand_total'] = count($termTotals) ? array_sum($termTotals) : null;
    $scores[$subName]['average'] = count($termTotals) ? round($scores[$subName]['grand_total'] / count($termTotals), 2) : null;
}

// Add teacher remark (Pass/Fail) only when All Terms is selected, based on average >= 40
foreach ($subjects as $sub) {
    if ($allTermsSelected) {
        if (is_numeric($scores[$sub]['average'])) {
            $scores[$sub]['remark'] = $scores[$sub]['average'] >= 40 ? 'Pass' : 'Fail';
        } 
        // else {
        //     $scores[$sub]['remark'] = ''; // no data
        // }
    } else {
        $scores[$sub]['remark'] = ''; // single-term: empty (you can change to use $scores[$sub]['total'] if you want)
    }
}

// ----------------- Calculate per-subject position -----------------
foreach ($subjects as $sub) {
    if ($allTermsSelected) {
        // compare SUM(r.total) across students for this subject (all terms)
        $posSql = "
            SELECT s.student_id, SUM(r.total) AS subject_sum
            FROM results r
            JOIN jss2_students_records s ON r.student_id = s.student_id
            WHERE r.subject = (SELECT id FROM jss2_subjects WHERE subject_name = ?)
              AND r.session = ?
              AND s.class_id = ?
            GROUP BY s.student_id
            ORDER BY subject_sum DESC";
        $posStmt = $conn->prepare($posSql);
        $posStmt->bind_param("sss", $sub, $session, $class_id);
    } else {
        // single-term: compare r.total for that term
        $posSql = "
            SELECT s.student_id, r.total
            FROM results r
            JOIN jss2_students_records s ON r.student_id = s.student_id
            WHERE r.subject = (SELECT id FROM jss2_subjects WHERE subject_name = ?)
              AND r.term = ?
              AND r.session = ?
              AND s.class_id = ?
            ORDER BY r.total DESC";
        $posStmt = $conn->prepare($posSql);
        $posStmt->bind_param("ssss", $sub, $term, $session, $class_id);
    }

    $posStmt->execute();
    $posRes = $posStmt->get_result();

    $position = 1;
    $lastTotal = null;
    $sameRankCount = 0;

    while ($r = $posRes->fetch_assoc()) {
        $compareVal = $r['subject_sum'] ?? $r['total'] ?? null;
        if (!is_numeric($compareVal)) {
            // skip non numeric rows
            $lastTotal = $lastTotal; // no-op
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

    // make sure stmt closed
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
// Use consistent alias "avg_score" so PHP can read it the same way in both queries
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
    $avg = (float)($row['avg_score'] ?? 0);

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

// add suffix to overallPosition
if (is_numeric($overallPosition)) {
    $pos = (int)$overallPosition;
    $suffix = 'th';
    if ($pos % 10 == 1 && $pos % 100 != 11) $suffix = 'st';
    elseif ($pos % 10 == 2 && $pos % 100 != 12) $suffix = 'nd';
    elseif ($pos % 10 == 3 && $pos % 100 != 13) $suffix = 'rd';
    $overallPosition = $pos . $suffix;
}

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

//Calculate number in class and times absent
include 'calculate.php';

?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8" />
  <title>Student Result - Broad Sheet</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link rel="stylesheet" href="result_template.css">
</head>
<body>
  
  <h3 class="mb-4">View Result</h3>
  <div class="card">
    <div class="card-header bg-primary text-white"> Result for <?= htmlspecialchars($student['name']) ?>, Class: <?= htmlspecialchars($student['class_name']) ?>, <?= htmlspecialchars($session) ?> Session, <?= htmlspecialchars($term) ?> Term </div>
    <div class="card-body">
  <div class="sheet">
    <!-- LETTERHEAD -->
    <div class="letterhead">
      <div class="school-title">DELTA STATE UNIVERSITY SECONDARY SCHOOL</div>

      <div class="school-sub">P.M.B. 1, ABRAKA - NIGERIA</div>
      <!-- centered logo -->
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

      <!-- <div class="meta-row">
         <div class="label">Next Term Begins</div>
      <div class="value"><?= htmlspecialchars($student['next_term_begins']) ?></div>
      <div class="label">No of Times Sch. Opened</div>
      <div class="value"><?= htmlspecialchars($student['times_school_opened']) ?></div>
    </div>
      </div> -->

      <!-- MAIN TABLE AREA -->
      <div class="main">
        <!-- LEFT: Results table -->
        <div class="scores">
          <table class="results" aria-label="Results table">
            <thead>
              <tr>
                <th class="medium">SUBJECTS</th>

                <!-- Example top small columns for term tests / exam / total columns -->
                <th class="">1st Test (20%)</th>
                <th class="">2nd Test (20%)</th>
                <th class="">Exam (60%)</th>
                <th class="">Total Mark</th>

                <th class="">1st Term</th>
                <th class="">2nd Term</th>
                <th class="">3rd Term</th>

                <th class="">Total</th>
                <th class="">Average</th>
                <th class="">Position</th>
                <th class="">Teacher's Remarks</th>
                <th class="">Sign</th>
              </tr>
            </thead>

            <tbody>
              <?php foreach ($subjects as $sub): ?>
                <tr>
                  <td class="subject"><?= htmlspecialchars($sub) ?></td>
                  <td><?= htmlspecialchars($scores[$sub]['test1'] ?? '') ?></td>
                  <td><?= htmlspecialchars($scores[$sub]['test2'] ?? '') ?></td>
                  <td><?= htmlspecialchars($scores[$sub]['exam'] ?? '') ?></td>
                  <td><?= htmlspecialchars($scores[$sub]['total'] ?? '') ?></td>
                  <td><?= htmlspecialchars($scores[$sub]['term1'] ?? '') ?></td>
                  <td><?= htmlspecialchars($scores[$sub]['term2'] ?? '') ?></td>
                  <td><?= htmlspecialchars($scores[$sub]['term3'] ?? '') ?></td>
                  <td><?= htmlspecialchars($scores[$sub]['grand_total'] ?? '') ?></td>
                  <td><?= htmlspecialchars($scores[$sub]['average'] ?? '') ?></td>
                  <td><?= htmlspecialchars($scores[$sub]['position'] ?? '') ?></td>
                  <td class="text-left"><?= htmlspecialchars($scores[$sub]['remark'] ?? '') ?></td>
                  <td></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <!-- RIGHT: Skills & Behaviour panel -->
        <!-- <div class="panel">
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
                    <td style="text-align:center; ">
                      <!-- show rating boxes, fill by comparing $skill_ratings[$i] -->
                      <?php for ($r = 5; $r >= 1; $r--): ?>
                        <span style="display:inline-block;width:18px;height:18px;border:1px solid #333;margin:0 3px;<?php if (!empty($skill_ratings[$i]) && $skill_ratings[$i] == $r) echo 'background:#333;color:#fff;'; ?>"></span>
                      <?php endfor; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div> -->
<!-- 
          <div class="box">
            <h4>BEHAVIOUR</h4>
            <table class="ratings">
              <thead>
                <tr>
                  <th style="width:50%;">Behaviour</th>
                  <th style="text-align:center" style="width:50%;">5 4 3 2 1</th>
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
      </div>
 -->

    </div>
  </div>
        <!-- BOTTOM: totals, summary, signatures -->
      <div class="bottom">
        <div class="">
          <div><strong>Grand Total: ________<?=htmlspecialchars($grandTotal)?>_________________</strong> </div>
          <div><strong>Average: ___________<?=htmlspecialchars($averageTotal)?>______________</strong> </div>

          <!-- <div style="margin-top:10px;"><strong>FORM TEACHER'S SUMMARY</strong></div>
          <div class="summary"></div>

          <div class="foot-line">
            <div style="display:flex;gap:40px;">
              <div>Sign: _________________________</div>
              <div>Date: ____ / ____ / ______</div>
            </div>
          </div> -->
        </div>

        <div class="">
          <!-- <div style="margin-bottom:18px;"><strong>PRINCIPAL'S REMARKS</strong></div>
          <div class="summary"></div>
          <div style="margin-top:12px;">Sign: ______________________</div>
          <div>Date: ____ / ____ / ______</div> -->
        </div>
      </div>
   </div>
  </div>
</body>

</html>

<?php include 'assets/inc/footer.php';?>