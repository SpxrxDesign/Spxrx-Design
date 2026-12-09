<div class="head">
    <div><h1>Admins</h1><p>Les personnes qui peuvent se connecter à l'espace admin.</p></div>
</div>

<div class="cols">
    <div class="wide">
        <div class="card">
            <h2>Comptes (<?= count($admins) ?>)</h2>
            <div class="rows">
                <?php foreach($admins as $a): $isMe = (int) $a->get_id() === (int) $me["id"]; ?>
                <div class="row-link" style="cursor: default;">
                    <span class="avatar" aria-hidden="true"><?= functions::e(mb_substr($a->get_username(), 0, 1)) ?></span>
                    <span class="grow" style="display: flex; flex-direction: column;">
                        <span><?= functions::e($a->get_username()) ?><?= $isMe ? ' <span class="pill" style="margin-left: 6px;">Toi</span>' : '' ?> <span class="pill <?= $a->isSuper() ? "" : "off" ?>" style="margin-left: 6px;"><?= $a->isSuper() ? "Super Admin" : "Graphiste" ?></span></span>
                        <span style="color: var(--muted); font-weight: 400; font-size: 14px;">
                            Dernière connexion : <?= $a->get_last_login() ? functions::timeAgo($a->get_last_login()) : "jamais" ?>
                        </span>
                    </span>
                    <?php if(!$isMe): ?>
                    <form method="post" action="<?= functions::url("Admin/Admins/".$a->get_id()."/Role") ?>" style="display: flex; gap: 6px; align-items: center;">
                        <?= functions::csrfField() ?>
                        <select name="role" aria-label="Rôle de <?= functions::e($a->get_username()) ?>"><option value="graphiste"<?= $a->isSuper() ? "" : " selected" ?>>Graphiste</option><option value="super"<?= $a->isSuper() ? " selected" : "" ?>>Super Admin</option></select>
                        <button type="submit" class="btn btn-line btn-sm">Changer</button>
                    </form>
                    <?php endif; ?>
                    <?php if(!$isMe && count($admins) > 1): ?>
                    <form method="post" action="<?= functions::url("Admin/Admins/".$a->get_id()."/Supprimer") ?>" data-confirm="Supprimer l'admin « <?= functions::e($a->get_username()) ?> » ? Il ne pourra plus se connecter.">
                        <?= functions::csrfField() ?>
                        <button type="submit" class="icon-btn danger" aria-label="Supprimer <?= functions::e($a->get_username()) ?>"><?= Icons::get("trash") ?></button>
                    </form>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="narrow">
        <form class="card stack" method="post" action="<?= functions::url("Admin/Admins") ?>">
            <?= functions::csrfField() ?>
            <h2 style="margin: 0;">Ajouter un admin</h2>
            <?php if($error): ?><div class="alert alert-error" role="alert"><?= functions::e($error) ?></div><?php endif; ?>
            <label class="field">Identifiant<input type="text" name="username" required maxlength="50" autocomplete="off" value="<?= functions::e($newUsername) ?>"></label>
            <label class="field">Mot de passe <small>(10 caractères minimum)</small><input type="password" name="password" required minlength="10" autocomplete="new-password"></label>
            <label class="field">Confirme le mot de passe<input type="password" name="password_confirm" required minlength="10" autocomplete="new-password"></label>
            <label class="field">Rôle
                <select name="role"><option value="graphiste" selected>Graphiste : projets, messages, planning, avis</option><option value="super">Super Admin : tout, y compris argent et technique</option></select>
            </label>
            <button class="btn btn-pink btn-block" type="submit"><?= Icons::get("plus") ?>Créer l'admin</button>
            <small style="color: var(--muted);">La personne pourra changer son mot de passe dans « Mon compte ».</small>
        </form>
    </div>
</div>
