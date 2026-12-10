<?php if (!defined('ABSPATH')) exit; ?>
        <div
            class="fishing-modal"
            id="<?php echo esc_attr($modal_id); ?>"
            hidden
            aria-hidden="true">

            <div
                class="fishing-modal__overlay"
                data-fishing-modal-close></div>

            <div
                class="fishing-modal__dialog"
                role="dialog"
                aria-modal="true"
                aria-label="<?php echo esc_attr($title); ?>">

                <button
                    class="fishing-modal__close"
                    type="button"
                    data-fishing-modal-close
                    aria-label="Закрыть">
                    <svg class="icon" aria-hidden="true">
                        <use href="#icon-close"></use>
                    </svg>
                </button>

                <?php if ($image) : ?>

                    <img
                        class="fishing-modal__photo"
                        src="<?php echo esc_url($image); ?>"
                        alt="<?php echo esc_attr($title); ?>">

                <?php endif; ?>

                <div class="fishing-modal__body">

                    <?php if ($badge) : ?>

                        <span class="fishing-modal__badge">
                            <?php echo esc_html($badge); ?>
                        </span>

                    <?php endif; ?>

                    <?php if ($title) : ?>

                        <h2 class="fishing-modal__title">
                            <?php echo esc_html($title); ?>
                        </h2>

                    <?php endif; ?>

                    <?php if ($meta) : ?>

                        <p class="fishing-modal__meta">
                            <?php echo esc_html($meta); ?>
                        </p>

                    <?php endif; ?>

                    <?php if ($modal_text) : ?>

   <div class="fishing-modal__desc">
    <?php echo nl2br(preg_replace('/\*([^*]+)\*/u', '<em>$1</em>', wp_kses_post($modal_text))); ?>
</div>

<?php endif; ?>

                    <?php if (!empty($modal_conditions)) : ?>

                        <div class="fishing-modal__conditions c-offers-card__conditions">

                            <?php foreach ($modal_conditions as $cond) : ?>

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

                    <?php if (!empty($includes)) : ?>

                        <div class="fishing-modal__includes">

                            <h3 class="fishing-modal__includes-title">
                                <?php echo esc_html($modal_includes_title ?? 'Что входит'); ?>
                            </h3>

                            <ul class="fishing-modal__includes-list">

                                <?php foreach ($includes as $include) : ?>

                                    <li>
                                        <svg class="icon" aria-hidden="true">
                                            <use href="#icon-check"></use>
                                        </svg>

                                        <span>
                                            <?php echo esc_html($include); ?>
                                        </span>
                                    </li>

                                <?php endforeach; ?>

                            </ul>

                        </div>

                    <?php endif; ?>

                    <?php if ($price || $price_unit || $link) : ?>

                        <div class="fishing-modal__foot">

                            <?php if ($price || $price_unit) : ?>

                                <div class="fishing-modal__price-wrap">

                                    <?php if ($price) : ?>

                                        <p class="fishing-modal__price">
                                            <?php echo esc_html($price); ?>
                                        </p>

                                    <?php endif; ?>

                                    <?php if ($price_unit) : ?>

                                        <small class="fishing-modal__price-unit">
                                            <?php echo esc_html($price_unit); ?>
                                        </small>

                                    <?php endif; ?>

                                </div>

                            <?php endif; ?>

                            <?php if ($link) : ?>

                                <a
                                    href="<?php echo esc_url($link); ?>"
                                    class="btn btn--gold <?php echo empty($modal_direct_link) ? 'js-open-modal-callback' : ''; ?>">
                                    <?php echo esc_html($modal_button_text ?? 'Узнать подробности'); ?>
                                </a>

                            <?php elseif (empty($modal_direct_link)) : ?>

                                <button
                                    type="button"
                                    class="btn btn--gold <?php echo empty($modal_direct_link) ? 'js-open-modal-callback' : ''; ?>">
                                    <?php echo esc_html($modal_button_text ?? 'Узнать подробности'); ?>
                                </button>

                            <?php endif; ?>

                        </div>

                    <?php endif; ?>

                </div>

            </div>

        </div>

