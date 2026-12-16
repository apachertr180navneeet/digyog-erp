@php $prj = $project ?? null; @endphp

<style>
  .section-card-head {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 16px 20px;
    border-bottom: 1px solid var(--dyg-border);
    background: var(--dyg-surface-alt);
  }
  .section-icon-chip {
    width: 36px;
    height: 36px;
    border-radius: 10px;
    background: var(--dyg-primary-soft);
    color: var(--dyg-primary);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 16px;
    flex-shrink: 0;
  }
  .sticky-side { position: sticky; top: 84px; }
  .prj-banner {
    padding: 20px;
    background: linear-gradient(135deg, #1E293B 0%, #1E3A8A 55%, #2563EB 100%);
    color: #FFFFFF;
  }
  .form-control, .form-select { min-height: 42px; }
</style>

<div class="row g-4">
  <!-- Left Form Sections -->
  <div class="col-lg-8 d-flex flex-column gap-4">
    <!-- Section 1: Project Identity -->
    <div class="card">
      <div class="section-card-head">
        <span class="section-icon-chip"><i class="bi bi-folder-plus"></i></span>
        <div>
          <div class="fw-bold fs-14" style="line-height:1.2;">Project Identity</div>
          <div class="fs-12 text-muted">Basic project information, client, and description.</div>
        </div>
      </div>
      <div class="card-body p-4">
        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label required" for="code">Project Code</label>
            <input type="text" id="code" name="code" class="form-control fw-600" value="{{ old('code', $prj->code ?? ($nextCode ?? 'PRJ-101')) }}" placeholder="PRJ-101" required>
          </div>
          <div class="col-md-8">
            <label class="form-label required" for="name">Project Name</label>
            <input type="text" id="name" name="name" class="form-control" value="{{ old('name', $prj->name ?? '') }}" placeholder="e.g. Digyog Internal ERP Portal" required>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="client_name">Client Name</label>
            <div class="input-group">
              <span class="input-group-text"><i class="bi bi-building text-muted"></i></span>
              <input type="text" id="client_name" name="client_name" class="form-control" value="{{ old('client_name', $prj->client_name ?? '') }}" placeholder="e.g. Client / Company Name">
            </div>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="manager_display">Project Manager</label>
            <input type="hidden" name="manager_id" value="{{ old('manager_id', $prj->manager_id ?? ($adminEmployeeId ?? '')) }}">
            <div class="input-group">
              <span class="input-group-text"><i class="bi bi-shield-check text-primary"></i></span>
              <input type="text" id="manager_display" class="form-control bg-light fw-600" value="{{ $adminLabel ?? 'Admin (Admin)' }}" readonly>
            </div>
          </div>
          <div class="col-12">
            <label class="form-label" for="description">Description &amp; Scope</label>
            <textarea id="description" name="description" class="form-control" rows="3" placeholder="Brief summary of deliverables, goals, and key modules...">{{ old('description', $prj->description ?? '') }}</textarea>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="drive_link">Google Drive Link</label>
            <div class="input-group">
              <span class="input-group-text"><i class="bi bi-folder-symlink text-primary"></i></span>
              <input type="url" id="drive_link" name="drive_link" class="form-control" value="{{ old('drive_link', $prj->drive_link ?? '') }}" placeholder="https://drive.google.com/...">
            </div>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="image">Project Image</label>
            <div class="d-flex align-items-center gap-2">
              @if(!empty($prj->image_path))
                <img src="{{ asset($prj->image_path) }}" alt="Project Image" class="rounded border flex-shrink-0" style="width:42px;height:42px;object-fit:cover;">
              @endif
              <input type="file" id="image" name="image" class="form-control" accept="image/jpeg,image/png,image/webp">
            </div>
          </div>
          @php
            $selectedTeam = collect(old('team_members', $assignedMemberIds ?? []))->map(fn ($id) => (int) $id)->toArray();
          @endphp
          <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-1">
              <label class="form-label mb-0">Assign Team Members <span class="text-muted fs-11">(Multiple Allowed)</span></label>
              <span class="fs-11 text-primary fw-600" id="teamSelectedCount">{{ count($selectedTeam) }} selected</span>
            </div>
            <div class="border rounded-3 p-2" style="max-height:190px;overflow-y:auto;background:var(--dyg-surface-alt);">
              <div class="row g-2">
                @forelse(($employees ?? collect()) as $emp)
                  @php $checked = in_array((int) $emp->id, $selectedTeam, true); @endphp
                  <div class="col-md-4 col-sm-6">
                    <label class="d-flex align-items-center gap-2 p-2 rounded-2 border bg-body cursor-pointer mb-0 h-100" style="cursor:pointer;">
                      <input type="checkbox" name="team_members[]" value="{{ $emp->id }}" class="form-check-input mt-0 team-member-cb" @checked($checked)>
                      <span class="avatar avatar-sm flex-shrink-0" style="background:{{ $emp->avatar_color ?? '#2563EB' }};width:26px;height:26px;font-size:10px;">
                        {{ strtoupper(substr($emp->first_name,0,1).substr($emp->last_name,0,1)) }}
                      </span>
                      <span class="text-truncate fs-12 fw-600">{{ $emp->first_name }} {{ $emp->last_name }}</span>
                    </label>
                  </div>
                @empty
                  <div class="col-12 text-muted fs-12 p-2">No active employees found.</div>
                @endforelse
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Section 2: Timeline, Status & Tech Stack -->
    <div class="card">
      <div class="section-card-head">
        <span class="section-icon-chip" style="background:var(--dyg-success-soft);color:var(--dyg-success);"><i class="bi bi-calendar-range"></i></span>
        <div>
          <div class="fw-bold fs-14" style="line-height:1.2;">Timeline &amp; Delivery Settings</div>
          <div class="fs-12 text-muted">Schedule, priority, workflow status, hours &amp; budget.</div>
        </div>
      </div>
      <div class="card-body p-4">
        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label" for="start_date">Start Date</label>
            <input type="date" id="start_date" name="start_date" class="form-control" value="{{ old('start_date', $prj->start_date ?? now()->toDateString()) }}">
          </div>
          <div class="col-md-4">
            <label class="form-label" for="end_date">End Date / Deadline</label>
            <input type="date" id="end_date" name="end_date" class="form-control" value="{{ old('end_date', $prj->end_date ?? '') }}">
          </div>
          <div class="col-md-4">
            <label class="form-label" for="priority">Priority</label>
            <select id="priority" name="priority" class="form-select">
              @foreach(['Low', 'Medium', 'High', 'Critical'] as $pr)
                <option value="{{ $pr }}" @selected(old('priority', $prj->priority ?? 'Medium') === $pr)>{{ $pr }}</option>
              @endforeach
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label" for="status">Status</label>
            <select id="status" name="status" class="form-select">
              @foreach(['Planning', 'Not Started', 'In Progress', 'On Hold', 'Completed', 'Cancelled'] as $st)
                <option value="{{ $st }}" @selected(old('status', $prj->status ?? 'Planning') === $st)>{{ $st }}</option>
              @endforeach
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label" for="progress_percent">Progress (%)</label>
            <input type="number" min="0" max="100" id="progress_percent" name="progress_percent" class="form-control tabular-nums" value="{{ old('progress_percent', $prj->progress_percent ?? 0) }}">
          </div>
          <div class="col-md-4">
            <label class="form-label" for="budget">Budget (INR ₹)</label>
            <div class="input-group">
              <span class="input-group-text fw-bold">₹</span>
              <input type="number" step="any" min="0" id="budget" name="budget" class="form-control tabular-nums fw-600" value="{{ old('budget', $prj->budget ?? 0) }}">
            </div>
          </div>
          <div class="col-md-4">
            <label class="form-label" for="estimated_hours">Estimated Days</label>
            <div class="input-group">
              <input type="number" step="any" min="0" id="estimated_hours" name="estimated_hours" class="form-control tabular-nums" value="{{ old('estimated_hours', $prj->estimated_hours ?? 0) }}">
              <span class="input-group-text fs-12 text-muted">days</span>
            </div>
          </div>
          <div class="col-md-4">
            <label class="form-label" for="actual_hours">Actual Days</label>
            <div class="input-group">
              <input type="number" step="any" min="0" id="actual_hours" name="actual_hours" class="form-control tabular-nums" value="{{ old('actual_hours', $prj->actual_hours ?? 0) }}">
              <span class="input-group-text fs-12 text-muted">days</span>
            </div>
          </div>
          <div class="col-md-4">
            <label class="form-label" for="tech_stack">Technology Stack</label>
            <input type="text" id="tech_stack" name="tech_stack" class="form-control" value="{{ old('tech_stack', $prj->tech_stack ?? '') }}" placeholder="Laravel, React, MySQL">
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Right Sticky Live Summary -->
  <div class="col-lg-4">
    <div class="sticky-side d-flex flex-column gap-4">
      <div class="card overflow-hidden">
        <div class="prj-banner">
          <span class="badge rounded-pill mb-2 px-3 py-1" id="prevStatus" style="background:rgba(255,255,255,0.18);font-weight:600;">{{ $prj->status ?? 'Planning' }}</span>
          <div class="fs-12 opacity-75" id="prevCode">{{ $prj->code ?? ($nextCode ?? 'PRJ-101') }}</div>
          <h5 class="fw-bold mb-1" id="prevName">{{ $prj->name ?? 'New Project' }}</h5>
          <div class="fs-12 opacity-75" id="prevClient">{{ $prj->client_name ?? '—' }}</div>
        </div>
        <div class="card-body d-flex flex-column gap-3">
          <div>
            <div class="d-flex justify-content-between fs-12 mb-1">
              <span class="text-muted fw-600">Completion</span>
              <strong class="tabular-nums" id="prevProgText">{{ $prj->progress_percent ?? 0 }}%</strong>
            </div>
            <div class="progress" style="height:7px;">
              <div class="progress-bar bg-primary" id="prevProgBar" style="width:{{ $prj->progress_percent ?? 0 }}%"></div>
            </div>
          </div>
          <div class="d-flex justify-content-between pt-2 border-top fs-13">
            <span class="text-muted">Budget</span>
            <strong class="text-success tabular-nums" id="prevBudget">₹{{ number_format($prj->budget ?? 0) }}</strong>
          </div>
          <div class="d-flex justify-content-between fs-13">
            <span class="text-muted">Priority</span>
            <strong id="prevPriority">{{ $prj->priority ?? 'Medium' }}</strong>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-body d-flex flex-column gap-2">
          <button type="submit" class="btn btn-primary w-100 py-2">
            <i class="bi bi-check2-circle me-1"></i>{{ $prj ? 'Update Project' : 'Create Project' }}
          </button>
          <a href="{{ route('projects.index') }}" class="btn btn-outline-secondary w-100">Cancel</a>
        </div>
      </div>
    </div>
  </div>
</div>

@push('scripts')
<script>
  (function () {
    const sync = () => {
      document.getElementById('prevCode').textContent = document.getElementById('code')?.value || 'PRJ-101';
      document.getElementById('prevName').textContent = document.getElementById('name')?.value || 'New Project';
      document.getElementById('prevClient').textContent = document.getElementById('client_name')?.value || 'Client';
      document.getElementById('prevStatus').textContent = document.getElementById('status')?.value || 'Planning';
      document.getElementById('prevPriority').textContent = document.getElementById('priority')?.value || 'Medium';
      const pct = Math.min(100, Math.max(0, Number(document.getElementById('progress_percent')?.value || 0)));
      document.getElementById('prevProgText').textContent = pct + '%';
      document.getElementById('prevProgBar').style.width = pct + '%';
      const b = Number(document.getElementById('budget')?.value || 0);
      document.getElementById('prevBudget').textContent = '₹' + b.toLocaleString('en-IN');
    };
    ['code','name','client_name','status','priority','progress_percent','budget'].forEach(id => {
      const el = document.getElementById(id);
      if (el) { el.addEventListener('input', sync); el.addEventListener('change', sync); }
    });
    document.querySelectorAll('.team-member-cb').forEach(cb => {
      cb.addEventListener('change', () => {
        const cnt = document.querySelectorAll('.team-member-cb:checked').length;
        const lbl = document.getElementById('teamSelectedCount');
        if (lbl) lbl.textContent = cnt + ' selected';
      });
    });
  })();
</script>
@endpush
