<?php
namespace NSOL_Form_Builder;

defined( 'ABSPATH' ) || exit;

class Builder {

    public static function render_listing() {
        $action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

        if ( 'new' === $action ) {
            self::render_builder( 0 );
            return;
        }

        if ( 'edit' === $action && isset( $_GET['form_id'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            self::render_builder( (int) $_GET['form_id'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            return;
        }

        if ( 'duplicate' === $action && ! empty( $_GET['form_id'] ) ) {
            check_admin_referer( 'nsol_duplicate_form_' . (int) $_GET['form_id'] );
            if ( ! current_user_can( 'manage_options' ) ) {
                wp_die( esc_html__( 'Permission denied.', 'nsol-form-builder' ) );
            }
            $new_id = Post_Type::duplicate( (int) $_GET['form_id'] );
            if ( $new_id ) {
                echo '<div class="notice notice-success"><p>' . esc_html__( 'Form duplicated successfully.', 'nsol-form-builder' ) . '</p></div>';
            }
        }

        if ( 'delete' === $action && ! empty( $_GET['form_id'] ) ) {
            check_admin_referer( 'nsol_delete_form_' . (int) $_GET['form_id'] );
            if ( ! current_user_can( 'manage_options' ) ) {
                wp_die( esc_html__( 'Permission denied.', 'nsol-form-builder' ) );
            }
            if ( Post_Type::get_form( (int) $_GET['form_id'] ) ) {
                wp_delete_post( (int) $_GET['form_id'], true );
                echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Form deleted.', 'nsol-form-builder' ) . '</p></div>';
            }
        }

        $nsol_forms = Post_Type::get_forms();
        include NSOL_FORM_BUILDER_PATH . 'templates/admin/form-listing.php';
    }

    public static function render_builder( $form_id = 0 ) {
        if ( ! $form_id ) {
            $form_id = isset( $_GET['form_id'] ) ? (int) $_GET['form_id'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        }

        $form    = $form_id ? Post_Type::get_form( $form_id ) : null;
        $fields  = $form ? Post_Type::get_fields( $form_id ) : array();
        $settings = $form ? Post_Type::get_settings( $form_id ) : Post_Type::get_settings( 0 );
        $email_settings = $form ? Post_Type::get_email_settings( $form_id ) : Post_Type::get_email_settings( 0 );

        include NSOL_FORM_BUILDER_PATH . 'templates/admin/form-builder.php';
    }

    public static function save() {
        check_ajax_referer( 'nsol_form_builder_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'nsol-form-builder' ) ) );
        }

        $form_id   = isset( $_POST['form_id'] ) ? (int) $_POST['form_id'] : 0;
        $form_title = isset( $_POST['form_title'] ) ? sanitize_text_field( wp_unslash( $_POST['form_title'] ) ) : '';

        if ( empty( $form_title ) ) {
            $form_title = __( 'Untitled Form', 'nsol-form-builder' );
        }

        if ( $form_id ) {
            $post = get_post( $form_id );
            if ( $post && $post->post_type === Post_Type::POST_TYPE ) {
                wp_update_post( array(
                    'ID'         => $form_id,
                    'post_title' => $form_title,
                ) );
            } else {
                $form_id = 0;
            }
        }

        if ( ! $form_id ) {
            $form_id = wp_insert_post( array(
                'post_title'  => $form_title,
                'post_type'   => Post_Type::POST_TYPE,
                'post_status' => 'publish',
            ) );

            if ( is_wp_error( $form_id ) ) {
                wp_send_json_error( array( 'message' => __( 'Could not create form.', 'nsol-form-builder' ) ) );
            }
        }

        $fields_raw   = isset( $_POST['fields'] ) ? wp_unslash( $_POST['fields'] ) : '[]'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $settings_raw = isset( $_POST['settings'] ) ? wp_unslash( $_POST['settings'] ) : '{}'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $email_raw    = isset( $_POST['email_settings'] ) ? wp_unslash( $_POST['email_settings'] ) : '{}'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

        $fields   = json_decode( $fields_raw, true );
        $settings = json_decode( $settings_raw, true );
        $email    = json_decode( $email_raw, true );

        if ( JSON_ERROR_NONE !== json_last_error() ) {
            wp_send_json_error( array( 'message' => __( 'Invalid JSON data.', 'nsol-form-builder' ) ) );
        }

        if ( ! is_array( $fields ) ) {
            $fields = array();
        }
        if ( ! is_array( $settings ) ) {
            $settings = array();
        }
        if ( ! is_array( $email ) ) {
            $email = array();
        }

        $fields   = self::sanitize_fields( $fields );
        $settings = self::sanitize_settings( $settings );
        $email    = self::sanitize_email_settings( $email );

        Post_Type::update_fields( $form_id, $fields );
        Post_Type::update_settings( $form_id, $settings );
        Post_Type::update_email_settings( $form_id, $email );

        wp_send_json_success( array(
            'form_id' => $form_id,
            'message' => __( 'Form saved successfully.', 'nsol-form-builder' ),
        ) );
    }

    public static function sanitize_fields( $fields ) {
        if ( ! is_array( $fields ) ) {
            return array();
        }
        $valid_types = array_keys( Fields::get_field_types() );
        $sanitized   = array();
        $seen_ids    = array();
        foreach ( array_slice( $fields, 0, 500 ) as $field ) {
            if ( ! is_array( $field ) || empty( $field['type'] ) || ! is_string( $field['type'] ) ) {
                continue;
            }
            $type = sanitize_key( $field['type'] );
            if ( ! in_array( $type, $valid_types, true ) ) {
                continue;
            }

            // Field IDs end up in input names and HTML attributes: keep them to a safe charset and unique.
            $field_id = is_string( $field['id'] ?? null ) ? preg_replace( '/[^A-Za-z0-9_.\-]/', '', $field['id'] ) : '';
            if ( '' === $field_id || isset( $seen_ids[ $field_id ] ) ) {
                $field_id = str_replace( '.', '', uniqid( 'field_', true ) );
            }
            $seen_ids[ $field_id ] = true;

            $sanitized_field = array(
                'id'        => $field_id,
                'type'      => $type,
                'label'     => sanitize_text_field( $field['label'] ?? '' ),
                'required'  => ! empty( $field['required'] ),
                'css_class' => sanitize_text_field( $field['css_class'] ?? '' ),
            );

            $known_keys = array( 'id', 'type', 'label', 'required', 'css_class', 'column_width', 'condition', 'options', 'placeholder', 'default_value', 'maxlength', 'rows', 'min', 'max', 'step', 'layout', 'min_date', 'max_date', 'date_format', 'interval', 'format_24', 'max_size', 'allowed_types', 'max_files', 'max_stars', 'icon', 'content', 'style', 'color', 'prev_button', 'next_button', 'heading_tag', 'input_mask', 'confirmation', 'scale_from', 'scale_to', 'low_label', 'high_label', 'width', 'height', 'background_color', 'columns' );

            foreach ( $field as $key => $value ) {
                if ( in_array( $key, $known_keys, true ) && ! isset( $sanitized_field[ $key ] ) ) {
                    if ( is_array( $value ) ) {
                        $sanitized_field[ $key ] = self::sanitize_deep( $value );
                    } else {
                        $sanitized_field[ $key ] = sanitize_text_field( (string) $value );
                    }
                }
            }

            // Never allow executable or script-capable file types to be accepted by upload fields.
            if ( 'file' === $type && isset( $sanitized_field['allowed_types'] ) ) {
                $sanitized_field['allowed_types'] = Security::clean_allowed_types( $sanitized_field['allowed_types'] );
                if ( '' === $sanitized_field['allowed_types'] ) {
                    $sanitized_field['allowed_types'] = 'jpg,jpeg,png,pdf,doc,docx';
                }
            }

            // Layout content is rendered as HTML on the front end: restrict it to safe post markup.
            if ( in_array( $type, array( 'html', 'paragraph' ), true ) && isset( $field['content'] ) && is_string( $field['content'] ) ) {
                $sanitized_field['content'] = wp_kses_post( $field['content'] );
            }

            if ( 'heading' === $type ) {
                $tag = strtolower( (string) ( $sanitized_field['heading_tag'] ?? 'h3' ) );
                $sanitized_field['heading_tag'] = in_array( $tag, array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6' ), true ) ? $tag : 'h3';
            }

            $sanitized[] = $sanitized_field;
        }
        return $sanitized;
    }

    private static function sanitize_deep( $value, $depth = 0 ) {
        if ( is_array( $value ) ) {
            if ( $depth > 5 ) {
                return array();
            }
            $out = array();
            foreach ( $value as $k => $v ) {
                $out[ is_int( $k ) ? $k : sanitize_key( $k ) ] = self::sanitize_deep( $v, $depth + 1 );
            }
            return $out;
        }
        return is_scalar( $value ) ? sanitize_text_field( (string) $value ) : '';
    }

    public static function sanitize_settings( $settings ) {
        $allowed = array(
            'submit_button_text', 'success_message', 'redirect_url',
            'form_layout', 'form_class', 'honeypot_enabled', 'recaptcha_enabled',
            'limit_entries', 'schedule_start', 'schedule_end',
            'require_login', 'save_draft_enabled', 'analytics_enabled',
        );
        $sanitized = array();
        foreach ( $allowed as $key ) {
            if ( isset( $settings[ $key ] ) ) {
                if ( in_array( $key, array( 'honeypot_enabled', 'recaptcha_enabled', 'require_login', 'save_draft_enabled', 'analytics_enabled' ), true ) ) {
                    $sanitized[ $key ] = ! empty( $settings[ $key ] );
                } elseif ( 'redirect_url' === $key ) {
                    $sanitized[ $key ] = esc_url_raw( $settings[ $key ] );
                } elseif ( 'limit_entries' === $key ) {
                    $sanitized[ $key ] = absint( $settings[ $key ] );
                } elseif ( 'form_layout' === $key ) {
                    $layout            = sanitize_key( (string) $settings[ $key ] );
                    $sanitized[ $key ] = in_array( $layout, array( 'vertical', 'horizontal', 'inline' ), true ) ? $layout : 'vertical';
                } elseif ( 'form_class' === $key ) {
                    $sanitized[ $key ] = implode( ' ', array_filter( array_map( 'sanitize_html_class', explode( ' ', (string) $settings[ $key ] ) ) ) );
                } else {
                    $sanitized[ $key ] = sanitize_text_field( is_scalar( $settings[ $key ] ) ? (string) $settings[ $key ] : '' );
                }
            }
        }
        return $sanitized;
    }

    public static function sanitize_email_settings( $email ) {
        // Recipients may be a comma separated list of addresses and/or {smart_tags}.
        $to = sanitize_text_field( (string) ( $email['admin_email_to'] ?? get_bloginfo( 'admin_email' ) ) );
        $to = str_replace( array( "\r", "\n" ), '', $to );

        return array(
            'send_admin_email'     => ! empty( $email['send_admin_email'] ),
            'admin_email_to'       => $to,
            'admin_email_subject'  => sanitize_text_field( $email['admin_email_subject'] ?? '' ),
            'admin_email_template' => sanitize_text_field( $email['admin_email_template'] ?? 'default' ),
            'send_user_email'      => ! empty( $email['send_user_email'] ),
            'user_email_field'     => sanitize_text_field( $email['user_email_field'] ?? '' ),
            'user_email_subject'   => sanitize_text_field( $email['user_email_subject'] ?? '' ),
            'user_email_template'  => sanitize_text_field( $email['user_email_template'] ?? 'default' ),
        );
    }
}
