/* ==========================================================================
   DIGYOG ERP — Centralized Realistic Indian IT Demo Data
   NOTE: Prototype / Demo Data ONLY. Not real payroll or attendance records.
   ========================================================================== */

window.DIGYOG_DATA = {
  company: {
    name: "Digyog IT Solutions Pvt. Ltd.",
    shortName: "Digyog",
    city: "Pune, Maharashtra",
    timezone: "Asia/Kolkata",
    currency: "INR (₹)",
    dateFormat: "DD-MM-YYYY",
    demoMode: true
  },

  departments: [
    { id: "DEP-01", name: "Backend Engineering", head: "Vikram Kulkarni", count: 14 },
    { id: "DEP-02", name: "Frontend Engineering", head: "Ananya Iyer", count: 11 },
    { id: "DEP-03", name: "UI/UX Design", head: "Sneha Patel", count: 5 },
    { id: "DEP-04", name: "Quality Assurance", head: "Kavita Joshi", count: 7 },
    { id: "DEP-05", name: "DevOps & Cloud", head: "Siddharth Rao", count: 4 },
    { id: "DEP-06", name: "Human Resources", head: "Priya Nair", count: 3 },
    { id: "DEP-07", name: "Project Management", head: "Rohan Deshmukh", count: 4 }
  ],

  employees: [
    { id: "DYG-001", name: "Aarav Sharma", initials: "AS", color: "#2563EB", email: "aarav.sharma@digyog.in", phone: "+91 98201 44120", dept: "Executive", role: "Managing Director", manager: "Board", joined: "01-04-2021", status: "Active", salary: 185000 },
    { id: "DYG-002", name: "Priya Nair", initials: "PN", color: "#7C3AED", email: "priya.nair@digyog.in", phone: "+91 98202 55310", dept: "Human Resources", role: "HR Manager", manager: "Aarav Sharma", joined: "12-06-2021", status: "Active", salary: 92000 },
    { id: "DYG-003", name: "Rohan Deshmukh", initials: "RD", color: "#0891B2", email: "rohan.deshmukh@digyog.in", phone: "+91 98203 77891", dept: "Project Management", role: "Senior Project Manager", manager: "Aarav Sharma", joined: "15-09-2021", status: "Active", salary: 128000 },
    { id: "DYG-004", name: "Vikram Kulkarni", initials: "VK", color: "#16A34A", email: "vikram.kulkarni@digyog.in", phone: "+91 98204 88102", dept: "Backend Engineering", role: "Team Lead - Laravel", manager: "Rohan Deshmukh", joined: "03-01-2022", status: "Active", salary: 112000 },
    { id: "DYG-005", name: "Ananya Iyer", initials: "AI", color: "#D97706", email: "ananya.iyer@digyog.in", phone: "+91 98205 66423", dept: "Frontend Engineering", role: "Team Lead - React", manager: "Rohan Deshmukh", joined: "20-02-2022", status: "Active", salary: 108000 },
    { id: "DYG-006", name: "Sneha Patel", initials: "SP", color: "#DB2777", email: "sneha.patel@digyog.in", phone: "+91 98206 33219", dept: "UI/UX Design", role: "Lead Product Designer", manager: "Rohan Deshmukh", joined: "14-05-2022", status: "Active", salary: 88000 },
    { id: "DYG-007", name: "Arjun Mehta", initials: "AM", color: "#2563EB", email: "arjun.mehta@digyog.in", phone: "+91 98207 90124", dept: "Backend Engineering", role: "Senior PHP/Laravel Developer", manager: "Vikram Kulkarni", joined: "11-08-2022", status: "Active", salary: 82000 },
    { id: "DYG-008", name: "Kavita Joshi", initials: "KJ", color: "#0D9488", email: "kavita.joshi@digyog.in", phone: "+91 98208 45672", dept: "Quality Assurance", role: "QA Lead", manager: "Rohan Deshmukh", joined: "02-11-2022", status: "Active", salary: 86000 },
    { id: "DYG-009", name: "Siddharth Rao", initials: "SR", color: "#4F46E5", email: "siddharth.rao@digyog.in", phone: "+91 98209 21348", dept: "DevOps & Cloud", role: "Cloud & DevOps Engineer", manager: "Vikram Kulkarni", joined: "19-01-2023", status: "Active", salary: 96000 },
    { id: "DYG-010", name: "Neha Verma", initials: "NV", color: "#EA580C", email: "neha.verma@digyog.in", phone: "+91 98210 78541", dept: "Frontend Engineering", role: "React Developer", manager: "Ananya Iyer", joined: "06-03-2023", status: "Active", salary: 68000 },
    { id: "DYG-011", name: "Rahul Gupta", initials: "RG", color: "#0284C7", email: "rahul.gupta@digyog.in", phone: "+91 98211 65439", dept: "Backend Engineering", role: "Node.js Developer", manager: "Vikram Kulkarni", joined: "18-07-2023", status: "Active", salary: 74000 },
    { id: "DYG-012", name: "Pooja Menon", initials: "PM", color: "#9333EA", email: "pooja.menon@digyog.in", phone: "+91 98212 11908", dept: "Quality Assurance", role: "Automation QA Engineer", manager: "Kavita Joshi", joined: "04-10-2023", status: "On Leave", salary: 62000 }
  ],

  projects: [
    { id: "PRJ-101", name: "Digyog Internal ERP Portal", client: "Internal (Digyog)", stack: "Laravel, MySQL, Bootstrap 5", pm: "Rohan Deshmukh", progress: 72, status: "In Progress", priority: "High", deadline: "31-03-2027" },
    { id: "PRJ-102", name: "BharatFin Wealth App", client: "BharatFin Advisors", stack: "React, Node.js, PostgreSQL", pm: "Rohan Deshmukh", progress: 86, status: "In Progress", priority: "High", deadline: "15-01-2027" },
    { id: "PRJ-103", name: "KisanMart B2B Commerce", client: "KisanMart Agro Tech", stack: "Laravel, Vue, Redis", pm: "Vikram Kulkarni", progress: 54, status: "In Progress", priority: "Medium", deadline: "28-02-2027" },
    { id: "PRJ-104", name: "MedCare Hospital HMS", client: "MedCare Hospitals", stack: "PHP, MySQL, Bootstrap", pm: "Ananya Iyer", progress: 100, status: "Completed", priority: "High", deadline: "30-11-2026" },
    { id: "PRJ-105", name: "EduSpark LMS Redesign", client: "EduSpark Learning", stack: "Figma, React, Tailwind*", pm: "Sneha Patel", progress: 38, status: "On Hold", priority: "Low", deadline: "15-04-2027" },
    { id: "PRJ-106", name: "FleetTrack Logistics API", client: "SwiftMove Cargo", stack: "Node.js, MongoDB, Docker", pm: "Siddharth Rao", progress: 18, status: "Planning", priority: "Medium", deadline: "30-05-2027" }
  ],

  teams: [
    { id: "TM-01", name: "Core Backend Squad", lead: "Vikram Kulkarni", dept: "Backend Engineering", members: 7, efficiency: 91 },
    { id: "TM-02", name: "Frontend Velocity", lead: "Ananya Iyer", dept: "Frontend Engineering", members: 6, efficiency: 88 },
    { id: "TM-03", name: "QA Guardians", lead: "Kavita Joshi", dept: "Quality Assurance", members: 5, efficiency: 93 },
    { id: "TM-04", name: "Design Studio", lead: "Sneha Patel", dept: "UI/UX Design", members: 4, efficiency: 86 },
    { id: "TM-05", name: "Cloud & Infra Ops", lead: "Siddharth Rao", dept: "DevOps & Cloud", members: 3, efficiency: 89 }
  ],

  efficiencyWeights: {
    taskCompletion: 30,
    onTimeDelivery: 25,
    estimatedVsActual: 15,
    workQuality: 20,
    dailyReportCompliance: 10
  }
};

window.formatINR = function (amount) {
  return "₹" + Number(amount || 0).toLocaleString("en-IN");
};
