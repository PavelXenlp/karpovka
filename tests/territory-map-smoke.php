<?php
define('ABSPATH', __DIR__);
$meta = []; $hooks = []; $allowed = true;
function add_action($hook,$fn,...$args){$GLOBALS['hooks'][$hook][]=$fn;}
function get_template_directory_uri(){return 'file:///'.str_replace('\\','/',realpath(__DIR__.'/..'));}
function trailingslashit($v){return rtrim($v,'/').'/';}
function home_url($v){return 'https://example.test/karpovka'.$v;}
function get_post_meta($id,$key,$single=true){return $GLOBALS['meta'][$key]??'';}
function update_post_meta($id,$key,$value){$GLOBALS['meta'][$key]=$value;}
function wp_parse_args($a,$b){return array_merge($b,$a);}
function current_user_can(...$args){return $GLOBALS['allowed'];}
function wp_unslash($v){return $v;}
function wp_verify_nonce($v,...$args){return $v==='valid';}
function sanitize_text_field($v){return strip_tags((string)$v);}
function sanitize_textarea_field($v){return strip_tags((string)$v);}
function sanitize_key($v){return preg_replace('/[^a-z0-9_-]/','',strtolower($v));}
function esc_url_raw($v){return preg_match('~^(https?://|/|file:///)~',$v)?$v:'';}
function esc_attr($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function esc_html($v){return esc_attr($v);}
function esc_url($v){return esc_attr(esc_url_raw($v));}
function esc_textarea($v){return esc_attr($v);}
function wp_nonce_field(...$args){}
function get_the_ID(){return 1;}
function check($ok,$message){if(!$ok)throw new RuntimeException($message);}
require __DIR__.'/../inc/home_static_sections.php';
set_error_handler(static function($severity,$message,$file,$line){throw new ErrorException($message,0,$severity,$file,$line);});
$defaults=karpovka_home_map_defaults();
check(count($defaults['markers'])===25,'Expected all 25 uncrossed objects');
check(count(array_unique(array_column($defaults['markers'],'id')))===25,'Duplicate object IDs');
foreach($defaults['markers'] as $marker){
    check($marker['x']>=0 && $marker['x']<=1 && $marker['y']>=0 && $marker['y']<=1,'Coordinates outside image');
    if($marker['image'])check(is_file(str_replace(get_template_directory_uri(),realpath(__DIR__.'/..'),$marker['image'])),'Missing image: '.$marker['image']);
}
$meta['karpovka_home_map']=['title'=>'Моя карта','image'=>'https://example.test/new-map.jpg','markers'=>[
    ['title'=>'Эко-дома'],['title'=>'Гостевые дома'],['title'=>'Гостиничный комплекс','image'=>'https://example.test/my-hotel.jpg','description'=>'Мой текст','price'=>'от 9 000 ₽','url'=>'/my-hotel/'],
]];
$data=karpovka_home_map_data(1);
check(count($data['markers'])===25 && $data['image']==='https://example.test/new-map.jpg','Upgrade lost background or added duplicate groups');
$hotel=array_values(array_filter($data['markers'],fn($m)=>$m['id']==='hotel'))[0];
check($hotel['price']==='от 9 000 ₽'&&$hotel['description']==='Мой текст'&&$hotel['url']==='/my-hotel/','Upgrade overwrote edited content');
$_POST=['karpovka_home_map_nonce'=>'valid','karpovka_home_map'=>$data];
foreach($hooks['save_post_page'] as $save)$save(1);
check($meta['karpovka_home_map']['layout_version']===2,'Version not saved');
$meta['karpovka_home_map']['markers']=[$hotel];
$meta['karpovka_home_map']['markers'][0]['x']='0';
$meta['karpovka_home_map']['markers'][0]['price']='';
check(count(karpovka_home_map_data(1)['markers'])===1,'Deleted objects reappeared');
$_POST['karpovka_home_map']=$meta['karpovka_home_map'];
foreach($hooks['save_post_page'] as $save)$save(1);
check($meta['karpovka_home_map']['markers'][0]['x']==='0' && $meta['karpovka_home_map']['markers'][0]['price']==='','Cleared price/zero coordinate lost');
ob_start();karpovka_home_map_box((object)['ID'=>1]);$editor=ob_get_clean();
check(str_contains($editor,'[url]')&&str_contains($editor,'Цена (необязательно)')&&str_contains($editor,'data-kp-media'),'Missing editable fields');
$_POST['karpovka_home_map']['markers']=[];
foreach($hooks['save_post_page'] as $save)$save(1);
check(karpovka_home_map_data(1)['markers']===[],'Explicitly empty list reverted to defaults');
$meta['karpovka_home_map']=$defaults;
ob_start();include __DIR__.'/../includes/map.php';$public_html=ob_get_clean();
check(substr_count($public_html,'type="button" data-map-marker')===25,'Public map missing markers');
check(str_contains($public_html,'data-url=')&&str_contains($public_html,'data-map-modal-link hidden'),'Missing details link');
if(in_array('--preview',$argv,true)){
    ob_start();include __DIR__.'/../includes/map.php';$html=ob_get_clean();
    $script=str_replace("\r\n","\n",file_get_contents(__DIR__.'/../assets/js/script.js'));
    $begin=strpos($script,"(() => {\n  const view = document.querySelector('[data-map]');");
    $end=strpos($script,'})();',$begin)+5;
    $locks=substr($script,0,strpos($script,'})();')+5);
    echo '<!doctype html><html lang="ru"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Карта Карповки — проверка</title>';
    echo '<link rel="stylesheet" href="'.get_template_directory_uri().'/assets/css/style.css"><link rel="stylesheet" href="'.get_template_directory_uri().'/assets/css/amedia.css">';
    echo '<body>'.$html.'<script>'.$locks.substr($script,$begin,$end-$begin).'</script></body></html>';
}else echo "Territory map PHP: OK (25 objects, real assets, legacy upgrade, editable fields, save/reload, optional price, deletions)\n";
restore_error_handler();
