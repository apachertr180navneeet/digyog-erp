<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', 'Dashboard') — Digyog ERP</title>
  <link rel="icon" type="image/webp" href="{{ asset('assets/images/logo.webp') }}">
  <link rel="apple-touch-icon" href="{{ asset('assets/images/logo.webp') }}">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <link rel="manifest" href="{{ asset('manifest.json') }}">
  <meta name="theme-color" content="#2563EB">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="{{ asset('assets/css/style.css') }}" rel="stylesheet">
  <link href="{{ asset('assets/css/components.css') }}" rel="stylesheet">
  <link href="{{ asset('assets/css/responsive.css') }}" rel="stylesheet">
</head>
<body>
  <div class="erp-wrapper">
    <!-- Sidebar -->
    <aside class="erp-sidebar" id="erpSidebar">
      <a href="{{ route('dashboard') }}" class="sidebar-brand text-decoration-none">
        <div class="d-flex align-items-center justify-content-center bg-white rounded-3 shadow-sm flex-shrink-0" style="width:42px;height:42px;padding:3px;">
          <img src="{{ asset('assets/images/logo.webp') }}" alt="Digiyog Technosoft" style="width:100%;height:100%;object-fit:contain;">
        </div>
        <div class="sidebar-brand-text">
          <strong>DIGIYOG</strong>
          <span>Technosoft</span>
        </div>
      </a>
      <div class="sidebar-scroll">
        <ul class="sidebar-nav">
          <div class="sidebar-section-label">Core</div>
          @if(auth()->user()->hasRole('freelancer'))
          <li class="sidebar-item"><a href="{{ route('freelancer.portal') }}" class="sidebar-link {{ request()->routeIs('freelancer.portal*') ? 'active' : '' }}"><i class="bi bi-briefcase-fill nav-icon"></i><span>My Freelance Portal</span></a></li>
          @endif
          @if(auth()->user()->hasPermission('dashboard.view') && !auth()->user()->hasRole('freelancer'))
          <li class="sidebar-item"><a href="{{ route('dashboard') }}" class="sidebar-link {{ request()->routeIs('dashboard') ? 'active' : '' }}"><i class="bi bi-grid-1x2-fill nav-icon"></i><span>Dashboard</span></a></li>
          @endif
          @if(auth()->user()->hasRole('admin'))
          <li class="sidebar-item"><a href="{{ route('todos.index') }}" class="sidebar-link {{ request()->routeIs('todos.*') ? 'active' : '' }}"><i class="bi bi-check2-circle nav-icon"></i><span>My To-Do List</span></a></li>
          @endif
          @if(auth()->user()->hasPermission('calendar.view'))
          <li class="sidebar-item"><a href="{{ route('calendar.index') }}" class="sidebar-link {{ request()->routeIs('calendar.*') ? 'active' : '' }}"><i class="bi bi-calendar3 nav-icon"></i><span>Calendar</span></a></li>
          @endif
          @if(auth()->user()->hasPermission('notifications.view'))
          <li class="sidebar-item"><a href="{{ route('notifications.index') }}" class="sidebar-link {{ request()->routeIs('notifications.*') ? 'active' : '' }}"><i class="bi bi-bell-fill nav-icon"></i><span>Notifications</span></a></li>
          @endif
          <li class="sidebar-item">
            <a href="{{ route('chat.index') }}" class="sidebar-link open-right-chat-trigger {{ request()->routeIs('chat.*') ? 'active' : '' }}">
              <i class="bi bi-chat-dots-fill nav-icon"></i>
              <span class="d-flex align-items-center justify-content-between w-100">
                <span>Messages / Chat</span>
                @php
                  $directChatUnread = \Illuminate\Support\Facades\DB::table('chat_messages')->where('receiver_id', auth()->id())->where('is_read', false)->count();
                  $groupChatUnread = \Illuminate\Support\Facades\DB::table('chat_group_messages')
                    ->join('chat_group_members', 'chat_group_messages.group_id', '=', 'chat_group_members.group_id')
                    ->where('chat_group_members.user_id', auth()->id())
                    ->where('chat_group_messages.sender_id', '!=', auth()->id())
                    ->whereColumn('chat_group_messages.id', '>', 'chat_group_members.last_read_message_id')
                    ->count();
                  $sidebarChatUnread = $directChatUnread + $groupChatUnread;
                @endphp
                <span class="badge rounded-pill bg-danger ms-2 {{ $sidebarChatUnread > 0 ? '' : 'd-none' }}" id="sidebarChatBadge" style="font-size:10px;">{{ $sidebarChatUnread }}</span>
              </span>
            </a>
          </li>

          @if(auth()->user()->hasRole('admin'))
          <div class="sidebar-section-label">Freelance</div>
          <li class="sidebar-item"><a href="{{ route('freelancers.index') }}" class="sidebar-link {{ request()->routeIs('freelancers.index') || request()->routeIs('freelancers.show') ? 'active' : '' }}"><i class="bi bi-person-workspace nav-icon"></i><span>Freelancers</span></a></li>
          <li class="sidebar-item"><a href="{{ route('freelancers.projects') }}" class="sidebar-link {{ request()->routeIs('freelancers.projects') ? 'active' : '' }}"><i class="bi bi-kanban nav-icon"></i><span>Freelance Projects</span></a></li>
          <li class="sidebar-item"><a href="{{ route('freelancers.tasks') }}" class="sidebar-link {{ request()->routeIs('freelancers.tasks') ? 'active' : '' }}"><i class="bi bi-check2-square nav-icon"></i><span>Freelance Tasks</span></a></li>
          <li class="sidebar-item"><a href="{{ route('freelancers.categories') }}" class="sidebar-link {{ request()->routeIs('freelancers.categories') ? 'active' : '' }}"><i class="bi bi-tags nav-icon"></i><span>Freelance Categories</span></a></li>
          @endif

          @if(!auth()->user()->hasRole('freelancer'))
          <div class="sidebar-section-label">Work &amp; Delivery</div>
          @endif
          @if(auth()->user()->hasPermission('projects.view'))
          <li class="sidebar-item"><a href="{{ route('projects.index') }}" class="sidebar-link {{ request()->routeIs('projects.*') ? 'active' : '' }}"><i class="bi bi-kanban-fill nav-icon"></i><span>Projects</span></a></li>
          @endif
          @if(auth()->user()->hasPermission('tasks.manage'))
          <li class="sidebar-item"><a href="{{ route('task-categories.index') }}" class="sidebar-link {{ request()->routeIs('task-categories.*') ? 'active' : '' }}"><i class="bi bi-tags-fill nav-icon"></i><span>Task Categories</span></a></li>
          @endif
          @if(auth()->user()->hasPermission('tasks.view'))
          <li class="sidebar-item"><a href="{{ route('tasks.index') }}" class="sidebar-link {{ request()->routeIs('tasks.index') || request()->routeIs('time-tracking.*') ? 'active' : '' }}"><i class="bi bi-check2-square nav-icon"></i><span>Tasks</span></a></li>
          <li class="sidebar-item"><a href="{{ route('tasks.daily') }}" class="sidebar-link {{ request()->routeIs('tasks.daily') ? 'active' : '' }}"><i class="bi bi-calendar2-check-fill nav-icon"></i><span>Daily Work</span></a></li>
          @endif

          @if(!auth()->user()->hasRole('freelancer'))
          <div class="sidebar-section-label">People &amp; HR</div>
          @endif
          @if(auth()->user()->hasPermission('departments.manage'))
          <li class="sidebar-item"><a href="{{ route('departments.index') }}" class="sidebar-link {{ request()->routeIs('departments.*') ? 'active' : '' }}"><i class="bi bi-building nav-icon"></i><span>Departments</span></a></li>
          @endif
          @if(auth()->user()->hasPermission('designations.manage'))
          <li class="sidebar-item"><a href="{{ route('designations.index') }}" class="sidebar-link {{ request()->routeIs('designations.*') ? 'active' : '' }}"><i class="bi bi-award-fill nav-icon"></i><span>Designations</span></a></li>
          @endif
          @if(auth()->user()->hasPermission('employees.view'))
          <li class="sidebar-item"><a href="{{ route('employees.index') }}" class="sidebar-link {{ request()->routeIs('employees.*') ? 'active' : '' }}"><i class="bi bi-people-fill nav-icon"></i><span>Employees</span></a></li>
          @endif
          @if(auth()->user()->hasPermission('attendance.view') || auth()->user()->hasPermission('attendance.mark'))
          <li class="sidebar-item"><a href="{{ route('attendance.index') }}" class="sidebar-link {{ request()->routeIs('attendance.*') && !request()->routeIs('attendance.settings') ? 'active' : '' }}"><i class="bi bi-clock-history nav-icon"></i><span>Attendance</span></a></li>
          @endif
          @if(auth()->user()->hasPermission('leaves.view') || auth()->user()->hasPermission('leaves.apply'))
          <li class="sidebar-item"><a href="{{ route('leaves.index') }}" class="sidebar-link {{ request()->routeIs('leaves.*') ? 'active' : '' }}"><i class="bi bi-calendar2-minus-fill nav-icon"></i><span>Leaves</span></a></li>
          @endif
          @if(auth()->user()->hasPermission('payroll.view'))
          <li class="sidebar-item"><a href="{{ route('payroll.index') }}" class="sidebar-link {{ request()->routeIs('payroll.*') ? 'active' : '' }}"><i class="bi bi-cash-stack nav-icon"></i><span>Payroll</span></a></li>
          @endif

          @if(!auth()->user()->hasRole('freelancer'))
          <div class="sidebar-section-label">Insights &amp; Admin</div>
          @endif
          @if(auth()->user()->hasPermission('performance.view'))
          <li class="sidebar-item"><a href="{{ route('performance.index') }}" class="sidebar-link {{ request()->routeIs('performance.*') ? 'active' : '' }}"><i class="bi bi-graph-up-arrow nav-icon"></i><span>Performance</span></a></li>
          @endif
          @if(auth()->user()->hasPermission('reports.view'))
          <li class="sidebar-item"><a href="{{ route('reports.index') }}" class="sidebar-link {{ request()->routeIs('reports.*') ? 'active' : '' }}"><i class="bi bi-file-earmark-bar-graph-fill nav-icon"></i><span>Reports</span></a></li>
          @endif
          @if(auth()->user()->hasPermission('roles.manage'))
          <li class="sidebar-item"><a href="{{ route('roles.index') }}" class="sidebar-link {{ request()->routeIs('roles.*') ? 'active' : '' }}"><i class="bi bi-shield-lock-fill nav-icon"></i><span>Roles &amp; Permissions</span></a></li>
          @endif
          @if(auth()->user()->hasRole('admin'))
          <li class="sidebar-item"><a href="{{ route('attendance.settings') }}" class="sidebar-link {{ request()->routeIs('attendance.settings') ? 'active' : '' }}"><i class="bi bi-sliders nav-icon"></i><span>Attendance Settings</span></a></li>
          <li class="sidebar-item"><a href="{{ route('geo-locations.index') }}" class="sidebar-link {{ request()->routeIs('geo-locations.*') ? 'active' : '' }}"><i class="bi bi-geo-alt-fill nav-icon"></i><span>Geo-Location Login</span></a></li>
          <li class="sidebar-item"><a href="{{ route('chat.monitor') }}" class="sidebar-link {{ request()->routeIs('chat.monitor') ? 'active' : '' }}"><i class="bi bi-eye-fill nav-icon"></i><span>Chat Monitor</span></a></li>
          @endif
          @if(auth()->user()->hasPermission('settings.manage'))
          <li class="sidebar-item"><a href="{{ route('settings.index') }}" class="sidebar-link {{ request()->routeIs('settings.*') ? 'active' : '' }}"><i class="bi bi-gear-fill nav-icon"></i><span>Settings</span></a></li>
          @endif
          <li class="sidebar-item"><a href="{{ route('profile.index') }}" class="sidebar-link {{ request()->routeIs('profile.*') ? 'active' : '' }}"><i class="bi bi-person-circle nav-icon"></i><span>My Profile</span></a></li>
        </ul>
      </div>
      <div class="sidebar-footer">
        <span class="avatar avatar-sm" style="background:#2563EB;position:relative;flex-shrink:0;">
          {{ strtoupper(substr(auth()->user()->name, 0, 2)) }}
          <span style="position:absolute;bottom:-1px;right:-1px;width:9px;height:9px;border-radius:50%;background:#16A34A;border:2px solid #1E293B;"></span>
        </span>
        <span style="line-height:1.2;overflow:hidden;">
          <strong class="d-block text-white text-truncate" style="font-size:12.75px;">{{ auth()->user()->name }}</strong>
          <small class="d-block text-truncate" style="font-size:10.5px;color:#94A3B8;">{{ auth()->user()->roleName() }}</small>
        </span>
      </div>
    </aside>
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

    <!-- Main Area -->
    <div class="erp-main">
      @php $unreadCount = \Illuminate\Support\Facades\DB::table('app_notifications')->where('user_id', auth()->id())->where('is_read', false)->count(); @endphp
      <header class="erp-topbar">
        <div class="topbar-left">
          <button class="topbar-icon-btn" id="sidebarToggleBtn" type="button" title="Toggle Sidebar"><i class="bi bi-layout-sidebar-inset"></i></button>
          <div class="topbar-search d-none d-md-block">
            <i class="bi bi-search"></i>
            <input type="search" id="globalSearchInput" class="form-control form-control-sm" placeholder="Search employees, projects, tasks...">
            <kbd class="search-kbd d-none d-xl-inline-block">Ctrl K</kbd>
          </div>
        </div>
        <div class="topbar-right">
          <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-2 py-1 fs-11 fw-600 d-none" id="enableDesktopNotifBtn" title="Enable Windows/System Popup Alerts">
            <i class="bi bi-bell-fill me-1"></i>Enable System Alerts
          </button>
          <button class="topbar-icon-btn" id="themeToggleBtn" type="button" title="Toggle Light/Dark Mode"><i class="bi bi-moon-stars"></i></button>
          <a href="{{ route('chat.index') }}" class="topbar-icon-btn open-right-chat-trigger" title="Messages / Chat">
            <i class="bi bi-chat-dots"></i>
            <span class="topbar-badge {{ ($sidebarChatUnread ?? 0) > 0 ? '' : 'd-none' }}" id="topbarChatBadge">{{ $sidebarChatUnread ?? 0 }}</span>
          </a>
          <a href="{{ route('notifications.index') }}" class="topbar-icon-btn" id="topbarNotifBell" title="Notifications">
            <i class="bi bi-bell"></i>
            <span class="topbar-badge {{ $unreadCount > 0 ? '' : 'd-none' }}" id="topbarNotifBadge">{{ $unreadCount }}</span>
          </a>
          <span class="topbar-divider d-none d-sm-inline-block"></span>
          <div class="dropdown">
            <button class="topbar-profile-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false">
              <span class="avatar avatar-sm" style="background:#2563EB;">{{ strtoupper(substr(auth()->user()->name, 0, 2)) }}</span>
              <div class="text-start d-none d-sm-block" style="line-height:1.15;">
                <div class="fs-13 fw-600 text-body">{{ auth()->user()->name }}</div>
                <div class="fs-11 text-muted">{{ auth()->user()->roleName() }}</div>
              </div>
              <i class="bi bi-chevron-down fs-11 text-muted d-none d-sm-inline ms-1"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
              <li><a class="dropdown-item" href="{{ route('profile.index') }}"><i class="bi bi-person me-2"></i>My Profile</a></li>
              <li><a class="dropdown-item" href="{{ route('settings.index') }}"><i class="bi bi-gear me-2"></i>Settings</a></li>
              <li><hr class="dropdown-divider"></li>
              <li>
                <form method="POST" action="{{ route('logout') }}">@csrf
                  <button class="dropdown-item text-danger" type="submit"><i class="bi bi-box-arrow-right me-2"></i>Logout</button>
                </form>
              </li>
            </ul>
          </div>
        </div>
      </header>

      <main class="erp-content">
        <div class="page-header">
          <div>
            <h1 class="page-title">@yield('title', 'Dashboard')</h1>
            <p class="page-subtitle">@yield('subtitle', 'Digyog IT Solutions Pvt. Ltd. — Internal ERP')</p>
          </div>
          <div class="d-flex flex-wrap gap-2 no-print">@yield('actions')</div>
        </div>

        @yield('content')
      </main>

      <footer class="erp-footer justify-content-center">
        <span>© 2026 <strong>Digiyog Technosoft</strong>. All Rights Reserved.</span>
      </footer>
    </div>
  </div>

  <!-- Mobile Bottom App Bar -->
  <nav class="mobile-bottom-nav" aria-label="Mobile Navigation">
    <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}"><i class="bi bi-grid-1x2-fill"></i><span>Home</span></a>
    <a href="{{ route('tasks.index') }}" class="{{ request()->routeIs('tasks.*') ? 'active' : '' }}"><i class="bi bi-check2-square"></i><span>Tasks</span></a>
    <a href="{{ route('attendance.index') }}" class="{{ request()->routeIs('attendance.*') ? 'active' : '' }}"><i class="bi bi-clock-fill"></i><span>Attend</span></a>
    <a href="{{ route('leaves.index') }}" class="{{ request()->routeIs('leaves.*') ? 'active' : '' }}"><i class="bi bi-calendar2-check-fill"></i><span>Leaves</span></a>
    <button type="button" id="mobileBottomMenuBtn"><i class="bi bi-list"></i><span>Menu</span></button>
  </nav>

  <script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/jquery-validation@1.21.0/dist/jquery.validate.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/apexcharts@3.49.2/dist/apexcharts.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script src="{{ asset('assets/js/alerts.js') }}"></script>
  <script src="{{ asset('assets/js/navigation.js') }}"></script>
  <script src="{{ asset('assets/js/app.js') }}"></script>
  <script src="{{ asset('assets/js/jquery-validation-init.js') }}"></script>
  <script src="{{ asset('assets/js/charts.js') }}"></script>
  <script src="{{ asset('assets/js/forms.js') }}"></script>
  <script src="{{ asset('assets/js/tables.js') }}"></script>
  <script src="{{ asset('assets/js/table-cards.js') }}"></script>
  <style>
    .tc-btn { color: var(--dyg-text-muted, #64748B); background: transparent; transition: all 0.15s ease; }
    .tc-btn.active { background: var(--dyg-surface, #FFFFFF); color: var(--dyg-text, #0F172A); box-shadow: 0 1px 3px rgba(15,23,42,0.1); }
    .tc-grid-card { border-radius: 14px; border: 1px solid var(--dyg-border); transition: transform 0.18s ease, box-shadow 0.18s ease; }
    .tc-grid-card:hover { transform: translateY(-3px); box-shadow: 0 10px 24px rgba(15,23,42,0.08) !important; }
  </style>
  @if(session('success') || session('error') || session('warning') || session('info') || $errors->any())
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      @if(session('success'))
        window.swalToast('success', @json(session('success')));
      @endif
      @if(session('error'))
        window.swalToast('error', @json(session('error')));
      @endif
      @if(session('warning'))
        window.swalToast('warning', @json(session('warning')));
      @endif
      @if(session('info'))
        window.swalToast('info', @json(session('info')));
      @endif
      @if($errors->any())
        window.swalToast('error', @json(implode(' ', $errors->all())), 'Validation Error');
      @endif
    });
  </script>
  @endif
  @stack('scripts')
  <script>
    (function () {
      let audioCtx = null;
      let audioUnlocked = false;
      function getAudioCtx() {
        const Ctx = window.AudioContext || window.webkitAudioContext;
        if (!Ctx) return null;
        if (!audioCtx) audioCtx = new Ctx();
        return audioCtx;
      }
      function unlockMacAudio() {
        if (audioUnlocked) return;
        try {
          const ctx = getAudioCtx();
          if (!ctx) return;
          if (ctx.state === 'suspended') ctx.resume();
          const buf = ctx.createBuffer(1, 1, 22050);
          const src = ctx.createBufferSource();
          src.buffer = buf;
          src.connect(ctx.destination);
          src.start(0);
          audioUnlocked = true;
        } catch (e) {}
      }
      ['pointerdown', 'keydown', 'touchstart'].forEach(evt => {
        document.addEventListener(evt, unlockMacAudio, { passive: true });
      });

      window.playNotifChime = async function (type) {
        try {
          const ctx = getAudioCtx();
          if (!ctx) return;
          if (ctx.state === 'suspended') {
            await ctx.resume();
          }

          // Loud, crisp pop-ding sound (WhatsApp/Slack style) with compressor
          const comp = ctx.createDynamicsCompressor();
          comp.threshold.setValueAtTime(-12, ctx.currentTime);
          comp.ratio.setValueAtTime(6, ctx.currentTime);
          comp.connect(ctx.destination);

          const pattern = type === 'status'
            ? [{ f: 587.33, t: 0, d: 0.14, v: 0.55 }, { f: 880, t: 0.08, d: 0.24, v: 0.65 }]
            : [{ f: 987.77, t: 0, d: 0.13, v: 0.75 }, { f: 1318.51, t: 0.09, d: 0.36, v: 0.9 }];
          const now = ctx.currentTime + 0.01;
          pattern.forEach(n => {
            const osc = ctx.createOscillator();
            const overtone = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = 'sine';
            osc.frequency.setValueAtTime(n.f, now + n.t);
            overtone.type = 'triangle';
            overtone.frequency.setValueAtTime(n.f * 2, now + n.t);

            const overGain = ctx.createGain();
            overGain.gain.setValueAtTime(0.4, now + n.t);

            gain.gain.setValueAtTime(0.001, now + n.t);
            gain.gain.exponentialRampToValueAtTime(n.v, now + n.t + 0.012);
            gain.gain.exponentialRampToValueAtTime(0.0008, now + n.t + n.d);

            osc.connect(gain);
            overtone.connect(overGain);
            overGain.connect(gain);
            gain.connect(comp);

            osc.start(now + n.t);
            overtone.start(now + n.t);
            osc.stop(now + n.t + n.d + 0.02);
            overtone.stop(now + n.t + n.d + 0.02);
          });
        } catch (e) {}
      };

      // Play chime when user changes any Task / Project status dropdown
      document.addEventListener('change', function (e) {
        if (e.target.matches('select[name="status"], select[name="work_status"]')) {
          window.playNotifChime('status');
        }
      });

      // System / OS Desktop Notification + Background Service Worker Web Push
      const desktopBtn = document.getElementById('enableDesktopNotifBtn');
      const vapidPublicKey = @json(\App\Support\Notify::vapidKeys()['publicKey'] ?? '');
      const subscribeUrl = @json(route('push.subscribe'));
      const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

      function urlBase64ToUint8Array(base64String) {
        const padding = '='.repeat((4 - base64String.length % 4) % 4);
        const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
        const rawData = window.atob(base64);
        const outputArray = new Uint8Array(rawData.length);
        for (let i = 0; i < rawData.length; ++i) outputArray[i] = rawData.charCodeAt(i);
        return outputArray;
      }

      async function registerPushWorker() {
        if (!('serviceWorker' in navigator)) return;
        try {
          const reg = await navigator.serviceWorker.register('/sw.js');
          await navigator.serviceWorker.ready;
          if (!('PushManager' in window) || !vapidPublicKey) return;
          if (!('Notification' in window) || Notification.permission !== 'granted') return;

          let sub = await reg.pushManager.getSubscription();
          if (!sub) {
            sub = await reg.pushManager.subscribe({
              userVisibleOnly: true,
              applicationServerKey: urlBase64ToUint8Array(vapidPublicKey)
            });
          }
          const subJson = sub.toJSON();
          subJson.contentEncoding = (PushManager.supportedContentEncodings || ['aes128gcm'])[0];
          await fetch(subscribeUrl, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json',
              'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify(subJson)
          });
        } catch (e) {}
      }

      function syncDesktopBtn() {
        if (!('Notification' in window) || !desktopBtn) return;
        desktopBtn.classList.toggle('d-none', Notification.permission !== 'default');
        registerPushWorker();
      }
      function requestDesktopPerm() {
        if (!('Notification' in window) || Notification.permission !== 'default') return;
        try {
          const res = Notification.requestPermission(function (perm) {
            syncDesktopBtn();
          });
          if (res && typeof res.then === 'function') {
            res.then(syncDesktopBtn).catch(() => {});
          }
        } catch (e) {}
      }
      syncDesktopBtn();
      desktopBtn?.addEventListener('click', requestDesktopPerm);
      document.addEventListener('click', function oncePerm() {
        requestDesktopPerm();
        document.removeEventListener('click', oncePerm);
      }, { once: true });

      function showSystemPopup(newest) {
        if (!('Notification' in window) || Notification.permission !== 'granted') return;
        const title = newest.title || 'Digyog ERP';
        const opts = {
          body: newest.message || 'You have a new update.',
          icon: @json(asset('assets/images/logo.webp')),
          tag: 'dyg-notif-' + newest.id,
          silent: true
        };
        try {
          const n = new Notification(title, opts);
          n.onclick = function () {
            window.focus();
            if (newest.link_url) window.location.href = newest.link_url;
            n.close();
          };
        } catch (err) {
          if ('serviceWorker' in navigator) {
            navigator.serviceWorker.ready.then(function (reg) {
              if (reg && reg.showNotification) {
                reg.showNotification(title, Object.assign({}, opts, { data: { url: newest.link_url || '/notifications' } })).catch(function () {});
              }
            }).catch(function () {});
          }
        }
      }

      // Live notification polling every 4 seconds with sound + toast + system popup
      const storageKey = 'dyg_last_notif_id_{{ auth()->id() }}';
      if (localStorage.getItem(storageKey) === null) {
        localStorage.setItem(storageKey, '{{ (int) (\Illuminate\Support\Facades\DB::table("app_notifications")->where("user_id", auth()->id())->max("id") ?? 0) }}');
      }
      const badge = document.getElementById('topbarNotifBadge');
      const pollUrl = @json(route('notifications.poll'));

      async function checkNotifications() {
        try {
          const res = await fetch(pollUrl, { headers: { 'Accept': 'application/json' } });
          if (!res.ok) return;
          const data = await res.json();
          if (badge) {
            badge.textContent = data.unread_count;
            badge.classList.toggle('d-none', !data.unread_count || data.unread_count <= 0);
          }
          if (Array.isArray(data.latest) && data.latest.length > 0) {
            const newest = data.latest[0];
            const lastSeen = parseInt(localStorage.getItem(storageKey) || '0', 10);
            if (newest.id > lastSeen) {
              localStorage.setItem(storageKey, String(newest.id));
              window.playNotifChime('notify');
              showSystemPopup(newest);
              if (typeof window.swalToast === 'function') {
                window.swalToast('info', newest.message || newest.title, newest.title);
              }
            }
          }
        } catch (e) {}
      }

      setTimeout(checkNotifications, 1000);
      setInterval(checkNotifications, 2000);

      if ('serviceWorker' in navigator) {
        navigator.serviceWorker.addEventListener('message', function (e) {
          if (e.data && e.data.type === 'DYG_PUSH_RECEIVED') {
            checkNotifications();
          }
        });
      }

      // Update live Chat unread badges (sidebar, topbar & floating widget)
      const chatUnreadUrl = @json(route('chat.unread'));
      const sbChatBadge = document.getElementById('sidebarChatBadge');
      const tbChatBadge = document.getElementById('topbarChatBadge');
      const flChatBadge = document.getElementById('floatingChatBadge');
      async function refreshChatBadges() {
        try {
          const r = await fetch(chatUnreadUrl, { headers: { 'Accept': 'application/json' } });
          if (!r.ok) return;
          const d = await r.json();
          const cnt = d.total_unread || 0;
          [sbChatBadge, tbChatBadge, flChatBadge].forEach(el => {
            if (!el) return;
            el.textContent = cnt;
            el.classList.toggle('d-none', cnt <= 0);
          });
        } catch (e) {}
      }
      setInterval(refreshChatBadges, 6000);
    })();
  </script>

  @if(!request()->routeIs('chat.*'))
    <style>
      .dyg-float-chat-btn {
        position: fixed;
        bottom: 22px;
        right: 22px;
        width: 54px;
        height: 54px;
        border-radius: 50%;
        background: linear-gradient(135deg, #2563EB, #4F46E5);
        color: #fff;
        border: none;
        box-shadow: 0 10px 26px rgba(37, 99, 235, 0.38);
        z-index: 1055;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: transform 0.16s ease;
      }
      .dyg-float-chat-btn:hover { transform: scale(1.06); }
      .dyg-float-chat-badge {
        position: absolute;
        top: -4px;
        right: -4px;
        min-width: 20px;
        height: 20px;
        padding: 0 5px;
        border-radius: 999px;
        background: #DC2626;
        color: #fff;
        font-size: 11px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 2px solid #fff;
      }
      .dyg-chat-drawer-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.35);
        z-index: 1059;
      }
      .dyg-float-chat-box {
        position: fixed;
        top: 0;
        right: 0;
        width: 370px;
        max-width: 100vw;
        height: 100vh;
        background: var(--dyg-surface, #fff);
        border-left: 1px solid var(--dyg-border, #E2E8F0);
        box-shadow: -8px 0 28px rgba(15, 23, 42, 0.10);
        z-index: 1060;
        display: flex;
        flex-direction: column;
        overflow: hidden;
      }
      @media (min-width: 992px) {
        .erp-main { transition: margin-right 0.2s ease; }
        body.chat-drawer-open .erp-main { margin-right: 370px; }
        body.chat-drawer-open .dyg-float-chat-btn { display: none; }
      }
      @media (max-width: 991.98px) {
        .dyg-float-chat-btn { bottom: 76px; right: 16px; width: 50px; height: 50px; }
        .dyg-float-chat-box { width: 100vw; }
      }
    </style>

    <div class="dyg-chat-drawer-backdrop d-none" id="floatingChatBackdrop"></div>

    <button type="button" class="dyg-float-chat-btn" id="floatingChatToggle" title="Quick Chat">
      <i class="bi bi-chat-dots-fill fs-4"></i>
      <span class="dyg-float-chat-badge {{ ($sidebarChatUnread ?? 0) > 0 ? '' : 'd-none' }}" id="floatingChatBadge">{{ $sidebarChatUnread ?? 0 }}</span>
    </button>

    <div class="dyg-float-chat-box d-none" id="floatingChatBox">
      <div class="px-3 py-3 bg-primary text-white d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center gap-2 overflow-hidden">
          <button type="button" class="btn btn-sm text-white p-0 d-none" id="fcBackBtn" title="Back"><i class="bi bi-arrow-left fs-5"></i></button>
          <span class="fw-bold fs-14 text-truncate" id="fcHeaderTitle"><i class="bi bi-chat-dots me-1"></i>Messages / Chat</span>
        </div>
        <div class="d-flex align-items-center gap-1 flex-shrink-0">
          @if(auth()->user()->hasRole('admin'))
            <a href="{{ route('chat.monitor') }}" class="btn btn-sm btn-outline-light py-0 px-2 fs-11 fw-600" title="View All Users & Groups Chats">
              <i class="bi bi-eye"></i>
            </a>
          @endif
          <button type="button" class="btn btn-sm btn-light py-0 px-2 fs-11 fw-600 d-none" id="fcEditGroupBtn" title="Edit Group / Add or Remove Members">
            <i class="bi bi-pencil-square me-1"></i>Edit Group
          </button>
          <button type="button" class="btn btn-sm btn-light py-0 px-2 fs-11 fw-600" id="fcNewChatBtn" title="Start New Chat">
            <i class="bi bi-plus-lg me-1"></i>New Chat
          </button>
          <button type="button" class="btn btn-sm btn-light py-0 px-2 fs-11 fw-600" id="fcNewGroupBtn" title="Create Chat Group">
            <i class="bi bi-people-fill me-1"></i>+ Group
          </button>
          <button type="button" class="btn-close btn-close-white btn-sm ms-1 d-lg-none" id="fcCloseBtn" style="font-size:11px;"></button>
        </div>
      </div>

      <!-- Contacts / Groups List -->
      <div id="fcListView" class="d-flex flex-column flex-grow-1 overflow-hidden">
        <div class="p-2 border-bottom">
          <input type="search" id="fcSearch" class="form-control form-control-sm" placeholder="Search employee, freelancer, group...">
        </div>
        <div id="fcListBody" class="flex-grow-1 overflow-y-auto">
          <div class="text-center text-muted py-4 fs-12">Loading contacts...</div>
        </div>
      </div>

      <!-- Create Group View (Right-Side Drawer) -->
      <div id="fcGroupCreateView" class="d-none flex-column flex-grow-1 overflow-hidden p-3">
        <form id="fcGroupCreateForm" class="d-flex flex-column gap-3 h-100">
          <div>
            <label class="form-label required fs-12">Group Name</label>
            <input type="text" id="fcGroupNameInput" class="form-control form-control-sm" placeholder="e.g. Reel Team, Project Alpha" required>
          </div>
          <div class="d-flex flex-column flex-grow-1 overflow-hidden">
            <label class="form-label required fs-12">Select Members</label>
            <div id="fcGroupMembersList" class="border rounded p-2 flex-grow-1 overflow-y-auto"></div>
          </div>
          <div class="d-flex gap-2">
            <button type="button" class="btn btn-sm btn-outline-secondary flex-grow-1" id="fcCancelGroupBtn">Cancel</button>
            <button type="submit" class="btn btn-sm btn-primary flex-grow-1">Create Group</button>
          </div>
        </form>
      </div>

      <!-- Edit Group View (Right-Side Drawer) -->
      <div id="fcGroupEditView" class="d-none flex-column flex-grow-1 overflow-hidden p-3">
        <form id="fcGroupEditForm" class="d-flex flex-column gap-3 h-100">
          <div>
            <label class="form-label required fs-12">Group Name</label>
            <input type="text" id="fcEditGroupNameInput" class="form-control form-control-sm" required>
          </div>
          <div class="d-flex flex-column flex-grow-1 overflow-hidden">
            <label class="form-label required fs-12">Members (Check to Add, Uncheck to Remove)</label>
            <div id="fcEditGroupMembersList" class="border rounded p-2 flex-grow-1 overflow-y-auto"></div>
          </div>
          <div class="d-flex gap-2">
            <button type="button" class="btn btn-sm btn-outline-secondary flex-grow-1" id="fcCancelEditGroupBtn">Cancel</button>
            <button type="submit" class="btn btn-sm btn-primary flex-grow-1">Save Changes</button>
          </div>
          @if(auth()->user()->hasRole('admin'))
            <button type="button" class="btn btn-sm btn-outline-danger w-100" id="fcDeleteGroupBtn">
              <i class="bi bi-trash me-1"></i>Delete Group (Admin Only)
            </button>
          @endif
        </form>
      </div>

      <!-- Active Conversation -->
      <div id="fcThreadView" class="d-none flex-column flex-grow-1 overflow-hidden">
        <div id="fcMessagesBody" class="flex-grow-1 overflow-y-auto p-3 d-flex flex-column gap-2" style="background:rgba(241,245,249,0.5);"></div>
        <form id="fcSendForm" class="p-2 border-top d-flex gap-2 bg-body">
          <input type="text" id="fcMsgInput" class="form-control form-control-sm" placeholder="Type a message..." required>
          <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-send-fill"></i></button>
        </form>
      </div>
    </div>

    <script>
      (function () {
        const toggleBtn = document.getElementById('floatingChatToggle');
        const box = document.getElementById('floatingChatBox');
        const backdrop = document.getElementById('floatingChatBackdrop');
        const closeBtn = document.getElementById('fcCloseBtn');
        const backBtn = document.getElementById('fcBackBtn');
        const newChatBtn = document.getElementById('fcNewChatBtn');
        const newGroupBtn = document.getElementById('fcNewGroupBtn');
        const editGroupBtn = document.getElementById('fcEditGroupBtn');
        const cancelGroupBtn = document.getElementById('fcCancelGroupBtn');
        const cancelEditGroupBtn = document.getElementById('fcCancelEditGroupBtn');
        const deleteGroupBtn = document.getElementById('fcDeleteGroupBtn');
        const titleEl = document.getElementById('fcHeaderTitle');
        const listView = document.getElementById('fcListView');
        const groupCreateView = document.getElementById('fcGroupCreateView');
        const groupEditView = document.getElementById('fcGroupEditView');
        const groupMembersList = document.getElementById('fcGroupMembersList');
        const editGroupMembersList = document.getElementById('fcEditGroupMembersList');
        const groupCreateForm = document.getElementById('fcGroupCreateForm');
        const groupEditForm = document.getElementById('fcGroupEditForm');
        const threadView = document.getElementById('fcThreadView');
        const listBody = document.getElementById('fcListBody');
        const msgBody = document.getElementById('fcMessagesBody');
        const searchEl = document.getElementById('fcSearch');
        const sendForm = document.getElementById('fcSendForm');
        const msgInput = document.getElementById('fcMsgInput');
        const widgetUrl = @json(route('chat.widget'));
        const createGroupUrl = @json(route('chat.groups.store'));
        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        const openKey = 'dyg_chat_open_{{ auth()->id() }}';
        const targetKey = 'dyg_chat_target_{{ auth()->id() }}';
        let currentTarget = null;
        let pollTimer = null;
        let allItems = [];
        let showAllUsersMode = false;

        function esc(s) {
          return String(s).replace(/[&<>"']/g, c => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[c]));
        }

        function showDrawer(restoreTarget) {
          box.classList.remove('d-none');
          document.body.classList.add('chat-drawer-open');
          if (window.innerWidth < 992) backdrop.classList.remove('d-none');
          localStorage.setItem(openKey, '1');
          if (restoreTarget && restoreTarget.id && restoreTarget.type) {
            loadContacts().then(() => openThread(restoreTarget.type, restoreTarget.id, restoreTarget.name, false));
          } else {
            openList();
          }
        }
        function hideDrawer() {
          box.classList.add('d-none');
          backdrop.classList.add('d-none');
          document.body.classList.remove('chat-drawer-open');
          localStorage.setItem(openKey, '0');
          if (pollTimer) { clearInterval(pollTimer); pollTimer = null; }
        }

        function renderList() {
          const q = (searchEl?.value || '').trim().toLowerCase();
          const base = (showAllUsersMode || q)
            ? (showAllUsersMode ? allItems.filter(i => i.type === 'user') : allItems)
            : allItems.filter(it => it.has_history || it.unread > 0);
          const filtered = base.filter(it => !q || (it.name + ' ' + (it.sub || '')).toLowerCase().includes(q));
          if (!showAllUsersMode) {
            filtered.sort((a, b) => {
              const aUn = a.unread > 0 ? 1 : 0;
              const bUn = b.unread > 0 ? 1 : 0;
              if (bUn !== aUn) return bUn - aUn;
              return (b.last_ts || 0) - (a.last_ts || 0);
            });
          }
          if (!filtered.length) {
            listBody.innerHTML = `<div class="text-center text-muted py-5 px-3 fs-12">
              <i class="bi bi-chat-dots fs-2 d-block mb-2 opacity-50"></i>
              ${showAllUsersMode ? 'No matching users found.' : 'No recent chats yet. Click <strong>+ New Chat</strong> above to start a conversation!'}
            </div>`;
            return;
          }
          listBody.innerHTML = filtered.map(it => `
            <button type="button" class="w-100 text-start border-0 border-bottom bg-transparent px-3 py-2 d-flex align-items-center gap-2 fc-open-item"
                    data-type="${it.type}" data-id="${it.id}" data-name="${esc(it.name)}">
              <span class="avatar avatar-sm flex-shrink-0" style="background:${it.color};width:36px;height:36px;font-size:12px;">
                ${it.type === 'group' ? '<i class="bi bi-people-fill"></i>' : esc(it.name.substring(0, 2).toUpperCase())}
              </span>
              <span class="flex-grow-1 overflow-hidden">
                <span class="d-flex justify-content-between align-items-center gap-1">
                  <span class="fw-600 fs-13 text-truncate">${esc(it.name)}</span>
                  ${it.last_time ? `<span class="fs-10 ${it.unread > 0 ? 'text-success fw-bold' : 'text-muted'} flex-shrink-0">${esc(it.last_time)}</span>` : ''}
                </span>
                <span class="d-flex justify-content-between align-items-center gap-1">
                  <span class="fs-11 ${it.unread > 0 ? 'text-body fw-600' : 'text-muted'} text-truncate">${esc(it.last_message || it.sub)}</span>
                  ${it.unread > 0 ? `<span class="badge rounded-pill bg-success flex-shrink-0" style="font-size:10px;min-width:18px;">${it.unread}</span>` : ''}
                </span>
              </span>
            </button>
          `).join('');
        }

        async function loadContacts() {
          try {
            const res = await fetch(widgetUrl, { headers: { 'Accept': 'application/json' } });
            if (!res.ok) return;
            const data = await res.json();
            allItems = [];
            (data.groups || []).forEach(g => allItems.push({
              type: 'group', id: g.id, name: g.name, sub: 'Group Chat', last_message: g.last_message, has_history: !!g.has_history, color: g.avatar_color || '#4F46E5', unread: g.unread_count || 0, last_ts: g.last_ts || 0, last_time: g.last_time || ''
            }));
            (data.contacts || []).forEach(c => allItems.push({
              type: 'user', id: c.id, name: c.name, sub: c.role_name || 'User', last_message: c.last_message, has_history: !!c.has_history, color: c.avatar_color || '#2563EB', unread: c.unread_count || 0, last_ts: c.last_ts || 0, last_time: c.last_time || ''
            }));
            renderList();
          } catch (e) {}
        }

        async function loadThread() {
          if (!currentTarget) return;
          const url = currentTarget.type === 'group'
            ? `/chat/groups/${currentTarget.id}/messages`
            : `/chat/${currentTarget.id}/messages`;
          try {
            const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
            if (!res.ok) return;
            const data = await res.json();
            const msgs = data.messages || [];
            if (!msgs.length) {
              msgBody.innerHTML = '<div class="text-center text-muted my-auto fs-12">Say hello!</div>';
              return;
            }
            msgBody.innerHTML = msgs.map(m => `
              <div class="d-flex flex-column ${m.is_mine ? 'align-items-end' : 'align-items-start'}">
                ${(!m.is_mine && m.sender_name) ? `<span class="fs-10 fw-bold text-primary mb-1">${esc(m.sender_name)}</span>` : ''}
                <div class="px-3 py-2 rounded-3 fs-13 ${m.is_mine ? 'bg-primary text-white' : 'bg-white border'}" style="max-width:85%;word-break:break-word;">
                  ${esc(m.message).replace(/\n/g, '<br>')}
                </div>
                <span class="fs-10 text-muted mt-1">${esc(m.time_12h)}</span>
              </div>
            `).join('');
            msgBody.scrollTop = msgBody.scrollHeight;
          } catch (e) {}
        }

        function setView(view) {
          [listView, threadView, groupCreateView, groupEditView].forEach(v => {
            v.classList.add('d-none');
            v.classList.remove('d-flex');
          });
          view.classList.remove('d-none');
          view.classList.add('d-flex');
        }

        function openList() {
          currentTarget = null;
          showAllUsersMode = false;
          localStorage.removeItem(targetKey);
          if (pollTimer) { clearInterval(pollTimer); pollTimer = null; }
          backBtn.classList.add('d-none');
          editGroupBtn?.classList.add('d-none');
          newChatBtn.classList.remove('d-none');
          newGroupBtn.classList.remove('d-none');
          titleEl.innerHTML = '<i class="bi bi-chat-dots me-1"></i>Recent Chats';
          setView(listView);
          loadContacts();
        }

        function openThread(type, id, name, focusInput = true) {
          currentTarget = { type, id, name };
          localStorage.setItem(targetKey, JSON.stringify(currentTarget));
          backBtn.classList.remove('d-none');
          newChatBtn.classList.add('d-none');
          newGroupBtn.classList.add('d-none');
          if (type === 'group') editGroupBtn?.classList.remove('d-none');
          else editGroupBtn?.classList.add('d-none');
          titleEl.textContent = name;
          setView(threadView);
          loadThread();
          if (pollTimer) clearInterval(pollTimer);
          pollTimer = setInterval(loadThread, 3500);
          if (focusInput) msgInput?.focus();
        }

        editGroupBtn?.addEventListener('click', async () => {
          if (!currentTarget || currentTarget.type !== 'group') return;
          try {
            const res = await fetch(`/chat/groups/${currentTarget.id}/details`, { headers: { 'Accept': 'application/json' } });
            if (!res.ok) return;
            const info = await res.json();
            document.getElementById('fcEditGroupNameInput').value = info.name || currentTarget.name;
            const existingIds = new Set((info.member_ids || []).map(Number));
            const myId = {{ (int) auth()->id() }};
            const usersOnly = allItems.filter(i => i.type === 'user');
            const meRow = `
              <label class="d-flex align-items-center gap-2 py-1 px-2 rounded" style="cursor:pointer;">
                <input type="checkbox" name="member_ids[]" value="${myId}" class="form-check-input mt-0" ${existingIds.has(myId) ? 'checked' : ''}>
                <span class="fw-600 fs-13">{{ addslashes(auth()->user()->name) }} (You)</span>
                <span class="badge-soft badge-soft-primary ms-auto fs-10">You</span>
              </label>`;
            editGroupMembersList.innerHTML = meRow + usersOnly.map(u => `
              <label class="d-flex align-items-center gap-2 py-1 px-2 rounded" style="cursor:pointer;">
                <input type="checkbox" name="member_ids[]" value="${u.id}" class="form-check-input mt-0" ${existingIds.has(Number(u.id)) ? 'checked' : ''}>
                <span class="fw-600 fs-13">${esc(u.name)}</span>
                <span class="badge-soft badge-soft-secondary ms-auto fs-10">${esc(u.sub)}</span>
              </label>
            `).join('');
            editGroupBtn.classList.add('d-none');
            titleEl.textContent = 'Edit Group';
            setView(groupEditView);
          } catch (e) {}
        });

        cancelEditGroupBtn?.addEventListener('click', () => {
          if (currentTarget) openThread(currentTarget.type, currentTarget.id, currentTarget.name, false);
          else openList();
        });

        groupEditForm?.addEventListener('submit', async e => {
          e.preventDefault();
          if (!currentTarget || currentTarget.type !== 'group') return;
          const name = (document.getElementById('fcEditGroupNameInput')?.value || '').trim();
          const memberIds = Array.from(editGroupMembersList.querySelectorAll('input:checked')).map(cb => Number(cb.value));
          if (!name || !memberIds.length) {
            alert('Please enter a group name and keep at least one member.');
            return;
          }
          const res = await fetch(`/chat/groups/${currentTarget.id}`, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify({ name, member_ids: memberIds })
          });
          if (res.ok) {
            const data = await res.json();
            currentTarget.name = data.name || name;
            await loadContacts();
            openThread('group', currentTarget.id, currentTarget.name, false);
          }
        });

        deleteGroupBtn?.addEventListener('click', async () => {
          if (!currentTarget || currentTarget.type !== 'group') return;
          if (!confirm('Delete this group and all its messages permanently?')) return;
          const res = await fetch(`/chat/groups/${currentTarget.id}`, {
            method: 'DELETE',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf }
          });
          if (res.ok) {
            openList();
          }
        });

        newChatBtn?.addEventListener('click', () => {
          showAllUsersMode = true;
          backBtn.classList.remove('d-none');
          newChatBtn.classList.add('d-none');
          titleEl.textContent = 'Start New Chat';
          setView(listView);
          renderList();
          searchEl?.focus();
        });

        newGroupBtn?.addEventListener('click', () => {
          backBtn.classList.remove('d-none');
          newChatBtn.classList.add('d-none');
          newGroupBtn.classList.add('d-none');
          titleEl.textContent = 'New Chat Group';
          const usersOnly = allItems.filter(i => i.type === 'user');
          groupMembersList.innerHTML = usersOnly.map(u => `
            <label class="d-flex align-items-center gap-2 py-1 px-2 rounded" style="cursor:pointer;">
              <input type="checkbox" name="member_ids[]" value="${u.id}" class="form-check-input mt-0">
              <span class="fw-600 fs-13">${esc(u.name)}</span>
              <span class="badge-soft badge-soft-secondary ms-auto fs-10">${esc(u.sub)}</span>
            </label>
          `).join('');
          setView(groupCreateView);
        });

        groupCreateForm?.addEventListener('submit', async e => {
          e.preventDefault();
          const name = (document.getElementById('fcGroupNameInput')?.value || '').trim();
          const memberIds = Array.from(groupMembersList.querySelectorAll('input:checked')).map(cb => cb.value);
          if (!name || !memberIds.length) {
            alert('Please enter a group name and select at least one member.');
            return;
          }
          const fd = new FormData();
          fd.append('name', name);
          memberIds.forEach(id => fd.append('member_ids[]', id));
          const res = await fetch(createGroupUrl, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf },
            body: fd
          });
          if (res.ok) {
            document.getElementById('fcGroupNameInput').value = '';
            openList();
          }
        });

        cancelGroupBtn?.addEventListener('click', openList);
        toggleBtn?.addEventListener('click', () => {
          if (window.innerWidth >= 992) {
            showDrawer();
          } else {
            box.classList.contains('d-none') ? showDrawer() : hideDrawer();
          }
        });
        closeBtn?.addEventListener('click', () => { if (window.innerWidth < 992) hideDrawer(); });
        backdrop?.addEventListener('click', () => { if (window.innerWidth < 992) hideDrawer(); });
        backBtn?.addEventListener('click', openList);
        searchEl?.addEventListener('input', renderList);

        document.addEventListener('click', e => {
          const trigger = e.target.closest('.open-right-chat-trigger');
          if (!trigger) return;
          e.preventDefault();
          document.body.classList.remove('sidebar-mobile-open');
          showDrawer();
        });

        listBody?.addEventListener('click', e => {
          const btn = e.target.closest('.fc-open-item');
          if (!btn) return;
          openThread(btn.dataset.type, btn.dataset.id, btn.dataset.name);
        });

        sendForm?.addEventListener('submit', async e => {
          e.preventDefault();
          if (!currentTarget) return;
          const text = (msgInput.value || '').trim();
          if (!text) return;
          const sendUrl = currentTarget.type === 'group'
            ? `/chat/groups/${currentTarget.id}/send`
            : `/chat/${currentTarget.id}/send`;
          msgInput.value = '';
          await fetch(sendUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify({ message: text })
          });
          loadThread();
        });

        // Always keep right-side chat drawer fixed & open on desktop for Admin, Employee & Freelancer
        if (window.innerWidth >= 992) {
          let savedTarget = null;
          try { savedTarget = JSON.parse(localStorage.getItem(targetKey) || 'null'); } catch (e) {}
          showDrawer(savedTarget);
        }

        // Live-refresh Recent Chats list every 4s so incoming messages bump to top with unseen count
        setInterval(() => {
          if (!box.classList.contains('d-none') && !currentTarget && !listView.classList.contains('d-none') && !showAllUsersMode) {
            loadContacts();
          }
        }, 4000);
      })();
    </script>
  @endif
</body>
</html>
