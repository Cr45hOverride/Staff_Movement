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
  <link rel="stylesheet" href="assets/css/style.css" />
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

    <!-- Admin PIN Login -->
    <section class="card" id="adminLoginBox">
      <h3>Admin Unlock</h3>
      <p class="muted-text">Enter Admin PIN (default: 1234) to register staff, set reporting supervisors, and print QR codes.</p>
      <div class="inline-form">
        <input type="password" id="adminPinInput" placeholder="Admin PIN" inputmode="numeric" />
        <button type="button" class="btn-primary" id="btnAdminLogin">Unlock</button>
      </div>
      <div id="adminPinError" class="banner banner-error hidden">Incorrect Admin PIN.</div>
    </section>

    <div id="adminPanel" class="hidden">
      <!-- Admin Sub-Navigation -->
      <div class="sub-tabs no-print" role="tablist">
        <button type="button" class="sub-tab active" data-target="tabStaffReg">1. Register Staff</button>
        <button type="button" class="sub-tab" data-target="tabReporting">2. Staff &rarr; Supervisor</button>
        <button type="button" class="sub-tab" data-target="tabQrCodes">3. Gate QR Codes</button>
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
                  <th>Department</th>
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
            <label for="bulkSupervisorSelect">Supervisor (from Registered Staff)</label>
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
                  <th>Department</th>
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
    </div>
  </div>

  <script src="assets/js/admin.js"></script>
</body>
</html>
