<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <title>Test - Responsive Results Table</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">

  <!-- BOOTSTRAP CSS (CDN) -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

  <!-- Optional small override to make sure table-responsive scrolls -->
  <style>
    /* ensure table wrapper can scroll horizontally on small screens */
    .table-responsive {
      overflow-x: auto;
      -webkit-overflow-scrolling: touch;
    }

    /* If you have a custom stylesheet that forces wide fixed widths, you can explicitly allow table to be fluid */
    .results {
      width: 100%;
      min-width: 800px; /* allow horizontal scroll when needed; adjust or remove */
    }

    /* Example: make teacher's remarks column wrap text */
    .remarks-col { white-space: normal; word-break: break-word; }
  </style>
</head>
<body class="bg-light">

<div class="container-fluid py-4">
  <div class="card shadow-sm">
    <div class="card-body">

      <!-- responsive table wrapper -->
      <div class="table-responsive">
        <table class="results table table-striped table-bordered table-sm align-middle">
          <thead class="table-light">
            <tr>
              <th scope="col">SUBJECTS</th>
              <th scope="col">1st Test (20%)</th>
              <th scope="col">2nd Test (20%)</th>
              <th scope="col">Exam (60%)</th>
              <th scope="col" class="d-none d-md-table-cell">Total Mark</th>

              <!-- hide per-term columns on xs/sm if you want -->
              <th scope="col" class="d-none d-sm-table-cell">1st Term</th>
              <th scope="col" class="d-none d-sm-table-cell">2nd Term</th>
              <th scope="col" class="d-none d-sm-table-cell">3rd Term</th>

              <th scope="col" class="d-none d-md-table-cell">Total</th>
              <th scope="col" class="d-none d-md-table-cell">Average</th>
              <th scope="col" class="d-none d-md-table-cell">Position</th>
              <th scope="col">Teacher's Remarks</th>
              <th scope="col" class="d-none d-md-table-cell">Sign</th>
            </tr>
          </thead>
          <tbody>
            <!-- PHP loop: -->
            <!-- <?php foreach ($subjects as $sub): 
              $rowTest1  = $scores[$sub]['test1'] ?? '';
              $rowTest2  = $scores[$sub]['test2'] ?? '';
              $rowExam   = $scores[$sub]['exam'] ?? '';
              $rowTotal  = $scores[$sub]['total'] ?? '';
              $rowT1     = $scores[$sub]['term1'] ?? '';
              $rowT2     = $scores[$sub]['term2'] ?? '';
              $rowT3     = $scores[$sub]['term3'] ?? '';
              $rowGTotal = $scores[$sub]['grand_total'] ?? '';
              $rowAvg    = $scores[$sub]['average'] ?? '';
              $rowPos    = $scores[$sub]['position'] ?? '';
              $rowRemark = $scores[$sub]['remark'] ?? '';
            ?> -->
            <tr>
              <td class="subject"><?= htmlspecialchars($sub) ?></td>
              <td><?= $rowTest1 !== '' ? htmlspecialchars($rowTest1) : '-' ?></td>
              <td><?= $rowTest2 !== '' ? htmlspecialchars($rowTest2) : '-' ?></td>
              <td><?= $rowExam !== '' ? htmlspecialchars($rowExam) : '-' ?></td>
              <td class="d-none d-md-table-cell"><?= is_numeric($rowTotal) ? htmlspecialchars($rowTotal) : '-' ?></td>

              <td class="d-none d-sm-table-cell"><?= is_numeric($rowT1) ? htmlspecialchars($rowT1) : '-' ?></td>
              <td class="d-none d-sm-table-cell"><?= is_numeric($rowT2) ? htmlspecialchars($rowT2) : '-' ?></td>
              <td class="d-none d-sm-table-cell"><?= is_numeric($rowT3) ? htmlspecialchars($rowT3) : '-' ?></td>

              <td class="d-none d-md-table-cell"><?= is_numeric($rowGTotal) ? htmlspecialchars($rowGTotal) : '-' ?></td>
              <td class="d-none d-md-table-cell"><?= is_numeric($rowAvg) ? htmlspecialchars($rowAvg) : '-' ?></td>
              <td class="d-none d-md-table-cell"><?= $rowPos !== '' ? htmlspecialchars($rowPos) : '-' ?></td>

              <td class="remarks-col"><?= $rowRemark !== '' ? htmlspecialchars($rowRemark) : '-' ?></td>
              <td class="d-none d-md-table-cell"></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <!-- /.table-responsive -->

    </div>
  </div>
</div>

<!-- BOOTSTRAP JS (bundle) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
