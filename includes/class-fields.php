<?php
namespace NSOL_Form_Builder;

defined( 'ABSPATH' ) || exit;

class Fields {

    public static function get_field_types() {
        return array(
            'text'        => array(
                'label'    => __( 'Single Line Text', 'nsol-form-builder' ),
                'icon'     => 'dashicons-editor-textcolor',
                'category' => 'standard',
            ),
            'email'       => array(
                'label'    => __( 'Email', 'nsol-form-builder' ),
                'icon'     => 'dashicons-email',
                'category' => 'standard',
            ),
            'number'      => array(
                'label'    => __( 'Number', 'nsol-form-builder' ),
                'icon'     => 'dashicons-editor-ol',
                'category' => 'standard',
            ),
            'phone'       => array(
                'label'    => __( 'Phone', 'nsol-form-builder' ),
                'icon'     => 'dashicons-phone',
                'category' => 'standard',
            ),
            'url'         => array(
                'label'    => __( 'URL', 'nsol-form-builder' ),
                'icon'     => 'dashicons-admin-links',
                'category' => 'standard',
            ),
            'textarea'    => array(
                'label'    => __( 'Paragraph Text', 'nsol-form-builder' ),
                'icon'     => 'dashicons-editor-paragraph',
                'category' => 'standard',
            ),
            'select'      => array(
                'label'    => __( 'Dropdown', 'nsol-form-builder' ),
                'icon'     => 'dashicons-menu',
                'category' => 'choice',
            ),
            'radio'       => array(
                'label'    => __( 'Radio Buttons', 'nsol-form-builder' ),
                'icon'     => 'dashicons-marker',
                'category' => 'choice',
            ),
            'checkbox'    => array(
                'label'    => __( 'Checkboxes', 'nsol-form-builder' ),
                'icon'     => 'dashicons-yes',
                'category' => 'choice',
            ),
            'multiselect' => array(
                'label'    => __( 'Multi-Select', 'nsol-form-builder' ),
                'icon'     => 'dashicons-editor-justify',
                'category' => 'choice',
            ),
            'date'        => array(
                'label'    => __( 'Date', 'nsol-form-builder' ),
                'icon'     => 'dashicons-calendar',
                'category' => 'advanced',
            ),
            'time'        => array(
                'label'    => __( 'Time', 'nsol-form-builder' ),
                'icon'     => 'dashicons-clock',
                'category' => 'advanced',
            ),
            'file'        => array(
                'label'    => __( 'File Upload', 'nsol-form-builder' ),
                'icon'     => 'dashicons-upload',
                'category' => 'advanced',
            ),
            'rating'      => array(
                'label'    => __( 'Rating', 'nsol-form-builder' ),
                'icon'     => 'dashicons-star-filled',
                'category' => 'advanced',
            ),
            'likert'      => array(
                'label'    => __( 'Likert Scale', 'nsol-form-builder' ),
                'icon'     => 'dashicons-grid-view',
                'category' => 'advanced',
            ),
            'nps'         => array(
                'label'    => __( 'NPS Score', 'nsol-form-builder' ),
                'icon'     => 'dashicons-chart-bar',
                'category' => 'advanced',
            ),
            'signature'   => array(
                'label'    => __( 'Signature', 'nsol-form-builder' ),
                'icon'     => 'dashicons-edit',
                'category' => 'advanced',
            ),
            'html'        => array(
                'label'    => __( 'HTML Content', 'nsol-form-builder' ),
                'icon'     => 'dashicons-editor-code',
                'category' => 'layout',
            ),
            'divider'     => array(
                'label'    => __( 'Divider', 'nsol-form-builder' ),
                'icon'     => 'dashicons-minus',
                'category' => 'layout',
            ),
            'page_break'  => array(
                'label'    => __( 'Page Break', 'nsol-form-builder' ),
                'icon'     => 'dashicons-admin-page',
                'category' => 'layout',
            ),
            'heading'     => array(
                'label'    => __( 'Heading', 'nsol-form-builder' ),
                'icon'     => 'dashicons-heading',
                'category' => 'layout',
            ),
            'paragraph'   => array(
                'label'    => __( 'Paragraph', 'nsol-form-builder' ),
                'icon'     => 'dashicons-editor-paragraph',
                'category' => 'layout',
            ),
            'hidden'      => array(
                'label'    => __( 'Hidden Field', 'nsol-form-builder' ),
                'icon'     => 'dashicons-hidden',
                'category' => 'advanced',
            ),
            'captcha'     => array(
                'label'    => __( 'Math CAPTCHA', 'nsol-form-builder' ),
                'icon'     => 'dashicons-admin-network',
                'category' => 'advanced',
            ),
        );
    }

    public static function get_default_field( $type ) {
        $types = self::get_field_types();
        if ( ! isset( $types[ $type ] ) ) {
            return false;
        }

        $base = array(
            'id'        => uniqid( 'field_', true ),
            'type'      => $type,
            'label'     => $types[ $type ]['label'],
            'required'  => false,
            'css_class' => '',
            'condition' => array(
                'enabled'    => false,
                'field_id'   => '',
                'operator'   => 'is',
                'value'      => '',
            ),
        );

        $defaults_by_type = array(
            'text'        => array( 'placeholder' => '', 'default_value' => '', 'maxlength' => '', 'input_mask' => '' ),
            'email'       => array( 'placeholder' => '', 'default_value' => '', 'confirmation' => false ),
            'number'      => array( 'placeholder' => '', 'default_value' => '', 'min' => '', 'max' => '', 'step' => '' ),
            'phone'       => array( 'placeholder' => '', 'default_value' => '' ),
            'url'         => array( 'placeholder' => '', 'default_value' => '' ),
            'textarea'    => array( 'placeholder' => '', 'default_value' => '', 'rows' => 4, 'maxlength' => '' ),
            'select'      => array( 'options' => array( 'Option 1', 'Option 2', 'Option 3' ), 'placeholder' => '' ),
            'radio'       => array( 'options' => array( 'Option 1', 'Option 2', 'Option 3' ), 'layout' => 'vertical' ),
            'checkbox'    => array( 'options' => array( 'Option 1', 'Option 2', 'Option 3' ), 'layout' => 'vertical' ),
            'multiselect' => array( 'options' => array( 'Option 1', 'Option 2', 'Option 3' ) ),
            'date'        => array( 'placeholder' => '', 'min_date' => '', 'max_date' => '', 'date_format' => 'Y-m-d' ),
            'time'        => array( 'placeholder' => '', 'interval' => 30, 'format_24' => false ),
            'file'        => array( 'max_size' => 2, 'allowed_types' => 'jpg,jpeg,png,pdf,doc,docx', 'max_files' => 1 ),
            'rating'      => array( 'max_stars' => 5, 'icon' => 'star' ),
            'likert'      => array( 'rows' => array( 'Row 1', 'Row 2', 'Row 3' ), 'columns' => array( 'Strongly Disagree', 'Disagree', 'Neutral', 'Agree', 'Strongly Agree' ) ),
            'nps'         => array( 'scale_from' => 0, 'scale_to' => 10, 'low_label' => 'Not Likely', 'high_label' => 'Extremely Likely' ),
            'signature'   => array( 'width' => 400, 'height' => 150, 'background_color' => '#ffffff' ),
            'html'        => array( 'content' => '<div class="nsol-html-content">' . __( 'Your HTML content here.', 'nsol-form-builder' ) . '</div>' ),
            'divider'     => array( 'style' => 'solid', 'color' => '#dddddd' ),
            'page_break'  => array( 'prev_button' => __( 'Previous', 'nsol-form-builder' ), 'next_button' => __( 'Next', 'nsol-form-builder' ) ),
            'heading'     => array( 'heading_tag' => 'h3', 'content' => __( 'Section Heading', 'nsol-form-builder' ) ),
            'paragraph'   => array( 'content' => __( 'This is a descriptive paragraph for your form.', 'nsol-form-builder' ) ),
            'hidden'      => array( 'default_value' => '' ),
            'captcha'     => array(),
        );

        return array_merge( $base, $defaults_by_type[ $type ] ?? array() );
    }

    public static function get_categories() {
        return array(
            'standard' => __( 'Standard Fields', 'nsol-form-builder' ),
            'choice'   => __( 'Choice Fields', 'nsol-form-builder' ),
            'advanced' => __( 'Advanced Fields', 'nsol-form-builder' ),
            'layout'   => __( 'Layout Fields', 'nsol-form-builder' ),
        );
    }

    public static function sanitize_field_value( $field, $value ) {
        $type = $field['type'] ?? 'text';

        switch ( $type ) {
            case 'email':
                return sanitize_email( $value );
            case 'url':
                return esc_url_raw( $value );
            case 'number':
                return is_numeric( $value ) ? $value : '';
            case 'textarea':
            case 'html':
            case 'paragraph':
                return sanitize_textarea_field( $value );
            case 'checkbox':
                if ( is_array( $value ) ) {
                    return array_map( 'sanitize_text_field', $value );
                }
                return $value;
            case 'file':
                return is_array( $value ) ? array_map( 'sanitize_text_field', $value ) : sanitize_text_field( $value );
            default:
                if ( is_array( $value ) ) {
                    return array_map( 'sanitize_text_field', $value );
                }
                return sanitize_text_field( $value );
        }
    }
}
