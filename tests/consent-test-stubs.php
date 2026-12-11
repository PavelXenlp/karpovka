<?php
if (!function_exists('current_time')) { function current_time($format){return $GLOBALS['test_today'] ?? '2026-11-01';} }
if (!defined('OBJECT')) define('OBJECT','OBJECT');
if (!function_exists('get_page_by_path')) { function get_page_by_path(...$args){return null;} }
if (!function_exists('home_url')) { function home_url($path){return 'https://example.test'.$path;} }
if (!function_exists('karpovka_privacy_url')) { function karpovka_privacy_url(){return '/confidentiality/';} }
if (!function_exists('get_page_template_slug')) { function get_page_template_slug($id){return $GLOBALS['test_template'] ?? 'index.php';} }
if (!function_exists('get_post_type')) { function get_post_type($id){return 'page';} }
if (!function_exists('add_filter')) { function add_filter($key,$fn,...$args){$GLOBALS['filters'][$key][]=$fn;} }
