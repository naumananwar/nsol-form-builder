<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<?php // phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound ?>
<div class="wrap nsol-form-builder-wrap">
    <h1><?php
    /* translators: %s: Template name */
    printf( esc_html__( 'Template: %s', 'nsol-form-builder' ), esc_html( $template['name'] ) );
    ?></h1>
    <a href="<?php echo esc_url( admin_url( 'admin.php?page=nsol-form-templates' ) ); ?>" class="page-title-action">
        &larr; <?php esc_html_e( 'Back to Templates', 'nsol-form-builder' ); ?>
    </a>
    <hr class="wp-header-end" />

    <div class="nsol-template-preview-layout">
        <div class="nsol-template-preview-form">
            <h2><?php esc_html_e( 'Form Preview', 'nsol-form-builder' ); ?></h2>
            <div class="nsol-preview-form-wrapper">
                <?php
                $nsol_preview_fields = $fields;
                $nsol_preview_settings = \NSOL_Form_Builder\Post_Type::get_settings( 0 );
                $nsol_preview_settings['submit_button_text'] = __( 'Submit', 'nsol-form-builder' );
                $nsol_dummy_form = new \stdClass();
                $nsol_dummy_form->ID = 0;
                $nsol_dummy_form->post_title = $template['name'];

                \NSOL_Form_Builder\Shortcode::render_form_html( $nsol_dummy_form, $nsol_preview_fields, $nsol_preview_settings );
                ?>
            </div>
        </div>
        <div class="nsol-template-preview-info">
            <div class="nsol-template-info-box">
                <h3><?php esc_html_e( 'Template Details', 'nsol-form-builder' ); ?></h3>
                <ul>
                    <li><strong><?php esc_html_e( 'Name:', 'nsol-form-builder' ); ?></strong> <?php echo esc_html( $template['name'] ); ?></li>
                    <li><strong><?php esc_html_e( 'Description:', 'nsol-form-builder' ); ?></strong> <?php echo esc_html( $template['description'] ); ?></li>
                    <li><strong><?php esc_html_e( 'Category:', 'nsol-form-builder' ); ?></strong> <?php echo esc_html( $categories[ $template['category'] ] ?? $template['category'] ); ?></li>
                    <li><strong><?php esc_html_e( 'Fields:', 'nsol-form-builder' ); ?></strong> <?php echo count( $fields ); ?></li>
                </ul>

                <h3><?php esc_html_e( 'Included Fields', 'nsol-form-builder' ); ?></h3>
                <ul class="nsol-template-field-list">
                    <?php foreach ( $fields as $nsol_f ) : ?>
                        <li>
                            <span class="dashicons dashicons-<?php echo esc_attr( $nsol_f['type'] === 'select' ? 'menu' : 'editor-textcolor' ); ?>"></span>
                            <?php echo esc_html( $nsol_f['label'] ); ?>
                            <?php if ( ! empty( $nsol_f['required'] ) ) : ?>
                                <span class="nsol-required">*</span>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <button type="button" class="button button-primary button-hero nsol-import-template" data-template="<?php echo esc_attr( $slug ); ?>" style="width:100%;text-align:center;margin-top:15px;">
                    <?php esc_html_e( 'Use This Template', 'nsol-form-builder' ); ?>
                </button>
            </div>
        </div>
    </div>
</div>
<?php // phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound ?>
