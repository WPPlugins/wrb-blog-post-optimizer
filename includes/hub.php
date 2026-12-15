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
	add_submenu_page( 'wrb-hub', 'Write a Post', 'Write a Post', 'edit_posts', 'wrb-writer', 'wrbc_writer_page' );
	add_submenu_page( 'wrb-hub', 'Bulk Optimize', 'Bulk Optimize', 'edit_posts', 'wrb-bulk', 'wrbc_bulk_page' );
	add_submenu_page( 'wrb-hub', 'Social Posts', 'Social Posts', 'edit_posts', 'wrb-repurpose', 'wrbc_repurpose_page' );
	add_submenu_page( 'wrb-hub', 'Quotable Stats', 'Quotable Stats', 'edit_posts', 'wrb-quotable', 'wrbc_quotable_page' );
	add_submenu_page( 'wrb-hub', 'FAQ Builder', 'FAQ Builder', 'edit_pages', 'wrb-faqs', 'wrbc_faqs_page' );
	add_submenu_page( 'wrb-hub', 'GBP Autopilot', 'GBP Autopilot', 'edit_posts', 'wrb-gbp', 'wrbc_gbp_page' );
	add_submenu_page( 'wrb-hub', 'Review Replies', 'Review Replies', 'edit_posts', 'wrb-reviews', 'wrbc_reviews_page' );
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
	$wrb_pages = array( 'wrb-hub', 'wrb-optimize', 'wrb-writer', 'wrb-bulk', 'wrb-repurpose', 'wrb-quotable', 'wrb-faqs', 'wrb-gbp', 'wrb-reviews', 'wrb-product', 'wrb-category', 'wrbc-settings' );
	if ( in_array( $page, $wrb_pages, true ) ) {
		wp_enqueue_style( 'wrbc-hub', WRBC_URL . 'assets/hub.css', array(), WRBC_VER );
	}
} );

/* Keep the branded hub screens clean: stop other plugins' admin notices (update nags,
   banners, etc.) from being pulled into the WRB header. Our own status messages are shown
   inline on the page, so nothing of ours is lost. Only runs on WRB hub screens. */
add_action( 'in_admin_header', function () {
	$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only screen check.
	$wrb_pages = array( 'wrb-hub', 'wrb-optimize', 'wrb-writer', 'wrb-bulk', 'wrb-repurpose', 'wrb-quotable', 'wrb-faqs', 'wrb-gbp', 'wrb-reviews', 'wrb-product', 'wrb-category', 'wrbc-settings' );
	if ( in_array( $page, $wrb_pages, true ) ) {
		remove_all_actions( 'admin_notices' );
		remove_all_actions( 'all_admin_notices' );
	}
}, 1000 );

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
	$unltd     = ! empty( $acc['unlimited'] );
	$buy       = wrbc_buy_url( $acc );
	?>
	<div class="wrbh-hero<?php echo $compact ? ' is-compact' : ''; ?>">
		<div class="wrbh-logo"><img src="<?php echo esc_url( WRBC_URL . 'assets/wrb-mark-white.png' ); ?>" alt="" style="width:32px;height:auto;display:block"></div>
		<div class="wrbh-hero-text">
			<h1><?php echo esc_html( $title ); ?></h1>
			<?php if ( $sub ) : ?><p><?php echo esc_html( $sub ); ?></p><?php endif; ?>
		</div>
		<div class="wrbh-hero-right">
			<?php if ( $connected && null !== $credits ) : ?>
				<span class="wrbh-pill" title="Credits remaining"><span class="wrbh-dot">&#x2B22;</span> <?php echo $unltd ? 'Unlimited credits' : esc_html( number_format_i18n( $credits ) ) . ' credits'; ?></span>
				<?php if ( ! $unltd ) : ?><a class="wrbh-btn" href="<?php echo esc_url( $buy ); ?>" target="_blank" rel="noopener">Get credits</a><?php endif; ?>
			<?php else : ?>
				<a class="wrbh-btn" href="<?php echo esc_url( wrbc_hub_url( 'wrbc-settings' ) ); ?>">Connect your account</a>
			<?php endif; ?>
		</div>
	</div>
	<hr class="wp-header-end" style="margin:0;border:0;height:0">
	<?php
}

/** Small info tooltip: wrbc_hub_tip('text'). */
function wrbc_hub_tip( $text ) {
	return '<span class="wrbh-info" tabindex="0" aria-label="' . esc_attr( $text ) . '">i<span class="wrbh-tip">' . esc_html( $text ) . '</span></span>';
}

/* ------------------------------------------------------------------ */
/* Review prompt: a gentle, dismissible ask after the plugin has been  */
/* used for a while. Shown on the Dashboard only, below the header.    */
/* ------------------------------------------------------------------ */
add_action( 'admin_init', function () {
	if ( ! get_option( 'wrbc_since' ) ) add_option( 'wrbc_since', time(), '', false );

	if ( empty( $_GET['wrb_review'] ) || ! is_user_logged_in() ) return; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nonce verified below before any change.
	$nonce = isset( $_GET['_wrbr'] ) ? sanitize_text_field( wp_unslash( $_GET['_wrbr'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, 'wrb_review' ) ) return;
	$act = sanitize_key( wp_unslash( $_GET['wrb_review'] ) );
	$uid = get_current_user_id();
	if ( 'later' === $act ) update_user_meta( $uid, 'wrbc_review_snooze', time() + 14 * DAY_IN_SECONDS );
	else update_user_meta( $uid, 'wrbc_review_off', 1 ); // "done" or "dismiss" — stop asking for good.
	wp_safe_redirect( remove_query_arg( array( 'wrb_review', '_wrbr' ) ) );
	exit;
} );

/** Whether to show the review prompt to the current user. */
function wrbc_review_due() {
	$uid = get_current_user_id();
	if ( ! $uid ) return false;
	// Admin preview: append ?wrbrev_preview=1 to the Dashboard URL to see the card anytime.
	if ( current_user_can( 'manage_options' ) && isset( $_GET['wrbrev_preview'] ) ) return true; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only preview flag, no change made.
	if ( get_user_meta( $uid, 'wrbc_review_off', true ) ) return false;
	$snooze = (int) get_user_meta( $uid, 'wrbc_review_snooze', true );
	if ( $snooze && time() < $snooze ) return false;
	if ( time() - (int) get_option( 'wrbc_since', time() ) < 7 * DAY_IN_SECONDS ) return false;
	return (int) get_option( 'wrbc_applied_count', 0 ) >= 1; // only after they've actually optimized something
}

/** Render the review prompt card (caller decides placement; it sits below the header). */
function wrbc_review_card() {
	if ( ! wrbc_review_due() ) return;
	$nonce  = wp_create_nonce( 'wrb_review' );
	$later  = esc_url( add_query_arg( array( 'wrb_review' => 'later', '_wrbr' => $nonce ) ) );
	$done   = esc_url( add_query_arg( array( 'wrb_review' => 'done', '_wrbr' => $nonce ) ) );
	$review = 'https://wordpress.org/support/plugin/wrb-blog-post-optimizer/reviews/#new-post';
	?>
	<div class="wrbh-review">
		<div class="wrbh-review-ic">&#9733;</div>
		<div class="wrbh-review-body">
			<h3>Enjoying Write Rank Build?</h3>
			<p>You&rsquo;ve been optimizing with it for a little while now &mdash; that&rsquo;s awesome. A quick rating helps other small businesses find the plugin and keeps us building new features. It takes about thirty seconds, and it means a lot.</p>
			<div class="wrbh-review-actions">
				<a class="wrbh-review-btn" href="<?php echo esc_url( $review ); ?>" target="_blank" rel="noopener">Leave a quick review</a>
				<a class="wrbh-review-link" href="<?php echo $later; ?>">Maybe later</a>
				<a class="wrbh-review-link" href="<?php echo $done; ?>">I already did</a>
			</div>
		</div>
		<a class="wrbh-review-x" href="<?php echo $done; ?>" aria-label="Dismiss">&times;</a>
	</div>
	<?php
}

/**
 * Render a standard "How this works" help panel, used on every tool screen so
 * they all explain themselves the same way and match the dashboard look.
 *
 * @param string $what  One or two sentences: what the tool does.
 * @param array  $steps Short step strings, shown as a numbered list (optional).
 * @param string $tip   Optional one-line tip shown under the steps.
 */
function wrbc_hub_how( $what, $steps = array(), $tip = '' ) {
	?>
	<div class="wrbh-how">
		<h2>How this works</h2>
		<p><?php echo wp_kses_post( $what ); ?></p>
		<?php if ( ! empty( $steps ) ) : ?>
			<ol class="wrbh-howsteps">
				<?php foreach ( $steps as $s ) echo '<li>' . wp_kses_post( $s ) . '</li>'; ?>
			</ol>
		<?php endif; ?>
		<?php if ( $tip ) : ?><p class="wrbh-howtip"><?php echo wp_kses_post( $tip ); ?></p><?php endif; ?>
	</div>
	<?php
}

/* ------------------------------------------------------------------ */
/* "Pick a post/page to start" list, shown on a tool's own screen       */
/* ------------------------------------------------------------------ */
/**
 * Render a searchable list of the user's recent posts (or pages), each with a
 * button that opens the tool for that item. Shown on a per-post tool's own
 * screen so you launch straight from there instead of hunting in the Posts list.
 *
 * $opts: post_type, statuses[], number, url (callable($id):string), button,
 *        label, empty.
 */
function wrbc_hub_pick_posts( $opts ) {
	$opts = wp_parse_args( $opts, array(
		'post_type' => 'post',
		'statuses'  => array( 'publish', 'draft', 'future', 'private' ),
		'number'    => 40,
		'url'       => null,
		'button'    => 'Open',
		'label'     => 'Pick a post to start',
		'empty'     => 'Nothing here yet.',
	) );
	if ( ! is_callable( $opts['url'] ) ) return;
	$ids = get_posts( array(
		'post_type'        => $opts['post_type'],
		'post_status'      => $opts['statuses'],
		'numberposts'      => (int) $opts['number'],
		'orderby'          => 'modified',
		'order'            => 'DESC',
		'fields'           => 'ids',
		'suppress_filters' => false,
	) );
	echo '<div class="wrbh-pick">';
	echo '<div class="wrbh-pick-head"><strong>' . esc_html( $opts['label'] ) . '</strong>';
	if ( $ids ) echo '<input type="search" class="wrbh-pick-search" placeholder="Search by title&hellip;" aria-label="Search">';
	echo '</div>';
	if ( ! $ids ) {
		echo '<p class="description" style="margin:8px 2px 2px">' . esc_html( $opts['empty'] ) . '</p></div>';
		return;
	}
	echo '<div class="wrbh-pick-list">';
	foreach ( $ids as $id ) {
		$title = get_the_title( $id );
		if ( '' === $title ) $title = '(no title)';
		$meta  = ucfirst( (string) get_post_status( $id ) ) . ' &middot; ' . get_the_date( '', $id );
		echo '<div class="wrbh-pick-row" data-t="' . esc_attr( strtolower( $title ) ) . '">';
		echo '<div class="wrbh-pick-t"><span class="wrbh-pick-ti">' . esc_html( $title ) . '</span><span class="wrbh-pick-m">' . wp_kses_post( $meta ) . '</span></div>';
		echo '<a class="wrbh-pick-go" href="' . esc_url( call_user_func( $opts['url'], $id ) ) . '">' . esc_html( $opts['button'] ) . ' &rarr;</a>';
		echo '</div>';
	}
	echo '</div><p class="wrbh-pick-none description" hidden>No matches.</p></div>';
	wrbc_hub_pick_script();
}

/* Shared search-filter script for the pick lists; printed once per page. */
function wrbc_hub_pick_script() {
	static $done = false;
	if ( $done ) return;
	$done = true;
	?>
	<script>
	( function () {
		document.querySelectorAll( '.wrbh-pick' ).forEach( function ( box ) {
			var s = box.querySelector( '.wrbh-pick-search' );
			if ( ! s ) return;
			var rows = box.querySelectorAll( '.wrbh-pick-row' ), none = box.querySelector( '.wrbh-pick-none' );
			s.addEventListener( 'input', function () {
				var q = s.value.trim().toLowerCase(), shown = 0;
				rows.forEach( function ( r ) {
					var hit = ! q || r.getAttribute( 'data-t' ).indexOf( q ) >= 0;
					r.style.display = hit ? '' : 'none'; if ( hit ) shown++;
				} );
				if ( none ) none.hidden = shown > 0;
			} );
		} );
	} )();
	</script>
	<?php
}

/* Like wrbc_hub_pick_posts, but for taxonomy terms (e.g. product categories). */
function wrbc_hub_pick_terms( $opts ) {
	$opts = wp_parse_args( $opts, array(
		'taxonomy' => 'product_cat',
		'number'   => 80,
		'url'      => null,
		'button'   => 'Open',
		'label'    => 'Pick a category to start',
		'empty'    => 'No categories yet.',
	) );
	if ( ! is_callable( $opts['url'] ) ) return;
	$terms = get_terms( array( 'taxonomy' => $opts['taxonomy'], 'hide_empty' => false, 'number' => (int) $opts['number'], 'orderby' => 'count', 'order' => 'DESC' ) );
	echo '<div class="wrbh-pick">';
	echo '<div class="wrbh-pick-head"><strong>' . esc_html( $opts['label'] ) . '</strong>';
	if ( ! is_wp_error( $terms ) && $terms ) echo '<input type="search" class="wrbh-pick-search" placeholder="Search by name&hellip;" aria-label="Search">';
	echo '</div>';
	if ( is_wp_error( $terms ) || ! $terms ) {
		echo '<p class="description" style="margin:8px 2px 2px">' . esc_html( $opts['empty'] ) . '</p></div>';
		return;
	}
	echo '<div class="wrbh-pick-list">';
	foreach ( $terms as $term ) {
		$name = $term->name ? $term->name : '(no name)';
		$meta = (int) $term->count . ' product' . ( 1 === (int) $term->count ? '' : 's' );
		echo '<div class="wrbh-pick-row" data-t="' . esc_attr( strtolower( $name ) ) . '">';
		echo '<div class="wrbh-pick-t"><span class="wrbh-pick-ti">' . esc_html( $name ) . '</span><span class="wrbh-pick-m">' . esc_html( $meta ) . '</span></div>';
		echo '<a class="wrbh-pick-go" href="' . esc_url( call_user_func( $opts['url'], $term->term_id ) ) . '">' . esc_html( $opts['button'] ) . ' &rarr;</a>';
		echo '</div>';
	}
	echo '</div><p class="wrbh-pick-none description" hidden>No matches.</p></div>';
	wrbc_hub_pick_script();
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
	$unltd     = ! empty( $acc['unlimited'] );
	$applied   = (int) get_option( 'wrbc_applied_count', 0 );
	$woo       = function_exists( 'wrbc_has_woo' ) && wrbc_has_woo();
	$buy       = wrbc_buy_url( $acc );

	$tools = array(
		array( 'wrb-optimize', '&#9998;', 'Optimize Post', 'Rewrite and structure any single blog post for SEO &amp; AI search — preview side by side before anything changes.' ),
		array( 'wrb-bulk', '&#9776;', 'Bulk Optimize', 'Queue many old posts at once and optimize them together to save time.' ),
		array( 'wrb-repurpose', '&#10070;', 'Social Posts', 'Turn any post into ready-to-paste captions for Facebook, X, LinkedIn and more.' ),
		array( 'wrb-quotable', '&#8220;', 'Quotable Stats', 'Find a real, sourced statistic for the vague claims in a post, so AI search has a number to quote.' ),
		array( 'wrb-faqs', '&#63;', 'FAQ Builder', 'Add a Frequently Asked Questions section with schema to any page, answered from the page&rsquo;s own content.' ),
		array( 'wrb-gbp', '&#128205;', 'GBP Autopilot', 'Keep your Google Business Profile active: auto-post updates from your latest content on a schedule you set.' ),
		array( 'wrb-reviews', '&#9733;', 'Review Replies', 'Draft and auto-post genuine replies to your Google reviews. Happy ones can post automatically; tough ones wait for your OK.' ),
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
		<?php wrbc_review_card(); ?>

		<div class="wrbh-sec"><h2>Overview</h2><span class="wrbh-line"></span></div>
		<div class="wrbh-stats">
			<div class="wrbh-stat">
				<div class="wrbh-ic">&#x2B22;</div>
				<div class="wrbh-n"><?php echo $connected ? ( $unltd ? 'Unlimited' : esc_html( number_format_i18n( $credits ) ) ) : '—'; ?></div>
				<div class="wrbh-l">Credits remaining</div>
				<div class="wrbh-sub"><?php echo $connected ? ( $unltd ? 'Unlimited optimizations on this account' : esc_html( 'Enough for about ' . number_format_i18n( $credits ) . ' optimizations' ) ) : 'Connect your account to see your balance'; ?></div>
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
					<div class="wrbh-big"><?php echo $connected ? ( $unltd ? 'Unlimited' : esc_html( number_format_i18n( $credits ) ) ) : '—'; ?></div>
					<div class="wrbh-note"><?php echo $connected ? 'credits remaining' : 'Connect your account to see your balance'; ?></div>
					<?php if ( ! ( $connected && $unltd ) ) : ?><a class="wrbh-buy" href="<?php echo esc_url( $connected ? $buy : wrbc_hub_url( 'wrbc-settings' ) ); ?>" <?php echo $connected ? 'target="_blank" rel="noopener"' : ''; ?>><?php echo $connected ? 'Top up credits' : 'Connect account'; ?></a><?php endif; ?>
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
