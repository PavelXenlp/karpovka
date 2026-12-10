<?php
/** Однократный перенос клиентского содержимого. Исходные поля хранятся в резервной копии. */
if (!defined('ABSPATH')) exit;

function karpovka_client_content_backup($id) {
    $key = '_karpovka_before_content_update_20261105';
    if (!metadata_exists('post', $id, $key)) {
        $snapshot = [];
        foreach (get_post_meta($id) as $name => $values) {
            if ($name !== $key) $snapshot[$name] = get_post_meta($id, $name, true);
        }
        update_post_meta($id, $key, $snapshot);
    }
    return metadata_exists('post', $id, $key);
}

function karpovka_content_kind($value) {
    $text = is_array($value) ? implode(' ', array_map('karpovka_content_search_text', $value)) : (string) $value;
    if (preg_match('/финск|саун|finnish/iu', $text)) return 'sauna';
    if (preg_match('/хам[м]?ам|hammam/iu', $text)) return 'hammam';
    return '';
}

function karpovka_content_search_text($value) {
    return is_array($value) ? implode(' ', array_map('karpovka_content_search_text', $value)) : (string) $value;
}

function karpovka_append_content($existing, $incoming) {
    $result = is_array($existing) ? array_values($existing) : [];
    foreach ($incoming as $item) {
        if (!in_array($item, $result, true)) $result[] = $item;
    }
    return $result;
}

function karpovka_place_content_section($id, $section, $after) {
    $registry = karpovka_get_builder_registry(get_post($id));
    if (!$registry) return;
    $order = array_values(array_diff(karpovka_get_page_layout($id, $registry), [$section]));
    $position = array_search($after, $order, true);
    array_splice($order, $position === false ? count($order) : $position + 1, 0, [$section]);
    update_post_meta($id, '_karpovka_section_order', $order);
    $hidden = get_post_meta($id, '_karpovka_hidden_sections', true);
    if (is_array($hidden)) update_post_meta($id, '_karpovka_hidden_sections', array_values(array_diff($hidden, [$section])));
}

function karpovka_transfer_bath_content($bath_id, $spa_id) {
    $marker = '_karpovka_bath_split_20261105';
    if (get_post_meta($bath_id, $marker, true)) return;
    if (!karpovka_client_content_backup($bath_id) || !karpovka_client_content_backup($spa_id)) return;
    // Переносим актуальные сохранённые поля, а не демонстрационный контент темы.
    $lists = [
        'bath_details' => 'items', 'bath_types' => 'cards',
        'spa_price_rows' => null, 'spa_price_cards' => null,
        'spa_gallery_items' => null, 'spa_reviews_items' => null, 'spa_faq' => 'items',
    ];
    foreach ($lists as $key => $nested) {
        $source = get_post_meta($bath_id, $key, true);
        if (!is_array($source)) continue;
        $items = $nested ? ($source[$nested] ?? []) : $source;
        $keep = []; $move = [];
        foreach ($items as $item) {
            $kind = karpovka_content_kind($item);
            if (!$kind) $keep[] = $item;
            elseif ($kind === 'sauna') {
                if ($key === 'bath_details' && empty($item['section_id'])) $item['section_id'] = 'finnish';
                $move[] = $item;
            }
        }
        if ($move) {
            if ($key === 'bath_types') {
                $target_key = 'stories';
                $target = get_post_meta($spa_id, $target_key, true);
                $target = is_array($target) ? $target : [];
                $slides = [];
                $sauna_anchor = 'finnish';
                $details = get_post_meta($spa_id, 'bath_details', true);
                foreach ($details['items'] ?? [] as $detail) {
                    if (karpovka_content_kind($detail) === 'sauna' && !empty($detail['section_id'])) { $sauna_anchor = $detail['section_id']; break; }
                }
                foreach ($move as $card) $slides[] = [
                    'img' => $card['card_image'] ?? '', 'img_alt' => $card['card_title'] ?? '',
                    'title' => $card['card_title'] ?? 'Финская сауна',
                    'link' => '#' . $sauna_anchor, 'more_text' => 'Подробнее',
                ];
                $target['slides'] = karpovka_append_content($target['slides'] ?? [], $slides);
                update_post_meta($spa_id, $target_key, $target);
                if (get_post_meta($spa_id, $target_key, true) !== $target) return;
            } else {
                $target = get_post_meta($spa_id, $key, true);
                if ($nested) {
                    $target = is_array($target) ? $target : [];
                    $target[$nested] = karpovka_append_content($target[$nested] ?? [], $move);
                } else $target = karpovka_append_content($target, $move);
                update_post_meta($spa_id, $key, $target);
                if (get_post_meta($spa_id, $key, true) !== $target) return;
            }
        }
        if ($nested) { $source[$nested] = $keep; } else $source = $keep;
        update_post_meta($bath_id, $key, $source);
    }
    update_post_meta($bath_id, 'hero_subtitle', 'Баня в сосновом лесу на берегу Карпова пруда — время для тепла, спокойствия и отдыха.');
    $types = get_post_meta($bath_id, 'bath_types', true);
    if (is_array($types)) {
        $types['subtitle'] = 'Баня и отдых после парной — выберите подходящий формат.';
        update_post_meta($bath_id, 'bath_types', $types);
    }
    update_post_meta($bath_id, 'spa_reviews_subtitle', 'Впечатления гостей о бане в Карповке');
    karpovka_place_content_section($spa_id, 'sauna', 'pools');
    update_post_meta($bath_id, $marker, 1);
}

add_action('admin_init', function () {
    if (!current_user_can('manage_options')) return;
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET' || wp_doing_ajax()) return;
    $find = static function ($template) {
        return get_posts(['post_type'=>'page', 'post_status'=>['publish','draft','private','pending','future'],
            'posts_per_page'=>-1, 'meta_key'=>'_wp_page_template', 'meta_value'=>$template, 'fields'=>'ids']);
    };
    $spas = $find('spa-page.php');
    if (count($spas) === 1) foreach ($find('bath-page.php') as $id) karpovka_transfer_bath_content($id, $spas[0]);
    foreach ($find('gift-page.php') as $id) {
        if (get_post_meta($id, '_karpovka_certificate_page_20261105', true)) continue;
        if (!karpovka_client_content_backup($id)) continue;
        foreach ([
            'hero_subtitle'=>'Выберите оформление, сумму и пожелание — создайте личный подарок для отдыха в Карповке.',
            'hero_btn1_text'=>'Создать сертификат', 'hero_btn1_link'=>'#gift-one', 'hero_btn2_text'=>'Оформить заявку',
        ] as $key => $value) update_post_meta($id, $key, $value);
        $faq = get_post_meta($id, 'spa_faq', true);
        $faq = is_array($faq) ? $faq : [];
        $faq = array_merge($faq, [
            'eyebrow'=>'Перед оформлением', 'title'=>'О подарочных', 'gold_text'=>'сертификатах', 'section_id'=>'faq',
            'subtitle'=>'Как выбрать оформление и оставить заявку',
            'items'=>[
                ['question'=>'Как создать подарочный сертификат?', 'answer'=>'Выберите фон, укажите сумму и добавьте пожелание. В предпросмотре сразу появится ваш вариант. Затем заполните контактные данные и нажмите «Оформить сертификат».'],
                ['question'=>'Можно ли указать свою сумму?', 'answer'=>'Да. Выберите один из предложенных номиналов или введите сумму в поле «Или своя сумма». Допустимый диапазон указан под полем.'],
                ['question'=>'Можно ли написать своё поздравление?', 'answer'=>'Да, можно выбрать готовое пожелание и отредактировать его либо написать свой текст длиной до 350 символов. Поля «Кому» и «От кого» заполняются по желанию.'],
                ['question'=>'Что происходит после оформления заявки?', 'answer'=>'Заявка поступит администратору. Он свяжется с вами выбранным способом, уточнит детали и расскажет, как оплатить и получить сертификат.'],
                ['question'=>'Как узнать срок действия и условия использования?', 'answer'=>'Перед оплатой уточните у администратора срок действия сертификата, доступные услуги и порядок бронирования. Условия будут согласованы при оформлении.'],
            ],
        ]);
        update_post_meta($id, 'spa_faq', $faq);
        if (!metadata_exists('post', $id, 'kp_faq_help')) {
            $phone = get_post_meta($id, 'hero_phone', true) ?: '+79127813933';
            $email = get_post_meta($id, 'hero_email', true) ?: 'karpovka59ru@yandex.ru';
            update_post_meta($id, 'kp_faq_help', [
                'eyebrow'=>'Поможем с выбором', 'title'=>'Подарок с <em>личным вниманием</em>',
                'lead'=>'Подскажем, как оформить сертификат и согласовать все детали подарка.',
                'phone_label'=>'Позвонить', 'phone_value'=>$phone, 'phone_url'=>'tel:'.preg_replace('/[^+0-9]/', '', $phone),
                'tg_label'=>'Написать в Telegram', 'tg_value'=>'Карповка', 'tg_url'=>get_post_meta($id, 'hero_tg', true) ?: 'https://t.me/karpovka59',
                'email_label'=>'Электронная почта', 'email_value'=>$email, 'email_url'=>'mailto:'.$email,
            ]);
        }
        update_post_meta($id, '_karpovka_certificate_page_20261105', 1);
    }
    $loyalty = $find('loyalty-program.php');
    if (count($loyalty) === 1) foreach ($find('gift-page.php') as $id) {
        if (get_post_meta($id, '_karpovka_uds_moved_20261105', true)) continue;
        $card = get_post_meta($id, 'kp_gift_two', true);
        if (!is_array($card) || !$card) continue;
        if (!karpovka_client_content_backup($id) || !karpovka_client_content_backup($loyalty[0])) continue;
        update_post_meta($loyalty[0], 'kp_gift_two', $card);
        if (get_post_meta($loyalty[0], 'kp_gift_two', true) !== $card) continue;
        karpovka_place_content_section($loyalty[0], 'gift_two', 'loyalty_one');
        update_post_meta($id, '_karpovka_uds_moved_20261105', 1);
    }
}, 30);
