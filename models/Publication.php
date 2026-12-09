<?php
class Publication {
 public const DOCUMENTS=['Confidentialite'=>['Confidentialité','Privacy'],'Conditions'=>['Conditions de service','Terms of service'],'Mentions'=>['Mentions légales','Legal notice'],'Cookies'=>['Cookies et préférences','Cookies and preferences']];
 public static function config() : array { return array_merge(['owner'=>'','email'=>'','hosting'=>'','linktree'=>'https://linktr.ee/Spxrx.Design','profile'=>'https://guns.lol/m8.spxrx.7','ready'=>false],(new PrivateStore('publication'))->read()); }
 public static function save(array $data) : void {
  $row=[];
  foreach(['owner','email','hosting'] as $key) $row[$key]=Showcase::text($data,$key,1000);
  foreach(['linktree','profile'] as $key) $row[$key]=Showcase::link(Showcase::text($data,$key,1000));
  if($row['email']!=='' && !filter_var($row['email'],FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('Courriel de contact invalide.');
  foreach(self::DOCUMENTS as $key=>$labels) foreach(['','_en'] as $suffix) $row[$key.$suffix]=Showcase::text($data,$key.$suffix,20000);
  $row['ready']=!empty($data['ready']);
  if($row['ready']) {
   foreach(['owner','email','hosting','Confidentialite','Conditions','Mentions'] as $key) if($row[$key]==='') throw new InvalidArgumentException('Complète les coordonnées et les trois documents avant de les déclarer validés.');
  }
  (new PrivateStore('publication'))->change(fn($old)=>$row);
 }
 public static function analyticsAllowed() : bool {
  return ($_COOKIE['spx_privacy']??'')==='analytics' && ($_SERVER['HTTP_DNT']??'')!=='1' && ($_SERVER['HTTP_SEC_GPC']??'')!=='1';
 }
}
