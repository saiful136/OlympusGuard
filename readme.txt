=== OlympusGuard – CAPTCHA & Spam Protection with Cloudflare Turnstile ===
Contributors: saiful136
Tags: Cloudflare Turnstile, turnstile, captcha, spam protection, reCAPTCHA 
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 1.0.0
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.en.html

Protect WordPress forms from spam and bots with Cloudflare Turnstile, a free, privacy-friendly CAPTCHA alternative to Google reCAPTCHA.

== Description ==

**OlympusGuard – CAPTCHA & Spam Protection with Cloudflare Turnstile** is a lightweight WordPress CAPTCHA and spam protection plugin powered by Cloudflare Turnstile. It helps to protect your website from spam, bots, and automated form submissions without relying on traditional CAPTCHA puzzles.

It’s a simple Cloudflare Turnstile plugin that makes it easy to add Cloudflare Turnstile to your WordPress site. You can individually enable CAPTCHA protection for login, registration, password reset, comments, password-protected posts and pages, etc.

When a visitor submits a form, OlympusGuard checks the challenge response with Cloudflare before allowing the submission to proceed. Besides the built-in WordPress forms, you can also protect supported third-party forms and manage protection individually for each form.

== Top Features of OlympusGuard ==

- Free Cloudflare Turnstile integration
- WordPress login protection
- User registration protection
- Password reset protection
- Comment spam protection
- Password-protected post and page protection
- Contact Form 7 integration
- WordPress Multisite support
- REST API comment protection
- Customizable CAPTCHA appearance
- Live widget previews
- Built-in API key verification
- Custom verification error messages
- IP-based rate limiting
- Logged-in user exemption
- Server-side token verification
- Emergency protection disable option
- Configuration-based credential management

Let's explore the key features of OlympusGuard:

== 🔐 Protect WordPress Login and Registration ==

Add a CAPTCHA to the standard WordPress login, registration, and password reset forms. Turn on each option separately. On WordPress Multisite, registration protection also covers the built-in account and site signup forms.

When login protection is on, XML-RPC clients need a WordPress Application Password.

== 🛡️ Prevent WordPress Comment Spam ==

Website visitors will be have to pass Turnstile for new comments posted through the standard WordPress comment form or the WordPress REST API. You can let signed-in users skip the challenge.

== 🔒 Protect password-protected posts ==

Add Turnstile to the form visitors use to unlock a protected post. Visitors complete the challenge and enter the post password.

== 🔑 Built-in Turnstile Key Verification ==

Verify your Cloudflare Turnstile Site Key and Secret Key directly from the OlympusGuard dashboard. Complete a test challenge to confirm that your keys are working correctly before saving them and enabling protection.

== ✅ Secure Server-Side Verification ==

OlympusGuard validates Turnstile responses directly with Cloudflare before allowing protected form submissions. It also checks the hostname and form-specific action when using live keys, helping prevent invalid, reused, or unauthorized challenge responses.

== 🎨 Customize Your Turnstile Widget ==

You can customize the Cloudflare Turnstile widget to match your website's appearance. Choose your preferred theme, language, and widget size from the **OlympusGuard → Appearance** tab. 

You can also preview the widget, write your own verification error message, and preview how the final version will look in your live site.

Choose the widget theme, language, and size in **Appearance**. Public forms use the size you select: **Normal**, **Compact**, or **Full width**. You can preview the widget and customize the message visitors see when verification fails.

Before you save your keys, the plugin asks you to complete a test challenge. When visitors submit a protected form, WordPress checks the response with Cloudflare. For live keys, it also checks that the response belongs to the right hostname and form.

== ⏱️ IP-Based Rate Limiting ==

You can set a verification limit per IP address to protect your forms even better.

In **OlympusGuard → Advanced**, enter the number of verification attempts to allow per IP address per minute, then select **Save Changes**. Zero (0) means unlimited and is the default.

For example, enter `10` to allow up to 10 attempts per IP address each minute across protected forms. Both successful and failed checks sent to Cloudflare count toward the limit. Once the limit is reached, further attempts from that IP address are blocked until the next minute. Loading a form or verifying your keys in the dashboard does not count.

== 👤 Skip CAPTCHA for Logged-In Users ==

Enable **Skip logged-in users** to exempt signed-in visitors from verification on comments, password-protected content, and supported contact forms.

== 🌐 WordPress Multisite Support ==

On Multisite, registration protection also covers account and site signups. When login protection is enabled, XML-RPC clients must use a WordPress Application Password.

== 🔄 Free Google reCAPTCHA Alternative for WordPress ==

Looking for a Google reCAPTCHA alternative for your WordPress website? OlympusGuard uses Cloudflare Turnstile to help distinguish legitimate visitors from automated bots without relying on traditional CAPTCHA puzzles.

Cloudflare Turnstile is free to use and does not require Cloudflare CDN or changes to your domain's nameservers.

== Supported Integrations ==

OlympusGuard extends Cloudflare Turnstile protection beyond built-in WordPress forms through third-party plugin integrations.

* Contact Form 7

Add Cloudflare Turnstile protection to your Contact Form 7 forms. It'll help you to protect your Contact Form 7 forms from spam, bots, and automated submissions with Cloudflare Turnstile CAPTCHA.

OlympusGuard provides a free Google reCAPTCHA alternative for Contact Form 7. Simply enable the integration from the **OlympusGuard → Integrations** tab and save your changes.

If you're already using Contact Form 7's built-in Turnstile integration, disable it before enabling the OlympusGuard integration to avoid conflicts.

OlympusGuard supports Contact Form 7 for now. We're working on more integrations for popular form builders, payment plugins, learning management systems (LMS), and community plugins. We plan to make them available soon.

**Disclaimer:** OlympusGuard is an independently developed WordPress plugin and is not affiliated with, endorsed by, or sponsored by Cloudflare. Cloudflare and Turnstile are trademarks of their respective owners.

== External Services ==

OlympusGuard uses [Cloudflare Turnstile](https://www.cloudflare.com/products/turnstile/) to verify form submissions. The browser connects to `challenges.cloudflare.com` when a visitor opens a protected form, an administrator starts key verification, or an Appearance preview loads. Before setup is complete, the administrator can select **Load previews from Cloudflare** to load the previews. Previews use public test site keys.

Cloudflare receives browser and network information, including the visitor's IP address. For server-side verification, WordPress sends the challenge response and widget secret to Cloudflare Siteverify. This request excludes form contents and the optional visitor IP address field.

* [Cloudflare terms](https://www.cloudflare.com/terms/)
* [Cloudflare privacy policy](https://www.cloudflare.com/privacypolicy/)
* [Turnstile privacy information](https://www.cloudflare.com/turnstile-privacy-policy/)

== Privacy ==

OlympusGuard stores its settings and Turnstile keys in WordPress by default. The saved Secret Key appears masked in the dashboard. An administrator can use the eye button to view or hide it. To manage credentials through `wp-config.php`, define both `OLYMPUSGUARD_SITE_KEY` and `OLYMPUSGUARD_SECRET_KEY`. A secret managed this way cannot be revealed from the dashboard.

When rate limiting is enabled, OlympusGuard uses the IP address seen by WordPress to count verification attempts. It stores the count locally under a keyed hash derived from the address and the current minute, with a one-minute expiration. Visitors who share an IP address share the same allowance.

OlympusGuard does not retain visitor challenge tokens or collect analytics. Setup verification expires after five minutes and can be used once in the administrator session that requested it.

== Installation ==

* In your WordPress dashboard, go to **Plugins → Add New Plugin**.
* Search for **OlympusGuard – CAPTCHA & Spam Protection with Cloudflare Turnstile**, or choose **Upload Plugin** to select the downloaded ZIP.
* Click **Install Now**.
* Click **Activate**.

== Frequently Asked Questions ==

= Is OlympusGuard free? =

Yes. **OlympusGuard – CAPTCHA & Spam Protection with Cloudflare Turnstile** is free to use. You can use a free Cloudflare account to create your Turnstile widget and get both keys.

= How do I add Cloudflare Turnstile to WordPress? =

You can easily add Cloudflare Turnstile to WordPress using the free OlympusGuard plugin. Follow these steps:

* Install and activate OlympusGuard from the WordPress plugin directory.
* Create a free Turnstile widget in your Cloudflare dashboard.
* Navigate to **OlympusGuard → General** in your WordPress dashboard.
* Enter your Cloudflare Turnstile Site Key and Secret Key.
* Click **Verify Keys**, complete the verification, and save your changes.
* Enable CAPTCHA protection for your preferred WordPress forms.

That's it! OlympusGuard will automatically add Cloudflare Turnstile to your selected forms to help prevent spam, bots, and automated submissions. No coding or Cloudflare CDN setup is required.

= How do I create a Site Key and Secret Key in Cloudflare Turnstile? =

* Open [Cloudflare Turnstile](https://dash.cloudflare.com/?to=/:account/turnstile) and click **Add widget**.
* Name the widget, add your website’s hostname, and choose **Managed**.
* Click **Create**, then you'll find the **Site Key** and **Secret Key** there.

For the full setup process, visit the [Cloudflare Turnstile documentation](https://developers.cloudflare.com/turnstile/get-started/).

= How do I find my existing keys in Cloudflare Turnstile? =

You can find your **Site Key** and **Secret Key** in the Cloudflare dashboard. 

* Open **Turnstile** in your [Cloudflare account](https://dash.cloudflare.com/?to=/:account/turnstile).
* Select your website’s widget, or click **Add widget** to create one for your domain.
* Copy the **Site Key** and **Secret Key** into **OlympusGuard → General**.
* Click **Verify Keys**, then **Save changes**.

For the full setup process, visit the [Cloudflare Turnstile documentation](https://developers.cloudflare.com/turnstile/get-started/).

= Can I test the Turnstile protection without using my real keys? =

You can test Cloudflare Turnstile protection using with Cloudflare's test keys. You can find the test keys in the [Turnstile Test Key page](https://developers.cloudflare.com/turnstile/troubleshooting/testing/).

= Do I need to use Cloudflare CDN to use OlympusGuard? =

No. You can use Cloudflare Turnstile without using Cloudflare CDN, changing your domain's nameservers, or transferring your domain to Cloudflare.

= Is OlympusGuard an alternative to Google reCAPTCHA? =

Yes. OlympusGuard uses Cloudflare Turnstile, a free and privacy-friendly alternative to Google reCAPTCHA that helps protect your website without traditional CAPTCHA puzzles.

= Can I enable CAPTCHA protection for specific forms only? =

Yes. OlympusGuard allows you to enable or disable Cloudflare Turnstile protection individually for supported WordPress forms and third-party integrations.

= Does comment protection work with the WordPress REST API? =

Yes. Include the challenge response as `olympusguard_token` in the JSON or form body when creating a comment, unless the signed-in exemption applies. XML-RPC comments, trackbacks, and pingbacks are outside this protection.

= What happens if Cloudflare is unavailable? =

Protected forms need a valid Turnstile response. Visitors can retry once Cloudflare is available again.

= How can I regain access if I can't log in? =

Back up `wp-config.php` and add `define( 'OLYMPUSGUARD_DISABLE', true );` before WordPress loads. Sign in and turn off login protection. Remove the line and test your keys before turning login protection back on.

== Screenshots ==

1. General settings with Cloudflare Turnstile key configuration.
2. Appearance settings with live widget previews and customization options.
3. WordPress Forms with individual form protection controls.
4. Integrations with supported third-party plugins.
5. Advanced settings with rate limiting and additional protection controls.

== Changelog ==

= 1.0.0 =
* Initial release.
* Added Cloudflare Turnstile protection for WordPress login, registration, password reset, and password-protected content forms.
* Added comment spam protection, including REST API submissions.
* Added WordPress Multisite support.
* Added Contact Form 7 integration.
* Added built-in Turnstile key verification.
* Added customizable widget themes, sizes, languages, and live previews.
* Added customizable verification error messages.
* Added secure server-side token verification.
* Added optional IP-based rate limiting.
* Added logged-in user exemption.
* Added individual form protection controls.
* Added configuration-based credential management.
* Added an emergency protection disable option.

== Upgrade Notice ==
Update OlympusGuard to the latest stable version.
