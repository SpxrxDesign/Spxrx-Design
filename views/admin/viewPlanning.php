<?php
$cap = Planning::capacity($s);
$days = Planning::days($s);
$off = Planning::offWeekdays($s);
$weekdays = [1 => "Lundi", 2 => "Mardi", 3 => "Mercredi", 4 => "Jeudi", 5 => "Vendredi", 6 => "Samedi", 7 => "Dimanche"];
$steps = Suivi::STEPS;
?>
<div class="head">
    <div><h1>Planning</h1><p>Ta charge de travail en direct sur le site : commandes en cours, prochain créneau libre et les 14 prochains jours. Aucun nom de client n'est affiché, seulement des nombres et des dates.</p></div>
    <a class="btn btn-line" href="<?= functions::url("Services#planning") ?>" target="_blank" rel="noopener"><?= Icons::get("ext") ?>Voir sur le site</a>
</div>

<div class="cols">
    <div class="wide">
        <?php if($cap === null): ?>
        <div class="alert alert-error" role="status">Le calcul automatique est en pause : remplis « Commandes en même temps » pour que le planning et la pastille de dispo se mettent à jour tout seuls. En attendant, c'est la dispo réglée à la main (Textes du site ou <code>/dispo</code>) qui s'affiche.</div>
        <?php endif; ?>

        <div class="card stack">
            <h2>Aperçu public</h2>
            <?php $planningTitle = "Planning en direct"; require PATH_VIEWS."/partPlanning.php"; ?>
            <?php if(($s["planning_public"] ?? "1") !== "1"): ?><p class="hint">Le planning est masqué sur le site (case « Afficher le planning » décochée). La pastille de dispo, elle, reste visible.</p><?php endif; ?>
        </div>

        <form class="card stack" method="post" action="<?= functions::url("Admin/Planning") ?>">
            <?= functions::csrfField() ?><input type="hidden" name="do" value="dates">
            <h2>Commandes en cours (<?= count($orders) ?>)</h2>
            <p class="hint" style="margin: 0;">La date de livraison prévue dit jusqu'à quand une commande prend une place. Sans date, elle compte jusqu'à la demande + ton délai habituel<?= $days === null ? " (pas réglé : elle compte alors jusqu'à nouvel ordre)" : " (".$days." jours ouvrés)" ?>. Une commande « Terminé » ou « Archivé » libère sa place.</p>
            <?php if(!$orders): ?>
                <p class="empty" style="padding: 0;">Aucune commande en cours.</p>
            <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Client</th><th>Demande</th><th>Étape</th><th>Pour quand (client)</th><th>Livraison prévue</th></tr></thead>
                    <tbody>
                    <?php foreach($orders as $o): ?>
                        <tr>
                            <td><a href="<?= functions::url("Admin/Messages/".(int) $o["id"]) ?>"><strong><?= functions::e($o["user_name"]) ?></strong></a><br><small>#<?= (int) $o["id"] ?> · <?= functions::e($o["types"] ?: "Type non précisé") ?></small></td>
                            <td><?= date("d/m/Y", strtotime((string) $o["created_at"])) ?></td>
                            <td><span class="pill"><?= functions::e($steps[$o["step"] ?: "recu"] ?? "Demande reçue") ?></span></td>
                            <td><?= $o["deadline"] ? functions::e($o["deadline"]) : "<small>—</small>" ?></td>
                            <td><label class="field" style="min-width: 150px;"><span class="sr-only">Livraison prévue pour <?= functions::e($o["user_name"]) ?></span><input type="date" name="due[<?= (int) $o["id"] ?>]" value="<?= functions::e((string) $o["due_date"]) ?>"></label></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div><button class="btn btn-pink" type="submit">Enregistrer les dates</button></div>
            <?php endif; ?>
            <?php if($summary["undated"] > 0 && $days === null): ?><p class="hint" style="margin: 0;">⚠ <?= (int) $summary["undated"] ?> commande(s) sans date et sans délai habituel : elles occupent une place sur tout le calendrier.</p><?php endif; ?>
        </form>

        <div class="card stack">
            <h2>Liste d'attente (<?= count(array_filter($waitlist, fn($w) => $w["notified_at"] === null)) ?> en attente)</h2>
            <p class="hint" style="margin: 0;">Quand le planning est complet, les visiteurs peuvent laisser leur courriel. Dès qu'une place se libère, ils reçoivent un seul courriel (envoyé par la tâche planifiée <code>cron.php</code> ou à la visite suivante). Les personnes prévenues sont effacées après 30 jours.</p>
            <?php if(!$waitlist): ?><p class="empty" style="padding: 0;">Personne pour l'instant.</p><?php else: ?>
            <div class="table-wrap"><table class="table">
                <thead><tr><th>Courriel</th><th>Inscrit le</th><th>État</th><th><span class="sr-only">Action</span></th></tr></thead>
                <tbody>
                <?php foreach($waitlist as $w): ?>
                <tr>
                    <td><a href="mailto:<?= functions::e($w["email"]) ?>"><?= functions::e($w["email"]) ?></a> <small><?= strtoupper(functions::e($w["lang"])) ?></small></td>
                    <td><?= date("d/m/Y H:i", strtotime((string) $w["created_at"])) ?></td>
                    <td><?= $w["notified_at"] ? '<span class="pill on">Prévenu le '.date("d/m", strtotime((string) $w["notified_at"])).'</span>' : '<span class="pill">En attente</span>' ?></td>
                    <td><form method="post" action="<?= functions::url("Admin/Planning") ?>" data-confirm="Retirer ce courriel de la liste ?"><?= functions::csrfField() ?><input type="hidden" name="do" value="attente_suppr"><input type="hidden" name="id" value="<?= (int) $w["id"] ?>"><button class="icon-btn danger" type="submit" aria-label="Retirer <?= functions::e($w["email"]) ?>"><?= Icons::get("trash") ?></button></form></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
            <?php endif; ?>
        </div>
    </div>

    <form class="narrow" method="post" action="<?= functions::url("Admin/Planning") ?>">
        <?= functions::csrfField() ?><input type="hidden" name="do" value="reglages">
        <div class="card stack">
            <h2>Tes chiffres</h2>
            <label class="field">Commandes en même temps <small>Combien de commandes tu peux avoir en cours à la fois. Vide = pas de calcul.</small>
                <input type="number" name="planning_capacity" min="1" max="99" inputmode="numeric" value="<?= functions::e($s["planning_capacity"] ?? "") ?>">
            </label>
            <label class="field">Délai habituel (jours ouvrés) <small>Sert à estimer la livraison d'une nouvelle commande. Vide = pas d'estimation affichée.</small>
                <input type="number" name="planning_days" min="1" max="90" inputmode="numeric" value="<?= functions::e($s["planning_days"] ?? "") ?>">
            </label>
            <fieldset style="border: 0; padding: 0; margin: 0; min-width: 0;">
                <legend style="font-weight: 700; margin-bottom: 8px;">Jours où tu ne travailles pas</legend>
                <div style="display: flex; flex-wrap: wrap; gap: 6px 14px;">
                    <?php foreach($weekdays as $n => $label): ?><label style="display: inline-flex; gap: 6px; align-items: center; font-weight: 500; min-height: 32px;"><input type="checkbox" style="width: 18px; height: 18px; accent-color: var(--pink);" name="planning_off[]" value="<?= $n ?>"<?= in_array($n, $off, true) ? " checked" : "" ?>><?= $label ?></label><?php endforeach; ?>
                </div>
            </fieldset>
            <label class="field">Fermetures (vacances…) <small>Une par ligne : <code>2026-12-24</code> ou <code>2026-12-24 > 2027-01-02</code></small>
                <textarea name="planning_closed" rows="3" placeholder="2026-12-24 > 2027-01-02"><?= functions::e($s["planning_closed"] ?? "") ?></textarea>
            </label>
        </div>
        <div class="card stack">
            <h2>Affichage</h2>
            <label style="display: flex; gap: 10px; align-items: flex-start;"><input type="checkbox" name="planning_auto" value="1"<?= ($s["planning_auto"] ?? "1") === "1" ? " checked" : "" ?> style="margin-top: 4px;"><span><strong>Dispo automatique</strong><br><small class="hint">La pastille « Ouvert / Places limitées / Complet » suit le planning. Décoche pour la régler à la main. <code>/dispo</code> sur Discord la remet en manuel.</small></span></label>
            <label style="display: flex; gap: 10px; align-items: flex-start;"><input type="checkbox" name="planning_public" value="1"<?= ($s["planning_public"] ?? "1") === "1" ? " checked" : "" ?> style="margin-top: 4px;"><span><strong>Afficher le planning</strong><br><small class="hint">Sur Services, Contact et la page Nouvelle demande.</small></span></label>
            <button class="btn btn-pink btn-block" type="submit">Enregistrer</button>
        </div>
    </form>
</div>
