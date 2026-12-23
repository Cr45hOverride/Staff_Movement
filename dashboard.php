<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />
  <meta name="apple-mobile-web-app-capable" content="yes" />
  <meta name="apple-mobile-web-app-title" content="KISMEC Move" />
  <meta name="theme-color" content="#2563eb" />
  <title>Dashboard — KISMEC Staff Movement</title>
  <link rel="manifest" href="manifest.json" />
  <link rel="apple-touch-icon" href="assets/icons/icon-512.png" />
  <link rel="stylesheet" href="assets/css/style.css?v=3" />
</head>
<body>
  <div class="app-container app-container-wide">
    <header class="header">
      <h1>Staff Movement Dashboard</h1>
      <div class="live-clock" id="globalClock">Loading clock...</div>
    </header>

    <nav class="nav-tabs">
      <a class="nav-tab" href="index.php">In / Out</a>
      <a class="nav-tab active" href="dashboard.php">Dashboard</a>
      <a class="nav-tab" href="admin.php">Admin &amp; QR</a>
    </nav>

    <!-- Summary Cards (reflect active filters) -->
    <section class="stats-grid stats-grid-4">
      <div class="stat-card stat-total">
        <div class="stat-value" id="statTotalOut">0</div>
        <div class="stat-label">Total Out</div>
      </div>
      <div class="stat-card stat-in">
        <div class="stat-value" id="statReturned">0</div>
        <div class="stat-label">Already Returned</div>
      </div>
      <div class="stat-card stat-out">
        <div class="stat-value" id="statNotReturned">0</div>
        <div class="stat-label">Pending Return</div>
      </div>
      <div class="stat-card stat-noreturn">
        <div class="stat-value" id="statNoReturn">0</div>
        <div class="stat-label">Not Returning</div>
      </div>
    </section>

    <!-- Filters & Export -->
    <section class="card">
      <div class="filter-bar">
        <input type="date" id="filterDateFrom" title="From Date" aria-label="From Date" />
        <input type="date" id="filterDateTo" title="To Date" aria-label="To Date" />
        <select id="filterDepartment">
          <option value="">All Departments</option>
        </select>
        <select id="filterStatus">
          <option value="">All Status</option>
          <option value="OUT_RETURN">OUT — Will Return</option>
          <option value="DID_NOT_RETURN">OUT — Did Not Return</option>
          <option value="NO_RETURN">OUT — Not Returning</option>
          <option value="IN">Returned (IN)</option>
        </select>
        <input type="text" id="filterSearch" placeholder="Search staff or reason..." />
        <button type="button" class="btn-secondary" id="btnTodayDates">Today</button>
        <button type="button" class="btn-secondary" id="btnShowAllDates">All Dates</button>
        <button type="button" class="btn-primary" id="btnRefreshDash">Refresh</button>
        <button type="button" class="btn-secondary" id="btnExportCsv">Export CSV</button>
      </div>

      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Staff</th>
              <th>Dept.</th>
              <th>Supervisor</th>
              <th>Reason</th>
              <th>Time Out</th>
              <th>Time In</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody id="historyTableBody">
            <tr><td colspan="7" class="empty-cell">Loading records...</td></tr>
          </tbody>
        </table>
      </div>
    </section>
  </div>

  <script src="assets/js/dashboard.js?v=4"></script>
</body>
</html>
