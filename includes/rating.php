<?php
$yandex = karpovka_yandex_rating_stats();
$rating = 5.0;
?>
<section class="c-rating" id="rating">
  <div class="container">
    <div class="section-head section-head--center reveal">
      <p class="eyebrow">Наша оценка</p>
      <h2 class="section-title">Общий рейтинг</h2>
    </div>
    <div class="c-rating__layout reveal">
      <div class="c-rating__main">
        <span class="c-rating__number"><?php echo esc_html(number_format($rating, 1, ',', ' ')); ?></span>
        <div class="c-rating__stars" role="img" aria-label="<?php echo esc_attr('Оценка '.number_format($rating,1,',',' ').' из 5'); ?>">
          <?php for ($i=0; $i<5; $i++) : $fill = max(0, min(100, ($rating-$i)*100)); ?>
          <span class="c-rating__dynamic-star" style="--star-fill:<?php echo esc_attr((string)$fill); ?>%" aria-hidden="true">
            <svg class="c-rating__star c-rating__star--base" viewBox="0 0 24 24"><polygon points="12,2 15.09,8.26 22,9.27 17,14.14 18.18,21.02 12,17.77 5.82,21.02 7,14.14 2,9.27 8.91,8.26"/></svg>
            <svg class="c-rating__star c-rating__star--fill" viewBox="0 0 24 24"><polygon points="12,2 15.09,8.26 22,9.27 17,14.14 18.18,21.02 12,17.77 5.82,21.02 7,14.14 2,9.27 8.91,8.26"/></svg>
          </span>
          <?php endfor; ?>
        </div>
        <p class="c-rating__count"><strong><?php echo esc_html(karpovka_yandex_review_count_text($yandex['review_count'])); ?></strong> на Яндекс Картах</p>
      </div>
      <div class="c-rating__breakdown">
        <?php foreach (['Проживание','СПА и баня','Еда и кафе','Обслуживание','Природа и территория'] as $label) : ?>
        <div class="c-rating__row">
          <span class="c-rating__label"><?php echo esc_html($label); ?></span>
          <div class="c-rating__bar-track"><div class="c-rating__bar" style="width:100%"></div></div>
          <span class="c-rating__val">5</span>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>
