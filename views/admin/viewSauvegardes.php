<div class="head">
    <div><h1>Sauvegardes</h1><p>Chaque jour, la base de données et les nouvelles pièces jointes sont envoyées dans un salon Discord privé.</p></div>
</div>
<?php if(!$configured): ?><div class="alert alert-error" role="alert">Le webhook des sauvegardes n'est pas configuré : ajoute DISCORD_BACKUP_WEBHOOK dans defines.php (webhook d'un salon privé).</div><?php endif; ?>
<div class="cols">
    <div class="wide">
        <div class="card stack">
            <h2>Dernière sauvegarde</h2>
            <p><?= $last ? "Le ".functions::e(date("d/m/Y à H:i", $last))." (".functions::e(functions::timeAgo(date("Y-m-d H:i:s", $last))).")" : "Aucune sauvegarde envoyée pour le moment." ?></p>
            <p style="color: var(--muted);">Le fichier contient les comptes et les mots de passe chiffrés : garde ce salon visible par toi seul.</p>
            <form method="post" action="<?= functions::url("Admin/Sauvegardes") ?>"><?= functions::csrfField() ?><button class="btn btn-pink" type="submit"<?= $configured ? "" : " disabled" ?>><?= Icons::get("shield") ?>Sauvegarder maintenant</button></form>
        </div>
    </div>
    <div class="narrow">
        <div class="card stack">
            <h2>Automatique</h2>
            <p>Ajoute <code>cron.php</code> aux tâches planifiées de Plesk (toutes les minutes, comme pour les rappels) : la sauvegarde part toute seule environ une fois par jour.</p>
            <p style="color: var(--muted);">Restauration : colle les parties dans l'ordre (<code>cat base.sql.gz.part* &gt; base.sql.gz</code>), puis <code>gunzip &lt; base.sql.gz | mysql ta_base</code>.</p>
        </div>
    </div>
</div>
