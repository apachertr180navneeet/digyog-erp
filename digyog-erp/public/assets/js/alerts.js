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

  function syncStatsFromTable(table) {
    if (!table) return;
    var tableId = table.getAttribute('id');
    var tbody = table.querySelector('tbody');
    var rows = tbody ? Array.prototype.slice.call(tbody.querySelectorAll('tr')) : [];

    // Re-number "#" column and count data rows
    var count = 0;
    var activeCount = 0;
    var inactiveCount = 0;
    var linkedSum = 0;

    rows.forEach(function (tr) {
      if (tr.querySelector('td[colspan]')) return;
      count += 1;
      var firstTd = tr.querySelector('td:first-child');
      if (firstTd && /^\d+$/.test(firstTd.textContent.trim())) {
        firstTd.textContent = count;
      }
      var statusBtn = tr.querySelector('.tbl-status-btn');
      if (statusBtn) {
        if (statusBtn.classList.contains('active')) activeCount += 1;
        else if (statusBtn.classList.contains('inactive')) inactiveCount += 1;
      }
      var chip = tr.querySelector('.tbl-count-chip');
      if (chip) {
        var numMatch = chip.textContent.match(/\d+/);
        if (numMatch) linkedSum += parseInt(numMatch[0], 10);
      }
    });

    // Show empty state row when last item is deleted
    if (count === 0 && tbody && !tbody.querySelector('td[colspan]')) {
      var colCount = table.querySelectorAll('thead th').length || 6;
      var emptyTr = document.createElement('tr');
      emptyTr.innerHTML = '<td colspan="' + colCount + '" class="text-center py-5 text-muted">No records found.</td>';
      tbody.appendChild(emptyTr);
    }

    // Update table header count badge
    if (tableId) {
      var counterEl = document.querySelector('[data-table-count="' + tableId + '"]');
      if (counterEl) counterEl.textContent = count;
    }

    // Update card footer "Showing X ... record(s)"
    var card = table.closest('.card');
    if (card) {
      var footerStrong = card.querySelector('.card-footer strong');
      if (footerStrong && /^\d+$/.test(footerStrong.textContent.trim())) {
        footerStrong.textContent = count;
      }
    }

    // Update matching KPI cards (Total ..., Active, Inactive, Linked ...)
    document.querySelectorAll('.kpi-card').forEach(function (kpi) {
      var lblEl = kpi.querySelector('.kpi-label');
      var valEl = kpi.querySelector('.kpi-value');
      if (!lblEl || !valEl) return;
      var lbl = lblEl.textContent.trim().toLowerCase();
      if (lbl.indexOf('total') === 0) {
        valEl.textContent = count;
      } else if (lbl === 'active' || lbl === 'active staff' || lbl === 'active categories') {
        valEl.textContent = activeCount;
      } else if (lbl === 'inactive') {
        valEl.textContent = inactiveCount;
      } else if (lbl.indexOf('linked') === 0) {
        valEl.textContent = linkedSum;
      }
    });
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
        btn.dataset.origHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>';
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
            syncStatsFromTable(form.closest('table'));
            window.swalToast('success', result.data.message || 'Status updated.');
          } else {
            if (btn && btn.dataset.origHtml) btn.innerHTML = btn.dataset.origHtml;
            window.swalToast('error', result.data.message || 'Failed to update status.');
          }
        })
        .catch(function () {
          if (btn && btn.dataset.origHtml) btn.innerHTML = btn.dataset.origHtml;
          window.swalToast('error', 'Network error. Please try again.');
        })
        .finally(function () {
          if (btn) {
            btn.disabled = false;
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
          if (submitBtn) {
            submitBtn.dataset.origHtml = submitBtn.innerHTML;
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>';
          }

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
                      syncStatsFromTable(parentTable);
                    }
                    document.dispatchEvent(new CustomEvent('erp:ajax-deleted', { detail: result.data || {} }));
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
                if (submitBtn) {
                  submitBtn.disabled = false;
                  if (submitBtn.dataset.origHtml) submitBtn.innerHTML = submitBtn.dataset.origHtml;
                }
              }
            })
            .catch(function () {
              window.swalToast('error', 'Network error. Please try again.');
              if (submitBtn) {
                submitBtn.disabled = false;
                if (submitBtn.dataset.origHtml) submitBtn.innerHTML = submitBtn.dataset.origHtml;
              }
            });
        });
      return;
    }

    // 3. Global Submit Loader for all standard Save / Create / Update forms
    if (e.defaultPrevented) return;
    var method = (form.getAttribute('method') || 'GET').toUpperCase();
    if (method === 'GET') return;
    if (window.jQuery && jQuery(form).data('validator') && !jQuery(form).valid()) return;

    var btn = e.submitter || form.querySelector('button[type="submit"]');
    if (!btn) return;
    if (btn.dataset.submitting === '1') {
      e.preventDefault();
      return;
    }
    btn.dataset.submitting = '1';
    btn.dataset.origHtml = btn.innerHTML;
    btn.disabled = true;

    var label = btn.textContent.trim().toLowerCase();
    if (btn.classList.contains('tbl-action-btn')) {
      btn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>';
    } else {
      var loadingText = 'Saving...';
      if (label.indexOf('update') !== -1) loadingText = 'Updating...';
      else if (label.indexOf('delete') !== -1) loadingText = 'Deleting...';
      else if (label.indexOf('approve') !== -1) loadingText = 'Approving...';
      else if (label.indexOf('reject') !== -1) loadingText = 'Rejecting...';
      else if (label.indexOf('check in') !== -1) loadingText = 'Checking in...';
      else if (label.indexOf('check out') !== -1) loadingText = 'Checking out...';
      else if (label.indexOf('apply') !== -1 || label.indexOf('submit') !== -1) loadingText = 'Submitting...';
      btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>' + loadingText;
    }
  });

  // Restore buttons if user navigates back via browser bfcache
  window.addEventListener('pageshow', function () {
    document.querySelectorAll('button[data-submitting="1"]').forEach(function (btn) {
      delete btn.dataset.submitting;
      btn.disabled = false;
      if (btn.dataset.origHtml) btn.innerHTML = btn.dataset.origHtml;
    });
  });
})();
