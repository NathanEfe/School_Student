<?php
include 'db_connect.php';
session_start();

$student_id = $_SESSION['student_id'] ?? '';

if (!empty($student_id)) {

$sql = "SELECT s.name, s.date_of_birth
        FROM jss2_students_records s
        WHERE s.student_id = ?
        LIMIT 1";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $student_id);
    $stmt->execute();
    $result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    $student_name = $row['name'];
    
    // Calculate Age
    $dob = new DateTime($row['date_of_birth']);
    $today = new DateTime();
    $age = $today->diff($dob)->y;  // gives age in years
} else {
    $student_name = "Unknown";
    $class_name   = "Not Assigned";
    $session_name = "-";
    $term_name    = "-";
    $age = "-";
}
    
}
?>
