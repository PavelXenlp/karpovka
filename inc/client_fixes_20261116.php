<?php
/** Правки по документу от 16.11.2026. Картинки и данные карты не изменяются. */
if (!defined('ABSPATH')) exit;

function karpovka_apply_client_fixes_20261116($id) {
    $marker = '_karpovka_client_fixes_20261116';
    if (get_post_meta($id,$marker,true)) return;
    $template = get_page_template_slug($id);
    $changes = [];
    if (in_array($template,['contacts.php','fishing.php'],true) && get_post_meta($id,'hero_gold',true) === 'комплекс') $changes['hero_gold']='';
    if ($template === 'bath-page.php' && preg_match('/вид[ыа]\s+бан/iu',get_post_meta($id,'hero_btn1_text',true))) $changes['hero_btn1_text']='';
    $old_link = get_post_meta($id,'hero_btn1_link',true);
    $fix_links = ['accommodation.php'=>['#types','#objects'], 'reviews.php'=>['#reviews-list','#reviews'],
        'stock.php'=>['#current','#offers-current'], 'fishing.php'=>['#formats','#offers-fishing']];
    if (isset($fix_links[$template]) && $old_link === $fix_links[$template][0]) $changes['hero_btn1_link']=$fix_links[$template][1];
    $platforms = get_post_meta($id,'platforms_section',true);
    if (is_array($platforms)) {
        foreach ($platforms['cards'] ?? [] as $i=>$card) {
            if (str_contains($card['link'] ?? '', 'yandex.ru/maps/org/karpovka/...')) $platforms['cards'][$i]['link']='https://yandex.ru/maps/org/1716447826/reviews/';
        }
        $changes['platforms_section']=$platforms;
    }
    $review_cta = get_post_meta($id,'cta_review_section',true);
    if (is_array($review_cta)) {
        array_walk_recursive($review_cta,static function (&$value) {
            if (is_string($value) && str_contains($value,'yandex.ru/maps/org/karpovka/...')) $value='https://yandex.ru/maps/org/1716447826/reviews/';
        });
        $changes['cta_review_section']=$review_cta;
    }
    // Тарифы бассейнов и оценки площадок редактируются только вручную.
    $backup=[];
    foreach ($changes as $key=>$value) $backup[$key]=['exists'=>metadata_exists('post',$id,$key),'value'=>get_post_meta($id,$key,true)];
    if (!metadata_exists('post',$id,$marker.'_backup')) update_post_meta($id,$marker.'_backup',$backup);
    if (!metadata_exists('post',$id,$marker.'_backup')) return;
    foreach ($changes as $key=>$value) {
        update_post_meta($id,$key,$value);
        if (get_post_meta($id,$key,true) !== $value) return;
    }
    update_post_meta($id,$marker,1);
}

add_action('admin_init',function () {
    if (!current_user_can('manage_options') || wp_doing_ajax() || ($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') return;
    foreach (get_posts(['post_type'=>'page','post_status'=>['publish','private','draft'],'posts_per_page'=>-1,'fields'=>'ids']) as $id) karpovka_apply_client_fixes_20261116($id);
    // Ранее заказанная страница беседок создавалась темой в черновиках.
    // Публикуем только её готовый, уже заполненный черновик с маркером темы.
    foreach (get_posts(['post_type'=>'page','post_status'=>'draft','posts_per_page'=>-1,'meta_key'=>'_wp_page_template','meta_value'=>'gazebos.php','fields'=>'ids']) as $id) {
        $page=get_post($id);
        if ($page && empty($page->post_password) && !get_post_meta($id,'_karpovka_gazebo_published_20261116',true)
            && get_post_meta($id,'_karpovka_gazebos_seed_v1',true)
            && get_post_meta($id,'hero_title',true) && !empty(karpovka_get_gazebo_details($id)['items'])) {
            $result=wp_update_post(['ID'=>$id,'post_status'=>'publish'],true);
            if (!is_wp_error($result) && $result) update_post_meta($id,'_karpovka_gazebo_published_20261116',1);
        }
    }
});
