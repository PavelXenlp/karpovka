<?php
if (!defined('ABSPATH')) exit;

function karpovka_social_defaults() {
    return ['phone'=>'+79127813933','email'=>'karpovka59ru@yandex.ru','vk'=>'https://vk.com/baza_otdyha_spa_perm',
        'tg'=>'https://t.me/karpovka59','max'=>'https://max.ru/u/f9LHodD0cOLky2HY6T-9YIDKnw33psGUz3hYVqDW-16bfVCshVdfqjH5QUw'];
}

function karpovka_hero_social_links($id, $legacy = null) {
    $links = karpovka_social_defaults();
    if (is_array($legacy)) {
        foreach ($legacy as $row) {
            if (!is_array($row) || empty($row['href']) || !is_string($row['href'])) continue;
            $href = $row['href'];
            $type = str_starts_with($href,'tel:') ? 'phone' : (str_starts_with($href,'mailto:') ? 'email' : '');
            if (!$type && preg_match('/vk\.(com|ru)/i',$href)) $type='vk';
            if (!$type && preg_match('/t\.me|telegram/i',$href)) $type='tg';
            if (!$type && preg_match('/max\.ru/i',$href)) $type='max';
            if ($type) $links[$type]=$href;
        }
    }
    foreach ($links as $key=>$default) {
        $value = get_post_meta($id,'hero_'.$key,true);
        if (is_string($value) && trim($value) !== '') $links[$key]=$value;
    }
    return $links;
}

function karpovka_social_links_html($links = [], $class = '') {
    $defaults = karpovka_social_defaults();
    $labels = ['phone'=>'Телефон','email'=>'Электронная почта','vk'=>'ВКонтакте','tg'=>'Telegram','max'=>'MAX'];
    $out = '<div class="socials '.esc_attr($class).'">';
    foreach ($defaults as $type=>$default) {
        $value = isset($links[$type]) && is_string($links[$type]) && trim($links[$type])!=='' ? trim($links[$type]) : $default;
        if ($type==='phone') $value='tel:'.(str_starts_with($value,'tel:') ? substr($value,4) : $value);
        elseif ($type==='email') $value=str_starts_with($value,'mailto:')?$value:'mailto:'.$value;
        else {
            $scheme=parse_url($value,PHP_URL_SCHEME);
            if (!in_array($scheme,['http','https'],true)) $value=$default;
        }
        $external = !in_array($type,['phone','email'],true);
        $icon = $type === 'email' ? 'email' : $type;
        $out.='<a class="social social--'.esc_attr($type).'" href="'.esc_url($value).'" aria-label="'.esc_attr($labels[$type]).'"'.($external?' target="_blank" rel="noopener"':'').'>';
        if ($type==='max') {
            // Контур официального знака встроен: отдельный SVG-файл не загружается.
            $out.='<svg class="social__icon" viewBox="0 0 100 100" fill="currentColor" aria-hidden="true"><path transform="translate(22 22) scale(.56)" fill-rule="evenodd" d="M139.285714 50A89.285714 89.285714 0 1 0 -39.285714 50A89.285714 89.285714 0 1 0 139.285714 50Z M50.7571 .261719C78.2929 .261719 99.8857 22.5974 99.8857 50.1474C99.8857 77.6974 77.6071 99.4903 51.0214 99.4903C41.5857 99.4903 37.0143 98.1617 29.65 92.9474C29.1429 92.5903 28.45 92.6831 28.0214 93.1403C22.3571 99.1831 7.85 103.426 7.18571 95.176C7.18571 80.7903 0 71.4474 0 49.876C0 21.5546 23.2214 .261719 50.7571 .261719ZM51.5286 24.8117C38.4643 24.126 28.2643 33.1974 26.0143 47.3831C24.15 59.1332 27.45 73.4546 30.2786 74.176C31.4786 74.4832 34.3571 72.276 36.4571 70.2974C36.85 69.926 37.45 69.8617 37.9071 70.1474C41.1786 72.1474 44.8786 73.6474 48.9571 73.8617C62.3714 74.5617 74.2571 64.0617 74.9643 50.6474C75.6643 37.2331 64.9429 25.5046 51.5286 24.8046V24.8117Z"/></svg>';
        } else $out.='<svg class="social__icon" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><use href="#icon-'.esc_attr($icon).'"/></svg>';
        $out.='</a>';
    }
    return $out.'</div>';
}

function karpovka_house_socials_box($post) {
    wp_nonce_field('karpovka_house_socials','karpovka_house_socials_nonce');
    $v=karpovka_hero_social_links($post->ID);
    foreach (['phone'=>'Телефон','email'=>'Почта','vk'=>'ВКонтакте','tg'=>'Telegram','max'=>'MAX'] as $key=>$label) {
        echo '<p><label>'.esc_html($label).'<br><input class="widefat" type="text" name="hero_'.$key.'" value="'.esc_attr($v[$key]).'"></label></p>';
    }
}
add_action('add_meta_boxes_karpovka_house',static function () {
    add_meta_box('karpovka_house_socials','Социальные ссылки в hero','karpovka_house_socials_box','karpovka_house','normal','default');
});
add_action('save_post_karpovka_house',static function ($id) {
    if (!isset($_POST['karpovka_house_socials_nonce']) || !is_string($_POST['karpovka_house_socials_nonce']) ||
        !wp_verify_nonce(wp_unslash($_POST['karpovka_house_socials_nonce']),'karpovka_house_socials') ||
        (defined('DOING_AUTOSAVE')&&DOING_AUTOSAVE) || !current_user_can('edit_post',$id)) return;
    foreach (karpovka_social_defaults() as $key=>$default) if (isset($_POST['hero_'.$key]) && is_string($_POST['hero_'.$key])) {
        $value=wp_unslash($_POST['hero_'.$key]);
        update_post_meta($id,'hero_'.$key,in_array($key,['phone','email'],true)?sanitize_text_field($value):esc_url_raw($value,['https','http']));
    }
});
