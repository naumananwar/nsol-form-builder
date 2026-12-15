<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<?php // phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound ?>
<div class="wrap nsol-form-builder-wrap" id="nsol-form-builder-app">
    <h1>
        <?php echo $form ? esc_html__( 'Edit Form', 'nsol-form-builder' ) : esc_html__( 'Add New Form', 'nsol-form-builder' ); ?>
        <span class="nsol-form-id-badge" id="nsol-form-id-badge" style="<?php echo $form ? '' : 'display:none;'; ?>">
            #<?php echo $form ? (int) $form->ID : '0'; ?>
        </span>
    </h1>

    <div class="nsol-builder-container">
        <div class="nsol-builder-toolbar">
            <label class="screen-reader-text" for="nsol-form-title"><?php esc_html_e( 'Form title', 'nsol-form-builder' ); ?></label>
            <input type="text" id="nsol-form-title" value="<?php echo $form ? esc_attr( $form->post_title ) : ''; ?>" placeholder="<?php esc_attr_e( 'Name your form…', 'nsol-form-builder' ); ?>" class="nsol-form-title-input" />

            <span class="nsol-shortcode-hint" style="<?php echo $form ? '' : 'display:none;'; ?>">
                <code>[nsol_form id="<?php echo $form ? (int) $form->ID : 0; ?>"]</code>
                <button type="button" class="button button-small nsol-copy-shortcode" data-shortcode='[nsol_form id="<?php echo $form ? (int) $form->ID : 0; ?>"]'><?php esc_html_e( 'Copy', 'nsol-form-builder' ); ?></button>
            </span>

            <span class="nsol-toolbar-spacer"></span>
            <span id="nsol-save-status" class="nsol-save-status" role="status" aria-live="polite"></span>
            <span class="spinner" id="nsol-save-spinner"></span>

            <button type="button" class="button" id="nsol-toggle-settings"><span class="dashicons dashicons-admin-generic"></span> <?php esc_html_e( 'Form Settings', 'nsol-form-builder' ); ?></button>
            <button type="button" class="button" id="nsol-import-form-btn" title="<?php esc_attr_e( 'Import a form from a JSON file', 'nsol-form-builder' ); ?>"><span class="dashicons dashicons-upload"></span> <?php esc_html_e( 'Import', 'nsol-form-builder' ); ?></button>
            <button type="button" class="button" id="nsol-export-form-btn" title="<?php esc_attr_e( 'Download this form as a JSON file', 'nsol-form-builder' ); ?>"><span class="dashicons dashicons-download"></span> <?php esc_html_e( 'Export', 'nsol-form-builder' ); ?></button>
            <button type="button" class="button button-primary" id="nsol-save-form" title="<?php esc_attr_e( 'Save (Ctrl/Cmd + S)', 'nsol-form-builder' ); ?>"><span class="dashicons dashicons-yes"></span> <?php esc_html_e( 'Save Form', 'nsol-form-builder' ); ?></button>
        </div>

        <div class="nsol-builder-layout">
            <div class="nsol-fields-panel">
                <h3><?php esc_html_e( 'Add Fields', 'nsol-form-builder' ); ?></h3>
                <p class="nsol-panel-hint"><?php esc_html_e( 'Click a field to add it, or drag it into place.', 'nsol-form-builder' ); ?></p>
                <input type="search" id="nsol-field-search" class="nsol-field-search" placeholder="<?php esc_attr_e( 'Search fields…', 'nsol-form-builder' ); ?>" aria-label="<?php esc_attr_e( 'Search fields', 'nsol-form-builder' ); ?>" />
                <div class="nsol-field-categories">
                    <?php $nsol_categories = \NSOL_Form_Builder\Fields::get_categories(); ?>
                    <?php $nsol_field_types = \NSOL_Form_Builder\Fields::get_field_types(); ?>
                    <?php foreach ( $nsol_categories as $nsol_cat_key => $nsol_cat_label ) : ?>
                        <div class="nsol-field-category">
                            <h4 class="nsol-category-title"><?php echo esc_html( $nsol_cat_label ); ?></h4>
                            <div class="nsol-category-fields">
                                <?php foreach ( $nsol_field_types as $type => $nsol_field_info ) : ?>
                                    <?php if ( $nsol_field_info['category'] !== $nsol_cat_key ) continue; ?>
                                    <button type="button" class="nsol-draggable-field" data-field-type="<?php echo esc_attr( $type ); ?>">
                                        <span class="dashicons <?php echo esc_attr( $nsol_field_info['icon'] ); ?>"></span>
                                        <span class="nsol-field-label"><?php echo esc_html( $nsol_field_info['label'] ); ?></span>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="nsol-form-preview">
                <h3><?php esc_html_e( 'Form Preview', 'nsol-form-builder' ); ?></h3>
                <div class="nsol-form-preview-area" id="nsol-form-preview-area">
                    <div class="nsol-empty-preview">
                        <span class="dashicons dashicons-arrow-left-alt"></span>
                        <p><?php esc_html_e( 'Click or drag a field from the left to start your form.', 'nsol-form-builder' ); ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="nsol-builder-modals">
        <div class="nsol-modal-overlay" id="nsol-field-settings-modal">
            <div class="nsol-modal" role="dialog" aria-modal="true">
                <div class="nsol-modal-header">
                    <h3><?php esc_html_e( 'Field Settings', 'nsol-form-builder' ); ?></h3>
                    <button type="button" class="nsol-modal-close">&times;</button>
                </div>
                <div class="nsol-modal-body" id="nsol-field-settings-body">
                </div>
                <div class="nsol-modal-footer">
                    <button type="button" class="button" id="nsol-modal-close-btn"><?php esc_html_e( 'Cancel', 'nsol-form-builder' ); ?></button>
                    <button type="button" class="button button-primary" id="nsol-modal-save-btn"><?php esc_html_e( 'Apply', 'nsol-form-builder' ); ?></button>
                </div>
            </div>
        </div>

        <div class="nsol-modal-overlay" id="nsol-form-settings-modal">
            <div class="nsol-modal nsol-modal-lg" role="dialog" aria-modal="true">
                <div class="nsol-modal-header">
                    <h3><?php esc_html_e( 'Form Settings', 'nsol-form-builder' ); ?></h3>
                    <button type="button" class="nsol-modal-close">&times;</button>
                </div>
                <div class="nsol-modal-body">
                    <div class="nsol-settings-tabs">
                        <div class="nsol-settings-tab-nav">
                            <a href="#" class="active" data-tab="general"><?php esc_html_e( 'General', 'nsol-form-builder' ); ?></a>
                            <a href="#" data-tab="email"><?php esc_html_e( 'Email', 'nsol-form-builder' ); ?></a>
                            <a href="#" data-tab="restrictions"><?php esc_html_e( 'Restrictions', 'nsol-form-builder' ); ?></a>
                        </div>
                        <div class="nsol-settings-tab-panels">
                            <div class="nsol-settings-panel active" id="nsol-settings-general">
                                <table class="form-table">
                                    <tr>
                                        <th><label for="nsol-setting-submit-text"><?php esc_html_e( 'Submit Button Text', 'nsol-form-builder' ); ?></label></th>
                                        <td><input type="text" id="nsol-setting-submit-text" class="regular-text" value="<?php echo esc_attr( $settings['submit_button_text'] ); ?>" /></td>
                                    </tr>
                                    <tr>
                                        <th><label for="nsol-setting-success-msg"><?php esc_html_e( 'Success Message', 'nsol-form-builder' ); ?></label></th>
                                        <td><textarea id="nsol-setting-success-msg" rows="3" class="large-text"><?php echo esc_textarea( $settings['success_message'] ); ?></textarea></td>
                                    </tr>
                                    <tr>
                                        <th><label for="nsol-setting-redirect"><?php esc_html_e( 'Redirect URL', 'nsol-form-builder' ); ?></label></th>
                                        <td><input type="url" id="nsol-setting-redirect" class="regular-text" value="<?php echo esc_attr( $settings['redirect_url'] ); ?>" placeholder="https://" /></td>
                                    </tr>
                                    <tr>
                                        <th><label for="nsol-setting-layout"><?php esc_html_e( 'Form Layout', 'nsol-form-builder' ); ?></label></th>
                                        <td>
                                            <select id="nsol-setting-layout">
                                                <option value="vertical" <?php selected( $settings['form_layout'], 'vertical' ); ?>><?php esc_html_e( 'Vertical', 'nsol-form-builder' ); ?></option>
                                                <option value="horizontal" <?php selected( $settings['form_layout'], 'horizontal' ); ?>><?php esc_html_e( 'Horizontal', 'nsol-form-builder' ); ?></option>
                                            </select>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th><label for="nsol-setting-class"><?php esc_html_e( 'CSS Class', 'nsol-form-builder' ); ?></label></th>
                                        <td><input type="text" id="nsol-setting-class" class="regular-text" value="<?php echo esc_attr( $settings['form_class'] ); ?>" /></td>
                                    </tr>
                                    <tr>
                                        <th><label for="nsol-setting-honeypot"><?php esc_html_e( 'Honeypot Anti-Spam', 'nsol-form-builder' ); ?></label></th>
                                        <td><input type="checkbox" id="nsol-setting-honeypot" value="1" <?php checked( $settings['honeypot_enabled'] ); ?> /></td>
                                    </tr>
                                    <tr>
                                        <th><label for="nsol-setting-recaptcha"><?php esc_html_e( 'Google reCAPTCHA', 'nsol-form-builder' ); ?></label></th>
                                        <td><input type="checkbox" id="nsol-setting-recaptcha" value="1" <?php checked( $settings['recaptcha_enabled'] ); ?> />
                                        <p class="description"><a href="<?php echo esc_url( admin_url( 'admin.php?page=nsol-form-settings' ) ); ?>"><?php esc_html_e( 'Requires keys in Settings.', 'nsol-form-builder' ); ?></a></p></td>
                                    </tr>
                                    <tr>
                                        <th><label for="nsol-setting-analytics"><?php esc_html_e( 'Enable Analytics', 'nsol-form-builder' ); ?></label></th>
                                        <td><input type="checkbox" id="nsol-setting-analytics" value="1" <?php checked( $settings['analytics_enabled'] ); ?> /></td>
                                    </tr>
                                </table>
                            </div>
                            <div class="nsol-settings-panel" id="nsol-settings-email">
                                <table class="form-table">
                                    <tr>
                                        <th><label for="nsol-setting-admin-email-toggle"><?php esc_html_e( 'Send Admin Email', 'nsol-form-builder' ); ?></label></th>
                                        <td><input type="checkbox" id="nsol-setting-admin-email-toggle" value="1" <?php checked( $email_settings['send_admin_email'] ); ?> /></td>
                                    </tr>
                                    <tr>
                                        <th><label for="nsol-setting-admin-email-to"><?php esc_html_e( 'Admin Email To', 'nsol-form-builder' ); ?></label></th>
                                        <td><input type="text" id="nsol-setting-admin-email-to" class="regular-text" value="<?php echo esc_attr( $email_settings['admin_email_to'] ); ?>" /><p class="description"><?php esc_html_e( 'Comma-separated emails. Smart tags: {form_title}, {site_name}', 'nsol-form-builder' ); ?></p></td>
                                    </tr>
                                    <tr>
                                        <th><label for="nsol-setting-admin-email-subject"><?php esc_html_e( 'Admin Email Subject', 'nsol-form-builder' ); ?></label></th>
                                        <td><input type="text" id="nsol-setting-admin-email-subject" class="regular-text" value="<?php echo esc_attr( $email_settings['admin_email_subject'] ); ?>" /></td>
                                    </tr>
                                    <tr>
                                        <th><label for="nsol-setting-user-email-toggle"><?php esc_html_e( 'Send User Auto-Responder', 'nsol-form-builder' ); ?></label></th>
                                        <td><input type="checkbox" id="nsol-setting-user-email-toggle" value="1" <?php checked( $email_settings['send_user_email'] ); ?> /></td>
                                    </tr>
                                    <tr>
                                        <th><label for="nsol-setting-user-email-field"><?php esc_html_e( 'User Email Field', 'nsol-form-builder' ); ?></label></th>
                                        <td>
                                            <select id="nsol-setting-user-email-field">
                                                <option value=""><?php esc_html_e( 'Select field...', 'nsol-form-builder' ); ?></option>
                                            </select>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th><label for="nsol-setting-user-email-subject"><?php esc_html_e( 'User Email Subject', 'nsol-form-builder' ); ?></label></th>
                                        <td><input type="text" id="nsol-setting-user-email-subject" class="regular-text" value="<?php echo esc_attr( $email_settings['user_email_subject'] ); ?>" /></td>
                                    </tr>
                                </table>
                            </div>
                            <div class="nsol-settings-panel" id="nsol-settings-restrictions">
                                <table class="form-table">
                                    <tr>
                                        <th><label for="nsol-setting-limit-entries"><?php esc_html_e( 'Limit Entries', 'nsol-form-builder' ); ?></label></th>
                                        <td><input type="number" id="nsol-setting-limit-entries" class="small-text" value="<?php echo esc_attr( $settings['limit_entries'] ); ?>" min="0" /><p class="description"><?php esc_html_e( '0 = unlimited', 'nsol-form-builder' ); ?></p></td>
                                    </tr>
                                    <tr>
                                        <th><label for="nsol-setting-schedule-start"><?php esc_html_e( 'Schedule Start', 'nsol-form-builder' ); ?></label></th>
                                        <td><input type="datetime-local" id="nsol-setting-schedule-start" value="<?php echo esc_attr( $settings['schedule_start'] ); ?>" /></td>
                                    </tr>
                                    <tr>
                                        <th><label for="nsol-setting-schedule-end"><?php esc_html_e( 'Schedule End', 'nsol-form-builder' ); ?></label></th>
                                        <td><input type="datetime-local" id="nsol-setting-schedule-end" value="<?php echo esc_attr( $settings['schedule_end'] ); ?>" /></td>
                                    </tr>
                                    <tr>
                                        <th><label for="nsol-setting-require-login"><?php esc_html_e( 'Require Login', 'nsol-form-builder' ); ?></label></th>
                                        <td><input type="checkbox" id="nsol-setting-require-login" value="1" <?php checked( $settings['require_login'] ); ?> /></td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="nsol-modal-footer">
                    <button type="button" class="button" id="nsol-form-settings-close"><?php esc_html_e( 'Close', 'nsol-form-builder' ); ?></button>
                    <button type="button" class="button button-primary" id="nsol-form-settings-save"><?php esc_html_e( 'Save Settings & Form', 'nsol-form-builder' ); ?></button>
                </div>
            </div>
        </div>
    </div>

    <form id="nsol-import-form" method="post" enctype="multipart/form-data" style="display:none;">
        <input type="file" name="import_file" accept=".json" />
    </form>

    <div id="nsol-form-data"
         data-fields='<?php echo esc_attr( wp_json_encode( $fields ) ); ?>'
         data-settings='<?php echo esc_attr( wp_json_encode( $settings ) ); ?>'
         data-email='<?php echo esc_attr( wp_json_encode( $email_settings ) ); ?>'
         data-form-id="<?php echo $form ? esc_attr( $form->ID ) : '0'; ?>">
    </div>
</div>
<?php // phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound ?>
