# Profess0rPay v2.0.0

A major milestone release introducing a redesigned Cobalt-Blue & Dark Mode Admin Panel, 4 official v2.0.0 plugins/SDKs, the standalone Android Companion App (`v2.0.1`), Telegram Payment Alerts, Smart Gateway Rules, and comprehensive multi-brand security hardening.

---

## Highlights

- **4 Official v2.0.0 Plugins & SDKs (`/admin/plugins`):** Ready-to-install packages for **WooCommerce** (Classic + Checkout Blocks + HPOS), **WHMCS**, **SMM Panel**, and zero-dependency **PHP & Node.js SDKs**.
- **Official Android Companion App (`v2.0.1`):** Standalone signed `Profess0rPay.apk` (`com.profess0rpay.app`) supporting **21 official MFS & Bank senders**, QR pairing with audio/haptic feedback, and strict privacy filtering.
- **Telegram Payment Alerts (`Brand Settings → Telegram Alerts`):** Instant per-brand notifications for Completed & Pending Review payments with 1-click `Send Test Alert`.
- **Smart Gateway Rules (`Gateways → Edit`):** Per-gateway Underpaid/Overpaid Tolerance, Auto-Pending Above Amount, Unmatched Pending toggle, and Scheduled Pause Hours (including overnight windows).
- **HMAC-SHA256 Signed Webhooks:** Outbound IPN callbacks now sign payloads via `X-PP-Signature` + `X-PP-Timestamp`, with Reveal / Copy / 2-click Rotate UI in `API Settings`.
- **Upgraded Admin UX, Reports & Email Receipts:** Full Light & Dark Mode polish, mobile-first layouts, unified Filter Drawers, Reports **CSV & A4 PDF Export**, dedicated **Support** tab, Bank/Manual Slip preview in Transactions, and a Stripe-style HTML SMTP Email Receipt.

## Security Hardening

- **Signed Update & Import Packages:** Verified signing keys, safe path containment checks, and owner `admin`-only restriction for system imports and updates.
- **Cross-Brand Isolation:** Enforced strict brand-ownership and privilege-escalation clamping across all staff permission handlers and per-brand `brand_id` isolation for SMS payment records.
- **Persistent Login Rate Limiting:** Database-backed per-account and per-IP login lockout resistant to session rotation.
- **Legacy `debug.txt` Cleanup (`GHSA-c34x-r8c3-p3w4`):** API debug logging to `debug.txt` is removed, `.htaccess` blocks access, and any leftover `debug.txt` from `v1.3.2–v1.3.4` is automatically deleted on load (upgrading users on Nginx may also delete it manually).

---

## Downloads

| File | Description |
| --- | --- |
| `Profess0rPay-v2.0.zip` | Universal package for both fresh installs and `v1.x` upgrades (preserves `pp-config.php`, PHP `8.3 – 8.4`) |
| [Android Companion App (`v2.0.1`)](https://github.com/profess0r-null/profess0rpay-app/releases/latest) | Official signed Android APK (also bundled inside Admin Panel &rarr; Devices) |

## Requirements
- **PHP:** `8.3` – `8.4`
- **Database:** MySQL `5.7+` or MariaDB `10.3+`
