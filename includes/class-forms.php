<?php
/**
 * Native form adapters and conditional browser assets.
 *
 * @since 1.0.0
 * @package OlympusGuard
 */

declare(strict_types=1);

namespace OlympusGuard;

use OlympusGuard\Integrations\Contact_Form_7;

defined( 'ABSPATH' ) || exit;

/**
 * Renders widgets and validates submissions on protected forms.
 *
 * @since 1.0.0
 */
final class Forms {
	/**
	 * Public service error for the latest verification attempt.
	 *
	 * @since 1.0.0
	 *
	 * @var string
	 */
	private static string $failure = '';

	/**
	 * Allows sites to narrow exemptions for signed-in visitors.
	 *
	 * @since 1.0.0
	 *
	 * @param string $form Form identifier.
	 * @return bool Whether the signed-in exemption applies.
	 */
	private static function skip( string $form ): bool {
		if ( ! Config::settings()['skip_logged_in'] || ! is_user_logged_in() ) {
			return false;
		}
		/**
		 * Filters the capability required for the signed-in exemption.
		 *
		 * @since 1.0.0
		 *
		 * @param string $capability Required capability. An empty string allows any signed-in user.
		 * @param string $form Form identifier.
		 */
		$capability = apply_filters( 'olympusguard_skip_capability', '', $form );
		if ( ! is_string( $capability ) || ( '' !== $capability && ! current_user_can( $capability ) ) ) {
			return false;
		}
		/**
		 * Filters whether an eligible signed-in user skips verification.
		 *
		 * @since 1.0.0
		 *
		 * @param bool $skip Whether to skip verification. Default true.
		 * @param string $form Form identifier.
		 * @param int $user_id Current user ID.
		 */
		return (bool) apply_filters( 'olympusguard_skip_verification', true, $form, get_current_user_id() );
	}

	/**
	 * Registers the hooks for enabled forms.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public static function register(): void {
		if ( Config::disabled() ) {
			return;
		}
		$options = Config::settings();

		if ( $options['login'] ) {
			add_action( 'login_form', static fn(): mixed => self::output( 'login' ) );
			add_filter( 'login_form_middle', static fn( $html ): string => $html . self::widget( 'login' ) );
			add_action( 'login_init', array( self::class, 'protect_login' ) );
			if ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) {
				// Core Application Passwords use a separate authenticator.
				add_filter(
					'wp_authenticate_user',
					static fn(): \WP_Error => new \WP_Error(
						'olympusguard_xmlrpc_password',
						__( 'Use a WordPress Application Password for XML-RPC.', 'olympusguard' )
					),
					PHP_INT_MAX
				);
			}
		}
		if ( $options['registration'] ) {
			if ( is_multisite() ) {
				self::register_multisite_signup();
			} else {
				add_action( 'register_form', static fn(): mixed => self::output( 'registration' ) );
				add_action(
					'login_form_register',
					static function (): void {
						add_filter( 'registration_errors', static fn( $errors ): \WP_Error => self::valid( 'registration' ) ? $errors : self::error() );
					}
				);
			}
		}
		if ( $options['lost_password'] ) {
			add_action( 'resetpass_form', static fn(): mixed => self::output( 'reset_password' ) );
			$protect_reset = static function (): void {
				add_action(
					'validate_password_reset',
					static function ( $errors ): void {
						if ( self::is_post() && ! $errors->has_errors() && ! self::valid( 'reset_password' ) ) {
							$errors->add( 'olympusguard_required', esc_html( self::message() ) );
						}
					}
				);
			};
			add_action( 'login_form_rp', $protect_reset );
			add_action( 'login_form_resetpass', $protect_reset );
			add_action( 'lostpassword_form', static fn(): mixed => self::output( 'lost_password' ) );
			foreach ( array( 'lostpassword', 'retrievepassword' ) as $action ) {
				add_action(
					'login_form_' . $action,
					static function (): void {
						add_filter( 'lostpassword_errors', static fn( $errors ): \WP_Error => self::valid( 'lost_password' ) ? $errors : self::error() );
					}
				);
			}
		}
		// Resolve exemptions after REST authentication, including cookie nonce checks.
		if ( $options['comments'] ) {
			add_filter(
				'rest_pre_insert_comment',
				static function ( $comment, \WP_REST_Request $request ) {
					if ( is_wp_error( $comment ) || self::skip( 'comments' ) ) {
						return $comment;
					}
					$params = $request->is_json_content_type() ? $request->get_json_params() : $request->get_body_params();
					if ( ! self::valid( 'comments', $params['olympusguard_token'] ?? '' ) ) {
						return new \WP_Error( 'olympusguard_required', self::message(), array( 'status' => 403 ) );
					}
					return $comment;
				},
				10,
				2
			);
		}
		if ( $options['comments'] && ! self::skip( 'comments' ) ) {
			$shown = false;
			add_action(
				'comment_form_top',
				static function () use ( &$shown ): void {
					$shown = false;
				}
			);
			$render = static function () use ( &$shown ): void {
				if ( ! $shown ) {
					$shown = true;
					self::output( 'comments' );
				}
			};
			add_action( 'comment_form_after_fields', $render );
			add_action( 'comment_form_logged_in_after', $render );
			add_filter(
				'comment_form_submit_field',
				static function ( $html ) use ( &$shown ): string {
					$widget = $shown ? '' : self::widget( 'comments' );
					$shown  = false;
					return $widget . $html;
				}
			);
			$ajax_post = 0;
			add_action(
				'pre_comment_on_post',
				static function ( $post_id ) use ( &$ajax_post ): void {
					if ( wp_doing_ajax() ) {
						// Validate AJAX calls using the core comment form without affecting admin replies.
						$ajax_post = (int) $post_id;
						return;
					}
					if ( ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) ) {
						return;
					}
					if ( ! self::valid( 'comments' ) ) {
						wp_die(
							esc_html( self::message() ),
							'',
							array(
								'response'  => 403,
								'back_link' => true,
							)
						);
					}
				}
			);
			add_filter(
				'pre_comment_approved',
				static function ( $approved, $data ) use ( &$ajax_post ): mixed {
					$core_form = $ajax_post && (int) ( $data['comment_post_ID'] ?? 0 ) === $ajax_post;
					$ajax_post = 0;
					/**
					 * Filters whether an AJAX comment requires Turnstile verification.
					 *
					 * @since 1.0.0
					 *
					 * @param bool $verify Whether the comment matches a submission through the core form.
					 * @param array $data Comment data passed to pre_comment_approved.
					 */
					if ( ! wp_doing_ajax() || is_wp_error( $approved ) || ! apply_filters( 'olympusguard_validate_ajax_comment', $core_form, $data ) ) {
						return $approved;
					}
					return self::valid( 'comments' ) ? $approved : self::error();
				},
				10,
				2
			);
		}
		if ( $options['post_password'] && ! self::skip( 'post_password' ) ) {
			add_filter(
				'the_password_form',
				static function ( $html ): string {
					$end = strripos( $html, '</form>' );
					return false === $end ? $html : substr_replace( $html, self::widget( 'post_password' ), $end, 0 );
				}
			);
			add_action(
				'login_form_postpass',
				static function (): void {
					if ( self::is_post() && ! self::valid( 'post_password' ) ) {
						wp_die(
							esc_html( self::message() ),
							'',
							array(
								'response'  => 403,
								'back_link' => true,
							)
						);
					}
				}
			);
		}
		if ( $options['cf7'] ) {
			Contact_Form_7::register(
				self::skip( ... ),
				self::widget( ... ),
				self::valid( ... ),
				self::message( ... )
			);
		}
	}

	/**
	 * Shares one verification result across the browser authentication filters.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public static function protect_login(): void {
		if ( ! self::is_post() ) {
			return;
		}
		$results = array();
		$stack   = array();
		add_filter(
			'authenticate',
			static function ( $user, $username, $password ) use ( &$results, &$stack ): mixed {
				if ( '' === $username || '' === $password || is_wp_error( $user ) ) {
					$stack[] = null;
					return $user;
				}
				$key     = hash( 'sha256', hash( 'sha256', $username ) . hash( 'sha256', $password ) . self::token() );
				$valid   = $results[ $key ] ??= self::valid( 'login' );
				$stack[] = $valid;
				return $valid ? $user : self::error();
			},
			1,
			3
		);
		// Core can replace an earlier error during username/email fallback.
		add_filter(
			'wp_authenticate_user',
			static function ( $user ) use ( &$stack ): mixed {
				return is_wp_error( $user ) || ! $stack || false !== end( $stack ) ? $user : self::error();
			},
			1
		);
		add_filter(
			'authenticate',
			static function ( $user ) use ( &$stack ): mixed {
				$result = array_pop( $stack );
				if ( null === $result && $user instanceof \WP_User ) {
					$result = self::valid( 'login' );
				}
				return false === $result ? self::error() : $user;
			},
			PHP_INT_MAX
		);
	}

	/**
	 * Protects Multisite account signup and site creation for new and existing users.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	private static function register_multisite_signup(): void {
		if ( 'wp-signup.php' !== ( $GLOBALS['pagenow'] ?? '' ) ) {
			return;
		}
		add_action(
			'signup_extra_fields',
			static function ( $errors ): void {
				$message = $errors->get_error_message( 'olympusguard_required' );
				if ( $message ) {
					echo '<p class="error">' . esc_html( $message ) . '</p>';
				}
				self::output( 'registration' );
			}
		);
		add_action(
			'signup_hidden_fields',
			static function ( $stage ): void {
				if ( in_array( $stage, array( 'validate-site', 'create-another-site' ), true ) ) {
					self::output( 'registration' );
				}
			}
		);
		add_filter(
			'wpmu_validate_blog_signup',
			static function ( $result ): array {
				// Only the additional-site form skips user validation in core.
				// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Selects the core signup stage for token verification.
				if ( self::is_post() && 'gimmeanotherblog' === sanitize_key( wp_unslash( $_POST['stage'] ?? '' ) ) && ! self::valid( 'registration' ) ) {
					$result['errors']->add( 'blogname', self::message() );
				}
				return $result;
			}
		);
		add_filter(
			'wpmu_validate_user_signup',
			static function ( $result ): array {
				if ( self::is_post() && ! self::valid( 'registration' ) ) {
					$result['errors']->add( 'olympusguard_required', self::message() );
				}
				return $result;
			}
		);
	}

	/**
	 * Checks the request method.
	 *
	 * @since 1.0.0
	 *
	 * @return bool Whether the request uses POST.
	 */
	private static function is_post(): bool {
		return 'POST' === sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ?? '' ) );
	}

	/**
	 * Resolves the public verification message.
	 *
	 * @since 1.0.0
	 *
	 * @return string Message to display when verification fails.
	 */
	private static function message(): string {
		if ( '' !== self::$failure ) {
			return self::$failure;
		}
		return Config::ready() ? Config::message() : Config::unavailable_message();
	}

	/**
	 * Builds a verification error with a numeric HTTP status.
	 *
	 * @since 1.0.0
	 *
	 * @return \WP_Error Verification error with HTTP status 403.
	 */
	private static function error(): \WP_Error {
		// The native WordPress comment handler reads numeric error data as the HTTP status.
		return new \WP_Error( 'olympusguard_required', esc_html( self::message() ), 403 );
	}

	/**
	 * Reads the submitted single-use challenge token.
	 *
	 * @since 1.0.0
	 *
	 * @return string Submitted token, or an empty string if missing or invalid.
	 */
	private static function token(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Public forms validate this single-use Turnstile token server-side.
		return isset( $_POST['olympusguard_token'] ) && is_string( $_POST['olympusguard_token'] ) ? sanitize_text_field( wp_unslash( $_POST['olympusguard_token'] ) ) : '';
	}

	/**
	 * Verifies the token for the specified form.
	 *
	 * @since 1.0.0
	 *
	 * @param string $name Setting or form identifier.
	 * @param mixed  $token Optional REST body token.
	 * @return bool Whether the challenge passed for this form.
	 */
	private static function valid( string $name, mixed $token = null ): bool {
		self::$failure = '';
		if ( ! Config::ready() ) {
			return false;
		}
		$result = Turnstile::verify( Config::keys(), $token ?? self::token(), 'olympusguard_' . $name );
		if ( is_wp_error( $result ) ) {
			self::$failure = match ( $result->get_error_code() ) {
				'olympusguard_limit' => $result->get_error_message(),
				'olympusguard_connection', 'olympusguard_secret', 'olympusguard_domain', 'olympusguard_test' => Config::unavailable_message(),
				default => '',
			};
		}
		return true === $result;
	}

	/**
	 * Prints a form widget.
	 *
	 * @since 1.0.0
	 *
	 * @param string $name Setting or form identifier.
	 * @return void
	 */
	private static function output( string $name ): void {
		echo self::widget( $name ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped at construction.
	}

	/**
	 * Builds escaped markup and enqueue widget assets.
	 *
	 * @since 1.0.0
	 *
	 * @param string $name Setting or form identifier.
	 * @return string Escaped widget markup or a service notice.
	 */
	private static function widget( string $name ): string {
		if ( ! Config::ready() ) {
			return '<p role="status">' . esc_html( Config::unavailable_message() ) . '</p>';
		}
		wp_enqueue_script(
			'olympusguard-forms',
			plugins_url( 'assets/js/forms.js', OLYMPUSGUARD_FILE ),
			array( 'olympusguard-turnstile' ),
			OLYMPUSGUARD_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		$options = Config::settings();
		return sprintf(
			'<div class="olympusguard-widget" data-site="%s" data-theme="%s" data-size="%s" data-language="%s" data-action="olympusguard_%s" data-error="%s" data-unavailable="%s"><div></div><small role="status"></small><button type="button" hidden>%s</button></div>',
			esc_attr( Config::keys()[0] ),
			esc_attr( $options['theme'] ),
			esc_attr( $options['size'] ),
			esc_attr( $options['language'] ),
			esc_attr( $name ),
			esc_attr( Config::message() ),
			esc_attr( Config::unavailable_message() ),
			esc_html__( 'Retry verification', 'olympusguard' )
		);
	}
}
