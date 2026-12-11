<?php
define('ABSPATH',__DIR__);
function get_the_ID(){return 1;}
function get_post_meta($id,$key,$single){return ['eyebrow'=>'Отдых на природе','slides'=>[['text'=>'Место, созданное природой и человеком']],'lead'=>'Парк-отель «Карповка» — заповедная зона у воды для тихого отдыха, СПА-восстановления, семейных поездок и событий на природе.','buttons'=>[['text'=>'Забронировать проживание','link'=>'#booking'],['text'=>'Программы отдыха','link'=>'#programs']]];}
function esc_html($s){return htmlspecialchars($s,ENT_QUOTES);}function esc_attr($s){return esc_html($s);}function esc_url($s){return esc_html($s);}function wp_kses_post($s){return $s;}
function karpovka_social_links_html(...$args){return '<div class="hero__socials socials"><span class="social"></span><span class="social"></span><span class="social"></span><span class="social"></span><span class="social"></span></div>';}
function karpovka_hero_social_links(...$args){return [];}
$result=[];foreach(['before'=>__DIR__.'/../../../../tmp/home-hero-before-width-20261211.php','after'=>__DIR__.'/../includes/hero.php'] as $name=>$file){ob_start();eval('?>'.file_get_contents($file));$result[$name]=ob_get_clean();}
file_put_contents(__DIR__.'/../../../../tmp/home-hero-width-fixture.json',json_encode($result,JSON_UNESCAPED_UNICODE));echo "Home hero fixture: OK\n";
