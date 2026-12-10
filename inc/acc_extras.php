<?php
if ( ! defined( 'ABSPATH' ) ) exit;

function karpovka_acc_extras_defaults() {
    $spa = get_page_by_path( 'spa', OBJECT, 'page' );
    $pool = $spa ? get_post_meta( $spa->ID, 'spa_detail_id', true ) : '';
    return [
        'eyebrow' => 'Дополнительно к проживанию', 'title' => 'Дополните', 'gold' => 'проживание',
        'subtitle' => 'Забронировать удобнее всего сразу вместе с домом или номером — на выходные время разбирают быстро',
        'background' => get_template_directory_uri() . '/assets/img/imgs/matthew-mcbrayer-mO-.jpg.jpeg',
        'note' => 'Шезлонги у воды, детский игровой комплекс и зимняя горка — бесплатно для всех гостей. Цены действуют на момент публикации, актуальные уточняйте на ресепшене.',
        'cards' => [
            [ 'title'=>'СПА-центр', 'price'=>'от 450 ₽ / час', 'text'=>'Четыре бассейна, сауны, хамам, массаж и СПА-программы.', 'url'=>home_url('/spa/'), 'link_text'=>'Подробнее' ],
            [ 'title'=>'Бассейны', 'price'=>'по предварительной записи', 'text'=>'Бассейны и водная зона SPA-центра: фотографии, условия посещения и стоимость.', 'url'=>home_url('/spa/') . '#' . rawurlencode($pool ?: 'pool'), 'link_text'=>'Подробнее' ],
            [ 'title'=>'Банный комплекс', 'price'=>'от 2500 ₽ / час', 'text'=>'Русская баня на дровах. Отделение до 8 человек — от 2500 ₽ за час, вся баня до 16 человек — 5000 ₽.', 'url'=>home_url('/bannyy-kompleks/'), 'link_text'=>'Подробнее' ],
            [ 'title'=>'Беседки под событие', 'price'=>'от 25 000 ₽ / аренда', 'text'=>'Лесная и Большая беседки для семейных встреч, отдыха с друзьями и праздников. Оборудование и условия аренды — на странице беседок.', 'url'=>home_url('/besedka/'), 'link_text'=>'Подробнее' ],
            [ 'title'=>'Рыбалка и прокат', 'price'=>'от 150 ₽ / час', 'text'=>'Рыбалка на пруду и сезонный прокат для отдыха на свежем воздухе. Актуальные цены уточняйте у администратора.', 'url'=>home_url('/fishing/'), 'link_text'=>'Подробнее' ],
            [ 'title'=>'Мероприятия', 'price'=>'по запросу', 'text'=>'Свадьбы, банкеты, корпоративы и ретриты. Смету считаем под задачу.', 'url'=>home_url('/meropriyatiya/'), 'link_text'=>'Подробнее' ],
            [ 'title'=>'Бонусы за проживание', 'price'=>'бесплатно', 'text'=>'1000 приветственных бонусов при регистрации, 1 бонус = 1 рубль. Начисление и списание — по условиям программы.', 'url'=>home_url('/programma-loyalnosti/'), 'link_text'=>'Подробнее' ],
        ],
    ];
}

function karpovka_get_acc_extras( $id ) {
    $saved = get_post_meta( $id, 'acc_extras', true );
    return is_array( $saved ) ? array_replace( karpovka_acc_extras_defaults(), $saved ) : karpovka_acc_extras_defaults();
}

function karpovka_acc_extra_card_fields( $card, $index ) {
    $base = 'acc_extras[cards][' . $index . ']'; ?>
    <div class="kp-repeater__item" data-kp-repeater-item>
        <header class="kp-repeater__item-head"><strong data-kp-item-summary><?php echo esc_html( $card['title'] ?? 'Дополнительная услуга' ); ?></strong><span class="kp-repeater__actions"><button type="button" class="button" data-kp-item-up>↑</button><button type="button" class="button" data-kp-item-down>↓</button><button type="button" class="button" data-kp-item-delete>Удалить</button></span></header>
        <?php foreach ( [ 'title'=>'Название', 'price'=>'Цена / подпись', 'url'=>'Ссылка', 'link_text'=>'Текст ссылки' ] as $key=>$label ) : ?>
            <p><label><b><?php echo esc_html($label); ?></b><input class="widefat" type="<?php echo 'url' === $key ? 'url' : 'text'; ?>" name="<?php echo esc_attr($base.'['.$key.']'); ?>" value="<?php echo esc_attr($card[$key] ?? ''); ?>"></label></p>
        <?php endforeach; ?>
        <p><label><b>Описание</b><textarea class="widefat" name="<?php echo esc_attr($base.'[text]'); ?>" rows="3"><?php echo esc_textarea($card['text'] ?? ''); ?></textarea></label></p>
    </div>
<?php }

function karpovka_acc_extras_box( $post ) {
    $data = karpovka_get_acc_extras( $post->ID );
    wp_nonce_field( 'karpovka_acc_extras_save', 'karpovka_acc_extras_nonce' ); ?>
    <div class="kp-fields">
        <?php foreach ( [ 'eyebrow'=>'Надзаголовок', 'title'=>'Заголовок — обычная часть', 'gold'=>'Заголовок — золотая часть', 'subtitle'=>'Подзаголовок', 'note'=>'Примечание под карточками' ] as $key=>$label ) : ?>
            <p><label><b><?php echo esc_html($label); ?></b><textarea class="widefat" rows="2" name="acc_extras[<?php echo esc_attr($key); ?>]"><?php echo esc_textarea($data[$key]); ?></textarea></label></p>
        <?php endforeach; ?>
        <p><b>Фоновая фотография</b><input type="hidden" name="acc_extras[background]" data-kp-media value="<?php echo esc_attr($data['background']); ?>"></p>
        <div data-kp-repeater data-kp-repeater-name="acc_extras[cards]" data-kp-next="<?php echo count($data['cards']); ?>">
            <div class="kp-repeater__head"><strong>Дополнительные услуги</strong><button type="button" class="button" data-kp-repeater-add>Добавить услугу</button></div>
            <div data-kp-repeater-list><?php foreach ( $data['cards'] as $index=>$card ) karpovka_acc_extra_card_fields($card,$index); ?></div>
            <template data-kp-repeater-template><?php karpovka_acc_extra_card_fields([], '__INDEX__'); ?></template>
        </div>
    </div>
<?php }

add_action( 'save_post_page', function ( $id ) {
    if ( ! isset($_POST['karpovka_acc_extras_nonce'], $_POST['acc_extras']) || ! wp_verify_nonce($_POST['karpovka_acc_extras_nonce'], 'karpovka_acc_extras_save') ) return;
    if ( (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || ! current_user_can('edit_post',$id) ) return;
    $raw = wp_unslash($_POST['acc_extras']);
    if ( ! is_array($raw) ) return;
    $data = [];
    foreach ( ['eyebrow','title','gold','subtitle','note'] as $key ) $data[$key] = sanitize_textarea_field($raw[$key] ?? '');
    $data['background'] = esc_url_raw($raw['background'] ?? '');
    $data['cards'] = [];
    foreach ( (array)($raw['cards'] ?? []) as $card ) {
        if ( ! is_array($card) || '' === trim($card['title'] ?? '') ) continue;
        $data['cards'][] = [ 'title'=>sanitize_text_field($card['title']), 'price'=>sanitize_text_field($card['price'] ?? ''), 'text'=>sanitize_textarea_field($card['text'] ?? ''), 'url'=>esc_url_raw($card['url'] ?? ''), 'link_text'=>sanitize_text_field($card['link_text'] ?? '') ];
    }
    update_post_meta($id,'acc_extras',$data);
} );
