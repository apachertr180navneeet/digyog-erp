@extends('layouts.app')
@section('title', 'Admin Chat Monitor')
@section('subtitle', 'View all direct conversations and group chats across Employees, Freelancers, and Admin.')

@section('content')
  <div class="row g-3">
    <!-- Left Conversations List -->
    <div class="col-lg-4">
      <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent py-3">
          <input type="search" id="monitorSearch" class="form-control form-control-sm" placeholder="Search conversation or group...">
        </div>
        <div class="list-group list-group-flush" style="max-height:65vh;overflow-y:auto;" id="monitorList">
          @if($allGroups->isNotEmpty())
            <div class="px-3 py-2 bg-light fs-11 fw-bold text-uppercase text-muted">All Groups ({{ $allGroups->count() }})</div>
            @foreach($allGroups as $g)
              <a href="{{ route('chat.monitor', ['group_id' => $g->id]) }}"
                 class="list-group-item list-group-item-action {{ (int) request('group_id') === (int) $g->id ? 'active' : '' }}"
                 data-search="{{ strtolower($g->name . ' ' . $g->member_names) }}">
                <div class="d-flex justify-content-between align-items-center">
                  <strong class="fs-13">{{ $g->name }}</strong>
                  <span class="badge rounded-pill bg-secondary fs-10">{{ $g->count }}</span>
                </div>
                <div class="fs-11 opacity-75 text-truncate">{{ $g->last_message }}</div>
              </a>
            @endforeach
          @endif

          <div class="px-3 py-2 bg-light fs-11 fw-bold text-uppercase text-muted">Direct Chats ({{ $directPairs->count() }})</div>
          @forelse($directPairs as $p)
            <a href="{{ route('chat.monitor', ['pair' => $p->pair_key]) }}"
               class="list-group-item list-group-item-action {{ request('pair') === $p->pair_key ? 'active' : '' }}"
               data-search="{{ strtolower($p->label . ' ' . $p->sub) }}">
              <div class="d-flex justify-content-between align-items-center">
                <strong class="fs-13">{{ $p->label }}</strong>
                <span class="badge rounded-pill bg-primary fs-10">{{ $p->count }}</span>
              </div>
              <div class="fs-11 opacity-75">{{ $p->sub }} • {{ $p->last_at }}</div>
              <div class="fs-11 opacity-75 text-truncate">{{ $p->last_message }}</div>
            </a>
          @empty
            <div class="p-4 text-center text-muted fs-13">No direct conversations yet.</div>
          @endforelse
        </div>
      </div>
    </div>

    <!-- Right Message Transcript -->
    <div class="col-lg-8">
      <div class="card border-0 shadow-sm h-100">
        @if($activeTitle)
          <div class="card-header bg-transparent py-3 d-flex justify-content-between align-items-center gap-2 flex-wrap">
            <div>
              <h6 class="fw-bold mb-0">{{ $activeTitle }}</h6>
              <div class="fs-12 text-muted">{{ $activeSub }}</div>
            </div>
            @if($activeGroup)
              <div class="d-flex align-items-center gap-2">
                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editGroupModal">
                  <i class="bi bi-pencil-square me-1"></i>Edit / Members
                </button>
                <form method="POST" action="{{ route('chat.groups.destroy', $activeGroup->id) }}" onsubmit="return confirm('Delete this group and all its messages permanently?');">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="btn btn-sm btn-outline-danger">
                    <i class="bi bi-trash me-1"></i>Delete Group
                  </button>
                </form>
              </div>
            @endif
          </div>
          <div class="card-body d-flex flex-column gap-2" style="max-height:62vh;overflow-y:auto;background:rgba(241,245,249,0.5);">
            @forelse($messages as $m)
              <div class="d-flex flex-column {{ $m->is_right ? 'align-items-end' : 'align-items-start' }}">
                <span class="fs-11 fw-bold text-primary mb-1">{{ $m->sender_name }}</span>
                <div class="px-3 py-2 rounded-3 fs-13 {{ $m->is_right ? 'bg-primary text-white' : 'bg-white border' }}" style="max-width:80%;word-break:break-word;">
                  {!! nl2br(preg_replace('~(https?://[^\s<]+)~i', '<a href="$1" target="_blank" rel="noopener noreferrer">$1</a>', e($m->message))) !!}
                  @if(!empty($m->attachment_url))
                    <div class="mt-1 pt-1 border-top border-opacity-25">
                      <a href="{{ $m->attachment_url }}" target="_blank" class="fs-11 fw-600">Attachment Link</a>
                    </div>
                  @endif
                </div>
                <span class="fs-10 text-muted mt-1">{{ $m->time }}</span>
              </div>
            @empty
              <div class="text-center text-muted py-5">No messages in this conversation.</div>
            @endforelse
          </div>
        @else
          <div class="card-body text-center text-muted py-5 my-auto">
            <i class="bi bi-eye fs-1 d-block mb-2 opacity-50"></i>
            <h6 class="fw-bold mb-1">Select a conversation or group</h6>
            <p class="fs-13 mb-0">Admin can inspect any direct chat or group chat from the left panel.</p>
          </div>
        @endif
      </div>
    </div>
  </div>

  @if($activeGroup)
    <div class="modal fade" id="editGroupModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('chat.groups.update', $activeGroup->id) }}" class="modal-content">
          @csrf
          @method('PUT')
          <div class="modal-header">
            <h6 class="modal-title fw-bold"><i class="bi bi-people-fill me-1 text-primary"></i>Edit Group & Members</h6>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body d-flex flex-column gap-3">
            <div>
              <label class="form-label required fs-12">Group Name</label>
              <input type="text" name="name" class="form-control form-control-sm" value="{{ $activeGroup->name }}" required>
            </div>
            <div>
              <label class="form-label required fs-12">Members (Check to Add, Uncheck to Remove)</label>
              <div class="border rounded p-2" style="max-height:260px;overflow-y:auto;">
                @foreach($allUsers as $u)
                  <label class="d-flex align-items-center gap-2 py-1 px-2 rounded" style="cursor:pointer;">
                    <input type="checkbox" name="member_ids[]" value="{{ $u->id }}" class="form-check-input mt-0"
                           {{ in_array((int) $u->id, $activeGroupMemberIds, true) ? 'checked' : '' }}>
                    <span class="fw-600 fs-13">{{ $u->name }}</span>
                    <span class="badge-soft badge-soft-secondary ms-auto fs-10">{{ $u->role_name ?? 'User' }}</span>
                  </label>
                @endforeach
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-sm btn-primary">Save Changes</button>
          </div>
        </form>
      </div>
    </div>
  @endif
@endsection

@push('scripts')
<script>
  document.getElementById('monitorSearch')?.addEventListener('input', function () {
    const q = this.value.trim().toLowerCase();
    document.querySelectorAll('#monitorList a.list-group-item').forEach(el => {
      el.style.display = (!q || (el.dataset.search || '').includes(q)) ? '' : 'none';
    });
  });
</script>
@endpush
