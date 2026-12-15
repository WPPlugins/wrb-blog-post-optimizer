<?php
/**
 * Review Reply Autopilot (client screen). Uses the Google Business Profile
 * connection set up on the GBP Autopilot screen. Drafts replies to new
 * reviews and, depending on the mode, posts them automatically or holds them
 * here for your approval.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function wrbc_reviews_url() { return admin_url( 'admin.php?page=wrb-reviews' ); }

function wrbc_reviews_guard() {
	if ( ! check_ajax_referer( 'wrbc_reviews', 'nonce', false ) || ! current_user_can( 'edit_posts' ) ) {
		wp_send_json_error( array( 'message' => 'Invalid request. Reload the page and try again.' ), 403 );
	}
}

function wrbc_reviews_page() {
	if ( ! current_user_can( 'edit_posts' ) ) return;
	wrbc_refresh_account();
	$status = wrbc_api( 'POST', 'reviews/status', array() );
	$loaded = ! is_wp_error( $status );
	$err    = $loaded ? '' : $status->get_error_message();
	if ( ! $loaded ) $status = array();
	$acc    = (array) wrbc_opt( 'account' );

	$connected = ! empty( $status['gbp_connected'] );
	$enabled   = ! empty( $status['enabled'] );
	$mode      = $status['mode'] ?? 'auto_positive';
	$queue     = (array) ( $status['queue'] ?? array() );
	$per       = (int) ( $status['per_credit'] ?? 8 );
	$slots     = (int) ( $status['review_slots'] ?? 0 );
	// Show the real account balance even if the review service call didn't come back.
	$credits   = (int) ( $status['credits'] ?? ( $acc['credits'] ?? 0 ) );

	wp_enqueue_style( 'wrbc-admin', WRBC_URL . 'assets/admin.css', array(), WRBC_VER );
	wp_enqueue_script( 'wrbc-reviews', WRBC_URL . 'assets/reviews.js', array(), WRBC_VER, true );
	wp_localize_script( 'wrbc-reviews', 'WRBCR2', array(
		'ajax'  => admin_url( 'admin-ajax.php' ),
		'nonce' => wp_create_nonce( 'wrbc_reviews' ),
		'page'  => wrbc_reviews_url(),
	) );

	$cadence_labels = array( 'daily' => 'Every day', 'every3' => 'Every 3 days', 'weekly' => 'Once a week' );
	$stars = function ( $n ) { $n = (int) $n; return str_repeat( '★', $n ) . str_repeat( '☆', max( 0, 5 - $n ) ); };
	?>
	<div class="wrap wrbc wrbh wrbcr2">
		<?php wrbc_hub_header( 'Review Replies', 'Reply to your Google reviews without the daily grind', true ); ?>
		<?php wrbc_hub_how(
			'This replies to your Google reviews for you. When a new review comes in, it drafts a genuine, specific reply and &mdash; depending on the setting you choose &mdash; either posts it automatically or holds it here for your approval. Replies never promise a refund, discount or outcome you haven&rsquo;t set.',
			array(
				'<strong>Connect your Business Profile</strong> first on the GBP Autopilot screen (this uses the same Google connection).',
				'Come back here and <strong>choose how replies go out</strong> &mdash; auto-reply to happy reviews and hold the critical ones for you is the safe default.',
				'Switch Autopilot on. Anything waiting for your approval shows up lower on this page.',
			),
			'1 credit covers several replies, charged only when a reply is actually posted.'
		); ?>

		<?php if ( $err && $connected ) : ?><p class="notice notice-error inline"><?php echo esc_html( $err ); ?></p><?php endif; ?>

		<?php if ( ! $loaded ) : ?>
			<div class="wrbc-card">
				<h2>Couldn&rsquo;t load your review settings</h2>
				<p>We couldn&rsquo;t reach the Write Rank Build service for this feature just now, so it can&rsquo;t be set up on this screen yet. Your account and your <strong><?php echo esc_html( $credits ); ?> credits</strong> are safe. Reload in a minute; if it keeps happening, it&rsquo;s on our end to switch on.</p>
			</div>
		<?php elseif ( ! $connected ) : ?>
			<div class="wrbc-card">
				<h2>Connect your Business Profile first</h2>
				<p>Review Reply Autopilot uses the same Google connection as the GBP Autopilot. Connect your Business Profile there, then come back here.</p>
				<p><a class="button button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=wrb-gbp' ) ); ?>">Go to GBP Autopilot</a></p>
			</div>
		<?php else : ?>
			<div class="wrbc-card">
				<h2>Settings</h2>
				<?php if ( ! empty( $status['location_title'] ) ) : ?><p class="description">Connected to <strong><?php echo esc_html( $status['location_title'] ); ?></strong>.</p><?php endif; ?>
				<p><strong>How should replies go out?</strong></p>
				<p><label><input type="radio" name="wrbcr2-mode" value="auto_positive" <?php checked( 'auto_positive', $mode ); ?>> Auto-reply to happy reviews (4&ndash;5 stars), hold 1&ndash;3 star reviews here for me to approve <span class="description">(recommended)</span></label></p>
				<p><label><input type="radio" name="wrbcr2-mode" value="draft" <?php checked( 'draft', $mode ); ?>> Draft every reply and hold them all here for my approval</label></p>
				<p><label><input type="radio" name="wrbcr2-mode" value="auto_all" <?php checked( 'auto_all', $mode ); ?>> Auto-reply to every review <span class="description">(including critical ones &mdash; use with care)</span></label></p>
				<p>
					<label><strong>Check for new reviews</strong>
						<select id="wrbcr2-cadence">
							<?php foreach ( $cadence_labels as $k => $lab ) : ?>
								<option value="<?php echo esc_attr( $k ); ?>" <?php selected( ( $status['cadence'] ?? 'daily' ), $k ); ?>><?php echo esc_html( $lab ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
				</p>
				<p><label class="wrbcg-switch"><input type="checkbox" id="wrbcr2-enabled" <?php checked( $enabled ); ?>> <strong>Autopilot <?php echo $enabled ? 'is on' : 'is off'; ?></strong></label></p>
				<p>
					<button type="button" class="button button-primary" id="wrbcr2-save">Save settings</button>
					<button type="button" class="button" id="wrbcr2-run">Check for new reviews now</button>
					<span class="wrbcg-status description" id="wrbcr2-savestatus"></span>
				</p>
				<p class="description">1 credit covers <?php echo (int) $per; ?> replies, charged only when a reply is posted (refunded if posting fails). Replies are genuine and never promise a refund, discount or outcome you haven&rsquo;t set.</p>
				<?php if ( ! empty( $status['last_error'] ) ) : ?><p class="notice notice-warning inline"><?php echo esc_html( $status['last_error'] ); ?></p><?php endif; ?>
			</div>

			<div class="wrbc-card">
				<h2>Waiting for your approval <?php echo $queue ? '(' . count( $queue ) . ')' : ''; ?></h2>
				<?php if ( ! $queue ) : ?>
					<p class="description">Nothing waiting. Drafted replies that need your say-so will appear here.</p>
				<?php else : ?>
					<div id="wrbcr2-queue">
						<?php foreach ( $queue as $q ) : ?>
							<div class="wrbcr2-item" data-id="<?php echo esc_attr( $q['id'] ); ?>">
								<p class="wrbcr2-meta"><span class="wrbcr2-stars"><?php echo esc_html( $stars( $q['stars'] ?? 0 ) ); ?></span> <strong><?php echo esc_html( $q['reviewer'] ?? 'A customer' ); ?></strong></p>
								<?php if ( ! empty( $q['comment'] ) ) : ?><p class="wrbcr2-review">&ldquo;<?php echo esc_html( $q['comment'] ); ?>&rdquo;</p><?php endif; ?>
								<label class="wrbcf-lbl">Your reply</label>
								<textarea class="wrbcr2-reply widefat" rows="3"><?php echo esc_textarea( $q['draft'] ?? '' ); ?></textarea>
								<p><button type="button" class="button button-primary wrbcr2-approve">Approve &amp; post</button> <button type="button" class="button-link wrbcr2-skip">Skip</button> <span class="wrbcr2-st description"></span></p>
							</div>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>

			<?php if ( ! empty( $status['history'] ) ) : ?>
				<div class="wrbc-card">
					<h2>Recently posted</h2>
					<ul class="wrbcg-hist">
						<?php foreach ( $status['history'] as $h ) : ?>
							<li><span class="wrbcg-when"><?php echo esc_html( wp_date( 'M j', (int) ( $h['when'] ?? 0 ) ) ); ?></span><span class="wrbcg-sum"><?php echo esc_html( $h['reply'] ?? '' ); ?></span></li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>
		<?php endif; ?>
	</div>
	<?php
}

/* ------------------------------------------------------------------ AJAX */
add_action( 'wp_ajax_wrbc_reviews_save', function () {
	wrbc_reviews_guard();
	$body = array();
	if ( isset( $_POST['mode'] ) )    $body['mode']    = sanitize_text_field( wp_unslash( $_POST['mode'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- guard above.
	if ( isset( $_POST['cadence'] ) ) $body['cadence'] = sanitize_text_field( wp_unslash( $_POST['cadence'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	if ( isset( $_POST['enabled'] ) ) $body['enabled'] = ( '1' === (string) wp_unslash( $_POST['enabled'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$res = wrbc_api( 'POST', 'reviews/settings', $body, 45 );
	if ( is_wp_error( $res ) ) wp_send_json_error( array( 'message' => $res->get_error_message() ) );
	wp_send_json_success( array( 'status' => $res ) );
} );

add_action( 'wp_ajax_wrbc_reviews_run', function () {
	wrbc_reviews_guard();
	$res = wrbc_api( 'POST', 'reviews/run', array(), 120 );
	if ( is_wp_error( $res ) ) wp_send_json_error( array( 'message' => $res->get_error_message() ) );
	wp_send_json_success( array( 'status' => $res ) );
} );

add_action( 'wp_ajax_wrbc_reviews_approve', function () {
	wrbc_reviews_guard();
	$id   = isset( $_POST['id'] ) ? sanitize_text_field( wp_unslash( $_POST['id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$text = isset( $_POST['text'] ) ? sanitize_textarea_field( wp_unslash( $_POST['text'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$res  = wrbc_api( 'POST', 'reviews/approve', array( 'id' => $id, 'text' => $text ), 60 );
	if ( is_wp_error( $res ) ) wp_send_json_error( array( 'message' => $res->get_error_message() ) );
	wp_send_json_success( array( 'status' => $res ) );
} );

add_action( 'wp_ajax_wrbc_reviews_skip', function () {
	wrbc_reviews_guard();
	$id  = isset( $_POST['id'] ) ? sanitize_text_field( wp_unslash( $_POST['id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$res = wrbc_api( 'POST', 'reviews/skip', array( 'id' => $id ) );
	if ( is_wp_error( $res ) ) wp_send_json_error( array( 'message' => $res->get_error_message() ) );
	wp_send_json_success( array( 'ok' => true ) );
} );
