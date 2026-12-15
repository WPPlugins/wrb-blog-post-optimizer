<?php
/**
 * Quotable Stats — a separate feature of the WRB Blog Post Optimizer.
 *
 * Finds places in a post that make a claim in vague terms with no number,
 * asks the server to look up a REAL, sourced statistic for each (web-search
 * grounded; nothing invented), and lets you insert the one you approve as a
 * clean [wrb_stat] block right after the sentence it belongs to.
 *
 * Posts only (pages are handled by the optimizer, so this never clutters a
 * page). The "Quotable stats" link only appears on posts that actually have a
 * spot worth a number.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function wrbc_qs_url( $post_id ) { return admin_url( 'admin.php?page=wrb-quotable&post=' . (int) $post_id ); }

/* Menu registered by includes/hub.php */

/**
 * Heuristic: sentences that make a claim with vague quantifiers but carry no
 * number. Reads the raw post content (shortcodes and tags stripped) so a
 * flagged sentence maps straight back to a paragraph for insertion.
 * Returns up to 8 spots: id (stable index), sentence, trigger.
 */
/** WRB callout boxes the stat scanner and inserter must never touch. */
function wrbc_qs_special_classes() {
	return array( 'wrb-opt-answer', 'wrb-opt-takeaways', 'wrb-opt-faq', 'wrb-opt-stat', 'wrb-stat', 'wrb-opt-toc', 'wrb-opt-cta' );
}

/** Plain body text with the optimizer's special boxes (Quick Answer, Key Takeaways, FAQ, etc.) removed. */
function wrbc_qs_body_text( $raw_content ) {
	$content = (string) $raw_content;
	if ( ! function_exists( 'parse_blocks' ) || false === strpos( $content, '<!-- wp:' ) ) {
		return wp_strip_all_tags( strip_shortcodes( $content ) );
	}
	$skip = wrbc_qs_special_classes();
	$keep = '';
	foreach ( parse_blocks( $content ) as $b ) {
		$cls  = isset( $b['attrs']['className'] ) ? (string) $b['attrs']['className'] : '';
		$drop = false;
		if ( '' !== $cls ) { foreach ( $skip as $s ) { if ( false !== strpos( $cls, $s ) ) { $drop = true; break; } } }
		if ( $drop ) continue;
		$keep .= function_exists( 'serialize_block' ) ? serialize_block( $b ) : (string) ( $b['innerHTML'] ?? '' );
	}
	return wp_strip_all_tags( strip_shortcodes( $keep ) );
}

function wrbc_qs_find_spots( $raw_content ) {
	$text = wrbc_qs_body_text( $raw_content );
	$text = preg_replace( '/\s+/', ' ', $text );
	if ( '' === trim( $text ) ) return array();

	$triggers = array(
		'most', 'many', 'much', 'often', 'growing', 'increasingly', 'increasing', 'rising', 'surge', 'soaring',
		'majority', 'significant', 'significantly', 'more and more', 'a lot', 'lots of', 'plenty of', 'countless',
		'studies show', 'research shows', 'experts say', 'data shows', 'statistics show', 'surveys', 'rapidly',
		'skyrocket', 'booming', 'widely', 'commonly', 'frequently', 'vast majority', 'huge', 'massive', 'tons of',
	);

	$parts = preg_split( '/(?<=[.!?])\s+/', $text );
	$spots = array();
	$id    = 0;
	foreach ( $parts as $sentence ) {
		$sentence = trim( $sentence );
		if ( strlen( $sentence ) < 25 || strlen( $sentence ) > 320 ) { continue; }
		if ( preg_match( '/\d/', $sentence ) ) { continue; } // already has a number
		$low = strtolower( $sentence );
		foreach ( $triggers as $t ) {
			if ( preg_match( '/(^|[^a-z])' . preg_quote( $t, '/' ) . '([^a-z]|$)/', $low ) ) {
				$spots[] = array( 'id' => $id++, 'sentence' => $sentence, 'trigger' => $t );
				break;
			}
		}
		if ( count( $spots ) >= 8 ) { break; }
	}
	return $spots;
}

add_action( 'post_submitbox_misc_actions', function ( $post ) {
	if ( 'post' !== $post->post_type ) return;
	if ( ! wrbc_qs_find_spots( $post->post_content ) ) return;
	echo '<div class="misc-pub-section"><a class="button" href="' . esc_url( wrbc_qs_url( $post->ID ) ) . '">Find quotable stats</a></div>';
}, 11 );

/* ------------------------------------------------------------------ */
/* Screen                                                              */
/* ------------------------------------------------------------------ */
function wrbc_quotable_page() {
	$pid  = isset( $_GET['post'] ) ? absint( wp_unslash( $_GET['post'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only screen parameter, capability checked below.
	$post = get_post( $pid );
	if ( ! $post || 'post' !== $post->post_type || ! current_user_can( 'edit_post', $pid ) ) {
		echo '<div class="wrap wrbc wrbh">';
		wrbc_hub_header( 'Quotable Stats', 'Add real, sourced numbers AI search loves to quote', true );
		wrbc_hub_how(
			'Quotable Stats reads one of your posts, finds claims that are missing a number, and looks up a real, published statistic with its source for each &mdash; so AI answers and Google have something concrete to quote. It runs on one post at a time.',
			array(
				'Pick a post from the list below.',
				'Click <strong>Find quotable stats</strong> on that post&rsquo;s screen and let it scan for claims a number would strengthen.',
				'Check each source and insert the ones you want. Nothing changes until you insert a stat.',
			),
			'Works best on posts that make claims a real number would back up &mdash; and it never makes numbers up.'
		);
		wrbc_hub_pick_posts( array( 'url' => function ( $id ) { return wrbc_qs_url( $id ); }, 'button' => 'Find quotable stats', 'label' => 'Pick a post to scan' ) );
		echo '</div>';
		return;
	}
	wrbc_refresh_account();
	$s     = wrbc_opt();
	$acc   = $s['account'];
	$per   = (int) ( $acc['costs']['quotable_per_credit'] ?? 3 );
	$slots = (int) ( $acc['quotable_slots'] ?? 0 );
	$spots = wrbc_qs_find_spots( $post->post_content );

	wp_enqueue_style( 'wrbc-admin', WRBC_URL . 'assets/admin.css', array(), WRBC_VER );
	wp_enqueue_script( 'wrbc-quotable', WRBC_URL . 'assets/quotable.js', array(), WRBC_VER, true );
	wp_localize_script( 'wrbc-quotable', 'WRBCQ', array(
		'ajax'  => admin_url( 'admin-ajax.php' ),
		'nonce' => wp_create_nonce( 'wrbc_' . $pid ),
		'post'  => $pid,
		'per'   => $per,
		'slots' => $slots,
		'spots' => $spots,
		'edit'  => get_edit_post_link( $pid, 'raw' ),
	) );
	?>
	<div class="wrap wrbc wrbh wrbcq">
		<?php wrbc_hub_header( 'Quotable Stats', 'Post: ' . ( get_the_title( $post ) ?: '(no title)' ), true ); ?>
		<?php wrbc_hub_how(
			'Quotable Stats finds places in this post where you make a claim without a number, looks up a real, published statistic with its source for each, and lets you drop the ones you like in. AI answers and Google reward a concrete, sourced number they can quote.',
			array(
				'Click <strong>Find quotable stats</strong> below &mdash; we scan this post for claims a number would strengthen.',
				'Review each stat we bring back and open its source link to confirm it.',
				'Click <strong>Insert</strong> on the ones you want. Nothing changes on your post until you do.',
			),
			'A lookup that turns up no solid, sourced stat is free &mdash; we never make up numbers.'
		); ?>

		<div class="wrbc-card wrbcq-start" id="wrbcq-start">
			<h2>Give AI search a number to quote</h2>
			<p>AI answer engines love to quote a clear statistic with a source. We found <b><?php echo count( $spots ); ?></b> spot<?php echo 1 === count( $spots ) ? '' : 's'; ?> in this post that make a claim without a number. We&rsquo;ll look up a <b>real, published statistic with its source</b> for each one, and you choose which to add.</p>
			<ul class="wrbcq-spotlist">
				<?php foreach ( $spots as $sp ) : ?>
					<li>&ldquo;<?php echo esc_html( $sp['sentence'] ); ?>&rdquo;</li>
				<?php endforeach; ?>
			</ul>
			<p class="wrbc-total"><b>1 credit covers <?php echo (int) $per; ?> posts.</b> <span class="description"><?php echo $slots > 0 ? esc_html( $slots . ' lookup' . ( 1 === $slots ? '' : 's' ) . ' left on your current credit. ' ) : ''; ?>A lookup that finds no verifiable stat isn&rsquo;t counted.</span></p>
			<button type="button" class="button button-primary button-hero" id="wrbcq-go" <?php disabled( empty( $acc['email'] ) ); ?>>Find quotable stats</button>
			<p class="description">Nothing changes on your post until you click <strong>Insert</strong> on a stat you approve. Every number comes with its source link so you can check it first.</p>
		</div>

		<div class="wrbc-progress" id="wrbcq-progress" hidden>
			<div class="wrbc-spinner"></div>
			<p id="wrbc-msg">Searching the web for real, sourced statistics…</p>
			<p class="description">About a minute · <span id="wrbcq-elapsed">0:00</span></p>
		</div>

		<p class="notice notice-error inline" id="wrbc-error" hidden></p>
		<p class="notice notice-info inline" id="wrbcq-none" hidden>We couldn&rsquo;t find a real, sourced statistic for this post that we&rsquo;d stand behind, so nothing was added and your credit was refunded. That&rsquo;s by design: we never make up numbers.</p>

		<div id="wrbcq-out" hidden>
			<h2 class="wrbcq-outhead">Approve the stats you want to add</h2>
			<p class="description wrbcq-outsub">Each stat is inserted right after the sentence it belongs to. Check the source link before you publish.</p>
			<div class="wrbcq-grid" id="wrbcq-grid"></div>
		</div>
	</div>
	<?php
}

/* ------------------------------------------------------------------ */
/* AJAX: find stats                                                    */
/* ------------------------------------------------------------------ */
add_action( 'wp_ajax_wrbc_quotable', function () {
	$pid   = wrbc_ajax_guard();
	$post  = get_post( $pid );
	$spots = wrbc_qs_find_spots( $post->post_content );
	if ( empty( $spots ) ) wp_send_json_error( array( 'message' => 'No spots in this post need a number.' ) );

	$res = wrbc_api( 'POST', 'quotable', array(
		'post'  => array( 'title' => get_the_title( $post ), 'url' => get_permalink( $post ), 'content' => wp_strip_all_tags( strip_shortcodes( $post->post_content ) ) ),
		'site'  => array( 'name' => get_bloginfo( 'name' ), 'url' => home_url( '/' ), 'description' => get_bloginfo( 'description' ) ),
		'spots' => array_map( function ( $sp ) { return array( 'id' => $sp['id'], 'sentence' => $sp['sentence'] ); }, $spots ),
	), 210 );
	if ( is_wp_error( $res ) ) wp_send_json_error( array( 'message' => $res->get_error_message() ) );

	// Attach the spot sentence to each stat so the screen can show context.
	$by_id = array();
	foreach ( $spots as $sp ) $by_id[ (int) $sp['id'] ] = $sp['sentence'];
	$stats = array();
	foreach ( (array) ( $res['result']['stats'] ?? array() ) as $st ) {
		$st['sentence'] = $by_id[ (int) ( $st['spot_id'] ?? -1 ) ] ?? '';
		$stats[] = $st;
	}
	if ( isset( $res['credits'] ) || isset( $res['quotable_slots'] ) ) {
		wrbc_save( array( 'account' => array_merge( (array) wrbc_opt( 'account' ), array_filter( array(
			'credits'        => isset( $res['credits'] ) ? (int) $res['credits'] : null,
			'quotable_slots' => isset( $res['quotable_slots'] ) ? (int) $res['quotable_slots'] : null,
		), function ( $v ) { return null !== $v; } ) ) ) );
	}
	wp_send_json_success( array( 'stats' => $stats, 'credits' => $res['credits'] ?? null, 'slots' => $res['quotable_slots'] ?? null, 'none' => ! empty( $res['none'] ) ) );
} );

/* ------------------------------------------------------------------ */
/* AJAX: insert one approved stat after its sentence                   */
/* ------------------------------------------------------------------ */
add_action( 'wp_ajax_wrbc_quotable_insert', function () {
	$pid  = wrbc_ajax_guard();
	$post = get_post( $pid );

	$value    = isset( $_POST['value'] ) ? sanitize_text_field( wp_unslash( $_POST['value'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- wrbc_ajax_guard verified the nonce.
	$text     = isset( $_POST['text'] ) ? sanitize_text_field( wp_unslash( $_POST['text'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$source   = isset( $_POST['source'] ) ? sanitize_text_field( wp_unslash( $_POST['source'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$url      = isset( $_POST['url'] ) ? esc_url_raw( wp_unslash( $_POST['url'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$sentence = isset( $_POST['sentence'] ) ? sanitize_text_field( wp_unslash( $_POST['sentence'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing

	if ( '' === $value || '' === $text ) wp_send_json_error( array( 'message' => 'That stat is missing its number or claim.' ) );
	if ( '' !== $url && ! preg_match( '#^https?://#i', $url ) ) $url = '';

	$block = wrbc_qs_stat_block( $value, $text, $source, $url );
	$new   = wrbc_qs_insert_after_sentence( $post->post_content, $sentence, $block );

	$ok = wp_update_post( array( 'ID' => $pid, 'post_content' => $new ), true );
	if ( is_wp_error( $ok ) ) wp_send_json_error( array( 'message' => 'Could not update the post: ' . $ok->get_error_message() ) );

	$done = (array) get_post_meta( $pid, '_wrb_qs_inserted', true );
	$done[] = $value . ' | ' . $source;
	update_post_meta( $pid, '_wrb_qs_inserted', $done );

	wp_send_json_success( array( 'edit' => get_edit_post_link( $pid, 'raw' ) ) );
} );

/** The block markup for one inserted stat. */
function wrbc_qs_stat_block( $value, $text, $source, $url ) {
	$sc  = '[wrb_stat value="' . esc_attr( $value ) . '" text="' . esc_attr( $text ) . '"';
	if ( '' !== $source ) $sc .= ' source="' . esc_attr( $source ) . '"';
	if ( '' !== $url ) $sc .= ' url="' . esc_url( $url ) . '"';
	$sc .= ']';
	return "\n\n<!-- wp:shortcode -->\n" . $sc . "\n<!-- /wp:shortcode -->\n";
}

/**
 * Insert $block right after the paragraph that contains $sentence. Works on
 * block markup (inserts after the matching wp:paragraph) and on classic
 * content (after the matching <p> or the sentence's paragraph break). Falls
 * back to right after the first paragraph, then to the end.
 */
function wrbc_qs_insert_after_sentence( $content, $sentence, $block ) {
	$needle = wrbc_qs_norm( $sentence );
	$head   = trim( mb_substr( $needle, 0, 48 ) );
	if ( '' === $head ) return rtrim( $content ) . $block;

	// Block content: insert after the matching TOP-LEVEL body paragraph/list only.
	// Never inside the Quick Answer, Key Takeaways, FAQ or any other callout box.
	if ( function_exists( 'parse_blocks' ) && false !== strpos( (string) $content, '<!-- wp:' ) ) {
		$blocks    = parse_blocks( $content );
		$skip      = wrbc_qs_special_classes();
		$out       = '';
		$first_end = -1;
		$done      = false;
		foreach ( $blocks as $b ) {
			$out .= function_exists( 'serialize_block' ) ? serialize_block( $b ) : (string) ( $b['innerHTML'] ?? '' );
			if ( $done ) continue;
			$name = $b['blockName'] ?? '';
			if ( 'core/paragraph' !== $name && 'core/list' !== $name ) continue; // only plain body text
			$cls = isset( $b['attrs']['className'] ) ? (string) $b['attrs']['className'] : '';
			if ( '' !== $cls ) { foreach ( $skip as $s ) { if ( false !== strpos( $cls, $s ) ) { continue 2; } } }
			if ( $first_end < 0 ) $first_end = strlen( $out ); // remember spot after the first body paragraph
			if ( false !== strpos( wrbc_qs_norm( (string) ( $b['innerHTML'] ?? '' ) ), $head ) ) {
				$out .= $block;
				$done = true;
			}
		}
		if ( $done ) return $out;
		if ( $first_end >= 0 ) return substr( $out, 0, $first_end ) . $block . substr( $out, $first_end );
		return rtrim( $content ) . $block;
	}

	// Classic (non-block) content: after the matching <p>, else after the first <p>, else append.
	if ( preg_match_all( '#<p\b.*?</p>#is', $content, $m2, PREG_OFFSET_CAPTURE ) ) {
		foreach ( $m2[0] as $hit ) {
			if ( false !== strpos( wrbc_qs_norm( $hit[0] ), $head ) ) {
				$end = $hit[1] + strlen( $hit[0] );
				return substr( $content, 0, $end ) . $block . substr( $content, $end );
			}
		}
		$first = $m2[0][0];
		$end   = $first[1] + strlen( $first[0] );
		return substr( $content, 0, $end ) . $block . substr( $content, $end );
	}
	return rtrim( $content ) . $block;
}

/** Lowercased, tag-stripped, whitespace-collapsed text for matching. */
function wrbc_qs_norm( $s ) {
	return trim( preg_replace( '/\s+/', ' ', strtolower( wp_strip_all_tags( html_entity_decode( (string) $s, ENT_QUOTES | ENT_HTML5 ) ) ) ) );
}

/* ------------------------------------------------------------------ */
/* [wrb_stat] shortcode renderer (front end)                           */
/* ------------------------------------------------------------------ */
add_shortcode( 'wrb_stat', 'wrbc_qs_shortcode' );
function wrbc_qs_shortcode( $atts ) {
	$atts = shortcode_atts( array( 'value' => '', 'text' => '', 'source' => '', 'url' => '' ), $atts, 'wrb_stat' );
	$value = trim( (string) $atts['value'] );
	$text  = trim( (string) $atts['text'] );
	if ( '' === $value && '' === $text ) return '';

	$src_html = '';
	$source   = trim( (string) $atts['source'] );
	$url      = trim( (string) $atts['url'] );
	if ( '' !== $source ) {
		$src_html = ( '' !== $url && filter_var( $url, FILTER_VALIDATE_URL ) )
			? 'Source: <a href="' . esc_url( $url ) . '" rel="nofollow noopener" target="_blank">' . esc_html( $source ) . '</a>'
			: 'Source: ' . esc_html( $source );
	}

	wrbc_qs_css_once();
	$out = '<figure class="wrb-stat">';
	if ( '' !== $value ) $out .= '<div class="wrb-stat-value">' . esc_html( $value ) . '</div>';
	if ( '' !== $text )  $out .= '<blockquote class="wrb-stat-claim">' . esc_html( $text ) . '</blockquote>';
	if ( '' !== $src_html ) $out .= '<figcaption class="wrb-stat-src">' . $src_html . '</figcaption>';
	$out .= '</figure>';
	return $out;
}

function wrbc_qs_css_once() {
	static $done = false;
	if ( $done ) return;
	$done = true;
	$a = function_exists( 'wrbc_opt' ) ? ( wrbc_opt( 'accent' ) ?: '#e6197f' ) : '#e6197f';
	echo '<style id="wrb-qs-css">'
		. '.wrb-stat{margin:1.6em 0;padding:18px 22px;border-left:4px solid ' . esc_attr( $a ) . ';border-radius:10px;background:color-mix(in srgb,' . esc_attr( $a ) . ' 6%,transparent)}'
		. '.wrb-stat-value{font-size:clamp(2rem,5vw,2.8rem);font-weight:800;line-height:1.05;color:' . esc_attr( $a ) . '}'
		. '.wrb-stat-claim{margin:.3em 0 0;padding:0;border:0;font-size:1.1rem;font-weight:600;font-style:normal;color:inherit}'
		. '.wrb-stat-src{margin-top:.5em;font-size:.85rem;opacity:.75}'
		. '.wrb-stat-src a{color:inherit;text-decoration:underline}'
		. '</style>';
}
