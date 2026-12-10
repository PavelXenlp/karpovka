<?php
define('ABSPATH',__DIR__);$hooks=[];$meta=[];
function add_action($name,$fn,...$args){$GLOBALS['hooks'][$name][]=$fn;}
function get_post_meta($id,$key,$single=true){return $GLOBALS['meta'][$id][$key]??'';}
function update_post_meta($id,$key,$value){$GLOBALS['meta'][$id][$key]=$value;}
function esc_html($value){return htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8');}
function esc_attr($value){return esc_html($value);}
function esc_url($value){return esc_html($value);}
function esc_url_raw($value,...$args){return preg_match('~^https?://~',$value)?$value:'';}
function get_template_directory_uri(){return 'https://example.test/theme';}
function wp_unslash($value){return $value;}
function sanitize_text_field($value){return trim(strip_tags($value));}
function wp_verify_nonce($value,$action){return $value==='valid';}
function current_user_can(...$args){return $GLOBALS['allowed']??true;}
function check($condition,$message){if(!$condition)throw new RuntimeException($message);}
require __DIR__.'/../inc/social_links.php';
function anchors($html){$doc=new DOMDocument();@$doc->loadHTML('<?xml encoding="UTF-8">'.$html);return (new DOMXPath($doc))->query('//a');}
$default=karpovka_social_defaults();$html=karpovka_social_links_html(karpovka_hero_social_links(1));
check(anchors($html)->length===5&&str_contains($html,$default['max']),'Existing/empty hero did not receive five links and MAX');
check(!str_contains($html,'<image')&&!str_contains($html,'max-mark.svg')&&str_contains($html,'translate(22 22) scale(.56)'),'MAX must use embedded vector, without external image requests');
$legacy=[['href'=>'tel:+79991234567'],['href'=>'https://t.me/custom'],['href'=>$default['max']],['href'=>$default['max']],['href'=>'https://example.test/unrelated','svg'=>'<script>unsafe</script>']];
$links=karpovka_hero_social_links(1,$legacy);$html=karpovka_social_links_html($links,'hero__socials');
check(anchors($html)->length===5&&str_contains($html,'tel:+79991234567')&&str_contains($html,'https://t.me/custom')&&!str_contains($html,'unsafe'),'Legacy links lost, custom SVG used or duplicates rendered');
$meta[1]=['hero_max'=>'https://max.ru/u/custom-profile','hero_vk'=>'javascript:alert(1)'];
$html=karpovka_social_links_html(karpovka_hero_social_links(1,$legacy));
check(str_contains($html,'https://max.ru/u/custom-profile')&&!str_contains($html,'javascript:')&&str_contains($html,$default['vk']),'Per-page edit ignored or invalid link rendered');
$save=$hooks['save_post_karpovka_house'][0];$_POST=['hero_max'=>'https://max.ru/u/forged'];$save(2);check(empty($meta[2]),'Missing nonce saved house links');
$_POST['karpovka_house_socials_nonce']='valid';$allowed=false;$save(2);check(empty($meta[2]),'Unauthorized save accepted');
$allowed=true;$save(2);check($meta[2]['hero_max']==='https://max.ru/u/forged','House MAX setting not saved');
check(str_contains(file_get_contents(__DIR__.'/../header.php'),'id="icon-tg" viewBox="2 2 20 20"'),'Telegram circle remains inset');
check(is_file(__DIR__.'/../assets/img/max-mark.svg'),'Official MAX asset absent');
echo "Social links: OK (five links, existing data preserved, defaults, deduplication, safe links, per-page MAX, house editor permissions, icon normalization)\n";
