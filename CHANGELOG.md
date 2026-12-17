# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [2.0.3] - 2026-12-18

### Added
- **Prime Bank Gateway & Auto-Verify:** Built-in Prime Bank gateway module with official logo, credit SMS parser (`PRIME BANK` / `PRIMEBANK`, safely rejecting debit & interest alerts), BanglaQR settlement support, and Companion App icon/sender support.
- **DGePay & TallyPay SMS Support:** Added DGePay (`DGePay`, `09678-000005`, Bangla & English SMS formats) and TallyPay (`TallyPay`) SMS parsers, BanglaQR settlement options, iOS Shortcuts auto-detection, and Companion App support.
- **BanglaQR Unique Micro-Amount (Anti-Conflict):** Smart on-demand paisa suffixes (`+0.15` to `+0.99`) on concurrent Dynamic BanglaQR checkouts so simultaneous same-amount orders verify instantly without conflict while preserving original merchant order amounts.
- **Smart Auto-Update Toggle:** Idle-traffic-aware automatic update toggle in System Settings → Update with live CSRF sync.
- **Smooth Gateways Reordering (SortableJS):** Paymently/Filament-style minimalist reorder mode (`⇅` → `✓`, `=` handle, silent background save) and backend `gateways-reorder` persistence.
- **Admin & Checkout UI Polish:** Unified `30px` (`24px` mobile) dark page headings, raised Filament-style input borders, centered responsive checkout layout, and redesigned fintech Payment Details screen in the Companion App.

### Security & Fixes
- **Universal SMS Date/Time Anti-Spoofing:** Enforced strict past/future date and timestamp validation across all MFS, Bank, and BanglaQR gateways (handling both letter-month and numeric date formats), holding tampered/mismatched dates in `Awaiting review`.
- **Audit Hardening:** Fixed `HTTP_HOST` spoofing in `ppIsLocalDevServer()`, blocked Companion `delete-sms-data` from deleting `used` payment evidence, JSON-encoded inline JS return URLs to prevent Stored XSS, moved payment-link stock decrement after input validation with safe `json_encode` for `customer_info`, fixed legacy SMS `brand_id` auto-backfill on upgrade, fixed `companion_review_devices` `device_row` lookup, enabled `Bank` SMS create/edit in Admin, fixed iOS Shortcuts Prime Bank/TallyPay detection order, and fixed `brands`/`brand_id` timezone lookup in Companion `account-information`.

## [2.0.2] - 2026-12-17

### Added
- **Full 2-Way Interactive Telegram Admin Bot:** Approve/Reject pending payments with optional 2-step confirmation, view structured Payment Details, Customer Info, and Proof Slip directly in Telegram, paginated `/pending` & `/recent` queues, `/stats`, `/find`, multi-Chat ID support, and auto-registered HTTPS webhooks.
- **Janata Bank PLC Gateway & Auto-Verify:** Built-in Janata Bank gateway module, official logo, SMS credit parser (`JANATA BANK` / `JBPLC`), BanglaQR settlement support, and iOS Shortcut auto-detection.
- **1-Click Send Test Email:** Live SMTP delivery test card inside Brand Settings → SMTP Settings with automatic Gmail App Password space stripping and exact PHPMailer error reporting.
- **BanglaQR Optional Sender Last-4 Verification:** Optional popup verification matching Amount + Last 4 Digits, smooth draining green redirect progress bar, and fail-closed settlement provider security.
- **Auto Whole-Taka Rounding for BDT:** Automatically rounds fractional BDT checkout totals up to whole Taka while keeping 2-decimal precision for non-BDT currencies.
- **Smart Top Notice & Update Bar + Multi-Brand Workspace Switcher:** Redesigned scrollable brand switcher with instant search and remote/auto-update announcement bar.
- **Upgraded Default Payment Link Modal:** 1-tap Active/Paused toggle, branded QR with centered logo, and clean WhatsApp/Copy share bar.
- **Deep `Ctrl+K` Command Palette:** 41+ indexed admin pages, deep settings, and quick actions with multi-word smart keyword ranking.
- **Official Portal Handshake:** Integrity headers (`X-PP-Engine`, `X-PP-Portal-Sig`) for Companion App `v2.0.3+` verification.
- **Auto Cleanup & Hard-Refresh Updater:** System updates automatically remove obsolete Profess0rPay files from prior versions (while preserving `pp-config.php`, `pp-media/`, and user files), reset OPcache, and perform a clean full-tab hard refresh at 100%.

### Security & Fixes
- Enforced strict MFS TrxID format validation (`bKash`/`Upay`/`Pathao`: 10-char mixed uppercase, `Nagad`: 8-char mixed uppercase, `Rocket`: 10 digits) and live length-aware Verify button states.
- Fixed overpayment upper-bound check in `verifyGatewayPaymentTolerance()` when `overpaid_tolerance = 0`, added universal 2-layer SMS timestamp anti-replay, strict post-checkout auto-poll windows, wildcard/short-number `LIKE` blocking, multi-brand `brand_id` SMS isolation, and concurrent same-amount conflict protection.
- Fixed Bank & BanglaQR auto-verify so merchant masked bank account numbers are no longer displayed as the customer's `Sender` / `From` (shows real `from` payer when present in Bank SMS, otherwise cleanly hides/omits Sender).
- Clarified **Balance Verification** as MFS-wallets-only (hiding legacy bank rows cleanly), fixed `pp_device` table query typo on Dashboard, fixed mobile horizontal scrolling in **System Logs** to prevent column overlap, and improved checkout brand logo border contrast in `twenty-six`.
- Added shimmer skeleton page loader, unified `‹ Back` buttons, clickable GitHub release links, first-time Dashboard setup checklist, empty checkout guard, and removed hardcoded local LAN IP from Connect Device.

## [2.0.1] - 2026-12-09
### Added
- **Real-Time System Updater Progress & Refresh Guard (`class-updater.php`, `update.php`):** Replaced the fake timer-based progress bar (which stalled at 93%) with live server-side progress streaming (`MB` downloaded, files extracted, files installed), a 4-stage live progress pill tracker (`Download → Extract → Install → Finalize`), an amber **"do not refresh/close"** warning banner, `beforeunload` tab-close protection, and `session_write_close()` + `ignore_user_abort(true)` for non-blocking, resilient updates.
- **Auto-Redirect on Pending Payment (Global & Per-Gateway):** Added a brand-level **Auto-Redirect on Pending Payment** toggle (OFF by default) with configurable delay (`1–60` seconds + `2s / 3s / 5s / 10s` presets) in **Brand Settings → General Settings → Automation & Features**, plus per-gateway override (`Use Global / Enable / Disable` + custom delay) in **Gateways → Edit Gateway → Advanced**. Webhooks still fire automatically when approved later.
- **Redesigned System Requirements Page (`pp-requirement.php`):** Rebuilt with a clean 2-column Bento layout, enlarged `46px` brand logo, `X / Y Passed` compatibility progress bar, neutral Light/Dark palette, failed-first sorting with 1-line fix hints, and a **Re-check Requirements** button.
- **Companion App v2.0.2 Backend Support:** Extended `pp-companion-payments.php` with `customer_name`, `customer_email`, `customer_phone`, and `source` for the Payment Details screen, and exposed `brand_logo` in `account-information` so the Companion App displays your brand logo on the Home screen.

### Fixed
- **Official Plugins & SDK Hub (`plugins/*.zip`):**
  - **WHMCS (`profess0rpay-whmcs.zip`):** Fixed `Amount mismatch` (HTTP 400) on gateway fees/overpayment, added session-based return-page fallback verification, sets WHMCS invoice status to `Payment Pending` on manual review and automatically reverts `Payment Pending` back to `Unpaid` when a payment is canceled/rejected/failed so clients can pay again, updated `pp_id` regex to `[A-Za-z0-9_\-]{1,64}`, replaced crashing `checkCbTransID()` with safe duplicate check, and added `headers_sent()` JS redirect fallback + `Capsule`/`logActivity` guards.
  - **WooCommerce (`profess0rpay-woocommerce.zip`):** Allowed gateway fees/overpayment without falsely putting orders `on-hold`, automatically moves pending payments to `on-hold` with an order note, and updated `pp_id` regex.
  - **SMM Panel (`profess0rpay-smm.zip`):** Fixed gateway fee/overpayment `Amount mismatch` rejection and updated `pp_id` regex.
  - **PHP & Node.js SDK (`profess0rpay-sdk.zip`):** Updated `pp_id` validation regex in both `Profess0rPay.php` and `profess0rpay.js`.
- **Checkout Live-Approval Redirect Query Param:** Fixed live-polling approval on `checkout-status.php` so `pp_status` updates cleanly from `pending` to `completed` (or `canceled`/`rejected`) before redirecting to the merchant site.
- **Admin Devices Download Fallback:** Fixed the fallback Companion App download URL in `Devices → Download App` to point directly to `profess0r-null/profess0rpay-app/releases/latest`.

## [2.0.0] - 2026-12-05
### Added
- **Official v2.0.0 Plugins & SDK Hub (`/admin/plugins`):** Dedicated authenticated Plugins page with search & category filters, plus 4 rebuilt v2.0.0 packages: **WooCommerce** (Classic + Checkout Blocks + HPOS), **WHMCS**, **SMM Panel** (atomic balance credit), and zero-dependency **PHP & Node.js SDKs**.
- **Dedicated Support Tab (`/admin/support`) & Donate Us (`/admin/donate`):** Separated direct 1-on-1 Telegram Support (`@profess0rpay_bot`), GitHub Star & Bug Reports, and Quick Resources into a dedicated Support page alongside Binance Pay / Bybit Donate cards.
- **Telegram Payment Alerts (`Brand Settings → Telegram Alerts`):** Added per-brand instant Telegram notifications for Completed and Pending Review payments with 1-click `Send Test Alert` and zero database migration.
- **Smart Gateway Rules (`Gateways → Edit`):** Wired per-gateway `Underpaid/Overpaid Tolerance`, `Auto-Pending Above Amount`, `Enable Pending Payment`, and `Pause Payments During Specific Hours` (including overnight windows) into live checkout & verification.
- **Cron Last Run Status & Redesigned SMTP Guide:** Added live `Last run` status pill to `System Settings → Cron Job` and redesigned the SMTP Setup Guide modal with 1-click `Auto-fill Gmail / cPanel Defaults`.
- **Official Android Companion App (`v2.0.1`):** Standalone signed `Profess0rPay.apk` (`com.profess0rpay.app`) supporting 21 MFS & Bank senders (including PathaoPay), native Material UI dialogs, QR scan beep/haptic feedback, and clean onboarding/permissions flow.
- **HMAC-SHA256 Outbound Webhooks & Signing Secret UI:** Outbound webhooks now sign requests with per-brand `X-PP-Signature` + `X-PP-Timestamp` (removing raw API key headers), with Reveal / Copy / 2-click Rotate controls in `Brand Settings → API Settings`.
- **Default Payment Link Control & Code Regeneration:** Added Enable/Disable toggle in System Settings (returns `HTTP 404` when disabled) and 2-click inline `Regenerate` button for the Default Payment Link URL & QR.
- **Reports PDF & CSV Export:** Fixed CSV downloads and added branded A4 PDF export in `/admin/reports`.
- **Unified Filter Drawers, Breadcrumbs & Logs Tabs:** Standardized right-side `offcanvas-end` filter drawers across all 15 admin table pages, auto-hid `0` filter badges, unified `System Logs | Activity Log | Login & Sessions` into a centered 3-tab bar, and added consistent portal breadcrumbs.
- **Modern Cobalt-Blue Admin & Auth Redesign:** Upgraded Admin Login, Forgot Password, 2FA Verification, and the 4-step Fresh Installer with a unified pastel-mesh card layout, clean `10px` form inputs, 6-box OTP inputs, Logo & Favicon Studio Cropper, and full Dark Mode support.
- **Manual-First Multi-Currency & 5-Language Checkout RTL:** Streamlined currency management to 7 essential currencies with centralized conversion helpers, plus 30-day language persistence and automatic RTL direction for Arabic & Urdu.
- **Automatic Installer Cleanup:** Fresh installations automatically remove `install/database.sql` on completion and clean up `install/` on first live login.

### Security
- **Signed Update Package Verification & Admin-Only Imports:** Hardened ZIP update/import with trusted signing key verification, safe path containment checks, and restricted `system-settings-import`, `system-settings-update-download`, and `system-settings-update-install` strictly to the owner `admin` role.
- **Cross-Brand Staff Permission Isolation:** Enforced strict brand-ownership checks and privilege-escalation clamping across all 6 staff permission handlers (`staff-create`, `staff-permissions`, `staff-permission-bulk-action`, `staff-permission-delete`, `staff-brand-add`, `staff-update-permission`).
- **Cross-Brand SMS Data Isolation:** Added `brand_id` scoping to `pp_sms_data` and `pp_device` (with automatic schema migration) so non-admin staff can only access SMS records belonging to their active brand.
- **Database-Backed Login Rate Limiting:** Replaced session-only login failure counters with persistent per-account and per-IP rate limiting.

### Fixed
- **Companion App `Today received` Mismatch:** Fixed `pp-companion-payments.php` query to eliminate `LEFT JOIN pp_payment_push_events` row multiplication and align date filtering (`created_date`) with Admin Dashboard's `Today's Revenue`.
- **Cron `/cron` 404 & Webhook Ref Length:** Fixed `/cron` route matching in `index.php` and expanded `pp_webhook_log.ref` to `VARCHAR(64)`.
- **Multi-Brand Consistency:** Fixed brand creation defaults, customer email receipt brand lookup, brand deletion cleanup across all brand-scoped tables, and transaction bulk-action gateway scoping.
- **Forgot Password SMTP Fallback & 2FA Redirect Fix:** Updated `ppDeliverTemporaryLogin()` to automatically use the Admin Panel's configured Brand SMTP settings when recovery environment variables are not set, and fixed the double `/admin/admin/dashboard` redirect path after 2FA verification.
- **Installer Foreign Key Truncate Fix:** Wrapped fresh-install SQL import & table cleanup with `SET FOREIGN_KEY_CHECKS = 0` to prevent MySQL `1701` errors on `pp_browser_log`.
- **Complete Mobile & Dark Mode Overhaul:** Fixed mobile layouts across Dashboard, Transactions, SMS Data, Devices, Payment Link Default modal, Donate, Support, API Docs, and Auth pages.

## [1.3.4] - 2026-08-31
### Added
- **bKash Tokenized Checkout API Automation:** Seamless direct redirect to official bKash hosted payment page without rendering manual MFS instruction forms.
- **Dynamic Error Logging & Troubleshooting System:** Integrated structured database logging for fatal errors and uncaught exceptions with a dedicated Admin Panel viewer.
- **Receipt Generation & Merchant Auto-Redirect:** Enhanced checkout completion screen with high-resolution downloadable PNG receipts and an animated 8-second countdown progress bar returning to merchant callback.

### Fixed
- Fixed gateway rendering bug in `pp-functions.php` where API-based gateways in the MFS tab mistakenly rendered manual transaction ID input forms.
- Fixed Javascript syntax errors in System Logs caused by unescaped backslashes in JSON strings.
- Fixed Brand Logo updating issue on custom invoice pages.
- Cleaned and updated release build packaging script to exclude all scratch/test/temporary files.

## [1.3.2] - 2026-07-13
### Added
- Integrated PHPMailer to bypass native `mail()` restrictions on shared hosting environments (cPanel/LiteSpeed).
- Added a fully functional graphical SMTP Settings panel in the Admin Dashboard (Brand Settings -> SMTP Settings).
- Added an embedded "SMTP Setup Guide" with bilingual instructions (Bengali/English) to assist users with Gmail and cPanel SMTP configuration.
- Added comprehensive Email & SMTP Documentation to the official `README.md`.

### Fixed
- Fixed critical email delivery bugs causing silent failures when `mail()` was restricted by hosting providers.
- Refactored MFS gateway checkout instructions to dynamically output correct actions (Send Money for Personal, Payment for Merchant, Cash Out for Agent, and Fund Transfer for Cellfin).
- Removed redundant debugging files and optimized the release packaging script.

## [1.3.0] - 2026-07-10
### Added
- Added visual red dot badge for unread notifications in the admin header.
- Fully rebranded all 6 third-party integration plugins (WordPress, WHMCS, SMM) to Profess0rPay.
- Implemented a new Gateway API URL field in all plugins to allow dynamic configuration for self-hosted instances.

### Fixed
- Fixed admin notification JS routing (switched to GET for compatibility).
- Fixed checkout status polling to automatically update the UI every 3 seconds without a full page refresh.
- Fixed the "Make Another Payment" button styling which was overwritten during AJAX status updates.
- Fixed missing favicon in checkout status page to dynamically load the brand's favicon.
- Fixed notification bell visibility issue on mobile devices.
- Fixed "Revenue Overview" graph rendering issue on the dashboard during AJAX navigation.
- Fixed Javascript errors blocking smart redirects after creating or editing a gateway.
- Fixed fresh installation database version mismatch (defaulting to 1.3.0 instead of 1.2.2).
- Fixed checkout auto-verification polling bug where TrxID mode and SMS validity checks were completely ignored by the background AJAX request.
- Fixed SMS regex parsing rules by adding robust fallbacks for bKash, Upay, Tap, Cellfin, OKWallet preventing missing SMS logs.
- Fixed cancel redirect page UI cross icon thickness.
- Updated WooCommerce plugin to bundle the favicon locally.
- Added plugins/ directory for pre-packaged integrations.
## [1.2.3] - 2026-07-09
### Added
- Added domain whitelist security validation for popup checkouts to prevent unauthorized cross-origin payment requests.
- Added dynamic 'Copy to Clipboard' buttons with toast notifications for Transaction ID and Payment Link fields in the Admin Transaction Details modal.
- Added 'Force Re-install' capability to the OTA System Updater, allowing admins to re-download and re-install the current version without needing a version bump.
- Added real-time dynamic AJAX Notification System to the admin dashboard.
- Added new notification triggers: Payment Success, Admin Security Alert, Device Offline Alert, and System Update Available Alert.

### Fixed
- Fixed an API payload bug where popup checkouts failed to capture and save `return_url` in the database.
- Added backward compatibility in the API payload to accept `redirect_url` and `cancel_url` as fallbacks for `return_url`.
- Redesigned Admin Transaction Details modal for a cleaner, compact view by removing unnecessary Bootstrap card headers and box shadows.
- Rearranged transaction data blocks to categorize Financial Data, System Data, and Customer Details logically.

## [1.2.2] - 2026-07-08
### Added
- Added Dynamic Numeric Routing: Visiting purely numeric routes (e.g. `/30`) redirects to the default payment link with a fixed amount. Can be toggled from Admin General Settings.
### Fixed
- Fixed auto-updater bug in `process.php` causing incorrect version checks from the settings table instead of the env table.
- Fixed broken gateway logo previews in the admin panel for locally hosted images.
- Increased font size and adjusted spacing for dashboard action buttons to improve readability on mobile devices.
- Removed the 0.1-second flashing auto-redirect on canceled or rejected payment screens to allow users to review the transaction status or initiate a new payment manually.

## [1.2.1] - 2026-07-08
### Added
- Added custom toast notifications for copying items.
- Added download receipt functionality on the checkout success page.
### Fixed
- Fixed HTML syntax errors in brand settings.
- Restructured `pp_version` from the settings table to the new `env` table.

## [1.0.0] - 2026-07-01
### Added
- Initial Open-Source Release (Profess0rPay).
- 2-Minute Installer (`pp-install`).
- White-label branding capabilities from the Admin panel.
- Built-in payment gateway management (MFS and Manual).
- REST API and Payment Link generation.
- Dynamic check-out page UI based on brand colors.
