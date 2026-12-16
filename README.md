# OlympusGuard

Add Cloudflare Turnstile to your WordPress site to help protect forms from spam and automated submissions.

OlympusGuard adds a quick check to the forms you choose to protect. Visitors complete the check before logging in, creating an account, resetting a password, posting a comment, unlocking a password-protected post, or sending a contact form messages. This helps block automated submissions while letting people use your forms as usual.

## Requirements

- WordPress 6.5 or later
- PHP 8.1 or later

## Why use OlympusGuard?

Spam can fill your comments and forms with unwanted submissions. Fake accounts can also create extra work for site owners. OlympusGuard gives you a way to add a check to the forms affected by this activity.

You can set up the plugin in WordPress and choose where protection is needed. You do not need to edit your theme or form code to configure the supported forms.

## Features

- Protect WordPress login, registration, and password reset forms.
- Protect WordPress comments, including comments submitted through the REST API.
- Protect forms for password-protected posts.
- Protect Multisite account and site registration forms.
- Change the Turnstile widget’s theme, size, and language.
- Preview the widget and set the message visitors see when verification fails.
- Choose which forms to protect. Protection is off until you enable it.

## Integrations

OlympusGuard supports Contact Form 7 for now. To use it, turn off Contact Form 7's built-in Turnstile integration. Then enable Contact Form 7 in the OlympusGuard **Integrations** tab.

We're working on more integrations for popular form builders, payment plugins, learning management systems (LMS), and community plugins. We plan to make them available soon.

## Install and set up

1. On GitHub, open **Code** and choose **Download ZIP**.
2. In WordPress, go to **Plugins → Add New Plugin → Upload Plugin**. Select the downloaded ZIP, install it, and activate OlympusGuard.
3. In your [Cloudflare Turnstile dashboard](https://dash.cloudflare.com/?to=/:account/turnstile), create a widget for your website’s hostname. Choose **Managed**, then copy its Site Key and Secret Key.
4. In WordPress, open **OlympusGuard → General**. Enter the keys, choose **Verify Keys**, then **Save changes**.
5. Open **WordPress Forms** and enable protection for the forms you want. For Contact Form 7, turn off its built-in Turnstile integration, then enable Contact Form 7 in **Integrations**.

For Cloudflare’s full setup instructions, see the [Turnstile documentation](https://developers.cloudflare.com/turnstile/get-started/).

## REST API comments

When creating a comment through the WordPress REST API, include the Turnstile response in the request body as `olympusguard_token`, unless the signed-in user exemption applies.

XML-RPC comments, trackbacks, and pingbacks are not covered by comment protection. When login protection is enabled, XML-RPC clients need to use a WordPress Application Password.

## If you can’t log in

Back up `wp-config.php`, then add this line before WordPress loads:

```php
define( 'OLYMPUSGUARD_DISABLE', true );
```

Sign in to WordPress and turn off login protection in OlympusGuard. Remove the line from `wp-config.php`, then verify your keys before turning login protection back on.

## Privacy

The Turnstile widget connects to Cloudflare. Cloudflare may receive browser and network information, including a visitor’s IP address. When a visitor submits a protected form, WordPress sends the Turnstile response and Secret Key to Cloudflare for verification. The form’s text is not included in that verification request.

OlympusGuard stores its settings and Secret Key in WordPress by default. You can store both keys in `wp-config.php` using the `OLYMPUSGUARD_SITE_KEY` and `OLYMPUSGUARD_SECRET_KEY` constants. OlympusGuard does not collect analytics.

Read Cloudflare’s [privacy policy](https://www.cloudflare.com/privacypolicy/) and [Turnstile privacy information](https://www.cloudflare.com/turnstile-privacy-policy/).

## Help and support

Open **OlympusGuard → Help & Support** in your WordPress dashboard for setup guidance and answers to common questions.

## License

OlympusGuard is licensed under the GNU General Public License v3 or later.
