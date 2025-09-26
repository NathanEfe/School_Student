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
<h3>Dashboard</h3>
<span class="text-muted"> <?php include('name.php'); ?></span>
<div class="dashboard row mt-4">

      <div class="col-xl-3 col-sm-6 col-12 d-flex">
            <div class="card bg-comman w-100">
                  <div class="card-body">
                        <div class="db-widgets d-flex justify-content-between align-items-center">
                              <div class="db-info">
                                    <h6>Student ID</h6>
                                    <h3><?php echo $_SESSION['student_id']?></h3>
                              </div>
                              <div class="db-icon">
                                    <img src="assets/img/icons/dash-icon-02.svg" alt="Dashboard Icon">
                              </div>
                        </div>
                  </div>
            </div>
      </div>
      <div class="col-xl-3 col-sm-6 col-12 d-flex">
            <div class="card bg-comman w-100">
                  <div class="card-body">
                        <div class="db-widgets d-flex justify-content-between align-items-center">
                              <div class="db-info">
                                    <h6>Class</h6>
                                    <h3><?php include('card.php'); echo $class_name; ?></h3>
                              </div>
                              <div class="db-icon">
                                    <img src="assets/img/icons/dash-icon-03.svg" alt="Dashboard Icon">
                              </div>
                        </div>
                  </div>
            </div>
      </div>
            <div class="col-xl-3 col-sm-6 col-12 d-flex">
            <div class="card bg-comman w-100">
                  <div class="card-body">
                        <div class="db-widgets d-flex justify-content-between align-items-center">
                              <div class="db-info">
                                    <h6>Subjects</h6>
                                    <h3 class="text-center mt-4"><?php include('card.php'); echo $total_subjects; ?></h3>
                              </div>
                              <div class="db-icon">
                                    <img src="assets/img/icons/dash-icon-01.svg" alt="Dashboard Icon">
                              </div>
                        </div>
                  </div>
            </div>
      </div>
      <div class="col-xl-3 col-sm-6 col-12 d-flex">
            <div class="card bg-comman w-100">
                  <div class="card-body">
                        <div class="db-widgets d-flex justify-content-between align-items-center">
                              <div class="db-info">
                                    <h6>Age</h6>
                                    <h3><?php include ('age.php'); echo $age; ?></h3>
                              </div>
                              <div class="db-icon">
                                    <img src="assets/img/icons/teacher-icon-03.svg" alt="Dashboard Icon" class="img-fluid">
                              </div>
                        </div>
                  </div>
            </div>
      </div>
</div>

<h3>Quick Links</h3>

    <br>
  <div class="quick-links dashboard">
    <a href="timetable.php" target="_blank">
      <div class="card blue">

      <h2>View Timetable</h2>

      <div class="number"></div>

      <div class="desc text-white text-center">View Today's Classes</div>

    </div>
    </a>
    <a href="view_attendance.php">
      <div class="card blue">

      <h2>View Attendance</h2>

      <div class="number"></div>

      <div class="desc text-white text-center">View Students Attendance</div>

    </div>
    </a>
    <a href="view_results.php">
      <div class="card blue">

      <h2>View Students Results</h2>

      <div class="number"></div>

      <div class="desc text-white text-center">View Results</div>

    </div>
    </a>
    <a href="resources.php">
      <div class="card blue">

      <h2>View Resources</h2>

      <div class="number"></div>

      <div class="desc text-white text-center">View Your Resources</div>

    </div>
    </a>
  </div>
<?php

include('assets/inc/footer.php');
?>