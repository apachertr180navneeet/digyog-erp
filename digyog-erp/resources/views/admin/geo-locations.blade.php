@extends('layouts.app')
@section('title', 'Geo-Location Login Control')
@section('subtitle', 'Assign allowed GPS coordinates & radius so employees/freelancers can only sign in from their assigned location.')

@section('actions')
  <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#bulkGeoModal">
    <i class="bi bi-geo-alt-fill me-1"></i>Bulk Assign Location
  </button>
@endsection

@section('content')
  <!-- KPI Strip -->
  <div class="row g-3 mb-4">
    <div class="col-md-4">
      <div class="kpi-card">
        <div class="kpi-top"><div><div class="kpi-label">Total Accounts</div><div class="kpi-value">{{ $stats['total'] }}</div></div><div class="kpi-icon primary"><i class="bi bi-people"></i></div></div>
        <div class="kpi-meta">Employees, Freelancers &amp; Staff</div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="kpi-card">
        <div class="kpi-top"><div><div class="kpi-label">Geo-Restricted</div><div class="kpi-value text-success">{{ $stats['restricted'] }}</div></div><div class="kpi-icon success"><i class="bi bi-geo-alt-fill"></i></div></div>
        <div class="kpi-meta">Must sign in within assigned radius</div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="kpi-card">
        <div class="kpi-top"><div><div class="kpi-label">Unrestricted</div><div class="kpi-value text-muted">{{ $stats['unrestricted'] }}</div></div><div class="kpi-icon info"><i class="bi bi-globe"></i></div></div>
        <div class="kpi-meta">Can sign in from anywhere</div>
      </div>
    </div>
  </div>

  <!-- Filter Toolbar -->
  <div class="card border-0 shadow-sm mb-3">
    <div class="card-body py-3">
      <form method="GET" action="{{ route('geo-locations.index') }}" class="d-flex flex-wrap gap-2 align-items-center">
        <div class="input-group input-group-sm" style="max-width:280px;">
          <span class="input-group-text bg-transparent"><i class="bi bi-search text-muted"></i></span>
          <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Search name, email, code, location...">
        </div>
        <select name="geo" class="form-select form-select-sm" style="width:auto;min-width:150px;padding-right:2rem;">
          <option value="">All Users</option>
          <option value="restricted" @selected(request('geo') === 'restricted')>Geo-Restricted Only</option>
          <option value="unrestricted" @selected(request('geo') === 'unrestricted')>Unrestricted Only</option>
        </select>
        <button type="submit" class="btn btn-sm btn-primary">Filter</button>
        @if(request('q') || request('geo'))
          <a href="{{ route('geo-locations.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
        @endif
      </form>
    </div>
  </div>

  <!-- Users Table -->
  <div class="card border-0 shadow-sm">
    <div class="table-responsive">
      <table class="table table-erp mb-0">
        <thead>
          <tr>
            <th style="width:38px;"><input type="checkbox" class="form-check-input" id="geoSelectAll"></th>
            <th>User &amp; Role</th>
            <th>Geo-Login Status</th>
            <th>Assigned Location</th>
            <th>Coordinates (Lat, Lng)</th>
            <th>Radius</th>
            <th class="text-end">Action</th>
          </tr>
        </thead>
        <tbody>
          @forelse($users as $u)
            <tr>
              <td><input type="checkbox" class="form-check-input geo-user-cb" value="{{ $u->id }}"></td>
              <td>
                <div class="fw-600">{{ $u->name }} @if($u->member_code)<span class="code-pill ms-1">{{ $u->member_code }}</span>@endif</div>
                <div class="fs-11 text-muted">{{ $u->email }} • <span class="fw-600">{{ $u->role_name ?? 'User' }}</span></div>
              </td>
              <td>
                @if($u->geo_location_required)
                  <span class="badge-soft badge-soft-success"><i class="bi bi-lock-fill me-1"></i>Restricted</span>
                @else
                  <span class="badge-soft badge-soft-secondary">Anywhere</span>
                @endif
              </td>
              <td class="fs-13 fw-600">{{ $u->geo_location_name ?: '—' }}</td>
              <td class="tabular-nums fs-12">
                @if($u->geo_latitude && $u->geo_longitude)
                  <span>{{ $u->geo_latitude }}, {{ $u->geo_longitude }}</span>
                  <a href="https://maps.google.com/?q={{ $u->geo_latitude }},{{ $u->geo_longitude }}" target="_blank" class="ms-1 text-primary text-decoration-none"><i class="bi bi-box-arrow-up-right"></i></a>
                @else
                  <span class="text-muted">Not set</span>
                @endif
              </td>
              <td class="tabular-nums fs-12">{{ $u->geo_radius_meters ? $u->geo_radius_meters . ' m' : '200 m' }}</td>
              <td class="text-end">
                <button type="button" class="tbl-action-btn edit" data-bs-toggle="modal" data-bs-target="#editGeoModal{{ $u->id }}" title="Set Geo-Location">
                  <i class="bi bi-geo-alt"></i>
                </button>
              </td>
            </tr>
          @empty
            <tr><td colspan="7" class="text-center text-muted py-5">No users found.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <!-- Per-User Geo Modals -->
  @foreach($users as $u)
    <div class="modal fade" id="editGeoModal{{ $u->id }}" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <form method="POST" action="{{ route('geo-locations.update', $u->id) }}">
            @csrf @method('PUT')
            <div class="modal-header">
              <h6 class="modal-title fw-bold"><i class="bi bi-geo-alt-fill text-primary me-1"></i>Geo-Location — {{ $u->name }}</h6>
              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body row g-3">
              <div class="col-12">
                <div class="form-check form-switch">
                  <input class="form-check-input" type="checkbox" name="geo_location_required" value="1" id="geoReq{{ $u->id }}" @checked($u->geo_location_required)>
                  <label class="form-check-label fw-600" for="geoReq{{ $u->id }}">Require Login from Assigned Geo-Location Only</label>
                </div>
              </div>
              <div class="col-12 d-flex justify-content-between align-items-center">
                <span class="fs-12 text-muted">Click to auto-capture your current GPS coordinates:</span>
                <button type="button" class="btn btn-sm btn-outline-primary geo-detect-btn">
                  <i class="bi bi-crosshair me-1"></i>Use My Current Location
                </button>
              </div>
              <div class="col-12"><label class="form-label">Location Name</label><input type="text" name="geo_location_name" class="form-control" value="{{ $u->geo_location_name }}" placeholder="e.g. Digiyog Office"></div>
              <div class="col-md-4"><label class="form-label">Latitude</label><input type="text" name="geo_latitude" class="form-control geo-lat-input" value="{{ $u->geo_latitude }}" placeholder="26.9124"></div>
              <div class="col-md-4"><label class="form-label">Longitude</label><input type="text" name="geo_longitude" class="form-control geo-lng-input" value="{{ $u->geo_longitude }}" placeholder="75.7873"></div>
              <div class="col-md-4"><label class="form-label">Radius (meters)</label><input type="number" name="geo_radius_meters" class="form-control" min="20" max="50000" value="{{ $u->geo_radius_meters ?: 200 }}"></div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
              <button type="submit" class="btn btn-sm btn-primary">Save Location</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endforeach

  <!-- Bulk Assign Modal -->
  <div class="modal fade" id="bulkGeoModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <form method="POST" action="{{ route('geo-locations.bulk') }}" id="bulkGeoForm">
          @csrf
          <div id="bulkGeoHiddenIds"></div>
          <div class="modal-header">
            <h6 class="modal-title fw-bold"><i class="bi bi-geo-alt-fill text-primary me-1"></i>Bulk Assign Geo-Location</h6>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body row g-3">
            <div class="col-12">
              <div class="alert alert-info py-2 px-3 fs-12 mb-0" id="bulkSelectedInfo">
                Select users from the table checkboxes first.
              </div>
            </div>
            <div class="col-12">
              <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" name="geo_location_required" value="1" id="bulkGeoReq" checked>
                <label class="form-check-label fw-600" for="bulkGeoReq">Require Login from Assigned Geo-Location</label>
              </div>
            </div>
            <div class="col-12 d-flex justify-content-end">
              <button type="button" class="btn btn-sm btn-outline-primary geo-detect-btn">
                <i class="bi bi-crosshair me-1"></i>Use My Current Location
              </button>
            </div>
            <div class="col-12"><label class="form-label required">Location Name</label><input type="text" name="geo_location_name" class="form-control" value="Digiyog Office" required></div>
            <div class="col-md-4"><label class="form-label required">Latitude</label><input type="text" name="geo_latitude" class="form-control geo-lat-input" required></div>
            <div class="col-md-4"><label class="form-label required">Longitude</label><input type="text" name="geo_longitude" class="form-control geo-lng-input" required></div>
            <div class="col-md-4"><label class="form-label required">Radius (m)</label><input type="number" name="geo_radius_meters" class="form-control" min="20" max="50000" value="200" required></div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-sm btn-primary">Apply to Selected</button>
          </div>
        </form>
      </div>
    </div>
  </div>
@endsection

@push('scripts')
<script>
  (function () {
    document.getElementById('geoSelectAll')?.addEventListener('change', function () {
      document.querySelectorAll('.geo-user-cb').forEach(cb => cb.checked = this.checked);
    });

    document.getElementById('bulkGeoModal')?.addEventListener('show.bs.modal', function () {
      const checked = Array.from(document.querySelectorAll('.geo-user-cb:checked')).map(cb => cb.value);
      const container = document.getElementById('bulkGeoHiddenIds');
      const info = document.getElementById('bulkSelectedInfo');
      if (container) {
        container.innerHTML = checked.map(id => `<input type="hidden" name="user_ids[]" value="${id}">`).join('');
      }
      if (info) {
        info.textContent = checked.length
          ? `${checked.length} user(s) selected for bulk geo-location assignment.`
          : 'Please check at least one user in the table before applying.';
      }
    });

    document.addEventListener('click', function (e) {
      const btn = e.target.closest('.geo-detect-btn');
      if (!btn) return;
      const modal = btn.closest('.modal-content');
      const latInput = modal?.querySelector('.geo-lat-input');
      const lngInput = modal?.querySelector('.geo-lng-input');
      if (!navigator.geolocation) {
        alert('Geolocation is not supported by your browser.');
        return;
      }
      const orig = btn.innerHTML;
      btn.disabled = true;
      btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Detecting...';
      navigator.geolocation.getCurrentPosition(
        pos => {
          if (latInput) latInput.value = pos.coords.latitude.toFixed(7);
          if (lngInput) lngInput.value = pos.coords.longitude.toFixed(7);
          btn.disabled = false;
          btn.innerHTML = orig;
        },
        err => {
          alert('Unable to detect location: ' + err.message);
          btn.disabled = false;
          btn.innerHTML = orig;
        },
        { enableHighAccuracy: true, timeout: 10000 }
      );
    });
  })();
</script>
@endpush
