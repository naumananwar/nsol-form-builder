<?php
/**
 * Plugin Name:       NSOL Form Builder
 * Plugin URI:        https://wordpress.org/plugins/nsol-form-builder
 * Description:       Modern, lightweight drag-and-drop form builder with Gutenberg support, conditional logic, multi-step forms, WooCommerce integration, and comprehensive entry management.
 * Version:           1.2.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Nauman Anwar
 * Author URI:        https://profiles.wordpress.org/naumananwar/
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       nsol-form-builder
 * Domain Path:       /languages
 *
 * @package NSOL_Form_Builder
 */

defined( 'ABSPATH' ) || exit;

define( 'NSOL_FORM_BUILDER_VERSION', '1.2.0' );
define( 'NSOL_FORM_BUILDER_FILE', __FILE__ );
define( 'NSOL_FORM_BUILDER_PATH', plugin_dir_path( __FILE__ ) );
define( 'NSOL_FORM_BUILDER_URL', plugin_dir_url( __FILE__ ) );
define( 'NSOL_FORM_BUILDER_BASENAME', plugin_basename( __FILE__ ) );

require_once NSOL_FORM_BUILDER_PATH . 'includes/class-main.php';

function nsol_form_builder() {
    return NSOL_Form_Builder\Main::instance();
}

add_action( 'plugins_loaded', 'nsol_form_builder' );

register_activation_hook( __FILE__, array( 'NSOL_Form_Builder\Main', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'NSOL_Form_Builder\Main', 'deactivate' ) );
