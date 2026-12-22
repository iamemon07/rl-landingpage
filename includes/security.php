<?php
/**
 * Standard browser security headers for the public site (Nov 14 security pass: remitland.com sent none).
 * Safe defaults that change nothing visible:
 * - HSTS: browsers always use HTTPS for remitland.com (one year; subdomains and preload left out on purpose).
 * - X-Frame-Options SAMEORIGIN: other sites can't show our pages in a frame (clickjacking).
 * - X-Content-Type-Options nosniff, Referrer-Policy and a Permissions-Policy that turns off camera, microphone,
 *   location and payment APIs the site never uses.
 * Only on HTTPS front-end requests; the dashboard, REST API and cron are left as WordPress sends them.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'send_headers', 'rls_security_headers' );
function rls_security_headers() {
	if ( is_admin() || headers_sent() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || wp_doing_cron() || wp_doing_ajax() ) {
		return;
	}
	if ( is_ssl() ) {
		header( 'Strict-Transport-Security: max-age=31536000' );
	}
	header( 'X-Frame-Options: SAMEORIGIN' );
	header( 'X-Content-Type-Options: nosniff' );
	header( 'Referrer-Policy: strict-origin-when-cross-origin' );
	header( 'Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(), usb=()' );
}
