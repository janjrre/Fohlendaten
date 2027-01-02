<?php
// Nur für die Testumgebung: deutsche Datumsnamen ohne Sprachpaket.
add_action('init',function(){global $wp_locale;
$m=array('01'=>'Januar','02'=>'Februar','03'=>'März','04'=>'April','05'=>'Mai','06'=>'Juni','07'=>'Juli','08'=>'August','09'=>'September','10'=>'Oktober','11'=>'November','12'=>'Dezember');
foreach($m as $k=>$v){$wp_locale->month[$k]=$v;$wp_locale->month_abbrev[$v]=mb_substr($v,0,3);}
$t=array('Sonntag','Montag','Dienstag','Mittwoch','Donnerstag','Freitag','Samstag');foreach($t as $i=>$v){$wp_locale->weekday[$i]=$v;$wp_locale->weekday_abbrev[$v]=substr($v,0,2).'.';}
},0);
add_filter('language_attributes',function($o){return 'lang="de-DE"';});
