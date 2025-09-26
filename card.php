<?php
include 'db_connect.php';
error_reporting(0);
session_start();

// Example: student logs in and we store their ID in session
$student_id = $_SESSION['student_id'] ?? '';

if (!empty($student_id)) {
    $sql = "SELECT s.name, c.class_name
            FROM jss2_students_records s
            JOIN classes c ON s.class_id = c.class_id
            WHERE s.student_id = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $student_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        $student_name = $row['name'];
        $class_name   = $row['class_name'];
    } else {
        $student_name = "Unknown";
        $class_name   = "Not Assigned";
    }
} else {
    $student_name = "Guest";
    $class_name   = "N/A";
}

//Number of subjects
$result = $conn->query("SELECT COUNT(*) AS total_subjects FROM  jss2_subjects");
$row = $result -> fetch_assoc();
$total_subjects = $row['total_subjects'];
?>
