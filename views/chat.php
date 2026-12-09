<?php
/**
 * Fil de discussion partagé (client et admin).
 * Variables : $messages (Message[]), $mySide ('client'|'admin'), $fileBase, $sendUrl, $pollUrl,
 *             $otherName (nom affiché pour l'autre personne), $error (flash ou null)
 */
$t = fn($x, $v = []) => functions::t($x, $v);
$lastId = $messages ? (int) end($messages)->get_id() : 0;
$today = date("Y-m-d");
$labels = [
    "seen" => $t("Vu"), "sent" => $t("Envoyé"), "sending" => $t("Envoi…"), "error" => $t("Le message n'est pas parti. Réessaie."),
    "you" => $t("Toi"), "other" => $otherName,
];
?>
<div class="chat" data-chat data-me="<?= $mySide ?>" data-last="<?= $lastId ?>" data-poll="<?= functions::e($pollUrl) ?>" data-send="<?= functions::e($sendUrl) ?>" data-labels='<?= functions::e(json_encode($labels)) ?>'>
    <div class="chat-log" data-log role="log" aria-live="polite" aria-label="<?= $t("Messages") ?>">
        <?php if(empty($messages)): ?><p class="chat-empty" data-empty><?= $t("Aucun message pour l'instant.") ?></p><?php endif; ?>
        <?php foreach($messages as $m):
            $mine = $m->get_sender() === $mySide;
            $d = date("Y-m-d", strtotime((string) $m->get_created_at()));
        ?>
        <div class="bubble-row <?= $mine ? "me" : "them" ?>" data-id="<?= (int) $m->get_id() ?>">
            <div class="bubble">
                <span class="who"><?= functions::e($mine ? ($mySide === "admin" && $m->get_author_name() ? $m->get_author_name()." · Discord" : $labels["you"]) : $otherName) ?></span>
                <?php if($m->get_body() !== null && $m->get_body() !== ""): ?><p><?= nl2br(functions::e($m->get_body())) ?></p><?php endif; ?>
                <?php if($m->hasAttachment()): $f = $fileBase."/".$m->get_id(); ?>
                    <?php if($m->isImage()): ?>
                        <a class="att-img" href="<?= functions::e($f) ?>" target="_blank" rel="noopener"><img src="<?= functions::e($f) ?>" alt="<?= functions::e($m->get_attachment_name()) ?>" loading="lazy"></a>
                    <?php else: ?>
                        <a class="att-file" href="<?= functions::e($f) ?>"><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/></svg><span><?= functions::e($m->get_attachment_name()) ?></span><small><?= $m->sizeLabel() ?></small></a>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
            <span class="meta"><?= $d === $today ? date("H:i", strtotime((string) $m->get_created_at())) : date("d/m H:i", strtotime((string) $m->get_created_at())) ?><?php if($mine): ?> · <span data-state><?= $m->get_read_at() ? $labels["seen"] : $labels["sent"] ?></span><?php endif; ?></span>
        </div>
        <?php endforeach; ?>
        <span id="bas"></span>
    </div>

    <form class="chat-form" method="post" enctype="multipart/form-data" action="<?= functions::e($sendUrl) ?>" data-form>
        <?= functions::csrfField() ?>
        <?php if(!empty($error)): ?><div class="alert alert-error" role="alert"><?= functions::e($t($error["message"])) ?></div><?php endif; ?>
        <div class="chat-error alert alert-error" role="alert" data-error hidden></div>
        <div class="chat-file" data-file-chip hidden><span data-file-name></span><button type="button" data-file-clear aria-label="<?= $t("Retirer le fichier") ?>">×</button></div>
        <div class="chat-bar">
            <label class="chat-attach" title="<?= $t("Joindre un fichier (image, PDF ou ZIP, 15 Mo max)") ?>">
                <span class="sr-only"><?= $t("Joindre un fichier") ?></span>
                <svg aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg>
                <input type="file" name="file" accept="image/jpeg,image/png,image/webp,image/gif,application/pdf,application/zip,.zip" data-file>
            </label>
            <label class="chat-input"><span class="sr-only"><?= $t("Ton message") ?></span><textarea name="body" rows="1" maxlength="5000" placeholder="<?= $t("Écris ton message…") ?>" data-body></textarea></label>
            <button class="chat-send" type="submit" aria-label="<?= $t("Envoyer") ?>">
                <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M22 2L11 13"/><path d="M22 2l-7 20-4-9-9-4 20-7z"/></svg>
            </button>
        </div>
        <p class="chat-hint"><?= $t("Entrée pour envoyer · Maj + Entrée pour aller à la ligne") ?></p>
    </form>
</div>
