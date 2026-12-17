/**
 * FixMyRoad (Kansanga Pilot) - Simple Beginner-Friendly JavaScript Helpers
 * Handles: admin official notice live preview & expiry presets.
 */

function setNoticeExpiryPreset(days) {
  var inp = document.getElementById('ntcExpiryInput');
  if (!inp) return;
  if (!days) {
    inp.value = '';
    return;
  }
  var d = new Date();
  d.setDate(d.getDate() + days);
  inp.value = d.toISOString().slice(0, 10);
}

window.addEventListener('DOMContentLoaded', function () {
  document.body.classList.add('is-ready');

  var titleEl = document.getElementById('ntcTitleInput');
  var catEl = document.getElementById('ntcCatInput');
  var msgEl = document.getElementById('ntcMsgInput');
  var box = document.getElementById('ntcPreviewBox');
  var pTitle = document.getElementById('ntcPreviewTitle');
  var pMsg = document.getElementById('ntcPreviewMsg');

  if (titleEl && catEl && msgEl && box && pTitle && pMsg) {
    function syncPreview() {
      var cat = catEl.value;
      box.className = 'notice-banner ' + (
        cat === 'Emergency' ? 'notice-banner--emergency' :
        cat === 'Maintenance' ? 'notice-banner--maintenance' :
        'notice-banner--general'
      );
      box.style.borderRadius = '12px';
      pTitle.textContent = (titleEl.value.trim() || 'Notice Title').toUpperCase() + ':';
      pMsg.textContent = msgEl.value.trim() || 'Your advisory message will appear in the top municipal banner and citizen notices feed.';
    }
    titleEl.addEventListener('input', syncPreview);
    catEl.addEventListener('change', syncPreview);
    msgEl.addEventListener('input', syncPreview);
    syncPreview();
  }

  var flash = document.querySelector('.alert-success, .alert-error');
  if (flash) {
    var msg = flash.textContent.replace(/\s+/g, ' ').trim();
    var failed = flash.classList.contains('alert-error');
    var saved = /sav|updat|publish|posted|created|assign|password|profile/i.test(msg);
    showActionToast(failed ? 'failed' : (saved ? 'saved' : 'done'), failed ? 'Failed' : (saved ? 'Saved' : 'Done'), msg);
  }
});

function showActionToast(kind, title, detail) {
  var root = document.getElementById('actionToasts');
  if (!root) return;
  var el = document.createElement('div');
  el.className = 'action-toast action-toast--' + kind;
  el.innerHTML = '<span class="action-toast-mark" aria-hidden="true"></span><div><strong></strong><p></p></div>';
  el.querySelector('strong').textContent = title;
  el.querySelector('p').textContent = detail || '';
  root.appendChild(el);
  requestAnimationFrame(function () { el.classList.add('is-in'); });
  setTimeout(function () {
    el.classList.remove('is-in');
    setTimeout(function () { el.remove(); }, 400);
  }, 3400);
}

document.addEventListener('submit', function (event) {
  if (event.defaultPrevented) return;
  var form = event.target;
  if (!form || form.dataset.busy === '1') return;
  form.dataset.busy = '1';
  document.body.classList.add('is-acting');
  var button = form.querySelector('button[type="submit"], input[type="submit"]');
  if (!button || button.tagName !== 'BUTTON') return;
  var word = (form.getAttribute('method') || 'get').toLowerCase() === 'get' ? 'Loading' : 'Saving';
  button.classList.add('is-loading');
  button.disabled = true;
  button.innerHTML = '<span class="btn-spinner" aria-hidden="true"></span> ' + word;
});

document.addEventListener('click', function (event) {
  var link = event.target.closest('a');
  if (!link || link.target === '_blank' || link.hasAttribute('download')) return;
  if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
  if (link.getAttribute('href') && link.getAttribute('href').charAt(0) !== '#') {
    document.body.classList.add('is-acting');
  }
});
