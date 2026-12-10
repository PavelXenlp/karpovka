<?php
$page_id = get_the_ID();
$eyebrow = get_post_meta( $page_id, 'hero_eyebrow', true );
$hero_title = karpovka_meta_default($page_id, 'hero_title', get_post_meta($page_id, 'hero_title', true), get_the_title());
$gold = get_post_meta( $page_id, 'hero_gold', true );
$subtitle = get_post_meta( $page_id, 'hero_subtitle', true );
$photo = get_post_meta( $page_id, 'hero_photo', true );
?>
<section class="c-hero legal-hero" id="hero">
    <?php if ( $photo ) : ?><img class="c-hero__photo" src="<?php echo esc_url( $photo ); ?>" alt="<?php echo esc_attr( $hero_title ); ?>" fetchpriority="high"><?php endif; ?>
    <div class="c-hero__overlay"></div>
    <div class="container c-hero__content">
        <?php if ( $eyebrow ) : ?><p class="eyebrow"><?php echo esc_html( $eyebrow ); ?></p><?php endif; ?>
        <h1 class="section-title c-hero__title"><?php echo esc_html( $hero_title ); ?><?php if ( $gold ) : ?> <span class="gold-header"><em><?php echo esc_html( $gold ); ?></em></span><?php endif; ?></h1>
        <?php if ( $subtitle ) : ?><p class="section-sub"><?php echo esc_html( $subtitle ); ?></p><?php endif; ?>
        <?php echo karpovka_social_links_html(karpovka_hero_social_links($page_id),'c-hero__socials'); ?>
    </div>


</section>
