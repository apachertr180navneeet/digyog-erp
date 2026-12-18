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
      <a href="{{ route('dashboard') }}" class="sidebar-brand text-decoration-none justify-content-center px-3">
        <div class="d-flex align-items-center justify-content-center bg-white rounded-3 px-3 py-1 shadow-sm" style="height:46px;width:100%;">
          <img src="{{ asset('assets/images/logo.webp') }}" alt="Digiyog Technosoft" style="height:38px;width:auto;max-width:100%;object-fit:contain;">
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
            <a href="{{ route('chat.index') }}" class="sidebar-link {{ request()->routeIs('chat.*') ? 'active' : '' }}">
              <i class="bi bi-chat-dots-fill nav-icon"></i>
              <span class="d-flex align-items-center justify-content-between w-100">
                <span>Messages / Chat</span>
                @php $sidebarChatUnread = \Illuminate\Support\Facades\DB::table('chat_messages')->where('receiver_id', auth()->id())->where('is_read', false)->count(); @endphp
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
          <li class="sidebar-item"><a href="{{ route('tasks.index') }}" class="sidebar-link {{ request()->routeIs('tasks.*') || request()->routeIs('time-tracking.*') ? 'active' : '' }}"><i class="bi bi-check2-square nav-icon"></i><span>Tasks</span></a></li>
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
          <a href="{{ route('chat.index') }}" class="topbar-icon-btn" title="Messages / Chat">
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
      window.playNotifChime = function (type) {
        try {
          const Ctx = window.AudioContext || window.webkitAudioContext;
          if (!Ctx) return;
          if (!audioCtx) audioCtx = new Ctx();
          if (audioCtx.state === 'suspended') audioCtx.resume();

          const notes = type === 'status' ? [659.25, 880] : [783.99, 1046.5, 1318.5];
          const now = audioCtx.currentTime;
          notes.forEach((freq, idx) => {
            const osc = audioCtx.createOscillator();
            const gain = audioCtx.createGain();
            osc.type = 'sine';
            osc.frequency.setValueAtTime(freq, now + idx * 0.09);
            gain.gain.setValueAtTime(0.001, now + idx * 0.09);
            gain.gain.exponentialRampToValueAtTime(0.14, now + idx * 0.09 + 0.02);
            gain.gain.exponentialRampToValueAtTime(0.001, now + idx * 0.09 + 0.24);
            osc.connect(gain);
            gain.connect(audioCtx.destination);
            osc.start(now + idx * 0.09);
            osc.stop(now + idx * 0.09 + 0.25);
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
          tag: 'dyg-notif-' + newest.id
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

      setTimeout(checkNotifications, 1500);
      setInterval(checkNotifications, 4000);

      // Update live Chat unread badges
      const chatUnreadUrl = @json(route('chat.unread'));
      const sbChatBadge = document.getElementById('sidebarChatBadge');
      const tbChatBadge = document.getElementById('topbarChatBadge');
      async function refreshChatBadges() {
        try {
          const r = await fetch(chatUnreadUrl, { headers: { 'Accept': 'application/json' } });
          if (!r.ok) return;
          const d = await r.json();
          const cnt = d.total_unread || 0;
          [sbChatBadge, tbChatBadge].forEach(el => {
            if (!el) return;
            el.textContent = cnt;
            el.classList.toggle('d-none', cnt <= 0);
          });
        } catch (e) {}
      }
      setInterval(refreshChatBadges, 8000);
    })();
  </script>
</body>
</html>
