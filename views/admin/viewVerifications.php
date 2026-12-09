<?php
$labels = ["linked" => "Discord lié", "pending" => "Rôle en cours", "done" => "Vérifié"];
$pills = ["linked" => "warn", "pending" => "", "done" => "on"];
$total = array_sum($counts);
$tabs = ["" => ["Tous", $total], "linked" => ["À vérifier", $counts["linked"]], "pending" => ["Rôle en cours", $counts["pending"]], "done" => ["Vérifiés", $counts["done"]]];
$self = fn($f) => functions::url("Admin/Verifications".($f !== "" ? "?f=".$f : ""));
$discordKnown = $discordBans !== null;
?>
<div class="head">
    <div><h1>Vérifications</h1><p>Les clients qui ont lié leur compte Discord sur le site. « Vérifier » leur donne le rôle sans attendre qu'ils acceptent le règlement (<code>/verification donner</code> sur Discord fait pareil). « Gérer » permet de retirer la vérification et de bannir ou débannir à tout moment : Discord, compte du site ou IP.</p></div>
</div>

<?php if(!$configured): ?>
<p class="alert alert-error" style="margin-top: 18px;">La connexion Discord (OAuth) n'est pas configurée dans defines.php : les clients ne peuvent pas lier leur compte.</p>
<?php endif; ?>
<?php if(!$discordKnown): ?>
<p class="alert alert-error" style="margin-top: 18px;">Discord ne répond pas ou le bot n'est pas encore lié au site : l'état des bans Discord n'est pas affiché. Les boutons Discord essaieront quand même.</p>
<?php endif; ?>

<nav class="tabs" aria-label="Filtrer les vérifications" style="margin-top: 18px; width: fit-content; max-width: 100%; overflow-x: auto;">
    <?php foreach($tabs as $k => [$l, $n]): ?>
    <a style="white-space: nowrap;" href="<?= $self($k) ?>"<?= $filter === $k ? ' class="on" aria-current="page"' : '' ?>><?= $l ?> (<?= (int) $n ?>)</a>
    <?php endforeach; ?>
</nav>

<div class="card" style="margin-top: 18px;">
    <?php if(!$rows): ?>
    <p class="empty" style="padding: 0;"><?= $filter === "linked" ? "Personne n'attend : tous les comptes liés sont vérifiés." : "Aucune vérification pour l'instant. Elles apparaissent quand un client lie son Discord depuis son espace." ?></p>
    <?php endif; ?>
    <div class="rows">
        <?php foreach($rows as $r):
            $av = DiscordVerificationManager::avatarUrl($r);
            $name = $r["discord_name"] !== "" ? $r["discord_name"] : "Discord";
            $st = $r["status"];
            $e = functions::e($name);
            $bDiscord = $discordKnown && isset($discordBans[$r["discord_id"]]);
            $bSite = !empty($r["user_banned_at"]);
            $ip = (string) ($r["user_ip"] ?? "");
            $bIp = $ip !== "" && isset($ipSet[$ip]);
        ?>
        <div class="verif-row">
        <div class="row-link" style="cursor: default; align-items: flex-start; flex-wrap: wrap;">
            <span class="avatar" aria-hidden="true"><?= functions::e(mb_substr($name, 0, 1)) ?><?php if($av): ?><img src="<?= functions::e($av) ?>" alt="" style="position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover;" onerror="this.remove()"><?php endif; ?></span>
            <span class="grow" style="display: flex; flex-direction: column; gap: 4px; min-width: 0; flex: 1 1 220px;">
                <span style="display: flex; flex-wrap: wrap; gap: 6px; align-items: center;">
                    <strong><?= $e ?></strong>
                    <span class="pill <?= $pills[$st] ?>"><?= $labels[$st] ?></span>
                    <?php if($bDiscord): ?><span class="pill pill-ban">Banni Discord</span><?php endif; ?>
                    <?php if($bSite): ?><span class="pill pill-ban">Compte suspendu</span><?php endif; ?>
                    <?php if($bIp): ?><span class="pill pill-ban">IP bannie</span><?php endif; ?>
                </span>
                <span style="color: var(--muted); font-weight: 400; font-size: 14px; overflow-wrap: anywhere;">
                    Compte du site : <?= functions::e($r["user_name"] ?? "—") ?><?= !empty($r["user_email"]) ? " · ".functions::e($r["user_email"]) : "" ?>
                </span>
                <span style="color: var(--muted); font-weight: 400; font-size: 14px; overflow-wrap: anywhere;">
                    ID <code><?= functions::e($r["discord_id"]) ?></code> · IP <code><?= $ip !== "" ? functions::e($ip) : "pas encore connue" ?></code> ·
                    <?php if($st === "done"): ?>vérifié <?= functions::e(functions::timeAgo($r["done_at"] ?? $r["updated_at"])) ?>
                    <?php elseif($st === "pending"): ?>accepté <?= functions::e(functions::timeAgo($r["accepted_at"] ?? $r["updated_at"])) ?>
                    <?php else: ?>lié <?= functions::e(functions::timeAgo($r["created_at"])) ?>, règlement pas encore accepté<?php endif; ?>
                </span>
                <?php if($st === "pending" && !empty($r["last_error"])): ?>
                <span style="color: var(--danger); font-weight: 600; font-size: 14px;">Le bot n'a pas pu donner le rôle (<?= (int) $r["attempts"] ?> essai(s)) : <?= functions::e($r["last_error"] === "not_in_guild" ? "la personne n'est pas sur le serveur, elle l'aura en arrivant" : $r["last_error"]) ?></span>
                <?php endif; ?>
            </span>
            <span style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center;">
                <?php if($st === "linked"): ?>
                <form method="post" action="<?= $self($filter) ?>">
                    <?= functions::csrfField() ?><input type="hidden" name="id" value="<?= (int) $r["id"] ?>"><input type="hidden" name="do" value="verifier">
                    <button type="submit" class="btn btn-pink btn-sm"><?= Icons::get("check") ?> Vérifier</button>
                </form>
                <?php elseif($st === "pending"): ?>
                <form method="post" action="<?= $self($filter) ?>">
                    <?= functions::csrfField() ?><input type="hidden" name="id" value="<?= (int) $r["id"] ?>"><input type="hidden" name="do" value="reessayer">
                    <button type="submit" class="btn btn-line btn-sm"><?= Icons::get("refresh") ?> Réessayer</button>
                </form>
                <?php endif; ?>
            </span>
        </div>
        <details class="manage">
            <summary class="btn btn-line btn-sm">Gérer <?= $e ?></summary>
            <form method="post" action="<?= $self($filter) ?>" class="manage-body">
                <?= functions::csrfField() ?><input type="hidden" name="id" value="<?= (int) $r["id"] ?>">
                <label class="field manage-reason">Raison (optionnelle, pour les bans)<input type="text" name="reason" maxlength="190" placeholder="Ex. : spam dans les tickets"></label>
                <div class="manage-grid">
                    <div class="manage-group">
                        <span class="manage-t">Vérification</span>
                        <?php if($st === "linked"): ?>
                        <button class="btn btn-line btn-sm" name="do" value="verifier" type="submit">Vérifier</button>
                        <button class="btn btn-line btn-sm" name="do" value="retirer" type="submit" data-confirm="Retirer le lien Discord de <?= $e ?> ? Il devra refaire la vérification.">Retirer le lien</button>
                        <?php else: ?>
                        <button class="btn btn-line btn-sm" name="do" value="deverifier" type="submit" data-confirm="Retirer la vérification de <?= $e ?> ? Son rôle vérifié est enlevé sur Discord.">Retirer la vérification</button>
                        <?php endif; ?>
                    </div>
                    <div class="manage-group">
                        <span class="manage-t">Discord</span>
                        <?php if($bDiscord): ?>
                        <button class="btn btn-line btn-sm" name="do" value="unban_discord" type="submit">Débannir du Discord</button>
                        <?php else: ?>
                        <button class="btn btn-danger btn-sm" name="do" value="ban_discord" type="submit" data-confirm="Bannir <?= $e ?> du serveur Discord ?">Bannir du Discord</button>
                        <?php if(!$discordKnown): ?><button class="btn btn-line btn-sm" name="do" value="unban_discord" type="submit">Débannir du Discord</button><?php endif; ?>
                        <?php endif; ?>
                    </div>
                    <div class="manage-group">
                        <span class="manage-t">Compte du site</span>
                        <?php if($bSite): ?>
                        <button class="btn btn-line btn-sm" name="do" value="unban_site" type="submit">Réactiver le compte</button>
                        <?php else: ?>
                        <button class="btn btn-danger btn-sm" name="do" value="ban_site" type="submit" data-confirm="Suspendre le compte de <?= $e ?> ? Il est déconnecté et ne peut plus se connecter.">Suspendre le compte</button>
                        <?php endif; ?>
                    </div>
                    <div class="manage-group">
                        <span class="manage-t">IP<?= $ip !== "" ? " · ".functions::e($ip) : "" ?></span>
                        <?php if($ip === ""): ?>
                        <span class="hint">Notée à sa prochaine visite connectée.</span>
                        <?php elseif($bIp): ?>
                        <button class="btn btn-line btn-sm" name="do" value="unban_ip" type="submit">Débannir l'IP</button>
                        <?php else: ?>
                        <button class="btn btn-danger btn-sm" name="do" value="ban_ip" type="submit" data-confirm="Bannir l'IP <?= functions::e($ip) ?> ? Tout le site sera bloqué pour cette connexion (toutes les personnes qui l'utilisent).">Bannir l'IP</button>
                        <?php endif; ?>
                    </div>
                </div>
            </form>
        </details>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<div class="card stack" style="margin-top: 18px;" id="ip">
    <h2 style="margin: 0;">IP bannies (<?= count($ipBans) ?>)</h2>
    <p class="hint" style="margin: 0;">Une IP bannie ne peut plus ouvrir le site (sauf l'admin). Attention : une IP peut être partagée (même maison, même école, réseau mobile).</p>
    <form method="post" action="<?= $self($filter) ?>" class="ip-add">
        <?= functions::csrfField() ?><input type="hidden" name="do" value="ip_ajouter">
        <label class="field">Adresse IP<input type="text" name="ip" required maxlength="45" placeholder="203.0.113.7" inputmode="decimal" autocomplete="off"></label>
        <label class="field">Raison<input type="text" name="reason" maxlength="190" placeholder="Optionnelle"></label>
        <button class="btn btn-danger btn-sm" type="submit">Bannir cette IP</button>
    </form>
    <?php if($ipBans): ?>
    <div class="rows">
        <?php foreach($ipBans as $b): ?>
        <div class="row-link" style="cursor: default; flex-wrap: wrap;">
            <span class="grow" style="display: flex; flex-direction: column; gap: 2px; min-width: 0; flex: 1 1 220px;">
                <span><code><?= functions::e($b["ip"]) ?></code><?= !empty($b["user_name"]) ? " · ".functions::e($b["user_name"]) : "" ?></span>
                <span style="color: var(--muted); font-weight: 400; font-size: 14px; overflow-wrap: anywhere;"><?= $b["reason"] !== "" ? functions::e($b["reason"])." · " : "" ?>par <?= functions::e($b["banned_by"] ?: "admin") ?> <?= functions::e(functions::timeAgo($b["created_at"])) ?></span>
            </span>
            <form method="post" action="<?= $self($filter) ?>">
                <?= functions::csrfField() ?><input type="hidden" name="do" value="ip_lever"><input type="hidden" name="ip" value="<?= functions::e($b["ip"]) ?>">
                <button type="submit" class="btn btn-line btn-sm">Débannir</button>
            </form>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>
