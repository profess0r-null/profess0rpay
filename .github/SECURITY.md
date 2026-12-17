# Security Policy

## Supported Versions

Only the latest major release receives active security updates and patches.

| Version | Status |
| --- | --- |
| `2.0.x` | :white_check_mark: Actively supported |
| `1.3.x` | :warning: Upgrade to `2.0.3` (end of life) |
| `< 1.3` | :x: Unsupported |

## Built-In Security Controls (`v2.0.3`)

- **Strict Payment & SMS Anti-Replay Verification:** Enforces both upper and lower gateway amount tolerance bounds, universal 2-layer SMS timestamp validation (blocking replayed/old SMS across all MFS &amp; Bank formats), strict per-gateway TrxID/digit validation, and Bangla QR fail-closed provider + concurrent checkout conflict guards.
- **Signed Update & Import Packages:** System ZIP imports verify trusted signing keys, validate normalized extraction paths against traversal, and are restricted strictly to the owner `admin` role.
- **Multi-Brand Isolation:** Staff permissions and all SMS verification queries enforce strict per-brand `brand_id` ownership and privilege-escalation clamping.
- **Authentication Protection:** Persistent database-backed per-account and per-IP login rate limiting, CSRF token verification on all state-changing requests, and optional Two-Factor Authentication (2FA).
- **Signed Outbound Webhooks & Portal Handshake:** Outbound IPN callbacks are signed with per-brand HMAC-SHA256 (`X-PP-Signature` + `X-PP-Timestamp`), and the Companion App verifies authentic portals via `/v1/portal-handshake`.

## Beware of Paid Scams & Fake/Rebranded Builds

Both **Profess0rPay Web** and **Profess0rPay Companion** are **100% free** official software. Third-party scammers sometimes modify or rebrand open-source releases and sell them via Telegram or unofficial websites.

- **Official Web Portal Releases:** [`profess0r-null/profess0rpay/releases`](https://github.com/profess0r-null/profess0rpay/releases/latest)
- **Official Companion App Releases:** [`profess0r-null/profess0rpay-app/releases`](https://github.com/profess0r-null/profess0rpay-app/releases/latest)
- **Official App Package ID:** `com.profess0rpay.app`
- **Official App Release Signing Certificate (SHA-256):**
  ```text
  D5:ED:49:62:3A:AC:85:85:96:53:38:1B:66:ED:28:A7:4E:7C:BB:06:33:FD:03:07:0A:3D:A4:D5:70:B5:F2:7A
  ```
- **Never pay anyone** for this software or install APKs/ZIPs from third-party sellers. Under **AGPL-3.0**, distributing closed/modified versions violates the license. Report fraudulent sellers or suspicious builds to **`profess0r.null.xyz@gmail.com`** or **[@profess0rpay_bot](https://t.me/profess0rpay_bot)**.

## Reporting a Vulnerability

Please **do not** report security vulnerabilities through public GitHub issues or Telegram groups.

Instead, send a private report directly to the maintainer:
- **Email:** `profess0r.null.xyz@gmail.com`

Please include:
1. Affected version and component (e.g. Admin Panel, API endpoint, Plugin, or Companion App).
2. Clear reproduction steps or a minimal proof of concept tested against a local installation.
3. Expected vs. actual security impact.

### Response Timeline
- **Acknowledgement:** Within 48 hours.
- **Triage & Fix Plan:** Within 5 business days.
- **Coordinated Disclosure:** We will coordinate release timing and gladly credit researchers in our release notes upon request.

## Responsible Disclosure Guidelines

- Test only against your own local installation — never probe or exploit live third-party instances.
- Give us a reasonable window to develop, verify, and ship a fix before public disclosure.
- Do not access, modify, or exfiltrate user data beyond what is strictly necessary to demonstrate the issue locally.
