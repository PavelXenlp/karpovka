<?php
 $eyebrow   = get_post_meta(get_the_ID(), 'hero_eyebrow', true);
 $title     = get_post_meta(get_the_ID(), 'hero_title', true);
 $gold      = get_post_meta(get_the_ID(), 'hero_gold', true);
 $subtitle  = get_post_meta(get_the_ID(), 'hero_subtitle', true);
 $photo     = get_post_meta(get_the_ID(), 'hero_photo', true);
 $btn1_text = get_post_meta(get_the_ID(), 'hero_btn1_text', true);
 $btn1_link = get_post_meta(get_the_ID(), 'hero_btn1_link', true);
 $btn2_text = get_post_meta(get_the_ID(), 'hero_btn2_text', true);
 $phone     = get_post_meta(get_the_ID(), 'hero_phone', true);
 $email     = get_post_meta(get_the_ID(), 'hero_email', true);
 $vk        = get_post_meta(get_the_ID(), 'hero_vk', true);
 $tg        = get_post_meta(get_the_ID(), 'hero_tg', true);

$hero_id = get_the_ID();
$hero_template = get_page_template_slug($hero_id);
$callback_hero=in_array($hero_template,['spa-page.php','bath-page.php','recreation.php','dining.php'],true);
$is_legal = function_exists('karpovka_is_legal_template') && karpovka_is_legal_template($hero_template);
$defaults = ['eyebrow'=>'', 'title'=>get_the_title(), 'gold'=>'', 'subtitle'=>'', 'btn1_text'=>'', 'btn1_link'=>'',
 'btn2_text'=>$is_legal ? '' : 'Забронировать', 'phone'=>'+79127813933', 'email'=>'karpovka59ru@yandex.ru',
 'vk'=>'https://vk.com/baza_otdyha_spa_perm', 'tg'=>'https://t.me/karpovka59'];
if ($hero_template === 'bath-page.php') {
 $defaults = array_merge($defaults, ['eyebrow'=>'Традиции банной культуры','title'=>'Баня',
  'subtitle'=>'Баня в сосновом лесу на берегу Карпова пруда — время для тепла, спокойствия и отдыха.']);
} elseif ($hero_template === 'gift-page.php') {
 $defaults = array_merge($defaults, ['eyebrow'=>'Подарок с заботой','title'=>'Подарочные','gold'=>'сертификаты',
  'subtitle'=>'Выберите оформление, сумму и пожелание — создайте личный подарок для отдыха в Карповке.',
  'btn1_text'=>'Создать сертификат','btn1_link'=>'#gift-one','btn2_text'=>'Оформить заявку']);
} elseif ($hero_template === 'gazebos.php') {
 $defaults['btn1_text'] = 'Выбрать беседку';
} elseif (get_post_type() === 'articles') {
 $defaults = array_merge($defaults, ['eyebrow'=>'Статья','subtitle'=>get_the_excerpt(),'btn1_text'=>'Все статьи','btn1_link'=>karpovka_articles_page_url()]);
 if (!metadata_exists('post',$hero_id,'hero_photo')) $photo = get_the_post_thumbnail_url($hero_id,'full');
}
foreach ($defaults as $field=>$default) {
 if (!metadata_exists('post',$hero_id,'hero_'.$field)) $$field = $default;
}
// Одна баня: прежняя кнопка выбора видов больше не нужна.
$event_request = (bool)preg_match('/обсудить\s+мероприяти/iu', $btn1_text);
if ($hero_template === 'dining.php' && $event_request) {
 $cafe_form = karpovka_dining_feedback_settings($hero_id);
 $btn1_link = '#'.($cafe_form['section_id'] ?? 'cta');
 $event_request = false;
}
if($hero_template==='contacts.php'&&preg_match('/как\s+добраться/iu',$btn1_text))$btn1_link='#directions';
if ($hero_template === 'bath-page.php' && preg_match('/вид[ыа]\s+бан/iu', $btn1_text)) $btn1_text = '';
if ($hero_template === 'gazebos.php' && in_array(trim($btn1_link), ['', '#types', '#forest-gazebo'], true)) {
 foreach (karpovka_get_gazebo_details($hero_id)['items'] ?? [] as $gazebo) {
  if (empty($gazebo['title']) && empty($gazebo['eyebrow'])) continue;
  $btn1_link = '#'.$gazebo['section_id'];break;
 }
}
?>

<section class="c-hero" id="hero" style="--hero-next: var(--navy-900)">
  <?php if ($photo) : ?>
    <img class="c-hero__photo" src="<?php echo esc_url($photo); ?>" alt="<?php echo esc_attr($title); ?>" loading="eager">
  <?php endif; ?>
  <div class="c-hero__overlay"></div>
  <div class="container c-hero__content">
    <?php if ($eyebrow !== '') : ?><p class="eyebrow"><?php echo esc_html($eyebrow); ?></p><?php endif; ?>
    <h1 class="section-title c-hero__title">
      <?php echo esc_html($title); ?>
      <?php if ($gold) : ?>
        <span class="gold-header"><em><?php echo esc_html($gold); ?></em></span>
      <?php endif; ?>
    </h1>
    <?php if ($subtitle) : ?>
      <p class="section-sub"><?php echo esc_html($subtitle); ?></p>
    <?php endif; ?>
    <div class="c-hero__actions">
      <?php if ($callback_hero && preg_match('/задать\s+вопрос/iu',$btn1_text)) : ?>
        <button type="button" class="btn btn--gold js-open-modal-callback"><?php echo esc_html($btn1_text); ?></button>
      <?php elseif (in_array($hero_template,['dining.php','events.php'],true) && preg_match('/обсудить\s+(?:мероприяти|событи)/iu',$btn1_text)) : ?>
        <button type="button" class="btn btn--gold" data-open-cafe-event><?php echo esc_html($btn1_text); ?></button>
      <?php elseif ($hero_template==='accommodation.php' && $btn1_text && preg_match('/заброни|бронир/iu',$btn1_text)) : ?>
        <button type="button" class="btn btn--gold" data-open-travelline aria-expanded="false" aria-controls="accommodation-travelline"><?php echo esc_html($btn1_text); ?></button>
      <?php elseif ($event_request) : ?>
        <button type="button" class="btn btn--gold js-open-modal-booking"><?php echo esc_html($btn1_text); ?></button>
      <?php elseif ($btn1_text && $btn1_link) : ?>
        <a href="<?php echo esc_url($btn1_link); ?>" class="btn btn--gold"><?php echo esc_html($btn1_text); ?></a>
      <?php endif; ?>
      <?php if ($btn2_text) : ?>
        <?php if ($hero_template==='contacts.php' && preg_match('/как\s+добраться/iu',$btn2_text)) : ?>
        <a href="#directions" class="btn btn--ghost"><?php echo esc_html($btn2_text); ?></a>
        <?php elseif ($callback_hero && preg_match('/задать\s+вопрос/iu',$btn2_text)) : ?>
        <button type="button" class="btn btn--ghost js-open-modal-callback"><?php echo esc_html($btn2_text); ?></button>
        <?php elseif (in_array($hero_template,['dining.php','events.php'],true) && preg_match('/обсудить\s+(?:мероприяти|событи)/iu',$btn2_text)) : ?>
        <button type="button" class="btn btn--ghost" data-open-cafe-event><?php echo esc_html($btn2_text); ?></button>
        <?php elseif ($hero_template==='accommodation.php') : ?>
        <button type="button" class="btn btn--ghost" data-open-travelline aria-expanded="false" aria-controls="accommodation-travelline"><?php echo esc_html($btn2_text); ?></button>
        <?php elseif (is_page_template('gift-page.php')) : ?>
        <a href="#certificate-order" class="btn btn--ghost"><?php echo esc_html($btn2_text); ?></a>
        <?php else : ?>
        <button type="button" class="btn btn--ghost js-open-modal-booking"><?php echo esc_html($btn2_text); ?></button>
        <?php endif; ?>
      <?php endif; ?>
    </div>
    <?php if ($hero_template==='accommodation.php') include __DIR__.'/accommodation-travelline.php'; ?>
    <?php echo karpovka_social_links_html(karpovka_hero_social_links(get_the_ID()), 'c-hero__socials'); ?>
  </div>

</section>

<?php include __DIR__.'/site-modals.php'; ?>
