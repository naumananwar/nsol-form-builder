<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<div class="wrap nsol-form-builder-wrap">
    <h1><?php esc_html_e( 'NSOL Form Builder Settings', 'nsol-form-builder' ); ?></h1>
    <hr class="wp-header-end" />

    <form method="post" action="">
        <?php wp_nonce_field( 'nsol_form_save_settings', 'nsol_form_settings_nonce' ); ?>

        <div class="nsol-settings-section">
            <h2><?php esc_html_e( 'reCAPTCHA', 'nsol-form-builder' ); ?></h2>
            <p><?php esc_html_e( 'Configure Google reCAPTCHA to protect your forms from spam.', 'nsol-form-builder' ); ?>
                <a href="https://www.google.com/recaptcha/admin/create" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Get your keys', 'nsol-form-builder' ); ?></a>.
                <?php esc_html_e( 'Then turn reCAPTCHA on per form under Form Settings.', 'nsol-form-builder' ); ?></p>
            <table class="form-table">
                <tr>
                    <th><label for="recaptcha_version"><?php esc_html_e( 'reCAPTCHA Version', 'nsol-form-builder' ); ?></label></th>
                    <td>
                        <select name="recaptcha_version" id="recaptcha_version">
                            <option value="v2" <?php selected( $recaptcha_version, 'v2' ); ?>><?php esc_html_e( 'v2 (I\'m not a robot)', 'nsol-form-builder' ); ?></option>
                            <option value="v3" <?php selected( $recaptcha_version, 'v3' ); ?>><?php esc_html_e( 'v3 (Invisible)', 'nsol-form-builder' ); ?></option>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th><label for="recaptcha_site_key"><?php esc_html_e( 'Site Key', 'nsol-form-builder' ); ?></label></th>
                    <td><input type="text" name="recaptcha_site_key" id="recaptcha_site_key" class="regular-text" value="<?php echo esc_attr( $recaptcha_site_key ); ?>" /></td>
                </tr>
                <tr>
                    <th><label for="recaptcha_secret_key"><?php esc_html_e( 'Secret Key', 'nsol-form-builder' ); ?></label></th>
                    <td><input type="password" name="recaptcha_secret_key" id="recaptcha_secret_key" class="regular-text" value="" autocomplete="new-password" placeholder="<?php echo $recaptcha_secret_set ? esc_attr__( 'Saved — leave blank to keep', 'nsol-form-builder' ) : ''; ?>" />
                        <?php if ( $recaptcha_secret_set ) : ?>
                            <label><input type="checkbox" name="recaptcha_secret_clear" value="1" /> <?php esc_html_e( 'Remove saved secret key', 'nsol-form-builder' ); ?></label>
                        <?php endif; ?></td>
                </tr>
            </table>
        </div>

        <div class="nsol-settings-section">
            <h2><?php esc_html_e( 'Email Settings', 'nsol-form-builder' ); ?></h2>
            <p><?php esc_html_e( 'Default sender information for email notifications.', 'nsol-form-builder' ); ?></p>
            <table class="form-table">
                <tr>
                    <th><label for="default_from_name"><?php esc_html_e( 'Default From Name', 'nsol-form-builder' ); ?></label></th>
                    <td><input type="text" name="default_from_name" id="default_from_name" class="regular-text" value="<?php echo esc_attr( $default_from_name ); ?>" /></td>
                </tr>
                <tr>
                    <th><label for="default_from_email"><?php esc_html_e( 'Default From Email', 'nsol-form-builder' ); ?></label></th>
                    <td><input type="email" name="default_from_email" id="default_from_email" class="regular-text" value="<?php echo esc_attr( $default_from_email ); ?>" /></td>
                </tr>
            </table>
        </div>

        <div class="nsol-settings-section">
            <h2><?php esc_html_e( 'Privacy', 'nsol-form-builder' ); ?></h2>
            <table class="form-table">
                <tr>
                    <th><?php esc_html_e( 'Visitor details', 'nsol-form-builder' ); ?></th>
                    <td>
                        <label><input type="checkbox" name="store_ip" value="1" <?php checked( $store_ip ); ?> /> <?php esc_html_e( 'Store IP address and browser details with each entry', 'nsol-form-builder' ); ?></label>
                        <p class="description"><?php esc_html_e( 'Turn off to collect less personal data. Rate limiting still works.', 'nsol-form-builder' ); ?></p>
                    </td>
                </tr>
            </table>
        </div>

        <p class="submit">
            <button type="submit" class="button button-primary">
                <?php esc_html_e( 'Save Settings', 'nsol-form-builder' ); ?>
            </button>
        </p>
    </form>
</div>
