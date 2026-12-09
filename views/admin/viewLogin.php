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
    <div class="login-box">
        <?= functions::logoSvg("", "SpxrxDesign") ?>
        <div class="card">
            <form class="stack" method="post" action="<?= functions::url("Admin/Connexion") ?>">
                <?= functions::csrfField() ?>
                <?php if($firstRun): ?>
                    <h1>Créer ton compte</h1>
                    <p>Première visite : choisis ton identifiant et ton mot de passe admin.</p>
                <?php else: ?>
                    <h1>Espace admin</h1>
                    <p>Connecte-toi pour modifier ton site.</p>
                <?php endif; ?>
                <?php if($error): ?><div class="alert alert-error" role="alert"><?= functions::e($error) ?></div><?php endif; ?>
                <label class="field">Identifiant<input type="text" name="username" required autocomplete="username" value="<?= functions::e($username) ?>" autofocus></label>
                <label class="field">Mot de passe<input type="password" name="password" required autocomplete="<?= $firstRun ? "new-password" : "current-password" ?>"<?= $firstRun ? ' minlength="10"' : '' ?>><?php if($firstRun): ?><small>10 caractères minimum</small><?php endif; ?></label>
                <?php if($firstRun): ?>
                    <label class="field">Confirme le mot de passe<input type="password" name="password_confirm" required autocomplete="new-password" minlength="10"></label>
                <?php endif; ?>
<?= Turnstile::widget() ?>
                <button class="btn btn-pink btn-block" type="submit"><?= $firstRun ? "Créer mon compte" : "Se connecter" ?></button>
            </form>
        </div>
        <a href="<?= functions::url("") ?>" style="color: var(--muted);">← Retour au site</a>
    </div>
</main>
</body>
</html>
