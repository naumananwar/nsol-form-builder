<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<div class="wrap nsol-form-builder-wrap">
    <h1 class="wp-heading-inline"><?php esc_html_e( 'NSOL Forms', 'nsol-form-builder' ); ?></h1>
    <a href="<?php echo esc_url( admin_url( 'admin.php?page=nsol-form-builder&action=new' ) ); ?>" class="page-title-action">
        <?php esc_html_e( 'Add New', 'nsol-form-builder' ); ?>
    </a>
    <a href="<?php echo esc_url( admin_url( 'admin.php?page=nsol-form-templates' ) ); ?>" class="page-title-action">
        <?php esc_html_e( 'From Template', 'nsol-form-builder' ); ?>
    </a>
    <hr class="wp-header-end" />

    <?php if ( empty( $nsol_forms ) ) : ?>
        <div class="nsol-empty-state">
            <div class="nsol-empty-icon">
                <span class="dashicons dashicons-feedback"></span>
            </div>
            <h2><?php esc_html_e( 'No forms yet!', 'nsol-form-builder' ); ?></h2>
            <p><?php esc_html_e( 'Create your first form to start collecting submissions.', 'nsol-form-builder' ); ?></p>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=nsol-form-builder&action=new' ) ); ?>" class="button button-primary button-hero">
                <?php esc_html_e( 'Create Your First Form', 'nsol-form-builder' ); ?>
            </a>
        </div>
    <?php else : ?>
        <table class="wp-list-table widefat fixed striped table-view-list">
            <thead>
                <tr>
                    <th><?php esc_html_e( 'Title', 'nsol-form-builder' ); ?></th>
                    <th><?php esc_html_e( 'Shortcode', 'nsol-form-builder' ); ?></th>
                    <th><?php esc_html_e( 'Fields', 'nsol-form-builder' ); ?></th>
                    <th><?php esc_html_e( 'Entries', 'nsol-form-builder' ); ?></th>
                    <th><?php esc_html_e( 'Date', 'nsol-form-builder' ); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ( $nsol_forms as $nsol_form ) : // phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
                    $nsol_fields_count = count( \NSOL_Form_Builder\Post_Type::get_fields( $nsol_form->ID ) );
                    $nsol_entries_count = \NSOL_Form_Builder\Entries::count_entries( $nsol_form->ID );
                    $nsol_unread_count  = \NSOL_Form_Builder\Entries::count_filtered( $nsol_form->ID, 'unread' );
                    $nsol_edit_url      = admin_url( 'admin.php?page=nsol-form-builder&action=edit&form_id=' . $nsol_form->ID );
                ?>
                <tr>
                    <td class="column-primary">
                        <strong><a class="row-title" href="<?php echo esc_url( $nsol_edit_url ); ?>"><?php echo esc_html( $nsol_form->post_title ); ?></a></strong>
                        <div class="row-actions">
                            <span><a href="<?php echo esc_url( $nsol_edit_url ); ?>"><?php esc_html_e( 'Edit', 'nsol-form-builder' ); ?></a> | </span>
                            <span><a href="<?php echo esc_url( admin_url( 'admin.php?page=nsol-form-entries&form_id=' . $nsol_form->ID ) ); ?>"><?php esc_html_e( 'Entries', 'nsol-form-builder' ); ?></a> | </span>
                            <span><a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=nsol-form-builder&action=duplicate&form_id=' . $nsol_form->ID ), 'nsol_duplicate_form_' . $nsol_form->ID ) ); ?>"><?php esc_html_e( 'Duplicate', 'nsol-form-builder' ); ?></a> | </span>
                            <span><button type="button" class="button-link nsol-export-form-btn" data-form-id="<?php echo esc_attr( $nsol_form->ID ); ?>"><?php esc_html_e( 'Export', 'nsol-form-builder' ); ?></button> | </span>
                            <span class="delete"><a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=nsol-form-builder&action=delete&form_id=' . $nsol_form->ID ), 'nsol_delete_form_' . $nsol_form->ID ) ); ?>" onclick="return confirm('<?php echo esc_js( __( 'Delete this form and all of its entries? This cannot be undone.', 'nsol-form-builder' ) ); ?>')"><?php esc_html_e( 'Delete', 'nsol-form-builder' ); ?></a></span>
                        </div>
                    </td>
                    <td>
                        <code>[nsol_form id="<?php echo esc_attr( $nsol_form->ID ); ?>"]</code>
                        <button type="button" class="button button-small nsol-copy-shortcode" data-shortcode='[nsol_form id="<?php echo esc_attr( $nsol_form->ID ); ?>"]'><?php esc_html_e( 'Copy', 'nsol-form-builder' ); ?></button>
                    </td>
                    <td><?php echo esc_html( $nsol_fields_count ); ?></td>
                    <td>
                        <a href="<?php echo esc_url( admin_url( 'admin.php?page=nsol-form-entries&form_id=' . $nsol_form->ID ) ); ?>"><?php echo esc_html( $nsol_entries_count ); ?></a>
                        <?php if ( $nsol_unread_count ) : ?>
                            <span class="nsol-badge"><?php
                            /* translators: %d: Number of unread entries */
                            echo esc_html( sprintf( __( '%d new', 'nsol-form-builder' ), $nsol_unread_count ) );
                            ?></span>
                        <?php endif; ?>
                    </td>
                    <td><?php echo esc_html( get_the_date( get_option( 'date_format' ), $nsol_form->ID ) ); ?></td>
                </tr>
                <?php endforeach; // phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
