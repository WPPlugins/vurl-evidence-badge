<?php
/** Local editor review and on-demand public link checks. */
defined( 'ABSPATH' ) || exit;

function vurl_badge_public_url( $post ) {
	if ( ! $post || ! in_array( $post->post_type, array( 'post', 'page' ), true )
		|| 'publish' !== $post->post_status || '' !== $post->post_password
		|| ! is_post_publicly_viewable( $post ) || ! get_option( 'blog_public' ) ) {
		return '';
	}
	$url = get_permalink( $post );
	$parts = wp_parse_url( $url );
	if ( empty( $parts['host'] ) || ! in_array( $parts['scheme'] ?? '', array( 'http', 'https' ), true )
		|| isset( $parts['user'] ) || isset( $parts['pass'] ) || isset( $parts['fragment'] )
		|| strtolower( $parts['host'] ) !== strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) )
		|| ( isset( $parts['query'] ) && ! preg_match( '/^(p|page_id)=\d+$/D', $parts['query'] ) ) ) {
		return '';
	}
	return $url;
}

function vurl_badge_sources( $content ) {
	$hosts = array();
	$local = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	if ( ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
		return null;
	}
	$html = new WP_HTML_Tag_Processor( $content );
	while ( $html->next_tag( 'A' ) ) {
		$link = $html->get_attribute( 'href' );
		if ( ! is_string( $link ) || ! preg_match( '~^https?://~i', $link ) ) {
			continue;
		}
		$host = strtolower( (string) wp_parse_url( $link, PHP_URL_HOST ) );
		if ( $host && $host !== $local ) {
			$hosts[ $host ] = ( $hosts[ $host ] ?? 0 ) + 1;
		}
	}
	arsort( $hosts );
	return $hosts;
}

function vurl_badge_review_box( $post ) {
	if ( ! current_user_can( 'edit_post', $post->ID ) ) {
		return;
	}
	$hosts = vurl_badge_sources( $post->post_content );
	echo '<div class="vurl-review">';
	echo '<strong>' . esc_html__( 'Saved copy · local review', 'vurl-evidence-badge' ) . '</strong>';
	echo '<p>' . esc_html__( 'Save and reload to include edits. Counts only absolute external web links in saved HTML, not rendered blocks or shortcodes.', 'vurl-evidence-badge' ) . '</p>';
	if ( null === $hosts ) {
		esc_html_e( 'Local link counts require WordPress 6.2 or newer.', 'vurl-evidence-badge' );
	} elseif ( ! $hosts ) {
		esc_html_e( 'No external web links detected in this copy.', 'vurl-evidence-badge' );
	} else {
		echo '<details><summary>' . esc_html__( 'External links: ', 'vurl-evidence-badge' ) . absint( array_sum( $hosts ) ) . '</summary><ul>';
		foreach ( $hosts as $host => $count ) {
			echo '<li>' . esc_html( $host ) . ' × ' . absint( $count ) . '</li>';
		}
		echo '</ul></details>';
	}
	// Unnamed controls stay out of the post save payload and never gate publishing.
	?>
	<fieldset class="vurl-preflight">
		<legend><?php esc_html_e( 'Before you publish', 'vurl-evidence-badge' ); ?></legend>
		<p><?php esc_html_e( 'Optional self-review. Checkmarks reset on reload and do not verify claims.', 'vurl-evidence-badge' ); ?></p>
		<?php foreach ( array(
			__( 'Open each source and check that readers can reach it.', 'vurl-evidence-badge' ),
			__( 'Compare quotes and claims with the original context.', 'vurl-evidence-badge' ),
			__( 'Confirm authors, dates and versions.', 'vurl-evidence-badge' ),
			__( 'Use descriptive link text and flag access restrictions.', 'vurl-evidence-badge' ),
		) as $task ) : ?>
			<label><input type="checkbox" autocomplete="off"><span><?php echo esc_html( $task ); ?></span></label>
		<?php endforeach; ?>
		<div hidden>
			<progress max="4" value="0" aria-label="<?php esc_attr_e( 'Citation checklist progress', 'vurl-evidence-badge' ); ?>"></progress>
			<span role="status" aria-live="polite"></span>
			<button type="button" class="button-link"><?php esc_html_e( 'Reset checklist', 'vurl-evidence-badge' ); ?></button>
		</div>
	</fieldset>
	<?php
	vurl_badge_review_action( $post );
	echo '</div>';
}

function vurl_badge_review_action( $post ) {
	$url = vurl_badge_public_url( $post );
	if ( ! $url || ! current_user_can( 'edit_post', $post->ID ) ) {
		esc_html_e( 'Online checks require a published, unprotected page on a search-visible site with a standard permalink.', 'vurl-evidence-badge' );
		return;
	}
	?>
	<div class="vurl-check">
		<p><?php esc_html_e( 'Checking sends only this public URL to Vurl.ai for a link audit. Never submit member-only pages. Draft edits are not checked.', 'vurl-evidence-badge' ); ?>
		<a href="https://vurl.ai/privacy" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Privacy', 'vurl-evidence-badge' ); ?></a></p>
		<p><code><?php echo esc_html( $url ); ?></code></p>
		<button type="button" class="button" data-vurl-id="<?php echo absint( $post->ID ); ?>" data-vurl-nonce="<?php echo esc_attr( wp_create_nonce( 'vurl_review_' . $post->ID . $url ) ); ?>"><?php esc_html_e( 'Check published links', 'vurl-evidence-badge' ); ?></button>
		<p role="status" aria-live="polite"></p><ol></ol>
	</div>
	<?php
}

add_action( 'add_meta_boxes', function ( $type, $post ) {
	if ( in_array( $type, array( 'post', 'page' ), true ) && current_user_can( 'edit_post', $post->ID ) ) {
		add_meta_box( 'vurl-review', __( 'Vurl · Citation review', 'vurl-evidence-badge' ), 'vurl_badge_review_box', $type, 'side' );
	}
}, 10, 2 );

add_action( 'admin_menu', function () {
	add_management_page( __( 'Vurl citation review', 'vurl-evidence-badge' ), __( 'Vurl citations', 'vurl-evidence-badge' ), 'edit_posts', 'vurl-review', 'vurl_badge_dashboard' );
} );

require_once __DIR__ . '/queue.php';
function vurl_badge_dashboard() {
	if ( ! current_user_can( 'edit_posts' ) ) {
		return;
	}
	// Read-only selection; the queue validates IDs and capabilities again.
	if ( isset( $_GET['vurl_items'] ) ) {
		vurl_queue_render( wp_unslash( $_GET['vurl_items'] ) );
		return;
	}
	$page = max( 1, absint( get_query_var( 'paged' ) ) );
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only pagination.
	$page = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : $page;
	$list = new WP_Query( array(
		'post_type' => array( 'post', 'page' ), 'post_status' => 'publish', 'has_password' => false,
		'posts_per_page' => 10, 'paged' => $page, 'ignore_sticky_posts' => true,
		'orderby' => array( 'modified' => 'DESC', 'ID' => 'DESC' ),
		'author' => current_user_can( 'edit_others_posts' ) ? 0 : get_current_user_id(),
	) );
	?>
	<div class="wrap vurl-review">
	<header class="vurl-mast">
	<h1><?php esc_html_e( 'Vurl citation review', 'vurl-evidence-badge' ); ?></h1>
	<p><?php esc_html_e( 'Open an article to review its sources. Online results are temporary. A working link does not establish that a claim is true.', 'vurl-evidence-badge' ); ?></p>
	</header>
	<div class="vurl-workbench"><section class="vurl-library"><h2><?php esc_html_e( 'Published articles', 'vurl-evidence-badge' ); ?></h2>
	<?php
	$shown = 0;
	foreach ( $list->posts as $article ) {
		if ( ! current_user_can( 'edit_post', $article->ID ) ) {
			continue;
		}
		++$shown;
		echo '<details class="vurl-article"><summary><strong>' . esc_html( $article->post_title ?: __( '(No title)', 'vurl-evidence-badge' ) ) . '</strong><time>' . esc_html( get_the_modified_date( 'Y-m-d', $article ) ) . '</time></summary>';
		echo '<a href="' . esc_url( get_edit_post_link( $article->ID ) ) . '">' . esc_html__( 'Edit article', 'vurl-evidence-badge' ) . '</a>';
		vurl_badge_review_box( $article );
		echo '</details>';
	}
	if ( ! $shown ) {
		esc_html_e( 'No editable published articles on this page.', 'vurl-evidence-badge' );
	}
	echo wp_kses_post( paginate_links( array( 'base' => admin_url( 'tools.php?page=vurl-review&paged=%#%' ), 'format' => '', 'current' => $page, 'total' => $list->max_num_pages ) ) );
	echo '</section><aside>';
	?>
	<?php vurl_connection_panel(); ?>
	<div class="vurl-links">
	<p><?php esc_html_e( 'More tools on Vurl.ai (opens a new tab without sending your article):', 'vurl-evidence-badge' ); ?></p>
	<?php
	foreach ( array(
		'citation-maintenance' => __( 'Site maintenance & optional monitoring', 'vurl-evidence-badge' ),
		'ai-readiness' => __( 'AI readiness', 'vurl-evidence-badge' ),
		'publish-check' => __( 'Publication checklist', 'vurl-evidence-badge' ),
		'cite' => __( 'Create a citation', 'vurl-evidence-badge' ),
	) as $path => $label ) {
		echo '<a class="button" target="_blank" rel="noopener noreferrer" href="' . esc_url( 'https://vurl.ai/' . $path ) . '">' . esc_html( $label ) . '</a> ';
	}
	echo '</div></aside></div></div>';
}
