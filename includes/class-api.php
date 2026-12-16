<?php
/**
 * Admin-only settings endpoints. Verification grants expire independently of REST nonces.
 *
 * @package OlympusGuard
 */

declare(strict_types=1);

namespace OlympusGuard;

use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

/**
 * OlympusGuard Api component.
 */
final class Api {
	/**
	 * Register WordPress hooks for this component.
	 *
	 * @return void
	 */
	public static function register(): void {
		foreach ( array(
			'verify-keys' => 'verify',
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
	 * Check administrative privileges and the REST nonce.
	 *
	 * @param WP_REST_Request $request Incoming REST request.
	 * @return bool
	 */
	public static function allowed( WP_REST_Request $request ): bool {
		if ( ! current_user_can( 'manage_options' ) || ! wp_verify_nonce( (string) $request->get_header( 'X-WP-Nonce' ), 'wp_rest' ) ) {
			return false;
		}
		return true;
	}

	/**
	 * Build the invalid settings response.
	 *
	 * @return \WP_Error
	 */
	private static function invalid(): \WP_Error {
		return new \WP_Error( 'olympusguard_invalid', __( 'Check the settings and verify any changed keys before saving.', 'olympusguard' ), array( 'status' => 400 ) );
	}

	/**
	 * Resolve submitted keys without exposing an existing secret.
	 *
	 * @param array $input Submitted JSON fields.
	 * @return array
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
	 * Bind each verification grant to a user and the current activation.
	 *
	 * @param string $grant Single-use setup grant.
	 * @return string
	 */
	private static function grant_key( string $grant ): string {
		$epoch = get_option( 'olympusguard_grant_epoch' );
		if ( ! $epoch ) {
			add_option( 'olympusguard_grant_epoch', wp_generate_uuid4(), '', false );
			$epoch = get_option( 'olympusguard_grant_epoch' );
		}
		return $epoch ? 'olympusguard_grant_' . hash( 'sha256', $epoch . ':' . get_current_user_id() . ':' . $grant ) : '';
	}

	/**
	 * Validate the challenge and issue a short-lived setup grant.
	 *
	 * @param WP_REST_Request $request Incoming REST request.
	 * @return array|\WP_Error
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
	 * Validate and persist the fields owned by one settings card.
	 *
	 * @param WP_REST_Request $request Incoming REST request.
	 * @return array|\WP_Error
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
			'data' => array( 'remove' ),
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
				default => is_bool( $value ),
			};
			if ( ! $valid ) {
				return self::invalid();
			}
			if ( true === $value && ! $settings[ $field ] && 'remove' !== $field && ( ! Config::ready() || Config::disabled() || ( 'cf7' === $field && Config::conflict() ) ) ) {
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
			$stored = is_bool( $value ) ? (string) (int) $value : $value;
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
			if ( ! Config::save_keys( $keys ) ) {
				return new \WP_Error( 'olympusguard_write', __( 'WordPress could not save the verified keys. Please try again.', 'olympusguard' ), array( 'status' => 503 ) );
			}
			delete_transient( $slot );
		}
		return array(
			'saved'    => true,
			'settings' => $changes,
		);
	}
}
