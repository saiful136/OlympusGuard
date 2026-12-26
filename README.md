# OlympusGuard

![Version 1.0.0](https://img.shields.io/badge/version-1.0.0-315ba8)
![WordPress 6.5 or later](https://img.shields.io/badge/WordPress-6.5%2B-21759b)
![PHP 8.1 or later](https://img.shields.io/badge/PHP-8.1%2B-777bb4)
[![GPLv3 or later](https://img.shields.io/badge/license-GPLv3%2B-287a47)](LICENSE)

OlympusGuard uses Cloudflare Turnstile to help protect WordPress forms from spam and automated submissions. Choose which forms to protect in your dashboard. All forms start with protection off.

When a visitor submits a protected form, WordPress checks the Turnstile response with Cloudflare. With live keys, OlympusGuard also checks that the response matches the expected hostname and form action.

## Features

- Free Cloudflare Turnstile integration
- WordPress login protection
- User registration protection
- Lost-password request and password reset protection
- Comment spam protection
- Turnstile verification for password-protected posts and pages
- Contact Form 7 integration
- WordPress Multisite account and site signup protection
- REST API comment protection
- Customizable widget theme, language, and size
- Live widget and error message previews
- Built-in Site Key and Secret Key verification
- Custom verification error messages
- Per-IP rate limiting across protected forms
- Optional verification exemptions for logged-in users
- Server-side token verification with hostname and form action checks for live keys
- Emergency override to restore dashboard access
- Credential management through WordPress or `wp-config.php`

## Supported forms

| Form | Coverage |
| --- | --- |
| Login | Standard WordPress browser login. With protection enabled, XML-RPC clients must use a WordPress Application Password. |
| Registration | New WordPress user accounts and Multisite account and site signups. |
| Password recovery | Both the lost-password request and the form for choosing a new password. |
| Comments | Standard comment forms and new comments submitted through the REST API. XML-RPC comments, trackbacks, and pingbacks are excluded. |
| Password-protected content | Forms used to unlock posts and pages. |

## Integrations

To protect Contact Form 7 submissions, turn off its built-in Turnstile integration. Then enable **Contact Form 7** under **OlympusGuard → Integrations** and select **Save Changes**.

## Requirements

- WordPress 6.5 or later
- PHP 8.1 or later
- A Cloudflare account and a Turnstile widget for your site's hostname

## Installation

1. On GitHub, select **Code → Download ZIP**.
2. In WordPress, open **Plugins → Add New Plugin → Upload Plugin**. Choose the ZIP, select **Install Now**, then activate OlympusGuard.
3. In the [Cloudflare Turnstile dashboard](https://dash.cloudflare.com/?to=/:account/turnstile), create a **Managed** widget for your hostname or select an existing widget. Copy the Site Key and Secret Key.
4. Open **OlympusGuard → General**, enter both keys, and select **Verify Keys**. Complete the challenge, then select **Save Changes** within five minutes.
5. Open **OlympusGuard → WordPress Forms**, enable the forms you want to protect, and select **Save Changes**.

If you enable login protection, keep your dashboard open and test signing in through a private browser window before signing out.

## Configuration

### Widget appearance

Under **Appearance**, choose a theme, language, and size. Public forms use the size you select. Choose **Normal** for a standard widget, **Compact** for narrow forms, or **Full width** to fit the available space.

Select **Save Changes** to apply the widget settings. To customize the verification error, edit the message and select **Save Message**. Leave the field blank to use the default message.

### Rate limiting

Under **Advanced → Rate limiting**, enter the number of verification attempts allowed per IP address per minute and select **Save Changes**. The default is **0 (unlimited)**.

For example, a limit of `10` allows ten checks across all protected forms on the site in one clock minute. The next check is blocked until the next minute begins. Both successful and failed checks count. Loading a form and verifying keys in the dashboard are excluded.

OlympusGuard uses the address WordPress receives in `REMOTE_ADDR`. Visitors who share an IP address share the same allowance.

### Configuration constants

Define these constants in `wp-config.php` before WordPress loads.

| Constant | Purpose |
| --- | --- |
| `OLYMPUSGUARD_SITE_KEY` | Public site key for the Turnstile widget. |
| `OLYMPUSGUARD_SECRET_KEY` | Secret paired with the site key for server-side verification. |
| `OLYMPUSGUARD_DISABLE` | Set to `true` to suspend protection while recovering access. |

Define both key constants together. Setting either one switches credential management to `wp-config.php`. After adding or changing the keys, open **General**, select **Verify Keys**, then **Save Changes**.

## REST API support

When comment protection is enabled, clients creating a comment through `POST /wp/v2/comments` must include a fresh Turnstile response in the JSON or form body unless the signed-in exemption applies.

Render the widget with the site's public key and the action `olympusguard_comments`. Replace the placeholder below with the response from that widget.

```json
{
  "post": 42,
  "content": "Thanks for the guide!",
  "olympusguard_token": "<turnstile-response>"
}
```

A missing or invalid challenge response returns HTTP 403 with the error code `olympusguard_required`. Obtain a fresh response before retrying.

## Developer hooks

The following WordPress filters let developers customize verification.

| Filter | Arguments | Behavior |
| --- | --- | --- |
| `olympusguard_requests_per_minute` | `$limit` | Overrides the site's per-IP limit. Return `0` for unlimited attempts. |
| `olympusguard_verify_timeout` | `$seconds` | Sets the Siteverify timeout in seconds. Defaults to 4, with a range of 1–30. |
| `olympusguard_allowed_hostnames` | `$hosts` | Sets accepted response hostnames. Defaults to the hosts in the WordPress home and site URLs. |
| `olympusguard_site_identity` | `$identity` | Adjusts the host, port, and path values used to associate verified keys with the site. |
| `olympusguard_skip_capability` | `$capability`, `$form` | Requires a capability for the signed-in exemption. An empty string allows any signed-in user. |
| `olympusguard_skip_verification` | `$skip`, `$form`, `$user_id` | Return `false` to require verification for an otherwise exempt user. |
| `olympusguard_validate_ajax_comment` | `$verify`, `$data` | Controls verification for AJAX comments. By default, checks submissions that match the core comment form. |

## Privacy and external services

The browser loads Turnstile from `challenges.cloudflare.com` for protected forms, key verification, and widget previews. Before setup, select **Load previews from Cloudflare** to start previews. Once keys are verified and protection is available, opening **Appearance** loads previews automatically using public test site keys.

Cloudflare receives browser and network information, including the visitor's IP address. WordPress sends the challenge response and widget secret to Siteverify. It omits form contents and the optional visitor IP field. OlympusGuard discards visitor challenge tokens after verification and collects no analytics.

WordPress stores settings and keys in its database by default. Administrators can use the eye button to reveal a saved secret. Secrets managed through `wp-config.php` stay masked in the dashboard.

When rate limiting is enabled, OlympusGuard stores a local counter under a keyed hash of the IP address and current minute. The counter expires after one minute.

See [Cloudflare's terms](https://www.cloudflare.com/terms/), [privacy policy](https://www.cloudflare.com/privacypolicy/), and [Turnstile privacy information](https://www.cloudflare.com/turnstile-privacy-policy/).

## Troubleshooting

- **Key verification fails.** Check that both keys belong to the same widget and that Cloudflare allows your hostname. Verify and save the keys again after a site move.
- **Testing locally.** OlympusGuard accepts [Cloudflare test keys](https://developers.cloudflare.com/turnstile/troubleshooting/testing/) when the WordPress environment type is `local` or `development`.
- **Cloudflare is unavailable.** Protected forms require a valid response. Retry when the service recovers.

### Recover dashboard access

If verification prevents you from signing in, back up `wp-config.php` and add this line before WordPress loads.

```php
define( 'OLYMPUSGUARD_DISABLE', true );
```

Sign in, turn off login protection under **WordPress Forms**, and save. Remove the line from `wp-config.php`, then verify and save your keys before enabling login protection again.

For more setup guidance, open **OlympusGuard → Help & Support**.

## Uninstallation

Deleting OlympusGuard through WordPress clears database-stored credentials and resets form protection. By default, WordPress retains preferences such as widget appearance, the error message, and the rate limit.

To clear these preferences too, enable **Advanced → Remove data on uninstall** and save before deleting the plugin. On Multisite, cleanup runs across all sites and respects each site's preference. Remove any OlympusGuard constants from `wp-config.php` separately.

## License

OlympusGuard is licensed under the [GNU General Public License v3 or later](LICENSE).
