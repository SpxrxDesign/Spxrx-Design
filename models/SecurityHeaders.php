<?php
/** Canonical host avoids redirects based on arbitrary Host headers. */
class SecurityHeaders {
 public static function apply() : void {
  header('X-Content-Type-Options: nosniff');
  header('Referrer-Policy: strict-origin-when-cross-origin');
  header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
  // Content-Security-Policy : mode test par défaut (CSP_ENFORCE = false dans defines.php), puis blocage une fois vérifié
  $csp = "default-src 'self'; script-src 'self' 'unsafe-inline' https://challenges.cloudflare.com; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; "
       . "font-src 'self' data: https://fonts.gstatic.com; img-src 'self' data: blob: https://cdn.discordapp.com; frame-src https://challenges.cloudflare.com; "
       . "connect-src 'self'; form-action 'self'; base-uri 'self'; object-src 'none'; frame-ancestors 'self'";
  header((defined('CSP_ENFORCE') && CSP_ENFORCE ? 'Content-Security-Policy' : 'Content-Security-Policy-Report-Only').': '.$csp);
  header('X-Frame-Options: SAMEORIGIN');
  $domain=defined('SITE_DOMAIN')?SITE_DOMAIN:(getenv('SPX_SITE_DOMAIN') ?: 'spxrxdesign.sanna.studio');
  if(PHP_SAPI==='cli' || !preg_match('/^[a-z0-9.-]+$/iD',$domain)) return;
  $tls=(!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off') || (int)($_SERVER['SERVER_PORT']??0)===443;
  // Behind a TLS-terminating proxy, set SPX_TRUST_PROXY=1 only when the origin accepts traffic from that proxy alone.
  if(getenv('SPX_TRUST_PROXY')==='1') $tls=$tls || ($_SERVER['HTTP_X_FORWARDED_PROTO']??'')==='https';
  if(!$tls || strcasecmp((string)($_SERVER['HTTP_HOST']??''),$domain)!==0) {
   $path=(string)($_SERVER['REQUEST_URI']??'/');
   if(!str_starts_with($path,'/') || preg_match('/[\r\n]/',$path)) $path='/';
   header('Location: https://'.$domain.$path,true,308); die();
  }
  $_SERVER['HTTPS']='on';
 }
}
