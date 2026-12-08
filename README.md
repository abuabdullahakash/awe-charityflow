# AWE CharityFlow Master

Enterprise-grade, lightweight WordPress **Non-Profit & Peer-to-Peer Volunteer Fundraising Engine** with official **Hosted Stripe & PayPal Checkout**, **AES-256 encrypted credential storage**, **automated 501(c)(3) tax receipts**, **multi-provider SMTP delivery**, and **Elementor Dynamic Tags & Loop Query Filters**.

[![Download Plugin ZIP](https://img.shields.io/badge/Download%20Plugin%20ZIP-v4.2.0%20(1--Click%20Install)-2563eb?style=for-the-badge&logo=wordpress&logoColor=white)](https://github.com/abuabdullahakash/awe-charityflow/releases/latest/download/awe-charityflow.zip)

[![CI](https://github.com/abuabdullahakash/awe-charityflow/actions/workflows/ci.yml/badge.svg)](https://github.com/abuabdullahakash/awe-charityflow/actions/workflows/ci.yml)
[![Release](https://img.shields.io/github/v/release/abuabdullahakash/awe-charityflow?label=release)](https://github.com/abuabdullahakash/awe-charityflow/releases/latest)
[![Downloads](https://img.shields.io/github/downloads/abuabdullahakash/awe-charityflow/total?label=downloads)](https://github.com/abuabdullahakash/awe-charityflow/releases)
![WordPress 5.8 - 7.1](https://img.shields.io/badge/WordPress-5.8%20--%207.1-21759b?logo=wordpress&logoColor=white)
![PHP 7.4 - 8.5](https://img.shields.io/badge/PHP-7.4%20--%208.5-777bb4?logo=php&logoColor=white)
![Stripe & PayPal Hosted](https://img.shields.io/badge/Stripe%20%26%20PayPal-Hosted%20Checkout-635bff)
![Elementor Pro Ready](https://img.shields.io/badge/Elementor-Dynamic%20Tags%20%26%20Loops-92003b)
[![License: GPL v2+](https://img.shields.io/badge/License-GPLv2%2B-orange.svg)](LICENSE)

---

## 1-Click Installation

1. Click the blue **Download Plugin ZIP** button above to download `awe-charityflow.zip`.
2. In your WordPress admin dashboard, go to **Plugins → Add New → Upload Plugin**.
3. Upload `awe-charityflow.zip`, click **Install Now**, and then **Activate**.
4. Open **CharityFlow → Settings Hub** in the WordPress admin sidebar to configure your Tax ID, gateways, and SMTP notifications.

---

## Engineering & Security Highlights (`v4.2.0`)

- **Hosted Gateway Security & Test-Mode Gate:** Routes card and wallet payments exclusively through official **Stripe Checkout Sessions** (`checkout.stripe.com`) and **PayPal Orders v2** with fail-closed `record_test_donation()` blocking (HTTP `403`) whenever Live mode is active, HMAC-signed return tokens (`awe_rt`), and `wp_validate_redirect()` referer verification.
- **AES-256-CBC Credential Encryption at Rest:** Encrypts Stripe Secret Key, PayPal Client Secret, Cloudflare Turnstile Secret Key, and SMTP App Password with SHA-256 key derivation over `wp_salt('auth')` (`v2::` envelope) while keeping password inputs masked in admin views.
- **Database Concurrency & Idempotency:** Protects donation recording and global submission quotas using MySQL `GET_LOCK()` / `RELEASE_LOCK()`, transactional `START TRANSACTION` / `COMMIT` / `ROLLBACK`, and duplicate transaction ID checks so simultaneous webhook/redirect returns never double-count campaign totals.
- **Anti-Spam & Bot Defense Stack:** Combines honeypot traps, mandatory HMAC time-gate tokens (`awe_tgate`), optional **Cloudflare Turnstile** verification, per-IP CIDR-validated Cloudflare rate limiting, global hourly campaign quotas, and real MIME inspection via `wp_check_filetype_and_ext()`.
- **Strict Capability & XSS Hardening:** Enforces `publish_posts` + `edit_post` checks on campaign approvals, context-aware HTML escaping (`escHtml()` in Dashboard JS and `.textContent` in Frontend JS), and clean cron/option removal on deactivation & `uninstall.php`.

---

## Features

- **Peer-to-Peer Volunteer Campaign Builder (`[awe_volunteer_form]`):** Supports configured mission trip presets or custom project titles, avatar & banner uploads (`JPG`/`PNG`/`WebP`), target goal validation, admin moderation queue with 1-click Approve & Publish, and automated approval share links.
- **Campaign-Aware Secure Checkout (`[awe_secure_checkout]`):** Dedicated high-performance REST API checkout (`awe-charityflow/v1/*`) with `admin-ajax.php` fallback, preset & custom amounts, instant printable 501(c)(3) PDF receipts, and social sharing.
- **Executive Analytics Dashboard & Offline Donations Ledger:** Live KPI cards, Gold (`$1,000+`), Silver (`$500–$999`), and Bronze (`<$500`) donor tier filtering, searchable donor leaderboard, client-side paginated transaction ledger, and manual/offline cash/check entry synced directly with campaign totals.
- **Async WP-Cron SMTP Engine:** Built-in presets for **Google Workspace / Gmail**, **Microsoft 365 / Outlook**, and custom SMTP relays with idempotent receipt/alert dispatch and 1-click AJAX test email diagnostics.
- **Native Elementor Dynamic Tags, Widgets & Loop Queries:** Works seamlessly inside Elementor Theme Builder and Loop Grids without third-party addons.

---

## Complete User Manual

### 1. Shortcodes

| Shortcode | Purpose | Example |
| :--- | :--- | :--- |
| `[awe_secure_checkout]` | Full hosted Stripe & PayPal donation checkout + receipt screen | `[awe_secure_checkout]` |
| `[awe_volunteer_form]` | Public peer-to-peer volunteer campaign registration form | `[awe_volunteer_form]` |
| `[awe_donate_box]` | Compact sidebar donation widget that forwards donors to Secure Checkout | `[awe_donate_box campaign_id="123"]` |
| `[awe_campaigns_grid]` | Responsive grid of active volunteer fundraising campaigns | `[awe_campaigns_grid count="6"]` |
| `[awe_documents_list]` | Displays published 501(c)(3) / legal PDF compliance documents | `[awe_documents_list]` |
| `[awe_campaign_gallery]` | Multi-photo volunteer trip gallery grid | `[awe_campaign_gallery columns="3"]` |

### 2. Elementor Custom Loop Query IDs

Use these Query IDs in any Elementor Posts / Loop Grid widget sourced from `awe_donation`:

- `campaign_supporters` — Recent supporters for the current campaign (`Single Campaign` template)
- `campaign_gold_donors` — Top/Gold donors (`$250+` or `Gold` tier) for the current campaign
- `gold_donors` — Sitewide Gold donors (`$1,000+`)
- `silver_donors` — Sitewide Silver donors (`$500 – $999.99`)
- `bronze_donors` — Sitewide Bronze donors (`<$500`)
- `all_donors` — All sitewide donations ordered newest-first

### 3. Configuring Payments & SMTP

1. Go to **CharityFlow → Settings Hub → General** to set your organization **Federal TAX ID**, **Currency Symbol**, **Admin Notification Email**, **Dedicated Secure Checkout Page**, and optional **Cloudflare Turnstile** keys.
2. Open **Payment Gateways** to toggle between **Test / Demo Simulation Mode** and **Live Production Gateway Mode**, and enter your **Stripe** (`pk_live_*` / `sk_live_*`) and **PayPal** (`Client ID` / `Secret`) credentials.
3. Open **SMTP Mailer** to enable authenticated delivery for Gmail, Microsoft 365, or custom SMTP servers, then send a test email directly from the settings panel.

---

## Architecture

```text
awe-charityflow-master/
├── awe-charityflow.php            # Plugin bootstrap, asset scoping & lifecycle hooks
├── uninstall.php                  # Safe option/transient/cron cleanup preserving audit posts
├── readme.txt                     # WordPress.org plugin directory readme
├── CHANGELOG.md                   # Release notes
├── admin/
│   ├── class-admin-settings.php   # AES-256 secret helpers, settings API, approvals & ledger sync
│   └── views/                     # Dashboard, Settings Hub & Manual Donation screens
├── includes/
│   ├── class-post-types.php       # CPTs (`awe_campaign`, `awe_document`, `awe_donation`) & taxonomy
│   ├── class-meta-boxes.php       # Campaign & PDF document admin meta boxes
│   ├── class-frontend-form.php    # Volunteer signup form, Turnstile, MIME checks & quota guards
│   ├── class-secure-checkout.php  # REST/AJAX Hosted Stripe & PayPal checkout, GET_LOCK() & receipts
│   ├── class-smtp-mailer.php      # PHPMailer presets & async WP-Cron notification workers
│   └── class-shortcodes.php       # Shortcode renderers & conditional toast injection
├── elementor/
│   ├── class-elementor-init.php   # Dynamic tag & widget registration
│   ├── class-elementor-queries.php# Recursion-safe Elementor loop query filters
│   ├── dynamic-tags/              # 29 Elementor Dynamic Tags for campaigns, donors & sharing
│   └── widgets/                   # Custom Elementor widgets (`widget-donation-box.php`, etc.)
└── assets/                        # Vanilla JS & CSS (admin, frontend, hosted checkout)
```

---

## Verification & Compatibility

- **PHP CI Matrix:** Verified syntax checks (`php -l`) across all PHP files on **PHP 7.4, 8.1, 8.2, 8.3, 8.4, and 8.5** via [GitHub Actions](.github/workflows/ci.yml).
- **JavaScript Lint:** Verified syntax checks (`node --check`) on `assets/js/admin.js`, `assets/js/frontend.js`, and `assets/js/secure-checkout.js`.
- **WordPress Target:** Built and updated for **WordPress 5.8 through 7.1**.

---

## Author & License

- **Author:** Abu Abdullah Akash ([GitHub](https://github.com/abuabdullahakash) · [LinkedIn](https://www.linkedin.com/in/akash-wpexpert))
- **License:** [GPLv2 or later](LICENSE)
