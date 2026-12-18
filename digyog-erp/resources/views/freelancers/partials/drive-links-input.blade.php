@php
  $existingLinks = $links ?? [];
  if (empty($existingLinks) && !empty($singleLink ?? null)) {
    $existingLinks = [$singleLink];
  }
  if (empty($existingLinks)) {
    $existingLinks = [''];
  }
@endphp
<div class="col-12 frl-links-group">
  <div class="d-flex justify-content-between align-items-center mb-1">
    <label class="form-label mb-0">Drive / Reference Links</label>
    <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 fs-11 frl-add-link-btn">
      <i class="bi bi-plus-lg me-1"></i>Add Link
    </button>
  </div>
  <div class="d-flex flex-column gap-2 frl-links-list">
    @foreach($existingLinks as $lnk)
      <div class="input-group input-group-sm frl-link-row">
        <span class="input-group-text"><i class="bi bi-folder2-open text-primary"></i></span>
        <input type="url" name="drive_links[]" class="form-control" value="{{ $lnk }}" placeholder="https://drive.google.com/...">
        <button type="button" class="btn btn-outline-danger frl-remove-link-btn" title="Remove"><i class="bi bi-x-lg"></i></button>
      </div>
    @endforeach
  </div>
</div>
