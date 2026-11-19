<?php
/**
 * WRB Hub — single top-level admin menu + dashboard.
 *
 * Registrar pattern: this file owns the "Write Rank Build" top-level menu and
 * registers every WRB tool page under it in a fixed order. The individual
 * modules (bulk, repurpose, product, category) define their page callbacks but
 * no longer register their own menu items, so any mix of them nests cleanly.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/** URL of a hub tool page. */
function wrbc_hub_url( $slug = 'wrb-hub', $args = array() ) {
	return add_query_arg( array_merge( array( 'page' => $slug ), $args ), admin_url( 'admin.php' ) );
}

/** Brand menu icon (the WRB mark) as an inline SVG data URI, so WordPress sizes it to 20x20 in the admin menu. */
function wrbc_hub_menu_icon() {
	return 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAxNDQgMTYwIj48ZyB0cmFuc2Zvcm09InRyYW5zbGF0ZSgwLjAwMDAwMCwxNjAuMDAwMDAwKSBzY2FsZSgwLjEwMDAwMCwtMC4xMDAwMDApIiBmaWxsPSIjYTdhYWFkIiBzdHJva2U9Im5vbmUiPiA8cGF0aCBkPSJNMTE1MCAxNDkwIGMtMTA3IC02MSAtMTk2IC0xMTMgLTE5NyAtMTE3IC0yIC01IDIwIC0yMSA0OCAtMzggMjggLTE2IDU1IC0zMyA2MCAtMzYgOSAtNSAtNDkgLTE1NyAtOTMgLTI0MiBsLTE5IC0zOSAtMjU3IDMgYy0yMzAgMyAtMjYwIDIgLTI4OSAtMTQgLTgyIC00NCAtODIgLTE3MCAtMSAtMjE0IDI5IC0xNiA2NSAtMTggMzE4IC0yMSAzMDkgLTQgMzcyIDMgNDA5IDQyIDEyIDEzIDU1IDEwMSA5NSAxOTUgNDEgOTUgNzYgMTc0IDc5IDE3NyAzIDMgMzMgLTcgNjcgLTIxIDM0IC0xNCA2NCAtMjQgNjYgLTIyIDMgMiAtMiAzOCAtMTAgNzggLTggNDEgLTI3IDEzNyAtNDEgMjE0IC0xNSA3NyAtMzAgMTQ1IC0zNCAxNTIgLTQgOCAtNjcgLTIyIC0yMDEgLTk3eiBNNzQgNjIxIGMtNDUgLTI3IC02NCAtNTkgLTY0IC0xMDYgMCAtNTggMzAgLTEwMiA3OSAtMTE1IDI3IC03IDE4NyAtMTAgNDc3IC04IGw0MzYgMyAyOSAzMiBjMTYgMTggMzIgNDUgMzUgNTkgMTAgNDEgLTEzIDEwMCAtNDkgMTI2IGwtMzIgMjMgLTQ0MCAzIGMtNDIwIDIgLTQ0MSAxIC00NzEgLTE3eiBNNjkgMjM0IGMtNzUgLTMxIC05MyAtMTQwIC0zMSAtMTk1IGwyOSAtMjYgMzU5IC02IGM0MzMgLTggNDU0IC02IDQ5NCA0MCA1MyA1OSAzNSAxNTQgLTM0IDE4NyAtMzAgMTQgLTgyIDE2IC00MDggMTUgLTMwOCAwIC0zNzkgLTMgLTQwOSAtMTV6Ii8+IDwvZz48L3N2Zz4=';
}

/* Register the single top-level menu and all tool pages, in order. */
add_action( 'admin_menu', function () {
	$woo = function_exists( 'wrbc_has_woo' ) && wrbc_has_woo();

	add_menu_page(
		'Write Rank Build',
		'Write Rank Build',
		'edit_posts',
		'wrb-hub',
		'wrbc_hub_dashboard',
		wrbc_hub_menu_icon(),
		58
	);
	add_submenu_page( 'wrb-hub', 'WRB Hub', 'Dashboard', 'edit_posts', 'wrb-hub', 'wrbc_hub_dashboard' );
	add_submenu_page( 'wrb-hub', 'Optimize Post', 'Optimize Post', 'edit_posts', 'wrb-optimize', 'wrbc_optimize_page' );
	add_submenu_page( 'wrb-hub', 'Bulk Optimize', 'Bulk Optimize', 'edit_posts', 'wrb-bulk', 'wrbc_bulk_page' );
	add_submenu_page( 'wrb-hub', 'Social Posts', 'Social Posts', 'edit_posts', 'wrb-repurpose', 'wrbc_repurpose_page' );
	if ( $woo ) {
		add_submenu_page( 'wrb-hub', 'Product Optimizer', 'Product Optimizer', 'edit_products', 'wrb-product', 'wrbc_product_page' );
		add_submenu_page( 'wrb-hub', 'Category Optimizer', 'Category Optimizer', 'manage_product_terms', 'wrb-category', 'wrbc_category_page' );
	}
	add_submenu_page( 'wrb-hub', 'Settings', 'Settings', 'manage_options', 'wrbc-settings', 'wrbc_settings_page' );
}, 9 );

/* Keep the single-post Optimize screen reachable but out of the submenu list (it opens per post). */
add_action( 'admin_head', function () { remove_submenu_page( 'wrb-hub', 'wrb-optimize' ); } );

/* Load the hub stylesheet on every WRB admin screen. */
add_action( 'admin_enqueue_scripts', function ( $hook ) {
	$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only, only decides whether to load a stylesheet.
	$wrb_pages = array( 'wrb-hub', 'wrb-optimize', 'wrb-bulk', 'wrb-repurpose', 'wrb-product', 'wrb-category', 'wrbc-settings' );
	if ( in_array( $page, $wrb_pages, true ) ) {
		wp_enqueue_style( 'wrbc-hub', WRBC_URL . 'assets/hub.css', array(), WRBC_VER );
	}
} );

/* ------------------------------------------------------------------ */
/* Shared header used across all hub pages                             */
/* ------------------------------------------------------------------ */
/**
 * Render the branded page header (logo + title + live credits pill).
 *
 * @param string $title   Page title.
 * @param string $sub     Short subtitle.
 * @param bool   $compact Smaller header for tool pages.
 */
function wrbc_hub_header( $title, $sub = '', $compact = false ) {
	$acc       = function_exists( 'wrbc_opt' ) ? (array) wrbc_opt( 'account' ) : array();
	$connected = ! empty( $acc['email'] );
	$credits   = isset( $acc['credits'] ) ? (int) $acc['credits'] : null;
	$buy       = $acc['buy_url'] ?? WRBC_SERVER;
	?>
	<div class="wrbh-hero<?php echo $compact ? ' is-compact' : ''; ?>">
		<div class="wrbh-logo"><img src="<?php echo esc_url( WRBC_URL . 'assets/wrb-mark-white.png' ); ?>" alt="" style="width:32px;height:auto;display:block"></div>
		<div class="wrbh-hero-text">
			<h1><?php echo esc_html( $title ); ?></h1>
			<?php if ( $sub ) : ?><p><?php echo esc_html( $sub ); ?></p><?php endif; ?>
		</div>
		<div class="wrbh-hero-right">
			<?php if ( $connected && null !== $credits ) : ?>
				<span class="wrbh-pill" title="Credits remaining"><span class="wrbh-dot">&#x2B22;</span> <?php echo esc_html( number_format_i18n( $credits ) ); ?> credits</span>
				<a class="wrbh-btn" href="<?php echo esc_url( $buy ); ?>" target="_blank" rel="noopener">Get credits</a>
			<?php else : ?>
				<a class="wrbh-btn" href="<?php echo esc_url( wrbc_hub_url( 'wrbc-settings' ) ); ?>">Connect your account</a>
			<?php endif; ?>
		</div>
	</div>
	<?php
}

/** Small info tooltip: wrbc_hub_tip('text'). */
function wrbc_hub_tip( $text ) {
	return '<span class="wrbh-info" tabindex="0" aria-label="' . esc_attr( $text ) . '">i<span class="wrbh-tip">' . esc_html( $text ) . '</span></span>';
}

/* ------------------------------------------------------------------ */
/* Dashboard                                                           */
/* ------------------------------------------------------------------ */
function wrbc_hub_dashboard() {
	if ( ! current_user_can( 'edit_posts' ) ) return;
	if ( function_exists( 'wrbc_refresh_account' ) ) wrbc_refresh_account();

	$s         = wrbc_opt();
	$acc       = (array) $s['account'];
	$connected = ! empty( $acc['email'] );
	$credits   = isset( $acc['credits'] ) ? (int) $acc['credits'] : 0;
	$applied   = (int) get_option( 'wrbc_applied_count', 0 );
	$woo       = function_exists( 'wrbc_has_woo' ) && wrbc_has_woo();
	$buy       = $acc['buy_url'] ?? WRBC_SERVER;

	$tools = array(
		array( 'wrb-optimize', '&#9998;', 'Optimize Post', 'Rewrite and structure any single blog post for SEO &amp; AI search — preview side by side before anything changes.' ),
		array( 'wrb-bulk', '&#9776;', 'Bulk Optimize', 'Queue many old posts at once and optimize them together to save time.' ),
		array( 'wrb-repurpose', '&#10070;', 'Social Posts', 'Turn any post into ready-to-paste captions for Facebook, X, LinkedIn and more.' ),
	);
	if ( $woo ) {
		$tools[] = array( 'wrb-product', '&#128722;', 'Product Optimizer', 'Sharpen WooCommerce product titles and descriptions to convert and rank.' );
		$tools[] = array( 'wrb-category', '&#9638;', 'Category Optimizer', 'Add rich, keyword-aware intro copy to your WooCommerce category pages.' );
	}
	$tools[] = array( 'wrbc-settings', '&#9881;', 'Settings', 'Connect your account, set brand colors, and control what the optimizer changes.' );

	$addons = array(
		array( WRBC_SERVER . '/ai-visibility-checker/', '&#9673;', 'AI Visibility Checker', 'See exactly how ChatGPT, Gemini and Google AI describe your business — and fix the gaps.' ),
		array( WRBC_SERVER . '/blog-optimizer/', '&#9881;', 'More WRB tools', 'Voice-overs, site fixes and more — built to help your content get found.' ),
	);
	?>
	<div class="wrap wrbh">
		<?php wrbc_hub_header( 'Write Rank Build Hub', 'Everything you need to optimize, repurpose, and rank your content — in one place.' ); ?>

		<div class="wrbh-sec"><h2>Overview</h2><span class="wrbh-line"></span></div>
		<div class="wrbh-stats">
			<div class="wrbh-stat">
				<div class="wrbh-ic">&#x2B22;</div>
				<div class="wrbh-n"><?php echo $connected ? esc_html( number_format_i18n( $credits ) ) : '—'; ?></div>
				<div class="wrbh-l">Credits remaining</div>
				<div class="wrbh-sub"><?php echo $connected ? esc_html( 'Enough for about ' . number_format_i18n( $credits ) . ' optimizations' ) : 'Connect your account to see your balance'; ?></div>
			</div>
			<div class="wrbh-stat">
				<div class="wrbh-ic">&#10022;</div>
				<div class="wrbh-n"><?php echo esc_html( number_format_i18n( $applied ) ); ?></div>
				<div class="wrbh-l">Posts optimized</div>
				<div class="wrbh-sub"><?php echo $applied ? 'Great work — keep it going' : 'Optimize your first post below'; ?></div>
			</div>
			<div class="wrbh-stat">
				<div class="wrbh-ic">&#9673;</div>
				<div class="wrbh-n" style="font-size:22px"><?php echo $connected ? 'Active' : 'Not connected'; ?></div>
				<div class="wrbh-l"><?php echo $connected ? esc_html( $acc['email'] ) : 'Account'; ?></div>
				<div class="wrbh-sub <?php echo $connected ? '' : 'is-warn'; ?>"><?php echo $connected ? 'Connected &amp; ready' : 'Add your key in Settings'; ?></div>
			</div>
		</div>

		<div class="wrbh-sec"><h2>Your tools</h2><span class="wrbh-line"></span></div>
		<div class="wrbh-tools">
			<?php foreach ( $tools as $t ) : ?>
				<a class="wrbh-tool" href="<?php echo esc_url( wrbc_hub_url( $t[0] ) ); ?>">
					<div class="wrbh-tic"><?php echo wp_kses_post( $t[1] ); ?></div>
					<h3><?php echo esc_html( $t[2] ); ?></h3>
					<p><?php echo wp_kses_post( $t[3] ); ?></p>
					<span class="wrbh-open">Open &rarr;</span>
				</a>
			<?php endforeach; ?>
		</div>

		<div class="wrbh-sec"><h2>Get set up</h2><span class="wrbh-line"></span></div>
		<div class="wrbh-cols">
			<div class="wrbh-panel">
				<h3>Getting started</h3>
				<p class="wrbh-psub">Three quick steps and you're optimizing. You can always come back here.</p>
				<div class="wrbh-step">
					<span class="wrbh-check done">&#10003;</span>
					<div><div class="wrbh-t">Install the plugin</div><div class="wrbh-d">Done — welcome aboard.</div></div>
				</div>
				<div class="wrbh-step">
					<span class="wrbh-check <?php echo $connected ? 'done' : 'now'; ?>"><?php echo $connected ? '&#10003;' : '2'; ?></span>
					<div>
						<div class="wrbh-t">Connect your account <?php echo wp_kses_post( wrbc_hub_tip( 'Paste the site key from your Write Rank Build account. This links the plugin to your credit balance so optimizations can run.' ) ); ?></div>
						<div class="wrbh-d"><?php echo $connected ? esc_html( 'Connected as ' . $acc['email'] . '.' ) : 'Add your key so the plugin can use your credits.'; ?></div>
					</div>
					<?php if ( ! $connected ) : ?><a class="wrbh-go" href="<?php echo esc_url( wrbc_hub_url( 'wrbc-settings' ) ); ?>">Connect</a><?php endif; ?>
				</div>
				<div class="wrbh-step">
					<span class="wrbh-check <?php echo $applied ? 'done' : 'todo'; ?>"><?php echo $applied ? '&#10003;' : '3'; ?></span>
					<div><div class="wrbh-t">Optimize your first post</div><div class="wrbh-d">Pick any post, click Optimize, and preview the result before approving.</div></div>
					<?php if ( $connected && ! $applied ) : ?><a class="wrbh-go" href="<?php echo esc_url( admin_url( 'edit.php' ) ); ?>">Pick a post</a><?php endif; ?>
				</div>
			</div>
			<div class="wrbh-panel">
				<h3>Your credits</h3>
				<p class="wrbh-psub"><?php echo $connected ? 'Available to spend' : 'Not connected yet'; ?></p>
				<div class="wrbh-credits">
					<div class="wrbh-big"><?php echo $connected ? esc_html( number_format_i18n( $credits ) ) : '—'; ?></div>
					<div class="wrbh-note"><?php echo $connected ? 'credits remaining' : 'Connect your account to see your balance'; ?></div>
					<a class="wrbh-buy" href="<?php echo esc_url( $connected ? $buy : wrbc_hub_url( 'wrbc-settings' ) ); ?>" <?php echo $connected ? 'target="_blank" rel="noopener"' : ''; ?>><?php echo $connected ? 'Top up credits' : 'Connect account'; ?></a>
				</div>
			</div>
		</div>

		<div class="wrbh-sec"><h2>Discover more WRB tools</h2><span class="wrbh-line"></span></div>
		<div class="wrbh-tools">
			<?php foreach ( $addons as $a ) : ?>
				<a class="wrbh-tool is-addon" href="<?php echo esc_url( $a[0] ); ?>" target="_blank" rel="noopener">
					<span class="wrbh-badge">Learn more</span>
					<div class="wrbh-tic"><?php echo wp_kses_post( $a[1] ); ?></div>
					<h3><?php echo esc_html( $a[2] ); ?></h3>
					<p><?php echo wp_kses_post( $a[3] ); ?></p>
					<span class="wrbh-open is-v">Learn more &rarr;</span>
				</a>
			<?php endforeach; ?>
		</div>

		<div class="wrbh-foot">
			<span>WRB Blog Post Optimizer v<?php echo esc_html( WRBC_VER ); ?></span>
			<span class="wrbh-sp"></span>
			<a href="<?php echo esc_url( WRBC_SERVER . '/blog-optimizer/' ); ?>" target="_blank" rel="noopener">Documentation</a>
			<a href="<?php echo esc_url( WRBC_SERVER . '/contact-us/' ); ?>" target="_blank" rel="noopener">Get support</a>
		</div>
	</div>
	<?php
}
