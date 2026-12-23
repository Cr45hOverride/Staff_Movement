(() => {
  let cachedRows = [];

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

  function formatDateTime(dtStr) {
    if (!dtStr) return "-";
    const d = new Date(dtStr.replace(" ", "T"));
    if (Number.isNaN(d.getTime())) return dtStr;
    return d.toLocaleString("en-MY", {
      day: "2-digit",
      month: "short",
      hour: "2-digit",
      minute: "2-digit"
    });
  }

  function renderStatusBadge(row) {
    if (row.status === "IN") {
      return `<span class="badge badge-in">IN</span>`;
    }
    if (Number(row.will_return) === 0) {
      return `<span class="badge badge-warn">OUT (Not Returning)</span>`;
    }
    if (Number(row.did_not_return) === 1) {
      return `<span class="badge badge-overdue">OUT (Did Not Return)</span>`;
    }
    return `<span class="badge badge-out">OUT (Will Return)</span>`;
  }

  async function loadDepartments() {
    try {
      const res = await fetch("api/get_options.php");
      const data = await res.json();
      if (!data.ok) return;
      const sel = document.getElementById("filterDepartment");
      sel.innerHTML = `<option value="">All Departments</option>` +
        data.departments.map(d => `<option value="${d.id}">${escapeHtml(d.name)}</option>`).join("");
    } catch (err) {
      console.error("Failed to load departments:", err);
    }
  }

  async function loadDashboard() {
    const dateFrom = document.getElementById("filterDateFrom").value;
    const dateTo = document.getElementById("filterDateTo").value;
    const deptVal = document.getElementById("filterDepartment").value;
    const statusVal = document.getElementById("filterStatus").value;
    const searchVal = document.getElementById("filterSearch").value.trim();

    const params = new URLSearchParams();
    if (dateFrom) params.set("date_from", dateFrom);
    if (dateTo) params.set("date_to", dateTo);
    if (deptVal) params.set("department_id", deptVal);
    if (statusVal) params.set("status", statusVal);
    if (searchVal) params.set("search", searchVal);

    const tbody = document.getElementById("historyTableBody");
    try {
      const res = await fetch(`api/get_dashboard.php?${params.toString()}`);
      const data = await res.json();
      if (!data.ok) throw new Error(data.error || "Failed to load dashboard");

      document.getElementById("statTotalOut").textContent = data.summary.total_out_today;
      document.getElementById("statReturned").textContent = data.summary.returned_today;
      document.getElementById("statNotReturned").textContent = data.summary.not_returned_today;
      document.getElementById("statNoReturn").textContent = data.summary.no_return_today || 0;

      cachedRows = data.history || [];
      if (!cachedRows.length) {
        tbody.innerHTML = `<tr><td colspan="7" class="empty-cell">No movement records found.</td></tr>`;
        return;
      }

      tbody.innerHTML = cachedRows.map(r => `
        <tr>
          <td class="col-name"><strong>${escapeHtml(r.staff_name)}</strong></td>
          <td class="col-dept">${escapeHtml(r.department_name)}</td>
          <td class="col-name">${escapeHtml(r.supervisor_name || "-")}</td>
          <td class="col-reason">${escapeHtml(r.reason)}</td>
          <td class="col-nowrap">${escapeHtml(formatDateTime(r.time_out))}</td>
          <td class="col-nowrap">${escapeHtml(formatDateTime(r.time_in))}</td>
          <td class="col-nowrap">${renderStatusBadge(r)}</td>
        </tr>
      `).join("");
    } catch (err) {
      tbody.innerHTML = `<tr><td colspan="7" class="empty-cell">Error: ${escapeHtml(err.message)}</td></tr>`;
    }
  }

  function exportCsv() {
    if (!cachedRows.length) return alert("No records to export.");
    const headers = ["Staff Name", "Department", "Supervisor", "Reason", "Will Return", "Time Out", "Time In", "Status"];
    const rows = cachedRows.map(r => [
      `"${(r.staff_name || "").replace(/"/g, '""')}"`,
      `"${(r.department_name || "").replace(/"/g, '""')}"`,
      `"${(r.supervisor_name || "").replace(/"/g, '""')}"`,
      `"${(r.reason || "").replace(/"/g, '""')}"`,
      `"${Number(r.will_return) === 0 ? "No (Not Returning)" : "Yes (Will Return)"}"`,
      `"${r.time_out || ""}"`,
      `"${r.time_in || ""}"`,
      `"${Number(r.did_not_return) === 1 ? "OUT (Did Not Return)" : (r.status || "")}"`
    ]);
    const csv = [headers.join(","), ...rows.map(r => r.join(","))].join("\n");
    const blob = new Blob([csv], { type: "text/csv;charset=utf-8;" });
    const a = document.createElement("a");
    a.href = URL.createObjectURL(blob);
    a.download = `KISMEC_Staff_Movement_${new Date().toISOString().slice(0, 10)}.csv`;
    a.click();
  }

  window.addEventListener("DOMContentLoaded", async () => {
    const today = new Date().toLocaleDateString("en-CA"); // YYYY-MM-DD
    document.getElementById("filterDateFrom").value = today;
    document.getElementById("filterDateTo").value = today;

    await loadDepartments();
    await loadDashboard();

    document.getElementById("filterDateFrom").addEventListener("change", loadDashboard);
    document.getElementById("filterDateTo").addEventListener("change", loadDashboard);
    document.getElementById("filterDepartment").addEventListener("change", loadDashboard);
    document.getElementById("filterStatus").addEventListener("change", loadDashboard);
    document.getElementById("filterSearch").addEventListener("input", loadDashboard);
    document.getElementById("btnRefreshDash").addEventListener("click", loadDashboard);
    document.getElementById("btnTodayDates").addEventListener("click", () => {
      const t = new Date().toLocaleDateString("en-CA");
      document.getElementById("filterDateFrom").value = t;
      document.getElementById("filterDateTo").value = t;
      loadDashboard();
    });
    document.getElementById("btnShowAllDates").addEventListener("click", () => {
      document.getElementById("filterDateFrom").value = "";
      document.getElementById("filterDateTo").value = "";
      loadDashboard();
    });
    document.getElementById("btnExportCsv").addEventListener("click", exportCsv);
  });
})();
