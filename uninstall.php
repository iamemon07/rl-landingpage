<?php
// Removing the plugin: put the site back, trash the draft pages the plugin created, clean up its settings.
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;
$prev = get_option( 'rls_prev_front' );
if ( is_array( $prev ) ) {
	update_option( 'show_on_front', $prev['show_on_front'] );
	update_option( 'page_on_front', $prev['page_on_front'] );
	update_option( 'page_for_posts', $prev['page_for_posts'] );
}
$ids = get_posts( array( 'post_type' => 'page', 'post_status' => 'any', 'meta_key' => '_rls_route', 'fields' => 'ids', 'numberposts' => -1 ) );
foreach ( $ids as $id ) {
	if ( get_post_meta( $id, '_rls_created', true ) && 'publish' !== get_post_status( $id ) ) {
		wp_trash_post( $id );
	}
	delete_post_meta( $id, '_rls_route' );
	delete_post_meta( $id, '_rls_created' );
	delete_post_meta( $id, '_rls_prev_status' );
}
foreach ( array( 'rls_state', 'rls_prev_front', 'rls_contact_email', 'rls_version', 'rls_design', 'rls_cleaned', 'rls_banks' ) as $o ) {
	delete_option( $o );
}

delete_transient( 'rls_rates_cache' );
delete_transient( 'rls_online_cache' );
