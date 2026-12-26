<?php
/**
 * Contact Form 7 widget and submission hooks.
 *
 * @since 1.0.0
 * @package OlympusGuard
 */

declare(strict_types=1);

namespace OlympusGuard\Integrations;

use OlympusGuard\Config;

defined( 'ABSPATH' ) || exit;

/**
 * Connect the shared Turnstile checks to Contact Form 7.
 *
 * @since 1.0.0
 */
final class Contact_Form_7 {
	/**
	 * Register Contact Form 7 hooks when its native Turnstile integration is inactive.
	 *
	 * @since 1.0.0
	 *
	 * @param callable $skip Whether the visitor is exempt from verification.
	 * @param callable $widget Build markup for the specified form.
	 * @param callable $verify Verify the submitted token for the specified form.
	 * @param callable $message Resolve the public verification error message.
	 * @return void
	 */
	public static function register( callable $skip, callable $widget, callable $verify, callable $message ): void {
		if ( ! defined( 'WPCF7_VERSION' ) || self::conflict() ) {
			return;
		}
		if ( Config::settings()['skip_logged_in'] ) {
			add_filter(
				'wpcf7_form_hidden_fields',
				static function ( $fields ): array {
					if ( is_user_logged_in() ) {
						$fields['_wpnonce'] = wp_create_nonce( 'wp_rest' );
					}
					return $fields;
				}
			);
		}
		add_filter(
			'wpcf7_form_elements',
			static function ( $html ) use ( $skip, $widget ): string {
				$form = \WPCF7_ContactForm::get_current();
				return $form && ! $skip( 'cf7' ) ? $html . $widget( 'cf7_' . absint( $form->id() ) ) : $html;
			}
		);
		add_filter(
			'wpcf7_posted_data',
			static function ( $data ): array {
				unset( $data['olympusguard_token'] );
				return $data;
			},
			1
		);
		// CF7 may skip its spam filter. Keep the mail guard and reuse the result.
		$results  = new \WeakMap();
		$accepted = static function ( $submission ) use ( $results, $skip, $verify ): bool {
			return $results[ $submission ] ??= $skip( 'cf7' ) || $verify( 'cf7_' . absint( $submission->get_contact_form()->id() ) );
		};
		add_filter(
			'wpcf7_spam',
			static function ( $spam, $submission ) use ( $accepted ): bool {
				return $spam || ! $accepted( $submission );
			},
			9,
			2
		);
		add_action(
			'wpcf7_before_send_mail',
			static function ( $form, &$abort, $submission ) use ( $accepted, $message ): void {
				if ( ! $abort && ! $accepted( $submission ) ) {
					$abort = true;
					$submission->set_response( $message() );
				}
			},
			1,
			3
		);
	}

	/**
	 * Explains why Contact Form 7 integration is unavailable.
	 *
	 * @since 1.0.0
	 *
	 * @return string Reason the integration is unavailable, or an empty string if available.
	 */
	public static function conflict(): string {
		if ( ! defined( 'WPCF7_VERSION' ) ) {
			return file_exists( WP_PLUGIN_DIR . '/contact-form-7/wp-contact-form-7.php' ) ? __( 'Activate Contact Form 7 to use this integration.', 'olympusguard' ) : __( 'Contact Form 7 is not installed.', 'olympusguard' );
		}
		if ( is_callable( array( 'WPCF7_Turnstile', 'get_instance' ) ) && \WPCF7_Turnstile::get_instance()->is_active() ) {
			return __( 'Contact Form 7 already has Turnstile enabled. Disable its native integration to manage protection here.', 'olympusguard' );
		}
		return '';
	}
}
