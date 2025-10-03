<?php
 session_start();
if (!isset($_SESSION["student_id"])) {
    header("Location: login/login.php");
    exit;
}
include('assets/inc/header.php');
?>
<link rel="stylesheet" href="assets/css/index.css">
<link rel="stylesheet" href="index.css">
<style>
.card-link:hover .card {
    box-shadow: 0 0 0 2px #007bff;
    cursor: pointer;
    transition: box-shadow 0.2s;
}
</style>
<h3>Payments</h3>
<div class="dashboard row mt-4">
<!-- School Fees -->
<a href="pay_item.php?item=school_fees" class="card-link" style="text-decoration:none;">
  <div class="col-xl-3 col-sm-6 col-12 d-flex">
    <div class="card bg-comman w-100">
      <div class="card-body">
        <div class="db-widgets d-flex justify-content-between align-items-center">
          <div class="db-info">
            <h6>School Fees</h6>
          </div>
          <div class="db-icon">
            <img src="assets/img/icons/dash-icon-02.svg" alt="Dashboard Icon">
          </div>
        </div>
      </div>
    </div>
  </div>
</a>

<!-- Books -->
<a href="pay_item.php?item=books" class="card-link" style="text-decoration:none;">
  <div class="col-xl-3 col-sm-6 col-12 d-flex">
    <div class="card bg-comman w-100">
      <div class="card-body">
        <div class="db-widgets d-flex justify-content-between align-items-center">
          <div class="db-info">
            <h6>Books</h6>
          </div>
          <div class="db-icon">
            <img src="assets/img/icons/teacher-icon-02.svg" alt="Dashboard Icon">
          </div>
        </div>
      </div>
    </div>
  </div>
</a>

<!-- School Uniform -->
<a href="pay_item.php?item=uniform" class="card-link" style="text-decoration:none;">
  <div class="col-xl-3 col-sm-6 col-12 d-flex">
    <div class="card bg-comman w-100">
      <div class="card-body">
        <div class="db-widgets d-flex justify-content-between align-items-center">
          <div class="db-info">
            <h6>School Uniform</h6>
          </div>
          <div class="db-icon">
            <img src="assets/img/icons/dash-icon-01.svg" alt="Dashboard Icon">
          </div>
        </div>
      </div>
    </div>
  </div>
</a>

<!-- Acceptance Fee -->
<a href="pay_item.php?item=acceptance_fee" class="card-link" style="text-decoration:none;">
  <div class="col-xl-3 col-sm-6 col-12 d-flex">
    <div class="card bg-comman w-100">
      <div class="card-body">
        <div class="db-widgets d-flex justify-content-between align-items-center">
          <div class="db-info">
            <h6>Acceptance Fee</h6>
          </div>
          <div class="db-icon">
            <img src="assets/img/icons/teacher-icon-03.svg" alt="Dashboard Icon" class="img-fluid">
          </div>
        </div>
      </div>
    </div>
  </div>
</a>
</div>

<div class="dashboard row mt-4">
<!-- Lesson Fee -->
<a href="pay_item.php?item=lesson_fee" class="card-link" style="text-decoration:none;">
  <div class="col-xl-3 col-sm-6 col-12 d-flex">
    <div class="card bg-comman w-100">
      <div class="card-body">
        <div class="db-widgets d-flex justify-content-between align-items-center">
          <div class="db-info">
            <h6>Lesson Fee</h6>
          </div>
          <div class="db-icon">
            <img src="assets/img/icons/dash-icon-03.svg" alt="Dashboard Icon" class="img-fluid">
          </div>
        </div>
      </div>
    </div>
  </div>
</a>
</div>

<?php include 'assets/inc/footer.php'; ?>