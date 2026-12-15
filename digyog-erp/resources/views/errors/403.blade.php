<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>403 Access Restricted — Digyog ERP</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="{{ asset('assets/css/style.css') }}" rel="stylesheet">
  <link href="{{ asset('assets/css/components.css') }}" rel="stylesheet">
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100 p-3">
  <div class="card text-center p-4 p-md-5" style="max-width:460px;width:100%;">
    <div class="mx-auto mb-3 d-inline-flex align-items-center justify-content-center rounded-circle" style="width:68px;height:68px;background:var(--dyg-danger-soft);color:var(--dyg-danger);">
      <i class="bi bi-shield-x fs-1"></i>
    </div>
    <h3 class="fw-bold mb-1">Access Restricted</h3>
    <p class="text-muted fs-13 mb-4">{{ $exception->getMessage() ?: 'Your role does not have permission to view this page.' }}</p>
    <div class="d-flex justify-content-center gap-2">
      <a href="{{ url()->previous() }}" class="btn btn-outline-secondary btn-sm">Go Back</a>
      <a href="{{ route('dashboard') }}" class="btn btn-primary btn-sm">Dashboard</a>
    </div>
  </div>
</body>
</html>
