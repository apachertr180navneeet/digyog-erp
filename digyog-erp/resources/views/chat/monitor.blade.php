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
          <div class="card-header bg-transparent py-3">
            <h6 class="fw-bold mb-0">{{ $activeTitle }}</h6>
            <div class="fs-12 text-muted">{{ $activeSub }}</div>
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
