# Upgrade Guide — Profess0rPay

## Upgrading to `v2.0.2` (from `v2.0.0` or `v2.0.1`)

Upgrading from `v2.0.0` or `v2.0.1` to **`v2.0.2`** is a safe drop-in upgrade with **zero breaking database changes**.

### Option 1: Over-The-Air (OTA) Update (Recommended)
1. Log in to your Admin Panel as the owner admin.
2. Navigate to **System Settings &rarr; Update**.
3. Click **Update Now** to download and install the latest verified release automatically (includes automatic legacy-file cleanup, OPcache reset, and automatic browser hard refresh on completion).

### Option 2: Manual Drop-In ZIP Upgrade (cPanel / VPS)
1. Back up your database and existing installation directory.
2. Download **`Profess0rPay-v2.0.2.zip`** strictly from **[Official GitHub Releases](https://github.com/profess0r-null/profess0rpay/releases/latest)** *(100% free — never pay anyone or use unverified third-party ZIPs)*.
3. Extract the ZIP directly over your existing installation root (e.g., `public_html`).
   - Your existing **`pp-config.php`** and uploaded media in **`pp-media/`** are **never included** in the release ZIP and remain untouched.
   - The installer automatically stays locked (`404`) whenever `pp-config.php` already exists.
4. Visit your Admin Panel — any automatic schema or gateway registrations (such as **Janata Bank PLC**) initialize seamlessly on load.

### Companion App Recommendation
- Pair `v2.0.2` with **Profess0rPay Companion `v2.0.3`** from [Official profess0rpay-app Releases](https://github.com/profess0r-null/profess0rpay-app/releases/latest) (or **Devices &rarr; Download App** in your Admin Panel). Verify official APK authenticity via [.github/SECURITY.md](../.github/SECURITY.md).
