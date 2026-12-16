/* Global Table <-> Cards View Switcher for all .table-erp tables */
(function () {
  var STORAGE_PREFIX = 'digyog_view_';

  function getTableKey(table, index) {
    var id = table.getAttribute('id');
    return STORAGE_PREFIX + window.location.pathname + '_' + (id || index);
  }

  function buildCardsForTable(table, gridContainer) {
    var headers = Array.prototype.slice.call(table.querySelectorAll('thead th')).map(function (th) {
      return th.textContent.trim();
    });
    var rows = Array.prototype.slice.call(table.querySelectorAll('tbody tr'));
    gridContainer.innerHTML = '';

    var visibleDataRows = rows.filter(function (tr) {
      return !tr.querySelector('td[colspan]') && tr.style.display !== 'none';
    });

    if (!visibleDataRows.length) {
      gridContainer.innerHTML =
        '<div class="col-12 text-center py-5 text-muted">No records found.</div>';
      return;
    }

    visibleDataRows.forEach(function (tr) {
      var cells = Array.prototype.slice.call(tr.children);
      var col = document.createElement('div');
      col.className = 'col-xl-4 col-md-6';

      var card = document.createElement('div');
      card.className = 'card h-100 tc-grid-card shadow-sm';
      var accentColor = '#2563EB';
      if (tr.style.boxShadow && tr.style.boxShadow.indexOf('#DC2626') !== -1) accentColor = '#DC2626';
      else if (tr.style.boxShadow && tr.style.boxShadow.indexOf('#F87171') !== -1) accentColor = '#F87171';
      else if (tr.querySelector('.tbl-status-btn.active')) accentColor = '#16A34A';
      else if (tr.querySelector('.tbl-status-btn.inactive')) accentColor = '#DC2626';
      card.style.borderTop = '3px solid ' + accentColor;
      if (tr.style.background) card.style.background = tr.style.background;

      var body = document.createElement('div');
      body.className = 'card-body d-flex flex-column justify-content-between gap-3 p-3';

      // Identify action cell (last column if header is Action / Actions)
      var lastHeader = (headers[headers.length - 1] || '').toLowerCase();
      var hasActionCol = lastHeader === 'action' || lastHeader === 'actions';
      var actionIdx = hasActionCol ? cells.length - 1 : -1;

      var fieldsWrap = document.createElement('div');
      fieldsWrap.className = 'd-flex flex-column gap-2';

      cells.forEach(function (td, i) {
        if (i === actionIdx) return;
        var label = headers[i] || '';
        if (label === '#') return;

        var rowDiv = document.createElement('div');
        rowDiv.className = 'd-flex justify-content-between align-items-center gap-2 py-1 border-bottom border-light-subtle fs-12';

        var lblSpan = document.createElement('span');
        lblSpan.className = 'text-muted fw-600 text-uppercase fs-10 flex-shrink-0';
        lblSpan.style.letterSpacing = '0.04em';
        lblSpan.textContent = label;

        var valDiv = document.createElement('div');
        valDiv.className = 'text-end';
        valDiv.innerHTML = td.innerHTML;

        // Wire cloned status toggle buttons / selects / checkboxes to original row elements
        var clonedStatusBtn = valDiv.querySelector('form[action*="toggle-status"] button');
        var origStatusBtn = td.querySelector('form[action*="toggle-status"] button');
        if (clonedStatusBtn && origStatusBtn) {
          var clonedForm = clonedStatusBtn.closest('form');
          if (clonedForm) {
            clonedForm.addEventListener('submit', function (e) {
              e.preventDefault();
              e.stopPropagation();
              origStatusBtn.click();
            });
          }
        }

        var clonedCb = valDiv.querySelector('input[type="checkbox"]');
        var origCb = td.querySelector('input[type="checkbox"]');
        if (clonedCb && origCb) {
          clonedCb.checked = origCb.checked;
          clonedCb.addEventListener('change', function () {
            origCb.checked = clonedCb.checked;
            origCb.dispatchEvent(new Event('change', { bubbles: true }));
          });
        }

        var clonedSelect = valDiv.querySelector('select');
        var origSelect = td.querySelector('select');
        if (clonedSelect && origSelect) {
          clonedSelect.value = origSelect.value;
          clonedSelect.addEventListener('change', function () {
            origSelect.value = clonedSelect.value;
            origSelect.dispatchEvent(new Event('change', { bubbles: true }));
          });
        }

        rowDiv.appendChild(lblSpan);
        rowDiv.appendChild(valDiv);
        fieldsWrap.appendChild(rowDiv);
      });

      if (fieldsWrap.lastElementChild) {
        fieldsWrap.lastElementChild.classList.remove('border-bottom', 'border-light-subtle');
      }

      body.appendChild(fieldsWrap);

      if (actionIdx !== -1 && cells[actionIdx]) {
        var footer = document.createElement('div');
        footer.className = 'pt-2 border-top d-flex justify-content-end align-items-center gap-1';
        footer.innerHTML = cells[actionIdx].innerHTML;

        // Delegate delete form submit to the original row's delete button so DOM removal & AJAX stay in sync
        var clonedDelBtn = footer.querySelector('form[data-confirm] button[type="submit"]');
        var origDelBtn = cells[actionIdx].querySelector('form[data-confirm] button[type="submit"]');
        if (clonedDelBtn && origDelBtn) {
          var clonedDelForm = clonedDelBtn.closest('form');
          if (clonedDelForm) {
            clonedDelForm.addEventListener('submit', function (e) {
              e.preventDefault();
              e.stopPropagation();
              origDelBtn.click();
            });
          }
        }

        body.appendChild(footer);
      }

      card.appendChild(body);
      col.appendChild(card);
      gridContainer.appendChild(col);
    });
  }

  function initTableCards() {
    var tables = Array.prototype.slice.call(document.querySelectorAll('.card table.table-erp'));
    tables.forEach(function (table, idx) {
      var wrap = table.closest('.table-responsive');
      if (!wrap || wrap.id === 'projectsTableView' || wrap.dataset.tcInit === '1') return;
      wrap.dataset.tcInit = '1';

      var card = wrap.closest('.card');
      if (!card) return;

      // Find toolbar or card-header to place the switcher
      var toolbar = card.querySelector('.table-toolbar, .card-header');
      if (!toolbar) {
        toolbar = document.createElement('div');
        toolbar.className = 'p-2 px-3 border-bottom d-flex justify-content-end align-items-center';
        card.insertBefore(toolbar, wrap);
      }

      var toggleWrap = document.createElement('div');
      toggleWrap.className = 'd-inline-flex align-items-center gap-1 p-1 rounded-3 border ms-2 flex-shrink-0';
      toggleWrap.style.background = 'rgba(148,163,184,0.08)';
      toggleWrap.innerHTML =
        '<button type="button" class="btn btn-sm border-0 rounded-2 px-2 py-1 fs-11 fw-600 tc-btn active" data-tc-mode="table" title="Table View"><i class="bi bi-table me-1"></i>Table</button>' +
        '<button type="button" class="btn btn-sm border-0 rounded-2 px-2 py-1 fs-11 fw-600 tc-btn" data-tc-mode="card" title="Card View"><i class="bi bi-grid-3x3-gap me-1"></i>Cards</button>';

      // Prevent collapsing project header when clicking toggle inside a collapsible header
      toggleWrap.addEventListener('click', function (e) {
        e.stopPropagation();
      });

      toolbar.appendChild(toggleWrap);

      var cardGridWrap = document.createElement('div');
      cardGridWrap.className = 'p-3 d-none tc-cards-wrap';
      var gridRow = document.createElement('div');
      gridRow.className = 'row g-3';
      cardGridWrap.appendChild(gridRow);
      wrap.parentNode.insertBefore(cardGridWrap, wrap.nextSibling);

      var storageKey = getTableKey(table, idx);

      function setMode(mode) {
        var isCard = mode === 'card';
        if (isCard) {
          buildCardsForTable(table, gridRow);
        }
        wrap.classList.toggle('d-none', isCard);
        cardGridWrap.classList.toggle('d-none', !isCard);
        toggleWrap.querySelectorAll('.tc-btn').forEach(function (b) {
          b.classList.toggle('active', b.dataset.tcMode === mode);
        });
        localStorage.setItem(storageKey, mode);
      }

      toggleWrap.querySelectorAll('.tc-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
          setMode(btn.dataset.tcMode);
        });
      });

      // Re-sync card grid automatically when table rows are added/removed or filtered
      var tbody = table.querySelector('tbody');
      if (tbody && typeof MutationObserver !== 'undefined') {
        var rebuildTimer = null;
        var obs = new MutationObserver(function (mutations) {
          if (cardGridWrap.classList.contains('d-none')) return;
          var shouldRebuild = mutations.some(function (m) {
            if (m.type === 'childList') return true;
            if (m.target && m.target.tagName === 'TR' && m.attributeName === 'style') return true;
            if (m.target && m.target.classList && m.target.classList.contains('tbl-status-btn')) return true;
            return false;
          });
          if (!shouldRebuild) return;
          clearTimeout(rebuildTimer);
          rebuildTimer = setTimeout(function () {
            buildCardsForTable(table, gridRow);
          }, 60);
        });
        obs.observe(tbody, { childList: true, subtree: true, attributes: true, attributeFilter: ['style', 'class'] });
      }

      if (localStorage.getItem(storageKey) === 'card') {
        setMode('card');
      }
    });
  }

  document.addEventListener('DOMContentLoaded', initTableCards);
})();
