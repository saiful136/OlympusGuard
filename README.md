# OlympusGuard

Add Cloudflare Turnstile to your WordPress site to help protect forms from spam and automated submissions.

OlympusGuard lets you choose which WordPress forms to protect. It verifies Turnstile responses with Cloudflare before accepting protected submissions.

## Features

- Protect WordPress login, registration, password reset, comments, and password-protected post forms.
- Protect Multisite account and site signup forms.
- Protect WordPress REST API comment submissions.
- Customize the Turnstile widget’s theme, size, and language.
- Preview the widget and customize the verification error message.
- Choose which forms to protect. Protection options are off by default.
- Recover access if you accidentally lock yourself out.

## Requirements

- WordPress 6.5 or later
- PHP 8.1 or later

## Install and set up

1. On GitHub, open **Code** and choose **Download ZIP**.
2. In WordPress, go to **Plugins → Add New Plugin → Upload Plugin**. Select the downloaded ZIP, install it, and activate OlympusGuard.
3. In your [Cloudflare Turnstile dashboard](https://dash.cloudflare.com/?to=/:account/turnstile), create a widget for your website’s hostname. Choose **Managed**, then copy its Site Key and Secret Key.
4. In WordPress, open **OlympusGuard → General**. Enter the keys, choose **Verify Keys**, then **Save changes**.
5. Open **WordPress Forms** and enable protection for the forms you want. For Contact Form 7, turn off its built-in Turnstile integration, then enable Contact Form 7 in **Integrations**.

For Cloudflare’s full setup instructions, see the [Turnstile documentation](https://developers.cloudflare.com/turnstile/get-started/).

## Integrations

OlympusGuard supports Contact Form 7 for now. To use it, turn off Contact Form 7's built-in Turnstile integration. Then enable Contact Form 7 in the OlympusGuard **Integrations** tab.

We're working on more integrations for popular form builders, payment plugins, learning management systems (LMS), and community plugins. We plan to make them available soon.

## REST API comments

When creating a comment through the WordPress REST API, include the Turnstile response in the request body as `olympusguard_token`, unless the signed-in user exemption applies.

XML-RPC comments, trackbacks, and pingbacks are not covered by comment protection. When login protection is enabled, XML-RPC clients need to use a WordPress Application Password.

## If you can’t log in

Back up `wp-config.php`, then add this line before WordPress loads:

```php
define( 'OLYMPUSGUARD_DISABLE', true );
