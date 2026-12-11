<?php
if (!defined('ABSPATH')) exit;

/** Однократный перенос предоставленной политики; последующие правки редактора сохраняются. */
function karpovka_import_privacy_policy() {
    if (get_option('karpovka_privacy_import_20261210')) return;
    $page=get_page_by_path('confidentiality',OBJECT,'page');
    $file=get_template_directory().'/content/legal/confidentiality.html';
    if (!$page || !is_file($file)) return;
    $text=file_get_contents($file);if (!$text) return;
    $old=get_post_meta($page->ID,'legal_information',true);
    if (!metadata_exists('post',$page->ID,'_kp_privacy_before_20261210')) update_post_meta($page->ID,'_kp_privacy_before_20261210',['information'=>$old,'content'=>$page->post_content]);
    $data=is_array($old) ? $old : [];
    $data['title']='';$data['text']=wp_kses_post($text);$data['document_url']='';$data['document_label']='';
    update_post_meta($page->ID,'legal_information',wp_slash($data));
    update_option('karpovka_privacy_import_20261210',1,false);
}
add_action('admin_init',function(){if(current_user_can('manage_options'))karpovka_import_privacy_policy();},50);
add_action('template_redirect',function(){if(is_page('confidentiality'))karpovka_import_privacy_policy();},2);
