<?php
/**
 * Remove credentials and reset protection on the current site.
 *
 * @package OlympusGuard
 */

declare(strict_types=1);

namespace OlympusGuard;

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

require_once __DIR__ . '/includes/class-config.php';

$olympusguard_cleanup = static function ( bool $additional_site ): void {
	$legacy = (array) get_option( 'olympusguard_settings', array() );
	$remove = (bool) get_option( 'olympusguard_setting_remove', $legacy['remove'] ?? false );
	if ( $additional_site && ! $remove ) {
		return;
	}
	delete_option( 'olympusguard_grant_epoch' );
	if ( $remove ) {
		foreach ( array_keys( Config::DEFAULTS ) as $setting ) {
			delete_option( 'olympusguard_setting_' . $setting );
		}
		delete_option( 'olympusguard_settings' );
	} else {
		// Reinstalling without credentials must not lock out administrators.
		foreach ( array( 'login', 'registration', 'lost_password', 'comments', 'post_password', 'cf7' ) as $setting ) {
			update_option( 'olympusguard_setting_' . $setting, '0', false );
		}
	}
	delete_option( 'olympusguard_key_pair' );
	delete_option( 'olympusguard_credentials' );
	delete_option( 'olympusguard_verified' );
	delete_option( 'olympusguard_schema' );
};
$olympusguard_cleanup( false );

if ( is_multisite() && is_network_admin() && current_user_can( 'manage_network_plugins' )
	&& defined( 'OLYMPUSGUARD_NETWORK_UNINSTALL' ) && true === OLYMPUSGUARD_NETWORK_UNINSTALL ) {
	$olympusguard_offset = 0;
	do {
		$olympusguard_sites = get_sites(
			array(
				'network_id' => get_current_network_id(),
				'fields'     => 'ids',
				'number'     => 100,
				'offset'     => $olympusguard_offset,
				'orderby'    => 'id',
				'order'      => 'ASC',
			)
		);
		foreach ( $olympusguard_sites as $olympusguard_site ) {
			if ( get_current_blog_id() === (int) $olympusguard_site ) {
				continue;
			}
			switch_to_blog( (int) $olympusguard_site );
			try {
				$olympusguard_cleanup( true );
			} finally {
				restore_current_blog();
			}
		}
		$olympusguard_count   = count( $olympusguard_sites );
		$olympusguard_offset += 100;
	} while ( 100 === $olympusguard_count );
}
