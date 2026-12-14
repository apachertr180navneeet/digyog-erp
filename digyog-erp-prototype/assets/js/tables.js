/* ==========================================================================
   DIGYOG ERP — Table Search, Filter & Demo Export Helpers
   ========================================================================== */

document.addEventListener("DOMContentLoaded", function () {
  // Bind table search inputs
  document.querySelectorAll("[data-table-search]").forEach((input) => {
    const tableId = input.dataset.tableSearch;
    const table = document.getElementById(tableId);
    if (!table) return;

    input.addEventListener("input", function () {
      const q = this.value.trim().toLowerCase();
      let visible = 0;
      table.querySelectorAll("tbody tr").forEach((tr) => {
        const match = tr.textContent.toLowerCase().includes(q);
        tr.style.display = match ? "" : "none";
        if (match) visible++;
      });
      const countBadge = document.querySelector(`[data-table-count="${tableId}"]`);
      if (countBadge) countBadge.textContent = visible;
    });
  });

  // Bind status/department select filters
  document.querySelectorAll("[data-table-filter]").forEach((select) => {
    const tableId = select.dataset.tableFilter;
    const table = document.getElementById(tableId);
    if (!table) return;

    select.addEventListener("change", function () {
      const val = this.value.trim().toLowerCase();
      table.querySelectorAll("tbody tr").forEach((tr) => {
        if (!val || val === "all") {
          tr.style.display = "";
        } else {
          tr.style.display = tr.textContent.toLowerCase().includes(val) ? "" : "none";
        }
      });
    });
  });

  // Export CSV demo
  document.querySelectorAll("[data-export]").forEach((btn) => {
    btn.addEventListener("click", function () {
      const fmt = this.dataset.export || "CSV";
      window.showToast(`Demo: ${fmt.toUpperCase()} export prepared for download.`, "primary");
    });
  });
});
