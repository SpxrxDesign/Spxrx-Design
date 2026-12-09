// SpxrxDesign — admin
(function () {
  var csrf = (document.querySelector('meta[name="csrf"]') || {}).content || '';

  // Confirmation avant suppression
  document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      if (!window.confirm(f.getAttribute('data-confirm'))) e.preventDefault();
    });
  });

  // Confirmation sur un bouton précis (plusieurs actions dans un même formulaire)
  document.querySelectorAll('button[data-confirm]').forEach(function (b) {
    b.addEventListener('click', function (e) {
      if (!window.confirm(b.getAttribute('data-confirm'))) e.preventDefault();
    });
  });

  // Statut de demande : enregistre dès qu'on change
  document.querySelectorAll('[data-autosubmit]').forEach(function (s) {
    s.addEventListener('change', function () { s.form.submit(); });
  });

  // Copier le contact
  document.querySelectorAll('[data-copy]').forEach(function (b) {
    b.addEventListener('click', function () {
      var txt = b.getAttribute('data-copy');
      var done = function () { var old = b.textContent; b.textContent = 'Copié !'; setTimeout(function () { b.textContent = old; }, 1500); };
      if (navigator.clipboard) navigator.clipboard.writeText(txt).then(done); else { window.prompt('Copie le contact :', txt); }
    });
  });

  // ─── Liste des projets : recherche + ordre ───
  var list = document.querySelector('[data-sortable]');
  var search = document.querySelector('[data-search]');
  var status = document.querySelector('[data-order-status]');

  if (search && list) {
    search.addEventListener('input', function () {
      var q = search.value.trim().toLowerCase();
      list.querySelectorAll('.proj').forEach(function (row) {
        row.hidden = q !== '' && row.getAttribute('data-title').indexOf(q) === -1;
      });
    });
  }

  if (list) {
    var dragged = null, timer = null;

    function refreshButtons() {
      var rows = list.querySelectorAll('.proj');
      rows.forEach(function (r, i) {
        r.querySelector('[data-move="-1"]').disabled = i === 0;
        r.querySelector('[data-move="1"]').disabled = i === rows.length - 1;
      });
    }

    function save() {
      clearTimeout(timer);
      timer = setTimeout(function () {
        var ids = Array.prototype.map.call(list.querySelectorAll('.proj'), function (r) { return r.getAttribute('data-id'); });
        var body = new URLSearchParams();
        body.append('csrf', csrf);
        body.append('order', JSON.stringify(ids));
        if (status) status.textContent = 'Enregistrement…';
        fetch(list.getAttribute('data-order-url'), { method: 'POST', body: body, credentials: 'same-origin', headers: { 'X-CSRF': csrf } })
          .then(function (r) { return r.json(); })
          .then(function (d) { if (status) status.textContent = d.ok ? 'Ordre enregistré.' : 'Erreur, recharge la page.'; })
          .catch(function () { if (status) status.textContent = 'Erreur, recharge la page.'; });
      }, 300);
    }

    list.addEventListener('click', function (e) {
      var btn = e.target.closest('[data-move]');
      if (!btn) return;
      var row = btn.closest('.proj');
      var dir = parseInt(btn.getAttribute('data-move'), 10);
      if (dir < 0 && row.previousElementSibling) list.insertBefore(row, row.previousElementSibling);
      else if (dir > 0 && row.nextElementSibling) list.insertBefore(row.nextElementSibling, row);
      refreshButtons();
      btn.focus();
      save();
    });

    list.addEventListener('dragstart', function (e) {
      dragged = e.target.closest('.proj');
      if (!dragged) return;
      dragged.classList.add('dragging');
      e.dataTransfer.effectAllowed = 'move';
      e.dataTransfer.setData('text/plain', dragged.getAttribute('data-id'));
    });
    list.addEventListener('dragover', function (e) {
      if (!dragged) return;
      e.preventDefault();
      var over = e.target.closest('.proj');
      list.querySelectorAll('.drop-target').forEach(function (r) { r.classList.remove('drop-target'); });
      if (over && over !== dragged) over.classList.add('drop-target');
    });
    list.addEventListener('drop', function (e) {
      if (!dragged) return;
      e.preventDefault();
      var over = e.target.closest('.proj');
      if (over && over !== dragged) {
        var rect = over.getBoundingClientRect();
        var after = e.clientY > rect.top + rect.height / 2;
        list.insertBefore(dragged, after ? over.nextElementSibling : over);
        save();
      }
    });
    list.addEventListener('dragend', function () {
      if (dragged) dragged.classList.remove('dragging');
      list.querySelectorAll('.drop-target').forEach(function (r) { r.classList.remove('drop-target'); });
      dragged = null;
      refreshButtons();
    });
    refreshButtons();
  }

  // ─── Upload d'images : glisser-déposer + aperçus (une zone par champ) ───
  document.querySelectorAll('[data-drop]').forEach(function (drop) {
    var input = drop.querySelector('[data-file]');
    var card = drop.closest('.card') || document;
    var previews = card.querySelector('[data-previews]');
    if (!input) return;
    var multiple = input.multiple;

    function showPreviews(files) {
      if (!previews) return;
      previews.innerHTML = '';
      Array.prototype.forEach.call(files, function (file) {
        if (!/^image\//.test(file.type)) return;
        var img = document.createElement('img');
        img.alt = file.name;
        img.src = URL.createObjectURL(file);
        previews.appendChild(img);
      });
    }

    input.addEventListener('change', function () { showPreviews(input.files); });
    ['dragenter', 'dragover'].forEach(function (ev) {
      drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.add('over'); });
    });
    ['dragleave', 'drop'].forEach(function (ev) {
      drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.remove('over'); });
    });
    drop.addEventListener('drop', function (e) {
      if (!e.dataTransfer || !e.dataTransfer.files.length) return;
      try {
        var dt = new DataTransfer();
        if (multiple) Array.prototype.forEach.call(input.files, function (f) { dt.items.add(f); });
        Array.prototype.forEach.call(e.dataTransfer.files, function (f, i) { if (multiple || i === 0) dt.items.add(f); });
        input.files = dt.files;
      } catch (err) { input.files = e.dataTransfer.files; }
      showPreviews(input.files);
    });
  });
})();

// Copier le lien de l'écran TV
(function () {
  var btn = document.querySelector('[data-copy]');
  var input = document.querySelector('[data-tv-url]');
  if (!btn || !input) return;
  btn.addEventListener('click', function () {
    var done = function () { var s = btn.querySelector('span'); s.textContent = 'Copié !'; setTimeout(function () { s.textContent = 'Copier'; }, 2000); };
    if (navigator.clipboard) navigator.clipboard.writeText(input.value).then(done, function () { input.select(); document.execCommand('copy'); done(); });
    else { input.select(); document.execCommand('copy'); done(); }
  });
})();

