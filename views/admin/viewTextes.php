<?php
$f = function(string $name, string $label, bool $area = false, int $rows = 3, string $hint = "") use ($s) {
    $val = functions::e($s[$name] ?? "");
    $h = $hint ? ' <small>'.$hint.'</small>' : '';
    if($area) return '<label class="field">'.$label.$h.'<textarea name="'.$name.'" rows="'.$rows.'">'.$val.'</textarea></label>';
    return '<label class="field">'.$label.$h.'<input type="text" name="'.$name.'" value="'.$val.'"></label>';
};
?>
<div class="head">
    <div><h1>Textes du site</h1><p>Modifie les textes, tes prix et tes réseaux sans toucher au code.</p></div>
</div>

<form class="cols" method="post" action="<?= functions::url("Admin/Textes") ?>">
    <?= functions::csrfField() ?>
    <div class="wide">
        <div class="card stack">
            <h2 style="margin: 0;">Disponibilité</h2>
            <p style="margin: 0; color: var(--muted);">Affichée sur l'accueil et la page Contact. Se change aussi depuis Discord avec <code>/dispo</code>.</p>
            <?php if(($s["planning_auto"] ?? "1") === "1" && Planning::capacity($s) !== null): ?><p class="hint" style="margin: 0;">La dispo automatique est active : l'état ci-dessous est remplacé par celui du <a href="<?= functions::url("Admin/Planning") ?>">Planning</a>. La petite note, si tu en mets une, reste affichée.</p><?php endif; ?>
            <div class="grid-3">
                <label class="field">État
                    <select name="availability">
                        <?php foreach(functions::AVAILABILITY as $k => $label): ?><option value="<?= $k ?>"<?= ($s["availability"] ?? "ouvert") === $k ? " selected" : "" ?>><?= $label ?></option><?php endforeach; ?>
                    </select>
                </label>
                <?= $f("availability_note", "Petite note", false, 1, "(ex. : retour le 3 novembre)") ?>
                <?= $f("availability_note_en", "Note en anglais", false, 1, "(optionnel)") ?>
            </div>
        </div>
        <div class="card stack">
            <h2 style="margin: 0;">Accueil</h2>
            <?= $f("hero_label", "Petite ligne au-dessus du nom") ?>
            <?= $f("hero_text", "Phrase de présentation", true, 3) ?>
        </div>
        <div class="card stack">
            <h2 style="margin: 0;">À propos</h2>
            <?= $f("about_title", "Titre") ?>
            <?= $f("about_text", "Premier paragraphe", true, 5) ?>
            <?= $f("about_text_2", "Deuxième paragraphe", true, 4, "(optionnel)") ?>
        </div>
        <div class="card stack">
            <h2 style="margin: 0;">Services et prix</h2>
            <p style="margin: 0; color: var(--muted);">Laisse vide pour afficher « Sur devis ». Ex. : 30 €</p>
            <div class="grid-3">
                <?= $f("price_logos", "Logos — à partir de") ?>
                <?= $f("price_bannieres", "Bannières — à partir de") ?>
                <?= $f("price_affiches", "Affiches — à partir de") ?>
            </div>
        </div>
        <div class="card stack">
            <h2 style="margin: 0;">Forfaits</h2>
            <p style="margin: 0; color: var(--muted);">Affichés sur la page Services avec un bouton « Commander ce forfait ». Un élément par ligne. Le prix s'affiche avec « À partir de ». Prix vide = « Sur devis ».</p>
            <div class="grid-2">
                <?php for($i = 1; $i <= 4; $i++): ?>
                <div class="stack" style="gap: 10px;">
                    <?= $f("pack{$i}_name", "Forfait $i — nom".($i === 4 ? " (vide = masqué)" : "")) ?>
                    <?= $f("pack{$i}_price", "Prix", false, 1, "(ex. : 60 €)") ?>
                    <?= $f("pack{$i}_items", "Ce qui est inclus", true, 5) ?>
                </div>
                <?php endfor; ?>
            </div>
            <div class="grid-3">
                <?= $f("express_pct", "Livraison express 24/48 h — supplément en %", false, 1, "(vide ou 0 = pas affiché)") ?>
            </div>
        </div>
        <div class="card stack">
            <h2 style="margin: 0;">Tableau comparatif des forfaits</h2>
            <p style="margin: 0; color: var(--muted);">Page Services. Une ligne par critère : <code>Critère | forfait 1 | forfait 2 | forfait 3 | forfait 4</code>. Mets <code>✓</code> pour inclus, <code>—</code> pour non inclus, ou un texte (ex. : 3, Illimitées). Vérifie que ça colle à tes forfaits.</p>
            <?= $f("compare_table", "Lignes du tableau", true, 10) ?>
        </div>
        <div class="card stack">
            <h2 style="margin: 0;">Pack personnalisé (configurateur)</h2>
            <p style="margin: 0; color: var(--muted);">Page Services, section « Compose ton pack ». Logo, bannière et affiche reprennent les prix de « Services et prix ». Prix vide = « Sur devis » (pas compté dans le total).</p>
            <div class="grid-3">
                <?= $f("price_identite", "Identité visuelle — prix", false, 1, "(ex. : 40 €)") ?>
                <?= $f("price_overlay", "Overlay Twitch statique — prix") ?>
                <?= $f("price_panel", "Panel Twitch statique — prix par panel") ?>
                <?= $f("price_source", "Option fichier source PSD/AI — prix") ?>
                <?= $f("price_retouche", "Option retouche supplémentaire — prix") ?>
                <?= $f("config_remises", "Remises en % selon le nombre de créations", false, 1, "(1, 2, 3, 4, 5 et plus — ex. : 0,5,10,15,20)") ?>
            </div>
        </div>
        <div class="card stack">
            <h2 style="margin: 0;">Me recruter (graphiste au mois)</h2>
            <p style="margin: 0; color: var(--muted);">Page /Recruter. Prix vide = « tarif variable selon la demande ». Une question sans réponse n'apparaît pas.</p>
            <?= $f("recruit_price", "Abonnement — à partir de", false, 1, "(ex. : 150 € / mois)") ?>
            <?= $f("recruit_faq_volume", "Combien de visuels par mois ?", true, 2) ?>
            <?= $f("recruit_faq_engagement", "Est-ce qu'il y a un engagement ?", true, 2) ?>
            <?= $f("recruit_faq_delai", "En combien de temps je reçois un visuel ?", true, 2) ?>
            <?= $f("recruit_faq_paiement", "Comment se passe le paiement ?", true, 2) ?>
        </div>
        <div class="card stack">
            <h2 style="margin: 0;">Questions fréquentes</h2>
            <p style="margin: 0; color: var(--muted);">Une question sans réponse n'apparaît pas sur le site.</p>
            <?= $f("faq_delai", "Combien de temps pour un visuel ?", true, 2) ?>
            <?= $f("faq_retouches", "Combien de retouches sont incluses ?", true, 2) ?>
            <?= $f("faq_paiement", "Comment se passe le paiement ?", true, 2) ?>
            <?= $f("faq_etranger", "Tu travailles avec des équipes à l'étranger ?", true, 2) ?>
        </div>
        <div class="card stack">
            <h2 style="margin: 0; display: flex; align-items: center; gap: 10px;"><img src="<?= functions::asset("assets/img/flags/gb.svg") ?>" alt="" width="22" height="22" style="border-radius: 999px; object-fit: cover;"> Version anglaise</h2>
            <p style="margin: 0; color: var(--muted);">Ce qui s'affiche sur le site en anglais (/en/). Un champ vide = le texte français est utilisé.</p>
            <?= $f("hero_label_en", "Accueil — petite ligne") ?>
            <?= $f("hero_text_en", "Accueil — phrase de présentation", true, 3) ?>
            <?= $f("about_title_en", "À propos — titre") ?>
            <?= $f("about_text_en", "À propos — premier paragraphe", true, 5) ?>
            <?= $f("about_text_2_en", "À propos — deuxième paragraphe", true, 4) ?>
            <?= $f("faq_delai_en", "FAQ — How long does a design take?", true, 2) ?>
            <?= $f("faq_retouches_en", "FAQ — How many revisions are included?", true, 2) ?>
            <?= $f("faq_paiement_en", "FAQ — How does payment work?", true, 2) ?>
            <?= $f("faq_etranger_en", "FAQ — Do you work with teams abroad?", true, 2) ?>
            <?= $f("compare_table_en", "Comparison table (same format, vide = version française)", true, 6) ?>
            <?= $f("recruit_faq_volume_en", "Hire me — How many designs per month?", true, 2) ?>
            <?= $f("recruit_faq_engagement_en", "Hire me — Is there a commitment?", true, 2) ?>
            <?= $f("recruit_faq_delai_en", "Hire me — How fast do I get a design?", true, 2) ?>
            <?= $f("recruit_faq_paiement_en", "Hire me — How does payment work?", true, 2) ?>
            <?php for($i = 1; $i <= 4; $i++): ?>
            <?= $f("pack{$i}_name_en", "Package $i — name") ?>
            <?= $f("pack{$i}_items_en", "Package $i — included (one per line)", true, 3) ?>
            <?php endfor; ?>
        </div>
    </div>
    <div class="narrow">
        <div class="card stack">
            <h2 style="margin: 0;">Ils m'ont fait confiance</h2>
            <p style="margin: 0; color: var(--muted);">Page À propos. Une ligne par équipe, joueur, créateur ou structure : <code>Nom | Type | lien</code> (type et lien optionnels). Vide = section masquée.</p>
            <?= $f("references", "Références", true, 6, "(ex. : Team Nova | Équipe e-sport | https://x.com/teamnova)") ?>
        </div>
        <div class="card stack">
            <h2 style="margin: 0;">Réseaux</h2>
            <?= $f("discord", "Discord", false, 1, "(pseudo)") ?>
            <?= $f("instagram", "Instagram", false, 1, "(pseudo ou lien)") ?>
            <?= $f("tiktok", "TikTok", false, 1, "(pseudo ou lien)") ?>
            <?= $f("x", "X", false, 1, "(pseudo ou lien)") ?>
            <?= $f("behance", "Behance", false, 1, "(lien)") ?>
        </div>
        <div class="card stack" id="paiements">
            <h2 style="margin: 0;">Paiements</h2>
            <?= $f("paypal_me", "PayPal.me", false, 1, "(nom ou lien paypal.me/…)") ?>
            <label class="field">Devise
                <select name="currency">
                    <?php foreach(["EUR" => "Euro (€)", "CAD" => "Dollar canadien ($ CA)", "USD" => "Dollar US ($ US)", "CHF" => "Franc suisse", "GBP" => "Livre (£)"] as $k => $label): ?><option value="<?= $k ?>"<?= ($s["currency"] ?? "EUR") === $k ? " selected" : "" ?>><?= $label ?></option><?php endforeach; ?>
                </select>
            </label>
            <?= $f("retouches_incluses", "Retouches incluses par commande", false, 1, "(le client voit son compteur)") ?>
        </div>
        <div class="card stack">
            <h2 style="margin: 0;">Notifications</h2>
            <?= $f("notify_email", "Courriel qui reçoit les messages des clients", false, 1, "(nouvelles demandes + messages pas lus après ".(int) NOTIFY_DELAY_MIN." min)") ?>
        </div>
        <button class="btn btn-pink btn-block" type="submit">Enregistrer les changements</button>
    </div>
</form>
