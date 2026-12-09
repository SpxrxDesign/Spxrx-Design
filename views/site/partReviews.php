<?php
/** Cartes d'avis + note moyenne. Variables : $summary, $reviews, $compact (accueil) */
$t = fn($x, $v = []) => functions::t($x, $v);
$compact = $compact ?? false;
$avg = (float) $summary["avg"];
$fmt = fn($x) => number_format($x, 1, functions::lang() === "fr" ? "," : ".", "");
$star = fn($on) => '<svg viewBox="0 0 24 24" aria-hidden="true" class="'.($on ? "on" : "").'"><path d="M12 2.5l2.9 6.1 6.6.8-4.9 4.6 1.3 6.6L12 17.3l-5.9 3.3 1.3-6.6L2.5 9.4l6.6-.8z"/></svg>';
$stars = function(float $n) use ($star) { $o = ""; for($k = 1; $k <= 5; $k++) $o .= $star($k <= round($n)); return $o; };
?>
<div class="rv-summary">
    <div class="rv-score">
        <strong class="display"><?= $fmt($avg) ?></strong>
        <div>
            <span class="rv-stars rv-stars-lg" role="img" aria-label="<?= $t("{n} sur 5", ["n" => $fmt($avg)]) ?>"><?= $stars($avg) ?></span>
            <span class="rv-count"><?= $t("{n} avis", ["n" => (int) $summary["count"]]) ?></span>
        </div>
    </div>
    <?php if(!$compact): ?>
    <ul class="rv-dist" aria-label="<?= $t("Répartition des notes") ?>">
        <?php foreach($summary["dist"] as $k => $n): $pc = $summary["count"] ? round($n / $summary["count"] * 100) : 0; ?>
        <li><span><?= $k ?> ★</span><span class="rv-bar"><span style="width: <?= $pc ?>%"></span></span><span><?= (int) $n ?></span></li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>
</div>
<div class="rv-grid">
    <?php foreach($reviews as $r): ?>
    <figure class="rv-card">
        <span class="rv-stars" role="img" aria-label="<?= $t("{n} sur 5", ["n" => (int) $r["stars"]]) ?>"><?= $stars((int) $r["stars"]) ?></span>
        <blockquote><?= nl2br(functions::e($r["body"])) ?></blockquote>
        <figcaption>
            <span class="rv-initial" aria-hidden="true"><?= functions::e(mb_strtoupper(mb_substr($r["name"], 0, 1))) ?><?php if($r["avatar"]): ?><img src="<?= functions::e($r["avatar"]) ?>" alt="" width="40" height="40" loading="lazy" onerror="this.remove()"><?php endif; ?></span>
            <span class="rv-who">
                <strong><?= functions::e($r["name"]) ?></strong>
                <small>
                    <?php if($r["verified"]): ?><span class="rv-badge"><?= $t("Client vérifié") ?></span><?php endif; ?>
                    <?= $r["product"] !== "" ? functions::e($r["product"])." · " : "" ?><?= $r["source"] === "discord" ? $t("via Discord") : $t("via le site") ?>
                </small>
            </span>
        </figcaption>
    </figure>
    <?php endforeach; ?>
</div>
