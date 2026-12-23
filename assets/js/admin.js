(() => {
  let staffList = [];
  let deptList = [];
  let analyticsRows = [];

  function tickClock() {
    const el = document.getElementById("globalClock");
    if (!el) return;
    el.textContent = new Date().toLocaleString("en-MY", {
      weekday: "short",
      day: "2-digit",
      month: "short",
      year: "numeric",
      hour: "2-digit",
      minute: "2-digit",
      second: "2-digit"
    });
  }
  tickClock();
  setInterval(tickClock, 1000);

  function escapeHtml(str) {
    return String(str || "")
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;");
  }

  function showBanner(elId, type, msg) {
    const el = document.getElementById(elId);
    if (!el) return;
    el.className = `banner banner-${type}`;
    el.textContent = msg;
    el.classList.remove("hidden");
  }

  function renderQrCodes() {
    const base = `${window.location.origin}${window.location.pathname.replace(/admin\.php$/i, "index.php")}`;
    const outUrl = `${base}?mode=out`;
    const inUrl = `${base}?mode=in`;

    document.getElementById("qrOutImg").src =
      `https://api.qrserver.com/v1/create-qr-code/?size=240x240&data=${encodeURIComponent(outUrl)}`;
    document.getElementById("qrOutUrl").textContent = outUrl;

    document.getElementById("qrInImg").src =
      `https://api.qrserver.com/v1/create-qr-code/?size=240x240&data=${encodeURIComponent(inUrl)}`;
    document.getElementById("qrInUrl").textContent = inUrl;
  }

  function getActiveStaff() {
    return staffList.filter(s => Number(s.is_active) === 1);
  }

  function getDescendantIds(rootId) {
    const descendants = new Set();
    const stack = [Number(rootId)];
    while (stack.length) {
      const curr = stack.pop();
      for (const s of staffList) {
        if (Number(s.supervisor_id) === curr && !descendants.has(Number(s.id))) {
          descendants.add(Number(s.id));
          stack.push(Number(s.id));
        }
      }
    }
    return descendants;
  }

  function getAncestorIds(staffId) {
    const ancestors = new Set();
    let currId = Number(staffId);
    const byId = new Map(staffList.map(s => [Number(s.id), s]));
    for (let i = 0; i < 100 && currId; i++) {
      const node = byId.get(currId);
      if (!node || !node.supervisor_id) break;
      const supId = Number(node.supervisor_id);
      if (ancestors.has(supId)) break;
      ancestors.add(supId);
      currId = supId;
    }
    return ancestors;
  }

  function populateDeptDropdowns() {
    const optionsHtml = deptList.map(d => `<option value="${d.id}">${escapeHtml(d.name)}</option>`).join("");
    const allOptionsHtml = `<option value="">All Departments</option>` + optionsHtml;

    const admDept = document.getElementById("admDept");
    const prevAdmDept = admDept.value;
    admDept.innerHTML = optionsHtml;
    if (prevAdmDept) admDept.value = prevAdmDept;

    ["admStaffDeptFilter", "bulkDeptFilter", "repDeptFilter", "anDeptFilter"].forEach(id => {
      const sel = document.getElementById(id);
      if (!sel) return;
      const prev = sel.value;
      sel.innerHTML = allOptionsHtml;
      if (prev) sel.value = prev;
    });
  }

  function renderStaffDirectory() {
    const search = document.getElementById("admStaffSearch").value.trim().toLowerCase();
    const deptFilter = document.getElementById("admStaffDeptFilter").value;
    const showInactive = document.getElementById("admShowInactive").checked;
    const sortBy = (document.getElementById("admStaffSort")?.value) || "name";

    const filtered = staffList.filter(s => {
      const active = Number(s.is_active) === 1;
      if (!showInactive && !active) return false;
      if (deptFilter && String(s.department_id) !== deptFilter) return false;
      if (search) {
        const hay = `${s.name} ${s.phone || ""} ${s.department_name || ""}`.toLowerCase();
        if (!hay.includes(search)) return false;
      }
      return true;
    }).sort((a, b) => {
      if (sortBy === "department") {
        const cmp = (a.department_name || "").localeCompare(b.department_name || "");
        if (cmp !== 0) return cmp;
        return (a.name || "").localeCompare(b.name || "");
      }
      if (sortBy === "reports_to") {
        const supA = a.supervisor_name || "Top Level";
        const supB = b.supervisor_name || "Top Level";
        const cmp = supA.localeCompare(supB);
        if (cmp !== 0) return cmp;
        return (a.name || "").localeCompare(b.name || "");
      }
      const cmp = (a.name || "").localeCompare(b.name || "");
      if (cmp !== 0) return cmp;
      return (a.department_name || "").localeCompare(b.department_name || "");
    });

    const tbody = document.getElementById("adminStaffBody");
    if (!filtered.length) {
      tbody.innerHTML = `<tr><td colspan="6" class="empty-cell">No matching staff records.</td></tr>`;
      return;
    }

    tbody.innerHTML = filtered.map(s => {
      const active = Number(s.is_active) === 1;
      const supBadge = Number(s.subordinate_count) > 0
        ? ` <span class="badge badge-in">Supervisor (${s.subordinate_count})</span>`
        : "";
      const statusBadge = active
        ? `<span class="badge badge-in">Active</span>`
        : `<span class="badge badge-neutral">Archived</span>`;
      const toggleBtn = active
        ? `<button type="button" class="btn-danger" onclick="toggleStaffActive(${s.id}, 0)">Archive</button>`
        : `<button type="button" class="btn-secondary btn-xs" onclick="toggleStaffActive(${s.id}, 1)">Restore</button>`;

      return `
        <tr>
          <td class="col-name"><strong>${escapeHtml(s.name)}</strong>${supBadge}</td>
          <td class="col-dept">${escapeHtml(s.department_name || "-")}</td>
          <td class="col-nowrap">${escapeHtml(s.phone || "-")}</td>
          <td class="col-name">${escapeHtml(s.supervisor_name || "Top Level")}</td>
          <td class="col-nowrap">${statusBadge}</td>
          <td class="col-nowrap">
            <button type="button" class="btn-secondary btn-xs" onclick="editStaffRow(${s.id})">Edit</button>
            ${toggleBtn}
          </td>
        </tr>
      `;
    }).join("");
  }

  function renderReportingHealth() {
    const active = getActiveStaff();
    const assigned = active.filter(s => s.supervisor_id).length;
    const topOrUnassigned = active.length - assigned;
    const missingPhoneSups = active.filter(s => Number(s.subordinate_count) > 0 && !s.phone).length;

    document.getElementById("repStatTotal").textContent = active.length;
    document.getElementById("repStatAssigned").textContent = assigned;
    document.getElementById("repStatTop").textContent = topOrUnassigned;
    document.getElementById("repStatNoPhone").textContent = missingPhoneSups;
  }

  function renderBulkSupervisorOptions() {
    const sortBy = (document.getElementById("bulkSupervisorSort")?.value) || "name";
    const active = [...getActiveStaff()].sort((a, b) => {
      if (sortBy === "department") {
        const deptCmp = (a.department_name || "").localeCompare(b.department_name || "");
        if (deptCmp !== 0) return deptCmp;
        return (a.name || "").localeCompare(b.name || "");
      }
      const nameCmp = (a.name || "").localeCompare(b.name || "");
      if (nameCmp !== 0) return nameCmp;
      return (a.department_name || "").localeCompare(b.department_name || "");
    });

    const sel = document.getElementById("bulkSupervisorSelect");
    const prev = sel.value;

    sel.innerHTML = `<option value="">-- Clear Supervisor (Set as Top Level) --</option>` +
      active.map(s => {
        const phoneWarn = s.phone ? "" : " [No Phone!]";
        return `<option value="${s.id}">${escapeHtml(s.name)} (${escapeHtml(s.department_name || "-")})${phoneWarn}</option>`;
      }).join("");

    if (prev && active.some(s => String(s.id) === prev)) {
      sel.value = prev;
    } else if (!prev && active.length) {
      sel.value = String(active[0].id);
    }
  }

  function renderBulkStaffChecklist() {
    const active = getActiveStaff();
    const selectedSupId = document.getElementById("bulkSupervisorSelect").value
      ? Number(document.getElementById("bulkSupervisorSelect").value)
      : null;
    const search = document.getElementById("bulkStaffSearch").value.trim().toLowerCase();
    const deptFilter = document.getElementById("bulkDeptFilter").value;

    // Ancestors of selectedSupId cannot report to selectedSupId (would create a cycle)
    const blockedIds = selectedSupId ? getAncestorIds(selectedSupId) : new Set();
    if (selectedSupId) blockedIds.add(selectedSupId);

    const container = document.getElementById("bulkStaffChecklist");
    const rows = active.filter(s => {
      if (deptFilter && String(s.department_id) !== deptFilter) return false;
      if (search && !`${s.name} ${s.department_name || ""}`.toLowerCase().includes(search)) return false;
      return true;
    });

    if (!rows.length) {
      container.innerHTML = `<div class="muted-text" style="padding:8px;">No staff match the filter.</div>`;
      return;
    }

    container.innerHTML = rows.map(s => {
      const sid = Number(s.id);
      const isBlocked = blockedIds.has(sid);
      const isAlreadyUnderSelected = selectedSupId && Number(s.supervisor_id) === selectedSupId;
      const meta = isBlocked
        ? (sid === selectedSupId ? "Selected Supervisor" : "Higher in reporting chain")
        : `Current: ${s.supervisor_name || "Top Level"}`;

      return `
        <label class="checklist-item ${isBlocked ? "disabled" : ""}">
          <input type="checkbox" class="bulk-staff-cb" value="${sid}"
            ${isBlocked ? "disabled" : ""}
            ${isAlreadyUnderSelected ? "checked" : ""} />
          <span>
            ${escapeHtml(s.name)} (${escapeHtml(s.department_name || "-")})
            <span class="checklist-meta">${escapeHtml(meta)}</span>
          </span>
        </label>
      `;
    }).join("");
  }

  function renderReportingTable() {
    const active = getActiveStaff();
    const search = document.getElementById("repSearch").value.trim().toLowerCase();
    const deptFilter = document.getElementById("repDeptFilter").value;
    const unassignedOnly = document.getElementById("repUnassignedOnly").checked;

    const filtered = active.filter(s => {
      if (unassignedOnly && s.supervisor_id) return false;
      if (deptFilter && String(s.department_id) !== deptFilter) return false;
      if (search && !`${s.name} ${s.department_name || ""} ${s.supervisor_name || ""}`.toLowerCase().includes(search)) {
        return false;
      }
      return true;
    });

    const tbody = document.getElementById("reportingTableBody");
    if (!filtered.length) {
      tbody.innerHTML = `<tr><td colspan="4" class="empty-cell">No matching staff records.</td></tr>`;
      return;
    }

    tbody.innerHTML = filtered.map(s => {
      const descendants = getDescendantIds(s.id);
      const options = [`<option value="">-- Top Level (None) --</option>`].concat(
        active
          .filter(cand => Number(cand.id) !== Number(s.id) && !descendants.has(Number(cand.id)))
          .map(cand => {
            const selected = Number(s.supervisor_id) === Number(cand.id) ? "selected" : "";
            const warn = cand.phone ? "" : " [No Phone]";
            return `<option value="${cand.id}" ${selected}>${escapeHtml(cand.name)} (${escapeHtml(cand.department_name || "-")})${warn}</option>`;
          })
      ).join("");

      const currentSup = s.supervisor_name
        ? `${escapeHtml(s.supervisor_name)}${!s.supervisor_phone ? ' <span class="badge badge-warn">No Phone</span>' : ""}`
        : `<span class="badge badge-neutral">Top Level</span>`;

      return `
        <tr>
          <td class="col-name"><strong>${escapeHtml(s.name)}</strong></td>
          <td class="col-dept">${escapeHtml(s.department_name || "-")}</td>
          <td class="col-name">${currentSup}</td>
          <td>
            <select class="inline-sup-select" onchange="assignSingleSupervisor(${s.id}, this.value)">
              ${options}
            </select>
          </td>
        </tr>
      `;
    }).join("");
  }

  function renderOrgTree() {
    const active = getActiveStaff();
    const container = document.getElementById("orgTreeContainer");
    if (!active.length) {
      container.innerHTML = `<div class="muted-text">No active staff registered yet.</div>`;
      return;
    }

    const activeIds = new Set(active.map(s => Number(s.id)));
    const childrenMap = new Map();
    active.forEach(s => {
      const parentKey = (s.supervisor_id && activeIds.has(Number(s.supervisor_id))) ? Number(s.supervisor_id) : 0;
      if (!childrenMap.has(parentKey)) childrenMap.set(parentKey, []);
      childrenMap.get(parentKey).push(s);
    });

    function buildBranch(parentId, visited) {
      const children = childrenMap.get(parentId) || [];
      if (!children.length) return "";
      return `<div class="org-branch">` + children.map(node => {
        if (visited.has(Number(node.id))) return "";
        const nextVisited = new Set(visited);
        nextVisited.add(Number(node.id));
        const subCount = (childrenMap.get(Number(node.id)) || []).length;
        const phoneWarn = (subCount > 0 && !node.phone)
          ? `<span class="badge badge-warn">Missing Phone</span>`
          : "";
        const roleBadge = subCount > 0
          ? `<span class="badge badge-in">Supervisor &bull; ${subCount}</span>`
          : "";
        return `
          <div>
            <div class="org-node">
              <strong>${escapeHtml(node.name)}</strong>
              <span class="badge badge-neutral">${escapeHtml(node.department_name || "-")}</span>
              ${roleBadge}
              ${phoneWarn}
            </div>
            ${buildBranch(Number(node.id), nextVisited)}
          </div>
        `;
      }).join("") + `</div>`;
    }

    container.innerHTML = `<div class="org-root">${buildBranch(0, new Set())}</div>`;
  }

  function renderAllViews() {
    populateDeptDropdowns();
    renderStaffDirectory();
    renderReportingHealth();
    renderBulkSupervisorOptions();
    renderBulkStaffChecklist();
    renderReportingTable();
    renderOrgTree();
  }

  async function loadAdminData() {
    const res = await fetch("api/manage_staff.php");
    const data = await res.json();
    if (!data.ok) throw new Error(data.error || "Unauthorized");

    staffList = data.staff || [];
    deptList = data.departments || [];
    renderAllViews();
  }

  window.editStaffRow = (id) => {
    const s = staffList.find(x => Number(x.id) === Number(id));
    if (!s) return;
    document.getElementById("editStaffId").value = s.id;
    document.getElementById("admName").value = s.name || "";
    document.getElementById("admPhone").value = s.phone || "";
    document.getElementById("admDept").value = String(s.department_id || "");
    document.getElementById("staffFormTitle").textContent = `Edit Staff: ${s.name}`;
    document.getElementById("btnSaveStaff").textContent = "Update Staff";
    document.getElementById("btnCancelEdit").classList.remove("hidden");
    window.scrollTo({ top: 0, behavior: "smooth" });
  };

  window.toggleStaffActive = async (id, isActive) => {
    const msg = isActive
      ? "Restore this staff member to active list?"
      : "Archive this staff member? Their movement history will be preserved, and any staff reporting to them will become unassigned.";
    if (!confirm(msg)) return;

    const res = await fetch("api/manage_staff.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ action: "toggle_active", id, is_active: isActive })
    });
    const data = await res.json();
    if (!data.ok) {
      showBanner("adminSaveBanner", "error", data.error || "Action failed.");
      return;
    }
    const extra = data.cleared_subordinates
      ? ` (${data.cleared_subordinates} staff reporting to them are now unassigned.)`
      : "";
    showBanner("adminSaveBanner", "success", (isActive ? "Staff restored." : "Staff archived.") + extra);
    await loadAdminData();
  };

  window.assignSingleSupervisor = async (staffId, supervisorId) => {
    const res = await fetch("api/manage_staff.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({
        action: "assign_supervisor",
        staff_id: staffId,
        supervisor_id: supervisorId ? Number(supervisorId) : null
      })
    });
    const data = await res.json();
    if (!data.ok) {
      showBanner("reportingBanner", "error", data.error || "Failed to update supervisor.");
      await loadAdminData();
      return;
    }
    showBanner("reportingBanner", "success", "Reporting supervisor updated.");
    await loadAdminData();
  };

  function resetStaffForm() {
    document.getElementById("editStaffId").value = "";
    document.getElementById("admName").value = "";
    document.getElementById("admPhone").value = "";
    document.getElementById("staffFormTitle").textContent = "Register New Staff";
    document.getElementById("btnSaveStaff").textContent = "Register Staff";
    document.getElementById("btnCancelEdit").classList.add("hidden");
  }

  async function saveStaff() {
    const id = document.getElementById("editStaffId").value;
    const name = document.getElementById("admName").value.trim();
    const phone = document.getElementById("admPhone").value.trim();
    const department_id = Number(document.getElementById("admDept").value || 0);

    if (!name || !department_id || !phone) {
      showBanner("adminSaveBanner", "error", "Staff Name, Department, and Phone Number are required.");
      return;
    }

    const res = await fetch("api/manage_staff.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({
        action: "register_staff",
        id: id ? Number(id) : 0,
        name,
        phone,
        department_id
      })
    });
    const data = await res.json();
    if (!data.ok) {
      showBanner("adminSaveBanner", "error", data.error || "Save failed.");
      return;
    }

    showBanner("adminSaveBanner", "success", id ? "Staff updated successfully." : "Staff registered successfully.");
    resetStaffForm();
    await loadAdminData();
  }

  async function saveDepartment() {
    const name = document.getElementById("newDeptName").value.trim();
    if (!name) return;

    const res = await fetch("api/manage_staff.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ action: "add_department", name })
    });
    const data = await res.json();
    if (!data.ok) {
      showBanner("adminSaveBanner", "error", data.error || "Failed to add department.");
      return;
    }
    document.getElementById("newDeptName").value = "";
    document.getElementById("addDeptBox").classList.add("hidden");
    await loadAdminData();
    if (data.department && data.department.id) {
      document.getElementById("admDept").value = String(data.department.id);
    }
    showBanner("adminSaveBanner", "success", `Department "${name}" ready.`);
  }

  async function saveBulkAssign() {
    const supVal = document.getElementById("bulkSupervisorSelect").value;
    const supervisor_id = supVal ? Number(supVal) : null;
    const staff_ids = Array.from(document.querySelectorAll(".bulk-staff-cb:checked")).map(cb => Number(cb.value));

    if (!staff_ids.length) {
      showBanner("reportingBanner", "error", "Please tick at least one staff member.");
      return;
    }

    const res = await fetch("api/manage_staff.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({
        action: "bulk_assign_supervisor",
        supervisor_id,
        staff_ids
      })
    });
    const data = await res.json();
    if (!data.ok) {
      showBanner("reportingBanner", "error", data.error || "Bulk assign failed.");
      return;
    }

    showBanner("reportingBanner", "success", `Updated supervisor for ${data.updated_count} staff member(s).`);
    await loadAdminData();
  }

  function setAnalyticsCurrentMonth() {
    const now = new Date();
    const firstDay = new Date(now.getFullYear(), now.getMonth(), 1).toLocaleDateString("en-CA");
    const today = now.toLocaleDateString("en-CA");
    document.getElementById("anDateFrom").value = firstDay;
    document.getElementById("anDateTo").value = today;
  }

  async function loadStaffAnalytics() {
    if (!document.getElementById("adminPanel")) return;
    const dateFrom = document.getElementById("anDateFrom").value;
    const dateTo = document.getElementById("anDateTo").value;
    const deptVal = document.getElementById("anDeptFilter").value;
    const searchVal = document.getElementById("anStaffSearch").value.trim();

    const params = new URLSearchParams();
    if (dateFrom) params.set("date_from", dateFrom);
    if (dateTo) params.set("date_to", dateTo);
    if (deptVal) params.set("department_id", deptVal);
    if (searchVal) params.set("search", searchVal);

    const tbody = document.getElementById("staffAnalysisBody");
    try {
      const res = await fetch(`api/get_staff_analytics.php?${params.toString()}`);
      const data = await res.json();
      if (!data.ok) throw new Error(data.error || "Failed to load staff analysis");

      const totals = data.totals || {};
      document.getElementById("anStatTotalOut").textContent = totals.total_out || 0;
      document.getElementById("anStatReturned").textContent = totals.returned || 0;
      document.getElementById("anStatPending").textContent = totals.pending_return || 0;
      document.getElementById("anStatDidNotReturn").textContent = totals.did_not_return || 0;
      document.getElementById("anStatNoReturn").textContent = totals.not_returning || 0;

      analyticsRows = data.staff || [];
      if (!analyticsRows.length) {
        tbody.innerHTML = `<tr><td colspan="7" class="empty-cell">No staff movements found for this range.</td></tr>`;
        return;
      }

      tbody.innerHTML = analyticsRows.map(r => `
        <tr>
          <td class="col-name"><strong>${escapeHtml(r.staff_name)}</strong></td>
          <td class="col-dept">${escapeHtml(r.department_name)}</td>
          <td class="col-nowrap"><strong>${r.total_out}</strong></td>
          <td class="col-nowrap"><span class="badge badge-in">${r.returned}</span></td>
          <td class="col-nowrap"><span class="badge badge-out">${r.pending_return}</span></td>
          <td class="col-nowrap"><span class="badge badge-overdue">${r.did_not_return}</span></td>
          <td class="col-nowrap"><span class="badge badge-warn">${r.not_returning}</span></td>
        </tr>
      `).join("");
    } catch (err) {
      tbody.innerHTML = `<tr><td colspan="7" class="empty-cell">Error: ${escapeHtml(err.message)}</td></tr>`;
    }
  }

  function exportAnalyticsCsv() {
    if (!analyticsRows.length) return alert("No records to export.");
    const headers = ["Staff Name", "Department", "Total Out", "Returned", "Pending Return", "Did Not Return", "Not Returning"];
    const rows = analyticsRows.map(r => [
      `"${(r.staff_name || "").replace(/"/g, '""')}"`,
      `"${(r.department_name || "").replace(/"/g, '""')}"`,
      r.total_out,
      r.returned,
      r.pending_return,
      r.did_not_return,
      r.not_returning
    ]);
    const csv = [headers.join(","), ...rows.map(r => r.join(","))].join("\n");
    const blob = new Blob([csv], { type: "text/csv;charset=utf-8;" });
    const a = document.createElement("a");
    a.href = URL.createObjectURL(blob);
    a.download = `KISMEC_Staff_Analysis_${new Date().toISOString().slice(0, 10)}.csv`;
    a.click();
  }

  function setupSubTabs() {
    const tabs = document.querySelectorAll(".sub-tab");
    const panes = document.querySelectorAll(".admin-tab-pane");
    tabs.forEach(tab => {
      tab.addEventListener("click", () => {
        const target = tab.getAttribute("data-target");
        tabs.forEach(t => t.classList.toggle("active", t === tab));
        panes.forEach(p => p.classList.toggle("hidden", p.id !== target));
        if (target === "tabStaffAnalysis") {
          loadStaffAnalytics();
        }
      });
    });
  }

  async function handleAdminLogin(e) {
    e.preventDefault();
    const username = document.getElementById("adminUsername").value.trim();
    const password = document.getElementById("adminPassword").value;
    const errEl = document.getElementById("adminLoginError");

    try {
      const res = await fetch("api/admin_login.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ username, password })
      });
      const data = await res.json();
      if (!data.ok) {
        errEl.textContent = data.error || "Invalid username or password.";
        errEl.classList.remove("hidden");
        return;
      }
      window.location.reload();
    } catch {
      errEl.textContent = "Login failed. Please try again.";
      errEl.classList.remove("hidden");
    }
  }

  async function handleAdminLogout() {
    await fetch("api/admin_logout.php", { method: "POST" });
    window.location.reload();
  }

  window.addEventListener("DOMContentLoaded", async () => {
    const loginForm = document.getElementById("adminLoginForm");
    if (loginForm) {
      loginForm.addEventListener("submit", handleAdminLogin);
      return;
    }

    if (!document.getElementById("adminPanel")) return;

    setupSubTabs();
    document.getElementById("btnAdminLogout").addEventListener("click", handleAdminLogout);

    try {
      await loadAdminData();
      renderQrCodes();
      setAnalyticsCurrentMonth();
      await loadStaffAnalytics();
    } catch (err) {
      console.error("Failed to initialize admin panel:", err);
    }

    document.getElementById("btnSaveStaff").addEventListener("click", saveStaff);
    document.getElementById("btnCancelEdit").addEventListener("click", resetStaffForm);
    document.getElementById("btnReloadAdmin").addEventListener("click", loadAdminData);

    // Add Department toggle
    document.getElementById("btnToggleAddDept").addEventListener("click", () => {
      document.getElementById("addDeptBox").classList.toggle("hidden");
    });
    document.getElementById("btnCancelDept").addEventListener("click", () => {
      document.getElementById("addDeptBox").classList.add("hidden");
    });
    document.getElementById("btnSaveDept").addEventListener("click", saveDepartment);

    // Directory filters
    document.getElementById("admStaffSearch").addEventListener("input", renderStaffDirectory);
    document.getElementById("admStaffDeptFilter").addEventListener("change", renderStaffDirectory);
    document.getElementById("admStaffSort").addEventListener("change", renderStaffDirectory);
    document.getElementById("admShowInactive").addEventListener("change", renderStaffDirectory);

    // Reporting filters & bulk assign
    document.getElementById("bulkSupervisorSort").addEventListener("change", () => {
      renderBulkSupervisorOptions();
      renderBulkStaffChecklist();
    });
    document.getElementById("bulkSupervisorSelect").addEventListener("change", renderBulkStaffChecklist);
    document.getElementById("bulkStaffSearch").addEventListener("input", renderBulkStaffChecklist);
    document.getElementById("bulkDeptFilter").addEventListener("change", renderBulkStaffChecklist);
    document.getElementById("btnBulkSelectAll").addEventListener("click", () => {
      document.querySelectorAll(".bulk-staff-cb:not(:disabled)").forEach(cb => { cb.checked = true; });
    });
    document.getElementById("btnBulkClear").addEventListener("click", () => {
      document.querySelectorAll(".bulk-staff-cb:not(:disabled)").forEach(cb => { cb.checked = false; });
    });
    document.getElementById("btnBulkAssign").addEventListener("click", saveBulkAssign);

    document.getElementById("repSearch").addEventListener("input", renderReportingTable);
    document.getElementById("repDeptFilter").addEventListener("change", renderReportingTable);
    document.getElementById("repUnassignedOnly").addEventListener("change", renderReportingTable);

    // Staff Analysis filters
    document.getElementById("anDateFrom").addEventListener("change", loadStaffAnalytics);
    document.getElementById("anDateTo").addEventListener("change", loadStaffAnalytics);
    document.getElementById("anDeptFilter").addEventListener("change", loadStaffAnalytics);
    document.getElementById("anStaffSearch").addEventListener("input", loadStaffAnalytics);
    document.getElementById("btnAnThisMonth").addEventListener("click", () => {
      setAnalyticsCurrentMonth();
      loadStaffAnalytics();
    });
    document.getElementById("btnAnAllDates").addEventListener("click", () => {
      document.getElementById("anDateFrom").value = "";
      document.getElementById("anDateTo").value = "";
      loadStaffAnalytics();
    });
    document.getElementById("btnAnRefresh").addEventListener("click", loadStaffAnalytics);
    document.getElementById("btnAnExportCsv").addEventListener("click", exportAnalyticsCsv);
  });
})();
