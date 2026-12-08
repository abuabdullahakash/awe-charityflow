=== AWE CharityFlow Master ===
Contributors: abuabdullahakash
Donate link: https://www.linkedin.com/in/akash-wpexpert
Tags: charity, donation, peer-to-peer, volunteer, elementor, stripe, paypal
Requires at least: 5.8
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 4.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Enterprise-grade, lightweight Non-Profit & Peer-to-Peer Volunteer Fundraising Engine with Stripe, PayPal, Automated 501(c)(3) Tax Receipts, and Elementor Dynamic Tags.

== Description ==

AWE CharityFlow Master is a robust, security-hardened, and developer-friendly WordPress plugin built for non-profit 501(c)(3) charities, international volunteer mission trips, and peer-to-peer fundraising campaigns.

= Key Features =
* **Peer-to-Peer Volunteer Fundraising:** Volunteers can launch personalized fundraising pages with target goals, stories, avatars, banners, and Cloudflare Turnstile anti-spam protection.
* **Official Hosted Stripe & PayPal Checkout:** Redirects donors to Stripe Checkout Sessions and PayPal Orders v2 with HMAC-signed return tokens, MySQL `GET_LOCK()` concurrency control, and idempotent transaction recording.
* **AES-256-CBC Encrypted Credential Storage:** Encrypts Stripe Secret Key, PayPal Client Secret, Turnstile Secret Key, and SMTP App Passwords at rest using `wp_salt('auth')`.
* **Elementor Dynamic Tags & Loop Query Filters:** Full suite of Elementor Dynamic Tags (Goal, Raised, Remaining, Percentage, Donors Count, Share Links, Checkout URL) plus dedicated Loop Builder query filters.
* **Instant 501(c)(3) Tax Receipts & Executive Analytics:** Printable tax receipts, offline/manual donation logging, and an interactive Executive Dashboard with campaign filters and donor tiers.
* **Built-In Multi-Provider SMTP Engine:** Asynchronous WP-Cron email notifications and instant AJAX test mail delivery for Gmail, Microsoft 365, and custom SMTP relays.

== Installation ==

1. Download `awe-charityflow.zip` from the latest GitHub Release.
2. Upload `awe-charityflow.zip` via **WordPress Admin > Plugins > Add New > Upload Plugin** and click **Install Now**.
3. Activate the plugin through the **Plugins** menu.
4. Navigate to **CharityFlow > Settings Hub** to configure your Tax ID, Stripe/PayPal credentials, and SMTP settings.

== Shortcodes ==

* `[awe_secure_checkout]` - Displays the dedicated campaign-aware hosted Stripe/PayPal donation checkout and receipt page.
* `[awe_volunteer_form]` - Displays the volunteer campaign registration and submission form.
* `[awe_donate_box]` - Renders a quick sidebar donation widget linking to Secure Checkout.
* `[awe_campaigns_grid count="3"]` - Renders a responsive volunteer campaign cards grid.
* `[awe_documents_list]` - Lists published compliance & 501(c)(3) PDF documents.
* `[awe_campaign_gallery]` - Displays a campaign's multi-photo gallery.

== Changelog ==

= 4.2.0 =
* Security: Blocked `record_test_donation` endpoint when Live payment mode is active (HTTP 403 fail-closed guard + strict gateway allowlist).
* Security: Added AES-256-CBC encryption at rest (`v2::`) for Stripe Secret Key, PayPal Client Secret, Turnstile Secret Key, and SMTP App Password, and masked secrets from HTML `value=""` outputs.
* Security: Fixed Open Redirect in Stripe global checkout `HTTP_REFERER` fallback via `wp_validate_redirect()`.
* Security: Enforced mandatory non-empty `awe_tgate` HMAC time-gate token verification and server-side volunteer fundraising goal bounds validation.
* Security: Upgraded campaign approval AJAX capability check from `edit_posts` to `publish_posts` + per-post `edit_post`.
* Security: Escaped all dynamic donor/volunteer/transaction HTML insertions in Dashboard, Admin JS, and Frontend JS to eliminate Stored XSS.
* Bug Fix: Registered all 12 missing Settings Hub options (`awe_cf_turnstile_*`, `awe_cf_enable_trip_dropdown`, `awe_cf_donate_*`) so all tabs save reliably.
* Bug Fix: Fixed `$1,000+` receipt amount truncation bug (`$1,500.00` displaying as `$1.00`) caused by double `number_format()`.
* Bug Fix: Fixed undefined `$new_raised` PHP warning on global fund donations, Bronze tier `< $100` filter mismatch, `wp_unschedule_hook()` cron cleanup on deactivation, and upload orphan cleanup.
* Packaging: Removed client-specific hardcoded branding (`Global Impact Homes`, sample Tax ID, `.post-209`), added `uninstall.php` & GPLv2 `LICENSE`, updated support for WordPress `5.8 - 7.1` & PHP `7.4 - 8.5`.

= 4.0.4 =
* Registered `[awe_donate_box]`, `[awe_campaigns_grid]`, and `[awe_documents_list]` shortcodes, removed read-path meta writes, and cleaned up dead methods.

= 4.0.3 =
* Transitioned to Elementor Pro Loop-First Architecture and added AJAX FormData submission handling for `[awe_volunteer_form]`.

= 4.0.2 =
* Eliminated external Stripe.js and jQuery frontend dependencies and added Donor Recognition Tier dynamic tag.

= 4.0.1 =
* Hardened with Hosted Checkout redirects (Stripe Checkout Sessions & PayPal Orders v2) plus HMAC time-gate and honeypot protection.
