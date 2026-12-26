<?php
/**
 * Plugin Name: OlympusGuard – CAPTCHA & Spam Protection with Cloudflare Turnstile
 * Description: Add Cloudflare Turnstile to your WordPress site and protect it from spam and bots.
 * Version: 1.0.0
 * Author: Saiful Islam
 * Author URI: https://profiles.wordpress.org/saiful136/
 * Requires at least: 6.5
 * Requires PHP: 8.1
 * License: GPLv3 or later
 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain: olympusguard
 *
 * @package OlympusGuard
 */

declare(strict_types=1);

namespace OlympusGuard;

defined( 'ABSPATH' ) || exit;

/**
 * Identifies the main plugin file for URLs and lifecycle hooks.
 *
 * @since 1.0.0
 */
define( 'OLYMPUSGUARD_FILE', __FILE__ );
/**
 * Specifies the release version used for public assets.
 *
 * @since 1.0.0
 */
define( 'OLYMPUSGUARD_VERSION', '1.0.0' );

require_once __DIR__ . '/includes/class-config.php';
require_once __DIR__ . '/includes/class-turnstile.php';
require_once __DIR__ . '/includes/integrations/class-contact-form-7.php';
require_once __DIR__ . '/includes/class-forms.php';
require_once __DIR__ . '/includes/class-api.php';

add_action( 'added_option', array( Config::class, 'invalidate' ) );
add_action( 'updated_option', array( Config::class, 'invalidate' ) );
add_action( 'deleted_option', array( Config::class, 'invalidate' ) );
add_action( 'rest_api_init', array( Api::class, 'register' ) );
add_action(
	'init',
	static function (): void {
		wp_register_script(
			'olympusguard-turnstile',
			plugins_url( 'assets/js/turnstile.js', OLYMPUSGUARD_FILE ),
			array(),
			OLYMPUSGUARD_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}
);
add_action( 'init', array( Forms::class, 'register' ), 20 );
register_deactivation_hook(
	__FILE__,
	static function (): void {
		delete_option( 'olympusguard_grant_epoch' );
	}
);

if ( is_admin() ) {
	require_once __DIR__ . '/includes/class-admin.php';
	Admin::register();
}
