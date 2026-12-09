<?php
/** Run once with PHP CLI after uploading. No credentials are printed. */
if(PHP_SAPI !== 'cli') { http_response_code(403); die(); }
$root=dirname(__DIR__);
$file=$root.'/defines.php';
if(!is_file($file)) { fwrite(STDERR,"defines.php absent : conserve ta configuration actuelle avant la mise à jour.\n"); exit(1); }
$source=file_get_contents($file);
if(str_contains($source,'SPX_PRIVATE_CONFIG_LOADER')) { echo "Configuration déjà déplacée.\n"; exit; }
// Preserve every value; only replace the legacy dynamic host expression and root-path constant.
$source=preg_replace("~define\('SITE_URL',.*?;~s", "define('SITE_URL', 'https://' . SITE_DOMAIN);", $source,1,$count);
if($count!==1) { fwrite(STDERR,"Format de configuration inconnu : aucune modification.\n"); exit(1); }
$source=preg_replace("~define\('SITE_PATH',.*?;~", "define('SITE_PATH', dirname(__DIR__));", $source,1);
// Private directory is a sibling of the document root, never inside it.
$dir=dirname($root).'/.spxrx-private';
if(!is_dir($dir) && !mkdir($dir,0700,true)) { fwrite(STDERR,"Impossible de créer le dossier privé.\n"); exit(1); }
$dest=$dir.'/'.basename($root).'-defines.php';
if(file_exists($dest)) { fwrite(STDERR,"Un fichier privé existe déjà : aucune modification.\n"); exit(1); }
// __DIR__ in original defines must still resolve to the site's document root.
$source=str_replace('__DIR__',var_export($root,true),$source);
$source=str_replace("define('SITE_PATH', dirname(".var_export($root,true)."));", "define('SITE_PATH', ".var_export($root,true).");",$source);
$secrets=['DB_HOST','DB_USER','DB_PASS','DB_NAME','DISCORD_BOT_TOKEN','DISCORD_BOT_SECRET','DISCORD_CLIENT_SECRET','DISCORD_WEBHOOK','DISCORD_UPDATES_WEBHOOK','DISCORD_BACKUP_WEBHOOK','TURNSTILE_SECRET_KEY','SMTP_HOST','SMTP_USER','SMTP_PASS','CRON_KEY'];
foreach($secrets as $key) {
    $pattern="~define\\('".$key."',\\s*('(?:\\\\.|[^'\\\\])*'|[0-9]+)\\);~";
    $source=preg_replace_callback($pattern,fn($m)=>"define('".$key."', getenv('SPX_".$key."') !== false ? getenv('SPX_".$key."') : ".$m[1].");",$source);
}
if(file_put_contents($dest,$source,LOCK_EX)!==strlen($source)) { @unlink($dest); fwrite(STDERR,"Écriture privée impossible.\n"); exit(1); }
chmod($dest,0600);
$loader="<?php\n// SPX_PRIVATE_CONFIG_LOADER — credentials stored outside the document root.\nrequire ".var_export($dest,true).";\n";
$tmp=tempnam($root,'.config-');
if(!$tmp || file_put_contents($tmp,$loader)!==strlen($loader) || !rename($tmp,$file)) { if($tmp)@unlink($tmp); fwrite(STDERR,"Impossible d’installer le chargeur. La configuration d’origine est conservée.\n"); exit(1); }
chmod($file,0640);
echo "Configuration déplacée hors du dossier public. Identifiants conservés. Variables SPX_* facultatives.\n";
