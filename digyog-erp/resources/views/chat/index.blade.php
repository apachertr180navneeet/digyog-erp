@extends('layouts.app')
@section('title', 'Messages / Chat')
@section('subtitle', 'Real-time 1-on-1 & Group messaging for Admin, Employees, and Freelancers.')

@section('actions')
  <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#createGroupModal">
    <i class="bi bi-people-fill me-1"></i>New Group
  </button>
@endsection

@section('content')
  @php
    $hasSelectedTarget = (request()->filled('user_id') && $activePeer) || (request()->filled('group_id') && $activeGroup);
  @endphp

  <style>
    .chat-shell {
      display: grid;
      grid-template-columns: 330px 1fr;
      height: calc(100vh - 190px);
      min-height: 520px;
      border-radius: 16px;
      overflow: hidden;
      border: 1px solid var(--dyg-border, #E2E8F0);
      background: var(--dyg-surface, #FFFFFF);
    }
    .chat-sidebar {
      border-right: 1px solid var(--dyg-border, #E2E8F0);
      display: flex;
      flex-direction: column;
      min-height: 0;
      background: var(--dyg-surface, #FFFFFF);
    }
    .chat-contacts-scroll { flex: 1 1 auto; overflow-y: auto; }
    .chat-contact-item {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 12px 14px;
      border-bottom: 1px solid rgba(15, 23, 42, 0.05);
      text-decoration: none;
      color: inherit;
      transition: background 0.14s ease;
    }
    .chat-contact-item:hover { background: rgba(37, 99, 235, 0.05); }
    .chat-contact-item.active {
      background: rgba(37, 99, 235, 0.10);
      border-left: 3px solid #2563EB;
    }
    .chat-main {
      display: flex;
      flex-direction: column;
      min-height: 0;
      background: rgba(241, 245, 249, 0.55);
    }
    [data-bs-theme="dark"] .chat-main { background: rgba(15, 23, 42, 0.35); }
    .chat-header {
      padding: 12px 18px;
      background: var(--dyg-surface, #FFFFFF);
      border-bottom: 1px solid var(--dyg-border, #E2E8F0);
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
    }
    .chat-messages-scroll {
      flex: 1 1 auto;
      overflow-y: auto;
      padding: 18px;
      display: flex;
      flex-direction: column;
      gap: 10px;
    }
    .chat-date-divider { text-align: center; margin: 6px 0; }
    .chat-date-divider span {
      font-size: 11px;
      font-weight: 600;
      padding: 3px 10px;
      border-radius: 999px;
      background: rgba(100, 116, 139, 0.14);
      color: var(--dyg-text-muted, #64748B);
    }
    .chat-bubble-wrap {
      display: flex;
      flex-direction: column;
      max-width: 72%;
    }
    .chat-bubble-wrap.mine { align-self: flex-end; align-items: flex-end; }
    .chat-bubble-wrap.theirs { align-self: flex-start; align-items: flex-start; }
    .chat-sender-label {
      font-size: 11px;
      font-weight: 700;
      color: #2563EB;
      margin-bottom: 2px;
      padding: 0 4px;
    }
    .chat-bubble {
      padding: 10px 14px;
      border-radius: 14px;
      font-size: 13.5px;
      line-height: 1.45;
      word-break: break-word;
      box-shadow: 0 1px 2px rgba(15, 23, 42, 0.06);
    }
    .chat-bubble-wrap.mine .chat-bubble {
      background: #2563EB;
      color: #FFFFFF;
      border-bottom-right-radius: 4px;
    }
    .chat-bubble-wrap.mine .chat-bubble a { color: #DBEAFE; }
    .chat-bubble-wrap.theirs .chat-bubble {
      background: var(--dyg-surface, #FFFFFF);
      color: var(--dyg-text, #0F172A);
      border: 1px solid var(--dyg-border, #E2E8F0);
      border-bottom-left-radius: 4px;
    }
    .chat-meta {
      font-size: 10.5px;
      color: var(--dyg-text-muted, #64748B);
      margin-top: 3px;
      padding: 0 4px;
    }
    .chat-composer {
      padding: 12px 16px;
      background: var(--dyg-surface, #FFFFFF);
      border-top: 1px solid var(--dyg-border, #E2E8F0);
    }
    @media (max-width: 767.98px) {
      .chat-shell {
        grid-template-columns: 1fr;
        height: calc(100vh - 210px);
        min-height: 460px;
      }
      .chat-shell.has-peer .chat-sidebar { display: none; }
      .chat-shell:not(.has-peer) .chat-main { display: none; }
      .chat-bubble-wrap { max-width: 86%; }
    }
  </style>

  <div class="chat-shell shadow-sm {{ $hasSelectedTarget ? 'has-peer' : '' }}" id="chatShell">
    <!-- Left Contacts & Groups Sidebar -->
    <div class="chat-sidebar">
      <div class="p-3 border-bottom">
        <div class="input-group input-group-sm mb-2">
          <span class="input-group-text bg-transparent"><i class="bi bi-search text-muted"></i></span>
          <input type="search" id="chatContactSearch" class="form-control" placeholder="Search name, group, code...">
        </div>
        <div class="d-flex flex-wrap gap-1" id="chatRoleFilters">
          <button type="button" class="btn btn-sm btn-primary py-0 px-2 fs-11 active" data-role="all">All</button>
          <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 fs-11" data-role="group">Groups ({{ $groups->count() }})</button>
          <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 fs-11" data-role="employee">Employees</button>
          <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 fs-11" data-role="freelancer">Freelancers</button>
          <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 fs-11" data-role="admin">Admin</button>
        </div>
      </div>

      <div class="chat-contacts-scroll" id="chatContactsList">
        @foreach($groups as $g)
          <a href="{{ route('chat.index', ['group_id' => $g->id]) }}"
             class="chat-contact-item {{ ($activeGroup && $activeGroup->id == $g->id) ? 'active' : '' }}"
             data-search="{{ strtolower($g->name . ' group ' . $g->member_names) }}"
             data-role="group">
            <span class="avatar avatar-sm flex-shrink-0" style="background:{{ $g->avatar_color ?? '#4F46E5' }};width:38px;height:38px;font-size:14px;">
              <i class="bi bi-people-fill"></i>
            </span>
            <div class="flex-grow-1 overflow-hidden">
              <div class="d-flex justify-content-between align-items-center gap-1">
                <span class="fw-600 fs-13 text-truncate">{{ $g->name }}</span>
                <span class="badge rounded-pill bg-danger chat-unread-pill {{ $g->unread_count > 0 ? '' : 'd-none' }}" style="font-size:10px;">{{ $g->unread_count }}</span>
              </div>
              <div class="d-flex align-items-center gap-1 mt-1">
                <span class="badge-soft badge-soft-warning" style="font-size:9.5px;padding:1px 6px;">Group</span>
                <span class="fs-10 text-muted">{{ $g->members_count }} members</span>
              </div>
              @if($g->last_message)
                <div class="fs-11 text-muted text-truncate mt-1">{{ $g->last_message }}</div>
              @endif
            </div>
          </a>
        @endforeach

        @forelse($contacts as $c)
          @php
            $roleBadgeTone = match($c->role_slug) {
              'admin' => 'danger',
              'freelancer' => 'info',
              default => 'primary',
            };
          @endphp
          <a href="{{ route('chat.index', ['user_id' => $c->id]) }}"
             class="chat-contact-item {{ ($activePeer && $activePeer->id == $c->id) ? 'active' : '' }}"
             data-contact-id="{{ $c->id }}"
             data-search="{{ strtolower($c->name . ' ' . ($c->member_code ?? '') . ' ' . ($c->role_name ?? '')) }}"
             data-role="{{ $c->role_slug === 'freelancer' ? 'freelancer' : ($c->role_slug === 'admin' ? 'admin' : 'employee') }}">
            <span class="avatar avatar-sm flex-shrink-0" style="background:{{ $c->avatar_color ?? '#2563EB' }};width:38px;height:38px;font-size:12px;">
              {{ strtoupper(substr($c->name, 0, 2)) }}
            </span>
            <div class="flex-grow-1 overflow-hidden">
              <div class="d-flex justify-content-between align-items-center gap-1">
                <span class="fw-600 fs-13 text-truncate">{{ $c->name }}</span>
                <span class="badge rounded-pill bg-danger chat-unread-pill {{ $c->unread_count > 0 ? '' : 'd-none' }}"
                      data-peer-unread="{{ $c->id }}" style="font-size:10px;">{{ $c->unread_count }}</span>
              </div>
              <div class="d-flex align-items-center gap-1 mt-1">
                <span class="badge-soft badge-soft-{{ $roleBadgeTone }}" style="font-size:9.5px;padding:1px 6px;">{{ $c->role_name ?? 'User' }}</span>
                @if($c->member_code)
                  <span class="fs-10 text-muted">{{ $c->member_code }}</span>
                @endif
              </div>
              @if($c->last_message)
                <div class="fs-11 text-muted text-truncate mt-1">{{ $c->last_message }}</div>
              @endif
            </div>
          </a>
        @empty
          <div class="text-center text-muted p-4 fs-13">No users available to chat.</div>
        @endforelse
      </div>
    </div>

    <!-- Right Active Conversation (Group or 1-on-1) -->
    <div class="chat-main">
      @if($activeGroup || $activePeer)
        <div class="chat-header">
          <div class="d-flex align-items-center gap-2 overflow-hidden">
            <a href="{{ route('chat.index') }}" class="btn btn-sm btn-outline-secondary d-md-none flex-shrink-0" title="Back to Contacts">
              <i class="bi bi-arrow-left"></i>
            </a>
            @if($activeGroup)
              <span class="avatar avatar-sm flex-shrink-0" style="background:{{ $activeGroup->avatar_color ?? '#4F46E5' }};width:38px;height:38px;font-size:15px;">
                <i class="bi bi-people-fill"></i>
              </span>
              <div class="overflow-hidden">
                <div class="fw-bold fs-14 text-truncate" style="line-height:1.2;">
                  {{ $activeGroup->name }}
                  <span class="badge-soft badge-soft-warning ms-1" style="font-size:10px;padding:1px 6px;">{{ $activeGroup->members_count }} Members</span>
                </div>
                <div class="fs-11 text-muted text-truncate">{{ $activeGroup->member_names }}</div>
              </div>
            @else
              <span class="avatar avatar-sm flex-shrink-0" style="background:{{ $activePeer->avatar_color ?? '#2563EB' }};width:38px;height:38px;font-size:12px;">
                {{ strtoupper(substr($activePeer->name, 0, 2)) }}
              </span>
              <div class="overflow-hidden">
                <div class="fw-bold fs-14 text-truncate" style="line-height:1.2;">
                  {{ $activePeer->name }}
                  @if($activePeer->member_code)
                    <span class="code-pill ms-1" style="font-size:10px;padding:1px 6px;">{{ $activePeer->member_code }}</span>
                  @endif
                </div>
                <div class="fs-11 text-muted text-truncate">{{ $activePeer->role_name ?? 'User' }} • {{ $activePeer->email }}</div>
              </div>
            @endif
          </div>
          <span class="badge-soft badge-soft-success fs-11 flex-shrink-0"><i class="bi bi-circle-fill me-1" style="font-size:7px;"></i>Live</span>
        </div>

        <div class="chat-messages-scroll" id="chatMessagesBox">
          @php $lastDate = null; @endphp
          @forelse($messages as $m)
            @if($m['date_label'] !== $lastDate)
              <div class="chat-date-divider"><span>{{ $m['date_label'] }}</span></div>
              @php $lastDate = $m['date_label']; @endphp
            @endif
            <div class="chat-bubble-wrap {{ $m['is_mine'] ? 'mine' : 'theirs' }}" data-msg-id="{{ $m['id'] }}">
              @if(!$m['is_mine'] && !empty($m['sender_name']))
                <div class="chat-sender-label">{{ $m['sender_name'] }}</div>
              @endif
              <div class="chat-bubble">
                <div>{!! nl2br(preg_replace('~(https?://[^\s<]+)~i', '<a href="$1" target="_blank" rel="noopener noreferrer">$1</a>', e($m['message']))) !!}</div>
                @if(!empty($m['attachment_url']))
                  <div class="mt-2 pt-1 border-top border-opacity-25">
                    <a href="{{ $m['attachment_url'] }}" target="_blank" rel="noopener noreferrer" class="fs-12 fw-600 text-decoration-none">
                      <i class="bi bi-paperclip me-1"></i>Open Attachment Link
                    </a>
                  </div>
                @endif
              </div>
              <div class="chat-meta tabular-nums">
                {{ $m['time_12h'] }}
                @if($m['is_mine'] && !$activeGroup)
                  <i class="bi bi-check2-all ms-1 {{ $m['is_read'] ? 'text-primary' : 'text-muted' }}"></i>
                @endif
              </div>
            </div>
          @empty
            <div class="text-center text-muted my-auto py-5" id="chatEmptyState">
              <i class="bi bi-chat-dots fs-1 d-block mb-2 opacity-50"></i>
              <div class="fw-600">Start a conversation in {{ $activeGroup ? $activeGroup->name : $activePeer->name }}</div>
              <div class="fs-12">Messages are delivered live with instant notifications.</div>
            </div>
          @endforelse
        </div>

        <div class="chat-composer">
          <form id="chatSendForm" class="d-flex flex-column gap-2">
            @csrf
            <div class="input-group input-group-sm d-none" id="chatAttachmentWrap">
              <span class="input-group-text"><i class="bi bi-link-45deg"></i></span>
              <input type="url" name="attachment_url" id="chatAttachmentInput" class="form-control" placeholder="Optional Drive / Reference link (https://...)">
            </div>
            <div class="d-flex align-items-end gap-2">
              <button type="button" class="btn btn-outline-secondary btn-sm flex-shrink-0" id="toggleAttachBtn" title="Attach Drive / Link" style="height:40px;">
                <i class="bi bi-paperclip"></i>
              </button>
              <textarea name="message" id="chatMessageInput" class="form-control" rows="1" placeholder="Type a message... (Enter to send)" required style="resize:none;min-height:40px;max-height:110px;"></textarea>
              <button type="submit" class="btn btn-primary flex-shrink-0" id="chatSendBtn" style="height:40px;">
                <i class="bi bi-send-fill"></i>
              </button>
            </div>
          </form>
        </div>
      @else
        <div class="text-center text-muted m-auto p-5">
          <i class="bi bi-chat-square-text fs-1 d-block mb-2 opacity-50"></i>
          <h6 class="fw-bold mb-1">Select a contact or create a group</h6>
          <p class="fs-13 mb-0">Choose an Employee, Freelancer, Admin, or Group from the left list.</p>
        </div>
      @endif
    </div>
  </div>

  <!-- Create Chat Group Modal -->
  <div class="modal fade" id="createGroupModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <form method="POST" action="{{ route('chat.groups.store') }}">
          @csrf
          <div class="modal-header">
            <h6 class="modal-title fw-bold"><i class="bi bi-people-fill text-primary me-1"></i>Create New Chat Group</h6>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body d-flex flex-column gap-3">
            <div>
              <label class="form-label required">Group Name</label>
              <input type="text" name="name" class="form-control" placeholder="e.g. Reel Editing Team, Project Alpha" required>
            </div>
            <div>
              <label class="form-label required">Select Members (Employees &amp; Freelancers)</label>
              <div class="border rounded p-2" style="max-height:240px;overflow-y:auto;">
                @foreach($contacts as $c)
                  <label class="d-flex align-items-center gap-2 py-1 px-2 rounded" style="cursor:pointer;">
                    <input type="checkbox" name="member_ids[]" value="{{ $c->id }}" class="form-check-input mt-0">
                    <span class="fw-600 fs-13">{{ $c->name }}</span>
                    <span class="badge-soft badge-soft-secondary ms-auto fs-10">{{ $c->role_name ?? 'User' }}</span>
                  </label>
                @endforeach
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-sm btn-primary">Create Group</button>
          </div>
        </form>
      </div>
    </div>
  </div>
@endsection

@push('scripts')
<script>
  (function () {
    const searchInput = document.getElementById('chatContactSearch');
    const roleBtns = document.querySelectorAll('#chatRoleFilters button');
    const contacts = Array.from(document.querySelectorAll('#chatContactsList .chat-contact-item'));
    let activeRole = 'all';

    function filterContacts() {
      const q = (searchInput?.value || '').trim().toLowerCase();
      contacts.forEach(item => {
        const matchQ = !q || (item.dataset.search || '').includes(q);
        const matchR = activeRole === 'all' || item.dataset.role === activeRole;
        item.style.display = (matchQ && matchR) ? 'flex' : 'none';
      });
    }

    searchInput?.addEventListener('input', filterContacts);
    roleBtns.forEach(btn => {
      btn.addEventListener('click', () => {
        roleBtns.forEach(b => { b.classList.remove('btn-primary', 'active'); b.classList.add('btn-outline-secondary'); });
        btn.classList.remove('btn-outline-secondary');
        btn.classList.add('btn-primary', 'active');
        activeRole = btn.dataset.role;
        filterContacts();
      });
    });

    const msgBox = document.getElementById('chatMessagesBox');
    const scrollBottom = () => { if (msgBox) msgBox.scrollTop = msgBox.scrollHeight; };
    scrollBottom();

    const attachBtn = document.getElementById('toggleAttachBtn');
    const attachWrap = document.getElementById('chatAttachmentWrap');
    attachBtn?.addEventListener('click', () => attachWrap?.classList.toggle('d-none'));

    const msgInput = document.getElementById('chatMessageInput');
    msgInput?.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        document.getElementById('chatSendForm')?.dispatchEvent(new Event('submit', { cancelable: true }));
      }
    });

    @if($activeGroup || $activePeer)
      const isGroup = {{ $activeGroup ? 'true' : 'false' }};
      const sendUrl = @json($activeGroup ? route('chat.groups.send', $activeGroup->id) : route('chat.send', $activePeer->id));
      const fetchUrl = @json($activeGroup ? route('chat.groups.messages', $activeGroup->id) : route('chat.messages', $activePeer->id));
      const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

      function escapeHtml(s) {
        return String(s).replace(/[&<>"']/g, c => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[c]));
      }
      function linkify(s) {
        return escapeHtml(s).replace(/(https?:\/\/[^\s<]+)/gi, '<a href="$1" target="_blank" rel="noopener noreferrer">$1</a>').replace(/\n/g, '<br>');
      }

      function renderMessages(list) {
        if (!msgBox) return;
        const wasAtBottom = (msgBox.scrollHeight - msgBox.scrollTop - msgBox.clientHeight) < 80;
        const prevCount = msgBox.querySelectorAll('.chat-bubble-wrap').length;

        if (!list.length) return;
        document.getElementById('chatEmptyState')?.remove();

        let html = '';
        let lastDate = null;
        list.forEach(m => {
          if (m.date_label !== lastDate) {
            html += `<div class="chat-date-divider"><span>${escapeHtml(m.date_label)}</span></div>`;
            lastDate = m.date_label;
          }
          const cls = m.is_mine ? 'mine' : 'theirs';
          const sender = (!m.is_mine && m.sender_name) ? `<div class="chat-sender-label">${escapeHtml(m.sender_name)}</div>` : '';
          const att = m.attachment_url
            ? `<div class="mt-2 pt-1 border-top border-opacity-25"><a href="${escapeHtml(m.attachment_url)}" target="_blank" rel="noopener noreferrer" class="fs-12 fw-600 text-decoration-none"><i class="bi bi-paperclip me-1"></i>Open Attachment Link</a></div>`
            : '';
          const ticks = (m.is_mine && !isGroup)
            ? `<i class="bi bi-check2-all ms-1 ${m.is_read ? 'text-primary' : 'text-muted'}"></i>`
            : '';
          html += `
            <div class="chat-bubble-wrap ${cls}" data-msg-id="${m.id}">
              ${sender}
              <div class="chat-bubble"><div>${linkify(m.message)}</div>${att}</div>
              <div class="chat-meta tabular-nums">${escapeHtml(m.time_12h)} ${ticks}</div>
            </div>`;
        });
        msgBox.innerHTML = html;
        if (wasAtBottom || list.length > prevCount) {
          scrollBottom();
        }
      }

      document.getElementById('chatSendForm')?.addEventListener('submit', async function (e) {
        e.preventDefault();
        const text = (msgInput?.value || '').trim();
        const att = (document.getElementById('chatAttachmentInput')?.value || '').trim();
        if (!text) return;

        const btn = document.getElementById('chatSendBtn');
        if (btn) btn.disabled = true;

        try {
          const res = await fetch(sendUrl, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json',
              'X-CSRF-TOKEN': csrf
            },
            body: JSON.stringify({ message: text, attachment_url: att || null })
          });
          if (res.ok) {
            msgInput.value = '';
            if (document.getElementById('chatAttachmentInput')) document.getElementById('chatAttachmentInput').value = '';
            attachWrap?.classList.add('d-none');
            const r = await fetch(fetchUrl, { headers: { 'Accept': 'application/json' } });
            if (r.ok) {
              const d = await r.json();
              renderMessages(d.messages || []);
            }
          }
        } finally {
          if (btn) btn.disabled = false;
          msgInput?.focus();
        }
      });

      setInterval(async () => {
        try {
          const prevLastId = msgBox?.querySelector('.chat-bubble-wrap:last-child')?.dataset.msgId || '0';
          const res = await fetch(fetchUrl, { headers: { 'Accept': 'application/json' } });
          if (!res.ok) return;
          const data = await res.json();
          const list = data.messages || [];
          if (list.length) {
            const newest = list[list.length - 1];
            if (String(newest.id) !== String(prevLastId)) {
              renderMessages(list);
              if (!newest.is_mine && typeof window.playNotifChime === 'function') {
                window.playNotifChime('notify');
              }
            }
          }
        } catch (e) {}
      }, 3000);
    @endif
  })();
</script>
@endpush
