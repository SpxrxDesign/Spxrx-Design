<?php
    /**
     * Facture / devis imprimable — /fr/Facture/{SD-2026-0001}?k={jeton}
     * Le lien (avec son jeton secret) est envoyé au client dans sa conversation et par le bot.
     * « Imprimer / PDF » = la fenêtre d'impression du navigateur (Enregistrer en PDF).
     */
    class ControllerFacture extends Controller {
        public function __construct(array $url) {
            header("X-Robots-Tag: noindex, nofollow");
            $number = strtoupper(preg_replace('/[^A-Za-z0-9-]/', '', (string) ($url[1] ?? "")));
            $p = $number !== "" ? (new Suivi())->byNumber($number, (string) ($_GET["k"] ?? "")) : null;
            if(!$p) return $this->notFound();
            $conv = (new ConversationManager())->getWithUser((int) $p["conversation_id"]);
            $s = $this->settings();
            $t = fn($x, $v = []) => functions::t($x, $v);
            $kind = ["paiement" => $t("Facture"), "acompte" => $t("Facture d'acompte"), "devis" => $t("Devis")][$p["kind"]] ?? $t("Facture");
            $pay = Suivi::payUrl($p);
            $e = fn($v) => functions::e($v);
            $status = $p["kind"] === "devis" ? "" : ($p["status"] === "paye" ? $t("Payé le {d}", ["d" => date("d/m/Y", strtotime((string) $p["paid_at"]))]) : ($p["status"] === "annule" ? $t("Annulé") : $t("En attente de paiement")));
            ?><!DOCTYPE html>
<html lang="<?= functions::lang() ?>">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $e($kind." ".$p["number"]) ?> · SpxrxDesign</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@125,800;125,900&family=Hanken+Grotesk:wght@400;500;700&family=JetBrains+Mono:wght@500;700&display=swap">
<style>
:root { --ink: #0B0B0F; --pink: #FF4DA6; --deep: #C2126F; --line: #E8E2E6; --muted: #6B6570; --soft: #FFF2F6; }
* { box-sizing: border-box; }
body { margin: 0; background: #F4F1F3; color: var(--ink); font: 16px/1.5 "Hanken Grotesk", system-ui, sans-serif; }
.page { max-width: 820px; margin: 32px auto; background: #fff; border-radius: 20px; overflow: hidden; box-shadow: 0 20px 60px rgba(11,11,15,.12); }
.top { background: var(--ink); color: #fff; padding: 32px 40px; display: flex; justify-content: space-between; gap: 24px; align-items: flex-end; flex-wrap: wrap; position: relative; }
.top::after { content: ""; position: absolute; left: 0; right: 0; bottom: 0; height: 6px; background: var(--pink); }
.top svg { height: 44px; width: auto; fill: #fff; }
.doc { text-align: right; }
.doc h1 { margin: 0; font: 900 34px/1 "Archivo", sans-serif; font-stretch: 125%; text-transform: uppercase; letter-spacing: -.01em; }
.doc span { font-family: "JetBrains Mono", monospace; font-size: 13px; color: var(--pink); }
.body { padding: 36px 40px 40px; display: flex; flex-direction: column; gap: 28px; }
.parties { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; }
.label { font: 700 11px/1 "JetBrains Mono", monospace; text-transform: uppercase; letter-spacing: .08em; color: var(--deep); margin-bottom: 8px; }
.parties p { margin: 0; }
table { width: 100%; border-collapse: collapse; }
th { text-align: left; font: 700 11px/1 "JetBrains Mono", monospace; text-transform: uppercase; letter-spacing: .08em; color: var(--muted); padding: 0 0 10px; border-bottom: 2px solid var(--ink); }
td { padding: 16px 0; border-bottom: 1px solid var(--line); vertical-align: top; }
.num { text-align: right; font-family: "JetBrains Mono", monospace; font-weight: 700; white-space: nowrap; }
.total { display: flex; justify-content: flex-end; }
.total div { background: var(--soft); border-radius: 14px; padding: 16px 22px; min-width: 260px; display: flex; justify-content: space-between; gap: 24px; align-items: baseline; }
.total strong { font: 900 28px/1 "Archivo", sans-serif; font-stretch: 125%; }
.state { display: inline-block; font: 700 12px/1 "JetBrains Mono", monospace; padding: 8px 12px; border-radius: 999px; background: #f5b301; }
.state.paye { background: #1f9d55; color: #fff; } .state.annule { background: var(--line); }
.actions { display: flex; flex-wrap: wrap; gap: 12px; }
.btn { display: inline-flex; align-items: center; gap: 8px; padding: 14px 22px; border-radius: 999px; font-weight: 700; text-decoration: none; border: 2px solid var(--ink); color: var(--ink); background: #fff; cursor: pointer; font-size: 15px; font-family: inherit; }
.btn.pay { background: var(--pink); border-color: var(--pink); }
.btn:focus-visible { outline: 3px solid var(--deep); outline-offset: 3px; }
.foot { color: var(--muted); font-size: 13px; border-top: 1px solid var(--line); padding-top: 18px; }
@media (max-width: 640px) { .page { margin: 0; border-radius: 0; } .top, .body { padding: 24px 20px; } .parties { grid-template-columns: 1fr; } .doc { text-align: left; } .total div { min-width: 0; width: 100%; } }
@media print { body { background: #fff; } .page { margin: 0; box-shadow: none; border-radius: 0; } .actions { display: none; } .top { -webkit-print-color-adjust: exact; print-color-adjust: exact; } .total div, .state { -webkit-print-color-adjust: exact; print-color-adjust: exact; } }
</style>
</head>
<body>
<main class="page">
    <header class="top">
        <?= functions::logoSvg("", "SpxrxDesign") ?>
        <div class="doc"><h1><?= $e($kind) ?></h1><span><?= $e($p["number"]) ?> · <?= date("d/m/Y", strtotime((string) $p["created_at"])) ?></span></div>
    </header>
    <div class="body">
        <div class="parties">
            <div><div class="label"><?= $t("De") ?></div><p><strong>SpxrxDesign</strong><br><?= $t("Graphiste e-sport & sport") ?><br><?= $e($s["notify_email"] ?? "") ?></p></div>
            <div><div class="label"><?= $t("Pour") ?></div><p><strong><?= $e($conv->user_name ?? "") ?></strong><br><?= $e($conv->user_email ?? "") ?><br><?= $t("Demande n°{n}", ["n" => (int) $p["conversation_id"]]) ?></p></div>
        </div>
        <table>
            <thead><tr><th><?= $t("Description") ?></th><th class="num"><?= $t("Montant") ?></th></tr></thead>
            <tbody>
                <tr><td><strong><?= $e($p["label"] !== "" ? $p["label"] : ($conv ? $conv->title() : $kind)) ?></strong><?php if($p["kind"] === "acompte"): ?><br><small><?= $t("Acompte à valoir sur la commande") ?></small><?php endif; ?><?php if($p["discount"]): ?><br><small><?= $t("Code promo appliqué : {c}", ["c" => $e($p["discount"])]) ?></small><?php endif; ?></td>
                    <td class="num"><?= $e(Suivi::money($p["amount"], $p["currency"])) ?></td></tr>
            </tbody>
        </table>
        <div class="total"><div><span><?= $t("Total") ?></span><strong><?= $e(Suivi::money($p["amount"], $p["currency"])) ?></strong></div></div>
        <?php if($status): ?><p><span class="state <?= $e($p["status"]) ?>"><?= $e($status) ?></span></p><?php endif; ?>
        <div class="actions">
            <?php if($pay && $p["status"] === "attente" && $p["kind"] !== "devis"): ?><a class="btn pay" href="<?= $e($pay) ?>" target="_blank" rel="noopener">💳 <?= $t("Payer avec PayPal") ?></a><?php endif; ?>
            <button class="btn" type="button" onclick="window.print()">🖨 <?= $t("Imprimer / PDF") ?></button>
            <a class="btn" href="<?= functions::url("Messages/".$p["conversation_id"]) ?>"><?= $t("Ma demande") ?></a>
        </div>
        <p class="foot"><?= $p["kind"] === "devis" ? $t("Devis valable 30 jours. Réponds dans ta conversation pour l'accepter.") : $t("Paiement par PayPal. Merci pour ta confiance !") ?></p>
    </div>
</main>
</body>
</html><?php
            die();
        }
    }
