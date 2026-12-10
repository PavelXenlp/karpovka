<?php
/** Условия UDS со старого сайта. Однократное заполнение редактируемых полей. */
if (!defined('ABSPATH')) exit;

function karpovka_uds_activation_url() {
    return 'https://karpovka59.uds.app/c/join?ref=zngv7960';
}

function karpovka_loyalty_current_defaults() {
    return [
        'eyebrow'=>'Программа лояльности', 'title'=>'Бонусная карта', 'title_gold'=>'Карповки',
        'subtitle'=>'Активируйте карту UDS и получите 1000 приветственных баллов.',
        'lead'=>'Копите бонусы за отдых в Карповке. Чем больше общая сумма ваших оплат, тем выше статус и кешбэк.',
        'cash_num'=>'3–10%', 'cash_bold'=>'кешбэк баллами', 'cash_small'=>'1 балл = 1 рубль',
        'items'=>[
            ['num'=>'01','title'=>'1000 баллов в подарок','desc'=>'Получите приветственные баллы при подключении к программе.'],
            ['num'=>'02','title'=>'Оплата баллами до 20%','desc'=>'Доля оплаты бонусами зависит от вашего статуса в программе лояльности.'],
            ['num'=>'03','title'=>'Накопительная система','desc'=>'Кешбэк растёт от 3% до 10% по мере увеличения суммы оплат.'],
            ['num'=>'04','title'=>'Условия использования','desc'=>'Баллы не списываются на акции, подарочные сертификаты и абонементы. На покупки в минимаркете, оплату в кафе и предоплату за проживание баллы не начисляются и не списываются.'],
        ],
        'button_text'=>'Активировать бонусную карту', 'button_url'=>karpovka_uds_activation_url(),
    ];
}

function karpovka_apply_loyalty_update($id) {
    $marker='_karpovka_loyalty_content_20261116_v1';
    if (get_post_meta($id,$marker,true)) return;
    if (!in_array(get_page_template_slug($id),['accommodation.php','stock.php'],true)) return;
    $old=get_post_meta($id,'offers_loyalty',true);
    $saved=is_array($old)?$old:[];
    $next=array_replace($saved,karpovka_loyalty_current_defaults());
    $next['section_id']=($saved['section_id'] ?? '') ?: 'loyalty';
    if (!metadata_exists('post',$id,$marker.'_backup')) update_post_meta($id,$marker.'_backup',[
        'exists'=>metadata_exists('post',$id,'offers_loyalty'),'value'=>$old,
    ]);
    if (!metadata_exists('post',$id,$marker.'_backup')) return;
    update_post_meta($id,'offers_loyalty',$next);
    if (get_post_meta($id,'offers_loyalty',true)===$next) update_post_meta($id,$marker,1);
}

add_action('admin_init',function () {
    if (!current_user_can('manage_options') || wp_doing_ajax() || ($_SERVER['REQUEST_METHOD'] ?? 'GET')!=='GET') return;
    foreach (get_posts(['post_type'=>'page','post_status'=>['publish','draft','private'],'posts_per_page'=>-1,'fields'=>'ids']) as $id) karpovka_apply_loyalty_update($id);
});
