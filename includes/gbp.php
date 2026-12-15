<?php
/**
 * GBP Post Autopilot (client screen). Connects the customer's Google Business
 * Profile and configures automatic posting. All the heavy lifting (OAuth,
 * drafting, publishing, scheduling) happens on the Write Rank Build server;
 * this screen talks to it and shows the status.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function wrbc_gbp_url() { return admin_url( 'admin.php?page=wrb-gbp' ); }

/* Small guard for this screen's AJAX (page-level nonce, not per-post). */
function wrbc_gbp_guard() {
	if ( ! check_ajax_referer( 'wrbc_gbp', 'nonce', false ) || ! current_user_can( 'edit_posts' ) ) {
		wp_send_json_error( array( 'message' => 'Invalid request. Reload the page and try again.' ), 403 );
	}
}

/* Site info passed to the server so posts are drafted from this site. */
function wrbc_gbp_site() {
	return array( 'site_url' => home_url( '/' ), 'site_name' => get_bloginfo( 'name' ), 'site_desc' => get_bloginfo( 'description' ) );
}

function wrbc_gbp_page() {
	if ( ! current_user_can( 'edit_posts' ) ) return;
	wrbc_refresh_account();
	$status = wrbc_api( 'POST', 'gbp/status', array() );
	$loaded = ! is_wp_error( $status );
	$err    = $loaded ? '' : $status->get_error_message();
	if ( ! $loaded ) $status = array();
	$acc    = (array) wrbc_opt( 'account' );

	$connected  = ! empty( $status['connected'] );
	$configured = ! empty( $status['configured'] );
	$has_loc    = ! empty( $status['location'] );
	$enabled    = ! empty( $status['enabled'] );
	$per        = (int) ( $status['per_credit'] ?? 4 );
	$slots      = (int) ( $status['gbp_slots'] ?? 0 );
	// Show the real account balance even if the Business Profile service call didn't come back.
	$credits    = (int) ( $status['credits'] ?? ( $acc['credits'] ?? 0 ) );
	$notice     = isset( $_GET['wrb_gbp'] ) ? sanitize_key( wp_unslash( $_GET['wrb_gbp'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only flag from the OAuth return.

	wp_enqueue_style( 'wrbc-admin', WRBC_URL . 'assets/admin.css', array(), WRBC_VER );
	wp_enqueue_script( 'wrbc-gbp', WRBC_URL . 'assets/gbp.js', array(), WRBC_VER, true );
	wp_localize_script( 'wrbc-gbp', 'WRBCG', array(
		'ajax'   => admin_url( 'admin-ajax.php' ),
		'nonce'  => wp_create_nonce( 'wrbc_gbp' ),
		'page'   => wrbc_gbp_url(),
		'status' => $status,
	) );

	$cadence_labels = array( 'weekly' => 'Once a week', 'twice_weekly' => 'Twice a week', 'biweekly' => 'Every two weeks', 'monthly' => 'Once a month' );
	?>
	<div class="wrap wrbc wrbh wrbcg">
		<?php wrbc_hub_header( 'GBP Autopilot', 'Keep your Google Business Profile active, automatically', true ); ?>
		<?php wrbc_hub_how(
			'This keeps your Google Business Profile active for you. On the schedule you pick, it writes a short, honest update from your latest blog post or product and posts it to your Business Profile automatically. It never invents an offer, discount, price or claim &mdash; it only uses what&rsquo;s really on your site.',
			array(
				'<strong>Connect</strong> your Google Business Profile with the button below &mdash; you sign in with Google and approve access.',
				'<strong>Pick the location</strong> you want to post to.',
				'<strong>Choose how often</strong> and what to post from, then switch Autopilot on. You can turn it off any time.',
			),
			'1 credit covers several posts, and a post that fails to publish is refunded automatically.'
		); ?>

		<?php if ( 'connected' === $notice ) : ?>
			<div class="notice notice-success inline"><p>Your Google Business Profile is connected. Pick a location below.</p></div>
		<?php elseif ( 'error' === $notice ) : ?>
			<div class="notice notice-error inline"><p>That connection didn't finish. Please try connecting again.</p></div>
		<?php endif; ?>

		<?php if ( ! $loaded ) : ?>
			<div class="wrbc-card"><h2>Couldn&rsquo;t load your Business Profile status</h2><p>We couldn&rsquo;t reach the Write Rank Build service for this feature just now, so the connection can&rsquo;t be set up on this screen yet. Your account and your <strong><?php echo esc_html( $credits ); ?> credits</strong> are safe. Reload in a minute; if it keeps happening, it&rsquo;s on our end to switch on.</p></div>

		<?php elseif ( ! $configured ) : ?>
			<div class="wrbc-card"><h2>Almost ready</h2><p>Google Business Profile posting isn't switched on for your account yet. Check back soon.</p></div>

		<?php elseif ( ! $connected ) : ?>
			<div class="wrbc-card">
				<h2>Connect your Google Business Profile</h2>
				<p>We'll draft a short post from your latest content and publish it to your Business Profile on the schedule you choose. You stay in control: turn it off any time, and nothing with a made-up offer or claim ever gets posted.</p>
				<p><button type="button" class="button button-primary button-hero" id="wrbcg-connect">Connect Google Business Profile</button></p>
				<p class="description">You'll sign in with Google and approve access to manage your Business Profile. We only use it to publish the posts you set up here.</p>
			</div>

		<?php else : ?>
			<div class="wrbc-card">
				<h2>1. Which Business Profile location?</h2>
				<?php if ( $has_loc ) : ?>
					<p>Posting to: <strong><?php echo esc_html( $status['location_title'] ?: $status['location'] ); ?></strong> · <button type="button" class="button-link" id="wrbcg-change-loc">Change</button></p>
				<?php endif; ?>
				<div id="wrbcg-loc-wrap" <?php echo $has_loc ? 'hidden' : ''; ?>>
					<p><button type="button" class="button" id="wrbcg-load-loc">Load my locations</button></p>
					<div id="wrbcg-loc-list"></div>
				</div>
			</div>

			<div class="wrbc-card" <?php echo $has_loc ? '' : 'style="opacity:.5;pointer-events:none"'; ?> id="wrbcg-config">
				<h2>2. How often, and from what?</h2>
				<p>
					<label><strong>Post</strong>
						<select id="wrbcg-cadence">
							<?php foreach ( $cadence_labels as $k => $lab ) : ?>
								<option value="<?php echo esc_attr( $k ); ?>" <?php selected( ( $status['cadence'] ?? 'weekly' ), $k ); ?>><?php echo esc_html( $lab ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
				</p>
				<p><label><input type="checkbox" id="wrbcg-recent" <?php checked( ! empty( $status['use_recent'] ) ); ?>> Share my latest blog posts</label></p>
				<p><label><input type="checkbox" id="wrbcg-products" <?php checked( ! empty( $status['use_products'] ) ); ?>> Share my products <span class="description">(WooCommerce stores)</span></label></p>
				<p><label><input type="checkbox" id="wrbcg-evergreen" <?php checked( ! empty( $status['use_evergreen'] ) ); ?>> When there's nothing new to share, write a general update about my business <span class="description">(from your site description only)</span></label></p>
				<p>
					<label class="wrbcg-switch"><input type="checkbox" id="wrbcg-enabled" <?php checked( $enabled ); ?>> <strong>Autopilot <?php echo $enabled ? 'is on' : 'is off'; ?></strong></label>
				</p>
				<p>
					<button type="button" class="button button-primary" id="wrbcg-save">Save settings</button>
					<button type="button" class="button" id="wrbcg-run">Post one now</button>
					<span class="wrbcg-status description" id="wrbcg-savestatus"></span>
				</p>
				<p class="description">1 credit covers <?php echo (int) $per; ?> posts. A post that fails to publish is refunded. <?php if ( $enabled && ! empty( $status['next_due'] ) ) : ?>Next post around <strong><?php echo esc_html( wp_date( 'M j, g:i a', (int) $status['next_due'] ) ); ?></strong>.<?php endif; ?></p>
				<?php if ( ! empty( $status['last_error'] ) ) : ?><p class="notice notice-warning inline"><?php echo esc_html( $status['last_error'] ); ?></p><?php endif; ?>
			</div>

			<?php if ( ! empty( $status['history'] ) ) : ?>
				<div class="wrbc-card">
					<h2>Recent posts</h2>
					<ul class="wrbcg-hist">
						<?php foreach ( $status['history'] as $h ) : ?>
							<li>
								<span class="wrbcg-when"><?php echo esc_html( wp_date( 'M j', (int) ( $h['when'] ?? 0 ) ) ); ?></span>
								<span class="wrbcg-sum"><?php echo esc_html( $h['summary'] ?? '' ); ?></span>
								<?php if ( ! empty( $h['search'] ) ) : ?> <a href="<?php echo esc_url( $h['search'] ); ?>" target="_blank" rel="noopener">view</a><?php endif; ?>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>

			<p><button type="button" class="button-link wrbcg-danger" id="wrbcg-disconnect">Disconnect this Business Profile</button></p>
		<?php endif; ?>
	</div>
	<?php
}

/* ------------------------------------------------------------------ AJAX */
add_action( 'wp_ajax_wrbc_gbp_connect', function () {
	wrbc_gbp_guard();
	$res = wrbc_api( 'POST', 'gbp/connect', array( 'return' => wrbc_gbp_url() ) );
	if ( is_wp_error( $res ) ) wp_send_json_error( array( 'message' => $res->get_error_message() ) );
	wp_send_json_success( array( 'url' => $res['url'] ?? '' ) );
} );

add_action( 'wp_ajax_wrbc_gbp_locations', function () {
	wrbc_gbp_guard();
	$res = wrbc_api( 'POST', 'gbp/locations', array(), 60 );
	if ( is_wp_error( $res ) ) wp_send_json_error( array( 'message' => $res->get_error_message() ) );
	wp_send_json_success( array( 'locations' => $res['locations'] ?? array() ) );
} );

add_action( 'wp_ajax_wrbc_gbp_save', function () {
	wrbc_gbp_guard();
	$body = wrbc_gbp_site();
	foreach ( array( 'location', 'location_title', 'cadence' ) as $k ) {
		if ( isset( $_POST[ $k ] ) ) $body[ $k ] = sanitize_text_field( wp_unslash( $_POST[ $k ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- guard checked above.
	}
	foreach ( array( 'use_recent', 'use_products', 'use_evergreen', 'enabled' ) as $k ) {
		if ( isset( $_POST[ $k ] ) ) $body[ $k ] = ( '1' === (string) wp_unslash( $_POST[ $k ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	}
	$res = wrbc_api( 'POST', 'gbp/settings', $body, 60 );
	if ( is_wp_error( $res ) ) wp_send_json_error( array( 'message' => $res->get_error_message() ) );
	wp_send_json_success( array( 'status' => $res ) );
} );

add_action( 'wp_ajax_wrbc_gbp_run', function () {
	wrbc_gbp_guard();
	$res = wrbc_api( 'POST', 'gbp/run', array(), 120 );
	if ( is_wp_error( $res ) ) wp_send_json_error( array( 'message' => $res->get_error_message() ) );
	wp_send_json_success( array( 'status' => $res ) );
} );

add_action( 'wp_ajax_wrbc_gbp_disconnect', function () {
	wrbc_gbp_guard();
	$res = wrbc_api( 'POST', 'gbp/disconnect', array() );
	if ( is_wp_error( $res ) ) wp_send_json_error( array( 'message' => $res->get_error_message() ) );
	wp_send_json_success( array( 'ok' => true ) );
} );
