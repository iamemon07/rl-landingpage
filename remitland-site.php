<?php
/**
 * Plugin Name:       RemitLand Site
 * Description:       Puts the RemitLand website (homepage + all pages, the new design) on this site. Live rates come from the RemitLand Rates plugin. Goes live as soon as it is activated or updated; RemitLand Site → Pages → Undo puts the previous site back.
 * Version:           2.7.61
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            RemitLand
 * License:           GPL-2.0-or-later
 * Text Domain:       remitland-site
 */

defined( 'ABSPATH' ) || exit;

define( 'RLS_VERSION', '2.7.61' );
define( 'RLS_FILE', __FILE__ );
define( 'RLS_DIR', plugin_dir_path( __FILE__ ) );
define( 'RLS_URL', plugin_dir_url( __FILE__ ) );
define( 'RLS_HOME_KEY', '__home__' ); // stored route key for the homepage (design route "")

require_once RLS_DIR . 'includes/pages.php';
require_once RLS_DIR . 'includes/render.php';
require_once RLS_DIR . 'includes/contact.php';
require_once RLS_DIR . 'includes/rates.php';
require_once RLS_DIR . 'includes/blog.php';
require_once RLS_DIR . 'includes/banks.php';
require_once RLS_DIR . 'includes/security.php';
require_once RLS_DIR . 'includes/chatbot.php';
if ( is_admin() ) {
	require_once RLS_DIR . 'includes/admin.php';
}

/** Design routes: '' (home) => [title, slug, description, redirect?]. */
function rls_routes() {
	static $routes = null;
	if ( null === $routes ) {
		$routes = require RLS_DIR . 'includes/routes.php';
	}
	return $routes;
}

/** Folder of the built app. */
function rls_app_dir() {
	return 'app-v2';
}

/** Current state: 'off' (nothing prepared), 'staged' (drafts/preview only) or 'live'. */
function rls_state() {
	return get_option( 'rls_state', 'off' );
}

register_deactivation_hook( __FILE__, 'rls_on_deactivate' );
/** Deactivating the plugin puts the site back exactly as it was before "Publish all". */
function rls_on_deactivate() {
	wp_clear_scheduled_hook( 'rls_refresh_banks' );
	if ( 'live' === rls_state() ) {
		rls_unpublish_all();
	}
}

/**
 * Live on activation and on every update (user, Nov 12: "Live on upload"). Replacing the plugin through
 * Plugins → Add New → Upload does not run the activation hook, so the version check below covers updates:
 * it prepares any new pages and publishes them, and makes the homepage the front page.
 * RemitLand Site → Pages → Undo restores the previous site at any time.
 */
register_activation_hook( __FILE__, 'rls_go_live' );
add_action( 'admin_init', 'rls_maybe_upgrade' );
function rls_maybe_upgrade() {
	if ( get_option( 'rls_version' ) !== RLS_VERSION && current_user_can( 'activate_plugins' ) ) {
		rls_go_live();
	}
}
function rls_go_live() {
	rls_publish_all(); // also retires pages no longer on the site
	// read the banks' rates straight after, in the background (a slow bank site must never hold up the dashboard)
	if ( ! wp_next_scheduled( 'rls_refresh_banks' ) ) {
		wp_schedule_single_event( time(), 'rls_refresh_banks' );
	}
	delete_option( 'rls_design' ); // v1/v2 switch retired in 2.1.0
	update_option( 'rls_version', RLS_VERSION, false );
	rls_purge_caches();
}

/**
 * Empty page caches after an update or a setting change, so visitors get the new pages and switches straight away
 * (Dec 8: the test website's LiteSpeed Cache kept serving Toronto Retail without the Create booking button).
 * Each call is skipped when that cache plugin is not installed.
 */
function rls_purge_caches() {
	do_action( 'litespeed_purge_all' ); // LiteSpeed Cache
	if ( function_exists( 'rocket_clean_domain' ) ) {
		rocket_clean_domain(); // WP Rocket
	}
	if ( function_exists( 'w3tc_flush_all' ) ) {
		w3tc_flush_all(); // W3 Total Cache
	}
	if ( function_exists( 'wp_cache_clear_cache' ) ) {
		wp_cache_clear_cache(); // WP Super Cache
	}
	do_action( 'cache_enabler_clear_complete_cache' ); // Cache Enabler
	if ( class_exists( 'autoptimizeCache' ) && method_exists( 'autoptimizeCache', 'clearall' ) ) {
		autoptimizeCache::clearall(); // Autoptimize
	}
	do_action( 'sg_cachepress_purge_everything' ); // SiteGround
	if ( function_exists( 'wp_cache_flush' ) ) {
		wp_cache_flush(); // object cache
	}
}

