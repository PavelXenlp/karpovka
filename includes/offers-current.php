<?php

$wanted = isset($GLOBALS['offers_block_id']) ? $GLOBALS['offers_block_id'] : '';

if (!$wanted) {
    return;
}

if ($wanted === 'home-promotions') {
    if (!function_exists('karpovka_initialize_home_offers')) {
        require_once dirname(__DIR__) . '/inc/home_offers.php';
    }
    karpovka_initialize_home_offers(get_the_ID());
}

$stored = get_post_meta(get_the_ID(), 'offers_sections', true);

if (!is_array($stored) || empty($stored)) {
    return;
}

$sections = array();

if (isset($stored[$wanted]) && is_array($stored[$wanted])) {
    $sections = $stored[$wanted];
} elseif (isset($stored[0]) || isset($stored[1])) {
    foreach ($stored as $section) {
        if (!is_array($section) || empty($section['section_id'])) {
            continue;
        }

        if (sanitize_key($section['section_id']) === sanitize_key($wanted)) {
            $sections[] = $section;
        }
    }
}

if (!is_array($sections) || empty($sections)) {
    return;
}

$sec = null;

foreach ($sections as $section) {
    if (
        isset($section['section_id']) &&
        sanitize_key($section['section_id']) === sanitize_key($wanted)
    ) {
        $sec = $section;
        break;
    }
}

if (!$sec && count($sections) === 1) {
    $sec = reset($sections);
}

if (!$sec) {
    return;
}

$cards = isset($sec['cards']) && is_array($sec['cards'])
    ? $sec['cards']
    : array();

$section_key = sanitize_key($wanted);
$page_id = get_the_ID();

?>

<section
    class="c-offers-current c-fishing-formats"
    id="offers-<?php echo esc_attr($section_key); ?>">
    <div class="container">

        <div class="section-head section-head--center reveal">
            <?php if (!empty($sec['eyebrow'])) : ?><p class="eyebrow"><?php echo esc_html($sec['eyebrow']); ?></p><?php endif; ?>
            <?php if (!empty($sec['title_before']) || !empty($sec['title_em'])) : ?>
            <h2 class="section-title"><?php echo esc_html($sec['title_before'] ?? ''); ?><?php if (!empty($sec['title_em'])) : ?> <span class="gold-header"><em><?php echo esc_html($sec['title_em']); ?></em></span><?php endif; ?></h2>
            <?php endif; ?>
            <?php if (!empty($sec['sub'])) : ?><p class="section-sub"><?php echo esc_html($sec['sub']); ?></p><?php endif; ?>
        </div>

        <?php if (!empty($cards)) : ?>

            <div class="c-offers-grid reveal">

                <?php foreach ($cards as $index => $card) : ?>

                    <?php
                    if (!is_array($card)) {
                        continue;
                    }

                    $title = !empty($card['title']) ? $card['title'] : '';
                    $badge = !empty($card['badge_text']) ? $card['badge_text'] : '';
                    $desc = !empty($card['desc']) ? $card['desc'] : '';
                    $image = !empty($card['image']) ? $card['image'] : '';

                    $card_id = 'fishing-format-' . $page_id . '-' . $section_key . '-' . $index;

                    $conditions = !empty($card['conditions']) && is_array($card['conditions'])
                        ? $card['conditions']
                        : array();
                    ?>

                    <article
                        class="c-offers-card"
                        data-fishing-format-modal="<?php echo esc_attr($card_id); ?>">

                        <div class="c-offers-card__img">

                            <?php if ($image) : ?>
                                <img
                                    src="<?php echo esc_url($image); ?>"
                                    alt="<?php echo esc_attr($title); ?>"
                                    loading="lazy">
                            <?php endif; ?>

                            <?php if ($badge) : ?>
                                <span class="c-offers-card__badge">
                                    <?php echo esc_html($badge); ?>
                                </span>
                            <?php endif; ?>

                        </div>

                        <div class="c-offers-card__body">

                            <?php if ($title) : ?>
                                <h3 class="c-offers-card__title">
                                    <?php echo esc_html($title); ?>
                                </h3>
                            <?php endif; ?>

                            <?php if ($desc) : ?>
                                <p class="c-offers-card__desc">
                                    <?php echo esc_html($desc); ?>
                                </p>
                            <?php endif; ?>

                            <?php if (!empty($conditions)) : ?>

                                <div class="c-offers-card__conditions">

                                    <?php foreach ($conditions as $cond) : ?>

                                        <?php
                                        if (!is_array($cond)) {
                                            continue;
                                        }

                                        $cond_icon = !empty($cond['icon'])
                                            ? $cond['icon']
                                            : 'fa-regular fa-circle';

                                        $cond_text = !empty($cond['text'])
                                            ? $cond['text']
                                            : '';

                                        if (empty($cond_text)) {
                                            continue;
                                        }
                                        ?>

                                        <span class="c-offers-card__cond">
                                            <i class="<?php echo esc_attr($cond_icon); ?>"></i>
                                            <?php echo esc_html($cond_text); ?>
                                        </span>

                                    <?php endforeach; ?>

                                </div>

                            <?php endif; ?>

                            <a
                                href="#cta"
                                class="c-offers-card__link"
                                data-fishing-format-open="<?php echo esc_attr($card_id); ?>">
                                Подробнее
                                <i class="fa-solid fa-arrow-right"></i>
                            </a>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </div>
</section>

<?php if (!empty($cards)) : ?>

    <?php foreach ($cards as $index => $card) : ?>

        <?php
        if (!is_array($card)) {
            continue;
        }

        $title = !empty($card['title']) ? $card['title'] : '';
        $badge = !empty($card['badge_text']) ? $card['badge_text'] : '';
        $modal_text = !empty($card['modal_text']) ? $card['modal_text'] : '';
        $meta = !empty($card['meta']) ? $card['meta'] : '';
        $price = !empty($card['price']) ? $card['price'] : '';
        $price_unit = !empty($card['price_unit']) ? $card['price_unit'] : '';
        $link = !empty($card['link']) ? $card['link'] : '';
        $image = !empty($card['image']) ? $card['image'] : '';

        $modal_id = 'fishing-format-' . $page_id . '-' . $section_key . '-' . $index;

        $modal_conditions = !empty($card['conditions']) && is_array($card['conditions'])
            ? $card['conditions']
            : array();

        $includes = array();

        if (!empty($card['includes'])) {

            $lines = preg_split(
                '/\r\n|\r|\n/',
                $card['includes']
            );

            foreach ($lines as $line) {

                $line = trim($line);

                if ($line !== '') {
                    $includes[] = $line;
                }
            }
        }
        ?>

        <?php $modal_button_text='Узнать подробности'; $modal_direct_link=false; $modal_includes_title='Что входит'; include __DIR__ . '/offer-modal.php'; ?>

    <?php endforeach; ?>

<?php endif; ?>
