<?php
/**
 * Admin screen template, rendered within Admin::render().
 *
 * @since 1.0.0
 * @package OlympusGuard
 */

declare(strict_types=1);

namespace OlympusGuard;

defined( 'ABSPATH' ) || exit;
?>
<div class="wrap olympusguard" dir="<?php echo is_rtl() ? 'rtl' : 'ltr'; ?>">
<header>
<div class="olympusguard-brand">
	<img class="olympusguard-logo" src="<?php echo esc_url( plugins_url( 'assets/images/logo.svg', OLYMPUSGUARD_FILE ) ); ?>" width="38" height="42" alt="">
	<h1>OlympusGuard</h1>
	<p class="olympusguard-subtitle"><?php esc_html_e( 'CAPTCHA & Spam Protection with Cloudflare Turnstile', 'olympusguard' ); ?></p>
</div>
<nav aria-label="OlympusGuard">
<?php foreach ( $olympusguard_tabs as $olympusguard_key => $olympusguard_label ) : ?>
<a href="<?php echo esc_url( View::url( $olympusguard_key ) ); ?>"
	<?php
	if ( $olympusguard_tab === $olympusguard_key ) {
		echo 'aria-current="page"'; }
	?>
><?php echo esc_html( $olympusguard_label ); ?></a>
<?php endforeach; ?>
</nav>
</header>
<?php if ( Config::disabled() ) : ?>
<p class="olympusguard-alert"><?php esc_html_e( 'Protection is disabled by OLYMPUSGUARD_DISABLE in wp-config.php. Your settings are preserved.', 'olympusguard' ); ?></p>
<?php elseif ( $olympusguard_locked && in_array( $olympusguard_tab, array( 'forms', 'integrations' ), true ) ) : ?>
<p class="olympusguard-alert"><a href="<?php echo esc_url( View::url() ); ?>"><?php esc_html_e( 'Verify and save your keys in General before enabling protection.', 'olympusguard' ); ?></a></p>
<?php endif; ?>
<div class="olympusguard-grid<?php echo 'general' === $olympusguard_tab ? ' olympusguard-general' : ''; ?>">
<section class="olympusguard-card" data-page="<?php echo esc_attr( $olympusguard_tab ); ?>">
<h2>
<?php
echo esc_html(
	match ( $olympusguard_tab ) {
	'general' => __( 'Configure Cloudflare Turnstile', 'olympusguard' ),
	'data' => __( 'Advanced Settings', 'olympusguard' ),
	default => $olympusguard_tabs[ $olympusguard_tab ],
	}
);
?>
</h2>
<?php if ( 'general' === $olympusguard_tab ) : ?>
	<?php $olympusguard_has_secret = '' !== Config::keys()[1]; ?>
	<?php if ( $olympusguard_managed ) : ?>
<p><?php esc_html_e( 'Keys are managed in wp-config.php. Both constants must be set. Verify and save after changing them.', 'olympusguard' ); ?></p>
<?php endif; ?>
<div class="olympusguard-line"><label for="olympusguard-site"><?php esc_html_e( 'Site Key', 'olympusguard' ); ?></label><?php View::link( $olympusguard_cloud, __( 'Get your keys', 'olympusguard' ) ); ?></div>
<input id="olympusguard-site" type="text" name="site" dir="ltr" autocomplete="off" spellcheck="false" maxlength="256" placeholder="<?php esc_attr_e( 'Enter your site key', 'olympusguard' ); ?>" value="<?php echo esc_attr( $olympusguard_site ); ?>" <?php wp_readonly( $olympusguard_managed ); ?>>
<label for="olympusguard-secret"><?php esc_html_e( 'Secret Key', 'olympusguard' ); ?></label>
<div class="olympusguard-secret-wrap">
<input id="olympusguard-secret" name="secret" type="password" autocomplete="new-password" data-lpignore="true" data-1p-ignore data-protonpass-ignore="true" data-stored="<?php echo $olympusguard_has_secret ? '1' : '0'; ?>" autocapitalize="off" spellcheck="false" maxlength="256" dir="ltr" value="<?php echo $olympusguard_has_secret ? '••••••••••••••••' : ''; ?>" placeholder="<?php esc_attr_e( 'Enter your secret key', 'olympusguard' ); ?>" <?php wp_readonly( $olympusguard_managed ); ?>>
	<?php if ( ! $olympusguard_managed ) : ?>
<button type="button" data-eye aria-controls="olympusguard-secret" aria-label="<?php esc_attr_e( 'Show secret key', 'olympusguard' ); ?>" data-hide="<?php esc_attr_e( 'Hide secret key', 'olympusguard' ); ?>"><span class="dashicons dashicons-visibility" aria-hidden="true"></span></button>
<?php endif; ?>
</div>
<p class="olympusguard-alert" role="alert" data-test-warning <?php echo $olympusguard_ready && Turnstile::is_test_site_key( $olympusguard_site ) ? '' : 'hidden'; ?>><?php esc_html_e( 'Test keys are active. Switch to live keys for bot protection.', 'olympusguard' ); ?></p>
<div class="olympusguard-verification">
	<span role="status" data-status class="<?php echo $olympusguard_ready ? 'olympusguard-ok' : ''; ?>"><?php echo $olympusguard_ready ? esc_html__( 'Keys successfully verified.', 'olympusguard' ) : esc_html__( 'Not verified', 'olympusguard' ); ?></span>
	<div data-challenge hidden></div>
	<button type="button" data-verify data-disabled="<?php echo Config::disabled() ? '1' : '0'; ?>"><?php esc_html_e( 'Verify Keys', 'olympusguard' ); ?></button>
</div>
<?php elseif ( 'appearance' === $olympusguard_tab ) : ?>
	<?php if ( $olympusguard_locked ) : ?>
<button type="button" data-load-preview><?php esc_html_e( 'Load previews from Cloudflare', 'olympusguard' ); ?></button>
	<?php endif; ?>
<div class="olympusguard-appearance"><div>
	<?php
	foreach ( array(
		'theme' => array(
			__( 'Theme', 'olympusguard' ),
			array(
				'auto'  => __( 'Automatic', 'olympusguard' ),
				'light' => __( 'Light', 'olympusguard' ),
				'dark'  => __( 'Dark', 'olympusguard' ),
			),
		),
		'size'  => array(
			__( 'Size', 'olympusguard' ),
			array(
				'normal'   => __( 'Normal', 'olympusguard' ),
				'compact'  => __( 'Compact', 'olympusguard' ),
				'flexible' => __( 'Full width', 'olympusguard' ),
			),
		),
	) as $olympusguard_name => list( $olympusguard_title, $olympusguard_choices ) ) :
		?>
<fieldset><legend><?php echo esc_html( $olympusguard_title ); ?></legend><div class="olympusguard-choice">
		<?php foreach ( $olympusguard_choices as $olympusguard_value => $olympusguard_label ) : ?>
<label><input type="radio" name="<?php echo esc_attr( $olympusguard_name ); ?>" value="<?php echo esc_attr( $olympusguard_value ); ?>" <?php checked( $olympusguard_settings[ $olympusguard_name ], $olympusguard_value ); ?>><span><?php echo esc_html( $olympusguard_label ); ?></span></label>
	<?php endforeach; ?></div></fieldset>
	<?php endforeach; ?>
<label for="olympusguard-language"><?php esc_html_e( 'Widget language', 'olympusguard' ); ?></label>
<select name="language" id="olympusguard-language">
	<?php foreach ( Config::languages() as $olympusguard_code => $olympusguard_language ) : ?>
<option value="<?php echo esc_attr( $olympusguard_code ); ?>" <?php selected( $olympusguard_settings['language'], $olympusguard_code ); ?>><?php echo esc_html( $olympusguard_language ); ?></option>
	<?php endforeach; ?>
</select>
</div><div class="olympusguard-preview-panel">
<h3><?php esc_html_e( 'Widget preview', 'olympusguard' ); ?></h3>
<div class="olympusguard-preview" data-preview data-size="<?php echo esc_attr( $olympusguard_settings['size'] ); ?>" inert></div>
<small data-preview-status role="status"></small>
<small><?php esc_html_e( 'See how your theme, size and language look in the Cloudflare widget.', 'olympusguard' ); ?></small>
</div></div>
<?php elseif ( 'forms' === $olympusguard_tab ) : ?>
	<?php
	foreach ( array(
		'login'          => __( 'Login', 'olympusguard' ),
		'registration'   => __( 'Registration', 'olympusguard' ),
		'lost_password'  => __( 'Lost password and password reset forms', 'olympusguard' ),
		'comments'       => __( 'Comments', 'olympusguard' ),
		'post_password'  => __( 'Password-protected posts and pages', 'olympusguard' ),
		'skip_logged_in' => __( 'Skip logged-in users', 'olympusguard' ),
	) as $olympusguard_name => $olympusguard_label ) {
		$olympusguard_hint = match ( $olympusguard_name ) {
			'login' => __( 'Test login before signing out and verify keys again after moving sites. XML-RPC requires an Application Password.', 'olympusguard' ),
			'skip_logged_in' => __( 'Applies to comments, password-protected content and Contact Form 7.', 'olympusguard' ),
			default => '',
		};
		View::toggle( $olympusguard_name, $olympusguard_label, $olympusguard_hint, $olympusguard_locked );
	}
	?>
<?php elseif ( 'integrations' === $olympusguard_tab ) : ?>
	<?php $olympusguard_conflict = Config::conflict(); ?>
<div class="olympusguard-integrations"><div class="olympusguard-integration-card"
	<?php
	if ( $olympusguard_conflict ) :
		?>
	tabindex="0" aria-describedby="olympusguard-cf7-status"<?php endif; ?>>
<img src="<?php echo esc_url( plugins_url( 'assets/images/contact-form-7.svg', OLYMPUSGUARD_FILE ) ); ?>" width="36" height="36" alt="">
	<?php View::toggle( 'cf7', 'Contact Form 7', '', $olympusguard_locked || $olympusguard_conflict ); ?>
</div>
	<?php
	if ( $olympusguard_conflict ) :
		?>
		<span id="olympusguard-cf7-status" class="olympusguard-integration-tooltip" role="tooltip"><?php echo esc_html( $olympusguard_conflict ); ?></span><?php endif; ?>
</div>
<?php elseif ( 'data' === $olympusguard_tab ) : ?>
<div class="olympusguard-row">
<div><label for="olympusguard-rate-attempts"><?php esc_html_e( 'Rate limiting', 'olympusguard' ); ?></label>
<small id="olympusguard-rate-hint"><?php esc_html_e( 'Verification attempts per IP per minute. Zero (0) means unlimited.', 'olympusguard' ); ?></small></div>
<input id="olympusguard-rate-attempts" aria-describedby="olympusguard-rate-hint" name="rate_per_minute" type="text" inputmode="numeric" pattern="[0-9]+" required value="<?php echo esc_attr( (string) $olympusguard_settings['rate_per_minute'] ); ?>">
</div>
	<?php View::toggle( 'remove', __( 'Remove data on uninstall', 'olympusguard' ), __( 'Delete all settings on uninstall. Keys are always deleted and protection switches reset on all sites when the plugin is deleted.', 'olympusguard' ) ); ?>
<?php else : ?>
	<?php
	$olympusguard_setup_docs = sprintf(
		/* translators: %s: URL of the Cloudflare Turnstile setup documentation. */
		__( 'For the full setup process, visit the <a href="%s">Cloudflare Turnstile documentation</a>.', 'olympusguard' ),
		// phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- The documentation opens only when an administrator clicks the link.
		esc_url( 'https://developers.cloudflare.com/turnstile/get-started/' )
	);
	$olympusguard_disable_example = "define( 'OLYMPUSGUARD_DISABLE', true );";
	?>
	<h3><?php esc_html_e( 'Frequently asked questions', 'olympusguard' ); ?></h3>
	<details name="olympusguard-faq" id="keys" open>
		<summary><?php esc_html_e( 'How do I create a Site Key and Secret Key in Cloudflare Turnstile?', 'olympusguard' ); ?></summary>
		<ul>
			<li>
				<?php
				echo wp_kses_post(
					sprintf(
						/* translators: %s: URL of the Cloudflare Turnstile dashboard. */
						__( 'Open <a href="%s">Cloudflare Turnstile</a> and click <strong>Add widget</strong>.', 'olympusguard' ),
						esc_url( $olympusguard_cloud )
					)
				);
				?>
			</li>
			<li><?php echo wp_kses_post( __( 'Name the widget, add your website’s hostname, and choose <strong>Managed</strong>.', 'olympusguard' ) ); ?></li>
			<li><?php echo wp_kses_post( __( 'Click <strong>Create</strong>, then you’ll find the <strong>Site Key</strong> and <strong>Secret Key</strong> there.', 'olympusguard' ) ); ?></li>
		</ul>
		<p><?php echo wp_kses_post( $olympusguard_setup_docs ); ?></p>
	</details>
	<details name="olympusguard-faq" id="olympusguard-existing-keys">
		<summary><?php esc_html_e( 'How do I find my existing keys in Cloudflare Turnstile?', 'olympusguard' ); ?></summary>
		<p><?php echo wp_kses_post( __( 'You can find your <strong>Site Key</strong> and <strong>Secret Key</strong> in the Cloudflare dashboard.', 'olympusguard' ) ); ?></p>
		<ul>
			<li>
				<?php
				echo wp_kses_post(
					sprintf(
						/* translators: %s: URL of the Cloudflare Turnstile dashboard. */
						__( 'Open <strong>Turnstile</strong> in your <a href="%s">Cloudflare account</a>.', 'olympusguard' ),
						esc_url( $olympusguard_cloud )
					)
				);
				?>
			</li>
			<li><?php echo wp_kses_post( __( 'Select your website’s widget, or click <strong>Add widget</strong> to create one for your domain.', 'olympusguard' ) ); ?></li>
			<li><?php echo wp_kses_post( __( 'Copy the <strong>Site Key</strong> and <strong>Secret Key</strong> into <strong>OlympusGuard → General</strong>.', 'olympusguard' ) ); ?></li>
			<li><?php echo wp_kses_post( __( 'Click <strong>Verify Keys</strong>, then <strong>Save Changes</strong>.', 'olympusguard' ) ); ?></li>
		</ul>
		<p><?php echo wp_kses_post( $olympusguard_setup_docs ); ?></p>
	</details>
	<details name="olympusguard-faq" id="olympusguard-test-keys">
		<summary><?php esc_html_e( 'Can I try the Turnstile protection without using my real keys?', 'olympusguard' ); ?></summary>
		<p>
			<?php
			echo wp_kses_post(
				sprintf(
					/* translators: %s: URL of the Cloudflare Turnstile test key documentation. */
					__( 'You can test Cloudflare Turnstile protection on any site using Cloudflare’s test keys. Use live keys for bot protection. You can find the test keys on the <a href="%s">Turnstile Test Key page</a>.', 'olympusguard' ),
					// phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- The test key documentation opens only when an administrator clicks the link.
					esc_url( 'https://developers.cloudflare.com/turnstile/troubleshooting/testing/' )
				)
			);
			?>
		</p>
	</details>
	<details name="olympusguard-faq" id="olympusguard-rest-comments">
		<summary><?php esc_html_e( 'Does comment protection work with the WordPress REST API?', 'olympusguard' ); ?></summary>
		<p><?php echo wp_kses_post( __( 'Yes. Include the challenge response as <code>olympusguard_token</code> in the JSON or form body when creating a comment, unless the signed-in exemption applies. XML-RPC comments, trackbacks, and pingbacks are outside this protection.', 'olympusguard' ) ); ?></p>
	</details>
	<details name="olympusguard-faq" id="olympusguard-cloudflare-unavailable">
		<summary><?php esc_html_e( 'What happens if Cloudflare is unavailable?', 'olympusguard' ); ?></summary>
		<p><?php esc_html_e( 'Protected forms need a valid Turnstile response. Visitors can retry once Cloudflare is available again.', 'olympusguard' ); ?></p>
	</details>
	<details name="olympusguard-faq" id="recovery">
		<summary><?php esc_html_e( 'How can I regain access if I can’t log in?', 'olympusguard' ); ?></summary>
		<p>
			<?php
			echo wp_kses_post(
				sprintf(
					/* translators: 1: wp-config.php filename. 2: PHP line that disables OlympusGuard. */
					__( 'Back up %1$s and add %2$s before WordPress loads. Sign in and turn off login protection. Remove the line and test your keys before turning login protection back on.', 'olympusguard' ),
					'<code>wp-config.php</code>',
					'<code id="olympusguard-recovery-code" dir="ltr">' . esc_html( $olympusguard_disable_example ) . '</code>'
				)
			);
			?>
		</p>
		<button type="button" data-copy><?php esc_html_e( 'Copy', 'olympusguard' ); ?></button>
		<small role="status"></small>
	</details>
<?php endif; ?>
<?php if ( 'help' !== $olympusguard_tab ) : ?>
<footer><button type="button" data-save disabled><?php esc_html_e( 'Save Changes', 'olympusguard' ); ?></button><span role="status" data-feedback></span><span data-dirty hidden><?php esc_html_e( 'Unsaved changes', 'olympusguard' ); ?></span></footer>
<?php endif; ?>
<?php if ( 'integrations' === $olympusguard_tab ) : ?>
<p class="olympusguard-integrations-note"><?php esc_html_e( 'More integrations will be available soon.', 'olympusguard' ); ?></p>
<?php endif; ?>
</section>
<?php if ( 'appearance' === $olympusguard_tab ) : ?>
<section class="olympusguard-card" data-page="message" aria-labelledby="olympusguard-message-heading">
<h2 id="olympusguard-message-heading"><?php esc_html_e( 'Verification error message', 'olympusguard' ); ?></h2>
<div class="olympusguard-appearance"><div>
<label for="olympusguard-message"><?php esc_html_e( 'Message visitors see when verification fails', 'olympusguard' ); ?></label>
<textarea name="message" id="olympusguard-message" maxlength="250" rows="3" placeholder="<?php echo esc_attr( Config::default_message() ); ?>"><?php echo esc_textarea( $olympusguard_settings['message'] ); ?></textarea>
<small><?php esc_html_e( 'Leave this blank to use the default message shown in the field.', 'olympusguard' ); ?></small>
</div><div class="olympusguard-preview-panel">
<h3><?php esc_html_e( 'Error preview', 'olympusguard' ); ?></h3>
<div class="olympusguard-preview" data-preview data-theme="<?php echo esc_attr( $olympusguard_settings['theme'] ); ?>" data-size="<?php echo esc_attr( $olympusguard_settings['size'] ); ?>" data-language="<?php echo esc_attr( $olympusguard_settings['language'] ); ?>" inert></div>
<small data-preview-status role="status"></small>
<p class="olympusguard-preview-message" data-preview-message
	<?php
	if ( '' === $olympusguard_settings['message'] ) {
		echo 'hidden'; }
	?>
><?php echo esc_html( $olympusguard_settings['message'] ); ?></p>
</div></div>
<footer><button type="button" data-save disabled><?php esc_html_e( 'Save Message', 'olympusguard' ); ?></button><span role="status" data-feedback></span><span data-dirty hidden><?php esc_html_e( 'Unsaved changes', 'olympusguard' ); ?></span></footer>
</section>
<?php elseif ( ! in_array( $olympusguard_tab, array( 'integrations', 'data' ), true ) ) : ?>
<aside>
	<?php if ( 'general' === $olympusguard_tab ) : ?>
<h3><?php esc_html_e( 'Where do I find my keys?', 'olympusguard' ); ?></h3>
<ol><li><?php esc_html_e( 'Open Cloudflare Turnstile.', 'olympusguard' ); ?></li><li><?php esc_html_e( 'Create or select your widget.', 'olympusguard' ); ?></li><li><?php esc_html_e( 'Copy both keys here.', 'olympusguard' ); ?></li></ol>
		<?php View::link( $olympusguard_cloud, __( 'Open Cloudflare Turnstile', 'olympusguard' ) ); ?>
	<?php elseif ( 'forms' === $olympusguard_tab ) : ?>
<h3><?php esc_html_e( 'Before you enable login protection', 'olympusguard' ); ?></h3>
<p><?php esc_html_e( 'Test your login in a private window while you stay signed in here.', 'olympusguard' ); ?></p>
<a href="<?php echo esc_url( View::url( 'help' ) . '#recovery' ); ?>"><?php esc_html_e( 'View recovery steps', 'olympusguard' ); ?> ›</a>
	<?php else : ?>
<h3><?php esc_html_e( 'Resources', 'olympusguard' ); ?></h3>
	<?php // phpcs:disable PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- These documentation hyperlinks load only when clicked. ?>
<p><?php View::link( 'https://developers.cloudflare.com/turnstile/get-started/', __( 'Getting started', 'olympusguard' ) ); ?></p>
<p><?php View::link( 'https://developers.cloudflare.com/turnstile/troubleshooting/', __( 'Troubleshooting', 'olympusguard' ) ); ?></p>
	<?php // phpcs:enable PluginCheck.CodeAnalysis.Offloading.OffloadedContent ?>
	<?php endif; ?>
</aside>
<?php endif; ?>
</div></div>

