<div class="head">
    <div>
        <h1>Stats</h1>
        <p>Visiteurs en direct, pages vues, projets les plus vus, sources, demandes… Mis à jour toutes les 15 secondes.</p>
    </div>
    <a class="btn btn-pink" href="<?= functions::e($tvUrl) ?>" target="_blank" rel="noopener"><?= Icons::get("tv") ?>Ouvrir l'écran TV</a>
</div>

<div class="card stack">
    <h2 style="margin: 0;">Lien de l'écran TV</h2>
    <p class="hint">Ouvre ce lien dans le navigateur de la TV (ou d'un Chromecast, Fire TV, vieux portable branché en HDMI). Pas besoin de se connecter. Appuie sur « Plein écran » ou la touche F.</p>
    <div class="tv-link">
        <input type="text" readonly value="<?= functions::e($tvUrl) ?>" aria-label="Lien de l'écran TV" data-tv-url>
        <button class="btn btn-line" type="button" data-copy><?= Icons::get("copy") ?><span>Copier</span></button>
        <form method="post" action="<?= functions::url("Admin/Stats/NouveauLien") ?>" data-confirm="Créer un nouveau lien ? L'ancien arrêtera de marcher sur la TV.">
            <?= functions::csrfField() ?>
            <button class="btn btn-line" type="submit"><?= Icons::get("refresh") ?>Nouveau lien</button>
        </form>
    </div>
    <p class="hint">Garde ce lien pour toi : n'importe qui avec le lien peut voir les stats (pas les messages ni les courriels).</p>
</div>

<div class="card stack">
    <h2 style="margin: 0;">Aperçu</h2>
    <div class="tv-frame"><iframe src="<?= functions::e($tvUrl) ?>?embed" title="Aperçu de l'écran Stats" loading="lazy"></iframe></div>
    <p class="hint">Les visites des admins connectés ne sont pas comptées, ni les robots. Aucun cookie : un visiteur = un appareil par jour. On garde 13 mois d'historique.</p>
</div>
