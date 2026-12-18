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
      --primary: #7C3AED;
      --primary-hover: #6D28D9;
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
    .login-split { display: grid; grid-template-columns: 58% 42%; width: 100%; min-height: 100vh; }
    .image-panel {
      position: relative;
      background: linear-gradient(135deg, #1E1B4B 0%, #312E81 45%, #4C1D95 100%);
      display: flex; flex-direction: column; justify-content: space-between;
      padding: 40px 48px; color: #FFFFFF; overflow: hidden;
    }
    .image-panel::after {
      content: ""; position: absolute; width: 420px; height: 420px; border-radius: 50%;
      background: radial-gradient(circle, rgba(167, 139, 250, 0.28) 0%, transparent 70%);
      bottom: -120px; right: -100px; pointer-events: none;
    }
    .image-top, .image-bottom { position: relative; z-index: 2; }
    .brand { display: inline-flex; align-items: center; gap: 12px; color: #FFFFFF; text-decoration: none; }
    .brand img { height: 38px; width: auto; background: #fff; padding: 4px 10px; border-radius: 8px; }
    .portal-pill {
      display: inline-flex; align-items: center; gap: 6px;
      background: rgba(255, 255, 255, 0.14); border: 1px solid rgba(255, 255, 255, 0.22);
      padding: 6px 14px; border-radius: 999px; font-size: 12px; font-weight: 600; margin-bottom: 16px;
    }
    .image-bottom h2 { font-size: clamp(1.75rem, 2.5vw, 2.3rem); font-weight: 700; letter-spacing: -0.025em; line-height: 1.2; max-width: 500px; margin: 0 0 12px; }
    .image-bottom p { font-size: 14.5px; color: rgba(226, 232, 240, 0.88); max-width: 460px; margin: 0; line-height: 1.6; }

    .form-panel {
      position: relative; background-color: #F8FAFC; padding: 32px 44px;
      display: flex; flex-direction: column; justify-content: space-between; min-height: 100vh;
      border-left: 1px solid var(--border);
    }
    [data-bs-theme="dark"] .form-panel { background-color: #0F172A; }
    .form-topbar { display: flex; justify-content: space-between; align-items: center; }
    .ist-pill { display: inline-flex; align-items: center; gap: 6px; font-size: 12px; font-weight: 600; color: var(--muted); }
    .form-box { width: 100%; max-width: 390px; margin: auto; padding: 24px 0; }
    .form-logo-chip {
      width: 48px; height: 48px; border-radius: 12px; background: rgba(124, 58, 237, 0.12); color: var(--primary);
      display: inline-flex; align-items: center; justify-content: center; font-size: 22px; margin-bottom: 16px;
    }
    .form-box h1 { font-size: 26px; font-weight: 800; letter-spacing: -0.02em; margin-bottom: 6px; }
    .form-box .sub { font-size: 14px; color: var(--muted); margin-bottom: 24px; }
    .field-label { display: block; font-size: 12.5px; font-weight: 600; margin-bottom: 6px; color: var(--text); }
    .input-wrap { position: relative; }
    .input-wrap .lead-icon { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--muted); font-size: 15px; }
    .field-input {
      width: 100%; height: 44px; padding: 10px 40px 10px 40px; border-radius: 10px;
      border: 1px solid var(--border); background: var(--bg); color: var(--text); font-size: 14px; outline: none;
      transition: border-color .15s, box-shadow .15s;
    }
    .field-input:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(124, 58, 237, 0.15); }
    .pw-toggle { position: absolute; right: 12px; top: 50%; transform: translateY(-50%); border: none; background: transparent; color: var(--muted); cursor: pointer; }
    .btn-primary-login {
      width: 100%; height: 46px; border: none; border-radius: 10px; background: var(--primary); color: #fff;
      font-weight: 600; font-size: 14.5px; cursor: pointer; transition: background .15s, transform .1s;
    }
    .btn-primary-login:hover { background: var(--primary-hover); }
    .form-footer { text-align: center; font-size: 12px; color: var(--muted); }
    @media (max-width: 991px) {
      .login-split { grid-template-columns: 1fr; }
      .image-panel { display: none; }
      .form-panel { padding: 24px; border-left: none; }
    }
  </style>
</head>
<body>
  <div class="login-split">
    <aside class="image-panel">
      <div class="image-top">
        <a href="{{ route('freelancer.login') }}" class="brand">
          <img src="{{ asset('assets/images/logo.webp') }}" alt="Digiyog Technosoft">
        </a>
      </div>
      <div class="image-bottom">
        <div class="portal-pill"><i class="bi bi-person-workspace"></i> External Freelancer Portal</div>
        <h2>Manage your assigned projects, tasks &amp; payouts in one place.</h2>
        <p>Sign in with your registered freelancer email to view deliverables, update work status, and track cleared &amp; pending payments.</p>
      </div>
    </aside>

    <main class="form-panel">
      <div class="form-topbar">
        <span class="ist-pill"><i class="bi bi-clock"></i> <span id="loginIstClock">--:--</span> IST</span>
        <a href="{{ route('login') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3" style="font-size:12px;">
          <i class="bi bi-building me-1"></i>Staff / Admin Login
        </a>
      </div>

      <div class="form-box">
        <div class="form-logo-chip"><i class="bi bi-person-workspace"></i></div>
        <h1>Freelancer Sign In</h1>
        <p class="sub">Enter your freelancer portal credentials to continue.</p>

        @if($errors->any())
          <div class="alert alert-danger border-0 py-2 px-3 mb-3" style="border-radius:10px;font-size:13px;">
            <i class="bi bi-exclamation-circle-fill me-1"></i>{{ $errors->first() }}
          </div>
        @endif

        <form method="POST" action="{{ route('freelancer.login.post') }}" id="freelancerLoginForm">
          @csrf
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
            <span class="text-muted" style="font-size:12px;">Freelancer Access</span>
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
