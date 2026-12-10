<?php
$reviews_id = get_the_ID();
$settings = karpovka_get_page_reviews($reviews_id);
$all_reviews = $settings['items'] ?? [];
if (function_exists('karpovka_published_site_reviews')) $all_reviews = array_merge(karpovka_published_site_reviews($reviews_id),$all_reviews);
$is_reviews_directory = get_page_template_slug($reviews_id) === 'reviews.php';
if (!$all_reviews && !$is_reviews_directory) return;
$topic_labels = karpovka_review_topic_labels();
$topic = $is_reviews_directory && isset($_GET['review_topic']) && is_string($_GET['review_topic']) && isset($topic_labels[$_GET['review_topic']]) ? $_GET['review_topic'] : '';
$filtered_reviews = karpovka_reviews_for_topic($all_reviews,$topic);
$page_number = isset($_GET['reviews_page']) && is_scalar($_GET['reviews_page']) ? absint($_GET['reviews_page']) : 1;
$batch = karpovka_page_reviews_slice($filtered_reviews, $page_number);
$review_link = static function ($number) use ($reviews_id,$topic) {
 $url = get_permalink($reviews_id);
 if ($topic) $url = add_query_arg('review_topic',$topic,$url);
 return add_query_arg('reviews_page', $number, $url).'#reviews';
};
$pagination = array_unique(array_merge([1, $batch['pages']], range(max(1,$batch['page']-2), min($batch['pages'],$batch['page']+2))));
sort($pagination);
?>
<section class="page-reviews section" id="reviews" data-page-reviews data-current-page="<?php echo (int)$batch['page']; ?>" data-total="<?php echo (int)$batch['total']; ?>" data-start="<?php echo (int)$batch['start']; ?>" data-topic="<?php echo esc_attr($topic); ?>">
 <div class="container">
  <header class="section-head section-head--center">
   <?php if (!empty($settings['eyebrow'])) : ?><p class="eyebrow"><?php echo esc_html($settings['eyebrow']); ?></p><?php endif; ?>
   <h2 class="section-title"><?php echo wp_kses_post($settings['title'] ?? 'Отзывы'); ?><?php if (!empty($settings['gold'])) : ?> <em><?php echo esc_html($settings['gold']); ?></em><?php endif; ?></h2>
   <?php if (!empty($settings['subtitle'])) : ?><p class="section-sub"><?php echo esc_html($settings['subtitle']); ?></p><?php endif; ?>
  </header>
  <?php if ($is_reviews_directory) : ?><nav class="page-reviews__filters" data-reviews-filters aria-label="Темы отзывов">
   <a data-reviews-topic href="<?php echo esc_url(get_permalink($reviews_id).'#reviews'); ?>" <?php if (!$topic) echo 'aria-current="true"'; ?>>Все отзывы</a>
   <?php foreach ($topic_labels as $slug=>$label) : ?><a data-reviews-topic href="<?php echo esc_url(add_query_arg('review_topic',$slug,get_permalink($reviews_id)).'#reviews'); ?>" <?php if ($topic===$slug) echo 'aria-current="true"'; ?>><?php echo esc_html($label); ?></a><?php endforeach; ?>
  </nav><?php endif; ?>
  <div class="page-reviews__grid" data-reviews-grid>
   <?php if (!$batch['total']) : ?><p class="page-reviews__empty">Пока нет отзывов по этой теме. Выберите другую.</p><?php endif; ?>
   <?php foreach ($batch['items'] as $review_index => $review) :
    $author = $review['name'] ?: 'Гость';
    $text = karpovka_review_display_text($review['text']);
    $initial = mb_substr($author, 0, 1);
    $text_id = 'review-text-'.$reviews_id.'-'.($batch['start']+$review_index);
   ?>
   <article class="page-review" tabindex="0" aria-haspopup="dialog" aria-label="<?php echo esc_attr('Открыть отзыв: '.$author); ?>">
    <header class="page-review__author">
     <span class="page-review__avatar" aria-hidden="true"><?php echo esc_html($initial); ?></span>
     <div><strong><?php echo esc_html($author); ?></strong><span class="page-review__date"><?php echo esc_html($review['date']); ?></span></div>
    </header>
    <div class="page-review__stars" aria-label="Оценка: <?php echo (int)$review['stars']; ?> из 5"><span aria-hidden="true"><?php echo esc_html(str_repeat('★',$review['stars']).str_repeat('☆',5-$review['stars'])); ?></span></div>
    <div class="page-review__text" id="<?php echo esc_attr($text_id); ?>" data-review-text><?php echo wpautop($text); ?></div>
    <?php if ($review['source']) : ?><footer class="page-review__source"><?php if ($review['url']) : ?><a href="<?php echo esc_url($review['url']); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html($review['source']); ?></a><?php else : echo esc_html($review['source']); endif; ?></footer><?php endif; ?>
    <div class="page-review__actions"><button type="button" data-review-toggle-text aria-haspopup="dialog" hidden>Читать полностью</button></div>
   </article>
   <?php endforeach; ?>
  </div>
  <div class="page-reviews__controls">
   <p data-reviews-count aria-live="polite"><?php if ($batch['total']) : ?>Показаны <?php echo (int)$batch['start']; ?>–<?php echo (int)$batch['end']; ?> из <?php echo (int)$batch['total']; ?> отзывов<?php else : ?>Найдено 0 отзывов<?php endif; ?></p>
   <?php if ($batch['page'] < $batch['pages']) : ?><a class="btn btn--gold" data-reviews-more href="<?php echo esc_url($review_link($batch['page']+1)); ?>">Показать ещё <?php echo min(6, $batch['total'] - $batch['end']); ?></a><?php endif; ?>
   <nav class="page-reviews__pagination" aria-label="Страницы отзывов" data-reviews-pagination>
    <?php if ($batch['pages'] > 1) : ?>
    <?php if ($batch['page'] > 1) : ?><a href="<?php echo esc_url($review_link($batch['page']-1)); ?>" aria-label="Предыдущая страница отзывов">←</a><?php endif; ?>
    <?php $previous = 0; foreach ($pagination as $number) : ?>
     <?php if ($previous && $number > $previous+1) : ?><span aria-hidden="true">…</span><?php endif; ?>
     <a href="<?php echo esc_url($review_link($number)); ?>" <?php if ($number === $batch['page']) echo 'aria-current="page"'; ?> aria-label="Страница отзывов <?php echo (int)$number; ?>"><?php echo (int)$number; ?></a>
    <?php $previous = $number; endforeach; ?>
    <?php if ($batch['page'] < $batch['pages']) : ?><a href="<?php echo esc_url($review_link($batch['page']+1)); ?>" aria-label="Следующая страница отзывов">→</a><?php endif; ?>
    <?php endif; ?>
   </nav>
   <p data-reviews-load-status role="status"></p>
  </div>
 </div>
</section>
