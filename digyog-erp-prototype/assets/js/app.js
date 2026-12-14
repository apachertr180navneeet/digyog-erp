/* ==========================================================================
   DIGYOG ERP — Global App JS (Theme Switch, Toasts, Attendance, Timer, Kanban)
   ========================================================================== */

(function () {
  const THEME_KEY = "digyog_theme";

  // Apply saved theme immediately
  function applyTheme(theme) {
    const t = theme === "dark" ? "dark" : "light";
    document.documentElement.setAttribute("data-bs-theme", t);
    document.documentElement.setAttribute("data-theme", t);
    const icon = document.querySelector("#themeToggleBtn i");
    if (icon) {
      icon.className = t === "dark" ? "bi bi-sun-fill" : "bi bi-moon-stars";
    }
  }

  const savedTheme = localStorage.getItem(THEME_KEY) || "light";
  applyTheme(savedTheme);

  // Toast helper
  window.showToast = function (message, type = "primary") {
    let container = document.getElementById("erpToastContainer");
    if (!container) {
      container = document.createElement("div");
      container.id = "erpToastContainer";
      container.className = "toast-container position-fixed bottom-0 end-0 p-3";
      document.body.appendChild(container);
    }
    const iconMap = {
      success: "bi-check-circle-fill text-success",
      danger: "bi-x-circle-fill text-danger",
      warning: "bi-exclamation-triangle-fill text-warning",
      primary: "bi-info-circle-fill text-primary"
    };
    const toastEl = document.createElement("div");
    toastEl.className = "toast align-items-center border-0 shadow-lg show mb-2";
    toastEl.setAttribute("role", "alert");
    toastEl.style.background = "var(--dyg-surface)";
    toastEl.style.color = "var(--dyg-text)";
    toastEl.innerHTML = `
      <div class="d-flex">
        <div class="toast-body d-flex align-items-center gap-2">
          <i class="bi ${iconMap[type] || iconMap.primary}"></i>
          <span>${message}</span>
        </div>
        <button type="button" class="btn-close me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
      </div>`;
    container.appendChild(toastEl);
    setTimeout(() => {
      toastEl.remove();
    }, 3500);
  };

  // Generic demo action handler
  window.demoAction = function (label, type = "success") {
    window.showToast(label, type);
  };

  // Approval demo handler (Leave / Payroll / Timesheet / Daily Report)
  window.handleApprovalAction = function (btn, action, stage) {
    const row = btn.closest("tr, .card");
    const statusBadge = row ? row.querySelector("[data-status-badge]") : null;
    if (statusBadge) {
      if (action === "approve") {
        statusBadge.className = "badge-soft badge-soft-success";
        statusBadge.textContent = stage === "hr" ? "Final Approved" : "Manager Approved";
      } else {
        statusBadge.className = "badge-soft badge-soft-danger";
        statusBadge.textContent = "Rejected — Returned for Correction";
      }
    }
    window.showToast(
      action === "approve"
        ? `Demo: ${stage === "hr" ? "HR final approval" : "Manager approval"} recorded.`
        : "Demo: Request rejected and returned with reason.",
      action === "approve" ? "success" : "danger"
    );
  };

  // Live Clock & Attendance Demo State
  function initAttendanceConsole() {
    const clockEl = document.getElementById("liveClockDisplay");
    const btnIn = document.getElementById("btnCheckIn");
    const btnOut = document.getElementById("btnCheckOut");
    const btnBreakStart = document.getElementById("btnBreakStart");
    const btnBreakEnd = document.getElementById("btnBreakEnd");
    const statusEl = document.getElementById("attendanceLiveStatus");

    if (clockEl) {
      const updateClock = () => {
        const now = new Date();
        clockEl.textContent = now.toLocaleTimeString("en-IN", {
          hour12: false,
          timeZone: "Asia/Kolkata"
        });
      };
      updateClock();
      setInterval(updateClock, 1000);
    }

    let state = localStorage.getItem("digyog_att_state") || "checked_in";
    function syncUI() {
      if (!btnIn || !btnOut || !statusEl) return;
      if (state === "checked_out") {
        btnIn.disabled = false;
        btnOut.disabled = true;
        if (btnBreakStart) btnBreakStart.disabled = true;
        if (btnBreakEnd) btnBreakEnd.disabled = true;
        statusEl.className = "badge-soft badge-soft-secondary";
        statusEl.textContent = "Checked Out";
      } else if (state === "on_break") {
        btnIn.disabled = true;
        btnOut.disabled = true;
        if (btnBreakStart) btnBreakStart.disabled = true;
        if (btnBreakEnd) btnBreakEnd.disabled = false;
        statusEl.className = "badge-soft badge-soft-warning";
        statusEl.textContent = "On Break";
      } else {
        btnIn.disabled = true;
        btnOut.disabled = false;
        if (btnBreakStart) btnBreakStart.disabled = false;
        if (btnBreakEnd) btnBreakEnd.disabled = true;
        statusEl.className = "badge-soft badge-soft-success";
        statusEl.textContent = "Checked In (Active Session)";
      }
    }
    syncUI();

    if (btnIn) btnIn.addEventListener("click", () => { state = "checked_in"; localStorage.setItem("digyog_att_state", state); syncUI(); showToast("Demo: Checked In at server timestamp (IST).", "success"); });
    if (btnOut) btnOut.addEventListener("click", () => { state = "checked_out"; localStorage.setItem("digyog_att_state", state); syncUI(); showToast("Demo: Checked Out. Net working hours updated.", "primary"); });
    if (btnBreakStart) btnBreakStart.addEventListener("click", () => { state = "on_break"; localStorage.setItem("digyog_att_state", state); syncUI(); showToast("Demo: Break started. Active session paused.", "warning"); });
    if (btnBreakEnd) btnBreakEnd.addEventListener("click", () => { state = "checked_in"; localStorage.setItem("digyog_att_state", state); syncUI(); showToast("Demo: Break ended. Working session resumed.", "success"); });
  }

  // Active Work Timer (Time Tracking Module)
  function initWorkTimer() {
    const timerEl = document.getElementById("activeTimerDisplay");
    if (!timerEl) return;
    let seconds = parseInt(localStorage.getItem("digyog_timer_sec") || "5423", 10);
    let running = false;
    let interval = null;

    const render = () => {
      const h = String(Math.floor(seconds / 3600)).padStart(2, "0");
      const m = String(Math.floor((seconds % 3600) / 60)).padStart(2, "0");
      const s = String(seconds % 60).padStart(2, "0");
      timerEl.textContent = `${h}:${m}:${s}`;
    };
    render();

    const startBtn = document.getElementById("timerStartBtn");
    const pauseBtn = document.getElementById("timerPauseBtn");
    const stopBtn = document.getElementById("timerStopBtn");
    const badge = document.getElementById("timerStateBadge");

    if (startBtn) startBtn.addEventListener("click", () => {
      if (running) return;
      running = true;
      interval = setInterval(() => {
        seconds++;
        localStorage.setItem("digyog_timer_sec", seconds);
        render();
      }, 1000);
      if (badge) { badge.className = "badge-soft badge-soft-success"; badge.textContent = "Running (Single Active Timer)"; }
      showToast("Demo: Task timer started.", "success");
    });

    if (pauseBtn) pauseBtn.addEventListener("click", () => {
      running = false;
      clearInterval(interval);
      if (badge) { badge.className = "badge-soft badge-soft-warning"; badge.textContent = "Paused"; }
      showToast("Demo: Task timer paused.", "warning");
    });

    if (stopBtn) stopBtn.addEventListener("click", () => {
      running = false;
      clearInterval(interval);
      showToast(`Demo: Logged ${timerEl.textContent} to timesheet.`, "primary");
      seconds = 0;
      localStorage.setItem("digyog_timer_sec", "0");
      render();
      if (badge) { badge.className = "badge-soft badge-soft-secondary"; badge.textContent = "Stopped"; }
    });
  }

  // Kanban Drag and Drop
  function initKanban() {
    const cards = document.querySelectorAll(".kanban-card[draggable='true']");
    const cols = document.querySelectorAll(".kanban-cards");
    if (!cards.length || !cols.length) return;

    let draggedCard = null;

    cards.forEach((card) => {
      card.addEventListener("dragstart", () => {
        draggedCard = card;
        card.classList.add("dragging");
      });
      card.addEventListener("dragend", () => {
        card.classList.remove("dragging");
        draggedCard = null;
        document.querySelectorAll(".kanban-col").forEach((c) => c.classList.remove("drag-over"));
        updateCounts();
      });
    });

    cols.forEach((col) => {
      const parentCol = col.closest(".kanban-col");
      col.addEventListener("dragover", (e) => {
        e.preventDefault();
        if (parentCol) parentCol.classList.add("drag-over");
      });
      col.addEventListener("dragleave", () => {
        if (parentCol) parentCol.classList.remove("drag-over");
      });
      col.addEventListener("drop", (e) => {
        e.preventDefault();
        if (parentCol) parentCol.classList.remove("drag-over");
        if (draggedCard) {
          col.appendChild(draggedCard);
          const colName = parentCol ? parentCol.dataset.status || "column" : "column";
          showToast(`Demo: Task moved to ${colName}.`, "success");
        }
      });
    });

    function updateCounts() {
      document.querySelectorAll(".kanban-col").forEach((col) => {
        const countEl = col.querySelector(".kanban-count");
        const count = col.querySelectorAll(".kanban-card").length;
        if (countEl) countEl.textContent = count;
      });
    }
  }

  // Confirmation modal helper
  window.confirmDelete = function (itemLabel) {
    const target = document.getElementById("deleteItemName");
    if (target) target.textContent = itemLabel || "this record";
    const modalEl = document.getElementById("confirmDeleteModal");
    if (modalEl && window.bootstrap) {
      new bootstrap.Modal(modalEl).show();
    } else if (confirm(`Delete ${itemLabel || "this record"}? (Demo only)`)) {
      showToast(`Demo: Deleted ${itemLabel || "record"}.`, "danger");
    }
  };

  document.addEventListener("DOMContentLoaded", function () {
    applyTheme(localStorage.getItem(THEME_KEY) || "light");

    const themeBtn = document.getElementById("themeToggleBtn");
    if (themeBtn) {
      themeBtn.addEventListener("click", function () {
        const next = document.documentElement.getAttribute("data-bs-theme") === "dark" ? "light" : "dark";
        localStorage.setItem(THEME_KEY, next);
        applyTheme(next);
        showToast(`Switched to ${next} mode.`, "primary");
      });
    }

    // Initialize Bootstrap tooltips
    if (window.bootstrap) {
      document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => {
        new bootstrap.Tooltip(el);
      });
    }

    // Bind delete confirm button
    const confirmDelBtn = document.getElementById("confirmDeleteActionBtn");
    if (confirmDelBtn) {
      confirmDelBtn.addEventListener("click", function () {
        const modalEl = document.getElementById("confirmDeleteModal");
        if (modalEl && window.bootstrap) {
          bootstrap.Modal.getInstance(modalEl)?.hide();
        }
        showToast("Demo: Record deleted (simulated in prototype).", "danger");
      });
    }

    initAttendanceConsole();
    initWorkTimer();
    initKanban();
  });
})();
