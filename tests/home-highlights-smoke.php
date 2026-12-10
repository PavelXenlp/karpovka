<?php
define('ABSPATH',__DIR__);
$hooks=[];$meta=[];
function add_action($name,$callback,...$rest){$GLOBALS['hooks'][$name][]=$callback;}
function get_post_meta($id,$key,$single=true){return $GLOBALS['meta'][$id][$key]??'';}
function update_post_meta($id,$key,$value){$GLOBALS['meta'][$id][$key]=$value;}
function get_posts($args){return [22];}
function get_permalink($id){return '/akcii/';}
function karpovka_initialize_home_offers($id){}
function karpovka_visibility_raw_meta($id,$key){return get_post_meta($id,$key);}
function offers_sections_get_block_sections($data,$key){return $data[$key]??[];}
function ensure($ok,$message){if(!$ok)throw new RuntimeException($message);}
function get_the_ID(){return 1;}
function esc_attr($value){return htmlspecialchars((string)$value,ENT_QUOTES);}
function esc_html($value){return esc_attr($value);}
function esc_textarea($value){return esc_attr($value);}
function esc_url($value){return esc_attr($value);}
function esc_url_raw($value){return str_starts_with($value,'javascript:')?'':$value;}
function sanitize_text_field($value){return strip_tags((string)$value);}
function sanitize_textarea_field($value){return strip_tags((string)$value);}
function wp_unslash($value){return $value;}
function wp_verify_nonce($value,$action){return $value==='valid';}
function current_user_can(...$args){return true;}
function wp_is_post_revision($id){return false;}
function wp_nonce_field(...$args){}
function checked($value,$expected){if((string)$value===(string)$expected)echo 'checked';}
require __DIR__.'/../inc/home_highlights.php';
$meta[1]['offers_sections']=['home-promotions'=>[['cards'=>[
 ['title'=>'Старая акция','image'=>'/old.jpg','modal_text'=>'Условия','conditions'=>[['text'=>'Будни']]],
 ['title'=>'Скрытая','_kp_hidden'=>1]
]]]];
$data=karpovka_home_highlights_data(1);
ensure(count($data['offers']['slides'])===2,'Migration lost cards');
ensure($data['offers']['slides'][1]['hidden']===1,'Migration lost hidden state');
ensure($data['offers']['slides'][0]['link']==='/akcii/','Missing offers page link');
ensure(str_contains($data['offers']['slides'][0]['conditions'],'Будни'),'Migration lost conditions');
ensure($data['offers']['slides'][0]['modal_text']==='Условия','Conditions flattened into description');
$save=$hooks['save_post_page'][0];
$_POST=['kp_highlights_nonce'=>'valid','kp_highlights'=>[
 'offers'=>['label'=>'','slides'=>[
  4=>['title'=>'Первый *золотой*','description'=>'','button'=>'Подробнее','hidden'=>0,'modal_title'=>'Окно 1','modal_text'=>'Текст','link'=>'/akcii/','link_text'=>'Все акции','modal_meta'=>'До 11 декабря','conditions'=>'fa-regular fa-calendar | Октябрь','includes_title'=>'Что входит','includes'=>"Бассейн\nПрогулки"],
  9=>['title'=>'Скрытый с данными','hidden'=>1,'image'=>'/saved.jpg'],
  12=>['title'=>'Третий','hidden'=>0,'button'=>'Открыть','modal_title'=>'Окно 3']]],
 'events'=>['label'=>'Афиша','slides'=>[['title'=>'Событие','hidden'=>0,'button'=>'О событии','modal_title'=>'Событие','modal_text'=>'Описание']]]
]];
$save(1);
$saved=$meta[1]['_karpovka_home_highlights'];
ensure(count($saved['offers']['slides'])===3,'Save lost hidden slide');
ensure($saved['offers']['slides'][1]['image']==='/saved.jpg','Hidden fields lost');
ensure($saved['offers']['label']===''&&$saved['offers']['slides'][0]['description']==='','Blank text replaced');
ensure(karpovka_home_highlights_data(1)===$saved,'Saved fields overwritten by migration');
ob_start();(function(){include __DIR__.'/../includes/home-highlights.php';})();$html=ob_get_clean();
ensure(!str_contains($html,'Скрытый с данными'),'Hidden slide rendered');
ensure(substr_count($html,'data-highlight-slide>')===3,'Incorrect visible slide count');
ensure(substr_count($html,'data-highlight-next aria-label')===1,'Single slide has navigation');
ensure(str_contains($html,'Первый <em>золотой</em>'),'Gold heading missing');
ensure(str_contains($html,'fishing-modal__conditions')&&str_contains($html,'fishing-modal__includes-list')&&str_contains($html,'До 11 декабря'),'Standard offers modal fields missing');
$panels=explode('</section>',$html,2)[0];
ensure(!str_contains($panels,'c-offers-card__cond'),'Conditions leaked into slides');
preg_match_all('/id="(home-highlight-[^"]+)"/',$html,$matches);
ensure(count($matches[1])===count(array_unique($matches[1]))&&count($matches[1])===3,'Modal IDs not unique');
if(isset($argv[1])){
 ob_start();karpovka_home_highlights_box((object)['ID'=>1]);$admin=ob_get_clean();
 file_put_contents($argv[1],json_encode(['html'=>$html,'admin'=>$admin],JSON_UNESCAPED_UNICODE));
}
$_POST['kp_highlights_nonce']='bad';$before=$meta;$save(1);ensure($before===$meta,'Bad nonce accepted');
$meta[22]['offers_sections']=['current'=>[['cards'=>[['title'=>'Спецпредложение','desc'=>'Кратко','image'=>'/special.jpg','meta'=>'До 11 декабря',
 'modal_text'=>'Точные условия','conditions'=>[['icon'=>'fa-solid fa-users','text'=>'Семьям']],'includes'=>"Бассейн\nПрогулки"]]]]];
$seeded=karpovka_home_highlights_data(1);
ensure($seeded['offers']['slides'][0]['title']==='Спецпредложение'&&$seeded['offers']['slides'][0]['modal_image']==='/special.jpg','Special offer not filled first from source');
ensure(str_contains($seeded['offers']['slides'][0]['conditions'],'Семьям'),'Special offer lost badges');
ensure($seeded['events']===$saved['events'],'Special seeding touched events');
$meta[1]['_karpovka_home_highlights']['offers']['slides'][0]['modal_text']='Правка вручную';
ensure(karpovka_home_highlights_data(1)['offers']['slides'][0]['modal_text']==='Правка вручную','Special seed overwrote later edits');
$_POST=['kp_highlights_nonce'=>'valid','kp_highlights'=>['offers'=>['label'=>'Акция','slides'=>[
 ['image'=>'/canonical.jpg','badge_text'=>'Скидка','badge_hot'=>'1','title'=>'Название','desc'=>'Кратко',
 'modal_text'=>'Подробно','meta'=>'До декабря','price'=>'от 2 500 ₽','price_unit'=>'за день',
 'includes'=>"Пункт 1\nПункт 2",'link'=>'/akcii/','button'=>'Подробнее','link_text'=>'Все акции',
 'conditions'=>[['icon'=>'fa-solid fa-moon','text'=>'1+ ночи']]]]]]];
$save(1);$canonical=$meta[1]['_karpovka_home_highlights']['offers']['slides'][0];
ensure($canonical['description']==='Кратко'&&$canonical['modal_meta']==='До декабря'&&$canonical['modal_badge']==='Скидка','Shared fields not saved');
ensure($canonical['modal_image']==='/canonical.jpg'&&$canonical['modal_title']==='Название','Title/image not synchronized with popup');
ensure($canonical['badge_hot']===1&&$canonical['includes_title']==='Что входит'&&$canonical['conditions'][0]['text']==='1+ ночи','Shared badge/list/conditions lost');
ob_start();(function(){include __DIR__.'/../includes/home-highlights.php';})();$modal_html=ob_get_clean();
ensure(str_contains($modal_html,'href="/akcii/"')&&str_contains($modal_html,'Все акции'),'Modal button URL/text missing');
$_POST['kp_highlights']['offers']['slides'][0]['interaction']='link';
$_POST['kp_highlights']['offers']['slides'][0]['slide_url']='/stock/';
$save(1);
$direct=$meta[1]['_karpovka_home_highlights']['offers']['slides'][0];
ensure($direct['interaction']==='link'&&$direct['slide_url']==='/stock/','Direct mode not saved');
ensure($direct['modal_text']==='Подробно','Direct mode erased modal content');
ob_start();(function(){include __DIR__.'/../includes/home-highlights.php';})();$direct_html=ob_get_clean();
ensure(str_contains($direct_html,'href="/stock/"')&&!str_contains($direct_html,'class="fishing-modal"'),'Direct slide still opens modal');
ensure(!str_contains($direct_html,'data-highlight-count')&&!str_contains($direct_html,'class="btn btn--gold"'),'Old counter/button still rendered');
if(isset($argv[1]))file_put_contents($argv[1],json_encode(['html'=>$html,'admin'=>$admin,'direct_html'=>$direct_html,'modal_html'=>$modal_html],JSON_UNESCAPED_UNICODE));
echo "Home highlights: OK (migration, hidden fields, blank fields, independent data, unique modals, single slide, nonce)\n";
