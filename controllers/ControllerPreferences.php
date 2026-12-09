<?php
class ControllerPreferences extends Controller {
 public function __construct(array $url) {
  header('Cache-Control: no-store'); header('X-Robots-Tag: noindex');
  if(count($url)!==1) return $this->notFound();
  if(!$this->isPost()) { http_response_code(405); header('Allow: POST'); die(); }
  if(!Session::checkCsrf(is_string($_POST['csrf']??null)?$_POST['csrf']:null)) { http_response_code(403); die('La page a expiré.'); }
  $choice=$_POST['choice']??'';
  if(!in_array($choice,['essential','analytics'],true)) { http_response_code(422); die(); }
  setcookie('spx_privacy',$choice,['expires'=>time()+180*86400,'path'=>'/','secure'=>parse_url(SITE_URL,PHP_URL_SCHEME)==='https','httponly'=>false,'samesite'=>'Lax']);
  $path=is_string($_POST['return']??null)?$_POST['return']:'';
  if(!preg_match('#^/(fr|en)/[A-Za-z0-9/_-]*$#D',$path)) $path='/'.functions::lang().'/';
  header('Location: '.SITE_URL.$path,true,303); die();
 }
}
