<?php
require __DIR__.'/site-submissions-smoke.php';
$meta=[];$terms=[];$assigned=[];$taxonomies=[];$admin=true;$legacy=[];
function get_page_template_slug($id){return [22=>'spa-page.php',23=>'bath-page.php',24=>'dining.php',25=>'events.php',26=>'gift-page.php',27=>'gazebos.php'][ $id ]??'';}
function get_the_title($id){return $id===22?'СПА':'Страница '.$id;}
function get_post_type($id){return $id===90?'karpovka_house':'page';}
function register_taxonomy($key,$types,$args){$GLOBALS['taxonomies'][$key]=[$types,$args];}
function update_post_meta($id,$key,$value){$GLOBALS['meta'][$id][$key]=$value;}
function get_post_meta($id,$key,$single=true){return $GLOBALS['meta'][$id][$key]??'';}
function get_term_by($field,$slug,$taxonomy){return $GLOBALS['terms'][$taxonomy][$slug]??false;}
function wp_insert_term($label,$taxonomy,$args){$id=count($GLOBALS['terms'][$taxonomy]??[])+1;$GLOBALS['terms'][$taxonomy][$args['slug']]=(object)['term_id'=>$id,'name'=>$label,'slug'=>$args['slug']];return ['term_id'=>$id];}
function wp_set_object_terms($id,$terms,$taxonomy,$append){$GLOBALS['assigned'][$id][$taxonomy]=$terms;return $terms;}
function is_admin(){return $GLOBALS['admin'];}
function sanitize_key($v){return preg_replace('/[^a-z0-9_-]/','',strtolower($v));}
function wp_count_posts($type,$perm=''){return (object)['private'=>2,'publish'=>0];}
function get_posts($args){return $GLOBALS['legacy'];}
function wp_doing_ajax(){return false;}
function current_user_can(...$args){return true;}
function add_submenu_page($parent,$page,$label,$cap,$slug){$GLOBALS['submenus'][$slug]=[$parent,$label,$cap];}
function remove_submenu_page(...$args){}
function url_to_postid($url){return $url==='https://example.test/spa/'?22:0;}
function esc_html($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function esc_attr($v){return esc_html($v);}
function esc_url($v){return esc_html($v);}
function admin_url($path){return 'https://example.test/wp-admin/'.$path;}
function selected($a,$b,$echo=true){return $a===$b?'selected="selected"':'';}
$hooks=[];$filters=[];
require __DIR__.'/../inc/request_categories.php';
foreach($hooks['init'] as $init)$init();
foreach($taxonomies as [$types,$args])check(!$args['public']&&!$args['show_in_rest']&&$args['capabilities']['assign_terms']==='read'&&in_array('certificate_request',$types,true),'Taxonomy exposed or inaccessible');
foreach([[22,'booking','booking-modal','spa'],[23,'callback','callback-modal','bath'],[24,'booking','booking-modal','cafe'],[25,'booking','booking-modal','events'],[0,'booking','hero-booking','accommodation'],[90,'booking','house-booking','houses'],[26,'certificate','certificate-builder','certificates'],[27,'booking','booking-modal','gazebos']] as [$page,$type,$form,$direction]){
    $context=karpovka_request_context($page,$type,['form_key'=>$form]);check($context['direction']===$direction,'Direction lost: '.$direction);
}
$transients=[];
$result=karpovka_save_site_submission(array_replace($valid,['form_type'=>'booking','page_id'=>22,'form_key'=>'booking-modal','request_subject'=>'Шоколадный рай','request_section'=>'СПА-программы','trigger_label'=>'Забронировать']));
check(!is_wp_error($result),'Categorized request failed');$id=$result['id'];$post=end($saved);
check(str_contains($post['post_title'],'Шоколадный рай')&&$post['meta_input']['_site_fields']['request_section']==='СПА-программы','Request lost context');
check($meta[$id]['_site_request_context']['form_name']==='Окно «Оставить заявку»'&&$meta[$id]['_site_request_context']['page_title']==='СПА'&&$meta[$id]['_site_request_categorized_v1']===1,'Context or completion marker missing');
check(count($assigned[$id])===3&&$meta[$id]['_site_request_context']['group']==='modal-booking','Direction/form/purpose rubrics not assigned');
class Query {
    public $query_vars;public $posts=[];public $post=null;public $request='';
    function __construct(public $values){$this->query_vars=$values;}
    function is_main_query(){return true;}function is_single(){return false;}function is_page(){return false;}function is_author(){return false;}
    function get($key){return $this->values[$key]??null;}function set($key,$value){$this->values[$key]=$value;$this->query_vars[$key]=$value;}
}
$_GET=['karpovka_request_category'=>'spa','karpovka_request_form'=>'booking-modal'];$query=new Query(['post_type'=>'karpovka_request']);
foreach($hooks['pre_get_posts'] as $filter)$filter($query);
check($query->get('post_type')==='karpovka_request'&&$query->get('_karpovka_request_list')&&$query->get('tax_query')===null,'Admin filters / stable post type broken');
// Настоящая функция WordPress переносит query_vars в globals, откуда берётся hidden post_type.
require dirname(__DIR__,4).'/wp-includes/class-wp.php';
$wp_query=$query;$wp=new WP();$wp->register_globals();
check($GLOBALS['post_type']==='karpovka_request'&&http_build_query(['post_type'=>$GLOBALS['post_type']])==='post_type=karpovka_request','Filter form contains Array / invalid post type');
$wpdb=(object)['posts'=>'wp_posts'];$where=" AND wp_posts.post_type = 'karpovka_request' AND wp_posts.post_status = 'private'";
foreach($filters['posts_where'] as $filter)$where=$filter($where,$query);
check(str_contains($where,"post_type IN ('karpovka_request', 'certificate_request')")&&str_contains($where,"post_status = 'private'"),'Combined SQL lost requests/certificates/status');
foreach([['booking','hero-booking','general','modal-booking'],['booking','house-booking','houses','booking'],['booking','accommodation-selection','accommodation','booking'],['question','faq-question','spa','questions'],['contact','feedback','cafe','questions'],['booking','booking-modal','events','modal-booking'],['booking','booking-modal','cafe','modal-booking'],['callback','contacts-callback','cafe','callback']] as [$type,$form,$direction,$group]) check(karpovka_request_group($type,['form_key'=>$form],$direction)===$group,'Same-purpose forms split: '.$form);
foreach($hooks['admin_menu'] as $menu)$menu();check(count($submenus)===count(karpovka_request_groups()),'Missing or duplicate sidebar tabs');
check(count($submenus)===6,'Missing service requests tab');
check(karpovka_request_group('service',['form_key'=>'service-request'],'spa')==='services','Service request mixed with accommodation');
foreach($submenus as $url=>[$parent,$label,$cap])check(str_starts_with($url,'edit.php?post_type=karpovka_request&request_group=')&&$cap==='read','Invalid submenu URL/rights');
$_GET=['request_group'=>'modal-booking','karpovka_request_category'=>'events'];$events=new Query(['post_type'=>'karpovka_request','s'=>'Анна','paged'=>2]);foreach($hooks['pre_get_posts'] as $filter)$filter($events);
check($events->get('tax_query')[0]['terms']==='modal-booking'&&$events->get('paged')===2&&$events->get('s')==='Анна'&&$events->get('post_type')==='karpovka_request','Sidebar/search/pagination damaged query');
$other=new Query(['post_type'=>'karpovka_site_review']);foreach($hooks['pre_get_posts'] as $filter)$filter($other);check($other->get('tax_query')===null,'Review list changed');
$counts=(object)['private'=>3,'publish'=>1];foreach($filters['wp_count_posts'] as $filter)$counts=$filter($counts,'karpovka_request','readable');check($counts->private===5&&$counts->publish===1,'Combined counters wrong');
$legacy=[(object)['ID'=>88,'post_type'=>'certificate_request','post_content'=>"Сумма: 5 000 ₽\nЗаказчик: Анна\nТелефон: +79991234567"]];foreach($hooks['admin_init'] as $migrate)$migrate();
check($meta[88]['_site_request_context']['direction']==='certificates'&&$meta[88]['_site_request_context']['subject']==='Сертификат на 5 000 ₽'&&$meta[88]['_site_fields']['phone']==='+79991234567','Legacy certificate metadata lost');
foreach ([['booking','hero-booking','general','modal-booking'],['booking','house-booking','houses','booking'],['booking','accommodation-selection','accommodation','booking'],['question','faq-question','spa','questions'],['contact','feedback','cafe','questions'],['callback','callback-modal','spa','callback'],['booking','booking-modal','events','modal-booking'],['booking','booking-modal','cafe','modal-booking'],['booking','booking-modal','fishing','modal-booking']] as [$type,$form,$direction,$expected]) check(karpovka_request_group($type,['form_key'=>$form],$direction)===$expected,'Purpose grouping wrong: '.$expected);
$fixed=karpovka_repair_request_filter_args(['post_type'=>'Array','karpovka_request_category'=>'spa','s'=>'Анна','paged'=>'3']);
check($fixed['post_type']==='karpovka_request'&&$fixed['s']==='Анна'&&$fixed['paged']===3,'Broken filter URL not repaired');
check(karpovka_repair_request_filter_args(['post_type'=>'page'])===null,'Unrelated admin URL altered');
$meta[89]=['_site_request_categorized_v1'=>1,'_site_request_group_v1'=>1,'_site_request_context'=>['direction'=>'events','subject'=>'Моя заявка','group'=>'events'],'_site_form_type'=>'Бронирование','_site_fields'=>[]];$assigned[89]['karpovka_request_category']=[99];
$legacy=[(object)['ID'=>89,'post_type'=>'karpovka_request','post_content'=>'Текст']];foreach($hooks['admin_init'] as $migrate)$migrate();
check($assigned[89]['karpovka_request_category']===[99]&&$meta[89]['_site_request_context']['subject']==='Моя заявка'&&$meta[89]['_site_request_form_group_v2']===1&&$meta[89]['_site_request_context']['group']==='modal-booking','Purpose migration overwrote existing rubric/text');
// Одна и та же модалка из мероприятий и кафе должна оказаться в одной вкладке.
foreach([91=>25,92=>24] as $id=>$page) karpovka_categorize_request($id,'booking',['form_key'=>'booking-modal','request_subject'=>'Тест формы'],$page);
check($assigned[91]['karpovka_request_group']===$assigned[92]['karpovka_request_group'],'Identical modal forms still split by service');
$_GET=['request_group'=>'modal-booking'];ob_start();foreach($hooks['restrict_manage_posts'] as $render)$render('karpovka_request');$bar=ob_get_clean();
check(substr_count($bar,'<select')===1&&!str_contains($bar,'Все направления')&&!str_contains($bar,'Все назначения')&&str_contains($bar,'Сбросить фильтры'),'All requests filters overloaded');
$fixed=karpovka_repair_request_filter_args(['post_type'=>'karpovka_request','request_group'=>'events','karpovka_request_category'=>'events']);
check($fixed===['post_type'=>'karpovka_request'],'Old service filter still hides records');
echo "Request categories: OK (all directions, form/source/subject, shared certificates, filters, counts, private taxonomy, legacy backfill)\n";
