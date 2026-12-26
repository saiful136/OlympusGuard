<?php
/**
 * Remove credentials and reset protection on each site.
 *
 * @since 1.0.0
 * @package OlympusGuard
 */

declare(strict_types=1);

namespace OlympusGuard;

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

require_once __DIR__ . '/includes/class-config.php';

// Each site controls preference removal. Always clear credentials and reset protected forms.
$olympusguard_cleanup = static function (): void {
	$legacy = (array) get_option( 'olympusguard_settings', array() );
	$remove = (bool) get_option( 'olympusguard_setting_remove', $legacy['remove'] ?? false );
	delete_option( 'olympusguard_grant_epoch' );
	if ( $remove ) {
		foreach ( array_merge( array_keys( Config::DEFAULTS ), array( 'rate_enabled', 'rate_attempts' ) ) as $setting ) {
			delete_option( 'olympusguard_setting_' . $setting );
		}
		delete_option( 'olympusguard_settings' );
	} else {
		delete_option( 'olympusguard_settings' );
		// Reinstalling without credentials must not lock out administrators.
		foreach ( array( 'login', 'registration', 'lost_password', 'comments', 'post_password', 'cf7' ) as $setting ) {
			delete_option( 'olympusguard_setting_' . $setting );
		}
	}
	delete_option( 'olympusguard_key_pair' );
	delete_option( 'olympusguard_credentials' );
	delete_option( 'olympusguard_verified' );
	delete_option( 'olympusguard_schema' );
};
$olympusguard_cleanup();

if ( is_multisite() ) {
	$olympusguard_offset = 0;
	do {
		$olympusguard_sites = get_sites(
			array(
				'fields'  => 'ids',
				'number'  => 100,
				'offset'  => $olympusguard_offset,
				'orderby' => 'id',
				'order'   => 'ASC',
			)
		);
		foreach ( $olympusguard_sites as $olympusguard_site ) {
			if ( get_current_blog_id() === (int) $olympusguard_site ) {
				continue;
			}
			switch_to_blog( (int) $olympusguard_site );
			try {
				$olympusguard_cleanup();
			} finally {
				restore_current_blog();
			}
		}
		$olympusguard_count   = count( $olympusguard_sites );
		$olympusguard_offset += 100;
	} while ( 100 === $olympusguard_count );
}
