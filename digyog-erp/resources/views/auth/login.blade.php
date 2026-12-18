<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sign In — Digyog ERP</title>
  <link rel="icon" type="image/webp" href="{{ asset('assets/images/logo.webp') }}">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <style>
    :root {
      --bg: #FFFFFF;
      --surface: #F1F5F9;
      --text: #0F172A;
      --muted: #64748B;
      --border: #E2E8F0;
      --primary: #2563EB;
      --primary-hover: #1D4ED8;
      --danger: #DC2626;
      --success: #16A34A;
    }
    [data-bs-theme="dark"] {
      --bg: #0F172A;
      --surface: #1E293B;
      --text: #F8FAFC;
      --muted: #94A3B8;
      --border: #334155;
    }
    * { box-sizing: border-box; }
    html, body {
      margin: 0;
      padding: 0;
      width: 100%;
      min-height: 100vh;
      font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
      background: var(--bg);
      color: var(--text);
      overflow-x: hidden;
      -webkit-font-smoothing: antialiased;
    }

    /* 60% Image | 40% Login Form */
    .login-split {
      display: grid;
      grid-template-columns: 60% 40%;
      width: 100%;
      min-height: 100vh;
    }

    /* Left 60% Full-Bleed Image Panel */
    .image-panel {
      position: relative;
      background-image: url("{{ asset('assets/images/login-bg.jpg') }}");
      background-size: cover;
      background-position: center;
      background-repeat: no-repeat;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      padding: 40px 48px;
      color: #FFFFFF;
      overflow: hidden;
    }
    .image-panel::before {
      content: "";
      position: absolute;
      inset: 0;
      background: linear-gradient(
        180deg,
        rgba(15, 23, 42, 0.55) 0%,
        rgba(15, 23, 42, 0.25) 45%,
        rgba(2, 6, 23, 0.80) 100%
      );
      pointer-events: none;
    }
    .image-top, .image-bottom {
      position: relative;
      z-index: 2;
    }
    .brand {
      display: inline-flex;
      align-items: center;
      gap: 12px;
      color: #FFFFFF;
      text-decoration: none;
    }
    .brand img {
      width: 40px;
      height: 40px;
      filter: drop-shadow(0 6px 14px rgba(37, 99, 235, 0.45));
    }
    .brand-name { font-size: 20px; font-weight: 800; letter-spacing: -0.02em; line-height: 1.1; }
    .brand-sub  { font-size: 10.5px; letter-spacing: 1.3px; text-transform: uppercase; color: #BFDBFE; font-weight: 600; }

    .image-bottom h2 {
      font-size: clamp(1.75rem, 2.5vw, 2.35rem);
      font-weight: 700;
      letter-spacing: -0.025em;
      line-height: 1.2;
      max-width: 520px;
      margin: 0 0 10px;
    }
    .image-bottom p {
      font-size: 14.5px;
      color: rgba(226, 232, 240, 0.88);
      max-width: 480px;
      margin: 0;
      line-height: 1.6;
    }

    /* Right 40% Login Form Panel */
    .form-panel {
      position: relative;
      background-color: #F1F5F9;
      background-image:
        radial-gradient(circle at 85% 15%, rgba(37, 99, 235, 0.10) 0%, transparent 45%),
        radial-gradient(circle at 15% 88%, rgba(37, 99, 235, 0.08) 0%, transparent 45%),
        radial-gradient(rgba(15, 23, 42, 0.045) 1px, transparent 1px);
      background-size: 100% 100%, 100% 100%, 22px 22px;
      padding: 32px 44px;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      min-height: 100vh;
      border-left: 1px solid var(--border);
    }
    [data-bs-theme="dark"] .form-panel {
      background-color: #0F172A;
      background-image:
        radial-gradient(circle at 85% 15%, rgba(37, 99, 235, 0.18) 0%, transparent 45%),
        radial-gradient(circle at 15% 88%, rgba(37, 99, 235, 0.12) 0%, transparent 45%),
        radial-gradient(rgba(148, 163, 184, 0.08) 1px, transparent 1px);
      background-size: 100% 100%, 100% 100%, 22px 22px;
    }
    .form-box {
      width: 100%;
      max-width: 400px;
      margin: auto;
      background: #FFFFFF;
      border: 1px solid #E2E8F0;
      border-radius: 18px;
      padding: 34px 32px;
      box-shadow: 0 20px 45px -16px rgba(15, 23, 42, 0.12), 0 4px 12px rgba(15, 23, 42, 0.04);
    }
    [data-bs-theme="dark"] .form-box {
      background: #1E293B;
      border-color: #334155;
      box-shadow: 0 20px 45px -16px rgba(0, 0, 0, 0.50);
    }
    .form-logo-chip {
      width: 44px;
      height: 44px;
      border-radius: 12px;
      background: rgba(37, 99, 235, 0.08);
      border: 1px solid rgba(37, 99, 235, 0.14);
      display: inline-flex;
      align-items: center;
      justify-content: center;
      margin-bottom: 14px;
    }

    .theme-btn {
      width: 38px;
      height: 38px;
      border-radius: 9px;
      border: 1px solid var(--border);
      background: var(--surface);
      color: var(--text);
      display: inline-flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      transition: all 0.16s ease;
    }
    .theme-btn:hover { border-color: var(--primary); color: var(--primary); }

    .ist-chip {
      display: inline-flex;
      align-items: center;
      gap: 7px;
      font-size: 12px;
      font-weight: 600;
      color: var(--muted);
      font-variant-numeric: tabular-nums;
    }
    .ist-dot {
      width: 7px; height: 7px; border-radius: 50%;
      background: var(--success);
      box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.18);
    }

    .form-box h1 {
      font-size: 27px;
      font-weight: 800;
      letter-spacing: -0.025em;
      margin: 0 0 6px;
      color: var(--text);
    }
    .form-box .sub {
      font-size: 14px;
      color: var(--muted);
      margin: 0 0 28px;
    }

    .field-label {
      display: block;
      font-size: 12.75px;
      font-weight: 600;
      color: var(--text);
      margin-bottom: 6px;
    }
    .input-wrap { position: relative; }
    .input-wrap .lead-icon {
      position: absolute;
      left: 14px;
      top: 50%;
      transform: translateY(-50%);
      color: var(--muted);
      font-size: 16px;
      pointer-events: none;
    }
    .field-input {
      width: 100%;
      height: 48px;
      padding: 0 42px 0 42px;
      border-radius: 10px;
      border: 1px solid var(--border);
      background: var(--surface);
      color: var(--text);
      font-size: 14px;
      outline: none;
      transition: all 0.16s ease;
    }
    .field-input:focus {
      background: var(--bg);
      border-color: var(--primary);
      box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.16);
    }
    .pw-toggle {
      position: absolute;
      right: 8px;
      top: 50%;
      transform: translateY(-50%);
      width: 34px; height: 34px;
      border: none;
      background: transparent;
      color: var(--muted);
      border-radius: 8px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
    }
    .pw-toggle:hover { color: var(--primary); }

    .btn-primary-login {
      width: 100%;
      height: 48px;
      border: none;
      border-radius: 10px;
      background: var(--primary);
      color: #FFFFFF;
      font-size: 14.5px;
      font-weight: 600;
      cursor: pointer;
      box-shadow: 0 8px 18px -6px rgba(37, 99, 235, 0.55);
      transition: all 0.16s ease;
    }
    .btn-primary-login:hover {
      background: var(--primary-hover);
      transform: translateY(-1px);
    }

    .form-footer {
      font-size: 12px;
      color: var(--muted);
      text-align: center;
    }

    /* Responsive: Mobile collapses to full-width clean form */
    @media (max-width: 991.98px) {
      .login-split { grid-template-columns: 1fr; }
      .image-panel { display: none; }
      .form-panel { border-left: none; padding: 26px 22px; }
    }
    @media (max-width: 480px) {
      .form-panel { padding: 22px 18px; }
      .form-box h1 { font-size: 24px; }
    }
  </style>
</head>
<body>
  <div class="login-split">
    <!-- Left 60% Full-Height Corporate Image -->
    <section class="image-panel">
      <div class="image-top">
        <a href="{{ url('/') }}" class="brand">
          <div class="bg-white rounded-3 px-3 py-2 shadow-sm d-inline-flex align-items-center">
            <img src="{{ asset('assets/images/logo.webp') }}" alt="Digiyog Technosoft" style="height:42px;width:auto;object-fit:contain;">
          </div>
        </a>
      </div>

      <div class="image-bottom">
        <h2>Enterprise ERP built for Digyog IT Solutions.</h2>
        <p>Manage employees, attendance, projects, Kanban tasks, leave workflows, and attendance-based payroll from one secure platform.</p>
      </div>
    </section>

    <!-- Right 40% Clean Login Form -->
    <main class="form-panel">
      <div class="d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center gap-2 d-lg-none">
          <img src="{{ asset('assets/images/logo.webp') }}" width="34" height="34" alt="Digyog Logo" style="object-fit:contain;">
          <strong>Digyog ERP</strong>
        </div>
        <div class="ist-chip d-none d-lg-inline-flex">
          <span class="ist-dot"></span>
          <span id="loginIstClock">--:--:--</span> IST
        </div>
        <button type="button" class="theme-btn" id="loginThemeToggle" title="Toggle Light / Dark Mode">
          <i class="bi bi-moon-stars"></i>
        </button>
      </div>

      <div class="form-box">
        <div class="form-logo-chip">
          <img src="{{ asset('assets/images/logo.webp') }}" width="32" height="32" alt="Digyog Logo" style="object-fit:contain;">
        </div>
        <h1>Sign in</h1>
        <p class="sub">Enter your Digyog credentials to continue.</p>

        @if($errors->any())
          <div class="alert alert-danger border-0 py-2 px-3 mb-3" style="border-radius:10px;font-size:13px;">
            <i class="bi bi-exclamation-circle-fill me-1"></i>{{ $errors->first() }}
          </div>
        @endif

        <form method="POST" action="{{ route('login.post') }}" id="loginForm">
          @csrf
          <input type="hidden" name="login_lat" id="loginLat">
          <input type="hidden" name="login_lng" id="loginLng">
          <div class="mb-3">
            <label for="email" class="field-label">Email address</label>
            <div class="input-wrap">
              <i class="bi bi-envelope lead-icon"></i>
              <input type="email" id="email" name="email" class="field-input" placeholder="admin@digyog.in" value="{{ old('email') }}" autocomplete="email" required autofocus>
            </div>
          </div>

          <div class="mb-3">
            <label for="password" class="field-label">Password</label>
            <div class="input-wrap">
              <i class="bi bi-lock lead-icon"></i>
              <input type="password" id="password" name="password" class="field-input" placeholder="Enter your password" autocomplete="current-password" required>
              <button type="button" class="pw-toggle" id="togglePasswordBtn" aria-label="Show password">
                <i class="bi bi-eye"></i>
              </button>
            </div>
          </div>

          <div class="d-flex justify-content-between align-items-center mb-4 mt-2" style="font-size:13px;">
            <label class="d-inline-flex align-items-center gap-2 text-muted" style="cursor:pointer;">
              <input class="form-check-input m-0" type="checkbox" name="remember" {{ old('remember') ? 'checked' : '' }}>
              <span>Remember me</span>
            </label>
            <span class="text-muted" id="geoStatusBadge" style="font-size:12px;"><i class="bi bi-geo-alt me-1"></i>Detecting GPS...</span>
          </div>

          <button type="submit" class="btn-primary-login" id="loginSubmitBtn">
            Sign in <i class="bi bi-arrow-right ms-1"></i>
          </button>
        </form>

        <div class="text-center mt-4 pt-3" style="border-top:1px solid var(--border);font-size:13px;">
          <span class="text-muted">Working as a Freelancer?</span>
          <a href="{{ route('freelancer.login') }}" class="fw-semibold text-decoration-none ms-1" style="color:var(--primary);">
            Freelancer Portal Login <i class="bi bi-arrow-right"></i>
          </a>
        </div>
      </div>

      <div class="form-footer">
        © 2026 Digyog IT Solutions Pvt. Ltd. • INR (₹) / IST
      </div>
    </main>
  </div>

  <script>
    (function () {
      const clk = document.getElementById('loginIstClock');
      const tick = () => {
        if (clk) clk.textContent = new Date().toLocaleTimeString('en-IN', { hour12: true, timeZone: 'Asia/Kolkata' });
      };
      tick();
      setInterval(tick, 1000);

      const KEY = 'digyog_theme';
      const btn = document.getElementById('loginThemeToggle');
      function apply(t) {
        const mode = t === 'dark' ? 'dark' : 'light';
        document.documentElement.setAttribute('data-bs-theme', mode);
        if (btn) btn.querySelector('i').className = mode === 'dark' ? 'bi bi-sun-fill' : 'bi bi-moon-stars';
      }
      apply(localStorage.getItem(KEY) || 'light');
      btn?.addEventListener('click', () => {
        const next = document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
        localStorage.setItem(KEY, next);
        apply(next);
      });

      const pwInput = document.getElementById('password');
      const pwBtn = document.getElementById('togglePasswordBtn');
      pwBtn?.addEventListener('click', () => {
        const show = pwInput.type === 'password';
        pwInput.type = show ? 'text' : 'password';
        pwBtn.querySelector('i').className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
      });

      if (navigator.geolocation) {
        const badge = document.getElementById('geoStatusBadge');
        navigator.geolocation.getCurrentPosition(
          pos => {
            document.getElementById('loginLat').value = pos.coords.latitude.toFixed(7);
            document.getElementById('loginLng').value = pos.coords.longitude.toFixed(7);
            if (badge) badge.innerHTML = '<i class="bi bi-geo-alt-fill text-success me-1"></i>GPS Ready';
          },
          () => {
            if (badge) badge.innerHTML = '<i class="bi bi-geo-alt text-muted me-1"></i>Location Off';
          },
          { enableHighAccuracy: true, timeout: 8000 }
        );
      }

      document.getElementById('loginForm')?.addEventListener('submit', () => {
        const s = document.getElementById('loginSubmitBtn');
        if (s) {
          s.disabled = true;
          s.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Signing in...';
        }
      });
    })();
  </script>
</body>
</html>
