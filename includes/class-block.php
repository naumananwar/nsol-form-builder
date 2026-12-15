<?php
namespace NSOL_Form_Builder;

defined( 'ABSPATH' ) || exit;

class Block {

    public static function init() {
        add_action( 'init', array( __CLASS__, 'register_block' ) );
    }

    public static function register_block() {
        if ( ! function_exists( 'register_block_type' ) ) {
            return;
        }

        wp_register_script(
            'nsol-form-block-editor',
            NSOL_FORM_BUILDER_URL . 'assets/js/block.js',
            array( 'wp-blocks', 'wp-components', 'wp-element', 'wp-editor', 'wp-i18n' ),
            NSOL_FORM_BUILDER_VERSION,
            true
        );

        wp_localize_script( 'nsol-form-block-editor', 'nsolFormBlock', array(
            'forms' => self::get_forms_for_block(),
            'i18n'  => array(
                'blockTitle'       => __( 'NSOL Form', 'nsol-form-builder' ),
                'blockDescription' => __( 'Display an NSOL Form Builder form.', 'nsol-form-builder' ),
                'selectForm'       => __( 'Select Form', 'nsol-form-builder' ),
                'noForms'          => __( 'No forms found. Create one first!', 'nsol-form-builder' ),
                'chooseForm'       => __( 'Choose a form to display', 'nsol-form-builder' ),
            ),
        ) );

        register_block_type( 'nsol/form-block', array(
            'editor_script'   => 'nsol-form-block-editor',
            'render_callback' => array( __CLASS__, 'render_block' ),
            'attributes'      => array(
                'formId'  => array(
                    'type'    => 'number',
                    'default' => 0,
                ),
                'className' => array(
                    'type'    => 'string',
                    'default' => '',
                ),
            ),
        ) );
    }

    public static function render_block( $attributes ) {
        $form_id = isset( $attributes['formId'] ) ? (int) $attributes['formId'] : 0;
        $class   = isset( $attributes['className'] ) ? sanitize_text_field( $attributes['className'] ) : '';

        if ( ! $form_id ) {
            return '<p>' . esc_html__( 'Select a form to display.', 'nsol-form-builder' ) . '</p>';
        }

        return Shortcode::render( array( 'id' => $form_id, 'class' => $class ) );
    }

    private static function get_forms_for_block() {
        $forms = Post_Type::get_forms();
        $options = array();
        foreach ( $forms as $form ) {
            $options[] = array(
                'label' => $form->post_title,
                'value' => $form->ID,
            );
        }
        return $options;
    }
}
