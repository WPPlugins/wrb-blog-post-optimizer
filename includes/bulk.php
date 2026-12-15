<?php
/**
 * Bulk optimize: a background queue that optimizes posts one after another.
 * Finished posts wait as "Ready to review" until the customer approves them.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function wrbc_bulk_state() {
	$d = array( 'status' => 'idle', 'queue' => array(), 'current' => 0, 'msg' => '', 'stage' => '', 'opts' => array( 'audio' => 1, 'images' => 1 ), 'total' => 0 );
	return wp_parse_args( get_option( 'wrbc_bulk', array() ), $d );
}
function wrbc_bulk_save( $st ) { update_option( 'wrbc_bulk', $st, false ); }
function wrbc_bulk_busy() {
	$st = wrbc_bulk_state();
	return 'running' === $st['status'] && ( $st['current'] || $st['queue'] );
}

/* Cron: every minute while a batch is running. */
add_filter( 'cron_schedules', function ( $s ) {
	$s['wrbc_minute'] = array( 'interval' => 60, 'display' => 'Every minute (WRB bulk optimize)' );
	return $s;
} );
add_action( 'wrbc_bulk_cron', 'wrbc_bulk_tick' );
function wrbc_bulk_schedule( $on ) {
	$next = wp_next_scheduled( 'wrbc_bulk_cron' );
	if ( $on && ! $next ) wp_schedule_event( time() + 30, 'wrbc_minute', 'wrbc_bulk_cron' );
	if ( ! $on && $next ) wp_clear_scheduled_hook( 'wrbc_bulk_cron' );
}
register_deactivation_hook( dirname( __DIR__ ) . '/wrb-blog-post-optimizer.php', function () { wp_clear_scheduled_hook( 'wrbc_bulk_cron' ); } );

/** Add posts to the queue and start the batch. Returns number added. */
function wrbc_bulk_add( $ids ) {
	$st    = wrbc_bulk_state();
	$added = 0;
	foreach ( array_map( 'intval', (array) $ids ) as $pid ) {
		$p = get_post( $pid );
		if ( ! $p || 'post' !== $p->post_type || ! current_user_can( 'edit_post', $pid ) ) continue;
		if ( in_array( $pid, $st['queue'], true ) || $pid === (int) $st['current'] ) continue;
		if ( get_post_meta( $pid, '_wrb_job', true ) || get_post_meta( $pid, '_wrb_pending', true ) ) continue;
		delete_post_meta( $pid, '_wrb_failed' );
		$st['queue'][] = $pid;
		$added++;
	}
	if ( $added ) {
		if ( 'running' !== $st['status'] ) { $st['total'] = 0; $st['msg'] = ''; }
		$st['total'] += $added;
		$st['status'] = 'running';
		$s            = wrbc_opt();
		$st['opts']   = array( 'audio' => (int) $s['audio'], 'images' => (int) $s['images'] );
		wrbc_bulk_save( $st );
		wrbc_bulk_schedule( true );
	}
	return $added;
}

/** One step of the queue: check the running post, or start the next one. */
function wrbc_bulk_tick() {
	if ( get_transient( 'wrbc_bulk_lock' ) ) return;
	set_transient( 'wrbc_bulk_lock', 1, 40 );
	$st = wrbc_bulk_state();
	if ( 'running' === $st['status'] ) {
		$pid = (int) $st['current'];
		if ( $pid && get_post_meta( $pid, '_wrb_job', true ) ) {
			$res = wrbc_check_job( $pid );
			if ( ! is_wp_error( $res ) ) $st['stage'] = $res['message'] ?? '';
			elseif ( 'wrb_404' === $res->get_error_code() ) { delete_post_meta( $pid, '_wrb_job' ); update_post_meta( $pid, '_wrb_failed', 'The optimization was lost on the server. Try again.' ); }
			if ( get_post_meta( $pid, '_wrb_job', true ) ) { wrbc_bulk_save( $st ); delete_transient( 'wrbc_bulk_lock' ); return; }
		}
		$st['current'] = 0;
		$st['stage']   = '';
		while ( $st['queue'] ) {
			$next = (int) array_shift( $st['queue'] );
			if ( ! get_post( $next ) || get_post_meta( $next, '_wrb_pending', true ) ) continue;
			$res = wrbc_start_job( $next, $st['opts'] );
			if ( is_wp_error( $res ) ) {
				$code = $res->get_error_code();
				if ( 'wrb_busy' === $code || 'wrbc_net' === $code ) { array_unshift( $st['queue'], $next ); break; } // try again next tick
				if ( 'wrb_credits' === $code || 'wrbc_nokey' === $code || 'wrb_auth' === $code ) {
					array_unshift( $st['queue'], $next );
					$st['status'] = 'paused';
					$st['msg']    = $res->get_error_message();
					break;
				}
				update_post_meta( $next, '_wrb_failed', $res->get_error_message() );
				continue;
			}
			$st['current'] = $next;
			$st['stage']   = 'Starting';
			break;
		}
		if ( ! $st['current'] && ! $st['queue'] && 'running' === $st['status'] ) {
			$st['status'] = 'idle';
			$st['msg']    = 'Batch finished. Review your posts below.';
		}
	}
	if ( 'running' !== $st['status'] && ! $st['current'] ) wrbc_bulk_schedule( false );
	wrbc_bulk_save( $st );
	delete_transient( 'wrbc_bulk_lock' );
}

/* ---------- Posts list: bulk action + status column ---------- */
add_filter( 'bulk_actions-edit-post', function ( $a ) { $a['wrbc_bulk'] = 'Optimize with WRB'; return $a; } );
add_filter( 'handle_bulk_actions-edit-post', function ( $url, $action, $ids ) {
	if ( 'wrbc_bulk' !== $action || ! current_user_can( 'edit_posts' ) ) return $url;
	$n = wrbc_bulk_add( $ids );
	return add_query_arg( array( 'page' => 'wrb-bulk', 'added' => $n ), admin_url( 'edit.php' ) );
}, 10, 3 );
add_filter( 'manage_post_posts_columns', function ( $c ) { $c['wrbc'] = 'WRB'; return $c; } );
add_action( 'manage_post_posts_custom_column', function ( $col, $pid ) {
	if ( 'wrbc' !== $col ) return;
	echo esc_html( wrbc_post_status_label( $pid ) );
}, 10, 2 );

function wrbc_post_status_label( $pid ) {
	$st = wrbc_bulk_state();
	if ( (int) $st['current'] === (int) $pid || get_post_meta( $pid, '_wrb_job', true ) ) return 'Optimizing';
	if ( in_array( (int) $pid, array_map( 'intval', $st['queue'] ), true ) ) return 'Queued';
	if ( get_post_meta( $pid, '_wrb_pending', true ) ) return 'Ready to review';
	if ( get_post_meta( $pid, '_wrb_failed', true ) ) return 'Failed';
	if ( get_post_meta( $pid, '_wrb_optimized', true ) ) return 'Optimized ' . wp_date( 'M j', (int) get_post_meta( $pid, '_wrb_optimized', true ) );
	return '—';
}

/* ---------- Bulk page ---------- */
/* Menu registered by includes/hub.php */

function wrbc_bulk_payload() {
	$st  = wrbc_bulk_state();
	$row = function ( $pid ) { return array( 'id' => (int) $pid, 'title' => html_entity_decode( get_the_title( $pid ) ?: '(no title)' ), 'review' => wrbc_page_url( $pid ), 'nonce' => wp_create_nonce( 'wrbc_' . $pid ) ); };
	$ready  = get_posts( array( 'post_type' => 'post', 'post_status' => 'any', 'numberposts' => 200, 'fields' => 'ids', 'meta_key' => '_wrb_pending', 'orderby' => 'modified' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- small admin list.
	$failed = get_posts( array( 'post_type' => 'post', 'post_status' => 'any', 'numberposts' => 50, 'fields' => 'ids', 'meta_key' => '_wrb_failed' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- small admin list.
	$acc    = wrbc_opt( 'account' );
	$done   = max( 0, (int) $st['total'] - count( $st['queue'] ) - ( $st['current'] ? 1 : 0 ) );
	return array(
		'status'  => $st['status'],
		'msg'     => $st['msg'],
		'stage'   => $st['stage'],
		'current' => $st['current'] ? $row( $st['current'] ) : null,
		'queue'   => array_map( $row, array_slice( $st['queue'], 0, 100 ) ),
		'queued'  => count( $st['queue'] ),
		'total'   => (int) $st['total'],
		'done'    => $done,
		'ready'   => array_map( $row, $ready ),
		'failed'  => array_map( function ( $pid ) use ( $row ) { return array_merge( $row( $pid ), array( 'error' => get_post_meta( $pid, '_wrb_failed', true ) ) ); }, $failed ),
		'credits' => isset( $acc['credits'] ) ? (int) $acc['credits'] : null,
		'buy'     => wrbc_buy_url( $acc ),
	);
}

function wrbc_bulk_page() {
	if ( ! current_user_can( 'edit_posts' ) ) wp_die( esc_html__( 'You do not have permission to access this page.', 'wrb-blog-post-optimizer' ) );
	wrbc_refresh_account();
	$acc = wrbc_opt( 'account' );
	wp_enqueue_style( 'wrbc-admin', WRBC_URL . 'assets/admin.css', array(), WRBC_VER );
	wp_enqueue_script( 'wrbc-bulk', WRBC_URL . 'assets/bulk.js', array(), WRBC_VER, true );
	wp_localize_script( 'wrbc-bulk', 'WRBB', array( 'ajax' => admin_url( 'admin-ajax.php' ), 'nonce' => wp_create_nonce( 'wrbc_bulk' ), 'state' => wrbc_bulk_payload() ) );

	$q     = new WP_Query( array( 'post_type' => 'post', 'post_status' => array( 'publish', 'draft', 'future', 'private' ), 'posts_per_page' => 500, 'orderby' => 'date', 'order' => 'DESC', 'no_found_rows' => true ) );
	$added = isset( $_GET['added'] ) ? absint( wp_unslash( $_GET['added'] ) ) : -1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only count.
	?>
	<div class="wrap wrbc wrbh wrbc-bulk">
		<?php wrbc_hub_header( 'Bulk Optimize', 'Optimize a batch of older posts at once', true ); ?>
		<?php wrbc_hub_how(
			'Bulk Optimize runs the optimizer across many posts in one go, so you can refresh a backlog of older posts without doing them one at a time. Each optimized post waits for your review before it changes &mdash; nothing is published automatically.',
			array(
				'Tick the posts you want from the list below (search and filter to find them).',
				'Click to start the batch &mdash; it optimizes them one after another in the background.',
				'As each finishes, review it and approve or discard. Nothing changes on a post until you approve it.',
			),
			'Each post uses 1 credit, the same as optimizing it on its own.'
		); ?>
		<?php if ( $added >= 0 ) : ?><div class="notice notice-success inline"><p><?php echo esc_html( $added ? $added . ' post' . ( 1 === $added ? '' : 's' ) . ' added to the queue.' : 'Those posts are already queued or waiting for review.' ); ?></p></div><?php endif; ?>

		<div class="wrbc-card" id="wrbb-status"></div>
		<div class="wrbc-card" id="wrbb-ready" hidden></div>
		<div class="wrbc-card" id="wrbb-failed" hidden></div>

		<div class="wrbc-card">
			<h2>Choose posts</h2>
			<p class="description">Posts run one at a time in the background, about 3–5 minutes each, and 1 credit per post. The credit is used once a post runs, whether you approve it or not; if we deliver a faulty result, <a href="<?php echo esc_url( wrbc_report_url() ); ?>" target="_blank" rel="noopener">send us a screenshot</a> and we will add 1 credit back. Each one waits for your review. Nothing on your site changes until you approve it. You can close this page; the queue keeps going.</p>
			<p class="wrbb-tools">
				<input type="search" id="wrbb-search" placeholder="Search posts…">
				<label><input type="checkbox" id="wrbb-hide" checked> Hide posts already optimized</label>
				<button type="button" class="button" id="wrbb-all">Select all shown</button>
				<button type="button" class="button" id="wrbb-none">Clear</button>
			</p>
			<div class="wrbb-list">
				<table class="widefat striped">
					<thead><tr><th class="check-column"></th><th>Post</th><th>Date</th><th>Words</th><th>Status</th></tr></thead>
					<tbody>
					<?php while ( $q->have_posts() ) : $q->the_post(); $pid = get_the_ID(); $label = wrbc_post_status_label( $pid ); ?>
						<tr data-title="<?php echo esc_attr( strtolower( get_the_title() ) ); ?>" data-opt="<?php echo get_post_meta( $pid, '_wrb_optimized', true ) ? 1 : 0; ?>">
							<th class="check-column"><input type="checkbox" value="<?php echo (int) $pid; ?>" <?php disabled( in_array( $label, array( 'Queued', 'Optimizing', 'Ready to review' ), true ) ); ?>></th>
							<td><strong><?php echo esc_html( get_the_title() ?: '(no title)' ); ?></strong><?php echo 'publish' !== get_post_status() ? ' <span class="wrbc-tag">' . esc_html( get_post_status() ) . '</span>' : ''; ?></td>
							<td><?php echo esc_html( get_the_date() ); ?></td>
							<td><?php echo (int) str_word_count( wp_strip_all_tags( get_the_content() ) ); ?></td>
							<td class="wrbb-st"><?php echo esc_html( $label ); ?></td>
						</tr>
					<?php endwhile; wp_reset_postdata(); ?>
					</tbody>
				</table>
			</div>
			<p class="wrbb-go">
				<button type="button" class="button button-primary button-hero" id="wrbb-start" disabled <?php disabled( empty( $acc['email'] ) ); ?>>Optimize selected posts</button>
				<span id="wrbb-count" class="description">0 selected</span>
			</p>
		</div>
	</div>
	<?php
}

/* ---------- AJAX ---------- */
function wrbc_bulk_guard() {
	$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, 'wrbc_bulk' ) ) wp_send_json_error( array( 'message' => 'Invalid or expired request. Reload the page and try again.' ), 403 );
	if ( ! current_user_can( 'edit_posts' ) ) wp_send_json_error( array( 'message' => 'You do not have permission to do this.' ), 403 );
}
add_action( 'wp_ajax_wrbc_bulk_add', function () {
	wrbc_bulk_guard();
	$ids = isset( $_POST['ids'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['ids'] ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked in wrbc_bulk_guard().
	$n   = wrbc_bulk_add( $ids );
	wrbc_bulk_tick();
	wp_send_json_success( array_merge( wrbc_bulk_payload(), array( 'added' => $n ) ) );
} );
add_action( 'wp_ajax_wrbc_bulk_tick', function () {
	wrbc_bulk_guard();
	wrbc_bulk_tick();
	wp_send_json_success( wrbc_bulk_payload() );
} );
add_action( 'wp_ajax_wrbc_bulk_ctl', function () {
	wrbc_bulk_guard();
	$st = wrbc_bulk_state();
	$do = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked in wrbc_bulk_guard().
	if ( 'pause' === $do && 'running' === $st['status'] ) { $st['status'] = 'paused'; $st['msg'] = 'Paused. The post in progress will still finish.'; }
	if ( 'resume' === $do && $st['queue'] ) { $st['status'] = 'running'; $st['msg'] = ''; wrbc_bulk_schedule( true ); }
	if ( 'clear' === $do ) { $st['queue'] = array(); $st['total'] = $st['current'] ? 1 : 0; $st['msg'] = 'Queue cleared.'; if ( ! $st['current'] ) $st['status'] = 'idle'; }
	if ( 'remove' === $do ) { $rm = isset( $_POST['id'] ) ? absint( wp_unslash( $_POST['id'] ) ) : 0; $st['queue'] = array_values( array_diff( array_map( 'intval', $st['queue'] ), array( $rm ) ) ); $st['total'] = max( 0, $st['total'] - 1 ); } // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked in wrbc_bulk_guard().
	wrbc_bulk_save( $st );
	wrbc_bulk_tick();
	wp_send_json_success( wrbc_bulk_payload() );
} );
add_action( 'wp_ajax_wrbc_bulk_apply', function () {
	wrbc_bulk_guard();
	$pid = isset( $_POST['id'] ) ? absint( wp_unslash( $_POST['id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked in wrbc_bulk_guard().
	if ( ! current_user_can( 'edit_post', $pid ) ) wp_send_json_error( array( 'message' => 'Not allowed.' ), 403 );
	$res = wrbc_apply_result( $pid );
	if ( is_wp_error( $res ) ) wp_send_json_error( array( 'message' => $res->get_error_message() ) );
	wp_send_json_success( $res );
} );
add_action( 'wp_ajax_wrbc_bulk_discard', function () {
	wrbc_bulk_guard();
	$pid = isset( $_POST['id'] ) ? absint( wp_unslash( $_POST['id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked in wrbc_bulk_guard().
	if ( ! current_user_can( 'edit_post', $pid ) ) wp_send_json_error( array( 'message' => 'Not allowed.' ), 403 );
	delete_post_meta( $pid, '_wrb_pending' );
	delete_post_meta( $pid, '_wrb_ready' );
	delete_post_meta( $pid, '_wrb_failed' );
	wp_send_json_success( wrbc_bulk_payload() );
} );
