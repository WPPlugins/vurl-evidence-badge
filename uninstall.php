<?php
/**
 * Uninstall handler.
 *
 * Remove both local options. Do not contact Vurl during uninstall.
 *
 * @package VurlEvidenceBadge
 */

// This file is only ever loaded by WordPress during plugin deletion.
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$vurl_badge_option = 'vurl_evidence_badge_settings';

if ( is_multisite() ) {
	// Clear the option on every site in the network, plus any network-wide copy.
	$vurl_sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $vurl_sites as $vurl_site_id ) {
		switch_to_blog( $vurl_site_id );
		delete_option( $vurl_badge_option );
		delete_option( 'vurl_connection' );
		restore_current_blog();
	}
	delete_site_option( $vurl_badge_option );
} else {
	delete_option( $vurl_badge_option );
	delete_option( 'vurl_connection' );
}
