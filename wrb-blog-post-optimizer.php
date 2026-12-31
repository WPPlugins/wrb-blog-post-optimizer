<?php
/**
 * Plugin Name: WRB Blog Post Optimizer
 * Plugin URI: https://writerankbuild.com/blog-post-optimizer/
 * Description: Optimize any blog post in one click with Write Rank Build. Preview the new version side by side and approve before anything changes.
 * Version: 1.12.19
 * Author: Write Rank Build
 * Author URI: https://writerankbuild.com
 * Requires at least: 6.3
 * Requires PHP: 7.4
 * License: GPLv2 or later
 * Text Domain: wrb-blog-post-optimizer
 */
if ( ! defined( 'ABSPATH' ) ) exit;

define( 'WRBC_VER', '1.12.19' );
define( 'WRBC_FILE', __FILE__ );
define( 'WRBC_URL', plugin_dir_url( __FILE__ ) );
if ( ! defined( 'WRBC_SERVER' ) ) define( 'WRBC_SERVER', 'https://writerankbuild.com' );
require_once __DIR__ . '/includes/bulk.php';
if ( file_exists( __DIR__ . '/includes/updater.php' ) ) require_once __DIR__ . '/includes/updater.php'; // direct-download builds only
if ( ! defined( 'WRBC_REVIEW_URL' ) ) define( 'WRBC_REVIEW_URL', 'https://wordpress.org/support/plugin/wrb-blog-post-optimizer/reviews/#new-post' ); // WordPress.org build
require_once __DIR__ . '/includes/perks.php';
require_once __DIR__ . '/includes/repurpose.php';
require_once __DIR__ . '/includes/product.php';
require_once __DIR__ . '/includes/category.php';
require_once __DIR__ . '/includes/quotable.php';
require_once __DIR__ . '/includes/faqs.php';
require_once __DIR__ . '/includes/gbp.php';
require_once __DIR__ . '/includes/reviews.php';
require_once __DIR__ . '/includes/writer.php';
require_once __DIR__ . '/includes/hub.php';

/* ------------------------------------------------------------------ */
/* Settings + server calls                                             */
/* ------------------------------------------------------------------ */
function wrbc_opt( $k = null ) {
	$d = array( 'key' => '', 'accent' => '', 'accent2' => '', 'audio' => 1, 'images' => 1, 'account' => array(), 'credit_link' => 0, 'ship_text' => '', 'return_text' => '' );
	$s = wp_parse_args( get_option( 'wrbc_settings', array() ), $d );
	if ( ! $s['accent'] ) { $c = wrbc_detect_colors(); $s['accent'] = $c[0]; $s['accent2'] = $s['accent2'] ?: $c[1]; }
	return null === $k ? $s : ( $s[ $k ] ?? null );
}
function wrbc_save( $changes ) { update_option( 'wrbc_settings', array_merge( get_option( 'wrbc_settings', array() ), $changes ) ); }

function wrbc_api( $method, $path, $body = null, $timeout = 45 ) {
	$key = wrbc_opt( 'key' );
	if ( ! $key ) return new WP_Error( 'wrbc_nokey', 'Connect your Write Rank Build account first (Settings → WRB Optimizer).' );
	$args = array(
		'method'  => $method,
		'timeout' => $timeout,
		'headers' => array( 'X-WRB-Key' => $key, 'Content-Type' => 'application/json', 'Accept' => 'application/json' ),
	);
	if ( null !== $body ) $args['body'] = wp_json_encode( $body );
	$res = wp_remote_request( trailingslashit( WRBC_SERVER ) . 'wp-json/wrb/v1/' . ltrim( $path, '/' ), $args );
	if ( is_wp_error( $res ) ) return new WP_Error( 'wrbc_net', 'Could not reach Write Rank Build: ' . $res->get_error_message() );
	$code = wp_remote_retrieve_response_code( $res );
	$data = json_decode( wp_remote_retrieve_body( $res ), true );
	if ( $code >= 400 ) return new WP_Error( $data['code'] ?? 'wrbc_err', $data['message'] ?? ( 'Server error ' . $code ), $data['data'] ?? array() );
	return $data;
}

/** Pull the latest balance from Write Rank Build (every page load, short timeout). */
function wrbc_refresh_account() {
	static $done = false;
	if ( $done || ! wrbc_opt( 'key' ) ) return;
	$done  = true;
	$fresh = wrbc_api( 'POST', 'account', array( 'site_url' => home_url() ) );
	if ( ! is_wp_error( $fresh ) && ! empty( $fresh['email'] ) ) wrbc_save( array( 'account' => $fresh ) );
}

/** Buy-credits URL. Connected sites route through a one-click magic login so the
 *  purchase lands on the same account the site key spends from — no password,
 *  no separate login. Not connected: fall back to the public pricing page. */
function wrbc_buy_url( $acc = null ) {
	if ( wrbc_opt( 'key' ) ) {
		return wp_nonce_url( admin_url( 'admin.php?page=wrbc-settings&wrbc_buy=1' ), 'wrbc_buy' );
	}
	return ( is_array( $acc ) && ! empty( $acc['buy_url'] ) ) ? $acc['buy_url'] : WRBC_SERVER;
}

/** Catch the Buy-credits click: fetch a one-time login link and send the user to
 *  the pricing page already signed in to their account. */
add_action( 'admin_init', function () {
	if ( empty( $_GET['wrbc_buy'] ) ) return; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( ! current_user_can( 'edit_posts' ) ) return;
	if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ?? '' ) ), 'wrbc_buy' ) ) return;
	$dest = ( isset( $_GET['dest'] ) && 'account' === $_GET['dest'] ) ? 'account' : 'pricing'; // phpcs:ignore
	$res  = wrbc_api( 'POST', 'login-link', array( 'dest' => $dest ) );
	$url  = ( ! is_wp_error( $res ) && ! empty( $res['url'] ) ) ? $res['url'] : ( trailingslashit( WRBC_SERVER ) . 'blog-post-optimizer/#pricing' );
	wp_redirect( $url ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- deliberate external redirect to writerankbuild.com
	exit;
} );

/** Pick two brand colors from the active theme palette. */
function wrbc_detect_colors() {
	$palette = array();
	if ( function_exists( 'wp_get_global_settings' ) ) {
		$p = wp_get_global_settings( array( 'color', 'palette' ) );
		foreach ( array( 'custom', 'theme' ) as $src ) if ( ! empty( $p[ $src ] ) ) $palette = array_merge( $palette, $p[ $src ] );
	}
	$picked = array();
	$pref   = array( 'primary', 'accent', 'accent-1', 'secondary', 'accent-2', 'tertiary', 'accent-3' );
	$by     = array();
	foreach ( $palette as $c ) if ( ! empty( $c['slug'] ) && ! empty( $c['color'] ) && preg_match( '/^#[0-9a-f]{6}$/i', $c['color'] ) ) $by[ $c['slug'] ] = $c['color'];
	foreach ( $pref as $slug ) if ( isset( $by[ $slug ] ) && wrbc_chromatic( $by[ $slug ] ) ) $picked[] = $by[ $slug ];
	foreach ( $by as $hex ) if ( count( $picked ) < 2 && wrbc_chromatic( $hex ) && ! in_array( $hex, $picked, true ) ) $picked[] = $hex;
	$picked = array_values( array_unique( $picked ) );
	return array( $picked[0] ?? '#2563EB', $picked[1] ?? ( $picked[0] ?? '#7C3AED' ) );
}
function wrbc_chromatic( $hex ) {
	$r = hexdec( substr( $hex, 1, 2 ) ) / 255; $g = hexdec( substr( $hex, 3, 2 ) ) / 255; $b = hexdec( substr( $hex, 5, 2 ) ) / 255;
	$max = max( $r, $g, $b ); $min = min( $r, $g, $b );
	return ( $max - $min ) > 0.18 && $max > 0.2;
}

/** Clean HTML returned by the service: post-safe tags only, plus the SVG charts and audio player it uses. No scripts or event handlers. */
function wrbc_kses( $html ) {
	$allowed = wp_kses_allowed_html( 'post' );
	$svg     = array( 'class' => true, 'viewbox' => true, 'role' => true, 'aria-label' => true, 'xmlns' => true, 'width' => true, 'height' => true );
	$allowed['svg']   = $svg;
	$allowed['rect']  = array( 'x' => true, 'y' => true, 'width' => true, 'height' => true, 'rx' => true, 'class' => true );
	$allowed['text']  = array( 'x' => true, 'y' => true, 'class' => true, 'text-anchor' => true );
	$allowed['g']     = array( 'class' => true );
	$allowed['audio'] = array( 'controls' => true, 'src' => true, 'preload' => true, 'class' => true );
	$allowed['source'] = array( 'src' => true, 'type' => true );
	$allowed['details'] = array( 'class' => true, 'open' => true );
	$allowed['summary'] = array( 'class' => true );
	return wp_kses( (string) $html, $allowed );
}

/* ------------------------------------------------------------------ */
/* Settings page                                                       */
/* ------------------------------------------------------------------ */
/* The admin menu (single top-level "Write Rank Build" hub) is registered in includes/hub.php. */

add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), function ( $l ) {
	array_unshift( $l, '<a href="' . esc_url( admin_url( 'admin.php?page=wrbc-settings' ) ) . '">Settings</a>' );
	return $l;
} );

function wrbc_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) return;
	$msg = '';

	// Email-only free trial: create a passwordless account on the server, get a
	// site key back, and connect this site. Credits unlock when they confirm.
	if ( isset( $_POST['wrbc_signup'] ) && check_admin_referer( 'wrbc_signup' ) ) {
		$email = sanitize_email( wp_unslash( $_POST['signup_email'] ?? '' ) );
		if ( ! $email || ! is_email( $email ) ) {
			$msg = '<div class="notice notice-error inline"><p>Please enter a valid email address.</p></div>';
		} else {
			$res = wp_remote_post( trailingslashit( WRBC_SERVER ) . 'wp-json/wrb/v1/signup', array(
				'timeout' => 30,
				'headers' => array( 'Content-Type' => 'application/json', 'Accept' => 'application/json' ),
				'body'    => wp_json_encode( array( 'email' => $email, 'site' => home_url() ) ),
			) );
			if ( is_wp_error( $res ) ) {
				$msg = '<div class="notice notice-error inline"><p>Could not reach Write Rank Build: ' . esc_html( $res->get_error_message() ) . '</p></div>';
			} else {
				$data = json_decode( wp_remote_retrieve_body( $res ), true );
				if ( ! empty( $data['ok'] ) && ! empty( $data['key'] ) ) {
					wrbc_save( array( 'key' => $data['key'], 'account' => array() ) );
					$acc2 = wrbc_api( 'POST', 'account', array( 'site_url' => home_url() ) );
					if ( ! is_wp_error( $acc2 ) ) wrbc_save( array( 'account' => $acc2 ) );
					$msg = '<div class="notice notice-success inline"><p>' . esc_html( ! empty( $data['message'] ) ? $data['message'] : 'Your site is connected. Check your inbox to unlock your free posts.' ) . '</p></div>';
				} else {
					$msg = '<div class="notice notice-error inline"><p>' . esc_html( ! empty( $data['error'] ) ? $data['error'] : 'Could not start your free trial. Please try again.' ) . '</p></div>';
				}
			}
		}
	}

	if ( isset( $_POST['wrbc_save'] ) && check_admin_referer( 'wrbc_settings' ) ) {
		$key = trim( sanitize_text_field( wp_unslash( $_POST['key'] ?? '' ) ) );
		$ch  = array(
			'accent'  => sanitize_hex_color( wp_unslash( $_POST['accent'] ?? '' ) ) ?: '',
			'accent2' => sanitize_hex_color( wp_unslash( $_POST['accent2'] ?? '' ) ) ?: '',
			'audio'   => empty( $_POST['audio'] ) ? 0 : 1,
			'images'  => empty( $_POST['images'] ) ? 0 : 1,
			'credit_link' => empty( $_POST['credit_link'] ) ? 0 : 1,
			'ship_text'   => sanitize_textarea_field( wp_unslash( $_POST['ship_text'] ?? '' ) ),
			'return_text' => sanitize_textarea_field( wp_unslash( $_POST['return_text'] ?? '' ) ),
		);
		$link_was = (int) wrbc_opt( 'credit_link' );
		if ( $key && false === strpos( $key, '••' ) ) $ch['key'] = $key;
		if ( ! empty( $_POST['disconnect'] ) ) { $ch['key'] = ''; $ch['account'] = array(); }
		wrbc_save( $ch );
		if ( wrbc_opt( 'key' ) ) {
			$acc = wrbc_api( 'POST', 'account', array( 'site_url' => home_url() ) );
			if ( is_wp_error( $acc ) ) { $msg = '<div class="notice notice-error inline"><p>' . esc_html( $acc->get_error_message() ) . '</p></div>'; wrbc_save( array( 'account' => array() ) ); }
			else {
				wrbc_save( array( 'account' => $acc ) );
				$msg = '<div class="notice notice-success inline"><p>Connected as ' . esc_html( $acc['email'] ) . '.</p></div>';
				if ( $ch['credit_link'] && ! $link_was ) {
					$claim = wrbc_claim_link();
					if ( $claim ) $msg .= '<div class="notice inline notice-' . ( is_wp_error( $claim ) ? 'warning' : 'success' ) . '"><p>' . esc_html( is_wp_error( $claim ) ? $claim->get_error_message() : $claim['message'] ) . '</p></div>';
				}
			}
		} else {
			$msg = '<div class="notice notice-success inline"><p>Saved.</p></div>';
		}
	}
	if ( 'post' !== ( isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '' ) ) wrbc_refresh_account();
	$s   = wrbc_opt();
	$acc = $s['account'];
	?>
	<div class="wrap wrbh">
			<?php wrbc_hub_header( 'Settings', 'Connect your account and control how the optimizer works.', true ); ?>
			<?php echo wp_kses_post( $msg ); ?>
			<?php if ( empty( $acc['email'] ) ) : ?>
			<form method="post" class="wrbh-form" style="margin-bottom:18px">
				<?php wp_nonce_field( 'wrbc_signup' ); ?>
				<div class="wrbh-panel">
					<h3>Start free — no account needed</h3>
					<p class="wrbh-psub">Enter your email and we'll connect this site and give you 3 free posts. Click the link we email you to unlock them, and you're ready to optimize.</p>
					<div class="wrbh-field">
						<label class="wrbh-flabel" for="wrbc-signup-email">Your email</label>
						<input id="wrbc-signup-email" type="email" name="signup_email" required autocomplete="email" placeholder="you@example.com">
						<p style="margin-top:12px"><button class="button button-primary button-hero" name="wrbc_signup" value="1" type="submit">Get 3 free posts</button></p>
					</div>
				</div>
			</form>
			<?php endif; ?>
			<form method="post" class="wrbh-form">
				<?php wp_nonce_field( 'wrbc_settings' ); ?>
				<div class="wrbh-panel">
					<h3>Account</h3>
					<p class="wrbh-psub">Already have a site key from your Write Rank Build account? Paste it here to connect.</p>
					<div class="wrbh-field">
						<label class="wrbh-flabel" for="wrbc-key">Site key <?php echo wp_kses_post( wrbc_hub_tip( 'Create a site key in your Write Rank Build account and paste it here. It links this site to your credit balance so optimizations can run.' ) ); ?></label>
						<input id="wrbc-key" type="password" name="key" autocomplete="off" value="<?php echo $s['key'] ? '••••••••' . esc_attr( substr( $s['key'], -4 ) ) : ''; ?>" placeholder="wrb_…">
						<p class="wrbh-help">Create one in your <a href="<?php echo esc_url( WRBC_SERVER . '/my-account/blog-optimizer/' ); ?>" target="_blank" rel="noopener">Write Rank Build account</a>.</p>
						<?php if ( ! empty( $acc['email'] ) ) : ?>
							<div class="wrbh-connected">● Connected as <?php echo esc_html( $acc['email'] ); ?> · <?php echo (int) $acc['credits']; ?> credits</div>
							<label class="wrbh-check-row"><input type="checkbox" name="disconnect" value="1"> Disconnect this site</label>
						<?php endif; ?>
					</div>
				</div>
				<div class="wrbh-panel"><?php wrbc_perks_box( $acc, $s ); ?></div>
				<div class="wrbh-panel">
					<h3>Brand colors</h3>
					<p class="wrbh-psub">Optimized posts use these for highlights, links and charts. We picked them from your theme — adjust if needed.</p>
					<div class="wrbh-color">
						<label>Main color<input type="color" name="accent" value="<?php echo esc_attr( $s['accent'] ); ?>"></label>
						<label>Second color<input type="color" name="accent2" value="<?php echo esc_attr( $s['accent2'] ); ?>"></label>
					</div>
				</div>
				<div class="wrbh-panel">
					<h3>Defaults</h3>
					<p class="wrbh-psub">What to include each time you optimize a post. You can still change these per post.</p>
					<label class="wrbh-check-row"><input type="checkbox" name="audio" value="1" <?php checked( $s['audio'] ); ?>> <span><strong>Audio read-aloud player</strong><br><span class="wrbh-help" style="margin:0">Adds a natural-voice player to the top of the post.</span></span></label>
					<label class="wrbh-check-row"><input type="checkbox" name="images" value="1" <?php checked( $s['images'] ); ?>> <span><strong>New featured image + 3 in-post images</strong><br><span class="wrbh-help" style="margin:0">Generates fresh, relevant images in your brand style.</span></span></label>
				</div>
				<?php if ( function_exists( 'wrbc_has_woo' ) && wrbc_has_woo() ) : ?>
					<div class="wrbh-panel">
						<h3>Product Optimizer <?php echo wp_kses_post( wrbc_hub_tip( 'Optional. Used in product FAQs so shoppers and AI assistants get accurate shipping and return answers.' ) ); ?></h3>
						<p class="wrbh-psub">Optional shipping and returns summaries, used in product FAQs. Leave empty if you prefer.</p>
						<div class="wrbh-field"><label class="wrbh-flabel" for="wrbc-ship">Shipping summary</label><textarea id="wrbc-ship" name="ship_text" rows="2" placeholder="Free shipping on orders over $50. Orders ship in 1 to 2 business days."><?php echo esc_textarea( $s['ship_text'] ); ?></textarea></div>
						<div class="wrbh-field"><label class="wrbh-flabel" for="wrbc-ret">Returns summary</label><textarea id="wrbc-ret" name="return_text" rows="2" placeholder="30-day returns on unused items."><?php echo esc_textarea( $s['return_text'] ); ?></textarea></div>
					</div>
				<?php endif; ?>
				<p><button type="submit" class="wrbh-save" name="wrbc_save" value="1">Save and connect</button></p>
			</form>
			<div class="wrbh-privacy">
				<h3>How this plugin uses Write Rank Build</h3>
				<p>This plugin is an interface for the Write Rank Build optimization service (<a href="<?php echo esc_url( WRBC_SERVER ); ?>" target="_blank" rel="noopener">writerankbuild.com</a>). Nothing is sent until you connect a site key. After that, the plugin contacts the service only when you load these screens (to show your credit balance), when you click to optimize a post or product, write a new post, or create social posts, and once a day if you turned on the credit link. When you optimize, it sends that post’s title, content and link, your site name and address, and a list of your published post and page titles and links (used for internal links). When you use the Blog Writer, it sends the brief you enter (your keyword, topic, highlights and options) and your site name and address. Write Rank Build processes the content with AI providers (Anthropic, OpenAI and Google) to write the result, images and audio, and returns it to your site.</p>
				<p><a href="<?php echo esc_url( WRBC_SERVER . '/privacy-policy/' ); ?>" target="_blank" rel="noopener">Privacy policy</a> · <a href="<?php echo esc_url( WRBC_SERVER . '/terms/' ); ?>" target="_blank" rel="noopener">Terms of service</a></p>
			</div>
		</div>
	<?php
}

/* ------------------------------------------------------------------ */
/* Entry points: posts list, block editor, classic editor              */
/* ------------------------------------------------------------------ */
/** Where customers report a faulty result (screenshot → 1 credit back). */
function wrbc_report_url() { return WRBC_SERVER . '/contact-us/?topic=optimizer-support#contact-form'; }
function wrbc_page_url( $post_id ) { return admin_url( 'admin.php?page=wrb-optimize&post=' . (int) $post_id ); }

add_action( 'post_submitbox_misc_actions', function ( $post ) {
	if ( 'post' !== $post->post_type ) return;
	echo '<div class="misc-pub-section"><a class="button" href="' . esc_url( wrbc_page_url( $post->ID ) ) . '">Optimize with WRB</a> <a class="button" href="' . esc_url( wrbc_repurpose_url( $post->ID ) ) . '">Social posts</a></div>';
} );

add_action( 'enqueue_block_editor_assets', function () {
	$screen = get_current_screen();
	if ( ! $screen || 'post' !== $screen->post_type ) return;
	$pid       = isset( $_GET['post'] ) ? absint( wp_unslash( $_GET['post'] ) ) : (int) get_the_ID(); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only, identifies the post being edited.
	$has_audio = $pid && false !== strpos( (string) get_post_field( 'post_content', $pid ), 'wrb-opt-audio' );
	wp_enqueue_script( 'wrbc-editor', WRBC_URL . 'assets/editor.js', array( 'wp-plugins', 'wp-element', 'wp-components', 'wp-data', 'wp-editor' ), WRBC_VER, true );
	wp_localize_script( 'wrbc-editor', 'WRBC_EDITOR', array(
		'url'      => admin_url( 'admin.php?page=wrb-optimize&post=' ),
		'ajax'     => admin_url( 'admin-ajax.php' ),
		'nonce'    => $pid ? wp_create_nonce( 'wrbc_' . $pid ) : '',
		'post'     => $pid,
		'hasAudio' => $has_audio ? 1 : 0,
	) );
} );

/* ------------------------------------------------------------------ */
/* Optimize screen                                                     */
/* ------------------------------------------------------------------ */
function wrbc_preview_links( $post ) {
	$base = 'publish' === $post->post_status ? get_permalink( $post ) : get_preview_post_link( $post );
	return array(
		'current'   => add_query_arg( array( 'wrb_frame' => 1 ), $base ),
		'optimized' => add_query_arg( array( 'wrb_frame' => 1, 'wrb_opt_preview' => 1, '_wrbp' => wp_create_nonce( 'wrbc_preview_' . $post->ID ) ), $base ),
	);
}

function wrbc_optimize_page() {
	$pid  = isset( $_GET['post'] ) ? absint( wp_unslash( $_GET['post'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only screen parameter, capability checked below.
	$post = get_post( $pid );
	if ( ! $post || ! current_user_can( 'edit_post', $pid ) ) {
		echo '<div class="wrap wrbc wrbh">';
		wrbc_hub_header( 'Optimize Post', 'Rewrite and restructure a post for SEO and AI search', true );
		wrbc_hub_how(
			'This is the core optimizer. It rebuilds one blog post &mdash; answer-first summary, key takeaways, table of contents, scannable sections, tables and charts, FAQs with schema, internal and expert links, SEO fields and images &mdash; all in your brand colors, with your words kept. You preview before anything changes. It runs on one post at a time.',
			array(
				'Pick a post from the list below (or use <strong>Bulk Optimize</strong> for many at once).',
				'On that post&rsquo;s screen, choose whether to include audio and images, then click <strong>Optimize</strong>.',
				'Preview the result side by side with the original, and approve it or restore the original.',
			)
		);
		wrbc_hub_pick_posts( array( 'url' => function ( $id ) { return wrbc_page_url( $id ); }, 'button' => 'Optimize', 'label' => 'Pick a post to optimize' ) );
		echo '</div>';
		return;
	}
	// Refresh balance and pricing from the server (cached briefly) so new purchases show right away.
	wrbc_refresh_account();
	$s       = wrbc_opt();
	$acc     = $s['account'];
	$costs   = $acc['costs'] ?? array( 'post' => 1, 'audio' => 0, 'images' => 0 );
	$pending = get_post_meta( $pid, '_wrb_pending', true );
	$job     = get_post_meta( $pid, '_wrb_job', true );
	wp_enqueue_style( 'wrbc-admin', WRBC_URL . 'assets/admin.css', array(), WRBC_VER );
	wp_enqueue_script( 'wrbc-admin', WRBC_URL . 'assets/admin.js', array(), WRBC_VER, true );
	wp_localize_script( 'wrbc-admin', 'WRBC', array(
		'ajax'    => admin_url( 'admin-ajax.php' ),
		'nonce'   => wp_create_nonce( 'wrbc_' . $pid ),
		'post'    => $pid,
		'costs'   => $costs,
		'links'   => wrbc_preview_links( $post ),
		'pending' => $pending ? 1 : 0,
		'job'     => ( $job && ! $pending ) ? (int) $job : 0,
		'edit'    => get_edit_post_link( $pid, 'raw' ),
		'repurpose' => wrbc_repurpose_url( $pid ),
	) );
	?>
	<div class="wrap wrbc wrbh">
		<?php wrbc_hub_header( 'Optimize Post', 'Post: ' . ( get_the_title( $post ) ?: '(no title)' ), true ); ?>
		<?php wrbc_hub_how(
			'This rewrites and restructures this post for SEO and AI search &mdash; adding an answer-first summary, key takeaways, a table of contents, scannable sections, tables and charts, FAQs with schema, internal and expert links, and SEO fields &mdash; all in your brand colors. Your words stay yours, and you preview the result before anything changes.',
			array(
				'Choose whether to include the audio player and images below.',
				'Click <strong>Optimize</strong> and wait a minute while it rebuilds the post.',
				'Preview the optimized version side by side with the original, then approve to apply it or restore the original.',
			)
		); ?>

		<?php if ( get_post_meta( $pid, '_wrb_optimized', true ) && ! $pending ) : ?>
			<div class="notice notice-info inline"><p>This post was optimized on <?php echo esc_html( wp_date( get_option( 'date_format' ), (int) get_post_meta( $pid, '_wrb_optimized', true ) ) ); ?>. <button type="button" class="button-link" id="wrbc-restore">Restore the original</button></p></div>
		<?php endif; ?>

		<div class="wrbc-start" id="wrbc-start" <?php echo ( $pending || ( $job && ! $pending ) ) ? 'hidden' : ''; ?>>
			<div class="wrbc-card">
				<h2>What you get</h2>
				<p>Answer-first summary, key takeaways, table of contents, scannable sections, tables and charts, FAQs with schema, internal and expert links, SEO title and description and image alt text, all in your brand colors. Your words stay yours.</p>
				<p class="description">After you approve, click <strong>Social posts</strong> on the post to turn it into social media posts, an email and a video script.</p>
				<label class="wrbc-opt"><input type="checkbox" id="wrbc-audio" <?php checked( $s['audio'] ); ?>> Audio read-aloud player <span>Included</span></label>
				<label class="wrbc-opt"><input type="checkbox" id="wrbc-images" <?php checked( $s['images'] ); ?>> New featured image + 3 images <span>Included</span></label>
				<p class="wrbc-total">Uses <b id="wrbc-cost">1</b> credit</p>
				<button type="button" class="button button-primary button-hero" id="wrbc-go" <?php disabled( empty( $acc['email'] ) ); ?>>Optimize this post</button>
				<p class="description">You will see a side-by-side preview. Nothing on your post changes until you approve.</p>
				<p class="description wrbc-credit-note"><strong>The credit is used once the optimization runs, whether you approve the result or not.</strong> If we deliver a faulty result, take a screenshot and <a href="<?php echo esc_url( wrbc_report_url() ); ?>" target="_blank" rel="noopener">send it to us</a> and we will add 1 credit back to your account.</p>
			</div>
		</div>

		<div class="wrbc-progress" id="wrbc-progress" hidden>
			<div class="wrbc-spinner"></div>
			<p id="wrbc-msg">Starting…</p>
			<ol class="wrbc-steps" id="wrbc-steps">
				<li data-s="write">Rebuilding your post: quick answer, contents, takeaways, sections, tables, charts, FAQs</li>
				<li data-s="img">Creating your featured image and 3 in-post images</li>
				<li data-s="audio">Recording the read-aloud audio</li>
				<li data-s="render">Styling it in your brand colors and checking every link</li>
			</ol>
			<p class="description">Usually 3–5 minutes · <span id="wrbc-elapsed">0:00</span> elapsed. You can leave this page and come back; we keep working and nothing changes on your post until you approve it.</p>
		</div>

		<p class="notice notice-error inline" id="wrbc-error" hidden></p>

		<div class="wrbc-compare" id="wrbc-compare" hidden>
			<div class="wrbc-actions">
				<button type="button" class="button button-primary button-hero" id="wrbc-apply">Approve and update post</button>
				<button type="button" class="button button-hero" id="wrbc-discard">Discard</button>
				<span class="description">Your original is saved as a revision, so you can restore it later. Something wrong with this result? <a href="<?php echo esc_url( wrbc_report_url() ); ?>" target="_blank" rel="noopener">Send us a screenshot</a> and we will add 1 credit back.</span>
			</div>
			<div class="wrbc-frames">
				<div><p class="wrbc-kicker">Original</p><iframe id="wrbc-f1" title="Original post"></iframe></div>
				<div><p class="wrbc-kicker">Optimized</p><iframe id="wrbc-f2" title="Optimized post"></iframe></div>
			</div>
		</div>
	</div>
	<?php
}

/* ------------------------------------------------------------------ */
/* AJAX                                                                */
/* ------------------------------------------------------------------ */
function wrbc_ajax_guard() {
	$pid   = isset( $_POST['post'] ) ? absint( wp_unslash( $_POST['post'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce verified on the next lines (the nonce action includes the post ID).
	$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
	if ( ! $pid || ! wp_verify_nonce( $nonce, 'wrbc_' . $pid ) ) wp_send_json_error( array( 'message' => 'Invalid or expired request. Reload the page and try again.' ), 403 );
	if ( ! current_user_can( 'edit_post', $pid ) ) wp_send_json_error( array( 'message' => 'You do not have permission to edit this post.' ), 403 );
	return $pid;
}

/**
 * Does this site show a table of contents in a sidebar/widget area? The server
 * already detects TOCs inside the post content (blocks, shortcodes and
 * auto-inserted TOCs all appear in the rendered content we send), so here we
 * only need to catch the one thing it cannot see: a TOC placed in a widget.
 * When true, the optimizer will not add its own TOC.
 *
 * @return bool
 */
function wrbc_has_sidebar_toc() {
	$toc_re = '#\[(toc|ez-toc|lwptoc|table-of-contents|su_table_of_contents)\b'
		. '|wp:(rank-math/toc-block|ultimate-blocks/table-of-contents|kadence/tableofcontents|yoast-seo/table-of-contents|ub/table-of-contents|cm-table-of-contents)'
		. '|(ez-toc-container|lwptoc|toc_container|wp-block-rank-math-toc|kt-table-of-content)#i';

	$has = false;

	// Legacy (non-block) TOC widgets placed in a sidebar.
	$sidebars = get_option( 'sidebars_widgets', array() );
	foreach ( (array) $sidebars as $area => $widgets ) {
		if ( $has || 'wp_inactive_widgets' === $area || ! is_array( $widgets ) ) {
			continue;
		}
		foreach ( $widgets as $w ) {
			if ( is_string( $w ) && preg_match( '#(ezw?_?tco|ez[_-]?toc|eztoc|lwp?[_-]?toc|luckywp_toc|toc[_-]?plus|toc[_-]?widget|table[_-]?of[_-]?content|fixed[_-]?toc|(^|[_-])toc([_-]|$))#i', $w ) ) {
				$has = true;
				break;
			}
		}
	}

	// A TOC block placed inside a block widget in a sidebar.
	if ( ! $has ) {
		$blocks = get_option( 'widget_block', array() );
		foreach ( (array) $blocks as $b ) {
			if ( is_array( $b ) && ! empty( $b['content'] ) && preg_match( $toc_re, (string) $b['content'] ) ) {
				$has = true;
				break;
			}
		}
	}

	/**
	 * Allow a site to force the "already has a TOC" flag on or off (covers a
	 * theme that prints a TOC in a sidebar without a widget, or a false match).
	 *
	 * @param bool $has Whether a sidebar/widget TOC was detected.
	 */
	return (bool) apply_filters( 'wrbc_has_sidebar_toc', $has );
}

function wrbc_payload( $pid, $opts ) {
	$post = get_post( $pid );
	$GLOBALS['post'] = $post; setup_postdata( $post ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- needed so the_content filters render this post; reset below.
	$html = apply_filters( 'the_content', $post->post_content ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core filter, renders blocks and shortcodes.
	wp_reset_postdata();
	if ( strlen( wp_strip_all_tags( $html ) ) < 50 ) $html = $post->post_content;
	$links = array();
	foreach ( array_diff( get_posts( array( 'numberposts' => 81, 'post_status' => 'publish', 'fields' => 'ids' ) ), array( $pid ) ) as $id ) $links[] = array( 'title' => get_the_title( $id ), 'url' => get_permalink( $id ), 'type' => 'post' );
	foreach ( get_posts( array( 'post_type' => 'page', 'numberposts' => 25, 'post_status' => 'publish', 'fields' => 'ids' ) ) as $id ) $links[] = array( 'title' => get_the_title( $id ), 'url' => get_permalink( $id ), 'type' => 'page' );
	if ( post_type_exists( 'product' ) ) foreach ( get_posts( array( 'post_type' => 'product', 'numberposts' => 40, 'post_status' => 'publish', 'fields' => 'ids' ) ) as $id ) $links[] = array( 'title' => get_the_title( $id ), 'url' => get_permalink( $id ), 'type' => 'product' );
	// Tell the server not to add a TOC when the site already shows one in a
	// sidebar/widget. (In-content TOCs are detected server-side from $html.)
	$opts = array_merge( (array) $opts, array( 'has_toc' => wrbc_has_sidebar_toc() ) );
	return array(
		'post'    => array( 'title' => get_the_title( $post ), 'url' => get_permalink( $post ), 'content' => $html ),
		'site'    => array( 'name' => get_bloginfo( 'name' ), 'url' => home_url( '/' ), 'description' => get_bloginfo( 'description' ) ),
		'links'   => $links,
		'options' => $opts,
	);
}

/** Start a job for one post. Returns server response or WP_Error. */
function wrbc_start_job( $pid, $opts ) {
	$res = wrbc_api( 'POST', 'jobs', wrbc_payload( $pid, $opts ) );
	if ( is_wp_error( $res ) ) return $res;
	update_post_meta( $pid, '_wrb_job', (int) $res['job']['id'] );
	delete_post_meta( $pid, '_wrb_pending' );
	delete_post_meta( $pid, '_wrb_failed' );
	wrbc_save( array( 'account' => array_merge( wrbc_opt( 'account' ), array( 'credits' => (int) $res['credits'] ) ) ) );
	return $res;
}
/** Check a post's running job; stores the result when done. */
function wrbc_check_job( $pid ) {
	$job = (int) get_post_meta( $pid, '_wrb_job', true );
	if ( ! $job ) return new WP_Error( 'wrbc_nojob', 'No optimization in progress.' );
	$res = wrbc_api( 'POST', 'jobs/' . $job, array( 't' => time() ) );
	if ( is_wp_error( $res ) ) return $res;
	if ( isset( $res['credits'] ) ) wrbc_save( array( 'account' => array_merge( wrbc_opt( 'account' ), array( 'credits' => (int) $res['credits'] ) ) ) );
	if ( 'done' === $res['status'] && ! empty( $res['result']['content'] ) ) {
		update_post_meta( $pid, '_wrb_pending', wp_slash( $res['result'] ) );
		update_post_meta( $pid, '_wrb_ready', time() );
		delete_post_meta( $pid, '_wrb_job' );
	} elseif ( 'failed' === $res['status'] ) {
		update_post_meta( $pid, '_wrb_failed', sanitize_text_field( $res['error'] ?? 'The optimization could not finish.' ) );
		delete_post_meta( $pid, '_wrb_job' );
	}
	unset( $res['result'] );
	return $res;
}

add_action( 'wp_ajax_wrbc_start', function () {
	$pid  = wrbc_ajax_guard();
	if ( wrbc_bulk_busy() ) wp_send_json_error( array( 'message' => 'A bulk batch is running on this site. Wait for it to finish or pause it under Posts → Bulk Optimize.' ) );
	$opts = array( 'audio' => ! empty( $_POST['audio'] ), 'images' => ! empty( $_POST['images'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked in wrbc_ajax_guard().
	$res  = wrbc_start_job( $pid, $opts );
	if ( is_wp_error( $res ) ) wp_send_json_error( array( 'message' => $res->get_error_message(), 'data' => $res->get_error_data() ) );
	wp_send_json_success( $res );
} );

add_action( 'wp_ajax_wrbc_status', function () {
	$pid = wrbc_ajax_guard();
	$res = wrbc_check_job( $pid );
	if ( is_wp_error( $res ) ) wp_send_json_error( array( 'message' => $res->get_error_message() ) );
	wp_send_json_success( $res );
} );

add_action( 'wp_ajax_wrbc_discard', function () {
	$pid = wrbc_ajax_guard();
	delete_post_meta( $pid, '_wrb_pending' );
	delete_post_meta( $pid, '_wrb_ready' );
	wp_send_json_success();
} );

/** Apply a stored result to the post. Returns array or WP_Error. */
function wrbc_apply_result( $pid ) {
	$r   = get_post_meta( $pid, '_wrb_pending', true );
	if ( empty( $r['content'] ) ) return new WP_Error( 'wrbc_none', 'Nothing to apply.' );
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	// 1) keep the original: our own backup copy + a WordPress revision
	$orig = get_post( $pid );
	update_post_meta( $pid, '_wrb_original', wp_slash( array( 'content' => $orig->post_content, 'excerpt' => $orig->post_excerpt, 'thumb' => (int) get_post_thumbnail_id( $pid ), 'time' => time() ) ) );
	$rev = wp_save_post_revision( $pid );
	if ( ! $rev ) { $revs = wp_get_post_revisions( $pid, array( 'numberposts' => 1 ) ); $rev = $revs ? key( $revs ) : 0; }
	if ( $rev ) update_post_meta( $pid, '_wrb_original_rev', (int) $rev );

	$content = wrbc_kses( $r['content'] );
	// 2) bring images into this site's media library
	foreach ( (array) ( $r['images'] ?? array() ) as $img ) {
		if ( empty( $img['url'] ) ) continue;
		$att = media_sideload_image( $img['url'], $pid, $img['alt'] ?? '', 'id' );
		if ( is_wp_error( $att ) ) continue;
		update_post_meta( $att, '_wp_attachment_image_alt', sanitize_text_field( $img['alt'] ?? '' ) );
		$new   = wp_get_attachment_image_url( $att, 'large' ) ?: wp_get_attachment_url( $att );
		$cap   = ! empty( $img['caption'] ) ? '<figcaption class="wp-element-caption">' . esc_html( $img['caption'] ) . '</figcaption>' : '';
		$block = "<!-- wp:image {\"id\":{$att},\"sizeSlug\":\"large\",\"linkDestination\":\"none\",\"className\":\"wrb-opt-img\"} -->\n<figure class=\"wp-block-image size-large wrb-opt-img\"><img src=\"" . esc_url( $new ) . "\" alt=\"" . esc_attr( $img['alt'] ?? '' ) . "\" class=\"wp-image-{$att}\"/>" . $cap . "</figure>\n<!-- /wp:image -->";
		$content = preg_replace( '#<!-- wp:image \{[^}]*\} -->\s*<figure[^>]*><img src="' . preg_quote( esc_url( $img['url'] ), '#' ) . '"[^>]*/>(?:<figcaption[^>]*>.*?</figcaption>)?</figure>\s*<!-- /wp:image -->#s', $block, $content );
	}
	// Only add a featured image when the post doesn't already have one — never replace the user's own.
	if ( ! empty( $r['featured']['url'] ) && ! has_post_thumbnail( $pid ) ) {
		$att = media_sideload_image( $r['featured']['url'], $pid, $r['featured']['alt'] ?? '', 'id' );
		if ( ! is_wp_error( $att ) ) { update_post_meta( $att, '_wp_attachment_image_alt', sanitize_text_field( $r['featured']['alt'] ?? '' ) ); set_post_thumbnail( $pid, $att ); }
	}
	// 3) update the post
	$upd = array( 'ID' => $pid, 'post_content' => $content );
	if ( ! has_excerpt( $pid ) && ! empty( $r['excerpt'] ) ) $upd['post_excerpt'] = $r['excerpt'];
	$ok = wp_update_post( wp_slash( $upd ), true );
	if ( is_wp_error( $ok ) ) return $ok;

	// 4) SEO plugin fields
	if ( defined( 'RANK_MATH_VERSION' ) ) {
		if ( $r['meta_title'] ) update_post_meta( $pid, 'rank_math_title', $r['meta_title'] );
		if ( $r['meta_description'] ) update_post_meta( $pid, 'rank_math_description', $r['meta_description'] );
		if ( $r['focus_keyword'] && ! get_post_meta( $pid, 'rank_math_focus_keyword', true ) ) update_post_meta( $pid, 'rank_math_focus_keyword', $r['focus_keyword'] );
	} elseif ( defined( 'WPSEO_VERSION' ) ) {
		if ( $r['meta_title'] ) update_post_meta( $pid, '_yoast_wpseo_title', $r['meta_title'] );
		if ( $r['meta_description'] ) update_post_meta( $pid, '_yoast_wpseo_metadesc', $r['meta_description'] );
		if ( $r['focus_keyword'] && ! get_post_meta( $pid, '_yoast_wpseo_focuskw', true ) ) update_post_meta( $pid, '_yoast_wpseo_focuskw', $r['focus_keyword'] );
	}
	update_post_meta( $pid, '_wrb_faqs', $r['faqs'] ?? array() );
	update_post_meta( $pid, '_wrb_optimized', time() );
	update_option( 'wrbc_applied_count', (int) get_option( 'wrbc_applied_count', 0 ) + 1, false );
	delete_post_meta( $pid, '_wrb_pending' );
	delete_post_meta( $pid, '_wrb_ready' );
	return array( 'view' => get_permalink( $pid ), 'edit' => get_edit_post_link( $pid, 'raw' ) );
}
add_action( 'wp_ajax_wrbc_apply', function () {
	$pid = wrbc_ajax_guard();
	$res = wrbc_apply_result( $pid );
	if ( is_wp_error( $res ) ) wp_send_json_error( array( 'message' => $res->get_error_message() ) );
	wp_send_json_success( $res );
} );

/** Re-record the read-aloud audio from the post's current text (no rewrite). */
add_action( 'wp_ajax_wrbc_redo_audio', function () {
	$pid  = wrbc_ajax_guard();
	$post = get_post( $pid );
	if ( ! $post ) wp_send_json_error( array( 'message' => 'Post not found.' ) );
	if ( false === strpos( (string) $post->post_content, 'wrb-opt-audio' ) ) {
		wp_send_json_error( array( 'message' => 'This post does not have a read-aloud player yet. Optimize the post first to add one.' ) );
	}
	$confirm = ! empty( $_POST['confirm'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked in wrbc_ajax_guard().

	// Read the post's current text the same way the front end renders it.
	$GLOBALS['post'] = $post; setup_postdata( $post ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- needed so the_content filters render this post; reset below.
	$html = apply_filters( 'the_content', $post->post_content ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core filter.
	wp_reset_postdata();
	if ( strlen( wp_strip_all_tags( $html ) ) < 50 ) $html = $post->post_content;

	$res = wrbc_api( 'POST', 'redo-audio', array(
		'post'    => array( 'id' => $pid, 'title' => get_the_title( $post ), 'url' => get_permalink( $post ), 'content' => $html ),
		'site'    => array( 'url' => home_url( '/' ) ),
		'confirm' => $confirm ? 1 : 0,
	), 180 );

	if ( is_wp_error( $res ) ) {
		$data = $res->get_error_data();
		if ( 'wrbra_confirm' === $res->get_error_code() || ( is_array( $data ) && ! empty( $data['needs_confirm'] ) ) ) {
			wp_send_json_error( array( 'message' => $res->get_error_message(), 'needs_confirm' => 1 ) );
		}
		wp_send_json_error( array( 'message' => $res->get_error_message() ) );
	}

	// Swap the new MP3 into the existing player block (updates the player and any download link).
	$new = esc_url_raw( $res['audio'] ?? '' );
	if ( $new && preg_match( '#wrb-opt-audio[\s\S]{0,800}?(https?://[^"\'\s]+?\.mp3)#i', $post->post_content, $m ) ) {
		$old = $m[1];
		if ( $old && $old !== $new ) {
			$content = str_replace( $old, $new, $post->post_content );
			wp_update_post( wp_slash( array( 'ID' => $pid, 'post_content' => $content ) ) );
		}
	}

	if ( isset( $res['credits'] ) ) wrbc_save( array( 'account' => array_merge( (array) wrbc_opt( 'account' ), array( 'credits' => (int) $res['credits'] ) ) ) );

	wp_send_json_success( array(
		'free_left' => (int) ( $res['free_left'] ?? 0 ),
		'pack_left' => (int) ( $res['pack_left'] ?? 0 ),
		'charged'   => ! empty( $res['charged'] ),
	) );
} );

add_action( 'wp_ajax_wrbc_restore', function () {
	$pid  = wrbc_ajax_guard();
	$orig = get_post_meta( $pid, '_wrb_original', true );
	if ( is_array( $orig ) && isset( $orig['content'] ) ) {
		wp_update_post( wp_slash( array( 'ID' => $pid, 'post_content' => $orig['content'], 'post_excerpt' => $orig['excerpt'] ?? '' ) ) );
		if ( ! empty( $orig['thumb'] ) ) set_post_thumbnail( $pid, (int) $orig['thumb'] ); else delete_post_thumbnail( $pid );
	} else {
		$rev = (int) get_post_meta( $pid, '_wrb_original_rev', true );
		if ( ! $rev || ! wp_get_post_revision( $rev ) ) wp_send_json_error( array( 'message' => 'The original version was not found. You can still restore it from the post’s Revisions screen.' ) );
		wp_restore_post_revision( $rev );
	}
	delete_post_meta( $pid, '_wrb_optimized' );
	delete_post_meta( $pid, '_wrb_faqs' );
	delete_post_meta( $pid, '_wrb_original' );
	wp_send_json_success();
} );

/* ------------------------------------------------------------------ */
/* Front end: preview, styles, FAQ schema                              */
/* ------------------------------------------------------------------ */
function wrbc_is_preview() {
	if ( empty( $_GET['wrb_opt_preview'] ) || ! is_singular() ) return false; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nonce verified below.
	$pid = get_queried_object_id();
	return current_user_can( 'edit_post', $pid ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wrbp'] ?? '' ) ), 'wrbc_preview_' . $pid );
}
add_action( 'init', function () {
	if ( ! empty( $_GET['wrb_frame'] ) ) add_filter( 'show_admin_bar', '__return_false' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only hides the admin bar inside the preview frame.
} );
add_filter( 'the_content', function ( $c ) {
	if ( ! wrbc_is_preview() || (int) get_the_ID() !== (int) get_queried_object_id() ) return $c;
	$r = get_post_meta( get_queried_object_id(), '_wrb_pending', true );
	if ( empty( $r['content'] ) ) return $c;
	$top = '';
	// If the post already has a featured image, the preview swaps it in place (see filters below).
	if ( ! empty( $r['featured']['url'] ) && ! has_post_thumbnail( get_queried_object_id() ) ) $top = '<!-- wp:image {"sizeSlug":"large","className":"wrb-opt-img wrb-opt-featured"} --><figure class="wp-block-image size-large wrb-opt-img wrb-opt-featured"><img src="' . esc_url( $r['featured']['url'] ) . '" alt="' . esc_attr( $r['featured']['alt'] ?? '' ) . '"/><figcaption class="wp-element-caption">New featured image</figcaption></figure><!-- /wp:image -->' . "\n\n";
	return $top . wrbc_kses( $r['content'] );
}, 0 );

/* Preview: show the new featured image in the theme's own featured image spot. */
function wrbc_preview_featured_url() {
	static $url = null;
	if ( null !== $url ) return $url;
	$url = '';
	if ( ! wrbc_is_preview() ) return $url;
	$r = get_post_meta( get_queried_object_id(), '_wrb_pending', true );
	return $url = (string) ( $r['featured']['url'] ?? '' );
}
add_filter( 'post_thumbnail_html', function ( $html, $post_id ) {
	$url = wrbc_preview_featured_url();
	if ( ! $url || (int) $post_id !== (int) get_queried_object_id() || ! $html ) return $html;
	$html = preg_replace( '/\ssrcset="[^"]*"/', '', $html );
	$html = preg_replace( '/\ssizes="[^"]*"/', '', $html );
	return preg_replace( '/\ssrc="[^"]*"/', ' src="' . esc_url( $url ) . '"', $html, 1 );
}, 99, 2 );
add_filter( 'wp_get_attachment_image_src', function ( $img, $att_id ) {
	$url = wrbc_preview_featured_url();
	if ( ! $url || ! is_array( $img ) || (int) $att_id !== (int) get_post_thumbnail_id( get_queried_object_id() ) ) return $img;
	$img[0] = $url;
	return $img;
}, 99, 2 );

add_action( 'wp_enqueue_scripts', function () {
	if ( ! is_singular() ) return;
	if ( ! get_post_meta( get_queried_object_id(), '_wrb_optimized', true ) && ! wrbc_is_preview() ) return;
	wp_enqueue_style( 'wrbc-front', WRBC_URL . 'assets/front.css', array(), WRBC_VER );
	wp_enqueue_script( 'wrbc-front', WRBC_URL . 'assets/front.js', array(), WRBC_VER, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	$s = wrbc_opt();
	wp_add_inline_style( 'wrbc-front', ':root{--wrb-a:' . esc_attr( $s['accent'] ) . ';--wrb-b:' . esc_attr( $s['accent2'] ?: $s['accent'] ) . ';}' );
} );

/* Show the same styling inside the block editor for optimized posts. */
add_action( 'enqueue_block_assets', function () {
	if ( ! is_admin() ) return;
	$pid = isset( $_GET['post'] ) ? absint( wp_unslash( $_GET['post'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only, only decides whether to load a stylesheet.
	if ( ! $pid || ! get_post_meta( $pid, '_wrb_optimized', true ) ) return;
	wp_enqueue_style( 'wrbc-front-editor', WRBC_URL . 'assets/front.css', array(), WRBC_VER );
	$s = wrbc_opt();
	wp_add_inline_style( 'wrbc-front-editor', ':root{--wrb-a:' . esc_attr( $s['accent'] ) . ';--wrb-b:' . esc_attr( $s['accent2'] ?: $s['accent'] ) . ';}' );
} );

add_action( 'wp_head', function () {
	if ( ! is_singular() || wrbc_is_preview() ) return;
	$pid  = get_queried_object_id();
	// If a [wrb_faq] block is present (e.g. FAQ Builder rebuilt the FAQs), the shortcode emits the schema; don't double it.
	if ( has_shortcode( (string) get_post_field( 'post_content', $pid ), 'wrb_faq' ) ) return;
	$faqs = get_post_meta( $pid, '_wrb_faqs', true );
	if ( ! get_post_meta( $pid, '_wrb_optimized', true ) || empty( $faqs ) ) return;
	$items = array();
	foreach ( $faqs as $f ) if ( ! empty( $f['q'] ) && ! empty( $f['a'] ) ) $items[] = array( '@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $f['a'] ) );
	if ( $items ) echo '<script type="application/ld+json">' . wp_json_encode( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON-LD encoded with wp_json_encode().
		 array( '@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $items ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . "</script>\n";
} );
