<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sign In — Digyog ERP</title>
  <link rel="icon" type="image/svg+xml" href="{{ asset('assets/images/logo.svg') }}">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="{{ asset('assets/css/style.css') }}" rel="stylesheet">
  <link href="{{ asset('assets/css/components.css') }}" rel="stylesheet">
  <link href="{{ asset('assets/css/responsive.css') }}" rel="stylesheet">
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100 p-3">
  <div class="card shadow-lg border-0 overflow-hidden" style="max-width:960px;width:100%;border-radius:22px;">
    <div class="row g-0">
      <div class="col-lg-5 p-4 p-md-5 text-white d-flex flex-column justify-content-between" style="background:linear-gradient(145deg,#0B192C 0%,#102A54 50%,#2563EB 100%);">
        <div>
          <div class="d-flex align-items-center gap-3 mb-4">
            <img src="{{ asset('assets/images/logo.svg') }}" width="42" height="42" alt="Digyog">
            <div><strong class="fs-5">Digyog ERP</strong><div class="fs-11 text-info text-uppercase" style="letter-spacing:1px;">Laravel + MySQL</div></div>
          </div>
          <h3 class="fw-bold mb-3">Welcome back to your internal ERP</h3>
          <p class="fs-13 opacity-75">Connected live to MySQL database <strong>digiyogerp</strong> with role-based access, attendance-based payroll, and Manager → HR approval workflows.</p>
        </div>
        <div class="pt-4 border-top border-white border-opacity-10 fs-12 opacity-75">
          © 2026 Digyog IT Solutions Pvt. Ltd. • IST (Asia/Kolkata)
        </div>
      </div>
      <div class="col-lg-7 p-4 p-md-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
          <h4 class="fw-bold mb-0">Sign In</h4>
          <button class="topbar-icon-btn" id="themeToggleBtn" type="button"><i class="bi bi-moon-stars"></i></button>
        </div>
        @if($errors->any())
          <div class="alert alert-danger py-2 fs-13">{{ $errors->first() }}</div>
        @endif
        <form method="POST" action="{{ route('login.post') }}" class="mb-4">
          @csrf
          <div class="mb-3">
            <label class="form-label">Work Email</label>
            <input type="email" name="email" class="form-control" value="{{ old('email', 'aarav.sharma@digyog.in') }}" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control" value="password" required>
          </div>
          <button type="submit" class="btn btn-primary w-100 py-2">Sign In to Digyog ERP</button>
        </form>
        <div class="border-top pt-3">
          <div class="fs-12 fw-600 text-muted mb-2">Quick One-Click Role Login (Demo password: <code>password</code>)</div>
          <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('demo.login','admin') }}" class="btn btn-sm btn-outline-primary">Admin</a>
            <a href="{{ route('demo.login','hr') }}" class="btn btn-sm btn-outline-secondary">HR Manager</a>
            <a href="{{ route('demo.login','manager') }}" class="btn btn-sm btn-outline-info">Project Manager</a>
            <a href="{{ route('demo.login','team-leader') }}" class="btn btn-sm btn-outline-warning">Team Leader</a>
            <a href="{{ route('demo.login','employee') }}" class="btn btn-sm btn-outline-success">Employee</a>
          </div>
        </div>
      </div>
    </div>
  </div>
  <script src="{{ asset('assets/js/app.js') }}"></script>
</body>
</html>
