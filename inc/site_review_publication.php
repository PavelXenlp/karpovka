<?php
if (!defined('ABSPATH')) exit;

function karpovka_site_review_destinations() {
    $result=[];
    foreach (get_posts(['post_type'=>'page','post_status'=>'publish','numberposts'=>-1,'orderby'=>'title','order'=>'ASC']) as $page) {
        if (get_page_template_slug($page->ID)==='reviews.php') continue;
        $registry=karpovka_get_builder_registry($page);
        if (!$registry) continue;
        $hidden=karpovka_get_hidden_page_sections($page->ID,$registry);
        foreach ($registry['sections'] as $key=>$section) {
            if (!in_array($key,$hidden,true) && in_array($section['include'],['includes/reviews.php','includes/reviews-list.php'],true)) {
                $result[$page->ID]=$page->post_title; break;
            }
        }
    }
    return $result;
}

add_action('add_meta_boxes',function () {
    add_meta_box('site_review_publication','Где показывать отзыв',function ($post) {
        wp_nonce_field('karpovka_site_review_publication','site_review_publication_nonce');
        $selected=(array)get_post_meta($post->ID,'_site_review_pages',true);
        $consent=get_post_meta($post->ID,'_site_consent',true);
        if (is_array($consent) && ($consent['publication_consent'] ?? '')!=='1') {
            echo '<p><strong>Посетитель не дал отдельного согласия на публикацию.</strong> Отзыв сохранён для рассмотрения, но его нельзя вывести на сайт.</p>';
            return;
        }
        echo '<p>После нажатия «Опубликовать» отзыв появится на странице <strong>всех отзывов</strong> и на отмеченных ниже страницах.</p>';
        foreach (karpovka_site_review_destinations() as $id=>$title) echo '<p><label><input type="checkbox" name="site_review_pages[]" value="'.(int)$id.'" '.checked(in_array($id,array_map('intval',$selected),true),true,false).'> '.esc_html($title).'</label></p>';
        echo '<p class="description">Ничего не выбрано — только все отзывы. В списке показаны страницы с включённой секцией отзывов. Черновики, отзывы на проверке и записи в корзине на сайте не показываются.</p>';
    },'karpovka_site_review','normal','high');
});

add_action('save_post_karpovka_site_review',function ($id) {
    if (!isset($_POST['site_review_publication_nonce']) || !is_string($_POST['site_review_publication_nonce']) || !wp_verify_nonce(wp_unslash($_POST['site_review_publication_nonce']),'karpovka_site_review_publication')) return;
    if ((defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || wp_is_post_revision($id) || !current_user_can('edit_post',$id)) return;
    $raw=isset($_POST['site_review_pages']) && is_array($_POST['site_review_pages'])?$_POST['site_review_pages']:[];
    $ids=array_map('absint',array_filter($raw,'is_scalar'));
    $ids=array_values(array_intersect(array_keys(karpovka_site_review_destinations()),$ids));
    update_post_meta($id,'_site_review_pages',$ids);
});

/** Публичные данные: контакты, служебные поля и источник заявки сюда не попадают. */
function karpovka_published_site_reviews($page_id) {
    $directory=get_page_template_slug($page_id)==='reviews.php';
    $posts=get_posts(['post_type'=>'karpovka_site_review','post_status'=>'publish','numberposts'=>-1,'orderby'=>['date'=>'DESC','ID'=>'DESC']]);
    $items=[];
    foreach ($posts as $post) {
        $consent=get_post_meta($post->ID,'_site_consent',true);
        if (is_array($consent) && ($consent['publication_consent'] ?? '')!=='1') continue;
        $selected=array_map('intval',(array)get_post_meta($post->ID,'_site_review_pages',true));
        if (!$directory && !in_array((int)$page_id,$selected,true)) continue;
        $fields=get_post_meta($post->ID,'_site_fields',true);
        if (!is_array($fields)) continue;
        $topics=[];
        $topic_templates=['accommodation.php'=>'accommodation','house.php'=>'houses','dining.php'=>'cafe','spa-page.php'=>'spa','bath-page.php'=>'bath','events.php'=>'events','recreation.php'=>'activities'];
        foreach ($selected as $id) if (isset($topic_templates[get_page_template_slug($id)])) $topics[]=$topic_templates[get_page_template_slug($id)];
        $review=karpovka_normalize_review([
            'name'=>$fields['name'] ?? 'Гость','text'=>$post->post_content,
            'date'=>get_the_date('d.m.Y',$post),'stars'=>$fields['rating'] ?? 5,
            'source'=>'Сайт Карповки','topics'=>array_values(array_unique($topics)),
        ]);
        if ($review) $items[]=$review;
    }
    return $items;
}

add_filter('wp_insert_post_data',function ($data,$postarr) {
    if (($data['post_type'] ?? '')!=='karpovka_site_review' || ($data['post_status'] ?? '')!=='publish') return $data;
    $consent=isset($postarr['ID']) ? get_post_meta($postarr['ID'],'_site_consent',true) : ($postarr['meta_input']['_site_consent'] ?? '');
    if (is_array($consent) && ($consent['publication_consent'] ?? '')!=='1') $data['post_status']='pending';
    return $data;
},10,2);
