<?php
require __DIR__.'/site-submissions-smoke.php';
function get_post($id){return $GLOBALS['cap_post'];}
function get_post_type_object($name){$args=$GLOBALS['registered'][$name];return (object)['map_meta_cap'=>$args['map_meta_cap'],'cap'=>$GLOBALS['resolved_caps'][$name]];}
function get_post_status_object($status){return (object)['public'=>$status==='publish','private'=>$status==='private'];}
function apply_filters($hook,$value,...$args){return $value;}
function _doing_it_wrong(...$args){throw new RuntimeException('Unexpected WordPress capability warning');}
require dirname(__DIR__,4).'/wp-includes/capabilities.php';
require __DIR__.'/../inc/certificate_builder.php';
foreach($hooks['init'] as $register)$register();
$core_post=file_get_contents(dirname(__DIR__,4).'/wp-includes/post.php');
$start=strpos($core_post,'function get_post_type_capabilities(');
$end=strpos($core_post,'function get_post_type_labels(',$start);
// Функции регистрации берутся из установленного WordPress без имитации их логики.
eval(substr($core_post,$start,$end-$start));
foreach($registered as $name=>$args) $resolved_caps[$name]=get_post_type_capabilities((object)['capability_type'=>'post','map_meta_cap'=>$args['map_meta_cap'],'capabilities'=>$args['capabilities']]);
set_error_handler(static function($severity,$message,$file,$line){throw new ErrorException($message,0,$severity,$file,$line);});
check(!isset($post_type_meta_caps['read'])&&!isset($post_type_meta_caps['manage_options']),'Registration corrupted basic read/manage_options rights');
check(map_meta_cap('read',1)===['read']&&map_meta_cap('manage_options',1)===['manage_options'],'Basic rights require an object ID');
foreach(array_keys($registered) as $type)foreach(['pending','publish','private'] as $status){
    $cap_post=(object)['ID'=>999,'post_type'=>$type,'post_status'=>$status,'post_author'=>0];
    foreach(['edit_post','edit_page','read_post','read_page','delete_post','delete_page','edit_karpovka_submission','read_karpovka_submission','delete_karpovka_submission'] as $cap){
        $required=map_meta_cap($cap,1,999);
        $expected=str_starts_with($cap,'delete_')?'manage_options':'read';
        check($required && count(array_diff($required,[$expected]))===0,'Wrong privileges for '.$cap.' / '.$type.' / '.$status);
    }
}
restore_error_handler();
echo "Submission capabilities: OK (real WordPress map_meta_cap, edit_page/read_page/delete_page, all statuses, no warnings)\n";
