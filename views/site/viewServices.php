<?php
$s = $settings;
$t = fn($x, $v = []) => functions::t($x, $v);
$services = [
    ["01", "Logos", "L'emblème de ton équipe, de ton club ou de ta marque.", ["Logo principal + version simplifiée", "Déclinaisons couleur et noir/blanc", "Fichiers PNG transparents et HD"], $s["price_logos"], false],
    ["02", "Bannières", "Ton identité sur tous tes réseaux.", ["Bannières X, YouTube, Twitch, Discord", "Photos de profil assorties", "Formats prêts à publier"], $s["price_bannieres"], true],
    ["03", "Affiches", "Les visuels de tes jours de match.", ["Annonces de match et résultats", "Présentations de joueurs et transferts", "Calendriers de saison"], $s["price_affiches"], false],
    ["04", "Overlays", "L'habillage de ton stream, à tes couleurs.", ["Overlay Twitch statique", "Assorti à ton logo et à ta bannière", "Fichier PNG prêt à importer dans OBS"], $s["price_overlay"] ?? "", false],
    ["05", "Panels", "Les panneaux sous ta chaîne Twitch.", ["Panels Twitch statiques", "Tu choisis combien il t'en faut", "Assortis à ton overlay"], $s["price_panel"] ?? "", false],
];
// Clé du panier pour chaque carte (même ordre que $services)
$cartKeys = ["logo", "banniere", "affiche", "overlay", "panel"];
$steps = [
    ["1", "Le brief", "Tu m'expliques ton projet, ton équipe et tes couleurs."],
    ["2", "La création", "Je travaille une première proposition."],
    ["3", "Les retouches", "On ajuste ensemble jusqu'à ce que ce soit parfait."],
    ["4", "La livraison", "Tu reçois tes fichiers prêts à publier."],
];
$packs = [];
for($i = 1; $i <= 4; $i++) {
    $name = functions::setting($s, "pack{$i}_name");
    if(trim($name) === "") continue;
    $items = array_values(array_filter(array_map("trim", explode("\n", functions::setting($s, "pack{$i}_items")))));
    $packs[] = [$i, $name, trim((string) ($s["pack{$i}_price"] ?? "")), $items];
}
// Supplément livraison express 24/48 h (Admin → Textes ; vide ou 0 = masqué)
$express = max(0, min(200, (int) ($s["express_pct"] ?? 0)));
// Simulateur (logique et seuils d'Enzo / SpxrxDesign) : seulement si les 3 forfaits existent
$simPacks = [];
foreach($packs as [$i, $name, $price, $items]) $simPacks[$i] = ["name" => $name, "price" => $price, "items" => array_slice($items, 0, 3)];
$sim = isset($simPacks[1], $simPacks[2], $simPacks[3]) ? [
    "packs" => $simPacks, "express" => $express, "contact" => functions::url("Contact"),
    "txt" => [
        "issue_homemade" => $t("un logo d'aspect amateur qui nuit à la crédibilité de ton projet"),
        "issue_outdated" => $t("une identité visuelle dépassée qui ne reflète plus ton niveau actuel"),
        "issue_none" => $t("aucun repère visuel pour identifier ton projet"),
        "issue_harmony" => $t("un manque d'harmonie graphique entre tes différents réseaux"),
        "issue_roster" => $t("un besoin d'unifier l'image de tes joueurs et de tes annonces de roster"),
        "issues" => $t("Ce qui ressort : {list}."), "and" => $t(", ainsi que "),
        "no_issue" => $t("Ton projet a besoin d'une mise à niveau pour gagner en impact visuel."),
        "why_1" => $t("Pour un besoin ciblé, sans frais en trop, le forfait {name} est le bon choix : un visuel percutant et pro, adapté à ta configuration actuelle."),
        "why_2" => $t("Le forfait {name} est le meilleur compromis pour ton projet : de quoi unifier ton image sur tes réseaux sans alourdir ton budget."),
        "why_3" => $t("L'ampleur de ton projet justifie le forfait {name} : une refonte globale pour une image cohérente sur tous tes supports."),
        "outro" => $t("Des visuels harmonisés rendent ton projet plus facile à reconnaître par ta communauté."),
        "b_reco" => $t("Recommandé"), "b_alt" => $t("Alternative"), "b_full" => $t("Option complète"),
        "b_best" => $t("Le meilleur compromis"), "b_high" => $t("Haut de gamme"), "b_light" => $t("Option légère"), "b_flash" => $t("Visuel flash"),
        "from" => $t("Dès {price}"), "quote" => $t("Sur devis"), "plus_pct" => $t("{price} + {pct} %"),
        "express_inc" => $t("Express 24/48 h inclus"),
        "custom_t" => $t("Formule personnalisée"), "custom_badge" => $t("Plus de 500 membres"),
        "custom_d" => $t("Ton projet dépasse les forfaits : on construit une offre sur mesure ensemble."),
        "custom_why" => $t("Avec plus de 500 membres, ton projet a besoin d'une offre sur mesure : on en parle et je te prépare un devis personnalisé."),
        "reason" => $t("Pourquoi ce forfait : {list}."), "r_members" => $t("{n} membres"), "r_views" => $t("{n} vues par mois"), "r_nets" => $t("{n} réseaux"),
        "r_min" => $t("un besoin simple pour l'instant"), "r_and" => $t(" et "), "b_streamer" => $t("Pensé pour les streamers"),
        "custom_cta" => $t("Demander un devis personnalisé"), "contact_custom" => functions::url("Contact?sur_mesure=1"), "cta" => $t("Commander le forfait {name}"), "pick" => $t("Choisir"),
    ],
] : null;
// Tableau comparatif (Admin → Textes du site) : « Critère | forfait 1 | forfait 2 | forfait 3 | forfait 4 »
$cmpRows = [];
foreach(preg_split('/\R/', functions::setting($s, "compare_table")) as $line) {
    $cells = array_map("trim", explode("|", $line));
    if(count($cells) >= 2 && $cells[0] !== "") $cmpRows[] = $cells;
}
// Pack personnalisé : prix à l'unité et remises d'Admin → Textes du site (même panier que le header)
$cfg = Configurator::jsConfig($s);
$cfgItems = $cfg["items"];
$remises = $cfg["remises"];
$faq = array_filter([
    [$t("Combien de temps pour un visuel ?"), functions::setting($s, "faq_delai")],
    [$t("Combien de retouches sont incluses ?"), functions::setting($s, "faq_retouches")],
    [$t("Comment se passe le paiement ?"), functions::setting($s, "faq_paiement")],
    [$t("Tu travailles avec des équipes à l'étranger ?"), functions::setting($s, "faq_etranger")],
], fn($q) => trim($q[1]) !== "");
?>
<section class="page-hero">
    <div class="wrap">
        <span class="kicker reveal"><?= $t("Services") ?></span>
        <h1 class="page-title reveal"><?= $t("Ce que je") ?> <span class="outline"><?= $t("crée") ?></span></h1>
        <p class="lead reveal"><?= $t("Des visuels pensés pour les équipes, les clubs, les joueurs et les créateurs.") ?></p>
    </div>
</section>

<section class="section section-tight">
    <div class="wrap price-cards price-cards-5">
        <?php foreach($services as $si => [$n, $title, $d, $inc, $price, $hot]): $cartKey = $cartKeys[$si]; ?>
        <article class="price-card reveal<?= $hot ? " hot" : "" ?>">
            <?php if($hot): ?><span class="ribbon"><?= $t("Le plus demandé") ?></span><?php endif; ?>
            <span class="price-n"><?= $n ?></span>
            <h2 class="display"><?= $t($title) ?></h2>
            <p><?= $t($d) ?></p>
            <ul class="checks"><?php foreach($inc as $x): ?><li><?= $t($x) ?></li><?php endforeach; ?></ul>
            <div class="price-foot">
                <span class="price"><?= trim($price) === "" ? $t("Sur devis") : ($cartKey === "panel" ? $t("{price} / panel", ["price" => functions::e($price)]) : $t("À partir de {price}", ["price" => functions::e($price)])) ?></span>
                <button class="btn <?= $hot ? "btn-pink" : "btn-line" ?> btn-cart" type="button" data-add-cart="<?= $cartKey ?>"><span class="cart-ico" aria-hidden="true"></span><?= $t("Ajouter au panier") ?></button>
            </div>
        </article>
        <?php endforeach; ?>
    </div>
</section>

<?php if($packs): ?>
<section class="section section-tight packs-section">
    <div class="wrap">
        <div class="section-head reveal">
            <span class="kicker"><?= $t("Forfaits") ?></span>
            <h2 class="display"><?= $t("Tout-en-un") ?></h2>
        </div>
        <div class="packs">
            <?php foreach($packs as $k => [$i, $name, $price, $items]): $hot = $k === 1; ?>
            <article class="pack reveal<?= $hot ? " hot" : "" ?>">
                <?php if($hot): ?><span class="ribbon"><?= $t("Recommandé") ?></span><?php endif; ?>
                <h3 class="display"><?= functions::e($name) ?></h3>
                <?php if($price !== ""): ?>
                <p class="pack-price"><span class="pack-from"><?= $t("À partir de") ?></span><?= functions::e($price) ?></p>
                <?php else: ?>
                <p class="pack-price"><?= $t("Sur devis") ?></p>
                <?php endif; ?>
                <ul class="checks"><?php foreach($items as $x): ?><li><?= functions::e($x) ?></li><?php endforeach; ?></ul>
                <a class="btn <?= $hot ? "btn-pink" : "btn-line" ?>" href="<?= functions::url("Contact?forfait=".$i) ?>"><?= $t("Commander ce forfait") ?></a>
            </article>
            <?php endforeach; ?>
        </div>
        <?php if($express > 0): ?>
        <p class="pack-express reveal"><span class="pack-express-tag"><?= $t("Express") ?></span><?= $t("Livraison en 24/48 h : +{pct} % sur le prix du forfait.", ["pct" => $express]) ?></p>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>

<?php if($cmpRows && count($packs) >= 2): ?>
<section class="section section-tight" id="comparatif" aria-labelledby="cmp-t">
    <div class="wrap">
        <div class="section-head reveal">
            <span class="kicker"><?= $t("Comparatif") ?></span>
            <h2 class="display" id="cmp-t"><?= $t("Ce que contient") ?> <span class="outline"><?= $t("chaque forfait") ?></span></h2>
        </div>
        <div class="cmp-wrap reveal">
            <table class="cmp">
                <caption class="sr-only"><?= $t("Ce que contient chaque forfait") ?></caption>
                <thead><tr><th scope="col"><span class="sr-only"><?= $t("Critère") ?></span></th><?php foreach($packs as $k => [$i, $name, $price]): ?><th scope="col"<?= $k === 1 ? ' class="is-hot"' : "" ?>><?= functions::e($name) ?><small><?= $price !== "" ? $t("Dès {price}", ["price" => functions::e($price)]) : $t("Sur devis") ?></small></th><?php endforeach; ?></tr></thead>
                <tbody>
                <?php foreach($cmpRows as $row): ?>
                    <tr><th scope="row"><?= functions::e($row[0]) ?></th>
                    <?php foreach($packs as $k => [$i]): $v = $row[$i] ?? ""; ?>
                        <td<?= $k === 1 ? ' class="is-hot"' : "" ?>><?php if($v === "✓"): ?><span class="cmp-yes" aria-label="<?= $t("Inclus") ?>">✓</span><?php elseif($v === "" || $v === "—" || $v === "-"): ?><span class="cmp-no" aria-label="<?= $t("Non inclus") ?>">—</span><?php else: ?><?= functions::e($v) ?><?php endif; ?></td>
                    <?php endforeach; ?></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="section section-tight cfg-section" id="pack-perso" aria-labelledby="cfg-t" data-cfg hidden>
    <div class="wrap">
        <div class="section-head reveal">
            <span class="kicker"><?= $t("Pack personnalisé") ?></span>
            <h2 class="display" id="cfg-t"><?= $t("Compose") ?> <span class="outline"><?= $t("ton pack") ?></span></h2>
        </div>
        <div class="cfg">
            <div class="cfg-main">
                <ul class="cfg-items">
                    <?php foreach($cfgItems as $it): ?>
                    <li class="cfg-item" data-item="<?= $it["key"] ?>">
                        <span class="cfg-name"><?= functions::e($it["label"]) ?><small><?= $it["unit"] !== null ? Configurator::money($it["unit"]) : $t("Sur devis") ?></small></span>
                        <span class="qty" role="group" aria-label="<?= functions::e($t("Quantité : {name}", ["name" => $it["label"]])) ?>">
                            <button type="button" data-minus aria-label="<?= functions::e($t("Retirer un(e) {name}", ["name" => $it["label"]])) ?>">−</button>
                            <output data-qty aria-live="polite">0</output>
                            <button type="button" data-plus aria-label="<?= functions::e($t("Ajouter un(e) {name}", ["name" => $it["label"]])) ?>">+</button>
                        </span>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <div class="cfg-opts">
                    <p class="cfg-opts-t"><?= $t("Options") ?> <small><?= $t("(ne comptent pas dans la remise)") ?></small></p>
                    <label class="cfg-opt"><input type="checkbox" data-opt="source"><span><?= $t("Fichier source PSD/AI") ?></span><small><?= ($u = Configurator::amount($s["price_source"] ?? "")) !== null ? "+".Configurator::money($u) : $t("Sur devis") ?></small></label>
                    <?php if($express > 0): ?><label class="cfg-opt"><input type="checkbox" data-opt="express"><span><?= $t("Livraison express 24/48 h") ?></span><small>+<?= $express ?> %</small></label><?php endif; ?>
                    <div class="cfg-opt cfg-opt-qty" data-item="retouches"><span><?= $t("Retouches supplémentaires") ?></span><small><?= ($u = Configurator::amount($s["price_retouche"] ?? "")) !== null ? Configurator::money($u)." / ".$t("retouche") : $t("Sur devis") ?></small>
                        <span class="qty" role="group" aria-label="<?= $t("Retouches supplémentaires") ?>"><button type="button" data-minus aria-label="<?= $t("Une retouche de moins") ?>">−</button><output data-qty aria-live="polite">0</output><button type="button" data-plus aria-label="<?= $t("Une retouche de plus") ?>">+</button></span>
                    </div>
                </div>
                <ul class="cfg-tiers" aria-label="<?= $t("Remises selon le nombre de créations") ?>">
                    <?php foreach($remises as $n => $p): ?><li data-tier="<?= $n ?>"><strong><?= $n ?><?= $n === max(array_keys($remises)) ? "+" : "" ?></strong><span><?= $p ? "-".$p." %" : "0 %" ?></span></li><?php endforeach; ?>
                </ul>
            </div>
            <aside class="cfg-cart" aria-labelledby="cart-t">
                <h3 id="cart-t"><img src="<?= functions::asset("assets/img/panier.png") ?>" alt="" width="28" height="28"><?= $t("Ton panier") ?></h3>
                <div data-cart-sum aria-live="polite"></div>
                <a class="btn btn-pink" href="<?= functions::url("Contact") ?>" data-cart-cta aria-disabled="true"><?= $t("Commander mon pack") ?></a>
            </aside>
        </div>
    </div>
</section>

<?php if($sim): ?>
<section class="section section-tight sim-section" id="simulateur" aria-labelledby="sim-t" data-sim data-config='<?= functions::e(json_encode($sim, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>' hidden>
    <div class="wrap">
        <div class="section-head reveal">
            <span class="kicker"><?= $t("Simulateur") ?></span>
            <h2 class="display" id="sim-t"><?= $t("Quel forfait") ?> <span class="outline"><?= str_replace(" ?", "\u{00A0}?", $t("pour toi ?")) ?></span></h2>
        </div>
        <div class="sim">
            <form class="sim-form" data-sim-form onsubmit="return false">
                <fieldset>
                    <legend><span class="sim-n">1</span><?= $t("Type de projet") ?></legend>
                    <div class="sim-cards">
                        <?php foreach(["esport" => ["Équipe e-sport", "Structure compétitive"], "streamer" => ["Streamer / créateur", "Twitch, Kick, YouTube"], "brand" => ["Marque / studio", "Projet professionnel"], "solo" => ["Joueur solo / autre", "Besoin individuel"]] as $k => [$h, $p]): ?>
                        <label class="sim-card"><input type="radio" name="projectType" value="<?= $k ?>"<?= $k === "esport" ? " checked" : "" ?>><strong><?= $t($h) ?></strong><span><?= $t($p) ?></span></label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>
                <fieldset>
                    <legend><span class="sim-n">2</span><?= $t("Ton identité visuelle actuelle") ?></legend>
                    <div class="sim-cards">
                        <?php foreach(["none" => ["Inexistante", "Tout est à créer"], "homemade" => ["Faite maison", "Bricolée, amateur"], "outdated" => ["Ancienne", "Plus au goût du jour"], "improved" => ["À améliorer", "Base correcte mais incohérente"]] as $k => [$h, $p]): ?>
                        <label class="sim-card"><input type="radio" name="identityState" value="<?= $k ?>"<?= $k === "outdated" ? " checked" : "" ?>><strong><?= $t($h) ?></strong><span><?= $t($p) ?></span></label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>
                <fieldset>
                    <legend><span class="sim-n">3</span><?= $t("Tes réseaux principaux") ?></legend>
                    <div class="chips">
                        <?php foreach(["X / Twitter" => true, "Twitch / Kick" => true, "YouTube" => false, "TikTok" => false, "Discord" => false] as $n => $on): ?>
                        <label class="chip"><input type="checkbox" name="platforms" value="<?= functions::e($n) ?>"<?= $on ? " checked" : "" ?>><?= functions::e($n) ?></label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>
                <div class="sim-group">
                    <p class="sim-legend"><span class="sim-n">4</span><?= $t("Taille de l'équipe / Volume de membres (Max 500, plus = personnalisé)") ?></p>
                    <div class="sim-range">
                        <label for="sim-members-n"><?= $t("Nombre de membres / joueurs :") ?></label>
                        <input type="number" id="sim-members-n" min="1" max="99999" value="10" inputmode="numeric" data-members-n>
                        <input type="range" id="sim-members" min="0" max="1000" step="1" value="0" aria-label="<?= $t("Nombre de membres / joueurs :") ?>" data-members-r>
                    </div>
                </div>
                <div class="sim-group">
                    <p class="sim-legend"><span class="sim-n">5</span><?= $t("Portée / Vues mensuelles estimées (Max 500 000)") ?></p>
                    <div class="sim-range">
                        <label for="sim-views-n"><?= $t("Vues / Impressions :") ?></label>
                        <input type="number" id="sim-views-n" min="50" max="500000" step="1" value="1000" inputmode="numeric" data-views-n>
                        <input type="range" id="sim-views" min="0" max="1000" step="1" value="0" aria-label="<?= $t("Vues / Impressions :") ?>" data-views-r>
                    </div>
                </div>
                <?php if($express > 0): ?>
                <label class="sim-express"><input type="checkbox" name="express"><span><strong><?= $t("Livraison express 24/48 h") ?></strong><small><?= $t("Priorité sur le planning (+{pct} %)", ["pct" => $express]) ?></small></span></label>
                <?php endif; ?>
            </form>
            <div class="sim-result" aria-live="polite">
                <span class="kicker"><?= $t("Diagnostic") ?></span>
                <p class="sim-diag" data-sim-diag></p>
                <ol class="sim-top" data-sim-top></ol>
                <a class="btn btn-pink btn-lg" href="<?= functions::url("Contact?forfait=2") ?>" data-sim-cta><?= $t("Commander") ?></a>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="section section-tight" id="planning">
    <div class="wrap"><?php require PATH_VIEWS."/partPlanning.php"; ?></div>
</section>

<a class="next recruit-link" href="<?= functions::url("Recruter") ?>">
    <div class="wrap next-row">
        <span class="kicker"><?= $t("Besoin de visuels toute l'année ?") ?></span>
        <span class="next-t"><?= $t("Me recruter") ?></span>
        <span class="next-go" aria-hidden="true">→</span>
    </div>
</a>

<section class="section section-alt">
    <div class="wrap">
        <div class="section-head reveal">
            <span class="kicker"><?= $t("Processus") ?></span>
            <h2 class="display"><?= $t("Comment ça marche") ?></h2>
        </div>
        <ol class="steps">
            <?php foreach($steps as [$n, $title, $d]): ?>
            <li class="step reveal"><span class="step-n"><?= $n ?></span><h3><?= $t($title) ?></h3><p><?= $t($d) ?></p></li>
            <?php endforeach; ?>
        </ol>
    </div>
</section>

<?php if($faq): ?>
<script type="application/ld+json"><?= json_encode(["@context" => "https://schema.org", "@type" => "FAQPage", "mainEntity" => array_values(array_map(fn($q) => ["@type" => "Question", "name" => $q[0], "acceptedAnswer" => ["@type" => "Answer", "text" => trim($q[1])]], $faq))], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
<section class="section">
    <div class="wrap faq-grid">
        <div class="reveal">
            <span class="kicker">FAQ</span>
            <h2 class="display"><?= $t("Questions") ?></h2>
        </div>
        <div class="faq">
            <?php foreach($faq as $k => [$q, $a]): ?>
            <details class="faq-item reveal"<?= $k === 0 ? " open" : "" ?>><summary><?= $q ?><span class="faq-ico" aria-hidden="true"></span></summary><p><?= nl2br(functions::e($a)) ?></p></details>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>
