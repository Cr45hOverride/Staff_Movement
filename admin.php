<?php
declare(strict_types=1);
require_once __DIR__ . '/config/db.php';
$currentAdmin = getLoggedInAdmin();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />
  <meta name="apple-mobile-web-app-capable" content="yes" />
  <meta name="apple-mobile-web-app-title" content="KISMEC Move" />
  <meta name="theme-color" content="#2563eb" />
  <title>Admin &amp; QR — KISMEC Staff Movement</title>
  <link rel="manifest" href="manifest.json" />
  <link rel="apple-touch-icon" href="assets/icons/icon-512.png" />
  <link rel="stylesheet" href="assets/css/style.css?v=3" />
</head>
<body>
  <div class="app-container app-container-wide">
    <header class="header">
      <h1>Admin &amp; Gate QR Codes</h1>
      <div class="live-clock" id="globalClock">Loading clock...</div>
    </header>

    <nav class="nav-tabs no-print">
      <a class="nav-tab" href="index.php">In / Out</a>
      <a class="nav-tab" href="dashboard.php">Dashboard</a>
      <a class="nav-tab active" href="admin.php">Admin &amp; QR</a>
    </nav>

    <?php if (!$currentAdmin): ?>
    <!-- Admin Login (only valid admin can access #adminPanel) -->
    <section class="card" id="adminLoginBox">
      <h3>Admin Login</h3>
      <p class="muted-text">Sign in with your Admin account to manage staff, supervisors, QR codes, and analytics.</p>
      <form id="adminLoginForm" autocomplete="on">
        <div class="row-2">
          <div class="form-group">
            <label for="adminUsername">Username</label>
            <input type="text" id="adminUsername" placeholder="Enter username" required autocomplete="username" />
          </div>
          <div class="form-group">
            <label for="adminPassword">Password</label>
            <input type="password" id="adminPassword" placeholder="Enter password" required autocomplete="current-password" />
          </div>
        </div>
        <button type="submit" class="btn-primary" id="btnAdminLogin">Login</button>
      </form>
      <div id="adminLoginError" class="banner banner-error hidden">Invalid username or password.</div>
    </section>
    <?php else: ?>
    <div id="adminPanel">
      <div class="section-header no-print" style="margin-bottom: 10px;">
        <span class="muted-text">Signed in as <strong><?= htmlspecialchars($currentAdmin['full_name'], ENT_QUOTES, 'UTF-8') ?></strong> (<?= htmlspecialchars($currentAdmin['username'], ENT_QUOTES, 'UTF-8') ?>)</span>
        <button type="button" class="btn-secondary btn-xs" id="btnAdminLogout">Logout</button>
      </div>
      <!-- Admin Sub-Navigation -->
      <div class="sub-tabs no-print" role="tablist">
        <button type="button" class="sub-tab active" data-target="tabStaffReg">1. Register Staff</button>
        <button type="button" class="sub-tab" data-target="tabReporting">2. Staff &rarr; Supervisor</button>
        <button type="button" class="sub-tab" data-target="tabQrCodes">3. Gate QR Codes</button>
        <button type="button" class="sub-tab" data-target="tabStaffAnalysis">4. Staff Analysis</button>
      </div>

      <!-- INTERFACE 1: REGISTER STAFF (Name, Department, Phone) -->
      <div id="tabStaffReg" class="admin-tab-pane">
        <section class="card">
          <h3 id="staffFormTitle">Register New Staff</h3>
          <p class="muted-text">Register staff details first. Reporting lines (who reports to whom) are configured in the <strong>Staff &rarr; Supervisor</strong> tab.</p>
          <input type="hidden" id="editStaffId" value="" />

          <div class="row-2">
            <div class="form-group">
              <label for="admName">Staff Full Name *</label>
              <input type="text" id="admName" placeholder="e.g. Ahmad Faizal bin Ali" />
            </div>
            <div class="form-group">
              <label for="admPhone">Phone Number (WhatsApp) *</label>
              <input type="text" id="admPhone" placeholder="e.g. 0123456789 or 60123456789" inputmode="numeric" />
            </div>
          </div>

          <div class="form-group">
            <div class="section-header" style="margin-bottom: 5px;">
              <label for="admDept" style="margin-bottom: 0;">Department *</label>
              <button type="button" class="btn-secondary btn-xs" id="btnToggleAddDept">+ New Department</button>
            </div>
            <select id="admDept"></select>
            <div id="addDeptBox" class="inline-add-dept hidden">
              <input type="text" id="newDeptName" placeholder="New department name (e.g. Finance)" />
              <button type="button" class="btn-primary btn-xs" id="btnSaveDept">Add</button>
              <button type="button" class="btn-secondary btn-xs" id="btnCancelDept">Cancel</button>
            </div>
          </div>

          <div class="inline-form">
            <button type="button" class="btn-primary" id="btnSaveStaff">Register Staff</button>
            <button type="button" class="btn-secondary hidden" id="btnCancelEdit">Cancel Edit</button>
          </div>
          <div id="adminSaveBanner" class="banner hidden"></div>
        </section>

        <section class="card">
          <div class="section-header">
            <h3>Registered Staff Directory</h3>
            <button type="button" class="btn-secondary btn-xs" id="btnReloadAdmin">Refresh</button>
          </div>

          <div class="filter-bar">
            <input type="text" id="admStaffSearch" placeholder="Search name or phone..." />
            <select id="admStaffDeptFilter">
              <option value="">All Departments</option>
            </select>
            <select id="admStaffSort" aria-label="Sort Staff Directory">
              <option value="name" selected>Sort by Name (A–Z)</option>
              <option value="department">Sort by Department</option>
              <option value="reports_to">Sort by Reports To</option>
            </select>
            <label class="checkbox-row" style="display:flex;align-items:center;gap:6px;margin:0;white-space:nowrap;">
              <input type="checkbox" id="admShowInactive" />
              Show Archived
            </label>
          </div>

          <div class="table-wrap">
            <table class="data-table">
              <thead>
                <tr>
                  <th>Name</th>
                  <th>Dept.</th>
                  <th>Phone (WhatsApp)</th>
                  <th>Reports To</th>
                  <th>Status</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody id="adminStaffBody">
                <tr><td colspan="6" class="empty-cell">Loading...</td></tr>
              </tbody>
            </table>
          </div>
        </section>
      </div>

      <!-- INTERFACE 2: STAFF REPORT TO SUPERVISOR (Supervisor comes from Staff) -->
      <div id="tabReporting" class="admin-tab-pane hidden">
        <div class="health-grid" id="reportingHealthBar">
          <div class="health-pill"><strong id="repStatTotal">0</strong><span>Active Staff</span></div>
          <div class="health-pill"><strong id="repStatAssigned">0</strong><span>Has Supervisor</span></div>
          <div class="health-pill"><strong id="repStatTop">0</strong><span>Top Level / Unassigned</span></div>
          <div class="health-pill warn"><strong id="repStatNoPhone">0</strong><span>Supervisors Missing Phone</span></div>
        </div>

        <!-- Bulk Assign: Pick 1 Supervisor (from Staff) -> Tick multiple Staff -->
        <section class="card">
          <h3>Assign Staff to Supervisor (Bulk)</h3>
          <p class="muted-text">Select a Supervisor from your registered staff, then tick the staff who report to them.</p>

          <div class="form-group">
            <div class="section-header" style="margin-bottom: 5px;">
              <label for="bulkSupervisorSelect" style="margin-bottom: 0;">Supervisor (from Registered Staff)</label>
              <select id="bulkSupervisorSort" aria-label="Sort Supervisors" style="width: auto; padding: 5px 10px; font-size: 0.82rem;">
                <option value="name" selected>Sort by Name (A–Z)</option>
                <option value="department">Sort by Department</option>
              </select>
            </div>
            <select id="bulkSupervisorSelect"></select>
          </div>

          <div class="filter-bar">
            <input type="text" id="bulkStaffSearch" placeholder="Filter staff by name..." />
            <select id="bulkDeptFilter">
              <option value="">All Departments</option>
            </select>
            <button type="button" class="btn-secondary btn-xs" id="btnBulkSelectAll">Select Visible</button>
            <button type="button" class="btn-secondary btn-xs" id="btnBulkClear">Clear</button>
          </div>

          <div id="bulkStaffChecklist" class="checklist-box"></div>

          <div class="inline-form">
            <button type="button" class="btn-primary" id="btnBulkAssign">Assign Selected Staff</button>
          </div>
          <div id="reportingBanner" class="banner hidden"></div>
        </section>

        <!-- Per-Staff Inline Reporting Table -->
        <section class="card">
          <div class="section-header">
            <h3>Staff Reporting Table</h3>
          </div>
          <div class="filter-bar">
            <input type="text" id="repSearch" placeholder="Search staff..." />
            <select id="repDeptFilter">
              <option value="">All Departments</option>
            </select>
            <label class="checkbox-row" style="display:flex;align-items:center;gap:6px;margin:0;white-space:nowrap;">
              <input type="checkbox" id="repUnassignedOnly" />
              Unassigned Only
            </label>
          </div>
          <div class="table-wrap">
            <table class="data-table">
              <thead>
                <tr>
                  <th>Staff</th>
                  <th>Dept.</th>
                  <th>Current Supervisor</th>
                  <th>Change Supervisor</th>
                </tr>
              </thead>
              <tbody id="reportingTableBody">
                <tr><td colspan="4" class="empty-cell">Loading...</td></tr>
              </tbody>
            </table>
          </div>
        </section>

        <!-- Visual Hierarchy Tree -->
        <section class="card">
          <div class="section-header">
            <h3>Reporting Hierarchy Tree</h3>
          </div>
          <p class="muted-text">Shows the complete reporting chain from Top Level down to each staff member.</p>
          <div id="orgTreeContainer" class="org-tree"></div>
        </section>
      </div>

      <!-- INTERFACE 3: PRINTABLE QR CODES -->
      <div id="tabQrCodes" class="admin-tab-pane hidden">
        <section class="card">
          <div class="section-header">
            <h3>Printable QR Codes (OUT &amp; IN)</h3>
            <button type="button" class="btn-primary no-print" onclick="window.print()">Print QR Posters</button>
          </div>
          <div class="qr-grid">
            <div class="qr-box qr-box-out">
              <h4>SCAN TO CLOCK OUT</h4>
              <img id="qrOutImg" alt="Clock Out QR Code" />
              <div class="qr-url" id="qrOutUrl"></div>
            </div>
            <div class="qr-box qr-box-in">
              <h4>SCAN TO CLOCK IN</h4>
              <img id="qrInImg" alt="Clock In QR Code" />
              <div class="qr-url" id="qrInUrl"></div>
            </div>
          </div>
        </section>
      </div>

      <!-- INTERFACE 4: STAFF ANALYSIS -->
      <div id="tabStaffAnalysis" class="admin-tab-pane hidden">
        <section class="stats-grid stats-grid-5">
          <div class="stat-card stat-total">
            <div class="stat-value" id="anStatTotalOut">0</div>
            <div class="stat-label">Total Out</div>
          </div>
          <div class="stat-card stat-in">
            <div class="stat-value" id="anStatReturned">0</div>
            <div class="stat-label">Already Returned</div>
          </div>
          <div class="stat-card stat-out">
            <div class="stat-value" id="anStatPending">0</div>
            <div class="stat-label">Pending Return</div>
          </div>
          <div class="stat-card stat-overdue">
            <div class="stat-value" id="anStatDidNotReturn">0</div>
            <div class="stat-label">Did Not Return</div>
          </div>
          <div class="stat-card stat-noreturn">
            <div class="stat-value" id="anStatNoReturn">0</div>
            <div class="stat-label">Not Returning</div>
          </div>
        </section>

        <section class="card">
          <div class="section-header">
            <h3>Movement Analysis by Staff</h3>
          </div>
          <p class="muted-text">Shows staff with at least 1 movement in the selected date range.</p>

          <div class="filter-bar">
            <input type="date" id="anDateFrom" title="From Date" aria-label="From Date" />
            <input type="date" id="anDateTo" title="To Date" aria-label="To Date" />
            <select id="anDeptFilter">
              <option value="">All Departments</option>
            </select>
            <input type="text" id="anStaffSearch" placeholder="Search staff name..." />
            <button type="button" class="btn-secondary" id="btnAnThisMonth">This Month</button>
            <button type="button" class="btn-secondary" id="btnAnAllDates">All Dates</button>
            <button type="button" class="btn-primary" id="btnAnRefresh">Refresh</button>
            <button type="button" class="btn-secondary" id="btnAnExportCsv">Export CSV</button>
          </div>

          <div class="table-wrap">
            <table class="data-table">
              <thead>
                <tr>
                  <th>Staff</th>
                  <th>Dept.</th>
                  <th>Total Out</th>
                  <th>Returned</th>
                  <th>Pending Return</th>
                  <th>Did Not Return</th>
                  <th>Not Returning</th>
                </tr>
              </thead>
              <tbody id="staffAnalysisBody">
                <tr><td colspan="7" class="empty-cell">Loading...</td></tr>
              </tbody>
            </table>
          </div>
        </section>
      </div>
    </div>
    <?php endif; ?>
  </div>

  <script src="assets/js/admin.js?v=7"></script>
</body>
</html>
