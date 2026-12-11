<?php
if (!defined('ABSPATH')) exit;
add_filter('document_title_parts',function($parts){
    if(is_front_page()) return ['title'=>'Парк-отель «Карповка»'];
    $parts['site']='Карповка';
    foreach(['title','tagline'] as $key) if(isset($parts[$key])) $parts[$key]=preg_replace('/\bkarpovka\b/iu','Карповка',$parts[$key]);
    return $parts;
},100);
function karpovka_route_url(){return 'https://yandex.ru/maps/11109/krasnokamsk/?ll=55.689999%2C58.083456&mode=routes&rtext=~58.237234%2C54.873711&rtt=auto&ruri=~ymapsbm1%3A%2F%2Forg%3Foid%3D1716447826&utm_source=main_stripe_big&z=10.44';}
function karpovka_footer_legal_settings(){
    $v=get_option('karpovka_footer_legal',[]);
    return array_merge(['name'=>'ООО «Пермское гостеприимство»','inn'=>'5981013014','ogrn'=>'1245900016702'],is_array($v)?$v:[]);
}
add_action('admin_init',function(){register_setting('karpovka_footer_legal','karpovka_footer_legal',['type'=>'array','show_in_rest'=>false,'sanitize_callback'=>function($raw){$v=[];foreach(['name','inn','ogrn'] as $key)$v[$key]=is_array($raw)&&is_scalar($raw[$key]??'')?sanitize_text_field($raw[$key]??''):'';return $v;}]);});
add_action('admin_menu',function(){add_options_page('Реквизиты футера','Реквизиты футера','manage_options','karpovka-footer-legal',function(){
    if(!current_user_can('manage_options'))return;
    $v=karpovka_footer_legal_settings();echo '<div class="wrap"><h1>Реквизиты футера</h1><form action="options.php" method="post">';settings_fields('karpovka_footer_legal');
    echo '<table class="form-table">';foreach(['name'=>'Юридическое наименование','inn'=>'ИНН','ogrn'=>'ОГРН'] as $key=>$label)echo '<tr><th><label for="footer-legal-'.$key.'">'.$label.'</label></th><td><input class="regular-text" id="footer-legal-'.$key.'" name="karpovka_footer_legal['.$key.']" value="'.esc_attr($v[$key]).'"></td></tr>';
    echo '</table>';submit_button();echo '</form></div>';
});});
function karpovka_footer_legal_html(){
    $v=karpovka_footer_legal_settings();$parts=[];
    if($v['name']!=='')$parts[]=$v['name'];if($v['inn']!=='')$parts[]='ИНН '.$v['inn'];if($v['ogrn']!=='')$parts[]='ОГРН '.$v['ogrn'];
    if($parts){echo '<div class="footer__legal" style="display:flex;flex-direction:column;align-items:flex-start;text-align:left;gap:3px;font-size:12px;line-height:1.7;opacity:.5;padding:12px 0 0;border:0">';foreach($parts as $part)echo '<div>'.esc_html($part).'</div>';echo '</div>';}
}
add_action('wp_head',function(){ ?>
<style id="karpovka-compact-footer">
.footer{padding-top:40px;padding-bottom:24px}
.footer .footer__grid{align-items:start;gap:28px 32px;margin-bottom:24px}
.footer .footer__brand{min-width:0}
.footer .footer__legal{overflow-wrap:anywhere}
.footer .footer__col-title{margin-bottom:16px}
.footer .footer__col a{margin-bottom:8px}
.footer .footer__bottom{padding-top:16px}
</style>
<?php });
