<?php
define('ABSPATH', __DIR__);
require __DIR__.'/../inc/site_content_fixes.php';
$meta = [
 1=>['spa_reviews_items'=>[['name'=>'Главная','text'=>'Исходный отзыв главной','stars'=>5,'date'=>'2026']]],
 2=>['spa_reviews_items'=>[['name'=>'СПА','text'=>'Исходный отзыв СПА','stars'=>5]]],
 3=>['reviews_list'=>['title'=>'Отзывы','reviews'=>[['name'=>'Отдельная страница','text'=>'Отзыв','star_count'=>4]]]],
];
function add_action($name,$callback,...$args) { $GLOBALS['hooks'][$name][]=$callback; }
function add_filter($name,$callback,...$args) { $GLOBALS['filters'][$name][]=$callback; }
function get_option($key) { return $key==='page_on_front' ? 1 : ''; }
function get_page_template_slug($id) { return [1=>'index.php',2=>'spa-page.php',3=>'reviews.php'][$id]??''; }
function get_post_meta($id,$key,$single=true) { return $GLOBALS['meta'][$id][$key]??''; }
function metadata_exists($type,$id,$key) { return array_key_exists($key,$GLOBALS['meta'][$id]??[]); }
function update_post_meta($id,$key,$value) { $GLOBALS['meta'][$id][$key]=$value; }
function sanitize_text_field($v) { return strip_tags((string)$v); }
function wp_kses_post($v) { return strip_tags((string)$v,'<p><br><strong><em>'); }
function wp_kses($v,$allowed) { return strip_tags((string)$v,implode('',array_map(static fn($tag)=>'<'.$tag.'>',array_keys($allowed)))); }
function esc_url_raw($v,$protocols=[]) { return (string)$v; }
function wp_date($format,$time) { return gmdate($format,$time); }
function wp_get_attachment_image_url($id,$size) { return 'https://example.test/'.$id.'.jpg'; }
function wp_verify_nonce(...$args) { return true; }
function wp_unslash($value) { return $value; }
function wp_slash($value) { return $value; }
function wp_is_post_revision($id) { return false; }
function current_user_can(...$args) { return true; }
function set_transient($key,$value,$ttl) { $GLOBALS['transients'][$key]=$value; }
function get_current_user_id() { return 1; }
function absint($v) { return abs((int)$v); }
class WP_Error { function __construct(public $code,public $message) {} function get_error_message() { return $this->message; } }
function is_wp_error($value) { return $value instanceof WP_Error; }
function check($condition,$message) { if(!$condition) throw new RuntimeException($message); }
require __DIR__.'/../inc/page_reviews.php';
$input="\xEF\xBB\xBF".json_encode(['data'=>['reviews'=>[
 ['author'=>['name'=>'Анна','photoUrl'=>'https://example.test/avatar.jpg'],'rating'=>4,'text'=>'Текст с фото','photos'=>[['url'=>'https://example.test/1.jpg'],'javascript:alert(1)'],'date'=>'05.11.2026'],
 ['author_name'=>'Олег','review_text'=>'Второй отзыв','rating'=>['value'=>5],'images'=>['https://example.test/2.jpg']],
 'bad row',
]]],JSON_UNESCAPED_UNICODE);
$parsed=karpovka_parse_reviews_json($input);
check(!is_wp_error($parsed) && count($parsed['items'])===2 && $parsed['skipped']===1,'JSON wrappers or aliases failed');
check($parsed['items'][0]['photos']===['https://example.test/1.jpg'],'Invalid photo URL was accepted');
check($parsed['items'][0]['avatar']==='https://example.test/avatar.jpg','Author image lost');
check($parsed['items'][1]['stars']===5 && $parsed['items'][1]['name']==='Олег','Fields not mapped');
check(karpovka_review_photo_urls([['original'=>'https://example.test/full.jpg','url'=>'https://example.test/preview.jpg','width'=>1280,'height'=>960]])===['https://example.test/full.jpg'],'Photo variants or image dimensions treated as separate images');
check(is_wp_error(karpovka_parse_reviews_json('{bad')),'Invalid JSON accepted');
check(is_wp_error(karpovka_parse_reviews_json('{"other":true}')),'Invalid structure accepted');
check(karpovka_parse_reviews_json('[]')['items']===[],'Cannot clear reviews');
check(karpovka_review_topics(['topics'=>['SPA','Баня','домики']])===['spa','bath','houses'],'Explicit JSON topics not mapped');
check(karpovka_review_topics(['category'=>'event'])===['events'],'Legacy category not mapped');
check(karpovka_review_topics(['topics'=>[],'text'=>'СПА и бассейн'])===[],'Manual empty topics ignored');
check(karpovka_review_topics(['text'=>'Проживание в номере и домике, кафе, спа, баня, мероприятия и рыбалка'])===array_keys(karpovka_review_topic_labels()),'Text topic detection failed');
check(karpovka_get_page_reviews(2)['items'][0]['name']==='СПА','Legacy SPA reviews lost');
check(karpovka_get_page_reviews(3)['items'][0]['stars']===4,'Dedicated reviews legacy not mapped');
$_POST=['karpovka_page_reviews_nonce'=>'ok','karpovka_reviews_json'=>json_encode($parsed['items']),'karpovka_reviews_heading'=>['title'=>'Отзывы СПА','gold'=>'гостей']];
$save=$GLOBALS['hooks']['save_post'][0];$save(2);
check(count(karpovka_get_page_reviews(2)['items'])===2,'Imported reviews not saved');
check(karpovka_get_page_reviews(3)['items'][0]['name']==='Отдельная страница','Import changed another page');
check(isset($meta[2]['_karpovka_reviews_before_grid']),'Legacy backup absent');
$home=$meta[1];$save(1);check($meta[1]===$home,'Home reviews changed');
$before=$meta[2]['karpovka_page_reviews'];$_POST['karpovka_reviews_json']='{bad';$save(2);
check($meta[2]['karpovka_page_reviews']===$before,'Invalid import destroyed existing reviews');
$_POST['karpovka_reviews_json']='[]';$save(2);check(karpovka_get_page_reviews(2)['items']===[],'Cleared reviews fell back to old data');
$rows=array_map(static function($i) {return karpovka_normalize_review(['name'=>'Автор '.$i,'text'=>$i===1 ? str_repeat('Полный текст длинного отзыва. ',50).'КОНЕЦ ПОЛНОГО ОТЗЫВА' : 'Отзыв '.$i,'photos'=>['https://example.test/'.$i.'.jpg'],'avatar'=>'https://example.test/avatar.jpg']);},range(1,14));
$rows[0]['text'].='<img src="https://example.test/inline.jpg">';
$rows[0]['photos']=['https://example.test/1.jpg','https://example.test/2.jpg','https://example.test/3.jpg'];
$first=karpovka_page_reviews_slice($rows,1);$last=karpovka_page_reviews_slice($rows,999);
check(count($first['items'])===6 && $first['end']===6 && $first['pages']===3,'First page must have six reviews');
check(count($last['items'])===2 && $last['start']===13 && $last['page']===3,'Last page boundary incorrect');
check(karpovka_page_reviews_slice([],1)['end']===0,'Empty pagination failed');
// Проверяем настоящий шаблон: на сервере отдаются только шесть карточек, не весь список.
function get_the_ID() {return $GLOBALS['render_id']??2;}
function get_permalink($id) {return 'https://example.test/page-'.$id.'/';}
function add_query_arg($key,$value,$url) {return $url.(str_contains($url,'?')?'&':'?').$key.'='.$value;}
function esc_html($v) {return htmlspecialchars((string)$v,ENT_QUOTES);}
function esc_attr($v) {return htmlspecialchars((string)$v,ENT_QUOTES);}
function esc_url($v) {return htmlspecialchars((string)$v,ENT_QUOTES);}
function wp_strip_all_tags($v) {return strip_tags($v);}
function wpautop($v) {return '<p>'.$v.'</p>';}
function wp_trim_words($v,$n,$tail) {return implode(' ',array_slice(explode(' ',$v),0,$n)).$tail;}
$meta[2]['karpovka_page_reviews']=['title'=>'Отзывы','items'=>$rows];$_GET=[];
ob_start();include __DIR__.'/../includes/reviews.php';$html=ob_get_clean();
check(substr_count($html,'<article class="page-review"')===6 && str_contains($html,'data-reviews-more'),'Initial render does not contain six and more button');
check(!str_contains($html,'<img') && !str_contains($html,'data-review-photo') && !str_contains($html,'swiper-slide'),'Review images or old slider remain');
check(substr_count($html,'Читать полностью')===6 && str_contains($html,'КОНЕЦ ПОЛНОГО ОТЗЫВА'),'Full review text missing');
check(substr_count($html,'aria-haspopup="dialog"')===12 && !str_contains($html,'aria-expanded'),'Modal triggers missing or obsolete accordion remains');
$_GET['reviews_page']=3;ob_start();include __DIR__.'/../includes/reviews.php';$html=ob_get_clean();
check(substr_count($html,'<article class="page-review"')===2 && !str_contains($html,'data-reviews-more'),'Last page renders wrong count');
$GLOBALS['render_id']=1;ob_start();include __DIR__.'/../includes/reviews.php';$html=ob_get_clean();
check(str_contains($html,'swiper-slide') && !str_contains($html,'data-page-reviews'),'Home renderer changed');
$topic_rows=[];
foreach(range(1,7) as $i)$topic_rows[]=karpovka_normalize_review(['name'=>'СПА '.$i,'text'=>'Отзыв','topics'=>['spa']]);
$topic_rows[]=karpovka_normalize_review(['name'=>'Баня','text'=>'Отзыв','topics'=>['bath']]);
$meta[3]['karpovka_page_reviews']=['title'=>'Отзывы','items'=>$topic_rows];$GLOBALS['render_id']=3;$_GET=['review_topic'=>'spa'];
ob_start();include __DIR__.'/../includes/reviews.php';$html=ob_get_clean();
check(substr_count($html,'data-reviews-topic')===8 && substr_count($html,'<article class="page-review"')===6 && str_contains($html,'data-total="7"'),'Directory filters or filtered page size incorrect');
check(str_contains($html,'review_topic=spa&amp;reviews_page=2'),'Pagination lost selected topic');
$_GET=['review_topic'=>'activities'];ob_start();include __DIR__.'/../includes/reviews.php';$html=ob_get_clean();
check(!str_contains($html,'<article class="page-review"') && str_contains($html,'Найдено 0 отзывов') && substr_count($html,'data-reviews-topic')===8,'Empty filter is broken');
$GLOBALS['render_id']=2;$_GET=['review_topic'=>'spa'];ob_start();include __DIR__.'/../includes/reviews.php';$html=ob_get_clean();
check(!str_contains($html,'data-reviews-topic') && str_contains($html,'data-total="14"'),'Directory filtering leaked to inner service page');
$hidden_review=karpovka_normalize_review(['name'=>'Скрытый отзыв','text'=>'Текст сохранён','_kp_hidden'=>1]);
check(!empty($hidden_review['_kp_hidden']) && $hidden_review['text']==='Текст сохранён','Review visibility or hidden text lost during normalization');
echo "Page reviews: OK (JSON photos, safe text, bottom toggle, isolation, six-per-page render, home unchanged, saved visibility)\n";
