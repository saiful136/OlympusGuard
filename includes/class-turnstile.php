<?php
/**
 * Shared Siteverify client. No token or response is persisted.
 *
 * @since 1.0.0
 * @package OlympusGuard
 */

declare(strict_types=1);

namespace OlympusGuard;

defined( 'ABSPATH' ) || exit;

/**
 * Validates challenge responses through Cloudflare Siteverify.
 *
 * @since 1.0.0
 */
final class Turnstile {
	/**
	 * Returns the invalid credential response.
	 *
	 * @since 1.0.0
	 *
	 * @return \WP_Error Invalid secret error with HTTP status 400.
	 */
	public static function invalid_secret(): \WP_Error {
		return new \WP_Error( 'olympusguard_secret', __( 'Wrong keys. Try again.', 'olympusguard' ), array( 'status' => 400 ) );
	}

	/**
	 * Checks the token, hostname and action with Cloudflare.
	 *
	 * @since 1.0.0
	 *
	 * @param array  $keys Site key and secret pair.
	 * @param mixed  $token Submitted challenge response.
	 * @param string $action Expected widget action.
	 * @return bool|\WP_Error True on success or an error describing the failure.
	 */
	public static function verify( array $keys, $token, string $action ): bool|\WP_Error {
		$failure = new \WP_Error( 'olympusguard_failed', __( 'Wrong keys. Try again.', 'olympusguard' ), array( 'status' => 400 ) );
		if ( ! is_string( $token ) || '' === $token || strlen( $token ) > 2048 || ! Config::valid( $keys[0] ) || ! Config::valid( $keys[1] ) ) {
			return $failure;
		}
		// Never allow the public Cloudflare testing credentials on production sites.
		$test_site   = in_array(
			$keys[0],
			array( '1x00000000000000000000AA', '2x00000000000000000000AB', '1x00000000000000000000BB', '2x00000000000000000000BB', '3x00000000000000000000FF' ),
			true
		);
		$test_secret = in_array(
			$keys[1],
			array( '1x0000000000000000000000000000000AA', '2x0000000000000000000000000000000AA', '3x0000000000000000000000000000000AA' ),
			true
		);
		if ( $test_site !== $test_secret ) {
			return $failure;
		}
		$dummy = $test_site && $test_secret;
		if ( $dummy && ! in_array( wp_get_environment_type(), array( 'local', 'development' ), true ) ) {
			return new \WP_Error( 'olympusguard_test', __( 'Test keys require a local or development environment.', 'olympusguard' ), array( 'status' => 400 ) );
		}
		if ( 'olympusguard_setup' !== $action && self::limited() ) {
			return new \WP_Error( 'olympusguard_limit', __( 'Too many verification requests. Please try again shortly.', 'olympusguard' ), array( 'status' => 429 ) );
		}
		$response   = wp_remote_post(
			'https://challenges.cloudflare.com/turnstile/v0/siteverify', // phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- Cloudflare Siteverify is the documented anti-spam service.
			array(
				/**
				 * Filters the Siteverify request timeout before it is limited to 1–30 seconds.
				 *
				 * @since 1.0.0
				 *
				 * @param int $timeout Timeout in seconds. Default 4.
				 */
				'timeout'             => max( 1, min( 30, (int) apply_filters( 'olympusguard_verify_timeout', 4 ) ) ),
				'redirection'         => 0,
				'limit_response_size' => 16384,
				'body'                => array(
					'secret'   => $keys[1],
					'response' => $token,
				),
			)
		);
		$connection = new \WP_Error( 'olympusguard_connection', __( 'Unable to connect to Cloudflare. Please try again.', 'olympusguard' ), array( 'status' => 503 ) );
		if ( is_wp_error( $response ) ) {
			return $connection;
		}
		$status = (int) wp_remote_retrieve_response_code( $response );
		$data   = json_decode( wp_remote_retrieve_body( $response ), true );
		$errors = (array) ( $data['error-codes'] ?? array() );
		if ( in_array( 'invalid-input-secret', $errors, true ) || in_array( 'missing-input-secret', $errors, true ) ) {
			return self::invalid_secret();
		}
		if ( 200 !== $status ) {
			return 400 === $status ? $failure : $connection;
		}
		if ( true !== ( $data['success'] ?? false ) ) {
			if ( in_array( 'timeout-or-duplicate', $errors, true ) ) {
				return new \WP_Error( 'olympusguard_expired', __( 'The challenge expired or was already used. Select Verify Keys to try again.', 'olympusguard' ), array( 'status' => 400 ) );
			}
			return $failure;
		}
		$host = Config::hostname( $data['hostname'] ?? '' );
		if ( $dummy ) {
			return 'example.com' === $host ? true : $failure;
		}
		$hosts = array( wp_parse_url( get_option( 'home' ), PHP_URL_HOST ), wp_parse_url( get_option( 'siteurl' ), PHP_URL_HOST ) );
		/**
		 * Filters the hostnames accepted in live Siteverify responses.
		 *
		 * @since 1.0.0
		 *
		 * @param string[] $hosts Allowed hostnames. Defaults to the home and site URL hosts.
		 */
		$hosts = array_map( array( Config::class, 'hostname' ), (array) apply_filters( 'olympusguard_allowed_hostnames', $hosts ) );
		if ( ! $host || ! in_array( $host, $hosts, true ) ) {
			return new \WP_Error( 'olympusguard_domain', __( 'Domain mismatch. Check your WordPress and Turnstile settings.', 'olympusguard' ), array( 'status' => 400 ) );
		}
		return ( $data['action'] ?? null ) === $action ? true : $failure;
	}
	/**
	 * Counts an eligible attempt unless the IP address has reached its limit.
	 *
	 * @since 1.0.0
	 *
	 * @return bool True if the address has reached its limit for this clock minute.
	 */
	private static function limited(): bool {
		/**
		 * Filters the number of verification attempts allowed per IP address per minute.
		 *
		 * @since 1.0.0
		 *
		 * @param int $limit Site limit across protected forms. Zero disables limiting.
		 */
		$settings = Config::settings();
		$limit    = (int) apply_filters( 'olympusguard_requests_per_minute', $settings['rate_per_minute'] );
		if ( $limit <= 0 ) {
			return false;
		}
		$address = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) );
		if ( ! filter_var( $address, FILTER_VALIDATE_IP ) ) {
			return false;
		}
		// A new clock minute starts a separate counter even if the previous transient still exists.
		$key   = 'olympusguard_rate_' . hash_hmac( 'sha256', $address . ':' . intdiv( time(), MINUTE_IN_SECONDS ), wp_salt() );
		$count = (int) get_transient( $key );
		if ( $count >= $limit ) {
			return true;
		}
		set_transient( $key, $count + 1, MINUTE_IN_SECONDS );
		return false;
	}
}
