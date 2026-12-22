<?php
/**
 * Page mapping: which WordPress page shows which design route, and the draft → publish → undo workflow.
 * Existing page content is never modified; the design is shown through the plugin's own template.
 */

defined( 'ABSPATH' ) || exit;

function rls_key( $route ) {
	return '' === $route ? RLS_HOME_KEY : $route;
}
function rls_route_from_key( $key ) {
	return RLS_HOME_KEY === $key ? '' : $key;
}

/** Page ID mapped to a design route (0 if none). */
function rls_page_for_route( $route ) {
	$ids = get_posts(
		array(
			'post_type'        => 'page',
			'post_status'      => array( 'publish', 'draft', 'pending', 'private', 'future' ),
			'meta_key'         => '_rls_route',
			'meta_value'       => rls_key( $route ),
			'fields'           => 'ids',
			'numberposts'      => 1,
			'suppress_filters' => true,
		)
	);
	return $ids ? (int) $ids[0] : 0;
}

/** Design route shown by a page ('' for home, null if the page is not mapped). */
function rls_route_for_page( $page_id ) {
	$key = get_post_meta( $page_id, '_rls_route', true );
	if ( '' === $key || false === $key ) {
		return null;
	}
	$route = rls_route_from_key( $key );
	return array_key_exists( $route, rls_routes() ) ? $route : null;
}

/** Top-level page with this slug in any non-trashed status. */
function rls_find_existing_page( $slug ) {
	$ids = get_posts(
		array(
			'post_type'        => 'page',
			'name'             => $slug,
			'post_parent'      => 0,
			'post_status'      => array( 'publish', 'draft', 'pending', 'private', 'future' ),
			'fields'           => 'ids',
			'numberposts'      => 1,
			'suppress_filters' => true,
		)
	);
	return $ids ? (int) $ids[0] : 0;
}

/**
 * Step 1: prepare. Creates missing pages as drafts and links existing pages to their design route.
 * Nothing visible to visitors changes.
 */
function rls_prepare_pages() {
	$report = array( 'created' => array(), 'linked' => array() );
	foreach ( rls_routes() as $route => $info ) {
		if ( ! empty( $info['redirect'] ) || rls_page_for_route( $route ) ) {
			continue; // retired addresses redirect without a page
		}
		$id = rls_find_existing_page( $info['slug'] );
		if ( $id ) {
			// an existing page at a design address (e.g. remitland.com/personal/) becomes the design page: the design's
			// title and description, and its old content cleared (user, Nov 13: "all the old pages need to be out").
			// WordPress keeps the old version as a revision.
			wp_update_post(
				array(
					'ID'           => $id,
					'post_title'   => '' === $route ? 'Homepage' : $info['title'],
					'post_excerpt' => $info['description'],
					'post_content' => '',
				)
			);
			update_post_meta( $id, '_rls_route', rls_key( $route ) );
			$report['linked'][] = $id;
			continue;
		}
		$id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'draft',
				'post_title'   => '' === $route ? 'Homepage' : $info['title'],
				'post_name'    => $info['slug'],
				'post_excerpt' => $info['description'],
				'post_content' => '',
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			continue;
		}
		update_post_meta( $id, '_rls_route', rls_key( $route ) );
		update_post_meta( $id, '_rls_created', 1 );
		$report['created'][] = $id;
	}
	update_option( 'rls_state', 'live' === rls_state() ? 'live' : 'staged' );
	return $report;
}

/** Step 2: publish. Every mapped page goes live with the design; the homepage becomes the front page. */
function rls_publish_all() {
	rls_move_legal_page();
	rls_prepare_pages(); // links any existing page that already has a design address before the clean-up
	// then pages outside the design go to the Bin. The full sweep runs once (2.4.0 upgrade or the first "Publish all");
	// afterwards only pages this plugin linked are binned, so a page you add yourself later is never touched.
	rls_retire_pages( ! get_option( 'rls_cleaned' ) );
	update_option( 'rls_cleaned', 1, false );
	// the homepage (user, Nov 12): named "Homepage" with the address /home/ (it is served at the site root anyway)
	$home_id = rls_page_for_route( '' );
	if ( $home_id ) {
		$fix = array();
		if ( 'Homepage' !== get_the_title( $home_id ) ) {
			$fix['post_title'] = 'Homepage';
		}
		if ( 'home' !== get_post_field( 'post_name', $home_id ) ) {
			$fix['post_name'] = 'home';
		}
		if ( $fix ) {
			wp_update_post( array( 'ID' => $home_id ) + $fix );
		}
	}
	foreach ( rls_routes() as $route => $info ) {
		$id = ! empty( $info['redirect'] ) ? 0 : rls_page_for_route( $route );
		if ( ! $id ) {
			continue;
		}
		$status = get_post_status( $id );
		if ( 'publish' !== $status ) {
			if ( '' === get_post_meta( $id, '_rls_prev_status', true ) ) {
				update_post_meta( $id, '_rls_prev_status', $status );
			}
			wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ) );
		}
	}
	$home = rls_page_for_route( '' );
	if ( $home ) {
		if ( ! get_option( 'rls_prev_front' ) ) {
			update_option(
				'rls_prev_front',
				array(
					'show_on_front'  => get_option( 'show_on_front' ),
					'page_on_front'  => (int) get_option( 'page_on_front' ),
					'page_for_posts' => (int) get_option( 'page_for_posts' ),
				),
				false
			);
		}
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $home );
		// The posts index must not sit on a design page (Home, Blog...): it would show the theme's post list there.
		$posts_page = (int) get_option( 'page_for_posts' );
		if ( $posts_page && ( $posts_page === $home || rls_route_for_page( $posts_page ) !== null ) ) {
			update_option( 'page_for_posts', 0 );
		}
	}
	update_option( 'rls_state', 'live' );
}

/** Undo: visitors see the site exactly as before. Pages stay prepared (as drafts) so you can publish again. */
function rls_unpublish_all() {
	foreach ( rls_routes() as $route => $info ) {
		$id = rls_page_for_route( $route );
		if ( ! $id ) {
			continue;
		}
		$prev = get_post_meta( $id, '_rls_prev_status', true );
		if ( get_post_meta( $id, '_rls_created', true ) ) {
			wp_update_post( array( 'ID' => $id, 'post_status' => 'draft' ) );
		} elseif ( '' !== $prev ) {
			wp_update_post( array( 'ID' => $id, 'post_status' => $prev ) );
		}
		delete_post_meta( $id, '_rls_prev_status' );
	}
	$prev_front = get_option( 'rls_prev_front' );
	if ( is_array( $prev_front ) ) {
		update_option( 'show_on_front', $prev_front['show_on_front'] );
		update_option( 'page_on_front', $prev_front['page_on_front'] );
		update_option( 'page_for_posts', $prev_front['page_for_posts'] );
		delete_option( 'rls_prev_front' );
	}
	update_option( 'rls_state', 'staged' );
}

/** Live URL of every published, mapped page: design route => permalink (used for links inside the design). */
function rls_live_map() {
	$map = array();
	foreach ( rls_routes() as $route => $info ) {
		$id = rls_page_for_route( $route );
		if ( $id && 'publish' === get_post_status( $id ) ) {
			$map[ $route ] = ( '' === $route && (int) get_option( 'page_on_front' ) === $id ) ? home_url( '/' ) : get_permalink( $id );
		}
	}
	return $map;
}

/** Preview URL (admins only) for a design route. */
function rls_preview_url( $route ) {
	return add_query_arg( 'rl_preview', '' === $route ? 'home' : $route, home_url( '/' ) );
}

/** Design routes without a published page (only meaningful once the site is live, e.g. after a plugin update). */
function rls_pending_routes() {
	$pending = array();
	foreach ( rls_routes() as $route => $info ) {
		if ( ! empty( $info['redirect'] ) ) {
			continue; // retired: no page by design
		}
		$id = rls_page_for_route( $route );
		if ( ! $id || 'publish' !== get_post_status( $id ) ) {
			$pending[] = $route;
		}
	}
	return $pending;
}

/**
 * Clean-up (user, Nov 12): only the new design's pages stay. Every other page, whether retired from the design,
 * created by an earlier version, or never part of the design (old theme pages, Sample Page...), goes to the Bin,
 * where it can be restored for 30 days. With $all false, only pages linked by this plugin are considered. Retired addresses keep their 301 to the closest live page (rls_template_redirect).
 */
function rls_retire_pages( $all = true ) {
	$keep = array();
	foreach ( rls_routes() as $route => $info ) {
		$id = empty( $info['redirect'] ) ? rls_page_for_route( $route ) : 0;
		if ( $id ) {
			$keep[ $id ] = true;
		}
	}
	if ( ! $keep ) {
		return; // never empty the site if the design pages could not be prepared
	}
	$ids = get_posts(
		array(
			'post_type'        => 'page',
			'post_status'      => array( 'publish', 'draft', 'pending', 'private', 'future' ),
			'fields'           => 'ids',
			'numberposts'      => -1,
			'suppress_filters' => true,
		)
	);
	foreach ( $ids as $id ) {
		if ( isset( $keep[ $id ] ) || ( ! $all && '' === get_post_meta( $id, '_rls_route', true ) ) ) {
			continue;
		}
		delete_post_meta( $id, '_rls_route' );
		delete_post_meta( $id, '_rls_prev_status' );
		wp_trash_post( $id );
		if ( (int) get_option( 'page_for_posts' ) === (int) $id ) {
			update_option( 'page_for_posts', 0 );
		}
		if ( (int) get_option( 'wp_page_for_privacy_policy' ) === (int) $id ) {
			update_option( 'wp_page_for_privacy_policy', 0 );
		}
	}
}

/**
 * 2.6.0 (user, Nov 13): the legal page moved from /legal/ to /privacy-policy/. The page that showed the Legal design
 * keeps its content and history; it is relinked, renamed and given the new address. A page that already holds that
 * address and is not part of the design (WordPress's own draft "Privacy Policy") goes to the Bin first. WordPress's
 * Settings > Privacy then points at the design page.
 */
function rls_move_legal_page() {
	$ids = get_posts(
		array(
			'post_type'        => 'page',
			'post_status'      => array( 'publish', 'draft', 'pending', 'private', 'future' ),
			'meta_key'         => '_rls_route',
			'meta_value'       => 'legal',
			'fields'           => 'ids',
			'numberposts'      => 1,
			'suppress_filters' => true,
		)
	);
	$legal = $ids ? (int) $ids[0] : 0;
	$taken = rls_find_existing_page( 'privacy-policy' );
	if ( $taken && $taken !== $legal && null === rls_route_for_page( $taken ) ) {
		wp_trash_post( $taken );
	}
	if ( $legal ) {
		update_post_meta( $legal, '_rls_route', 'privacy-policy' );
		wp_update_post( array( 'ID' => $legal, 'post_name' => 'privacy-policy', 'post_title' => 'Privacy Policy' ) );
	}
	$page = rls_page_for_route( 'privacy-policy' );
	if ( $page ) {
		update_option( 'wp_page_for_privacy_policy', $page );
	}
}
