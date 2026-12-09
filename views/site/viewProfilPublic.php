<?php
    $data = is_array($profileData ?? null) ? array_merge(ProfileManager::emptyProfile((string) ($profileOwnerName ?? "")), $profileData) : ProfileManager::emptyProfile();
    $isPreview = !empty($preview);
    $name = trim((string) ($data["display_name"] ?? "")) ?: (string) ($profileOwnerName ?? $profileSlug);
    $assetUrl = static fn($path) => is_string($path) && strpos($path, "uploads/profiles/") === 0 ? rtrim(SITE_URL, "/")."/".$path : (is_string($path) ? $path : "");
    $avatar = !empty($data["avatar_discord"]) && !empty($discord["avatar"]) ? $discord["avatar"] : $assetUrl($data["avatar"] ?? "");
    $banner = !empty($data["banner_discord"]) && !empty($discord["banner"]) ? $discord["banner"] : $assetUrl($data["banner"] ?? "");
    $socialNames = ["discord" => "Discord", "instagram" => "Instagram", "snapchat" => "Snapchat", "tiktok" => "TikTok", "youtube" => "YouTube", "twitch" => "Twitch", "spotify" => "Spotify", "steam" => "Steam", "x" => "X / Twitter", "github" => "GitHub", "facebook" => "Facebook", "reddit" => "Reddit", "telegram" => "Telegram", "pinterest" => "Pinterest", "linkedin" => "LinkedIn"];
    $fontClass = ($data["font"] ?? "hanken") === "archivo" ? "font-archivo" : "font-hanken";
    $buttonClass = "profile-button-".($data["button_style"] ?? "pill");
    $profileStyle = "--profile-primary:".functions::e($data["primary"]).";--profile-secondary:".functions::e($data["secondary"]).";--profile-bg:".functions::e($data["background_color"]).";--profile-bg-end:".functions::e($data["background_end"]).";";
?>
<?php if($isPreview): ?><div class="profile-preview-alert" role="status"><span><?= functions::t("Aperçu privé") ?></span><a href="<?= functions::url("Profil") ?>"><?= functions::t("Retour à l'éditeur") ?></a></div><?php endif; ?>
<section class="public-profile <?= functions::e($fontClass) ?> <?= functions::e($buttonClass) ?>" style="<?= $profileStyle ?>" data-profile-public>
    <div class="public-profile-backdrop"<?php if(!empty($data["background_image"])): ?> style="background-image:url('<?= functions::e($assetUrl($data["background_image"])) ?>')"<?php endif; ?>></div>
    <section class="public-profile-card" data-align="<?= functions::e($data["alignment"] ?? "center") ?>">
        <div class="public-profile-banner"<?php if($banner): ?> style="background-image:url('<?= functions::e($banner) ?>')"<?php endif; ?>></div>
        <div class="public-profile-inner">
            <?php if($avatar): ?><img class="public-profile-avatar" src="<?= functions::e($avatar) ?>" alt="<?= functions::e(functions::t("Photo de profil de {name}", ["name" => $name])) ?>">
            <?php else: ?><span class="public-profile-avatar public-profile-avatar-empty" aria-hidden="true"><?= functions::e(mb_substr($name, 0, 1)) ?></span><?php endif; ?>
            <span class="public-profile-kicker">SPXRXDESIGN / PAGE PERSONNELLE</span>
            <h1><?= functions::e($name) ?></h1>
            <p class="public-profile-handle">@<?= functions::e($profileSlug) ?></p>
            <?php if(trim((string) ($data["bio"] ?? "")) !== ""): ?><p class="public-profile-bio"><?= nl2br(functions::e($data["bio"])) ?></p><?php endif; ?>
            <?php if(!empty($data["show_main_image"]) && !empty($data["main_image"])): ?><figure class="public-profile-feature"><img src="<?= functions::e($assetUrl($data["main_image"])) ?>" alt="<?= functions::e(functions::t("Création mise en avant par {name}", ["name" => $name])) ?>"></figure><?php endif; ?>
            <?php $hasSocials = !empty($data["socials"]) && is_array($data["socials"]); if($hasSocials): ?><nav class="public-profile-socials" aria-label="<?= functions::e(functions::t("Réseaux sociaux")) ?>">
                <?php foreach($socialNames as $network => $label): $href = (string) ($data["socials"][$network] ?? ""); if($href === "") continue; ?><a href="<?= functions::e($href) ?>" class="public-profile-button" target="_blank" rel="noopener noreferrer"><span><?= functions::e($label) ?></span><span aria-hidden="true">↗</span></a><?php endforeach; ?>
            </nav><?php endif; ?>
            <?php if(!empty($data["links"]) && is_array($data["links"])): ?><nav class="public-profile-links" aria-label="<?= functions::e(functions::t("Liens personnels")) ?>">
                <?php foreach(array_slice($data["links"], 0, 30) as $link): if(!is_array($link) || empty($link["url"]) || empty($link["label"])) continue; $icon = is_string($link["icon"] ?? null) && in_array($link["icon"], ProfileManager::LINK_ICONS, true) ? $link["icon"] : "ext"; ?><a href="<?= functions::e($link["url"]) ?>" class="public-profile-button" target="_blank" rel="noopener noreferrer"><?= Icons::get($icon) ?><span><?= functions::e($link["label"]) ?></span><span aria-hidden="true">↗</span></a><?php endforeach; ?>
            </nav><?php endif; ?>
            <?php if(trim((string) ($data["music_title"] ?? "")) !== "" && trim((string) ($data["music_url"] ?? "")) !== ""): ?><section class="public-profile-music" aria-label="<?= functions::e(functions::t("Lecteur musical")) ?>"><?php if(!empty($data["music_cover"])): ?><img class="public-profile-music-cover" src="<?= functions::e($assetUrl($data["music_cover"])) ?>" alt="<?= functions::e(functions::t("Couverture musicale de {title}", ["title" => $data["music_title"]])) ?>"><?php endif; ?><div><strong><?= functions::e($data["music_title"]) ?></strong><span><?= functions::e($data["music_artist"] ?? "") ?></span></div><?php if(preg_match('/\.(mp3|ogg|wav|m4a)$/i', (string) parse_url($data["music_url"], PHP_URL_PATH))): ?><audio controls preload="none" src="<?= functions::e($data["music_url"]) ?>"><?= functions::t("Ton navigateur ne prend pas en charge la lecture audio.") ?></audio><?php else: ?><a href="<?= functions::e($data["music_url"]) ?>" target="_blank" rel="noopener noreferrer"><?= functions::t("Écouter sur Spotify ↗") ?></a><?php endif; ?></section><?php endif; ?>
            <?php if(!$isPreview): ?><details class="public-profile-report"><summary><?= functions::t("Signaler cette page") ?></summary><form method="post" action="<?= functions::url("Profil/Signaler/".$profileSlug) ?>"><?= functions::csrfField() ?><label class="field"><?= functions::t("Explique-nous le problème") ?><textarea name="reason" rows="3" minlength="10" maxlength="1000" required></textarea></label><button class="btn btn-line" type="submit"><?= functions::t("Envoyer le signalement") ?></button></form></details><?php endif; ?>
            <footer class="public-profile-footer"><?= functions::t("Propulsé par") ?> <a href="<?= functions::url("") ?>">SpxrxDesign</a></footer>
        </div>
    </section>
</section>
