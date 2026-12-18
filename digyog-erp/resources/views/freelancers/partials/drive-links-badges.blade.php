@php
  $decodedLinks = [];
  if (!empty($item->drive_links)) {
    $arr = is_array($item->drive_links) ? $item->drive_links : json_decode($item->drive_links, true);
    if (is_array($arr)) {
      $decodedLinks = array_values(array_filter($arr));
    }
  }
  if (empty($decodedLinks) && !empty($item->drive_link)) {
    $decodedLinks = [$item->drive_link];
  }
@endphp
@foreach($decodedLinks as $idx => $dUrl)
  <a href="{{ $dUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary rounded-pill py-0 px-2 fs-11 fw-600">
    <i class="bi bi-folder2-open me-1"></i>{{ count($decodedLinks) > 1 ? 'Drive ' . ($idx + 1) : 'Drive' }}
  </a>
@endforeach
