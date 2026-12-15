<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<div class="wrap nsol-form-builder-wrap">
    <h1><?php esc_html_e( 'Help & Documentation', 'nsol-form-builder' ); ?></h1>
    <hr class="wp-header-end" />

    <div class="nsol-help-sections">
        <div class="nsol-help-section">
            <h2><?php esc_html_e( 'Getting Started', 'nsol-form-builder' ); ?></h2>
            <ol>
                <li><?php esc_html_e( 'Go to NSOL Forms &rarr; Add New to create your first form.', 'nsol-form-builder' ); ?></li>
                <li><?php esc_html_e( 'Give your form a title and drag fields from the left panel into the preview area.', 'nsol-form-builder' ); ?></li>
                <li><?php esc_html_e( 'Click on any field to configure its settings (label, placeholder, required, etc.).', 'nsol-form-builder' ); ?></li>
                <li><?php esc_html_e( 'Use the Form Settings button to configure email notifications, restrictions, and more.', 'nsol-form-builder' ); ?></li>
                <li><?php esc_html_e( 'Save your form and copy the shortcode to display it on any page or post.', 'nsol-form-builder' ); ?></li>
            </ol>
        </div>

        <div class="nsol-help-section">
            <h2><?php esc_html_e( 'Displaying Forms', 'nsol-form-builder' ); ?></h2>
            <h3><?php esc_html_e( 'Shortcode', 'nsol-form-builder' ); ?></h3>
            <p><?php esc_html_e( 'Use the shortcode to display your form anywhere on your site:', 'nsol-form-builder' ); ?></p>
            <pre><code>[nsol_form id="123"]</code></pre>
            <p><?php esc_html_e( 'Replace 123 with your form ID.', 'nsol-form-builder' ); ?></p>

            <h3><?php esc_html_e( 'Gutenberg Block', 'nsol-form-builder' ); ?></h3>
            <p><?php esc_html_e( 'In the Block Editor, search for "NSOL Form" and select your form from the dropdown.', 'nsol-form-builder' ); ?></p>

            <h3><?php esc_html_e( 'Elementor Widget', 'nsol-form-builder' ); ?></h3>
            <p><?php esc_html_e( 'In Elementor, search for "NSOL Form" in the widgets panel and select your form.', 'nsol-form-builder' ); ?></p>

            <h3><?php esc_html_e( 'PHP Code', 'nsol-form-builder' ); ?></h3>
            <p><?php esc_html_e( 'You can also embed a form directly in your theme templates:', 'nsol-form-builder' ); ?></p>
            <pre><code>&lt;?php echo do_shortcode( '[nsol_form id="123"]' ); ?&gt;</code></pre>
        </div>

        <div class="nsol-help-section">
            <h2><?php esc_html_e( 'Smart Tags', 'nsol-form-builder' ); ?></h2>
            <p><?php esc_html_e( 'Smart tags can be used in email subject lines and notification settings:', 'nsol-form-builder' ); ?></p>
            <table class="widefat striped">
                <tr><th><?php esc_html_e( 'Tag', 'nsol-form-builder' ); ?></th><th><?php esc_html_e( 'Description', 'nsol-form-builder' ); ?></th></tr>
                <tr><td><code>{form_title}</code></td><td><?php esc_html_e( 'The form title', 'nsol-form-builder' ); ?></td></tr>
                <tr><td><code>{form_id}</code></td><td><?php esc_html_e( 'The form ID', 'nsol-form-builder' ); ?></td></tr>
                <tr><td><code>{entry_id}</code></td><td><?php esc_html_e( 'The entry ID', 'nsol-form-builder' ); ?></td></tr>
                <tr><td><code>{all_fields}</code></td><td><?php esc_html_e( 'All form fields in an HTML table', 'nsol-form-builder' ); ?></td></tr>
                <tr><td><code>{site_name}</code></td><td><?php esc_html_e( 'Your site name', 'nsol-form-builder' ); ?></td></tr>
                <tr><td><code>{site_url}</code></td><td><?php esc_html_e( 'Your site URL', 'nsol-form-builder' ); ?></td></tr>
                <tr><td><code>{admin_email}</code></td><td><?php esc_html_e( 'WordPress admin email', 'nsol-form-builder' ); ?></td></tr>
                <tr><td><code>{date}</code></td><td><?php esc_html_e( 'Current date', 'nsol-form-builder' ); ?></td></tr>
                <tr><td><code>{time}</code></td><td><?php esc_html_e( 'Current time', 'nsol-form-builder' ); ?></td></tr>
                <tr><td><code>{field_id}</code></td><td><?php esc_html_e( 'Value of any field (replace field_id with the actual field ID)', 'nsol-form-builder' ); ?></td></tr>
            </table>
        </div>

        <div class="nsol-help-section">
            <h2><?php esc_html_e( 'Available Hooks', 'nsol-form-builder' ); ?></h2>
            <p><?php esc_html_e( 'Developers can extend the plugin with these hooks:', 'nsol-form-builder' ); ?></p>
            <table class="widefat striped">
                <tr><th><?php esc_html_e( 'Hook', 'nsol-form-builder' ); ?></th><th><?php esc_html_e( 'Description', 'nsol-form-builder' ); ?></th></tr>
                <tr><td><code>nsol_form_submission_success</code></td><td><?php esc_html_e( 'Fires after a form submission is saved. Args: form_id, entry_id, fields_data', 'nsol-form-builder' ); ?></td></tr>
                <tr><td><code>nsol_form_before_render</code></td><td><?php esc_html_e( 'Fires before a form is rendered. Args: form_id', 'nsol-form-builder' ); ?></td></tr>
                <tr><td><code>nsol_form_field_html</code></td><td><?php esc_html_e( 'Filter the HTML of a rendered field. Args: html, field, form_id', 'nsol-form-builder' ); ?></td></tr>
                <tr><td><code>nsol_form_email_headers</code></td><td><?php esc_html_e( 'Filter email headers. Args: headers, form_id', 'nsol-form-builder' ); ?></td></tr>
            </table>
        </div>

        <div class="nsol-help-section">
            <h2><?php esc_html_e( 'FAQ', 'nsol-form-builder' ); ?></h2>

            <h4><?php esc_html_e( 'Can I use reCAPTCHA?', 'nsol-form-builder' ); ?></h4>
            <p><?php esc_html_e( 'Yes, go to NSOL Forms &rarr; Settings and enter your reCAPTCHA site and secret keys. Then enable reCAPTCHA in each form\'s settings.', 'nsol-form-builder' ); ?></p>

            <h4><?php esc_html_e( 'How do I limit the number of entries?', 'nsol-form-builder' ); ?></h4>
            <p><?php esc_html_e( 'Open your form in the builder, click Form Settings, go to the Restrictions tab, and set the entry limit.', 'nsol-form-builder' ); ?></p>

            <h4><?php esc_html_e( 'How do I schedule a form?', 'nsol-form-builder' ); ?></h4>
            <p><?php esc_html_e( 'In the Form Settings &rarr; Restrictions tab, set a start and end date/time for your form.', 'nsol-form-builder' ); ?></p>

            <h4><?php esc_html_e( 'How do I export entries?', 'nsol-form-builder' ); ?></h4>
            <p><?php esc_html_e( 'Go to NSOL Forms &rarr; Entries, select a form, and click the Export CSV or Export JSON button.', 'nsol-form-builder' ); ?></p>

            <h4><?php esc_html_e( 'Can I use this with WooCommerce?', 'nsol-form-builder' ); ?></h4>
            <p><?php esc_html_e( 'Yes, you can add forms to product pages using shortcodes, and use the contact/order form templates for lead generation.', 'nsol-form-builder' ); ?></p>
        </div>
    </div>

</div>
