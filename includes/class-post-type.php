<?php
namespace NSOL_Form_Builder;

defined( 'ABSPATH' ) || exit;

class Post_Type {

    const POST_TYPE = 'nsol_form';

    public static function register() {
        register_post_type( self::POST_TYPE, array(
            'labels'              => array(
                'name'               => __( 'NSOL Forms', 'nsol-form-builder' ),
                'singular_name'      => __( 'Form', 'nsol-form-builder' ),
                'add_new'            => __( 'Add New Form', 'nsol-form-builder' ),
                'add_new_item'       => __( 'Add New Form', 'nsol-form-builder' ),
                'edit_item'          => __( 'Edit Form', 'nsol-form-builder' ),
                'new_item'           => __( 'New Form', 'nsol-form-builder' ),
                'view_item'          => __( 'View Form', 'nsol-form-builder' ),
                'search_items'       => __( 'Search Forms', 'nsol-form-builder' ),
                'not_found'          => __( 'No forms found.', 'nsol-form-builder' ),
                'not_found_in_trash' => __( 'No forms found in Trash.', 'nsol-form-builder' ),
                'all_items'          => __( 'All Forms', 'nsol-form-builder' ),
                'menu_name'          => __( 'NSOL Forms', 'nsol-form-builder' ),
            ),
            'public'              => false,
            'show_ui'             => false,
            'show_in_menu'        => false,
            'show_in_nav_menus'   => false,
            'publicly_queryable'  => false,
            'exclude_from_search' => true,
            'query_var'           => true,
            'capability_type'     => 'post',
            'capabilities'        => array(
                'create_posts' => 'manage_options',
            ),
            'map_meta_cap'        => true,
            'hierarchical'        => false,
            'supports'            => array( 'title', 'author' ),
            'has_archive'         => false,
            'rewrite'             => false,
        ) );
    }

    public static function get_forms( $args = array() ) {
        $defaults = array(
            'post_type'      => self::POST_TYPE,
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'orderby'        => 'date',
            'order'          => 'DESC',
        );
        $args     = wp_parse_args( $args, $defaults );
        return get_posts( $args );
    }

    public static function get_form( $form_id ) {
        $post = get_post( (int) $form_id );
        if ( ! $post || $post->post_type !== self::POST_TYPE ) {
            return false;
        }
        return $post;
    }

    public static function get_fields( $form_id ) {
        $meta = get_post_meta( $form_id, '_nsol_form_fields', true );
        if ( ! $meta || ! is_array( $meta ) ) {
            return array();
        }
        return $meta;
    }

    public static function update_fields( $form_id, $fields ) {
        update_post_meta( $form_id, '_nsol_form_fields', $fields );
    }

    public static function get_settings( $form_id ) {
        $defaults = array(
            'submit_button_text'    => __( 'Submit', 'nsol-form-builder' ),
            'success_message'       => __( 'Thank you for your submission!', 'nsol-form-builder' ),
            'redirect_url'          => '',
            'form_layout'           => 'vertical',
            'form_class'            => '',
            'honeypot_enabled'      => true,
            'recaptcha_enabled'     => false,
            'limit_entries'         => 0,
            'schedule_start'        => '',
            'schedule_end'          => '',
            'require_login'         => false,
            'save_draft_enabled'    => false,
            'analytics_enabled'     => true,
        );
        $meta     = get_post_meta( $form_id, '_nsol_form_settings', true );
        if ( ! $meta || ! is_array( $meta ) ) {
            return $defaults;
        }
        return wp_parse_args( $meta, $defaults );
    }

    public static function update_settings( $form_id, $settings ) {
        update_post_meta( $form_id, '_nsol_form_settings', $settings );
    }

    public static function get_email_settings( $form_id ) {
        $defaults = array(
            'send_admin_email'     => true,
            'admin_email_to'       => get_bloginfo( 'admin_email' ),
            'admin_email_subject'  => __( 'New form submission: {form_title}', 'nsol-form-builder' ),
            'admin_email_template' => 'default',
            'send_user_email'      => false,
            'user_email_field'     => '',
            'user_email_subject'   => __( 'Thank you for your submission', 'nsol-form-builder' ),
            'user_email_template'  => 'default',
        );
        $meta     = get_post_meta( $form_id, '_nsol_form_email', true );
        if ( ! $meta || ! is_array( $meta ) ) {
            return $defaults;
        }
        return wp_parse_args( $meta, $defaults );
    }

    public static function update_email_settings( $form_id, $settings ) {
        update_post_meta( $form_id, '_nsol_form_email', $settings );
    }

    public static function duplicate( $form_id ) {
        $form = self::get_form( $form_id );
        if ( ! $form ) {
            return false;
        }

        $new_id = wp_insert_post( array(
            'post_title'  => $form->post_title . ' (' . __( 'Copy', 'nsol-form-builder' ) . ')',
            'post_type'   => self::POST_TYPE,
            'post_status' => 'publish',
        ) );

        if ( is_wp_error( $new_id ) ) {
            return false;
        }

        update_post_meta( $new_id, '_nsol_form_fields', self::get_fields( $form_id ) );
        update_post_meta( $new_id, '_nsol_form_settings', self::get_settings( $form_id ) );
        update_post_meta( $new_id, '_nsol_form_email', self::get_email_settings( $form_id ) );

        return $new_id;
    }
}
