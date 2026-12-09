<?php
ob_start();
// Isolated local integration suite. SPX_TEST_ROOT must point to a temporary fixture.
$root=getenv('SPX_TEST_ROOT');
if(!$root || PHP_SAPI!=='cli') exit(1);
require $root.'/defines.php'; require $root.'/languages/languages.php'; require $root.'/models/Autoloader.php';
define('LANGUAGE','fr');
function check($test,$message){ if(!$test) throw new RuntimeException($message); echo "PASS $message\n"; }
$db=new PDO('mysql:host='.DB_HOST.';dbname='.DB_NAME,'root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
Schema::ensure();
check(count((new ProjectManager())->getOnline())>0,'Existing projects remain available');
Showcase::saveTeam(['name'=>'Fixture team','published'=>1,'featured'=>1,'projects'=>[1],'website'=>'https://example.org','description'=>'<script>alert(1)</script>'],null);
$teams=Showcase::teams(); check(count($teams)===1,'Publish a real collaboration'); $id=$teams[0]['id'];
Showcase::saveTeam(['id'=>$id,'name'=>'Fixture team','projects'=>[1]],null);
check(count(Showcase::teams())===0,'Draft teams are not public');
Showcase::saveTeam(['id'=>$id,'name'=>'Fixture team','published'=>1,'featured'=>1,'projects'=>[1]],null);
check(count(Showcase::projects(Showcase::teams()[0]))===1,'Team projects only include online projects');
try{Showcase::saveTeam(['name'=>'Unsafe','website'=>'javascript:alert(1)'],null);check(false,'Unsafe URL accepted');}catch(InvalidArgumentException $e){check(true,'Unsafe URL rejected');}
Showcase::saveStory(1,['need'=>'A consistent identity','work'=>'A logo and banners','reviews'=>[]]);
check(Showcase::story(1)['need']==='A consistent identity','Project stories saved');
check(!Publication::analyticsAllowed(),'Analytics disabled by default');
$_COOKIE['spx_privacy']='analytics'; check(Publication::analyticsAllowed(),'Explicit analytics opt-in');
$_SERVER['HTTP_DNT']='1'; check(!Publication::analyticsAllowed(),'DNT overrides opt-in');unset($_SERVER['HTTP_DNT']);
$_SERVER['HTTP_SEC_GPC']='1'; check(!Publication::analyticsAllowed(),'GPC overrides opt-in');unset($_SERVER['HTTP_SEC_GPC']);
$_SERVER['HTTP_USER_AGENT']='Mozilla/5.0 TestBrowser';$_SERVER['REMOTE_ADDR']='192.0.2.10';
$_COOKIE['spx_privacy']='essential';(new StatsManager())->recordView('/fr/test');
check((int)$db->query('SELECT COUNT(*) FROM stat_views')->fetchColumn()===0,'Refusal writes no audience records');
$_COOKIE['spx_privacy']='analytics';(new StatsManager())->recordView('/fr/test?private=secret');
check((int)$db->query('SELECT COUNT(*) FROM stat_views')->fetchColumn()===1,'Opt-in records a page');
check($db->query('SELECT path FROM stat_views LIMIT 1')->fetchColumn()==='/fr/test','Audience paths omit query strings');
unset($_COOKIE['spx_privacy']);
Session::start(); Session::set('guest_started',time()-5);
$data=['csrf'=>Session::csrf(),'name'=>'Fixture client','email'=>'fixture@example.org','message'=>'I need a new logo for my team.','privacy'=>1];
$_POST=$data;
$result=GuestLead::submit($data);check($result===[],'Guest request saved despite SMTP failure: '.json_encode($result));
$leads=GuestLead::all();check(count($leads)===1 && !$leads[0]['notified'],'Guest request visible in admin without email notification');
GuestLead::manage($leads[0]['id'],'handled');check(GuestLead::all()[0]['status']==='handled','Guest request can be marked handled');
$bad=$data;$bad['csrf']='invalid';check(count(GuestLead::submit($bad))>0,'Guest CSRF required');
$bad=$data;$bad['website']='spam';check(count(GuestLead::submit($bad))>0,'Honeypot blocks spam');
$bad=$data;unset($bad['privacy']);check(count(GuestLead::submit($bad))>0,'Privacy acknowledgement required');
for($i=0;$i<2;$i++){Session::set('guest_started',time()-5);check(GuestLead::submit($data)===[],'Guest request within hourly quota');}
Session::set('guest_started',time()-5);check(count(GuestLead::submit($data))>0,'Fourth guest request is rate limited');
(new PrivateStore('leads'))->change(function($all){$all['expired']=['created'=>time()-91*86400];return $all;});
check(count(GuestLead::all())===3,'Expired guest data removed');
foreach(GuestLead::all() as $lead) GuestLead::manage($lead['id'],'delete');check(GuestLead::all()===[],'Guest requests can be deleted');
try{Publication::save(['ready'=>1]);check(false,'Incomplete documents published');}catch(InvalidArgumentException $e){check(true,'Incomplete legal details cannot be validated');}
check(!Session::checkCsrf(['invalid']),'Malformed CSRF rejected without a fatal error');
$db->exec("INSERT INTO reviews(name,stars,body,status) VALUES('Visible fixture',5,'A real review for the fixture.','visible'),('Hidden fixture',4,'Hidden review.','hidden')");
$ids=$db->query("SELECT id FROM reviews WHERE name LIKE '%fixture'")->fetchAll(PDO::FETCH_COLUMN);
check(count(Showcase::reviews($ids))===1,'Associated reviews respect visibility');
$img=imagecreatetruecolor(1200,800);$file=$root.'/uploads/projects/fixture-image.png';imagepng($img,$file);imagedestroy($img);
ResponsiveImage::generate($file);
$dim=getimagesize(dirname($file).'/responsive/'.basename($file).'.480.webp');
check($dim[0]===480 && $dim[1]===320,'Future uploads produce responsive WebP variants');
check(str_contains(ResponsiveImage::attrs(SITE_URL.'/uploads/projects/fixture-image.png'),'srcset='),'Responsive image variants are advertised to browsers');
// Prepare private fixture auth sessions for browser tests (not shipped as real accounts).
$db->exec("INSERT INTO admins(username,password_hash) VALUES('fixture-admin','unused')");
Session::set('admin',['id'=>(int)$db->lastInsertId(),'username'=>'fixture-admin']);
file_put_contents(getenv('SPX_TEST_SESSION_FILE'),session_id());
session_write_close();
echo "Integration suite complete\n";
