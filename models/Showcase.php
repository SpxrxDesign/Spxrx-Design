<?php
class Showcase {
    public const VERSION = 'v1';
    public static function text(array $data, string $key, int $max = 2000) : string {
        if(!is_scalar($data[$key] ?? '')) throw new InvalidArgumentException('Champ invalide : '.$key);
        return mb_substr(trim((string)($data[$key] ?? '')), 0, $max);
    }
    public static function link(string $url) : string {
        if($url === '') return '';
        if(!filter_var($url, FILTER_VALIDATE_URL) || parse_url($url, PHP_URL_SCHEME) !== 'https' || parse_url($url, PHP_URL_USER) || parse_url($url, PHP_URL_PASS)) throw new InvalidArgumentException('Utilise un lien HTTPS valide.');
        return $url;
    }
    public static function teams(bool $public = true) : array {
        $all = (new PrivateStore('teams'))->read();
        $all = array_values(array_filter($all, fn($t) => !$public || !empty($t['published'])));
        usort($all, fn($a,$b) => ($a['position'] <=> $b['position']) ?: strcasecmp($a['name'],$b['name']));
        return $all;
    }
    public static function projects(array $team) : array {
        $ids = $team['projects'] ?? [];
        return array_values(array_filter((new ProjectManager())->getOnline(), fn($p) => in_array((int)$p->get_id(), $ids, true)));
    }
    public static function story(int $id) : array { return (new PrivateStore('stories'))->read()[(string)$id] ?? []; }
    public static function saveStory(int $id, array $data) : void {
        $row = [];
        foreach(['need','work','deliverables','need_en','work_en','deliverables_en'] as $key) $row[$key] = self::text($data,$key);
        $row['reviews'] = array_slice(array_values(array_unique(array_filter(array_map('intval', (array)($data['reviews'] ?? [])), fn($id) => $id > 0))),0,30);
        (new PrivateStore('stories'))->change(function($all) use($id,$row) { $all[(string)$id] = $row; return $all; });
    }
    public static function saveTeam(array $data, ?array $file) : void {
        $name = self::text($data,'name',100);
        if($name === '') throw new InvalidArgumentException('Le nom est obligatoire.');
        $id = self::text($data,'id',40) ?: bin2hex(random_bytes(10));
        if(!preg_match('/^[a-f0-9]{20}$/D',$id)) throw new InvalidArgumentException('Équipe invalide.');
        $row = ['id'=>$id,'name'=>$name,'description'=>self::text($data,'description'), 'description_en'=>self::text($data,'description_en'),
            'services'=>self::text($data,'services',500),'services_en'=>self::text($data,'services_en',500),
            'website'=>self::link(self::text($data,'website',1000)), 'social'=>self::link(self::text($data,'social',1000)),
            'position'=>max(0,min(999,(int)($data['position']??0))), 'published'=>!empty($data['published']), 'featured'=>!empty($data['featured']),
            'projects'=>array_slice(array_values(array_unique(array_filter(array_map('intval',(array)($data['projects']??[])),fn($n)=>$n>0))),0,100)];
        $logo = null;
        if($file && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            if(($file['error'] ?? -1) !== UPLOAD_ERR_OK || ($file['size'] ?? 0) > 2*1024*1024) throw new InvalidArgumentException('Logo : PNG, JPEG ou WebP, 2 Mo maximum.');
            $info = @getimagesize($file['tmp_name']);
            $types = ['image/png'=>'png','image/jpeg'=>'jpg','image/webp'=>'webp'];
            if(!$info || !isset($types[$info['mime']]) || $info[0]>4000 || $info[1]>4000) throw new InvalidArgumentException('Image invalide ou dimensions supérieures à 4000 pixels.');
            $dir=dirname(__DIR__).'/uploads/teams'; if(!is_dir($dir)) mkdir($dir,0755,true);
            $logo='uploads/teams/'.bin2hex(random_bytes(16)).'.'.$types[$info['mime']];
            if(!move_uploaded_file($file['tmp_name'], dirname(__DIR__).'/'.$logo)) throw new RuntimeException('Téléversement impossible.');
        }
        (new PrivateStore('teams'))->change(function($all) use($id,$row,$logo) {
            $old=$all[$id]??[];
            $row['logo']=$logo ?? ($old['logo']??'');
            $all[$id]=$row; return $all;
        });
    }
    public static function deleteTeam(string $id) : void {
        (new PrivateStore('teams'))->change(function($all) use($id) { unset($all[$id]); return $all; });
    }
    public static function localized(array $row,string $key) : string {
        return functions::lang()==='en' && !empty($row[$key.'_en']) ? $row[$key.'_en'] : ($row[$key]??'');
    }
    public static function reviews(array $ids) : array {
        $out=[]; $rm=new ReviewManager();
        foreach($ids as $id) { $r=$rm->find((int)$id); if($r && $r['status']==='visible') $out[]=$r; }
        return $out;
    }
}
