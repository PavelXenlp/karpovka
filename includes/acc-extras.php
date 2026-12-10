<?php $extras = karpovka_get_acc_extras(get_the_ID()); ?>
<section class="section acc-extras" id="extras">
    <?php if ($extras['background']) : ?><img class="acc-bg" src="<?php echo esc_url($extras['background']); ?>" alt="" aria-hidden="true" loading="lazy"><?php endif; ?>
    <div class="acc-bg__overlay"></div>
    <div class="acc-extras__inner">
        <div class="section-head reveal">
            <?php if ($extras['eyebrow']) : ?><p class="eyebrow"><?php echo esc_html($extras['eyebrow']); ?></p><?php endif; ?>
            <?php if ($extras['title'] || $extras['gold']) : ?><h2 class="section-title"><?php echo esc_html($extras['title']); ?><?php if ($extras['gold']) : ?> <em><?php echo esc_html($extras['gold']); ?></em><?php endif; ?></h2><?php endif; ?>
            <?php if ($extras['subtitle']) : ?><p class="section-sub"><?php echo esc_html($extras['subtitle']); ?></p><?php endif; ?>
        </div>
        <div class="acc-extras__grid reveal">
            <?php foreach ($extras['cards'] as $card) : $has_link = !empty($card['url']); ?>
                <?php if ($has_link) : ?><a class="acc-extra" href="<?php echo esc_url($card['url']); ?>"><?php else : ?><div class="acc-extra"><?php endif; ?>
                    <?php if (!empty($card['price'])) : ?><p class="acc-extra__price"><?php echo esc_html($card['price']); ?></p><?php endif; ?>
                    <h3 class="acc-extra__title"><?php echo esc_html($card['title']); ?></h3>
                    <p class="acc-extra__text"><?php echo nl2br(esc_html($card['text'] ?? '')); ?></p>
                    <?php if ($has_link) : ?><span class="acc-extra__link"><?php echo esc_html(($card['link_text'] ?? '') ?: 'Подробнее'); ?> </span><?php endif; ?>
                <?php if ($has_link) : ?></a><?php else : ?></div><?php endif; ?>
            <?php endforeach; ?>
        </div>
        <?php if ($extras['note']) : ?><p class="acc-extras__note reveal"><?php echo esc_html($extras['note']); ?></p><?php endif; ?>
    </div>
</section>