<?php
    $t = fn($x, $v = []) => functions::t($x, $v);
    $lang = functions::lang();
    $langs = functions::languages();
    $menu = [
        "espace" => [$t("Tableau de bord"), "dash", "Espace"],
        "messages" => [$t("Mes demandes"), "mail", "Messages"],
        "nouvelle" => [$t("Nouvelle demande"), "plus", "Contact"],
        "verification" => [$t("Vérification Discord"), "users", "Verification"],
        "profil" => [$t("Mon profil"), "user", "Profil"],
        "avis" => [$t("Mon avis"), "star", "Compte/Avis"],
        "compte" => [$t("Mon compte"), "user", "Compte"],
    ];
    $settings = (new SettingManager())->getAllSafe();
    if(($settings["profiles_enabled"] ?? "1") !== "1") unset($menu["profil"]);
    $name = (string) ($me["name"] ?? "");
?>
<!DOCTYPE html>
<html lang="<?= functions::e($lang) ?>" data-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#0B0B0F">
    <title><?= functions::e($title) ?></title>
    <link rel="icon" href="<?= functions::asset("assets/img/favicon.svg") ?>" type="image/svg+xml">
    <link rel="apple-touch-icon" href="<?= functions::asset("assets/img/apple-touch-icon.png") ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@125,700;125,800;125,900&family=Hanken+Grotesk:wght@400;500;600;700&family=JetBrains+Mono:wght@500;700&display=swap">
    <link rel="stylesheet" href="<?= functions::asset("assets/css/admin.css") ?>">
    <link rel="stylesheet" href="<?= functions::asset("assets/css/chat.css") ?>">
    <link rel="stylesheet" href="<?= functions::asset("assets/css/client.css") ?>">
    <?php if(in_array($active, ["nouvelle", "messages"], true)): ?><link rel="stylesheet" href="<?= functions::asset("assets/css/planning.css") ?>"><?php endif; ?>
    <?php if($active === "profil"): ?><link rel="stylesheet" href="<?= functions::asset("assets/css/profil.css") ?>"><?php endif; ?>
</head>
<body class="client">
<a class="skip" href="#contenu"><?= $t("Aller au contenu") ?></a>
<div class="shell">
    <aside class="side">
        <a class="side-brand" href="<?= functions::url("Espace") ?>"><?= functions::logoSvg("", "SpxrxDesign") ?><span><?= $t("ESPACE CLIENT") ?></span></a>
        <nav aria-label="<?= $t("Mon espace") ?>">
            <?php foreach($menu as $key => [$label, $icon, $path]): ?>
                <a href="<?= functions::url($path) ?>"<?= $active === $key ? ' class="on" aria-current="page"' : '' ?>>
                    <?= Icons::get($icon) ?><span><?= $label ?></span>
                    <?php if($key === "messages" && $unreadMsgs > 0): ?><span class="badge" aria-label="<?= $t("{n} non lu(s)", ["n" => $unreadMsgs]) ?>"><?= (int) $unreadMsgs ?></span><?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="bottom">
            <a href="<?= functions::url("") ?>"><?= Icons::get("ext") ?><span><?= $t("Retour au site") ?></span></a>
            <div class="side-lang" role="group" aria-label="<?= $t("Langue") ?>">
                <?php foreach($langs as $code => $l): ?>
                    <a href="<?= functions::e(functions::langUrl($code)) ?>"<?= $code === $lang ? ' class="on" aria-current="true"' : '' ?> hreflang="<?= $code ?>"><img src="<?= functions::asset("assets/img/flags/".$l["flag"].".svg") ?>" alt="" width="18" height="18"><?= strtoupper($code) ?></a>
                <?php endforeach; ?>
            </div>
            <div class="me">
                <?php if(!empty($myDiscord["avatar"])): ?><img class="avatar avatar-img" src="<?= functions::e($myDiscord["avatar"]) ?>" alt="" width="36" height="36">
                <?php else: ?><span class="avatar" aria-hidden="true"><?= functions::e(mb_strtoupper(mb_substr($name ?: "S", 0, 1))) ?></span><?php endif; ?>
                <span style="display: flex; flex-direction: column; min-width: 0;">
                    <strong class="me-name"><?= functions::e($name) ?></strong>
                    <form method="post" action="<?= functions::url("Compte/Deconnexion") ?>"><?= functions::csrfField() ?><button class="link-btn" type="submit"><?= $t("Se déconnecter") ?></button></form>
                </span>
            </div>
        </div>
    </aside>
    <main class="main" id="contenu">
        <?php include PATH_VIEWS."/partFlash.php"; ?>
        <?= $content ?>
    </main>
</div>
<?php if($active === "messages"): ?><script src="<?= functions::asset("assets/js/chat.js") ?>" defer></script><?php endif; ?>
<?php if($active === "profil"): ?><script src="<?= functions::asset("assets/js/profile.js") ?>" defer></script><?php endif; ?>
<script src="<?= functions::asset("assets/js/client.js") ?>" defer></script>
</body>
</html>
