=== OlympusGuard – CAPTCHA & Spam Protection with Cloudflare Turnstile ===
Contributors: saiful136
Tags: turnstile, captcha, cloudflare turnstile, spam protection, reCAPTCHA 
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 1.0.0
License: GPLv3
License URI: https://www.gnu.org/licenses/gpl-3.0.en.html

Add Cloudflare Turnstile to your WordPress site as a free alternative to Google reCAPTCHA and protect your site from spam and bots.

== Description ==

**OlympusGuard – CAPTCHA & Spam Protection with Cloudflare Turnstile** is a WordPress plugin that helps prevent spams, bots, and automated submissions. 

It’s a simple Cloudflare Turnstile plugin that lets you choose which forms to protect, including login, registration, password reset, comments, and forms for password-protected posts.

== Key Features of OlympusGuard ==

= Protect login and signup forms =

Add a CAPTCHA to the standard WordPress login, registration, and password reset forms. Turn on each option separately. On WordPress Multisite, registration protection also covers the built-in account and site signup forms.

When login protection is on, XML-RPC clients need a WordPress Application Password.

= Reduce comment spam =

Website visitors will be have to pass Turnstile for new comments posted through the standard WordPress comment form or the WordPress REST API. You can let signed-in users skip the challenge.

= Protect password-protected posts =

Add Turnstile to the form visitors use to unlock a protected post. Visitors complete the challenge and enter the post password.

= Preview and customize the widget =

You can customize the widget theme, size, and language. You can preview the widget, write your own verification error message, and previwe how the final version will look in yoru live site.

Before you save your keys, the plugin asks you to complete a test challenge. When visitors submit a protected form, WordPress checks the response with Cloudflare. For live keys, it also checks that the response belongs to the right hostname and form.

== Integrations ==

OlympusGuard supports Contact Form 7 for now. To use it, turn off Contact Form 7's built-in Turnstile integration. Then enable Contact Form 7 in the OlympusGuard **Integrations** tab.

We're working on more integrations for popular form builders, payment plugins, learning management systems (LMS), and community plugins. We plan to make them available soon.

== Installation ==

* In your WordPress dashboard, go to **Plugins → Add New Plugin**.
* Search for **OlympusGuard – CAPTCHA & Spam Protection with Cloudflare Turnstile**, or choose **Upload Plugin** to select the downloaded ZIP.
* Click **Install Now**.
* Click **Activate**.

== Frequently Asked Questions ==

= Is OlympusGuard free? =

Yes. **OlympusGuard – CAPTCHA & Spam Protection with Cloudflare Turnstile** is free to use. You can use a free Cloudflare account to create your Turnstile widget and get both keys.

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

= Can I try the Turnstile protection without using my real keys? =

You can test Cloudflare Turnstile protection using with Cloudflare's test keys. You can find the test keys in the [Turnstile Test Key page](https://developers.cloudflare.com/turnstile/troubleshooting/testing/).

= Does comment protection work with the WordPress REST API? =

Yes. Include the challenge response as `olympusguard_token` in the JSON or form body when creating a comment, unless the signed-in exemption applies. XML-RPC comments, trackbacks, and pingbacks are outside this protection.

= What happens if Cloudflare is unavailable? =

Protected forms need a valid Turnstile response. Visitors can retry once Cloudflare is available again.

= How can I regain access if I can't log in? =

Back up `wp-config.php` and add `define( 'OLYMPUSGUARD_DISABLE', true );` before WordPress loads. Sign in and turn off login protection. Remove the line and test your keys before turning login protection back on.

== Screenshots ==

1. General — Enter and verify your Turnstile keys.
2. Appearance — Preview the widget and customize the verification error message.
3. WordPress Forms — Choose which built-in WordPress forms to protect.
4. Integrations — Manage protection for supported plugins.

== External Services ==

OlympusGuard uses [Cloudflare Turnstile](https://www.cloudflare.com/products/turnstile/) to check for bots. Your browser loads the widget from `challenges.cloudflare.com` when you verify keys, open the Appearance tab, or visit a protected form. 

Cloudflare receives browser and network information, including the visitor's IP address. The Widget preview and Error preview use public test site keys.

When you verify keys or submit a protected form, WordPress sends the challenge response and widget secret to Cloudflare Siteverify. 

OlympusGuard keeps the submitted form text in WordPress and leaves out the optional visitor IP field in that request.

* [Cloudflare terms](https://www.cloudflare.com/terms/)
* [Cloudflare privacy policy](https://www.cloudflare.com/privacypolicy/)
* [Turnstile privacy information](https://www.cloudflare.com/turnstile-privacy-policy/)

== Privacy ==

OlympusGuard stores your settings and Secret Key in WordPress by default. You can keep the keys in `wp-config.php` by defining `OLYMPUSGUARD_SITE_KEY` and `OLYMPUSGUARD_SECRET_KEY` together.

Key setup verification expires after five minutes and can only be used once in the WordPress session that requested it. The plugin discards visitor challenge tokens after verification and collects no analytics.

== Changelog ==

= 1.0.0 =
* Initial release.
* Added Cloudflare Turnstile to WordPress login, registration, password reset, and password-protected post forms.
* Added protection for comments, including REST API submissions, and Multisite signups.
* Added Contact Form 7 integration.
* Added key verification, widget previews, and customizable widget settings and error messages.
* Added per-form protection controls and an emergency disable option.

== Upgrade Notice ==
Update OlympusGuard to the latest stable version.
