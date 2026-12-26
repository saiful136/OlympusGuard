<?php
/**
 * Per-site configuration and credential identity.
 *
 * @since 1.0.0
 * @package OlympusGuard
 */

declare(strict_types=1);

namespace OlympusGuard;

use OlympusGuard\Integrations\Contact_Form_7;

defined( 'ABSPATH' ) || exit;

/**
 * Resolves site settings, credentials and verification status.
 *
 * @since 1.0.0
 */
final class Config {
	/**
	 * Lists the form switches and site defaults. A zero rate allows unlimited attempts.
	 *
	 * @since 1.0.0
	 * @var array
	 */
	public const FORM_SETTINGS = array( 'login', 'registration', 'lost_password', 'comments', 'post_password', 'skip_logged_in' );
	public const DEFAULTS      = array(
		'login'           => false,
		'registration'    => false,
		'lost_password'   => false,
		'comments'        => false,
		'post_password'   => false,
		'skip_logged_in'  => false,
		'cf7'             => false,
		'rate_per_minute' => 0,
		'remove'          => false,
		'theme'           => 'auto',
		'size'            => 'flexible',
		'language'        => 'auto',
		'message'         => '',
	);

	/**
	 * Lists supported Turnstile languages.
	 *
	 * @since 1.0.0
	 *
	 * @return array Language codes mapped to display labels.
	 */
	public static function languages(): array {
		return array(
			'auto'  => __( 'Automatic (visitor’s browser)', 'olympusguard' ),
			'ar'    => 'العربية',
			'bg'    => 'Български',
			'zh-cn' => '简体中文',
			'zh-tw' => '繁體中文',
			'hr'    => 'Hrvatski',
			'cs'    => 'Čeština',
			'da'    => 'Dansk',
			'nl'    => 'Nederlands',
			'en'    => 'English',
			'fa'    => 'فارسی',
			'fi'    => 'Suomi',
			'fr'    => 'Français',
			'de'    => 'Deutsch',
			'el'    => 'Ελληνικά',
			'he'    => 'עברית',
			'hi'    => 'हिन्दी',
			'hu'    => 'Magyar',
			'id'    => 'Bahasa Indonesia',
			'it'    => 'Italiano',
			'ja'    => '日本語',
			'tlh'   => 'tlhIngan Hol',
			'ko'    => '한국어',
			'lt'    => 'Lietuvių',
			'ms'    => 'Bahasa Melayu',
			'nb'    => 'Norsk bokmål',
			'pl'    => 'Polski',
			'pt-br' => 'Português (Brasil)',
			'ro'    => 'Română',
			'ru'    => 'Русский',
			'sr'    => 'Српски',
			'sk'    => 'Slovenčina',
			'sl'    => 'Slovenščina',
			'es'    => 'Español',
			'sw'    => 'Kiswahili',
			'sv'    => 'Svenska',
			'tl'    => 'Tagalog',
			'th'    => 'ไทย',
			'tr'    => 'Türkçe',
			'uk'    => 'Українська',
			'vi'    => 'Tiếng Việt',
		);
	}

	/**
	 * Settings indexed by blog ID for this request.
	 *
	 * @since 1.0.0
	 *
	 * @var array
	 */
	private static array $cache = array();

	/**
	 * Discards cached settings when plugin options change.
	 *
	 * @since 1.0.0
	 *
	 * @param string $option Changed option name.
	 * @return void
	 */
	public static function invalidate( string $option ): void {
		if ( str_starts_with( $option, 'olympusguard_' ) ) {
			unset( self::$cache[ get_current_blog_id() ] );
		}
	}

	/**
	 * Reads and validate settings for the current site.
	 *
	 * @since 1.0.0
	 *
	 * @return array Validated settings keyed by option name.
	 */
	public static function settings(): array {
		$blog = get_current_blog_id();
		if ( isset( self::$cache[ $blog ] ) ) {
			return self::$cache[ $blog ];
		}
		$settings = array();
		wp_prime_option_caches( array_map( static fn( $name ): string => 'olympusguard_setting_' . $name, array_keys( self::DEFAULTS ) ) );
		foreach ( self::DEFAULTS as $name => $default ) {
			// Read the earlier switch and count until the single limit is saved.
			if ( 'rate_per_minute' === $name && null === get_option( 'olympusguard_setting_rate_per_minute', null ) ) {
				$default = get_option( 'olympusguard_setting_rate_enabled' ) ? get_option( 'olympusguard_setting_rate_attempts', 10 ) : 0;
			}
			$value             = get_option( 'olympusguard_setting_' . $name, $default );
			$settings[ $name ] = match ( $name ) {
				'theme' => in_array( $value, array( 'auto', 'light', 'dark' ), true ) ? $value : $default,
				'size' => in_array( $value, array( 'normal', 'compact', 'flexible' ), true ) ? $value : $default,
				'language' => is_string( $value ) && ( 'auto' === $value || isset( self::languages()[ $value ] ) ) ? $value : $default,
				'message' => is_string( $value ) ? $value : '',
				'rate_per_minute' => max( 0, (int) $value ),
				default => (bool) $value,
			};
		}
		self::$cache[ $blog ] = $settings;
		return $settings;
	}

	/**
	 * Checks the emergency override.
	 *
	 * @since 1.0.0
	 *
	 * @return bool Whether the emergency override is active.
	 */
	public static function disabled(): bool {
		return defined( 'OLYMPUSGUARD_DISABLE' ) && true === OLYMPUSGUARD_DISABLE;
	}

	/**
	 * Checks whether constants control credentials.
	 *
	 * @since 1.0.0
	 *
	 * @return bool Whether either credential constant is defined.
	 */
	public static function managed(): bool {
		return defined( 'OLYMPUSGUARD_SITE_KEY' ) || defined( 'OLYMPUSGUARD_SECRET_KEY' );
	}

	/**
	 * Validates a credential before use.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $value Candidate credential.
	 * @return bool Whether the credential has a valid format.
	 */
	public static function valid( $value ): bool {
		return is_string( $value ) && 1 === preg_match( '/\A[a-zA-Z0-9_-]{1,256}\z/', $value );
	}

	/**
	 * Reads a complete pair from one credential source.
	 *
	 * @since 1.0.0
	 *
	 * @return array Site key and secret in order, with invalid values replaced by empty strings.
	 */
	public static function keys(): array {
		$record = get_option( 'olympusguard_key_pair', array() );
		$keys   = self::managed() ? array( defined( 'OLYMPUSGUARD_SITE_KEY' ) ? OLYMPUSGUARD_SITE_KEY : '', defined( 'OLYMPUSGUARD_SECRET_KEY' ) ? OLYMPUSGUARD_SECRET_KEY : '' ) : ( $record['keys'] ?? array() );
		return array_map( static fn( $value ): string => self::valid( $value ) ? $value : '', array( $keys[0] ?? '', $keys[1] ?? '' ) );
	}

	/**
	 * Normalizes a hostname for exact comparison.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $host Hostname to normalize.
	 * @return string Normalized hostname or an empty string.
	 */
	public static function hostname( $host ): string {
		if ( ! is_string( $host ) || '' === $host ) {
			return '';
		}
		$host = strtolower( rtrim( $host, '.' ) );
		if ( function_exists( 'idn_to_ascii' ) && preg_match( '/[^\x00-\x7F]/', $host ) ) {
			$host = (string) idn_to_ascii( $host, IDNA_NONTRANSITIONAL_TO_ASCII );
		}
		return $host;
	}

	/**
	 * Binds verification to stable site identity and credentials.
	 *
	 * @since 1.0.0
	 *
	 * @param array $keys Site key and secret pair.
	 * @return string Versioned verification digest.
	 */
	public static function fingerprint( array $keys ): string {
		static $previous = null;
		static $digest   = '';
		$urls            = array(
			'home'    => get_option( 'home' ),
			'siteurl' => get_option( 'siteurl' ),
		);
		$inputs          = array( get_current_blog_id(), self::managed(), $keys, $urls );
		$cacheable       = ! has_filter( 'olympusguard_site_identity' );
		if ( $cacheable && $previous === $inputs ) {
			return $digest;
		}
		$identity = array();
		foreach ( $urls as $name => $raw ) {
			$url               = wp_parse_url( (string) $raw );
			$identity[ $name ] = array( self::hostname( $url['host'] ?? '' ), $url['port'] ?? null, rtrim( $url['path'] ?? '', '/' ) );
		}
		/**
		 * Filters the site identity used to bind verification to a site.
		 *
		 * @since 1.0.0
		 *
		 * @param array $identity Host, port and path for each of the home and site URLs.
		 */
		$identity = apply_filters( 'olympusguard_site_identity', $identity );
		$payload  = wp_json_encode( array( get_current_blog_id(), $identity, self::managed(), $keys[0] ) );
		$previous = $cacheable ? $inputs : null;
		$digest   = 'v2:' . hash_hmac( 'sha256', $payload, $keys[1] );
		return $digest;
	}

	/**
	 * Checks the saved proof against the active credential source.
	 *
	 * @since 1.0.0
	 *
	 * @return bool Whether the current keys match the saved proof.
	 */
	public static function ready(): bool {
		$keys   = self::keys();
		$record = get_option( 'olympusguard_key_pair', array() );
		$proof  = $record[ self::managed() ? 'managed' : 'stored' ] ?? '';
		return ! in_array( '', $keys, true ) && is_string( $proof ) && hash_equals( self::fingerprint( $keys ), $proof );
	}

	/**
	 * Stores verified keys before retiring legacy credentials.
	 *
	 * @since 1.0.0
	 *
	 * @param array $keys Site key and secret pair.
	 * @return bool Whether WordPress stored the verified key record.
	 */
	public static function save_keys( array $keys ): bool {
		$record = self::managed()
			? array( 'managed' => self::fingerprint( $keys ) )
			: array(
				'keys'   => $keys,
				'stored' => self::fingerprint( $keys ),
			);
		update_option( 'olympusguard_key_pair', $record, false );
		if ( get_option( 'olympusguard_key_pair' ) !== $record ) {
			return false;
		}
		delete_option( 'olympusguard_credentials' );
		delete_option( 'olympusguard_verified' );
		return true;
	}

	/**
	 * Returns the public service interruption message.
	 *
	 * @since 1.0.0
	 *
	 * @return string Translated service interruption message.
	 */
	public static function unavailable_message(): string {
		return __( 'Verification is temporarily unavailable. Please try again later.', 'olympusguard' );
	}

	/**
	 * Resolves the public verification message.
	 *
	 * @since 1.0.0
	 *
	 * @return string Message to display when verification fails.
	 */
	public static function message(): string {
		$message = self::settings()['message'];
		return '' !== $message ? $message : self::default_message();
	}

	/**
	 * Returns the translated default verification message.
	 *
	 * @since 1.0.0
	 *
	 * @return string Translated verification failure message.
	 */
	public static function default_message(): string {
		return __( 'Please complete the verification and try again.', 'olympusguard' );
	}

	/**
	 * Explains why Contact Form 7 integration is unavailable.
	 *
	 * @since 1.0.0
	 *
	 * @return string Reason the integration is unavailable, or an empty string if available.
	 */
	public static function conflict(): string {
		return Contact_Form_7::conflict();
	}
}
