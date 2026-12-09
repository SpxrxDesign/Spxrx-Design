<?php
$s = $settings;
$t = fn($x, $v = []) => functions::t($x, $v);
$works = $works ?? [];
$price = trim((string) ($s["recruit_price"] ?? ""));
$cta = functions::url("Contact?mensuel=1");
$inclus = [
    "Affiches de match et résultats chaque semaine",
    "Mises à jour de tes bannières et réseaux",
    "Présentations de joueurs, transferts et annonces",
    "Retouches de ton logo et de ton identité visuelle",
    "Un interlocuteur unique qui connaît ton équipe",
];
$pourQui = [
    ["Équipes e-sport", "Annonces de matchs, résultats, rosters et transferts tout au long de la saison."],
    ["Clubs de sport", "Affiches de jour de match, calendriers et présentations de joueurs."],
    ["Streamers et créateurs", "Bannières, visuels de planning et nouveautés de chaîne à renouveler."],
    ["Marques et studios", "Visuels réguliers pour tes réseaux, toujours dans ta charte."],
];
$compare = [
    ["Comment tu demandes", "Une demande pour chaque visuel", "Tes demandes au fil du mois, dans une seule conversation"],
    ["Le tarif", "Au visuel ou au forfait", "Un tarif mensuel selon le volume"],
    ["Pour qui", "Un besoin ponctuel : un logo, une bannière", "Une saison complète, des publications régulières"],
];
// Démo : un mois type par profil (exemple affiché comme tel, le volume réel se décide ensemble)
$demo = [
    "esport" => ["Équipe e-sport", [
        ["Annonce de match", "Résultat du match"],
        ["Annonce de match", "Présentation de joueur"],
        ["Annonce de match", "Résultat du match", "Annonce de transfert"],
        ["Annonce de match", "Calendrier du mois suivant", "Mise à jour de la bannière"],
    ]],
    "club" => ["Club de sport", [
        ["Affiche de jour de match", "Score final"],
        ["Affiche de jour de match", "Joueur du match"],
        ["Affiche de jour de match", "Score final"],
        ["Affiche de jour de match", "Calendrier du mois suivant", "Mise à jour de la bannière"],
    ]],
    "streamer" => ["Streamer / créateur", [
        ["Planning de la semaine", "Miniature"],
        ["Planning de la semaine", "Miniature", "Annonce d'événement"],
        ["Planning de la semaine", "Miniature"],
        ["Planning de la semaine", "Nouvelle bannière", "Récap du mois"],
    ]],
];
$steps = [
    ["1", "On en parle", "Tu m'expliques ton équipe, ton rythme et ce dont tu as besoin chaque mois."],
    ["2", "Le devis", "Je te propose un tarif mensuel adapté au volume demandé."],
    ["3", "C'est parti", "Tu m'envoies tes demandes au fil du mois, je m'occupe du reste."],
];
// FAQ remplie dans Admin → Textes du site (vide = pas affichée)
$faq = array_values(array_filter([
    [$t("Combien de visuels par mois ?"), functions::setting($s, "recruit_faq_volume")],
    [$t("Est-ce qu'il y a un engagement ?"), functions::setting($s, "recruit_faq_engagement")],
    [$t("En combien de temps je reçois un visuel ?"), functions::setting($s, "recruit_faq_delai")],
    [$t("Comment se passe le paiement ?"), functions::setting($s, "recruit_faq_paiement")],
], fn($q) => trim($q[1]) !== ""));
?>
<section class="page-hero">
    <div class="wrap">
        <span class="kicker reveal"><?= $t("Me recruter") ?></span>
        <h1 class="page-title reveal"><?= $t("Ton graphiste") ?> <span class="outline"><?= $t("au mois") ?></span></h1>
        <p class="lead reveal"><?= $t("Besoin de visuels toute la saison ? Recrute-moi comme graphiste attitré de ton équipe, ton club ou ta chaîne.") ?></p>
        <div class="actions reveal">
            <a class="btn btn-pink btn-lg" href="<?= functions::e($cta) ?>"><?= $t("Me recruter") ?></a>
            <a class="btn btn-line btn-lg" href="#comparer"><?= $t("À la commande ou au mois ?") ?></a>
        </div>
    </div>
</section>

<section class="section section-tight">
    <div class="wrap recruit-top">
        <article class="price-card hot reveal">
            <span class="price-n">∞</span>
            <h2 class="display"><?= $t("Abonnement mensuel") ?></h2>
            <p><?= $t("Je deviens ton graphiste pour tous tes besoins du mois.") ?></p>
            <ul class="checks"><?php foreach($inclus as $x): ?><li><?= $t($x) ?></li><?php endforeach; ?></ul>
            <div class="price-foot">
                <span class="price"><?= $price !== "" ? $t("À partir de {price}", ["price" => functions::e($price)]) : $t("/mois — tarif variable selon la demande") ?></span>
                <a class="btn btn-pink" href="<?= functions::e($cta) ?>"><?= $t("Me recruter") ?></a>
            </div>
        </article>
        <div class="recruit-who reveal">
            <h2 class="kicker"><?= $t("Pour qui") ?></h2>
            <ul>
                <?php foreach($pourQui as [$h, $d]): ?>
                <li><strong><?= $t($h) ?></strong><span><?= $t($d) ?></span></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</section>

<?php if($works): ?>
<section class="section section-tight" aria-labelledby="recruit-works">
    <div class="wrap">
        <div class="section-head reveal">
            <span class="kicker"><?= $t("Portfolio") ?></span>
            <h2 class="display" id="recruit-works"><?= $t("Le genre de visuels") ?> <span class="outline"><?= $t("chaque mois") ?></span></h2>
            <a class="link-arrow" href="<?= functions::url("Projets") ?>"><?= $t("Tous les projets") ?> →</a>
        </div>
        <ul class="recruit-works">
            <?php foreach($works as $p): ?>
            <li class="reveal">
                <a href="<?= functions::e($p->url()) ?>">
                    <img src="<?= functions::e($p->cover()) ?>" alt="<?= functions::e($p->title()." — ".$p->categoryLabel()) ?>" width="1421" height="1107" loading="lazy">
                    <span class="rw-cat"><?= functions::e($p->categoryLabel()) ?></span>
                    <span class="rw-name"><?= functions::e($p->title()) ?></span>
                </a>
            </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>
<?php endif; ?>

<section class="section section-tight" id="demo" aria-labelledby="recruit-demo">
    <div class="wrap">
        <div class="section-head reveal">
            <span class="kicker"><?= $t("Démo") ?></span>
            <h2 class="display" id="recruit-demo"><?= $t("Un mois") ?> <span class="outline"><?= $t("avec moi") ?></span></h2>
        </div>
        <div class="demo reveal" data-demo>
            <div class="demo-tabs" role="tablist" aria-label="<?= $t("Choisis ton profil") ?>">
                <?php $k = 0; foreach($demo as $key => [$label]): ?>
                <button type="button" role="tab" id="demo-tab-<?= $key ?>" aria-controls="demo-<?= $key ?>" aria-selected="<?= $k === 0 ? "true" : "false" ?>"<?= $k ? ' tabindex="-1"' : "" ?>><?= $t($label) ?></button>
                <?php $k++; endforeach; ?>
            </div>
            <?php $k = 0; foreach($demo as $key => [$label, $weeks]): $total = array_sum(array_map("count", $weeks)); ?>
            <div class="demo-panel" role="tabpanel" id="demo-<?= $key ?>" aria-labelledby="demo-tab-<?= $key ?>"<?= $k ? " hidden" : "" ?>>
                <ol class="demo-weeks">
                    <?php foreach($weeks as $w => $items): ?>
                    <li class="demo-week">
                        <span class="demo-w"><?= $t("Semaine {n}", ["n" => $w + 1]) ?></span>
                        <ul><?php foreach($items as $it): ?><li><?= $t($it) ?></li><?php endforeach; ?></ul>
                    </li>
                    <?php endforeach; ?>
                </ol>
                <p class="demo-total"><strong><?= $t("{n} visuels dans cet exemple", ["n" => $total]) ?></strong> · <?= $t("Exemple : le volume réel se décide ensemble, selon ton rythme.") ?></p>
            </div>
            <?php $k++; endforeach; ?>
            <a class="btn btn-pink" href="<?= functions::e($cta) ?>"><?= $t("Je veux le même") ?></a>
        </div>
    </div>
</section>

<section class="section section-alt" id="comparer" aria-labelledby="recruit-compare">
    <div class="wrap">
        <div class="section-head reveal">
            <span class="kicker"><?= $t("Comparer") ?></span>
            <h2 class="display" id="recruit-compare"><?= $t("À la commande") ?> <span class="outline"><?= $t("ou au mois ?") ?></span></h2>
        </div>
        <div class="compare reveal" role="table" aria-label="<?= $t("À la commande ou au mois ?") ?>">
            <div class="compare-row compare-head" role="row">
                <span role="columnheader"><span class="sr-only"><?= $t("Critère") ?></span></span>
                <span role="columnheader"><?= $t("À la commande") ?></span>
                <span role="columnheader" class="is-hot"><?= $t("Au mois") ?></span>
            </div>
            <?php foreach($compare as [$k, $a, $b]): ?>
            <div class="compare-row" role="row">
                <span role="rowheader" class="compare-k"><?= $t($k) ?></span>
                <span role="cell"><span class="compare-m" aria-hidden="true"><?= $t("À la commande") ?></span><?= $t($a) ?></span>
                <span role="cell" class="is-hot"><span class="compare-m" aria-hidden="true"><?= $t("Au mois") ?></span><?= $t($b) ?></span>
            </div>
            <?php endforeach; ?>
        </div>
        <p class="compare-foot reveal"><?= $t("Juste un visuel à faire ?") ?> <a class="link-arrow" href="<?= functions::url("Services") ?>"><?= $t("Voir les services à la commande") ?> →</a></p>
    </div>
</section>

<section class="section">
    <div class="wrap">
        <div class="section-head reveal">
            <span class="kicker"><?= $t("Processus") ?></span>
            <h2 class="display"><?= $t("Comment ça marche") ?></h2>
        </div>
        <ol class="steps steps-3">
            <?php foreach($steps as [$n, $title, $d]): ?>
            <li class="step reveal"><span class="step-n"><?= $n ?></span><h3><?= $t($title) ?></h3><p><?= $t($d) ?></p></li>
            <?php endforeach; ?>
        </ol>
    </div>
</section>

<?php if($faq): ?>
<section class="section section-alt">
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

<a class="next" href="<?= functions::e($cta) ?>">
    <div class="wrap next-row">
        <span class="kicker"><?= $t("Prêt pour la saison ?") ?></span>
        <span class="next-t"><?= $t("Me recruter") ?></span>
        <span class="next-go" aria-hidden="true">→</span>
    </div>
</a>
