<?php
/**
 * Front end: on mapped pages (and admin previews) the design is rendered by the plugin's own template,
 * with the theme's styles and scripts left out so nothing alters the design. All other pages are untouched.
 */

defined( 'ABSPATH' ) || exit;

/** Design route rendered on this request, or null when the plugin stays out of the way. */
function rls_current_route() {
	static $route = false;
	if ( false !== $route ) {
		return $route;
	}
	$route = null;
	if ( isset( $_GET['rl_preview'] ) && current_user_can( 'edit_pages' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$key = sanitize_title( wp_unslash( $_GET['rl_preview'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		$key = 'home' === $key ? '' : $key;
		if ( array_key_exists( $key, rls_routes() ) ) {
			$route = $key;
		}
		return $route;
	}
	// A design page set as the WordPress "Posts page" (Settings → Reading) is served by is_home(), not is_page();
	// without this the old theme's post list showed at that address (user, Nov 12: Blog jumped to the old design).
	// Any address that does not exist: the design's own "page not found" (route 404), with WordPress's 404 status.
	if ( 'live' === rls_state() && is_404() ) {
		$route = '404';
		return $route;
	}
	// A single blog post: the design's article page at the post's own address (user, Nov 13)
	if ( 'live' === rls_state() && rls_is_article() ) {
		$route = 'article';
		return $route;
	}
	if ( 'live' === rls_state() && ( is_page() || ( is_home() && (int) get_option( 'page_for_posts' ) ) ) ) {
		$id = get_queried_object_id();
		if ( $id && 'publish' === get_post_status( $id ) ) {
			$route = rls_route_for_page( $id );
		}
	}
	return $route;
}

function rls_is_preview() {
	return isset( $_GET['rl_preview'] ) && null !== rls_current_route(); // phpcs:ignore WordPress.Security.NonceVerification
}

/** Legal sub-pages (privacy policy, terms, acceptable use) redirect to the combined Legal page, as in the design. */
add_action( 'template_redirect', 'rls_template_redirect', 1 );
function rls_template_redirect() {
	// Retired addresses (no WordPress page any more, user Nov 12: "if it is not on the live site we don't want it")
	// still answer old links and search results with a permanent redirect to their closest live page.
	if ( 'live' === rls_state() && ( is_404() || is_page() ) ) {
		$path = trim( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH ), '/' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$base = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
		if ( '' !== $base && 0 === strpos( $path, $base . '/' ) ) {
			$path = substr( $path, strlen( $base ) + 1 );
		}
		foreach ( rls_routes() as $info ) {
			if ( ! empty( $info['redirect'] ) && $path === $info['slug'] ) {
				list( $target, $hash ) = array_pad( explode( '#', $info['redirect'], 2 ), 2, '' );
				$map = rls_live_map();
				wp_safe_redirect( ( isset( $map[ $target ] ) ? $map[ $target ] : home_url( '/' . $target . '/' ) ) . ( $hash ? '#' . $hash : '' ), 301 );
				exit;
			}
		}
	}
	$route = rls_current_route();
	if ( null === $route ) {
		return;
	}
	$routes = rls_routes();
	if ( ! empty( $routes[ $route ]['redirect'] ) ) {
		list( $target, $hash ) = array_pad( explode( '#', $routes[ $route ]['redirect'], 2 ), 2, '' );
		if ( rls_is_preview() ) {
			$url = rls_preview_url( $target );
		} else {
			$map = rls_live_map();
			$url = isset( $map[ $target ] ) ? $map[ $target ] : home_url( '/' . $target . '/' );
		}
		wp_safe_redirect( $url . ( $hash ? '#' . $hash : '' ), rls_is_preview() ? 302 : 301 );
		exit;
	}
	if ( rls_is_preview() ) {
		status_header( 200 );
		nocache_headers();
	}
	rls_isolate_page();
}

add_filter( 'template_include', 'rls_template_include', 999 );
function rls_template_include( $template ) {
	if ( null === rls_current_route() ) {
		return $template;
	}
	// Block themes hook their own <title>, viewport and skip-link while locating the template; the canvas prints its own.
	remove_action( 'wp_head', '_block_template_render_title_tag', 1 );
	remove_action( 'wp_head', '_wp_render_title_tag', 1 );
	remove_action( 'wp_head', '_block_template_viewport_meta_tag', 0 );
	remove_action( 'wp_footer', 'the_block_template_skip_link' );
	remove_action( 'wp_enqueue_scripts', 'wp_enqueue_block_template_skip_link' );
	remove_action( 'wp_head', 'wp_print_font_faces', 50 );
	remove_action( 'wp_head', 'wp_print_font_faces_from_style_variations', 50 );
	return RLS_DIR . 'templates/canvas.php';
}

/** Keep theme styles/scripts, block styles, emoji and Customizer CSS off design pages (other plugins keep working). */
function rls_isolate_page() {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
	remove_action( 'wp_head', 'wp_custom_css_cb', 101 );
	remove_action( 'wp_enqueue_scripts', 'wp_enqueue_global_styles' );
	remove_action( 'wp_footer', 'wp_enqueue_global_styles', 1 );
	remove_action( 'wp_enqueue_scripts', 'wp_enqueue_classic_theme_styles' );
	remove_action( 'wp_head', 'wp_print_auto_sizes_contain_css_fix', 1 );
	remove_action( 'wp_footer', 'wp_enqueue_stored_styles', 1 );
	remove_action( 'wp_head', 'wp_enqueue_stored_styles' );
	remove_action( 'wp_enqueue_scripts', 'wp_enqueue_block_template_skip_link' );
	add_filter( 'show_recent_comments_widget_style', '__return_false' );
	add_action( 'wp_enqueue_scripts', 'rls_dequeue_theme_assets', 9999 );
	add_action( 'wp_print_styles', 'rls_dequeue_theme_assets', 9999 );
	add_action( 'wp_print_footer_scripts', 'rls_dequeue_theme_assets', 1 );
	add_action( 'wp_enqueue_scripts', 'rls_enqueue_app', 20 );
	add_filter( 'document_title_parts', 'rls_title_parts' );
	if ( rls_is_preview() ) {
		add_filter( 'wp_robots', 'wp_robots_no_robots' );
	}
}

function rls_dequeue_theme_assets() {
	$theme_urls = array_unique( array( get_template_directory_uri(), get_stylesheet_directory_uri() ) );
	// RemitLand Rates' own front-end script fills the old site's markup; the design reads the same rates itself.
	wp_dequeue_script( 'remitland-rates' );
	$core       = array( 'wp-block-library', 'wp-block-library-theme', 'classic-theme-styles', 'global-styles', 'core-block-supports', 'core-block-supports-duotone', 'wp-emoji-styles' );
	foreach ( array( wp_styles(), wp_scripts() ) as $deps ) {
		foreach ( (array) $deps->queue as $handle ) {
			$src = isset( $deps->registered[ $handle ] ) ? (string) $deps->registered[ $handle ]->src : '';
			$from_theme = false;
			foreach ( $theme_urls as $u ) {
				if ( $src && 0 === strpos( $src, $u ) ) {
					$from_theme = true;
				}
			}
			if ( $from_theme || ( $deps instanceof WP_Styles && in_array( $handle, $core, true ) ) ) {
				$deps->dequeue( $handle );
			}
		}
	}
}

/** Built app files from the Vite manifest. */
function rls_manifest_entry() {
	static $entry = null;
	if ( null === $entry ) {
		$entry    = array();
		$manifest = json_decode( (string) file_get_contents( RLS_DIR . rls_app_dir() . '/.vite/manifest.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( is_array( $manifest ) ) {
			foreach ( $manifest as $chunk ) {
				if ( ! empty( $chunk['isEntry'] ) ) {
					$entry = $chunk;
					break;
				}
			}
		}
	}
	return $entry;
}

/**
 * Every stylesheet the app needs up front: the entry's own plus those of the chunks it imports statically
 * (the header and its mega menu live in a shared chunk; Vite's index.html links them all, so must we).
 */
function rls_manifest_css() {
	$manifest = json_decode( (string) file_get_contents( RLS_DIR . rls_app_dir() . '/.vite/manifest.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	if ( ! is_array( $manifest ) ) {
		return array();
	}
	$css  = array();
	$seen = array();
	$walk = function ( $key ) use ( &$walk, &$css, &$seen, $manifest ) {
		if ( isset( $seen[ $key ] ) || ! isset( $manifest[ $key ] ) ) {
			return;
		}
		$seen[ $key ] = true;
		foreach ( (array) ( $manifest[ $key ]['imports'] ?? array() ) as $dep ) {
			$walk( $dep );
		}
		foreach ( (array) ( $manifest[ $key ]['css'] ?? array() ) as $file ) {
			$css[ $file ] = $file;
		}
	};
	foreach ( $manifest as $key => $chunk ) {
		if ( ! empty( $chunk['isEntry'] ) ) {
			$walk( $key );
		}
	}
	return array_values( $css );
}

function rls_enqueue_app() {
	// The app carries its own fonts (Petrov Sans for headings, Raveo for body) inside its stylesheet.
	foreach ( rls_manifest_css() as $i => $css ) {
		wp_enqueue_style( 'rls-app-' . $i, RLS_URL . 'app-v2/' . $css, array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
	}
}

function rls_title_parts( $parts ) {
	if ( rls_is_preview() ) {
		$routes          = rls_routes();
		$parts['title'] = $routes[ rls_current_route() ]['title'] . ' (preview)';
	}
	return $parts;
}

function rls_seo_plugin_active() {
	return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' ) || defined( 'THE_SEO_FRAMEWORK_VERSION' ) || defined( 'SLIM_SEO_VER' );
}

/** Head tags printed by the canvas template. */
function rls_print_head() {
	$route  = rls_current_route();
	$routes = rls_routes();
	echo '<title>' . esc_html( wp_get_document_title() ) . '</title>' . "\n";
	// The design's text fonts load with the first paint, so headings and copy never reflow a moment later (the
	// "second refresh" some pages showed, user Nov 12). Same three files the stand-alone build preloads.
	foreach ( array( 'petrov/petrov-sans-semibold', 'raveo/raveo-display-regular', 'raveo/raveo-display-medium' ) as $font ) {
		echo '<link rel="preload" href="' . esc_url( RLS_URL . rls_app_dir() . '/fonts/v2/' . $font . '.woff2' ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
	}
	if ( 'article' === $route ) {
		rls_article_head();
	} elseif ( ! rls_seo_plugin_active() && ! empty( $routes[ $route ]['description'] ) ) {
		$desc = $routes[ $route ]['description'];
		echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
		echo '<meta property="og:type" content="website">' . "\n";
		echo '<meta property="og:title" content="' . esc_attr( wp_get_document_title() ) . '">' . "\n";
		echo '<meta property="og:description" content="' . esc_attr( $desc ) . '">' . "\n";
	}
}

/** App bootstrap printed by the canvas template, right after <div id="root">, as in the original index.html. */
function rls_print_app() {
	$entry = rls_manifest_entry();
	if ( empty( $entry['file'] ) ) {
		return;
	}
	$names  = json_decode( (string) file_get_contents( RLS_DIR . rls_app_dir() . '/.vite/public-names.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	$config = array(
		'base'        => untrailingslashit( RLS_URL . rls_app_dir() ),
		'home'        => trailingslashit( home_url() ),
		'route'       => rls_current_route(),
		'preview'     => rls_is_preview(),
		'map'         => (object) rls_live_map(),
		'rest'        => rest_url( 'remitland/v1/contact' ),
		// web app links (Sign In, Open Account): from the settings, never built in (2.7.58)
		'app'         => rls_app_link(),
		'appSignIn'   => rls_app_link( '/auth/sign-in' ),
		'rates'       => rls_rates_data(),
		'ratesUrl'    => rls_rates_url(),
		'banks'       => rls_banks_public(),
		// RemitLand Booking (separate plugin, Dec 8) fills this in when the booking process is switched on
		'booking'     => apply_filters( 'rls_booking', null ),
		'publicNames' => is_array( $names ) ? $names : array(),
	);
	// Blog (user, Nov 13): the list reads Dashboard > Posts; an article page gets its post
	if ( 'blog' === $config['route'] ) {
		$config['blog'] = rls_blog_data();
	} elseif ( 'article' === $config['route'] ) {
		$config['article'] = rls_article_data();
	}
	$skip = array( 'data-no-optimize' => '1', 'data-no-minify' => '1', 'data-no-defer' => '1', 'data-cfasync' => 'false', 'nowprocket' => true );
	wp_print_inline_script_tag( 'window.RL=' . wp_json_encode( $config ) . ';', $skip );
	// The app asks for its files with root paths ("/media/x.webp"); point the ones that live in the app folder at it.
	wp_print_inline_script_tag( rls_v2_asset_shim(), $skip );
	foreach ( (array) ( $entry['imports'] ?? array() ) as $imp ) {
		$m = rls_manifest_chunk( $imp );
		if ( $m ) {
			echo '<link rel="modulepreload" crossorigin href="' . esc_url( RLS_URL . rls_app_dir() . '/' . $m['file'] ) . '">' . "\n";
		}
	}
	wp_print_script_tag( array_merge( $skip, array( 'type' => 'module', 'crossorigin' => true, 'src' => RLS_URL . rls_app_dir() . '/' . $entry['file'] ) ) );
}

function rls_manifest_chunk( $key ) {
	static $manifest = null;
	if ( null === $manifest ) {
		$manifest = (array) json_decode( (string) file_get_contents( RLS_DIR . rls_app_dir() . '/.vite/manifest.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}
	return isset( $manifest[ $key ] ) ? $manifest[ $key ] : null;
}

/** v2: root paths of the app's own files ("/media/x.webp", "/flags/ca.svg") resolve inside app-v2/. */
function rls_v2_asset_shim() {
	return "(function(){var R=window.RL;if(!R)return;var B=R.base+'/',N=R.publicNames||[];"
		. "function fx(v){if(typeof v!=='string'||v.charAt(0)!=='/'||v.charAt(1)==='/')return v;var f=v.slice(1).split(/[\\/?#]/)[0];return N.indexOf(f)>-1?B+v.slice(1):v}"
		. "var sa=Element.prototype.setAttribute;Element.prototype.setAttribute=function(n,v){if(n==='src'||n==='poster'||n==='srcset'||(n==='href'&&this.tagName==='LINK'))v=fx(v);return sa.call(this,n,v)};"
		. "[[HTMLImageElement,'src'],[HTMLMediaElement,'src'],[HTMLSourceElement,'src'],[HTMLVideoElement,'poster']].forEach(function(p){var d=Object.getOwnPropertyDescriptor(p[0].prototype,p[1]);if(d&&d.set)Object.defineProperty(p[0].prototype,p[1],{get:d.get,set:function(v){d.set.call(this,fx(v))},configurable:true})});"
		. "var sp=CSSStyleDeclaration.prototype.setProperty;CSSStyleDeclaration.prototype.setProperty=function(n,v,p){if(typeof v==='string')v=v.replace(/url\\((['\"]?)\\/(?!\\/)([^'\")]*)/g,function(m,q,r){return 'url('+q+fx('/'+r)});return sp.call(this,n,v,p)}})();";
}
