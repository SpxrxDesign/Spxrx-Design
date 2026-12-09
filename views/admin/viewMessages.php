<?php
$statusLabels = Conversation::STATUSES;
?>
<div class="head">
    <div><h1>Messages</h1><p>Tes conversations avec les clients. Ils reçoivent un courriel si ta réponse n'est pas lue après <?= (int) NOTIFY_DELAY_MIN ?> min.</p></div>
    <div class="tabs">
        <a href="<?= functions::url("Admin/Messages") ?>"<?= !$archived ? ' class="on" aria-current="page"' : '' ?>>Boîte de réception</a>
        <a href="<?= functions::url("Admin/Messages") ?>?archives"<?= $archived ? ' class="on" aria-current="page"' : '' ?>>Archivées</a>
    </div>
</div>

<div class="cols" style="align-items: stretch;">
    <div class="narrow" style="max-width: 400px;">
        <?php if(empty($list)): ?>
            <div class="card"><p class="empty" style="padding: 0;"><?= $archived ? "Aucune conversation archivée." : "Aucune conversation pour l'instant." ?></p></div>
        <?php else: ?>
        <nav class="conv-list" aria-label="Conversations">
            <?php foreach($list as $c): $on = $current && (int) $current->get_id() === (int) $c->get_id(); ?>
            <a class="conv-item<?= $on ? " on" : "" ?><?= $c->unread ? " unread" : "" ?>" href="<?= functions::url("Admin/Messages/".$c->get_id()) ?>"<?= $on ? ' aria-current="page"' : '' ?>>
                <span class="conv-top"><span class="conv-title"><?= functions::e($c->user_name) ?></span><?php if($c->userDeleted()): ?><span class="pill off">Supprimé</span><?php endif; ?><span class="conv-when"><?= functions::timeAgo($c->get_last_message_at()) ?></span></span>
                <?php if($c->last_body !== null): ?><span class="conv-preview"><?= $c->last_sender === "admin" ? "Toi : " : "" ?><?= functions::e(mb_strimwidth((string) $c->last_body, 0, 80, "…")) ?></span><?php endif; ?>
                <span class="conv-badges">
                    <?php foreach($c->typesList() as $ty): ?><span class="pill"><?= functions::e($ty) ?></span><?php endforeach; ?>
                    <span class="conv-status s-<?= functions::e($c->get_status()) ?>"><?= functions::e($c->statusLabel()) ?></span>
                    <?php if($c->unread): ?><span class="conv-unread"><?= (int) $c->unread ?> non lu<?= $c->unread > 1 ? "s" : "" ?></span><?php endif; ?>
                </span>
            </a>
            <?php endforeach; ?>
        </nav>
        <?php endif; ?>
    </div>

    <div class="wide">
        <?php if($current): ?>
        <div class="card" style="display: flex; flex-wrap: wrap; justify-content: space-between; gap: 16px; align-items: flex-start;">
            <div style="display: flex; flex-direction: column; gap: 4px; min-width: 0;">
                <h2 style="margin: 0; font-family: var(--display); text-transform: uppercase; font-size: 20px;"><?= functions::e($current->user_name) ?></h2>
                <?php if($current->userDeleted()): ?><span class="pill off" style="align-self: flex-start;">Compte supprimé le <?= date("d/m/Y", strtotime((string) $current->user_deleted_at)) ?> — il ne reçoit plus de courriels</span><?php endif; ?>
                <span style="color: var(--muted); word-break: break-all;"><a href="mailto:<?= functions::e($current->user_email) ?>"><?= functions::e($current->user_email) ?></a></span>
                <span style="color: var(--muted);">
                    <?= functions::e(implode(", ", $current->typesList()) ?: "Type non précisé") ?>
                    <?php if($current->get_deadline()): ?> · Pour quand : <strong><?= functions::e($current->get_deadline()) ?></strong><?php endif; ?>
                    · Depuis le <?= date("d/m/Y", strtotime((string) $current->get_created_at())) ?>
                </span>
            </div>
            <div style="display: flex; flex-wrap: wrap; gap: 10px; align-items: flex-end;">
                <form class="inline" method="post" action="<?= functions::url("Admin/Messages/".$current->get_id()."/Statut") ?>">
                    <?= functions::csrfField() ?>
                    <label class="field">Statut
                        <select name="status" data-autosubmit>
                            <?php foreach($statusLabels as $k => $label): ?><option value="<?= $k ?>"<?= $current->get_status() === $k ? " selected" : "" ?>><?= $label ?></option><?php endforeach; ?>
                        </select>
                    </label>
                    <noscript><button class="btn btn-line" type="submit">OK</button></noscript>
                </form>
                <form class="inline" method="post" action="<?= functions::url("Admin/Messages/".$current->get_id()."/Livraison") ?>">
                    <?= functions::csrfField() ?>
                    <label class="field">Livraison prévue
                        <input type="date" name="due_date" value="<?= functions::e((string) $current->get_due_date()) ?>" data-autosubmit title="Compte dans le planning public (Admin → Planning)">
                    </label>
                    <noscript><button class="btn btn-line" type="submit">OK</button></noscript>
                </form>
                <form method="post" action="<?= functions::url("Admin/Messages/".$current->get_id()."/Supprimer") ?>" data-confirm="Supprimer cette conversation et tous ses messages ?">
                    <?= functions::csrfField() ?><button class="icon-btn danger" type="submit" aria-label="Supprimer la conversation"><?= Icons::get("trash") ?></button>
                </form>
            </div>
        </div>
        <?php $briefMode = "admin"; $briefConv = $current; require PATH_VIEWS."/partBrief.php"; ?>
        <?php $suiviMode = "admin"; $suiviConv = $current; require PATH_VIEWS."/partSuivi.php"; ?>
        <?php
            $mySide = "admin";
            $fileBase = functions::url("Admin/Messages/Fichier");
            $sendUrl = functions::url("Admin/Messages/".$current->get_id()."/Envoyer");
            $pollUrl = functions::url("Admin/Messages/".$current->get_id()."/Nouveaux");
            $otherName = (string) $current->user_name;
            $error = null;
            require PATH_VIEWS."/chat.php";
        ?>
        <?php elseif(!empty($list)): ?>
            <div class="card"><p class="empty" style="padding: 0;">Choisis une conversation dans la liste.</p></div>
        <?php endif; ?>
    </div>
</div>
