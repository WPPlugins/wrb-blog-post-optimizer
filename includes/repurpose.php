<?php
/**
 * Content Repurposer: Posts → "Social posts". Turns a published post into copy for
 * Google Business Profile, Facebook, LinkedIn, X, Instagram, an email newsletter and
 * a short video script with an optional voiceover. Results are saved on the post.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function wrbc_repurpose_url( $post_id ) { return admin_url( 'admin.php?page=wrb-repurpose&post=' . (int) $post_id ); }

/* Menu registered by includes/hub.php */

function wrbc_repurpose_channels() {
	return array(
		'gbp'       => array( 'label' => 'Google Business Profile', 'limit' => 1500, 'hint' => 'Post it under Updates in your Business Profile. Add the button below with the link.' ),
		'facebook'  => array( 'label' => 'Facebook', 'limit' => 63206, 'hint' => 'Post to your business Page. Facebook pulls the link preview automatically.' ),
		'linkedin'  => array( 'label' => 'LinkedIn', 'limit' => 3000, 'hint' => 'Post from your profile or company page.' ),
		'x'         => array( 'label' => 'X (Twitter) thread', 'limit' => 280, 'hint' => 'Post the first one, then reply to it with the next, in order.' ),
		'instagram' => array( 'label' => 'Instagram', 'limit' => 2200, 'hint' => 'Use with an image from the post. Put the post link in your bio.' ),
		'email'     => array( 'label' => 'Email newsletter', 'limit' => 0, 'hint' => 'Paste into Mailchimp, Constant Contact or any email tool.' ),
		'video'     => array( 'label' => 'Short video (Reels, Shorts, TikTok)', 'limit' => 0, 'hint' => 'Read the script on camera, or use the voiceover over B-roll with the on-screen captions.' ),
	);
}

function wrbc_repurpose_page() {
	$pid  = isset( $_GET['post'] ) ? absint( wp_unslash( $_GET['post'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only screen parameter, capability checked below.
	$post = get_post( $pid );
	if ( ! $post || ! current_user_can( 'edit_post', $pid ) ) { echo '<div class="wrap"><h1>Social posts</h1><p>Choose a post from <a href="' . esc_url( admin_url( 'edit.php' ) ) . '">Posts</a> and click “Social posts”.</p></div>'; return; }
	wrbc_refresh_account();
	$s     = wrbc_opt();
	$acc   = $s['account'];
	$cost  = (int) ( $acc['costs']['repurpose'] ?? 1 );
	$saved = get_post_meta( $pid, '_wrb_repurpose', true );
	wp_enqueue_style( 'wrbc-admin', WRBC_URL . 'assets/admin.css', array(), WRBC_VER );
	wp_enqueue_script( 'wrbc-repurpose', WRBC_URL . 'assets/repurpose.js', array(), WRBC_VER, true );
	wp_localize_script( 'wrbc-repurpose', 'WRBCR', array(
		'ajax'     => admin_url( 'admin-ajax.php' ),
		'nonce'    => wp_create_nonce( 'wrbc_' . $pid ),
		'post'     => $pid,
		'channels' => wrbc_repurpose_channels(),
		'saved'    => $saved ?: null,
	) );
	?>
	<div class="wrap wrbc wrbcr">
		<div class="wrbc-head">
			<div>
				<p class="wrbc-kicker">Social posts</p>
				<h1><?php echo esc_html( get_the_title( $post ) ?: '(no title)' ); ?></h1>
			</div>
			<div class="wrbc-credits">
				<?php if ( empty( $acc['email'] ) ) : ?>
					<a class="button button-primary" href="<?php echo esc_url( admin_url( 'options-general.php?page=wrbc-settings' ) ); ?>">Connect your account</a>
				<?php else : ?>
					<span><b id="wrbc-credit-count"><?php echo (int) $acc['credits']; ?></b> credits</span>
					<a href="<?php echo esc_url( $acc['buy_url'] ?? WRBC_SERVER ); ?>" target="_blank" rel="noopener">Buy more</a>
				<?php endif; ?>
			</div>
		</div>

		<?php if ( 'publish' !== $post->post_status ) : ?>
			<div class="notice notice-warning inline"><p>Publish this post first so the social posts can link to it.</p></div>
		<?php endif; ?>

		<div class="wrbc-card wrbcr-start" id="wrbcr-start" <?php echo $saved ? 'hidden' : ''; ?>>
			<h2>Share this post everywhere in minutes</h2>
			<p>We write ready-to-post copy in your voice, each with its own angle, all linking back to this post:</p>
			<ul class="wrbcr-list">
				<li><b>Google Business Profile</b> update</li>
				<li><b>Facebook</b> and <b>LinkedIn</b> posts</li>
				<li><b>X thread</b> (3–5 posts)</li>
				<li><b>Instagram</b> caption with hashtags</li>
				<li><b>Email newsletter</b> blurb with subject line</li>
				<li><b>30–45 second video script</b> for Reels, Shorts and TikTok, with on-screen captions</li>
			</ul>
			<label class="wrbc-opt"><input type="checkbox" id="wrbcr-voice" checked> Voiceover MP3 for the video <span>Included</span></label>
			<p class="wrbc-total">Uses <b><?php echo (int) $cost; ?></b> credit<?php echo 1 === $cost ? '' : 's'; ?></p>
			<button type="button" class="button button-primary button-hero" id="wrbcr-go" <?php disabled( empty( $acc['email'] ) || 'publish' !== $post->post_status ); ?>>Create social posts</button>
			<p class="description">Takes about a minute. Nothing is posted for you; you copy each one where you want it.</p>
		</div>

		<div class="wrbc-progress" id="wrbcr-progress" hidden>
			<div class="wrbc-spinner"></div>
			<p id="wrbc-msg">Writing your social posts, email and video script…</p>
			<p class="description">About a minute · <span id="wrbcr-elapsed">0:00</span></p>
		</div>

		<p class="notice notice-error inline" id="wrbc-error" hidden></p>

		<div id="wrbcr-out" hidden>
			<div class="wrbcr-bar">
				<span class="description" id="wrbcr-when"></span>
				<button type="button" class="button" id="wrbcr-again">Create a new version (<?php echo (int) $cost; ?> credit<?php echo 1 === $cost ? '' : 's'; ?>)</button>
			</div>
			<div class="wrbcr-grid" id="wrbcr-grid"></div>
		</div>
	</div>
	<?php
}

add_action( 'wp_ajax_wrbc_repurpose', function () {
	$pid  = wrbc_ajax_guard();
	$post = get_post( $pid );
	if ( 'publish' !== $post->post_status ) wp_send_json_error( array( 'message' => 'Publish this post first so the social posts can link to it.' ) );
	$GLOBALS['post'] = $post; setup_postdata( $post ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- needed so the_content filters render this post; reset below.
	$html = apply_filters( 'the_content', $post->post_content ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core filter, renders blocks and shortcodes.
	wp_reset_postdata();
	$res = wrbc_api( 'POST', 'repurpose', array(
		'post'    => array( 'title' => get_the_title( $post ), 'url' => get_permalink( $post ), 'content' => $html ),
		'site'    => array( 'name' => get_bloginfo( 'name' ), 'url' => home_url( '/' ), 'description' => get_bloginfo( 'description' ) ),
		'options' => array( 'voiceover' => ! empty( $_POST['voiceover'] ) ), // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked at the top of this handler.
	), 200 );
	if ( is_wp_error( $res ) ) wp_send_json_error( array( 'message' => $res->get_error_message() ) );
	update_post_meta( $pid, '_wrb_repurpose', wp_slash( $res['result'] ) );
	if ( isset( $res['credits'] ) ) wrbc_save( array( 'account' => array_merge( wrbc_opt( 'account' ), array( 'credits' => (int) $res['credits'] ) ) ) );
	wp_send_json_success( array( 'result' => $res['result'], 'credits' => $res['credits'] ?? null ) );
} );
