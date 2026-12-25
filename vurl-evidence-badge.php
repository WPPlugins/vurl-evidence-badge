<?php
/**
 * Plugin Name:       Vurl Evidence Badge
 * Plugin URI:        https://vurl.ai/webmasters
 * Description:       Review saved citations in the editor, check published links on demand and offer readers an optional evidence badge.
 * Version:           1.2.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            m2Dev LLC
 * Author URI:        https://m2dev.io
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       vurl-evidence-badge
 *
 * This plugin stores its badge settings in the WordPress options table and
 * enqueues its bundled badge script. It reads no WordPress user data, writes
 * no cookies, and sends nothing anywhere on its own.
 *
 * @package VurlEvidenceBadge
 */

defined( 'ABSPATH' ) || exit;

define( 'VURL_BADGE_VERSION', '1.2.0' );
if ( is_admin() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
	require_once __DIR__ . '/connect.php';
	require_once __DIR__ . '/review.php';
	require_once __DIR__ . '/online.php';
}
define( 'VURL_BADGE_OPTION', 'vurl_evidence_badge_settings' );

/**
 * Defaults. Kept in one place so the settings page, the sanitiser and the
 * enqueue all agree on what an unconfigured install looks like.
 *
 * @return array<string,string>
 */
function vurl_badge_defaults() {
	return array(
		'enabled'   => '1',
		'label'     => __( "Check this page's sources", 'vurl-evidence-badge' ),
		'position'  => 'bottom-right',
		'theme'     => 'auto',
		'compact'   => '0',
		'offset'    => '0',
		'passports' => '',
	);
}

/**
 * Current settings, with defaults filled in.
 *
 * @return array<string,string>
 */
function vurl_badge_settings() {
	$stored = get_option( VURL_BADGE_OPTION, array() );
	if ( ! is_array( $stored ) ) {
		$stored = array();
	}
	return wp_parse_args( $stored, vurl_badge_defaults() );
}

/** Allowed values, mirroring what the widget itself accepts. */
function vurl_badge_positions() {
	return array(
		'bottom-right' => __( 'Bottom right', 'vurl-evidence-badge' ),
		'bottom-left'  => __( 'Bottom left', 'vurl-evidence-badge' ),
		'inline'       => __( 'Inline (where the script loads)', 'vurl-evidence-badge' ),
	);
}

function vurl_badge_themes() {
	return array(
		'auto'  => __( 'Match the reader', 'vurl-evidence-badge' ),
		'light' => __( 'Light', 'vurl-evidence-badge' ),
		'dark'  => __( 'Dark', 'vurl-evidence-badge' ),
	);
}

/* -------------------------------------------------------------------------
 * Settings
 * ---------------------------------------------------------------------- */

add_action( 'admin_init', 'vurl_badge_register_settings' );

/**
 * Register the option with a sanitiser.
 *
 * The Settings API supplies the nonce and the capability check through
 * settings_fields()/options.php; the sanitiser below is what actually decides
 * what is allowed to be stored.
 */
function vurl_badge_register_settings() {
	register_setting(
		'vurl_badge',
		VURL_BADGE_OPTION,
		array(
			'type'              => 'array',
			'sanitize_callback' => 'vurl_badge_sanitize',
			'default'           => vurl_badge_defaults(),
		)
	);
}

/**
 * Sanitise submitted settings.
 *
 * Everything is checked against an allowlist or a strict pattern. Nothing
 * arbitrary reaches an attribute: the label is stripped of tags and capped,
 * position and theme must be known values, the offset is clamped, and passport
 * IDs must match Vurl's public ID alphabet.
 *
 * @param mixed $input Raw submitted value.
 * @return array<string,string>
 */
function vurl_badge_sanitize( $input ) {
	$defaults = vurl_badge_defaults();
	if ( ! is_array( $input ) ) {
		return $defaults;
	}

	$out = array();

	$out['enabled'] = empty( $input['enabled'] ) ? '0' : '1';
	$out['compact'] = empty( $input['compact'] ) ? '0' : '1';

	$label = isset( $input['label'] ) ? sanitize_text_field( wp_unslash( $input['label'] ) ) : '';
	$label = trim( wp_strip_all_tags( $label ) );
	if ( '' === $label ) {
		$label = $defaults['label'];
	}
	if ( function_exists( 'mb_substr' ) ) {
		$label = mb_substr( $label, 0, 60 );
	} else {
		$label = substr( $label, 0, 60 );
	}
	$out['label'] = $label;

	$position          = isset( $input['position'] ) ? sanitize_key( wp_unslash( $input['position'] ) ) : '';
	$out['position']   = array_key_exists( $position, vurl_badge_positions() ) ? $position : $defaults['position'];

	$theme          = isset( $input['theme'] ) ? sanitize_key( wp_unslash( $input['theme'] ) ) : '';
	$out['theme']   = array_key_exists( $theme, vurl_badge_themes() ) ? $theme : $defaults['theme'];

	$offset        = isset( $input['offset'] ) ? absint( wp_unslash( $input['offset'] ) ) : 0;
	$out['offset'] = (string) min( 400, $offset );

	$out['passports'] = vurl_badge_clean_passports(
		isset( $input['passports'] ) ? wp_unslash( $input['passports'] ) : ''
	);

	return $out;
}

/**
 * Keep only well-formed public Vurl passport IDs, deduplicated, capped at 20.
 *
 * Vurl's IDs use a reduced base-32 alphabet with no vowels, so a typo is
 * rejected here rather than travelling to the browser.
 *
 * @param string $raw Comma-separated IDs.
 * @return string Comma-separated valid IDs.
 */
function vurl_badge_clean_passports( $raw ) {
	$parts = preg_split( '/[\s,]+/', (string) $raw, -1, PREG_SPLIT_NO_EMPTY );
	if ( ! is_array( $parts ) ) {
		return '';
	}
	$valid = array();
	foreach ( $parts as $part ) {
		$id = strtolower( trim( $part ) );
		if ( ! preg_match( '/^[0-9bcdfghjkmnpqrstvwxyz]{4,16}$/', $id ) ) {
			continue;
		}
		if ( in_array( $id, $valid, true ) ) {
			continue;
		}
		$valid[] = $id;
		if ( count( $valid ) >= 20 ) {
			break;
		}
	}
	return implode( ',', $valid );
}

/* -------------------------------------------------------------------------
 * Admin page
 * ---------------------------------------------------------------------- */

add_action( 'admin_menu', 'vurl_badge_admin_menu' );

add_action( 'admin_enqueue_scripts', 'vurl_badge_preview_assets' );
function vurl_badge_preview_assets( $hook ) {
	if ( 'settings_page_vurl-evidence-badge' !== $hook || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	wp_enqueue_style( 'vurl-prism-demo', plugins_url( 'assets/setup.css', __FILE__ ), array(), VURL_BADGE_VERSION );
	wp_enqueue_script( 'vurl-prism-demo', plugins_url( 'assets/vurl-badge.js', __FILE__ ), array(), VURL_BADGE_VERSION, true );
}

function vurl_badge_admin_menu() {
	add_options_page(
		__( 'Vurl Evidence Badge', 'vurl-evidence-badge' ),
		__( 'Vurl Evidence Badge', 'vurl-evidence-badge' ),
		'manage_options',
		'vurl-evidence-badge',
		'vurl_badge_render_admin_page'
	);
}

add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'vurl_badge_action_links' );

function vurl_badge_action_links( $links ) {
	$settings = sprintf(
		'<a href="%s">%s</a>',
		esc_url( admin_url( 'options-general.php?page=vurl-evidence-badge' ) ),
		esc_html__( 'Settings', 'vurl-evidence-badge' )
	);
	array_unshift( $links, $settings );
	return $links;
}

/** Render the settings screen. */
function vurl_badge_render_admin_page() {
	// Belt and braces: add_options_page already gates on this capability.
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to change these settings.', 'vurl-evidence-badge' ) );
	}

	$settings = vurl_badge_settings();
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Vurl Evidence Badge', 'vurl-evidence-badge' ); ?></h1>

				<p><?php esc_html_e( 'No account needed. Choose how the badge looks, then save your changes to update your site.', 'vurl-evidence-badge' ); ?></p>
		<form id="vurl-setup" action="options.php" method="post">
			<aside hidden id="vurl-preview">
				<h2><?php esc_html_e( 'Live preview', 'vurl-evidence-badge' ); ?></h2>
				<div class="vurl-stage">
					<div class="vurl-slot" inert></div>
					<p class="vurl-off" hidden><?php esc_html_e( 'Badge hidden. Turn it on to preview it.', 'vurl-evidence-badge' ); ?></p>
				</div>
				<p><?php esc_html_e( 'Appearance only. Position is illustrative. No page information is sent.', 'vurl-evidence-badge' ); ?></p>
				<p><?php esc_html_e( 'Vurl shows what cited sources say. It does not certify this publisher or determine whether every statement is true.', 'vurl-evidence-badge' ); ?></p>
			</aside>
			<div class="vurl-options">
<?php settings_fields( 'vurl_badge' ); ?>
			<table class="form-table" role="presentation">
				<tbody>
				<tr>
					<th scope="row"><?php esc_html_e( 'Show the badge', 'vurl-evidence-badge' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="<?php echo esc_attr( VURL_BADGE_OPTION ); ?>[enabled]"
								value="1" <?php checked( '1', $settings['enabled'] ); ?>>
							<?php esc_html_e( 'Load the badge on the public site', 'vurl-evidence-badge' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="vurl-badge-label"><?php esc_html_e( 'Button label', 'vurl-evidence-badge' ); ?></label>
					</th>
					<td>
						<input id="vurl-badge-label" class="regular-text" type="text" maxlength="60"
							name="<?php echo esc_attr( VURL_BADGE_OPTION ); ?>[label]"
							value="<?php echo esc_attr( $settings['label'] ); ?>">
						<p class="description">
							<?php esc_html_e( 'Up to 60 characters. Say what the reader gets. Claims that Vurl has verified or certified your site are not permitted and will not be displayed.', 'vurl-evidence-badge' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="vurl-badge-position"><?php esc_html_e( 'Placement', 'vurl-evidence-badge' ); ?></label>
					</th>
					<td>
						<select id="vurl-badge-position" name="<?php echo esc_attr( VURL_BADGE_OPTION ); ?>[position]">
							<?php foreach ( vurl_badge_positions() as $value => $label ) : ?>
								<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $value, $settings['position'] ); ?>>
									<?php echo esc_html( $label ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="vurl-badge-theme"><?php esc_html_e( 'Colour theme', 'vurl-evidence-badge' ); ?></label>
					</th>
					<td>
						<select id="vurl-badge-theme" name="<?php echo esc_attr( VURL_BADGE_OPTION ); ?>[theme]">
							<?php foreach ( vurl_badge_themes() as $value => $label ) : ?>
								<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $value, $settings['theme'] ); ?>>
									<?php echo esc_html( $label ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Style', 'vurl-evidence-badge' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="<?php echo esc_attr( VURL_BADGE_OPTION ); ?>[compact]"
								value="1" <?php checked( '1', $settings['compact'] ); ?>>
							<?php esc_html_e( 'Compact (mark only; the label stays available to screen readers)', 'vurl-evidence-badge' ); ?>
						</label>
					</td>
				</tr>
				</tbody></table>
				<details><summary><?php esc_html_e( 'Advanced settings', 'vurl-evidence-badge' ); ?></summary>
				<table class="form-table" role="presentation"><tbody><tr>
					<th scope="row">
						<label for="vurl-badge-offset"><?php esc_html_e( 'Lift above other UI', 'vurl-evidence-badge' ); ?></label>
					</th>
					<td>
						<input id="vurl-badge-offset" type="number" min="0" max="400" step="1" class="small-text"
							name="<?php echo esc_attr( VURL_BADGE_OPTION ); ?>[offset]"
							value="<?php echo esc_attr( $settings['offset'] ); ?>">
						<p class="description">
							<?php esc_html_e( 'Pixels. Raise the badge so it clears a cookie banner or a sticky mobile bar.', 'vurl-evidence-badge' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="vurl-badge-passports"><?php esc_html_e( 'Evidence passports', 'vurl-evidence-badge' ); ?></label>
					</th>
					<td>
						<input id="vurl-badge-passports" class="regular-text" type="text"
							name="<?php echo esc_attr( VURL_BADGE_OPTION ); ?>[passports]"
							value="<?php echo esc_attr( $settings['passports'] ); ?>">
						<p class="description">
							<?php esc_html_e( 'Optional. Comma-separated public Vurl passport IDs, up to 20. The panel lists them as passports you supplied. Invalid IDs are removed when you save.', 'vurl-evidence-badge' ); ?>
						</p>
					</td>
				</tr>
				</tbody>
			</table>
			</details>
			<?php submit_button(); ?>
			</div>
		</form>

		<h2><?php esc_html_e( 'Privacy', 'vurl-evidence-badge' ); ?></h2>
		<p style="max-width:70ch">
			<?php esc_html_e( 'This plugin stores badge settings and, if you opt in under Tools → Vurl citations, the website hostname, expiry and local connection key. It does not read, store or transmit any WordPress user data. The locally bundled badge script sets no cookies, reads no page content, and makes no network request until a reader interacts with it. When a reader chooses a tool, the address of the page they are on is sent to Vurl as part of that link.', 'vurl-evidence-badge' ); ?>
		</p>
		<p>
			<a href="<?php echo esc_url( 'https://vurl.ai/webmasters' ); ?>" target="_blank" rel="noopener noreferrer">
				<?php esc_html_e( 'Badge documentation', 'vurl-evidence-badge' ); ?>
			</a> &middot;
			<a href="<?php echo esc_url( 'https://vurl.ai/privacy' ); ?>" target="_blank" rel="noopener noreferrer">
				<?php esc_html_e( 'Vurl privacy policy', 'vurl-evidence-badge' ); ?>
			</a>
		</p>
	</div>
	<?php
}

/* -------------------------------------------------------------------------
 * Front end
 * ---------------------------------------------------------------------- */

add_action( 'wp_enqueue_scripts', 'vurl_badge_enqueue' );

/** Enqueue the locally bundled, human-readable badge script and its settings. */
function vurl_badge_enqueue() {
	if ( is_admin() ) {
		return;
	}
	$settings = vurl_badge_settings();
	if ( '1' !== $settings['enabled'] ) {
		return;
	}

	wp_enqueue_script(
		'vurl-evidence-badge',
		plugins_url( 'assets/vurl-badge.js', __FILE__ ),
		array(),
		VURL_BADGE_VERSION,
		true
	);

	$config = array(
		'label'     => $settings['label'],
		'position'  => $settings['position'],
		'theme'     => $settings['theme'],
		'compact'   => '1' === $settings['compact'],
		'offset'    => absint( $settings['offset'] ),
		'passports' => $settings['passports'],
		'origin'    => 'https://vurl.ai',
	);

	wp_add_inline_script(
		'vurl-evidence-badge',
		'window.VurlEvidenceBadgeConfig = ' . wp_json_encode( $config ) . ';',
		'before'
	);
}
