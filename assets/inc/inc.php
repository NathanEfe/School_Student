<?php  
// session_start();
error_reporting(0);
include(__DIR__ . '/../../db_connect.php');

$student_id = $_SESSION['student_id'];

$stmt = $conn->prepare("SELECT * FROM jss2_students_records WHERE student_id = ?");
$stmt->bind_param("s", $student_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

$stmt->close();
$conn->close();
?>