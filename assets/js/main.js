/* ============================================================
   FoundIt — front-end behaviour
   Vanilla JS + Fetch only. Every POST sends the CSRF token via
   the X-CSRF-Token header and every button shows a spinner
   while waiting. Results arrive as JSON {ok, message, ...}.
   ============================================================ */
(function () {
  'use strict';

  /* ---------- helpers ---------- */

  function csrfToken() {
    var meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') : '';
  }

  function appUrl(path) {
    if (/^https?:\/\//i.test(path)) return path;
    var meta = document.querySelector('meta[name="base-url"]');
    var base = meta ? meta.getAttribute('content') : '/';
    return base.replace(/\/+$/, '') + '/' + String(path || '').replace(/^\/+/, '');
  }

  function showToast(message, type) {
    var stack = document.getElementById('toastStack');
    if (!stack) { alert(message); return; }
    var variant = { success: 'text-bg-success', error: 'text-bg-danger',
                    warning: 'text-bg-warning', info: 'text-bg-primary' }[type || 'info']
                 || 'text-bg-primary';
    var el = document.createElement('div');
    el.className = 'toast align-items-center border-0 ' + variant;
    el.setAttribute('role', 'alert');
    el.innerHTML =
      '<div class="d-flex"><div class="toast-body"></div>' +
      '<button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button></div>';
    el.querySelector('.toast-body').textContent = message;
    stack.appendChild(el);
    if (window.bootstrap && bootstrap.Toast) {
      var t = new bootstrap.Toast(el, { delay: 5000 });
      t.show();
      el.addEventListener('hidden.bs.toast', function () { el.remove(); });
    }
  }

  function setBtnLoading(btn, loading) {
    if (!btn) return;
    if (loading) {
      btn.dataset.originalHtml = btn.innerHTML;
      btn.disabled = true;
      btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Working…';
    } else {
      btn.disabled = false;
      if (btn.dataset.originalHtml) btn.innerHTML = btn.dataset.originalHtml;
    }
  }

  function postJSON(url, data) {
    return fetch(appUrl(url), {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-Token': csrfToken(),
        'X-Requested-With': 'fetch'
      },
      credentials: 'same-origin',
      body: JSON.stringify(data || {})
    }).then(function (res) {
      return res.json().catch(function () {
        return { ok: false, message: 'Something went wrong, please try again.' };
      });
    });
  }

  /* ---------- auto-dismiss flash alerts ---------- */

  function initFlash() {
    document.querySelectorAll('.flash-stack .alert').forEach(function (el) {
      setTimeout(function () {
        if (window.bootstrap && bootstrap.Alert) {
          bootstrap.Alert.getOrCreateInstance(el).close();
        } else {
          el.remove();
        }
      }, 6000);
    });
  }

  /* ---------- client-side form checks ---------- */

  function validateField(field) {
    var ok = true;
    var msg = field.dataset.msg || '';
    var v = field.value.trim();
    if (field.hasAttribute('data-required') && v === '') {
      ok = false; msg = msg || 'This field can\u2019t be empty.';
    }
    if (ok && field.type === 'email' && v !== '' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) {
      ok = false; msg = msg || 'Please enter a valid email address.';
    }
    if (ok && field.hasAttribute('data-minlength') && v.length > 0 && v.length < parseInt(field.dataset.minlength, 10)) {
      ok = false; msg = msg || 'Must be at least ' + field.dataset.minlength + ' characters.';
    }
    if (ok && field.hasAttribute('data-match')) {
      var other = document.querySelector(field.dataset.match);
      if (other && v !== other.value) {
        ok = false; msg = msg || 'Passwords don\u2019t match.';
      }
    }
    field.classList.toggle('is-invalid', !ok);
    return ok;
  }

  function initValidation() {
    document.querySelectorAll('form[data-validate]').forEach(function (form) {
      form.addEventListener('submit', function (ev) {
        var fields = form.querySelectorAll('[data-required],[data-minlength],[data-match],input[type="email"]');
        var allOk = true;
        fields.forEach(function (f) { if (!validateField(f)) allOk = false; });
        if (!allOk) {
          ev.preventDefault();
          var first = form.querySelector('.is-invalid');
          if (first) first.focus();
        }
      });
      form.addEventListener('input', function (ev) {
        if (ev.target.classList.contains('is-invalid')) validateField(ev.target);
      });
    });
  }

  /* ---------- claim modal form ---------- */

  function initClaimForm() {
    var form = document.getElementById('claim-form');
    if (!form) return;
    form.addEventListener('submit', function (ev) {
      ev.preventDefault();
      var btn = form.querySelector('button[type="submit"]');
      var answer = form.querySelector('[name="proof_answer"]').value.trim();
      var errBox = document.getElementById('claim-form-error');
      errBox.classList.add('d-none');
      if (answer === '') {
        errBox.textContent = 'Please type your answer to the proof question.';
        errBox.classList.remove('d-none');
        return;
      }
      setBtnLoading(btn, true);
      postJSON('api/claims.php', {
        item_id: parseInt(form.dataset.item, 10),
        proof_answer: answer,
        message: form.querySelector('[name="message"]').value.trim()
      }).then(function (r) {
        setBtnLoading(btn, false);
        if (!r.ok) {
          errBox.textContent = r.message;
          errBox.classList.remove('d-none');
          return;
        }
        var modal = bootstrap.Modal.getInstance(document.getElementById('claimModal'));
        if (modal) modal.hide();
        showToast(r.message, 'success');
        // Update the page without reloading: hide the claim button.
        var wrap = document.getElementById('claim-button-area');
        if (wrap) {
          wrap.innerHTML = '<div class="alert alert-success mb-0"><strong>Claim submitted.</strong> ' +
            (r.status === 'verified'
              ? 'Your answer matched — the owner can approve it now.'
              : 'The owner will review your answer.') + '</div>';
        }
      }).catch(function () {
        setBtnLoading(btn, false);
        errBox.textContent = 'Something went wrong, please try again.';
        errBox.classList.remove('d-none');
      });
    });
  }

  /* ---------- owner claim decisions ---------- */

  function initClaimDecisions() {
    document.querySelectorAll('[data-decide]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var row = btn.closest('[data-claim-id]');
        setBtnLoading(btn, true);
        postJSON('api/claim-decision.php', {
          claim_id: parseInt(row.dataset.claimId, 10),
          decision: btn.dataset.decide
        }).then(function (r) {
          setBtnLoading(btn, false);
          showToast(r.message, r.ok ? 'success' : 'error');
          if (!r.ok) return;
          row.querySelectorAll('[data-decide]').forEach(function (b) { b.disabled = true; });
          var state = row.querySelector('[data-claim-state]');
          if (state) {
            state.innerHTML = btn.dataset.decide === 'approve'
              ? '<span class="badge text-bg-success">APPROVED</span>'
              : '<span class="badge text-bg-danger">REJECTED</span>';
          }
          var statusBadge = document.querySelector('[data-item-status]');
          if (statusBadge && btn.dataset.decide === 'approve') {
            statusBadge.outerHTML = '<span class="badge badge-status-claimed" data-item-status="1">CLAIMED</span>';
          }
        }).catch(function () {
          setBtnLoading(btn, false);
          showToast('Something went wrong, please try again.', 'error');
        });
      });
    });
  }

  /* ---------- delete item (owner or admin) ---------- */

  function initItemDelete() {
    document.querySelectorAll('[data-delete-item]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        if (!window.confirm('Delete this item permanently? This also removes its claims.')) return;
        setBtnLoading(btn, true);
        postJSON('api/item-delete.php', { item_id: parseInt(btn.dataset.deleteItem, 10) })
          .then(function (r) {
            if (!r.ok) {
              setBtnLoading(btn, false);
              showToast(r.message, 'error');
              return;
            }
            showToast('Item deleted.', 'success');
            var goHome = btn.dataset.afterDelete || '';
            if (goHome === 'redirect') {
              window.location.href = btn.dataset.redirectUrl || '/';
            } else {
              var card = btn.closest('[data-item-wrapper]');
              if (card) card.remove();
            }
          }).catch(function () {
            setBtnLoading(btn, false);
            showToast('Something went wrong, please try again.', 'error');
          });
      });
    });
  }

  /* ---------- admin hand-over confirmation ---------- */

  function initHandover() {
    document.querySelectorAll('[data-handover]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        setBtnLoading(btn, true);
        postJSON('api/handover.php', { item_id: parseInt(btn.dataset.handover, 10) })
          .then(function (r) {
            setBtnLoading(btn, false);
            showToast(r.message, r.ok ? 'success' : 'error');
            if (!r.ok) return;
            var row = btn.closest('[data-item-wrapper]');
            if (row) {
              row.style.transition = 'opacity .4s';
              row.style.opacity = '0.45';
              row.querySelectorAll('button').forEach(function (b) { b.disabled = true; });
              var done = row.querySelector('[data-handover-done]');
              if (done) done.classList.remove('d-none');
            }
            var stat = document.getElementById('stat-handovers');
            if (stat) {
              stat.textContent = String((parseInt(stat.textContent, 10) || 0) + 1);
            }
          }).catch(function () {
            setBtnLoading(btn, false);
            showToast('Something went wrong, please try again.', 'error');
          });
      });
    });
  }

  /* ---------- post/edit form: Lost/Found toggle ---------- */

  function initPostForm() {
    var form = document.getElementById('item-form');
    if (!form) return;
    var proofFields = document.getElementById('proof-fields');
    var photoHint = document.getElementById('photo-required-hint');

    function sync() {
      var chosen = form.querySelector('input[name="type"]:checked');
      var isFound = chosen && chosen.value === 'found';
      if (proofFields) {
        proofFields.classList.toggle('d-none', !isFound);
        proofFields.querySelectorAll('input').forEach(function (i) {
          if (isFound) { i.setAttribute('data-required', '1'); }
          else { i.removeAttribute('data-required'); i.classList.remove('is-invalid'); }
        });
      }
      if (photoHint) photoHint.classList.toggle('d-none', !isFound);
    }

    form.querySelectorAll('input[name="type"]').forEach(function (r) {
      r.addEventListener('change', sync);
    });
    sync();
  }

  /* ---------- browse filters: apply instantly on change ---------- */

  function initBrowseFilters() {
    var form = document.getElementById('browse-filters');
    if (!form) return;
    form.querySelectorAll('select').forEach(function (sel) {
      sel.addEventListener('change', function () { form.submit(); });
    });
  }

  /* ---------- boot ---------- */
  document.addEventListener('DOMContentLoaded', function () {
    initFlash();
    initValidation();
    initClaimForm();
    initClaimDecisions();
    initItemDelete();
    initHandover();
    initPostForm();
    initBrowseFilters();
  });
})();
