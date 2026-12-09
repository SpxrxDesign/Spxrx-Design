<!DOCTYPE html>
<html lang="fr" data-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= $firstRun ? "Créer le compte admin" : "Connexion" ?> — SpxrxDesign</title>
    <link rel="icon" href="<?= functions::asset("assets/img/favicon.svg") ?>" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@125,700;125,800;125,900&family=Hanken+Grotesk:wght@400;500;600;700&family=JetBrains+Mono:wght@500;700&display=swap">
    <link rel="stylesheet" href="<?= functions::asset("assets/css/admin.css") ?>">
</head>
<body>
<main class="login">
    <section class="login-story" aria-label="Présentation de l’espace administrateur">
        <a class="login-story-brand" href="<?= functions::url("") ?>" aria-label="SpxrxDesign, accueil">
            <?= functions::logoSvg("", "SpxrxDesign") ?>
        </a>
        <span class="login-story-tag"><i aria-hidden="true"></i> ESPACE PRIVÉ</span>
        <div class="login-story-copy">
            <p class="login-story-kicker">SPXRXDESIGN / STUDIO</p>
            <h2><?= $firstRun ? "Bienvenue dans le studio." : "Le studio, côté création." ?></h2>
            <p><?= $firstRun ? "Configure ton premier compte administrateur pour prendre les commandes du site." : "Un seul accès pour piloter les projets, les demandes et les actualités du site." ?></p>
        </div>
        <ul class="login-story-list" aria-label="Outils disponibles">
            <li><span aria-hidden="true">↗</span> Projets & publications</li>
            <li><span aria-hidden="true">↗</span> Messages & commandes</li>
            <li><span aria-hidden="true">↗</span> Réglages du studio</li>
        </ul>
        <span class="login-story-foot">CRÉATION · SUIVI · PUBLICATION</span>
    </section>
    <div class="login-box">
        <div class="login-box-head">
            <?= functions::logoSvg("", "SpxrxDesign") ?>
            <span class="login-box-mark">ADMIN</span>
        </div>
        <div class="card">
            <form class="stack" method="post" action="<?= functions::url("Admin/Connexion") ?>">
                <?= functions::csrfField() ?>
                <span class="kicker">ACCÈS SÉCURISÉ</span>
                <?php if($firstRun): ?>
                    <h1>Créer ton compte</h1>
                    <p>Première visite : choisis ton identifiant et ton mot de passe admin.</p>
                <?php else: ?>
                    <h1>Espace admin</h1>
                    <p>Connecte-toi avec le même identifiant admin que sur la page Connexion.</p>
                <?php endif; ?>
                <?php if($error): ?><div class="alert alert-error" role="alert"><?= functions::e($error) ?></div><?php endif; ?>
                <label class="field">Identifiant<input type="text" name="username" required autocomplete="username" value="<?= functions::e($username) ?>" autofocus></label>
                <label class="field">Mot de passe<input type="password" name="password" required autocomplete="<?= $firstRun ? "new-password" : "current-password" ?>"<?= $firstRun ? ' minlength="10"' : '' ?>><?php if($firstRun): ?><small>10 caractères minimum</small><?php endif; ?></label>
                <?php if($firstRun): ?>
                    <label class="field">Confirme le mot de passe<input type="password" name="password_confirm" required autocomplete="new-password" minlength="10"></label>
                <?php endif; ?>
                <button class="btn btn-pink btn-block" type="submit"><?= $firstRun ? "Créer mon compte" : "Se connecter" ?></button>
            </form>
        </div>
        <a class="login-return" href="<?= functions::url("Compte/Connexion") ?>">← Connexion membres</a>
        <a class="login-return" href="<?= functions::url("") ?>">← Retour au site</a>
    </div>
</main>
</body>
</html>
