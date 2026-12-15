<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<div class="wrap nsol-form-builder-wrap">
    <h1 class="wp-heading-inline"><?php esc_html_e( 'Form Entries', 'nsol-form-builder' ); ?></h1>
    <a href="<?php echo esc_url( admin_url( 'admin.php?page=nsol-form-builder' ) ); ?>" class="page-title-action">
        <?php esc_html_e( 'Back to Forms', 'nsol-form-builder' ); ?>
    </a>
    <hr class="wp-header-end" />

    <div class="nsol-entries-filter">
        <form method="get" action="">
            <input type="hidden" name="page" value="nsol-form-entries" />
            <label for="form_id"><?php esc_html_e( 'Select Form:', 'nsol-form-builder' ); ?></label>
            <select name="form_id" id="filter-form-id" onchange="this.form.submit()">
                <option value=""><?php esc_html_e( 'All Forms', 'nsol-form-builder' ); ?></option>
                <?php foreach ( $nsol_forms as $nsol_form ) : ?>
                    <option value="<?php echo esc_attr( $nsol_form->ID ); ?>" <?php selected( $nsol_form_id, $nsol_form->ID ); ?>>
                        <?php echo esc_html( $nsol_form->post_title ); ?> (<?php echo esc_html( \NSOL_Form_Builder\Entries::count_entries( $nsol_form->ID ) ); ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>

    <?php if ( ! $nsol_form_id || ! \NSOL_Form_Builder\Post_Type::get_form( $nsol_form_id ) ) : ?>
        <?php if ( empty( $nsol_forms ) ) : ?>
            <div class="nsol-empty-state">
                <h2><?php esc_html_e( 'No forms yet', 'nsol-form-builder' ); ?></h2>
                <p><a class="button button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=nsol-form-builder&action=new' ) ); ?>"><?php esc_html_e( 'Create Your First Form', 'nsol-form-builder' ); ?></a></p>
            </div>
        <?php else : ?>
            <div class="nsol-card-grid">
                <?php foreach ( $nsol_forms as $nsol_item ) : ?>
                    <?php $nsol_unread = \NSOL_Form_Builder\Entries::count_filtered( $nsol_item->ID, 'unread' ); ?>
                    <a class="nsol-card" href="<?php echo esc_url( admin_url( 'admin.php?page=nsol-form-entries&form_id=' . $nsol_item->ID ) ); ?>">
                        <strong><?php echo esc_html( $nsol_item->post_title ); ?></strong>
                        <span class="nsol-card-count"><?php echo esc_html( \NSOL_Form_Builder\Entries::count_entries( $nsol_item->ID ) ); ?></span>
                        <span><?php esc_html_e( 'entries', 'nsol-form-builder' ); ?></span>
                        <?php if ( $nsol_unread ) : ?>
                            <span class="nsol-badge"><?php
                            /* translators: %d: Number of unread entries */
                            echo esc_html( sprintf( __( '%d new', 'nsol-form-builder' ), $nsol_unread ) );
                            ?></span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php else : // phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
        $nsol_form   = \NSOL_Form_Builder\Post_Type::get_form( $nsol_form_id );
        $nsol_fields = \NSOL_Form_Builder\Post_Type::get_fields( $nsol_form_id );
        $nsol_status_filter = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $nsol_search_query  = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $nsol_paged         = max( 1, (int) ( wp_unslash( $_GET['paged'] ?? 1 ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

        $nsol_entries = \NSOL_Form_Builder\Entries::get_entries( $nsol_form_id, array(
            'per_page' => 20,
            'page'     => $nsol_paged,
            'status'   => $nsol_status_filter,
            'search'   => $nsol_search_query,
        ) );

        $nsol_total_entries = \NSOL_Form_Builder\Entries::count_entries( $nsol_form_id );
        $nsol_found         = \NSOL_Form_Builder\Entries::count_filtered( $nsol_form_id, $nsol_status_filter, $nsol_search_query );
        $nsol_total_pages   = ceil( $nsol_found / 20 );
        $nsol_list_url      = admin_url( 'admin.php?page=nsol-form-entries&form_id=' . $nsol_form_id );
        $nsol_tabs          = array(
            ''       => __( 'All', 'nsol-form-builder' ),
            'unread' => __( 'Unread', 'nsol-form-builder' ),
            'read'   => __( 'Read', 'nsol-form-builder' ),
        );
    ?>
        <div class="nsol-entries-header">
            <h2><?php echo esc_html( $nsol_form->post_title ); ?> <span class="nsol-entry-count">(<?php echo esc_html( $nsol_total_entries ); ?> <?php esc_html_e( 'entries', 'nsol-form-builder' ); ?>)</span></h2>
            <div class="nsol-entries-actions">
                <button type="button" class="button" id="nsol-export-csv" data-form-id="<?php echo esc_attr( $nsol_form_id ); ?>" data-status="<?php echo esc_attr( $nsol_status_filter ); ?>">
                    <span class="dashicons dashicons-download"></span>
                    <?php esc_html_e( 'Export CSV', 'nsol-form-builder' ); ?>
                </button>
                <button type="button" class="button" id="nsol-export-json" data-form-id="<?php echo esc_attr( $nsol_form_id ); ?>" data-status="<?php echo esc_attr( $nsol_status_filter ); ?>">
                    <?php esc_html_e( 'Export JSON', 'nsol-form-builder' ); ?>
                </button>
            </div>
        </div>

        <ul class="subsubsub">
            <?php foreach ( $nsol_tabs as $nsol_tab => $nsol_tab_label ) : ?>
                <li>
                    <a href="<?php echo esc_url( $nsol_tab ? add_query_arg( 'status', $nsol_tab, $nsol_list_url ) : $nsol_list_url ); ?>" class="<?php echo $nsol_status_filter === $nsol_tab ? 'current' : ''; ?>">
                        <?php echo esc_html( $nsol_tab_label ); ?>
                        <span class="count">(<?php echo esc_html( \NSOL_Form_Builder\Entries::count_filtered( $nsol_form_id, $nsol_tab ) ); ?>)</span>
                    </a><?php echo 'read' === $nsol_tab ? '' : ' |'; ?>
                </li>
            <?php endforeach; ?>
        </ul>
        <br class="clear" />

        <form method="get" action="" class="nsol-entries-search">
            <input type="hidden" name="status" value="<?php echo esc_attr( $nsol_status_filter ); ?>" />
            <input type="hidden" name="page" value="nsol-form-entries" />
            <input type="hidden" name="form_id" value="<?php echo esc_attr( $nsol_form_id ); ?>" />
            <input type="search" name="s" value="<?php echo esc_attr( $nsol_search_query ); ?>" placeholder="<?php esc_attr_e( 'Search entries...', 'nsol-form-builder' ); ?>" />
            <button type="submit" class="button"><?php esc_html_e( 'Search', 'nsol-form-builder' ); ?></button>
        </form>

        <div class="nsol-bulk-actions" style="margin:10px 0;">
            <select id="nsol-bulk-action">
                <option value=""><?php esc_html_e( 'Bulk Actions', 'nsol-form-builder' ); ?></option>
                <option value="read"><?php esc_html_e( 'Mark as Read', 'nsol-form-builder' ); ?></option>
                <option value="unread"><?php esc_html_e( 'Mark as Unread', 'nsol-form-builder' ); ?></option>
                <option value="delete"><?php esc_html_e( 'Delete', 'nsol-form-builder' ); ?></option>
            </select>
            <button type="button" class="button" id="nsol-bulk-apply"><?php esc_html_e( 'Apply', 'nsol-form-builder' ); ?></button>
        </div>

        <?php if ( empty( $nsol_entries ) ) : ?>
            <div class="nsol-empty-state">
                <?php if ( $nsol_search_query || $nsol_status_filter ) : ?>
                    <p><?php esc_html_e( 'Nothing matches this filter.', 'nsol-form-builder' ); ?> <a href="<?php echo esc_url( $nsol_list_url ); ?>"><?php esc_html_e( 'Show all entries', 'nsol-form-builder' ); ?></a></p>
                <?php else : ?>
                    <p><?php esc_html_e( 'No entries yet. Add the form to a page with its shortcode:', 'nsol-form-builder' ); ?> <code>[nsol_form id="<?php echo (int) $nsol_form_id; ?>"]</code></p>
                <?php endif; ?>
            </div>
        <?php else : ?>
            <table class="wp-list-table widefat fixed striped table-view-list">
                <thead>
                    <tr>
                        <td class="manage-column column-cb check-column"><input type="checkbox" id="nsol-select-all" /></td>
                        <th><?php esc_html_e( 'ID', 'nsol-form-builder' ); ?></th>
                        <?php foreach ( array_slice( $nsol_fields, 0, 3 ) as $nsol_field ) : ?>
                            <th><?php echo esc_html( $nsol_field['label'] ); ?></th>
                        <?php endforeach; ?>
                        <th><?php esc_html_e( 'Status', 'nsol-form-builder' ); ?></th>
                        <th><?php esc_html_e( 'Date', 'nsol-form-builder' ); ?></th>
                        <th><?php esc_html_e( 'Actions', 'nsol-form-builder' ); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ( $nsol_entries as $nsol_entry ) :
                        $nsol_entry_fields = json_decode( $nsol_entry->fields, true ) ?: array();
                    ?>
                    <tr class="<?php echo 'unread' === $nsol_entry->status ? 'nsol-row-unread' : ''; ?>">
                        <th scope="row" class="check-column">
                            <input type="checkbox" class="nsol-entry-checkbox" value="<?php echo esc_attr( $nsol_entry->id ); ?>" />
                        </th>
                        <td>#<?php echo esc_html( $nsol_entry->id ); ?></td>
                        <?php foreach ( array_slice( $nsol_fields, 0, 3 ) as $nsol_field ) :
                            $nsol_fid = $nsol_field['id'];
                            $nsol_val = '';
                            if ( isset( $nsol_entry_fields[ $nsol_fid ] ) ) {
                                $nsol_raw = $nsol_entry_fields[ $nsol_fid ];
                                $nsol_val = is_array( $nsol_raw ) ? ( $nsol_raw['value'] ?? '' ) : $nsol_raw;
                                if ( is_array( $nsol_val ) ) {
                                    $nsol_val = implode( ', ', $nsol_val );
                                }
                            }
                        ?>
                            <?php if ( 0 === strpos( (string) $nsol_val, 'data:image/' ) ) { $nsol_val = __( '(signature)', 'nsol-form-builder' ); } ?>
                            <td><?php echo esc_html( function_exists( 'mb_substr' ) ? mb_substr( $nsol_val, 0, 50 ) : substr( $nsol_val, 0, 50 ) ); ?></td>
                        <?php endforeach; ?>
                        <td>
                            <span class="nsol-status nsol-status-<?php echo esc_attr( $nsol_entry->status ); ?>">
                                <?php echo esc_html( ucfirst( $nsol_entry->status ) ); ?>
                            </span>
                        </td>
                        <td title="<?php echo esc_attr( $nsol_entry->created_at ); ?>"><?php echo esc_html( mysql2date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $nsol_entry->created_at ) ); ?></td>
                        <td>
                            <a href="<?php echo esc_url( admin_url( 'admin.php?page=nsol-form-entries&entry_id=' . $nsol_entry->id ) ); ?>" class="button button-small">
                                <?php esc_html_e( 'View', 'nsol-form-builder' ); ?>
                            </a>
                            <button type="button" class="button button-small nsol-delete-entry-btn" data-entry-id="<?php echo esc_attr( $nsol_entry->id ); ?>">
                                <?php esc_html_e( 'Delete', 'nsol-form-builder' ); ?>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <?php if ( $nsol_total_pages > 1 ) : ?>
                <div class="tablenav">
                    <div class="tablenav-pages">
                        <span class="displaying-num">
                            <?php
                            /* translators: %d: Number of entries */
                            echo esc_html( sprintf( __( '%d entries', 'nsol-form-builder' ), $nsol_found ) );
                            ?>
                        </span>
                        <?php
                        echo wp_kses_post( paginate_links( array(
                            'base'    => add_query_arg( 'paged', '%#%' ),
                            'format'  => '',
                            'current' => $nsol_paged,
                            'total'   => $nsol_total_pages,
                            'prev_text' => '&laquo;',
                            'next_text' => '&raquo;',
                        ) ) );
                        ?>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    <?php endif; // phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound ?>
</div>
