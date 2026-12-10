<?php
if (!defined('ABSPATH')) exit;

function karpovka_get_gazebo_details( $id ) {
    if ( metadata_exists('post', $id, 'gazebo_details') ) {
        $saved = get_post_meta($id, 'gazebo_details', true);
        $details = is_array($saved) ? $saved : ['items'=>[]];
    } else {
        $legacy = get_post_meta($id, 'bath_details', true);
        $details = is_array($legacy) ? $legacy : ['items'=>[]];
    }
    // Старые записи могли быть сохранены без якоря секции.
    $position = 0;
    foreach ( $details['items'] ?? [] as $key => $item ) {
        if ( empty($item['title']) && empty($item['eyebrow']) ) continue;
        ++$position;
        if ( trim($item['section_id'] ?? '') === '' ) {
            $details['items'][$key]['section_id'] = $position === 1 ? 'forest-gazebo' : ($position === 2 ? 'large-gazebo' : 'gazebo-' . $position);
        }
    }
    return $details;
}

function karpovka_gazebo_details_box( $post ) {
    ob_start();
    bath_details_mb_callback($post);
    $html = ob_get_clean();
    echo '<input type="hidden" name="gazebo_details[present]" value="1">';
    echo str_replace(['bath_details[','+ Добавить секцию бани','Характеристики (фичи)'], ['gazebo_details[','+ Добавить беседку','Характеристики'], $html);
}

add_action('wp_enqueue_scripts', function () {
    if ( is_page_template('gazebos.php') ) wp_enqueue_script('karpovka-gazebo-gallery', get_template_directory_uri().'/assets/js/gazebo-gallery.js', [], karpovka_asset_version(get_template_directory().'/assets/js/gazebo-gallery.js'), true);
});

function karpovka_gazebos_initial_data() {
    $forest='https://static.tildacdn.com/tild3864-3738-4663-b561-313262373335/photo.jpg';
    $large='https://static.tildacdn.com/tild3537-6338-4261-a231-326538626538/photo_2025-08-11_163.jpeg';
    return [
        'hero_eyebrow'=>'Встречи на природе','hero_title'=>'Беседки','hero_gold'=>'в Карповке',
        'hero_subtitle'=>'Для семейного вечера, встречи с друзьями и праздника большой компанией. Две беседки с оборудованными мангальными зонами.',
        'hero_photo'=>$large,'hero_btn1_text'=>'Выбрать беседку','hero_btn1_link'=>'#forest-gazebo','hero_btn2_text'=>'Уточнить даты',
        'gazebo_details'=>['items'=>[
            ['eyebrow'=>'Для уютных встреч','title'=>'Лесная','gold_text'=>'беседка','section_id'=>'forest-gazebo','direction'=>'normal',
             'subtitle'=>'Тёплое пространство для компании до 30 гостей.',
             'text'=>"Отопление, электричество, вода и санузел. Столы, стулья и кожаные диваны.\n\nПосуда и столовые приборы, холодильник, микроволновая печь, термопот, варочная панель, Wi-Fi и телевизор. Мангальная зона с шампурами и решётками.",
             'gallery'=>[
                ['img'=>$forest,'alt'=>'Лесная беседка Карповки'],
                ['img'=>'https://static.tildacdn.com/tild3537-3838-4362-b230-346635336162/IMG_9456.JPG','alt'=>'Лесная беседка'],
                ['img'=>'https://static.tildacdn.com/tild6637-3633-4631-b830-393633353461/IMG_2612.jpg','alt'=>'Лесная беседка'],
                ['img'=>'https://static.tildacdn.com/tild3637-3136-4236-a333-656164616566/IMG_2590.jpg','alt'=>'Лесная беседка'],
                ['img'=>'https://static.tildacdn.com/tild3233-6231-4364-b438-646630643761/IMG_2593.jpg','alt'=>'Лесная беседка'],
             ],
             'features'=>[]],
            ['eyebrow'=>'Для больших событий','title'=>'Большая','gold_text'=>'беседка','section_id'=>'large-gazebo','direction'=>'reversed',
             'subtitle'=>'Просторная беседка для праздника и отдыха на свежем воздухе.',
             'text'=>"Электричество и освещение, раковина с водой, Wi-Fi. Мангальная зона с шампурами и решётками.\n\nНа старом сайте указаны разные значения вместимости — 100 и 130 человек. Подходящую рассадку и допустимое количество гостей уточните у администратора до бронирования.",
             'gallery'=>[['img'=>$large,'alt'=>'Большая беседка Карповки']],
             'features'=>[]],
        ]],
        'contacts_section'=>['eyebrow'=>'Планируйте отдых','title'=>'Забронировать беседку','section_id'=>'contacts','address'=>'Пермский край, Карагайский район, деревня Карповка',
            'phones'=>[['label'=>'+7 (985) 020-02-03','href'=>'tel:+79850200203'],['label'=>'+7 (912) 781-39-33','href'=>'tel:+79127813933']],
            'email'=>'karpovka59ru@yandex.ru','form_title'=>'Уточнить свободную дату','form_sub'=>'Оставьте контакты — поможем выбрать беседку и уточним условия аренды.','form_btn'=>'Перезвоните мне'],
    ];
}

// Однократное начальное заполнение: существующие поля не перезаписываются.
add_action('admin_init',function(){
    if(!current_user_can('manage_options')) return;
    $page=get_page_by_path('besedka',OBJECT,'page');
    if(!$page){
        $id=wp_insert_post(['post_type'=>'page','post_status'=>'draft','post_title'=>'Беседки','post_name'=>'besedka','meta_input'=>['_wp_page_template'=>'gazebos.php']],true);
        if(is_wp_error($id)||!$id)return;
    }else{
        $id=$page->ID;
        $template=get_page_template_slug($id);
        if($template&&!in_array($template,['default','gazebos.php'],true))return;
        if('gazebos.php'!==$template)update_post_meta($id,'_wp_page_template','gazebos.php');
    }
    if(get_post_meta($id,'_karpovka_gazebos_seed_v1',true))return;
    foreach(karpovka_gazebos_initial_data() as $key=>$value){
        if ('gazebo_details' === $key && metadata_exists('post',$id,'bath_details')) continue;
        if(!metadata_exists('post',$id,$key))update_post_meta($id,$key,$value);
    }
    update_post_meta($id,'_karpovka_gazebos_seed_v1','1');
});

