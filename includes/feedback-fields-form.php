<?php if (!defined('ABSPATH')) exit; $feedback_form_prefix=$feedback_form_prefix ?? 'cf'; ?>
<form data-form-key="feedback" class="c-form" data-callback-form>
                    <div class="c-form__row c-form__row--2col">
                        <div class="c-form__field">
                            <label for="<?php echo esc_attr($feedback_form_prefix); ?>-name"><?php echo $name_label; ?></label>
                            <input type="text" id="<?php echo esc_attr($feedback_form_prefix); ?>-name" name="name" placeholder="<?php echo $name_ph; ?>" required>
                        </div>
                        <div class="c-form__field">
                            <label for="<?php echo esc_attr($feedback_form_prefix); ?>-phone"><?php echo $phone_label; ?></label>
                            <input type="tel" id="<?php echo esc_attr($feedback_form_prefix); ?>-phone" name="phone" placeholder="<?php echo $phone_ph; ?>" required>
                        </div>
                    </div>
                    <div class="c-form__row">
                        <div class="c-form__field">
                            <label for="<?php echo esc_attr($feedback_form_prefix); ?>-email"><?php echo $email_label; ?><?php if ( $email_opt ) : ?> <span class="c-form__optional"><?php echo $email_opt; ?></span><?php endif; ?></label>
                            <input type="email" id="<?php echo esc_attr($feedback_form_prefix); ?>-email" name="email" placeholder="<?php echo $email_ph; ?>">
                        </div>
                    </div>
                    <?php if ( ! empty( $topic_opts ) ) : ?>
                        <div class="c-form__row">
                            <div class="c-form__field">
                                <label for="<?php echo esc_attr($feedback_form_prefix); ?>-topic"><?php echo $topic_label; ?></label>
                                <div class="c-form__select-wrap">
                                    <select id="<?php echo esc_attr($feedback_form_prefix); ?>-topic" name="topic">
                                        <?php foreach ( $topic_opts as $opt ) : ?>
                                            <option value="<?php echo esc_attr( $opt['value'] ?? '' ); ?>"><?php echo esc_html( $opt['text'] ?? '' ); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <svg class="c-form__select-arrow" width="14" height="8" viewBox="0 0 14 8" fill="none"><path d="M1 1.5L7 6.5L13 1.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                    <div class="c-form__row">
                        <div class="c-form__field">
                            <label for="<?php echo esc_attr($feedback_form_prefix); ?>-message"><?php echo $msg_label; ?></label>
                            <textarea id="<?php echo esc_attr($feedback_form_prefix); ?>-message" name="message" placeholder="<?php echo $msg_ph; ?>" rows="4"></textarea>
                        </div>
                    </div>
                    <?php karpovka_form_consent('feedback'); ?>
<button class="btn btn--gold c-form__submit" type="submit" disabled data-consent-submit><?php echo $submit_text; ?></button>
<?php karpovka_form_policy_link(); ?>
                    <?php if ( $priv_text || $priv_link ) : ?>
                        
                    <?php endif; ?>
                </form>
