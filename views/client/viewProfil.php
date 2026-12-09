<?php
    $t = fn($text, $vars = []) => functions::t($text, $vars);
    $draft = is_array($draft ?? null) ? array_merge(ProfileManager::emptyProfile((string) ($me["name"] ?? "")), $draft) : ProfileManager::emptyProfile((string) ($me["name"] ?? ""));
    $socialNames = ["discord" => "Discord", "instagram" => "Instagram", "snapchat" => "Snapchat", "tiktok" => "TikTok", "youtube" => "YouTube", "twitch" => "Twitch", "spotify" => "Spotify", "steam" => "Steam", "x" => "X / Twitter", "github" => "GitHub", "facebook" => "Facebook", "reddit" => "Reddit", "telegram" => "Telegram", "pinterest" => "Pinterest", "linkedin" => "LinkedIn"];
    $sections = ["general" => "Général", "avatar" => "Avatar", "banner" => "Bannière", "background" => "Arrière-plan", "main" => "Image principale", "socials" => "Réseaux sociaux", "links" => "Liens personnalisés", "music" => "Musique", "appearance" => "Apparence"];
    $assetUrl = static fn($path) => is_string($path) && strpos($path, "uploads/profiles/") === 0 ? rtrim(SITE_URL, "/")."/".$path : (is_string($path) ? $path : "");
    $avatarUrl = !empty($draft["avatar_discord"]) && !empty($discord["avatar"]) ? $discord["avatar"] : $assetUrl($draft["avatar"] ?? "");
    $bannerUrl = !empty($draft["banner_discord"]) && !empty($discord["banner"]) ? $discord["banner"] : $assetUrl($draft["banner"] ?? "");
    $mainImageUrl = $assetUrl($draft["main_image"] ?? "");
    $displayName = trim((string) ($draft["display_name"] ?? "")) ?: (string) ($me["name"] ?? $slug);
    $linkRows = is_array($draft["links"] ?? null) ? array_values($draft["links"]) : [];
    if(!$linkRows) $linkRows = [["label" => "", "url" => ""]];
    $daily = array_column($stats["daily"] ?? [], "visits", "visit_day");
    $maxDaily = max(1, ...array_map("intval", $daily));
?>
<header class="head">
    <div><span class="kicker"><?= $t("Espace personnel") ?></span><h1><?= $t("Mon profil") ?></h1><p><?= $t("Crée ta page, teste-la en aperçu puis publie-la quand elle te ressemble.") ?></p></div>
    <div class="profile-top-actions">
        <?php if(!empty($publicUrl)): ?><a class="btn btn-line" href="<?= functions::e($publicUrl) ?>" target="_blank" rel="noopener"><?= Icons::get("ext") ?> <?= $t("Voir mon profil") ?></a><?php endif; ?>
        <a class="btn btn-line" href="<?= functions::url("Profil/Apercu") ?>" target="_blank" rel="noopener"><?= Icons::get("eye") ?> <?= $t("Prévisualiser") ?></a>
    </div>
</header>
<?php if(!empty($errors)): ?><div class="alert alert-error" role="alert"><strong><?= $t("Vérifie ces points :") ?></strong><ul><?php foreach($errors as $error): ?><li><?= functions::e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<section class="profile-summary" aria-label="<?= functions::e($t("État du profil")) ?>">
    <div class="profile-summary-copy"><span class="profile-state <?= !empty($profile["is_published"]) ? "is-live" : "" ?>"><i aria-hidden="true"></i><?= !empty($profile["is_published"]) ? $t("Publié") : $t("Brouillon") ?></span><strong><?= !empty($profile["is_published"]) ? $t("Ton profil est visible") : $t("Ton profil n'est pas encore public") ?></strong><span><?= !empty($profile["is_published"]) ? $t("Adresse actuelle") . ": ".SITE_URL."/".functions::e($profile["slug"]) : $t("Choisis un pseudo, enregistre puis publie pour créer ton lien public.") ?></span><span><?= $t("Dernière modification") ?> : <?= functions::e(date("d/m/Y H:i", strtotime((string) ($profile["updated_at"] ?? "now")))) ?></span></div>
    <div class="profile-summary-actions">
        <form method="post" action="<?= functions::url("Profil/Publier") ?>" data-confirm="<?= functions::e($t("Publier la dernière version enregistrée ?")) ?>"><?= functions::csrfField() ?><button type="submit" class="btn btn-pink"<?= empty($profile["draft_json"]) ? " disabled" : "" ?>><?= !empty($profile["is_published"]) ? $t("Publier les changements") : $t("Publier mon profil") ?></button></form>
        <?php if(!empty($profile["published_json"])): ?><form method="post" action="<?= functions::url("Profil/Annuler") ?>" data-confirm="<?= functions::e($t("Remplacer ton brouillon par ta dernière version publiée ?")) ?>"><?= functions::csrfField() ?><button type="submit" class="btn btn-line"><?= $t("Restaurer la version publiée") ?></button></form><?php endif; ?>
        <?php if(!empty($profile["is_published"])): ?><form method="post" action="<?= functions::url("Profil/Retirer") ?>" data-confirm="<?= functions::e($t("Retirer ton profil de la publication ?")) ?>"><?= functions::csrfField() ?><button type="submit" class="btn btn-line"><?= $t("Retirer mon profil") ?></button></form><?php endif; ?>
        <button class="btn btn-line" type="button" data-copy-profile="<?= functions::e($publicUrl ?? "") ?>"<?= empty($publicUrl) ? " disabled" : "" ?>><?= $t("Copier mon lien") ?></button><span class="sr-only" id="profile-copy-state" role="status" data-copy-success="<?= functions::e($t("Lien copié")) ?>"></span>
    </div>
</section>
<section class="profile-stats" aria-label="<?= functions::e($t("Statistiques des visites")) ?>">
    <article><span><?= $t("Visites totales") ?></span><strong><?= (int) ($stats["total"] ?? 0) ?></strong></article>
    <article><span><?= $t("Aujourd'hui") ?></span><strong><?= (int) ($stats["today"] ?? 0) ?></strong></article>
    <article><span><?= $t("7 derniers jours") ?></span><strong><?= (int) ($stats["week"] ?? 0) ?></strong></article>
    <article><span><?= $t("Ce mois-ci") ?></span><strong><?= (int) ($stats["month"] ?? 0) ?></strong></article>
    <div class="profile-chart" role="img" aria-label="<?= functions::e($t("Visites quotidiennes des sept derniers jours")) ?>">
        <?php for($i = 6; $i >= 0; $i--): $day = date("Y-m-d", strtotime("-$i days")); $count = (int) ($daily[$day] ?? 0); ?>
            <span class="profile-chart-day"><i style="--bar: <?= max(4, (int) round(($count / $maxDaily) * 100)) ?>%"></i><small><?= functions::e(functions::dateShort($day)[0]) ?></small></span>
        <?php endfor; ?>
    </div>
</section>
<form class="profile-editor" method="post" action="<?= functions::url("Profil") ?>" enctype="multipart/form-data" data-profile-editor>
    <?= functions::csrfField() ?><input type="hidden" name="action" value="save">
    <aside class="profile-categories" aria-label="<?= functions::e($t("Sections de l'éditeur")) ?>">
        <p class="profile-side-label"><?= $t("PERSONNALISER") ?></p>
        <nav role="tablist" aria-label="<?= functions::e($t("Catégories du profil")) ?>">
            <?php foreach($sections as $key => $label): ?><button type="button" role="tab" id="profile-tab-<?= functions::e($key) ?>" aria-controls="profile-section-<?= functions::e($key) ?>" aria-selected="<?= $key === "general" ? "true" : "false" ?>" class="<?= $key === "general" ? "is-active" : "" ?>" data-profile-tab="<?= functions::e($key) ?>"><?= Icons::get($key === "general" ? "user" : ($key === "socials" || $key === "links" ? "ext" : "image")) ?><span><?= functions::e($t($label)) ?></span></button><?php endforeach; ?>
        </nav>
        <div class="profile-save-block"><p id="profile-save-state" role="status" data-unsaved="<?= functions::e($t("Modifications non enregistrées")) ?>" data-saving="<?= functions::e($t("Enregistrement…")) ?>"><?= $t("Brouillon enregistré") ?></p><button class="btn btn-pink btn-block" type="submit"><?= $t("Enregistrer le brouillon") ?></button></div>
    </aside>
    <section class="profile-preview-column" aria-label="<?= functions::e($t("Aperçu en direct")) ?>">
        <div class="profile-preview-toolbar"><strong><?= $t("Aperçu en direct") ?></strong><div class="profile-device-switch" role="group" aria-label="<?= functions::e($t("Format d'aperçu")) ?>"><button type="button" class="is-active" aria-pressed="true" data-preview-mode="desktop"><?= $t("Ordinateur") ?></button><button type="button" aria-pressed="false" data-preview-mode="tablet"><?= $t("Tablette") ?></button><button type="button" aria-pressed="false" data-preview-mode="mobile"><?= $t("Mobile") ?></button></div></div>
        <div class="profile-preview-stage">
            <div class="profile-preview-frame" data-preview-frame data-align="<?= functions::e($draft["alignment"]) ?>" data-button-style="<?= functions::e($draft["button_style"]) ?>" data-font="<?= functions::e($draft["font"]) ?>" style="--profile-primary:<?= functions::e($draft["primary"]) ?>;--profile-secondary:<?= functions::e($draft["secondary"]) ?>;--profile-bg:<?= functions::e($draft["background_color"]) ?>;--profile-bg-end:<?= functions::e($draft["background_end"]) ?>;<?= !empty($draft["background_image"]) ? "background-image:linear-gradient(145deg,rgba(9,9,13,.6),rgba(17,17,22,.82)),url('".functions::e($assetUrl($draft["background_image"]))."');" : "" ?>">
                <div class="profile-preview-cover" data-live-background="banner"<?= $bannerUrl ? " style=\"background-image:url('".functions::e($bannerUrl)."')\"" : "" ?>><?php if(!$bannerUrl): ?><span>SPXRX / PROFILE</span><?php endif; ?></div>
                <div class="profile-preview-content">
                    <div class="profile-preview-avatar" data-live-avatar><?php if($avatarUrl): ?><img src="<?= functions::e($avatarUrl) ?>" alt="" data-avatar-img><?php else: ?><span data-avatar-initial><?= functions::e(mb_substr($displayName, 0, 1)) ?></span><?php endif; ?></div>
                    <strong data-live-name><?= functions::e($displayName) ?></strong><span class="profile-preview-handle">@<?= functions::e($slug) ?></span>
                    <p data-live-bio><?= functions::e($draft["bio"] ?? "") ?></p>
                    <?php if(!empty($draft["main_image"]) && !empty($draft["show_main_image"])): ?><img class="profile-preview-main-image" src="<?= functions::e($mainImageUrl) ?>" alt="<?= functions::e($t("Aperçu de l'image principale")) ?>" data-live-main-image><?php else: ?><img class="profile-preview-main-image" src="" alt="" data-live-main-image hidden><?php endif; ?>
                    <div class="profile-preview-links" data-live-links><?php foreach(array_slice($linkRows, 0, 4) as $link): if(empty($link["label"]) || empty($link["url"])) continue; ?><span><?= functions::e($link["label"]) ?></span><?php endforeach; ?></div>
                    <div class="profile-preview-links" data-live-socials><?php foreach($socialNames as $network => $label): if(empty($draft["socials"][$network])) continue; ?><span><?= functions::e($label) ?></span><?php endforeach; ?></div>
                    <?php if(!empty($draft["music_cover"])): ?><img class="profile-preview-music-cover" src="<?= functions::e($assetUrl($draft["music_cover"])) ?>" alt="" data-live-music-cover><?php else: ?><img class="profile-preview-music-cover" src="" alt="" data-live-music-cover hidden><?php endif; ?><span class="profile-preview-music" data-live-music><?= functions::e(trim((string) ($draft["music_title"] ?? "")) !== "" ? $draft["music_title"]." · ".$draft["music_artist"] : "") ?></span>
                    <span class="profile-preview-brand"><?= $t("Propulsé par") ?> SpxrxDesign</span>
                </div>
            </div>
        </div>
        <p class="profile-preview-note"><?= $t("Le rendu public reprend ces couleurs et ces éléments. L'aperçu n'est visible que par toi.") ?></p>
    </section>
    <section class="profile-settings" aria-label="<?= functions::e($t("Réglages de la section sélectionnée")) ?>">
        <div class="profile-setting-section is-active" id="profile-section-general" role="tabpanel" aria-labelledby="profile-tab-general" data-profile-section="general">
            <span class="profile-eyebrow"><?= $t("DÉMARRER") ?></span><h2><?= $t("Ton univers, ton adresse") ?></h2><p class="hint"><?= $t("L'adresse est unique. Les pages du site gardent la priorité sur les pseudos.") ?></p>
            <label class="field"><?= $t("Pseudo public") ?> <small><?= $t("3–24 caractères : lettres minuscules, chiffres et tirets.") ?></small><span class="profile-slug-field"><span><?= functions::e((string) parse_url(SITE_URL, PHP_URL_HOST)) ?>/</span><input type="text" name="slug" value="<?= functions::e($slug) ?>" minlength="3" maxlength="24" pattern="[a-z0-9]+(?:-[a-z0-9]+)*" required autocomplete="off" data-live-slug></span></label>
            <label class="field"><?= $t("Nom affiché") ?><input type="text" name="display_name" value="<?= functions::e($draft["display_name"]) ?>" maxlength="60" data-live-name-input></label>
            <label class="field"><?= $t("Description") ?><textarea name="bio" rows="4" maxlength="500" placeholder="<?= functions::e($t("Quelques mots pour te présenter…")) ?>" data-live-bio-input><?= functions::e($draft["bio"]) ?></textarea><small><?= $t("500 caractères maximum.") ?></small></label>
        </div>
        <div class="profile-setting-section" id="profile-section-avatar" role="tabpanel" aria-labelledby="profile-tab-avatar" data-profile-section="avatar" hidden>
            <span class="profile-eyebrow"><?= $t("IDENTITÉ") ?></span><h2><?= $t("Photo de profil") ?></h2><p class="hint"><?= $t("JPG, PNG, WEBP ou GIF · 8 Mo maximum · 25 mégapixels.") ?></p>
            <label class="field"><?= $t("Importer une photo") ?><input type="file" name="avatar" accept="image/jpeg,image/png,image/webp,image/gif" data-preview-upload="avatar"></label>
            <input type="hidden" name="avatar" value="<?= functions::e($draft["avatar"]) ?>" data-existing-media="avatar">
            <?php if(!empty($draft["avatar"])): ?><label class="switch"><span><?= $t("Supprimer l'image actuelle") ?></span><input type="checkbox" name="remove_avatar" value="1"></label><?php endif; ?>
            <?php if($discord && !empty($discord["avatar"])): ?><label class="switch"><span><?= $t("Utiliser mon avatar Discord") ?></span><input type="checkbox" name="avatar_discord" value="1"<?= !empty($draft["avatar_discord"]) ? " checked" : "" ?> data-discord-image="avatar" data-image-url="<?= functions::e($discord["avatar"]) ?>"></label><small class="hint"><?= $t("Connecté :") ?> <?= functions::e($discord["name"]) ?></small><?php endif; ?>
        </div>
        <div class="profile-setting-section" id="profile-section-banner" role="tabpanel" aria-labelledby="profile-tab-banner" data-profile-section="banner" hidden>
            <span class="profile-eyebrow"><?= $t("COUVERTURE") ?></span><h2><?= $t("Bannière") ?></h2><p class="hint"><?= $t("Une image large rend mieux sur ordinateur et mobile.") ?></p>
            <label class="field"><?= $t("Importer une bannière") ?><input type="file" name="banner" accept="image/jpeg,image/png,image/webp,image/gif" data-preview-upload="banner"></label>
            <input type="hidden" name="banner" value="<?= functions::e($draft["banner"]) ?>" data-existing-media="banner">
            <?php if(!empty($draft["banner"])): ?><label class="switch"><span><?= $t("Supprimer l'image actuelle") ?></span><input type="checkbox" name="remove_banner" value="1"></label><?php endif; ?>
            <?php if($discord && !empty($discord["banner"])): ?><label class="switch"><span><?= $t("Utiliser ma bannière Discord") ?></span><input type="checkbox" name="banner_discord" value="1"<?= !empty($draft["banner_discord"]) ? " checked" : "" ?> data-discord-image="banner" data-image-url="<?= functions::e($discord["banner"]) ?>"></label><?php endif; ?>
        </div>
        <div class="profile-setting-section" id="profile-section-background" role="tabpanel" aria-labelledby="profile-tab-background" data-profile-section="background" hidden>
            <span class="profile-eyebrow"><?= $t("AMBIANCE") ?></span><h2><?= $t("Arrière-plan") ?></h2><p class="hint"><?= $t("Choisis un aplat, un dégradé discret ou une image.") ?></p>
            <label class="field"><?= $t("Image de fond") ?><input type="file" name="background_image" accept="image/jpeg,image/png,image/webp,image/gif" data-preview-upload="background_image"></label><input type="hidden" name="background_image" value="<?= functions::e($draft["background_image"]) ?>" data-existing-media="background_image">
            <?php if(!empty($draft["background_image"])): ?><label class="switch"><span><?= $t("Supprimer l'image actuelle") ?></span><input type="checkbox" name="remove_background_image" value="1"></label><?php endif; ?>
            <div class="profile-color-grid"><label class="field"><?= $t("Fond") ?><input type="color" name="background_color" value="<?= functions::e($draft["background_color"]) ?>" data-live-color="background_color"></label><label class="field"><?= $t("Fin du dégradé") ?><input type="color" name="background_end" value="<?= functions::e($draft["background_end"]) ?>" data-live-color="background_end"></label></div>
            <label class="switch"><span><?= $t("Aligner le contenu à gauche") ?></span><input type="checkbox" name="alignment" value="left"<?= $draft["alignment"] === "left" ? " checked" : "" ?> data-live-alignment></label>
        </div>
        <div class="profile-setting-section" id="profile-section-main" role="tabpanel" aria-labelledby="profile-tab-main" data-profile-section="main" hidden>
            <span class="profile-eyebrow"><?= $t("CONTENU") ?></span><h2><?= $t("Image principale") ?></h2><p class="hint"><?= $t("Affiche une création au centre de ta page, ou masque-la sans perdre ton image.") ?></p>
            <label class="field"><?= $t("Importer une image") ?><input type="file" name="main_image" accept="image/jpeg,image/png,image/webp,image/gif" data-preview-upload="main_image"></label><input type="hidden" name="main_image" value="<?= functions::e($draft["main_image"]) ?>" data-existing-media="main_image">
            <?php if(!empty($draft["main_image"])): ?><label class="switch"><span><?= $t("Supprimer l'image actuelle") ?></span><input type="checkbox" name="remove_main_image" value="1"></label><?php endif; ?>
            <label class="switch"><span><?= $t("Afficher sur mon profil") ?></span><input type="checkbox" name="show_main_image" value="1"<?= !empty($draft["show_main_image"]) ? " checked" : "" ?> data-live-main-toggle></label>
        </div>
        <div class="profile-setting-section" id="profile-section-socials" role="tabpanel" aria-labelledby="profile-tab-socials" data-profile-section="socials" hidden>
            <span class="profile-eyebrow"><?= $t("EN LIGNE") ?></span><h2><?= $t("Réseaux sociaux") ?></h2><p class="hint"><?= $t("Laisse une adresse vide pour masquer le réseau.") ?></p>
            <div class="profile-social-fields"><?php foreach($socialNames as $network => $label): ?><label class="field"><span><?= functions::e($label) ?></span><input type="url" name="socials[<?= functions::e($network) ?>]" value="<?= functions::e($draft["socials"][$network] ?? "") ?>" inputmode="url" placeholder="https://…" maxlength="2048"></label><?php endforeach; ?></div>
        </div>
        <div class="profile-setting-section" id="profile-section-links" role="tabpanel" aria-labelledby="profile-tab-links" data-profile-section="links" hidden>
            <span class="profile-eyebrow"><?= $t("TES DESTINATIONS") ?></span><h2><?= $t("Liens personnalisés") ?></h2><p class="hint"><?= $t("Ajoute jusqu'à 30 liens sécurisés en http ou https. Réorganise-les avec les flèches.") ?></p>
            <div class="profile-link-list" data-link-list data-move-up-label="<?= functions::e($t("Déplacer le lien vers le haut")) ?>" data-move-down-label="<?= functions::e($t("Déplacer le lien vers le bas")) ?>"><?php foreach($linkRows as $i => $link): ?><div class="profile-link-row" draggable="true"><span class="profile-link-grip" aria-hidden="true">↕</span><label class="field"><span><?= $t("Nom du lien") ?></span><input name="links[<?= (int) $i ?>][label]" value="<?= functions::e($link["label"] ?? "") ?>" maxlength="60" placeholder="<?= functions::e($t("Mon portfolio")) ?>"></label><label class="field"><span><?= $t("Adresse web") ?></span><input type="url" name="links[<?= (int) $i ?>][url]" value="<?= functions::e($link["url"] ?? "") ?>" maxlength="2048" placeholder="https://…"></label><label class="field"><span>Icône</span><select name="links[<?= (int) $i ?>][icon]"><?php foreach(ProfileManager::LINK_ICONS as $icon): ?><option value="<?= functions::e($icon) ?>"<?= ($link["icon"] ?? "ext") === $icon ? " selected" : "" ?>><?= functions::e($t(["ext" => "Lien", "eye" => "Voir", "star" => "Étoile", "user" => "Profil", "calendar" => "Date"][$icon])) ?></option><?php endforeach; ?></select></label><button type="button" class="icon-btn danger" data-remove-link aria-label="<?= functions::e($t("Supprimer ce lien")) ?>">×</button></div><?php endforeach; ?></div>
            <button type="button" class="btn btn-line" data-add-link><?= $t("Ajouter un lien") ?></button><template data-link-template><div class="profile-link-row" draggable="true"><span class="profile-link-grip" aria-hidden="true">↕</span><label class="field"><span><?= $t("Nom du lien") ?></span><input data-name="label" maxlength="60" placeholder="<?= functions::e($t("Mon portfolio")) ?>"></label><label class="field"><span><?= $t("Adresse web") ?></span><input data-name="url" type="url" maxlength="2048" placeholder="https://…"></label><label class="field"><span>Icône</span><select data-name="icon"><option value="ext"><?= $t("Lien") ?></option><option value="eye"><?= $t("Voir") ?></option><option value="star"><?= $t("Étoile") ?></option><option value="user"><?= $t("Profil") ?></option><option value="calendar"><?= $t("Date") ?></option></select></label><button type="button" class="icon-btn danger" data-remove-link aria-label="<?= functions::e($t("Supprimer ce lien")) ?>">×</button></div></template>
        </div>
        <div class="profile-setting-section" id="profile-section-music" role="tabpanel" aria-labelledby="profile-tab-music" data-profile-section="music" hidden>
            <span class="profile-eyebrow"><?= $t("AMBIANCE SONORE") ?></span><h2><?= $t("Musique") ?></h2><p class="hint"><?= $t("Aucune lecture automatique. Spotify s'ouvre sur sa plateforme; l'audio direct reste contrôlable.") ?></p>
            <label class="field"><?= $t("Titre") ?><input type="text" name="music_title" value="<?= functions::e($draft["music_title"]) ?>" maxlength="100"></label><label class="field"><?= $t("Artiste") ?><input type="text" name="music_artist" value="<?= functions::e($draft["music_artist"]) ?>" maxlength="100"></label><label class="field"><?= $t("Couverture musicale") ?><input type="file" name="music_cover" accept="image/jpeg,image/png,image/webp,image/gif" data-preview-upload="music_cover"></label><input type="hidden" name="music_cover" value="<?= functions::e($draft["music_cover"]) ?>" data-existing-media="music_cover"><?php if(!empty($draft["music_cover"])): ?><label class="switch"><span><?= $t("Supprimer l'image actuelle") ?></span><input type="checkbox" name="remove_music_cover" value="1"></label><?php endif; ?><label class="field"><?= $t("Lien Spotify ou fichier audio https") ?><input type="url" name="music_url" value="<?= functions::e($draft["music_url"]) ?>" maxlength="2048" placeholder="https://open.spotify.com/…"></label>
        </div>
        <div class="profile-setting-section" id="profile-section-appearance" role="tabpanel" aria-labelledby="profile-tab-appearance" data-profile-section="appearance" hidden>
            <span class="profile-eyebrow"><?= $t("DIRECTION VISUELLE") ?></span><h2><?= $t("Apparence") ?></h2>
            <div class="profile-color-grid"><label class="field"><?= $t("Couleur principale") ?><input type="color" name="primary" value="<?= functions::e($draft["primary"]) ?>" data-live-color="primary"></label><label class="field"><?= $t("Couleur secondaire") ?><input type="color" name="secondary" value="<?= functions::e($draft["secondary"]) ?>" data-live-color="secondary"></label></div>
            <label class="field"><?= $t("Style des boutons") ?><select name="button_style"><option value="pill"<?= $draft["button_style"] === "pill" ? " selected" : "" ?>><?= $t("Pillule") ?></option><option value="rounded"<?= $draft["button_style"] === "rounded" ? " selected" : "" ?>><?= $t("Arrondi") ?></option><option value="square"<?= $draft["button_style"] === "square" ? " selected" : "" ?>><?= $t("Carré") ?></option></select></label>
            <label class="field"><?= $t("Typographie") ?><select name="font"><option value="hanken"<?= $draft["font"] === "hanken" ? " selected" : "" ?>>Hanken Grotesk</option><option value="archivo"<?= $draft["font"] === "archivo" ? " selected" : "" ?>>Archivo</option></select></label>
        </div>
    </section>
</form>
