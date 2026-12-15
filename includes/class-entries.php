<?php
namespace NSOL_Form_Builder;

defined( 'ABSPATH' ) || exit;

class Entries {

    const TABLE = 'nsol_form_entries';

    public static function create_table() {
        global $wpdb;
        $table_name = $wpdb->prefix . self::TABLE;
        $charset    = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS {$table_name} (
            id BIGINT(20) NOT NULL AUTO_INCREMENT,
            form_id BIGINT(20) NOT NULL,
            fields LONGTEXT NOT NULL,
            status VARCHAR(20) DEFAULT 'unread',
            user_id BIGINT(20) DEFAULT 0,
            user_ip VARCHAR(45) DEFAULT '',
            user_agent TEXT DEFAULT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY form_id (form_id),
            KEY status (status),
            KEY created_at (created_at)
        ) {$charset};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $sql );
    }

    public static function save_entry( $form_id, $fields_data, $files_data = array() ) {
        global $wpdb;

        $sanitized = array();
        foreach ( $fields_data as $field_id => $value ) {
            $sanitized[ $field_id ] = array(
                'value' => $value,
                'files' => $files_data[ $field_id ] ?? array(),
            );
        }

        $store_meta = '0' !== get_option( 'nsol_form_store_ip', '1' );

        $result = $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
            $wpdb->prefix . self::TABLE,
            array(
                'form_id'    => (int) $form_id,
                'fields'     => wp_json_encode( $sanitized ),
                'status'     => 'unread',
                'user_id'    => get_current_user_id(),
                'user_ip'    => $store_meta ? self::get_user_ip() : '',
                'user_agent' => $store_meta ? substr( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ?? '' ) ), 0, 500 ) : '',
                'created_at' => current_time( 'mysql' ),
            ),
            array( '%d', '%s', '%s', '%d', '%s', '%s', '%s' )
        );

        if ( $result ) {
            $entry_id = $wpdb->insert_id;
            self::increment_submission_count( $form_id );
            return $entry_id;
        }

        return false;
    }

    public static function get_entries( $form_id, $args = array() ) {
        global $wpdb;
        $table_name = $wpdb->prefix . self::TABLE;

        $defaults = array(
            'per_page' => 20,
            'page'     => 1,
            'status'   => '',
            'orderby'  => 'created_at',
            'order'    => 'DESC',
            'search'   => '',
        );
        $args = wp_parse_args( $args, $defaults );

        $where   = array( 'form_id = %d' => (int) $form_id );
        $prepare = array( (int) $form_id );

        if ( ! empty( $args['status'] ) ) {
            $where['status = %s'] = $args['status'];
            $prepare[]            = $args['status'];
        }

        if ( ! empty( $args['search'] ) ) {
            $where['fields LIKE %s'] = '%' . $wpdb->esc_like( $args['search'] ) . '%';
            $prepare[]              = '%' . $wpdb->esc_like( $args['search'] ) . '%';
        }

        $where_clause = implode( ' AND ', array_keys( $where ) );

        $offset    = ( $args['page'] - 1 ) * $args['per_page'];
        $order     = strtoupper( $args['order'] ) === 'ASC' ? 'ASC' : 'DESC';
        $orderby   = in_array( $args['orderby'], array( 'created_at', 'id', 'status' ), true ) ? $args['orderby'] : 'created_at';

        $entries = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter
            $wpdb->prepare( // phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber
                "SELECT * FROM {$table_name} WHERE {$where_clause} ORDER BY {$orderby} {$order} LIMIT %d OFFSET %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                array_merge( $prepare, array( $args['per_page'], $offset ) )
            )
        );

        return $entries ?: array();
    }

    public static function get_entry( $entry_id ) {
        global $wpdb;
        return $wpdb->get_row( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
            $wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}" . self::TABLE . ' WHERE id = %d', // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
                (int) $entry_id
            )
        );
    }

    public static function count_entries( $form_id, $status = '' ) {
        global $wpdb;
        $table_name = $wpdb->prefix . self::TABLE;

        if ( ! empty( $status ) ) {
            return (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
                $wpdb->prepare(
                    "SELECT COUNT(*) FROM {$table_name} WHERE form_id = %d AND status = %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                    (int) $form_id,
                    $status
                )
            );
        }

        return (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$table_name} WHERE form_id = %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                (int) $form_id
            )
        );
    }

    public static function update_status( $entry_id, $status ) {
        global $wpdb;
        return $wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
            $wpdb->prefix . self::TABLE,
            array( 'status' => sanitize_key( $status ) ),
            array( 'id' => (int) $entry_id ),
            array( '%s' ),
            array( '%d' )
        );
    }

    public static function delete_entry( $entry_id ) {
        global $wpdb;
        $entry = self::get_entry( $entry_id );
        if ( $entry ) {
            self::delete_entry_files( $entry->fields );
        }
        return $wpdb->delete( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
            $wpdb->prefix . self::TABLE,
            array( 'id' => (int) $entry_id ),
            array( '%d' )
        );
    }

    public static function delete_all_for_form( $form_id ) {
        global $wpdb;
        foreach ( self::get_all_entries_for_export( $form_id ) as $entry ) {
            self::delete_entry_files( $entry->fields );
        }
        return $wpdb->delete( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
            $wpdb->prefix . self::TABLE,
            array( 'form_id' => (int) $form_id ),
            array( '%d' )
        );
    }

    /**
     * Stored file data is a list of files (1.1.0+) or a single file (1.0.0).
     */
    public static function normalize_files( $files ) {
        if ( empty( $files ) || ! is_array( $files ) ) {
            return array();
        }
        return isset( $files['url'] ) ? array( $files ) : array_values( array_filter( $files, 'is_array' ) );
    }

    /**
     * Remove uploaded files belonging to a deleted entry. Only files inside the
     * plugin's own upload folder are ever touched.
     */
    private static function delete_entry_files( $fields_json ) {
        $uploads = wp_upload_dir();
        $base    = realpath( $uploads['basedir'] . '/nsol-form-uploads' );
        if ( ! $base ) {
            return;
        }
        foreach ( (array) json_decode( (string) $fields_json, true ) as $item ) {
            if ( ! is_array( $item ) || empty( $item['files'] ) ) {
                continue;
            }
            foreach ( self::normalize_files( $item['files'] ) as $file ) {
                $path = ! empty( $file['path'] ) ? realpath( $file['path'] ) : false;
                if ( $path && 0 === strpos( $path, $base . DIRECTORY_SEPARATOR ) ) {
                    wp_delete_file( $path );
                }
            }
        }
    }

    /**
     * Count entries matching the same filters as the list screen.
     */
    public static function count_filtered( $form_id, $status = '', $search = '' ) {
        global $wpdb;
        $table_name = $wpdb->prefix . self::TABLE;
        $where      = array( 'form_id = %d' );
        $prepare    = array( (int) $form_id );

        if ( '' !== $status ) {
            $where[]   = 'status = %s';
            $prepare[] = $status;
        }
        if ( '' !== $search ) {
            $where[]   = 'fields LIKE %s';
            $prepare[] = '%' . $wpdb->esc_like( $search ) . '%';
        }
        $where_clause = implode( ' AND ', $where );

        return (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
            $wpdb->prepare( "SELECT COUNT(*) FROM {$table_name} WHERE {$where_clause}", $prepare ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
        );
    }

    public static function get_all_entries_for_export( $form_id, $status = '' ) {
        global $wpdb;
        $table_name = $wpdb->prefix . self::TABLE;

        $where   = array( 'form_id = %d' => (int) $form_id );
        $prepare = array( (int) $form_id );

        if ( ! empty( $status ) ) {
            $where['status = %s'] = $status;
            $prepare[]            = $status;
        }

        $where_clause = implode( ' AND ', array_keys( $where ) );

        return $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter
            $wpdb->prepare(
                "SELECT * FROM {$table_name} WHERE {$where_clause} ORDER BY created_at DESC", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
                $prepare
            )
        );
    }

    public static function render_list() {
        $nsol_form_id = isset( $_GET['form_id'] ) ? (int) $_GET['form_id'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $nsol_entry_id = isset( $_GET['entry_id'] ) ? (int) $_GET['entry_id'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

        if ( $nsol_entry_id ) {
            self::render_single( $nsol_entry_id );
            return;
        }

        $nsol_forms = Post_Type::get_forms();
        include NSOL_FORM_BUILDER_PATH . 'templates/admin/entries-list.php';
    }

    public static function render_single( $entry_id ) {
        $nsol_entry = self::get_entry( $entry_id );
        if ( ! $nsol_entry ) {
            echo '<div class="notice notice-error"><p>' . esc_html__( 'Entry not found.', 'nsol-form-builder' ) . '</p></div>';
            return;
        }
        self::update_status( $entry_id, 'read' );
        $nsol_form  = Post_Type::get_form( $nsol_entry->form_id );
        $nsol_fields = Post_Type::get_fields( $nsol_entry->form_id );
        include NSOL_FORM_BUILDER_PATH . 'templates/admin/entry-view.php';
    }

    private static function get_user_ip() {
        // Proxy headers are spoofable, so only REMOTE_ADDR is trusted by default.
        // Use the `nsol_form_trusted_proxy_headers` filter to opt in (e.g. HTTP_CF_CONNECTING_IP).
        return Security::get_client_ip();
    }

    /**
     * Combine sanitized values and uploaded files in the shape used by notifications.
     */
    public static function merge_for_notification( $values, $files ) {
        $merged = array();
        foreach ( $values as $field_id => $value ) {
            $merged[ $field_id ] = array(
                'value' => $value,
                'files' => $files[ $field_id ] ?? array(),
            );
        }
        foreach ( $files as $field_id => $list ) {
            if ( ! isset( $merged[ $field_id ] ) ) {
                $merged[ $field_id ] = array( 'value' => '', 'files' => $list );
            }
        }
        return $merged;
    }

    private static function increment_submission_count( $form_id ) {
        $count = (int) get_post_meta( $form_id, '_nsol_submission_count', true );
        update_post_meta( $form_id, '_nsol_submission_count', $count + 1 );
    }

    public static function get_submission_count( $form_id ) {
        return (int) get_post_meta( $form_id, '_nsol_submission_count', true );
    }
}
