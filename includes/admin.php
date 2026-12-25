<?php
/**
 * Admin screen: RemitLand Site: prepare drafts, preview, publish all, undo, contact settings.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', 'rls_admin_menu' );
function rls_admin_menu() {
	add_menu_page( 'RemitLand Site', 'RemitLand Site', 'manage_options', 'remitland-site', 'rls_admin_page', 'dashicons-admin-site-alt3', 3 );
	add_submenu_page( 'remitland-site', 'RemitLand Site', 'Pages', 'manage_options', 'remitland-site', 'rls_admin_page' );
}

add_action( 'admin_post_rls_action', 'rls_admin_action' );
function rls_admin_action() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'remitland-site' ) );
	}
	check_admin_referer( 'rls_action' );
	$do  = isset( $_POST['rls_do'] ) ? sanitize_key( wp_unslash( $_POST['rls_do'] ) ) : '';
	$msg = '';
	if ( 'prepare' === $do ) {
		$r   = rls_prepare_pages();
		$msg = 'prepared';
	} elseif ( 'publish' === $do ) {
		rls_publish_all();
		$msg = 'published';
	} elseif ( 'undo' === $do ) {
		rls_unpublish_all();
		$msg = 'undone';
	} elseif ( 'settings' === $do ) {
		$email = isset( $_POST['rls_contact_email'] ) ? sanitize_email( wp_unslash( $_POST['rls_contact_email'] ) ) : '';
		if ( is_email( $email ) ) {
			update_option( 'rls_contact_email', $email, false );
		}
		$msg = 'saved';
	} elseif ( 'booking' === $do ) {
		update_option( 'rls_booking_on', ! empty( $_POST['rls_booking_on'] ), false );
		update_option( 'rls_booking_demo', ! empty( $_POST['rls_booking_demo'] ), false );
		$msg = 'saved';
	}
	rls_purge_caches();
	wp_safe_redirect( add_query_arg( array( 'page' => 'remitland-site', 'rls_msg' => $msg ), admin_url( 'admin.php' ) ) );
	exit;
}

function rls_admin_button( $do, $label, $class = 'button button-primary', $confirm = '' ) {
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline-block;margin:0 8px 8px 0"' . ( $confirm ? ' onsubmit="return confirm(' . esc_attr( wp_json_encode( $confirm ) ) . ')"' : '' ) . '>';
	wp_nonce_field( 'rls_action' );
	echo '<input type="hidden" name="action" value="rls_action"><input type="hidden" name="rls_do" value="' . esc_attr( $do ) . '">';
	echo '<button type="submit" class="' . esc_attr( $class ) . '">' . esc_html( $label ) . '</button></form>';
}

function rls_admin_page() {
	$state  = rls_state();
	$notice = isset( $_GET['rls_msg'] ) ? sanitize_key( wp_unslash( $_GET['rls_msg'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$texts  = array(
		'prepared'  => 'Draft pages are ready. Nothing has changed for visitors yet: use the Preview links to check every page.',
		'published' => 'Published. The new design is now live and the homepage is your front page.',
		'undone'    => 'Undone. Visitors see the site exactly as before. Your prepared pages are kept as drafts.',
		'saved'     => 'Settings saved.',
	);
	$replacing = array();
	$rows      = array();
	foreach ( rls_routes() as $route => $info ) {
		if ( ! empty( $info['redirect'] ) ) {
			continue; // retired pages are gone; only their old address forwards (not listed)
		}
		$id      = rls_page_for_route( $route );
		$status  = $id ? get_post_status( $id ) : '';
		$created = $id && get_post_meta( $id, '_rls_created', true );
		if ( ! $id ) {
			$existing = rls_find_existing_page( $info['slug'] );
			$label    = $existing ? 'Existing page: will show the new design after publishing' : 'Not prepared yet';
		} elseif ( 'live' === $state && 'publish' === $status ) {
			$label = 'Live';
		} elseif ( $created ) {
			$label = 'New draft';
		} else {
			$label = 'Existing page (' . $status . '): will show the new design after publishing';
		}
		if ( 'live' !== $state && ( $id && ! $created || ! $id && rls_find_existing_page( $info['slug'] ) ) ) {
			$replacing[] = '/' . $info['slug'] . '/';
		}
		$rows[] = array( $route, $info, $id, $label );
	}
	?>
	<div class="wrap">
		<h1>RemitLand Site</h1>
		<?php if ( isset( $texts[ $notice ] ) ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php echo esc_html( $texts[ $notice ] ); ?></p></div>
		<?php endif; ?>

		<p style="font-size:14px;max-width:820px">
			<?php
			if ( 'live' === $state ) {
				echo '<strong>Status: Live.</strong> The RemitLand design is showing on the pages below. Pages that are not part of the design are in Pages > Bin for 30 days.';
				if ( rls_pending_routes() ) {
					echo '<br><strong style="color:#b32d2e">This update adds new pages that are not live yet.</strong> Preview them below, then click "Publish … new pages".';
				}
			} elseif ( 'staged' === $state ) {
				echo '<strong>Status: Drafts ready: not live.</strong> Preview the pages, then click "Publish all" when you are happy.';
			} else {
				echo '<strong>Status: Not started.</strong> Step 1 creates the pages as drafts. Visitors will not see anything until you publish.';
			}
			?>
		</p>

		<div style="margin:16px 0 8px">
			<?php
			if ( 'off' === $state ) {
				rls_admin_button( 'prepare', '1. Create draft pages' );
			}
			if ( 'staged' === $state ) {
				echo '<a class="button" style="margin:0 8px 8px 0" target="_blank" href="' . esc_url( rls_preview_url( '' ) ) . '">Preview homepage</a>';
				$confirm = "Publish the RemitLand design now?\n\nThe homepage will become your front page. Every page that is not part of the design moves to Pages > Bin (restorable for 30 days).";
				if ( $replacing ) {
					$confirm .= "\n\nThese existing pages will show the new design (their current content is kept and comes back if you click Undo):\n" . implode( "\n", $replacing );
				}
				rls_admin_button( 'publish', '2. Publish all', 'button button-primary', $confirm );
			}
			if ( 'live' === $state ) {
				$pending = rls_pending_routes();
				if ( $pending ) {
					$names   = array();
					$takeover = array();
					foreach ( $pending as $route ) {
						$info    = rls_routes()[ $route ];
						$names[] = $info['title'];
						$id      = rls_page_for_route( $route ) ? rls_page_for_route( $route ) : rls_find_existing_page( $info['slug'] );
						if ( $id && ! get_post_meta( $id, '_rls_created', true ) ) {
							$takeover[] = '/' . $info['slug'] . '/';
						}
					}
					$confirm = 'Publish ' . count( $pending ) . " new page(s) from this update?\n\n" . implode( "\n", $names );
					if ( $takeover ) {
						$confirm .= "\n\nThese existing pages will show the new design (their current content is kept and comes back if you click Undo):\n" . implode( "\n", $takeover );
					}
					rls_admin_button( 'publish', 'Publish ' . count( $pending ) . ' new page' . ( 1 === count( $pending ) ? '' : 's' ) . ' from this update', 'button button-primary', $confirm );
				}
				echo '<a class="button' . ( $pending ? '' : ' button-primary' ) . '" style="margin:0 8px 8px 0" target="_blank" href="' . esc_url( home_url( '/' ) ) . '">View site</a>';
				rls_admin_button( 'undo', 'Undo: restore the previous site', 'button', "Unpublish the RemitLand design and restore the previous front page?\n\nPages moved to the Bin by the clean-up stay there: restore any you need from Pages > Bin." );
			}
			?>
		</div>

		<table class="widefat striped" style="max-width:1100px">
			<thead><tr><th>Page</th><th>Address</th><th>Status</th><th></th></tr></thead>
			<tbody>
			<?php foreach ( $rows as list( $route, $info, $id, $label ) ) : ?>
				<tr>
					<td><strong><?php echo esc_html( '' === $route ? 'Homepage' : $info['title'] ); ?></strong></td>
					<td><code><?php echo esc_html( '' === $route ? '/ (front page)' : '/' . $info['slug'] . '/' ); ?></code></td>
					<td><?php echo esc_html( $label ); ?></td>
					<td style="white-space:nowrap">
						<?php if ( 'off' !== $state ) : ?>
							<a target="_blank" href="<?php echo esc_url( rls_preview_url( $route ) ); ?>">Preview</a>
						<?php endif; ?>
						<?php if ( $id ) : ?>
							&nbsp;·&nbsp;<a href="<?php echo esc_url( get_edit_post_link( $id ) ); ?>">Page settings</a>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>

		<h2 style="margin-top:32px">Live rates</h2>
		<?php $rls_rates = rls_rates_status(); ?>
		<p style="max-width:820px">
			<?php
			if ( 'missing' === $rls_rates['state'] ) {
				echo '<strong style="color:#b32d2e">The RemitLand Rates plugin is not active.</strong> The calculators and the Toronto rates list show "Rates are temporarily unavailable" until it is installed and activated.';
			} elseif ( 'empty' === $rls_rates['state'] ) {
				echo '<strong style="color:#b32d2e">RemitLand Rates is active but returned no rates.</strong> Check its connection under <a href="' . esc_url( admin_url( 'options-general.php?page=remitland-rates' ) ) . '">Settings → RemitLand Rates</a>.';
			} else {
				echo '<strong style="color:#1a7f37">Connected.</strong> ' . (int) $rls_rates['count'] . ' branch currencies from RemitLand Rates feed the Toronto rates list and every Bank Notes calculator, refreshed every minute. Online FX uses ' . ( $rls_rates['online'] ? 'the online rates from RemitLand Rates.' : 'indicative rates until RemitLand Rates publishes an online set.' );
			}
			?>
		</p>
		<p style="max-width:820px">
			<?php
			// Bank Notes rates, pairs and order limits come from the RemitLand API, not from RemitLand Rates (2.7.56).
			$rls_src = rls_notes_api_source();
			if ( 'constant' === $rls_src ) {
				echo '<strong>Bank Notes rates and limits:</strong> ' . esc_html( rls_notes_api() ) . ' (set in wp-config.php as RLS_NOTES_API).';
			} elseif ( 'banknotes' === $rls_src ) {
				echo '<strong>Bank Notes rates and limits:</strong> ' . esc_html( rls_notes_api() ) . ', from the API address in <a href="' . esc_url( admin_url( 'options-general.php?page=remitland-banknotes' ) ) . '">Settings → RemitLand Bank Notes</a>.';
			} else {
				echo '<strong style="color:#b32d2e">Bank Notes rates and limits: no API address set.</strong> Set it in <a href="' . esc_url( admin_url( 'options-general.php?page=remitland-banknotes' ) ) . '">Settings → RemitLand Bank Notes</a> (or RLBN_API_BASE in wp-config.php). Until then the Bank Notes calculators show no rates.';
			}
			?>
		</p>

		<p style="max-width:820px">
			<?php
			if ( '' !== rls_app_url() ) {
				echo '<strong>Sign In / Open Account:</strong> ' . esc_html( rls_app_url() ) . ( defined( 'RLS_APP_URL' ) ? ' (set in wp-config.php as RLS_APP_URL).' : ', from the App address in <a href="' . esc_url( admin_url( 'options-general.php?page=remitland-banknotes' ) ) . '">Settings → RemitLand Bank Notes</a>.' );
			} else {
				echo '<strong style="color:#b32d2e">Sign In / Open Account: no app address set.</strong> Set the App address in <a href="' . esc_url( admin_url( 'options-general.php?page=remitland-banknotes' ) ) . '">Settings → RemitLand Bank Notes</a> (or RLS_APP_URL in wp-config.php). Until then those buttons go to the Contact page.';
			}
			?>
		</p>

		<h2 style="margin-top:32px">Contact form</h2>
		<p>Requests sent from the Contact page are saved under <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=rls_message' ) ); ?>">RemitLand Site → Messages</a> and emailed to:</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'rls_action' ); ?>
			<input type="hidden" name="action" value="rls_action"><input type="hidden" name="rls_do" value="settings">
			<input type="email" name="rls_contact_email" class="regular-text" value="<?php echo esc_attr( rls_contact_to() ); ?>">
			<button type="submit" class="button">Save</button>
		</form>

		<h2 style="margin-top:32px" id="rls-booking">Bank notes booking</h2>
		<p style="max-width:820px">Online booking of foreign bank notes without an account (CAD to foreign cash; the amount limits come from the bank notes API). The process itself is the separate <strong>RemitLand Booking</strong> plugin; these two switches control it.</p>
		<?php if ( function_exists( 'rlb_status' ) ) : ?>
			<?php $rls_bk = rlb_status(); ?>
			<p style="max-width:820px"><strong style="color:<?php echo $rls_bk['ok'] ? '#1a7f37' : '#b32d2e'; ?>"><?php echo $rls_bk['ok'] ? 'RemitLand Booking is active.' : 'RemitLand Booking needs attention.'; ?></strong> <?php echo esc_html( $rls_bk['text'] ); ?></p>
		<?php else : ?>
			<p style="max-width:820px"><strong style="color:#b32d2e">RemitLand Booking is not installed or not active.</strong> The calculators show See extended rates and Sign up, as before.</p>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'rls_action' ); ?>
			<input type="hidden" name="action" value="rls_action"><input type="hidden" name="rls_do" value="booking">
			<p><label><input type="checkbox" name="rls_booking_on" value="1" <?php checked( (bool) get_option( 'rls_booking_on', false ) ); ?>> <strong>Show "Create booking"</strong>: connects the Bank Notes calculators to RemitLand Booking. Untick to hide the whole process (button and booking page).</label></p>
			<p><label><input type="checkbox" name="rls_booking_demo" value="1" <?php checked( (bool) get_option( 'rls_booking_demo', false ) ); ?>> <strong>Demo mode</strong>: the whole flow with sample data marked TEST; nothing is sent to the CRM. <span style="color:#b32d2e">Test website only.</span></label></p>
			<p><button type="submit" class="button">Save</button></p>
		</form>
	</div>
	<?php
}

/** Mark mapped pages in Pages → All Pages. */
add_filter( 'display_post_states', 'rls_post_states', 10, 2 );
function rls_post_states( $states, $post ) {
	if ( 'page' === $post->post_type && null !== rls_route_for_page( $post->ID ) ) {
		$states['rls'] = 'live' === rls_state() ? 'RemitLand design' : 'RemitLand design (not live)';
	}
	return $states;
}

/** Live site + plugin update with new pages: point the admin to the publish button. */
add_action( 'admin_notices', 'rls_pending_notice' );
function rls_pending_notice() {
	if ( ! current_user_can( 'manage_options' ) || 'live' !== rls_state() || ( isset( $_GET['page'] ) && 'remitland-site' === $_GET['page'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return;
	}
	$n = count( rls_pending_routes() );
	if ( $n ) {
		echo '<div class="notice notice-warning"><p><strong>RemitLand Site:</strong> this update adds ' . (int) $n . ' new page' . ( 1 === $n ? '' : 's' ) . ' that ' . ( 1 === $n ? 'is' : 'are' ) . ' not live yet. <a href="' . esc_url( admin_url( 'admin.php?page=remitland-site' ) ) . '">Review and publish</a></p></div>';
	}
}

/** RemitLand Rates missing: the rates on the site cannot load, so tell the admin everywhere in the dashboard. */
add_action( 'admin_notices', 'rls_rates_notice' );
function rls_rates_notice() {
	if ( ! current_user_can( 'manage_options' ) || function_exists( 'rl_get_rates' ) ) {
		return;
	}
	echo '<div class="notice notice-error"><p><strong>RemitLand Site:</strong> the RemitLand Rates plugin is not active, so the website shows "Rates are temporarily unavailable" in place of live rates. Activate RemitLand Rates under <a href="' . esc_url( admin_url( 'plugins.php' ) ) . '">Plugins</a>.</p></div>';
}

