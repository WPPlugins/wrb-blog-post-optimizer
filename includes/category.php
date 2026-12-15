<?php
/**
 * Category Optimizer for WooCommerce product categories.
 * Adds an answer-first intro above the product grid, a buying guide, top picks and FAQs below it,
 * SEO title and description, FAQ and ItemList structured data. Nothing changes until the user approves.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function wrbc_category_url( $ids ) { return admin_url( 'admin.php?page=wrb-category&ids=' . implode( ',', array_map( 'intval', (array) $ids ) ) ); }

/* Menu registered by includes/hub.php */
add_filter( 'product_cat_row_actions', function ( $a, $term ) {
	if ( current_user_can( 'manage_product_terms' ) ) $a['wrb_optimize'] = '<a href="' . esc_url( wrbc_category_url( $term->term_id ) ) . '">' . ( get_term_meta( $term->term_id, '_wrb_cat_pending', true ) ? 'Review optimized category' : 'Optimize category' ) . '</a>';
	return $a;
}, 10, 2 );
add_filter( 'bulk_actions-edit-product_cat', function ( $b ) { $b['wrb_optimize'] = 'Optimize with WRB'; return $b; } );
add_filter( 'handle_bulk_actions-edit-product_cat', function ( $url, $action, $ids ) {
	return 'wrb_optimize' === $action && $ids && current_user_can( 'manage_product_terms' ) ? wrbc_category_url( $ids ) : $url;
}, 10, 3 );

/** Published products only. Developers can include private (demo) products with the wrbc_category_include_private filter. */
function wrbc_category_statuses() { return apply_filters( 'wrbc_category_include_private', false ) ? array( 'publish', 'private' ) : 'publish'; }

/* ---------- Facts sent to the service (only what the store already has) ---------- */
function wrbc_category_products( $tid, $limit = 24 ) {
	$ids = get_posts( array(
		'post_type' => 'product', 'post_status' => wrbc_category_statuses(), 'numberposts' => $limit, 'fields' => 'ids',
		'meta_key' => 'total_sales', 'orderby' => 'meta_value_num', 'order' => 'DESC', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- small admin-only query.
		'tax_query' => array( array( 'taxonomy' => 'product_cat', 'field' => 'term_id', 'terms' => $tid ) ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- small admin-only query.
	) );
	$out = array();
	foreach ( $ids as $id ) {
		$p = wc_get_product( $id );
		if ( ! $p || ( ! $p->is_visible() && 'private' !== $p->get_status() ) ) continue;
		$attrs = array();
		foreach ( $p->get_attributes() as $a ) {
			$vals = $a->is_taxonomy() ? wc_get_product_terms( $id, $a->get_name(), array( 'fields' => 'names' ) ) : $a->get_options();
			if ( $vals ) $attrs[] = wc_attribute_label( $a->get_name() ) . ': ' . implode( ', ', array_slice( (array) $vals, 0, 6 ) );
		}
		$out[] = array(
			'name' => $p->get_name(), 'url' => get_permalink( $id ), 'price' => wp_strip_all_tags( html_entity_decode( wc_price( $p->get_price() ) ) ),
			'rating' => $p->get_average_rating() ? (string) $p->get_average_rating() : '', 'reviews' => (int) $p->get_review_count(),
			'summary' => wp_html_excerpt( wp_strip_all_tags( $p->get_short_description() ?: $p->get_description() ), 380, '…' ), 'attributes' => implode( '; ', $attrs ),
		);
	}
	return $out;
}
function wrbc_category_facts( $tid ) {
	$t = get_term( $tid, 'product_cat' );
	$products = wrbc_category_products( $tid );
	$prices = array_filter( array_map( function ( $id ) { $p = wc_get_product( $id ); return $p ? (float) $p->get_price() : 0; }, get_posts( array( 'post_type' => 'product', 'post_status' => wrbc_category_statuses(), 'numberposts' => 200, 'fields' => 'ids', 'tax_query' => array( array( 'taxonomy' => 'product_cat', 'field' => 'term_id', 'terms' => $tid ) ) ) ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- admin-only.
	$range = $prices ? wp_strip_all_tags( html_entity_decode( wc_price( min( $prices ) ) . ' to ' . wc_price( max( $prices ) ) ) ) : '';
	$term_list = function ( $args ) {
		$o = array();
		foreach ( get_terms( array_merge( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'number' => 20 ), $args ) ) as $s ) if ( ! is_wp_error( $s ) ) $o[] = array( 'name' => $s->name, 'url' => get_term_link( $s ), 'count' => (int) $s->count );
		return $o;
	};
	$parent = $t->parent ? get_term( $t->parent, 'product_cat' ) : null;
	return array(
		'category' => array( 'name' => $t->name, 'url' => get_term_link( $t ), 'description' => $t->description, 'parent' => $parent && ! is_wp_error( $parent ) ? $parent->name : '', 'count' => (int) $t->count, 'price_range' => $range ),
		'subcategories' => $term_list( array( 'parent' => $tid ) ),
		'related' => array_values( array_filter( $term_list( array( 'parent' => $t->parent, 'number' => 11 ) ), function ( $s ) use ( $t ) { return $s['name'] !== $t->name; } ) ),
		'products' => $products,
	);
}

/* ---------- Review screen ---------- */
function wrbc_category_page() {
	if ( ! current_user_can( 'manage_product_terms' ) ) wp_die( esc_html__( 'You do not have permission to access this page.', 'wrb-blog-post-optimizer' ) );
	if ( ! wrbc_has_woo() ) { echo '<div class="wrap"><h1>Optimize categories</h1><p>WooCommerce is not active.</p></div>'; return; }
	$ids = isset( $_GET['ids'] ) ? array_filter( array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_GET['ids'] ) ) ) ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only screen parameter, capability checked.
	$ids = array_values( array_filter( $ids, function ( $id ) { $t = get_term( $id, 'product_cat' ); return $t && ! is_wp_error( $t ); } ) );
	wrbc_refresh_account();
	$acc = wrbc_opt( 'account' );
	$per = (int) ( $acc['costs']['categories_per_credit'] ?? 3 );
	wp_enqueue_style( 'wrbc-admin', WRBC_URL . 'assets/admin.css', array(), WRBC_VER );
	wp_enqueue_script( 'wrbc-category', WRBC_URL . 'assets/category.js', array(), WRBC_VER, true );
	$items = array();
	foreach ( $ids as $id ) {
		$t = get_term( $id, 'product_cat' );
		$items[] = array(
			'id' => $id, 'title' => $t->name, 'count' => (int) $t->count, 'view' => get_term_link( $t ), 'edit' => get_edit_term_link( $id, 'product_cat', 'product' ),
			'pending' => get_term_meta( $id, '_wrb_cat_pending', true ) ?: null, 'optimized' => (int) get_term_meta( $id, '_wrb_cat_optimized', true ),
			'original' => array( 'description' => wpautop( $t->description ) ),
		);
	}
	wp_localize_script( 'wrbc-category', 'WRBCC', array( 'ajax' => admin_url( 'admin-ajax.php' ), 'nonce' => wp_create_nonce( 'wrbc_category' ), 'items' => $items, 'buy' => wrbc_buy_url( $acc ) ) );
	?>
	<div class="wrap wrbc wrbh wrbcp">
		<?php wrbc_hub_header( 'Category Optimizer', ( 1 === count( $ids ) ? 'Category: ' . get_term( $ids[0] )->name : ( $ids ? count( $ids ) . ' categories' : 'Give your WooCommerce category pages real content' ) ), true ); ?>
		<?php wrbc_hub_how(
			'Category Optimizer adds proper content to a WooCommerce category page &mdash; a short intro above the product grid, a buying guide linking your subcategories and products, top picks, FAQs with schema, and an SEO title and description. It uses only facts from your store, and you approve before anything is saved.',
			array(
				'Pick a category from the list below (or tick several in <a href="' . esc_url( admin_url( 'edit-tags.php?taxonomy=product_cat&post_type=product' ) ) . '">Products &rarr; Categories</a> and use the bulk action).',
				'Click to optimize and review what it produced.',
				'Approve to save it to the category page, or discard it. Nothing changes until you approve.',
			)
		); ?>
		<?php if ( ! $ids ) : ?>
			<?php wrbc_hub_pick_terms( array( 'taxonomy' => 'product_cat', 'url' => function ( $id ) { return wrbc_category_url( $id ); }, 'button' => 'Optimize', 'label' => 'Pick a category to optimize', 'empty' => 'No product categories yet.' ) ); ?>
		<?php else : ?>
			<div class="wrbc-card wrbcp-intro">
				<p><strong>1 credit optimizes <?php echo (int) $per; ?> categories.</strong> Each category gets a short intro above the product grid, a buying guide with links to your subcategories and products, top picks, FAQs with FAQ schema, product list structured data, and an SEO title and description. Only facts from your store are used.</p>
				<p class="description">You review every result side by side. Nothing changes until you approve it, and the original is saved so you can restore it.</p>
				<button type="button" class="button button-primary button-hero" id="wrbcp-go" <?php disabled( empty( $acc['email'] ) ); ?>><?php echo 1 === count( $ids ) ? 'Optimize this category' : 'Optimize ' . (int) count( $ids ) . ' categories'; ?></button>
				<span id="wrbcp-status" class="description"></span>
			</div>
			<div id="wrbcp-list"></div>
		<?php endif; ?>
	</div>
	<?php
}

/* ---------- AJAX ---------- */
function wrbc_category_guard() {
	$tid = isset( $_POST['term'] ) ? absint( wp_unslash( $_POST['term'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked on the next line.
	$t   = $tid ? get_term( $tid, 'product_cat' ) : null;
	$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, 'wrbc_category' ) ) wp_send_json_error( array( 'message' => 'Invalid or expired request. Reload the page and try again.' ), 403 );
	if ( ! $t || is_wp_error( $t ) || ! current_user_can( 'manage_product_terms' ) ) wp_send_json_error( array( 'message' => 'You do not have permission to edit this category.' ), 403 );
	return $tid;
}
add_action( 'wp_ajax_wrbc_category', function () {
	$tid = wrbc_category_guard();
	$s   = wrbc_opt();
	$res = wrbc_api( 'POST', 'category', array_merge( wrbc_category_facts( $tid ), array(
		'store' => array( 'name' => get_bloginfo( 'name' ), 'url' => home_url( '/' ), 'shipping' => $s['ship_text'] ?? '', 'returns' => $s['return_text'] ?? '' ),
	) ), 170 );
	if ( is_wp_error( $res ) ) wp_send_json_error( array( 'message' => $res->get_error_message() ) );
	update_term_meta( $tid, '_wrb_cat_pending', wp_slash( $res['result'] ) );
	wrbc_save( array( 'account' => array_merge( wrbc_opt( 'account' ), array( 'credits' => (int) $res['credits'], 'category_slots' => (int) $res['category_slots'] ) ) ) );
	wp_send_json_success( array( 'result' => $res['result'], 'credits' => (int) $res['credits'], 'slots' => (int) $res['category_slots'] ) );
} );
add_action( 'wp_ajax_wrbc_category_discard', function () {
	delete_term_meta( wrbc_category_guard(), '_wrb_cat_pending' );
	wp_send_json_success();
} );

function wrbc_category_seo_get( $tid ) {
	$o = array();
	if ( defined( 'RANK_MATH_VERSION' ) ) foreach ( array( 'rank_math_title', 'rank_math_description', 'rank_math_focus_keyword' ) as $k ) $o[ $k ] = get_term_meta( $tid, $k, true );
	if ( class_exists( 'WPSEO_Taxonomy_Meta' ) ) foreach ( array( 'wpseo_title', 'wpseo_desc', 'wpseo_focuskw' ) as $k ) $o[ $k ] = (string) WPSEO_Taxonomy_Meta::get_term_meta( $tid, 'product_cat', str_replace( 'wpseo_', '', $k ) );
	return $o;
}
function wrbc_category_seo_set( $tid, $vals ) {
	foreach ( $vals as $k => $v ) {
		if ( 0 === strpos( $k, 'rank_math_' ) ) { if ( '' === (string) $v ) delete_term_meta( $tid, $k ); else update_term_meta( $tid, $k, $v ); }
		elseif ( 0 === strpos( $k, 'wpseo_' ) && class_exists( 'WPSEO_Taxonomy_Meta' ) ) WPSEO_Taxonomy_Meta::set_value( $tid, 'product_cat', $k, (string) $v );
	}
}

add_action( 'wp_ajax_wrbc_category_apply', function () {
	$tid = wrbc_category_guard();
	$r   = get_term_meta( $tid, '_wrb_cat_pending', true );
	if ( empty( $r['guide_html'] ) && empty( $r['intro_html'] ) ) wp_send_json_error( array( 'message' => 'Nothing to apply.' ) );
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- nonce checked in wrbc_category_guard().
	$use = array( 'intro' => ! empty( $_POST['use_intro'] ), 'guide' => ! empty( $_POST['use_guide'] ), 'seo' => ! empty( $_POST['use_seo'] ) );
	// phpcs:enable
	$t = get_term( $tid, 'product_cat' );
	if ( ! get_term_meta( $tid, '_wrb_cat_original', true ) ) update_term_meta( $tid, '_wrb_cat_original', wp_slash( array( 'description' => $t->description, 'seo' => wrbc_category_seo_get( $tid ), 'time' => time() ) ) );
	if ( $use['intro'] && ! empty( $r['intro_html'] ) ) wp_update_term( $tid, 'product_cat', array( 'description' => wrbc_kses( $r['intro_html'] ) ) );
	if ( $use['guide'] ) update_term_meta( $tid, '_wrb_cat_content', wp_slash( array( 'guide_html' => wrbc_kses( $r['guide_html'] ?? '' ), 'top_picks' => $r['top_picks'] ?? array(), 'faqs' => $r['faqs'] ?? array() ) ) );
	if ( $use['seo'] ) {
		if ( defined( 'RANK_MATH_VERSION' ) ) wrbc_category_seo_set( $tid, array_filter( array( 'rank_math_title' => $r['meta_title'], 'rank_math_description' => $r['meta_description'], 'rank_math_focus_keyword' => get_term_meta( $tid, 'rank_math_focus_keyword', true ) ? '' : $r['focus_keyword'] ) ) );
		elseif ( class_exists( 'WPSEO_Taxonomy_Meta' ) ) wrbc_category_seo_set( $tid, array_filter( array( 'wpseo_title' => $r['meta_title'], 'wpseo_desc' => $r['meta_description'], 'wpseo_focuskw' => $r['focus_keyword'] ) ) );
	}
	update_term_meta( $tid, '_wrb_cat_optimized', time() );
	delete_term_meta( $tid, '_wrb_cat_pending' );
	update_option( 'wrbc_applied_count', (int) get_option( 'wrbc_applied_count', 0 ) + 1, false );
	wp_send_json_success( array( 'view' => get_term_link( $t ) ) );
} );
add_action( 'wp_ajax_wrbc_category_restore', function () {
	$tid  = wrbc_category_guard();
	$orig = get_term_meta( $tid, '_wrb_cat_original', true );
	if ( ! is_array( $orig ) ) wp_send_json_error( array( 'message' => 'The original version was not found.' ) );
	wp_update_term( $tid, 'product_cat', array( 'description' => $orig['description'] ) );
	wrbc_category_seo_set( $tid, (array) ( $orig['seo'] ?? array() ) );
	foreach ( array( '_wrb_cat_optimized', '_wrb_cat_content', '_wrb_cat_original' ) as $k ) delete_term_meta( $tid, $k );
	wp_send_json_success();
} );


/** Turn the buying guide into numbered section cards (each <h2> section becomes a card). */
function wrbc_category_guide_cards( $html ) {
	$html = trim( (string) $html );
	if ( '' === $html ) return '';
	$parts = preg_split( '/(?=<h2\b)/i', $html );
	$lead  = '';
	$cards = '';
	$n     = 0;
	foreach ( $parts as $part ) {
		if ( ! preg_match( '#^<h2[^>]*>(.*?)</h2>(.*)$#is', trim( $part ), $m ) ) { $lead .= $part; continue; }
		$n++;
		$cards .= '<div class="wrb-cat-sec"><div class="wrb-cat-sec-head"><span class="wrb-cat-num" aria-hidden="true">' . $n . '</span><h3>' . $m[1] . '</h3></div><div class="wrb-cat-sec-body">' . trim( $m[2] ) . '</div></div>';
	}
	if ( ! $n ) return '<div class="wrb-cat-lead">' . $html . '</div>';
	return '<h2>Buying guide</h2>' . ( trim( wp_strip_all_tags( $lead ) ) ? '<div class="wrb-cat-lead">' . $lead . '</div>' : '' ) . '<div class="wrb-cat-guide">' . $cards . '</div>';
}

/* ---------- Front end: guide, top picks and FAQs below the product grid ---------- */
function wrbc_category_current() {
	if ( ! function_exists( 'is_product_category' ) || ! is_product_category() || is_paged() ) return null;
	$c = get_term_meta( get_queried_object_id(), '_wrb_cat_content', true );
	return is_array( $c ) ? $c : null;
}
function wrbc_category_block_html() {
	static $done = false;
	$c = wrbc_category_current();
	if ( $done || ! $c ) return '';
	$done = true;
	$h = '<section class="wrb-cat">';
	if ( ! empty( $c['top_picks'] ) ) {
		$h .= '<h2>Top picks</h2><div class="wrb-cat-picks">';
		foreach ( $c['top_picks'] as $p ) {
			$prod  = function_exists( 'wc_get_product' ) ? wc_get_product( url_to_postid( $p['url'] ) ) : null;
			$img   = $prod ? $prod->get_image( 'woocommerce_thumbnail', array( 'class' => 'wrb-cat-img', 'loading' => 'lazy', 'alt' => $p['name'] ) ) : '';
			$price = $prod ? $prod->get_price_html() : '';
			$for   = trim( preg_replace( '/^best for\s*/i', '', (string) $p['best_for'] ) );
			$h .= '<a class="wrb-cat-pick" href="' . esc_url( $p['url'] ) . '">'
				. ( $img ? '<span class="wrb-cat-media">' . $img . '</span>' : '' )
				. '<span class="wrb-cat-body">'
				. ( $for ? '<span class="wrb-cat-for">Best for ' . esc_html( $for ) . '</span>' : '' )
				. '<span class="wrb-cat-name">' . esc_html( $p['name'] ) . '</span>'
				. ( $p['reason'] ? '<span class="wrb-cat-why">' . esc_html( $p['reason'] ) . '</span>' : '' )
				. '<span class="wrb-cat-meta">' . ( $price ? '<span class="wrb-cat-price">' . wp_kses_post( $price ) . '</span>' : '<span></span>' ) . '<span class="wrb-cat-cta">View product &rarr;</span></span>'
				. '</span></a>';
		}
		$h .= '</div>';
	}
	$h .= wrbc_category_guide_cards( wrbc_kses( $c['guide_html'] ?? '' ) );
	if ( ! empty( $c['faqs'] ) ) {
		$h .= '<h2>Frequently asked questions</h2><div class="wrb-faqs">';
		foreach ( $c['faqs'] as $f ) $h .= '<details><summary>' . esc_html( $f['q'] ) . '</summary><p>' . esc_html( $f['a'] ) . '</p></details>';
		$h .= '</div>';
	}
	return $h . '</section>';
}
add_action( 'woocommerce_after_shop_loop', function () { echo wrbc_category_block_html(); }, 40 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts and wrbc_kses().
add_action( 'woocommerce_no_products_found', function () { echo wrbc_category_block_html(); }, 40 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts and wrbc_kses().
/* Block themes using the Product Collection block. */
add_filter( 'render_block_woocommerce/product-collection', function ( $html ) { return $html . wrbc_category_block_html(); } );

add_action( 'wp_enqueue_scripts', function () {
	if ( ! wrbc_category_current() ) return;
	wp_register_style( 'wrbc-category', false, array(), WRBC_VER );
	wp_enqueue_style( 'wrbc-category' );
	wp_add_inline_style( 'wrbc-category', '.wrb-cat{clear:both;width:100%;max-width:none;box-sizing:border-box;margin:3em 0 2em;line-height:1.65}.wrb-cat h2{margin:1.8em 0 .7em;font-size:clamp(1.35em,2.4vw,1.75em);line-height:1.2}.wrb-cat-picks{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px 16px;margin:0 0 2.2em}.wrb-cat a.wrb-cat-pick{display:flex;gap:14px;align-items:center;padding:12px 14px;border:1px solid rgba(128,128,128,.3);border-radius:12px;text-decoration:none!important;color:inherit!important;box-sizing:border-box;transition:border-color .15s,transform .15s}.wrb-cat a.wrb-cat-pick:hover,.wrb-cat a.wrb-cat-pick:focus{border-color:currentColor;transform:translateY(-1px)}.wrb-cat-media{flex:0 0 76px}.wrb-cat-media img{display:block;width:76px!important;height:76px!important;object-fit:cover;border-radius:8px;margin:0!important}.wrb-cat-body{display:flex;flex-direction:column;gap:3px;min-width:0;flex:1}.wrb-cat-for{align-self:flex-start;font-size:.7em;font-weight:700;text-transform:uppercase;letter-spacing:.05em;line-height:1.3;padding:3px 9px;border-radius:999px;background:var(--wrb-cat-accent,rgba(128,128,128,.2));color:var(--wrb-cat-accent-text,inherit)}.wrb-cat-name{font-size:1.05em;font-weight:700;line-height:1.3;color:inherit}.wrb-cat-why{font-size:.9em;line-height:1.5;opacity:.82}.wrb-cat-meta{display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;font-size:.9em;font-weight:600;margin-top:2px}.wrb-cat-cta{white-space:nowrap;text-decoration:underline;text-underline-offset:3px}.wrb-cat ul{padding-left:1.25em}.wrb-cat ul li{margin:.3em 0;padding-left:.2em}.wrb-cat ul li::marker{color:var(--wrb-cat-accent,currentColor);font-size:1.2em}@media(max-width:700px){.wrb-cat-picks{grid-template-columns:1fr}}@media(max-width:480px){.wrb-cat-media{flex-basis:64px}.wrb-cat-media img{width:64px!important;height:64px!important}.wrb-cat a.wrb-cat-pick{padding:12px}}.wrb-cat-lead{max-width:820px;margin:0 0 1em;opacity:.9}.wrb-cat-guide{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,420px),1fr));gap:16px;margin:0 0 2.2em;align-items:stretch}.wrb-cat-sec{border:1px solid rgba(128,128,128,.3);border-radius:12px;padding:16px 18px;box-sizing:border-box;min-width:0}.wrb-cat-sec-head{display:flex;align-items:center;gap:10px;margin:0 0 10px}.wrb-cat-num{flex:0 0 28px;height:28px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.85em;line-height:1;background:var(--wrb-cat-accent,rgba(128,128,128,.25));color:var(--wrb-cat-accent-text,inherit)}.wrb-cat .wrb-cat-sec h3{margin:0;font-size:1.1em;line-height:1.3}.wrb-cat-sec-body{font-size:.95em;line-height:1.6}.wrb-cat-sec-body p{margin:0 0 .6em}.wrb-cat-sec-body>*:last-child{margin-bottom:0}.wrb-cat-sec-body ul{margin:.2em 0 .6em}.wrb-cat .wrb-faqs{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,420px),1fr));gap:10px 16px;align-items:start}.wrb-cat .wrb-faqs details{border:1px solid rgba(128,128,128,.3);border-radius:10px;margin:0;padding:0;box-sizing:border-box;min-width:0}.wrb-cat .wrb-faqs details[open]{border-color:var(--wrb-cat-accent,currentColor)}.wrb-cat .wrb-faqs summary{list-style:none;cursor:pointer;font-weight:600;line-height:1.4;padding:14px 48px 14px 16px;position:relative}.wrb-cat .wrb-faqs summary::-webkit-details-marker{display:none}.wrb-cat .wrb-faqs summary::after{content:"+";position:absolute;right:14px;top:50%;transform:translateY(-50%);width:24px;height:24px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:700;line-height:1;background:var(--wrb-cat-accent,rgba(128,128,128,.25));color:var(--wrb-cat-accent-text,inherit)}.wrb-cat .wrb-faqs details[open] summary::after{content:"\2013"}.wrb-cat .wrb-faqs p{margin:0;padding:0 16px 14px;font-size:.95em;line-height:1.6;opacity:.9}@media(max-width:480px){.wrb-cat-sec{padding:14px}.wrb-cat .wrb-faqs summary{padding:12px 44px 12px 14px}}' );
	$accent = sanitize_hex_color( (string) wrbc_opt( 'accent' ) );
	if ( $accent ) {
		$rgb  = array_map( 'hexdec', str_split( strlen( ltrim( $accent, '#' ) ) === 3 ? preg_replace( '/(.)/', '$1$1', ltrim( $accent, '#' ) ) : ltrim( $accent, '#' ), 2 ) );
		$lum  = ( 0.299 * $rgb[0] + 0.587 * $rgb[1] + 0.114 * $rgb[2] ) / 255;
		wp_add_inline_style( 'wrbc-category', '.wrb-cat{--wrb-cat-accent:' . $accent . ';--wrb-cat-accent-text:' . ( $lum > 0.62 ? '#111111' : '#ffffff' ) . '}' );
	}
} );
add_action( 'wp_head', function () {
	$c = wrbc_category_current();
	if ( ! $c ) return;
	$out = array();
	$faq = array();
	foreach ( (array) $c['faqs'] as $f ) if ( ! empty( $f['q'] ) && ! empty( $f['a'] ) ) $faq[] = array( '@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $f['a'] ) );
	if ( $faq ) $out[] = array( '@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $faq );
	global $wp_query;
	$list = array();
	foreach ( (array) $wp_query->posts as $i => $p ) if ( 'product' === get_post_type( $p ) ) $list[] = array( '@type' => 'ListItem', 'position' => $i + 1, 'url' => get_permalink( $p ), 'name' => get_the_title( $p ) );
	if ( $list ) $out[] = array( '@context' => 'https://schema.org', '@type' => 'ItemList', 'name' => single_term_title( '', false ), 'itemListElement' => $list );
	foreach ( $out as $o ) echo '<script type="application/ld+json">' . wp_json_encode( $o, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . "</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON-LD encoded with wp_json_encode().
} );
