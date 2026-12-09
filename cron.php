<?php
/**
 * Rappels de la messagerie (courriels après 5 min sans lecture).
 *
 * Plesk → Outils & paramètres (ou le domaine) → Tâches planifiées → Ajouter :
 *   Type : « Exécuter un script PHP »
 *   Script : /var/www/vhosts/sanna.studio/spxrxdesign.sanna.studio/cron.php   (adapte le chemin)
 *   Fréquence : toutes les minutes  (* * * * *)
 *
 * Sans tâche planifiée, les rappels partent quand même à la prochaine visite du site.
 */
if(PHP_SAPI !== "cli") {
    // Accès web possible seulement avec la clé (CRON_KEY dans defines.php) — bloqué par .htaccess sinon
    require_once __DIR__."/defines.php";
    if(CRON_KEY === "" || !hash_equals(CRON_KEY, (string) ($_GET["key"] ?? ""))) { http_response_code(403); die("Forbidden"); }
} else {
    $_SERVER["HTTP_HOST"] = $_SERVER["HTTP_HOST"] ?? "";
    require_once __DIR__."/defines.php";
}
include __DIR__."/languages/languages.php";
require_once __DIR__."/models/Autoloader.php";

GuestLead::all();
(new PrivateStore('lead-rate'))->change(fn($rows)=>array_filter($rows,fn($r)=>$r['start']>time()-3600));
(new StatsManager())->purge();
$sent = Notifier::run();
// Tâches de fond (jamais bloquantes) : profils Discord du jour, sauvegarde quotidienne, nettoyage des jetons et essais
$extra = [];
try { $extra[] = "profils Discord : ".DiscordLogin::refreshStale(25); } catch(Throwable $e) { error_log("SpxrxDesign cron Discord: ".$e->getMessage()); }
try { $b = Backup::runIfDue(); if($b) $extra[] = "sauvegarde : ".$b[1]; } catch(Throwable $e) { error_log("SpxrxDesign cron sauvegarde: ".$e->getMessage()); }
try { RateLimit::purge(); RememberMe::purge(); } catch(Throwable $e) { }
echo date("Y-m-d H:i:s")." — rappels envoyés : clients ".$sent["clients"].", admin ".$sent["admin"].", liste d'attente ".($sent["attente"] ?? 0).($extra ? " — ".implode(" · ", $extra) : "")."\n";
