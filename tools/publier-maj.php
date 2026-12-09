<?php
/**
 * Prépare une mise à jour du site en BROUILLON. Rien n'est public et rien n'est envoyé dans Discord :
 * c'est toi qui la lis, la modifies si besoin, puis l'acceptes dans Admin → Mises à jour
 * (« Accepter et publier » = page publique + annonce dans le salon Discord).
 * C'est l'outil que l'IA lance après chaque modification du site — voir AGENTS.md.
 *
 *   php tools/publier-maj.php --titre "Nouvelle page Avis" --texte "- Tu peux noter en étoiles\n- Les avis défilent"
 *   php tools/publier-maj.php --version 2.0 --titre "…" --texte "…"      (par défaut : version suivante automatique)
 *   php tools/publier-maj.php --dry-run --titre "…" --texte "…"           (montre le brouillon, n'enregistre rien)
 *
 * « \n » dans --texte = retour à la ligne. Une ligne qui commence par « - » devient une puce.
 */
if(PHP_SAPI !== "cli") { http_response_code(404); exit; }
$_SERVER["HTTP_HOST"] = $_SERVER["HTTP_HOST"] ?? "";
require_once __DIR__."/../defines.php";
include __DIR__."/../languages/languages.php";
require_once __DIR__."/../models/Autoloader.php";

$o = getopt("", ["version::", "titre:", "texte:", "dry-run"]);
$titre = trim((string) ($o["titre"] ?? ""));
$texte = trim(str_replace(["\\n", "\r\n"], "\n", (string) ($o["texte"] ?? "")));
if($titre === "" || $texte === "") { fwrite(STDERR, "Il faut --titre et --texte (voir l'en-tête de ce fichier).\n"); exit(1); }
if(mb_strlen($titre) > 150 || mb_strlen($texte) > 3500) { fwrite(STDERR, "Titre (150 car. max) ou texte (3 500 car. max) trop long.\n"); exit(1); }
if(preg_match('/(token|secret|password|mot de passe|webhook|api[_-]?key)\s*[:=]/i', $texte.$titre)) { fwrite(STDERR, "Le texte ressemble à un secret : une mise à jour est publique, retire-le.\n"); exit(1); }

Schema::ensure();
$mgr = new SiteUpdateManager();
$version = isset($o["version"]) && $o["version"] !== false && $o["version"] !== "" ? trim((string) $o["version"]) : $mgr->nextVersion();
if(!preg_match('/^[0-9A-Za-z.\-]{1,20}$/', $version)) { fwrite(STDERR, "Version invalide.\n"); exit(1); }
if($mgr->titleExists($titre)) { fwrite(STDERR, "Une mise à jour porte déjà ce titre : change-le ou modifie-la dans Admin → Mises à jour.\n"); exit(1); }

echo "Version $version — $titre\n$texte\n\n";
if(isset($o["dry-run"])) { echo "(essai : rien n'a été enregistré)\n"; exit(0); }

$mgr->add($version, $titre, $texte, "brouillon");
echo "✔ Brouillon enregistré. Il n'est PAS encore public et n'est PAS dans Discord.\n";
echo "→ À toi de jouer : Admin → Mises à jour → « Accepter et publier » (ou « Modifier » d'abord).\n";
exit(0);
