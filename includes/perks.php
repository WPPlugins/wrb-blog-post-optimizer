<?php
/**
 * Earn free credits (referral link + opt-in credit link) and a polite review request.
 * The credit link is off by default and only appears after the site owner turns it on.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/* ---------- Settings box ---------- */
function wrbc_perks_box( $acc, $s ) {
	$p = $acc['perks'] ?? array();
	?>
	<h2>Earn free credits</h2>
	<div class="wrbc-perks" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:16px;max-width:860px;margin:8px 0 8px">
		<div style="background:#fff;border:1px solid #dcdcde;border-radius:12px;padding:16px 20px">
			<h3 style="margin-top:0">Refer a friend</h3>
			<?php if ( ! empty( $p['ref_url'] ) ) : ?>
				<p>When someone you refer runs their first optimization on their own site, you get <strong><?php echo (int) $p['ref_signup']; ?> credits</strong>. When they buy credits, you get <strong><?php echo (int) $p['ref_purchase']; ?> more</strong>. They get <?php echo (int) $p['ref_new']; ?> extra free post too.</p>
				<p style="display:flex;gap:8px"><input type="text" readonly class="regular-text" id="wrbc-ref" value="<?php echo esc_attr( $p['ref_url'] ); ?>" style="flex:1"><button type="button" class="button" id="wrbc-ref-copy">Copy link</button></p>
				<?php if ( ! empty( $p['ref_stats'] ) ) : $st = $p['ref_stats']; ?>
					<p class="description"><?php echo (int) $st['signups']; ?> signed up · <?php echo (int) $st['active']; ?> started optimizing · <?php echo (int) $st['earned']; ?> credits earned</p>
				<?php endif; ?>
			<?php else : ?>
				<p class="description">Connect your account to get your referral link.</p>
			<?php endif; ?>
		</div>
		<div style="background:#fff;border:1px solid #dcdcde;border-radius:12px;padding:16px 20px">
			<h3 style="margin-top:0">Earn credits with a credit link</h3>
			<label><input type="checkbox" name="credit_link" value="1" <?php checked( ! empty( $s['credit_link'] ) ); ?>> Show “Optimized with WRB Blog Post Optimizer” under my optimized posts</label>
			<p class="description">Off by default. While it is on, you get <?php echo (int) ( $p['link_credits'] ?? 1 ); ?> free credit every month. We check that the line is visible on one of your optimized posts before adding the credit. Turn it off any time.</p>
			<?php
			$last = get_option( 'wrbc_link_claim', array() );
			if ( ! empty( $s['credit_link'] ) && ! empty( $p['link_next'] ) ) echo '<p class="description"><strong>Next free credit:</strong> ' . esc_html( wp_date( get_option( 'date_format' ), (int) $p['link_next'] ) ) . '</p>';
			elseif ( ! empty( $s['credit_link'] ) && ! empty( $last['error'] ) ) echo '<p class="description" style="color:#b32d2e">' . esc_html( $last['error'] ) . '</p>';
			?>
		</div>
	</div>
	<?php
}

/* ---------- Credit line on optimized posts (opt-in) ---------- */
function wrbc_credit_url() {
	$acc = wrbc_opt( 'account' );
	return ! empty( $acc['perks']['ref_url'] ) ? $acc['perks']['ref_url'] : WRBC_SERVER . '/blog-post-optimizer/';
}
add_filter( 'the_content', function ( $c ) {
	if ( ! wrbc_opt( 'credit_link' ) || ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() ) return $c;
	$pid = get_the_ID();
	if ( (int) $pid !== (int) get_queried_object_id() || ! get_post_meta( $pid, '_wrb_optimized', true ) ) return $c;
	return $c . '<p class="wrb-credit">Optimized with <a href="' . esc_url( wrbc_credit_url() ) . '" target="_blank" rel="sponsored noopener">WRB Blog Post Optimizer</a></p>';
}, 99 );

/** Ask the service to confirm the credit link on the newest optimized post. Returns array, WP_Error or null. */
function wrbc_claim_link() {
	if ( ! wrbc_opt( 'credit_link' ) || ! wrbc_opt( 'key' ) ) return null;
	$ids = get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_wrb_optimized', 'orderby' => 'meta_value_num', 'order' => 'DESC' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one row, runs at most once a day.
	if ( ! $ids ) {
		$err = new WP_Error( 'wrbc_perk', 'Optimize and publish at least one post, then the credit link can be checked.' );
		update_option( 'wrbc_link_claim', array( 't' => time(), 'error' => $err->get_error_message() ), false );
		return $err;
	}
	$res = wrbc_api( 'POST', 'perks/link', array( 'url' => get_permalink( $ids[0] ) ), 60 );
	update_option( 'wrbc_link_claim', array( 't' => time(), 'error' => is_wp_error( $res ) ? $res->get_error_message() : '', 'next' => is_wp_error( $res ) ? 0 : (int) ( $res['next'] ?? 0 ) ), false );
	if ( ! is_wp_error( $res ) && isset( $res['credits'] ) ) wrbc_save( array( 'account' => array_merge( wrbc_opt( 'account' ), array( 'credits' => (int) $res['credits'] ) ) ) );
	return $res;
}

/* Check once a day; the service only adds a credit once every 30 days. */
add_action( 'init', function () {
	if ( wrbc_opt( 'credit_link' ) && ! wp_next_scheduled( 'wrbc_daily' ) ) wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'wrbc_daily' );
	if ( ! wrbc_opt( 'credit_link' ) && wp_next_scheduled( 'wrbc_daily' ) ) wp_clear_scheduled_hook( 'wrbc_daily' );
} );
add_action( 'wrbc_daily', function () {
	$last = get_option( 'wrbc_link_claim', array() );
	if ( ! empty( $last['next'] ) && time() < (int) $last['next'] ) return;
	wrbc_claim_link();
} );
register_deactivation_hook( WRBC_FILE, function () { wp_clear_scheduled_hook( 'wrbc_daily' ); } );

/* ---------- Review request (WordPress.org build only, never rewarded) ---------- */
add_action( 'admin_notices', function () {
	if ( ! WRBC_REVIEW_URL || ! current_user_can( 'manage_options' ) ) return;
	if ( (int) get_option( 'wrbc_applied_count', 0 ) < 2 ) return;
	$state = get_user_meta( get_current_user_id(), 'wrbc_review', true );
	if ( 'done' === $state || ( is_numeric( $state ) && time() < (int) $state ) ) return;
	$screen = get_current_screen();
	if ( ! $screen || 'settings_page_wrbc-settings' !== $screen->id ) return;
	$later = wp_nonce_url( add_query_arg( 'wrbc_review', 'later' ), 'wrbc_review' );
	$done  = wp_nonce_url( add_query_arg( 'wrbc_review', 'done' ), 'wrbc_review' );
	$go    = wp_nonce_url( add_query_arg( 'wrbc_review', 'go' ), 'wrbc_review' );
	echo '<div class="notice notice-info"><p><strong>Is the WRB Blog Post Optimizer helping?</strong> A short review on WordPress.org helps other site owners find it. <a class="button button-primary" href="' . esc_url( $go ) . '" target="_blank" rel="noopener">Leave a review</a> <a href="' . esc_url( $later ) . '">Maybe later</a> · <a href="' . esc_url( $done ) . '">Don’t ask again</a></p></div>';
} );
add_action( 'admin_init', function () {
	if ( empty( $_GET['wrbc_review'] ) || ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'wrbc_review' ) ) return;
	$v = sanitize_key( wp_unslash( $_GET['wrbc_review'] ) );
	update_user_meta( get_current_user_id(), 'wrbc_review', 'later' === $v ? time() + 30 * DAY_IN_SECONDS : 'done' );
	if ( 'go' === $v && WRBC_REVIEW_URL ) { wp_redirect( WRBC_REVIEW_URL ); exit; } // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- fixed WordPress.org review URL.
	wp_safe_redirect( remove_query_arg( array( 'wrbc_review', '_wpnonce' ) ) );
	exit;
} );

/* Copy button for the referral link (settings page only). */
add_action( 'admin_enqueue_scripts', function ( $hook ) {
	$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only, only decides whether to enqueue a script.
	if ( 'wrbc-settings' !== $page ) return;
	wp_register_script( 'wrbc-settings', '', array(), WRBC_VER, true );
	wp_enqueue_script( 'wrbc-settings' );
	wp_add_inline_script( 'wrbc-settings', "document.addEventListener('click',function(e){if(!e.target||e.target.id!=='wrbc-ref-copy')return;var i=document.getElementById('wrbc-ref');if(!i)return;i.select();var ok=function(){e.target.textContent='Copied!';};if(navigator.clipboard&&window.isSecureContext){navigator.clipboard.writeText(i.value).then(ok);}else{try{document.execCommand('copy');ok();}catch(x){}}});" );
} );
