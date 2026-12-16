<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />
  <meta name="apple-mobile-web-app-capable" content="yes" />
  <meta name="apple-mobile-web-app-status-bar-style" content="default" />
  <meta name="apple-mobile-web-app-title" content="KISMEC Move" />
  <meta name="theme-color" content="#2563eb" />
  <title>KISMEC Staff Movement</title>
  <link rel="manifest" href="manifest.json" />
  <link rel="apple-touch-icon" href="assets/icons/icon-512.png" />
  <link rel="icon" type="image/png" sizes="192x192" href="assets/icons/icon-192.png" />
  <link rel="stylesheet" href="assets/css/style.css" />
</head>
<body>
  <div class="app-container">
    <header class="header">
      <h1>KISMEC Staff Movement</h1>
      <div class="live-clock" id="globalClock">Loading clock...</div>
    </header>

    <nav class="nav-tabs">
      <a class="nav-tab active" href="index.php">In / Out</a>
      <a class="nav-tab" href="dashboard.php">Dashboard</a>
      <a class="nav-tab" href="admin.php">Admin &amp; QR</a>
    </nav>

    <div id="modeBanner" class="banner banner-info hidden"></div>

    <section class="card">
      <!-- Saved Profile Summary (loaded from Admin-registered staff) -->
      <div id="savedProfileBox" class="profile-box hidden">
        <div>
          <div class="profile-name" id="displayProfileName">-</div>
          <div class="profile-meta" id="displayProfileMeta">-</div>
        </div>
        <button type="button" class="btn-secondary btn-xs" id="btnEditProfile">Change Staff</button>
      </div>

      <!-- Staff Picker Form (from Admin-registered staff list) -->
      <div id="profileFormBox">
        <div class="row-2">
          <div class="form-group">
            <label for="staffDeptFilter">Filter Department</label>
            <select id="staffDeptFilter">
              <option value="">All Departments</option>
            </select>
          </div>
          <div class="form-group">
            <label for="staffSearchInput">Search Name</label>
            <input type="text" id="staffSearchInput" placeholder="Type name..." />
          </div>
        </div>

        <div class="form-group">
          <label for="staffSelect">Select Your Name *</label>
          <select id="staffSelect">
            <option value="">Loading staff list...</option>
          </select>
        </div>

        <div id="selectedStaffPreview" class="profile-box hidden">
          <div>
            <div class="profile-name" id="previewStaffName">-</div>
            <div class="profile-meta" id="previewStaffMeta">-</div>
          </div>
        </div>
      </div>

      <!-- Reason (shown for OUT or default mode) -->
      <div id="reasonGroup" class="form-group">
        <label for="outReason">Reason for Going Out *</label>
        <input type="text" id="outReason" placeholder="e.g. Official meeting / Bank / Site visit" />
      </div>

      <!-- Will Return Toggle (shown for OUT or default mode) -->
      <div id="willReturnGroup" class="form-group">
        <label>Will you come back to the office?</label>
        <div class="return-toggle-grid">
          <label class="return-option selected-yes" id="optReturnYes">
            <input type="radio" name="willReturn" value="1" checked />
            <span>
              <span class="return-option-title">Yes, Coming Back</span>
              <span class="return-option-sub">Will clock in upon return</span>
            </span>
          </label>
          <label class="return-option" id="optReturnNo">
            <input type="radio" name="willReturn" value="0" />
            <span>
              <span class="return-option-title">No, Not Coming Back</span>
              <span class="return-option-sub">End of day / straight home</span>
            </span>
          </label>
        </div>
      </div>

      <!-- Action Buttons -->
      <div class="action-grid" id="actionGrid">
        <button type="button" class="btn-action btn-out" id="btnClockOut">
          <span>CLOCK OUT</span>
          <span class="btn-subtext">Record Out &amp; WhatsApp</span>
        </button>
        <button type="button" class="btn-action btn-in" id="btnClockIn">
          <span>CLOCK IN</span>
          <span class="btn-subtext">Returned to Office</span>
        </button>
      </div>

      <div id="statusBanner" class="banner hidden"></div>

      <!-- WhatsApp Manual Fallback / Confirmation Card -->
      <div id="resultCard" class="result-card hidden"></div>
    </section>

    <div class="footer-links">
      <a href="dashboard.php">View Today's Dashboard &amp; Staff History &rarr;</a>
    </div>
  </div>

  <script src="assets/js/app.js"></script>
</body>
</html>
