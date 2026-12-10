<?php
if ( ! defined( 'ABSPATH' ) ) exit;

function karpovka_is_legal_template( $template ) {
    return in_array( $template, [ 'legal-page.php', 'confidentiality.php', 'oferta.php', 'rules-page.php' ], true );
}

add_action( 'wp_enqueue_scripts', function () {
    if ( is_page_template( [ 'legal-page.php', 'confidentiality.php', 'oferta.php', 'rules-page.php' ] ) ) {
        wp_enqueue_style( 'karpovka-legal', get_template_directory_uri() . '/assets/css/legal-page.css', [ 'custom-style', 'amedia-custom-style' ], '1.1.0' );
    }
} );

require __DIR__ . '/legal_content_section.php';

function karpovka_legal_page_definitions() {
    return [
        'confidentiality' => [
            'template' => 'confidentiality.php',
            'title' => 'Политика обработки персональных данных',
            'subtitle' => 'Информация об обработке и защите персональных данных гостей парк-отеля «Карповка».',
            'content' => '<h2>Обработка и защита персональных данных</h2><p>Ознакомьтесь с политикой обработки персональных данных парк-отеля «Карповка». Полный текст документа доступен по ссылке ниже.</p>',
            'url' => 'https://docs.yandex.ru/view/d/bapX6EIW-evD_AE_RH0FMSPegnqahzm72s0qoIz-cKg6Q1FOWllWTUgwQQ',
            'label' => 'Открыть политику обработки персональных данных',
        ],
        'oferta' => [
            'template' => 'oferta.php',
            'title' => 'Договор оферты',
            'subtitle' => 'Условия оказания услуг проживания, аренды площадок, SPA, массажей и проката инвентаря.',
            'file' => 'oferta.html',
        ],
        'pravila' => [
            'template' => 'rules-page.php',
            'title' => 'Правила проживания',
            'subtitle' => 'Порядок бронирования, заезда и проживания в парк-отеле «Карповка».',
            'file' => 'pravila.html',
        ],
    ];
}

// Только первичное наполнение новых черновиков. Существующие страницы не меняем.
add_action( 'admin_init', function () {
    if ( ! current_user_can( 'manage_options' ) || get_option( 'karpovka_legal_pages_seed_v1' ) ) return;
    $complete = true;
    foreach ( karpovka_legal_page_definitions() as $slug => $data ) {
        if ( get_page_by_path( $slug, OBJECT, 'page' ) ) continue;
        $content = $data['content'] ?? '';
        if ( ! empty( $data['file'] ) ) {
            $file = get_template_directory() . '/content/legal/' . $data['file'];
            if ( ! is_readable( $file ) ) { $complete = false; continue; }
            $content = file_get_contents( $file );
        }
        $id = wp_insert_post( [
            'post_type' => 'page', 'post_status' => 'draft',
            'post_name' => $slug, 'post_title' => $data['title'],
            'post_content' => wp_slash( wp_kses_post( $content ) ),
            'meta_input' => [
                '_wp_page_template' => $data['template'],
                'hero_eyebrow' => 'Информация для гостей',
                'hero_title' => $data['title'],
                'hero_subtitle' => $data['subtitle'],
                'legal_document_url' => $data['url'] ?? '',
                'legal_document_label' => $data['label'] ?? '',
            ],
        ], true );
        if ( is_wp_error( $id ) || ! $id ) $complete = false;
    }
    if ( $complete ) update_option( 'karpovka_legal_pages_seed_v1', 1, false );
} );

// Обновляем только страницы прежнего общего шаблона, не затрагивая их содержимое.
add_action( 'admin_init', function () {
    if ( ! current_user_can( 'manage_options' ) ) return;
    foreach ( karpovka_legal_page_definitions() as $slug => $data ) {
        $page = get_page_by_path( $slug, OBJECT, 'page' );
        if ( $page && 'legal-page.php' === get_page_template_slug( $page->ID ) ) {
            update_post_meta( $page->ID, '_wp_page_template', $data['template'] );
        }
    }
} );

add_filter( 'theme_page_templates', function ( $templates ) {
    unset( $templates['legal-page.php'] );
    return $templates;
} );
