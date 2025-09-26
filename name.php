<?php
include ('db_connect.php');

// Get logged in student ID from session
$student_id = $_SESSION['student_id'] ?? null;
$student_name = "";

// Fetch student name if logged in
if ($student_id) {
    $result = $conn->query("SELECT name FROM jss2_students_records WHERE student_id = '$student_id'");
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $student_name = $row['name'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <style>
    .name-card {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 10px 20px;
        margin-bottom: 20px;
        box-shadow: 5px 5px 20px #ccc;
        border-radius: 12px;
        padding: 30px;
    }
</style>
</head>
<body>
  
<div class="card name-card mt-4">
    <span class="card-text">Welcome Back, <?= $student_name; ?></span>
    <span class="card-text">Date: <?= date('l, F j, Y') ?></span>
</div>
  
</body>
</html>




