<?php
if (!defined('ABSPATH')) exit;

function karpovka_header_navigation_items() {
    return [
        'accommodation'=>['label'=>'Проживание','path'=>'/prozhivanie/'],
        'spa'=>['label'=>'СПА','path'=>'/spa/'],
        'bath'=>['label'=>'Баня','path'=>'/bannyy-kompleks/'],
        'cafe'=>['label'=>'Кафе','path'=>'/kafe/'],
        'activities'=>['label'=>'Активный отдых','path'=>'/aktivnyy-otdyh/'],
        'events'=>['label'=>'Мероприятия','path'=>'/meropriyatiya/'],
        'contacts'=>['label'=>'Контакты','path'=>'/contacts/'],
        'reviews'=>['label'=>'Отзывы','path'=>'/review/'],
        'articles'=>['label'=>'Статьи','path'=>'/articles/'],
        'offers'=>['label'=>'Акции','path'=>'/stock/'],
    ];
}

function karpovka_header_navigation_visible() {
    $hidden=get_option('karpovka_header_hidden_links',[]);
    if (!is_array($hidden)) $hidden=[];
    return array_filter(karpovka_header_navigation_items(),function ($item,$key) use ($hidden) {
        return empty($hidden[$key]);
    },ARRAY_FILTER_USE_BOTH);
}

function karpovka_header_navigation_state() {
    $hidden=get_option('karpovka_header_hidden_links',[]);
    $paths=[];
    foreach (karpovka_header_navigation_items() as $key=>$item) {
        if (is_array($hidden) && !empty($hidden[$key])) $paths[]=wp_parse_url(home_url($item['path']),PHP_URL_PATH);
    }
    $items=[];
    foreach (karpovka_header_navigation_items() as $item) $items[]=['label'=>$item['label'],'url'=>home_url($item['path'])];
    return ['hiddenPaths'=>$paths,'items'=>$items];
}

// Fetch the current public menu state independently of a cached page/header.
add_action('wp_ajax_karpovka_header_navigation_state','karpovka_header_navigation_ajax');
add_action('wp_ajax_nopriv_karpovka_header_navigation_state','karpovka_header_navigation_ajax');
function karpovka_header_navigation_ajax() {
    nocache_headers();
    wp_send_json_success(karpovka_header_navigation_state());
}
add_action('wp_footer','karpovka_header_navigation_footer',100);
function karpovka_header_navigation_footer() {
    $config=array_merge(karpovka_header_navigation_state(),['endpoint'=>admin_url('admin-ajax.php')]);
    echo '<script id="karpovka-header-navigation-config">window.karpovkaHeaderNavigation='.wp_json_encode($config,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT).';</script>';
    echo <<<'KPNAVSCRIPT'
<script id="karpovka-header-navigation-inline">
(() => {
 'use strict';
 const config=window.karpovkaHeaderNavigation;
 if(!config)return;
 const normalize=value=>{try{return new URL(value,location.href).pathname.replace(/\/+$/,'')||'/';}catch{return '';}};
 const apply=state=>{
  if(!Array.isArray(state.hiddenPaths))return;
  const paths=new Set(state.hiddenPaths.map(normalize));
  if(Array.isArray(state.items)){
   for(const [selector,mobile] of [['.nav__links',false],['.nav__mobile',true]]){
    const root=document.querySelector(selector);if(!root)continue;
    let before=mobile?root.querySelector('.nav__mobile-cta, .nav__mobile-socials'):null;
    for(const entry of [...state.items].reverse()){
     const pathname=normalize(entry.url);if(paths.has(pathname))continue;
     let link=Array.from(root.querySelectorAll(mobile?'.nav__mobile-link':'li > a')).find(anchor=>normalize(anchor.href)===pathname);
     if(!link){
      link=document.createElement('a');link.href=entry.url;link.textContent=entry.label;
      if(mobile){
       link.className='nav__mobile-link';
       link.addEventListener('click',()=>{const burger=document.getElementById('burger');if(burger?.getAttribute('aria-expanded')==='true')burger.click();});
      }
      if(pathname===normalize(location.href)){link.classList.add('is-current');link.setAttribute('aria-current','page');}
      if(!mobile){const li=document.createElement('li');li.append(link);}
     }
     const item=mobile?link:link.parentElement;
     root.insertBefore(item,before);before=item;
    }
   }
  }
  document.querySelectorAll('.nav__links > li, .nav__mobile-link').forEach(item=>{
   const link=item.matches('a')?item:item.querySelector('a[href]');
   if(!link)return;
   if(paths.has(normalize(link.href))){
    if(!item.hasAttribute('data-kp-nav-hidden'))item.dataset.kpNavDisplay=item.style.display;
    item.dataset.kpNavHidden='1';item.hidden=true;item.style.setProperty('display','none','important');
   }else if(item.hasAttribute('data-kp-nav-hidden')){
    item.hidden=false;item.style.display=item.dataset.kpNavDisplay||'';
    delete item.dataset.kpNavHidden;delete item.dataset.kpNavDisplay;
   }
  });
 };
 apply(config);
 const refresh=async()=>{
  try{
   const url=new URL(config.endpoint,location.href);
   url.searchParams.set('action','karpovka_header_navigation_state');url.searchParams.set('_',Date.now());
   const response=await fetch(url,{cache:'no-store',credentials:'same-origin'});
   if(!response.ok)return;
   const result=await response.json();if(result.success)apply(result.data);
  }catch{/* Server-rendered navigation stays available when the request fails. */}
 };
 refresh();
 window.addEventListener('pageshow',event=>{if(event.persisted)refresh();});
})();

</script>
KPNAVSCRIPT;
}

function karpovka_header_navigation_sanitize($input) {
    $clean=[];
    foreach (karpovka_header_navigation_items() as $key=>$item) {
        $clean[$key]=is_array($input) && isset($input[$key]) && in_array($input[$key],[1,'1'],true) ? 1 : 0;
    }
    return $clean;
}

add_action('admin_init',function () {
    register_setting('karpovka_header_navigation','karpovka_header_hidden_links',[
        'type'=>'array','sanitize_callback'=>'karpovka_header_navigation_sanitize','default'=>[],
    ]);
});
add_filter('option_page_capability_karpovka_header_navigation',function () { return 'edit_theme_options'; });
add_action('admin_menu',function () {
    add_theme_page('Меню шапки','Меню шапки','edit_theme_options','karpovka-header-navigation','karpovka_header_navigation_page');
});

add_action('admin_post_karpovka_header_navigation_save','karpovka_header_navigation_save');
function karpovka_header_navigation_save() {
    if (!current_user_can('edit_theme_options')) wp_die('Недостаточно прав для изменения меню.');
    check_admin_referer('karpovka_header_navigation_save');
    $input=get_option('karpovka_header_hidden_links',[]);
    $hidden=karpovka_header_navigation_sanitize($input);
    if (isset($_POST['kp_header_key'],$_POST['kp_header_hidden']) && is_string($_POST['kp_header_key'])) {
        $key=wp_unslash($_POST['kp_header_key']);
        if (!array_key_exists($key,$hidden) || !in_array($_POST['kp_header_hidden'],['0','1'],true)) wp_die('Неверный пункт меню.');
        $hidden[$key]=(int)$_POST['kp_header_hidden'];
    } else {
        // Compatibility with forms opened before this update.
        $toggle=isset($_POST['kp_header_toggle']) && is_string($_POST['kp_header_toggle']) ? wp_unslash($_POST['kp_header_toggle']) : '';
        if (array_key_exists($toggle,$hidden)) $hidden[$toggle]=$hidden[$toggle] ? 0 : 1;
    }
    update_option('karpovka_header_hidden_links',$hidden);
    if (karpovka_header_navigation_sanitize(get_option('karpovka_header_hidden_links',[])) !== $hidden) wp_die('Настройки меню не сохранились. Обновите страницу и повторите действие.');
    wp_safe_redirect(admin_url('themes.php?page=karpovka-header-navigation&updated=1'));
    exit;
}

function karpovka_header_navigation_page() {
    if (!current_user_can('edit_theme_options')) return;
    $hidden=get_option('karpovka_header_hidden_links',[]);
    if (!is_array($hidden)) $hidden=[];
    ?>
    <div class="wrap"><h1>Меню шапки</h1>
    <p>Нажмите «Скрыть» или «Показать» — изменение сохраняется сразу. Настройка действует на компьютере и в мобильном меню. Сами страницы сохраняются.</p>
    <?php if (!empty($_GET['updated'])) : ?><div class="notice notice-success"><p>Меню шапки сохранено.</p></div><?php endif; ?>
    <table class="widefat striped" style="max-width:760px"><thead><tr><th>Страница</th><th>Состояние</th><th>Действие</th></tr></thead><tbody>
    <?php foreach (karpovka_header_navigation_items() as $key=>$item) : $is_hidden=!empty($hidden[$key]); ?>
    <tr><td><strong><?php echo esc_html($item['label']); ?></strong><br><span><?php echo esc_html($item['path']); ?></span></td>
    <td data-header-status><?php echo $is_hidden ? 'Скрыта' : 'Показывается'; ?></td>
    <td><form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
    <input type="hidden" name="action" value="karpovka_header_navigation_save">
    <input type="hidden" name="kp_header_key" value="<?php echo esc_attr($key); ?>">
    <input type="hidden" name="kp_header_hidden" value="<?php echo $is_hidden ? '0' : '1'; ?>">
    <?php wp_nonce_field('karpovka_header_navigation_save'); ?>
    <button type="submit" class="button"><?php echo $is_hidden ? 'Показать' : 'Скрыть'; ?></button></form></td></tr>
    <?php endforeach; ?></tbody></table>
    </div>
    <?php
}
