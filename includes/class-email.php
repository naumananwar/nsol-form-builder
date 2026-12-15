<?php
namespace NSOL_Form_Builder;

defined( 'ABSPATH' ) || exit;

class Email {

    public static function send_notifications( $form_id, $entry_id, $fields_data ) {
        $form   = Post_Type::get_form( $form_id );
        $fields = Post_Type::get_fields( $form_id );
        $email_settings = Post_Type::get_email_settings( $form_id );

        $smart_tags = self::get_smart_tags( $form, $entry_id, $fields_data, $fields );

        if ( ! empty( $email_settings['send_admin_email'] ) ) {
            $admin_to = self::parse_smart_tags( $email_settings['admin_email_to'], $smart_tags );
            $admin_subject = self::parse_smart_tags( $email_settings['admin_email_subject'], $smart_tags );

            if ( ! empty( $admin_to ) && is_email( $admin_to ) ) {
                $admin_body = self::build_email_body( $form, $entry_id, $fields_data, $fields, 'admin', $email_settings['admin_email_template'] );
                wp_mail( $admin_to, $admin_subject, $admin_body, self::get_headers( $form_id ) );
            } elseif ( strpos( $admin_to, ',' ) !== false ) {
                $emails = array_map( 'trim', explode( ',', $admin_to ) );
                $valid_emails = array_filter( $emails, 'is_email' );
                if ( ! empty( $valid_emails ) ) {
                    $admin_body = self::build_email_body( $form, $entry_id, $fields_data, $fields, 'admin', $email_settings['admin_email_template'] );
                    wp_mail( $valid_emails, $admin_subject, $admin_body, self::get_headers( $form_id ) );
                }
            }
        }

        if ( ! empty( $email_settings['send_user_email'] ) && ! empty( $email_settings['user_email_field'] ) ) {
            $user_email = $fields_data[ $email_settings['user_email_field'] ]['value'] ?? $fields_data[ $email_settings['user_email_field'] ] ?? '';
            if ( is_array( $user_email ) ) {
                $user_email = $user_email['value'] ?? '';
            }
            if ( is_email( $user_email ) && self::allow_autoresponse( $user_email ) ) {
                // The recipient address is visitor supplied: never let the auto-responder relay links or files.
                $safe_data    = self::strip_for_autoresponder( $fields_data );
                $safe_tags    = self::get_smart_tags( $form, $entry_id, $safe_data, $fields );
                $user_subject = self::parse_smart_tags( $email_settings['user_email_subject'], $safe_tags );
                $user_body    = self::build_email_body( $form, $entry_id, $safe_data, $fields, 'user', $email_settings['user_email_template'] );
                wp_mail( $user_email, $user_subject, $user_body, self::get_headers( $form_id ) );
            }
        }
    }

    /**
     * Limit auto-responses per recipient so a form cannot be used to flood someone's inbox.
     */
    private static function allow_autoresponse( $email ) {
        $limit = (int) apply_filters( 'nsol_form_autoresponder_limit', 3 );
        if ( $limit <= 0 ) {
            return true;
        }
        $key  = 'nsol_ar_' . md5( strtolower( $email ) );
        $sent = (int) get_transient( $key );
        if ( $sent >= $limit ) {
            return false;
        }
        set_transient( $key, $sent + 1, HOUR_IN_SECONDS );
        return true;
    }

    private static function strip_for_autoresponder( $fields_data ) {
        $clean = static function ( $value ) {
            return preg_replace( '#(?:https?://|ftp://|www\.)\S+#i', '[link removed]', (string) $value );
        };

        $safe = array();
        foreach ( $fields_data as $field_id => $item ) {
            $value = is_array( $item ) && array_key_exists( 'value', $item ) ? $item['value'] : $item;
            if ( is_string( $value ) && 0 === strpos( $value, 'data:image/' ) ) {
                $value = '';
            }
            $safe[ $field_id ] = array(
                'value' => is_array( $value ) ? array_map( $clean, array_filter( $value, 'is_scalar' ) ) : $clean( $value ),
                'files' => array(),
            );
        }
        return $safe;
    }

    private static function get_headers( $form_id ) {
        $from_name  = get_option( 'nsol_form_default_from_name', get_bloginfo( 'name' ) );
        $from_email = get_option( 'nsol_form_default_from_email', get_bloginfo( 'admin_email' ) );

        // Prevent header injection through the sender details.
        $from_name  = str_replace( array( "\r", "\n", '<', '>', '"' ), '', (string) $from_name );
        $from_email = sanitize_email( (string) $from_email );
        if ( ! is_email( $from_email ) ) {
            $from_email = get_bloginfo( 'admin_email' );
        }

        $headers = array(
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . $from_name . ' <' . $from_email . '>',
        );

        return $headers;
    }

    private static function get_smart_tags( $form, $entry_id, $fields_data, $fields ) {
        $tags = array(
            '{form_title}'   => $form ? $form->post_title : '',
            '{form_id}'      => $form ? $form->ID : '',
            '{entry_id}'     => $entry_id,
            '{date}'         => current_time( get_option( 'date_format' ) ),
            '{time}'         => current_time( get_option( 'time_format' ) ),
            '{site_name}'    => get_bloginfo( 'name' ),
            '{site_url}'     => home_url(),
            '{admin_email}'  => get_bloginfo( 'admin_email' ),
            '{user_ip}'      => Security::get_client_ip(),
        );

        $all_fields_html = '';
        $all_fields_text = '';

        foreach ( $fields as $field ) {
            $fid   = $field['id'];
            $label = $field['label'];
            $value = '';

            if ( isset( $fields_data[ $fid ] ) ) {
                $raw = $fields_data[ $fid ];
                if ( is_array( $raw ) ) {
                    $value = isset( $raw['value'] ) ? $raw['value'] : '';
                    if ( isset( $raw['files'] ) && ! empty( $raw['files'] ) ) {
                        $file_urls = array();
                        foreach ( $raw['files'] as $file ) {
                            if ( isset( $file['url'] ) ) {
                                $file_urls[] = $file['url'];
                            }
                        }
                        if ( ! empty( $file_urls ) ) {
                            $value .= ' (' . implode( ', ', $file_urls ) . ')';
                        }
                    }
                } else {
                    $value = $raw;
                }
            }

            if ( is_array( $value ) ) {
                $value = implode( ', ', $value );
            }

            if ( 'signature' === ( $field['type'] ?? '' ) && '' !== $value ) {
                $value = __( '(signed — view the entry in your dashboard)', 'nsol-form-builder' );
            }

            $tags[ '{' . $fid . '}' ] = $value;

            $all_fields_html .= '<tr><td style="padding:8px;border-bottom:1px solid #eee;font-weight:bold;">' . esc_html( $label ) . '</td><td style="padding:8px;border-bottom:1px solid #eee;">' . esc_html( $value ) . '</td></tr>';
            $all_fields_text .= $label . ': ' . $value . "\n";
        }

        $tags['{all_fields}']     = $all_fields_html;
        $tags['{all_fields_text}'] = $all_fields_text;

        return $tags;
    }

    private static function parse_smart_tags( $text, $tags ) {
        return str_replace( array_keys( $tags ), array_values( $tags ), $text );
    }

    private static function build_email_body( $form, $entry_id, $fields_data, $fields, $type, $template ) {
        $smart_tags = self::get_smart_tags( $form, $entry_id, $fields_data, $fields );
        $all_fields = $smart_tags['{all_fields}'];

        $title = $form ? $form->post_title : '';

        ob_start();
        ?>
        <!DOCTYPE html>
        <html>
        <head><meta charset="UTF-8"></head>
        <body style="font-family:Arial,sans-serif;background:#f4f4f4;padding:20px;">
            <div style="max-width:600px;margin:0 auto;background:#fff;border-radius:8px;overflow:hidden;box-shadow:0 2px 4px rgba(0,0,0,0.1);">
                <div style="background:#2271b1;color:#fff;padding:20px;text-align:center;">
                    <h2 style="margin:0;"><?php echo esc_html( $title ); ?></h2>
                </div>
                <div style="padding:20px;">
                    <table style="width:100%;border-collapse:collapse;">
                        <?php echo $all_fields; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    </table>
                </div>
                <div style="background:#f9f9f9;padding:15px;text-align:center;font-size:12px;color:#999;">
                    <?php esc_html_e( 'Submitted via', 'nsol-form-builder' ); ?> <?php echo esc_html( get_bloginfo( 'name' ) ); ?>
                </div>
            </div>
        </body>
        </html>
        <?php
        return ob_get_clean();
    }
}
