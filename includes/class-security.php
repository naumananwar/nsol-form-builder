<?php
/**
 * Shared security helpers.
 *
 * @package NSOL_Form_Builder
 */

namespace NSOL_Form_Builder;

defined( 'ABSPATH' ) || exit;

class Security {

    /**
     * Extensions that must never be accepted through a file upload field,
     * regardless of what the form administrator configured.
     */
    const BLOCKED_EXTENSIONS = array(
        'php', 'php3', 'php4', 'php5', 'php7', 'php8', 'phtml', 'phar', 'pht', 'phps',
        'cgi', 'pl', 'py', 'rb', 'sh', 'bash', 'exe', 'com', 'bat', 'cmd', 'msi', 'dll',
        'js', 'mjs', 'jsp', 'jspx', 'asp', 'aspx', 'htm', 'html', 'xhtml', 'shtml', 'svg', 'swf',
        'htaccess', 'htpasswd', 'ini', 'vbs', 'ps1', 'jar', 'war', 'scr', 'hta',
    );

    /**
     * Resolve the client IP. Proxy headers are only trusted when a site owner
     * opts in through the `nsol_form_trusted_proxy_headers` filter, because
     * they can otherwise be spoofed by any visitor.
     *
     * @return string
     */
    public static function get_client_ip() {
        $headers = (array) apply_filters( 'nsol_form_trusted_proxy_headers', array() );
        $headers[] = 'REMOTE_ADDR';

        foreach ( $headers as $header ) {
            if ( empty( $_SERVER[ $header ] ) ) {
                continue;
            }
            $raw = sanitize_text_field( wp_unslash( $_SERVER[ $header ] ) );
            // X-Forwarded-For style lists: the first entry is the client.
            $ip = trim( explode( ',', $raw )[0] );
            if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
                return $ip;
            }
        }
        return '';
    }

    /**
     * Simple transient based rate limiter.
     *
     * @param string $bucket  Identifier for the action being limited.
     * @param int    $limit   Max hits in the window.
     * @param int    $window  Window length in seconds.
     * @return bool True when the request is allowed.
     */
    public static function rate_limit( $bucket, $limit = 5, $window = 60 ) {
        $ip  = self::get_client_ip();
        $key = 'nsol_rl_' . md5( $bucket . '|' . $ip );

        $hits = (int) get_transient( $key );
        if ( $hits >= $limit ) {
            return false;
        }
        set_transient( $key, $hits + 1, $window );
        return true;
    }

    /**
     * Create a signed token for the math captcha. The expected answer is never
     * sent to the browser in clear text.
     */
    public static function captcha_token( $form_id, $field_id, $answer ) {
        $expires = time() + (int) apply_filters( 'nsol_form_captcha_lifetime', 6 * HOUR_IN_SECONDS );
        $sig     = wp_hash( 'nsol_captcha|' . (int) $form_id . '|' . $field_id . '|' . (int) $answer . '|' . $expires, 'nonce' );
        return $expires . '.' . $sig;
    }

    /**
     * Verify a captcha answer against its signed token (single use).
     */
    public static function verify_captcha( $form_id, $field_id, $answer, $token ) {
        if ( ! is_string( $token ) || false === strpos( $token, '.' ) || '' === trim( (string) $answer ) || ! is_numeric( $answer ) ) {
            return false;
        }
        list( $expires, $sig ) = explode( '.', $token, 2 );
        if ( ! ctype_digit( $expires ) || (int) $expires < time() ) {
            return false;
        }
        $expected = wp_hash( 'nsol_captcha|' . (int) $form_id . '|' . $field_id . '|' . (int) $answer . '|' . $expires, 'nonce' );
        if ( ! hash_equals( $expected, $sig ) ) {
            return false;
        }

        // Prevent replaying the same solved captcha.
        $used_key = 'nsol_cu_' . md5( $token );
        if ( get_transient( $used_key ) ) {
            return false;
        }
        set_transient( $used_key, 1, max( 60, (int) $expires - time() ) );
        return true;
    }

    /**
     * Verify a Google reCAPTCHA response server side.
     *
     * @return true|\WP_Error
     */
    public static function verify_recaptcha( $response ) {
        $secret  = get_option( 'nsol_form_recaptcha_secret_key', '' );
        $version = get_option( 'nsol_form_recaptcha_version', 'v2' );

        if ( empty( $secret ) ) {
            return new \WP_Error( 'recaptcha_config', __( 'reCAPTCHA is not configured. Please contact the site administrator.', 'nsol-form-builder' ) );
        }
        if ( empty( $response ) || ! is_string( $response ) ) {
            return new \WP_Error( 'recaptcha_missing', __( 'Please complete the reCAPTCHA.', 'nsol-form-builder' ) );
        }

        $request = wp_remote_post( 'https://www.google.com/recaptcha/api/siteverify', array(
            'timeout' => 10,
            'body'    => array(
                'secret'   => $secret,
                'response' => $response,
                'remoteip' => self::get_client_ip(),
            ),
        ) );

        if ( is_wp_error( $request ) ) {
            return new \WP_Error( 'recaptcha_http', __( 'Could not verify reCAPTCHA. Please try again.', 'nsol-form-builder' ) );
        }

        $body = json_decode( wp_remote_retrieve_body( $request ), true );
        if ( empty( $body['success'] ) ) {
            return new \WP_Error( 'recaptcha_failed', __( 'reCAPTCHA verification failed. Please try again.', 'nsol-form-builder' ) );
        }

        if ( 'v3' === $version ) {
            $threshold = (float) apply_filters( 'nsol_form_recaptcha_v3_threshold', 0.5 );
            if ( ! isset( $body['score'] ) || (float) $body['score'] < $threshold ) {
                return new \WP_Error( 'recaptcha_score', __( 'reCAPTCHA verification failed. Please try again.', 'nsol-form-builder' ) );
            }
        }

        return true;
    }

    /**
     * Neutralise spreadsheet formula injection in exported cells.
     */
    public static function csv_cell( $value ) {
        if ( is_array( $value ) ) {
            $value = implode( '; ', array_map( 'strval', $value ) );
        }
        $value = (string) $value;
        if ( '' !== $value && preg_match( '/^[=+\-@\t\r]/', $value ) ) {
            return "'" . $value;
        }
        return $value;
    }

    /**
     * Strip blocked extensions from a comma separated allow-list.
     */
    public static function clean_allowed_types( $types ) {
        $list = array_filter( array_map( function ( $t ) {
            return strtolower( preg_replace( '/[^a-z0-9]/i', '', $t ) );
        }, explode( ',', (string) $types ) ) );

        $list = array_diff( $list, self::BLOCKED_EXTENSIONS );
        return implode( ',', array_values( array_unique( $list ) ) );
    }

    /**
     * Check every dot-separated segment of a file name against the blocklist
     * (defends against double extensions such as shell.php.jpg).
     */
    public static function has_blocked_extension( $filename ) {
        $parts = explode( '.', strtolower( (string) $filename ) );
        array_shift( $parts );
        foreach ( $parts as $part ) {
            if ( in_array( $part, self::BLOCKED_EXTENSIONS, true ) ) {
                return true;
            }
        }
        return false;
    }

    /**
     * Use a dedicated uploads folder that can never execute scripts.
     */
    public static function prepare_upload_dir( $dirs ) {
        $dirs['subdir'] = '/nsol-form-uploads' . $dirs['subdir'];
        $dirs['path']   = $dirs['basedir'] . $dirs['subdir'];
        $dirs['url']    = $dirs['baseurl'] . $dirs['subdir'];

        $base = $dirs['basedir'] . '/nsol-form-uploads';
        if ( wp_mkdir_p( $base ) ) {
            if ( ! file_exists( $base . '/index.php' ) ) {
                file_put_contents( $base . '/index.php', "<?php\n// Silence is golden.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
            }
            if ( ! file_exists( $base . '/.htaccess' ) ) {
                file_put_contents( $base . '/.htaccess', "<FilesMatch \"\\.(php|phtml|phar|pl|py|cgi|sh)$\">\n    <IfModule mod_authz_core.c>\n        Require all denied\n    </IfModule>\n    <IfModule !mod_authz_core.c>\n        Order allow,deny\n        Deny from all\n    </IfModule>\n</FilesMatch>\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
            }
        }
        return $dirs;
    }
}
