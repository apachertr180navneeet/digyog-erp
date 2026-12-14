/* ==========================================================================
   DIGYOG ERP — Sidebar, Active State, Quick Search & Mobile Bottom App Bar
   ========================================================================== */

(function () {
  const SIDEBAR_KEY = "digyog_sidebar_collapsed";

  function initSidebar() {
    const body = document.body;
    const collapseBtn = document.getElementById("sidebarToggleBtn");
    const mobileBtn = document.getElementById("mobileMenuBtn");
    const backdrop = document.getElementById("sidebarBackdrop");

    if (window.innerWidth >= 992 && localStorage.getItem(SIDEBAR_KEY) === "1") {
      body.classList.add("sidebar-collapsed");
    }

    if (collapseBtn) {
      collapseBtn.addEventListener("click", function () {
        if (window.innerWidth < 992) {
          body.classList.toggle("sidebar-mobile-open");
        } else {
          body.classList.toggle("sidebar-collapsed");
          localStorage.setItem(
            SIDEBAR_KEY,
            body.classList.contains("sidebar-collapsed") ? "1" : "0"
          );
        }
      });
    }

    if (mobileBtn) {
      mobileBtn.addEventListener("click", function () {
        body.classList.toggle("sidebar-mobile-open");
      });
    }

    if (backdrop) {
      backdrop.addEventListener("click", function () {
        body.classList.remove("sidebar-mobile-open");
      });
    }

    document.addEventListener("keydown", function (e) {
      if (e.key === "Escape") {
        body.classList.remove("sidebar-mobile-open");
      }
    });

    // Keep active submenu expanded
    const activeLink = document.querySelector(".sidebar-submenu a.active");
    if (activeLink) {
      const collapseEl = activeLink.closest(".collapse");
      if (collapseEl) {
        collapseEl.classList.add("show");
        const trigger = document.querySelector(
          `[data-bs-target="#${collapseEl.id}"]`
        );
        if (trigger) {
          trigger.setAttribute("aria-expanded", "true");
          trigger.classList.add("active");
        }
      }
      setTimeout(() => {
        activeLink.scrollIntoView({ block: "nearest" });
      }, 100);
    }
  }

  // Inject modern Mobile Bottom App Bar across all authenticated pages
  function initMobileBottomNav() {
    if (!document.getElementById("erpSidebar")) return;
    if (document.querySelector(".mobile-bottom-nav")) return;

    const brandLink = document.querySelector(".sidebar-brand");
    const brandHref = brandLink ? brandLink.getAttribute("href") : "../../pages/dashboard/index.html";
    // brandHref ends with /pages/dashboard/index.html -> derive prefix
    const idx = brandHref.indexOf("/pages/");
    const prefix = idx !== -1 ? brandHref.slice(0, idx) : "../..";
    const path = window.location.pathname.replace(/\\/g, "/");

    const isActive = (seg) => (path.includes(`/pages/${seg}/`) ? "active" : "");

    const nav = document.createElement("nav");
    nav.className = "mobile-bottom-nav";
    nav.setAttribute("aria-label", "Mobile Quick Navigation");
    nav.innerHTML = `
      <a href="${prefix}/pages/dashboard/index.html" class="${isActive("dashboard")}">
        <i class="bi bi-grid-1x2-fill"></i><span>Home</span>
      </a>
      <a href="${prefix}/pages/tasks/kanban.html" class="${isActive("tasks")}">
        <i class="bi bi-kanban-fill"></i><span>Tasks</span>
      </a>
      <a href="${prefix}/pages/attendance/index.html" class="${isActive("attendance")}">
        <i class="bi bi-clock-fill"></i><span>Attend</span>
      </a>
      <a href="${prefix}/pages/leaves/index.html" class="${isActive("leaves")}">
        <i class="bi bi-calendar2-check-fill"></i><span>Leaves</span>
      </a>
      <button type="button" id="mobileBottomMenuBtn">
        <i class="bi bi-list"></i><span>Menu</span>
      </button>
    `;
    document.body.appendChild(nav);

    const menuBtn = document.getElementById("mobileBottomMenuBtn");
    if (menuBtn) {
      menuBtn.addEventListener("click", () => {
        document.body.classList.toggle("sidebar-mobile-open");
      });
    }
  }

  function initQuickSearch() {
    const searchInput = document.getElementById("globalSearchInput");
    if (!searchInput) return;
    searchInput.addEventListener("input", function () {
      const q = this.value.trim().toLowerCase();
      const rows = document.querySelectorAll("table.table-erp tbody tr");
      if (rows.length > 0) {
        rows.forEach((tr) => {
          tr.style.display = tr.textContent.toLowerCase().includes(q) ? "" : "none";
        });
      }
    });
  }

  document.addEventListener("DOMContentLoaded", function () {
    initSidebar();
    initMobileBottomNav();
    initQuickSearch();
  });
})();
