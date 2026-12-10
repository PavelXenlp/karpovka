<?php
if ( ! defined( 'ABSPATH' ) ) exit;

function karpovka_legal_hero_box( $post ) {
    wp_nonce_field( 'hero_section_nonce', 'hero_section_nonce_field' );
    $fields = [
        'hero_eyebrow' => 'Надзаголовок',
        'hero_title' => 'Заголовок',
        'hero_gold' => 'Выделенная часть заголовка',
        'hero_subtitle' => 'Подзаголовок',
    ];
    echo '<div class="hero-fields">';
    foreach ( $fields as $key => $label ) {
        echo '<p><label for="' . esc_attr( $key ) . '"><b>' . esc_html( $label ) . '</b></label><br>';
        if ( 'hero_subtitle' === $key ) {
            echo '<textarea class="widefat" rows="3" id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '">' . esc_textarea( get_post_meta( $post->ID, $key, true ) ) . '</textarea>';
        } else {
            echo '<input class="widefat" type="text" id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '" value="' . esc_attr( get_post_meta( $post->ID, $key, true ) ) . '">';
        }
        echo '</p>';
    }
    echo '<p><b>Фоновое изображение</b><input type="hidden" name="hero_photo" data-kp-media value="' . esc_attr( get_post_meta( $post->ID, 'hero_photo', true ) ) . '"></p></div>';
}

function karpovka_get_legal_information( $post_id ) {
    $data = get_post_meta( $post_id, 'legal_information', true );
    if ( is_array( $data ) ) return array_merge( [ 'title' => '', 'text' => '', 'document_url' => '', 'document_label' => '' ], $data );
    // Сохраняем доступ к уже заполненным текстам и ссылкам старой версии шаблона.
    return [
        'title' => '',
        'text' => (string) get_post_field( 'post_content', $post_id ),
        'document_url' => get_post_meta( $post_id, 'legal_document_url', true ),
        'document_label' => get_post_meta( $post_id, 'legal_document_label', true ),
    ];
}

function karpovka_legal_information_box( $post ) {
    $data = karpovka_get_legal_information( $post->ID );
    wp_nonce_field( 'karpovka_legal_information_save', 'karpovka_legal_information_nonce' );
    ?>
    <p><label for="legal-information-title"><b>Заголовок секции (необязательно)</b></label><input class="widefat" id="legal-information-title" name="legal_information[title]" value="<?php echo esc_attr( $data['title'] ); ?>"></p>
    <p><b>Основной текст</b></p>
    <?php wp_editor( $data['text'], 'karpovka_legal_text', [ 'textarea_name' => 'legal_information[text]', 'textarea_rows' => 22, 'media_buttons' => true, 'tinymce' => [ 'toolbar1' => 'formatselect,bold,italic,bullist,numlist,link,unlink,undo,redo', 'block_formats' => 'Абзац=p;Заголовок раздела=h2;Подраздел=h3' ], 'quicktags' => true ] ); ?>
    <p class="description">Можно использовать абзацы, заголовки, списки и ссылки. Ранее заполненный текст уже показан в этом поле.</p>
    <p><label for="legal-information-url"><b>Ссылка на документ</b></label><input class="widefat" type="url" id="legal-information-url" name="legal_information[document_url]" value="<?php echo esc_attr( $data['document_url'] ); ?>"></p>
    <p><label for="legal-information-label"><b>Текст кнопки документа</b></label><input class="widefat" id="legal-information-label" name="legal_information[document_label]" value="<?php echo esc_attr( $data['document_label'] ); ?>"></p>
    <?php
}

function karpovka_legal_rules_box( $post ) {
    echo '<p class="description">Введите текст правил. Для оформления разделов используйте заголовки H2, для подразделов — H3.</p>';
    karpovka_legal_information_box( $post );
}

add_action( 'save_post_page', function ( $post_id ) {
    if ( ! isset( $_POST['karpovka_legal_information_nonce'], $_POST['legal_information'] ) || ! wp_verify_nonce( $_POST['karpovka_legal_information_nonce'], 'karpovka_legal_information_save' ) ) return;
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
    if ( ! current_user_can( 'edit_post', $post_id ) || ! karpovka_is_legal_template( get_page_template_slug( $post_id ) ) ) return;
    $raw = wp_unslash( $_POST['legal_information'] );
    if ( ! is_array( $raw ) ) return;
    update_post_meta( $post_id, 'legal_information', [
        'title' => sanitize_text_field( $raw['title'] ?? '' ),
        'text' => wp_kses_post( $raw['text'] ?? '' ),
        'document_url' => esc_url_raw( $raw['document_url'] ?? '' ),
        'document_label' => sanitize_text_field( $raw['document_label'] ?? '' ),
    ] );
} );

add_filter( 'use_block_editor_for_post', function ( $use, $post ) {
    return karpovka_is_legal_template( get_page_template_slug( $post->ID ) ) ? false : $use;
}, 20, 2 );

add_action( 'add_meta_boxes_page', function ( $post ) {
    if ( karpovka_is_legal_template( get_page_template_slug( $post->ID ) ) ) remove_meta_box( 'postdivrich', 'page', 'normal' );
}, 120 );
