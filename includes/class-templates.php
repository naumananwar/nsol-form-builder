<?php
namespace NSOL_Form_Builder;

defined( 'ABSPATH' ) || exit;

class Templates {

    public static function get_templates() {
        return array(
            'contact' => array(
                'name'        => __( 'Contact Form', 'nsol-form-builder' ),
                'description' => __( 'Simple contact form with name, email, subject, and message.', 'nsol-form-builder' ),
                'category'    => 'business',
            ),
            'newsletter' => array(
                'name'        => __( 'Newsletter Signup', 'nsol-form-builder' ),
                'description' => __( 'Email subscription form for newsletter signups.', 'nsol-form-builder' ),
                'category'    => 'marketing',
            ),
            'registration' => array(
                'name'        => __( 'Registration Form', 'nsol-form-builder' ),
                'description' => __( 'User registration with name, email, password, and preferences.', 'nsol-form-builder' ),
                'category'    => 'business',
            ),
            'booking' => array(
                'name'        => __( 'Appointment Booking', 'nsol-form-builder' ),
                'description' => __( 'Book appointments with date, time, and service selection.', 'nsol-form-builder' ),
                'category'    => 'business',
            ),
            'survey' => array(
                'name'        => __( 'Customer Survey', 'nsol-form-builder' ),
                'description' => __( 'Collect customer feedback with ratings and open-ended questions.', 'nsol-form-builder' ),
                'category'    => 'feedback',
            ),
            'quote_request' => array(
                'name'        => __( 'Quote Request', 'nsol-form-builder' ),
                'description' => __( 'Request a quote with project details and contact information.', 'nsol-form-builder' ),
                'category'    => 'business',
            ),
            'job_application' => array(
                'name'        => __( 'Job Application', 'nsol-form-builder' ),
                'description' => __( 'Job application with personal info, resume upload, and cover letter.', 'nsol-form-builder' ),
                'category'    => 'hr',
            ),
            'event_rsvp' => array(
                'name'        => __( 'Event RSVP', 'nsol-form-builder' ),
                'description' => __( 'RSVP form with guest count, dietary preferences, and message.', 'nsol-form-builder' ),
                'category'    => 'events',
            ),
            'feedback' => array(
                'name'        => __( 'Feedback Form', 'nsol-form-builder' ),
                'description' => __( 'Quick feedback form with rating and comments.', 'nsol-form-builder' ),
                'category'    => 'feedback',
            ),
            'donation' => array(
                'name'        => __( 'Donation Form', 'nsol-form-builder' ),
                'description' => __( 'Donation form with amount selection and payment details.', 'nsol-form-builder' ),
                'category'    => 'nonprofit',
            ),
            'support_ticket' => array(
                'name'        => __( 'Support Ticket', 'nsol-form-builder' ),
                'description' => __( 'Support ticket form with priority, department, and description.', 'nsol-form-builder' ),
                'category'    => 'business',
            ),
            'order_form' => array(
                'name'        => __( 'Order Form', 'nsol-form-builder' ),
                'description' => __( 'Product order form with quantity, options, and contact details.', 'nsol-form-builder' ),
                'category'    => 'ecommerce',
            ),
            'quiz' => array(
                'name'        => __( 'Quiz / Assessment', 'nsol-form-builder' ),
                'description' => __( 'Multi-choice quiz with scoring logic.', 'nsol-form-builder' ),
                'category'    => 'education',
            ),
            'volunteer_signup' => array(
                'name'        => __( 'Volunteer Signup', 'nsol-form-builder' ),
                'description' => __( 'Volunteer registration with availability and skills selection.', 'nsol-form-builder' ),
                'category'    => 'nonprofit',
            ),
            'waitlist' => array(
                'name'        => __( 'Waitlist Signup', 'nsol-form-builder' ),
                'description' => __( 'Join a waitlist with name, email, and preferences.', 'nsol-form-builder' ),
                'category'    => 'business',
            ),
        );
    }

    public static function get_categories() {
        return array(
            'business'  => __( 'Business', 'nsol-form-builder' ),
            'marketing' => __( 'Marketing', 'nsol-form-builder' ),
            'feedback'  => __( 'Feedback', 'nsol-form-builder' ),
            'events'    => __( 'Events', 'nsol-form-builder' ),
            'hr'        => __( 'HR', 'nsol-form-builder' ),
            'education' => __( 'Education', 'nsol-form-builder' ),
            'ecommerce' => __( 'E-Commerce', 'nsol-form-builder' ),
            'nonprofit' => __( 'Non-Profit', 'nsol-form-builder' ),
        );
    }

    public static function get_template_fields( $template_slug ) {
        $templates = array(
            'contact' => array(
                array(
                    'id'      => uniqid( 'field_', true ),
                    'type'    => 'text',
                    'label'   => __( 'Your Name', 'nsol-form-builder' ),
                    'required' => true,
                    'placeholder' => 'John Doe',
                ),
                array(
                    'id'      => uniqid( 'field_', true ),
                    'type'    => 'email',
                    'label'   => __( 'Your Email', 'nsol-form-builder' ),
                    'required' => true,
                    'placeholder' => 'john@example.com',
                ),
                array(
                    'id'      => uniqid( 'field_', true ),
                    'type'    => 'text',
                    'label'   => __( 'Subject', 'nsol-form-builder' ),
                    'required' => true,
                    'placeholder' => 'How can we help?',
                ),
                array(
                    'id'      => uniqid( 'field_', true ),
                    'type'    => 'textarea',
                    'label'   => __( 'Message', 'nsol-form-builder' ),
                    'required' => true,
                    'placeholder' => 'Write your message here...',
                    'rows'    => 5,
                ),
            ),
            'newsletter' => array(
                array(
                    'id'      => uniqid( 'field_', true ),
                    'type'    => 'text',
                    'label'   => __( 'First Name', 'nsol-form-builder' ),
                    'required' => true,
                ),
                array(
                    'id'      => uniqid( 'field_', true ),
                    'type'    => 'email',
                    'label'   => __( 'Email Address', 'nsol-form-builder' ),
                    'required' => true,
                ),
                array(
                    'id'      => uniqid( 'field_', true ),
                    'type'    => 'select',
                    'label'   => __( 'Frequency', 'nsol-form-builder' ),
                    'options' => array( 'Weekly', 'Monthly', 'Quarterly' ),
                ),
            ),
            'registration' => array(
                array(
                    'id'      => uniqid( 'field_', true ),
                    'type'    => 'text',
                    'label'   => __( 'Full Name', 'nsol-form-builder' ),
                    'required' => true,
                ),
                array(
                    'id'      => uniqid( 'field_', true ),
                    'type'    => 'email',
                    'label'   => __( 'Email Address', 'nsol-form-builder' ),
                    'required' => true,
                ),
                array(
                    'id'      => uniqid( 'field_', true ),
                    'type'    => 'text',
                    'label'   => __( 'Phone Number', 'nsol-form-builder' ),
                ),
                array(
                    'id'      => uniqid( 'field_', true ),
                    'type'    => 'checkbox',
                    'label'   => __( 'Interests', 'nsol-form-builder' ),
                    'options' => array( 'News', 'Events', 'Updates', 'Offers' ),
                ),
            ),
            'booking' => array(
                array(
                    'id'      => uniqid( 'field_', true ),
                    'type'    => 'text',
                    'label'   => __( 'Your Name', 'nsol-form-builder' ),
                    'required' => true,
                ),
                array(
                    'id'      => uniqid( 'field_', true ),
                    'type'    => 'email',
                    'label'   => __( 'Email', 'nsol-form-builder' ),
                    'required' => true,
                ),
                array(
                    'id'      => uniqid( 'field_', true ),
                    'type'    => 'date',
                    'label'   => __( 'Preferred Date', 'nsol-form-builder' ),
                    'required' => true,
                ),
                array(
                    'id'      => uniqid( 'field_', true ),
                    'type'    => 'time',
                    'label'   => __( 'Preferred Time', 'nsol-form-builder' ),
                    'required' => true,
                ),
                array(
                    'id'      => uniqid( 'field_', true ),
                    'type'    => 'select',
                    'label'   => __( 'Service', 'nsol-form-builder' ),
                    'options' => array( 'Consultation', 'Support', 'Training', 'Other' ),
                    'required' => true,
                ),
                array(
                    'id'      => uniqid( 'field_', true ),
                    'type'    => 'textarea',
                    'label'   => __( 'Additional Notes', 'nsol-form-builder' ),
                    'rows'    => 4,
                ),
            ),
            'survey' => array(
                array(
                    'id'      => uniqid( 'field_', true ),
                    'type'    => 'rating',
                    'label'   => __( 'Overall Satisfaction', 'nsol-form-builder' ),
                    'required' => true,
                    'max_stars' => 5,
                ),
                array(
                    'id'      => uniqid( 'field_', true ),
                    'type'    => 'radio',
                    'label'   => __( 'How did you hear about us?', 'nsol-form-builder' ),
                    'options' => array( 'Social Media', 'Friend', 'Search Engine', 'Advertisement', 'Other' ),
                ),
                array(
                    'id'      => uniqid( 'field_', true ),
                    'type'    => 'checkbox',
                    'label'   => __( 'Which services did you use?', 'nsol-form-builder' ),
                    'options' => array( 'Web', 'Mobile', 'Email', 'Phone', 'In-Person' ),
                ),
                array(
                    'id'      => uniqid( 'field_', true ),
                    'type'    => 'textarea',
                    'label'   => __( 'Additional Comments', 'nsol-form-builder' ),
                    'rows'    => 4,
                ),
            ),
            'feedback' => array(
                array(
                    'id'      => uniqid( 'field_', true ),
                    'type'    => 'rating',
                    'label'   => __( 'Rate your experience', 'nsol-form-builder' ),
                    'required' => true,
                    'max_stars' => 5,
                ),
                array(
                    'id'      => uniqid( 'field_', true ),
                    'type'    => 'radio',
                    'label'   => __( 'Would you recommend us?', 'nsol-form-builder' ),
                    'options' => array( 'Yes', 'No', 'Maybe' ),
                    'required' => true,
                ),
                array(
                    'id'      => uniqid( 'field_', true ),
                    'type'    => 'textarea',
                    'label'   => __( 'Tell us more', 'nsol-form-builder' ),
                    'rows'    => 4,
                ),
            ),
            'quote_request' => array(
                array(
                    'id'      => uniqid( 'field_', true ),
                    'type'    => 'text',
                    'label'   => __( 'Company Name', 'nsol-form-builder' ),
                    'required' => true,
                ),
                array(
                    'id'      => uniqid( 'field_', true ),
                    'type'    => 'text',
                    'label'   => __( 'Contact Person', 'nsol-form-builder' ),
                    'required' => true,
                ),
                array(
                    'id'      => uniqid( 'field_', true ),
                    'type'    => 'email',
                    'label'   => __( 'Email Address', 'nsol-form-builder' ),
                    'required' => true,
                ),
                array(
                    'id'      => uniqid( 'field_', true ),
                    'type'    => 'text',
                    'label'   => __( 'Phone', 'nsol-form-builder' ),
                ),
                array(
                    'id'      => uniqid( 'field_', true ),
                    'type'    => 'select',
                    'label'   => __( 'Project Type', 'nsol-form-builder' ),
                    'options' => array( 'Web Development', 'Design', 'Marketing', 'Consulting', 'Other' ),
                    'required' => true,
                ),
                array(
                    'id'      => uniqid( 'field_', true ),
                    'type'    => 'textarea',
                    'label'   => __( 'Project Details', 'nsol-form-builder' ),
                    'required' => true,
                    'rows'    => 6,
                ),
            ),
            'job_application' => array(
                array(
                    'id'      => uniqid( 'field_', true ),
                    'type'    => 'text',
                    'label'   => __( 'Full Name', 'nsol-form-builder' ),
                    'required' => true,
                ),
                array(
                    'id'      => uniqid( 'field_', true ),
                    'type'    => 'email',
                    'label'   => __( 'Email Address', 'nsol-form-builder' ),
                    'required' => true,
                ),
                array(
                    'id'      => uniqid( 'field_', true ),
                    'type'    => 'phone',
                    'label'   => __( 'Phone Number', 'nsol-form-builder' ),
                ),
                array(
                    'id'      => uniqid( 'field_', true ),
                    'type'    => 'file',
                    'label'   => __( 'Upload Resume', 'nsol-form-builder' ),
                    'max_size' => 5,
                    'allowed_types' => 'pdf,doc,docx',
                    'required' => true,
                ),
                array(
                    'id'      => uniqid( 'field_', true ),
                    'type'    => 'textarea',
                    'label'   => __( 'Cover Letter', 'nsol-form-builder' ),
                    'rows'    => 6,
                ),
                array(
                    'id'      => uniqid( 'field_', true ),
                    'type'    => 'select',
                    'label'   => __( 'How did you hear about this position?', 'nsol-form-builder' ),
                    'options' => array( 'LinkedIn', 'Indeed', 'Company Website', 'Referral', 'Other' ),
                ),
            ),
            'event_rsvp' => array(
                array(
                    'id'      => uniqid( 'field_', true ),
                    'type'    => 'text',
                    'label'   => __( 'Your Name', 'nsol-form-builder' ),
                    'required' => true,
                ),
                array(
                    'id'      => uniqid( 'field_', true ),
                    'type'    => 'email',
                    'label'   => __( 'Email', 'nsol-form-builder' ),
                    'required' => true,
                ),
                array(
                    'id'      => uniqid( 'field_', true ),
                    'type'    => 'radio',
                    'label'   => __( 'Will you attend?', 'nsol-form-builder' ),
                    'options' => array( 'Yes, I will attend', 'No, I cannot attend', 'Maybe' ),
                    'required' => true,
                ),
                array(
                    'id'      => uniqid( 'field_', true ),
                    'type'    => 'number',
                    'label'   => __( 'Number of Guests', 'nsol-form-builder' ),
                    'min'     => 1,
                    'max'     => 10,
                ),
                array(
                    'id'      => uniqid( 'field_', true ),
                    'type'    => 'textarea',
                    'label'   => __( 'Dietary Requirements', 'nsol-form-builder' ),
                    'rows'    => 3,
                ),
            ),
            'donation' => array(
                array(
                    'id'      => uniqid( 'field_', true ),
                    'type'    => 'text',
                    'label'   => __( 'Full Name', 'nsol-form-builder' ),
                    'required' => true,
                ),
                array(
                    'id'      => uniqid( 'field_', true ),
                    'type'    => 'email',
                    'label'   => __( 'Email', 'nsol-form-builder' ),
                    'required' => true,
                ),
                array(
                    'id'      => uniqid( 'field_', true ),
                    'type'    => 'radio',
                    'label'   => __( 'Donation Amount', 'nsol-form-builder' ),
                    'options' => array( '$10', '$25', '$50', '$100', 'Other' ),
                    'required' => true,
                ),
                array(
                    'id'      => uniqid( 'field_', true ),
                    'type'    => 'checkbox',
                    'label'   => __( 'I would like to receive updates', 'nsol-form-builder' ),
                    'options' => array( 'Send me email updates' ),
                ),
            ),
        );

        return $templates[ $template_slug ] ?? array();
    }

    public static function render_page() {
        $action = isset( $_GET['template_action'] ) ? sanitize_key( wp_unslash( $_GET['template_action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

        if ( 'preview' === $action && ! empty( $_GET['template'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            $slug       = sanitize_key( wp_unslash( $_GET['template'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            $templates  = self::get_templates();
            $template   = $templates[ $slug ] ?? null;
            if ( ! $template ) {
                echo '<div class="notice notice-error"><p>' . esc_html__( 'Template not found.', 'nsol-form-builder' ) . '</p></div>';
                return;
            }
            $fields     = self::get_template_fields( $slug );
            $categories = self::get_categories();
            include NSOL_FORM_BUILDER_PATH . 'templates/admin/template-preview.php';
            return;
        }

        $templates   = self::get_templates();
        $categories  = self::get_categories();
        include NSOL_FORM_BUILDER_PATH . 'templates/admin/templates.php';
    }
}
