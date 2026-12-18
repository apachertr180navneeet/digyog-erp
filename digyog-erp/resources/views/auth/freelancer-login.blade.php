<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Freelancer Portal Login — Digyog ERP</title>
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
      --primary-2: #4F46E5;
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
      margin: 0; padding: 0; width: 100%; min-height: 100vh;
      font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
      background: var(--bg); color: var(--text); overflow-x: hidden;
      -webkit-font-smoothing: antialiased;
    }
    .login-split { display: grid; grid-template-columns: 56% 44%; width: 100%; min-height: 100vh; }

    /* Left Showcase Panel */
    .image-panel {
      position: relative;
      background:
        linear-gradient(145deg, rgba(15, 23, 42, 0.90) 0%, rgba(30, 58, 138, 0.84) 52%, rgba(79, 70, 229, 0.88) 100%),
        url("{{ asset('assets/images/login-bg.jpg') }}") center/cover no-repeat;
      display: flex; flex-direction: column; justify-content: space-between;
      padding: 40px 48px; color: #FFFFFF; overflow: hidden;
    }
    .image-panel::before {
      content: ""; position: absolute; inset: 0;
      background-image: radial-gradient(rgba(255, 255, 255, 0.08) 1px, transparent 1px);
      background-size: 26px 26px; pointer-events: none;
    }
    .image-top, .image-center, .image-bottom { position: relative; z-index: 2; }
    .brand-pill {
      display: inline-flex; align-items: center; justify-content: center;
      background: #FFFFFF; padding: 8px 16px; border-radius: 12px;
      box-shadow: 0 10px 25px rgba(2, 6, 23, 0.25); text-decoration: none;
    }
    .brand-pill img { height: 34px; width: auto; object-fit: contain; }

    .portal-badge {
      display: inline-flex; align-items: center; gap: 7px;
      background: rgba(255, 255, 255, 0.14); backdrop-filter: blur(8px);
      border: 1px solid rgba(255, 255, 255, 0.24);
      padding: 6px 14px; border-radius: 999px; font-size: 12px; font-weight: 600; margin-bottom: 16px;
    }
    .image-center h2 {
      font-size: clamp(1.85rem, 2.7vw, 2.5rem); font-weight: 800;
      letter-spacing: -0.03em; line-height: 1.15; max-width: 540px; margin: 0 0 14px;
    }
    .image-center p.lead-copy {
      font-size: 15px; color: rgba(226, 232, 240, 0.90);
      max-width: 490px; margin: 0 0 28px; line-height: 1.6;
    }

    .feature-grid {
      display: grid; grid-template-columns: repeat(3, minmax(0, 1fr));
      gap: 14px; max-width: 580px;
    }
    .feature-glass {
      background: rgba(255, 255, 255, 0.10); backdrop-filter: blur(10px);
      border: 1px solid rgba(255, 255, 255, 0.18); border-radius: 14px; padding: 16px;
    }
    .feature-glass .fg-icon {
      width: 34px; height: 34px; border-radius: 9px;
      background: rgba(255, 255, 255, 0.16); color: #FFFFFF;
      display: inline-flex; align-items: center; justify-content: center; font-size: 16px; margin-bottom: 10px;
    }
    .feature-glass h6 { font-size: 13px; font-weight: 700; margin: 0 0 4px; color: #FFFFFF; }
    .feature-glass small { font-size: 11.5px; color: rgba(226, 232, 240, 0.82); line-height: 1.4; display: block; }

    .image-bottom {
      display: flex; align-items: center; justify-content: space-between;
      font-size: 12.5px; color: rgba(226, 232, 240, 0.78);
      border-top: 1px solid rgba(255, 255, 255, 0.14); padding-top: 16px;
    }

    /* Right Form Panel */
    .form-panel {
      position: relative;
      background-color: #F1F5F9;
      background-image:
        radial-gradient(circle at 85% 15%, rgba(37, 99, 235, 0.10) 0%, transparent 45%),
        radial-gradient(circle at 15% 88%, rgba(79, 70, 229, 0.08) 0%, transparent 45%),
        radial-gradient(rgba(15, 23, 42, 0.045) 1px, transparent 1px);
      background-size: 100% 100%, 100% 100%, 22px 22px;
      padding: 28px 40px;
      display: flex; flex-direction: column; justify-content: space-between; min-height: 100vh;
      border-left: 1px solid var(--border);
    }
    [data-bs-theme="dark"] .form-panel { background-color: #0F172A; }
    .form-topbar { display: flex; justify-content: space-between; align-items: center; }
    .ist-pill { display: inline-flex; align-items: center; gap: 6px; font-size: 12px; font-weight: 600; color: var(--muted); }

    .form-card {
      width: 100%; max-width: 410px; margin: auto;
      background: var(--bg); border: 1px solid var(--border);
      border-radius: 20px; padding: 34px 32px;
      box-shadow: 0 20px 50px rgba(15, 23, 42, 0.08);
    }
    .form-logo-chip {
      width: 46px; height: 46px; border-radius: 12px;
      background: linear-gradient(135deg, rgba(37, 99, 235, 0.14), rgba(79, 70, 229, 0.14));
      color: var(--primary);
      display: inline-flex; align-items: center; justify-content: center; font-size: 21px; margin-bottom: 14px;
    }
    .form-card h1 { font-size: 24px; font-weight: 800; letter-spacing: -0.02em; margin-bottom: 5px; }
    .form-card .sub { font-size: 13.5px; color: var(--muted); margin-bottom: 22px; }
    .field-label { display: block; font-size: 12.5px; font-weight: 600; margin-bottom: 6px; color: var(--text); }
    .input-wrap { position: relative; }
    .input-wrap .lead-icon { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--muted); font-size: 15px; }
    .field-input {
      width: 100%; height: 44px; padding: 10px 40px 10px 40px; border-radius: 11px;
      border: 1px solid var(--border); background: var(--surface); color: var(--text); font-size: 14px; outline: none;
      transition: border-color .15s, box-shadow .15s, background .15s;
    }
    .field-input:focus {
      background: var(--bg); border-color: var(--primary);
      box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.14);
    }
    .pw-toggle { position: absolute; right: 12px; top: 50%; transform: translateY(-50%); border: none; background: transparent; color: var(--muted); cursor: pointer; }
    .btn-primary-login {
      width: 100%; height: 46px; border: none; border-radius: 11px;
      background: linear-gradient(135deg, var(--primary), var(--primary-2));
      color: #fff; font-weight: 600; font-size: 14.5px; cursor: pointer;
      box-shadow: 0 8px 20px rgba(37, 99, 235, 0.25);
      transition: opacity .15s, transform .1s;
    }
    .btn-primary-login:hover { opacity: 0.94; }
    .form-footer { text-align: center; font-size: 12px; color: var(--muted); }
    @media (max-width: 991px) {
      .login-split { grid-template-columns: 1fr; }
      .image-panel { display: none; }
      .form-panel { padding: 20px; border-left: none; }
    }
  </style>
</head>
<body>
  <div class="login-split">
    <aside class="image-panel">
      <div class="image-top">
        <a href="{{ route('freelancer.login') }}" class="brand-pill">
          <img src="{{ asset('assets/images/logo.webp') }}" alt="Digiyog Technosoft">
        </a>
      </div>

      <div class="image-center">
        <div class="portal-badge"><i class="bi bi-person-workspace"></i> External Freelancer Portal</div>
        <h2>Your Projects, Tasks &amp; Payouts — Simplified.</h2>
        <p class="lead-copy">Sign in with your registered freelancer credentials to view assigned projects, task deliverables, Drive links, and real-time payment ledger.</p>

        <div class="feature-grid">
          <div class="feature-glass">
            <div class="fg-icon"><i class="bi bi-kanban"></i></div>
            <h6>Projects &amp; Tasks</h6>
            <small>Track deadlines, scopes &amp; update live work status.</small>
          </div>
          <div class="feature-glass">
            <div class="fg-icon"><i class="bi bi-currency-rupee"></i></div>
            <h6>Clear Payouts</h6>
            <small>View agreed rates, paid history &amp; pending balance.</small>
          </div>
          <div class="feature-glass">
            <div class="fg-icon"><i class="bi bi-folder2-open"></i></div>
            <h6>Direct Drive</h6>
            <small>Instant access to project briefs &amp; shared folders.</small>
          </div>
        </div>
      </div>

      <div class="image-bottom">
        <span><i class="bi bi-shield-check me-1"></i> Role-Isolated Freelancer Access</span>
        <span>Digiyog Technosoft</span>
      </div>
    </aside>

    <main class="form-panel">
      <div class="form-topbar">
        <span class="ist-pill"><i class="bi bi-clock"></i> <span id="loginIstClock">--:--</span> IST</span>
        <a href="{{ route('login') }}" class="btn btn-sm btn-white bg-white border rounded-pill px-3 shadow-sm" style="font-size:12px;font-weight:600;">
          <i class="bi bi-building me-1 text-primary"></i>Staff / Admin Login
        </a>
      </div>

      <div class="form-card">
        <div class="form-logo-chip"><i class="bi bi-person-workspace"></i></div>
        <h1>Freelancer Sign In</h1>
        <p class="sub">Enter your freelancer email and password to access your portal.</p>

        @if($errors->any())
          <div class="alert alert-danger border-0 py-2 px-3 mb-3" style="border-radius:10px;font-size:13px;">
            <i class="bi bi-exclamation-circle-fill me-1"></i>{{ $errors->first() }}
          </div>
        @endif

        <form method="POST" action="{{ route('freelancer.login.post') }}" id="freelancerLoginForm">
          @csrf
          <input type="hidden" name="login_lat" id="loginLat">
          <input type="hidden" name="login_lng" id="loginLng">
          <div class="mb-3">
            <label for="email" class="field-label">Freelancer Email</label>
            <div class="input-wrap">
              <i class="bi bi-envelope lead-icon"></i>
              <input type="email" id="email" name="email" class="field-input" placeholder="freelancer@example.com" value="{{ old('email') }}" autocomplete="email" required autofocus>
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
            <span class="badge rounded-pill" id="geoStatusBadge" style="background:rgba(37,99,235,0.1);color:#2563EB;font-size:11px;"><i class="bi bi-geo-alt me-1"></i>Detecting GPS...</span>
          </div>

          <button type="submit" class="btn-primary-login" id="loginSubmitBtn">
            Sign in to Portal <i class="bi bi-arrow-right ms-1"></i>
          </button>
        </form>
      </div>

      <div class="form-footer">
        © 2026 Digiyog Technosoft. All Rights Reserved.
      </div>
    </main>
  </div>

  <script>
    (function () {
      const clk = document.getElementById('loginIstClock');
      const tick = () => {
        if (clk) clk.textContent = new Date().toLocaleTimeString('en-IN', { hour12: true, timeZone: 'Asia/Kolkata' });
      };
      tick(); setInterval(tick, 1000);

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
            if (badge) badge.innerHTML = '<i class="bi bi-geo-alt me-1"></i>Location Off';
          },
          { enableHighAccuracy: true, timeout: 8000 }
        );
      }

      document.getElementById('freelancerLoginForm')?.addEventListener('submit', () => {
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
