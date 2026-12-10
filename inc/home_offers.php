<?php
if (!defined('ABSPATH')) exit;

/** Seed an independent home block once, using the actual current offers page. */
function karpovka_initialize_home_offers($id) {
    $stored=karpovka_visibility_raw_meta($id,'offers_sections');
    $stored=offers_sections_normalize_storage($stored);
    // An empty saved block is intentional, too: never recreate removed cards.
    if (array_key_exists('home-promotions',$stored)) return;
    $section=['section_id'=>'home-promotions','section_class'=>'c-offers-current',
        'eyebrow'=>'Сезонное предложение','title_before'=>'Актуальные','title_em'=>'акции','sub'=>'','cards'=>[]];
    $pages=get_posts(['post_type'=>'page','post_status'=>'publish','posts_per_page'=>1,
        'meta_key'=>'_wp_page_template','meta_value'=>'stock.php','fields'=>'ids']);
    foreach ($pages as $page_id) {
        if ((int)$page_id===(int)$id) continue;
        $source=karpovka_visibility_raw_meta($page_id,'offers_sections');
        $sections=offers_sections_get_block_sections($source,'current');
        foreach ($sections as $candidate) {
            if (!is_array($candidate) || !empty($candidate['_kp_hidden'])) continue;
            $section=array_replace($section,$candidate);
            break 2;
        }
    }
    $section['section_id']='home-promotions';
    $section['section_class']='c-offers-current';
    $stored['home-promotions']=[$section];
    update_post_meta($id,'offers_sections',$stored);
}

// Seed before visibility states are localized for the admin editor.
add_action('admin_enqueue_scripts',function ($hook) {
    if (!in_array($hook,['post.php','post-new.php'],true)) return;
    $id=(int)($_GET['post'] ?? ($GLOBALS['post']->ID ?? 0));
    $post=$id ? get_post($id) : null;
    if ($post && current_user_can('edit_post',$id) && karpovka_is_home_builder_page($post)) karpovka_initialize_home_offers($id);
},90);
