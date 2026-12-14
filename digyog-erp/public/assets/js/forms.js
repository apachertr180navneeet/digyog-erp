/* ==========================================================================
   DIGYOG ERP — Form Validation & Demo Save Handler
   ========================================================================== */

document.addEventListener("DOMContentLoaded", function () {
  const forms = document.querySelectorAll("form.needs-validation");

  forms.forEach((form) => {
    form.addEventListener("submit", function (event) {
      event.preventDefault();
      event.stopPropagation();

      if (!form.checkValidity()) {
        form.classList.add("was-validated");
        window.showToast("Please complete all required fields highlighted in red.", "warning");
        return;
      }

      form.classList.add("was-validated");
      const msg = form.dataset.successMsg || "Demo: Form saved successfully (prototype mode).";
      window.showToast(msg, "success");
    });
  });

  // File dropzone visual feedback
  document.querySelectorAll(".dropzone-box").forEach((box) => {
    box.addEventListener("click", () => {
      const input = box.querySelector('input[type="file"]');
      if (input) input.click();
    });
  });

  // Payroll live calculation preview if inputs exist
  const salInput = document.getElementById("calcMonthlySalary");
  const divInput = document.getElementById("calcDivisor");
  const payDaysInput = document.getElementById("calcPayableDays");
  const addEarnInput = document.getElementById("calcAdditionalEarnings");
  const dedInput = document.getElementById("calcDeductions");

  function recalcPayroll() {
    if (!salInput || !divInput || !payDaysInput) return;
    const monthly = parseFloat(salInput.value) || 0;
    const divisor = parseFloat(divInput.value) || 30;
    const days = parseFloat(payDaysInput.value) || 0;
    const earn = parseFloat(addEarnInput?.value) || 0;
    const ded = parseFloat(dedInput?.value) || 0;
    const perDay = monthly / divisor;
    const gross = perDay * days;
    const net = gross + earn - ded;

    const pdEl = document.getElementById("calcPerDayOut");
    const grEl = document.getElementById("calcGrossOut");
    const ntEl = document.getElementById("calcNetOut");
    if (pdEl) pdEl.textContent = "₹" + perDay.toFixed(2);
    if (grEl) grEl.textContent = "₹" + Math.round(gross).toLocaleString("en-IN");
    if (ntEl) ntEl.textContent = "₹" + Math.round(net).toLocaleString("en-IN");
  }

  [salInput, divInput, payDaysInput, addEarnInput, dedInput].forEach((el) => {
    if (el) el.addEventListener("input", recalcPayroll);
  });
  recalcPayroll();
});
