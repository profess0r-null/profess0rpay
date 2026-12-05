# Profess0rPay v1.3.4 Release Notes

**Release Date:** August 31, 2026  
**Package:** `Profess0rPay v1.3.4.zip`  
**Compatibility:** PHP 8.0+, MySQL 5.7+ / MariaDB 10.3+

---

## 🚀 Key Highlights & New Features

### 1. ⚡ bKash Tokenized Checkout API Automation
- **Direct Official Gateway Redirection:** When a user selects `bKash Api (Tokenized)` on checkout, the system instantly requests an authorization token, initiates `/checkout/create`, and redirects directly to the official bKash hosted payment popup/page (`https://tokenized.pay.bka.sh/...`).
- **Zero Manual Input Required:** Eliminates confusing manual transaction ID submission and Send Money instructions for API-driven MFS gateways.
- **Automated Verification (`/checkout/execute`):** Upon PIN verification, bKash callbacks automatically execute the transaction and mark the invoice `completed` in real-time.

### 2. 🛡️ Dynamic Error Troubleshooting & System Logs
- **Uncaught Exception & Fatal Error Capture:** Integrated database error logger capturing file paths, stack traces, and request payloads.
- **Admin System Logs UI:** View, inspect, and troubleshoot runtime issues directly from the Admin Panel.
- **Escaped JSON Safety:** Fixed JavaScript syntax errors in logs preview caused by unescaped backslashes in Windows file paths.

### 3. 🧾 Customer Receipt & Auto-Redirect Experience
- **High-Res PNG Receipt Download:** Customers can download a branded transaction receipt immediately after successful payment.
- **8-Second Animated Progress Bar:** Automatically returns the customer to the merchant's `return_url` with visual countdown feedback.

---

## 🛠️ Bug Fixes & Refactoring

| Component | Issue | Resolution |
|---|---|---|
| `pp-functions.php` | `pp_gateway_render()` treated all MFS gateways as manual forms. | Added check for `gateway_type == 'api'` to bypass manual forms and trigger `process_payment()`. |
| `checkout.php` / Logo | Custom brand logos failed to load on invoice cancellation/status screens. | Added robust fallback chain prioritizing gateway logo -> brand logo -> default site logo. |
| `create_release.php` | Temporary debug scripts and diff files were included in distribution archives. | Added comprehensive exclusion filters to ensure clean production builds. |

---

## 📦 File Verification
- Distribution Archive: `Profess0rPay v1.3.4.zip` (Size: ~20.5 MB)
- Excludes: `pp-config.php`, `.git`, `.agents`, development debug/test scripts.
