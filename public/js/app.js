// Mobile menus + confirm dialogs. Plain JavaScript, no build step.
document.addEventListener('click', function (e) {
  var t = e.target.closest('[data-toggle]');
  if (t) {
    var el = document.getElementById(t.getAttribute('data-toggle'));
    if (el) {
      el.classList.toggle('open');
      t.setAttribute('aria-expanded', el.classList.contains('open') ? 'true' : 'false');
    }
  }
});
document.addEventListener('submit', function (e) {
  var msg = e.target.getAttribute('data-confirm');
  if (msg && !window.confirm(msg)) e.preventDefault();
});

// Filters that submit as soon as a choice is made.
document.addEventListener('change', function (e) {
  if (e.target.matches('[data-autosubmit]') && e.target.form) e.target.form.submit();
});

// Sourcing request form: show the US labeling note for categories that need it.
(function () {
  var sel = document.getElementById('category_id'), box = document.getElementById('rfq-bis');
  if (!sel || !box) return;
  function upd() {
    var o = sel.options[sel.selectedIndex], c = o ? o.dataset.compliance : '';
    box.hidden = c !== 'labeling';
    if (!box.hidden) box.querySelector('span').textContent = o.dataset.note || '';
  }
  sel.addEventListener('change', upd); upd();
})();

// 2-step login setup: draw the QR code for the authenticator app.
(function () {
  var el = document.getElementById('qr');
  if (!el || typeof qrcode === 'undefined') return;
  var qr = qrcode(0, 'M');
  qr.addData(el.getAttribute('data-uri'));
  qr.make();
  el.innerHTML = qr.createSvgTag({ cellSize: 4, margin: 2, scalable: true });
})();

// Admin website editor: markdown preview, picture preview, color pickers, copy picture address.
(function () {
  var tokenEl = document.querySelector('meta[name="csrf-token"]');
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-md-preview]');
    if (!b || !tokenEl) return;
    var src = document.getElementById(b.getAttribute('data-md-preview')), out = document.getElementById('preview-' + b.getAttribute('data-md-preview'));
    if (!src || !out) return;
    if (!out.hidden && b.dataset.open === '1') { out.hidden = true; b.dataset.open = '0'; b.textContent = 'Preview'; return; }
    b.textContent = 'Loading...';
    fetch(window.location.origin + '/admin/content/preview', {
      method: 'POST', credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': tokenEl.content },
      body: JSON.stringify({ text: src.value })
    }).then(function (r) { return r.ok ? r.json() : Promise.reject(r.status); })
      .then(function (d) { out.innerHTML = d.html; out.hidden = false; b.dataset.open = '1'; b.textContent = 'Hide preview'; })
      .catch(function () { b.textContent = 'Preview failed, try again'; });
  });
  document.addEventListener('change', function (e) {
    var s = e.target;
    if (s.matches('[data-img-preview]')) {
      var img = document.getElementById(s.getAttribute('data-img-preview')), o = s.options[s.selectedIndex];
      if (img) { if (o && o.dataset.url) { img.src = o.dataset.url; img.hidden = false; } else { img.hidden = true; img.removeAttribute('src'); } }
    }
  });
  document.addEventListener('input', function (e) {
    var t = e.target;
    if (t.matches('[data-color-for]')) { var f = document.getElementById(t.getAttribute('data-color-for')); if (f) f.value = t.value; }
    else if (t.form && t.id && /^#[0-9a-fA-F]{6}$/.test(t.value)) { var p = document.querySelector('[data-color-for="' + t.id + '"]'); if (p) p.value = t.value.toLowerCase(); }
  });
  document.addEventListener('focusin', function (e) { if (e.target.matches('.copy-src')) e.target.select(); });
})();
