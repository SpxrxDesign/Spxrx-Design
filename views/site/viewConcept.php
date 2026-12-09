<?php
/**
 * Concept team : identité visuelle d'une équipe e-sport fictive (vitrine de SpxrxDesign).
 * Textes FR/EN dans ce fichier : rien à ajouter dans languages/.
 */
$en = functions::lang() === "en";
$L = fn($fr, $enTxt) => $en ? $enTxt : $fr;
$img = fn($f) => functions::asset("assets/img/concept/".$f.".webp");
$colors = [
    ["#FD76FF", $L("Rose principal", "Main pink")],
    ["#FB7BE8", $L("Rose magenta", "Magenta pink")],
    ["#F5ABFA", $L("Rose clair", "Light pink")],
    ["#FFFFFF", $L("Blanc", "White")],
    ["#000000", $L("Noir", "Black")],
];
$logos = [
    ["noir-sur-rose", $L("Noir sur rose", "Black on pink")], ["blanc-sur-rose", $L("Blanc sur rose", "White on pink")], ["rose-sur-noir", $L("Rose sur noir", "Pink on black")],
    ["blanc-sur-noir", $L("Blanc sur noir", "White on black")], ["noir-sur-blanc", $L("Noir sur blanc", "Black on white")], ["rose-sur-blanc", $L("Rose sur blanc", "Pink on white")],
];
$stream = [
    ["stream-bientot", $L("Le stream va bientôt commencer", "Stream starting soon")],
    ["stream-pause", $L("Le stream est en pause", "Stream paused")],
    ["stream-merci", $L("Merci d'avoir regardé le stream", "Thanks for watching")],
];
?>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Lora:wght@700&display=swap">
<link rel="stylesheet" href="<?= functions::asset("assets/css/concept.css") ?>">

<section class="page-hero concept-hero">
    <div class="wrap">
        <span class="kicker reveal">SE · <?= $L("Concept · Identité visuelle", "Concept · Visual identity") ?></span>
        <h1 class="page-title reveal">Concept <span class="outline">team</span></h1>
        <p class="lead reveal"><?= $L("Une identité complète imaginée par SpxrxDesign pour une équipe e-sport fictive : logo, couleurs, typographies, annonces de roster et écrans de stream. Tout ce qu'une équipe utilise au quotidien, pensé comme un seul ensemble.",
            "A full identity designed by SpxrxDesign for a fictional esports team: logo, colours, typography, roster announcements and stream screens. Everything a team uses day to day, designed as one system.") ?></p>
        <ul class="concept-chips reveal" aria-label="<?= $L("Ce que contient le projet", "What the project includes") ?>">
            <?php foreach([$L("Logo", "Logo"), $L("Couleurs", "Colours"), $L("Typographies", "Typography"), $L("Header", "Header"), $L("Roster", "Roster"), $L("Stream", "Stream")] as $c): ?><li><?= $c ?></li><?php endforeach; ?>
        </ul>
    </div>
</section>

<section class="section-tight">
    <div class="wrap">
        <figure class="concept-logo reveal"><img src="<?= $img("logo-principal") ?>" width="1600" height="596" alt="<?= $L("Logo principal de la concept team, blanc lumineux sur fond noir", "Concept team main logo, glowing white on black") ?>"></figure>
    </div>
</section>

<section class="section concept-block" aria-labelledby="c-colors">
    <div class="wrap">
        <div class="section-head reveal"><span class="kicker">01</span><h2 class="display" id="c-colors"><?= $L("Couleurs", "Colours") ?></h2></div>
        <ul class="swatches-c">
            <?php foreach($colors as [$hex, $name]): ?>
            <li class="reveal" style="--c: <?= $hex ?>">
                <span class="sw-color" aria-hidden="true"></span>
                <span class="sw-info"><strong><?= $hex ?></strong><span><?= functions::e($name) ?></span></span>
                <button type="button" class="sw-copy" data-copy="<?= $hex ?>" data-done="<?= $L("Copié", "Copied") ?>" aria-label="<?= $L("Copier", "Copy") ?> <?= $hex ?>"><?= $L("Copier", "Copy") ?></button>
            </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>

<section class="section concept-block section-alt" aria-labelledby="c-fonts">
    <div class="wrap">
        <div class="section-head reveal"><span class="kicker">02</span><h2 class="display" id="c-fonts"><?= $L("Typographies", "Typography") ?></h2></div>
        <div class="fonts-c">
            <article class="font-c reveal">
                <p class="font-c-name">Extenda 20 Micro <span><?= $L("Titres", "Headlines") ?></span></p>
                <img src="<?= $img("police-extenda") ?>" width="1100" height="720" loading="lazy" alt="<?= $L("Alphabet et chiffres en Extenda 20 Micro, avec l'exemple « Roster announcement »", "Extenda 20 Micro alphabet and numbers, with the sample “Roster announcement”") ?>">
            </article>
            <article class="font-c reveal">
                <p class="font-c-name">Lora Bold <span><?= $L("Textes", "Body text") ?></span></p>
                <p class="lora-sample" contenteditable="true" spellcheck="false" aria-label="<?= $L("Aperçu de la police Lora Bold, modifiable", "Editable Lora Bold preview") ?>">ABCDEFGHIJKLM<br>NOPQRSTUVWXYZ<br>abcdefghijklm<br>nopqrstuvwxyz<br>0123456789 #@&amp;</p>
                <p class="font-c-hint"><?= $L("Clique sur le texte pour écrire le tien.", "Click the text to type your own.") ?></p>
            </article>
        </div>
    </div>
</section>

<section class="section concept-block" aria-labelledby="c-logo">
    <div class="wrap">
        <div class="section-head reveal"><span class="kicker">03</span><h2 class="display" id="c-logo"><?= $L("Logo", "Logo") ?> <span class="outline"><?= $L("et déclinaisons", "and variants") ?></span></h2></div>
        <ul class="logos-c">
            <?php foreach($logos as [$f, $label]): ?>
            <li class="reveal"><figure><img src="<?= $img("logo-".$f) ?>" width="951" height="404" loading="lazy" alt="<?= $L("Logo", "Logo") ?> — <?= functions::e($label) ?>"><figcaption><?= functions::e($label) ?></figcaption></figure></li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>

<section class="section concept-block section-alt" aria-labelledby="c-header">
    <div class="wrap">
        <div class="section-head reveal"><span class="kicker">04</span><h2 class="display" id="c-header">Header</h2></div>
        <figure class="concept-wide reveal"><a href="<?= $img("header") ?>" target="_blank" rel="noopener"><img src="<?= $img("header") ?>" width="1800" height="720" loading="lazy" alt="<?= $L("Bannière « Esport team — since 2026, concept team » aux couleurs de l'équipe", "“Esport team — since 2026, concept team” banner in the team colours") ?>"></a></figure>
    </div>
</section>

<section class="section concept-block" aria-labelledby="c-com">
    <div class="wrap">
        <div class="section-head reveal"><span class="kicker">05</span><h2 class="display" id="c-com"><?= $L("Communication", "Communication") ?></h2></div>
        <p class="concept-note reveal"><?= $L("Annonces de roster : un même gabarit pour chaque jeu, il suffit de changer le titre et les joueurs.", "Roster announcements: one template for every game, just swap the title and the players.") ?></p>
        <div class="posters-c">
            <?php foreach([["roster-valorant", "Valorant"], ["roster-fortnite", "Fortnite"]] as [$f, $game]): ?>
            <figure class="reveal"><a href="<?= $img($f) ?>" target="_blank" rel="noopener"><img src="<?= $img($f) ?>" width="1400" height="1980" loading="lazy" alt="<?= $L("Affiche « Roster announcement » ", "“Roster announcement” poster ") ?><?= $game ?>"></a><figcaption>Roster announcement · <?= $game ?></figcaption></figure>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section concept-block section-alt" aria-labelledby="c-stream">
    <div class="wrap">
        <div class="section-head reveal"><span class="kicker">06</span><h2 class="display" id="c-stream">Stream</h2></div>
        <div class="streams-c">
            <?php foreach($stream as [$f, $label]): ?>
            <figure class="reveal"><a href="<?= $img($f) ?>" target="_blank" rel="noopener"><img src="<?= $img($f) ?>" width="1359" height="764" loading="lazy" alt="<?= $L("Écran de stream : ", "Stream screen: ").functions::e($label) ?>"></a><figcaption><?= functions::e($label) ?></figcaption></figure>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section">
    <div class="wrap concept-cta reveal">
        <div>
            <span class="kicker"><?= $L("Ton équipe", "Your team") ?></span>
            <h2 class="display"><?= $L("La même chose", "The same thing") ?> <span class="outline"><?= $L("pour toi ?", "for you?") ?></span></h2>
            <p><?= $L("Logo, couleurs, annonces et écrans de stream : tout ça fait partie d'une identité complète.", "Logo, colours, announcements and stream screens: it's all part of a full identity.") ?></p>
        </div>
        <div class="actions">
            <a class="btn btn-pink btn-lg" href="<?= functions::url("Contact?forfait=3") ?>"><?= $L("Commander mon identité", "Order my identity") ?></a>
            <a class="btn btn-line btn-lg" href="<?= functions::url("Services#comparatif") ?>"><?= $L("Voir les forfaits", "See the packages") ?></a>
        </div>
    </div>
</section>

<script>
document.querySelectorAll('[data-copy]').forEach(function (b) {
  b.addEventListener('click', function () {
    var txt = b.getAttribute('data-copy'), label = b.textContent;
    var done = function () { b.textContent = b.getAttribute('data-done'); b.classList.add('ok'); setTimeout(function () { b.textContent = label; b.classList.remove('ok'); }, 1400); };
    if (navigator.clipboard) navigator.clipboard.writeText(txt).then(done, function () {}); else done();
  });
});
</script>
