<?php $fmt = fn($x) => number_format((float) $x, 1, ",", ""); ?>
<div class="head">
    <div><h1>Avis clients</h1><p>Les avis laissés sur le site et sur Discord (<code>/avis</code>). Masquer un avis le retire du site et de Discord.</p></div>
</div>

<div class="stats">
    <div class="card stat"><span>Note moyenne</span><strong><?= $summary["count"] ? $fmt($summary["avg"])." / 5" : "—" ?></strong></div>
    <div class="card stat"><span>Avis visibles</span><strong><?= (int) $summary["count"] ?></strong></div>
    <div class="card stat"><span>5 étoiles</span><strong><?= (int) ($summary["dist"][5] ?? 0) ?></strong></div>
    <div class="card stat"><span>3 étoiles ou moins</span><strong><?= (int) (($summary["dist"][3] ?? 0) + ($summary["dist"][2] ?? 0) + ($summary["dist"][1] ?? 0)) ?></strong></div>
</div>

<div class="card" style="margin-top: 18px;">
    <h2>Tous les avis (<?= count($reviews) ?>)</h2>
    <?php if(!$reviews): ?><p style="color: var(--muted);">Aucun avis pour l'instant. Ils arrivent avec <code>/avis</code> sur Discord ou depuis l'espace client.</p><?php endif; ?>
    <div class="rows">
        <?php foreach($reviews as $r): $hidden = $r["status"] === "hidden"; ?>
        <div class="row-link" style="cursor: default; align-items: flex-start;<?= $hidden ? " opacity: .55;" : "" ?>">
            <span class="avatar" aria-hidden="true" style="position: relative; overflow: hidden;"><?= functions::e(mb_substr($r["name"], 0, 1)) ?><?php if($r["avatar"]): ?><img src="<?= functions::e($r["avatar"]) ?>" alt="" style="position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover;" onerror="this.remove()"><?php endif; ?></span>
            <span class="grow" style="display: flex; flex-direction: column; gap: 4px;">
                <span>
                    <span style="color: var(--pink); letter-spacing: 1px;" aria-label="<?= (int) $r["stars"] ?> sur 5"><?= ReviewManager::starsText((int) $r["stars"]) ?></span>
                    <?= functions::e($r["name"]) ?>
                    <?php if($r["verified"]): ?><span class="pill on">Client vérifié</span><?php endif; ?>
                    <span class="pill off"><?= $r["source"] === "discord" ? "Discord" : "Site" ?></span>
                    <?php if($hidden): ?><span class="pill">Masqué</span><?php endif; ?>
                </span>
                <span style="font-weight: 400; white-space: pre-line;"><?= functions::e($r["body"]) ?></span>
                <span style="color: var(--muted); font-weight: 400; font-size: 14px;">
                    <?= $r["product"] !== "" ? functions::e($r["product"])." · " : "" ?><?= functions::timeAgo($r["updated_at"]) ?><?= $r["user_email"] ? " · ".functions::e($r["user_email"]) : "" ?>
                </span>
            </span>
            <form method="post" action="<?= functions::url("Admin/Avis/".$r["id"]."/Statut") ?>">
                <?= functions::csrfField() ?>
                <input type="hidden" name="status" value="<?= $hidden ? "visible" : "hidden" ?>">
                <button type="submit" class="icon-btn" aria-label="<?= $hidden ? "Afficher" : "Masquer" ?> l'avis de <?= functions::e($r["name"]) ?>" title="<?= $hidden ? "Afficher" : "Masquer" ?>"><?= Icons::get("eye") ?></button>
            </form>
            <form method="post" action="<?= functions::url("Admin/Avis/".$r["id"]."/Supprimer") ?>" data-confirm="Supprimer définitivement l'avis de « <?= functions::e($r["name"]) ?> » ?">
                <?= functions::csrfField() ?>
                <button type="submit" class="icon-btn danger" aria-label="Supprimer l'avis de <?= functions::e($r["name"]) ?>"><?= Icons::get("trash") ?></button>
            </form>
        </div>
        <?php endforeach; ?>
    </div>
</div>
