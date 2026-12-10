<?php
/** CLI only: read/render public page content; never runs admin migrations. */
if (PHP_SAPI !== 'cli') exit;
require dirname(__DIR__,4).'/wp-load.php';
$pages=get_posts(['post_type'=>'page','post_status'=>'publish','posts_per_page'=>-1]);
$report=[];
foreach($pages as $auditPost) {
    $GLOBALS['karpovka_rendered_modals']=[];
    $auditId = $auditPost->ID;
    $GLOBALS['wp_query']=new WP_Query(['page_id'=>$auditId]);
    $GLOBALS['wp_query']->the_post();
    ob_start();karpovka_render_page_sections();include get_template_directory().'/includes/site-modals.php';$html=ob_get_clean();
    $dom=new DOMDocument();libxml_use_internal_errors(true);$dom->loadHTML('<?xml encoding="UTF-8">'.$html);libxml_clear_errors();
    $xpath=new DOMXPath($dom);$ids=[];
    foreach($xpath->query('//*[@id]') as $node)$ids[$node->getAttribute('id')]=true;
    $broken=[];$placeholders=[];
    foreach($xpath->query('//a[@href]') as $a){
        $href=$a->getAttribute('href');
        if(strlen($href)>1&&$href[0]==='#'&&!isset($ids[rawurldecode(substr($href,1))]))$broken[]=['text'=>trim($a->textContent),'href'=>$href];
        if($href==='#'||$href==='')$placeholders[]=['text'=>trim($a->textContent),'html'=>$dom->saveHTML($a)];
    }
    $report[]=['id'=>$auditId,'template'=>get_page_template_slug($auditId),'bytes'=>strlen($html),'broken'=>$broken,'placeholders'=>$placeholders,
        'booking_modals'=>$xpath->query('//*[@id="site-modal-booking"]')->length,'callback_modals'=>$xpath->query('//*[@id="site-modal-callback"]')->length];
}
$path=dirname(__DIR__,4).'/source-materials/client-fixes-20261116/local-render-audit.json';
file_put_contents($path,json_encode($report,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));
$failures=array_values(array_filter($report,static fn($row)=>$row['broken']||$row['placeholders']||$row['booking_modals']!==1||$row['callback_modals']!==1));
echo json_encode(['checked'=>count($report),'failures'=>$failures],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES).PHP_EOL;
