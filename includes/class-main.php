<?php
namespace NSOL_Form_Builder;

defined( 'ABSPATH' ) || exit;

final class Main {

    private static $instance = null;

    public static function instance() {
        if ( is_null( self::$instance ) ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $this->load_dependencies();
        $this->init_hooks();
    }

    private function load_dependencies() {
        $files = array(
            'class-security',
            'class-post-type',
            'class-fields',
            'class-builder',
            'class-shortcode',
            'class-block',
            'class-entries',
            'class-email',
            'class-templates',
            'class-ajax',
            'class-elementor',
        );
        foreach ( $files as $file ) {
            $path = NSOL_FORM_BUILDER_PATH . "includes/{$file}.php";
            if ( file_exists( $path ) ) {
                require_once $path;
            }
        }
    }

    private function init_hooks() {
        add_action( 'init', array( $this, 'init' ) );
        add_action( 'admin_menu', array( $this, 'admin_menu' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'admin_enqueue_scripts' ) );
        add_action( 'wp_enqueue_scripts', array( $this, 'frontend_enqueue_scripts' ) );
        add_filter( 'plugin_action_links_' . NSOL_FORM_BUILDER_BASENAME, array( $this, 'plugin_action_links' ) );
        add_action( 'before_delete_post', array( $this, 'delete_form_entries' ) );
    }

    public function init() {
        // load_plugin_textdomain handled automatically by WordPress.org since 4.6.
        Post_Type::register();
        Block::init();
        Shortcode::init();
    }

    public function admin_menu() {
        add_menu_page(
            __( 'NSOL Forms', 'nsol-form-builder' ),
            __( 'NSOL Forms', 'nsol-form-builder' ),
            'manage_options',
            'nsol-form-builder',
            array( Builder::class, 'render_listing' ),
            'dashicons-feedback',
            30
        );

        add_submenu_page(
            'nsol-form-builder',
            __( 'All Forms', 'nsol-form-builder' ),
            __( 'All Forms', 'nsol-form-builder' ),
            'manage_options',
            'nsol-form-builder',
            array( Builder::class, 'render_listing' )
        );

        add_submenu_page(
            'nsol-form-builder',
            __( 'Add New Form', 'nsol-form-builder' ),
            __( 'Add New', 'nsol-form-builder' ),
            'manage_options',
            'nsol-form-builder&action=new',
            array( Builder::class, 'render_builder' )
        );

        add_submenu_page(
            'nsol-form-builder',
            __( 'Entries', 'nsol-form-builder' ),
            __( 'Entries', 'nsol-form-builder' ),
            'manage_options',
            'nsol-form-entries',
            array( Entries::class, 'render_list' )
        );

        add_submenu_page(
            'nsol-form-builder',
            __( 'Templates', 'nsol-form-builder' ),
            __( 'Templates', 'nsol-form-builder' ),
            'manage_options',
            'nsol-form-templates',
            array( Templates::class, 'render_page' )
        );

        add_submenu_page(
            'nsol-form-builder',
            __( 'Settings', 'nsol-form-builder' ),
            __( 'Settings', 'nsol-form-builder' ),
            'manage_options',
            'nsol-form-settings',
            array( $this, 'render_settings' )
        );

        add_submenu_page(
            'nsol-form-builder',
            __( 'Help', 'nsol-form-builder' ),
            __( 'Help', 'nsol-form-builder' ),
            'manage_options',
            'nsol-form-help',
            array( $this, 'render_help' )
        );
    }

    public function admin_enqueue_scripts( $hook ) {
        $screen = get_current_screen();
        if ( ! $screen || strpos( $screen->id, 'nsol-form' ) === false ) {
            return;
        }

        wp_enqueue_style(
            'nsol-form-builder-admin',
            NSOL_FORM_BUILDER_URL . 'assets/css/admin.css',
            array(),
            NSOL_FORM_BUILDER_VERSION
        );

        wp_enqueue_style(
            'nsol-form-builder-frontend',
            NSOL_FORM_BUILDER_URL . 'assets/css/frontend.css',
            array(),
            NSOL_FORM_BUILDER_VERSION
        );

        wp_enqueue_style( 'wp-color-picker' );

        wp_enqueue_script(
            'nsol-form-builder-admin',
            NSOL_FORM_BUILDER_URL . 'assets/js/admin.js',
            array( 'jquery', 'jquery-ui-sortable', 'jquery-ui-droppable', 'jquery-ui-draggable', 'wp-color-picker' ),
            NSOL_FORM_BUILDER_VERSION,
            true
        );

        wp_localize_script( 'nsol-form-builder-admin', 'nsolFormBuilder', array(
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'nsol_form_builder_nonce' ),
            'i18n'    => array(
                'confirmDelete'    => __( 'Are you sure you want to delete this form?', 'nsol-form-builder' ),
                'confirmDeleteField' => __( 'Are you sure you want to delete this field?', 'nsol-form-builder' ),
                'saved'            => __( 'Form saved successfully.', 'nsol-form-builder' ),
                'error'            => __( 'An error occurred. Please try again.', 'nsol-form-builder' ),
                'confirmDeleteEntry' => __( 'Are you sure you want to delete this entry?', 'nsol-form-builder' ),
                'noForms'          => __( 'No forms found. Create your first form!', 'nsol-form-builder' ),
            ),
        ) );
    }

    public function frontend_enqueue_scripts() {
        wp_enqueue_style(
            'nsol-form-builder-frontend',
            NSOL_FORM_BUILDER_URL . 'assets/css/frontend.css',
            array(),
            NSOL_FORM_BUILDER_VERSION
        );

        wp_enqueue_script(
            'nsol-form-builder-frontend',
            NSOL_FORM_BUILDER_URL . 'assets/js/frontend.js',
            array( 'jquery' ),
            NSOL_FORM_BUILDER_VERSION,
            true
        );

        wp_localize_script( 'nsol-form-builder-frontend', 'nsolFormFrontend', array(
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'i18n'    => array(
                'connectionError' => __( 'Connection error. Please try again.', 'nsol-form-builder' ),
                /* translators: %d: Maximum number of files */
                'maxFilesError'   => __( 'You can upload a maximum of %d file(s).', 'nsol-form-builder' ),
                'fileSizeError'   => __( 'File size exceeds the maximum allowed size.', 'nsol-form-builder' ),
                'submitting'      => __( 'Submitting...', 'nsol-form-builder' ),
                'submit'          => __( 'Submit', 'nsol-form-builder' ),
                'genericError'    => __( 'An error occurred.', 'nsol-form-builder' ),
                'thisField'       => __( 'This field', 'nsol-form-builder' ),
                'isRequired'      => __( 'is required.', 'nsol-form-builder' ),
                'invalidEmail'    => __( 'Please enter a valid email address.', 'nsol-form-builder' ),
                /* translators: 1: Current step, 2: Total steps */
                'stepOf'          => __( 'Step %1$d of %2$d', 'nsol-form-builder' ),
            ),
        ) );
    }

    public function plugin_action_links( $links ) {
        $links[] = '<a href="' . admin_url( 'admin.php?page=nsol-form-builder' ) . '">' . esc_html__( 'Forms', 'nsol-form-builder' ) . '</a>';
        $links[] = '<a href="' . admin_url( 'admin.php?page=nsol-form-settings' ) . '">' . esc_html__( 'Settings', 'nsol-form-builder' ) . '</a>';
        return $links;
    }

    public function render_settings() {
        if ( isset( $_POST['nsol_form_settings_nonce'] ) && current_user_can( 'manage_options' ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nsol_form_settings_nonce'] ) ), 'nsol_form_save_settings' ) ) {
            $version = isset( $_POST['recaptcha_version'] ) ? sanitize_key( wp_unslash( $_POST['recaptcha_version'] ) ) : 'v2';
            update_option( 'nsol_form_recaptcha_site_key', sanitize_text_field( wp_unslash( $_POST['recaptcha_site_key'] ?? '' ) ) );

            // The secret is never printed back into the page, so a blank field means "keep the saved key".
            $new_secret = sanitize_text_field( wp_unslash( $_POST['recaptcha_secret_key'] ?? '' ) );
            if ( '' !== $new_secret ) {
                update_option( 'nsol_form_recaptcha_secret_key', $new_secret );
            } elseif ( ! empty( $_POST['recaptcha_secret_clear'] ) ) {
                update_option( 'nsol_form_recaptcha_secret_key', '' );
            }

            update_option( 'nsol_form_recaptcha_version', in_array( $version, array( 'v2', 'v3' ), true ) ? $version : 'v2' );
            update_option( 'nsol_form_default_from_name', str_replace( array( "\r", "\n" ), '', sanitize_text_field( wp_unslash( $_POST['default_from_name'] ?? '' ) ) ) );
            update_option( 'nsol_form_default_from_email', sanitize_email( wp_unslash( $_POST['default_from_email'] ?? '' ) ) );
            update_option( 'nsol_form_store_ip', empty( $_POST['store_ip'] ) ? '0' : '1' );
            echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved.', 'nsol-form-builder' ) . '</p></div>';
        }

        $recaptcha_site_key   = get_option( 'nsol_form_recaptcha_site_key', '' );
        $recaptcha_secret_set = '' !== get_option( 'nsol_form_recaptcha_secret_key', '' );
        $recaptcha_version    = get_option( 'nsol_form_recaptcha_version', 'v2' );
        $default_from_name    = get_option( 'nsol_form_default_from_name', get_bloginfo( 'name' ) );
        $default_from_email   = get_option( 'nsol_form_default_from_email', get_bloginfo( 'admin_email' ) );

        $store_ip = '0' !== get_option( 'nsol_form_store_ip', '1' );

        include NSOL_FORM_BUILDER_PATH . 'templates/admin/settings.php';
    }

    public function render_help() {
        include NSOL_FORM_BUILDER_PATH . 'templates/admin/help.php';
    }

    public function delete_form_entries( $post_id ) {
        if ( get_post_type( $post_id ) !== Post_Type::POST_TYPE ) {
            return;
        }
        Entries::delete_all_for_form( $post_id );
    }

    public static function activate() {
        require_once NSOL_FORM_BUILDER_PATH . 'includes/class-post-type.php';
        require_once NSOL_FORM_BUILDER_PATH . 'includes/class-entries.php';
        Post_Type::register();
        flush_rewrite_rules();
        Entries::create_table();
    }

    public static function deactivate() {
        flush_rewrite_rules();
    }
}
