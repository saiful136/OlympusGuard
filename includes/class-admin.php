<?php
/**
 * Dashboard menu and page-scoped resources.
 *
 * @since 1.0.0
 * @package OlympusGuard
 */

declare(strict_types=1);

namespace OlympusGuard;

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/class-view.php';

/**
 * Registers the settings screen, privacy guidance and administrator notices.
 *
 * @since 1.0.0
 */
final class Admin {
	/**
	 * Registers the settings menu and administrator hooks.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public static function register(): void {
		add_action(
			'admin_menu',
			static function (): void {
				$icon = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="20" height="20"><path fill="black" fill-rule="evenodd" d="M11.8 1.02L12.13 1.01 12.43 1.1 14.41 2.44 16.65 3.52 18.28 4.11 20.88 4.9 21.19 5.11 21.45 5.44 21.64 6.15 21.61 9.47 21.34 11.92 21.04 13.25 20.67 14.44 20.17 15.64 19.65 16.64 18.95 17.72 18.25 18.6 16.47 20.33 14.22 21.92 12.65 22.77 12.04 22.98 11.59 22.88 10.07 22.09 7.92 20.66 6.06 18.96 4.72 17.24 3.72 15.44 2.97 13.36 2.54 11.19 2.36 8.45 2.39 5.93 2.57 5.43 2.9 5.06 3.36 4.81 6.35 3.92 8.07 3.22 9.72 2.37 11.44 1.19ZM10.65 6.44L3.68 15.06 8.46 11.44 9.11 11.92 10.7 10 13.87 12.76 15.58 11.24 20.35 14.68 15.87 8.91 15.78 8.93 14.02 10.89Z"/></svg>';
				// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- WordPress accepts the inline menu SVG as a base64 data URI.
				$hook = add_menu_page( 'OlympusGuard', 'OlympusGuard', 'manage_options', 'olympusguard', array( self::class, 'render' ), 'data:image/svg+xml;base64,' . base64_encode( $icon ), 26 );
				add_action( 'load-' . $hook, array( self::class, 'assets' ) );
			}
		);
		add_filter(
			'plugin_action_links_' . plugin_basename( OLYMPUSGUARD_FILE ),
			static function ( $links ): array {
				if ( current_user_can( 'manage_options' ) ) {
					array_unshift( $links, '<a href="' . esc_url( View::url() ) . '">' . esc_html__( 'Settings', 'olympusguard' ) . '</a>' );
				}
				return $links;
			}
		);
		add_action(
			'admin_init',
			static function (): void {
				if ( function_exists( 'wp_add_privacy_policy_content' ) ) {
					/* translators: %s: Link to the Cloudflare privacy policy. */
					$policy = __( 'Protected forms load Cloudflare Turnstile. Cloudflare processes network and browser information, including IP addresses, to detect automated activity. Our server sends the challenge token to Cloudflare for validation. OlympusGuard does not retain these tokens. If a developer enables request limiting, a keyed identifier derived from the visitor IP address is cached for one minute. See the %s.', 'olympusguard' );
					// phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- A privacy policy hyperlink loads only when clicked.
					$link = '<a href="https://www.cloudflare.com/privacypolicy/">' . esc_html__( 'Cloudflare privacy policy', 'olympusguard' ) . '</a>';
					wp_add_privacy_policy_content( 'OlympusGuard', wp_kses_post( sprintf( $policy, $link ) ) );
				}
			}
		);
		add_action( 'admin_notices', array( self::class, 'protection_notice' ) );
	}

	/**
	 * Warns administrators when enabled forms cannot verify submissions.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public static function protection_notice(): void {
		if ( ! current_user_can( 'manage_options' ) || Config::disabled() || Config::ready() || ! array_intersect_key( array_filter( Config::settings() ), array_flip( array( 'login', 'registration', 'lost_password', 'comments', 'post_password', 'cf7' ) ) ) ) {
			return;
		}
		echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'OlympusGuard is blocking enabled forms because its key verification is no longer valid.', 'olympusguard' ) . ' <a href="' . esc_url( View::url() ) . '">' . esc_html__( 'Verify and save your Turnstile keys', 'olympusguard' ) . '</a></p></div>';
	}

	/**
	 * Loads assets and localize messages for the settings screen.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public static function assets(): void {
		wp_enqueue_style( 'olympusguard-admin', plugins_url( 'assets/css/admin.css', OLYMPUSGUARD_FILE ), array(), (string) filemtime( dirname( OLYMPUSGUARD_FILE ) . '/assets/css/admin.css' ) );
		wp_enqueue_script( 'olympusguard-admin', plugins_url( 'assets/js/admin.js', OLYMPUSGUARD_FILE ), array( 'olympusguard-turnstile' ), (string) filemtime( dirname( OLYMPUSGUARD_FILE ) . '/assets/js/admin.js' ), true );
		wp_localize_script(
			'olympusguard-admin',
			'OlympusGuard',
			array(
				'verify'           => wp_make_link_relative( rest_url( 'olympusguard/v1/verify-keys' ) ),
				'save'             => wp_make_link_relative( rest_url( 'olympusguard/v1/settings' ) ),
				'nonce'            => wp_create_nonce( 'wp_rest' ),
				'verifying'        => __( 'Verifying keys…', 'olympusguard' ),
				'challengeTimeout' => __( 'The Turnstile challenge timed out. Select Verify Keys to try again.', 'olympusguard' ),
				'pending'          => __( 'Keys verified. Save changes to apply them.', 'olympusguard' ),
				'verified'         => __( 'Keys successfully verified.', 'olympusguard' ),
				'changed'          => __( 'Keys changed. Verify again before saving.', 'olympusguard' ),
				'expired'          => __( 'Verification expired. Verify again.', 'olympusguard' ),
				'failed'           => __( 'Could not complete the request. Check your connection and try again.', 'olympusguard' ),
				'widgetError'      => __( 'Turnstile could not load. Check your internet connection and try again.', 'olympusguard' ),
				'domainError'      => __( 'Domain mismatch. Check your WordPress and Turnstile settings.', 'olympusguard' ),
				'wrongKeys'        => __( 'Wrong keys. Try again.', 'olympusguard' ),
				'challengeError'   => __( 'Could not verify the keys. Try again.', 'olympusguard' ),
				'previewError'     => __( 'The Cloudflare preview could not load. You can still change and save your widget settings.', 'olympusguard' ),
				'saved'            => __( 'Changes saved.', 'olympusguard' ),
				'messageSaved'     => __( 'Error message saved.', 'olympusguard' ),
				'saving'           => __( 'Saving...', 'olympusguard' ),
				'copy'             => __( 'Copied', 'olympusguard' ),
				'reveal'           => wp_make_link_relative( rest_url( 'olympusguard/v1/reveal' ) ),
				'manual'           => __( 'Select and copy the code manually.', 'olympusguard' ),
			)
		);
	}

	/**
	 * Prepares the active settings tab and render the template.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public static function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Access denied.', 'olympusguard' ) );
		}
		$olympusguard_tabs = array(
			'general'      => __( 'General', 'olympusguard' ),
			'appearance'   => __( 'Appearance', 'olympusguard' ),
			'forms'        => __( 'WordPress Forms', 'olympusguard' ),
			'integrations' => __( 'Integrations', 'olympusguard' ),
			'data'         => __( 'Advanced', 'olympusguard' ),
			'help'         => __( 'Help & Support', 'olympusguard' ),
		);
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- This allowlisted parameter selects a read-only settings view.
		$olympusguard_tab      = isset( $_GET['tab'] ) && is_string( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'general';
		$olympusguard_tab      = isset( $olympusguard_tabs[ $olympusguard_tab ] ) ? $olympusguard_tab : 'general';
		$olympusguard_settings = Config::settings();
		$olympusguard_ready    = Config::ready();
		$olympusguard_locked   = ! $olympusguard_ready || Config::disabled();
		$olympusguard_managed  = Config::managed();
		$olympusguard_site     = Config::keys()[0];
		// phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- Link to the Cloudflare dashboard for creating Turnstile credentials.
		$olympusguard_cloud = 'https://dash.cloudflare.com/?to=/:account/turnstile';
		require __DIR__ . '/screen.php';
	}
}
