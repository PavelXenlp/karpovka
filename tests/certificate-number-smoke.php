<?php
define('ABSPATH', __DIR__);
$meta=[];
function absint($id){return abs((int)$id);}
function add_action(...$args){}
function get_post_meta($id,$key,$single=true){return $GLOBALS['meta'][$id][$key]??'';}
function add_post_meta($id,$key,$value,$unique=false){if($unique&&isset($GLOBALS['meta'][$id][$key]))return false;$GLOBALS['meta'][$id][$key]=$value;return true;}
require __DIR__.'/../inc/certificate_artwork.php';
$numbers=[];
foreach([1,2,12,2026,99999999,100000000] as $id){
 $number=karpovka_certificate_number($id);
 if($number!==karpovka_certificate_number($id))throw new Exception('Number changed on reread');
 $numbers[]=$number;
}
if(count(array_unique($numbers))!==count($numbers))throw new Exception('Number collision');
$meta[12]['_certificate_number']='LEGACY-00012';
if(karpovka_certificate_number(12)!=='LEGACY-00012')throw new Exception('Existing number overwritten');
if(karpovka_certificate_number(0)!=='')throw new Exception('Invalid record received number');
echo "Certificate numbers: OK (unique record IDs, repeat reads, old number preservation, large IDs)\n";
