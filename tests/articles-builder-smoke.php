<?php

define('ABSPATH', __DIR__);
$registered_actions = array();

function add_action($hook, $callback, $priority = 10)
{
    global $registered_actions;
    $registered_actions[$hook] = $callback;
}

require __DIR__ . '/../inc/admin_page_builder.php';

$post = (object) array(
    'ID'        => 101,
    'post_type' => 'articles',
);

$registry = karpovka_get_builder_registry($post);
if ('' !== karpovka_get_builder_template($post) || null !== $registry) {
    throw new RuntimeException('Articles still depend on the page builder.');
}
if (isset($registered_actions['add_meta_boxes_articles'], $registered_actions['save_post_articles'])) {
    throw new RuntimeException('Page-builder hooks are still registered for articles.');
}
$template = file_get_contents(__DIR__ . '/../single-articles.php');
foreach (array('section-hero.php', 'article-meta.php', 'article-body.php', 'article-related.php', 'article-cta.php') as $include) {
    if (false === strpos($template, $include)) throw new RuntimeException('Single article template is incomplete.');
}

echo "Articles standard template: OK\n";

$events = karpovka_page_builder_registries()['events.php'];
$cafe = karpovka_page_builder_registries()['dining.php'];
$cafe_old = array_values(array_diff(array_keys($cafe['sections']), array('promotions')));
$cafe_layout = karpovka_complete_page_layout($cafe_old, $cafe);
if (array_search('promotions', $cafe_layout, true) !== array_search('cta', $cafe_layout, true) - 1) throw new RuntimeException('Cafe promotions must precede the final form.');
if ($cafe['sections']['cta']['include'] !== 'includes/feedback.php') throw new RuntimeException('Cafe must render the shared event form.');
$defaults = array_keys($events['sections']);
$old = array_values(array_diff($defaults, array('promotions')));
$layout = karpovka_complete_page_layout($old, $events);
if (array_search('promotions', $layout, true) !== array_search('cta', $layout, true) - 1) throw new RuntimeException('New event promotions must precede the existing final form.');
if (karpovka_complete_page_layout(array(), $events) !== $defaults) throw new RuntimeException('Default event layout changed unexpectedly.');
$custom = array_merge(array('promotions'), $old);
if (karpovka_complete_page_layout($custom, $events) !== $custom) throw new RuntimeException('Explicitly saved section order must be preserved.');
$legacy = array('sections'=>array('a'=>array(), 'b'=>array(), 'c'=>array()));
if (karpovka_complete_page_layout(array('b','unknown'), $legacy) !== array('b','a','c')) throw new RuntimeException('Other page layouts changed.');
echo "Event promotions order: OK (existing pages, defaults, custom ordering, other templates)\n";
