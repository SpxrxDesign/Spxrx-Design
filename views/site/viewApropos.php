<?php
$s = $settings;
$t = fn($x, $v = []) => functions::t($x, $v);
$why = [
    ["01", "Créations personnalisées", "Je transforme tes idées, tes goûts et tes inspirations en visuels qui te ressemblent vraiment."],
    ["02", "Accompagnement individuel", "Tu échanges directement avec moi dans ta messagerie : aperçus à valider, retouches et suivi de chaque étape jusqu'à la livraison."],
    ["03", "Livraison adaptée à tes besoins", "Le planning en direct te montre le prochain créneau libre, et la livraison express existe quand c'est urgent."],
];
$poster = is_file(__DIR__."/../../assets/img/pourquoi-spxrxdesign.jpg") ? functions::asset("assets/img/pourquoi-spxrxdesign.jpg") : null;
// Équipes, joueurs, créateurs et structures (Admin → Textes du site) : « Nom | Type | lien »
$refs = [];
foreach(preg_split('/\R/', (string) ($s["references"] ?? "")) as $line) {
    $c = array_map("trim", explode("|", $line));
    if($c[0] === "") continue;
    $url = $c[2] ?? "";
    $refs[] = [$c[0], $c[1] ?? "", filter_var($url, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', $url) ? $url : null];
}
?>
<section class="page-hero">
    <div class="wrap">
        <span class="kicker reveal"><?= $t("À propos") ?></span>
        <h1 class="page-title reveal">Spxrx <span class="outline">Design</span></h1>
    </div>
</section>

<section class="section section-tight">
    <div class="wrap about-grid">
        <div class="about-logo reveal"><?= functions::logoSvg("", $t("Logo SpxrxDesign")) ?></div>
        <div class="about-text reveal">
            <h2 class="display"><?= functions::e(preg_replace('/\s+([?!:;»])/u', "\u{00A0}$1", (string) functions::setting($s, "about_title"))) ?></h2>
            <p><?= nl2br(functions::e(functions::setting($s, "about_text"))) ?></p>
            <?php if(($p2 = functions::setting($s, "about_text_2")) !== ""): ?><p><?= nl2br(functions::e($p2)) ?></p><?php endif; ?>
            <div class="actions"><a class="btn btn-pink" href="<?= functions::url("Projets") ?>"><?= $t("Voir mes projets") ?></a><a class="btn btn-line" href="<?= functions::url("Contact") ?>"><?= $t("Me contacter") ?></a></div>
        </div>
    </div>
</section>

<section class="section section-alt">
    <div class="wrap">
        <span class="kicker reveal"><?= $t("Mes univers") ?></span>
        <ul class="universes">
            <?php foreach(["E-sport", "Football", "Sport automobile", "Gaming", "Musique", "Publicité"] as $k => $u): ?><li class="reveal"><span class="u-n"><?= str_pad($k + 1, 2, "0", STR_PAD_LEFT) ?></span><?= $t($u) ?></li><?php endforeach; ?>
        </ul>
    </div>
</section>

<section class="section" aria-labelledby="why-t">
    <div class="wrap why">
        <div class="why-text">
            <div class="section-head reveal">
                <span class="kicker"><?= $t("Pourquoi moi") ?></span>
                <h2 class="display" id="why-t"><?= $t("Pourquoi choisir") ?> <span class="outline">Spxrx Design ?</span></h2>
            </div>
            <ol class="why-list">
                <?php foreach($why as [$n, $h, $d]): ?>
                <li class="reveal"><span class="why-n" aria-hidden="true"><?= $n ?></span><div><h3><?= $t($h) ?></h3><p><?= $t($d) ?></p></div></li>
                <?php endforeach; ?>
            </ol>
            <div class="actions reveal"><a class="btn btn-pink" href="<?= functions::url("Contact") ?>"><?= $t("Commander un visuel") ?></a><a class="btn btn-line" href="<?= functions::url("Services#comparatif") ?>"><?= $t("Voir les forfaits") ?></a></div>
        </div>
        <?php if($poster): ?>
        <a class="why-poster reveal" href="<?= functions::e($poster) ?>" target="_blank" rel="noopener">
            <img src="<?= functions::e($poster) ?>" width="1415" height="1999" loading="lazy" alt="<?= $t("Affiche « Pourquoi travailler avec moi ? » : graphiste e-sport et sport, des visuels uniques, tarifs et forfaits, ouvert aux commandes.") ?>">
        </a>
        <?php endif; ?>
    </div>
</section>

<?php if($refs): ?>
<section class="section section-alt" aria-labelledby="refs-t">
    <div class="wrap">
        <div class="section-head reveal">
            <span class="kicker"><?= $t("Références") ?></span>
            <h2 class="display" id="refs-t"><?= $t("Ils m'ont fait") ?> <span class="outline"><?= $t("confiance") ?></span></h2>
            <a class="link-arrow" href="<?= functions::url("Projets") ?>"><?= $t("Voir les projets") ?> →</a>
        </div>
        <ul class="refs">
            <?php foreach($refs as [$name, $type, $url]): ?>
            <li class="reveal">
                <?php if($url): ?><a href="<?= functions::e($url) ?>" target="_blank" rel="noopener"><strong><?= functions::e($name) ?></strong><?php if($type !== ""): ?><span><?= functions::e($type) ?></span><?php endif; ?><i aria-hidden="true">↗</i></a>
                <?php else: ?><div><strong><?= functions::e($name) ?></strong><?php if($type !== ""): ?><span><?= functions::e($type) ?></span><?php endif; ?></div><?php endif; ?>
            </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>
<?php endif; ?>
