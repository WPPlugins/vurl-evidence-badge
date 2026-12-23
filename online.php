<?php
/** Limit external calls to an explicit check of a permalink constructed by WordPress. */
defined( 'ABSPATH' ) || exit;

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	$screen = get_current_screen();
	if ( 'tools_page_vurl-review' !== $hook && ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || ! in_array( $screen->post_type, array( 'post', 'page' ), true ) ) ) {
		return;
	}
	wp_enqueue_style( 'vurl-review', plugins_url( 'assets/review.css', __FILE__ ), array(), VURL_BADGE_VERSION );
	wp_enqueue_script( 'vurl-review', plugins_url( 'assets/review.js', __FILE__ ), array( 'wp-i18n' ), VURL_BADGE_VERSION, true );
	wp_set_script_translations( 'vurl-review', 'vurl-evidence-badge' );
} );

function vurl_badge_audit( $url ) {
	$response = wp_safe_remote_post( 'https://vurl.ai/api/v1/audit', array(
		'headers' => array( 'Content-Type' => 'application/json' ),
		'user-agent' => 'VurlEvidenceBadge/' . VURL_BADGE_VERSION,
		'timeout' => 50, 'redirection' => 0, 'limit_response_size' => 524288,
		'body' => wp_json_encode( array( 'url' => $url ) ),
	) );
	$status = wp_remote_retrieve_response_code( $response );
	if ( 429 === $status ) {
		return new WP_Error( 'busy' );
	}
	$data = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( 200 !== $status || ! isset( $data['links'], $data['truncated'] ) || ! is_array( $data['links'] ) || ! is_bool( $data['truncated'] ) ) {
		return new WP_Error( 'unavailable' );
	}
	$labels = array(
		'healthy' => __( 'Accessible', 'vurl-evidence-badge' ),
		'broken' => __( 'Broken — review destination', 'vurl-evidence-badge' ),
		'restricted' => __( 'Restricted — not necessarily broken', 'vurl-evidence-badge' ),
		'redirected' => __( 'Redirected — confirm destination', 'vurl-evidence-badge' ),
		'timed_out' => __( 'Timed out', 'vurl-evidence-badge' ),
		'blocked' => __( 'Blocked', 'vurl-evidence-badge' ),
		'unchecked' => __( 'Not checked', 'vurl-evidence-badge' ),
	);
	$rows = array();
	foreach ( $data['links'] as $item ) {
		if ( ! is_string( $item['url'] ?? null ) || ! is_string( $item['classification'] ?? null ) || ! isset( $labels[ $item['classification'] ] ) ) {
			return new WP_Error( 'unavailable' );
		}
		$rows[] = $labels[ $item['classification'] ] . ': ' . preg_split( '/[?#]/', $item['url'], 2 )[0];
	}
	return array( 'rows' => $rows, 'partial' => $data['truncated'] );
}

add_action( 'wp_ajax_vurl_review', function () {
	$id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
	if ( ! $id || ! current_user_can( 'edit_post', $id ) ) {
		wp_send_json_error( 'denied', 403 );
	}
	$url = vurl_badge_public_url( get_post( $id ) );
	if ( ! $url || ! check_ajax_referer( 'vurl_review_' . $id . $url, 'nonce', false ) ) {
		wp_send_json_error( 'denied', 403 );
	}
	$result = vurl_badge_audit( $url );
	if ( is_wp_error( $result ) ) {
		wp_send_json_error( $result->get_error_code(), 'busy' === $result->get_error_code() ? 429 : 502 );
	}
	wp_send_json_success( $result );
} );
