# Digyog IT Company Management ERP — HTML5 & Bootstrap 5.3 Prototype

A complete, multi-page, responsive frontend ERP prototype for **Digyog IT Solutions Pvt. Ltd.** built strictly with:

- **HTML5 & CSS3**
- **Bootstrap 5.3.3** & **Bootstrap Icons 1.11.3**
- **Vanilla JavaScript**
- **ApexCharts**
- **Google Fonts — Inter**

> **Important:** This is a frontend stakeholder-review prototype using **realistic Indian IT company demo data** (`INR ₹`, `DD-MM-YYYY`, `Asia/Kolkata`). No PHP, Laravel, or live backend/database processing is connected in this phase.

---

## Folder Structure

```text
digyog-erp-prototype/
├── index.html                  # Portal launcher & role dashboard selector
├── README.md
├── assets/
│   ├── css/
│   │   ├── style.css           # Design tokens, dark/light mode, app shell
│   │   ├── components.css      # KPI cards, tables, forms, Kanban, calendar, print styles
│   │   └── responsive.css      # Desktop / laptop / tablet / mobile rules
│   ├── js/
│   │   ├── demo-data.js        # Centralized Indian IT company demo data
│   │   ├── navigation.js       # Collapsible sidebar, active state, quick search
│   │   ├── app.js              # Theme toggle, toasts, attendance console, timer, Kanban DnD
│   │   ├── charts.js           # ApexCharts visualizations
│   │   ├── forms.js            # Form validation & live payroll calculator
│   │   └── tables.js           # Table search, filter & demo export triggers
│   └── images/
│       └── logo.svg            # Inline-safe SVG brand mark
├── layouts/
│   ├── sidebar.html            # Standalone reference sidebar partial
│   ├── header.html             # Standalone reference topbar partial
│   └── footer.html             # Standalone reference footer partial
└── pages/                      # 151 module pages across 16 modules (152 total incl. root index.html)
```

---

## Module-Wise Page Count (152 Total HTML Pages)

| Module | Pages |
|---|---:|
| Root Launcher (`index.html`) | 1 |
| Dashboards (`pages/dashboard/`) | 5 |
| Employees (`pages/employees/`) | 11 |
| Attendance (`pages/attendance/`) | 10 |
| Projects (`pages/projects/`) | 14 |
| Teams (`pages/teams/`) | 8 |
| Tasks & Subtasks (`pages/tasks/`) | 15 |
| Time Tracking (`pages/time-tracking/`) | 8 |
| Daily Reports (`pages/daily-reports/`) | 8 |
| Leaves (`pages/leaves/`) | 12 |
| Payroll (`pages/payroll/`) | 14 |
| Performance (`pages/performance/`) | 8 |
| Calendar (`pages/calendar/`) | 5 |
| Reports (`pages/reports/`) | 11 |
| Notifications (`pages/notifications/`) | 3 |
| Settings (`pages/settings/`) | 15 |
| Profile (`pages/profile/`) | 4 |
| **Total** | **152** |

---

## Key Business Rules Represented in the UI

- **Leave Approval Workflow (FINAL):** `Employee → Manager → HR → Final Approval`. Leave balance updates only after final HR approval.
- **Payroll Calculation Method (FINAL):** **Attendance-Based Salary**
  - `Per Day Salary = Applicable Monthly Salary / Configured Payroll Divisor`
  - `Gross Payable = Per Day Salary × Payable Days`
  - `Net Salary = Gross Payable + Additional Earnings − Total Deductions`
- **Payroll Approval Workflow (FINAL):** `HR Generates Draft → Manager Reviews & Approves → HR Final Verification → Payroll Locked → Payslips Generated`.
- **Attendance Rules:** Server-based timestamp concept, multiple sessions & breaks (no overlapping sessions, breaks only during active attendance), `Net Hours = Attendance − Break`, midnight-crossing shift support, approval-gated corrections.
- **Task Carry-Forward:** Original task ID unchanged, previous & revised deadlines tracked, carry-forward count shown, never duplicated.
- **Efficiency Model (100%):** Task Completion `30%` + On-Time Delivery `25%` + Estimated vs Actual Hours `15%` + Work Quality / Review `20%` + Daily Report Compliance `10%`. Longer working hours are **not** treated as higher productivity.

---

## How to Run the Prototype

1. **Direct Browser Open:** Double-click `index.html` inside `digyog-erp-prototype/`. All navigation uses relative paths and embedded layouts, so every link works directly over `file://` without CORS issues.
2. **Via Laragon / Local Web Server (Recommended):** Open `http://localhost/digiyog/crm/digyog-erp-prototype/` in your browser.
3. **Interactive Features to Test:**
   - Light / Dark theme toggle (saved in `localStorage`).
   - Collapsible desktop sidebar & mobile drawer navigation.
   - Global & table search, dropdown filters, delete confirmation modal & toast notifications.
   - Employee Dashboard / Attendance Dashboard live Check-In, Check-Out, Start Break & End Break controls.
   - Active Work Timer (`pages/time-tracking/timer.html`).
   - Task Kanban Board drag-and-drop (`pages/tasks/kanban.html`).
   - Live Attendance-Based Salary Calculator (`pages/payroll/generate.html` & `pages/payroll/calculation.html`).
   - Print-ready Payslip (`pages/payroll/payslip-view.html`).
   - Demo Manager / HR approval and rejection buttons across Leaves, Payroll, Timesheets & Daily Reports.
