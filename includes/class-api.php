<?php
/**
 * Admin-only settings endpoints. Verification grants expire independently of REST nonces.
 *
 * @since 1.0.0
 * @package OlympusGuard
 */

declare(strict_types=1);

namespace OlympusGuard;

use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

/**
 * Handles administrator requests to verify credentials and save settings.
 *
 * @since 1.0.0
 */
final class Api {
	/**
	 * Registers the administrator REST routes.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public static function register(): void {
		foreach ( array(
			'verify-keys' => 'verify',
			'reveal'      => 'reveal',
			'settings'    => 'save',
		) as $route => $callback ) {
			register_rest_route(
				'olympusguard/v1',
				'/' . $route,
				array(
					'methods'             => 'POST',
					'permission_callback' => array( self::class, 'allowed' ),
					'callback'            => array( self::class, $callback ),
				)
			);
		}
	}

	/**
	 * Checks administrative privileges and the REST nonce.
	 *
	 * @since 1.0.0
	 *
	 * @param WP_REST_Request $request Incoming REST request.
	 * @return bool Whether the user can manage options and supplied a valid REST nonce.
	 */
	public static function allowed( WP_REST_Request $request ): bool {
		if ( ! current_user_can( 'manage_options' ) || ! wp_verify_nonce( (string) $request->get_header( 'X-WP-Nonce' ), 'wp_rest' ) ) {
			return false;
		}
		return true;
	}

	/**
	 * Reveals only site-stored credentials on an explicit authenticated request.
	 *
	 * @since 1.0.0
	 *
	 * @return \WP_REST_Response|\WP_Error Uncached secret response or an error if disclosure is unavailable.
	 */
	public static function reveal(): \WP_REST_Response|\WP_Error {
		if ( Config::managed() || ! wp_get_session_token() ) {
			return self::invalid();
		}
		$response = new \WP_REST_Response( array( 'secret' => Config::keys()[1] ) );
		$response->header( 'Cache-Control', 'private, no-store' );
		return $response;
	}

	/**
	 * Builds the invalid settings response.
	 *
	 * @since 1.0.0
	 *
	 * @return \WP_Error Invalid settings error with HTTP status 400.
	 */
	private static function invalid(): \WP_Error {
		return new \WP_Error( 'olympusguard_invalid', __( 'Check the settings and verify any changed keys before saving.', 'olympusguard' ), array( 'status' => 400 ) );
	}

	/**
	 * Resolves submitted keys without exposing an existing secret.
	 *
	 * @since 1.0.0
	 *
	 * @param array $input Submitted JSON fields.
	 * @return array Site key and secret, in that order.
	 */
	private static function candidate( array $input ): array {
		$current = Config::keys();
		if ( Config::managed() ) {
			return $current;
		}
		$secret = $input['secret'] ?? '';
		return array( $input['site'] ?? '', '' === $secret ? $current[1] : $secret );
	}

	/**
	 * Binds a setup grant to the user, login session and activation epoch.
	 *
	 * @since 1.0.0
	 *
	 * @param string $grant Single-use setup grant.
	 * @return string Session-specific transient name, or an empty string if the epoch is unavailable.
	 */
	private static function grant_key( string $grant ): string {
		$epoch = get_option( 'olympusguard_grant_epoch' );
		if ( ! $epoch ) {
			add_option( 'olympusguard_grant_epoch', wp_generate_uuid4(), '', false );
			$epoch = get_option( 'olympusguard_grant_epoch' );
		}
		return $epoch ? 'olympusguard_grant_' . hash( 'sha256', $epoch . ':' . get_current_user_id() . ':' . wp_get_session_token() . ':' . $grant ) : '';
	}

	/**
	 * Validates the challenge and issue a short-lived setup grant.
	 *
	 * @since 1.0.0
	 *
	 * @param WP_REST_Request $request Incoming REST request.
	 * @return array|\WP_Error Single-use setup grant or a verification error.
	 */
	public static function verify( WP_REST_Request $request ): array|\WP_Error {
		$input = (array) $request->get_json_params();
		$keys  = self::candidate( $input );
		if ( Config::disabled() ) {
			return self::invalid();
		}
		if ( ! Config::valid( $keys[0] ) ) {
			return new \WP_Error( 'olympusguard_site', __( 'Wrong keys. Try again.', 'olympusguard' ), array( 'status' => 400 ) );
		}
		if ( ! Config::valid( $keys[1] ) ) {
			return Turnstile::invalid_secret();
		}
		$result = Turnstile::verify( $keys, $input['token'] ?? '', 'olympusguard_setup' );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		$grant = wp_generate_password( 40, false );
		$slot  = self::grant_key( $grant );
		if ( ! $slot || ! set_transient( $slot, hash( 'sha256', $grant . Config::fingerprint( $keys ) ), 300 ) ) {
			return new \WP_Error( 'olympusguard_grant', __( 'WordPress could not store the verification. Please try again.', 'olympusguard' ), array( 'status' => 503 ) );
		}
		return array( 'grant' => $grant );
	}

	/**
	 * Validates and persist the fields owned by one settings card.
	 *
	 * @since 1.0.0
	 *
	 * @param WP_REST_Request $request Incoming REST request.
	 * @return array|\WP_Error Saved settings or a validation or storage error.
	 */
	public static function save( WP_REST_Request $request ): array|\WP_Error {
		$input    = (array) $request->get_json_params();
		$settings = Config::settings();
		$changes  = array();
		$page     = $input['page'] ?? '';
		$fields   = match ( $page ) {
			'general' => array( 'site', 'secret' ),
			'forms' => Config::FORM_SETTINGS,
			'integrations' => array( 'cf7' ),
			'appearance' => array( 'theme', 'size', 'language' ),
			'message' => array( 'message' ),
			'data' => array( 'rate_per_minute', 'remove' ),
			default => null,
		};
		if ( null === $fields || array_diff( array_keys( $input ), $fields, array( 'page', 'grant' ) ) ) {
			return self::invalid();
		}
		if ( 'general' === $page ) {
			if ( ! array_key_exists( 'site', $input ) ) {
				return self::invalid();
			}
			$fields = array();
		}
		foreach ( array_intersect_key( $input, array_flip( $fields ) ) as $field => $value ) {
			$valid = match ( $field ) {
				'theme' => in_array( $value, array( 'auto', 'dark', 'light' ), true ),
				'size' => in_array( $value, array( 'normal', 'compact', 'flexible' ), true ),
				'language' => is_string( $value ) && isset( Config::languages()[ $value ] ),
				'message' => is_string( $value ) && strlen( $value ) <= 1000 && 1 === preg_match( '/\A.{0,250}\z/us', $value ),
				'rate_per_minute' => is_int( $value ) && $value >= 0,
				default => is_bool( $value ),
			};
			if ( ! $valid ) {
				return self::invalid();
			}
			if ( true === $value && ! $settings[ $field ] && 'data' !== $page && ( ! Config::ready() || Config::disabled() || ( 'cf7' === $field && Config::conflict() ) ) ) {
				return self::invalid();
			}
			$changes[ $field ] = 'message' === $field ? sanitize_text_field( $value ) : $value;
		}
		$keys = null;
		if ( 'general' === $page && array_key_exists( 'site', $input ) ) {
			$keys  = self::candidate( $input );
			$grant = $input['grant'] ?? '';
			if ( ! is_string( $grant ) || 40 !== strlen( $grant ) ) {
				return self::invalid();
			}
			$slot  = self::grant_key( $grant );
			$proof = $slot ? get_transient( $slot ) : false;
			if ( Config::disabled() || ! is_string( $proof ) || ! Config::valid( $keys[0] ) || ! Config::valid( $keys[1] ) ||
				! hash_equals( $proof, hash( 'sha256', $grant . Config::fingerprint( $keys ) ) ) ) {
				return self::invalid();
			}
		}
		$previous = array();
		foreach ( $changes as $field => $value ) {
			$option = 'olympusguard_setting_' . $field;
			$stored = is_bool( $value ) ? (string) (int) $value : (string) $value;
			$old    = get_option( $option, null );
			if ( $old === $stored ) {
				continue;
			}
			if ( ! update_option( $option, $stored, false ) && get_option( $option ) !== $stored ) {
				// Best effort rollback. Avoid overwriting unrelated concurrent edits.
				foreach ( $previous as $name => list( $before, $after ) ) {
					if ( get_option( $name ) === $after ) {
						if ( null === $before ) {
							delete_option( $name );
						} else {
							update_option( $name, $before, false );
						}
					}
				}
				return new \WP_Error( 'olympusguard_write', __( 'WordPress could not save all changes. Please try again.', 'olympusguard' ), array( 'status' => 503 ) );
			}
			$previous[ $option ] = array( $old, $stored );
		}
		if ( null !== $keys ) {
			// Only the request that successfully claims the transient may save.
			if ( ! delete_transient( $slot ) ) {
				return self::invalid();
			}
			if ( ! Config::save_keys( $keys ) ) {
				return new \WP_Error( 'olympusguard_write', __( 'WordPress could not save the verified keys. Please try again.', 'olympusguard' ), array( 'status' => 503 ) );
			}
		}
		return array(
			'saved'     => true,
			'test_mode' => null !== $keys && Turnstile::is_test_site_key( $keys[0] ),
			'settings'  => $changes,
		);
	}
}
