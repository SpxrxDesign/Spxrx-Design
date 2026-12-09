<?php $t = fn($x, $v = []) => functions::t($x, $v); $currentId = isset($conv) ? (int) $conv->get_id() : 0; ?>
<nav class="conv-list" aria-label="<?= $t("Mes conversations") ?>">
    <?php foreach($list as $c): $on = (int) $c->get_id() === $currentId; ?>
    <a class="conv-item<?= $on ? " on" : "" ?><?= $c->unread ? " unread" : "" ?>" href="<?= functions::url("Messages/".$c->get_id()) ?>"<?= $on ? ' aria-current="page"' : '' ?>>
        <span class="conv-top"><span class="conv-title"><?= functions::e($c->title()) ?></span><span class="conv-when"><?= functions::e(functions::timeAgo($c->get_last_message_at())) ?></span></span>
        <?php if($c->last_body !== null): ?><span class="conv-preview"><?= $c->last_sender === "client" ? $t("Toi :")." " : "SpxrxDesign : " ?><?= functions::e(mb_strimwidth((string) $c->last_body, 0, 90, "…")) ?></span><?php endif; ?>
        <span class="conv-badges">
            <span class="conv-status s-<?= functions::e($c->get_status()) ?>"><?= functions::e($t($c->statusLabel())) ?></span>
            <?php if($c->unread): ?><span class="conv-unread"><?= $t("{n} non lu(s)", ["n" => $c->unread]) ?></span><?php endif; ?>
        </span>
    </a>
    <?php endforeach; ?>
</nav>
