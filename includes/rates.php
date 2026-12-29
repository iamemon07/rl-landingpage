<?php
/**
 * Live rates (2.1.0). The RemitLand Rates plugin (by the RemitLand backend) talks to the CRM and keeps the token.
 * This plugin only reads from it: on the server through rl_get_rates() for the first paint, and in the browser
 * through its REST route (/wp-json/remitland/v1/rates) for the every-minute and manual refresh.
 * Nothing here talks to the CRM or stores CRM credentials.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Rates for the page: the RemitLand Rates data object, or null when that plugin is missing or has no data.
 * $live (the rates route, which every page load calls): Bank Notes rates and limits are read from the API on every
 * call, never from a copy, so a reload always shows what the CRM has now. Without it (the first paint, before that call
 * answers) a 10 second copy will do. Saving Settings → RemitLand Rates or Bank Notes clears the copies at once.
 */
function rls_rates_data( $live = false ) {
	$cached = $live ? false : get_transient( 'rls_rates_cache' );
	if ( is_array( $cached ) ) {
		return $cached;
	}
	$data = rls_online_data();
	// Kasra (Dec 21): Bank Notes rates, pairs and the branch table come from the bank notes API Emon shared
	// (getExchangePairs); RemitLand Rates (Bahri) is used for Online FX only
	$notes = rls_notes_rows();
	if ( $notes ) {
		$data                  = is_array( $data ) ? $data : array( 'baseCurrency' => 'CAD' );
		$data['currencies']    = $notes;
		$data['board']         = $notes;
		$data['bankNotes']     = array( 'baseCurrency' => 'CAD', 'currencies' => $notes );
		$data['notesSource']   = 'getExchangePairs';
	}
	if ( ! $data ) {
		return null;
	}
	set_transient( 'rls_rates_cache', $data, 10 );
	return $data;
}

/**
 * The RemitLand Rates data (Online FX), or null. That plugin asks the CRM on every call, so a 10 second copy is shared by
 * all visitors: the CRM sees at most about six calls a minute whatever the traffic.
 */
function rls_online_data() {
	$copy = get_transient( 'rls_online_cache' );
	if ( is_array( $copy ) ) {
		return $copy;
	}
	$data = function_exists( 'rl_get_rates' ) ? rl_get_rates() : null;
	if ( ! is_array( $data ) || empty( $data['currencies'] ) ) {
		return null;
	}
	set_transient( 'rls_online_cache', $data, 10 );
	return $data;
}

/**
 * The bank notes API (public, no key): {API address}/banknote/public/getExchangePairs. No built-in address (2.7.56):
 * the API address is the one set in Settings → RemitLand Bank Notes (or RLBN_API_BASE in wp-config.php), the same
 * back-end the booking talks to, so one setting moves both. RLS_NOTES_API in wp-config.php still overrides it with
 * a full URL. '' when none is set: the site then shows no Bank Notes rates rather than another environment's.
 */
function rls_notes_api() {
	if ( defined( 'RLS_NOTES_API' ) ) {
		$url = (string) RLS_NOTES_API;
	} else {
		$base = function_exists( 'rlbn_api_base' ) ? (string) rlbn_api_base() : '';
		$url  = '' !== $base ? untrailingslashit( $base ) . '/banknote/public/getExchangePairs' : '';
	}
	return trim( (string) apply_filters( 'rls_notes_api', $url ) );
}

/**
 * RemitLand web app address for Sign In / Open Account (2.7.58): RLS_APP_URL in wp-config.php, else the App address
 * in Settings → RemitLand Bank Notes (or RLBN_APP_URL). '' when none is set: no built-in address.
 */
function rls_app_url() {
	if ( defined( 'RLS_APP_URL' ) ) {
		$url = (string) RLS_APP_URL;
	} else {
		$url = function_exists( 'rlbn_app_url' ) ? (string) rlbn_app_url() : '';
	}
	return untrailingslashit( trim( (string) apply_filters( 'rls_app_url', $url ) ) );
}

/** A web app link; without an app address, the site's Contact page. */
function rls_app_link( $path = '' ) {
	$app = rls_app_url();
	return '' !== $app ? $app . $path : home_url( '/contact/' );
}

/** Where the Bank Notes rates come from, for the admin screen: 'constant', 'banknotes' or '' (not set). */
function rls_notes_api_source() {
	if ( defined( 'RLS_NOTES_API' ) ) {
		return 'constant';
	}
	return function_exists( 'rlbn_api_base' ) && '' !== (string) rlbn_api_base() ? 'banknotes' : '';
}

/**
 * Bank Notes rows in the shape the calculators and the branch table read (same as the RemitLand Rates feed):
 * buy = what the branch pays in CAD for 1 unit (the pair's Buy leg), sell = what it charges (the Sell leg), the
 * feed's own texts kept as written, rateToBase / rateFromBase for the conversions. A leg that is not active leaves
 * that direction out. Each row names its pair as the API does (conversion, e.g. CAD/USD) and the currency its min / max
 * are in (limitCurrency, the foreign one, as in the app); the legs' …CadMin / …CadMax are the
 * limits on the CAD amount (the API's QuoteMinAmount / QuoteMaxAmount). Read from the API on every call; the last good copy (a day)
 * covers a short outage, and for 10 seconds after a failed call the API is not asked again (so page loads don't pile up).
 */
function rls_notes_rows() {
	$api = rls_notes_api();
	if ( '' === $api ) {
		return array();
	}
	// Kept per API address, so rows read from one environment are never shown once it changes.
	$key  = 'rls_notes_rows_' . md5( $api );
	$last = get_transient( $key . '_last' );
	$last = is_array( $last ) ? $last : array();
	if ( get_transient( $key . '_down' ) ) {
		return $last;
	}
	$res = wp_remote_post(
		$api,
		array(
			'timeout' => 8,
			'headers' => array( 'Content-Type' => 'application/json', 'Accept' => 'application/json' ),
			'body'    => '{}',
		)
	);
	$list = is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ? null : json_decode( wp_remote_retrieve_body( $res ), true );
	if ( isset( $list['data'] ) && is_array( $list['data'] ) ) {
		$list = $list['data'];
	}
	$rows = array();
	if ( is_array( $list ) ) {
		$names = array(
			'USD' => array( 'United States', 'us' ), 'EUR' => array( 'Europe', 'eu' ), 'GBP' => array( 'United Kingdom', 'gb' ),
			'CHF' => array( 'Switzerland', 'ch' ), 'JPY' => array( 'Japan', 'jp' ), 'AUD' => array( 'Australia', 'au' ),
			'NZD' => array( 'New Zealand', 'nz' ), 'MXN' => array( 'Mexico', 'mx' ), 'AED' => array( 'United Arab Emirates', 'ae' ),
			'IDR' => array( 'Indonesia', 'id' ), 'SGD' => array( 'Singapore', 'sg' ), 'HKD' => array( 'Hong Kong', 'hk' ),
			'TRY' => array( 'Türkiye', 'tr' ), 'CNY' => array( 'China', 'cn' ), 'KRW' => array( 'South Korea', 'kr' ),
			'INR' => array( 'India', 'in' ), 'COP' => array( 'Colombia', 'co' ), 'SAR' => array( 'Saudi Arabia', 'sa' ),
			'MYR' => array( 'Malaysia', 'my' ), 'KWD' => array( 'Kuwait', 'kw' ), 'ZAR' => array( 'South Africa', 'za' ),
			'THB' => array( 'Thailand', 'th' ), 'PHP' => array( 'Philippines', 'ph' ), 'VND' => array( 'Vietnam', 'vn' ),
			'OMR' => array( 'Oman', 'om' ), 'BRL' => array( 'Brazil', 'br' ), 'SEK' => array( 'Sweden', 'se' ),
		);
		foreach ( $list as $pair ) {
			$sell_leg = isset( $pair['Sell'] ) && is_array( $pair['Sell'] ) ? $pair['Sell'] : array();
			$buy_leg  = isset( $pair['Buy'] ) && is_array( $pair['Buy'] ) ? $pair['Buy'] : array();
			$leg      = $sell_leg ? $sell_leg : $buy_leg;
			if ( ! $leg || 'CAD' !== strtoupper( (string) ( $leg['BaseCurrency'] ?? '' ) ) ) {
				continue;
			}
			$code = strtoupper( (string) ( $leg['QuoteCurrency'] ?? '' ) );
			if ( ! preg_match( '/^[A-Z]{3}$/', $code ) || 'CAD' === $code ) {
				continue;
			}
			// Emon (Dec 21): the leg's name decides the direction. Sell = customer gives CAD, gets the currency
			// (Sell.ExchangeRateCalculated = units per 1 CAD); Buy = customer gives the currency, gets CAD
			// (Buy.ExchangeRateCalculated = CAD per unit). A missing, inactive or zero leg means that direction is off;
			// it is never worked out as 1 / the other leg.
			$calc = static function ( $leg ) {
				if ( ! $leg || ( array_key_exists( 'IsActive', $leg ) && ! $leg['IsActive'] ) ) {
					return null;
				}
				$t = isset( $leg['ExchangeRateCalculated'] ) ? trim( (string) $leg['ExchangeRateCalculated'] ) : '';
				return is_numeric( $t ) && (float) $t > 0 ? $t : null;
			};
			$lim = static function ( $leg, $k ) {
				return isset( $leg[ $k ] ) && is_numeric( $leg[ $k ] ) && (float) $leg[ $k ] > 0 ? (float) $leg[ $k ] : null;
			};
			$out_t = $calc( $sell_leg );
			$in_t  = $calc( $buy_leg );
			if ( null === $out_t && null === $in_t ) {
				continue;
			}
			// the branch table keeps the counter prices (ExchangeRate, CAD per unit) of the legs that exist
			$sell = null !== $out_t && is_numeric( $sell_leg['ExchangeRate'] ?? null ) ? (float) $sell_leg['ExchangeRate'] : null;
			$buy  = null !== $in_t && is_numeric( $buy_leg['ExchangeRate'] ?? null ) ? (float) $buy_leg['ExchangeRate'] : null;
			$meta = $names[ $code ] ?? array( $code, '' );
			$rows[] = array(
				'currency'     => $code,
				'conversion'   => 'CAD/' . $code,
				'limitCurrency' => $code,
				'name'         => $meta[0],
				'flag'         => $meta[1] ? 'https://flagcdn.com/' . $meta[1] . '.svg' : null,
				'buy'          => $buy,
				'sell'         => $sell,
				'buyText'      => null !== $buy ? (string) $buy_leg['ExchangeRate'] : null,
				'sellText'     => null !== $sell ? (string) $sell_leg['ExchangeRate'] : null,
				'rateToBase'   => null !== $in_t ? (float) $in_t : null,
				'rateFromBase' => null !== $out_t ? (float) $out_t : null,
				'legs'         => array(
					'out'     => null !== $out_t ? (float) $out_t : null,
					'in'      => null !== $in_t ? (float) $in_t : null,
					'outText' => $out_t,
					'inText'  => $in_t,
					'outMin'  => null !== $out_t ? $lim( $sell_leg, 'BaseMinAmount' ) : null,
					'outMax'  => null !== $out_t ? $lim( $sell_leg, 'BaseMaxAmount' ) : null,
					'inMin'   => null !== $in_t ? $lim( $buy_leg, 'BaseMinAmount' ) : null,
					'inMax'   => null !== $in_t ? $lim( $buy_leg, 'BaseMaxAmount' ) : null,
					'outCadMin' => null !== $out_t ? $lim( $sell_leg, 'QuoteMinAmount' ) : null,
					'outCadMax' => null !== $out_t ? $lim( $sell_leg, 'QuoteMaxAmount' ) : null,
					'inCadMin'  => null !== $in_t ? $lim( $buy_leg, 'QuoteMinAmount' ) : null,
					'inCadMax'  => null !== $in_t ? $lim( $buy_leg, 'QuoteMaxAmount' ) : null,
				),
			);
		}
	}
	if ( $rows ) {
		set_transient( $key . '_last', $rows, DAY_IN_SECONDS );
		return $rows;
	}
	set_transient( $key . '_down', 1, 10 );
	return $last;
}

/** The site's own rates route (live, see rls_rates_data), or '' when RemitLand Rates is missing. */
function rls_rates_url() {
	return rest_url( 'remitland-site/v1/rates' );
}

add_action( 'rest_api_init', 'rls_rates_route' );
function rls_rates_route() {
	register_rest_route(
		'remitland-site/v1',
		'/rates',
		array(
			'methods'             => 'GET',
			'permission_callback' => '__return_true',
			'callback'            => function () {
				// Never from a page cache (host, CDN or cache plugin): a cached copy kept serving the rates of a CRM
				// the site no longer pointed at (RemitLand Rates 1.3.0 notes, 12 Nov 2026).
				if ( ! defined( 'DONOTCACHEPAGE' ) ) {
					define( 'DONOTCACHEPAGE', true );
				}
				@ini_set( 'serialize_precision', '-1' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.PHP.IniSet -- 1.4, not 1.3999999999999999
				$data = rls_rates_data( true );
				$body = $data ? $data : array( 'currencies' => array() );
				// the banks' published rates ride along (read on a schedule, see banks.php)
				$body['banks'] = rls_banks_public();
				$res  = new WP_REST_Response( $body, $data ? 200 : 503 );
				foreach ( wp_get_nocache_headers() as $k => $v ) {
					if ( false !== $v ) {
						$res->header( $k, $v );
					}
				}
				$res->header( 'Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0, private' );
				$res->header( 'X-Accel-Expires', '0' );
				return $res;
			},
		)
	);
}

/** Online FX rows: RemitLand Rates 1.1.0 sends them as onlineFx.currencies (empty until the CRM provides them). */
function rls_online_rows( $data ) {
	if ( ! empty( $data['onlineFx']['currencies'] ) && is_array( $data['onlineFx']['currencies'] ) ) {
		return $data['onlineFx']['currencies'];
	}
	return ! empty( $data['online'] ) && is_array( $data['online'] ) ? $data['online'] : array();
}

/** Connection summary for the admin screen. */
function rls_rates_status() {
	if ( ! function_exists( 'rl_get_rates' ) ) {
		return array( 'state' => 'missing', 'count' => 0, 'online' => false );
	}
	$data = rls_rates_data();
	if ( ! $data ) {
		return array( 'state' => 'empty', 'count' => 0, 'online' => false );
	}
	return array(
		'state'  => 'ok',
		'count'  => count( $data['currencies'] ),
		'online' => (bool) rls_online_rows( $data ),
	);
}

/**
 * A new CRM address, token or branch in Settings → RemitLand Rates, or a new API address in Settings → RemitLand
 * Bank Notes, takes effect on the site at once. The two un-keyed copies up to 2.7.55 are removed as well.
 */
add_action( 'update_option_rl_rates_settings', 'rls_rates_flush' );
add_action( 'add_option_rl_rates_settings', 'rls_rates_flush' );
add_action( 'update_option_rlbn_settings', 'rls_rates_flush' );
add_action( 'add_option_rlbn_settings', 'rls_rates_flush' );
function rls_rates_flush() {
	delete_transient( 'rls_rates_cache' );
	delete_transient( 'rls_online_cache' );
	delete_transient( 'rls_notes_rows' );
	delete_transient( 'rls_notes_rows_last' );
	$api = rls_notes_api();
	if ( '' !== $api ) {
		delete_transient( 'rls_notes_rows_' . md5( $api ) . '_down' );
	}
}

