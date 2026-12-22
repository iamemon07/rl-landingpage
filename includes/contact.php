<?php
/**
 * Contact form delivery. The design's form looks and behaves exactly as before; requests are now
 * saved in WordPress (RemitLand Site → Messages) and emailed to the address set on the settings screen.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'rls_register_message_type' );
function rls_register_message_type() {
	register_post_type(
		'rls_message',
		array(
			'labels'          => array(
				'name'          => __( 'Messages', 'remitland-site' ),
				'singular_name' => __( 'Message', 'remitland-site' ),
				'edit_item'     => __( 'Message', 'remitland-site' ),
				'all_items'     => __( 'Messages', 'remitland-site' ),
				'not_found'     => __( 'No messages yet.', 'remitland-site' ),
			),
			'public'          => false,
			'show_ui'         => true,
			'show_in_menu'    => 'remitland-site',
			'show_in_rest'    => false,
			'supports'        => array( 'title', 'editor' ),
			'capability_type' => 'post',
			'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
			'map_meta_cap'    => true,
		)
	);
}

add_action( 'rest_api_init', 'rls_register_contact_route' );
function rls_register_contact_route() {
	register_rest_route(
		'remitland/v1',
		'/contact',
		array(
			'methods'             => 'POST',
			'callback'            => 'rls_handle_contact',
			'permission_callback' => '__return_true',
		)
	);
}

function rls_handle_contact( WP_REST_Request $req ) {
	$name    = sanitize_text_field( (string) $req->get_param( 'name' ) );
	$email   = sanitize_email( (string) $req->get_param( 'email' ) );
	$topic   = sanitize_text_field( (string) $req->get_param( 'topic' ) );
	$org     = sanitize_text_field( (string) $req->get_param( 'org' ) );
	$role    = sanitize_text_field( (string) $req->get_param( 'role' ) );
	$message = sanitize_textarea_field( (string) $req->get_param( 'message' ) );
	$page    = esc_url_raw( (string) $req->get_param( 'page' ) );

	// Spam protection (Nov 14 security pass): the hidden "website" field is filled only by bots, and people take
	// more than a couple of seconds to fill the form. Bots get a normal "ok" so they learn nothing; nothing is
	// stored or sent.
	$trap    = (string) $req->get_param( 'website' );
	$elapsed = (int) $req->get_param( 'elapsed' );
	if ( '' !== trim( $trap ) || ( null !== $req->get_param( 'elapsed' ) && $elapsed < 2500 ) ) {
		return new WP_REST_Response( array( 'ok' => true ), 200 );
	}

	// Same rules as the form itself, plus the form's length limits.
	$too_long = mb_strlen( $name ) > 120 || mb_strlen( $email ) > 254 || mb_strlen( $topic ) > 120 || mb_strlen( $org ) > 160
		|| mb_strlen( $role ) > 120 || mb_strlen( $message ) > 5000 || strlen( $page ) > 1000;
	if ( '' === $name || ! is_email( $email ) || '' === $topic || mb_strlen( $message ) < 10 || true !== $req->get_param( 'consent' ) || $too_long ) {
		return new WP_REST_Response( array( 'ok' => false ), 400 );
	}
	// Flood protection: 30 requests an hour for the whole site, so bots switching addresses can't fill the inbox
	$all = (int) get_transient( 'rls_c_all' );
	if ( $all >= 30 ) {
		return new WP_REST_Response( array( 'ok' => false ), 429 );
	}
	// and 5 requests per 10 minutes per visitor.
	$ip_key = 'rls_c_' . md5( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '' );
	$count  = (int) get_transient( $ip_key );
	if ( $count >= 5 ) {
		return new WP_REST_Response( array( 'ok' => false ), 429 );
	}
	set_transient( $ip_key, $count + 1, 10 * MINUTE_IN_SECONDS );
	set_transient( 'rls_c_all', $all + 1, HOUR_IN_SECONDS );

	$id = wp_insert_post(
		array(
			'post_type'    => 'rls_message',
			'post_status'  => 'private',
			'post_title'   => wp_strip_all_tags( $topic . ' · ' . $name ),
			'post_content' => $message,
		)
	);
	if ( $id && ! is_wp_error( $id ) ) {
		update_post_meta( $id, '_rls_email', $email );
		update_post_meta( $id, '_rls_name', $name );
		update_post_meta( $id, '_rls_topic', $topic );
		update_post_meta( $id, '_rls_org', $org );
		update_post_meta( $id, '_rls_role', $role );
		update_post_meta( $id, '_rls_page', $page );
	}

	$to   = rls_contact_to();
	$body = "Name: {$name}\nEmail: {$email}\n" . ( $org ? "Organisation: {$org}\n" : '' ) . ( $role ? "Role: {$role}\n" : '' ) . "Topic: {$topic}\nPage: {$page}\n\n{$message}\n";
	// Reply-To carries the address only (a name could hold characters that confuse mail headers)
	wp_mail( $to, '[RemitLand] ' . $topic . ' · ' . $name, $body, array( 'Reply-To: ' . $email ) );

	return new WP_REST_Response( array( 'ok' => true ), 200 );
}

/** Show sender details on the message screen and in the list. */
add_filter( 'manage_rls_message_posts_columns', 'rls_message_columns' );
function rls_message_columns( $cols ) {
	return array(
		'cb'        => $cols['cb'],
		'title'     => __( 'Topic · Name', 'remitland-site' ),
		'rls_email' => __( 'Email', 'remitland-site' ),
		'date'      => $cols['date'],
	);
}
add_action( 'manage_rls_message_posts_custom_column', 'rls_message_column', 10, 2 );
function rls_message_column( $col, $id ) {
	if ( 'rls_email' === $col ) {
		$e = get_post_meta( $id, '_rls_email', true );
		echo '<a href="mailto:' . esc_attr( $e ) . '">' . esc_html( $e ) . '</a>';
	}
}
add_action( 'add_meta_boxes_rls_message', 'rls_message_box' );
function rls_message_box() {
	add_meta_box(
		'rls_sender',
		__( 'Sender', 'remitland-site' ),
		function ( $post ) {
			foreach ( array( 'Name' => '_rls_name', 'Email' => '_rls_email', 'Organisation' => '_rls_org', 'Role' => '_rls_role', 'Topic' => '_rls_topic', 'Sent from' => '_rls_page' ) as $label => $key ) {
				echo '<p><strong>' . esc_html( $label ) . ':</strong> ' . esc_html( get_post_meta( $post->ID, $key, true ) ) . '</p>';
			}
		},
		'rls_message',
		'side'
	);
}


/** Where contact requests are emailed: the address on the RemitLand Site screen, else admin@remitland.com (user, Nov 13). */
function rls_contact_to() {
	$to = (string) get_option( 'rls_contact_email', '' );
	return is_email( $to ) ? $to : 'admin@remitland.com';
}

/**
 * Messages export (user, Nov 13: "a plugin that collects the contact form requests"). Every request is already kept
 * under RemitLand Site → Messages; this adds "Export CSV" above that list.
 */
add_filter( 'views_edit-rls_message', 'rls_message_export_link' );
function rls_message_export_link( $views ) {
	if ( ! current_user_can( 'edit_others_posts' ) ) {
		return $views;
	}
	$url = wp_nonce_url( admin_url( 'admin-post.php?action=rls_export_messages' ), 'rls_export_messages' );
	$views['rls_export'] = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Export CSV', 'remitland-site' ) . '</a>';
	return $views;
}

add_action( 'admin_post_rls_export_messages', 'rls_export_messages' );
function rls_export_messages() {
	// customers' names and emails: Editors and Administrators only (Nov 14 security pass)
	if ( ! current_user_can( 'edit_others_posts' ) ) {
		wp_die( esc_html__( 'Not allowed.', 'remitland-site' ), 403 );
	}
	check_admin_referer( 'rls_export_messages' );
	$ids = get_posts(
		array(
			'post_type'   => 'rls_message',
			'post_status' => array( 'private', 'publish', 'draft' ),
			'numberposts' => -1,
			'orderby'     => 'date',
			'order'       => 'DESC',
			'fields'      => 'ids',
		)
	);
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename=remitland-messages-' . gmdate( 'Y-m-d' ) . '.csv' );
	$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- Excel reads UTF-8
	fputcsv( $out, array( 'Date', 'Name', 'Email', 'Topic', 'Organisation', 'Role', 'Page', 'Message' ) );
	// a cell starting with = + - @ would run as a formula in Excel
	$cell = static function ( $v ) {
		$v = (string) $v;
		return ( '' !== $v && false !== strpos( '=+-@', $v[0] ) ) ? "'" . $v : $v;
	};
	foreach ( $ids as $id ) {
		fputcsv(
			$out,
			array_map(
				$cell,
				array(
					get_the_date( 'Y-m-d H:i', $id ),
					get_post_meta( $id, '_rls_name', true ),
					get_post_meta( $id, '_rls_email', true ),
					get_post_meta( $id, '_rls_topic', true ),
					get_post_meta( $id, '_rls_org', true ),
					get_post_meta( $id, '_rls_role', true ),
					get_post_meta( $id, '_rls_page', true ),
					get_post_field( 'post_content', $id ),
				)
			)
		);
	}
	fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	exit;
}
