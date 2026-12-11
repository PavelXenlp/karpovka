<?php
define('ABSPATH',__DIR__);define('OBJECT','OBJECT');$meta=[];$options=[];$page=(object)['ID'=>7,'post_content'=>'Прежняя политика'];
function add_action(...$a){}
function get_option($k){return $GLOBALS['options'][$k]??false;}
function update_option($k,$v,...$a){$GLOBALS['options'][$k]=$v;}
function get_page_by_path(...$a){return $GLOBALS['page'];}
function get_template_directory(){return dirname(__DIR__);}
function get_post_meta($id,$key,$single){return $GLOBALS['meta'][$key]??['text'=>'Старый текст','document_url'=>'https://example.test/old'];}
function metadata_exists($type,$id,$key){return isset($GLOBALS['meta'][$key]);}
function update_post_meta($id,$key,$value){$GLOBALS['meta'][$key]=$value;}
function wp_kses_post($v){return $v;}
function wp_slash($v){return $v;}
require __DIR__.'/../inc/privacy_policy.php';
karpovka_import_privacy_policy();
if(!str_contains($meta['legal_information']['text'],'10.2.')||!str_contains($meta['legal_information']['text'],'5981013014')||$meta['legal_information']['document_url']!=='')throw new Exception('Policy not imported');
if($meta['_kp_privacy_before_20261210']['content']!=='Прежняя политика')throw new Exception('No backup');
$meta['legal_information']['text']='Ручная правка';karpovka_import_privacy_policy();if($meta['legal_information']['text']!=='Ручная правка')throw new Exception('Manual change overwritten');
echo "Privacy import: OK (complete source, backup, editable text, one-time import)\n";
