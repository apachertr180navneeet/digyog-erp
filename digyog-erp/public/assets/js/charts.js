/* ==========================================================================
   DIGYOG ERP — ApexCharts Helper & Standard Dashboard Charts
   ========================================================================== */

document.addEventListener("DOMContentLoaded", function () {
  if (typeof ApexCharts === "undefined") return;

  const isDark = document.documentElement.getAttribute("data-bs-theme") === "dark";
  const textColor = isDark ? "#94A3B8" : "#64748B";
  const gridColor = isDark ? "#1F3350" : "#E2E8F0";

  function baseTheme() {
    return {
      chart: { fontFamily: "Inter, sans-serif", toolbar: { show: false }, background: "transparent" },
      grid: { borderColor: gridColor, strokeDashArray: 4 },
      dataLabels: { enabled: false },
      tooltip: { theme: isDark ? "dark" : "light" },
      legend: { labels: { colors: textColor } }
    };
  }

  // Monthly Task Completion Chart
  document.querySelectorAll("[data-chart='monthly-tasks']").forEach((el) => {
    const b = baseTheme();
    new ApexCharts(el, {
      ...b,
      chart: { ...b.chart, type: "area", height: 280 },
      series: [
        { name: "Completed", data: [64, 72, 81, 78, 94, 108, 102, 118, 126, 134, 142, 151] },
        { name: "Created", data: [75, 80, 88, 86, 98, 115, 110, 124, 132, 140, 149, 158] }
      ],
      colors: ["#2563EB", "#16A34A"],
      stroke: { curve: "smooth", width: 2.5 },
      fill: { type: "gradient", gradient: { opacityFrom: 0.25, opacityTo: 0.02 } },
      xaxis: {
        categories: ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"],
        labels: { style: { colors: textColor } }
      },
      yaxis: { labels: { style: { colors: textColor } } }
    }).render();
  });

  // Department-wise Employee Donut
  document.querySelectorAll("[data-chart='dept-employees']").forEach((el) => {
    const b = baseTheme();
    new ApexCharts(el, {
      ...b,
      chart: { ...b.chart, type: "donut", height: 280 },
      series: [14, 11, 5, 7, 4, 3, 4],
      labels: ["Backend", "Frontend", "UI/UX", "QA", "DevOps", "HR", "PM"],
      colors: ["#2563EB", "#0891B2", "#7C3AED", "#16A34A", "#D97706", "#DC2626", "#64748B"],
      legend: { position: "bottom", labels: { colors: textColor } }
    }).render();
  });

  // Project Progress Bar Chart
  document.querySelectorAll("[data-chart='project-progress']").forEach((el) => {
    const b = baseTheme();
    new ApexCharts(el, {
      ...b,
      chart: { ...b.chart, type: "bar", height: 270 },
      series: [{ name: "Completion %", data: [72, 86, 54, 100, 38, 18] }],
      colors: ["#2563EB"],
      plotOptions: { bar: { borderRadius: 6, horizontal: true, barHeight: "55%" } },
      xaxis: {
        max: 100,
        categories: ["PRJ-101 ERP", "PRJ-102 BharatFin", "PRJ-103 KisanMart", "PRJ-104 MedCare", "PRJ-105 EduSpark", "PRJ-106 FleetTrack"],
        labels: { style: { colors: textColor } }
      },
      yaxis: { labels: { style: { colors: textColor } } }
    }).render();
  });

  // Attendance Analytics Stacked Bar
  document.querySelectorAll("[data-chart='attendance-analytics']").forEach((el) => {
    const b = baseTheme();
    new ApexCharts(el, {
      ...b,
      chart: { ...b.chart, type: "bar", height: 260, stacked: true },
      series: [
        { name: "Present", data: [42, 44, 41, 43, 45, 40] },
        { name: "Late", data: [3, 2, 4, 2, 1, 3] },
        { name: "On Leave", data: [2, 1, 2, 2, 1, 3] },
        { name: "Absent", data: [1, 1, 1, 1, 1, 2] }
      ],
      colors: ["#16A34A", "#F59E0B", "#0891B2", "#DC2626"],
      xaxis: { categories: ["Mon", "Tue", "Wed", "Thu", "Fri", "Sat"], labels: { style: { colors: textColor } } },
      yaxis: { labels: { style: { colors: textColor } } }
    }).render();
  });

  // Efficiency Radar / Bar Chart
  document.querySelectorAll("[data-chart='efficiency-breakdown']").forEach((el) => {
    const b = baseTheme();
    new ApexCharts(el, {
      ...b,
      chart: { ...b.chart, type: "bar", height: 270 },
      series: [
        { name: "Weight %", data: [30, 25, 15, 20, 10] },
        { name: "Org Score %", data: [27.4, 22.1, 13.0, 18.2, 9.1] }
      ],
      colors: ["#94A3B8", "#2563EB"],
      plotOptions: { bar: { borderRadius: 5, columnWidth: "52%" } },
      xaxis: {
        categories: ["Task Compl.", "On-Time", "Est. vs Act.", "Quality", "Daily Rep."],
        labels: { style: { colors: textColor } }
      },
      yaxis: { labels: { style: { colors: textColor } } }
    }).render();
  });

  // Payroll Distribution Chart
  document.querySelectorAll("[data-chart='payroll-trend']").forEach((el) => {
    const b = baseTheme();
    new ApexCharts(el, {
      ...b,
      chart: { ...b.chart, type: "line", height: 270 },
      series: [
        { name: "Net Payout (₹ Lakhs)", data: [26.4, 27.1, 27.8, 28.0, 28.6, 29.2] },
        { name: "Deductions (₹ Lakhs)", data: [3.1, 3.2, 3.3, 3.2, 3.4, 3.5] }
      ],
      colors: ["#2563EB", "#DC2626"],
      stroke: { width: 3, curve: "smooth" },
      xaxis: { categories: ["Jul", "Aug", "Sep", "Oct", "Nov", "Dec"], labels: { style: { colors: textColor } } },
      yaxis: { labels: { style: { colors: textColor } } }
    }).render();
  });
});
