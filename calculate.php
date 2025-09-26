
<?php
// Calculate number of students in class for this session and term
$numInClass = 0;
$numSql = "SELECT s.student_id
           FROM jss2_students_records s
           WHERE s.class_id = ?
           ORDER BY s.student_id ASC";
$numStmt = $conn->prepare($numSql);
$numStmt->bind_param("s", $class_id);
$numStmt->execute();
$numRes = $numStmt->get_result();
$numInClass = $numRes->num_rows;

$studentNumbers = [];
while ($row = $numRes->fetch_assoc()) {
    $studentNumbers[] = $row['student_id'];
}

//Display current position from array
$currentStudentPosition = array_search($student_id, $studentNumbers);
if ($currentStudentPosition !== false) {
    $currentStudentPosition++; 
}

//Calculate Absent
$timesAbsent = 0;
$absentSql = "SELECT COUNT(*) AS absent_count
              FROM attendance
              WHERE student_id = ? AND class_id = ? AND status = 'Absent'";
$absentStmt = $conn->prepare($absentSql);
$absentStmt->bind_param("ss", $student_id, $class_id);
$absentStmt->execute();
$absentRes = $absentStmt->get_result();
if ($row = $absentRes->fetch_assoc()) {
    $timesAbsent = $row['absent_count'];
}
?>