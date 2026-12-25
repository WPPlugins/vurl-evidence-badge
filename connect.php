<?php
defined( 'ABSPATH' ) || exit;

// Keep this secret out of the public badge, the Settings API and admin URLs.
function vurl_connection_host() {
	$host = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	if ( ! get_option( 'blog_public' ) || ! filter_var( $host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME ) ||
		! preg_match( '/\.[a-z]{2,63}$/', $host ) || preg_match( '/\.(local|internal|test|localhost|example|invalid|lan|home|onion)$/', $host ) ) {
		return '';
	}
	return $host;
}

function vurl_connection_change( $action, $consent ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		return false;
	}
	$name = 'vurl_connection';
	$row = get_option( $name, array() );
	$body = array( 'action' => $action );
	if ( 'connect' === $action ) {
		$host = vurl_connection_host();
		if ( ! $consent || ! $host || ( $row && $row['host'] !== $host ) ) {
			return false;
		}
		if ( ! $row ) {
			// Save first so a lost response can be retried or revoked with the same key.
			$row = array( 'host' => $host, 'key' => bin2hex( random_bytes( 32 ) ), 'expires' => 0 );
			if ( ! add_option( $name, $row, '', false ) ) {
				return false;
			}
		}
		$body['host'] = $host;
		$body['consent'] = true;
	} elseif ( 'disconnect' !== $action || ! $row ) {
		return false;
	}
	$response = wp_safe_remote_post( 'https://vurl.ai/api/v1/wordpress/connect', array(
		'timeout' => 10, 'redirection' => 0, 'limit_response_size' => 1024,
		'user-agent' => 'Vurl WordPress Connector',
		'headers' => array( 'Content-Type' => 'application/json', 'Authorization' => 'Bearer ' . $row['key'] ),
		'body' => wp_json_encode( $body ),
	) );
	if ( 200 !== wp_remote_retrieve_response_code( $response ) ) {
		return false;
	}
	$data = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( 'disconnect' === $action ) {
		return false === ( $data['connected'] ?? null ) && delete_option( $name );
	}
	if ( true !== ( $data['connected'] ?? null ) || ! is_int( $data['expires'] ?? null ) ||
		$data['expires'] <= time() || $data['expires'] > time() + 91 * DAY_IN_SECONDS || get_option( $name ) !== $row ) {
		return false;
	}
	$row['expires'] = $data['expires'];
	update_option( $name, $row, false );
	return get_option( $name ) === $row;
}

add_action( 'admin_post_vurl_connection', function () {
	if ( ! current_user_can( 'manage_options' ) || 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
		wp_die( esc_html__( 'Not allowed.', 'vurl-evidence-badge' ), '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'vurl_connection' );
	$ok = vurl_connection_change( sanitize_key( wp_unslash( $_POST['operation'] ?? '' ) ), 'yes' === ( $_POST['consent'] ?? '' ) );
	wp_safe_redirect( admin_url( 'tools.php?page=vurl-review&connection=' . ( $ok ? 'updated' : 'retry' ) ) );
	exit;
} );

function vurl_connection_panel() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$row = get_option( 'vurl_connection', array() );
	$host = vurl_connection_host();
	?>
	<section class="vurl-connect">
	<h2><?php esc_html_e( 'Connect my website to Vurl', 'vurl-evidence-badge' ); ?></h2>
	<?php if ( 'retry' === ( $_GET['connection'] ?? '' ) ) : ?>
		<p role="alert"><?php esc_html_e( 'Change not confirmed. Retry or disconnect. All free tools still work.', 'vurl-evidence-badge' ); ?></p>
	<?php elseif ( 'updated' === ( $_GET['connection'] ?? '' ) ) : ?>
		<p role="status"><?php esc_html_e( 'Connection settings updated.', 'vurl-evidence-badge' ); ?></p>
	<?php endif; ?>
	<p><?php esc_html_e( 'Optional registration only. All tools remain free. No automatic scans, email alerts or activity tracking. Disconnect before uninstalling to delete the remote registration.', 'vurl-evidence-badge' ); ?>
	<a href="https://vurl.ai/privacy" rel="noreferrer"><?php esc_html_e( 'Privacy', 'vurl-evidence-badge' ); ?></a></p>
	<?php if ( $row ) : ?>
		<p><strong><?php echo esc_html( $row['host'] ); ?></strong> ·
		<?php echo esc_html( ! $row['expires'] ? __( 'Unconfirmed', 'vurl-evidence-badge' ) : ( $row['expires'] <= time() ? __( 'Expired', 'vurl-evidence-badge' ) : __( 'Registered until', 'vurl-evidence-badge' ) . ' ' . gmdate( 'Y-m-d', $row['expires'] ) . ' UTC' ) ); ?></p>
		<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
		<?php wp_nonce_field( 'vurl_connection' ); ?>
		<input type="hidden" name="action" value="vurl_connection">
		<button class="button" name="operation" value="disconnect"><?php esc_html_e( 'Disconnect and remove registration', 'vurl-evidence-badge' ); ?></button>
		</form>
	<?php endif; ?>
	<?php if ( ! $host ) : ?>
		<p><?php esc_html_e( 'Only available for public websites.', 'vurl-evidence-badge' ); ?></p>
	<?php elseif ( ! $row || ( $row['host'] === $host && $row['expires'] <= time() ) ) : ?>
		<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
		<?php wp_nonce_field( 'vurl_connection' ); ?>
		<input type="hidden" name="action" value="vurl_connection">
		<label><input type="checkbox" name="consent" value="yes" required>
		<?php esc_html_e( 'I authorize sending this public hostname and a random connection key to Vurl.ai. Vurl stores the hostname, key hash and expiry for registration and counting connections for 90 days. Expired entries are cleared on the next valid request. Hostname:', 'vurl-evidence-badge' ); ?>
		<strong><?php echo esc_html( $host ); ?></strong></label>
		<p><button class="button button-primary" name="operation" value="connect"><?php esc_html_e( 'Connect my website', 'vurl-evidence-badge' ); ?></button></p>
		</form>
	<?php endif; ?>
	</section>
	<?php
}
