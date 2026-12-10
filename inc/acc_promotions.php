<?php
if (!defined('ABSPATH')) exit;
function karpovka_acc_promotions_defaults() {
    return ['eyebrow'=>'Акции и предложения','title'=>'Отдыхайте с','gold'=>'выгодой',
        'text'=>'Посмотрите действующие акции и специальные предложения Карповки — выберите подходящий вариант для своего отдыха.',
        'button_text'=>'Смотреть акции','button_url'=>karpovka_template_url('stock.php','/aktsii/')];
}
function karpovka_acc_promotions_settings($id) {
    $saved=get_post_meta($id,'acc_promotions',true);
    return array_merge(karpovka_acc_promotions_defaults(),is_array($saved)?$saved:[]);
}
function karpovka_acc_promotions_box($post) {
    wp_nonce_field('karpovka_acc_promotions','acc_promotions_nonce');
    $v=karpovka_acc_promotions_settings($post->ID);
    foreach (['eyebrow'=>'Надзаголовок','title'=>'Заголовок — обычная часть','gold'=>'Заголовок — золотая часть','text'=>'Короткий текст','button_text'=>'Текст кнопки','button_url'=>'Ссылка на страницу акций'] as $key=>$label) {
        echo '<p><label><strong>'.esc_html($label).'</strong><br><textarea style="width:100%" rows="'.($key==='text'?3:1).'" name="acc_promotions['.esc_attr($key).']">'.esc_textarea($v[$key]).'</textarea></label></p>';
    }
}
add_action('save_post_page',function ($id) {
    if ((defined('DOING_AUTOSAVE')&&DOING_AUTOSAVE) || wp_is_post_revision($id) || !current_user_can('edit_post',$id)) return;
    if (!isset($_POST['acc_promotions_nonce']) || !is_string($_POST['acc_promotions_nonce']) || !wp_verify_nonce(wp_unslash($_POST['acc_promotions_nonce']),'karpovka_acc_promotions')) return;
    $raw=wp_unslash($_POST['acc_promotions'] ?? []);if(!is_array($raw))return;
    $saved=[];
    foreach (karpovka_acc_promotions_defaults() as $key=>$default) $saved[$key]=isset($raw[$key])&&is_scalar($raw[$key])?($key==='button_url'?esc_url_raw($raw[$key]):sanitize_textarea_field($raw[$key])):'';
    update_post_meta($id,'acc_promotions',$saved);
});
