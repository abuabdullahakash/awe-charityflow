# Changelog

All notable changes to **AWE CharityFlow Master** are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [4.2.0] - 2026-12-08

### Security
- **Enforced Test/Live Mode Gate on Test Endpoint:** `AWE_CF_Secure_Checkout::record_test_donation()` now fails closed with HTTP `403` whenever `awe_cf_payment_mode` is set to `'live'`, preventing unauthenticated callers from creating simulated donations or 501(c)(3) receipts in production.
- **AES-256-CBC Encryption at Rest:** Added `encrypt_secret()`, `decrypt_secret()`, `get_secret()`, and `sanitize_secret_option()` in `AWE_CF_Admin_Settings` using `wp_salt('auth')` key derivation and `v2::` ciphertext framing for `awe_cf_stripe_secret_key`, `awe_cf_paypal_client_secret`, `awe_cf_turnstile_secret_key`, and `awe_cf_smtp_password`. Secret inputs in Settings Hub no longer expose stored values in HTML `value=""` attributes.
- **Open Redirect Prevention:** Validated `HTTP_REFERER` in `create_stripe_intent()` via `wp_validate_redirect()` so gateway return tokens cannot be redirected off-site.
- **Mandatory Time-Gate & Goal Validation:** Rejected missing `awe_tgate` tokens in `checkout_data()`, enforced server-side `min_goal`/`max_goal` bounds in `AWE_CF_Frontend_Form::handle_ajax_submission()`, and verified `UPLOAD_ERR_OK` + orphan attachment cleanup on failure.
- **Privilege Escalation Fix:** Upgraded `handle_ajax_approve_campaign()` capability requirement from `edit_posts` to `publish_posts` paired with per-post `current_user_can('edit_post', $post_id)`.
- **Stored XSS Mitigation:** Added `escHtml()` escaping across `admin/views/dashboard-view.php` donor & transaction tables, safe DOM construction in `assets/js/admin.js`, and `.textContent` assignments in `assets/js/frontend.js`.

### Fixed
- **Missing Settings Registration (12 Options):** Registered `awe_cf_turnstile_site_key`, `awe_cf_turnstile_secret_key`, `awe_cf_enable_trip_dropdown`, and all 9 `awe_cf_donate_*` options so every tab in Settings Hub persists properly.
- **Large Donation Receipt Formatting (`$1,000+`):** Removed duplicate `number_format((float) ...)` cast in checkout receipt rendering so amounts like `$1,500.00` no longer truncate to `$1.00`.
- **Global Fund & Dashboard Bugs:** Initialized `$new_raised` cleanly for global (`campaign_id = 0`) donations, fixed Bronze tier filter (`< 500` instead of `100..499`), validated offline `donation_date` (`YYYY-MM-DD`), invalidated campaign donor object cache on manual add/trash/untrash, and switched deactivation cron cleanup to `wp_unschedule_hook()`.

### Changed & Packaging
- **De-Branded Public Release:** Replaced client-specific references (`Global Impact Homes`, sample Tax ID, `GIH-` prefix, `.post-209` CSS rule) with configurable site/organization values (`get_bloginfo('name')`, `CF-` prefix).
- **Lifecycle & Compatibility:** Added `uninstall.php` cleanup script, GNU GPLv2 `LICENSE`, GitHub Actions PHP `7.4 - 8.5` + JS CI workflow, 1-click ZIP release workflow, and updated compatibility to **WordPress `5.8 - 7.1`**.

## [4.0.4] - 2026-04-01
- Registered missing shortcodes (`[awe_donate_box]`, `[awe_campaigns_grid]`, `[awe_documents_list]`), removed read-path meta writes in `tag-donors-count.php`, and cleaned up unreachable methods.

## [4.0.1 - 4.0.3] - 2026-03-01
- Introduced hosted Stripe Checkout Sessions & PayPal Orders v2 flow, Elementor Pro Loop-First architecture, HMAC time-gate, and MySQL `GET_LOCK()` concurrency control.
