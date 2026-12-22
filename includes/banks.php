<?php
/**
 * Bank comparison (user, Nov 13): the calculators compare RemitLand with the rates the big banks publish on their own
 * websites, read by WordPress on a schedule. Cash (bank notes) and non-cash (online FX) are kept apart.
 *
 *   TD          cash + non-cash  https://ix0.apps.td.com/en/fxcal/ (the rates are embedded in the page)
 *   RBC         cash             https://www.rbcroyalbank.com/cgi-bin/foreign-exchange/ratelist.cgi?do=table
 *               non-cash         RBC's converter (multi-proxy.cgi), one call per currency and direction
 *   BMO         cash             https://www.bmo.com/api/rates/fx.json ("NA" = over the counter cash; BMO's page says
 *                                these rates apply to over-the-counter cash only, so no non-cash rates are taken)
 *   Scotiabank  non-cash         https://dmtsms.scotiabank.com/api/rates/fxr (Scotiabank publishes no cash rates)
 *   CIBC        publishes no rates. Banks without a published rate for a tab are shown as estimates (marked est.)
 *               from their typical margin on the published banks' midpoint (live-rates.ts, user Nov 13).
 *
 * Every rate is stored the same way: CAD per 1 unit of the currency, `buy` = what the bank pays a customer who sells
 * it the currency, `sell` = what a customer pays the bank for it. These are unofficial public feeds: a bank can change
 * or close one at any time. A feed that fails keeps its last good copy for up to 24 hours; after that the bank is
 * shown as an estimate, marked as such.
 */

defined( 'ABSPATH' ) || exit;

const RLS_BANKS_FRESH = 1800;  // read again after 30 minutes
const RLS_BANKS_STALE = 86400; // a bank's last good copy is used for up to 24 hours

/** Public data for the page and the rates route: [ 'updated' => ISO time, 'list' => [ bank, ... ] ]. */
function rls_banks_public() {
	$all = get_option( 'rls_banks', array() );
	if ( ! is_array( $all ) ) {
		$all = array();
	}
	// stale or never read: refresh in the background (WP-Cron), never while a visitor waits
	$at = isset( $all['at'] ) ? (int) $all['at'] : 0;
	if ( time() - $at > RLS_BANKS_FRESH && ! wp_next_scheduled( 'rls_refresh_banks' ) ) {
		wp_schedule_single_event( time(), 'rls_refresh_banks' );
	}
	$list = array();
	foreach ( rls_bank_names() as $id => $name ) {
		$b = isset( $all['banks'][ $id ] ) ? $all['banks'][ $id ] : null;
		if ( ! $b || time() - (int) $b['at'] > RLS_BANKS_STALE ) {
			continue;
		}
		$list[] = array(
			'id'     => $id,
			'name'   => $name,
			'cash'   => (object) $b['cash'],
			'online' => (object) $b['online'],
			'at'     => gmdate( 'c', (int) $b['at'] ),
		);
	}
	return array(
		'updated' => $at ? gmdate( 'c', $at ) : null,
		'list'    => $list,
	);
}

function rls_bank_names() {
	return array(
		'td'   => 'TD',
		'rbc'  => 'RBC',
		'bmo'  => 'BMO',
		'scotia' => 'Scotiabank',
	);
}

add_action( 'rls_refresh_banks', 'rls_refresh_banks' );
/** Reads every bank; a bank whose read fails keeps its previous copy (and its time). */
function rls_refresh_banks() {
	$all = get_option( 'rls_banks', array() );
	if ( ! is_array( $all ) ) {
		$all = array();
	}
	$all['banks'] = isset( $all['banks'] ) && is_array( $all['banks'] ) ? $all['banks'] : array();
	$want         = rls_bank_currencies();
	foreach ( array( 'td', 'rbc', 'bmo', 'scotia' ) as $id ) {
		$got = call_user_func( 'rls_bank_read_' . $id, $want );
		if ( $got && ( $got['cash'] || $got['online'] ) ) {
			$got['at']           = time();
			$all['banks'][ $id ] = $got;
		}
	}
	$all['at'] = time();
	update_option( 'rls_banks', $all, false );
	return $all;
}

/** Currencies worth reading where a bank needs one call each (RBC non-cash): RemitLand's online list plus the core. */
function rls_bank_currencies() {
	$codes = array( 'USD', 'EUR', 'GBP' );
	$data  = function_exists( 'rls_rates_data' ) ? rls_rates_data() : null;
	foreach ( (array) ( $data ? rls_online_rows( $data ) : array() ) as $r ) {
		if ( ! empty( $r['currency'] ) && preg_match( '/^[A-Z]{3}$/', $r['currency'] ) ) {
			$codes[] = $r['currency'];
		}
	}
	return array_slice( array_values( array_unique( array_diff( $codes, array( 'CAD' ) ) ) ), 0, 10 );
}

/** GET with a short timeout; the body, or null. */
function rls_bank_get( $url ) {
	$res = wp_remote_get(
		$url,
		array(
			'timeout'     => 8,
			'redirection' => 2,
			'headers'     => array(
				'Accept'          => 'application/json, text/html;q=0.9, */*;q=0.8',
				'Accept-Language' => 'en-CA,en;q=0.9',
			),
		)
	);
	if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
		return null;
	}
	$body = wp_remote_retrieve_body( $res );
	return '' === $body ? null : $body;
}

/** A positive number from a feed value, or null ("N/A", empty, 0). */
function rls_bank_num( $v ) {
	if ( ! is_numeric( $v ) ) {
		return null;
	}
	$n = (float) $v;
	return $n > 0 ? $n : null;
}

/** [ 'USD' => [ buy, sell ] ] keeping only currencies with at least one side. */
function rls_bank_pair( &$list, $code, $buy, $sell ) {
	$code = strtoupper( trim( (string) $code ) );
	$buy  = rls_bank_num( $buy );
	$sell = rls_bank_num( $sell );
	if ( preg_match( '/^[A-Z]{3}$/', $code ) && 'CAD' !== $code && ( $buy || $sell ) ) {
		$list[ $code ] = array( $buy, $sell );
	}
}

/* ---------------------------------------------------------------- TD */

function rls_bank_read_td( $want ) {
	$html = rls_bank_get( 'https://ix0.apps.td.com/en/fxcal/' );
	if ( ! $html || ! preg_match( '#<script id="ng-state" type="application/json">(.*?)</script>#s', $html, $m ) ) {
		return null;
	}
	$state = json_decode( $m[1], true );
	if ( ! is_array( $state ) ) {
		return null;
	}
	$cash   = array();
	$online = array();
	foreach ( $state as $key => $val ) {
		if ( false !== strpos( $key, 'non-cash' ) && ! empty( $val['body']['conversionTableFXCAL'] ) ) {
			// tiers by amount: the first (smallest) tier of each currency is the everyday rate
			foreach ( $val['body']['conversionTableFXCAL'] as $row ) {
				$code = isset( $row['currencyCode'] ) ? strtoupper( $row['currencyCode'] ) : '';
				if ( $code && ! isset( $online[ $code ] ) ) {
					rls_bank_pair( $online, $code, $row['currencyRateRec'] ?? null, $row['currencyRatePay'] ?? null );
				}
			}
		} elseif ( false !== strpos( $key, 'cash-rates' ) && isset( $val['body'] ) ) {
			// XML turned into nodes: RateSubCategory "RecC CAD" = the customer sells (receives CAD), "PayC CAD" = buys
			$sides = array();
			$walk  = function ( $node, $cat ) use ( &$walk, &$sides ) {
				if ( ! is_array( $node ) ) {
					return;
				}
				if ( isset( $node['tagName'] ) ) {
					if ( 'RateSubCategory' === $node['tagName'] && isset( $node['attributes']['ID'] ) ) {
						$cat = $node['attributes']['ID'];
					}
					if ( 'Rate' === $node['tagName'] && in_array( $cat, array( 'RecC CAD', 'PayC CAD' ), true ) ) {
						$name = '';
						$value = null;
						foreach ( (array) $node['children'] as $c ) {
							if ( isset( $c['tagName'] ) && 'Name' === $c['tagName'] ) {
								$name = (string) ( $c['children'][0] ?? '' );
							} elseif ( isset( $c['tagName'] ) && 'Value' === $c['tagName'] ) {
								$value = $c['children'][0] ?? null;
							}
						}
						$code = strtoupper( strtok( $name, ',' ) );
						$sides[ $code ][ 'RecC CAD' === $cat ? 0 : 1 ] = $value;
						return;
					}
					foreach ( (array) ( $node['children'] ?? array() ) as $c ) {
						$walk( $c, $cat );
					}
					return;
				}
				foreach ( $node as $c ) {
					$walk( $c, $cat );
				}
			};
			$walk( $val['body'], '' );
			foreach ( $sides as $code => $s ) {
				rls_bank_pair( $cash, $code, $s[0] ?? null, $s[1] ?? null );
			}
		}
	}
	return array( 'cash' => $cash, 'online' => $online );
}

/* ---------------------------------------------------------------- RBC */

function rls_bank_read_rbc( $want ) {
	$cash = array();
	$body = rls_bank_get( 'https://www.rbcroyalbank.com/cgi-bin/foreign-exchange/ratelist.cgi?do=table' );
	$json = $body ? json_decode( $body, true ) : null;
	if ( is_array( $json ) && ! empty( $json['rates'] ) ) {
		foreach ( $json['rates'] as $code => $r ) {
			rls_bank_pair( $cash, $code, $r['buy'] ?? null, $r['sell'] ?? null );
		}
	}
	// non-cash: RBC's converter, per currency: selling it to RBC (frate) and buying it from RBC (trate)
	$online = array();
	$base   = 'https://www.rbcroyalbank.com/cgi-bin/banking-services/foreign-exchange/multi-proxy.cgi/api/rates/currencies';
	foreach ( $want as $code ) {
		$sell_to = rls_bank_get( add_query_arg( array( 'do' => 'conv', 'from' => $code, 'to' => 'CAD', 'trade' => 'sell', 'amount' => 1000 ), $base ) );
		$buy_fr  = rls_bank_get( add_query_arg( array( 'do' => 'conv', 'from' => 'CAD', 'to' => $code, 'trade' => 'sell', 'amount' => 1000 ), $base ) );
		$a       = $sell_to ? json_decode( $sell_to, true ) : null;
		$b       = $buy_fr ? json_decode( $buy_fr, true ) : null;
		rls_bank_pair( $online, $code, $a['frate'] ?? null, $b['trate'] ?? null );
	}
	return array( 'cash' => $cash, 'online' => $online );
}

/* ---------------------------------------------------------------- BMO */

function rls_bank_read_bmo( $want ) {
	$body = rls_bank_get( 'https://www.bmo.com/api/rates/fx.json' );
	$json = $body ? json_decode( $body, true ) : null;
	if ( ! is_array( $json ) || ( empty( $json['FX'] ) && empty( $json['FXLong'] ) ) ) {
		return null;
	}
	$cash   = array();
	$online = array();
	// FXLong has every currency, FX only the main ones; both carry the over-the-counter cash tier "NA"
	foreach ( array( 'FXLong', 'FX' ) as $set ) {
		foreach ( (array) ( $json[ $set ] ?? array() ) as $code => $tiers ) {
			if ( isset( $tiers['NA'] ) ) {
				rls_bank_pair( $cash, $code, $tiers['NA']['BUY'] ?? null, $tiers['NA']['SELL'] ?? null );
			}
		}
	}
	return array( 'cash' => $cash, 'online' => $online );
}

/* ---------------------------------------------------------------- Scotiabank */

function rls_bank_read_scotia( $want ) {
	$body = rls_bank_get( 'https://dmtsms.scotiabank.com/api/rates/fxr' );
	$json = $body ? json_decode( $body, true ) : null;
	if ( ! is_array( $json ) || empty( $json['data'] ) ) {
		return null;
	}
	$online = array();
	foreach ( $json['data'] as $r ) {
		// CLIENT_BUY = the customer buys the currency (pays CAD), CLIENT_SELL = the customer sells it
		rls_bank_pair( $online, $r['CURRENCY_CODE'] ?? '', $r['CLIENT_SELL'] ?? null, $r['CLIENT_BUY'] ?? null );
	}
	return array( 'cash' => array(), 'online' => $online );
}
