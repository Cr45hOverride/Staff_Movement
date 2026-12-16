(() => {
  const STORAGE_KEY = "kismec_staff_profile_v1";
  let optionsData = { departments: [], staff: [] };
  let isChangingStaff = false;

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

  function getSavedProfile() {
    try {
      const raw = localStorage.getItem(STORAGE_KEY);
      return raw ? JSON.parse(raw) : null;
    } catch {
      return null;
    }
  }

  function saveProfile(profile) {
    localStorage.setItem(STORAGE_KEY, JSON.stringify(profile));
  }

  function clearSavedProfile() {
    localStorage.removeItem(STORAGE_KEY);
  }

  function showBanner(type, msg) {
    const el = document.getElementById("statusBanner");
    el.className = `banner banner-${type}`;
    el.textContent = msg;
    el.classList.remove("hidden");
  }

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
      year: "numeric",
      hour: "2-digit",
      minute: "2-digit"
    });
  }

  function findStaffById(id) {
    return (optionsData.staff || []).find(s => Number(s.id) === Number(id)) || null;
  }

  function populateStaffDropdown() {
    const deptVal = document.getElementById("staffDeptFilter").value;
    const searchVal = document.getElementById("staffSearchInput").value.trim().toLowerCase();
    const sel = document.getElementById("staffSelect");
    const prevVal = sel.value;

    const filtered = (optionsData.staff || []).filter(s => {
      if (deptVal && String(s.department_id) !== deptVal) return false;
      if (searchVal && !`${s.name} ${s.department_name || ""}`.toLowerCase().includes(searchVal)) return false;
      return true;
    });

    if (!filtered.length) {
      sel.innerHTML = `<option value="">-- No matching registered staff --</option>`;
    } else {
      sel.innerHTML = `<option value="">-- Select Your Name --</option>` +
        filtered.map(s => {
          const dept = s.department_name ? ` (${s.department_name})` : "";
          return `<option value="${s.id}">${escapeHtml(s.name + dept)}</option>`;
        }).join("");
    }

    if (prevVal && filtered.some(s => String(s.id) === prevVal)) {
      sel.value = prevVal;
    } else {
      const saved = getSavedProfile();
      if (saved && saved.staff_id && filtered.some(s => String(s.id) === String(saved.staff_id))) {
        sel.value = String(saved.staff_id);
      }
    }
    updateSelectedStaffPreview();
  }

  function updateSelectedStaffPreview() {
    const selId = Number(document.getElementById("staffSelect").value || 0);
    const previewBox = document.getElementById("selectedStaffPreview");
    const staff = selId ? findStaffById(selId) : null;

    if (!staff) {
      previewBox.classList.add("hidden");
      return;
    }

    previewBox.classList.remove("hidden");
    document.getElementById("previewStaffName").textContent = staff.name;
    const supLabel = staff.supervisor_name
      ? `Supervisor: ${staff.supervisor_name}${staff.supervisor_phone ? "" : " (No WhatsApp No.)"}`
      : "No Supervisor Assigned";
    document.getElementById("previewStaffMeta").textContent = `${staff.department_name || "-"} • ${supLabel}`;
  }

  function renderProfileUI() {
    const profile = getSavedProfile();
    const savedBox = document.getElementById("savedProfileBox");
    const formBox = document.getElementById("profileFormBox");

    if (profile && profile.staff_id && !isChangingStaff) {
      savedBox.classList.remove("hidden");
      formBox.classList.add("hidden");
      document.getElementById("displayProfileName").textContent = profile.name;
      const supLabel = profile.supervisor_name
        ? `Supervisor: ${profile.supervisor_name}`
        : "No Supervisor Assigned";
      document.getElementById("displayProfileMeta").textContent = `${profile.department_name || "-"} • ${supLabel}`;
    } else {
      savedBox.classList.add("hidden");
      formBox.classList.remove("hidden");
      populateStaffDropdown();
    }
  }

  function applyQrModeUI(mode) {
    const modeBanner = document.getElementById("modeBanner");
    const reasonGroup = document.getElementById("reasonGroup");
    const willReturnGroup = document.getElementById("willReturnGroup");
    const btnOut = document.getElementById("btnClockOut");
    const btnIn = document.getElementById("btnClockIn");
    const actionGrid = document.getElementById("actionGrid");

    if (mode === "out") {
      modeBanner.textContent = "QR OUT Mode — Select your name, reason, and whether you will return.";
      modeBanner.classList.remove("hidden");
      btnIn.classList.add("hidden");
      actionGrid.classList.add("single-col");
    } else if (mode === "in") {
      modeBanner.textContent = "QR IN Mode — Recording your return to office.";
      modeBanner.classList.remove("hidden");
      reasonGroup.classList.add("hidden");
      willReturnGroup.classList.add("hidden");
      btnOut.classList.add("hidden");
      actionGrid.classList.add("single-col");
    }
  }

  function updateReturnToggleStyles() {
    const val = document.querySelector('input[name="willReturn"]:checked')?.value || "1";
    document.getElementById("optReturnYes").classList.toggle("selected-yes", val === "1");
    document.getElementById("optReturnNo").classList.toggle("selected-no", val === "0");
  }

  async function loadOptions() {
    try {
      const res = await fetch("api/get_options.php");
      const data = await res.json();
      if (!data.ok) throw new Error(data.error || "Failed to load options");
      optionsData = data;

      const deptSel = document.getElementById("staffDeptFilter");
      deptSel.innerHTML = `<option value="">All Departments</option>` +
        (data.departments || []).map(d => `<option value="${d.id}">${escapeHtml(d.name)}</option>`).join("");

      // Refresh saved profile from authoritative server data (in case Admin changed Dept/Supervisor)
      const saved = getSavedProfile();
      if (saved && saved.staff_id) {
        const fresh = findStaffById(saved.staff_id);
        if (fresh) {
          saveProfile({
            staff_id: fresh.id,
            name: fresh.name,
            department_id: fresh.department_id,
            department_name: fresh.department_name,
            supervisor_id: fresh.supervisor_id,
            supervisor_name: fresh.supervisor_name || ""
          });
        } else {
          clearSavedProfile();
        }
      }

      renderProfileUI();
    } catch (err) {
      showBanner("error", "Database connection error: " + err.message);
    }
  }

  function resolveSelectedStaffId() {
    const saved = getSavedProfile();
    if (saved && saved.staff_id && !isChangingStaff) {
      return Number(saved.staff_id);
    }
    return Number(document.getElementById("staffSelect").value || 0);
  }

  async function handleClockOut() {
    const staffId = resolveSelectedStaffId();
    const reason = document.getElementById("outReason").value.trim();
    const willReturn = Number(document.querySelector('input[name="willReturn"]:checked')?.value ?? 1);

    if (!staffId) {
      showBanner("error", "Please select your name from the registered staff list.");
      return;
    }
    if (!reason) {
      showBanner("error", "Please enter your Reason for going out.");
      return;
    }

    const btn = document.getElementById("btnClockOut");
    btn.disabled = true;
    showBanner("warn", "Recording Time Out...");

    try {
      const res = await fetch("api/clock_out.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          staff_id: staffId,
          reason,
          will_return: willReturn
        })
      });
      const data = await res.json();
      if (!data.ok) throw new Error(data.error || "Failed to clock out");

      saveProfile({
        staff_id: data.staff.id,
        name: data.staff.name,
        department_id: data.staff.department_id,
        department_name: data.staff.department_name,
        supervisor_id: data.staff.supervisor_id,
        supervisor_name: data.supervisor ? data.supervisor.name : ""
      });
      isChangingStaff = false;
      renderProfileUI();

      const returnLabel = Number(data.movement.will_return) === 1
        ? "Yes (Will Return)"
        : "No (Not Coming Back)";

      showBanner("success", `Clocked OUT at ${formatDateTime(data.movement.time_out)} • Return: ${returnLabel}`);
      document.getElementById("outReason").value = "";

      const resultCard = document.getElementById("resultCard");
      resultCard.classList.remove("hidden");

      if (data.supervisor && data.supervisor.phone) {
        const phone = data.supervisor.phone.replace(/\D/g, "");
        const msg = encodeURIComponent(
          `Salam ${data.supervisor.name},\n` +
          `Staff Movement Notification (OUT)\n` +
          `Name: ${data.staff.name}\n` +
          `Department: ${data.staff.department_name}\n` +
          `Time Out: ${formatDateTime(data.movement.time_out)}\n` +
          `Reason: ${data.movement.reason}\n` +
          `Return to Office: ${returnLabel}\n` +
          `Status: OUT`
        );
        const waUrl = `https://wa.me/${phone}?text=${msg}`;
        resultCard.innerHTML = `
          <div><strong>Notifying Supervisor:</strong> ${escapeHtml(data.supervisor.name)}</div>
          <div><strong>Return Plan:</strong> ${escapeHtml(returnLabel)}</div>
          <a class="btn-whatsapp" href="${waUrl}" target="_blank" rel="noopener noreferrer">Send WhatsApp to Supervisor</a>
        `;
        window.open(waUrl, "_blank", "noopener,noreferrer");
      } else if (data.supervisor) {
        resultCard.innerHTML = `
          <div><strong>OUT recorded (${escapeHtml(returnLabel)}).</strong> Supervisor (${escapeHtml(data.supervisor.name)}) has no WhatsApp phone number set in Admin.</div>
        `;
      } else {
        resultCard.innerHTML = `
          <div><strong>OUT recorded (${escapeHtml(returnLabel)}).</strong> No supervisor is assigned to your profile in Admin.</div>
        `;
      }
    } catch (err) {
      showBanner("error", err.message);
    } finally {
      btn.disabled = false;
    }
  }

  async function handleClockIn() {
    const staffId = resolveSelectedStaffId();
    if (!staffId) {
      showBanner("error", "Please select your name from the registered staff list first.");
      return;
    }

    const btn = document.getElementById("btnClockIn");
    btn.disabled = true;
    showBanner("warn", "Recording Clock In...");

    try {
      const res = await fetch("api/clock_in.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ staff_id: staffId })
      });
      const data = await res.json();
      if (!data.ok) throw new Error(data.error || "Failed to clock in");

      const fresh = findStaffById(data.staff.id);
      saveProfile({
        staff_id: data.staff.id,
        name: data.staff.name,
        department_id: data.staff.department_id,
        department_name: data.staff.department_name,
        supervisor_id: data.staff.supervisor_id,
        supervisor_name: fresh ? (fresh.supervisor_name || "") : ""
      });
      isChangingStaff = false;
      renderProfileUI();

      showBanner("success", `${data.message} — Status is now IN.`);
      const resultCard = document.getElementById("resultCard");
      resultCard.classList.remove("hidden");
      resultCard.innerHTML = `
        <div><strong>Staff:</strong> ${escapeHtml(data.staff.name)} (${escapeHtml(data.staff.department_name)})</div>
        <div><strong>Time Out:</strong> ${escapeHtml(formatDateTime(data.movement.time_out))}</div>
        <div><strong>Time In:</strong> ${escapeHtml(formatDateTime(data.movement.time_in))}</div>
        <div><strong>Status:</strong> <span class="badge badge-in">IN</span></div>
      `;
    } catch (err) {
      showBanner("error", err.message);
    } finally {
      btn.disabled = false;
    }
  }

  window.addEventListener("DOMContentLoaded", async () => {
    const params = new URLSearchParams(window.location.search);
    const mode = (params.get("mode") || "").toLowerCase();
    applyQrModeUI(mode);

    document.getElementById("btnEditProfile").addEventListener("click", () => {
      isChangingStaff = true;
      renderProfileUI();
    });
    document.getElementById("staffDeptFilter").addEventListener("change", populateStaffDropdown);
    document.getElementById("staffSearchInput").addEventListener("input", populateStaffDropdown);
    document.getElementById("staffSelect").addEventListener("change", updateSelectedStaffPreview);

    document.querySelectorAll('input[name="willReturn"]').forEach(r => {
      r.addEventListener("change", updateReturnToggleStyles);
    });

    document.getElementById("btnClockOut").addEventListener("click", handleClockOut);
    document.getElementById("btnClockIn").addEventListener("click", handleClockIn);

    await loadOptions();

    // If staff scanned the IN QR and already has a valid saved profile, auto-clock in once per page load
    const saved = getSavedProfile();
    if (mode === "in" && saved && saved.staff_id && !sessionStorage.getItem("kismec_auto_in_done")) {
      sessionStorage.setItem("kismec_auto_in_done", "1");
      handleClockIn();
    } else if (mode !== "in") {
      sessionStorage.removeItem("kismec_auto_in_done");
    }
  });
})();
