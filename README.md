<div align="center">

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="assets/images/logo-dark.png" />
  <source media="(prefers-color-scheme: light)" srcset="assets/images/logo-light.png" />
  <img src="assets/images/logo-light.png" alt="Profess0rPay" width="320" />
</picture>

<br />
<br />

<p>
  <strong>Self-Hosted Payment Automation &amp; Multi-Brand MFS Gateway</strong><br />
  Accept bKash, Nagad, Rocket, Upay, PathaoPay, Bangla QR, Bangladeshi Banks &amp; Crypto directly into your own accounts &mdash; with <strong>0% platform fees</strong>.
</p>

<p>
  <a href="https://github.com/profess0r-null/profess0rpay/releases/latest">
    <img src="https://img.shields.io/github/v/release/profess0r-null/profess0rpay?style=for-the-badge&color=0151F9&label=Release" alt="Latest Release" />
  </a>
  <a href="https://github.com/profess0r-null/profess0rpay/releases">
    <img src="https://img.shields.io/endpoint?url=https://raw.githubusercontent.com/profess0r-null/profess0rpay/main/.github/badges/downloads.json&style=for-the-badge" alt="Downloads" />
  </a>
  <img src="https://img.shields.io/badge/PHP-8.3%20%E2%80%93%208.4-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP 8.3 - 8.4" />
  <a href="https://github.com/profess0r-null/profess0rpay-app">
    <img src="https://img.shields.io/badge/Android_App-v2.0.3-3DDC84?style=for-the-badge&logo=android&logoColor=0F172A" alt="Android Companion App" />
  </a>
  <a href="LICENSE">
    <img src="https://img.shields.io/badge/License-AGPL--3.0-7C3AED?style=for-the-badge" alt="AGPL-3.0 License" />
  </a>
  <a href="https://t.me/profess0rpay">
    <img src="https://img.shields.io/badge/Telegram-%40profess0rpay-26A5E4?style=for-the-badge&logo=telegram&logoColor=white" alt="Official Telegram Channel" />
  </a>
  <a href="https://t.me/profess0rpay_bot">
    <img src="https://img.shields.io/badge/Support-%40profess0rpay__bot-0088CC?style=for-the-badge&logo=telegram&logoColor=white" alt="Telegram Support" />
  </a>
</p>

<p>
  <a href="#-why-profess0rpay">Why Profess0rPay</a> &bull;
  <a href="#-interface-preview">UI Preview</a> &bull;
  <a href="#-supported-gateways">Gateways</a> &bull;
  <a href="#-core-features-v202">Features</a> &bull;
  <a href="#-official-plugins--sdks">Plugins &amp; SDKs</a> &bull;
  <a href="#-installation--deployment">Install Guide</a> &bull;
  <a href="https://github.com/profess0r-null/profess0rpay-app">Android App</a> &bull;
  <a href="docs/API_DOCUMENTATION.md">API Docs</a> &bull;
  <a href=".github/SECURITY.md">Security</a>
</p>

</div>

---

## ✨ Why Profess0rPay?

Traditional payment gateways take a percentage of every sale, delay settlements, and lock you into their rules. **Profess0rPay** gives merchants, agencies, and developers a fast, white-labeled, self-hosted payment engine where every Taka settles **directly into your own accounts**.

> [!IMPORTANT]
> **Zero Middleman Fees & Full Ownership:** Your database, your server, your brand, and your own MFS/Bank/Crypto wallets. Pair the official [Android Companion App (`v2.0.3`)](https://github.com/profess0r-null/profess0rpay-app) to verify payments automatically in real time.

> [!WARNING]
> **100% Free &mdash; Beware of Paid Scams:** **Profess0rPay** and its **Android Companion App** are completely **FREE** open software. **Never pay anyone** for Profess0rPay scripts, "pro/modded" ZIPs, or rebranded APKs. Only download official releases from [`profess0r-null/profess0rpay`](https://github.com/profess0r-null/profess0rpay/releases/latest) and [`profess0r-null/profess0rpay-app`](https://github.com/profess0r-null/profess0rpay-app/releases/latest). Report unauthorized sellers to **`profess0r.null.xyz@gmail.com`** or **[@profess0rpay_bot](https://t.me/profess0rpay_bot)**.

- **⚡ Instant Auto-Verification:** Matches incoming MFS, Bank, and Bangla QR settlement SMS in real time with per-gateway tolerance & duplicate-TrxID protection.
- **🏢 True Multi-Brand Architecture:** Manage multiple stores/brands from one install with isolated logos, favicons, currencies, SMTP, Telegram alerts, API keys, and staff roles.
- **🔒 Hardened for Production:** Signed update packages, strict per-brand data isolation, DB-backed login rate limiting, 2FA, CSRF tokens, and HMAC-SHA256 webhooks (`X-PP-Signature`).
- **🔌 Plug-and-Play Ecosystem:** Ready-to-install packages for **WooCommerce**, **WHMCS**, **SMM Panels**, plus zero-dependency **PHP & Node.js SDKs**.

---

## 🖼️ Interface Preview

| Admin Dashboard &mdash; Light Mode | Admin Dashboard &mdash; Dark Mode |
| :---: | :---: |
| ![Admin Dashboard Light](docs/demo/01-dashboard.png) | ![Admin Dashboard Dark](docs/demo/01-dashboard-dark.png) |

| Split-Pay Modern Checkout | Classic Mobile-First Checkout |
| :---: | :---: |
| ![Split-Pay Checkout](docs/demo/02-checkout-split.png) | ![Classic Checkout](docs/demo/03-checkout-classic.png) |

| 25+ MFS, Bangla QR, Bank &amp; Crypto Gateways | Transactions &amp; 1-Click Approve |
| :---: | :---: |
| ![Gateways](docs/demo/04-gateways.png) | ![Transactions](docs/demo/05-transactions.png) |

| Analytics Reports (PDF &amp; CSV Export) | Official Plugins &amp; SDKs Hub |
| :---: | :---: |
| ![Reports](docs/demo/06-reports.png) | ![Plugins](docs/demo/07-plugins.png) |

| Brand Settings (Telegram, SMTP, API, Themes) | 10-Second Android &amp; iPhone QR Pairing |
| :---: | :---: |
| ![Brand Settings](docs/demo/08-brand-settings.png) | ![Device Pairing](docs/demo/09-device-pairing.png) |

---

## 💳 Supported Gateways

#### Mobile Financial Services (MFS)
<p>
  <img src="https://img.shields.io/badge/bKash-E2136E?style=flat-square&logoColor=white" alt="bKash" />
  <img src="https://img.shields.io/badge/Nagad-F26522?style=flat-square&logoColor=white" alt="Nagad" />
  <img src="https://img.shields.io/badge/Rocket-8C3494?style=flat-square&logoColor=white" alt="Rocket" />
  <img src="https://img.shields.io/badge/Upay-00A651?style=flat-square&logoColor=white" alt="Upay" />
  <img src="https://img.shields.io/badge/Pathao_Pay-E83330?style=flat-square&logoColor=white" alt="Pathao Pay" />
  <img src="https://img.shields.io/badge/CellFin-006837?style=flat-square&logoColor=white" alt="CellFin" />
  <img src="https://img.shields.io/badge/Tap-0070BA?style=flat-square&logoColor=white" alt="Tap" />
  <img src="https://img.shields.io/badge/OK_Wallet-008C45?style=flat-square&logoColor=white" alt="OK Wallet" />
  <img src="https://img.shields.io/badge/mCash-0B6E4F?style=flat-square&logoColor=white" alt="mCash" />
  <img src="https://img.shields.io/badge/TallyPay-0052CC?style=flat-square&logoColor=white" alt="TallyPay" />
  <img src="https://img.shields.io/badge/iPay-0EA5E9?style=flat-square&logoColor=white" alt="iPay" />
</p>

#### Bangla QR & Commercial Banks
<p>
  <img src="https://img.shields.io/badge/Bangla_QR_(Dynamic_EMV)-006A4E?style=flat-square&logoColor=white" alt="Bangla QR" />
  <img src="https://img.shields.io/badge/City_Bank-D9232E?style=flat-square&logoColor=white" alt="City Bank" />
  <img src="https://img.shields.io/badge/BRAC_Bank-0054A6?style=flat-square&logoColor=white" alt="BRAC Bank" />
  <img src="https://img.shields.io/badge/DBBL-006838?style=flat-square&logoColor=white" alt="DBBL" />
  <img src="https://img.shields.io/badge/Islami_Bank_(IBBL)-007A3D?style=flat-square&logoColor=white" alt="Islami Bank" />
  <img src="https://img.shields.io/badge/Eastern_Bank_(EBL)-1E3A8A?style=flat-square&logoColor=white" alt="Eastern Bank" />
  <img src="https://img.shields.io/badge/Dhaka_Bank-0F4C81?style=flat-square&logoColor=white" alt="Dhaka Bank" />
  <img src="https://img.shields.io/badge/Bank_Asia-1D4ED8?style=flat-square&logoColor=white" alt="Bank Asia" />
  <img src="https://img.shields.io/badge/AB_Bank-B91C1C?style=flat-square&logoColor=white" alt="AB Bank" />
  <img src="https://img.shields.io/badge/UCB_Bank-334155?style=flat-square&logoColor=white" alt="UCB Bank" />
  <img src="https://img.shields.io/badge/Janata_Bank_PLC-00A8CC?style=flat-square&logoColor=white" alt="Janata Bank PLC" />
</p>

#### International & Crypto
<p>
  <img src="https://img.shields.io/badge/Binance_Pay-F3BA2F?style=flat-square&logo=binance&logoColor=181A20" alt="Binance Pay" />
  <img src="https://img.shields.io/badge/Bybit-181A20?style=flat-square&logoColor=F7A600" alt="Bybit" />
  <img src="https://img.shields.io/badge/Nano_(XNO)-209CE9?style=flat-square&logoColor=white" alt="Nano (XNO)" />
  <img src="https://img.shields.io/badge/Stripe-635BFF?style=flat-square&logo=stripe&logoColor=white" alt="Stripe" />
  <img src="https://img.shields.io/badge/PayPal-003087?style=flat-square&logo=paypal&logoColor=white" alt="PayPal" />
  <img src="https://img.shields.io/badge/Custom_Manual_Gateways-475569?style=flat-square&logoColor=white" alt="Custom Manual Gateways" />
</p>

---

## 🚀 Core Features (v2.0.3)

| Area | Highlights |
| :--- | :--- |
| **🧠 Smart Gateway Rules** | Per-gateway Underpaid/Overpaid Tolerance (strict upper &amp; lower bounds), Auto-Pending Above Amount, Unmatched Pending toggle, Scheduled Pause Hours, Min/Max limits, Discounts &amp; Charges, and built-in **Janata Bank PLC** auto-verify. |
| **📱 Android Companion App (`v2.0.3`)** | Official [profess0rpay-app](https://github.com/profess0r-null/profess0rpay-app) (`com.profess0rpay.app`) with 22 whitelisted senders, AMOLED Dark Mode, 7-Day Sync Analytics, Test SMS Simulator, 10-second QR pairing, and strict privacy filtering. |
| **🔔 Instant Notifications** | Per-brand **Telegram Payment Alerts** (structured labeled cards + clean single-message proof slip viewer + 1-click Test Alert), branded Stripe-style HTML email receipts via SMTP, and in-panel notifications. |
| **🔗 Payment Links, Invoices & Reports** | Shareable Payment Links + Default Link (Enable/Disable + 1-click Regenerate + PNG/SVG QR), Invoices, and Reports with **CSV &amp; A4 PDF Export**. |
| **🎨 Modern Responsive UI** | Full Light &amp; Dark Mode, mobile-first layouts, unified right-side Filter Drawers, deep `Ctrl+K` Command Palette (41+ routes &amp; actions), 5-language checkout with RTL (Arabic &amp; Urdu), and Studio Logo/Favicon Cropper. |
| **🛡️ Enterprise Security** | Signed update packages + owner-only imports, 2-layer SMS timestamp anti-replay, Bangla QR fail-closed &amp; concurrent checkout guard, strict per-brand staff &amp; SMS isolation, DB-backed login rate limiting, 2FA, CSRF protection, and HMAC-SHA256 webhooks. |

---

## 🔌 Official Plugins & SDKs

All 4 integration packages are bundled inside your Admin Panel under **Plugins (`/admin/plugins`)** for 1-click download:

| Integration | Compatibility & Features |
| :--- | :--- |
| **WooCommerce** | Classic Checkout, Checkout Blocks, HPOS-compatible, auto-redirect & verified webhooks. |
| **WHMCS** | Official payment gateway module with instant invoice marking & callback verification. |
| **SMM Panel** | Atomic balance crediting with duplicate-transaction lock. |
| **PHP & Node.js SDKs** | Zero-dependency lightweight clients for custom apps, SaaS, and bots. |

---

## 🏗️ System Architecture

```mermaid
flowchart LR
    subgraph Input["1. Customer & SMS Sync"]
        direction TB
        C(["Customer Checkout<br/>MFS · Bangla QR · Bank"])
        A(["Android App v2.0.3<br/>22 Official Senders"])
    end

    subgraph Core["2. Verification Engine"]
        direction TB
        P(["Profess0rPay Core<br/>Rules · Tolerance · Anti-Dupe"])
        S[("SMS Pool")]
        A -->|HTTPS Sync| S
        S -.->|Auto Match| P
    end

    subgraph Output["3. Instant Delivery"]
        direction TB
        W(["HMAC-SHA256 Webhook<br/>WooCommerce · WHMCS · API"])
        N(["Merchant & Customer Alerts<br/>Telegram Bot · SMTP Receipt"])
    end

    C -->|Pays| P
    P -->|Signed POST| W
    P -->|Notify| N

    style Input fill:transparent,stroke:#334155,stroke-width:1px,stroke-dasharray:4 4
    style Core fill:transparent,stroke:#2563EB,stroke-width:1.5px,stroke-dasharray:4 4
    style Output fill:transparent,stroke:#334155,stroke-width:1px,stroke-dasharray:4 4

    style C fill:#1D4ED8,color:#FFFFFF,stroke:#3B82F6,stroke-width:1.5px
    style A fill:#047857,color:#FFFFFF,stroke:#10B981,stroke-width:1.5px
    style S fill:#1E293B,color:#E2E8F0,stroke:#475569,stroke-width:1.5px
    style P fill:#0F172A,color:#FFFFFF,stroke:#3B82F6,stroke-width:2px
    style W fill:#6D28D9,color:#FFFFFF,stroke:#8B5CF6,stroke-width:1.5px
    style N fill:#0369A1,color:#FFFFFF,stroke:#38BDF8,stroke-width:1.5px
```

---

## 📲 Installation & Deployment

### 🎬 Video Walkthrough (2-Minute cPanel Install)

https://github.com/user-attachments/assets/aae882c3-35c5-4fe1-ab21-ac08f9917115

### Fresh Install (cPanel / VPS — Under 2 Minutes)
1. Download **`Profess0rPay-v2.0.3.zip`** from **[GitHub Releases](https://github.com/profess0r-null/profess0rpay/releases/latest)**.
2. Upload and extract it into your web root (e.g. `public_html`).
3. Create an empty MySQL/MariaDB database and user with **All Privileges**.
4. Visit `https://yourdomain.com/` to launch the **4-Step Installer** &mdash; enter your DB credentials and create your owner admin account.
5. The installer automatically secures and cleans up `install/database.sql` on first login.

<details>
<summary><strong>⚙️ Server Requirements (Click to expand)</strong></summary>

<br />

- **PHP:** `8.3` &ndash; `8.4` (`>= 8.3.0` and `< 8.5.0`)
- **Database:** MySQL `5.7+` or MariaDB `10.3+`
- **PHP Extensions:** `PDO`, `pdo_mysql`, `cURL`, `mbstring`, `OpenSSL`, `JSON`, `bcmath`, `zip`, `gd`

</details>

<details>
<summary><strong>🌐 Hostinger hPanel, CyberPanel &amp; VPS Setup (Apache / LiteSpeed / Nginx)</strong></summary>

<br />

- **cPanel / Hostinger hPanel / CyberPanel / OpenLiteSpeed / Apache:** Supported out of the box via the included `.htaccess`. Just set **PHP `8.3` or `8.4`**, enable **HTTPS SSL** (required for Android Companion App &amp; Telegram webhooks), extract the ZIP in your web root, and open your domain.
- **VPS with Raw Nginx:** Nginx does not read `.htaccess` files. Add these rules inside your `server { ... }` block (or site rewrite rules in aaPanel / CloudPanel / HestiaCP):

```nginx
location ~ /\.(?!well-known) { deny all; }
location ~* \.(log|sql|bak|old|orig|env|ini|sh|md|zip|tar|gz|rar|jks|keystore|properties|p12|pem|key|gradle|bat)$ { deny all; }
location ~ ^/(tests|docs|pp-content/(?:tmp|backups))/ { deny all; }
location ~* ^/(?!index\.php$|install/index\.php$).+\.php$ { deny all; }

location / {
    try_files $uri $uri/ /index.php?page=$uri&$args;
}
```

> [!TIP]
> On **Hostinger hPanel** or shared hosts where external Gmail SMTP ports (`465`/`587`) are restricted, use your hosting email SMTP (`mail.yourdomain.com`) in **Brand Settings &rarr; SMTP Settings**.

</details>

<details>
<summary><strong>⬆️ Upgrading from v1.x / v2.0.x to v2.0.3 (Click to expand)</strong></summary>

<br />

1. Download **`Profess0rPay-v2.0.3.zip`** from [GitHub Releases](https://github.com/profess0r-null/profess0rpay/releases/latest) &mdash; it is safe for upgrades because `pp-config.php` and `pp-media/` are never overwritten, and the installer automatically locks itself (404) when `pp-config.php` already exists.
2. Extract it over your installation directory &mdash; schema migrations run automatically on load.

</details>

> [!TIP]
> **Recommended Cron Job:** Set up a 1-minute cron job using the ready-made command inside **System Settings &rarr; Cron Job** to power webhook retries, transaction expiry, and background cleanup.

---

## 📱 Official Android Companion App

The official Android Companion App (`v2.0.3+`) lives in its dedicated repository with an Open-Core security model (public privacy/SMS core + official signed APKs):

- **Repository:** **[profess0r-null/profess0rpay-app](https://github.com/profess0r-null/profess0rpay-app)**
- **Download Free APK (`v2.0.3`):** [GitHub Releases](https://github.com/profess0r-null/profess0rpay-app/releases/latest) or directly from your Admin Panel under **Devices &rarr; Download App**
- **Pair in 10 Seconds:** Open **Devices &rarr; Connect Device** and scan the QR code from the app.
- **Note on App Source (`v2.0.3+`):** Newer app UI/anti-rebrand source code is kept private solely to stop fraudsters from selling rebranded APKs. Legitimate testers/security auditors may request verified access via **`profess0r.null.xyz@gmail.com`**.

---

## 📚 Documentation, Roadmap & Support

| Resource | Link |
| :--- | :--- |
| **API & Webhook Reference** | [docs/API_DOCUMENTATION.md](docs/API_DOCUMENTATION.md) |
| **Full Changelog** | [CHANGELOG.md](CHANGELOG.md) |
| **Security Policy** | [.github/SECURITY.md](.github/SECURITY.md) |
| **Contributing Guide** | [.github/CONTRIBUTING.md](.github/CONTRIBUTING.md) |
| **Official Telegram Channel** | [@profess0rpay on Telegram](https://t.me/profess0rpay) |
| **Direct 1-on-1 Support** | [@profess0rpay_bot on Telegram](https://t.me/profess0rpay_bot) |
| **Developer Portfolio** | [profess0r-null.xyz](https://profess0r-null.xyz) |

### Release History & Roadmap
- **v2.0.3 (Current):** **Prime Bank Gateway &amp; Auto-Verify**, **DGePay (Bangla &amp; English)** &amp; **TallyPay** SMS parsers, **Bangla QR Unique Micro-Amount** (`+0.15` to `+0.99` anti-conflict), **Universal SMS Date/Time Anti-Spoofing**, **Smart Auto-Update Toggle**, smooth **SortableJS Gateways Reordering**, redesigned Companion App Payment Details, and full audit security hardening.
- **v2.0.2:** **Full 2-Way Interactive Telegram Admin Bot** (Approve/Reject, Payment Details, Proof Slip & `/stats`), built-in **Janata Bank PLC** auto-verify, strict tolerance upper/lower bound fix, universal 2-layer SMS timestamp anti-replay, Bangla QR Last-4 &amp; fail-closed guards, 1-Click SMTP Test Email, auto whole-Taka BDT rounding, deep `Ctrl+K` Command Palette, automatic obsolete-file cleanup &amp; hard-refresh updater, and Bank sender privacy fix.
- **v2.0.1:** Global & Per-Gateway Pending Payment Auto-Redirect (custom delay), Redesigned System Requirements page, Companion App v2.0.2 API support (Customer Details + Brand Logo), and critical fixes across all 4 official plugins (WHMCS, WooCommerce, SMM, SDK).
- **v2.0.0:** Complete Cobalt-Blue UI & Dark Mode overhaul, 4 Official Plugins/SDKs, Android App v2.0.1, Dynamic Bangla QR, Telegram Payment Alerts, HMAC-SHA256 Webhooks, Smart Gateway Rules, Reports PDF/CSV, and full security hardening.
- **v2.1.0 (Planned):** Webhook Delivery Logs & 1-Click Retry UI, Sandbox/Test Payment Mode, and MFS Account Rotation / Daily Limit Guard.
- **v1.3.4:** bKash Tokenized Checkout API, System Logs viewer, and PNG Receipts.
- **v1.0.0:** Initial self-hosted release with 2-minute installer, white-label branding, and REST API.

---

## 📄 Credits & License

Built as a community-driven evolution of [PipraPay](https://github.com/PipraPay/PipraPay) with major security, multi-brand, UI/UX, Bangla QR, and plugin upgrades.

Licensed under the **GNU Affero General Public License v3.0 (AGPL-3.0)**. See [LICENSE](LICENSE) for full details. Anyone redistributing or running modified versions **must** keep full source code publicly accessible under AGPL-3.0 — **never purchase closed/rebranded copies sold by third-party scammers**.

<div align="center">
  <br />
  <h3>⭐ If Profess0rPay saves you fees and time, consider giving this repo a Star!</h3>
  <p><strong>Built with care by <a href="https://github.com/profess0r-null">profess0r-null</a> &bull; <a href="https://profess0r-null.xyz">profess0r-null.xyz</a></strong></p>
</div>
