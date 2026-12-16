/* Global SweetAlert2 Toasts, Confirmations & AJAX Delete / Status Toggle */
(function () {
  function isDark() {
    return document.documentElement.getAttribute('data-bs-theme') === 'dark';
  }

  function themeColors() {
    if (isDark()) {
      return { background: '#1E293B', color: '#F1F5F9' };
    }
    return { background: '#FFFFFF', color: '#0F172A' };
  }

  function getCsrfToken(form) {
    var input = form && form.querySelector('input[name="_token"]');
    if (input && input.value) return input.value;
    var meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') : '';
  }

  function ajaxSubmit(form) {
    var formData = new FormData(form);
    return fetch(form.getAttribute('action'), {
      method: 'POST',
      headers: {
        'X-CSRF-TOKEN': getCsrfToken(form),
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
      },
      body: formData,
      credentials: 'same-origin',
    }).then(function (res) {
      return res
        .json()
        .catch(function () {
          return { ok: res.ok, message: res.ok ? 'Done.' : 'Request failed (' + res.status + ').' };
        })
        .then(function (data) {
          return { status: res.status, ok: res.ok && data.ok !== false, data: data };
        });
    });
  }

  function updateTableAfterRemove(row) {
    var table = row.closest('table');
    if (!table) return;
    var tableId = table.getAttribute('id');
    var tbody = table.querySelector('tbody');
    var rows = tbody ? Array.prototype.slice.call(tbody.querySelectorAll('tr')) : [];

    // Re-number "#" column if first cell is strictly numeric
    var count = 0;
    rows.forEach(function (tr) {
      if (tr.querySelector('td[colspan]')) return;
      count += 1;
      var firstTd = tr.querySelector('td:first-child');
      if (firstTd && /^\d+$/.test(firstTd.textContent.trim())) {
        firstTd.textContent = count;
      }
    });

    if (tableId) {
      var counterEl = document.querySelector('[data-table-count="' + tableId + '"]');
      if (counterEl) counterEl.textContent = count;
    }
  }

  window.swalToast = function (icon, message, title) {
    if (typeof Swal === 'undefined') return;
    var colors = themeColors();
    var Toast = Swal.mixin({
      toast: true,
      position: 'top-end',
      showConfirmButton: false,
      showCloseButton: true,
      timer: 3500,
      timerProgressBar: true,
      background: colors.background,
      color: colors.color,
      didOpen: function (toast) {
        toast.addEventListener('mouseenter', Swal.stopTimer);
        toast.addEventListener('mouseleave', Swal.resumeTimer);
      },
    });
    Toast.fire({
      icon: icon || 'info',
      title: title || message,
      text: title ? message : undefined,
    });
  };

  window.confirmAction = function (opts) {
    if (typeof Swal === 'undefined') {
      return Promise.resolve(false);
    }
    var colors = themeColors();
    var options = opts || {};
    return Swal.fire({
      title: options.title || 'Are you sure?',
      text: options.text || 'This action cannot be undone.',
      icon: options.icon || 'warning',
      showCancelButton: true,
      confirmButtonText: options.confirmButtonText || 'Yes, delete',
      cancelButtonText: options.cancelButtonText || 'Cancel',
      confirmButtonColor: options.confirmButtonColor || '#DC2626',
      cancelButtonColor: options.cancelButtonColor || '#64748B',
      reverseButtons: true,
      focusCancel: true,
      background: colors.background,
      color: colors.color,
    }).then(function (result) {
      return !!result.isConfirmed;
    });
  };

  // Global AJAX Delete (form[data-confirm]) & Status Toggle (form[action*="toggle-status"])
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form || !form.matches) return;

    // 1. AJAX Status Toggle
    if (form.matches('form[action*="toggle-status"]')) {
      e.preventDefault();
      var btn = form.querySelector('button[type="submit"], button.tbl-status-btn');
      if (btn && btn.disabled) return;
      if (btn) {
        btn.disabled = true;
        btn.style.opacity = '0.65';
      }

      ajaxSubmit(form)
        .then(function (result) {
          if (result.ok) {
            var isActive =
              typeof result.data.is_active === 'boolean'
                ? result.data.is_active
                : result.data.status === 'Active';
            if (btn) {
              btn.classList.toggle('active', isActive);
              btn.classList.toggle('inactive', !isActive);
              var label = result.data.status || (isActive ? 'Active' : 'Inactive');
              var iconClass = isActive ? 'bi-check-circle-fill' : 'bi-x-circle-fill';
              btn.innerHTML = '<i class="bi ' + iconClass + '"></i> ' + label;
            }
            window.swalToast('success', result.data.message || 'Status updated.');
          } else {
            window.swalToast('error', result.data.message || 'Failed to update status.');
          }
        })
        .catch(function () {
          window.swalToast('error', 'Network error. Please try again.');
        })
        .finally(function () {
          if (btn) {
            btn.disabled = false;
            btn.style.opacity = '';
          }
        });
      return;
    }

    // 2. AJAX Delete with SweetAlert2 Confirm
    if (form.matches('form[data-confirm]')) {
      e.preventDefault();
      var message = form.getAttribute('data-confirm') || 'Are you sure you want to proceed?';
      var title = form.getAttribute('data-confirm-title') || 'Are you sure?';
      var btnText = form.getAttribute('data-confirm-btn') || 'Yes, delete';
      var icon = form.getAttribute('data-confirm-icon') || 'warning';

      window
        .confirmAction({
          title: title,
          text: message,
          icon: icon,
          confirmButtonText: btnText,
        })
        .then(function (ok) {
          if (!ok) return;
          var submitBtn = form.querySelector('button[type="submit"]');
          if (submitBtn) submitBtn.disabled = true;

          ajaxSubmit(form)
            .then(function (result) {
              if (result.ok) {
                window.swalToast('success', result.data.message || 'Deleted successfully.');
                var row = form.closest('tr');
                if (row) {
                  row.style.transition = 'opacity 0.25s ease, transform 0.25s ease';
                  row.style.opacity = '0';
                  row.style.transform = 'translateX(-8px)';
                  setTimeout(function () {
                    var parentTable = row.closest('table');
                    row.remove();
                    if (parentTable) {
                      var fakeRow = parentTable.querySelector('tbody tr') || document.createElement('tr');
                      updateTableAfterRemove(parentTable.contains(fakeRow) ? fakeRow : parentTable);
                    }
                  }, 260);
                } else {
                  var card = form.closest('[data-ajax-item], .col-md-6, .col-lg-4, .col-xl-4, .card');
                  if (card) {
                    card.style.transition = 'opacity 0.25s ease';
                    card.style.opacity = '0';
                    setTimeout(function () {
                      card.remove();
                    }, 260);
                  } else {
                    window.location.reload();
                  }
                }
              } else {
                window.swalToast('error', result.data.message || 'Could not delete record.');
                if (submitBtn) submitBtn.disabled = false;
              }
            })
            .catch(function () {
              window.swalToast('error', 'Network error. Please try again.');
              if (submitBtn) submitBtn.disabled = false;
            });
        });
    }
  });
})();
