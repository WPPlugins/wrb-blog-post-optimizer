<?php
/**
 * Product Optimizer for WooCommerce: rebuilds a product page with what Google and AI shopping assistants
 * ask for (answer-first summary, benefit bullets, use cases, spec table, FAQs with schema, comparison,
 * SEO fields, image alt text, richer product structured data). Preview first; nothing changes until approved.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function wrbc_has_woo() { return class_exists( 'WooCommerce' ) && function_exists( 'wc_get_product' ); }
function wrbc_product_url( $ids ) { return admin_url( 'admin.php?page=wrb-product&' . ( is_array( $ids ) ? 'ids=' . implode( ',', array_map( 'intval', $ids ) ) : 'product=' . (int) $ids ) ); }

/* Menu registered by includes/hub.php */

/* Entry points: row action, bulk action, product edit screen. */
add_filter( 'post_row_actions', function ( $a, $post ) {
	if ( 'product' === $post->post_type && wrbc_has_woo() && current_user_can( 'edit_post', $post->ID ) ) {
		$a['wrb_product'] = '<a href="' . esc_url( wrbc_product_url( $post->ID ) ) . '"><strong>Optimize product</strong></a>';
	}
	return $a;
}, 10, 2 );
add_filter( 'bulk_actions-edit-product', function ( $b ) { $b['wrb_optimize'] = 'Optimize with WRB'; return $b; } );
add_filter( 'handle_bulk_actions-edit-product', function ( $url, $action, $ids ) {
	if ( 'wrb_optimize' !== $action || ! current_user_can( 'edit_products' ) ) return $url;
	return wrbc_product_url( array_slice( array_map( 'intval', $ids ), 0, 100 ) );
}, 10, 3 );
add_action( 'post_submitbox_misc_actions', function ( $post ) {
	if ( 'product' !== $post->post_type || ! wrbc_has_woo() ) return;
	echo '<div class="misc-pub-section"><a class="button" href="' . esc_url( wrbc_product_url( $post->ID ) ) . '">Optimize with WRB</a></div>';
} );

/* ---------- Gather the product's real facts ---------- */
function wrbc_product_facts( $pid ) {
	$p = wc_get_product( $pid );
	if ( ! $p ) return null;
	$attrs = array();
	$brand = '';
	foreach ( $p->get_attributes() as $att ) {
		$name = wc_attribute_label( $att->get_name() );
		$val  = $att->is_taxonomy() ? implode( ', ', wc_get_product_terms( $pid, $att->get_name(), array( 'fields' => 'names' ) ) ) : implode( ', ', $att->get_options() );
		if ( '' === $val ) continue;
		$attrs[] = array( 'name' => $name, 'value' => $val );
		if ( ! $brand && preg_match( '/brand|manufacturer|maker/i', $name ) ) $brand = $val;
	}
	foreach ( array( 'product_brand', 'pwb-brand', 'yith_product_brand', 'brand' ) as $tax ) {
		if ( ! $brand && taxonomy_exists( $tax ) ) { $t = wp_get_post_terms( $pid, $tax, array( 'fields' => 'names' ) ); if ( ! is_wp_error( $t ) && $t ) $brand = $t[0]; }
	}
	$vars = array();
	if ( $p->is_type( 'variable' ) ) {
		foreach ( array_slice( $p->get_children(), 0, 30 ) as $vid ) { $v = wc_get_product( $vid ); if ( $v ) $vars[] = wc_get_formatted_variation( $v, true, false, false ) . ( $v->get_price() ? ' - ' . $v->get_price() : '' ); }
	}
	$imgs = array();
	foreach ( array_slice( array_filter( array_merge( array( $p->get_image_id() ), $p->get_gallery_image_ids() ) ), 0, 12 ) as $iid ) {
		$imgs[] = array( 'id' => (int) $iid, 'alt' => (string) get_post_meta( $iid, '_wp_attachment_image_alt', true ), 'file' => basename( (string) get_attached_file( $iid ) ) );
	}
	$reviews = array();
	foreach ( get_comments( array( 'post_id' => $pid, 'status' => 'approve', 'type' => 'review', 'number' => 8 ) ) as $c ) $reviews[] = wp_strip_all_tags( $c->comment_content );
	$dims = function_exists( 'wc_format_dimensions' ) ? wc_format_dimensions( $p->get_dimensions( false ) ) : '';
	return array(
		'title'        => $p->get_name(),
		'url'          => get_permalink( $pid ),
		'short'        => $p->get_short_description(),
		'description'  => $p->get_description(),
		'price'        => $p->get_price(),
		'currency'     => get_woocommerce_currency(),
		'sku'          => $p->get_sku(),
		'gtin'         => method_exists( $p, 'get_global_unique_id' ) ? $p->get_global_unique_id() : '',
		'brand'        => $brand,
		'type'         => $p->get_type(),
		'categories'   => wp_get_post_terms( $pid, 'product_cat', array( 'fields' => 'names' ) ),
		'tags'         => wp_get_post_terms( $pid, 'product_tag', array( 'fields' => 'names' ) ),
		'attributes'   => $attrs,
		'weight'       => $p->get_weight() ? $p->get_weight() . ' ' . get_option( 'woocommerce_weight_unit' ) : '',
		'dimensions'   => ( $dims && 'N/A' !== $dims ) ? $dims : '',
		'variations'   => $vars,
		'rating'       => $p->get_average_rating(),
		'review_count' => $p->get_review_count(),
		'reviews'      => $reviews,
		'images'       => $imgs,
	);
}
function wrbc_product_siblings( $pid ) {
	$cats = wp_get_post_terms( $pid, 'product_cat', array( 'fields' => 'ids' ) );
	if ( ! $cats || is_wp_error( $cats ) ) return array();
	$ids = get_posts( array( 'post_type' => 'product', 'post_status' => 'publish', 'numberposts' => 6, 'fields' => 'ids', 'tax_query' => array( array( 'taxonomy' => 'product_cat', 'terms' => $cats[0] ) ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- small, one category.
	$out = array();
	foreach ( array_diff( $ids, array( $pid ) ) as $sid ) {
		$s = wc_get_product( $sid );
		if ( ! $s ) continue;
		$out[] = array( 'title' => $s->get_name(), 'url' => get_permalink( $sid ), 'price' => $s->get_price(), 'summary' => wp_trim_words( wp_strip_all_tags( $s->get_short_description() ?: $s->get_description() ), 40 ) );
		if ( count( $out ) >= 4 ) break;
	}
	return $out;
}

/* ---------- Screen ---------- */
function wrbc_product_page() {
	if ( ! current_user_can( 'edit_products' ) ) wp_die( esc_html__( 'You do not have permission to access this page.', 'wrb-blog-post-optimizer' ) );
	if ( ! wrbc_has_woo() ) { echo '<div class="wrap"><h1>Optimize products</h1><p>WooCommerce is not active.</p></div>'; return; }
	$ids = array();
	if ( isset( $_GET['ids'] ) ) $ids = array_filter( array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_GET['ids'] ) ) ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only screen parameter, capability checked per product.
	elseif ( isset( $_GET['product'] ) ) $ids = array( absint( wp_unslash( $_GET['product'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only screen parameter, capability checked per product.
	$ids = array_values( array_filter( $ids, function ( $id ) { return 'product' === get_post_type( $id ) && current_user_can( 'edit_post', $id ); } ) );
	wrbc_refresh_account();
	$acc = wrbc_opt( 'account' );
	$per = (int) ( $acc['costs']['products_per_credit'] ?? 5 );
	wp_enqueue_style( 'wrbc-admin', WRBC_URL . 'assets/admin.css', array(), WRBC_VER );
	wp_enqueue_script( 'wrbc-product', WRBC_URL . 'assets/product.js', array(), WRBC_VER, true );
	$items = array();
	foreach ( $ids as $id ) {
		$items[] = array(
			'id' => $id, 'title' => get_the_title( $id ), 'edit' => get_edit_post_link( $id, 'raw' ), 'view' => get_permalink( $id ),
			'pending' => get_post_meta( $id, '_wrb_product_pending', true ) ?: null,
			'optimized' => (int) get_post_meta( $id, '_wrb_product_optimized', true ),
			'original' => array( 'title' => get_the_title( $id ), 'short' => wpautop( get_post_field( 'post_excerpt', $id ) ), 'description' => wpautop( get_post_field( 'post_content', $id ) ) ),
		);
	}
	wp_localize_script( 'wrbc-product', 'WRBCP', array(
		'ajax' => admin_url( 'admin-ajax.php' ), 'nonce' => wp_create_nonce( 'wrbc_product' ), 'items' => $items,
		'connected' => ! empty( $acc['email'] ), 'per' => $per, 'slots' => (int) ( $acc['product_slots'] ?? 0 ), 'credits' => (int) ( $acc['credits'] ?? 0 ),
		'buy' => wrbc_buy_url( $acc ), 'settings' => admin_url( 'options-general.php?page=wrbc-settings' ),
	) );
	?>
	<div class="wrap wrbc wrbh wrbcp">
		<?php wrbc_hub_header( 'Product Optimizer', ( 1 === count( $ids ) ? 'Product: ' . get_the_title( $ids[0] ) : ( $ids ? count( $ids ) . ' products' : 'Sharpen your WooCommerce product pages' ) ), true ); ?>
		<?php wrbc_hub_how(
			'Product Optimizer rewrites WooCommerce product titles and descriptions so they read well, convert better and rank &mdash; keeping your facts, then you preview and approve before anything is saved.',
			array(
				'Pick a product from the list below (or tick several in <a href="' . esc_url( admin_url( 'edit.php?post_type=product' ) ) . '">Products</a> and use the bulk action).',
				'Click to optimize, then compare the original and the new version side by side.',
				'Approve to save it to the product, or discard it. Nothing changes until you approve.',
			)
		); ?>
		<?php if ( ! $ids ) : ?>
			<?php wrbc_hub_pick_posts( array( 'post_type' => 'product', 'statuses' => array( 'publish', 'draft', 'private' ), 'url' => function ( $id ) { return wrbc_product_url( $id ); }, 'button' => 'Optimize', 'label' => 'Pick a product to optimize', 'empty' => 'No products yet.' ) ); ?>
		<?php else : ?>
			<div class="wrbc-card wrbcp-intro">
				<p><strong>1 credit optimizes <?php echo (int) $per; ?> products.</strong> Each product gets an answer-first summary, benefit bullets, use-case copy, a spec table, FAQs with FAQ schema, a comparison with similar products in your store, SEO title and description, image alt text and richer product structured data. Only facts already in your product are used.</p>
				<p class="description">You review every result side by side. Nothing changes on your store until you approve it, and the original is saved so you can restore it.</p>
				<button type="button" class="button button-primary button-hero" id="wrbcp-go" <?php disabled( empty( $acc['email'] ) ); ?>><?php echo 1 === count( $ids ) ? 'Optimize this product' : 'Optimize ' . (int) count( $ids ) . ' products'; ?></button>
				<span id="wrbcp-status" class="description"></span>
			</div>
			<div id="wrbcp-list"></div>
		<?php endif; ?>
	</div>
	<?php
}

/* ---------- AJAX ---------- */
function wrbc_product_guard() {
	$pid = isset( $_POST['product'] ) ? absint( wp_unslash( $_POST['product'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked on the next line.
	$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, 'wrbc_product' ) ) wp_send_json_error( array( 'message' => 'Invalid or expired request. Reload the page and try again.' ), 403 );
	if ( ! $pid || 'product' !== get_post_type( $pid ) || ! current_user_can( 'edit_post', $pid ) ) wp_send_json_error( array( 'message' => 'You do not have permission to edit this product.' ), 403 );
	return $pid;
}
add_action( 'wp_ajax_wrbc_product', function () {
	$pid = wrbc_product_guard();
	$facts = wrbc_product_facts( $pid );
	$s     = wrbc_opt();
	$res   = wrbc_api( 'POST', 'product', array(
		'product'  => $facts,
		'siblings' => wrbc_product_siblings( $pid ),
		'store'    => array( 'name' => get_bloginfo( 'name' ), 'url' => home_url( '/' ), 'shipping' => $s['ship_text'] ?? '', 'returns' => $s['return_text'] ?? '' ),
	), 170 );
	if ( is_wp_error( $res ) ) wp_send_json_error( array( 'message' => $res->get_error_message() ) );
	update_post_meta( $pid, '_wrb_product_pending', wp_slash( $res['result'] ) );
	wrbc_save( array( 'account' => array_merge( wrbc_opt( 'account' ), array( 'credits' => (int) $res['credits'], 'product_slots' => (int) $res['product_slots'] ) ) ) );
	wp_send_json_success( array( 'result' => $res['result'], 'credits' => (int) $res['credits'], 'slots' => (int) $res['product_slots'] ) );
} );
add_action( 'wp_ajax_wrbc_product_discard', function () {
	$pid = wrbc_product_guard();
	delete_post_meta( $pid, '_wrb_product_pending' );
	wp_send_json_success();
} );

/** Build the long description from the optimized parts. */
function wrbc_product_html( $r ) {
	$h = '<div class="wrb-product">' . wrbc_kses( $r['description_html'] ?? '' );
	if ( ! empty( $r['specs'] ) ) {
		$h .= '<h2>Specifications</h2><table class="wrb-specs"><tbody>';
		foreach ( $r['specs'] as $s ) $h .= '<tr><th scope="row">' . esc_html( $s['label'] ) . '</th><td>' . esc_html( $s['value'] ) . '</td></tr>';
		$h .= '</tbody></table>';
	}
	if ( ! empty( $r['comparison_html'] ) ) $h .= '<h2>How it compares</h2>' . wrbc_kses( $r['comparison_html'] );
	if ( ! empty( $r['faqs'] ) ) {
		$h .= '<h2>Frequently asked questions</h2><div class="wrb-faqs">';
		foreach ( $r['faqs'] as $f ) $h .= '<details><summary>' . esc_html( $f['q'] ) . '</summary><p>' . esc_html( $f['a'] ) . '</p></details>';
		$h .= '</div>';
	}
	return $h . '</div>';
}
function wrbc_product_short( $r ) {
	$h = ! empty( $r['summary'] ) ? '<p>' . esc_html( $r['summary'] ) . '</p>' : '';
	if ( ! empty( $r['bullets'] ) ) { $h .= '<ul>'; foreach ( $r['bullets'] as $b ) $h .= '<li>' . esc_html( $b ) . '</li>'; $h .= '</ul>'; }
	return $h;
}

add_action( 'wp_ajax_wrbc_product_apply', function () {
	$pid = wrbc_product_guard();
	$r   = get_post_meta( $pid, '_wrb_product_pending', true );
	if ( empty( $r['description_html'] ) ) wp_send_json_error( array( 'message' => 'Nothing to apply.' ) );
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- nonce checked in wrbc_product_guard().
	$use = array(
		'title' => ! empty( $_POST['use_title'] ), 'short' => ! empty( $_POST['use_short'] ), 'desc' => ! empty( $_POST['use_desc'] ),
		'seo' => ! empty( $_POST['use_seo'] ), 'alts' => ! empty( $_POST['use_alts'] ), 'schema' => ! empty( $_POST['use_schema'] ),
	);
	// phpcs:enable
	$post = get_post( $pid );
	$alts = array();
	foreach ( (array) ( $r['image_alts'] ?? array() ) as $a ) $alts[ (int) $a['id'] ] = (string) get_post_meta( (int) $a['id'], '_wp_attachment_image_alt', true );
	update_post_meta( $pid, '_wrb_product_original', wp_slash( array(
		'title' => $post->post_title, 'content' => $post->post_content, 'excerpt' => $post->post_excerpt, 'alts' => $alts, 'time' => time(),
		'seo' => array( 'rank_math_title' => get_post_meta( $pid, 'rank_math_title', true ), 'rank_math_description' => get_post_meta( $pid, 'rank_math_description', true ), '_yoast_wpseo_title' => get_post_meta( $pid, '_yoast_wpseo_title', true ), '_yoast_wpseo_metadesc' => get_post_meta( $pid, '_yoast_wpseo_metadesc', true ) ),
	) ) );
	wp_save_post_revision( $pid );
	$upd = array( 'ID' => $pid );
	if ( $use['title'] && ! empty( $r['title'] ) ) $upd['post_title'] = $r['title'];
	if ( $use['short'] ) $upd['post_excerpt'] = wrbc_product_short( $r );
	if ( $use['desc'] ) $upd['post_content'] = wrbc_product_html( $r );
	$ok = wp_update_post( wp_slash( $upd ), true );
	if ( is_wp_error( $ok ) ) wp_send_json_error( array( 'message' => $ok->get_error_message() ) );
	if ( $use['alts'] ) foreach ( (array) ( $r['image_alts'] ?? array() ) as $a ) if ( ! empty( $a['alt'] ) ) update_post_meta( (int) $a['id'], '_wp_attachment_image_alt', sanitize_text_field( $a['alt'] ) );
	if ( $use['seo'] ) {
		if ( defined( 'RANK_MATH_VERSION' ) ) {
			if ( $r['meta_title'] ) update_post_meta( $pid, 'rank_math_title', $r['meta_title'] );
			if ( $r['meta_description'] ) update_post_meta( $pid, 'rank_math_description', $r['meta_description'] );
			if ( $r['focus_keyword'] && ! get_post_meta( $pid, 'rank_math_focus_keyword', true ) ) update_post_meta( $pid, 'rank_math_focus_keyword', $r['focus_keyword'] );
		} elseif ( defined( 'WPSEO_VERSION' ) ) {
			if ( $r['meta_title'] ) update_post_meta( $pid, '_yoast_wpseo_title', $r['meta_title'] );
			if ( $r['meta_description'] ) update_post_meta( $pid, '_yoast_wpseo_metadesc', $r['meta_description'] );
			if ( $r['focus_keyword'] && ! get_post_meta( $pid, '_yoast_wpseo_focuskw', true ) ) update_post_meta( $pid, '_yoast_wpseo_focuskw', $r['focus_keyword'] );
		}
	}
	if ( $use['desc'] && ! empty( $r['faqs'] ) ) update_post_meta( $pid, '_wrb_product_faqs', $r['faqs'] );
	if ( $use['schema'] && ! empty( $r['schema'] ) ) update_post_meta( $pid, '_wrb_product_schema', $r['schema'] );
	update_post_meta( $pid, '_wrb_product_optimized', time() );
	delete_post_meta( $pid, '_wrb_product_pending' );
	update_option( 'wrbc_applied_count', (int) get_option( 'wrbc_applied_count', 0 ) + 1, false );
	wp_send_json_success( array( 'view' => get_permalink( $pid ) ) );
} );

add_action( 'wp_ajax_wrbc_product_restore', function () {
	$pid  = wrbc_product_guard();
	$orig = get_post_meta( $pid, '_wrb_product_original', true );
	if ( ! is_array( $orig ) ) wp_send_json_error( array( 'message' => 'The original version was not found. You can still restore it from Revisions.' ) );
	wp_update_post( wp_slash( array( 'ID' => $pid, 'post_title' => $orig['title'], 'post_content' => $orig['content'], 'post_excerpt' => $orig['excerpt'] ) ) );
	foreach ( (array) ( $orig['alts'] ?? array() ) as $id => $alt ) update_post_meta( (int) $id, '_wp_attachment_image_alt', $alt );
	foreach ( (array) ( $orig['seo'] ?? array() ) as $k => $v ) { if ( '' === $v || null === $v ) delete_post_meta( $pid, $k ); else update_post_meta( $pid, $k, $v ); }
	foreach ( array( '_wrb_product_optimized', '_wrb_product_faqs', '_wrb_product_schema', '_wrb_product_original' ) as $k ) delete_post_meta( $pid, $k );
	wp_send_json_success();
} );

/* ---------- Front end: styles, FAQ schema, richer product schema ---------- */
add_action( 'wp_enqueue_scripts', function () {
	if ( ! is_singular( 'product' ) || ! get_post_meta( get_queried_object_id(), '_wrb_product_optimized', true ) ) return;
	wp_register_style( 'wrbc-product', false, array(), WRBC_VER );
	wp_enqueue_style( 'wrbc-product' );
	wp_add_inline_style( 'wrbc-product', '.wrb-product table.wrb-specs{width:100%;border-collapse:collapse;margin:0 0 1.5em}.wrb-product .wrb-specs th,.wrb-product .wrb-specs td{padding:.6em .8em;border-bottom:1px solid rgba(128,128,128,.25);text-align:left;vertical-align:top}.wrb-product .wrb-specs th{width:38%;font-weight:600}.wrb-product .wrb-faqs details{border:1px solid rgba(128,128,128,.25);border-radius:8px;padding:.7em 1em;margin:0 0 .6em}.wrb-product .wrb-faqs summary{cursor:pointer;font-weight:600}.wrb-product .wrb-faqs p{margin:.6em 0 0}' );
} );
add_action( 'wp_head', function () {
	if ( ! is_singular( 'product' ) ) return;
	$faqs = get_post_meta( get_queried_object_id(), '_wrb_product_faqs', true );
	if ( empty( $faqs ) ) return;
	$items = array();
	foreach ( $faqs as $f ) if ( ! empty( $f['q'] ) && ! empty( $f['a'] ) ) $items[] = array( '@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $f['a'] ) );
	if ( $items ) echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $items ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . "</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON-LD encoded with wp_json_encode().
} );
/** Add brand, GTIN, MPN, material, color, pattern and size to the product schema when they are missing. */
function wrbc_product_schema_merge( $data, $pid ) {
	$s = get_post_meta( $pid, '_wrb_product_schema', true );
	if ( empty( $s ) || ! is_array( $data ) ) return $data;
	if ( ! empty( $s['brand'] ) && empty( $data['brand'] ) ) $data['brand'] = array( '@type' => 'Brand', 'name' => $s['brand'] );
	if ( ! empty( $s['gtin'] ) && empty( $data['gtin'] ) && empty( $data['gtin8'] ) && empty( $data['gtin12'] ) && empty( $data['gtin13'] ) && empty( $data['gtin14'] ) ) $data['gtin'] = $s['gtin'];
	foreach ( array( 'mpn', 'material', 'color', 'pattern', 'size' ) as $k ) if ( ! empty( $s[ $k ] ) && empty( $data[ $k ] ) ) $data[ $k ] = $s[ $k ];
	return $data;
}
add_filter( 'woocommerce_structured_data_product', function ( $data, $product ) { return wrbc_product_schema_merge( $data, $product->get_id() ); }, 20, 2 );
add_filter( 'rank_math/snippet/rich_snippet_product_entity', function ( $entity ) { return is_singular( 'product' ) ? wrbc_product_schema_merge( $entity, get_queried_object_id() ) : $entity; }, 20 );
