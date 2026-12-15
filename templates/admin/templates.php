<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<?php // phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound ?>
<div class="wrap nsol-form-builder-wrap">
    <h1 class="wp-heading-inline"><?php esc_html_e( 'Form Templates', 'nsol-form-builder' ); ?></h1>
    <a href="<?php echo esc_url( admin_url( 'admin.php?page=nsol-form-builder&action=new' ) ); ?>" class="page-title-action">
        <?php esc_html_e( 'Start Blank', 'nsol-form-builder' ); ?>
    </a>
    <hr class="wp-header-end" />

    <p class="description"><?php esc_html_e( 'Choose a pre-built template to quickly create a form. All templates are fully customizable.', 'nsol-form-builder' ); ?></p>

    <?php foreach ( $categories as $nsol_cat_key => $nsol_cat_label ) :
        $nsol_cat_templates = array_filter( $templates, function( $t ) use ( $nsol_cat_key ) {
            return $t['category'] === $nsol_cat_key;
        } );
        if ( empty( $nsol_cat_templates ) ) continue;
    ?>
        <div class="nsol-template-category">
            <h2><?php echo esc_html( $nsol_cat_label ); ?></h2>
            <div class="nsol-template-grid">
                <?php foreach ( $nsol_cat_templates as $nsol_slug => $nsol_template ) : ?>
                    <div class="nsol-template-card">
                        <div class="nsol-template-icon">
                            <span class="dashicons dashicons-feedback"></span>
                        </div>
                        <h3><?php echo esc_html( $nsol_template['name'] ); ?></h3>
                        <p><?php echo esc_html( $nsol_template['description'] ); ?></p>
                        <div class="nsol-template-actions">
                            <button type="button" class="button button-primary nsol-import-template" data-template="<?php echo esc_attr( $nsol_slug ); ?>">
                                <?php esc_html_e( 'Use Template', 'nsol-form-builder' ); ?>
                            </button>
                            <a href="<?php echo esc_url( admin_url( 'admin.php?page=nsol-form-templates&template_action=preview&template=' . $nsol_slug ) ); ?>" class="button">
                                <?php esc_html_e( 'Preview', 'nsol-form-builder' ); ?>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?php // phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound ?>
