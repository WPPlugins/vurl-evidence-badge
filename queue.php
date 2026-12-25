<?php
defined( 'ABSPATH' ) || exit;

// WordPress validates the bulk-action nonce. This is a read-only local view:
// never include a permalink, nonce or article content in the redirect.
function vurl_queue_eligible( $post ) {
	return $post instanceof WP_Post && in_array( $post->post_type, array( 'post', 'page' ), true )
		&& 'publish' === $post->post_status && '' === $post->post_password
		&& current_user_can( 'edit_posts' ) && current_user_can( 'edit_post', $post->ID );
}
function vurl_queue_url( $ids ) {
	return add_query_arg( 'vurl_items', implode( ',', $ids ), admin_url( 'tools.php?page=vurl-review' ) );
}
function vurl_queue_row( $actions, $post ) {
	if ( vurl_queue_eligible( $post ) ) {
		$actions['vurl_sources'] = '<a href="' . esc_url( vurl_queue_url( array( $post->ID ) ) ) . '">' . esc_html__( 'Review sources', 'vurl-evidence-badge' ) . '</a>';
	}
	return $actions;
}
function vurl_queue_bulk( $redirect, $action, $ids ) {
	if ( 'vurl_sources' !== $action || ! current_user_can( 'edit_posts' ) ) {
		return $redirect;
	}
	if ( ! $ids || count( $ids ) > 10 ) {
		return vurl_queue_url( array( 0 ) );
	}
	return vurl_queue_url( array_map( 'absint', $ids ) );
}
foreach ( array( 'post', 'page' ) as $vurl_type ) {
	add_filter( $vurl_type . '_row_actions', 'vurl_queue_row', 10, 2 );
	add_filter( 'bulk_actions-edit-' . $vurl_type, function ( $actions ) {
		if ( current_user_can( 'edit_posts' ) ) {
			$actions['vurl_sources'] = __( 'Review sources with Vurl (up to 10)', 'vurl-evidence-badge' );
		}
		return $actions;
	} );
	add_filter( 'handle_bulk_actions-edit-' . $vurl_type, 'vurl_queue_bulk', 10, 3 );
}

// Recheck every permission on arrival, even when the URL is bookmarked.
function vurl_queue_render( $raw ) {
	$items = array();
	$domains = array();
	if ( is_string( $raw ) && preg_match( '/^[1-9][0-9]{0,17}(,[1-9][0-9]{0,17}){0,9}$/D', $raw ) ) {
		foreach ( array_unique( explode( ',', $raw ) ) as $id ) {
			$item = get_post( (int) $id );
			if ( vurl_queue_eligible( $item ) ) {
				$items[] = $item;
				foreach ( (array) vurl_badge_sources( $item->post_content ) as $host => $count ) {
					$domains[ $host ] = 1 + ( $domains[ $host ] ?? 0 );
				}
			}
		}
	}
	echo '<div class="wrap vurl-review"><header class="vurl-mast"><h1>' . esc_html__( 'Source review', 'vurl-evidence-badge' ) . '</h1><p>' . esc_html__( 'Local review only. No pages have been sent to Vurl. Choose Check published links on an article to run an online check.', 'vurl-evidence-badge' ) . '</p></header>';
	echo '<p><a href="' . esc_url( admin_url( 'tools.php?page=vurl-review' ) ) . '">' . esc_html__( 'All published articles', 'vurl-evidence-badge' ) . '</a></p>';
	echo '<p>' . esc_html__( 'Select 1–10 articles. Only editable, published posts and pages without passwords appear here.', 'vurl-evidence-badge' ) . '</p>';
	arsort( $domains );
	$shared = array_filter( $domains, function ( $n ) { return $n > 1; } );
	if ( $shared ) {
		echo '<section class="vurl-links"><h2>' . esc_html__( 'Shared source domains', 'vurl-evidence-badge' ) . '</h2><p>' . esc_html__( 'Number of selected articles linking to each domain, not a quality score. Showing up to ten.', 'vurl-evidence-badge' ) . '</p><ul>';
		foreach ( array_slice( $shared, 0, 10, true ) as $host => $total ) {
			echo '<li>' . esc_html( $host ) . ' · ' . absint( $total ) . '</li>';
		}
		echo '</ul></section>';
	}
	foreach ( $items as $item ) {
		echo '<details class="vurl-article"' . ( 1 === count( $items ) ? ' open' : '' ) . '><summary><strong>' . esc_html( $item->post_title ?: __( '(No title)', 'vurl-evidence-badge' ) ) . '</strong></summary>';
		echo '<a href="' . esc_url( get_edit_post_link( $item->ID ) ) . '">' . esc_html__( 'Edit article', 'vurl-evidence-badge' ) . '</a>';
		vurl_badge_review_box( $item );
		echo '</details>';
	}
	echo '</div>';
}
