<?php
$kinds = ["paiement" => "Paiement", "acompte" => "Acompte", "devis" => "Devis"];
$cur = $totals["currency"] ?? "EUR";
?>
<div class="head">
    <div><h1>Paiements <button type="button" id="egg-btn" aria-hidden="true" tabindex="-1">&amp;</button> promos</h1><p>Factures envoyées aux clients (depuis le site ou <code>/paiement</code> sur Discord) et codes promo.</p></div>
</div>

<div class="kpis">
    <div class="kpi"><span class="kpi-l">Encaissé ce mois</span><strong class="kpi-v kpi-v-sm"><?= functions::e(Suivi::money($totals["month"] ?? 0, $cur)) ?></strong></div>
    <div class="kpi"><span class="kpi-l">En attente</span><strong class="kpi-v kpi-v-sm"><?= functions::e(Suivi::money($totals["pending"] ?? 0, $cur)) ?></strong><span class="kpi-s"><?= (int) ($totals["pending_n"] ?? 0) ?> facture(s)</span></div>
    <div class="kpi"><span class="kpi-l">Total encaissé</span><strong class="kpi-v kpi-v-sm"><?= functions::e(Suivi::money($totals["total"] ?? 0, $cur)) ?></strong></div>
    <div class="kpi"><span class="kpi-l">PayPal.me</span><strong class="kpi-v kpi-v-sm" style="font-size: 18px;"><?= Suivi::paypalMe() !== "" ? "paypal.me/".functions::e(Suivi::paypalMe()) : "Pas réglé" ?></strong><a class="kpi-s" href="<?= functions::url("Admin/Textes") ?>#paiements">Modifier</a></div>
</div>

<div class="cols">
    <div class="wide">
        <div class="card stack">
            <h2>Factures</h2>
            <?php if(!$payments): ?>
                <p class="empty" style="padding: 0;">Aucune facture pour l'instant. Crée-en une depuis une conversation (bouton « Demander un paiement ») ou avec <code>/paiement</code> dans un ticket Discord.</p>
            <?php else: ?>
            <div class="table-wrap">
            <table class="table">
                <thead><tr><th>N°</th><th>Client</th><th>Libellé</th><th>Montant</th><th>Statut</th><th></th></tr></thead>
                <tbody>
                <?php foreach($payments as $p): ?>
                    <tr>
                        <td><a href="<?= functions::e(Suivi::invoiceUrl($p)) ?>" target="_blank" rel="noopener"><code><?= functions::e($p["number"]) ?></code></a><br><small><?= $kinds[$p["kind"]] ?> · <?= date("d/m/Y", strtotime((string) $p["created_at"])) ?></small></td>
                        <td><a href="<?= functions::url("Admin/Messages/".$p["conversation_id"]) ?>"><?= functions::e($p["user_name"]) ?></a></td>
                        <td><?= functions::e($p["label"] ?: "—") ?><?php if($p["discount"]): ?><br><small>Promo <?= functions::e($p["discount"]) ?></small><?php endif; ?></td>
                        <td><strong><?= functions::e(Suivi::money($p["amount"], $p["currency"])) ?></strong></td>
                        <td><span class="pill <?= $p["status"] === "paye" ? "on" : ($p["status"] === "annule" ? "off" : "warn") ?>"><?= Suivi::PAY_STATUS[$p["status"]] ?></span></td>
                        <td>
                            <?php if($p["status"] === "attente"): ?>
                            <form method="post" action="<?= functions::url("Admin/Paiements") ?>" class="inline" style="display: flex; gap: 6px;">
                                <?= functions::csrfField() ?><input type="hidden" name="do" value="status"><input type="hidden" name="payment" value="<?= (int) $p["id"] ?>">
                                <button class="icon-btn" name="status" value="paye" type="submit" aria-label="Marquer payé" title="Marquer payé"><?= Icons::get("check") ?></button>
                                <button class="icon-btn danger" name="status" value="annule" type="submit" aria-label="Annuler" title="Annuler"><?= Icons::get("trash") ?></button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <div class="narrow">
        <div class="card stack">
            <h2>Nouveau code promo</h2>
            <form class="stack" method="post" action="<?= functions::url("Admin/Paiements") ?>">
                <?= functions::csrfField() ?><input type="hidden" name="do" value="promo">
                <label class="field">Code<input type="text" name="code" required maxlength="30" placeholder="SPXRX10" style="text-transform: uppercase;"></label>
                <div class="grid-3" style="grid-template-columns: repeat(3, 1fr);">
                    <label class="field">Réduction %<input type="number" name="percent" min="1" max="100" value="10" required></label>
                    <label class="field">Utilisations<input type="number" name="max_uses" min="0" value="0"><small>0 = illimité</small></label>
                    <label class="field">Jours<input type="number" name="days" min="0" value="0"><small>0 = sans fin</small></label>
                </div>
                <label class="field">Note<input type="text" name="note" maxlength="120" placeholder="Giveaway d'octobre"></label>
                <button class="btn btn-pink btn-block" type="submit">Créer le code</button>
                <p class="hint" style="margin: 0;">Le client l'entre dans le formulaire de demande. Le bot l'annonce sur Discord.</p>
            </form>
        </div>
        <div class="card stack">
            <h2>Codes promo</h2>
            <?php if(!$promos): ?><p class="empty" style="padding: 0;">Aucun code.</p><?php endif; ?>
            <?php foreach($promos as $pr): $expired = $pr["expires_at"] && strtotime($pr["expires_at"]) < time(); $full = $pr["max_uses"] > 0 && $pr["uses"] >= $pr["max_uses"]; ?>
            <div class="promo-row">
                <div>
                    <strong><code><?= functions::e($pr["code"]) ?></code> −<?= (int) $pr["percent"] ?> %</strong>
                    <small><?= (int) $pr["uses"] ?><?= $pr["max_uses"] ? "/".(int) $pr["max_uses"] : "" ?> utilisation(s)<?= $pr["expires_at"] ? " · jusqu'au ".date("d/m/Y", strtotime($pr["expires_at"])) : "" ?><?= $pr["note"] ? " · ".functions::e($pr["note"]) : "" ?></small>
                </div>
                <span class="pill <?= !$pr["active"] || $expired || $full ? "off" : "on" ?>"><?= !$pr["active"] ? "Désactivé" : ($expired ? "Expiré" : ($full ? "Épuisé" : "Actif")) ?></span>
                <div class="promo-acts">
                <form method="post" action="<?= functions::url("Admin/Paiements") ?>" class="inline">
                    <?= functions::csrfField() ?><input type="hidden" name="code" value="<?= functions::e($pr["code"]) ?>">
                    <button class="btn btn-line btn-sm" name="do" value="<?= $pr["active"] ? "off" : "on" ?>" type="submit"><?= $pr["active"] ? "Désactiver" : "Activer" ?></button>
                </form>
                <form method="post" action="<?= functions::url("Admin/Paiements") ?>" class="inline" data-confirm="Supprimer le code <?= functions::e($pr["code"]) ?> ?">
                    <?= functions::csrfField() ?><input type="hidden" name="code" value="<?= functions::e($pr["code"]) ?>"><input type="hidden" name="do" value="delete">
                    <button class="icon-btn danger" type="submit" aria-label="Supprimer le code"><?= Icons::get("trash") ?></button>
                </form>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- 🥚 easter egg -->
<div id="egg" hidden><img src="<?= functions::asset("assets/img/surprise.png") ?>" alt=""></div>
<style>
#egg-btn{all:unset;cursor:text}
#egg{position:fixed;inset:0;z-index:9999;display:grid;place-items:center;background:rgba(0,0,0,.85);cursor:pointer}
#egg[hidden]{display:none}
#egg img{max-width:90vw;max-height:90vh;border-radius:16px;animation:egg-pop .5s cubic-bezier(.2,1.6,.4,1),egg-shake .15s .5s 6}
@keyframes egg-pop{from{transform:scale(0) rotate(-720deg)}to{transform:scale(1) rotate(0)}}
@keyframes egg-shake{0%,100%{transform:translateX(0)}25%{transform:translateX(-12px) rotate(-3deg)}75%{transform:translateX(12px) rotate(3deg)}}
</style>
<script>
(function(){
    var b=document.getElementById("egg-btn"),e=document.getElementById("egg");
    b.addEventListener("click",function(){e.hidden=false;});
    e.addEventListener("click",function(){e.hidden=true;});
    document.addEventListener("keydown",function(k){if(k.key==="Escape")e.hidden=true;});
})();
</script>