<?php
// Nouvelle installation uniquement : copie ce fichier vers defines.php et configure les variables SPX_* dans Plesk.

// ─── SpxrxDesign — configuration ─────────────────────────────────────────────
// Remplis les infos de la base MariaDB créée dans Plesk.
$__https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
define('SITE_DOMAIN', 'spxd.fr');                      // domaine principal, utilisé aussi par cron.php
define('SITE_URL', 'https://' . SITE_DOMAIN);
define('SITE_NAME', 'SpxrxDesign');
define('TIMEZONE', 'Europe/Paris');                     // heure affichée dans la messagerie
date_default_timezone_set(TIMEZONE);
define('SITE_PATH', __DIR__);

define('DB_HOST', getenv('SPX_DB_HOST') !== false ? getenv('SPX_DB_HOST') : '127.0.0.1');
define('DB_USER', getenv('SPX_DB_USER') !== false ? getenv('SPX_DB_USER') : '');
define('DB_PASS', getenv('SPX_DB_PASS') !== false ? getenv('SPX_DB_PASS') : '');
define('DB_NAME', getenv('SPX_DB_NAME') !== false ? getenv('SPX_DB_NAME') : '');

// ─── Discord (bot « SpxrxDesign | WebBot ») ───
define('DISCORD_BOT_TOKEN', getenv('SPX_DISCORD_BOT_TOKEN') !== false ? getenv('SPX_DISCORD_BOT_TOKEN') : '');
define('DISCORD_TICKET_CATEGORY', getenv('SPX_DISCORD_TICKET_CATEGORY') !== false ? getenv('SPX_DISCORD_TICKET_CATEGORY') : '');
define('DISCORD_REQUESTS_CHANNEL', getenv('SPX_DISCORD_REQUESTS_CHANNEL') !== false ? getenv('SPX_DISCORD_REQUESTS_CHANNEL') : '');
define('DISCORD_ARCHIVE_CATEGORY', getenv('SPX_DISCORD_ARCHIVE_CATEGORY') !== false ? getenv('SPX_DISCORD_ARCHIVE_CATEGORY') : '');
define('DISCORD_LOG_CHANNEL', getenv('SPX_DISCORD_LOG_CHANNEL') !== false ? getenv('SPX_DISCORD_LOG_CHANNEL') : '');
define('DISCORD_MENTION', getenv('SPX_DISCORD_MENTION') !== false ? getenv('SPX_DISCORD_MENTION') : '');
define('DISCORD_BOT_SECRET', getenv('SPX_DISCORD_BOT_SECRET') !== false ? getenv('SPX_DISCORD_BOT_SECRET') : '');
// Vérification Discord des clients (page /fr/Verification) — portail Discord → OAuth2
define('DISCORD_CLIENT_ID', getenv('SPX_DISCORD_CLIENT_ID') !== false ? getenv('SPX_DISCORD_CLIENT_ID') : '');
define('DISCORD_CLIENT_SECRET', getenv('SPX_DISCORD_CLIENT_SECRET') !== false ? getenv('SPX_DISCORD_CLIENT_SECRET') : '');                          // « Client Secret » (OAuth2)
define('DISCORD_INVITE_URL', getenv('SPX_DISCORD_INVITE_URL') !== false ? getenv('SPX_DISCORD_INVITE_URL') : '');                             // lien d'invitation du serveur, ex. https://discord.gg/xxxx

define('DISCORD_WEBHOOK', getenv('SPX_DISCORD_WEBHOOK') !== false ? getenv('SPX_DISCORD_WEBHOOK') : '');
define('DISCORD_BACKUP_WEBHOOK', getenv('SPX_DISCORD_BACKUP_WEBHOOK') !== false ? getenv('SPX_DISCORD_BACKUP_WEBHOOK') : '');
define('CSP_ENFORCE', getenv('SPX_CSP_ENFORCE') === '1');
define('DISCORD_UPDATES_WEBHOOK', getenv('SPX_DISCORD_UPDATES_WEBHOOK') !== false ? getenv('SPX_DISCORD_UPDATES_WEBHOOK') : '');

// ─── Captcha Cloudflare Turnstile (inscription, connexion, mot de passe oublié, demandes, avis, admin) ───
define('TURNSTILE_SITE_KEY', getenv('SPX_TURNSTILE_SITE_KEY') !== false ? getenv('SPX_TURNSTILE_SITE_KEY') : '');
define('TURNSTILE_SECRET_KEY', getenv('SPX_TURNSTILE_SECRET_KEY') !== false ? getenv('SPX_TURNSTILE_SECRET_KEY') : '');

define('POWERED_BY_URL', 'https://sanna.studio');

// ─── Courriel (rappels de la messagerie, mot de passe oublié) ───
// Crée la boîte dans Plesk (Courrier) puis mets ses accès ici.
define('MAIL_FROM', getenv('SPX_MAIL_FROM') ?: 'contact@example.org');      // adresse d'envoi
define('MAIL_FROM_NAME', 'SpxrxDesign');
define('SMTP_HOST', getenv('SPX_SMTP_HOST') !== false ? getenv('SPX_SMTP_HOST') : '');                     // serveur SMTP de Plesk (localhost ou mail.sanna.studio) — vide = mail() de PHP
define('SMTP_PORT', 465);                             // 587 (STARTTLS) ou 465 (SSL)
define('SMTP_SECURE', 'ssl');                         // 'tls', 'ssl' ou '' (aucun)
define('SMTP_USER', getenv('SPX_SMTP_USER') !== false ? getenv('SPX_SMTP_USER') : '');      // identifiant de la boîte (vide = sans authentification)
define('SMTP_PASS', getenv('SPX_SMTP_PASS') !== false ? getenv('SPX_SMTP_PASS') : '');
define('NOTIFY_DELAY_MIN', 5);                        // rappel si le message n'est pas lu après X minutes
define('CRON_KEY', getenv('SPX_CRON_KEY') !== false ? getenv('SPX_CRON_KEY') : '');                               // optionnel : clé pour appeler cron.php depuis une URL

define('PATH_CONTROLLERS', __DIR__ . '/controllers');
define('PATH_VIEWS', __DIR__ . '/views');
define('PATH_MODELS', __DIR__ . '/models');
define('PATH_UPLOADS', __DIR__ . '/uploads/projects');
define('PATH_STORAGE', __DIR__ . '/storage');            // pièces jointes privées des conversations
define('ATTACH_MAX_BYTES', 15 * 1024 * 1024);           // 15 Mo par pièce jointe
define('UPLOADS_URL', 'uploads/projects');
define('UPLOAD_MAX_BYTES', 10 * 1024 * 1024); // 10 Mo par image
