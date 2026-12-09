<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#0B0B0F">
    <title>Stats en direct — SpxrxDesign</title>
    <link rel="icon" href="<?= functions::asset("assets/img/favicon.svg") ?>" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@125,600;125,800;125,900&family=Hanken+Grotesk:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="<?= functions::asset("assets/css/stats.css") ?>">
</head>
<body class="<?= $embed ? "embed" : "" ?>" data-url="<?= functions::e($dataUrl) ?>">
<div class="tv" id="tv" data-view="site">
    <header class="top">
        <div class="brand"><?= functions::logoSvg("logo", "SpxrxDesign") ?><span class="brand-t">Stats</span></div>
        <div class="status" id="status"><span class="dot"></span><span id="status-t">En direct</span></div>
        <div class="views" id="views" role="tablist" aria-label="Écran affiché (change toutes les 30 secondes)">
            <button type="button" role="tab" data-view="site" aria-selected="true">Site web<i aria-hidden="true"></i></button>
            <button type="button" role="tab" data-view="discord" aria-selected="false">Discord<i aria-hidden="true"></i></button>
        </div>
        <div class="clock"><span id="clock">--:--</span><span id="date" class="date"></span></div>
    </header>

    <section class="kpis v-site">
        <article class="kpi kpi-live">
            <span class="k-label"><span class="pulse" aria-hidden="true"></span>En ligne maintenant</span>
            <strong class="k-num" data-k="live">0</strong>
            <span class="k-sub" data-k="livePage">Personne pour l'instant</span>
        </article>
        <article class="kpi">
            <span class="k-label">Vues du jour</span>
            <strong class="k-num" data-k="today">0</strong>
            <span class="k-sub" data-k="todayDelta"></span>
        </article>
        <article class="kpi">
            <span class="k-label">Pages consultées</span>
            <strong class="k-num" data-k="views">0</strong>
            <span class="k-sub" data-k="avgTime"></span>
        </article>
        <article class="kpi">
            <span class="k-label">Vues · 7 jours</span>
            <strong class="k-num" data-k="week">0</strong>
            <span class="k-sub" data-k="weekDelta"></span>
        </article>
        <article class="kpi">
            <span class="k-label">Demandes en cours</span>
            <strong class="k-num" data-k="open">0</strong>
            <span class="k-sub" data-k="openSub"></span>
        </article>
        <article class="kpi">
            <span class="k-label">Messages à lire</span>
            <strong class="k-num" data-k="unread">0</strong>
            <span class="k-sub" data-k="respSub"></span>
        </article>
    </section>

    <section class="charts v-site">
        <article class="panel p-30">
            <div class="p-head"><h2>Vues · 30 derniers jours</h2><span class="p-note" data-k="month"></span></div>
            <div class="chart" id="chart-30" role="img" aria-label="Vues par jour sur 30 jours (une par personne)"></div>
        </article>
        <article class="panel p-24">
            <div class="p-head"><h2>Aujourd'hui, heure par heure</h2><span class="p-note">vues</span></div>
            <div class="chart" id="chart-24" role="img" aria-label="Vues par heure aujourd'hui"></div>
        </article>
    </section>

    <section class="lists v-site">
        <article class="panel">
            <div class="p-head"><h2>Projets les plus vus</h2><span class="p-note">30 j</span></div>
            <ol class="projects" id="projects"></ol>
        </article>
        <article class="panel">
            <div class="p-head"><h2>D'où ils viennent</h2><span class="p-note">30 j</span></div>
            <ul class="meters" id="sources"></ul>
        </article>
        <article class="panel">
            <div class="p-head"><h2>Audience</h2><span class="p-note">30 j</span></div>
            <div class="split" id="devices"></div>
            <ul class="meters compact" id="browsers"></ul>
            <div class="split" id="langs"></div>
        </article>
        <article class="panel">
            <div class="p-head"><h2>Activité récente</h2></div>
            <ul class="feed" id="feed"></ul>
        </article>
    </section>

    <!-- ─── Discord (données envoyées par le bot chaque minute) ─── -->
    <section class="kpis v-discord">
        <article class="kpi kpi-live">
            <span class="k-label"><span class="pulse" aria-hidden="true"></span>En vocal maintenant</span>
            <strong class="k-num" data-k="dVoice">0</strong>
            <span class="k-sub" data-k="dVoiceSub"></span>
        </article>
        <article class="kpi">
            <span class="k-label">Membres</span>
            <strong class="k-num" data-k="dMembers">0</strong>
            <span class="k-sub" data-k="dMembersSub"></span>
        </article>
        <article class="kpi">
            <span class="k-label">Arrivées · 24 h</span>
            <strong class="k-num" data-k="dJoins">0</strong>
            <span class="k-sub" data-k="dJoinsSub"></span>
        </article>
        <article class="kpi">
            <span class="k-label">Messages du jour</span>
            <strong class="k-num" data-k="dMsgs">0</strong>
            <span class="k-sub" data-k="dMsgsSub"></span>
        </article>
        <article class="kpi">
            <span class="k-label">Tickets ouverts</span>
            <strong class="k-num" data-k="dTickets">0</strong>
            <span class="k-sub" data-k="dTicketsSub"></span>
        </article>
        <article class="kpi">
            <span class="k-label">Vérifiés</span>
            <strong class="k-num" data-k="dVerified">0</strong>
            <span class="k-sub" data-k="dVerifiedSub"></span>
        </article>
    </section>

    <section class="charts v-discord">
        <article class="panel p-30">
            <div class="p-head"><h2>Messages · 30 derniers jours</h2><span class="p-note" data-k="dMonth"></span></div>
            <div class="chart" id="chart-d30" role="img" aria-label="Messages par jour sur 30 jours"></div>
        </article>
        <article class="panel p-24">
            <div class="p-head"><h2>Aujourd'hui, heure par heure</h2><span class="p-note">messages</span></div>
            <div class="chart" id="chart-d24" role="img" aria-label="Messages par heure aujourd'hui"></div>
        </article>
    </section>

    <section class="lists lists-3 v-discord">
        <article class="panel">
            <div class="p-head"><h2>Les plus actifs</h2><span class="p-note">cette semaine</span></div>
            <ol class="projects people" id="d-top"></ol>
        </article>
        <article class="panel">
            <div class="p-head"><h2>Derniers arrivés</h2></div>
            <ul class="feed" id="d-recent"></ul>
        </article>
        <article class="panel">
            <div class="p-head"><h2>Vocal en cours</h2><span class="p-note" data-k="dAge"></span></div>
            <ul class="meters" id="d-voice"></ul>
        </article>
    </section>

    <footer class="ticker" aria-label="Chiffres clés">
        <div class="ticker-track" id="ticker"></div>
    </footer>
</div>

<div class="toast" id="toast" hidden>
    <span class="toast-k">Nouvelle demande</span>
    <strong class="toast-t" id="toast-t"></strong>
    <span class="toast-s" id="toast-s"></span>
</div>

<button class="fs" id="fs" type="button">Plein écran</button>
<script src="<?= functions::asset("assets/js/stats.js") ?>" defer></script>
</body>
</html>
