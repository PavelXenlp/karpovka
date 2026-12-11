<?php
define('ABSPATH',__DIR__);$filters=[];$front=false;$options=[];
function add_action(...$a){}function add_filter($key,$fn,...$args){$GLOBALS['filters'][$key][]=$fn;}
function is_front_page(){return $GLOBALS['front'];}function get_option($key,$default=[]){return $GLOBALS['options'][$key]??$default;}
function esc_html($s){return htmlspecialchars($s,ENT_QUOTES);}
require __DIR__.'/../inc/client_updates.php';
$fn=$filters['document_title_parts'][0];$front=true;if($fn(['title'=>'karpovka','tagline'=>'test'])!==['title'=>'Парк-отель «Карповка»'])throw new Exception('Homepage title wrong');
$front=false;$v=$fn(['title'=>'Мероприятия','site'=>'karpovka']);if($v['site']!=='Карповка'||$v['title']!=='Мероприятия')throw new Exception('Inner title wrong');
ob_start();karpovka_footer_legal_html();$html=ob_get_clean();foreach(['Пермское гостеприимство','5981013014','1245900016702'] as $part)if(!str_contains($html,$part))throw new Exception('Missing legal detail');
if(str_contains($html,' · ')||str_contains($html,'border-top')||!str_contains($html,'flex-direction:column')||!str_contains($html,'text-align:left'))throw new Exception('Footer legal layout incorrect');
$options['karpovka_footer_legal']=['name'=>'Новая редакция','inn'=>'123','ogrn'=>'456'];if(karpovka_footer_legal_settings()['name']!=='Новая редакция')throw new Exception('Settings ignored');
if(!str_contains(karpovka_route_url(),'mode=routes')||!str_contains(karpovka_route_url(),'1716447826'))throw new Exception('Route wrong');
echo "Client updates: OK (home/inner titles, real editable LLC details, route URL)\n";
