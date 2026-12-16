<?php
/**
 * Per-site configuration and credential identity.
 *
 * @package OlympusGuard
 */

declare(strict_types=1);

namespace OlympusGuard;

use OlympusGuard\Integrations\Contact_Form_7;

defined( 'ABSPATH' ) || exit;

/**
 * OlympusGuard Config component.
 */
final class Config {
	public const FORM_SETTINGS = array( 'login', 'registration', 'lost_password', 'comments', 'post_password', 'skip_logged_in' );
	public const DEFAULTS      = array(
		'login'          => false,
		'registration'   => false,
		'lost_password'  => false,
		'comments'       => false,
		'post_password'  => false,
		'skip_logged_in' => false,
		'cf7'            => false,
		'remove'         => false,
		'theme'          => 'auto',
		'size'           => 'flexible',
		'language'       => 'auto',
		'message'        => '',
	);

	/**
	 * List supported Turnstile languages.
	 *
	 * @return array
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
	 * Copy legacy options without replacing current settings.
	 *
	 * @return bool
	 */
	private static function migrate(): bool {
		if ( (int) get_option( 'olympusguard_schema' ) >= 1 ) {
			return true;
		}
		$legacy = (array) get_option( 'olympusguard_settings', array() );
		foreach ( array_intersect_key( $legacy, self::DEFAULTS ) as $name => $value ) {
			$option = 'olympusguard_setting_' . $name;
			if ( null === get_option( $option, null ) ) {
				$value = is_bool( self::DEFAULTS[ $name ] ) ? (string) (int) (bool) $value : $value;
				if ( ! add_option( $option, $value, '', false ) && null === get_option( $option, null ) ) {
					return false;
				}
			}
		}
		$record      = (array) get_option( 'olympusguard_key_pair', array() );
		$credentials = get_option( 'olympusguard_credentials' );
		$verified    = get_option( 'olympusguard_verified' );
		if ( ! self::managed() && is_array( $credentials ) && ! isset( $record['keys'] ) ) {
			$record['keys'] = $credentials;
		}
		$field = self::managed() ? 'managed' : 'stored';
		if ( is_string( $verified ) && ! isset( $record[ $field ] ) ) {
			$record[ $field ] = $verified;
		}
		if ( $record && get_option( 'olympusguard_key_pair' ) !== $record ) {
			update_option( 'olympusguard_key_pair', $record, false );
			if ( get_option( 'olympusguard_key_pair' ) !== $record ) {
				return false;
			}
		}
		// Managed installations retain their fallback credentials until explicit key save.
		if ( ! self::managed() && ( $record['keys'] ?? null ) === $credentials ) {
			delete_option( 'olympusguard_credentials' );
		}
		if ( ! self::managed() && ( $record[ $field ] ?? null ) === $verified ) {
			delete_option( 'olympusguard_verified' );
		}
		delete_option( 'olympusguard_settings' );
		update_option( 'olympusguard_schema', '1', true );
		return true;
	}

	/**
	 * Settings indexed by blog ID for this request.
	 *
	 * @var array
	 */
	private static array $cache = array();

	/**
	 * Discard cached settings when plugin options change.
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
	 * Read and validate settings for the current site.
	 *
	 * @return array
	 */
	public static function settings(): array {
		$blog = get_current_blog_id();
		if ( isset( self::$cache[ $blog ] ) ) {
			return self::$cache[ $blog ];
		}
		$legacy   = self::migrate() ? array() : (array) get_option( 'olympusguard_settings', array() );
		$settings = array();
		wp_prime_option_caches( array_map( static fn( $name ): string => 'olympusguard_setting_' . $name, array_keys( self::DEFAULTS ) ) );
		foreach ( self::DEFAULTS as $name => $default ) {
			$value             = get_option( 'olympusguard_setting_' . $name, $legacy[ $name ] ?? $default );
			$settings[ $name ] = match ( $name ) {
				'theme' => in_array( $value, array( 'auto', 'light', 'dark' ), true ) ? $value : $default,
				'size' => in_array( $value, array( 'normal', 'compact', 'flexible' ), true ) ? $value : $default,
				'language' => is_string( $value ) && ( 'auto' === $value || isset( self::languages()[ $value ] ) ) ? $value : $default,
				'message' => is_string( $value ) ? $value : '',
				default => (bool) $value,
			};
		}
		self::$cache[ $blog ] = $settings;
		return $settings;
	}

	/**
	 * Check the emergency override.
	 *
	 * @return bool
	 */
	public static function disabled(): bool {
		return defined( 'OLYMPUSGUARD_DISABLE' ) && true === OLYMPUSGUARD_DISABLE;
	}

	/**
	 * Check whether constants control credentials.
	 *
	 * @return bool
	 */
	public static function managed(): bool {
		return defined( 'OLYMPUSGUARD_SITE_KEY' ) || defined( 'OLYMPUSGUARD_SECRET_KEY' );
	}

	/**
	 * Validate a credential before use.
	 *
	 * @param mixed $value Candidate credential.
	 * @return bool
	 */
	public static function valid( $value ): bool {
		return is_string( $value ) && 1 === preg_match( '/\A[a-zA-Z0-9_-]{1,256}\z/', $value );
	}

	/**
	 * Read a complete pair from one credential source.
	 *
	 * @return array
	 */
	public static function keys(): array {
		$migrated = self::migrate();
		$record   = get_option( 'olympusguard_key_pair', array() );
		$keys     = self::managed() ? array( defined( 'OLYMPUSGUARD_SITE_KEY' ) ? OLYMPUSGUARD_SITE_KEY : '', defined( 'OLYMPUSGUARD_SECRET_KEY' ) ? OLYMPUSGUARD_SECRET_KEY : '' ) : ( $record['keys'] ?? ( $migrated ? array() : get_option( 'olympusguard_credentials', array() ) ) );
		return array_map( static fn( $value ): string => self::valid( $value ) ? $value : '', array( $keys[0] ?? '', $keys[1] ?? '' ) );
	}

	/**
	 * Normalize a hostname for exact comparison.
	 *
	 * @param mixed $host Hostname to normalize.
	 * @return string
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
	 * Bind verification to stable site identity and credentials.
	 *
	 * @param array $keys Site key and secret pair.
	 * @return string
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
		$identity = apply_filters( 'olympusguard_site_identity', $identity );
		$payload  = wp_json_encode( array( get_current_blog_id(), $identity, self::managed(), $keys[0] ) );
		$previous = $cacheable ? $inputs : null;
		$digest   = 'v2:' . hash_hmac( 'sha256', $payload, $keys[1] );
		return $digest;
	}

	/**
	 * Authenticate a legacy proof across URL schemes.
	 *
	 * @param string $proof Stored verification digest.
	 * @param array  $keys Site key and secret pair.
	 * @return bool
	 */
	private static function legacy_match( string $proof, array $keys ): bool {
		if ( 1 !== preg_match( '/^[a-f0-9]{64}$/D', $proof ) ) {
			return false;
		}
		$pairs = array(
			array( home_url(), site_url() ),
			array( get_option( 'home' ), get_option( 'siteurl' ) ),
		);
		foreach ( $pairs as list( $home, $site ) ) {
			foreach ( array( 'http', 'https' ) as $a ) {
				foreach ( array( 'http', 'https' ) as $b ) {
					$data = array( get_current_blog_id(), set_url_scheme( $home, $a ), set_url_scheme( $site, $b ), self::managed(), $keys );
					if ( hash_equals( $proof, hash_hmac( 'sha256', wp_json_encode( $data ), wp_salt( 'auth' ) ) ) ) {
						return true;
					}
				}
			}
		}
		return false;
	}

	/**
	 * Check the saved proof and migrate authentic legacy records.
	 *
	 * @return bool
	 */
	public static function ready(): bool {
		$keys = self::keys();
		if ( in_array( '', $keys, true ) ) {
			return false;
		}
		$record  = get_option( 'olympusguard_key_pair', array() );
		$field   = self::managed() ? 'managed' : 'stored';
		$proof   = $record[ $field ] ?? ( self::migrate() ? '' : get_option( 'olympusguard_verified', '' ) );
		$current = self::fingerprint( $keys );
		if ( ! is_string( $proof ) ) {
			return false;
		}
		if ( hash_equals( $current, $proof ) ) {
			return true;
		}
		if ( ! self::legacy_match( $proof, $keys ) ) {
			return false;
		}
		$record[ $field ] = $current;
		update_option( 'olympusguard_key_pair', $record, false );
		// An authenticated legacy proof remains usable if persistence temporarily fails.
		return true;
	}

	/**
	 * Store verified keys before retiring legacy credentials.
	 *
	 * @param array $keys Site key and secret pair.
	 * @return bool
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
	 * Return the public service interruption message.
	 *
	 * @return string
	 */
	public static function unavailable_message(): string {
		return __( 'Verification is temporarily unavailable. Please try again later.', 'olympusguard' );
	}

	/**
	 * Resolve the public verification message.
	 *
	 * @return string
	 */
	public static function message(): string {
		$message = self::settings()['message'];
		return '' !== $message ? $message : self::default_message();
	}

	/**
	 * Return the translated default verification message.
	 *
	 * @return string
	 */
	public static function default_message(): string {
		return __( 'Please complete the verification and try again.', 'olympusguard' );
	}

	/**
	 * Explain why Contact Form 7 integration is unavailable.
	 *
	 * @return string
	 */
	public static function conflict(): string {
		return Contact_Form_7::conflict();
	}
}
