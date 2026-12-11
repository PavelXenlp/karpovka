<?php
if (!defined('ABSPATH')) exit;

function karpovka_service_page($id=0) {
    $id=$id ?: get_the_ID();
    return ['spa-page.php'=>'СПА','bath-page.php'=>'Баня','recreation.php'=>'Активный отдых','dining.php'=>'Кафе'][get_page_template_slug($id)] ?? '';
}
function karpovka_service_settings($id) {
    return array_merge(['eyebrow'=>'Заявка на услуги','title'=>'Забронировать услугу','text'=>'Оставьте контакты, желаемые даты и пожелания. Администратор уточнит доступность и подтвердит запись.','image'=>'','phone'=>'+7 (985) 020-02-03','email'=>'karpovka59ru@yandex.ru'],(array)get_post_meta($id,'service_request_section',true));
}
function karpovka_service_request_box($post) {
    wp_nonce_field('karpovka_service_request','karpovka_service_request_nonce');
    $v=karpovka_service_settings($post->ID);
    foreach (['eyebrow'=>'Надзаголовок','title'=>'Заголовок','text'=>'Подзаголовок','phone'=>'Телефон в контактном блоке','email'=>'Email в контактном блоке'] as $key=>$label) {
        echo '<p><label><b>'.esc_html($label).'</b><input class="widefat" name="service_request_section['.$key.']" value="'.esc_attr($v[$key]).'"></label></p>';
    }
    echo '<p>Фон секции — #0e332b, без картинки. Поля формы: имя, телефон, email, желаемая дата, комментарий. Внизу страницы комментарий изначально пустой.</p><p>Получатель заявок задаётся отдельно: «Настройки → Уведомления с сайта → Почта для заявок». Контактный email выше показывается посетителям.</p>';
}
add_action('save_post_page',function($id){
    if (!isset($_POST['karpovka_service_request_nonce']) || !wp_verify_nonce($_POST['karpovka_service_request_nonce'],'karpovka_service_request') || !current_user_can('edit_post',$id) || wp_is_post_revision($id) || (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE)) return;
    $raw=wp_unslash($_POST['service_request_section'] ?? []);
    if (!is_array($raw)) return;
    $v=karpovka_service_settings($id);foreach(['eyebrow','title','text','phone','email'] as $key) if (array_key_exists($key,$raw)) $v[$key]=is_scalar($raw[$key]) ? sanitize_text_field($raw[$key]) : '';
    update_post_meta($id,'service_request_section',$v);
});
add_action('wp_footer',function(){
    $label=karpovka_service_page();if (!$label) return;
    ?>
    <script>
    (()=>{
      const label=<?php echo wp_json_encode($label); ?>;
      const modal=document.getElementById('site-modal-booking');if(!modal)return;
      modal.querySelector('.site-modal__title').textContent='Забронировать услугу';
      modal.querySelector('.site-modal__subtitle').textContent='Оставьте контакты и пожелания — администратор подтвердит запись.';
      document.addEventListener('click',event=>{
        const button=event.target.closest('a,button');if(!button||button.dataset.serviceProxy||button.closest('#site-modal-booking'))return;
        const detail=button.closest('.spa-prog-modal,.bath-modal,.act-modal');
        const hero=button.closest('.c-hero');
        if(button.matches('.js-open-modal-callback,[data-open-site-modal="callback"]'))return;
        const booking=button.matches('.js-open-modal-booking,[data-open-site-modal="booking"],[data-spa-modal-book],.act-modal__cta,.bath-modal__cta') || (detail && button.closest('.spa-prog-modal__foot,.act-modal__foot,.bath-modal__foot') && !button.matches('[data-spa-modal-close],[data-bath-modal-close],[data-act-modal-close]')) || (hero && /забронировать|записаться/iu.test(button.textContent));
        if(!booking)return;
        event.preventDefault();event.stopImmediatePropagation();
        const heading=detail?.querySelector('h2,h3')?.textContent.trim() || (!hero ? button.closest('section')?.querySelector('h2,h3')?.textContent.trim() : '');
        if(detail&&!detail.hidden){detail.hidden=true;detail.classList.remove('is-closing');window.__unlockScroll?.();}
        const proxy=document.createElement('button');proxy.type='button';proxy.hidden=true;proxy.dataset.serviceProxy='1';proxy.dataset.openSiteModal='booking';document.body.append(proxy);proxy.click();proxy.remove();
        const form=modal.querySelector('form');
        form.querySelector('[name="message"]').value=heading ? label+' — '+heading.replace(/\s+/g,' ') : label;
        form.querySelector('[name="name"]').focus({preventScroll:true});
      },true);
    })();
    </script>
    <style>
    .kp-service-request{position:relative;padding:90px 0 100px;background:#0e332b;background-image:none}
    .kp-service-request .acc-booking__inner{grid-template-columns:minmax(0,1fr) minmax(0,1fr)}
    .kp-service-request .acc-booking__copy,.kp-service-request__form{min-width:0}
    .kp-service-request__form{width:100%}
    .kp-service-request .site-modal__row{display:grid;grid-template-columns:1fr 1fr;gap:18px}
    .kp-service-request .site-modal__field{min-width:0}
    .kp-service-request input,.kp-service-request textarea{box-sizing:border-box;min-width:0;width:100%}
    .kp-service-request .site-modal__submit>.btn{width:100%}
    .kp-service-request .c-form-layout__contacts a{overflow-wrap:anywhere}
    @media(max-width:900px){.kp-service-request .acc-booking__inner{grid-template-columns:minmax(0,1fr)}}
    @media(max-width:600px){.kp-service-request .site-modal__row{grid-template-columns:1fr}}
    </style>
    <?php
},100);
