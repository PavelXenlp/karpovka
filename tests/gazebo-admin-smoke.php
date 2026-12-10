<?php
define('ABSPATH', __DIR__);
$hooks = []; $meta = [];
function add_action($name,$fn,...$args){$GLOBALS['hooks'][$name][]=$fn;}
function get_page_template_slug($id){return 'gazebos.php';}
function get_post_meta($id,$key,$single=true){return $GLOBALS['meta'][$key]??[];}
function metadata_exists($type,$id,$key){return array_key_exists($key,$GLOBALS['meta']);}
function update_post_meta($id,$key,$value){$GLOBALS['meta'][$key]=$value;}
function wp_nonce_field(...$args){}
function wp_verify_nonce(...$args){return true;}
function current_user_can(...$args){return true;}
function wp_unslash($v){return $v;}
function esc_attr($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function esc_html($v){return esc_attr($v);}
function esc_textarea($v){return esc_attr($v);}
function esc_url_raw($v){return filter_var($v,FILTER_VALIDATE_URL)?$v:'';}
function sanitize_text_field($v){return strip_tags((string)$v);}
function sanitize_textarea_field($v){return strip_tags((string)$v);}
function selected(...$args){}
require __DIR__.'/../inc/bath_detail.php';
require __DIR__.'/../inc/gazebos_page.php';
$_POST=['bath_details_nonce'=>'valid','gazebo_details'=>['items'=>[
    0=>['title'=>'Лесная','gallery'=>[0=>['img'=>'https://example.test/forest.jpg']]],
    1=>['title'=>'Большая','gallery'=>[
        0=>['img'=>'https://example.test/large-1.jpg'],
        4=>['img'=>'https://example.test/large-2.jpg'],
        5=>['img'=>'https://example.test/large-3.jpg'],
    ],'features'=>[]],
]]];
foreach($hooks['save_post'] as $fn)$fn(1);
$saved=karpovka_get_gazebo_details(1);
if(count($saved['items'][1]['gallery'])!==3 || count($saved['items'][0]['gallery'])!==1)throw new Exception('Second gallery lost images or affected first');
if($saved['items'][1]['section_id']!=='large-gazebo')throw new Exception('Missing anchor');
ob_start();karpovka_gazebo_details_box((object)['ID'=>1]);$html=ob_get_clean();
if(str_contains($html,'name="bath_details['))throw new Exception('Wrong field namespace');
if(substr_count($html,'name="gazebo_details[items][1][gallery]')!==6)throw new Exception('Saved photos absent from editor');
if(in_array('--script',$argv,true)){
    preg_match('~<script>(.*?)</script>~s',$html,$match);echo $match[1];
}else echo "Gazebo admin: OK (second gallery save/reload, sparse indexes, separate namespace, anchor)\n";
