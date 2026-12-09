<?php
    $menu = AdminRoles::menu($mode ?? "super");
?>
<!DOCTYPE html>
<html lang="fr" data-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#0B0B0F">
    <meta name="csrf" content="<?= functions::e(Session::csrf()) ?>">
    <title><?= functions::e($title) ?></title>
    <link rel="icon" href="<?= functions::asset("assets/img/favicon.svg") ?>" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@125,700;125,800;125,900&family=Hanken+Grotesk:wght@400;500;600;700&family=JetBrains+Mono:wght@500;700&display=swap">
    <link rel="stylesheet" href="<?= functions::asset("assets/css/admin.css") ?>">
    <?php if($active === "messages"): ?><link rel="stylesheet" href="<?= functions::asset("assets/css/chat.css") ?>"><?php endif; ?>
    <?php if($active === "profils"): ?><link rel="stylesheet" href="<?= functions::asset("assets/css/profil.css") ?>"><?php endif; ?>
    <?php if(in_array($active, ["planning", "messages"], true)): ?><link rel="stylesheet" href="<?= functions::asset("assets/css/planning.css") ?>"><?php endif; ?>
</head>
<body>
<div class="shell">
    <aside class="side">
        <a class="side-brand" href="<?= functions::url("Admin") ?>"><?= functions::logoSvg("", "SpxrxDesign") ?><span>ADMIN</span></a>
        <nav aria-label="Menu admin">
            <?php foreach($menu as $group => $items): ?>
                <?php if($group !== ""): ?><span class="side-group"><?= functions::e($group) ?></span><?php endif; ?>
                <?php foreach($items as $key => [$label, $icon, $path]): ?>
                <a href="<?= functions::url($path) ?>"<?= $active === $key ? ' class="on" aria-current="page"' : '' ?>>
                    <?= Icons::get($icon) ?><span><?= $label ?></span>
                    <?php if($key === "messages" && $unread > 0): ?><span class="badge" aria-label="<?= $unread ?> non lues"><?= $unread ?></span><?php endif; ?>
                    <?php if($key === "miseajour"): try { $nDraft = (new SiteUpdateManager())->draftCount(); } catch(Throwable $e) { $nDraft = 0; } if($nDraft > 0): ?><span class="badge" aria-label="<?= (int) $nDraft ?> à valider"><?= (int) $nDraft ?></span><?php endif; endif; ?>
                    <?php if($key === "verifications" && ($verifWaiting ?? 0) > 0): ?><span class="badge" aria-label="<?= (int) $verifWaiting ?> à vérifier"><?= (int) $verifWaiting ?></span><?php endif; ?>
                </a>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </nav>
        <div class="bottom">
            <?php if(!empty($isSuper)): ?>
            <form class="modebox <?= ($mode ?? "super") === "super" ? "is-super" : "is-graphiste" ?>" method="post" action="<?= functions::url("Admin/Mode") ?>">
                <?= functions::csrfField() ?>
                <span class="modebox-t"><?= ($mode ?? "super") === "super" ? "Mode Super Admin" : "Mode Graphiste" ?></span>
                <span class="modebox-s"><?= ($mode ?? "super") === "super" ? "Tout est visible : argent et technique." : "Seulement le travail de tous les jours." ?></span>
                <button type="submit" name="to" value="<?= ($mode ?? "super") === "super" ? "graphiste" : "super" ?>"><?= ($mode ?? "super") === "super" ? "Passer en Graphiste" : "Passer en Super Admin" ?></button>
            </form>
            <?php else: ?>
            <div class="modebox is-graphiste is-fixed"><span class="modebox-t">Graphiste</span><span class="modebox-s">Ton espace de travail.</span></div>
            <?php endif; ?>
            <a href="<?= functions::url("") ?>" target="_blank" rel="noopener"><?= Icons::get("ext") ?><span>Voir le site</span></a>
            <div class="me">
                <span class="avatar" aria-hidden="true"><?= functions::e(mb_substr($admin["username"] ?? "S", 0, 1)) ?></span>
                <span style="display: flex; flex-direction: column;">
                    <strong><?= functions::e($admin["username"] ?? "") ?></strong>
                    <a href="<?= functions::url("Admin/Deconnexion") ?>">Se déconnecter</a>
                </span>
            </div>
        </div>
    </aside>
    <main class="main">
        <?php if(!empty($flash)): ?>
            <div class="alert alert-<?= $flash["type"] === "success" ? "success" : "error" ?>" role="status"><?= functions::e($flash["message"]) ?></div>
        <?php endif; ?>
        <?= $content ?>
    </main>
</div>
<script src="<?= functions::asset("assets/js/admin.js") ?>" defer></script>
<?php if($active === "messages"): ?><script src="<?= functions::asset("assets/js/chat.js") ?>" defer></script><?php endif; ?>
<script src="<?= functions::asset("assets/js/v1.js") ?>" defer></script>
</body>
</html>
