<?php
/**
 * Blog Writer — create a brand-new, publish-ready blog post from a short brief.
 *
 * The writer produces the CONTENT only (title + clean body text), written to
 * rank and get cited. It drops the result into a new draft post, which the
 * customer then runs through the Optimizer to add images, FAQs, schema, links
 * and styling. 1 credit per post.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* Menu registered by includes/hub.php (slug: wrb-writer). */

/* ------------------------------------------------------------------ */
/* Screen                                                              */
/* ------------------------------------------------------------------ */
function wrbc_writer_page() {
	if ( ! current_user_can( 'edit_posts' ) ) {
		return;
	}
	wrbc_refresh_account();
	$s    = wrbc_opt();
	$acc  = $s['account'];
	$cost = (int) ( $acc['costs']['writer'] ?? 1 );

	wp_enqueue_style( 'wrbc-admin', WRBC_URL . 'assets/admin.css', array(), WRBC_VER );
	wp_enqueue_script( 'wrbc-writer', WRBC_URL . 'assets/writer.js', array(), WRBC_VER, true );
	wp_localize_script( 'wrbc-writer', 'WRBCW', array(
		'ajax'      => admin_url( 'admin-ajax.php' ),
		'nonce'     => wp_create_nonce( 'wrbc_writer' ),
		'cost'      => $cost,
		'connected' => ! empty( $acc['email'] ) ? 1 : 0,
	) );

	$tip = function ( $t ) {
		return wrbc_hub_tip( $t );
	};
	?>
	<div class="wrap wrbc wrbh wrbc-writer">
		<?php wrbc_hub_header( 'Write a Post', 'Generate a brand-new, optimized blog post from a short brief', true ); ?>
		<?php
		wrbc_hub_how(
			'The Blog Writer writes a complete, brand-new blog post from a few details &mdash; built on what top-ranking content actually does: an answer-first opening, a clear scannable structure, your keyword used naturally, and a real point of view. It writes the <strong>content only</strong>; run it through <strong>Optimize Post</strong> afterward to add images, FAQs, links, schema and styling.',
			array(
				'Fill in your target keyword and a quick brief, then set the options you want.',
				'Click <strong>Write my post</strong>. It uses ' . (int) $cost . ' credit and creates a new draft.',
				'Open the draft to review it, then run it through the Optimizer to finish it off.',
			),
			'Great content in, great content out: the more specific your brief and highlights, the better the post.'
		);
		?>

		<?php if ( empty( $acc['email'] ) ) : ?>
			<div class="notice notice-warning inline"><p>Connect your Write Rank Build account first on the <a href="<?php echo esc_url( wrbc_hub_url( 'wrbc-settings' ) ); ?>">Settings</a> screen.</p></div>
		<?php endif; ?>

		<div class="wrbw-grid" id="wrbw-form">
			<div class="wrbw-main">
				<div class="wrbh-panel">
					<h3>The essentials</h3>
					<div class="wrbh-field">
						<label class="wrbh-flabel" for="wrbw-keyword">Target keyword or topic <span class="wrbw-req">*</span> <?php echo wp_kses_post( $tip( 'The main search term this post should rank for. The whole post is written and optimized around it. Example: "spray foam insulation cost".' ) ); ?></label>
						<input id="wrbw-keyword" type="text" maxlength="160" placeholder="e.g. spray foam insulation cost">
					</div>
					<div class="wrbh-field">
						<label class="wrbh-flabel" for="wrbw-about">What should the post be about? <span class="wrbw-req">*</span> <?php echo wp_kses_post( $tip( 'A sentence or two on the angle and what to cover: the purpose, the main points, and what the reader should walk away knowing. The more specific, the better the post.' ) ); ?></label>
						<textarea id="wrbw-about" rows="4" placeholder="A clear, practical guide to what affects spray foam pricing, typical ranges, and how to get an accurate quote."></textarea>
					</div>
					<div class="wrbh-field">
						<label class="wrbh-flabel" for="wrbw-highlights">Highlights / must-mention <?php echo wp_kses_post( $tip( 'Anything that must appear in the post &mdash; a specific point, offer, product, service area, step or fact you want included. One per line is fine. Leave blank if none.' ) ); ?></label>
						<textarea id="wrbw-highlights" rows="3" placeholder="Mention free on-site quotes. Note that open-cell and closed-cell are priced differently."></textarea>
					</div>
					<div class="wrbh-field">
						<label class="wrbh-flabel" for="wrbw-secondary">Secondary keywords <?php echo wp_kses_post( $tip( 'Related terms to weave in naturally for broader search and AI coverage. Add your own (commas), or click Suggest to generate them from your target keyword.' ) ); ?></label>
						<div class="wrbw-sec">
							<input id="wrbw-secondary" type="text" maxlength="1000" placeholder="closed-cell foam, attic insulation, R-value">
							<button type="button" class="button" id="wrbw-suggest">Suggest</button>
						</div>
						<div class="wrbw-chips" id="wrbw-chips" hidden></div>
						<p class="wrbh-help" id="wrbw-suggest-help" hidden>Click a suggestion to add it.</p>
					</div>
				</div>
			</div>

			<div class="wrbw-side">
				<div class="wrbh-panel">
					<h3>Options</h3>
					<div class="wrbh-field">
						<label class="wrbh-flabel" for="wrbw-length">Length <?php echo wp_kses_post( $tip( 'How long the post should be. Short (600-800 words) for quick answers, Standard (1,000-1,400) for most posts, In-depth (1,700-2,300) for complete guides that tend to rank for competitive terms.' ) ); ?></label>
						<select id="wrbw-length">
							<option value="short">Short (~600-800 words)</option>
							<option value="standard" selected>Standard (~1,000-1,400 words) &mdash; Recommended</option>
							<option value="deep">In-depth (~1,700-2,300 words)</option>
						</select>
						<p class="wrbh-help"><span class="wrbw-rec">Recommended:</span> Standard fully answers most searches without padding. Use In-depth for competitive terms or pillar guides.</p>
					</div>
					<div class="wrbh-field">
						<label class="wrbh-flabel" for="wrbw-format">Format <?php echo wp_kses_post( $tip( 'The shape of the post. Auto lets the writer pick the best fit for the topic. Listicles and how-to guides tend to pull the most traffic.' ) ); ?></label>
						<select id="wrbw-format">
							<option value="auto" selected>Auto (best fit) &mdash; Recommended</option>
							<option value="how_to">How-to / step-by-step</option>
							<option value="listicle">List post</option>
							<option value="guide">Complete guide</option>
							<option value="comparison">Comparison</option>
							<option value="opinion">Opinion / review</option>
						</select>
						<p class="wrbh-help"><span class="wrbw-rec">Recommended:</span> Auto picks the highest-performing shape for your topic (often a how-to or list, which pull the most traffic).</p>
					</div>
					<div class="wrbh-field">
						<label class="wrbh-flabel" for="wrbw-pov">Point of view <?php echo wp_kses_post( $tip( 'Who is speaking. "We" suits a business blog, "I" suits a personal author, and third person is neutral and reader-focused.' ) ); ?></label>
						<select id="wrbw-pov">
							<option value="first_plural" selected>First person &mdash; "we" (business) &mdash; Recommended</option>
							<option value="first_single">First person &mdash; "I" (personal)</option>
							<option value="third">Third person (neutral)</option>
						</select>
						<p class="wrbh-help"><span class="wrbw-rec">Recommended:</span> "We" reads as a real, trustworthy business. Use "I" for a personal author blog, or third person for a neutral tone.</p>
					</div>
					<div class="wrbh-field">
						<label class="wrbh-flabel" for="wrbw-audience">Target audience <?php echo wp_kses_post( $tip( 'Who the post is for &mdash; e.g. beginners, homeowners, local customers, pros. Sets the reading level and angle. Optional.' ) ); ?></label>
						<input id="wrbw-audience" type="text" maxlength="200" placeholder="e.g. homeowners comparing insulation options">
					</div>
					<label class="wrbh-check-row"><input type="checkbox" id="wrbw-experience" checked> <span><strong>Write from first-hand experience</strong> <span class="wrbw-rec">Recommended</span> <?php echo wp_kses_post( $tip( 'Writes with a real, hands-on point of view ("we tested", "in our experience", "what we recommend"). This is the Experience signal Google increasingly rewards. Turn off for a neutral, purely informational tone.' ) ); ?><br><span class="wrbh-help" style="margin:0">Adds the hands-on, opinionated voice Google rewards &mdash; a real edge in rankings.</span></span></label>
					<div class="wrbh-field" style="margin-top:12px">
						<label class="wrbh-flabel" for="wrbw-avoid">Don&rsquo;t say / avoid <?php echo wp_kses_post( $tip( 'Claims or topics the writer should steer clear of &mdash; useful for regulated niches (health, vape, finance). It will not make these claims or raise these topics. Optional.' ) ); ?></label>
						<textarea id="wrbw-avoid" rows="2" placeholder="No medical claims. Don't promise specific results."></textarea>
					</div>
				</div>
			</div>
		</div>

		<div class="wrbw-bar" id="wrbw-bar">
			<p class="wrbw-cost">Uses <b><?php echo (int) $cost; ?></b> credit<?php echo 1 === $cost ? '' : 's'; ?> &middot; creates a new draft post</p>
			<button type="button" class="button button-primary button-hero" id="wrbw-go" <?php disabled( empty( $acc['email'] ) ); ?>>Write my post</button>
		</div>
		<p class="description wrbw-note">The credit is used the moment the post is written, and the result is final. Writing is creative and subjective, so &ldquo;I&rsquo;d have worded it differently&rdquo; isn&rsquo;t a refund &mdash; the draft is fully editable, so tweak any wording right in WordPress. If a post comes back genuinely faulty (empty, cut off, off-topic or an error), <a href="<?php echo esc_url( wrbc_report_url() ); ?>" target="_blank" rel="noopener">send us a screenshot</a> and we&rsquo;ll add 1 credit back.</p>

		<div class="wrbw-progress" id="wrbw-progress" hidden>
			<div class="wrbc-spinner"></div>
			<p id="wrbw-msg">Writing your post&hellip;</p>
			<p class="description">Usually under a minute. Please keep this tab open.</p>
		</div>

		<p class="notice notice-error inline" id="wrbw-error" hidden></p>

		<div class="wrbw-done" id="wrbw-done" hidden>
			<div class="wrbh-panel wrbw-done-card">
				<div class="wrbw-done-ic">&#10003;</div>
				<h3 id="wrbw-done-title">Your post is ready as a draft</h3>
				<p class="wrbh-help" id="wrbw-done-sub"></p>
				<p class="wrbw-done-actions">
					<a class="button button-primary button-hero" id="wrbw-edit" href="#" target="_blank" rel="noopener">Open the draft</a>
					<a class="button button-hero" id="wrbw-optimize" href="#">Optimize this post &rarr;</a>
				</p>
				<p class="description">The draft is fully editable &mdash; fine-tune any wording in WordPress. Next step: run it through the Optimizer to add images, FAQs, links and styling. <button type="button" class="button-link" id="wrbw-another">Write another</button></p>
			</div>
		</div>

		<style>
			.wrbc-writer .wrbw-grid{display:grid;grid-template-columns:1.4fr 1fr;gap:18px;align-items:start}
			@media (max-width:1100px){.wrbc-writer .wrbw-grid{grid-template-columns:1fr}}
			.wrbc-writer .wrbw-sec{display:flex;gap:8px}
			.wrbc-writer .wrbw-sec input{flex:1}
			.wrbc-writer .wrbw-chips{display:flex;flex-wrap:wrap;gap:6px;margin-top:10px}
			.wrbc-writer .wrbw-chip{cursor:pointer;border:1px solid #d7d7e0;background:#f6f3fb;color:#4a2b63;border-radius:999px;padding:4px 11px;font-size:12.5px;line-height:1.4}
			.wrbc-writer .wrbw-chip:hover{background:#efe6f7;border-color:#c9b6dc}
			.wrbc-writer .wrbw-chip.added{opacity:.45;cursor:default}
			.wrbc-writer .wrbw-req{color:#c0397a}
			.wrbc-writer .wrbw-rec{display:inline-block;color:#1f9d55;font-weight:700;font-size:11px;text-transform:uppercase;letter-spacing:.03em;vertical-align:middle}
			.wrbc-writer .wrbw-bar{display:flex;align-items:center;justify-content:space-between;gap:16px;margin:18px 0 4px;flex-wrap:wrap}
			.wrbc-writer .wrbw-cost{margin:0;font-size:14px;color:#50505a}
			.wrbc-writer .wrbw-note{margin:0 0 4px}
			.wrbc-writer .wrbw-progress{text-align:center;padding:34px 0}
			.wrbc-writer .wrbw-done-card{text-align:center;border-color:#bfe3c6;background:linear-gradient(120deg,#f1fbf3,#f6f0ff)}
			.wrbc-writer .wrbw-done-ic{width:46px;height:46px;border-radius:50%;background:#1f9d55;color:#fff;font-size:24px;line-height:46px;margin:0 auto 10px}
			.wrbc-writer .wrbw-done-actions{display:flex;gap:10px;justify-content:center;flex-wrap:wrap;margin:14px 0}
		</style>
	</div>
	<?php
}

/* ------------------------------------------------------------------ */
/* AJAX                                                                */
/* ------------------------------------------------------------------ */
function wrbc_writer_guard() {
	$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, 'wrbc_writer' ) ) {
		wp_send_json_error( array( 'message' => 'Invalid or expired request. Reload the page and try again.' ), 403 );
	}
	if ( ! current_user_can( 'edit_posts' ) ) {
		wp_send_json_error( array( 'message' => 'You do not have permission to create posts.' ), 403 );
	}
}

/** Site info sent with every writer request. */
function wrbc_writer_site() {
	return array( 'name' => get_bloginfo( 'name' ), 'url' => home_url( '/' ), 'description' => get_bloginfo( 'description' ) );
}

/** Suggest secondary keywords (free). */
add_action( 'wp_ajax_wrbc_writer_suggest', function () {
	wrbc_writer_guard();
	$keyword = isset( $_POST['keyword'] ) ? sanitize_text_field( wp_unslash( $_POST['keyword'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked in wrbc_writer_guard().
	if ( '' === trim( $keyword ) ) {
		wp_send_json_error( array( 'message' => 'Enter a target keyword first.' ) );
	}
	$res = wrbc_api( 'POST', 'writer-keywords', array( 'keyword' => $keyword, 'site' => wrbc_writer_site() ) );
	if ( is_wp_error( $res ) ) {
		wp_send_json_error( array( 'message' => $res->get_error_message() ) );
	}
	wp_send_json_success( array( 'keywords' => array_values( (array) ( $res['keywords'] ?? array() ) ) ) );
} );

/** Write the post and create a draft. */
add_action( 'wp_ajax_wrbc_writer_generate', function () {
	wrbc_writer_guard();
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- nonce checked in wrbc_writer_guard().
	$body = array(
		'keyword'    => isset( $_POST['keyword'] ) ? sanitize_text_field( wp_unslash( $_POST['keyword'] ) ) : '',
		'about'      => isset( $_POST['about'] ) ? sanitize_textarea_field( wp_unslash( $_POST['about'] ) ) : '',
		'highlights' => isset( $_POST['highlights'] ) ? sanitize_textarea_field( wp_unslash( $_POST['highlights'] ) ) : '',
		'secondary'  => isset( $_POST['secondary'] ) ? sanitize_text_field( wp_unslash( $_POST['secondary'] ) ) : '',
		'audience'   => isset( $_POST['audience'] ) ? sanitize_text_field( wp_unslash( $_POST['audience'] ) ) : '',
		'avoid'      => isset( $_POST['avoid'] ) ? sanitize_textarea_field( wp_unslash( $_POST['avoid'] ) ) : '',
		'length'     => isset( $_POST['length'] ) ? sanitize_key( wp_unslash( $_POST['length'] ) ) : 'standard',
		'format'     => isset( $_POST['format'] ) ? sanitize_key( wp_unslash( $_POST['format'] ) ) : 'auto',
		'pov'        => isset( $_POST['pov'] ) ? sanitize_key( wp_unslash( $_POST['pov'] ) ) : 'third',
		'experience' => ! empty( $_POST['experience'] ),
		'site'       => wrbc_writer_site(),
	);
	// phpcs:enable WordPress.Security.NonceVerification.Missing
	if ( '' === trim( $body['keyword'] ) ) {
		wp_send_json_error( array( 'message' => 'Enter a target keyword or topic.' ) );
	}

	$res = wrbc_api( 'POST', 'writer', $body, 240 );
	if ( is_wp_error( $res ) ) {
		wp_send_json_error( array( 'message' => $res->get_error_message(), 'data' => $res->get_error_data() ) );
	}
	$r = $res['result'] ?? array();
	if ( empty( $r['content'] ) ) {
		wp_send_json_error( array( 'message' => 'The post came back empty. Your credit was not used; try again.' ) );
	}

	// Create the draft post.
	$pid = wp_insert_post( array(
		'post_type'    => 'post',
		'post_status'  => 'draft',
		'post_title'   => sanitize_text_field( $r['title'] ?? $body['keyword'] ),
		'post_content' => wrbc_kses( $r['content'] ),
		'post_excerpt' => sanitize_text_field( $r['meta_description'] ?? '' ),
	), true );
	if ( is_wp_error( $pid ) || ! $pid ) {
		wp_send_json_error( array( 'message' => 'The post was written but could not be saved as a draft: ' . ( is_wp_error( $pid ) ? $pid->get_error_message() : 'unknown error' ) ) );
	}

	update_post_meta( $pid, '_wrb_written', time() );
	// SEO fields, if a supported SEO plugin is active.
	if ( defined( 'RANK_MATH_VERSION' ) ) {
		if ( ! empty( $r['meta_title'] ) ) update_post_meta( $pid, 'rank_math_title', $r['meta_title'] );
		if ( ! empty( $r['meta_description'] ) ) update_post_meta( $pid, 'rank_math_description', $r['meta_description'] );
		if ( ! empty( $r['focus_keyword'] ) ) update_post_meta( $pid, 'rank_math_focus_keyword', $r['focus_keyword'] );
	} elseif ( defined( 'WPSEO_VERSION' ) ) {
		if ( ! empty( $r['meta_title'] ) ) update_post_meta( $pid, '_yoast_wpseo_title', $r['meta_title'] );
		if ( ! empty( $r['meta_description'] ) ) update_post_meta( $pid, '_yoast_wpseo_metadesc', $r['meta_description'] );
		if ( ! empty( $r['focus_keyword'] ) ) update_post_meta( $pid, '_yoast_wpseo_focuskw', $r['focus_keyword'] );
	}

	if ( isset( $res['credits'] ) ) {
		wrbc_save( array( 'account' => array_merge( (array) wrbc_opt( 'account' ), array( 'credits' => (int) $res['credits'] ) ) ) );
	}

	wp_send_json_success( array(
		'title'    => get_the_title( $pid ),
		'edit'     => get_edit_post_link( $pid, 'raw' ),
		'optimize' => wrbc_page_url( $pid ),
		'credits'  => isset( $res['credits'] ) ? (int) $res['credits'] : null,
	) );
} );
