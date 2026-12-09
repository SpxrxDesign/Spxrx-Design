<?php
ob_start();
// Tests de la connexion Discord, de la fusion de comptes, de la limite d'essais et de « rester connecté ».
// Comme tests/v1.php : SPX_TEST_ROOT doit pointer vers une copie de test du site avec une base de test (jamais la vraie).
// Lancer : SPX_TEST_ROOT=/chemin/du/site php tests/discord.php
$root = getenv('SPX_TEST_ROOT');
if(!$root || PHP_SAPI !== 'cli') exit(1);
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
require $root.'/defines.php'; require $root.'/languages/languages.php'; require $root.'/models/Autoloader.php';
define('LANGUAGE', 'fr');
function check($test, $message) { if(!$test) throw new RuntimeException("FAIL $message"); echo "PASS $message\n"; }
Schema::ensure();
$db = new PDO('mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$um = new UserManager(); $mgr = new DiscordVerificationManager();

// --- Profil Discord : on ne garde que ce qui est sûr
$p = DiscordLogin::normalize(["id" => "123456789012345678", "username" => "spx", "global_name" => "Spxrx", "avatar" => "a_abc123", "banner" => "bn_1", "accent_color" => 16711680, "email" => "Test@Example.com", "verified" => true]);
check($p["email"] === "test@example.com", "Courriel Discord confirmé : gardé en minuscules");
check(DiscordLogin::normalize(["id" => "123456789012345678", "username" => "x", "email" => "a@b.fr", "verified" => false])["email"] === null, "Courriel Discord NON confirmé : ignoré");
check(DiscordLogin::normalize(["id" => "pas-un-id", "username" => "x"]) === null, "Identifiant Discord invalide refusé");
check(DiscordLogin::normalize(["id" => "123456789012345678", "username" => "x", "avatar" => "../../etc"])["avatar"] === null, "Hash d'avatar suspect refusé");
check(strpos(DiscordLogin::avatarUrl(["discord_id" => "1", "discord_avatar" => "a_abc"]), ".gif") !== false, "Avatar animé en gif");
check(strpos(DiscordLogin::bannerUrl(["discord_id" => "1", "discord_banner" => "bn"]), "/banners/1/bn.png") !== false, "URL de bannière");
check(DiscordLogin::accentColor(["discord_accent" => 16711680]) === "#ff0000", "Couleur d'accent");

// --- Nouveau compte créé avec Discord
$db->exec("DELETE FROM users WHERE email LIKE 'spxtest-%'"); $db->exec("DELETE FROM discord_verifications WHERE discord_id LIKE '99900%'");
$p1 = ["id" => "9990000000000001", "name" => "Testeur", "avatar" => null, "banner" => "bn", "accent" => 255, "email" => "spxtest-new@example.com"];
[$u, $state, $err] = DiscordLogin::loginOrRegister($p1);
check($u && $state === "created", "Nouveau compte créé avec Discord");
check($u->isVerified(), "Courriel Discord confirmé = compte confirmé");
check(!$u->hasPassword(), "Compte Discord : pas de mot de passe choisi");
check($mgr->forUser((int) $u->get_id())["discord_banner"] === "bn", "Bannière enregistrée");
[$u2, $state2] = DiscordLogin::loginOrRegister($p1);
check($u2 && (int) $u2->get_id() === (int) $u->get_id() && $state2 === "login", "Reconnexion : même compte, pas de doublon");
$p1b = $p1; $p1b["banner"] = "bn_new"; $p1b["name"] = "Nouveau nom";
DiscordLogin::loginOrRegister($p1b);
$row = $mgr->forUser((int) $u->get_id());
check($row["discord_banner"] === "bn_new" && $row["discord_name"] === "Nouveau nom", "La connexion rafraîchit nom et bannière");

// --- Fusion : un compte du site avec le même courriel
$id = $um->create("Ancien compte", "spxtest-merge@example.com", "motdepasse-connu", "fr");
$p2 = ["id" => "9990000000000002", "name" => "Fusion", "avatar" => null, "banner" => null, "accent" => null, "email" => "spxtest-merge@example.com"];
[$m, $st] = DiscordLogin::loginOrRegister($p2);
check($m && $st === "merged" && (int) $m->get_id() === $id, "Même courriel : les comptes sont combinés en un seul");
check((int) $db->query("SELECT COUNT(*) FROM users WHERE email = 'spxtest-merge@example.com'")->fetchColumn() === 1, "Toujours un seul compte pour ce courriel");
check($m->isVerified(), "Compte jamais confirmé : confirmé par Discord");
check($um->attempt("spxtest-merge@example.com", "motdepasse-connu") === null, "Ancien mot de passe invalidé (compte jamais confirmé)");

// --- Courriel Discord non confirmé : ni création ni fusion
[$none, , $e] = DiscordLogin::loginOrRegister(["id" => "9990000000000003", "name" => "X", "avatar" => null, "banner" => null, "accent" => null, "email" => null]);
check($none === null && $e !== null, "Sans courriel confirmé : refus");

// --- Compte déjà lié à un autre Discord : pas de fusion
[$no] = DiscordLogin::loginOrRegister(["id" => "9990000000000004", "name" => "Autre", "avatar" => null, "banner" => null, "accent" => null, "email" => "spxtest-merge@example.com"]);
check($no === null, "Compte déjà lié à un autre Discord : pas de fusion");

// --- Fusion d'un compte créé avec Discord dans un compte existant
$id2 = $um->create("Principal", "spxtest-main@example.com", "secret-principal", "fr");
$conv = (int) $db->query("SELECT COUNT(*) FROM conversations WHERE user_id = ".(int) $u->get_id())->fetchColumn();
check($um->mergeInto((int) $u->get_id(), $id2), "Compte Discord fusionné dans le compte principal");
check($um->getUser((int) $u->get_id()) === null, "L'ancien compte Discord est fermé");
check($mgr->forUser($id2)["discord_id"] === "9990000000000001", "Le Discord suit le compte principal");
check(!$um->mergeInto($id2, $id), "Deux comptes avec mot de passe ne se fusionnent pas");

// --- Limite d'essais
$k = RateLimit::key("203.0.113.9");
RateLimit::clear("test", $k);
for($i = 0; $i < 3; $i++) RateLimit::hit("test", $k);
check(RateLimit::blocked("test", $k, 3, 15), "Limite atteinte après 3 essais");
check(!RateLimit::blocked("test", $k, 4, 15), "Pas bloqué sous la limite");
RateLimit::clear("test", $k);
check(!RateLimit::blocked("test", $k, 3, 15), "Effacée après une connexion réussie");

// --- Rester connecté
$_SERVER['HTTP_USER_AGENT'] = 'PHPUnit';
RememberMe::issue($id2);
check(RememberMe::count($id2) === 1, "Un appareil gardé connecté");
RememberMe::forgetAll($id2);
check(RememberMe::count($id2) === 0, "Tous les appareils déconnectés");

// --- Rôle client automatique : seulement si déjà vérifié depuis plus d'un jour
$db->exec("UPDATE discord_verifications SET status = 'done', done_at = NOW() WHERE user_id = ".$id2);
check(!$mgr->regrantRole($id2), "Vérifié aujourd'hui : rien à refaire");
$db->exec("UPDATE discord_verifications SET done_at = NOW() - INTERVAL 2 DAY WHERE user_id = ".$id2);
check($mgr->regrantRole($id2), "Vérifié depuis plus d'un jour : le bot redonne le rôle");

// --- Mises à jour du site
$sm = new SiteUpdateManager(); $uid = $sm->add("9.9", "Test", "- un\n- deux");
check($sm->find($uid)["title"] === "Test", "Mise à jour enregistrée");
check($sm->find($uid)["status"] === "brouillon", "Une mise à jour commence en brouillon");
$pub = array_column($sm->published(100), "id");
check(!in_array($uid, array_map("intval", $pub), true), "Un brouillon n'est pas sur la page publique");
$sm->publish($uid);
check(in_array($uid, array_map("intval", array_column($sm->published(100), "id")), true), "Après validation, elle est publique");
$sm->unpublish($uid);
check(!in_array($uid, array_map("intval", array_column($sm->published(100), "id")), true), "Retirée = de retour en brouillon");
$sm->remove($uid);
check(preg_match('/^\\d+\\.\\d+$/', $sm->nextVersion()) === 1, "Version suivante calculée (ex. 1.8)");
check($sm->titleExists("Nouvel espace client"), "Historique des mises à jour ajouté");

$db->exec("DELETE FROM users WHERE email LIKE 'spxtest-%' OR deleted_email LIKE 'spxtest-%'"); $db->exec("DELETE FROM discord_verifications WHERE discord_id LIKE '99900%'");
ob_end_flush();
echo "\nTous les tests Discord passent.\n";
