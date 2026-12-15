<?php
/**
 * Uninstall NSOL Form Builder.
 *
 * Cleans up plugin data when uninstalled.
 *
 * @package NSOL_Form_Builder
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

global $wpdb;

$nsol_options = array(
    'nsol_form_recaptcha_site_key',
    'nsol_form_recaptcha_secret_key',
    'nsol_form_recaptcha_version',
    'nsol_form_default_from_name',
    'nsol_form_default_from_email',
    'nsol_form_store_ip',
);

foreach ( $nsol_options as $nsol_option ) {
    delete_option( $nsol_option );
}

$posts = get_posts( array(
    'post_type'      => 'nsol_form',
    'posts_per_page' => -1,
    'post_status'    => 'any',
    'fields'         => 'ids',
) );

if ( ! empty( $posts ) ) {
    foreach ( $posts as $post_id ) {
        delete_post_meta( $post_id, '_nsol_form_fields' );
        delete_post_meta( $post_id, '_nsol_form_settings' );
        delete_post_meta( $post_id, '_nsol_form_email' );
        delete_post_meta( $post_id, '_nsol_submission_count' );
        wp_delete_post( $post_id, true );
    }
}

$nsol_table_name = $wpdb->prefix . 'nsol_form_entries';
$wpdb->query( "DROP TABLE IF EXISTS {$nsol_table_name}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.DirectDatabaseQuery.SchemaChange,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter

// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

flush_rewrite_rules();
