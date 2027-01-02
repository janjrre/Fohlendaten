<?php
/** Löschfristen des Newsletters mit einem nachgebauten Brevo. Alle Adressen sind erfunden. Aufruf: php newsletter.php <ordner> */
require __DIR__ . '/laden.php';
global $wpdb;
$T = $wpdb->prefix . 'dcw_nl_nachweis';
dcw_nl_tabelle_pruefen();
$GLOBALS['B']=[]; $GLOBALS['del']=[]; $GLOBALS['listok']=true;$GLOBALS['mail']=0;
add_filter('pre_wp_mail',function(){$GLOBALS['mail']++;return true;});
add_filter('pre_http_request',function($r,$a,$u){ if(!str_contains($u,'api.brevo.com'))return $r; $mk=fn($c,$b)=>['response'=>['code'=>$c],'body'=>is_string($b)?$b:json_encode($b),'headers'=>[],'cookies'=>[]];
 if(preg_match('#/lists/(\d+)$#',$u,$m))return $GLOBALS['listok']?$mk(200,['id'=>(int)$m[1]]):$mk(404,['message'=>'x']);
 $e=rawurldecode(basename(parse_url($u,PHP_URL_PATH))); if($a['method']==='DELETE'){$GLOBALS['del'][]=$e;return $mk(204,'');}
 [$c,$b]=$GLOBALS['B'][$e]??[404,['message'=>'Contact not found']]; return $mk($c,$b);},10,3);
update_option('dcw_newsletter',['weg'=>'brevo','an'=>'1','api_key'=>'k','liste'=>'7','vorlage'=>'1','pixel'=>'1']);
$run=function($name,$rows,$brevo,$pruef,$listok=true)use($wpdb,$T){ $wpdb->query("DELETE FROM $T"); delete_transient('dcw_af_warnung'); $GLOBALS['B']=$brevo;$GLOBALS['del']=[];$GLOBALS['listok']=$listok;$GLOBALS['mail']=0;
 foreach($rows as $r){$d=fn($t)=>$t===null?null:date('Y-m-d H:i:s',current_time('timestamp')-$t*86400); $wpdb->insert($T,['email'=>$r[0],'zeit'=>$d($r[1]),'bestaetigt'=>$d($r[2]),'abgemeldet'=>$d($r[3]),'antwort'=>$r[4]??201,'text'=>'t']);}
 dcw_af_newsletter(); $o=$wpdb->get_results("SELECT email,bestaetigt,abgemeldet,brevo_weg w FROM $T ORDER BY id"); $s=implode(' ; ',array_map(fn($x)=>$x->email.':'.($x->bestaetigt?'B':'-').($x->abgemeldet?'A':'-').$x->w,$o)).' | DEL '.implode(',',$GLOBALS['del']).' | MAIL '.$GLOBALS['mail'];
 gleich($name,$s,$pruef);};
$L=fn($l,$b=false,$u=[])=>[200,['listIds'=>$l,'emailBlacklisted'=>$b,'listUnsubscribed'=>$u]];
$run('Aktiv bestätigt',[['a',40,null,null]],['a'=>$L([7])],'a:B-0 | DEL  | MAIL 0');
$run('Nie bestätigt, 40 Tage',[['a',40,null,null]],[],' | DEL  | MAIL 0');
$run('Nie bestätigt, 5 Tage',[['a',5,null,null]],[],'a:--0 | DEL  | MAIL 0');
$run('Offen, Kontakt ohne Liste, 40 Tage',[['a',40,null,null]],['a'=>$L([])],' | DEL a | MAIL 0');
$run('Offen, Kontakt ohne Liste, 5 Tage',[['a',5,null,null]],['a'=>$L([])],'a:--0 | DEL  | MAIL 0');
$run('Gerade abgemeldet',[['a',90,80,null]],['a'=>$L([7],true)],'a:BA0 | DEL  | MAIL 0');
$run('Abgemeldet 31 Tage',[['a',90,80,31]],['a'=>$L([],true)],'a:BA1 | DEL a | MAIL 0');
$run('Von Hand von Liste genommen, 31 Tage',[['a',90,80,31]],['a'=>$L([])],'a:BA1 | DEL a | MAIL 0');
$run('Bei Brevo schon weg, 31 Tage',[['a',90,80,31]],[],'a:BA1 | DEL  | MAIL 0');
$run('Abgemeldet, aber aktiv auf anderer Liste',[['a',90,80,31]],['a'=>$L([8],false,[7])],'a:BA0 | DEL  | MAIL 0');
$run('Wieder aktiv trotz altem Abmeldeeintrag',[['a',90,80,31]],['a'=>$L([7],false,[7])],'a:B-0 | DEL  | MAIL 0');
$run('Neue offene Anmeldung nach Abmeldung',[['a',200,190,60],['a',2,null,null]],['a'=>$L([],true)],'a:BA0 ; a:--0 | DEL  | MAIL 0');
$run('Falsche Liste oder anderes Konto',[['a',90,80,null],['b',40,null,null]],[],'a:B-0 ; b:--0 | DEL  | MAIL 1',false);
$run('Falsche, aber vorhandene Liste',[['a',90,80,null]],['a'=>$L([8])],'a:B-0 | DEL  | MAIL 0');
$run('404 als HTML',[['a',90,80,null]],['a'=>[404,'<html>']],'a:B-0 | DEL  | MAIL 0');
$run('Störung 500 mal 3',[['a',40,null,null],['b',40,null,null],['c',40,null,null],['d',40,null,null]],['a'=>[500,''],'b'=>[500,''],'c'=>[500,''],'d'=>[500,'']],'a:--0 ; b:--0 ; c:--0 ; d:--0 | DEL  | MAIL 1');
$run('400er blockieren nicht',[['a',5,null,null],['b',5,null,null],['c',5,null,null],['d',90,80,31]],['a'=>[400,''],'b'=>[400,''],'c'=>[400,''],'d'=>$L([],true)],'a:--0 ; b:--0 ; c:--0 ; d:BA1 | DEL d | MAIL 0');
$run('Von Brevo abgelehnt, 40 Tage',[['a',40,null,null,400]],[],' | DEL  | MAIL 0');
$run('Nachweis abgelaufen',[['a',2000,1990,1800]],[],' | DEL  | MAIL 0');
$run('Zeitüberschreitung beim Anmelden, Brevo gestört',[['a',40,null,null,0]],['a'=>[500,'']],'a:--0 | DEL  | MAIL 0');
$run('Zeitüberschreitung, aber bestätigt',[['a',40,null,null,0]],['a'=>$L([7])],'a:B-0 | DEL  | MAIL 0');
$run('Gesperrt, nie bestätigt',[['a',40,null,null]],['a'=>$L([],true)],' | DEL a | MAIL 0');
update_option('dcw_af_konto','anderes');$run('Kontowechsel holt Adresse zurück',[['a',90,80,31]],['a'=>$L([7])],'a:B-0 | DEL  | MAIL 0');
foreach(['the_content_feed'=>'wp_staticize_emoji','wp_mail'=>'wp_staticize_emoji_for_email','embed_head'=>'print_emoji_detection_script'] as $h=>$f) gleich("Emoji $h",has_filter($h,$f),false);
ende();
