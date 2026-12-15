<?php
/**
 * FAQ Builder — a separate feature of the WRB Blog Post Optimizer.
 *
 * Adds a Frequently Asked Questions section plus FAQPage schema to:
 *   - any Page or Post (inserted into the content as a [wrb_faq] block), and
 *   - any Category or Product category (stored on the term and rendered below
 *     the post grid / product grid on that archive).
 *
 * Answers are written ONLY from the item's own content. A question it can't
 * answer is left blank for you to fill — never guessed. You approve and edit
 * before anything goes live. Factual answers can carry a verified source.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function wrbc_faq_url( $post_id ) { return admin_url( 'admin.php?page=wrb-faqs&post=' . (int) $post_id ); }
function wrbc_faq_term_url( $term_id, $tax ) { return admin_url( 'admin.php?page=wrb-faqs&term=' . (int) $term_id . '&tax=' . rawurlencode( $tax ) ); }

/** Taxonomies the FAQ Builder can add FAQs to. */
function wrbc_faq_taxes() {
	$t = array( 'category' => 'Categories' );
	if ( taxonomy_exists( 'product_cat' ) ) $t['product_cat'] = 'Product categories';
	return $t;
}

/** Posts and pages are worth FAQs if they have a reasonable amount of their own text. */
function wrbc_faq_eligible( $post ) {
	if ( ! $post || ! in_array( $post->post_type, array( 'post', 'page' ), true ) ) return false;
	return strlen( wp_strip_all_tags( strip_shortcodes( (string) $post->post_content ) ) ) >= 200;
}

/** Source text for a term FAQ: its description plus recent posts/products in it. */
function wrbc_faq_term_source( $term ) {
	if ( ! $term instanceof WP_Term ) return '';
	$parts = array();
	$desc  = trim( wp_strip_all_tags( (string) $term->description ) );
	if ( '' !== $desc ) $parts[] = $desc;
	$pt = ( 'product_cat' === $term->taxonomy && post_type_exists( 'product' ) ) ? 'product' : 'post';
	$q  = new WP_Query( array(
		'post_type'           => $pt,
		'post_status'         => 'publish',
		'posts_per_page'      => 20,
		'orderby'             => 'date',
		'order'               => 'DESC',
		'no_found_rows'       => true,
		'ignore_sticky_posts' => true,
		'tax_query'           => array( array( 'taxonomy' => $term->taxonomy, 'field' => 'term_id', 'terms' => $term->term_id ) ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- admin-triggered, one term.
	) );
	foreach ( $q->posts as $p ) {
		$ex    = has_excerpt( $p ) ? get_the_excerpt( $p ) : wp_trim_words( wp_strip_all_tags( strip_shortcodes( (string) $p->post_content ) ), 40, '' );
		$parts[] = trim( get_the_title( $p ) . ( $ex ? ': ' . $ex : '' ) );
	}
	wp_reset_postdata();
	return trim( implode( "\n", array_filter( $parts ) ) );
}

/* The "Add FAQs" row link on Posts and Pages. */
function wrbc_faq_row_action( $a, $post ) {
	if ( current_user_can( 'edit_post', $post->ID ) && wrbc_faq_eligible( $post ) ) {
		$a['wrb_faqs'] = '<a href="' . esc_url( wrbc_faq_url( $post->ID ) ) . '">Add FAQs</a>';
	}
	return $a;
}
add_filter( 'page_row_actions', 'wrbc_faq_row_action', 11, 2 );
add_filter( 'post_row_actions', 'wrbc_faq_row_action', 11, 2 );

/* The "Add FAQs" row link on Categories and Product categories. */
add_filter( 'category_row_actions', function ( $a, $term ) {
	if ( current_user_can( 'manage_categories' ) ) $a['wrb_faqs'] = '<a href="' . esc_url( wrbc_faq_term_url( $term->term_id, 'category' ) ) . '">Add FAQs</a>';
	return $a;
}, 11, 2 );
add_action( 'admin_init', function () {
	if ( ! taxonomy_exists( 'product_cat' ) ) return;
	add_filter( 'product_cat_row_actions', function ( $a, $term ) {
		if ( current_user_can( 'manage_product_terms' ) ) $a['wrb_faqs'] = '<a href="' . esc_url( wrbc_faq_term_url( $term->term_id, 'product_cat' ) ) . '">Add FAQs</a>';
		return $a;
	}, 11, 2 );
} );

add_action( 'post_submitbox_misc_actions', function ( $post ) {
	if ( ! wrbc_faq_eligible( $post ) ) return;
	echo '<div class="misc-pub-section"><a class="button" href="' . esc_url( wrbc_faq_url( $post->ID ) ) . '">Add FAQs with WRB</a></div>';
}, 11 );

/* ------------------------------------------------------------------ */
/* Shared target resolver for the FAQ AJAX endpoints (post OR term).   */
/* ------------------------------------------------------------------ */
function wrbc_faq_target() {
	$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
	$term  = isset( $_POST['term'] ) ? absint( wp_unslash( $_POST['term'] ) ) : 0;
	$tax   = isset( $_POST['tax'] ) ? sanitize_key( wp_unslash( $_POST['tax'] ) ) : '';
	if ( $term && $tax ) {
		if ( ! wp_verify_nonce( $nonce, 'wrbc_term_' . $tax . '_' . $term ) ) wp_send_json_error( array( 'message' => 'Invalid or expired request. Reload the page and try again.' ), 403 );
		$taxo = get_taxonomy( $tax );
		if ( ! $taxo || ! current_user_can( $taxo->cap->manage_terms ) ) wp_send_json_error( array( 'message' => 'You do not have permission to edit this category.' ), 403 );
		$t = get_term( $term, $tax );
		if ( ! $t || is_wp_error( $t ) ) wp_send_json_error( array( 'message' => 'Category not found.' ), 404 );
		return array( 'kind' => 'term', 'id' => $term, 'tax' => $tax, 'term' => $t );
	}
	$pid = isset( $_POST['post'] ) ? absint( wp_unslash( $_POST['post'] ) ) : 0;
	if ( ! $pid || ! wp_verify_nonce( $nonce, 'wrbc_' . $pid ) ) wp_send_json_error( array( 'message' => 'Invalid or expired request. Reload the page and try again.' ), 403 );
	if ( ! current_user_can( 'edit_post', $pid ) ) wp_send_json_error( array( 'message' => 'You do not have permission to edit this.' ), 403 );
	return array( 'kind' => 'post', 'id' => $pid, 'post' => get_post( $pid ) );
}

/* ------------------------------------------------------------------ */
/* Screen                                                              */
/* ------------------------------------------------------------------ */
function wrbc_faqs_page() {
	$pid  = isset( $_GET['post'] ) ? absint( wp_unslash( $_GET['post'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only screen parameter, capability checked below.
	$tid  = isset( $_GET['term'] ) ? absint( wp_unslash( $_GET['term'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$tax  = isset( $_GET['tax'] ) ? sanitize_key( wp_unslash( $_GET['tax'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	$post = $pid ? get_post( $pid ) : null;
	$term = ( $tid && $tax && taxonomy_exists( $tax ) ) ? get_term( $tid, $tax ) : null;
	if ( $term && is_wp_error( $term ) ) $term = null;

	$valid_post = $post && in_array( $post->post_type, array( 'post', 'page' ), true ) && current_user_can( 'edit_post', $pid );
	$taxo       = $term ? get_taxonomy( $term->taxonomy ) : null;
	$valid_term = $term && $taxo && current_user_can( $taxo->cap->manage_terms ) && array_key_exists( $term->taxonomy, wrbc_faq_taxes() );

	/* ---- Picker (nothing chosen yet) ---- */
	if ( ! $valid_post && ! $valid_term ) {
		echo '<div class="wrap wrbc wrbh">';
		wrbc_hub_header( 'FAQ Builder', 'Add an FAQ section Google and AI can use', true );
		wrbc_hub_how(
			'FAQ Builder adds a Frequently Asked Questions section, with the hidden <strong>FAQ schema</strong> that makes you eligible for Google&rsquo;s FAQ boxes and easy for ChatGPT, Perplexity and Google AI to quote. It writes the answers <strong>only from what&rsquo;s already there</strong> &mdash; anything it can&rsquo;t answer is left blank for you to fill, never guessed. Works on posts, pages, categories and product categories. It runs on one item at a time.',
			array(
				'Pick a post, page or category below.',
				'Click <strong>Build FAQs</strong>, then review and edit the questions and answers.',
				'Click <strong>Insert FAQ section</strong>. On categories the FAQ shows below the grid; on posts and pages it is added to the content.',
			),
			'Optional (posts and pages): connect Google Search Console on that screen to start from the real questions the content already shows up for.'
		);
		wrbc_hub_pick_posts( array( 'post_type' => array( 'post', 'page' ), 'statuses' => array( 'publish', 'draft', 'private' ), 'url' => function ( $id ) { return wrbc_faq_url( $id ); }, 'button' => 'Add FAQs', 'label' => 'Pick a post or page', 'empty' => 'No posts or pages yet. Create one first, then come back.' ) );
		wrbc_faq_term_picker();
		echo '</div>';
		return;
	}

	wrbc_refresh_account();
	$s    = wrbc_opt();
	$acc  = $s['account'];
	$cost = (int) ( $acc['costs']['faqs'] ?? 1 );

	// Build a small descriptor for whichever target was chosen.
	if ( $valid_term ) {
		$kind       = 'term';
		$word       = ( 'product_cat' === $term->taxonomy ) ? 'product category' : 'category';
		$title_bits = ( 'product_cat' === $term->taxonomy ? 'Product category: ' : 'Category: ' ) . $term->name;
		$stored     = (array) get_term_meta( $term->term_id, '_wrb_faqs', true );
		$view       = get_term_link( $term ); if ( is_wp_error( $view ) ) $view = home_url( '/' );
		$edit       = get_edit_term_link( $term->term_id, $term->taxonomy );
		$nonce      = wp_create_nonce( 'wrbc_term_' . $term->taxonomy . '_' . $term->term_id );
		$has        = ! empty( array_filter( $stored, function ( $f ) { return ! empty( $f['q'] ) && ! empty( $f['a'] ); } ) );
	} else {
		$kind       = 'post';
		$word       = ( 'page' === $post->post_type ) ? 'page' : 'post';
		$title_bits = ( 'page' === $post->post_type ? 'Page: ' : 'Post: ' ) . ( get_the_title( $post ) ?: '(no title)' );
		$stored     = (array) get_post_meta( $pid, '_wrb_faqs', true );
		$view       = get_permalink( $pid );
		$edit       = get_edit_post_link( $pid, 'raw' );
		$nonce      = wp_create_nonce( 'wrbc_' . $pid );
		// "Already has a FAQ section" is judged by the actual content, not stale meta.
		$has        = ( false !== strpos( (string) $post->post_content, '[wrb_faq' ) ) || ( false !== strpos( (string) $post->post_content, 'wrb-opt-faq' ) );
	}
	$existing = array_values( array_filter( $stored, function ( $f ) { return ! empty( $f['q'] ) && ! empty( $f['a'] ); } ) );

	// Search Console add-on (posts and pages only).
	$gsc_configured = false;
	$gsc_connected  = false;
	if ( 'post' === $kind ) {
		$gsc            = wrbc_api( 'POST', 'gsc/status', array() );
		$gsc_configured = ! is_wp_error( $gsc ) && ! empty( $gsc['configured'] );
		$gsc_connected  = ! is_wp_error( $gsc ) && ! empty( $gsc['connected'] );
	}
	$gsc_notice = isset( $_GET['wrb_gsc'] ) ? sanitize_key( wp_unslash( $_GET['wrb_gsc'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only flag from the OAuth return.

	wp_enqueue_style( 'wrbc-admin', WRBC_URL . 'assets/admin.css', array(), WRBC_VER );
	wp_enqueue_script( 'wrbc-faqs', WRBC_URL . 'assets/faqs.js', array(), WRBC_VER, true );
	wp_localize_script( 'wrbc-faqs', 'WRBCF', array(
		'ajax'     => admin_url( 'admin-ajax.php' ),
		'nonce'    => $nonce,
		'kind'     => $kind,
		'post'     => 'post' === $kind ? $pid : 0,
		'term'     => 'term' === $kind ? $term->term_id : 0,
		'tax'      => 'term' === $kind ? $term->taxonomy : '',
		'word'     => $word,
		'cost'     => $cost,
		'edit'     => $edit,
		'view'     => $view,
		'existing' => $has ? array_values( $existing ) : array(),
		'gscOn'    => (bool) $gsc_connected,
	) );
	?>
	<div class="wrap wrbc wrbh wrbcf">
		<?php wrbc_hub_header( 'FAQ Builder', $title_bits, true ); ?>
		<?php wrbc_hub_how(
			'This adds a Frequently Asked Questions section with the hidden FAQ schema that makes you eligible for Google&rsquo;s FAQ boxes and easy for AI answers to quote. Answers come only from what&rsquo;s already there &mdash; anything it can&rsquo;t answer is left blank for you to fill, never guessed.',
			'term' === $kind
				? array(
					'Click <strong>Build FAQs</strong>. We read this ' . esc_html( $word ) . '&rsquo;s description and the posts in it, then draft and answer questions.',
					'Review and edit the questions and answers &mdash; blank ones need your answer before they go live.',
					'Click <strong>Insert FAQ section</strong>. It appears <strong>below the ' . ( 'product category' === $word ? 'product grid' : 'post grid' ) . '</strong> on this ' . esc_html( $word ) . ' page.',
				)
				: array(
					'Optional: connect <strong>Google Search Console</strong> below to start from the real questions this ' . esc_html( $word ) . ' already shows up for.',
					'Click <strong>Build FAQs</strong>. Review and edit the questions and answers &mdash; blank ones need your answer before they go live.',
					'Click <strong>Insert FAQ section</strong>. Nothing changes on the ' . esc_html( $word ) . ' until you do.',
				)
		); ?>

		<?php if ( 'connected' === $gsc_notice ) : ?>
			<div class="notice notice-success inline"><p>Google Search Console is connected. Click <b>Find the questions people search</b> below to pull the real questions this page shows up for.</p></div>
		<?php elseif ( 'error' === $gsc_notice ) : ?>
			<div class="notice notice-error inline"><p>That Search Console connection didn&rsquo;t complete. You can try connecting again below.</p></div>
		<?php endif; ?>

		<?php if ( $has ) : ?>
			<div class="notice notice-info inline"><p>This <?php echo esc_html( $word ); ?> already has a WRB FAQ section<?php if ( $existing ) echo ' (' . count( $existing ) . ' question' . ( 1 === count( $existing ) ? '' : 's' ) . ')'; ?>. Building again replaces it.</p></div>
		<?php endif; ?>

		<?php if ( 'post' === $kind && $gsc_configured ) : ?>
		<div class="wrbc-card wrbcf-gsc" id="wrbcf-gsc">
			<h2>Start from the questions people actually search</h2>
			<p>Google Search Console knows the real questions this page already shows up for. The best FAQs to add are the questions you get lots of impressions for but few clicks &mdash; you&rsquo;re showing up, but not answering clearly enough yet. Connect once, and we&rsquo;ll pull them in and answer them from your page.</p>
			<?php if ( ! $gsc_connected ) : ?>
				<p><button type="button" class="button button-primary" id="wrbcf-gsc-connect">Connect Google Search Console</button>
				<span class="description">Read-only. We only look at this page&rsquo;s search questions; we never change anything in Search Console.</span></p>
			<?php else : ?>
				<p>
					<button type="button" class="button button-primary" id="wrbcf-gsc-find">Find the questions people search</button>
					<button type="button" class="button-link wrbcg-danger" id="wrbcf-gsc-disconnect" style="margin-left:10px">Disconnect</button>
				</p>
				<div id="wrbcf-gsc-status" class="description" hidden></div>
				<div id="wrbcf-gsc-list" hidden></div>
				<div id="wrbcf-gsc-bar" class="wrbcf-bar" hidden>
					<button type="button" class="button button-primary" id="wrbcf-gsc-build">Answer the selected questions from my page</button>
					<span class="description">Uses <b><?php echo (int) $cost; ?></b> credit<?php echo 1 === $cost ? '' : 's'; ?> &mdash; same as a normal build, refunded if your page can&rsquo;t answer any of them.</span>
				</div>
			<?php endif; ?>
		</div>
		<?php endif; ?>

		<div class="wrbc-card wrbcf-start" id="wrbcf-start">
			<h2>Give this <?php echo esc_html( $word ); ?> an FAQ section AI and Google can use</h2>
			<p>A short set of real questions and answers<?php echo 'term' === $kind ? ' below the ' . ( 'product category' === $word ? 'product grid' : 'post grid' ) : ' at the bottom of the ' . esc_html( $word ); ?>, with the hidden <b>FAQ schema</b> that makes you eligible for Google&rsquo;s FAQ boxes and easy for ChatGPT, Perplexity and Google AI to quote.</p>
			<p>We draft the questions a visitor would ask and answer them <b>only from <?php echo 'term' === $kind ? 'this ' . esc_html( $word ) . '&rsquo;s own description and posts' : 'what&rsquo;s on the ' . esc_html( $word ); ?></b>. Anything we can&rsquo;t answer, we leave blank for you to fill in — we never make up prices, hours, guarantees or policies.</p>
			<p class="wrbc-total">Uses <b><?php echo (int) $cost; ?></b> credit<?php echo 1 === $cost ? '' : 's'; ?> <span class="description">— refunded automatically if there isn&rsquo;t enough to answer anything on its own.</span></p>
			<p class="wrbc-opt-row"><label class="wrbc-opt"><input type="checkbox" id="wrbcf-sources" checked> Add verified sources where possible <span class="description">&mdash; finds real, published research to back up factual answers, and skips anything it can&rsquo;t verify. Adds about a minute.</span></label></p>
			<button type="button" class="button button-primary button-hero" id="wrbcf-go" <?php disabled( empty( $acc['email'] ) ); ?>><?php echo $has ? 'Build FAQs again' : 'Build FAQs'; ?></button>
			<p class="description">Nothing changes until you review, edit and click <strong>Insert FAQ section</strong>.</p>
		</div>

		<div class="wrbc-progress" id="wrbcf-progress" hidden>
			<div class="wrbc-spinner"></div>
			<p id="wrbc-msg">Reading your <?php echo esc_html( $word ); ?> and drafting FAQs…</p>
			<p class="description">About a minute · <span id="wrbcf-elapsed">0:00</span></p>
		</div>

		<p class="notice notice-error inline" id="wrbc-error" hidden></p>
		<p class="notice notice-info inline" id="wrbcf-none" hidden>There isn&rsquo;t enough content here to answer FAQs truthfully, so nothing was added and your credit was refunded. Add more detail, then try again.</p>

		<div id="wrbcf-out" hidden>
			<h2 class="wrbcf-outhead">Review and edit</h2>
			<p class="description wrbcf-outsub">Uncheck any you don&rsquo;t want. Blank answers won&rsquo;t be added until you fill them in. Edit anything freely.</p>
			<div id="wrbcf-list"></div>
			<div class="wrbcf-bar">
				<button type="button" class="button button-primary button-hero" id="wrbcf-insert">Insert FAQ section</button>
				<button type="button" class="button" id="wrbcf-findsrc">Find sources</button>
				<span class="wrbcf-savestatus description" id="wrbcf-savestatus"></span>
			</div>
			<p class="description wrbcf-srcstatus" id="wrbcf-srcstatus"></p>
		</div>
	</div>
	<?php
}

/** A simple picker card listing categories and product categories. */
function wrbc_faq_term_picker() {
	$taxes = wrbc_faq_taxes();
	foreach ( $taxes as $taxname => $label ) {
		$taxo = get_taxonomy( $taxname );
		if ( ! $taxo || ! current_user_can( $taxo->cap->manage_terms ) ) continue;
		$terms = get_terms( array( 'taxonomy' => $taxname, 'hide_empty' => false, 'number' => 200, 'orderby' => 'count', 'order' => 'DESC' ) );
		if ( is_wp_error( $terms ) || empty( $terms ) ) continue;
		?>
		<div class="wrbh-pick" style="margin-top:16px">
			<div class="wrbh-pick-head"><strong><?php echo esc_html( $label ); ?></strong>
				<input type="search" class="wrbh-pick-search" placeholder="Search…" data-wrbc-termsearch>
			</div>
			<div class="wrbh-pick-list">
				<?php foreach ( $terms as $t ) :
					$count = (int) $t->count; ?>
					<div class="wrbh-pick-row" data-title="<?php echo esc_attr( strtolower( $t->name ) ); ?>">
						<div class="wrbh-pick-t">
							<span class="wrbh-pick-ti"><?php echo esc_html( $t->name ); ?></span>
							<span class="wrbh-pick-m"><?php echo esc_html( $count . ' ' . ( 'product_cat' === $taxname ? ( 1 === $count ? 'product' : 'products' ) : ( 1 === $count ? 'post' : 'posts' ) ) ); ?><?php echo get_term_meta( $t->term_id, '_wrb_faqs', true ) ? ' · has FAQs' : ''; ?></span>
						</div>
						<a class="wrbh-pick-go" href="<?php echo esc_url( wrbc_faq_term_url( $t->term_id, $taxname ) ); ?>">Add FAQs</a>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}
	// Tiny inline filter for the term search boxes (no dependency on the posts picker script).
	?>
	<script>(function(){document.querySelectorAll('[data-wrbc-termsearch]').forEach(function(inp){inp.addEventListener('input',function(){var q=this.value.toLowerCase();this.closest('.wrbh-pick').querySelectorAll('.wrbh-pick-row').forEach(function(r){r.style.display=(!q||(r.getAttribute('data-title')||'').indexOf(q)>-1)?'':'none';});});});})();</script>
	<?php
}

/* ------------------------------------------------------------------ */
/* AJAX: build FAQs (post or term)                                     */
/* ------------------------------------------------------------------ */
add_action( 'wp_ajax_wrbc_faqs', function () {
	$t = wrbc_faq_target();

	// Optional seed questions picked from Search Console on the FAQ screen.
	$seed = array();
	$raw  = isset( $_POST['questions'] ) ? wp_unslash( $_POST['questions'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- wrbc_faq_target verified the nonce.
	if ( $raw ) {
		$d = json_decode( (string) $raw, true );
		if ( is_array( $d ) ) foreach ( $d as $q ) { $q = sanitize_text_field( (string) $q ); if ( '' !== $q ) $seed[] = $q; }
	}

	if ( 'term' === $t['kind'] ) {
		$term = $t['term'];
		$text = wrbc_faq_term_source( $term );
		if ( strlen( $text ) < 120 ) wp_send_json_error( array( 'message' => 'This category doesn&rsquo;t have enough to work from yet. Add a category description or publish a few posts in it, then try again.' ) );
		$url  = get_term_link( $term ); if ( is_wp_error( $url ) ) $url = home_url( '/' );
		$title = $term->name;
	} else {
		$post = $t['post'];
		$GLOBALS['post'] = $post; setup_postdata( $post ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- needed so the_content filters render this item; reset below.
		$html = apply_filters( 'the_content', $post->post_content ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core filter.
		wp_reset_postdata();
		$text = wp_strip_all_tags( $html );
		if ( strlen( $text ) < 50 ) $text = wp_strip_all_tags( strip_shortcodes( $post->post_content ) );
		$url   = get_permalink( $post );
		$title = get_the_title( $post );
	}

	$res = wrbc_api( 'POST', 'faqs', array(
		'page'      => array( 'title' => $title, 'url' => $url, 'content' => $text ),
		'site'      => array( 'name' => get_bloginfo( 'name' ), 'url' => home_url( '/' ), 'description' => get_bloginfo( 'description' ) ),
		'questions' => $seed,
	), 130 );
	if ( is_wp_error( $res ) ) wp_send_json_error( array( 'message' => $res->get_error_message() ) );

	wp_send_json_success( array(
		'faqs'    => (array) ( $res['result']['faqs'] ?? array() ),
		'credits' => $res['credits'] ?? null,
		'none'    => ! empty( $res['none'] ),
	) );
} );

/* ------------------------------------------------------------------ */
/* AJAX: find verified sources for the drafted answers                 */
/* ------------------------------------------------------------------ */
add_action( 'wp_ajax_wrbc_faqs_cite', function () {
	$t = wrbc_faq_target(); // auth (post or term)

	$raw  = isset( $_POST['faqs'] ) ? wp_unslash( $_POST['faqs'] ) : '[]'; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- wrbc_faq_target verified the nonce.
	$list = json_decode( (string) $raw, true );
	if ( ! is_array( $list ) ) wp_send_json_error( array( 'message' => 'Could not read the answers.' ) );

	$faqs = array();
	foreach ( $list as $f ) {
		$id = (int) ( $f['id'] ?? -1 );
		$q  = sanitize_text_field( (string) ( $f['q'] ?? '' ) );
		$a  = sanitize_text_field( (string) ( $f['a'] ?? '' ) );
		if ( $id < 0 || '' === $q || '' === $a ) continue;
		$faqs[] = array( 'id' => $id, 'q' => $q, 'a' => $a );
		if ( count( $faqs ) >= 10 ) break;
	}
	if ( empty( $faqs ) ) wp_send_json_success( array( 'cites' => array() ) );

	$res = wrbc_api( 'POST', 'faqs/cite', array(
		'faqs'  => $faqs,
		'posts' => wrbc_faq_internal_posts( $t ),
		'site'  => array( 'name' => get_bloginfo( 'name' ), 'description' => get_bloginfo( 'description' ) ),
	), 210 );
	if ( is_wp_error( $res ) ) wp_send_json_error( array( 'message' => $res->get_error_message() ) );

	wp_send_json_success( array( 'cites' => (array) ( $res['cites'] ?? array() ) ) );
} );

/**
 * The site's own published posts and pages, as candidates for internal
 * references (the FAQ can link to the site's own relevant articles). We send
 * title + url + a short excerpt so the server can match them to each answer's
 * topic. The current item is excluded so an FAQ never cites its own page.
 */
function wrbc_faq_internal_posts( $t ) {
	// Exclude the current item and the generic home / blog-index pages — those
	// make poor "further reading" links. We want real articles and guides.
	$exclude = array( (int) get_option( 'page_on_front' ), (int) get_option( 'page_for_posts' ) );
	if ( 'post' === ( $t['kind'] ?? '' ) ) $exclude[] = (int) $t['id'];
	$exclude = array_values( array_filter( array_unique( $exclude ) ) );

	// Articles (posts) are the best candidates; include pages too but after posts.
	$out = array();
	$seen = array();
	$collect = function ( $posts ) use ( &$out, &$seen ) {
		foreach ( $posts as $p ) {
			if ( isset( $seen[ $p->ID ] ) ) continue;
			$url = get_permalink( $p );
			if ( ! $url ) continue;
			$seen[ $p->ID ] = true;
			$ex = has_excerpt( $p ) ? get_the_excerpt( $p ) : wp_trim_words( wp_strip_all_tags( strip_shortcodes( (string) $p->post_content ) ), 30, '' );
			$out[] = array( 'title' => (string) get_the_title( $p ), 'url' => (string) $url, 'excerpt' => mb_substr( (string) $ex, 0, 240 ) );
		}
	};

	// For a category FAQ, this term's own posts are the most relevant — list them first.
	if ( 'term' === ( $t['kind'] ?? '' ) && ! empty( $t['term'] ) ) {
		$tq = new WP_Query( array(
			'post_type'           => ( 'product_cat' === $t['term']->taxonomy && post_type_exists( 'product' ) ) ? 'product' : 'post',
			'post_status'         => 'publish',
			'posts_per_page'      => 20,
			'no_found_rows'       => true,
			'ignore_sticky_posts' => true,
			'tax_query'           => array( array( 'taxonomy' => $t['term']->taxonomy, 'field' => 'term_id', 'terms' => $t['term']->term_id ) ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- admin-triggered, one term.
		) );
		$collect( $tq->posts );
	}

	foreach ( array( 'post', 'page' ) as $pt ) {
		$q = new WP_Query( array(
			'post_type'           => $pt,
			'post_status'         => 'publish',
			'posts_per_page'      => 'post' === $pt ? 50 : 30,
			'orderby'             => 'date',
			'order'               => 'DESC',
			'no_found_rows'       => true,
			'ignore_sticky_posts' => true,
			'post__not_in'        => $exclude,
		) );
		$collect( $q->posts );
	}
	wp_reset_postdata();
	return array_slice( $out, 0, 60 );
}

/* ------------------------------------------------------------------ */
/* AJAX: save approved FAQs                                            */
/* ------------------------------------------------------------------ */

/**
 * Remove any existing FAQ section so a rebuild replaces instead of duplicating:
 * the optimizer's inline FAQ group (.wrb-opt-faq), any previous [wrb_faq]
 * shortcode block, and a standalone "Frequently Asked Questions" heading.
 */
function wrbc_faq_strip_existing( $content ) {
	$content = (string) $content;
	if ( ! function_exists( 'parse_blocks' ) || false === strpos( $content, '<!-- wp:' ) ) {
		return trim( (string) preg_replace( '/\s*\[wrb_faq\b[^\]]*\]\s*/', '', $content ) ); // classic content
	}
	$keep = array();
	foreach ( parse_blocks( $content ) as $b ) {
		$name = $b['blockName'] ?? '';
		$html = (string) ( $b['innerHTML'] ?? '' );
		$cls  = isset( $b['attrs']['className'] ) ? (string) $b['attrs']['className'] : '';
		if ( 'core/group' === $name && false !== strpos( $cls, 'wrb-opt-faq' ) ) continue;      // optimizer's inline FAQ
		if ( 'core/shortcode' === $name && false !== strpos( $html, '[wrb_faq' ) ) continue;     // previous shortcode
		if ( 'core/heading' === $name && preg_match( '/frequently\s+asked\s+questions/i', wp_strip_all_tags( $html ) ) ) continue; // its heading
		$keep[] = $b;
	}
	$out = function_exists( 'serialize_blocks' ) ? serialize_blocks( $keep ) : implode( '', array_map( 'serialize_block', $keep ) );
	return rtrim( (string) $out );
}

/** Normalize the posted FAQ list into the stored shape (q, a, optional cite). */
function wrbc_faq_sanitize_list( $raw ) {
	$list = json_decode( (string) $raw, true );
	if ( ! is_array( $list ) ) return null;
	$faqs = array();
	foreach ( $list as $f ) {
		$q = sanitize_text_field( (string) ( $f['q'] ?? '' ) );
		$a = sanitize_textarea_field( (string) ( $f['a'] ?? '' ) );
		if ( '' === $q || '' === $a ) continue; // only questions with a real answer go live
		$item = array( 'q' => mb_substr( $q, 0, 200 ), 'a' => mb_substr( $a, 0, 800 ) );

		// References: new multi-source array (internal site links + external sources).
		$refs = array();
		$seen = array();
		foreach ( (array) ( $f['refs'] ?? array() ) as $c ) {
			if ( ! is_array( $c ) || empty( $c['url'] ) ) continue;
			$url = esc_url_raw( (string) $c['url'] );
			if ( ! preg_match( '#^https?://#i', $url ) || isset( $seen[ $url ] ) ) continue;
			$seen[ $url ] = true;
			$refs[] = array(
				'source'   => mb_substr( sanitize_text_field( (string) ( $c['source'] ?? '' ) ), 0, 160 ),
				'url'      => $url,
				'year'     => preg_replace( '/[^0-9]/', '', (string) ( $c['year'] ?? '' ) ),
				'internal' => ! empty( $c['internal'] ),
			);
			if ( count( $refs ) >= 6 ) break;
		}
		// Back-compat: a single legacy `cite` object still saves as one external ref.
		$c = $f['cite'] ?? null;
		if ( empty( $refs ) && is_array( $c ) && ! empty( $c['url'] ) ) {
			$url = esc_url_raw( (string) $c['url'] );
			if ( preg_match( '#^https?://#i', $url ) ) {
				$refs[] = array(
					'source'   => mb_substr( sanitize_text_field( (string) ( $c['source'] ?? '' ) ), 0, 160 ),
					'url'      => $url,
					'year'     => preg_replace( '/[^0-9]/', '', (string) ( $c['year'] ?? '' ) ),
					'internal' => false,
				);
			}
		}
		if ( $refs ) $item['refs'] = $refs;
		$faqs[] = $item;
		if ( count( $faqs ) >= 10 ) break;
	}
	return $faqs;
}

add_action( 'wp_ajax_wrbc_faqs_save', function () {
	$t    = wrbc_faq_target();
	$raw  = isset( $_POST['faqs'] ) ? wp_unslash( $_POST['faqs'] ) : '[]'; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- wrbc_faq_target verified the nonce.
	$faqs = wrbc_faq_sanitize_list( $raw );
	if ( null === $faqs ) wp_send_json_error( array( 'message' => 'Could not read the FAQs to save.' ) );
	if ( empty( $faqs ) ) wp_send_json_error( array( 'message' => 'Add an answer to at least one question first.' ) );

	if ( 'term' === $t['kind'] ) {
		update_term_meta( $t['id'], '_wrb_faqs', $faqs );
		$view = get_term_link( $t['term'] ); if ( is_wp_error( $view ) ) $view = home_url( '/' );
		wp_send_json_success( array( 'count' => count( $faqs ), 'view' => $view, 'edit' => get_edit_term_link( $t['id'], $t['tax'] ), 'term' => true ) );
	}

	$post = $t['post'];
	update_post_meta( $t['id'], '_wrb_faqs', $faqs );

	// Replace any existing FAQ section (optimizer inline or a prior block), then
	// insert exactly one fresh [wrb_faq] section. Guarantees no duplicates.
	$content = wrbc_faq_strip_existing( (string) $post->post_content );
	$block   = "\n\n<!-- wp:heading -->\n<h2>Frequently Asked Questions</h2>\n<!-- /wp:heading -->\n\n<!-- wp:shortcode -->\n[wrb_faq]\n<!-- /wp:shortcode -->\n";
	$content = rtrim( $content ) . $block;
	$ok = wp_update_post( array( 'ID' => $t['id'], 'post_content' => $content ), true );
	if ( is_wp_error( $ok ) ) wp_send_json_error( array( 'message' => 'Saved the FAQs but could not add the block: ' . $ok->get_error_message() ) );

	wp_send_json_success( array( 'count' => count( $faqs ), 'edit' => get_edit_post_link( $t['id'], 'raw' ), 'view' => get_permalink( $t['id'] ) ) );
} );

/* ------------------------------------------------------------------ */
/* AJAX: Search Console add-on (connect / fetch questions / disconnect) */
/* ------------------------------------------------------------------ */
add_action( 'wp_ajax_wrbc_gsc_connect', function () {
	$pid = wrbc_ajax_guard();
	$res = wrbc_api( 'POST', 'gsc/connect', array( 'return' => wrbc_faq_url( $pid ) ) );
	if ( is_wp_error( $res ) ) wp_send_json_error( array( 'message' => $res->get_error_message() ) );
	wp_send_json_success( array( 'url' => $res['url'] ?? '' ) );
} );

add_action( 'wp_ajax_wrbc_gsc_questions', function () {
	$pid = wrbc_ajax_guard();
	$res = wrbc_api( 'POST', 'gsc/questions', array( 'page_url' => get_permalink( $pid ), 'site_url' => home_url( '/' ) ), 60 );
	if ( is_wp_error( $res ) ) wp_send_json_error( array( 'message' => $res->get_error_message() ) );
	wp_send_json_success( array( 'questions' => $res['questions'] ?? array() ) );
} );

add_action( 'wp_ajax_wrbc_gsc_disconnect', function () {
	wrbc_ajax_guard();
	$res = wrbc_api( 'POST', 'gsc/disconnect', array() );
	if ( is_wp_error( $res ) ) wp_send_json_error( array( 'message' => $res->get_error_message() ) );
	wp_send_json_success( array( 'ok' => true ) );
} );

/* ------------------------------------------------------------------ */
/* Rendering: shared HTML + schema, used by the shortcode and archives  */
/* ------------------------------------------------------------------ */
/** Build the FAQ section HTML (accordion + references + FAQPage JSON-LD) from a stored list. */
/**
 * Normalize an FAQ's references into a clean list.
 * Accepts the new `refs` array (internal site links + external sources) and the
 * legacy single `cite` object, so FAQs saved before this feature still render.
 * Each returned ref: array( source, url, year, internal ).
 */
function wrbc_faq_refs( $f ) {
	$refs = array();
	$push = function ( $src, $url, $year, $internal ) use ( &$refs ) {
		$url = trim( (string) $url );
		if ( '' === $url || ! preg_match( '#^https?://#i', $url ) ) return;
		foreach ( $refs as $r ) if ( $r['url'] === $url ) return; // no duplicate links
		$refs[] = array(
			'source'   => trim( (string) $src ),
			'url'      => $url,
			'year'     => trim( (string) $year ),
			'internal' => (bool) $internal,
		);
	};
	if ( ! empty( $f['refs'] ) && is_array( $f['refs'] ) ) {
		foreach ( $f['refs'] as $r ) {
			if ( empty( $r['url'] ) ) continue;
			$push( $r['source'] ?? '', $r['url'], $r['year'] ?? '', ! empty( $r['internal'] ) );
		}
	}
	if ( ! empty( $f['cite']['url'] ) ) {
		$push( $f['cite']['source'] ?? '', $f['cite']['url'], $f['cite']['year'] ?? '', false );
	}
	return $refs;
}

function wrbc_faq_render_rows( $faqs ) {
	$rows = array();
	foreach ( (array) $faqs as $f ) {
		$q = trim( (string) ( $f['q'] ?? '' ) );
		$a = trim( (string) ( $f['a'] ?? '' ) );
		if ( '' === $q || '' === $a ) continue;
		$rows[] = array( 'q' => $q, 'a' => $a, 'refs' => wrbc_faq_refs( $f ) );
	}
	if ( empty( $rows ) ) return '';

	$out = wrbc_faq_css() . '<div class="wrb-faq">';
	foreach ( $rows as $r ) {
		$out .= '<details class="wrb-faq-item"><summary class="wrb-faq-q">' . esc_html( $r['q'] ) . '</summary>';
		$out .= '<div class="wrb-faq-a">' . wpautop( esc_html( $r['a'] ) ) . '</div>';
		// References box, inside this question, shown when it is expanded.
		if ( ! empty( $r['refs'] ) ) {
			$out .= '<div class="wrb-faq-refs"><div class="wrb-faq-refs-h">References :</div>';
			foreach ( $r['refs'] as $c ) {
				$label = $c['source'];
				if ( '' !== $c['year'] && false === strpos( $label, $c['year'] ) ) $label .= ', ' . $c['year'];
				if ( '' === $label ) $label = $c['internal'] ? 'On this site' : 'Source';
				$link = $c['internal'] ? 'Read more &raquo;' : 'View Research &raquo;';
				$rel  = $c['internal'] ? 'noopener' : 'nofollow noopener';
				$out .= '<div class="wrb-faq-ref">'
					. '<div class="wrb-faq-ref-s">' . esc_html( $label ) . '</div>'
					. '<a class="wrb-faq-ref-l" href="' . esc_url( $c['url'] ) . '" target="_blank" rel="' . esc_attr( $rel ) . '">' . $link . '</a>'
					. '</div>';
			}
			$out .= '</div>';
		}
		$out .= '</details>';
	}
	$out .= '</div>';

	// FAQPage schema. Answers are plain text; an answer with a verified supporting
	// source also carries a citation so engines can see it.
	$schema = array(
		'@context'   => 'https://schema.org',
		'@type'      => 'FAQPage',
		'mainEntity' => array_map( function ( $r ) {
			$ans   = array( '@type' => 'Answer', 'text' => $r['a'] );
			$cites = array();
			foreach ( $r['refs'] as $c ) {
				$cw = array( '@type' => 'CreativeWork', 'url' => $c['url'] );
				if ( '' !== $c['source'] ) $cw['name'] = $c['source'];
				$cites[] = $cw;
			}
			if ( $cites ) $ans['citation'] = 1 === count( $cites ) ? $cites[0] : $cites;
			return array( '@type' => 'Question', 'name' => $r['q'], 'acceptedAnswer' => $ans );
		}, $rows ),
	);
	$out .= '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>';
	return $out;
}

add_shortcode( 'wrb_faq', 'wrbc_faq_shortcode' );
function wrbc_faq_shortcode( $atts, $content = '', $tag = '' ) {
	$pid = get_the_ID();
	return $pid ? wrbc_faq_render_rows( (array) get_post_meta( $pid, '_wrb_faqs', true ) ) : '';
}

/* ------------------------------------------------------------------ */
/* Rendering on category / product-category archives (below the grid)  */
/* ------------------------------------------------------------------ */
/** The FAQ section for the current term archive — output at most once per request. */
function wrbc_faq_archive_once() {
	static $done = false;
	// Never while the <head> is being built (some SEO plugins render blocks there for schema).
	// Block themes render the body template before wp_head fires, so we do NOT require wp_head here.
	if ( $done || is_admin() || is_paged() || doing_action( 'wp_head' ) ) return '';
	$term = null;
	if ( is_category() ) $term = get_queried_object();
	elseif ( function_exists( 'is_product_category' ) && is_product_category() ) $term = get_queried_object();
	if ( ! $term instanceof WP_Term ) return '';
	$inner = wrbc_faq_render_rows( (array) get_term_meta( $term->term_id, '_wrb_faqs', true ) );
	if ( '' === $inner ) return '';
	$done = true;
	return '<section class="wrb-faq-archive"><h2 class="wrb-faq-archive-h">Frequently Asked Questions</h2>' . $inner . '</section>';
}

/* Post category archives — block themes (after the Query Loop) and classic themes (loop end). */
add_filter( 'render_block_core/query', function ( $html ) {
	if ( ! is_category() ) return $html; // the once guard in wrbc_faq_archive_once keeps this to the first in-body grid
	$extra = wrbc_faq_archive_once();
	return $extra ? $html . $extra : $html;
} );
add_action( 'loop_end', function ( $q ) {
	if ( wp_is_block_theme() || ! did_action( 'wp_head' ) ) return; // block themes use the render_block filter; classic themes only once the body has started
	if ( ! ( $q instanceof WP_Query ) || ! $q->is_main_query() || ! is_category() ) return;
	echo wrbc_faq_archive_once(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts in wrbc_faq_render_rows().
} );

/* Product category archives (WooCommerce) — classic templates and the product grid block. */
add_action( 'init', function () {
	if ( ! taxonomy_exists( 'product_cat' ) ) return;
	add_action( 'woocommerce_after_shop_loop', function () { echo wrbc_faq_archive_once(); }, 30 );   // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped within render.
	add_action( 'woocommerce_no_products_found', function () { echo wrbc_faq_archive_once(); }, 30 );  // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped within render.
	add_filter( 'render_block_woocommerce/product-collection', function ( $html ) {
		if ( ! ( function_exists( 'is_product_category' ) && is_product_category() ) ) return $html;
		$extra = wrbc_faq_archive_once();
		return $extra ? $html . $extra : $html;
	} );
} );

/* Remove a term's FAQs when the term is deleted. */
add_action( 'delete_term', function ( $term, $tt_id, $taxonomy ) {
	delete_term_meta( $term, '_wrb_faqs' );
}, 10, 3 );

function wrbc_faq_css() {
	$a = function_exists( 'wrbc_opt' ) ? ( wrbc_opt( 'accent' ) ?: '#e6197f' ) : '#e6197f';
	return '<style id="wrb-faq-css">'
		. '.wrb-faq{margin:1.6em 0;display:grid;gap:12px}'
		// Each question is a defined rectangular card.
		. '.wrb-faq-item{border:1px solid rgba(128,128,128,.3);border-radius:12px;overflow:hidden;background:rgba(128,128,128,.06)}'
		// The question row reads as a clickable bar, with a +/- on the right.
		. '.wrb-faq-q{cursor:pointer;font-weight:700;font-size:1.05em;line-height:1.4;padding:16px 52px 16px 20px;list-style:none;position:relative;display:block}'
		. '.wrb-faq-q::-webkit-details-marker{display:none}'
		. '.wrb-faq-q:hover{background:rgba(128,128,128,.08)}'
		. '.wrb-faq-q::after{content:"+";position:absolute;right:18px;top:50%;transform:translateY(-50%);font-size:1.5em;line-height:1;color:' . esc_attr( $a ) . ';font-weight:700}'
		. '.wrb-faq-item[open] .wrb-faq-q{border-bottom:1px solid rgba(128,128,128,.25)}'
		. '.wrb-faq-item[open] .wrb-faq-q::after{content:"\2212"}'
		. '.wrb-faq-a{padding:16px 20px 2px;opacity:.95;line-height:1.6}'
		. '.wrb-faq-a p{margin:0 0 .7em}'
		// Citation panel, sitting inside the card under the answer.
		. '.wrb-faq-refs{margin:8px 20px 20px;padding:14px 16px;border:1px solid rgba(128,128,128,.25);border-radius:10px;background:rgba(128,128,128,.12)}'
		. '.wrb-faq-refs-h{font-weight:700;margin:0 0 8px;font-size:1em}'
		. '.wrb-faq-ref{padding:6px 0}'
		. '.wrb-faq-ref-s{opacity:.9;line-height:1.5}'
		. '.wrb-faq-ref-l{display:inline-block;margin-top:3px;color:' . esc_attr( $a ) . ';font-weight:600;text-decoration:underline}'
		. '.wrb-faq-ref-l:hover{opacity:.85}'
		. '.wrb-faq-archive{margin:2em 0 0;clear:both}'
		. '.wrb-faq-archive-h{margin:0 0 .6em}'
		. '</style>';
}
