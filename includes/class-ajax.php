<?php
namespace NSOL_Form_Builder;

defined( 'ABSPATH' ) || exit;

class Ajax {

    private static $instance = null;

    public static function init() {
        if ( is_null( self::$instance ) ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action( 'wp_ajax_nsol_save_form', array( $this, 'save_form' ) );
        add_action( 'wp_ajax_nsol_get_form', array( $this, 'get_form' ) );
        add_action( 'wp_ajax_nsol_import_template', array( $this, 'import_template' ) );
        add_action( 'wp_ajax_nsol_export_form', array( $this, 'export_form' ) );
        add_action( 'wp_ajax_nsol_import_form', array( $this, 'import_form' ) );
        add_action( 'wp_ajax_nsol_delete_entry', array( $this, 'delete_entry' ) );
        add_action( 'wp_ajax_nsol_bulk_entries', array( $this, 'bulk_entries' ) );
        add_action( 'wp_ajax_nsol_submit_form', array( $this, 'submit_form' ) );
        add_action( 'wp_ajax_nopriv_nsol_submit_form', array( $this, 'submit_form' ) );
        add_action( 'wp_ajax_nsol_export_entries_csv', array( $this, 'export_entries_csv' ) );
    }

    public function save_form() {
        Builder::save();
    }

    public function get_form() {
        check_ajax_referer( 'nsol_form_builder_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'nsol-form-builder' ) ) );
        }

        $form_id = isset( $_POST['form_id'] ) ? (int) $_POST['form_id'] : 0;
        $form    = Post_Type::get_form( $form_id );

        if ( ! $form ) {
            wp_send_json_error( array( 'message' => __( 'Form not found.', 'nsol-form-builder' ) ) );
        }

        wp_send_json_success( array(
            'id'             => $form->ID,
            'title'          => $form->post_title,
            'fields'         => Post_Type::get_fields( $form_id ),
            'settings'       => Post_Type::get_settings( $form_id ),
            'email_settings' => Post_Type::get_email_settings( $form_id ),
        ) );
    }

    public function import_template() {
        check_ajax_referer( 'nsol_form_builder_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'nsol-form-builder' ) ) );
        }

        $slug         = isset( $_POST['template'] ) ? sanitize_key( $_POST['template'] ) : '';
        $template     = Templates::get_templates();
        $template_info = $template[ $slug ] ?? null;

        if ( ! $template_info ) {
            wp_send_json_error( array( 'message' => __( 'Template not found.', 'nsol-form-builder' ) ) );
        }

        $fields = Templates::get_template_fields( $slug );

        $form_id = wp_insert_post( array(
            'post_title'  => $template_info['name'],
            'post_type'   => Post_Type::POST_TYPE,
            'post_status' => 'publish',
        ) );

        if ( is_wp_error( $form_id ) ) {
            wp_send_json_error( array( 'message' => __( 'Could not create form from template.', 'nsol-form-builder' ) ) );
        }

        Post_Type::update_fields( $form_id, $fields );

        $settings = Post_Type::get_settings( 0 );
        $settings['submit_button_text'] = __( 'Submit', 'nsol-form-builder' );
        $settings['success_message']    = __( 'Thank you for your submission!', 'nsol-form-builder' );
        Post_Type::update_settings( $form_id, $settings );

        $email_settings = Post_Type::get_email_settings( 0 );
        /* translators: %s: Template name */
        $email_settings['admin_email_subject'] = sprintf( __( 'New submission: %s', 'nsol-form-builder' ), $template_info['name'] );
        Post_Type::update_email_settings( $form_id, $email_settings );

        wp_send_json_success( array(
            'form_id'  => $form_id,
            'redirect' => admin_url( 'admin.php?page=nsol-form-builder&action=edit&form_id=' . $form_id ),
            'message'  => __( 'Template imported successfully. Redirecting to editor...', 'nsol-form-builder' ),
        ) );
    }

    public function export_form() {
        check_ajax_referer( 'nsol_form_builder_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'nsol-form-builder' ) ) );
        }

        $form_id = isset( $_POST['form_id'] ) ? (int) $_POST['form_id'] : 0;
        $form    = Post_Type::get_form( $form_id );

        if ( ! $form ) {
            wp_send_json_error( array( 'message' => __( 'Form not found.', 'nsol-form-builder' ) ) );
        }

        $export = array(
            'version'        => NSOL_FORM_BUILDER_VERSION,
            'title'          => $form->post_title,
            'fields'         => Post_Type::get_fields( $form_id ),
            'settings'       => Post_Type::get_settings( $form_id ),
            'email_settings' => Post_Type::get_email_settings( $form_id ),
            'exported_at'    => current_time( 'mysql' ),
        );

        wp_send_json_success( array(
            'export' => wp_json_encode( $export, JSON_PRETTY_PRINT ),
            'filename' => sanitize_title( $form->post_title ) . '-nsol-form.json',
        ) );
    }

    public function import_form() {
        check_ajax_referer( 'nsol_form_builder_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'nsol-form-builder' ) ) );
        }

        if ( empty( $_FILES['import_file'] ) || ! isset( $_FILES['import_file']['tmp_name'] ) ) {
            wp_send_json_error( array( 'message' => __( 'No file uploaded.', 'nsol-form-builder' ) ) );
        }

        $file_name = isset( $_FILES['import_file']['name'] ) ? sanitize_text_field( wp_unslash( $_FILES['import_file']['name'] ) ) : '';
        $file_type = wp_check_filetype( $file_name );
        if ( empty( $file_type['ext'] ) || 'json' !== $file_type['ext'] ) {
            wp_send_json_error( array( 'message' => __( 'Invalid file type. Please upload a JSON file.', 'nsol-form-builder' ) ) );
        }

        $tmp_name = isset( $_FILES['import_file']['tmp_name'] ) ? (string) $_FILES['import_file']['tmp_name'] : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $size     = isset( $_FILES['import_file']['size'] ) ? (int) $_FILES['import_file']['size'] : 0;

        if ( ! $tmp_name || ! is_uploaded_file( $tmp_name ) ) {
            wp_send_json_error( array( 'message' => __( 'Invalid import file.', 'nsol-form-builder' ) ) );
        }
        if ( $size <= 0 || $size > 2 * MB_IN_BYTES ) {
            wp_send_json_error( array( 'message' => __( 'Import file is too large.', 'nsol-form-builder' ) ) );
        }

        $json = file_get_contents( $tmp_name ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
        $data = json_decode( (string) $json, true, 32 );

        if ( ! is_array( $data ) || empty( $data['title'] ) || ! isset( $data['fields'] ) || ! is_array( $data['fields'] ) ) {
            wp_send_json_error( array( 'message' => __( 'Invalid import file.', 'nsol-form-builder' ) ) );
        }

        $form_id = wp_insert_post( array(
            'post_title'  => sanitize_text_field( (string) $data['title'] ),
            'post_type'   => Post_Type::POST_TYPE,
            'post_status' => 'publish',
        ) );

        if ( is_wp_error( $form_id ) || ! $form_id ) {
            wp_send_json_error( array( 'message' => __( 'Could not import form.', 'nsol-form-builder' ) ) );
        }

        // Imported data is untrusted: run it through the same sanitizers as the builder.
        Post_Type::update_fields( $form_id, Builder::sanitize_fields( $data['fields'] ) );
        if ( isset( $data['settings'] ) && is_array( $data['settings'] ) ) {
            Post_Type::update_settings( $form_id, Builder::sanitize_settings( $data['settings'] ) );
        }
        if ( isset( $data['email_settings'] ) && is_array( $data['email_settings'] ) ) {
            Post_Type::update_email_settings( $form_id, Builder::sanitize_email_settings( $data['email_settings'] ) );
        }

        wp_send_json_success( array(
            'form_id'  => $form_id,
            'redirect' => admin_url( 'admin.php?page=nsol-form-builder&action=edit&form_id=' . $form_id ),
            'message'  => __( 'Form imported successfully.', 'nsol-form-builder' ),
        ) );
    }

    public function delete_entry() {
        check_ajax_referer( 'nsol_form_builder_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'nsol-form-builder' ) ) );
        }

        $entry_id = isset( $_POST['entry_id'] ) ? (int) $_POST['entry_id'] : 0;
        if ( Entries::delete_entry( $entry_id ) ) {
            wp_send_json_success( array( 'message' => __( 'Entry deleted.', 'nsol-form-builder' ) ) );
        }
        wp_send_json_error( array( 'message' => __( 'Could not delete entry.', 'nsol-form-builder' ) ) );
    }

    public function bulk_entries() {
        check_ajax_referer( 'nsol_form_builder_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'nsol-form-builder' ) ) );
        }

        $entry_ids = isset( $_POST['entry_ids'] ) ? array_map( 'intval', (array) $_POST['entry_ids'] ) : array();
        $status    = isset( $_POST['bulk_status'] ) ? sanitize_key( $_POST['bulk_status'] ) : '';

        global $wpdb;
        $table = $wpdb->prefix . Entries::TABLE;

        if ( ! empty( $entry_ids ) && in_array( $status, array( 'read', 'unread', 'starred' ), true ) ) {
            $placeholders = implode( ',', array_fill( 0, count( $entry_ids ), '%d' ) );
            $sql = $wpdb->prepare(
                "UPDATE {$table} SET status = %s WHERE id IN ({$placeholders})", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                array_merge( array( $status ), $entry_ids )
            );
            $wpdb->query( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
            wp_send_json_success( array( 'message' => __( 'Entries updated.', 'nsol-form-builder' ) ) );
        } elseif ( ! empty( $entry_ids ) && 'delete' === $status ) {
            foreach ( $entry_ids as $eid ) {
                Entries::delete_entry( $eid );
            }
            wp_send_json_success( array( 'message' => __( 'Entries deleted.', 'nsol-form-builder' ) ) );
        }

        wp_send_json_error( array( 'message' => __( 'No changes made.', 'nsol-form-builder' ) ) );
    }

    public function submit_form() {
        if ( ! isset( $_POST['_wpnonce'], $_POST['nsol_form_id'] ) ) {
            wp_send_json_error( array( 'message' => __( 'Invalid request.', 'nsol-form-builder' ) ) );
        }

        $form_id = (int) $_POST['nsol_form_id'];

        if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'nsol_form_submit_' . $form_id ) ) {
            wp_send_json_error( array( 'message' => __( 'Security check failed. Please refresh the page and try again.', 'nsol-form-builder' ) ) );
        }

        $form     = Post_Type::get_form( $form_id );
        $fields   = Post_Type::get_fields( $form_id );
        $settings = Post_Type::get_settings( $form_id );

        if ( ! $form || 'publish' !== $form->post_status || empty( $fields ) ) {
            wp_send_json_error( array( 'message' => __( 'Form not found.', 'nsol-form-builder' ) ) );
        }

        // Enforce form restrictions on the server, not only when rendering.
        $availability = Shortcode::get_availability_error( $form_id, $settings );
        if ( $availability ) {
            wp_send_json_error( array( 'message' => $availability ) );
        }

        // Throttle submissions per visitor.
        $rate_limit  = (int) apply_filters( 'nsol_form_rate_limit', 5, $form_id );
        $rate_window = (int) apply_filters( 'nsol_form_rate_limit_window', 60, $form_id );
        if ( $rate_limit > 0 && ! Security::rate_limit( 'submit_' . $form_id, $rate_limit, $rate_window ) ) {
            wp_send_json_error( array( 'message' => __( 'Too many submissions. Please wait a moment and try again.', 'nsol-form-builder' ) ) );
        }

        if ( ! empty( $settings['honeypot_enabled'] ) ) {
            $hp_name = 'nsol_hp_' . $form_id;
            if ( ! empty( $_POST[ $hp_name ] ) ) {
                wp_send_json_error( array( 'message' => __( 'Spam detected.', 'nsol-form-builder' ) ) );
            }
        }

        if ( ! empty( $settings['recaptcha_enabled'] ) ) {
            $recaptcha_response = isset( $_POST['g-recaptcha-response'] ) ? sanitize_text_field( wp_unslash( $_POST['g-recaptcha-response'] ) ) : '';
            $recaptcha_result   = Security::verify_recaptcha( $recaptcha_response );
            if ( is_wp_error( $recaptcha_result ) ) {
                wp_send_json_error( array( 'message' => $recaptcha_result->get_error_message() ) );
            }
        }

        $form_name = 'nsol_form_' . $form_id;
        $raw_data  = isset( $_POST[ $form_name ] ) ? wp_unslash( $_POST[ $form_name ] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        if ( ! is_array( $raw_data ) ) {
            $raw_data = array();
        }

        $layout_types   = array( 'html', 'divider', 'heading', 'paragraph', 'page_break' );
        $choice_types   = array( 'select', 'radio', 'checkbox', 'multiselect' );
        $max_value_len  = (int) apply_filters( 'nsol_form_max_value_length', 10000 );

        $errors         = array();
        $sanitized      = array();
        $uploaded_files = array();

        foreach ( $fields as $field ) {
            $type     = $field['type'] ?? 'text';
            $field_id = $field['id'] ?? '';

            if ( '' === $field_id || in_array( $type, $layout_types, true ) ) {
                continue;
            }

            // A field hidden by conditional logic is neither required nor stored.
            if ( $this->is_hidden_by_condition( $field, $fields, $raw_data ) ) {
                continue;
            }

            $value = $raw_data[ $field_id ] ?? '';

            if ( 'captcha' === $type ) {
                $token = isset( $raw_data[ $field_id . '_nonce' ] ) && is_string( $raw_data[ $field_id . '_nonce' ] ) ? $raw_data[ $field_id . '_nonce' ] : '';
                if ( ! is_scalar( $value ) || ! Security::verify_captcha( $form_id, $field_id, $value, $token ) ) {
                    $errors[ $field_id ] = __( 'Incorrect answer. Please try again.', 'nsol-form-builder' );
                }
                continue;
            }

            $label = $field['label'] ?? '';

            if ( 'file' === $type ) {
                $has_upload = $this->field_has_upload( $form_name, $field_id );
                if ( ! empty( $field['required'] ) && ! $has_upload ) {
                    /* translators: %s: Field label */
                    $errors[ $field_id ] = sprintf( __( '%s is required.', 'nsol-form-builder' ), $label );
                    continue;
                }
                if ( $has_upload ) {
                    $upload_result = $this->handle_file_upload( $field, $form_name, $field_id );
                    if ( is_wp_error( $upload_result ) ) {
                        $errors[ $field_id ] = $upload_result->get_error_message();
                    } else {
                        $uploaded_files[ $field_id ] = $upload_result;
                        $sanitized[ $field_id ]      = '';
                    }
                }
                continue;
            }

            // Scalar-only fields must not receive arrays (and vice versa for multi-value fields).
            $multi_types = array( 'checkbox', 'multiselect', 'likert' );
            if ( is_array( $value ) && ! in_array( $type, $multi_types, true ) ) {
                $errors[ $field_id ] = __( 'Invalid value.', 'nsol-form-builder' );
                continue;
            }

            $is_empty = is_array( $value ) ? empty( array_filter( $value, function ( $v ) { return is_scalar( $v ) && '' !== (string) $v; } ) ) : ( '' === trim( (string) $value ) );

            if ( ! empty( $field['required'] ) && $is_empty ) {
                /* translators: %s: Field label */
                $errors[ $field_id ] = sprintf( __( '%s is required.', 'nsol-form-builder' ), $label );
                continue;
            }

            if ( $is_empty ) {
                $sanitized[ $field_id ] = is_array( $value ) ? array() : '';
                continue;
            }

            if ( 'email' === $type && ! is_email( $value ) ) {
                /* translators: %s: Field label */
                $errors[ $field_id ] = sprintf( __( 'Please enter a valid email address for %s.', 'nsol-form-builder' ), $label );
                continue;
            }

            if ( 'url' === $type && ! wp_http_validate_url( $value ) ) {
                /* translators: %s: Field label */
                $errors[ $field_id ] = sprintf( __( 'Please enter a valid URL for %s.', 'nsol-form-builder' ), $label );
                continue;
            }

            if ( 'number' === $type ) {
                if ( ! is_numeric( $value ) ) {
                    /* translators: %s: Field label */
                    $errors[ $field_id ] = sprintf( __( '%s must be a number.', 'nsol-form-builder' ), $label );
                    continue;
                }
                if ( isset( $field['min'] ) && '' !== $field['min'] && (float) $value < (float) $field['min'] ) {
                    /* translators: 1: Field label, 2: Minimum value */
                    $errors[ $field_id ] = sprintf( __( '%1$s must be at least %2$s.', 'nsol-form-builder' ), $label, $field['min'] );
                    continue;
                }
                if ( isset( $field['max'] ) && '' !== $field['max'] && (float) $value > (float) $field['max'] ) {
                    /* translators: 1: Field label, 2: Maximum value */
                    $errors[ $field_id ] = sprintf( __( '%1$s must be at most %2$s.', 'nsol-form-builder' ), $label, $field['max'] );
                    continue;
                }
            }

            // Choice fields: only accept values that the form actually offers.
            if ( in_array( $type, $choice_types, true ) && ! empty( $field['options'] ) && is_array( $field['options'] ) ) {
                $submitted = (array) $value;
                foreach ( $submitted as $choice ) {
                    if ( ! is_string( $choice ) || ! in_array( $choice, $field['options'], true ) ) {
                        $errors[ $field_id ] = __( 'Invalid selection.', 'nsol-form-builder' );
                        break;
                    }
                }
                if ( isset( $errors[ $field_id ] ) ) {
                    continue;
                }
            }

            // Length limits.
            if ( is_string( $value ) ) {
                $limit = ! empty( $field['maxlength'] ) ? min( (int) $field['maxlength'], $max_value_len ) : $max_value_len;
                if ( $limit > 0 && mb_strlen( $value ) > $limit ) {
                    /* translators: 1: Field label, 2: Maximum length */
                    $errors[ $field_id ] = sprintf( __( '%1$s must be at most %2$d characters.', 'nsol-form-builder' ), $label, $limit );
                    continue;
                }
            }

            // Signature: must be a reasonably sized PNG data URL.
            if ( 'signature' === $type ) {
                if ( 0 !== strpos( (string) $value, 'data:image/png;base64,' ) || strlen( $value ) > 700000 || ! preg_match( '#^data:image/png;base64,[A-Za-z0-9+/=]+$#', $value ) ) {
                    $errors[ $field_id ] = __( 'Invalid signature.', 'nsol-form-builder' );
                    continue;
                }
                $sanitized[ $field_id ] = $value;
                continue;
            }

            $sanitized[ $field_id ] = Fields::sanitize_field_value( $field, $value );
        }

        if ( ! empty( $errors ) ) {
            // Remove files from rejected submissions so they are not orphaned.
            $this->cleanup_uploads( $uploaded_files );
            wp_send_json_error( array(
                'message' => __( 'Please correct the errors below.', 'nsol-form-builder' ),
                'errors'  => $errors,
            ) );
        }

        $entry_id = Entries::save_entry( $form_id, $sanitized, $uploaded_files );

        if ( $entry_id ) {
            Email::send_notifications( $form_id, $entry_id, Entries::merge_for_notification( $sanitized, $uploaded_files ) );

            do_action( 'nsol_form_submission_success', $form_id, $entry_id, $sanitized );

            $redirect_url = '';
            if ( ! empty( $settings['redirect_url'] ) ) {
                $redirect_url = esc_url_raw( $settings['redirect_url'] );
            }

            wp_send_json_success( array(
                'message'      => ! empty( $settings['success_message'] ) ? $settings['success_message'] : __( 'Thank you for your submission!', 'nsol-form-builder' ),
                'redirect_url' => $redirect_url,
            ) );
        }

        $this->cleanup_uploads( $uploaded_files );
        wp_send_json_error( array( 'message' => __( 'Could not save your submission. Please try again.', 'nsol-form-builder' ) ) );
    }

    /**
     * Server side mirror of the front-end conditional logic.
     */
    private function is_hidden_by_condition( $field, $fields, $raw_data, $depth = 0 ) {
        $condition = $field['condition'] ?? array();
        if ( empty( $condition['enabled'] ) || empty( $condition['field_id'] ) || $depth > 10 ) {
            return false;
        }

        $source_id = $condition['field_id'];
        $value     = $raw_data[ $source_id ] ?? '';
        foreach ( $fields as $candidate ) {
            if ( ( $candidate['id'] ?? '' ) === $source_id && $this->is_hidden_by_condition( $candidate, $fields, $raw_data, $depth + 1 ) ) {
                $value = '';
            }
        }
        $value    = is_array( $value ) ? implode( ',', array_filter( $value, 'is_scalar' ) ) : (string) $value;
        $expected = (string) ( $condition['value'] ?? '' );

        switch ( $condition['operator'] ?? 'is' ) {
            case 'is':
                return $value !== $expected;
            case 'is_not':
                return $value === $expected;
            case 'contains':
                return '' !== $expected && false === strpos( $value, $expected );
            case 'empty':
                return '' !== $value;
            case 'not_empty':
                return '' === $value;
        }
        return false;
    }

    /**
     * Whether a file was actually posted for the given field.
     */
    private function field_has_upload( $form_name, $field_id ) {
        if ( ! isset( $_FILES[ $form_name ]['error'][ $field_id ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
            return false;
        }
        $errors = (array) $_FILES[ $form_name ]['error'][ $field_id ]; // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        foreach ( $errors as $error ) {
            if ( UPLOAD_ERR_NO_FILE !== (int) $error ) {
                return true;
            }
        }
        return false;
    }

    /**
     * Validate and store uploaded file(s) for a field.
     *
     * @return array|\WP_Error List of stored files on success.
     */
    private function handle_file_upload( $field, $form_name, $field_id ) {
        if ( ! function_exists( 'wp_handle_upload' ) ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }

        if ( ! isset( $_FILES[ $form_name ]['name'][ $field_id ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
            return new \WP_Error( 'upload_error', __( 'No file uploaded.', 'nsol-form-builder' ) );
        }

        $files = $_FILES[ $form_name ]; // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotValidated,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

        $names = (array) $files['name'][ $field_id ];
        $keys  = array_keys( $names );

        $max_files = max( 1, (int) ( $field['max_files'] ?? 1 ) );
        $uploads   = array();
        foreach ( $keys as $k ) {
            if ( UPLOAD_ERR_NO_FILE === (int) ( (array) $files['error'][ $field_id ] )[ $k ] ) {
                continue;
            }
            $uploads[] = array(
                'name'     => (string) ( (array) $files['name'][ $field_id ] )[ $k ],
                'type'     => (string) ( (array) $files['type'][ $field_id ] )[ $k ],
                'tmp_name' => (string) ( (array) $files['tmp_name'][ $field_id ] )[ $k ],
                'error'    => (int) ( (array) $files['error'][ $field_id ] )[ $k ],
                'size'     => (int) ( (array) $files['size'][ $field_id ] )[ $k ],
            );
        }

        if ( count( $uploads ) > $max_files ) {
            /* translators: %d: Maximum number of files */
            return new \WP_Error( 'too_many_files', sprintf( __( 'You can upload a maximum of %d file(s).', 'nsol-form-builder' ), $max_files ) );
        }

        $max_mb        = max( 1, (int) ( $field['max_size'] ?? 2 ) );
        $allowed_types = array_filter( array_map( 'trim', explode( ',', Security::clean_allowed_types( $field['allowed_types'] ?? 'jpg,jpeg,png,pdf,doc,docx' ) ) ) );
        $stored        = array();

        add_filter( 'upload_dir', array( Security::class, 'prepare_upload_dir' ) );

        foreach ( $uploads as $file ) {
            $result = $this->store_single_file( $file, $max_mb, $allowed_types );
            if ( is_wp_error( $result ) ) {
                remove_filter( 'upload_dir', array( Security::class, 'prepare_upload_dir' ) );
                $this->cleanup_uploads( $stored );
                return $result;
            }
            $stored[] = $result;
        }

        remove_filter( 'upload_dir', array( Security::class, 'prepare_upload_dir' ) );

        return $stored;
    }

    private function store_single_file( $file, $max_mb, $allowed_types ) {
        if ( UPLOAD_ERR_OK !== $file['error'] ) {
            return new \WP_Error( 'upload_error', __( 'File upload failed.', 'nsol-form-builder' ) );
        }

        if ( ! is_uploaded_file( $file['tmp_name'] ) ) {
            return new \WP_Error( 'upload_error', __( 'File upload failed.', 'nsol-form-builder' ) );
        }

        if ( $file['size'] > $max_mb * MB_IN_BYTES ) {
            /* translators: %d: Maximum file size in MB */
            return new \WP_Error( 'file_too_large', sprintf( __( 'File size exceeds the maximum allowed size of %d MB.', 'nsol-form-builder' ), $max_mb ) );
        }

        $clean_name = sanitize_file_name( $file['name'] );
        $ext        = strtolower( pathinfo( $clean_name, PATHINFO_EXTENSION ) );

        if ( '' === $ext || ! in_array( $ext, $allowed_types, true ) || Security::has_blocked_extension( $clean_name ) ) {
            return new \WP_Error( 'invalid_type', __( 'File type is not allowed.', 'nsol-form-builder' ) );
        }

        // Verify the real content type matches the extension (WordPress mime allow-list).
        $check = wp_check_filetype_and_ext( $file['tmp_name'], $clean_name );
        $detected_ext = strtolower( (string) ( $check['ext'] ?? '' ) );
        $ext_matches  = $detected_ext === $ext || ( in_array( $ext, array( 'jpg', 'jpeg' ), true ) && in_array( $detected_ext, array( 'jpg', 'jpeg' ), true ) );
        if ( empty( $check['type'] ) || ! $ext_matches ) {
            return new \WP_Error( 'invalid_type', __( 'File type is not allowed.', 'nsol-form-builder' ) );
        }

        $upload = wp_handle_upload( $file, array(
            'test_form'                => false,
            'unique_filename_callback' => function ( $dir, $name, $extension ) {
                $base = sanitize_file_name( pathinfo( $name, PATHINFO_FILENAME ) );
                return wp_generate_password( 12, false ) . '-' . $base . $extension;
            },
        ) );

        if ( ! empty( $upload['error'] ) ) {
            return new \WP_Error( 'upload_error', $upload['error'] );
        }

        return array(
            'url'  => esc_url_raw( $upload['url'] ),
            'path' => $upload['file'],
            'type' => $upload['type'],
            'name' => $clean_name,
        );
    }

    /**
     * Delete stored files, used when a submission is rejected.
     */
    private function cleanup_uploads( $uploaded_files ) {
        foreach ( (array) $uploaded_files as $group ) {
            if ( isset( $group['path'] ) ) {
                $group = array( $group );
            }
            foreach ( (array) $group as $file ) {
                if ( ! empty( $file['path'] ) && file_exists( $file['path'] ) ) {
                    wp_delete_file( $file['path'] );
                }
            }
        }
    }

    public function export_entries_csv() {
        check_ajax_referer( 'nsol_form_builder_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'nsol-form-builder' ) ) );
        }

        $form_id = (int) ( wp_unslash( $_POST['form_id'] ?? 0 ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $status  = sanitize_key( wp_unslash( $_POST['status'] ?? '' ) );
        $format  = sanitize_key( wp_unslash( $_POST['format'] ?? 'csv' ) );

        $form = Post_Type::get_form( $form_id );
        if ( ! $form ) {
            wp_send_json_error( array( 'message' => __( 'Form not found.', 'nsol-form-builder' ) ) );
        }

        $fields  = Post_Type::get_fields( $form_id );
        $entries = Entries::get_all_entries_for_export( $form_id, $status );

        if ( empty( $entries ) ) {
            wp_send_json_error( array( 'message' => __( 'No entries to export.', 'nsol-form-builder' ) ) );
        }

        if ( 'json' === $format ) {
            $rows = array();
            foreach ( $entries as $entry ) {
                $stored = json_decode( $entry->fields, true ) ?: array();
                $values = array();
                foreach ( $fields as $field ) {
                    if ( ! isset( $stored[ $field['id'] ] ) ) {
                        continue;
                    }
                    $raw  = $stored[ $field['id'] ];
                    $item = array(
                        'label' => $field['label'],
                        'value' => is_array( $raw ) ? ( $raw['value'] ?? '' ) : $raw,
                    );
                    if ( is_array( $raw ) && ! empty( $raw['files'] ) ) {
                        $item['files'] = array_values( wp_list_pluck( Entries::normalize_files( $raw['files'] ), 'url' ) );
                    }
                    $values[] = $item;
                }
                $rows[] = array(
                    'id'     => (int) $entry->id,
                    'date'   => $entry->created_at,
                    'status' => $entry->status,
                    'fields' => $values,
                );
            }
            wp_send_json_success( array(
                'content'  => base64_encode( wp_json_encode( $rows, JSON_PRETTY_PRINT ) ),
                'filename' => sanitize_title( $form->post_title ) . '-entries-' . current_time( 'Y-m-d' ) . '.json',
            ) );
        }

        // Layout blocks hold no data, so they get no column.
        $fields = array_values( array_filter( $fields, function ( $field ) {
            return ! in_array( $field['type'] ?? '', array( 'html', 'divider', 'heading', 'paragraph', 'page_break', 'captcha' ), true );
        } ) );

        $csv_data = array();
        $headers  = array( __( 'Entry ID', 'nsol-form-builder' ), __( 'Date', 'nsol-form-builder' ), __( 'Status', 'nsol-form-builder' ) );
        foreach ( $fields as $field ) {
            $headers[] = $field['label'];
        }

        $csv_data[] = $headers;

        foreach ( $entries as $entry ) {
            $entry_fields = json_decode( $entry->fields, true ) ?: array();
            $row = array( $entry->id, $entry->created_at, $entry->status );
            foreach ( $fields as $field ) {
                $fid    = $field['id'];
                $value  = '';
                if ( isset( $entry_fields[ $fid ] ) ) {
                    $raw = $entry_fields[ $fid ];
                    if ( is_array( $raw ) ) {
                        $val = $raw['value'] ?? '';
                        if ( is_array( $val ) ) {
                            $value = implode( '; ', $val );
                        } else {
                            $value = $val;
                        }
                        if ( ! empty( $raw['files'] ) ) {
                            $urls = wp_list_pluck( $raw['files'], 'url' );
                            $value = trim( $value . ' [' . implode( '; ', $urls ) . ']' );
                        }
                    } else {
                        $value = $raw;
                    }
                }
                $row[] = $value;
            }
            $csv_data[] = $row;
        }

        $filename = sanitize_title( $form->post_title ) . '-entries-' . current_time( 'Y-m-d' ) . '.csv';

        ob_start();
        $output = fopen( 'php://output', 'w' );
        foreach ( $csv_data as $row ) {
            // Neutralise spreadsheet formula injection (=, +, -, @) in every cell.
            fputcsv( $output, array_map( array( Security::class, 'csv_cell' ), $row ), ',', '"', '' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fputcsv
        }
        fclose( $output ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
        $csv_content = ob_get_clean();

        wp_send_json_success( array(
            'content'  => base64_encode( $csv_content ),
            'filename' => $filename,
        ) );
    }
}

Ajax::init();
