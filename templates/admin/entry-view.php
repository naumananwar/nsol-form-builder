<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<?php // phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound ?>
<div class="wrap nsol-form-builder-wrap">
    <h1><?php
    /* translators: %d: Entry ID */
    printf( esc_html__( 'Entry #%d', 'nsol-form-builder' ), (int) $nsol_entry->id );
    ?></h1>
    <a href="<?php echo esc_url( admin_url( 'admin.php?page=nsol-form-entries&form_id=' . $nsol_entry->form_id ) ); ?>" class="page-title-action">
        &larr; <?php esc_html_e( 'Back to Entries', 'nsol-form-builder' ); ?>
    </a>
    <hr class="wp-header-end" />

    <div class="nsol-entry-container">
        <div class="nsol-entry-sidebar">
            <div class="nsol-entry-meta-box">
                <h3><?php esc_html_e( 'Entry Details', 'nsol-form-builder' ); ?></h3>
                <ul>
                    <li><strong><?php esc_html_e( 'Entry ID:', 'nsol-form-builder' ); ?></strong> #<?php echo esc_html( $nsol_entry->id ); ?></li>
                    <li><strong><?php esc_html_e( 'Form:', 'nsol-form-builder' ); ?></strong> <?php echo $nsol_form ? esc_html( $nsol_form->post_title ) : '---'; ?></li>
                    <li><strong><?php esc_html_e( 'Status:', 'nsol-form-builder' ); ?></strong>
                        <span class="nsol-status nsol-status-<?php echo esc_attr( $nsol_entry->status ); ?>">
                            <?php echo esc_html( ucfirst( $nsol_entry->status ) ); ?>
                        </span>
                    </li>
                    <li><strong><?php esc_html_e( 'Date:', 'nsol-form-builder' ); ?></strong> <?php echo esc_html( $nsol_entry->created_at ); ?></li>
                    <li><strong><?php esc_html_e( 'IP:', 'nsol-form-builder' ); ?></strong> <?php echo esc_html( $nsol_entry->user_ip ); ?></li>
                    <li><strong><?php esc_html_e( 'User:', 'nsol-form-builder' ); ?></strong> <?php
                        $nsol_user_data = $nsol_entry->user_id ? get_userdata( $nsol_entry->user_id ) : false;
                        echo $nsol_user_data ? esc_html( $nsol_user_data->display_name ) : esc_html__( 'Guest', 'nsol-form-builder' );
                    ?></li>
                </ul>
                <div class="nsol-entry-actions">
                    <button type="button" class="button button-small nsol-mark-btn" data-entry-id="<?php echo esc_attr( $nsol_entry->id ); ?>" data-status="read">
                        <?php esc_html_e( 'Mark Read', 'nsol-form-builder' ); ?>
                    </button>
                    <button type="button" class="button button-small nsol-mark-btn" data-entry-id="<?php echo esc_attr( $nsol_entry->id ); ?>" data-status="unread">
                        <?php esc_html_e( 'Mark Unread', 'nsol-form-builder' ); ?>
                    </button>
                    <button type="button" class="button button-small button-link-delete nsol-delete-entry-btn" data-entry-id="<?php echo esc_attr( $nsol_entry->id ); ?>" data-redirect="<?php echo esc_url( admin_url( 'admin.php?page=nsol-form-entries&form_id=' . $nsol_entry->form_id ) ); ?>">
                        <?php esc_html_e( 'Delete', 'nsol-form-builder' ); ?>
                    </button>
                </div>
            </div>
        </div>

        <div class="nsol-entry-fields">
            <?php
            $nsol_entry_fields = json_decode( $nsol_entry->fields, true ) ?: array();
            foreach ( $nsol_fields as $nsol_field ) :
                $nsol_fid   = $nsol_field['id'];
                $nsol_label = $nsol_field['label'];
                $type  = $nsol_field['type'];

                if ( in_array( $type, array( 'html', 'divider', 'heading', 'paragraph' ), true ) ) {
                    continue;
                }

                $nsol_value = '';
                $nsol_files = array();
                if ( isset( $nsol_entry_fields[ $nsol_fid ] ) ) {
                    $nsol_raw = $nsol_entry_fields[ $nsol_fid ];
                    if ( is_array( $nsol_raw ) ) {
                        $nsol_value = $nsol_raw['value'] ?? '';
                        $nsol_files = \NSOL_Form_Builder\Entries::normalize_files( $nsol_raw['files'] ?? array() );
                    } else {
                        $nsol_value = $nsol_raw;
                    }
                }
                if ( is_array( $nsol_value ) ) {
                    $nsol_value = implode( ', ', $nsol_value );
                }
                $nsol_value = (string) $nsol_value;
            ?>
                <div class="nsol-entry-field">
                    <h4><?php echo esc_html( $nsol_label ); ?></h4>
                    <div class="nsol-entry-value">
                        <?php if ( 'signature' === $type && 0 === strpos( $nsol_value, 'data:image/png;base64,' ) ) : ?>
                            <img class="nsol-entry-signature" src="<?php echo esc_attr( $nsol_value ); ?>" alt="<?php esc_attr_e( 'Signature', 'nsol-form-builder' ); ?>" />
                        <?php elseif ( '' !== $nsol_value ) : ?>
                            <?php echo nl2br( esc_html( $nsol_value ) ); ?>
                        <?php elseif ( empty( $nsol_files ) ) : ?>
                            <em><?php esc_html_e( 'Empty', 'nsol-form-builder' ); ?></em>
                        <?php endif; ?>
                        <?php foreach ( $nsol_files as $nsol_file ) : ?>
                            <div><a href="<?php echo esc_url( $nsol_file['url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $nsol_file['name'] ?? basename( $nsol_file['url'] ) ); ?></a></div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php // phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound ?>
