<?php
namespace NSOL_Form_Builder;

defined( 'ABSPATH' ) || exit;

class Shortcode {

    public static function init() {
        add_shortcode( 'nsol_form', array( __CLASS__, 'render' ) );
    }

    public static function render( $atts ) {
        $atts = shortcode_atts( array(
            'id'    => 0,
            'class' => '',
        ), $atts, 'nsol_form' );

        $form_id = (int) $atts['id'];
        $form    = Post_Type::get_form( $form_id );

        if ( ! $form ) {
            return '<p>' . esc_html__( 'Form not found.', 'nsol-form-builder' ) . '</p>';
        }

        $fields  = Post_Type::get_fields( $form_id );
        $settings = Post_Type::get_settings( $form_id );

        if ( empty( $fields ) ) {
            return '<p>' . esc_html__( 'This form has no fields.', 'nsol-form-builder' ) . '</p>';
        }

        $availability = self::get_availability_error( $form_id, $settings );
        if ( $availability ) {
            return '<p>' . esc_html( $availability ) . '</p>';
        }

        ob_start();
        self::render_form_html( $form, $fields, $settings, $atts['class'] );
        return ob_get_clean();
    }

    /**
     * Check login / entry limit / schedule restrictions.
     * Used both when rendering and when a submission is received.
     *
     * @return string Error message, or empty string when the form is open.
     */
    public static function get_availability_error( $form_id, $settings ) {
        if ( ! empty( $settings['require_login'] ) && ! is_user_logged_in() ) {
            return __( 'Please log in to view this form.', 'nsol-form-builder' );
        }

        if ( ! empty( $settings['limit_entries'] ) && (int) $settings['limit_entries'] > 0 ) {
            if ( Entries::count_entries( $form_id ) >= (int) $settings['limit_entries'] ) {
                return __( 'Sorry, this form has reached the maximum number of entries.', 'nsol-form-builder' );
            }
        }

        $now = time();
        if ( ! empty( $settings['schedule_start'] ) ) {
            $start = strtotime( $settings['schedule_start'] . ' ' . wp_timezone_string() );
            if ( $start && $now < $start ) {
                return __( 'This form is not yet available.', 'nsol-form-builder' );
            }
        }
        if ( ! empty( $settings['schedule_end'] ) ) {
            $end = strtotime( $settings['schedule_end'] . ' ' . wp_timezone_string() );
            if ( $end && $now > $end ) {
                return __( 'This form is no longer accepting submissions.', 'nsol-form-builder' );
            }
        }

        return '';
    }

    /**
     * Output the reCAPTCHA widget (v2 checkbox or v3 invisible) when enabled for a form.
     */
    private static function render_recaptcha( $settings ) {
        if ( empty( $settings['recaptcha_enabled'] ) ) {
            return;
        }

        $site_key = get_option( 'nsol_form_recaptcha_site_key', '' );
        $version  = get_option( 'nsol_form_recaptcha_version', 'v2' );

        if ( empty( $site_key ) || empty( get_option( 'nsol_form_recaptcha_secret_key', '' ) ) ) {
            if ( current_user_can( 'manage_options' ) ) {
                echo '<p class="nsol-field-error">' . esc_html__( 'reCAPTCHA is enabled for this form but the keys are missing. Add them under NSOL Forms > Settings.', 'nsol-form-builder' ) . '</p>';
            }
            return;
        }

        if ( 'v3' === $version ) {
            // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
            wp_enqueue_script( 'nsol-recaptcha', 'https://www.google.com/recaptcha/api.js?render=' . rawurlencode( $site_key ), array(), null, true );
            echo '<input type="hidden" name="g-recaptcha-response" class="nsol-recaptcha-v3" data-sitekey="' . esc_attr( $site_key ) . '" />';
        } else {
            // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
            wp_enqueue_script( 'nsol-recaptcha', 'https://www.google.com/recaptcha/api.js', array(), null, true );
            echo '<div class="g-recaptcha" data-sitekey="' . esc_attr( $site_key ) . '"></div>';
        }
    }

    public static function render_form_html( $form, $fields, $settings, $extra_class = '' ) {
        $form_id   = $form->ID;
        $form_name = 'nsol_form_' . $form_id;

        $layout_class = 'nsol-form-layout-' . ( $settings['form_layout'] ?? 'vertical' );
        $form_class   = trim( 'nsol-form ' . $layout_class . ' ' . $extra_class . ' ' . esc_attr( $settings['form_class'] ?? '' ) );

        $has_pages = false;
        foreach ( $fields as $field ) {
            if ( 'page_break' === $field['type'] ) {
                $has_pages = true;
                break;
            }
        }

        ?>
        <div class="nsol-form-wrapper" id="nsol-form-wrapper-<?php echo esc_attr( $form_id ); ?>">
            <form id="nsol-form-<?php echo esc_attr( $form_id ); ?>"
                  class="<?php echo esc_attr( $form_class ); ?>"
                  method="post"
                  enctype="multipart/form-data"
                  data-form-id="<?php echo esc_attr( $form_id ); ?>"
                  data-has-pages="<?php echo $has_pages ? '1' : '0'; ?>"
                  novalidate>

                <?php if ( $has_pages ) : ?>
                    <div class="nsol-progress-bar">
                        <div class="nsol-progress-bar-fill" style="width: 0%;"></div>
                    </div>
                    <div class="nsol-progress-steps" aria-live="polite"></div>
                <?php endif; ?>

                <div class="nsol-form-fields">
                    <?php
                    $pages = array();
                    $current_page = array();
                    $page_index = 0;
                    $page_breaks = array();

                    foreach ( $fields as $field ) {
                        if ( 'page_break' === $field['type'] ) {
                            $pages[] = $current_page;
                            $page_breaks[] = $field;
                            $current_page = array();
                            $page_index++;
                        } else {
                            $current_page[] = $field;
                        }
                    }
                    $pages[] = $current_page;
                    $total_pages = count( $pages );

                    foreach ( $pages as $p_idx => $page_fields ) :
                        $page_num = $p_idx + 1;
                        $next_pb = $page_breaks[ $p_idx ] ?? null;
                        $prev_pb = $page_breaks[ $p_idx - 1 ] ?? null;
                        $is_first = $page_num === 1;
                        $is_last = $page_num === $total_pages;
                        ?>
                        <div class="nsol-form-page" data-page="<?php echo esc_attr( $page_num ); ?>" style="<?php echo $is_first ? '' : 'display:none;'; ?>">
                            <?php foreach ( $page_fields as $field ) : ?>
                                <?php self::render_field( $field, $form_id, $form_name ); ?>
                            <?php endforeach; ?>
                            <?php if ( $has_pages && ( ! $is_first || ! $is_last ) ) : ?>
                                <div class="nsol-page-navigation">
                                    <?php if ( ! $is_first && $prev_pb ) : ?>
                                        <button type="button" class="nsol-btn nsol-btn-prev" data-page="<?php echo esc_attr( $page_num ); ?>">
                                            <?php echo esc_html( $prev_pb['prev_button'] ?? __( 'Previous', 'nsol-form-builder' ) ); ?>
                                        </button>
                                    <?php endif; ?>
                                    <?php if ( ! $is_last && $next_pb ) : ?>
                                        <button type="button" class="nsol-btn nsol-btn-next" data-page="<?php echo esc_attr( $page_num ); ?>">
                                            <?php echo esc_html( $next_pb['next_button'] ?? __( 'Next', 'nsol-form-builder' ) ); ?>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div><!-- .nsol-form-fields -->

                <div class="nsol-form-submit">
                    <?php wp_nonce_field( 'nsol_form_submit_' . $form_id, '_wpnonce' ); ?>
                    <input type="hidden" name="nsol_form_id" value="<?php echo esc_attr( $form_id ); ?>" />
                    <input type="hidden" name="action" value="nsol_submit_form" />

                    <?php self::render_recaptcha( $settings ); ?>

                    <?php if ( $settings['honeypot_enabled'] ) : ?>
                        <div style="position:absolute;left:-9999px;" aria-hidden="true">
                            <input type="text" name="nsol_hp_<?php echo esc_attr( $form_id ); ?>" tabindex="-1" autocomplete="off" />
                        </div>
                    <?php endif; ?>

                    <button type="submit" class="nsol-btn nsol-btn-submit">
                        <?php echo esc_html( $settings['submit_button_text'] ?? __( 'Submit', 'nsol-form-builder' ) ); ?>
                    </button>
                </div>

                <div class="nsol-form-status" role="status" aria-live="polite" tabindex="-1" style="display:none;"></div>
            </form>
        </div>
        <?php
    }

    public static function render_field( $field, $form_id, $form_name, $value = '' ) {
        $type       = $field['type'] ?? 'text';
        $field_id   = $field['id'] ?? '';
        $label      = $field['label'] ?? '';
        $required   = ! empty( $field['required'] );
        $css_class    = $field['css_class'] ?? '';
        $column_width = $field['column_width'] ?? 'full';
        $field_name = $form_name . '[' . $field_id . ']';
        $field_id_attr = 'nsol-field-' . $field_id;
        $required_attr = $required ? ' required' : '';
        $required_mark = $required ? ' <span class="nsol-required">*</span>' : '';

        $condition = $field['condition'] ?? array();
        $data_condition = '';
        if ( ! empty( $condition['enabled'] ) && ! empty( $condition['field_id'] ) ) {
            $data_condition = sprintf(
                ' data-condition="1" data-condition-field="%s" data-condition-operator="%s" data-condition-value="%s"',
                esc_attr( $form_name . '[' . $condition['field_id'] . ']' ),
                esc_attr( $condition['operator'] ?? 'is' ),
                esc_attr( $condition['value'] ?? '' )
            );
        }

        $field_class = 'nsol-field nsol-field-' . $type . ' ' . $css_class;
        if ( $column_width && 'full' !== $column_width ) {
            $field_class .= ' nsol-field-width-' . $column_width;
        }
        if ( $required ) {
            $field_class .= ' nsol-field-required';
        }

        ?>
        <div class="<?php echo esc_attr( $field_class ); ?>" data-field-id="<?php echo esc_attr( $field_id ); ?>"<?php echo $data_condition; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
            <?php if ( ! in_array( $type, array( 'html', 'divider', 'heading', 'paragraph', 'hidden' ), true ) ) : ?>
                <label for="<?php echo esc_attr( $field_id_attr ); ?>" class="nsol-label">
                    <?php echo esc_html( $label ) . wp_kses( $required_mark, array( 'span' => array( 'class' => array() ) ) ); ?>
                </label>
            <?php endif; ?>

            <?php
            switch ( $type ) {
                case 'text':
                    ?>
                    <input type="text"
                           id="<?php echo esc_attr( $field_id_attr ); ?>"
                           name="<?php echo esc_attr( $field_name ); ?>"
                           class="nsol-input"
                           placeholder="<?php echo esc_attr( $field['placeholder'] ?? '' ); ?>"
                           value="<?php echo esc_attr( $value ?: ( $field['default_value'] ?? '' ) ); ?>"
                           maxlength="<?php echo esc_attr( $field['maxlength'] ?? '' ); ?>"
                        <?php echo esc_attr( $required_attr ); ?> />
                    <?php
                    break;

                case 'email':
                    ?>
                    <input type="email"
                           id="<?php echo esc_attr( $field_id_attr ); ?>"
                           name="<?php echo esc_attr( $field_name ); ?>"
                           class="nsol-input"
                           placeholder="<?php echo esc_attr( $field['placeholder'] ?? '' ); ?>"
                           value="<?php echo esc_attr( $value ?: ( $field['default_value'] ?? '' ) ); ?>"
                        <?php echo esc_attr( $required_attr ); ?> />
                    <?php
                    break;

                case 'number':
                    ?>
                    <input type="number"
                           id="<?php echo esc_attr( $field_id_attr ); ?>"
                           name="<?php echo esc_attr( $field_name ); ?>"
                           class="nsol-input"
                           placeholder="<?php echo esc_attr( $field['placeholder'] ?? '' ); ?>"
                           value="<?php echo esc_attr( $value ?: ( $field['default_value'] ?? '' ) ); ?>"
                           min="<?php echo esc_attr( $field['min'] ?? '' ); ?>"
                           max="<?php echo esc_attr( $field['max'] ?? '' ); ?>"
                           step="<?php echo esc_attr( $field['step'] ?? '' ); ?>"
                        <?php echo esc_attr( $required_attr ); ?> />
                    <?php
                    break;

                case 'phone':
                    ?>
                    <input type="tel"
                           id="<?php echo esc_attr( $field_id_attr ); ?>"
                           name="<?php echo esc_attr( $field_name ); ?>"
                           class="nsol-input"
                           placeholder="<?php echo esc_attr( $field['placeholder'] ?? '' ); ?>"
                           value="<?php echo esc_attr( $value ?: ( $field['default_value'] ?? '' ) ); ?>"
                        <?php echo esc_attr( $required_attr ); ?> />
                    <?php
                    break;

                case 'url':
                    ?>
                    <input type="url"
                           id="<?php echo esc_attr( $field_id_attr ); ?>"
                           name="<?php echo esc_attr( $field_name ); ?>"
                           class="nsol-input"
                           placeholder="<?php echo esc_attr( $field['placeholder'] ?? '' ); ?>"
                           value="<?php echo esc_attr( $value ?: ( $field['default_value'] ?? '' ) ); ?>"
                        <?php echo esc_attr( $required_attr ); ?> />
                    <?php
                    break;

                case 'textarea':
                    ?>
                    <textarea id="<?php echo esc_attr( $field_id_attr ); ?>"
                              name="<?php echo esc_attr( $field_name ); ?>"
                              class="nsol-textarea"
                              placeholder="<?php echo esc_attr( $field['placeholder'] ?? '' ); ?>"
                              rows="<?php echo esc_attr( $field['rows'] ?? 4 ); ?>"
                              maxlength="<?php echo esc_attr( $field['maxlength'] ?? '' ); ?>"
                        <?php echo esc_attr( $required_attr ); ?>><?php echo esc_textarea( $value ?: ( $field['default_value'] ?? '' ) ); ?></textarea>
                    <?php
                    break;

                case 'select':
                    ?>
                    <select id="<?php echo esc_attr( $field_id_attr ); ?>"
                            name="<?php echo esc_attr( $field_name ); ?>"
                            class="nsol-select"
                        <?php echo esc_attr( $required_attr ); ?>>
                        <?php if ( ! empty( $field['placeholder'] ) ) : ?>
                            <option value=""><?php echo esc_html( $field['placeholder'] ); ?></option>
                        <?php endif; ?>
                        <?php foreach ( ( $field['options'] ?? array() ) as $option ) : ?>
                            <option value="<?php echo esc_attr( $option ); ?>" <?php selected( $value, $option ); ?>>
                                <?php echo esc_html( $option ); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php
                    break;

                case 'radio':
                    $layout = $field['layout'] ?? 'vertical';
                    ?>
                    <div class="nsol-radio-group nsol-radio-layout-<?php echo esc_attr( $layout ); ?>">
                        <?php foreach ( ( $field['options'] ?? array() ) as $option ) : ?>
                            <label class="nsol-radio-label">
                                <input type="radio"
                                       name="<?php echo esc_attr( $field_name ); ?>"
                                       value="<?php echo esc_attr( $option ); ?>"
                                       class="nsol-radio"
                                    <?php checked( $value, $option ); ?>
                                    <?php echo esc_attr( $required_attr ); ?> />
                                <?php echo esc_html( $option ); ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <?php
                    break;

                case 'checkbox':
                    $layout = $field['layout'] ?? 'vertical';
                    ?>
                    <div class="nsol-checkbox-group nsol-checkbox-layout-<?php echo esc_attr( $layout ); ?>">
                        <?php foreach ( ( $field['options'] ?? array() ) as $index => $option ) : ?>
                            <label class="nsol-checkbox-label">
                                <input type="checkbox"
                                       name="<?php echo esc_attr( $field_name ); ?>[]"
                                       value="<?php echo esc_attr( $option ); ?>"
                                       class="nsol-checkbox"
                                    <?php echo ( is_array( $value ) && in_array( $option, $value, true ) ) ? 'checked' : ''; ?>
                                    <?php echo esc_attr( $required_attr ); ?> />
                                <?php echo esc_html( $option ); ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <?php
                    break;

                case 'multiselect':
                    ?>
                    <select id="<?php echo esc_attr( $field_id_attr ); ?>"
                            name="<?php echo esc_attr( $field_name ); ?>[]"
                            class="nsol-select nsol-multiselect"
                            multiple
                        <?php echo esc_attr( $required_attr ); ?>>
                        <?php foreach ( ( $field['options'] ?? array() ) as $option ) : ?>
                            <option value="<?php echo esc_attr( $option ); ?>" <?php echo ( is_array( $value ) && in_array( $option, $value, true ) ) ? 'selected' : ''; ?>>
                                <?php echo esc_html( $option ); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php
                    break;

                case 'date':
                    ?>
                    <input type="date"
                           id="<?php echo esc_attr( $field_id_attr ); ?>"
                           name="<?php echo esc_attr( $field_name ); ?>"
                           class="nsol-input nsol-date"
                           placeholder="<?php echo esc_attr( $field['placeholder'] ?? '' ); ?>"
                           value="<?php echo esc_attr( $value ); ?>"
                           min="<?php echo esc_attr( $field['min_date'] ?? '' ); ?>"
                           max="<?php echo esc_attr( $field['max_date'] ?? '' ); ?>"
                        <?php echo esc_attr( $required_attr ); ?> />
                    <?php
                    break;

                case 'time':
                    ?>
                    <input type="time"
                           id="<?php echo esc_attr( $field_id_attr ); ?>"
                           name="<?php echo esc_attr( $field_name ); ?>"
                           class="nsol-input nsol-time"
                           placeholder="<?php echo esc_attr( $field['placeholder'] ?? '' ); ?>"
                           value="<?php echo esc_attr( $value ); ?>"
                        <?php echo esc_attr( $required_attr ); ?> />
                    <?php
                    break;

                case 'file':
                    $max_size = (int) ( $field['max_size'] ?? 2 ) * 1048576;
                    $accept   = $field['allowed_types'] ?? 'jpg,jpeg,png,pdf,doc,docx';
                    $accept   = '.' . str_replace( ',', ',.', $accept );
                    $max_files = (int) ( $field['max_files'] ?? 1 );
                    ?>
                    <div class="nsol-file-upload">
                        <input type="file"
                               id="<?php echo esc_attr( $field_id_attr ); ?>"
                               name="<?php echo esc_attr( $field_name ); ?><?php echo $max_files > 1 ? '[]' : ''; ?>"
                               class="nsol-file-input"
                               accept="<?php echo esc_attr( $accept ); ?>"
                               data-max-size="<?php echo esc_attr( $max_size ); ?>"
                               data-max-files="<?php echo esc_attr( $max_files ); ?>"
                            <?php echo $max_files > 1 ? ' multiple' : ''; ?>
                            <?php echo esc_attr( $required_attr ); ?> />
                        <div class="nsol-file-info">
                            <small><?php
                                /* translators: 1: Allowed file types, 2: Maximum file size in MB */
                                printf( esc_html__( 'Allowed: %1$s, Max size: %2$d MB', 'nsol-form-builder' ), esc_html( $field['allowed_types'] ?? '' ), (int) ( $field['max_size'] ?? 2 ) );
                            ?></small>
                        </div>
                    </div>
                    <?php
                    break;

                case 'heading':
                    $tag = $field['heading_tag'] ?? 'h3';
                    ?>
                    <<?php echo tag_escape( $tag ); ?> class="nsol-heading">
                        <?php echo esc_html( $field['content'] ?? $label ); ?>
                    </<?php echo tag_escape( $tag ); ?>>
                    <?php
                    break;

                case 'paragraph':
                    ?>
                    <div class="nsol-paragraph">
                        <?php echo wp_kses_post( $field['content'] ?? '' ); ?>
                    </div>
                    <?php
                    break;

                case 'html':
                    ?>
                    <div class="nsol-html-content">
                        <?php echo wp_kses_post( $field['content'] ?? '' ); ?>
                    </div>
                    <?php
                    break;

                case 'divider':
                    $style = $field['style'] ?? 'solid';
                    $color = $field['color'] ?? '#dddddd';
                    ?>
                    <hr class="nsol-divider" style="border-style:<?php echo esc_attr( $style ); ?>;border-color:<?php echo esc_attr( $color ); ?>;" />
                    <?php
                    break;

                case 'hidden':
                    ?>
                    <input type="hidden"
                           name="<?php echo esc_attr( $field_name ); ?>"
                           value="<?php echo esc_attr( $field['default_value'] ?? '' ); ?>" />
                    <?php
                    break;

                case 'captcha':
                    $num1  = wp_rand( 1, 10 );
                    $num2  = wp_rand( 1, 10 );
                    $sum   = $num1 + $num2;
                    $nonce = Security::captcha_token( $form_id, $field_id, $sum );
                    ?>
                    <div class="nsol-captcha">
                        <label class="nsol-label">
                            <?php
                            /* translators: 1: First number, 2: Second number */
                            echo esc_html( sprintf( __( 'What is %1$d + %2$d?', 'nsol-form-builder' ), $num1, $num2 ) );
                            ?>
                        </label>
                        <input type="number"
                               name="<?php echo esc_attr( $field_name ); ?>"
                               class="nsol-input nsol-captcha-input"
                               required />
                        <input type="hidden" name="<?php echo esc_attr( $field_name ); ?>_nonce" value="<?php echo esc_attr( $nonce ); ?>" />
                    </div>
                    <?php
                    break;

                case 'rating':
                    $max_stars = (int) ( $field['max_stars'] ?? 5 );
                    ?>
                    <div class="nsol-rating">
                        <div class="nsol-stars">
                            <?php for ( $i = 1; $i <= $max_stars; $i++ ) : ?>
                                <span class="nsol-star" data-value="<?php echo esc_attr( $i ); ?>">
                                    <input type="radio"
                                           name="<?php echo esc_attr( $field_name ); ?>"
                                           value="<?php echo esc_attr( $i ); ?>"
                                           id="<?php echo esc_attr( $field_id_attr . '_' . $i ); ?>"
                                        <?php echo esc_attr( $required_attr ); ?> />
                                    <label for="<?php echo esc_attr( $field_id_attr . '_' . $i ); ?>">&#9733;</label>
                                </span>
                            <?php endfor; ?>
                        </div>
                    </div>
                    <?php
                    break;

                case 'likert':
                    $likert_rows = $field['rows'] ?? array();
                    $likert_cols = $field['columns'] ?? array();
                    if ( empty( $likert_rows ) || empty( $likert_cols ) ) {
                        break;
                    }
                    ?>
                    <table class="nsol-likert-table">
                        <thead>
                            <tr>
                                <th></th>
                                <?php foreach ( $likert_cols as $col ) : ?>
                                    <th><?php echo esc_html( $col ); ?></th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ( $likert_rows as $row_idx => $row ) : ?>
                                <tr>
                                    <td class="nsol-likert-row-label"><?php echo esc_html( $row ); ?></td>
                                    <?php foreach ( $likert_cols as $col_idx => $col ) : ?>
                                        <td class="nsol-likert-cell">
                                            <input type="radio"
                                                   name="<?php echo esc_attr( $field_name . '[' . $row_idx . ']' ); ?>"
                                                   value="<?php echo esc_attr( $col ); ?>"
                                                   class="nsol-likert-radio"
                                                <?php echo esc_attr( $required_attr ); ?> />
                                        </td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php
                    break;

                case 'nps':
                    $nps_from = (int) ( $field['scale_from'] ?? 0 );
                    $nps_to   = (int) ( $field['scale_to'] ?? 10 );
                    $nps_low  = $field['low_label'] ?? __( 'Not Likely', 'nsol-form-builder' );
                    $nps_high = $field['high_label'] ?? __( 'Extremely Likely', 'nsol-form-builder' );
                    ?>
                    <div class="nsol-nps">
                        <div class="nsol-nps-scale">
                            <?php for ( $n = $nps_from; $n <= $nps_to; $n++ ) : ?>
                                <label class="nsol-nps-label">
                                    <input type="radio"
                                           name="<?php echo esc_attr( $field_name ); ?>"
                                           value="<?php echo esc_attr( $n ); ?>"
                                           class="nsol-nps-radio"
                                        <?php echo esc_attr( $required_attr ); ?> />
                                    <span class="nsol-nps-num"><?php echo esc_html( $n ); ?></span>
                                </label>
                            <?php endfor; ?>
                        </div>
                        <div class="nsol-nps-labels">
                            <span><?php echo esc_html( $nps_low ); ?></span>
                            <span><?php echo esc_html( $nps_high ); ?></span>
                        </div>
                    </div>
                    <?php
                    break;

                case 'signature':
                    $sig_width  = (int) ( $field['width'] ?? 400 );
                    $sig_height = (int) ( $field['height'] ?? 150 );
                    $sig_bg     = $field['background_color'] ?? '#ffffff';
                    ?>
                    <div class="nsol-signature">
                        <canvas class="nsol-signature-canvas"
                                width="<?php echo esc_attr( $sig_width ); ?>"
                                height="<?php echo esc_attr( $sig_height ); ?>"
                                style="background:<?php echo esc_attr( $sig_bg ); ?>;width:100%;max-width:<?php echo esc_attr( $sig_width ); ?>px;height:<?php echo esc_attr( $sig_height ); ?>px;border:1px solid #ccc;border-radius:4px;cursor:crosshair;"></canvas>
                        <input type="hidden" name="<?php echo esc_attr( $field_name ); ?>" class="nsol-signature-input" />
                        <div class="nsol-signature-actions" style="margin-top:4px;">
                            <button type="button" class="nsol-btn nsol-btn-clear-sig" style="font-size:12px;padding:4px 10px;background:#f0f0f1;border:1px solid #ddd;border-radius:3px;cursor:pointer;">
                                <?php esc_html_e( 'Clear', 'nsol-form-builder' ); ?>
                            </button>
                        </div>
                    </div>
                    <?php
                    break;

                default:
                    ?>
                    <input type="text"
                           id="<?php echo esc_attr( $field_id_attr ); ?>"
                           name="<?php echo esc_attr( $field_name ); ?>"
                           class="nsol-input"
                           placeholder="<?php echo esc_attr( $label ); ?>"
                           value="<?php echo esc_attr( $value ); ?>"
                        <?php echo esc_attr( $required_attr ); ?> />
                    <?php
                    break;
            }
            ?>

            <?php if ( ! in_array( $type, array( 'html', 'divider', 'heading', 'hidden', 'paragraph' ), true ) ) : ?>
                <div class="nsol-field-error" role="alert" style="display:none;"></div>
            <?php endif; ?>
        </div>
        <?php
    }
}
