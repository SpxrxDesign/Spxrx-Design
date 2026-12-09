// SpxrxDesign — messagerie en direct (client et admin)
(function () {
  var chat = document.querySelector('[data-chat]');
  if (!chat) return;

  var log = chat.querySelector('[data-log]');
  var form = chat.querySelector('[data-form]');
  var body = chat.querySelector('[data-body]');
  var fileInput = chat.querySelector('[data-file]');
  var chip = chat.querySelector('[data-file-chip]');
  var chipName = chat.querySelector('[data-file-name]');
  var errBox = chat.querySelector('[data-error]');
  var me = chat.getAttribute('data-me');
  var lastId = parseInt(chat.getAttribute('data-last'), 10) || 0;
  var pollUrl = chat.getAttribute('data-poll');
  var sendUrl = chat.getAttribute('data-send');
  var L = JSON.parse(chat.getAttribute('data-labels') || '{}');
  var sending = false, timer = null, delay = 4000;
  var FILE_ICON = '<svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/></svg>';

  function scrollDown(force) {
    var near = log.scrollHeight - log.scrollTop - log.clientHeight < 160;
    if (force || near) log.scrollTop = log.scrollHeight;
  }

  function esc(s) {
    var d = document.createElement('div'); d.textContent = s == null ? '' : s; return d.innerHTML;
  }

  function render(m) {
    if (log.querySelector('[data-id="' + m.id + '"]')) return;
    var empty = log.querySelector('[data-empty]'); if (empty) empty.remove();
    var mine = m.sender === me;
    var today = new Date().toISOString().slice(0, 10);
    var when = m.date === today ? m.time : m.date.slice(8, 10) + '/' + m.date.slice(5, 7) + ' ' + m.time;
    var who = mine ? (me === 'admin' && m.author ? m.author : L.you) : L.other;
    var html = '<div class="bubble"><span class="who">' + esc(who) + '</span>';
    if (m.body) html += '<p>' + esc(m.body).replace(/\n/g, '<br>') + '</p>';
    if (m.file) {
      html += m.file.image
        ? '<a class="att-img" href="' + esc(m.file.url) + '" target="_blank" rel="noopener"><img src="' + esc(m.file.url) + '" alt="' + esc(m.file.name) + '"></a>'
        : '<a class="att-file" href="' + esc(m.file.url) + '">' + FILE_ICON + '<span>' + esc(m.file.name) + '</span><small>' + esc(m.file.size) + '</small></a>';
    }
    html += '</div><span class="meta">' + esc(when) + (mine ? ' · <span data-state>' + esc(m.read ? L.seen : L.sent) + '</span>' : '') + '</span>';
    var row = document.createElement('div');
    row.className = 'bubble-row ' + (mine ? 'me' : 'them');
    row.setAttribute('data-id', m.id);
    row.innerHTML = html;
    log.insertBefore(row, document.getElementById('bas'));
    var img = row.querySelector('img'); if (img) img.addEventListener('load', function () { scrollDown(); });
    if (m.id > lastId) lastId = m.id;
  }

  function markRead(ids) {
    (ids || []).forEach(function (id) {
      var st = log.querySelector('.bubble-row.me[data-id="' + id + '"] [data-state]');
      if (st) st.textContent = L.seen;
    });
  }

  function poll() {
    clearTimeout(timer);
    fetch(pollUrl + (pollUrl.indexOf('?') > -1 ? '&' : '?') + 'apres=' + lastId, { credentials: 'same-origin', headers: { 'X-Requested-With': 'fetch' } })
      .then(function (r) { if (r.status === 401) { location.reload(); throw 0; } return r.json(); })
      .then(function (d) {
        if (d && d.ok) {
          var had = d.messages.length > 0;
          d.messages.forEach(render);
          markRead(d.read);
          if (had) { scrollDown(); delay = 3000; } else { delay = Math.min(delay + 1000, document.hidden ? 30000 : 8000); }
        }
      })
      .catch(function () { delay = 15000; })
      .finally(function () { timer = setTimeout(poll, delay); });
  }

  function showError(msg) {
    errBox.textContent = msg || L.error;
    errBox.hidden = false;
  }

  function clearFile() {
    fileInput.value = '';
    chip.hidden = true;
  }

  fileInput.addEventListener('change', function () {
    if (fileInput.files.length) { chipName.textContent = fileInput.files[0].name; chip.hidden = false; }
    else chip.hidden = true;
  });
  chat.querySelector('[data-file-clear]').addEventListener('click', clearFile);

  // Zone de texte qui grandit + Entrée pour envoyer
  function grow() { body.style.height = 'auto'; body.style.height = Math.min(body.scrollHeight, 200) + 'px'; }
  body.addEventListener('input', grow);
  body.addEventListener('keydown', function (e) {
    if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) { e.preventDefault(); form.requestSubmit ? form.requestSubmit() : form.dispatchEvent(new Event('submit', { cancelable: true })); }
  });

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    if (sending) return;
    if (!body.value.trim() && !fileInput.files.length) { body.focus(); return; }
    sending = true;
    errBox.hidden = true;
    form.classList.add('is-sending');
    fetch(sendUrl, { method: 'POST', body: new FormData(form), credentials: 'same-origin', headers: { 'X-Requested-With': 'fetch' } })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (d && d.ok) { body.value = ''; grow(); clearFile(); delay = 3000; poll(); setTimeout(function () { scrollDown(true); }, 300); }
        else showError(d && d.error);
      })
      .catch(function () { showError(); })
      .finally(function () { sending = false; form.classList.remove('is-sending'); body.focus(); });
  });

  document.addEventListener('visibilitychange', function () { if (!document.hidden) { delay = 3000; poll(); } });

  scrollDown(true);
  timer = setTimeout(poll, 3000);
})();
