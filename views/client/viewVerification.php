<?php
    $t = fn($x, $v = []) => functions::t($x, $v);
    $status = $row["status"] ?? "none";
    $linked = $row && in_array($status, ["linked", "pending", "done"], true);
    $step = $status === "done" ? 4 : ($status === "pending" ? 4 : ($linked ? 3 : 2));
?>
<div class="head">
    <div><h1><?= $t("Vérification Discord") ?></h1><p><?= $t("Lie ton compte Discord pour recevoir ton rôle client sur notre serveur.") ?></p></div>
</div>
<?php if(!empty($flash)): ?><div class="alert alert-<?= $flash["type"] === "success" ? "success" : "error" ?>" role="<?= $flash["type"] === "success" ? "status" : "alert" ?>"><?= functions::e($t($flash["message"])) ?></div><?php endif; ?>

<ol class="vsteps" aria-label="<?= $t("Étapes") ?>">
    <li class="done"><span class="n">1</span><div><strong><?= $t("Courriel confirmé") ?></strong><small><?= functions::e($user->get_email()) ?></small></div></li>
    <li class="<?= $linked ? "done" : "on" ?>"><span class="n">2</span><div><strong><?= $t("Compte Discord") ?></strong><small><?= $linked ? functions::e($row["discord_name"]) : $t("Connexion avec Discord") ?></small></div></li>
    <li class="<?= $status === "linked" ? "on" : (in_array($status, ["pending", "done"], true) ? "done" : "") ?>"><span class="n">3</span><div><strong><?= $t("Règlement") ?></strong><small><?= $t("Acceptation et petite question") ?></small></div></li>
    <li class="<?= $status === "done" ? "done" : ($status === "pending" ? "on" : "") ?>"><span class="n">4</span><div><strong><?= $t("Rôle sur Discord") ?></strong><small><?= $status === "done" ? $t("Vérifié") : ($status === "pending" ? $t("En cours…") : $t("Donné par le bot")) ?></small></div></li>
</ol>

<?php if(!$linked): ?>
    <section class="card stack">
        <h2><?= $t("Connecte ton compte Discord") ?></h2>
        <p><?= $t("Nous lisons seulement ton identifiant et ton nom Discord (aucun message, aucun ami, aucun serveur).") ?></p>
        <?php if($configured): ?>
            <div><a class="btn btn-ink" href="<?= functions::url("Verification/Discord") ?>"><?= Icons::get("user") ?> <?= $t("Se connecter avec Discord") ?></a></div>
        <?php else: ?>
            <div class="alert alert-error"><?= $t("La connexion avec Discord n'est pas encore configurée. Réessaie plus tard.") ?></div>
        <?php endif; ?>
    </section>

<?php elseif($status === "linked"): ?>
    <section class="card stack vlinked">
        <?php if($avatar): ?><img class="vavatar" src="<?= functions::e($avatar) ?>" alt="" width="48" height="48"><?php endif; ?>
        <div><strong><?= functions::e($row["discord_name"]) ?></strong><br><small><?= $t("Compte Discord lié") ?></small></div>
        <form method="post" action="<?= functions::url("Verification/Delier") ?>"><?= functions::csrfField() ?><button class="btn btn-line" type="submit"><?= $t("Changer de compte") ?></button></form>
    </section>
    <form class="card stack" method="post" action="<?= functions::url("Verification/Valider") ?>">
        <?= functions::csrfField() ?>
        <h2><?= $t("Règlement du serveur") ?></h2>
        <ul class="vrules">
            <li><?= $t("Respecte tout le monde : pas d'insultes, de harcèlement ni de contenu choquant.") ?></li>
            <li><?= $t("Pas de spam, de publicité ni de liens douteux.") ?></li>
            <li><?= $t("Les demandes de projets passent par le site ou les tickets, jamais en messages privés non sollicités.") ?></li>
            <li><?= $t("Les règles de Discord (conditions d'utilisation) s'appliquent aussi.") ?></li>
        </ul>
        <label class="vcheck"><input type="checkbox" name="rules" value="1" required><span><?= $t("J'ai lu et j'accepte le règlement") ?></span></label>
        <label class="field"><?= $t("Question anti-robot : combien font {calcul} ?", ["calcul" => $question]) ?><input type="number" name="answer" required inputmode="numeric" min="0" max="99" autocomplete="off"></label>
        <input class="hp" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
        <div><button class="btn btn-pink" type="submit"><?= $t("Me vérifier") ?></button></div>
    </form>

<?php elseif($status === "pending"): ?>
    <section class="card stack" data-verif-pending>
        <h2><?= $t("Vérification acceptée") ?></h2>
        <p data-verif-text><?= $t("Le bot te donne ton rôle sur Discord… Cette page se met à jour toute seule.") ?></p>
        <?php if(!empty($row["last_error"]) && (int) $row["attempts"] > 0): ?>
            <div class="alert alert-error" role="status"><?= $t("Tu n'es pas encore sur le serveur Discord : rejoins-le et le rôle te sera donné automatiquement.") ?></div>
        <?php endif; ?>
        <?php if($invite): ?><div><a class="btn btn-pink" href="<?= functions::e($invite) ?>" target="_blank" rel="noopener"><?= $t("Rejoindre le serveur Discord") ?></a></div><?php endif; ?>
    </section>
    <script>
        (function () {
            var url = <?= json_encode(functions::url("Verification/Statut")) ?>;
            var t = setInterval(function () {
                fetch(url, { credentials: "same-origin" }).then(function (r) { return r.json(); }).then(function (j) {
                    if (j.status === "done") { clearInterval(t); location.reload(); }
                }).catch(function () {});
            }, 4000);
        })();
    </script>

<?php else: ?>
    <section class="card stack vok">
        <h2><?= $t("Tu es vérifié") ?></h2>
        <p><?= $t("Ton rôle client est actif sur Discord. Merci et bienvenue !") ?></p>
        <?php if($invite): ?><div><a class="btn btn-pink" href="<?= functions::e($invite) ?>" target="_blank" rel="noopener"><?= $t("Ouvrir le serveur Discord") ?></a></div><?php endif; ?>
    </section>
<?php endif; ?>
