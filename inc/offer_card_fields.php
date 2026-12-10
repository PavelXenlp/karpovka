<?php if (!defined('ABSPATH')) exit; ?>
                                <p>
                                    <label>Изображение:</label>
                                    <br>

                                    <input
                                        type="hidden"
                                        name="<?php echo esc_attr($field_prefix); ?>[image]"
                                        value="<?php echo esc_url($c['image'] ?? ''); ?>"
                                        class="ofs-card-img"
                                        data-kp-media>

                                    <?php if (!empty($c['image'])) : ?>

                                        <img
                                            src="<?php echo esc_url($c['image']); ?>"
                                            class="ofs-card-img-preview"
                                            alt="">

                                    <?php endif; ?>

                                </p>

                                <p>
                                    <label>Текст бейджа:</label>
                                    <br>

                                    <input
                                        type="text"
                                        name="<?php echo esc_attr($field_prefix); ?>[badge_text]"
                                        value="<?php echo esc_attr($c['badge_text'] ?? ''); ?>"
                                        class="widefat"
                                        placeholder="Скидка 20%">
                                </p>

                                <p>
                                    <label>

                                        <input
                                            type="checkbox"
                                            name="<?php echo esc_attr($field_prefix); ?>[badge_hot]"
                                            value="1"
                                            <?php checked($c['badge_hot'] ?? '', '1'); ?>>

                                        Бейдж «Хит» (красный)

                                    </label>
                                </p>

                                <p>
                                    <label>Название:</label>
                                    <br>

                                    <input
                                        type="text"
                                        name="<?php echo esc_attr($field_prefix); ?>[title]"
                                        value="<?php echo esc_attr($c['title'] ?? ''); ?>"
                                        class="widefat">
                                </p>

                                <p>
                                    <label>Описание:</label>
                                    <br>

                                    <textarea
                                        name="<?php echo esc_attr($field_prefix); ?>[desc]"
                                        rows="3"
                                        class="widefat"><?php echo esc_textarea($c['desc'] ?? ''); ?></textarea>
                                </p>

<?php if (!empty($highlight_editor)) : ?><div data-kph-modal-fields <?php if (($slide['interaction'] ?? 'modal')==='link') echo 'hidden'; ?>><h4>3. Содержимое модального окна</h4><?php endif; ?>
                                <p>
                                    <label>
                                        Подробное описание в попапе:
                                    </label>
                                    <br>

                                    <textarea
                                        name="<?php echo esc_attr($field_prefix); ?>[modal_text]"
                                        rows="5"
                                        class="widefat"
                                        placeholder="Если пусто, используется описание карточки"><?php echo esc_textarea($c['modal_text'] ?? ''); ?></textarea>
                                </p>

                                <p>
                                    <label>
                                        Мета-строка (формат · время · что включено):
                                    </label>
                                    <br>

                                    <input
                                        type="text"
                                        name="<?php echo esc_attr($field_prefix); ?>[meta]"
                                        value="<?php echo esc_attr($c['meta'] ?? ''); ?>"
                                        class="widefat"
                                        placeholder="Whole-day формат · 08:00 – 20:00 · Обед включён">
                                </p>

                                <p>
                                    <label>
                                        Цена (например, «от 2 500 ₽»):
                                    </label>
                                    <br>

                                    <input
                                        type="text"
                                        name="<?php echo esc_attr($field_prefix); ?>[price]"
                                        value="<?php echo esc_attr($c['price'] ?? ''); ?>"
                                        class="widefat"
                                        placeholder="от 2 500 ₽">
                                </p>

                                <p>
                                    <label>
                                        Подпись цены (например, «за человека / день»):
                                    </label>
                                    <br>

                                    <input
                                        type="text"
                                        name="<?php echo esc_attr($field_prefix); ?>[price_unit]"
                                        value="<?php echo esc_attr($c['price_unit'] ?? ''); ?>"
                                        class="widefat"
                                        placeholder="за человека / день">
                                </p>

                                <p>
                                    <label>
                                        <strong>Что входит</strong>
                                        (одна строка = один пункт списка):
                                    </label>
                                    <br>

                                    <textarea
                                        name="<?php echo esc_attr($field_prefix); ?>[includes]"
                                        rows="5"
                                        class="widefat"
                                        placeholder="Полный день на пруду (08:00 – 20:00)&#10;Аренда удочки или спиннинга&#10;Рыболовное кресло и аксессуары&#10;Обед в кафе (по меню дня)"><?php echo esc_textarea($c['includes'] ?? ''); ?></textarea>
                                </p>

                                <?php if (empty($highlight_editor)) : ?><p>
                                    <label>
                                        Ссылка кнопки в попапе:
                                    </label>
                                    <br>

                                    <input
                                        type="text"
                                        name="<?php echo esc_attr($field_prefix); ?>[link]"
                                        value="<?php echo esc_attr($c['link'] ?? ''); ?>"
                                        class="widefat"
                                        placeholder="/offers/weekday">
                                </p><?php endif; ?>

                                <p>
                                    <strong>
                                        Условия (иконка + текст):
                                    </strong>
                                </p>

                                <div class="ofs-conds-wrap" data-kph-conditions data-prefix="<?php echo esc_attr($field_prefix); ?>">

                                    <?php
                                    if (
                                        !empty($c['conditions'])
                                        && is_array($c['conditions'])
                                    ) :

                                        foreach (
                                            $c['conditions']
                                            as $kni => $cn
                                        ) :
                                    ?>

                                            <div class="ofs-cond-row" data-kph-condition>

                                                <input
                                                    type="text"
                                                    name="<?php echo esc_attr($field_prefix); ?>[conditions][<?php echo esc_attr($kni); ?>][icon]"
                                                    value="<?php echo esc_attr($cn['icon'] ?? ''); ?>"
                                                    placeholder="fa-regular fa-calendar">

                                                <input
                                                    type="text"
                                                    name="<?php echo esc_attr($field_prefix); ?>[conditions][<?php echo esc_attr($kni); ?>][text]"
                                                    value="<?php echo esc_attr($cn['text'] ?? ''); ?>"
                                                    placeholder="Пн — Чт">

                                                <button
                                                    type="button"
                                                    class="button ofs-cond-del" data-kph-condition-delete>
                                                    −
                                                </button>

                                            </div>

                                    <?php
                                        endforeach;
                                    endif;
                                    ?>

                                </div>

                                <p>
                                    <button
                                        type="button"
                                        class="button ofs-cond-add" data-kph-condition-add>
                                        + Условие
                                    </button>
                                </p>


<?php if (!empty($highlight_editor)) : ?></div><?php endif; ?>
