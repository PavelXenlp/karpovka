<?php
if (!defined('ABSPATH')) exit;
if (!function_exists('karpovka_initialize_home_offers')) require_once __DIR__ . '/home_offers.php';

function karpovka_highlight_conditions($value) {
    if (is_array($value)) return $value;
    $rows=[];
    foreach (preg_split('/\r\n|\r|\n/',(string)$value) as $line) {
        $parts=explode('|',$line,2);$text=trim(end($parts));
        if ($text!=='') $rows[]=['icon'=>count($parts)>1 ? trim($parts[0]) : 'fa-regular fa-circle','text'=>$text];
    }
    return $rows;
}

function karpovka_home_highlights_data($id) {
    $value = get_post_meta($id, '_karpovka_home_highlights', true);
    if (is_array($value)) {
        $original = $value;
        $old = karpovka_visibility_raw_meta($id, 'offers_sections');
        $sections = offers_sections_get_block_sections($old, 'home-promotions');
        foreach (($value['offers']['slides'] ?? []) as $index=>$slide) {
            if (array_key_exists('conditions',$slide)) continue;
            foreach (($sections[0]['cards'] ?? []) as $card) {
                if (($slide['title'] ?? '') !== ($card['title'] ?? '')) continue;
                $body = $card['modal_text'] ?? '';
                foreach (($card['conditions'] ?? []) as $condition) if (!empty($condition['text'])) $body .= "\n".$condition['text'];
                if (!empty($card['price'])) $body .= "\n".$card['price'].' '.($card['price_unit'] ?? '');
                if (!empty($card['includes'])) $body .= "\n".$card['includes'];
                if (($slide['modal_text'] ?? '') !== trim($body)) continue;
                $value['offers']['slides'][$index] = array_merge($slide, karpovka_highlight_modal_fields($card));
                break;
            }
        }
        if ($value !== $original) update_post_meta($id,'_karpovka_home_highlights',$value);
        return karpovka_highlight_seed_special($id,$value);
    }
    karpovka_initialize_home_offers($id);
    $old = karpovka_visibility_raw_meta($id, 'offers_sections');
    $sections = offers_sections_get_block_sections($old, 'home-promotions');
    $cards = $sections[0]['cards'] ?? [];
    $value = ['offers'=>['label'=>'Актуальная акция','slides'=>[]], 'events'=>['label'=>'Афиша','slides'=>[]]];
    foreach ($cards as $card) {
        if (!is_array($card)) continue;
        $body = $card['modal_text'] ?? '';
        foreach (($card['conditions'] ?? []) as $condition) if (!empty($condition['text'])) $body .= "\n" . $condition['text'];
        if (!empty($card['price'])) $body .= "\n" . $card['price'] . ' ' . ($card['price_unit'] ?? '');
        if (!empty($card['includes'])) $body .= "\n" . $card['includes'];
        $value['offers']['slides'][] = array_merge(['title'=>$card['title'] ?? '', 'description'=>$card['desc'] ?? '',
            'image'=>$card['image'] ?? '', 'button'=>'Подробнее', 'modal_title'=>$card['title'] ?? '',
            'modal_text'=>trim($body), 'modal_image'=>$card['image'] ?? '', 'link_text'=>'Все акции',
            'link'=>karpovka_home_highlights_offers_url(), 'hidden'=>!empty($card['_kp_hidden']) ? 1 : 0], karpovka_highlight_modal_fields($card));
    }
    update_post_meta($id, '_karpovka_home_highlights', $value);
    return karpovka_highlight_seed_special($id,$value);
}

function karpovka_highlight_seed_special($id,$value) {
    if (get_post_meta($id,'_kp_highlight_special_seed_v1',true)) return $value;
    $cards=[];
    $ids=get_posts(['post_type'=>'page','post_status'=>'publish','posts_per_page'=>1,'meta_key'=>'_wp_page_template','meta_value'=>'stock.php','fields'=>'ids']);
    foreach ($ids as $source_id) {
        $sections=offers_sections_get_block_sections(karpovka_visibility_raw_meta($source_id,'offers_sections'),'current');
        foreach ($sections as $section) foreach (($section['cards'] ?? []) as $card) if (is_array($card)) $cards[]=$card;
    }
    $selected=null;
    foreach ($cards as $card) if (trim($card['title'] ?? '')==='Спецпредложение') { $selected=$card;break; }
    if (!$selected) return $value; // Retry when source page is available; never invent an offer.
    $slide=array_merge(['title'=>$selected['title'],'description'=>$selected['desc'] ?? '',
        'image'=>$selected['image'] ?? '', 'button'=>'Подробнее','modal_title'=>$selected['title'],
        'modal_image'=>$selected['image'] ?? '', 'link_text'=>'Все акции','link'=>karpovka_home_highlights_offers_url(),'hidden'=>0],karpovka_highlight_modal_fields($selected));
    $slides=$value['offers']['slides'] ?? [];
    foreach ($slides as $index=>$existing) if (trim($existing['title'] ?? '')==='Спецпредложение') { unset($slides[$index]);break; }
    array_unshift($slides,$slide);
    $value['offers']['slides']=array_values($slides);
    update_post_meta($id,'_karpovka_home_highlights',$value);
    update_post_meta($id,'_kp_highlight_special_seed_v1',1);
    return $value;
}

function karpovka_highlight_modal_fields($card) {
    $conditions=[];
    foreach (($card['conditions'] ?? []) as $condition) if (!empty($condition['text'])) $conditions[]=($condition['icon'] ?? 'fa-regular fa-circle').' | '.$condition['text'];
    return ['badge_hot'=>empty($card['badge_hot']) ? 0 : 1,'modal_text'=>$card['modal_text'] ?? '', 'modal_meta'=>$card['meta'] ?? '', 'modal_badge'=>$card['badge_text'] ?? '',
        'conditions'=>implode("\n",$conditions),'includes_title'=>empty($card['includes']) ? '' : 'Что входит',
        'includes'=>$card['includes'] ?? '', 'price'=>$card['price'] ?? '', 'price_unit'=>$card['price_unit'] ?? ''];
}

function karpovka_home_highlights_offers_url() {
    $ids = get_posts(['post_type'=>'page','post_status'=>'publish','posts_per_page'=>1,
        'meta_key'=>'_wp_page_template','meta_value'=>'stock.php','fields'=>'ids']);
    return $ids ? get_permalink($ids[0]) : '';
}

function karpovka_home_highlights_slide_fields($panel, $index, $slide) {
    $prefix = 'kp_highlights[' . $panel . '][slides][' . $index . ']';
    $hidden = !empty($slide['hidden']);
    ?>
    <div class="kp-highlight-row" style="border:1px solid #ccd0d4;padding:16px;margin:12px 0;background:#fff">
        <p><strong>Слайд</strong> <button type="button" class="button" data-kph-toggle><?php echo $hidden ? 'Показать' : 'Скрыть'; ?></button>
        <button type="button" class="button" data-kph-up>↑</button> <button type="button" class="button" data-kph-down>↓</button>
        <button type="button" class="button-link-delete" data-kph-delete>Удалить</button>
        <input type="hidden" data-kph-hidden name="<?php echo esc_attr($prefix); ?>[hidden]" value="<?php echo $hidden ? '1' : '0'; ?>"></p>
        <p data-kph-status <?php if (!$hidden) echo 'hidden'; ?>>Слайд скрыт на сайте. Данные сохранены. Нажмите «Показать», чтобы редактировать.</p>
        <fieldset data-kph-fields <?php if ($hidden) echo 'inert style="opacity:.45;pointer-events:none"'; ?>>
        <div style="padding:14px;border:1px solid #c6a364;margin:12px 0;background:#fbf8f0"><h4 style="margin:0 0 8px">1. Что происходит при нажатии на весь слайд</h4>
        <p><label>Действие слайда:<br><select name="<?php echo esc_attr($prefix.'[interaction]'); ?>" data-kph-interaction>
        <option value="modal" <?php if (($slide['interaction'] ?? 'modal')!=='link') echo 'selected'; ?>>Открыть модальное окно</option>
        <option value="link" <?php if (($slide['interaction'] ?? '')==='link') echo 'selected'; ?>>Перейти по ссылке</option>
        </select></label></p>
        <p data-kph-direct-fields <?php if (($slide['interaction'] ?? 'modal')!=='link') echo 'hidden'; ?>><label>Адрес перехода со слайда:<br><input type="text" inputmode="url" class="widefat" name="<?php echo esc_attr($prefix.'[slide_url]'); ?>" value="<?php echo esc_attr($slide['slide_url'] ?? ''); ?>" placeholder="https://example.ru/page/ или /stock/"></label><br><span class="description">Клик по слайду сразу ведёт на этот адрес. Модальное окно не открывается.</span></p>
        <p data-kph-modal-fields <?php if (($slide['interaction'] ?? '')==='link') echo 'hidden'; ?> class="description">Клик по слайду открывает окно. Его содержимое и кнопку заполните ниже.</p></div>
        <h4>2. Содержимое слайда</h4>
        <?php
        $highlight_editor=true;
        $field_prefix=$prefix;
        $c=$slide;
        foreach (['desc'=>'description','meta'=>'modal_meta','badge_text'=>'modal_badge'] as $field=>$old_field) $c[$field]=$slide[$old_field] ?? '';
        $c['conditions']=karpovka_highlight_conditions($slide['conditions'] ?? []);
        include __DIR__.'/offer_card_fields.php';
        ?>
        <p><label>Текст кнопки на слайде:<br><input class="widefat" name="<?php echo esc_attr($prefix.'[button]'); ?>" value="<?php echo esc_attr($slide['button'] ?? ''); ?>" placeholder="Подробнее / Купить / Смотреть афишу"></label><br><span class="description">Показывается внизу слайда. Пусто — кнопка не видна, клик по слайду работает как обычно.</span></p>
<p data-kph-modal-fields <?php if (($slide['interaction'] ?? '')==='link') echo 'hidden'; ?>><label>Картинка для модального окна (опц.):<br><input type="text" class="widefat" name="<?php echo esc_attr($prefix.'[modal_image]'); ?>" value="<?php echo esc_attr($slide['modal_image'] ?? ''); ?>" placeholder="https://... или /wp-content/uploads/..."> <button type="button" class="button" data-kph-media>Выбрать</button></label><br><span class="description">Если пусто — берётся фон слайда.</span></p>
        <div data-kph-modal-fields <?php if (($slide['interaction'] ?? '')==='link') echo 'hidden'; ?> style="padding:14px;border:1px solid #ccd0d4;margin:12px 0"><h4 style="margin:0 0 8px">4. Кнопка внутри модального окна</h4>
        <p><label>Текст кнопки:<br><input class="widefat" name="<?php echo esc_attr($prefix.'[link_text]'); ?>" value="<?php echo esc_attr($slide['link_text'] ?? ''); ?>" placeholder="Например: Все акции"></label></p>
        <p><label>Адрес кнопки:<br><input type="text" inputmode="url" class="widefat" name="<?php echo esc_attr($prefix.'[link]'); ?>" value="<?php echo esc_attr($slide['link'] ?? ''); ?>" placeholder="https://example.ru/page/ или /stock/"></label></p>
        <p class="description">Эта ссылка действует только на кнопку внутри окна. Заполните и текст, и адрес, чтобы кнопка отображалась. Это отдельная настройка от адреса перехода со слайда.</p></div>
        </fieldset>
    </div>
    <?php
}

function karpovka_home_highlights_box($post) {
    $data = karpovka_home_highlights_data($post->ID);
    wp_nonce_field('kp_highlights_save', 'kp_highlights_nonce');
    echo '<style>[data-kph-panel] [hidden]{display:none!important}[data-kph-panel] .ofs-cond-row{display:flex;gap:6px;align-items:center;margin-bottom:6px}[data-kph-panel] .ofs-cond-row input{width:45%}[data-kph-panel] .ofs-card-img-preview{max-width:180px;height:auto;display:block;margin-bottom:6px}</style>';
    echo '<p>Пустые поля не заменяются текстом по умолчанию. При двух и более видимых слайдах включается автоматическая смена. Скрытие сохраняет все данные.</p>';
    foreach (['offers'=>'Левая половина — акция','events'=>'Правая половина — афиша'] as $key=>$name) {
        $panel = $data[$key] ?? [];
        echo '<div data-kph-panel="'.esc_attr($key).'"><h3>'.esc_html($name).'</h3><p><label>Надзаголовок<br><input class="widefat" name="kp_highlights['.esc_attr($key).'][label]" value="'.esc_attr($panel['label'] ?? '').'"></label></p><div data-kph-rows>';
        foreach (($panel['slides'] ?? []) as $index=>$slide) karpovka_home_highlights_slide_fields($key,$index,$slide);
        echo '</div><button type="button" class="button" data-kph-add>Добавить слайд</button><template data-kph-template>';
        karpovka_home_highlights_slide_fields($key,'__INDEX__',[]);
        echo '</template></div>';
    }
    // Keep controls available even when the editor footer scripts are delayed or omitted.
    karpovka_highlights_admin_script();
}

add_action('save_post_page', function ($id) {
    if (empty($_POST['kp_highlights_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['kp_highlights_nonce'])), 'kp_highlights_save')
        || !current_user_can('edit_post',$id) || (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || wp_is_post_revision($id)) return;
    $input = isset($_POST['kp_highlights']) && is_array($_POST['kp_highlights']) ? wp_unslash($_POST['kp_highlights']) : [];
    $clean = [];
    foreach (['offers','events'] as $panel) {
        $raw = isset($input[$panel]) && is_array($input[$panel]) ? $input[$panel] : [];
        $clean[$panel] = ['label'=>sanitize_text_field($raw['label'] ?? ''),'slides'=>[]];
        foreach (($raw['slides'] ?? []) as $slide) {
            if (!is_array($slide)) continue;
            if (array_key_exists('desc',$slide)) {
    $slide['description']=$slide['desc'];
    $slide['modal_meta']=$slide['meta'] ?? '';
    $slide['modal_badge']=$slide['badge_text'] ?? '';
    $slide['modal_title']=$slide['title'] ?? '';
    if (empty($slide['modal_image'])) {
        $slide['modal_image']=$slide['image'] ?? '';
    }
    $slide['includes_title']=empty($slide['includes']) ? '' : 'Что входит';
}
            $row = ['hidden'=>empty($slide['hidden']) ? 0 : 1];
            $row['interaction']=($slide['interaction'] ?? '')==='link' ? 'link' : 'modal';
            $row['slide_url']=esc_url_raw(is_string($slide['slide_url'] ?? null) ? $slide['slide_url'] : '');
            $row['badge_hot']=empty($slide['badge_hot']) ? 0 : 1;
            foreach (['title','description','image','button','modal_title','modal_text','modal_image','link_text','link','modal_badge','modal_meta','includes_title','includes','price','price_unit'] as $field) {
    $text = isset($slide[$field]) && is_scalar($slide[$field]) ? (string)$slide[$field] : '';
    if ($field === 'modal_text') {
        $row[$field] = wp_kses_post($text);
        continue;
    }
    $row[$field] = in_array($field,['image','modal_image','link'],true) ? esc_url_raw($text)
        : (in_array($field,['description','conditions','includes'],true) ? sanitize_textarea_field($text) : sanitize_text_field($text));
}
            $row['conditions']=[];
            foreach (karpovka_highlight_conditions($slide['conditions'] ?? []) as $condition) {
                if (!is_array($condition)) continue;
                $row['conditions'][]=['icon'=>sanitize_text_field($condition['icon'] ?? ''),'text'=>sanitize_text_field($condition['text'] ?? '')];
            }
            $clean[$panel]['slides'][] = $row;
        }
    }
    update_post_meta($id,'_karpovka_home_highlights',$clean);
});

add_action('admin_enqueue_scripts',function ($hook) {
    if (!in_array($hook,['post.php','post-new.php'],true)) return;
    wp_enqueue_media();
});
add_action('wp_enqueue_scripts',function () {
    if (!is_front_page() && !is_page_template('index.php')) return;
    wp_enqueue_style('kp-home-highlights',get_template_directory_uri().'/assets/css/home-highlights.css',[],filemtime(__DIR__.'/../assets/css/home-highlights.css'));
});

function karpovka_highlights_admin_script() {
    echo <<<'KPH_ADMIN_CODE'
<script>
(() => {
 'use strict';
 if(window.karpovkaHighlightsAdminReady)return;
 window.karpovkaHighlightsAdminReady=true;
 document.addEventListener('change',event=>{
  if(!event.target.matches('[data-kph-interaction]'))return;
  const row=event.target.closest('.kp-highlight-row'),direct=event.target.value==='link';
  row.querySelectorAll('[data-kph-modal-fields]').forEach(fields=>{fields.hidden=direct;});
  row.querySelector('[data-kph-direct-fields]').hidden=!direct;
 });
 document.addEventListener('click', event => {
  const button=event.target.closest('button');
  const panel=button?.closest('[data-kph-panel]');
  if(!panel)return;
  if(!button.matches('[data-kph-condition-delete],[data-kph-condition-add],[data-kph-add],[data-kph-toggle],[data-kph-delete],[data-kph-up],[data-kph-down],[data-kph-media]'))return;
  event.preventDefault();
  event.stopPropagation();
  const rows=panel.querySelector('[data-kph-rows]');
  const row=button.closest('.kp-highlight-row');
  if(button.hasAttribute('data-kph-condition-delete'))button.closest('[data-kph-condition]').remove();
  if(button.hasAttribute('data-kph-condition-add')){
   const list=row.querySelector('[data-kph-conditions]');
   const next=Array.from(list.querySelectorAll('input[name]')).reduce((max,input)=>Math.max(max,Number(input.name.match(/\[conditions\]\[(\d+)\]/)?.[1]??-1)),-1)+1;
   const wrapper=document.createElement('div');wrapper.className='ofs-cond-row';wrapper.dataset.kphCondition='';
   for(const [key,placeholder] of [['icon','fa-regular fa-calendar'],['text','Пн — Чт']]){
    const input=document.createElement('input');input.type='text';input.name=`${list.dataset.prefix}[conditions][${next}][${key}]`;input.placeholder=placeholder;input.setAttribute('aria-label',key==='icon'?'Иконка условия':'Текст условия');wrapper.append(input);
   }
   const remove=document.createElement('button');remove.type='button';remove.className='button';remove.dataset.kphConditionDelete='';remove.textContent='−';remove.setAttribute('aria-label','Удалить условие');wrapper.append(remove);list.append(wrapper);
  }
  if(button.hasAttribute('data-kph-add')){
   const next=Array.from(rows.querySelectorAll('input[name]')).reduce((max,input)=>Math.max(max,Number(input.name.match(/\[slides\]\[(\d+)\]/)?.[1]??-1)), -1)+1;
   rows.insertAdjacentHTML('beforeend',panel.querySelector('template').innerHTML.replaceAll('__INDEX__',String(next)));
  }
  if(button.hasAttribute('data-kph-toggle')){
   const input=row.querySelector('[data-kph-hidden]');
   const hidden=input.value!=='1'; input.value=hidden?'1':'0';
   button.textContent=hidden?'Показать':'Скрыть';
   const fields=row.querySelector('fieldset'); fields.inert=hidden;
   fields.style.opacity=hidden?'.45':''; fields.style.pointerEvents=hidden?'none':'';
   row.querySelector('[data-kph-status]').hidden=!hidden;
  }
  if(button.hasAttribute('data-kph-delete')&&confirm('Удалить слайд? Для сохранения данных используйте «Скрыть».'))row.remove();
  if(button.hasAttribute('data-kph-up')&&row.previousElementSibling)rows.insertBefore(row,row.previousElementSibling);
  if(button.hasAttribute('data-kph-down')&&row.nextElementSibling)rows.insertBefore(row.nextElementSibling,row);
  if(button.hasAttribute('data-kph-media')){
   const frame=wp.media({title:'Изображение слайда',multiple:false,library:{type:'image'}});
   frame.on('select',()=>{button.parentElement.querySelector('input').value=frame.state().get('selection').first().toJSON().url;}); frame.open();
  }
 },true);
})();

</script>
KPH_ADMIN_CODE;
}

function karpovka_highlights_front_script() {
    echo <<<'KPH_FRONT_CODE'
<script>
(() => {
 'use strict';
 document.querySelectorAll('[data-home-highlight]').forEach(panel=>{
  const slides=Array.from(panel.querySelectorAll('[data-highlight-slide]'));
  if(panel.dataset.highlightReady)return;
  panel.dataset.highlightReady='1';
  if(slides.length<2)return;
  let index=0,paused=matchMedia('(prefers-reduced-motion: reduce)').matches,timer;
  const pauseButton=panel.querySelector('[data-highlight-pause]');
  const dots=Array.from(panel.querySelectorAll('[data-highlight-dot]'));
  const show=next=>{ index=(next+slides.length)%slides.length;slides.forEach((slide,i)=>{slide.hidden=i!==index;});dots.forEach((dot,i)=>dot.setAttribute('aria-current',i===index?'true':'false')); };
  const schedule=()=>{clearInterval(timer);if(!paused)timer=setInterval(()=>{
   if(document.hidden||panel.matches(':hover')||panel.contains(document.activeElement)||document.querySelector('.fishing-modal:not([hidden])'))return;
   show(index+1);
  },6000);};
  panel.querySelector('[data-highlight-prev]').addEventListener('click',()=>{show(index-1);schedule();});
  panel.querySelector('[data-highlight-next]').addEventListener('click',()=>{show(index+1);schedule();});
  dots.forEach((dot,i)=>dot.addEventListener('click',()=>{show(i);schedule();}));
  const updatePause=()=>{pauseButton.textContent=paused?'▶':'Ⅱ';pauseButton.setAttribute('aria-label',paused?'Включить автоматическую смену':'Остановить автоматическую смену');};
  if(pauseButton)pauseButton.addEventListener('click',()=>{paused=!paused;updatePause();schedule();});
  let start=null,swiped=false;
  panel.addEventListener('touchstart',e=>{start=e.touches[0].clientX;swiped=false;},{passive:true});
  panel.addEventListener('touchend',e=>{if(start!==null&&Math.abs(e.changedTouches[0].clientX-start)>50){swiped=true;show(index+(e.changedTouches[0].clientX<start?1:-1));schedule();}start=null;},{passive:true});
  panel.addEventListener('click',e=>{if(swiped&&e.target.closest('.home-highlights__link')){e.preventDefault();e.stopPropagation();swiped=false;}},true);
  if(pauseButton)updatePause();show(0);schedule();
 });
})();

</script>
KPH_FRONT_CODE;
}
