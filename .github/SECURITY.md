# Security Policy

## Supported Versions

Only the latest major release receives active security updates and patches.

| Version | Status |
| --- | --- |
| `2.0.x` | :white_check_mark: Actively supported |
| `1.3.x` | :warning: Upgrade to `2.0.0` (end of life) |
| `< 1.3` | :x: Unsupported |

## Built-In Security Controls (`v2.0.0`)

- **Signed Update & Import Packages:** System ZIP imports verify trusted signing keys, validate normalized extraction paths against traversal, and are restricted strictly to the owner `admin` role.
- **Multi-Brand Isolation:** Staff permissions and SMS payment records enforce strict per-brand ownership and privilege-escalation clamping.
- **Authentication Protection:** Persistent database-backed per-account and per-IP login rate limiting, CSRF token verification on all state-changing requests, and optional Two-Factor Authentication (2FA).
- **Signed Outbound Webhooks:** Outbound IPN callbacks are signed with per-brand HMAC-SHA256 (`X-PP-Signature` + `X-PP-Timestamp`) without exposing raw API keys in outbound headers.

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
