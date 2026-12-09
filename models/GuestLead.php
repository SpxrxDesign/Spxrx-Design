<?php
/** Initial requests stay private, independently of notification delivery. */
class GuestLead {
    public static function all() : array {
        $all=(new PrivateStore('leads'))->change(function($rows) {
            return array_filter($rows,fn($r)=>($r['created']??0)>time()-90*86400);
        });
        return array_reverse(array_values($all));
    }
    public static function manage(string $id,string $action) : void {
        if(!in_array($action,['handled','new','delete'],true)) throw new InvalidArgumentException('Action invalide.');
        (new PrivateStore('leads'))->change(function($all) use($id,$action) {
            if(!isset($all[$id])) throw new InvalidArgumentException('Demande introuvable.');
            if($action==='delete') unset($all[$id]); else $all[$id]['status']=$action;
            return $all;
        });
    }
    public static function submit(array $data) : array {
        $name=Showcase::text($data,'name',81); $email=Showcase::text($data,'email',255);
        $message=Showcase::text($data,'message',5001); $deadline=Showcase::text($data,'deadline',121);
        $errors=[];
        if(!Session::checkCsrf(is_string($data['csrf']??null)?$data['csrf']:null)) $errors[]='La page a expiré, réessaie.';
        if(Showcase::text($data,'website')!=='') $errors[]='La demande ne peut pas être envoyée.';
        if(!Turnstile::check()) $errors[]=Turnstile::ERROR;
        if($name==='' || mb_strlen($name)>80) $errors[]='Indique ton nom (80 caractères maximum).';
        if(!filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>254 || preg_match('/[\r\n]/',$email)) $errors[]='Indique un courriel valide.';
        if(mb_strlen($message)<10 || mb_strlen($message)>5000) $errors[]='Décris ton projet en 10 à 5000 caractères.';
        if(mb_strlen($deadline)>120) $errors[]='Échéance trop longue.';
        if(empty($data['privacy'])) $errors[]='Confirme avoir lu les informations sur les données personnelles.';
        $started=(int)Session::get('guest_started');
        if(!$started || time()-$started<3) $errors[]='Prends quelques secondes pour compléter la demande.';
        if($errors) return $errors;
        $id=bin2hex(random_bytes(16));
        $row=['id'=>$id,'created'=>time(),'name'=>$name,'email'=>$email,'message'=>$message,'deadline'=>$deadline,'status'=>'new','notified'=>false,'selection'=>Session::get('brief_prefill')];
        // A server-side bucket shared by sessions, based on a secret daily keyed hash of the IP.
        $secretFile=new PrivateStore('rate-secret');
        $secret=$secretFile->change(fn($a)=>$a ?: ['key'=>bin2hex(random_bytes(32))]);
        $bucket=hash_hmac('sha256',date('Y-m-d').'|'.functions::ip(),$secret['key']);
        try {
            (new PrivateStore('lead-rate'))->change(function($rows) use($bucket) {
                $rows=array_filter($rows,fn($r)=>$r['start']>time()-3600);
                $r=$rows[$bucket]??['start'=>time(),'count'=>0];
                if($r['count']>=3) throw new InvalidArgumentException('Tu as déjà envoyé plusieurs demandes. Réessaie dans une heure.');
                $r['count']++; $rows[$bucket]=$r; return $rows;
            });
            (new PrivateStore('leads'))->change(function($all) use($row,$id) {
                $all=array_filter($all,fn($r)=>$r['created']>time()-90*86400);
                $all[$id]=$row; return $all;
            });
        } catch(InvalidArgumentException $e) { return [$e->getMessage()]; }
        $s=(new SettingManager())->getAllSafe();
        $to=$s['notify_email']??'';
        $text="Première demande — ".$name."\nCourriel : ".$email."\nÉchéance : ".$deadline."\n\n".$message."\n\n".functions::url('Admin/PremieresDemandes');
        try { $sent=Mailer::send($to,'Nouvelle demande — SpxrxDesign','<p>'.nl2br(functions::e($text)).'</p>',$text,$email); } catch(Throwable $e) { $sent=false; error_log('Guest notification unavailable'); }
        if($sent) { try { (new PrivateStore('leads'))->change(function($all) use($id) { if(isset($all[$id])) $all[$id]['notified']=true; return $all; }); } catch(Throwable $e) { error_log('Guest notification status unavailable'); } }
        Session::remove('guest_started');
        return [];
    }
}
