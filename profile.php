<?php 
session_start();
if (!isset($_SESSION["student_id"])) {
    header("Location: login/login.php");
    exit;
}
include('assets/inc/header.php');

?>


<?php

include('db_connect.php');

$student_id = $_SESSION['student_id'];

$stmt = $conn->prepare("SELECT * FROM jss2_students_records WHERE student_id = ?");
$stmt->bind_param("s", $student_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

//get class name 
$class_id = $user['class_id'] ?? '';
$class_name = '';
if ($class_id) {
    $stmt2 = $conn->prepare("SELECT class_name FROM classes WHERE class_id = ?");
    $stmt2->bind_param("s", $class_id);
    $stmt2->execute();
    $result2 = $stmt2->get_result();
    if ($row2 = $result2->fetch_assoc()) {
        $class_name = $row2['class_name'];
    }
    $stmt2->close();
}
// ...existing code...
$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
      <meta charset="UTF-8">
      <meta name="viewport" content="width=device-width, initial-scale=1.0">
      <title>My Profile</title>
</head>
<body>
      <h1>My Profile</h1>
      <div class="card mb-4 shadow-sm w-100">
  <div class="card-body">
    <!-- Profile Picture -->
    <img src="<?= !empty($user['profile_picture']) ? htmlspecialchars($user['profile_picture']) : './assets/images/user/avatar-2.jpg' ?>" alt="Profile Picture" class="rounded-circle mb-3" width="100" height="100" style="border-radius: 50%;">

    <!-- Full Name -->
    <h5 class="card-title mb-1">
      Full Name : <?php echo htmlspecialchars($user['name']) ?>
    </h5>
    <!-- ID -->
    <p class="card-title mb-1">
      Student ID : <?php echo $_SESSION['student_id']; ?>
</p>
    <!-- Classs -->
    <p class="mb-1"><strong>Class:</strong> <?= htmlspecialchars($class_name) ?></p>

    <!-- Status -->
    <p class="mb-0">
      <strong>Status:</strong>
      <span class="badge bg-success" id="settings">Active</span>
    </p>
  </div>
</div>

<div class="card mb-4 shadow-sm">
  <div class="card-header bg-info text-white d-flex justify-content-between align-items-center">
    <strong>Profile</strong>
  </div>

  <div class="card-body">
  <form id="profileForm" enctype="multipart/form-data">
      <!-- Profile Picture Upload -->
      <div class="text-center mb-4">
        <img src="<?= !empty($user['profile_picture']) ? htmlspecialchars($user['profile_picture']) : './assets/images/user/avatar-2.jpg' ?>" alt="Profile Picture" class="rounded-circle mb-2" id="profilePic" width="100" height="100" style="border-radius: 50%;">
      </div>

      <div class="row mb-3">
        <div class="col-md-6">
          <label for="editFullName" class="form-label">Full Name</label>
          <input type="text" class="form-control" name="full_name" id="editFullName" value="<?= htmlspecialchars($user['name'] ?? '') ?>" readonly>
        </div>
        <div class="col-md-6">
          <label for="editEmail" class="form-label">Student ID</label>
          <input type="email" class="form-control" id="student_id" name="student_id" value="<?= htmlspecialchars($user['student_id'] ?? '') ?>"  readonly>
        </div>
      </div>

      <div class="mb-3">
        <label for="editPhone" class="form-label">Student Class</label>
        <input type="tel" class="form-control" name="class" id="class" value="<?= htmlspecialchars($class_name ?? '') ?>" readonly>
      </div>

      <div class="mb-3">
        <label for="editAddress" class="form-label">Address</label>
        <textarea class="form-control" name="address" id="editAddress" rows="2" readonly ><?= htmlspecialchars($user['address'] ?? '') ?></textarea>
      </div>
    </form>
  </div>
</div>

<div class="card mb-4 shadow-sm">
  <div class="card-header bg-primary text-white">
    <strong>Personal Information</strong>
  </div>
  <div class="card-body">
    <form>
      <div class="row mb-3">
        <div class="col-md-6">
          <label for="firstName" class="form-label">Full Name</label>
          <input type="text" class="form-control" name="full_name" id="FullName" value="<?= htmlspecialchars($user['name'] ?? '') ?>" readonly>
        </div>
      </div>

      <div class="row mb-3">
        <div class="col-md-6">
          <label for="dob" class="form-label">Date of Birth</label>
          <input type="date" class="form-control" id="dob" name="date_of_birth" value="<?= htmlspecialchars($user['date_of_birth'] ?? '') ?>" readonly>
        </div>

        <div class="col-md-6">
        <label for="gender" class="form-label">Gender</label>
        <input type="text" name="gender" id="gender" class="form-control" value="<?=htmlspecialchars($user['gender'])?>" readonly>
      </div>
      </div>
      <div class="row mb-3">
        <div class="col-md-6">
          <label for="firstName" class="form-label">Parent's Name</label>
          <input type="text" class="form-control" name="parents_name" id="parents_name" value="<?= htmlspecialchars($user['parent_name'] ?? '') ?>" readonly>
        </div>
      </div>
      <div class="row mb-3">
        <div class="col-md-6">
          <label for="firstName" class="form-label">Parents Phone Number</label>
          <input type="text" class="form-control" name="parents_number" id="parents_number" value="<?= htmlspecialchars($user['mobile_number'] ?? '') ?>" readonly>
        </div>
      </div>
      <div class="row mb-3">
        <div class="col-md-6">
          <label for="email" class="form-label">Parents Email Address</label>
          <input type="email" class="form-control" name="parents_email" id="parents_email" value="<?= htmlspecialchars($user['email'] ?? '') ?>" readonly>
        </div>
      </div>
    </form>
  </div>
</div>

<div class="card mb-4 shadow-sm" id="change_password">
  <div class="card-header bg-warning text-dark">
    <strong>Change Password</strong>
  </div>
  <div class="card-body">
    <form method="POST" action="change_password.php">
      <div class="mb-3">
        <label for="currentPassword" class="form-label">Current Password</label>
        <div class="input-group">
          <input type="password" class="form-control" id="currentPassword" name="current_password">
          <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('currentPassword', this)">
            Show
          </button>
        </div>
      </div>

      <div class="mb-3">
        <label for="newPassword" class="form-label">New Password</label>
        <div class="input-group">
          <input type="password" class="form-control" id="newPassword" oninput="checkStrength(this.value)" name="new_password" >
          <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('newPassword', this)">
            Show
          </button>
        </div>
        <!-- Password strength meter -->
        <div class="progress mt-2" style="height: 5px;">
          <div id="strengthBar" class="progress-bar bg-danger" style="width: 0%;"></div>
        </div>
        <small id="strengthText" class="text-muted"></small>
      </div>

      <div class="mb-3">
        <label for="confirmPassword" class="form-label">Confirm New Password</label>
        <div class="input-group">
          <input type="password" class="form-control" id="confirmPassword" name="confirm_password">
          <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('confirmPassword', this)">
            Show
          </button>
        </div>
      </div>

      <div class="text-end">
        <button type="submit" class="btn btn-warning">Change Password</button>
      </div>
    </form>
  </div>
</div>


<script>
function togglePassword(fieldId, btn) {
  const input = document.getElementById(fieldId);
  if (input.type === "password") {
    input.type = "text";
    btn.textContent = "Hide";
  } else {
    input.type = "password";
    btn.textContent = "Show";
  }
}

function checkStrength(password) {
  const strengthBar = document.getElementById("strengthBar");
  const strengthText = document.getElementById("strengthText");

  let strength = 0;
  if (password.length > 6) strength++;
  if (password.match(/[A-Z]/)) strength++;
  if (password.match(/[0-9]/)) strength++;
  if (password.match(/[^a-zA-Z0-9]/)) strength++;

  const percentage = (strength / 4) * 100;
  strengthBar.style.width = percentage + "%";

  if (percentage < 50) {
    strengthBar.className = "progress-bar bg-danger";
    strengthText.textContent = "Weak";
  } else if (percentage < 75) {
    strengthBar.className = "progress-bar bg-warning";
    strengthText.textContent = "Moderate";
  } else {
    strengthBar.className = "progress-bar bg-success";
    strengthText.textContent = "Strong";
  }
}
</script>


</body>
</html>


<?php

      include('assets/inc/footer.php'); 
?>


