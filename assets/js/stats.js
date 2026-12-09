/* Écran Stats (TV) — SpxrxDesign. Recharge les données toutes les 15 s, sans bibliothèque.
   Alterne toutes les 30 s entre « Site web » et « Discord » (si le bot a envoyé ses stats). Touches ← → ou clic pour changer. */
(function () {
  'use strict';
  var URL_DATA = document.body.getAttribute('data-url');
  var REFRESH = 15000;
  var nf = new Intl.NumberFormat('fr-FR');
  var last = null;        // données précédentes (pour les animations / la notification)
  var data = null;
  var $ = function (id) { return document.getElementById(id); };
  var k = function (name) { return document.querySelector('[data-k="' + name + '"]'); };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };

  // ─── Horloge ───
  function tickClock() {
    var d = new Date();
    $('clock').textContent = d.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' });
    $('date').textContent = d.toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long' });
  }
  tickClock(); setInterval(tickClock, 1000);

  // ─── Formats ───
  function dur(sec) {
    sec = Math.round(sec || 0);
    if (sec < 60) return sec + ' s';
    var m = Math.floor(sec / 60), s = sec % 60;
    return m + ' min' + (s ? ' ' + String(s).padStart(2, '0') + ' s' : '');
  }
  function mins(m) {
    m = Math.round(m || 0);
    if (m < 60) return m + ' min';
    var h = Math.floor(m / 60), r = m % 60;
    return h < 48 ? h + ' h' + (r ? ' ' + String(r).padStart(2, '0') : '') : Math.round(h / 24) + ' j';
  }
  function ago(iso) {
    var t = new Date(String(iso).replace(' ', 'T')).getTime();
    var s = Math.max(0, (Date.now() - t) / 1000);
    if (s < 60) return 'à l\'instant';
    if (s < 3600) return 'il y a ' + Math.floor(s / 60) + ' min';
    if (s < 86400) return 'il y a ' + Math.floor(s / 3600) + ' h';
    return 'il y a ' + Math.floor(s / 86400) + ' j';
  }
  function delta(now, before, label) {
    if (!before && !now) return '';
    if (!before) return '<span class="up">▲ nouveau</span> ' + label;
    var p = Math.round((now - before) / before * 100);
    if (p === 0) return '= ' + label;
    return (p > 0 ? '<span class="up">▲ +' : '<span class="down">▼ ') + p + ' %</span> ' + label;
  }
  function dayShort(iso) {
    var d = new Date(iso + 'T12:00:00');
    return d.toLocaleDateString('fr-FR', { day: 'numeric', month: 'short' }).replace('.', '');
  }

  // ─── Nombre qui « compte » jusqu'à sa nouvelle valeur ───
  function setNum(el, value) {
    if (!el) return;
    var from = parseInt(el.getAttribute('data-v') || '0', 10);
    el.setAttribute('data-v', value);
    if (from === value) { el.textContent = nf.format(value); return; }
    if (last) { el.classList.remove('bump'); void el.offsetWidth; el.classList.add('bump'); }
    var t0 = performance.now(), d = 900;
    (function step(t) {
      var p = Math.min(1, (t - t0) / d), e = 1 - Math.pow(1 - p, 3);
      el.textContent = nf.format(Math.round(from + (value - from) * e));
      if (p < 1) requestAnimationFrame(step);
    })(t0);
  }

  // ─── Graphique en barres (SVG) ───
  function niceMax(v) {
    if (v <= 4) return 4;
    var p = Math.pow(10, Math.floor(Math.log10(v))), n = v / p;
    return (n <= 1 ? 1 : n <= 2 ? 2 : n <= 5 ? 5 : 10) * p;
  }
  function bars(el, values, opts) {
    var W = el.clientWidth, H = el.clientHeight;
    if (!W || !H) return;
    var rem = parseFloat(getComputedStyle(document.documentElement).fontSize) || 16;
    var padL = 2.6 * rem, padB = 1.7 * rem, padT = 1.6 * rem;
    var cw = W - padL, ch = H - padB - padT;
    var max = niceMax(Math.max.apply(null, values.concat([1])));
    var n = values.length, slot = cw / n, gap = Math.max(2, slot * 0.18), bw = slot - gap, r = Math.min(4, bw / 2);
    var svg = '<svg viewBox="0 0 ' + W + ' ' + H + '" aria-hidden="true">';
    [0, 0.5, 1].forEach(function (f) {
      var y = padT + ch - ch * f;
      svg += '<line class="grid" x1="' + padL + '" x2="' + W + '" y1="' + y + '" y2="' + y + '"/>';
      svg += '<text class="axis" x="' + (padL - 0.6 * rem) + '" y="' + (y + 0.3 * rem) + '" text-anchor="end">' + nf.format(Math.round(max * f)) + '</text>';
    });
    var maxIdx = values.indexOf(Math.max.apply(null, values));
    values.forEach(function (v, i) {
      var h = v > 0 ? Math.max(3, ch * v / max) : 0, x = padL + i * slot + gap / 2, y = padT + ch - h;
      var cls = 'bar' + (opts.dim && opts.dim(i) ? ' dim' : '');
      if (h > 0) {
        var rr = Math.min(r, h);
        svg += '<path class="' + cls + '" d="M' + x + ',' + (y + h) + 'V' + (y + rr) + 'Q' + x + ',' + y + ' ' + (x + rr) + ',' + y +
          'H' + (x + bw - rr) + 'Q' + (x + bw) + ',' + y + ' ' + (x + bw) + ',' + (y + rr) + 'V' + (y + h) + 'Z"/>';
      }
      svg += '<rect class="hit" x="' + (padL + i * slot) + '" y="' + padT + '" width="' + slot + '" height="' + ch + '"><title>' + esc(opts.tip(i, v)) + '</title></rect>';
      // Étiquettes directes : le plus haut et le dernier (aujourd'hui / heure en cours)
      var labelIt = v > 0 && (i === maxIdx || i === opts.focus);
      if (labelIt) svg += '<text class="val' + (i === opts.focus && i !== maxIdx ? ' muted' : '') + '" x="' + (x + bw / 2) + '" y="' + (y - 0.45 * rem) + '" text-anchor="middle">' + nf.format(v) + '</text>';
      if (opts.xlabel(i)) svg += '<text class="axis" x="' + (x + bw / 2) + '" y="' + (H - 0.3 * rem) + '" text-anchor="middle">' + esc(opts.xlabel(i)) + '</text>';
    });
    el.innerHTML = svg + '</svg>';
  }

  function drawCharts() {
    if (!data) return;
    var daily = data.daily || [];
    bars($('chart-30'), daily.map(function (d) { return d.visitors; }), {
      focus: daily.length - 1,
      tip: function (i, v) { return dayShort(daily[i].day) + ' : ' + v + ' vue' + (v > 1 ? 's' : '') + ' (1 par personne), ' + daily[i].views + ' pages consultées'; },
      xlabel: function (i) { return i === daily.length - 1 ? 'auj.' : ((daily.length - 1 - i) % 7 === 0 ? dayShort(daily[i].day) : ''); }
    });
    var hours = data.hourly || [], now = data.hourNow;
    bars($('chart-24'), hours, {
      focus: now,
      dim: function (i) { return i !== now; },
      tip: function (i, v) { return i + ' h : ' + v + ' vue' + (v > 1 ? 's' : ''); },
      xlabel: function (i) { return i % 6 === 0 ? i + 'h' : (i === 23 ? '23h' : ''); }
    });
    var dc = data.discord;
    if (dc && view === 'discord') {
      var dd = dc.daily || [];
      bars($('chart-d30'), dd.map(function (x) { return x.messages; }), {
        focus: dd.length - 1,
        tip: function (i, v) { return dayShort(dd[i].day) + ' : ' + v + ' message' + (v > 1 ? 's' : '') + ', ' + dd[i].joins + ' arrivée' + (dd[i].joins > 1 ? 's' : ''); },
        xlabel: function (i) { return i === dd.length - 1 ? 'auj.' : ((dd.length - 1 - i) % 7 === 0 ? dayShort(dd[i].day) : ''); }
      });
      var dh = dc.hourly || [], dn = dc.hourNow;
      bars($('chart-d24'), dh, {
        focus: dn,
        dim: function (i) { return i !== dn; },
        tip: function (i, v) { return i + ' h : ' + v + ' message' + (v > 1 ? 's' : ''); },
        xlabel: function (i) { return i % 6 === 0 ? i + 'h' : (i === 23 ? '23h' : ''); }
      });
    }
  }

  // ─── Discord ───
  function ava(url, name) {
    return url ? '<img src="' + esc(url) + '" alt="" loading="lazy">' : '<span aria-hidden="true">' + esc(String(name || '?').charAt(0).toUpperCase()) + '</span>';
  }
  function renderDiscord(dc) {
    if (!dc) return;
    setNum(k('dVoice'), dc.voice || 0);
    k('dVoiceSub').textContent = dc.voice ? (dc.voiceChannels || []).slice(0, 2).map(function (c) { return c.label + ' (' + c.n + ')'; }).join(', ') : 'Personne en vocal';
    setNum(k('dMembers'), dc.members || 0);
    k('dMembersSub').textContent = dc.online != null ? nf.format(dc.online) + ' en ligne' : (dc.boosts ? dc.boosts + ' boost' + (dc.boosts > 1 ? 's' : '') + (dc.boostTier ? ' · niveau ' + dc.boostTier : '') : (dc.name || ''));
    setNum(k('dJoins'), dc.joins24 || 0);
    k('dJoinsSub').textContent = nf.format(dc.joins7 || 0) + ' sur 7 jours';
    setNum(k('dMsgs'), dc.messagesToday || 0);
    k('dMsgsSub').innerHTML = delta(dc.messagesToday || 0, dc.messagesYesterday || 0, 'vs hier');
    setNum(k('dTickets'), dc.tickets || 0);
    k('dTicketsSub').textContent = dc.waiting ? dc.waiting + ' attend' + (dc.waiting > 1 ? 'ent' : '') + ' une réponse' : 'Tout le monde a sa réponse';
    setNum(k('dVerified'), dc.verified || 0);
    k('dVerifiedSub').textContent = (dc.clients != null ? nf.format(dc.clients) + ' client' + (dc.clients > 1 ? 's' : '') : '') + (dc.warnings7 ? ' · ' + dc.warnings7 + ' avert. (7 j)' : '');
    var month = (dc.daily || []).reduce(function (a, x) { a.m += x.messages; a.j += x.joins; return a; }, { m: 0, j: 0 });
    k('dMonth').textContent = nf.format(month.m) + ' messages · ' + nf.format(month.j) + ' arrivées';
    k('dAge').textContent = dc.age > 300 ? 'bot muet depuis ' + mins(dc.age / 60) : 'en direct';

    var top = dc.top || [], el = $('d-top');
    if (!top.length) el.innerHTML = '<li class="empty">Pas encore d\'activité cette semaine</li>';
    else {
      var max = top[0].xp || 1;
      el.innerHTML = top.slice(0, 5).map(function (p, i) {
        return '<li><span class="rank">' + (i + 1) + '</span><span class="thumb">' + ava(p.avatar, p.name) + '</span>' +
          '<span class="name"><span>' + esc(p.name) + '</span><i style="width:' + (p.xp / max * 100) + '%"></i></span><span class="n">' + nf.format(p.xp) + ' XP</span></li>';
      }).join('');
    }
    var rec = dc.recent || [], re = $('d-recent');
    re.innerHTML = rec.length ? rec.slice(0, 6).map(function (m) {
      return '<li><span class="ic">' + ava(m.avatar, m.name) + '</span><span class="txt"><b>' + esc(m.name) + '</b> a rejoint le serveur</span><time>' + ago(new Date(m.at * 1000).toISOString()) + '</time></li>';
    }).join('') : '<li class="empty">Personne pour l\'instant</li>';
    var vc = dc.voiceChannels || [];
    if (vc.length) meters($('d-voice'), vc); else $('d-voice').innerHTML = '<li class="empty">Aucun salon vocal occupé</li>';
  }

  // ─── Alternance Site web / Discord ───
  var VIEW_MS = 30000;
  var view = 'site', viewTimer = null;
  document.documentElement.style.setProperty('--view-ms', VIEW_MS + 'ms');
  function hasDiscord() { return !!(data && data.discord); }
  function setView(v) {
    if (v === 'discord' && !hasDiscord()) v = 'site';
    view = v;
    $('tv').setAttribute('data-view', v);
    [].forEach.call(document.querySelectorAll('#views button'), function (b) {
      var on = b.getAttribute('data-view') === v;
      b.setAttribute('aria-selected', on ? 'true' : 'false');
      var bar = b.querySelector('i'); if (bar) { bar.style.animation = 'none'; void bar.offsetWidth; bar.style.animation = ''; }
    });
    requestAnimationFrame(drawCharts);
    clearTimeout(viewTimer);
    viewTimer = setTimeout(function () { setView(view === 'site' ? 'discord' : 'site'); }, VIEW_MS);
  }
  [].forEach.call(document.querySelectorAll('#views button'), function (b) {
    b.addEventListener('click', function () { setView(b.getAttribute('data-view')); });
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'ArrowLeft' || e.key === 'ArrowRight') setView(view === 'site' ? 'discord' : 'site');
  });

  // ─── Listes ───
  function meters(el, rows, total) {
    if (!rows || !rows.length) { el.innerHTML = '<li class="empty">Pas encore de données</li>'; return; }
    var max = Math.max.apply(null, rows.map(function (r) { return r.n; }));
    total = total || rows.reduce(function (a, r) { return a + r.n; }, 0);
    el.innerHTML = rows.map(function (r) {
      var pct = total ? Math.round(r.n / total * 100) : 0;
      return '<li><span class="l">' + esc(r.label) + '</span><span class="v">' + nf.format(r.n) + ' · ' + pct + ' %</span><span class="t"><i style="width:' + (max ? r.n / max * 100 : 0) + '%"></i></span></li>';
    }).join('');
  }
  function split(el, rows, caption) {
    if (!rows || !rows.length) { el.innerHTML = '<span class="cap">' + caption + '</span><span class="empty">Pas encore de données</span>'; return; }
    var total = rows.reduce(function (a, r) { return a + r.n; }, 0) || 1;
    var labels = { fr: 'Français', en: 'Anglais' };
    el.innerHTML = '<span class="cap">' + caption + '</span><div class="bar">' + rows.map(function (r) { return '<i style="flex-grow:' + r.n + '"></i>'; }).join('') + '</div>' +
      '<div class="legend">' + rows.map(function (r) { return '<span><s></s>' + esc(labels[r.label] || r.label) + ' <b>' + Math.round(r.n / total * 100) + ' %</b></span>'; }).join('') + '</div>';
  }
  function projects(rows) {
    var el = $('projects');
    if (!rows || !rows.length) { el.innerHTML = '<li class="empty">Aucun projet vu sur 30 jours</li>'; return; }
    var max = rows[0].views || 1;
    el.innerHTML = rows.slice(0, 4).map(function (p, i) {
      return '<li><span class="rank">' + (i + 1) + '</span><span class="thumb">' + (p.cover ? '<img src="' + esc(p.cover) + '" alt="">' : '') + '</span>' +
        '<span class="name"><span>' + esc(p.title) + '</span><i style="width:' + (p.views / max * 100) + '%"></i></span><span class="n">' + nf.format(p.views) + ' vues</span></li>';
    }).join('');
  }
  function feed(rows) {
    var el = $('feed');
    if (!rows || !rows.length) { el.innerHTML = '<li class="empty">Rien pour l\'instant</li>'; return; }
    var seen = last ? (last.feed || []).map(function (f) { return f.type + f.at + f.who; }) : null;
    var icon = { request: '✦', account: '＋', message: '✉', reply: '↩' };
    var text = function (f) {
      if (f.type === 'request') return '<b>' + esc(f.who) + '</b> a envoyé une demande' + (f.what ? ' <small>· ' + esc(f.what) + '</small>' : '');
      if (f.type === 'account') return '<b>' + esc(f.who) + '</b> a créé un compte';
      if (f.type === 'message') return '<b>' + esc(f.who) + '</b> a écrit un message';
      return 'Réponse envoyée à <b>' + esc(f.who) + '</b>';
    };
    el.innerHTML = rows.slice(0, 6).map(function (f) {
      var fresh = seen && seen.indexOf(f.type + f.at + f.who) === -1;
      return '<li class="' + f.type + (fresh ? ' fresh' : '') + '"><span class="ic" aria-hidden="true">' + icon[f.type] + '</span><span class="txt">' + text(f) + '</span><time>' + ago(f.at) + '</time></li>';
    }).join('');
  }
  function ticker(d) {
    var b = d.business || {};
    var conv = d.visitors30 ? (b.requests30 / d.visitors30 * 100) : 0;
    var items = [
      [nf.format(d.visitorsAll), 'vues depuis le ' + (d.since ? new Date(d.since + 'T12:00:00').toLocaleDateString('fr-FR', { day: 'numeric', month: 'long', year: 'numeric' }) : 'début')],
      [nf.format(d.viewsAll), 'pages consultées au total'],
      [nf.format(d.visitors30), 'vues sur 30 jours'],
      d.record ? [nf.format(d.record.n), 'vues : record du ' + new Date(d.record.day + 'T12:00:00').toLocaleDateString('fr-FR', { day: 'numeric', month: 'long' })] : null,
      [nf.format(b.users || 0), 'comptes clients vérifiés'],
      [nf.format(b.requestsAll || 0), 'demandes reçues au total'],
      [nf.format(b.done || 0), 'demandes terminées'],
      [conv.toLocaleString('fr-FR', { maximumFractionDigits: 1 }) + ' %', 'des visiteurs envoient une demande (30 j)'],
      [Math.round((d.today.bounce || 0) * 100) + ' %', 'repartent après 1 page aujourd\'hui'],
      [nf.format(b.messagesToday || 0), 'messages échangés aujourd\'hui']
    ].concat((d.requestTypes || []).slice(0, 3).map(function (t) { return [nf.format(t.n), 'demandes « ' + esc(t.label) + ' » (90 j)']; }))
      .concat((d.countries || []).length ? [[esc(d.countries[0].label), 'pays n°1 des visiteurs']] : []);
    var html = items.filter(Boolean).map(function (it) { return '<span><b>' + it[0] + '</b>' + it[1] + '</span>'; }).join('');
    var track = $('ticker');
    if (track.getAttribute('data-html') !== html) { track.innerHTML = html; track.setAttribute('data-html', html); }
  }

  // ─── Notification plein écran quand une demande arrive ───
  var toastTimer = null;
  function toast(who, what) {
    $('toast-t').textContent = who || 'Un client';
    $('toast-s').textContent = what || '';
    $('toast').hidden = false;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { $('toast').hidden = true; }, 9000);
  }
  $('toast').addEventListener('click', function () { $('toast').hidden = true; });

  // ─── Rendu complet ───
  function render(d) {
    var b = d.business || {};
    setNum(k('live'), d.live.count);
    var lp = d.live.pages || [];
    k('livePage').textContent = d.live.count ? 'Sur : ' + lp.map(function (p) { return p.label + (p.n > 1 ? ' (' + p.n + ')' : ''); }).slice(0, 3).join(', ') : 'Personne pour l\'instant';
    setNum(k('today'), d.today.visitors);
    k('todayDelta').innerHTML = delta(d.today.visitors, d.yesterdaySameTime, 'vs hier (même heure)');
    setNum(k('views'), d.today.views);
    k('avgTime').textContent = d.today.visitors ? 'Temps moyen : ' + dur(d.today.avg_time) : 'Hier : ' + nf.format(d.yesterday.views) + ' pages consultées';
    setNum(k('week'), d.visitors7);
    k('weekDelta').innerHTML = delta(d.visitors7, d.visitorsPrev7, 'vs 7 j d\'avant');
    setNum(k('open'), b.open);
    k('openSub').textContent = b.new ? b.new + ' nouvelle' + (b.new > 1 ? 's' : '') + ' à ouvrir' : (b.requestsToday ? b.requestsToday + ' reçue' + (b.requestsToday > 1 ? 's' : '') + ' aujourd\'hui' : 'Tout est traité');
    setNum(k('unread'), b.unread);
    k('respSub').textContent = b.responseMin ? 'Réponse moy. : ' + mins(b.responseMin) : (b.usersToday ? b.usersToday + ' compte(s) créé(s) aujourd\'hui' : 'Réponse moyenne : —');
    k('month').textContent = nf.format(d.visitors30) + ' vues · ' + nf.format(d.views30) + ' pages consultées';

    drawCharts();
    projects(d.topProjects);
    meters($('sources'), (d.sources || []).slice(0, 6));
    split($('devices'), d.devices, 'Appareils');
    meters($('browsers'), (d.browsers || []).slice(0, 3));
    split($('langs'), d.langs, 'Langue du site');
    feed(d.feed);
    ticker(d);
    renderDiscord(d.discord);
    var dbtn = document.querySelector('#views [data-view="discord"]');
    if (dbtn) { dbtn.disabled = !d.discord; dbtn.title = d.discord ? '' : 'Le bot n\'a pas encore envoyé de stats Discord'; }
    if (!viewTimer) setView('site');

    if (last && b.requestsAll > (last.business || {}).requestsAll) {
      var req = (d.feed || []).filter(function (f) { return f.type === 'request'; })[0];
      toast(req ? req.who : '', req && req.what ? req.what : 'vient d\'envoyer une demande');
    }
  }

  // ─── Chargement ───
  function status(ok, msg) {
    $('status').classList.toggle('off', !ok);
    $('status-t').textContent = ok ? 'En direct' : (msg || 'Connexion perdue…');
    $('status').title = ok ? '' : (msg || '');
  }
  function load() {
    fetch(URL_DATA, { cache: 'no-store', credentials: 'same-origin' })
      .then(function (r) {
        return r.text().then(function (txt) {
          var d = null; try { d = JSON.parse(txt); } catch (e) {}
          if (!r.ok || !d || d.error) throw new Error(d && d.error ? 'Erreur : ' + d.error : 'Erreur ' + r.status);
          return d;
        });
      })
      .then(function (d) { data = d; render(d); last = d; status(true); })
      .catch(function (e) { status(false, e && e.message ? e.message : ''); if (window.console) console.error(e); });
  }
  load(); setInterval(load, REFRESH);
  var rt = null;
  window.addEventListener('resize', function () { clearTimeout(rt); rt = setTimeout(drawCharts, 150); });

  // ─── Confort TV ───
  // Plein écran
  var fs = $('fs');
  fs.addEventListener('click', function () { (document.documentElement.requestFullscreen || function () {}).call(document.documentElement); });
  document.addEventListener('keydown', function (e) { if (e.key === 'f' || e.key === 'F') fs.click(); });
  // Écran toujours allumé (si le navigateur le permet)
  var lock = null;
  function wake() { if (navigator.wakeLock && document.visibilityState === 'visible') navigator.wakeLock.request('screen').then(function (l) { lock = l; }).catch(function () {}); }
  wake(); document.addEventListener('visibilitychange', wake);
  // Curseur caché quand la souris ne bouge pas
  var idleT = null;
  function awake() { document.body.classList.remove('idle'); clearTimeout(idleT); idleT = setTimeout(function () { document.body.classList.add('idle'); }, 3000); }
  document.addEventListener('mousemove', awake); awake();
  // Anti-marquage des écrans : tout bouge de quelques pixels chaque minute
  var shifts = [[0, 0], [2, 1], [-1, 2], [1, -2], [-2, -1]], si = 0;
  setInterval(function () { si = (si + 1) % shifts.length; $('tv').style.transform = 'translate(' + shifts[si][0] + 'px,' + shifts[si][1] + 'px)'; }, 60000);
  // Rechargement complet toutes les 6 h (mises à jour du site, mémoire)
  setTimeout(function () { location.reload(); }, 6 * 3600 * 1000);
})();
