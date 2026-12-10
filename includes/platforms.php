<?php
 $v = get_post_meta( get_the_ID(), 'platforms_section', true );

if ( empty( $v ) || empty( $v['cards'] ) ) return;

 $eyebrow    = esc_html( $v['eyebrow'] ?? '' );
 $title      = $v['title'] ?? '';
 $section_id = esc_attr( $v['section_id'] ?? 'platforms' );
 $cards      = $v['cards'];
?>

<section class="c-platforms" id="<?php echo $section_id; ?>">
    <div class="container">
        <div class="section-head section-head--center reveal">
            <?php if ( $eyebrow ) : ?>
                <p class="eyebrow"><?php echo $eyebrow; ?></p>
            <?php endif; ?>
            <?php if ( $title ) : ?>
                <h2 class="section-title"><?php echo wp_kses_post( $title ); ?></h2>
            <?php endif; ?>
        </div>
        <div class="c-platforms__grid reveal">
            <?php foreach ( $cards as $c ) :
                $name       = esc_html( $c['name'] ?? '' );
                $rating     = esc_html( $c['rating'] ?? '' );
                $link       = esc_url( $c['link'] ?? '#' );
                $icon       = esc_attr( $c['icon'] ?? '' );
                $icon_color = esc_attr( $c['icon_color'] ?? '' );
                $icon_image = esc_url( $c['icon_image'] ?? '' );
                $provider = karpovka_review_platform($c['name'] ?? '',$c['link'] ?? '');
                if (in_array($provider,['2gis','vk'],true)) $link = esc_url(karpovka_platform_reviews_url($provider));
            ?>
                <a href="<?php echo $link; ?>" class="c-platforms__card" target="_blank" rel="noopener">
                    <?php if ( $icon_image ) : ?>
                        <!-- Приоритет: картинка (для Яндекса, 2ГИС, Booking) -->
                        <div class="c-platforms__icon">
                            <img src="<?php echo $icon_image; ?>" alt="<?php echo $name; ?>" style="max-width: 32px; max-height: 32px; object-fit: contain;">
                        </div>
                    <?php elseif (preg_match('/2\s*(?:гис|gis)/iu', $c['name'] ?? '') || preg_match('~(?:^|[./])2gis\.(?:ru|com|kz)(?:[/:]|$)~i', $c['link'] ?? '')) : ?>
                        <div class="c-platforms__icon"><img src="data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAIgAAACICAMAAAALZFNgAAAABGdBTUEAALGPC/xhBQAAAAFzUkdCAK7OHOkAAAAJcEhZcwAAFiUAABYlAUlSJPAAAAHsUExURUdwTP///////////////////////////////////////////////////////////////////////////4LXFP///xmqHgBz+v+5GZrZnPH68VO/VievLDW0On7PgH+5/P/txZLcMeL04/+9J6jeqv/78f/KUu/2/kS6SP/YfrDmbG/Kcsbqx9Dwpv/cjN/t/v/24hB8+rnpe/f98d/u/v/CNu/64v/gmm+w/Da1OrfkuIzUjsDriY/C/P/Tb7/c/b/c/tjztWHEZMXpxv/x0yCE+k+f+yCF+8jtmGDEZD+W+6/T/ej404rZIprfQFK/Vl+n++/64f/pt9Pu1KnkXv/bi33PgJ/K/f/GRKnfquL04v/XfRB8+//OYPD58bDma9/1xDCN+3DKch+E+kW6SOP145HcMV+o/NTv1bfkuf/LU//BNUCW+//kqLjludTv1P/uxrHma/f98J/L/c/l/v/GRSCE+x+E+7npem+x/KHhTovUjpneP7jpev/kqaHhTy+N+2/JconZIv/UcO/3/v/CNRB7+v/lqZneQGCo+1+o+8/l/c/k/f/y1P/68FCf+x+F+5/K/KnkXYraI7joeqjjXf/TcK/T/Nfztef30q/U/f/PYW+w+//BNp/L/MjumNjytef30+D1xNfytSDaz6EAAAAUdFJOUwAfX89vnyDfv++PL3+vPxBPMFBAekydlwAAB3RJREFUeNrtnPlbE0cYxwOEbLixJbsJEBII4ZDbgoKAIHJU05bDAgIe4FkRq+JVrdpWa+193/fxj3bnnd1kN9ndOfayz9P3B59H2OPD+37nnXdmZyYQMLWi2mB5abhEEMoiNq1MEErCVeXB6ooAqxUFq2y/3hCpKsgAU1NZEnHRhOIiKozq0ojrVkpGCeUw0p89633yy+2hoaFU1J7Jj9jeftL77HqaGiWoKuN65+2oC3a787qqlqCVO8L4ov7OVNQ1GzrUj98SNnVKhQAXTG9HXTYFRTBpQMVYGRtRD0xBKTaUB9bG06gnNpSE11Wa+aM36pn1GvukAn58KOqhbcArq/Pai+A5hywUaMb6tgM5fSMa9YEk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" alt="2ГИС" width="32" height="32"></div>
                    <?php elseif ( $icon ) : ?>
                        <!-- Иначе: Font Awesome иконка -->
                        <div class="c-platforms__icon">
                            <i class="<?php echo $icon; ?>"<?php if ( $icon_color ) echo ' style="font-size: 26px; color: ' . $icon_color . ';"'; ?>></i>
                        </div>
                    <?php endif; ?>
                    <div class="c-platforms__info">
                        <span class="c-platforms__name"><?php echo $name; ?></span>
                    </div>
                    <?php if ( $rating ) : ?>
                        <span class="c-platforms__rating"><?php echo $rating; ?> <svg class="c-rating__star" viewBox="0 0 24 24" aria-hidden="true"><polygon points="12,2 15.09,8.26 22,9.27 17,14.14 18.18,21.02 12,17.77 5.82,21.02 7,14.14 2,9.27 8.91,8.26"/></svg></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
