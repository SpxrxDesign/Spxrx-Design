<?php
class ResponsiveImage {
 public static function generate(string $file) : void {
  if(!function_exists('imagewebp') || !function_exists('imagecreatetruecolor')) return;
  $info=@getimagesize($file);
  if(!$info || $info[0]*$info[1]>8000000 || !in_array($info['mime'],['image/jpeg','image/png','image/webp'],true)) return;
  $src=null;
  try {
   $src=match($info['mime']) {'image/jpeg'=>@imagecreatefromjpeg($file),'image/png'=>@imagecreatefrompng($file),'image/webp'=>@imagecreatefromwebp($file)};
   if(!$src) return;
   $dir=dirname($file).'/responsive'; if(!is_dir($dir) && !@mkdir($dir,0755,true)) return;
   foreach([480,960] as $max) {
    $scale=min(1,$max/imagesx($src),2000/imagesy($src));$w=max(1,(int)round(imagesx($src)*$scale));$h=max(1,(int)round(imagesy($src)*$scale));
    $out=imagecreatetruecolor($w,$h);imagealphablending($out,false);imagesavealpha($out,true);
    imagecopyresampled($out,$src,0,0,0,0,$w,$h,imagesx($src),imagesy($src));
    imagewebp($out,$dir.'/'.basename($file).'.'.$max.'.webp',86);imagedestroy($out);
   }
  } catch(Throwable $e) { error_log('Responsive variants unavailable'); }
  finally { if($src) imagedestroy($src); }
 }
 public static function attrs(?string $url,string $sizes='(max-width: 600px) 100vw, (max-width: 1000px) 50vw, 33vw') : string {
  if(!$url || parse_url($url,PHP_URL_HOST)!==parse_url(SITE_URL,PHP_URL_HOST)) return '';
  $rel=ltrim(rawurldecode((string)parse_url($url,PHP_URL_PATH)),'/');
  if(str_contains($rel,'..') || !str_starts_with($rel,'uploads/projects/')) return '';
  $sets=[];
  foreach([480,960] as $w) {
   $variant=dirname($rel).'/responsive/'.basename($rel).'.'.$w.'.webp';
   $path=dirname(__DIR__).'/'.$variant;
   if(is_file($path)) { $dim=@getimagesize($path); if($dim) $sets[]=functions::asset($variant).' '.$dim[0].'w'; }
  }
  if(!$sets) return '';
  return ' srcset="'.functions::e(implode(', ',array_unique($sets))).'" sizes="'.functions::e($sizes).'"';
 }
}
