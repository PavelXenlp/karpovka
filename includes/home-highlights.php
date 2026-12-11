<?php
if (!defined('ABSPATH')) exit;
if (!function_exists('karpovka_home_highlights_data')) require_once dirname(__DIR__) . '/inc/home_highlights.php';
$highlights = karpovka_home_highlights_data(get_the_ID());
$highlight_modals = [];
?>
<style id="home-highlights-equal-height">
[id^="home-highlight-"] .fishing-modal__photo { display:block;width:100%;height:auto;max-height:none;aspect-ratio:auto;object-fit:contain; }
#home-promotions.home-highlights { display:grid;grid-auto-rows:1fr;align-items:stretch; border-top: 50px solid #17493c;}
#home-promotions .home-highlights__panel { display:grid;align-self:stretch;min-height:0; }
#home-promotions .home-highlights__slides { display:grid;align-items:stretch;min-width:0; }
#home-promotions .home-highlights__slide { grid-area:1 / 1;box-sizing:border-box;align-self:stretch;height:auto;min-width:0; }
#home-promotions .home-highlights__slide[hidden] { display:flex!important;visibility:hidden;pointer-events:none; }
#home-promotions .promo__bg,#home-promotions .home-highlights__shade { position:absolute;inset:0;width:100%;height:100%; }
#home-promotions .home-highlights__slide--with-image .home-highlights__shade { background:linear-gradient(110deg,rgba(0,0,0,.78) 0%,rgba(0,0,0,.58) 55%,rgba(0,0,0,.36) 100%); }
#home-promotions .home-highlights__slide { min-height:220px;padding:24px 36px 28px; }
#home-promotions .home-highlights__panel--carousel .home-highlights__slide { padding-bottom:76px; }
#home-promotions .promo__title { font-size:clamp(26px,2.4vw,36px);margin:8px 0 12px; }
#home-promotions .promo__lead { font-size:14px;line-height:1.55;margin-bottom:0; }
#home-promotions .eyebrow { margin-bottom:8px; }
#home-promotions .home-highlights__link { position:absolute;inset:0;z-index:3; }
#home-promotions .home-highlights__link:focus-visible { outline:2px solid #c6a364;outline-offset:-4px; }
#home-promotions .home-highlights__controls { position:absolute;inset:auto 24px 10px;display:grid;grid-template-columns:52px 1fr 52px;gap:12px;z-index:4; }
#home-promotions .home-highlights__controls .offers-nav__btn { position:static;width:52px;height:52px;display:grid;place-items:center;margin:0;padding:0;border:1px solid rgba(200,164,108,.4);background:transparent;color:var(--gold,#c6a364);order:0;transform:none; }
#home-promotions .home-highlights__controls .offers-nav__btn:hover { background:var(--gold,#c6a364);border-color:var(--gold,#c6a364);color:var(--navy,#103b32); }
#home-promotions .offers-nav__btn .icon { width:20px;height:20px; }
#home-promotions .home-highlights__dots { display:flex;flex-wrap:wrap;justify-content:center;align-items:center;gap:2px; }
#home-promotions .home-highlights__dot { display:grid;place-items:center;width:26px;height:28px;padding:0;border:0;background:none;transform:none; }
#home-promotions .home-highlights__dot::after { content:'';width:8px;height:8px;border:1px solid #c6a364;background:transparent; }
#home-promotions .home-highlights__dot[aria-current="true"]::after { background:#c6a364; }
@media(max-width:767px) { #home-promotions .home-highlights__slide { min-height:200px;padding:22px 24px 26px; } #home-promotions .home-highlights__panel--carousel .home-highlights__slide { padding-bottom:74px; } }
#home-promotions .home-highlights__slide-btn {
    display:inline-block;
    margin-top:14px;padding:10px 22px;
    color:#123d34;
    background: #c8a46c;
    font-size:13px;
    font-weight:600;
    letter-spacing:.02em;
    text-transform:uppercase;
}
#home-promotions .home-highlights__slide:hover .home-highlights__slide-btn {
    background:var(--gold,#c6a364);color:var(--navy,#103b32);
}
.fishing-modal__desc em,
.fishing-modal__title em {
    color:#c6a364;font-style:normal;font-weight:600;
}
/* Слайд — flex-колонка: контент растягивается по высоте */
#home-promotions .home-highlights__slide {
    display:flex;
    flex-direction:column;
}
/* Контентная зона занимает всё свободное место внутри слайда */
#home-promotions .promo__content {
    flex:1 1 auto;
    display:flex;
    flex-direction:column;
    position:relative;
    z-index:2;
}
/* Кнопка прижимается к низу контентной зоны (= к низу слайда, над padding) */
#home-promotions .home-highlights__slide-btn {
    margin-top:auto;
    align-self:flex-end; /* не растягивать кнопку на всю ширину */
}
</style>
<section class="promo home-highlights c-fishing-formats" id="home-promotions" aria-label="Акции и афиша">
<?php foreach (['offers','events'] as $panel_key) :
    $panel = $highlights[$panel_key] ?? [];
    $slides = array_values(array_filter($panel['slides'] ?? [], function ($slide) { return is_array($slide) && empty($slide['hidden']); }));
?>
 <div class="home-highlights__panel<?php if (count($slides)>1) echo ' home-highlights__panel--carousel'; ?>" data-home-highlight>
 <div class="home-highlights__slides">
 <?php foreach ($slides as $index=>$slide) :
    $modal_id = 'home-highlight-'.get_the_ID().'-'.$panel_key.'-'.$index;
    $direct=($slide['interaction'] ?? '')==='link';
    if (!$direct) $highlight_modals[$modal_id] = $slide;
 ?>
 <article class="promo__panel home-highlights__slide<?php if (!empty($slide['image'])) echo ' home-highlights__slide--with-image'; ?>" <?php if ($index) echo 'hidden'; ?> data-highlight-slide>
    <?php if (!empty($slide['image'])) : ?><img class="promo__bg" src="<?php echo esc_url($slide['image']); ?>" alt="" loading="lazy"><?php endif; ?>
    <div class="home-highlights__shade"></div><div class="promo__content">
    <?php if (!empty($panel['label'])) : ?><p class="eyebrow"><?php echo esc_html($panel['label']); ?></p><?php endif; ?>
    <?php if (!empty($slide['modal_badge'])) : ?><span class="home-highlights__badge<?php echo empty($slide['badge_hot']) ? '' : ' home-highlights__badge--hot'; ?>"><?php echo esc_html($slide['modal_badge']); ?></span><?php endif; ?>
    <?php if (!empty($slide['title'])) : ?><h2 class="promo__title"><?php echo preg_replace('/\*([^*]+)\*/u','<em>$1</em>',esc_html($slide['title'])); ?></h2><?php endif; ?>
    <?php if (!empty($slide['description'])) : ?><p class="promo__lead"><?php echo nl2br(esc_html($slide['description'])); ?></p><?php endif; ?>
<?php if (!empty($slide['button'])) : ?><span class="home-highlights__slide-btn"><?php echo esc_html($slide['button']); ?></span><?php endif; ?>
</div>
    </div>
    <?php if (!$direct || !empty($slide['slide_url'])) : ?><a class="home-highlights__link" href="<?php echo esc_url($direct ? $slide['slide_url'] : '#'.$modal_id); ?>" <?php if (!$direct) : ?>data-fishing-format-modal="<?php echo esc_attr($modal_id); ?>" aria-haspopup="dialog"<?php endif; ?> aria-label="<?php echo esc_attr(trim(strip_tags($slide['title'] ?? '')) ?: ($panel['label'] ?? 'Подробнее')); ?>"></a><?php endif; ?>
 </article>
 <?php endforeach; ?>
 </div>
 <?php if (count($slides)>1) : ?><div class="home-highlights__controls"><button class="offers-nav__btn" type="button" data-highlight-prev aria-label="Предыдущий слайд"><svg class="icon" aria-hidden="true"><use href="#icon-chevron-left"></use></svg></button><div class="home-highlights__dots" aria-label="Выбрать слайд"><?php foreach ($slides as $dot_index=>$unused) : ?><button class="home-highlights__dot" type="button" data-highlight-dot="<?php echo $dot_index; ?>" aria-label="Слайд <?php echo $dot_index+1; ?>" aria-current="<?php echo $dot_index===0 ? 'true' : 'false'; ?>"></button><?php endforeach; ?></div><button class="offers-nav__btn" type="button" data-highlight-next aria-label="Следующий слайд"><svg class="icon" aria-hidden="true"><use href="#icon-chevron-right"></use></svg></button></div><?php endif; ?>
 </div>
<?php endforeach; ?>
</section>
<?php foreach ($highlight_modals as $modal_id=>$slide) :
    $title=$slide['title'] ?? '';
    $badge=$slide['modal_badge'] ?? '';
    $meta=$slide['modal_meta'] ?? '';
    $modal_text=$slide['modal_text'] ?? '';
     $image = ! empty( $slide['modal_image'] ) ? $slide['modal_image'] : ( $slide['image'] ?? '' );
    $price=$slide['price'] ?? '';
    $price_unit=$slide['price_unit'] ?? '';
    $modal_button_text=$slide['link_text'] ?? '';
    $modal_direct_link=true;
    $link=$modal_button_text!=='' ? ($slide['link'] ?? '') : '';
    $modal_conditions=karpovka_highlight_conditions($slide['conditions'] ?? []);
    $includes=array_values(array_filter(array_map('trim',preg_split('/\r\n|\r|\n/',$slide['includes'] ?? '')),function($text){return $text!=='';}));
    $modal_includes_title=$includes ? 'Что входит' : '';
    include __DIR__.'/offer-modal.php';
endforeach; ?>
<?php karpovka_highlights_front_script(); ?>
