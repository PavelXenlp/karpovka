<?php
require __DIR__.'/client-updates-smoke.php';$options=[];
function esc_url($s){return esc_html($s);}function home_url($s){return 'https://example.test'.$s;}function get_template_directory_uri(){return 'https://example.test/theme';}
function karpovka_template_url($template,$fallback){return $fallback;}function karpovka_privacy_url(){return '/confidentiality/';}
function karpovka_social_links_html(...$args){return '<div class="footer__socials" style="height:24px;margin-top:16px">VK · TG · MAX</div>';}
$result=[];foreach(['before'=>__DIR__.'/../../../../tmp/footer-before-compact-20261211.php','after'=>__DIR__.'/../footer.php'] as $name=>$file){$source=file_get_contents($file);$end=strpos($source,'</footer>')+9;ob_start();eval('?>'.substr($source,0,$end));$result[$name]=ob_get_clean();}
file_put_contents(__DIR__.'/../../../../tmp/compact-footer-fixture.json',json_encode($result,JSON_UNESCAPED_UNICODE));
echo "Compact footer fixture: OK\n";
