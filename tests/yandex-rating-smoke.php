<?php
define('ABSPATH',__DIR__);
$options=[];$transients=[];$actions=[];$events=[];
function add_action($name,$fn,...$args){$GLOBALS['actions'][$name][]=$fn;}
function add_filter($name,$fn,...$args){$GLOBALS['filters'][$name][]=$fn;}
function get_option($key,$default=false){return $GLOBALS['options'][$key]??$default;}
function update_option($key,$value,...$args){$GLOBALS['options'][$key]=$value;}
function get_transient($key){return $GLOBALS['transients'][$key]??false;}
function set_transient($key,$value,$ttl){$GLOBALS['transients'][$key]=$value;}
function delete_transient($key){unset($GLOBALS['transients'][$key]);}
function wp_next_scheduled($hook){return !empty($GLOBALS['events'][$hook]);}
function wp_schedule_event($time,$period,$hook){$GLOBALS['events'][$hook]=[$time,$period];}
function is_wp_error($value){return $value instanceof Exception;}
function wp_remote_get($url,$args){if(!empty($GLOBALS['throws']))throw new Exception('network');return $GLOBALS['provider_responses'][$url]??$GLOBALS['response'];}
function wp_remote_retrieve_response_code($r){return $r['status'];}
function wp_remote_retrieve_body($r){return $r['body'];}
function esc_html($value){return htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8');}
function esc_attr($value){return esc_html($value);}
function esc_url($value){return esc_html($value);}
function wp_date($format,$time){return gmdate($format,$time);}
function check($condition,$message){if(!$condition)throw new Exception($message);}
require __DIR__.'/../inc/yandex_rating.php';
$html='<span itemProp="reviewRating"><meta itemProp="ratingValue" content="1.0"></span><span itemScope itemProp="aggregateRating" itemType="http://schema.org/AggregateRating"><meta itemProp="reviewCount" content="752"><meta itemProp="ratingCount" content="1891"><meta itemProp="ratingValue" content="5.0"></span>';
$stats=karpovka_yandex_parse_rating($html);
check($stats===['rating'=>5.0,'review_count'=>752],'Ratings and reviews confused or individual review used');
check(karpovka_yandex_parse_rating(str_replace('reviewCount','ratingCount',$html))===false,'Rating count used as review count');
check(karpovka_yandex_parse_rating('<html>Captcha</html>')===false,'Captcha accepted');
check(karpovka_yandex_parse_rating(str_replace('content="5.0"','content="7.0"',$html))===false,'Out-of-range rating accepted');
check(karpovka_yandex_parse_rating(str_replace('content="752"','content="752x"',$html))===false,'Invalid review count accepted');
check(karpovka_yandex_parse_rating(str_replace('content="5.0"','content="4,7"',$html))['rating']===4.7,'Decimal comma not supported');
$response=['status'=>200,'body'=>$html];
check(karpovka_yandex_refresh_rating(),'Refresh failed');$saved=karpovka_yandex_rating_stats();
check($saved['review_count']===752&&!empty($saved['checked_at']),'Fresh snapshot not saved');
$response=['status'=>200,'body'=>'<html>Captcha</html>'];
check(!karpovka_yandex_refresh_rating()&&karpovka_yandex_rating_stats()===$saved,'Captcha overwrote last valid values');
$response=['status'=>503,'body'=>$html];check(!karpovka_yandex_refresh_rating()&&karpovka_yandex_rating_stats()===$saved,'HTTP error overwrote data');
$throws=true;check(!karpovka_yandex_refresh_rating()&&!get_transient('karpovka_yandex_rating_lock'),'Exception leaked lock');$throws=false;
$response=['status'=>200,'body'=>str_replace(['content="752"','content="5.0"'],['content="753"','content="4.8"'],$html)];
check(karpovka_yandex_refresh_rating()&&karpovka_yandex_rating_stats()['review_count']===753&&karpovka_yandex_rating_stats()['rating']===4.8,'New data did not replace cache');
foreach($actions['init'] as $fn){$fn();$fn();}check(count($events)===1&&$events['karpovka_yandex_rating_refresh'][1]==='karpovka_six_hours','Cron missing or duplicated');
foreach([1=>'1 отзыв',2=>'2 отзыва',11=>'11 отзывов',21=>'21 отзыв',752=>'752 отзыва'] as $count=>$expected)check(karpovka_yandex_review_count_text($count)===$expected,'Wrong count label');
ob_start();include __DIR__.'/../includes/rating.php';$rendered=ob_get_clean();
check(str_contains($rendered,'5,0')&&str_contains($rendered,'753 отзыва')&&str_contains($rendered,'--star-fill:100'),'Only the review count should change in the summary');
check(str_contains($rendered,'Обслуживание')&&substr_count($rendered,'class="c-rating__val">5')===5,'Original category ratings not restored');
check(karpovka_review_platform('2ГИС','')==='2gis'&&karpovka_review_platform('ВКонтакте','')==='vk','Platform matching failed');
$gis='<meta property="og:description" content="Оценка 5, 237 фото, 92 отзыва. Вся информация в 2ГИС"><script>{"general_review_count_with_stars":127}</script>';
check(karpovka_parse_platform_review_count('2gis',$gis)===92,'2GIS ratings confused with reviews');
check(karpovka_parse_platform_review_count('2gis','<meta property="og:description" content="127 оценок">')===null,'Rating count used as review count');
check(karpovka_parse_platform_review_count('vk','<h1>VK | Welcome</h1><span>33000 подписчиков</span>')===null,'VK login or subscribers used as reviews');
check(karpovka_platform_review_count('vk')===null,'Unverified VK number shown');
$provider_responses=[karpovka_platform_reviews_url('2gis')=>['status'=>200,'body'=>str_replace('92 отзыва','93 отзыва',$gis)],karpovka_platform_reviews_url('vk')=>['status'=>200,'body'=>'<h1>Отзывы 41</h1>']];
karpovka_refresh_platform_review_counts();
check(karpovka_platform_review_count('2gis')===93&&karpovka_platform_review_count('vk')===41,'Platform counters failed to update');
$provider_responses=[karpovka_platform_reviews_url('2gis')=>['status'=>503,'body'=>'error'],karpovka_platform_reviews_url('vk')=>['status'=>200,'body'=>'<title>VK | Welcome</title>']];
karpovka_refresh_platform_review_counts();
check(karpovka_platform_review_count('2gis')===93&&karpovka_platform_review_count('vk')===41,'Failed platform response erased last count');
echo "Review counters: OK (actual review counts, cache updates, failure retention, cron, fixed five-star summary, original category ratings, provider isolation)\n";
