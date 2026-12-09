// SpxrxDesign — petits comportements du site
(function () {
  // Menu mobile
  var toggle = document.querySelector('.nav-toggle');
  var nav = document.getElementById('nav');
  if (toggle && nav) {
    toggle.addEventListener('click', function () {
      var open = nav.classList.toggle('open');
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      toggle.setAttribute('aria-label', toggle.getAttribute(open ? 'data-close-label' : 'data-open-label'));
      document.body.style.overflow = open ? 'hidden' : '';
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && nav.classList.contains('open')) { toggle.click(); toggle.focus(); }
    });
    window.addEventListener('resize', function () {
      if (window.innerWidth > 1080 && nav.classList.contains('open')) toggle.click();
    });
  }

  // En-tête : ombre une fois qu'on a défilé
  var header = document.querySelector('[data-header]');
  if (header) {
    var onScroll = function () { header.classList.toggle('scrolled', window.scrollY > 8); };
    onScroll(); window.addEventListener('scroll', onScroll, { passive: true });
  }

  // Apparition au défilement (désactivée si « réduire les animations »)
  var reveals = document.querySelectorAll('.reveal');
  var still = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (!('IntersectionObserver' in window) || still) {
    reveals.forEach(function (el) { el.classList.add('in'); });
  } else {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); } });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
    reveals.forEach(function (el) { io.observe(el); });
  }

  // Sélecteur de langue
  var lang = document.querySelector('[data-lang]');
  if (lang) {
    var btn = lang.querySelector('.lang-btn');
    var menu = lang.querySelector('.lang-menu');
    var setOpen = function (open) {
      menu.hidden = !open;
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (open) { var cur = menu.querySelector('a.on') || menu.querySelector('a'); if (cur) cur.focus(); }
    };
    btn.addEventListener('click', function () { setOpen(menu.hidden); });
    document.addEventListener('click', function (e) { if (!menu.hidden && !lang.contains(e.target)) setOpen(false); });
    document.addEventListener('keydown', function (e) {
      if (menu.hidden) return;
      if (e.key === 'Escape') { setOpen(false); btn.focus(); }
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        var links = Array.prototype.slice.call(menu.querySelectorAll('a'));
        var i = links.indexOf(document.activeElement);
        var next = e.key === 'ArrowDown' ? (i + 1) % links.length : (i - 1 + links.length) % links.length;
        links[next].focus();
        e.preventDefault();
      }
    });
  }

  // Filtres de la page Projets
  var filters = document.querySelector('[data-filters]');
  var grid = document.querySelector('[data-grid]');
  if (filters && grid) {
    filters.addEventListener('click', function (e) {
      var btn = e.target.closest('button[data-filter]');
      if (!btn) return;
      var cat = btn.getAttribute('data-filter');
      filters.querySelectorAll('button').forEach(function (b) {
        b.setAttribute('aria-pressed', b === btn ? 'true' : 'false');
      });
      grid.querySelectorAll('.tile').forEach(function (t) {
        t.hidden = !(cat === '*' || t.getAttribute('data-cat') === cat);
      });
    });
  }

  // Réalisations : agrandir en plein écran (flèches, Échap, glisser sur mobile)
  var works = document.querySelector('[data-lightbox]');
  if (works) {
    var links = Array.prototype.slice.call(works.querySelectorAll('a.work'));
    var lang = document.documentElement.lang === 'en';
    var box = document.createElement('div');
    box.className = 'lightbox'; box.hidden = true;
    box.setAttribute('role', 'dialog'); box.setAttribute('aria-modal', 'true');
    box.innerHTML = '<img alt=""><button type="button" class="lb-close" aria-label="' + (lang ? 'Close' : 'Fermer') + '">✕</button>' +
      '<button type="button" class="lb-prev" aria-label="' + (lang ? 'Previous' : 'Précédent') + '">‹</button>' +
      '<button type="button" class="lb-next" aria-label="' + (lang ? 'Next' : 'Suivant') + '">›</button><div class="lb-count"></div>';
    document.body.appendChild(box);
    var big = box.querySelector('img'), count = box.querySelector('.lb-count'), cur = 0, opener = null;
    var show = function (i) {
      cur = (i + links.length) % links.length;
      var im = links[cur].querySelector('img');
      big.src = links[cur].href; big.alt = im ? im.alt : '';
      count.textContent = (cur + 1) + ' / ' + links.length;
    };
    var open = function (i) { opener = document.activeElement; show(i); box.hidden = false; document.body.style.overflow = 'hidden'; box.querySelector('.lb-close').focus(); };
    var close = function () { box.hidden = true; document.body.style.overflow = ''; if (opener) opener.focus(); };
    var single = links.length < 2;
    box.querySelector('.lb-prev').hidden = single; box.querySelector('.lb-next').hidden = single;
    links.forEach(function (a, i) { a.addEventListener('click', function (e) { e.preventDefault(); open(i); }); });
    box.querySelector('.lb-close').addEventListener('click', close);
    box.querySelector('.lb-prev').addEventListener('click', function () { show(cur - 1); });
    box.querySelector('.lb-next').addEventListener('click', function () { show(cur + 1); });
    box.addEventListener('click', function (e) { if (e.target === box) close(); });
    document.addEventListener('keydown', function (e) {
      if (box.hidden) return;
      if (e.key === 'Escape') close();
      else if (e.key === 'ArrowLeft') show(cur - 1);
      else if (e.key === 'ArrowRight') show(cur + 1);
      else if (e.key === 'Tab') {
        var f = Array.prototype.filter.call(box.querySelectorAll('button'), function (b) { return !b.hidden; });
        var k = f.indexOf(document.activeElement);
        e.preventDefault(); f[(k + (e.shiftKey ? -1 : 1) + f.length) % f.length].focus();
      }
    });
    var x0 = null;
    box.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
    box.addEventListener('touchend', function (e) {
      if (x0 === null) return;
      var dx = e.changedTouches[0].clientX - x0; x0 = null;
      if (Math.abs(dx) > 50 && !single) show(cur + (dx < 0 ? 1 : -1));
    });
  }

  // Stats : signe de vie toutes les 30 s tant que l'onglet est visible (compteur « en ligne »)
  (function () {
    var lang = (location.pathname.split('/')[1] || 'fr');
    var url = '/' + lang + '/Stats/Ping';
    var send = function () {
      if (document.visibilityState !== 'visible' || !document.cookie.split(';').some(function(c) { return c.trim() === 'spx_privacy=analytics'; }) || navigator.doNotTrack === '1' || navigator.globalPrivacyControl === true) return;
      var body = new FormData(); body.append('p', location.pathname);
      if (navigator.sendBeacon) navigator.sendBeacon(url, body);
      else fetch(url, { method: 'POST', body: body, keepalive: true }).catch(function () {});
    };
    setInterval(send, 30000);
    document.addEventListener('visibilitychange', send);
  })();

  // Espace client (mobile) : bouton ← pour revenir à la liste des demandes
  var back = document.querySelector('[data-show-list]');
  var espace = document.querySelector('.espace');
  if (back && espace) back.addEventListener('click', function (e) { e.preventDefault(); espace.classList.add('show-list'); });
  // Avant / après (page projet) : le curseur déplace la séparation
  document.querySelectorAll('[data-ba]').forEach(function (ba) {
    var r = ba.querySelector('input[type=range]');
    if (!r) return;
    var set = function () { ba.style.setProperty('--pos', r.value + '%'); };
    r.addEventListener('input', set); set();
  });
})();

/* ---------- Connexion : afficher le mot de passe + état d'envoi ---------- */
(function () {
  document.querySelectorAll('[data-pw-toggle]').forEach(function (b) {
    var input = b.parentNode.querySelector('input');
    b.addEventListener('click', function () {
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      b.classList.toggle('is-on', show);
      b.setAttribute('aria-label', show ? b.dataset.hide : b.dataset.show);
    });
  });
  document.querySelectorAll('[data-auth-form]').forEach(function (f) {
    f.addEventListener('submit', function () {
      var btn = f.querySelector('[data-loading]');
      if (!btn) return;
      setTimeout(function () { btn.disabled = true; btn.classList.add('is-loading'); btn.firstChild.textContent = btn.dataset.loading; }, 0);
    });
  });
})();

/* ---------- Simulateur de forfait (Services) — logique et seuils de SpxrxDesign ---------- */
(function () {
  var root = document.querySelector('[data-sim]');
  if (!root) return;
  var cfg;
  try { cfg = JSON.parse(root.getAttribute('data-config')); } catch (e) { return; }
  var T = cfg.txt, P = cfg.packs;
  var form = root.querySelector('[data-sim-form]');
  var diag = root.querySelector('[data-sim-diag]');
  var top = root.querySelector('[data-sim-top]');
  var cta = root.querySelector('[data-sim-cta]');
  var fill = function (s, o) { return String(s).replace(/\{(\w+)\}/g, function (m, k) { return o[k] !== undefined ? o[k] : m; }); };
  var esc = function (s) { var d = document.createElement('div'); d.textContent = s; return d.innerHTML; };
  var radio = function (n) { var el = form.querySelector('input[name="' + n + '"]:checked'); return el ? el.value : ''; };
  var num = function (id, min, max) { var v = parseInt(document.getElementById(id).value, 10); if (isNaN(v)) v = min; return Math.max(min, Math.min(max, v)); };

  // Curseur ↔ champ chiffré
  form.querySelectorAll('[data-sync]').forEach(function (el) {
    el.addEventListener('input', function () {
      var other = document.getElementById(el.getAttribute('data-sync'));
      var v = parseInt(el.value, 10);
      if (!isNaN(v) && !(el.type === 'number' && other.type === 'range' && v > +other.max)) other.value = Math.max(+other.min, Math.min(+other.max, v));
      else if (!isNaN(v)) other.value = other.max;
      run();
    });
    el.addEventListener('change', function () {
      if (el.type === 'number') { var v = parseInt(el.value, 10); el.value = isNaN(v) ? el.min : Math.max(+el.min, Math.min(+el.max, v)); }
    });
  });

  // Vues : curseur progressif (logarithmique) de 50 à 500 000, précis en bas de l'échelle
  var VMIN = 50, VMAX = 500000, vN = document.getElementById('sim-views-n'), vR = document.getElementById('sim-views');
  var toViews = function (r) {
    var v = VMIN * Math.pow(VMAX / VMIN, r / 1000);
    var mag = Math.pow(10, Math.max(0, Math.floor(Math.log10(v)) - 1)); // 2 chiffres significatifs : 1 200, 45 000…
    return Math.max(VMIN, Math.min(VMAX, Math.round(v / mag) * mag));
  };
  var toRange = function (v) { return Math.round(1000 * Math.log(Math.max(VMIN, Math.min(VMAX, v)) / VMIN) / Math.log(VMAX / VMIN)); };
  if (vN && vR) {
    vR.value = toRange(parseInt(vN.value, 10) || VMIN);
    vR.addEventListener('input', function () { vN.value = toViews(+vR.value); run(); });
    vN.addEventListener('input', function () { var v = parseInt(vN.value, 10); if (!isNaN(v)) vR.value = toRange(v); run(); });
    vN.addEventListener('change', function () { var v = parseInt(vN.value, 10); vN.value = isNaN(v) ? VMIN : Math.max(VMIN, Math.min(VMAX, v)); vR.value = toRange(+vN.value); run(); });
    vR.setAttribute('aria-valuetext', vN.value);
  }

  // Membres : curseur progressif de 1 à 500, tout au bout = plus de 500 (offre personnalisée)
  var MMAX = 500, mN = document.getElementById('sim-members-n'), mR = document.getElementById('sim-members');
  var toMembers = function (r) { return r >= 1000 ? MMAX + 1 : Math.max(1, Math.min(MMAX, Math.round(Math.pow(MMAX, r / 999)))); };
  var toMRange = function (m) { return m > MMAX ? 1000 : Math.min(999, Math.round(999 * Math.log(Math.max(1, m)) / Math.log(MMAX))); };
  if (mN && mR) {
    mR.value = toMRange(parseInt(mN.value, 10) || 1);
    mR.addEventListener('input', function () { mN.value = toMembers(+mR.value); run(); });
    mN.addEventListener('input', function () { var m = parseInt(mN.value, 10); if (!isNaN(m)) mR.value = toMRange(m); run(); });
    mN.addEventListener('change', function () { var m = parseInt(mN.value, 10); mN.value = isNaN(m) || m < 1 ? 1 : m; mR.value = toMRange(+mN.value); run(); });
  }

  // Prix réglé dans l'admin : « 25 € » → avec l'express, on applique le % au nombre trouvé
  function price(raw, express) {
    raw = (raw || '').trim();
    if (!raw) return T.quote;
    if (!express || !cfg.express) return fill(T.from, { price: raw });
    var m = raw.match(/\d+(?:[.,]\d+)?/);
    if (!m) return fill(T.from, { price: fill(T.plus_pct, { price: raw, pct: cfg.express }) });
    var n = parseFloat(m[0].replace(',', '.')) * (1 + cfg.express / 100);
    var out = Math.round(n).toString();
    return fill(T.from, { price: raw.replace(m[0], out) });
  }

  function run() {
    if (mR) mR.setAttribute('aria-valuetext', +mN.value > MMAX ? MMAX + '+' : mN.value);
    if (vR) vR.setAttribute('aria-valuetext', Number(vN.value || 0).toLocaleString(document.documentElement.lang || 'fr'));
    var type = radio('projectType'), identity = radio('identityState');
    var members = num('sim-members-n', 1, 99999), views = num('sim-views-n', 50, 500000);
    var platforms = form.querySelectorAll('input[name="platforms"]:checked').length;
    var exEl = form.querySelector('input[name="express"]');
    var express = !!(exEl && exEl.checked);

    var issues = [];
    if (identity === 'homemade') issues.push(T.issue_homemade);
    else if (identity === 'outdated') issues.push(T.issue_outdated);
    else if (identity === 'none') issues.push(T.issue_none);
    if (platforms >= 3 || identity === 'improved') issues.push(T.issue_harmony);
    if (members >= 4 && type === 'esport') issues.push(T.issue_roster);

    // Paliers : membres 1 → Essentiel, 10 → Pro, 20 → Identité complète ; vues 50 → Essentiel, 1 000 → Pro, 10 000 → Identité complète ;
    // réseaux 1 → Essentiel, 2 → Pro, 3 et plus → Identité complète. Le palier le plus haut l'emporte.
    var tierM = members >= 20 ? 3 : members >= 10 ? 2 : 1;
    var tierV = views >= 10000 ? 3 : views >= 1000 ? 2 : 1;
    var tierR = platforms >= 3 ? 3 : platforms === 2 ? 2 : 1;
    var reco = Math.max(tierM, tierV, tierR);

    var order = reco === 1 ? [[1, T.b_reco], [2, T.b_alt], [3, T.b_full]]
              : reco === 2 ? [[2, T.b_best], [3, T.b_high], [1, T.b_light]]
              : [[3, T.b_reco], [2, T.b_alt], [1, T.b_flash]];

    var issuesTxt = issues.length ? fill(T.issues, { list: issues.join(T.and) }) : T.no_issue;
    var why = fill(T['why_' + reco], { name: '<strong>' + esc(P[reco].name) + '</strong>' });
    // La phrase « Pourquoi ce forfait » : les critères qui ont décidé du palier
    var fmt = function (n) { return Number(n).toLocaleString(document.documentElement.lang || 'fr'); };
    var reasons = [];
    if (reco > 1) {
      if (tierM === reco) reasons.push(fill(T.r_members, { n: fmt(members) }));
      if (tierV === reco) reasons.push(fill(T.r_views, { n: fmt(views) }));
      if (tierR === reco) reasons.push(fill(T.r_nets, { n: platforms }));
    }
    var reasonTxt = fill(T.reason, { list: reasons.length ? reasons.join(T.r_and) : T.r_min });
    diag.innerHTML = '<span class="sim-why">' + esc(reasonTxt) + '</span>' + esc(issuesTxt) + '<br><br>' + why + ' ' + esc(T.outro);
    // Réponses envoyées avec la commande (brief)
    var nets = Array.prototype.map.call(form.querySelectorAll('input[name="platforms"]:checked'), function (c) { return c.value; });
    var simQ = '&sim=1&st=' + encodeURIComponent(type) + '&si=' + encodeURIComponent(identity) + '&sn=' + encodeURIComponent(nets.join('|'))
      + '&sm=' + members + '&sv=' + views + (express ? '&express=1' : '');

    top.innerHTML = '';
    order.forEach(function (o, k) {
      var p = P[o[0]];
      var li = document.createElement('li');
      var a = document.createElement('a');
      a.className = 'sim-pack' + (k === 0 ? ' primary' : '');
      a.href = cfg.contact + '?forfait=' + o[0] + simQ;
      var desc = (p.items || []).join(' · ') + (express && cfg.express ? (p.items && p.items.length ? ' · ' : '') + T.express_inc : '');
      a.innerHTML = '<h3>' + esc(p.name) + '</h3><span class="sim-badge">' + esc(o[1]) + '</span>'
        + '<p>' + esc(desc) + '</p><span class="sim-price">' + esc(price(p.price, express)) + '</span>';
      a.setAttribute('aria-label', p.name + ' — ' + o[1] + ' — ' + price(p.price, express));
      li.appendChild(a); top.appendChild(li);
    });
    // Forfait Streameur : proposé en plus aux streamers et créateurs
    if (type === 'streamer' && P[4]) {
      var s4 = P[4], li4 = document.createElement('li'), a4 = document.createElement('a');
      a4.className = 'sim-pack'; a4.href = cfg.contact + '?forfait=4' + simQ;
      a4.innerHTML = '<h3>' + esc(s4.name) + '</h3><span class="sim-badge">' + esc(T.b_streamer) + '</span><p>' + esc((s4.items || []).join(' · ')) + '</p><span class="sim-price">' + esc(price(s4.price, express)) + '</span>';
      li4.appendChild(a4); top.insertBefore(li4, top.children[1] || null);
    }
    cta.href = cfg.contact + '?forfait=' + reco + simQ;
    cta.textContent = fill(T.cta, { name: P[reco].name });
    // Plus de 500 membres : offre personnalisée, sur devis
    if (members > 500) {
      diag.innerHTML = esc(issuesTxt) + '<br><br>' + esc(T.custom_why);
      var li = document.createElement('li'), c = document.createElement('a');
      c.className = 'sim-pack primary'; c.href = T.contact_custom + simQ;
      c.innerHTML = '<h3>' + esc(T.custom_t) + '</h3><span class="sim-badge">' + esc(T.custom_badge) + '</span><p>' + esc(T.custom_d) + '</p><span class="sim-price">' + esc(T.quote) + '</span>';
      li.appendChild(c); top.insertBefore(li, top.firstChild);
      top.querySelectorAll('.sim-pack').forEach(function (x, k) { if (k > 0) x.classList.remove('primary'); });
      cta.href = T.contact_custom + simQ;
      cta.textContent = T.custom_cta;
    }
  }

  form.addEventListener('change', run);
  form.addEventListener('input', function (e) { if (!e.target.hasAttribute('data-sync') && !e.target.hasAttribute('data-views-n') && !e.target.hasAttribute('data-views-r') && !e.target.hasAttribute('data-members-n') && !e.target.hasAttribute('data-members-r')) run(); });
  root.hidden = false;
  run();
})();

/* ---------- Démo « un mois avec moi » (Me recruter) : onglets ---------- */
(function () {
  document.querySelectorAll('[data-demo]').forEach(function (box) {
    var tabs = Array.prototype.slice.call(box.querySelectorAll('[role="tab"]'));
    var pick = function (tab) {
      tabs.forEach(function (t) {
        var on = t === tab;
        t.setAttribute('aria-selected', on ? 'true' : 'false');
        t.tabIndex = on ? 0 : -1;
        document.getElementById(t.getAttribute('aria-controls')).hidden = !on;
      });
    };
    tabs.forEach(function (t, i) {
      t.addEventListener('click', function () { pick(t); });
      t.addEventListener('keydown', function (e) {
        var d = e.key === 'ArrowRight' ? 1 : e.key === 'ArrowLeft' ? -1 : 0;
        if (!d) return;
        var n = tabs[(i + d + tabs.length) % tabs.length]; pick(n); n.focus(); e.preventDefault();
      });
    });
  });
})();

/* ---------- Panier (header) + « Compose ton pack » (Services) : un seul panier, gardé dans ce navigateur ---------- */
(function () {
  var conf = document.getElementById('cart-config');
  if (!conf) return;
  var C;
  try { C = JSON.parse(conf.textContent); } catch (e) { return; }
  var T = C.txt, KEY = 'spx-cart';
  var state = { q: {}, o: { source: false, express: false, retouches: 0 } };
  try { var saved = JSON.parse(localStorage.getItem(KEY) || 'null'); if (saved && saved.q) { state.q = saved.q; state.o = Object.assign(state.o, saved.o || {}); } } catch (e) {}
  var items = {}; C.items.forEach(function (it) { items[it.key] = it; });
  Object.keys(state.q).forEach(function (k) { if (!items[k] || !(state.q[k] > 0)) delete state.q[k]; else state.q[k] = Math.min(20, Math.floor(state.q[k])); });
  if (!C.express) state.o.express = false;

  var fill = function (s, o) { return String(s).replace(/\{(\w+)\}/g, function (m, k) { return o[k] !== undefined ? o[k] : m; }); };
  var esc = function (s) { var d = document.createElement('div'); d.textContent = s; return d.innerHTML; };
  var money = function (v) {
    var dec = Math.abs(v - Math.round(v)) < 0.005 ? 0 : 2;
    return v.toLocaleString(C.lang === 'en' ? 'en-GB' : 'fr-FR', { minimumFractionDigits: dec, maximumFractionDigits: dec }) + ' ' + C.cur;
  };
  var tiers = Object.keys(C.remises).map(Number).sort(function (a, b) { return a - b; });
  var maxTier = tiers[tiers.length - 1];
  var pctFor = function (n) { return n < 1 ? 0 : C.remises[Math.min(n, maxTier)] || 0; };
  var save = function () { try { localStorage.setItem(KEY, JSON.stringify(state)); } catch (e) {} };

  // Même calcul que Configurator::compute (le serveur recalcule de toute façon)
  function compute() {
    var lines = [], count = 0, sub = 0, unknown = false, q = '';
    C.items.forEach(function (it) {
      var n = state.q[it.key] || 0;
      if (!n) return;
      count += n; q += '&q[' + it.key + ']=' + n;
      if (it.unit === null) unknown = true; else sub += it.unit * n;
      lines.push({ key: it.key, label: it.label, qty: n, total: it.unit === null ? null : it.unit * n });
    });
    var pct = pctFor(count), off = Math.round(sub * pct) / 100, after = sub - off, total = after, extra = [];
    if (count) {
      if (state.o.source) { q += '&o[source]=1'; if (C.source === null) unknown = true; else total += C.source; extra.push([T.source, C.source]); }
      if (state.o.retouches) { q += '&o[retouches]=' + state.o.retouches; if (C.retouche === null) unknown = true; else total += C.retouche * state.o.retouches; extra.push([T.retouches + ' × ' + state.o.retouches, C.retouche === null ? null : C.retouche * state.o.retouches]); }
      if (state.o.express && C.express) { q += '&o[express]=1'; var ex = Math.round(after * C.express) / 100; total += ex; extra.push([T.express + ' (+' + C.express + ' %)', ex]); }
    }
    var nextTier = tiers.filter(function (n) { return n > count && C.remises[n] > pct; })[0];
    return { lines: lines, count: count, sub: sub, pct: pct, off: off, total: total, extra: extra, unknown: unknown,
      hint: count ? (nextTier ? fill(T.next, { n: nextTier - count, p: C.remises[nextTier] }) : (pct ? fill(T.max, { p: pct }) : '')) : '',
      href: C.contact + '?pack=perso' + q };
  }

  function sumHtml(r) {
    if (!r.count) return '<p class="cart-empty">' + esc(T.empty) + '</p>';
    return '<dl class="cart-sum">'
      + '<div><dt>' + esc(T.initial) + ' <small>' + esc(fill(T.count, { n: r.count })) + '</small></dt><dd>' + money(r.sub) + '</dd></div>'
      + (r.pct ? '<div class="cart-off"><dt>' + esc(fill(T.off, { n: r.count, p: r.pct })) + '</dt><dd>−' + money(r.off) + '</dd></div>' : '')
      + r.extra.map(function (e) { return '<div><dt>+ ' + esc(e[0]) + '</dt><dd>' + (e[1] === null ? esc(T.quote) : money(e[1])) + '</dd></div>'; }).join('')
      + (r.pct ? '<div class="cart-saved"><dt>' + esc(T.saved) + '</dt><dd>' + money(r.off) + '</dd></div>' : '')
      + '<div class="cart-total"><dt>' + esc(T.total) + '</dt><dd>' + money(r.total) + '</dd></div></dl>'
      + (r.unknown ? '<p class="cart-note">' + esc(T.plus_quote) + '</p>' : '') + (r.hint ? '<p class="cart-hint">' + esc(r.hint) + '</p>' : '');
  }

  var setQty = function (key, n) {
    n = Math.max(0, Math.min(key === 'retouches' ? 10 : 20, n));
    if (key === 'retouches') state.o.retouches = n; else if (n) state.q[key] = n; else delete state.q[key];
    save(); render();
  };
  var getQty = function (key) { return key === 'retouches' ? state.o.retouches : state.q[key] || 0; };

  // ── Rendu partout : pastille du header, panneau, section Services ──
  var badge = document.querySelector('[data-cart-count]'), openBtn = document.querySelector('[data-cart-open]');
  var drawer = document.querySelector('[data-cart-drawer]'), backdrop = document.querySelector('[data-cart-backdrop]');
  var linesBox = drawer ? drawer.querySelector('[data-cart-lines]') : null;
  var live = document.querySelector('[data-cart-live]');
  var section = document.querySelector('[data-cfg]');

  function render() {
    var r = compute();
    if (badge) { badge.textContent = r.count; badge.hidden = !r.count; }
    if (openBtn) openBtn.setAttribute('aria-label', r.count ? fill(T.cart_n, { n: r.count }) : T.cart_0);
    document.querySelectorAll('[data-cart-sum]').forEach(function (el) { el.innerHTML = sumHtml(r); });
    document.querySelectorAll('[data-cart-cta]').forEach(function (a) {
      if (r.count) { a.removeAttribute('aria-disabled'); a.href = r.href; a.tabIndex = 0; }
      else { a.setAttribute('aria-disabled', 'true'); a.href = C.contact; a.tabIndex = -1; }
    });
    if (linesBox) {
      linesBox.innerHTML = r.lines.map(function (l) {
        return '<li class="cd-line"><span class="cd-name">' + esc(l.label) + '<small>' + (l.total === null ? esc(T.quote) : money(l.total)) + '</small></span>'
          + '<span class="qty"><button type="button" data-cd="' + l.key + '" data-d="-1" aria-label="' + esc(fill(T.minus, { name: l.label })) + '">−</button><output>' + l.qty + '</output>'
          + '<button type="button" data-cd="' + l.key + '" data-d="1" aria-label="' + esc(fill(T.plus, { name: l.label })) + '"' + (l.qty >= 20 ? ' disabled' : '') + '>+</button></span></li>';
      }).join('');
    }
    var clear = drawer ? drawer.querySelector('[data-cart-clear]') : null;
    if (clear) clear.hidden = !r.count;
    if (section) {
      section.querySelectorAll('[data-item]').forEach(function (row) {
        var k = row.getAttribute('data-item'), n = getQty(k), max = k === 'retouches' ? 10 : 20;
        row.querySelector('[data-qty]').textContent = n;
        row.classList.toggle('on', n > 0);
        row.querySelector('[data-minus]').disabled = n === 0;
        row.querySelector('[data-plus]').disabled = n >= max;
      });
      section.querySelectorAll('[data-opt]').forEach(function (el) { el.checked = !!state.o[el.getAttribute('data-opt')]; });
      section.querySelectorAll('[data-tier]').forEach(function (li) {
        var n = +li.getAttribute('data-tier');
        li.classList.toggle('on', r.count > 0 && (r.count === n || (n === maxTier && r.count > maxTier)));
      });
    }
  }

  // Ouvrir / fermer le panneau
  var lastFocus = null;
  function openDrawer() {
    if (!drawer) return;
    lastFocus = document.activeElement;
    drawer.hidden = false; backdrop.hidden = false;
    requestAnimationFrame(function () { drawer.classList.add('open'); backdrop.classList.add('open'); });
    document.documentElement.classList.add('cart-lock');
    if (openBtn) openBtn.setAttribute('aria-expanded', 'true');
    drawer.querySelector('[data-cart-close]').focus();
  }
  function closeDrawer() {
    if (!drawer || drawer.hidden) return;
    drawer.classList.remove('open'); backdrop.classList.remove('open');
    document.documentElement.classList.remove('cart-lock');
    if (openBtn) openBtn.setAttribute('aria-expanded', 'false');
    setTimeout(function () { drawer.hidden = true; backdrop.hidden = true; }, 250);
    if (lastFocus && lastFocus.focus) lastFocus.focus();
  }
  if (openBtn) openBtn.addEventListener('click', openDrawer);
  if (drawer) {
    drawer.querySelector('[data-cart-close]').addEventListener('click', closeDrawer);
    backdrop.addEventListener('click', closeDrawer);
    drawer.addEventListener('click', function (e) {
      var b = e.target.closest('[data-cd]');
      if (b) setQty(b.getAttribute('data-cd'), getQty(b.getAttribute('data-cd')) + (+b.getAttribute('data-d')));
      if (e.target.closest('[data-cart-clear]')) { state.q = {}; state.o = { source: false, express: false, retouches: 0 }; save(); render(); }
      if (e.target.closest('[data-cart-more]') && location.pathname.indexOf('/Services') !== -1) closeDrawer();
    });
    document.addEventListener('keydown', function (e) {
      if (drawer.hidden) return;
      if (e.key === 'Escape') closeDrawer();
      if (e.key === 'Tab') { // garde le focus dans le panneau
        var f = Array.prototype.filter.call(drawer.querySelectorAll('a[href], button:not([disabled])'), function (x) { return x.offsetParent !== null && x.tabIndex !== -1; });
        if (!f.length) return;
        if (e.shiftKey && document.activeElement === f[0]) { f[f.length - 1].focus(); e.preventDefault(); }
        else if (!e.shiftKey && document.activeElement === f[f.length - 1]) { f[0].focus(); e.preventDefault(); }
      }
    });
  }
  document.querySelectorAll('[data-cart-cta]').forEach(function (a) { a.addEventListener('click', function (e) { if (a.getAttribute('aria-disabled') === 'true') e.preventDefault(); }); });

  // « Ajouter au panier » (cartes Logo / Bannière / Affiche)
  document.querySelectorAll('[data-add-cart]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var k = btn.getAttribute('data-add-cart');
      if (!items[k]) return;
      setQty(k, getQty(k) + 1);
      if (live) live.textContent = fill(T.added, { name: items[k].label });
      if (badge) { badge.classList.remove('bump'); void badge.offsetWidth; badge.classList.add('bump'); }
      openDrawer();
    });
  });

  // Section « Compose ton pack »
  if (section) {
    section.querySelectorAll('[data-item]').forEach(function (row) {
      var k = row.getAttribute('data-item');
      row.querySelector('[data-minus]').addEventListener('click', function () { setQty(k, getQty(k) - 1); });
      row.querySelector('[data-plus]').addEventListener('click', function () { setQty(k, getQty(k) + 1); if (badge) { badge.classList.remove('bump'); void badge.offsetWidth; badge.classList.add('bump'); } });
    });
    section.querySelectorAll('[data-opt]').forEach(function (el) {
      el.addEventListener('change', function () { state.o[el.getAttribute('data-opt')] = el.checked; save(); render(); });
    });
    section.hidden = false;
  }
  // Panier changé dans un autre onglet
  window.addEventListener('storage', function (e) {
    if (e.key !== KEY) return;
    try { var s2 = JSON.parse(e.newValue || 'null'); state.q = (s2 && s2.q) || {}; state.o = Object.assign({ source: false, express: false, retouches: 0 }, (s2 && s2.o) || {}); } catch (x) {}
    render();
  });
  render();
})();

/* ---------- Image de projet introuvable : « Visuel à venir » au lieu d'une tuile vide ---------- */
(function () {
  var label = document.documentElement.lang === 'en' ? 'Visual coming soon' : 'Visuel à venir';
  var broken = function (img) {
    var box = img.closest('.tile-img');
    if (!box || box.classList.contains('is-broken')) return;
    box.classList.add('is-broken');
    var ph = document.createElement('span'); ph.className = 'placeholder'; ph.textContent = label; box.appendChild(ph);
  };
  document.querySelectorAll('.tile-img img').forEach(function (img) {
    if (img.complete && img.naturalWidth === 0 && img.getAttribute('src')) broken(img);
    img.addEventListener('error', function () { broken(img); });
  });
})();

/* Messages (flash) : bouton fermer, et les confirmations disparaissent seules */
document.addEventListener("click", function (e) { var b = e.target.closest("[data-flash-close]"); if (b) { var a = b.closest(".flash-global"); if (a) a.remove(); } });
setTimeout(function () { document.querySelectorAll(".flash-global.alert-success").forEach(function (a) { a.remove(); }); }, 8000);
/* Continuer avec Discord : garde le choix « Rester connecté » */
document.addEventListener("click", function (e) {
  var a = e.target.closest("[data-discord-login]"); if (!a) return;
  var c = document.querySelector("input[name=remember]");
  if (c && c.checked && a.href.indexOf("rester=1") < 0) a.href += (a.href.indexOf("?") < 0 ? "?" : "&") + "rester=1";
});

/* Carrousel des projets (accueil) : flèches, glisser du doigt / molette, clavier */
document.querySelectorAll("[data-pcar]").forEach(function (box) {
  var track = box.querySelector(".pcar-track"), prev = box.querySelector("[data-pcar-prev]"), next = box.querySelector("[data-pcar-next]");
  if (!track) return;
  function sync() { if (prev) prev.disabled = track.scrollLeft <= 4; if (next) next.disabled = track.scrollLeft + track.clientWidth >= track.scrollWidth - 4; }
  function go(dir) { track.scrollBy({ left: dir * Math.max(240, track.clientWidth * 0.8), behavior: "smooth" }); }
  if (prev) prev.addEventListener("click", function () { go(-1); });
  if (next) next.addEventListener("click", function () { go(1); });
  track.addEventListener("scroll", sync, { passive: true });
  track.addEventListener("keydown", function (e) { if (e.key === "ArrowRight") { go(1); e.preventDefault(); } else if (e.key === "ArrowLeft") { go(-1); e.preventDefault(); } });
  window.addEventListener("resize", sync); sync();
});

/* Avis : proposer une correction française avant la publication, uniquement à la demande. */
(function () {
  var form = document.querySelector("[data-review-form]");
  if (!form) return;
  var text = form.querySelector("[data-review-text]");
  var check = form.querySelector("[data-review-correct]");
  var result = form.querySelector("[data-review-result]");
  var status = form.querySelector("[data-review-status]");
  var compare = form.querySelector("[data-review-comparison]");
  var before = form.querySelector("[data-review-before]");
  var after = form.querySelector("[data-review-after]");
  var accept = form.querySelector("[data-review-accept]");
  if (!text || !check || !result || !status || !compare || !before || !after || !accept) return;

  check.addEventListener("click", async function () {
    if (text.value.trim().length < 10 || text.value.length > 700) {
      result.hidden = false;
      status.textContent = document.documentElement.lang === "en" ? "Write at least 10 characters before checking." : "Écris au moins 10 caractères avant la vérification.";
      text.focus();
      return;
    }
    check.disabled = true;
    result.hidden = false;
    compare.hidden = true;
    accept.hidden = true;
    status.textContent = document.documentElement.lang === "en" ? "Checking spelling and grammar…" : "Vérification de l'orthographe et de la grammaire…";

    try {
      var body = new URLSearchParams();
      body.set("text", text.value);
      body.set("csrf", (form.querySelector("input[name=csrf]") || {}).value || "");
      var response = await fetch(form.dataset.correctionUrl, {
        method: "POST",
        credentials: "same-origin",
        headers: { "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8", "X-Requested-With": "fetch" },
        body: body.toString()
      });
      var data = await response.json();
      if (!response.ok || !data.ok) throw new Error(data.error || "Correction indisponible.");

      var corrected = text.value;
      var matches = Array.isArray(data.matches) ? data.matches.slice().sort(function (a, b) { return b.offset - a.offset; }) : [];
      var lastStart = corrected.length + 1;
      matches.forEach(function (match) {
        var start = Number(match.offset), length = Number(match.length);
        var suggestion = Array.isArray(match.replacements) ? match.replacements[0] : "";
        if (!Number.isInteger(start) || !Number.isInteger(length) || start < 0 || length < 1 || start + length > corrected.length || start + length > lastStart || typeof suggestion !== "string") return;
        corrected = corrected.slice(0, start) + suggestion + corrected.slice(start + length);
        lastStart = start;
      });

      if (corrected === text.value) {
        status.textContent = document.documentElement.lang === "en" ? "No spelling or grammar corrections suggested." : "Aucune correction d'orthographe ou de grammaire proposée.";
        return;
      }
      before.textContent = text.value;
      after.textContent = corrected;
      compare.hidden = false;
      accept.hidden = false;
      status.textContent = document.documentElement.lang === "en" ? "Review the suggestion below. Nothing is published automatically." : "Regarde la proposition ci-dessous. Rien n'est publié automatiquement.";
      accept.onclick = function () {
        text.value = corrected;
        status.textContent = document.documentElement.lang === "en" ? "Submitting the corrected review…" : "Envoi de l'avis corrigé…";
        form.requestSubmit();
      };
    } catch (error) {
      status.textContent = error.message || (document.documentElement.lang === "en" ? "Correction is unavailable. You can still publish without it." : "La correction est indisponible. Tu peux quand même publier sans correction.");
    } finally {
      check.disabled = false;
    }
  });

  text.addEventListener("input", function () {
    result.hidden = true;
    compare.hidden = true;
    accept.hidden = true;
  });
})();
