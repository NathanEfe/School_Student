<?php
session_start();
include 'db_connect.php';

if (!isset($_GET['reference'])) {
    die("Invalid request.");
}

$reference = $_GET['reference'];

// Fetch payment by reference
$stmt = $conn->prepare("SELECT * FROM student_payments WHERE reference = ? LIMIT 1");
$stmt->bind_param("s", $reference);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Payment not found.");
}

$payment = $result->fetch_assoc();


$student_id = $_SESSION['student_id'];
//fetch students details to add picture
$stmt2 = $conn->prepare("SELECT * FROM jss2_students_records WHERE student_id = ?");
$stmt2->bind_param("s", $student_id);
$stmt2->execute();
$result2 = $stmt2->get_result();
$user = $result2->fetch_assoc();
$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Payment Receipt</title>
    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
    <style>
        body {
            padding: 30px;
            background: #f9f9f9;
        }
        .receipt {
            max-width: 700px;
            margin: auto;
            border: 1px solid #ccc;
            padding: 30px;
            background: #fff;
            position: relative;
        }
        .receipt h2 {
            text-align: center;
            margin-top: 10px;
            margin-bottom: 20px;
        }
        .logo {
            text-align: center;
        }

        .details p {
            margin: 5px 0;
            font-size: 15px;
        }
        /* Watermark */
        .watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            width: 400px;
            opacity: 0.08;
            transform: translate(-50%, -50%);
            z-index: 0;
        }
        .content {
            position: relative;
            z-index: 1;
        }
    </style>
</head>
<body onload="window.print()">

<div class="receipt">
    <!-- Watermark -->
    <img src="assets/img/delsulogo.jpg" class="watermark">

    <div class="content">
        <!-- Logo -->
        <div class="logo">
            <img src="assets/img/delsulogo.jpg" alt="School Logo">
        </div>

        <h2>Payment Receipt</h2>
        <hr>
        <div class="details">
            <img src="<?= !empty($user['profile_picture']) ? htmlspecialchars($user['profile_picture']) : './assets/images/user/avatar-2.jpg' ?>" alt="Profile Picture" class="w-100" id="profilePic" width="100" height="100">
            <p><strong>Student ID:</strong> <?php echo htmlspecialchars($payment['student_id']); ?></p>
            <p><strong>Student Name:</strong> <?php echo htmlspecialchars($user['name']); ?></p>
            <p><strong>Item:</strong> <?php echo htmlspecialchars($payment['item']); ?></p>
            <p><strong>Reference:</strong> <?php echo htmlspecialchars($payment['reference']); ?></p>
            <p><strong>Email:</strong> <?php echo htmlspecialchars($payment['email']); ?></p>
            <p><strong>Amount:</strong> ₦<?php echo number_format($payment['amount'], 2); ?></p>
            <p><strong>Session:</strong> <?php echo htmlspecialchars($payment['session']); ?></p>
            <p><strong>Term:</strong> <?php echo htmlspecialchars($payment['term']); ?></p>
            <p><strong>Status:</strong> <?php echo ucfirst($payment['status']); ?></p>
            <p><strong>Date:</strong> <?php echo date("j M, Y h:i A", strtotime($payment['created_at'])); ?></p>
        </div>
        <hr>
        <p style="text-align:center; font-style: italic;">Thank you for your payment.</p>
    </div>
</div>

</body>
</html>