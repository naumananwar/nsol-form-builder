<?php
namespace NSOL_Form_Builder;

defined( 'ABSPATH' ) || exit;

class Elementor {

    private static $instance = null;

    public static function init() {
        if ( is_null( self::$instance ) ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action( 'elementor/widgets/register', array( $this, 'register_widget' ) );
        add_action( 'elementor/elements/categories_registered', array( $this, 'register_category' ) );
    }

    public function register_category( $elements_manager ) {
        $elements_manager->add_category(
            'nsol-form-builder',
            array(
                'title' => __( 'NSOL Forms', 'nsol-form-builder' ),
                'icon'  => 'fa fa-feedback',
            )
        );
    }

    public function register_widget( $widgets_manager ) {
        if ( class_exists( '\Elementor\Widget_Base' ) ) {
            $widgets_manager->register( new Elementor_Widget() );
        }
    }
}

if ( defined( 'ELEMENTOR_VERSION' ) ) {

    class Elementor_Widget extends \Elementor\Widget_Base {

        public function get_name() {
            return 'nsol_form_builder';
        }

        public function get_title() {
            return __( 'NSOL Form', 'nsol-form-builder' );
        }

        public function get_icon() {
            return 'eicon-form-horizontal';
        }

        public function get_categories() {
            return array( 'nsol-form-builder' );
        }

        public function get_keywords() {
            return array( 'form', 'contact', 'nsol', 'builder' );
        }

        protected function register_controls() {
            $this->start_controls_section(
                'content_section',
                array(
                    'label' => __( 'Form', 'nsol-form-builder' ),
                    'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
                )
            );

            $forms = Post_Type::get_forms();
            $options = array( 0 => __( 'Select a form...', 'nsol-form-builder' ) );
            foreach ( $forms as $form ) {
                $options[ $form->ID ] = $form->post_title;
            }

            $this->add_control(
                'form_id',
                array(
                    'label'   => __( 'Select Form', 'nsol-form-builder' ),
                    'type'    => \Elementor\Controls_Manager::SELECT,
                    'options' => $options,
                    'default' => 0,
                )
            );

            $this->end_controls_section();
        }

        protected function render() {
            $settings = $this->get_settings_for_display();
            $form_id  = (int) ( $settings['form_id'] ?? 0 );

            if ( $form_id ) {
                echo Shortcode::render( array( 'id' => $form_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            } else {
                echo '<p>' . esc_html__( 'Please select a form.', 'nsol-form-builder' ) . '</p>';
            }
        }
    }

    Elementor::init();
}
