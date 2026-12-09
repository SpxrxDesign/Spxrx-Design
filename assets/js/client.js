/* Espace client */
(function () {
  // Mobile : bouton ← pour revenir à la liste des demandes
  var back = document.querySelector('[data-show-list]');
  var inbox = document.querySelector('[data-inbox]');
  if (back && inbox) back.addEventListener('click', function () { inbox.classList.add('show-list'); });
})();

// Confirmation avant une action irréversible (ex. supprimer mon compte)
document.querySelectorAll('form[data-confirm]').forEach(function (f) {
  f.addEventListener('submit', function (e) { if (!window.confirm(f.getAttribute('data-confirm'))) e.preventDefault(); });
});

// Nouvelle demande : couleurs (jusqu'à 5) + récap de la commande en direct
(function () {
  var form = document.querySelector('[data-brief-form]');
  if (!form) return;

  // ── Couleurs ──
  var row = form.querySelector('[data-colors]');
  var add = row ? row.querySelector('[data-color-add]') : null;
  var slots = row ? Array.prototype.slice.call(row.querySelectorAll('[data-color-slot]')) : [];
  var syncAdd = function () {
    if (!add) return;
    add.hidden = slots.every(function (s) { return !s.hidden; });
  };
  slots.forEach(function (slot) {
    var input = slot.querySelector('input');
    var hex = slot.querySelector('[data-color-hex]');
    input.addEventListener('input', function () { hex.textContent = input.value.toUpperCase(); render(); });
    slot.querySelector('[data-color-remove]').addEventListener('click', function () {
      slot.hidden = true; input.disabled = true; syncAdd(); render();
      if (add && !add.hidden) add.focus();
    });
  });
  if (add) add.addEventListener('click', function () {
    var next = slots.filter(function (s) { return s.hidden; })[0];
    if (!next) return;
    var input = next.querySelector('input');
    next.hidden = false; input.disabled = false; syncAdd(); render();
    input.focus();
    try { input.click(); } catch (e) {}
  });
  syncAdd();

  // ── Récap ──
  var box = document.querySelector('[data-recap]');
  var list = box ? box.querySelector('[data-recap-list]') : null;
  if (!box) return;
  var L = {};
  try { L = JSON.parse(box.getAttribute('data-labels') || '{}'); } catch (e) {}
  var status = box.querySelector('[data-recap-status]');
  var fileInput = form.querySelector('input[type="file"]');
  var q = function (sel) { return form.querySelector(sel); };
  var checkedLabels = function (name) {
    return Array.prototype.slice.call(form.querySelectorAll('input[name="' + name + '[]"]:checked')).map(function (i) { return i.getAttribute('data-label') || i.value; });
  };
  var val = function (name) { var el = q('[name="' + name + '"]'); return el ? el.value.trim() : ''; };
  var short = function (s, n) { return s.length > n ? s.slice(0, n - 1) + '…' : s; };
  var key = ['types', 'message', 'text', 'colors', 'themes', 'formats'];

  function render() {
    if (!list) return;
    var rows = [];
    var packSel = q('select[name="pack"]');
    if (packSel) rows.push(['pack', packSel.value !== '0' ? packSel.options[packSel.selectedIndex].text : '', packSel.options[0].text]);
    rows.push(['types', checkedLabels('types').join(', ')]);
    var msg = val('message');
    rows.push(['message', msg.length >= 10 ? short(msg, 90) : '']);
    rows.push(['text', val('brief_text')]);
    var colors = slots.filter(function (s) { return !s.hidden; }).map(function (s) { return s.querySelector('input').value.toUpperCase(); });
    rows.push(['colors', colors.length || val('colors_note') ? { colors: colors, note: val('colors_note') } : '']);
    var themes = checkedLabels('themes');
    if (val('theme_note')) themes.push(val('theme_note'));
    rows.push(['themes', themes.join(', ')]);
    rows.push(['formats', checkedLabels('formats').join(', ')]);
    var links = val('links').split(/[\s,]+/).filter(function (l) { return /\.[a-z]{2,}/i.test(l); });
    rows.push(['links', links.length ? (L.nlinks || '{n}').replace('{n}', Math.min(links.length, 5)) : '', L.optional]);
    var files = fileInput && fileInput.files ? Array.prototype.slice.call(fileInput.files) : [];
    rows.push(['files', files.length ? (L.nfiles || '{n}').replace('{n}', files.length) + ' · ' + short(files.map(function (f) { return f.name; }).join(', '), 60) : '', L.optional]);
    rows.push(['deadline', val('deadline'), L.optional]);
    var ex = q('input[name="express"]');
    if (ex) rows.push(['express', ex.checked ? L.yes : '', L.optional]);

    list.innerHTML = '';
    var missing = [];
    rows.forEach(function (r) {
      var k = r[0], v = r[1], fallback = r[2];
      var div = document.createElement('div');
      var dt = document.createElement('dt'); dt.textContent = L[k] || k;
      var dd = document.createElement('dd');
      var empty = !v || (typeof v === 'object' && !v.colors.length && !v.note);
      if (empty) {
        dd.className = 'is-missing';
        dd.textContent = fallback || L.missing || '—';
        if (key.indexOf(k) !== -1) missing.push(L[k] || k);
      } else if (typeof v === 'object') {
        v.colors.forEach(function (c) { var s = document.createElement('span'); s.className = 'sw'; s.style.background = c; s.title = c; dd.appendChild(s); });
        if (v.note) dd.appendChild(document.createTextNode(v.colors.length ? ' ' + short(v.note, 50) : short(v.note, 60)));
      } else dd.textContent = v;
      div.appendChild(dt); div.appendChild(dd); list.appendChild(div);
    });
    if (files.length > 5) { status.textContent = L.toomany; status.className = 'recap-status'; }
    else if (missing.length) { status.textContent = (L.todo || '{list}').replace('{list}', missing.join(', ')); status.className = 'recap-status'; }
    else { status.textContent = L.ready; status.className = 'recap-status ok'; }
  }
  form.addEventListener('input', render);
  form.addEventListener('change', render);
  box.hidden = false;
  render();
})();

// Pack personnalisé envoyé : on vide le panier du site (gardé dans ce navigateur)
(function () {
  var form = document.querySelector('[data-brief-form]');
  if (!form || !form.querySelector('input[name^="custom_q"]')) return;
  form.addEventListener('submit', function () { try { localStorage.removeItem('spx-cart'); } catch (e) {} });
})();

/* Messages (flash) : bouton fermer, et les confirmations disparaissent seules */
document.addEventListener("click", function (e) { var b = e.target.closest("[data-flash-close]"); if (b) { var a = b.closest(".flash-global"); if (a) a.remove(); } });
setTimeout(function () { document.querySelectorAll(".flash-global.alert-success").forEach(function (a) { a.remove(); }); }, 8000);

/* Avis : texte sous les étoiles */
(function () {
  var hint = document.querySelector("[data-star-hint]"); if (!hint) return;
  var names = { 1: "Décevant", 2: "Moyen", 3: "Bien", 4: "Très bien", 5: "Excellent" };
  document.querySelectorAll(".stars-input input").forEach(function (i) {
    i.addEventListener("change", function () { hint.textContent = i.value + "/5 · " + names[i.value]; });
    if (i.checked) hint.textContent = i.value + "/5 · " + names[i.value];
  });
})();
