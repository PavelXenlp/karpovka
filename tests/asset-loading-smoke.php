<?php
define('ABSPATH',__DIR__);
define('OBJECT','OBJECT');
$hooks=[];
function add_action($name,$callback,...$args){$GLOBALS['hooks'][$name][]=$callback;}
function get_template_directory(){return __DIR__.'/missing-theme-directory';}
function get_page_by_path(...$args){return null;}
function get_posts(...$args){return [];}
function home_url($path){return 'https://example.test'.$path;}
function esc_url($value){return htmlspecialchars($value,ENT_QUOTES,'UTF-8');}
function check($ok,$message){if(!$ok)throw new RuntimeException($message);}
set_error_handler(static function($severity,$message,$file,$line){throw new ErrorException($message,0,$severity,$file,$line);});
require __DIR__.'/../inc/site_content_fixes.php';
require __DIR__.'/../inc/cookie_consent.php';
check(karpovka_asset_version(__DIR__.'/does-not-exist.js')==='2026.11.16','Missing resource has no safe version');
check(ctype_digit(karpovka_asset_version(__FILE__)),'Existing resource version must use modification time');
ob_start();karpovka_render_cookie_consent();foreach($hooks['wp_footer'] as $render)$render();$html=ob_get_clean();
check(substr_count($html,'<aside class="cookie-consent"')===1,'Footer fallback and hook duplicated cookie banner');
check(str_contains($html,'Отказаться')&&str_contains($html,'.footer__col .cookie-settings'),'Missing rejection button or footer styles');
check(str_contains($html,'data-cookie-consent')&&str_contains($html,'karpovka-cookie-consent-css')&&str_contains($html,'karpovka-cookie-consent-js'),'Cookie banner is incomplete');
check(!str_contains($html,'assets/js/cookie-consent.js')&&!str_contains($html,'assets/css/cookie-consent.css'),'Cookie banner still requires external theme files');
check(!str_contains($html,'Warning:')&&str_contains($html,'https://example.test/confidentiality/'),'Banner failed with missing asset directory');
restore_error_handler();
echo "Asset loading: OK (missing-file warning prevention, valid versions, complete self-contained cookie banner)\n";
