<?php
/** Направления и источники заявок. Контакты остаются в закрытой админке. */
if (!defined('ABSPATH')) exit;

function karpovka_request_directions() {
    return ['accommodation'=>'Проживание','houses'=>'Дома и номера','spa'=>'СПА','bath'=>'Банный комплекс',
        'gazebos'=>'Беседки','cafe'=>'Кафе','events'=>'Мероприятия','activities'=>'Активный отдых','fishing'=>'Рыбалка',
        'loyalty'=>'Программа лояльности','certificates'=>'Подарочные сертификаты','offers'=>'Акции',
        'questions'=>'Вопросы','callback'=>'Обратный звонок','general'=>'Другие обращения'];
}
function karpovka_request_forms() {
    return ['service-request'=>'Заявка на услуги','hero-booking'=>'Бронирование с главного экрана','house-booking'=>'Бронирование дома / номера',
        'accommodation-selection'=>'Подбор проживания','booking-modal'=>'Окно «Оставить заявку»',
        'callback-modal'=>'Окно «Обратный звонок»','contacts-callback'=>'Форма в контактах',
        'feedback'=>'Обратная связь','faq-question'=>'Вопрос из FAQ','certificate-builder'=>'Конструктор сертификата',
        'site-review'=>'Форма отзыва','other'=>'Другая форма'];
}
function karpovka_request_groups() {
    return ['services'=>'Заявки на услуги','modal-booking'=>'Бронь из модального окна','booking'=>'Бронь домов и номеров',
        'callback'=>'Обратный звонок','questions'=>'Вопросы и обращения','certificates'=>'Сертификаты'];
}
function karpovka_request_group($type,$fields,$direction) {
    $form=$fields['form_key'] ?? '';
    if ($type==='service' || $form==='service-request') return 'services';
    if ($type==='certificate' || $form==='certificate-builder') return 'certificates';
    if (in_array($form,['hero-booking','booking-modal'],true)) return 'modal-booking';
    if (in_array($form,['house-booking','accommodation-selection'],true)) return 'booking';
    if (in_array($form,['callback-modal','contacts-callback'],true)) return 'callback';
    if (in_array($form,['faq-question','feedback'],true)) return 'questions';
    if ($type==='booking') return !empty($fields['house']) || !empty($fields['format'])?'booking':'modal-booking';
    return $type==='callback'?'callback':'questions';
}
function karpovka_selected_request_group() {
    $value=isset($_GET['request_group']) && is_string($_GET['request_group'])?sanitize_key($_GET['request_group']):'';
    return isset(karpovka_request_groups()[$value])?$value:'';
}
function karpovka_repair_request_filter_args($args) {
    $post_type=$args['post_type'] ?? null;
    if (!in_array($post_type,['Array','karpovka_request','certificate_request'],true)) return null;
    $group=isset($args['request_group']) && is_string($args['request_group'])?$args['request_group']:'';
    if ($post_type!=='Array' && !isset($args['karpovka_request_category']) && !isset($args['karpovka_request_form']) && (!$group || isset(karpovka_request_groups()[$group]))) return null;
    $fixed=['post_type'=>'karpovka_request'];
    if (isset(karpovka_request_groups()[$group])) $fixed['request_group']=$group;
    elseif ($post_type==='certificate_request') $fixed['request_group']='certificates';
    foreach (['post_status','orderby','order'] as $key) if (isset($args[$key]) && is_string($args[$key])) $fixed[$key]=sanitize_key($args[$key]);
    if (isset($args['s']) && is_string($args['s'])) $fixed['s']=sanitize_text_field($args['s']);
    foreach (['paged','m'] as $key) if (isset($args[$key]) && is_scalar($args[$key])) $fixed[$key]=absint($args[$key]);
    return $fixed;
}
add_action('admin_init',function () {
    if (!current_user_can('read') || wp_doing_ajax()) return;
    if ($args=karpovka_repair_request_filter_args($_GET)) {
        wp_safe_redirect(add_query_arg($args,admin_url('edit.php')));
        exit;
    }
},1);
add_action('init',function () {
    foreach (['karpovka_request_category'=>['Направления заявок',true],'karpovka_request_form'=>['Формы заявок',false],'karpovka_request_group'=>['Назначение заявки',false]] as $taxonomy=>$settings) {
        register_taxonomy($taxonomy,['karpovka_request','certificate_request'],[
            'labels'=>['name'=>$settings[0],'singular_name'=>$settings[0],'menu_name'=>$settings[0]],
            'public'=>false,'publicly_queryable'=>false,'show_ui'=>false,'show_in_rest'=>false,
            'show_admin_column'=>false,'hierarchical'=>$settings[1],'rewrite'=>false,'query_var'=>false,
            'meta_box_cb'=>$settings[1]?null:false,'capabilities'=>['manage_terms'=>'read','edit_terms'=>'read','delete_terms'=>'manage_options','assign_terms'=>'read'],
        ]);
    }
});

add_action('admin_menu',function () {
    $parent='edit.php?post_type=karpovka_request';
    remove_submenu_page($parent,'edit.php?post_type=certificate_request');
    foreach (karpovka_request_groups() as $slug=>$label) {
        add_submenu_page($parent,$label,$label,'read',$parent.'&request_group='.$slug);
    }
},30);
add_filter('submenu_file',function ($file,$parent) {
    $group=karpovka_selected_request_group();
    return $parent==='edit.php?post_type=karpovka_request' && $group?$parent.'&request_group='.$group:$file;
},10,2);

function karpovka_request_context($page,$type,$fields) {
    $templates=['accommodation.php'=>'accommodation','house.php'=>'houses','spa-page.php'=>'spa','bath-page.php'=>'bath',
        'gazebos.php'=>'gazebos','dining.php'=>'cafe','events.php'=>'events','wedding.php'=>'events','recreation.php'=>'activities',
        'fishing.php'=>'fishing','loyalty-program.php'=>'loyalty','gift-page.php'=>'certificates','stock.php'=>'offers','faq-page.php'=>'questions'];
    $direction=$type==='certificate'?'certificates':($templates[get_page_template_slug($page)] ?? '');
    if (!$direction && $page && get_post_type($page)==='karpovka_house') $direction='houses';
    if (!$direction && in_array($fields['form_key'] ?? '',['hero-booking','accommodation-selection'],true)) $direction='accommodation';
    if (($fields['form_key'] ?? '')==='house-booking') $direction='houses';
    if (!$direction) $direction=$type==='question'?'questions':($type==='callback'?'callback':'general');
    $forms=karpovka_request_forms();
    $form=$fields['form_key'] ?? '';
    if (!isset($forms[$form])) $form=['certificate'=>'certificate-builder','booking'=>'booking-modal','callback'=>'callback-modal','question'=>'faq-question','contact'=>'feedback'][$type] ?? 'other';
    $page_title=$page && get_post_status($page)==='publish'?get_the_title($page):'Не указана';
    $subject=trim($fields['request_subject'] ?? '');
    if (!$subject) $subject=trim($fields['house'] ?? '');
    if (!$subject) $subject=$page_title!=='Не указана'?$page_title:karpovka_request_directions()[$direction];
    return ['direction'=>$direction,'form'=>$form,'form_name'=>$forms[$form],'subject'=>$subject,'page_title'=>$page_title];
}

function karpovka_assign_request_terms($id,$taxonomy,$slug,$label) {
    $term=get_term_by('slug',$slug,$taxonomy);
    $term_id=$term?(int)$term->term_id:0;
    if (!$term_id) {
        $created=wp_insert_term($label,$taxonomy,['slug'=>$slug]);
        if (is_wp_error($created)) return false;
        $term_id=(int)$created['term_id'];
    }
    return !is_wp_error(wp_set_object_terms($id,[$term_id],$taxonomy,false));
}

function karpovka_categorize_request($id,$type,$fields,$page=0) {
    $context=karpovka_request_context($page,$type,$fields);
    update_post_meta($id,'_site_request_context',$context);
    update_post_meta($id,'_site_page_id',$page);
    $category=karpovka_assign_request_terms($id,'karpovka_request_category',$context['direction'],karpovka_request_directions()[$context['direction']]);
    $form=karpovka_assign_request_terms($id,'karpovka_request_form',$context['form'],$context['form_name']);
    if ($category && $form) update_post_meta($id,'_site_request_categorized_v1',1);
    karpovka_categorize_request_group($id,$type,$fields,$context);
}
function karpovka_categorize_request_group($id,$type,$fields,$context) {
    $group=karpovka_request_group($type,$fields,$context['direction'] ?? 'general');
    $context['group']=$group;
    update_post_meta($id,'_site_request_context',$context);
    if (karpovka_assign_request_terms($id,'karpovka_request_group',$group,karpovka_request_groups()[$group])) update_post_meta($id,'_site_request_form_group_v2',1);
}

// Обрабатывает прежние записи небольшими партиями, не меняя их содержимое.
add_action('admin_init',function () {
    if (!current_user_can('read') || wp_doing_ajax()) return;
    foreach (get_posts(['post_type'=>['karpovka_request','certificate_request'],'post_status'=>['private','publish','pending','draft'],
        'numberposts'=>200,'meta_key'=>'_site_request_form_group_v2','meta_compare'=>'NOT EXISTS']) as $post) {
        $fields=get_post_meta($post->ID,'_site_fields',true);
        $fields=is_array($fields)?$fields:[];
        if ($post->post_type==='certificate_request' && !$fields) {
            foreach (['name'=>'Заказчик','phone'=>'Телефон','email'=>'Почта'] as $field=>$label) if (preg_match('/^'.$label.':\s*(.+)$/mu',$post->post_content,$m)) $fields[$field]=sanitize_text_field($m[1]);
            if (preg_match('/^Сумма:\s*(.+)$/mu',$post->post_content,$m)) $fields['request_subject']='Сертификат на '.sanitize_text_field($m[1]);
            $fields['form_key']='certificate-builder';
            update_post_meta($post->ID,'_site_fields',$fields);
        }
        $source=get_post_meta($post->ID,'_site_source',true);
        $page=(int)get_post_meta($post->ID,'_site_page_id',true);
        if (!$page && $source) $page=url_to_postid($source);
        $type=$post->post_type==='certificate_request'?'certificate':(['Бронирование'=>'booking','Обратный звонок'=>'callback','Вопрос'=>'question','Обращение'=>'contact'][get_post_meta($post->ID,'_site_form_type',true)] ?? 'contact');
        $context=get_post_meta($post->ID,'_site_request_context',true);
        if (get_post_meta($post->ID,'_site_request_categorized_v1',true) && is_array($context)) karpovka_categorize_request_group($post->ID,$type,$fields,$context);
        else karpovka_categorize_request($post->ID,$type,$fields,$page);
    }
});

add_filter('update_post_term_count_statuses',function ($statuses,$taxonomy) {
    return in_array($taxonomy->name,['karpovka_request_category','karpovka_request_form','karpovka_request_group'],true)?['private','publish','pending','draft']:$statuses;
},10,2);
add_filter('wp_count_posts',function ($counts,$type,$perm) {
    if (!is_admin() || $type!=='karpovka_request') return $counts;
    $combined=clone $counts;
    foreach (wp_count_posts('certificate_request',$perm) as $status=>$number) $combined->$status=(int)($combined->$status ?? 0)+(int)$number;
    return $combined;
},10,3);

foreach (['karpovka_request','certificate_request'] as $post_type) {
    add_filter('manage_'.$post_type.'_posts_columns',function ($columns) {
        return ['cb'=>$columns['cb'],'title'=>'Заявка','request_form'=>'Форма',
            'request_subject'=>'На что заявка','site_phone'=>'Телефон','site_source'=>'Откуда пришла','date'=>'Дата'];
    },20);
    add_action('manage_'.$post_type.'_posts_custom_column',function ($column,$id) {
        $context=get_post_meta($id,'_site_request_context',true);
        $context=is_array($context)?$context:[];
        if ($column==='request_category') {
            $terms=get_the_terms($id,'karpovka_request_category');
            if (is_array($terms)) foreach ($terms as $term) echo '<a href="'.esc_url(add_query_arg(['post_type'=>'karpovka_request','karpovka_request_category'=>$term->slug],admin_url('edit.php'))).'">'.esc_html($term->name).'</a> ';
        }
        if ($column==='request_form') echo esc_html(karpovka_request_groups()[$context['group'] ?? ''] ?? ($context['form_name'] ?? ''));
        if ($column==='request_subject') echo esc_html($context['subject'] ?? '');
        if ($column==='site_source') {
            $source=get_post_meta($id,'_site_source',true);
            if ($source) echo '<a href="'.esc_url($source).'" target="_blank" rel="noopener">'.esc_html($context['page_title'] ?? 'Открыть страницу').'</a>';
            else echo 'Не сохранена в старой заявке';
        }
        if ($column==='site_phone' && get_post_type($id)==='certificate_request') {
            $fields=get_post_meta($id,'_site_fields',true);
            echo esc_html($fields['phone'] ?? '');
        }
    },20,2);
}

add_action('restrict_manage_posts',function ($post_type) {
    if (!in_array($post_type,['karpovka_request','certificate_request'],true)) return;
    echo '<label class="screen-reader-text" for="request_group">Вид формы</label><select name="request_group" id="request_group"><option value="">Все формы</option>';
    foreach (karpovka_request_groups() as $slug=>$label) echo '<option value="'.esc_attr($slug).'" '.selected(karpovka_selected_request_group(),$slug,false).'>'.esc_html($label).'</option>';
    echo '</select>';
    echo '<a class="button" href="'.esc_url(admin_url('edit.php?post_type=karpovka_request')).'">Сбросить фильтры</a>';
});
add_action('pre_get_posts',function ($query) {
    if (!is_admin() || !$query->is_main_query() || !in_array($query->get('post_type'),['karpovka_request','certificate_request'],true)) return;
    // Общий список содержит также заявки конструктора сертификатов.
    if ($query->get('post_type')==='karpovka_request') $query->set('_karpovka_request_list',true);
    $tax_query=[];
    if ($group=karpovka_selected_request_group()) $tax_query[]=['taxonomy'=>'karpovka_request_group','field'=>'slug','terms'=>$group];
    if ($tax_query) $query->set('tax_query',array_merge(['relation'=>'AND'],$tax_query));
});

// post_type остаётся строкой для админки и её формы фильтрации. Расширяем только SQL.
add_filter('posts_where',function ($where,$query) {
    if (!is_admin() || !$query->is_main_query() || !$query->get('_karpovka_request_list') || $query->get('post_type')!=='karpovka_request') return $where;
    global $wpdb;
    $column=$wpdb->posts.'.post_type';
    return preg_replace('~'.preg_quote($column,'~').'\s*=\s*\x27karpovka_request\x27~',
        $column." IN ('karpovka_request', 'certificate_request')",$where);
},10,2);
