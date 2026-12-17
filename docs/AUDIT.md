# Gateway Audit — 17 December 2026

Scope: the live Profess0rPay v2.0.2 deployment (Bangla QR + bKash Personal
active). Method: code trace of the checkout/verify/settlement state machine
plus throwaway test invoices, transactions and simulated SMS rows against the
real HTTP endpoints (no real money, no real customer data; all test rows
deleted afterwards, gateway settings restored).

Test setup: invoice amount ৳100, Bangla QR percentage discount temporarily
set to 10% (payable ৳90), bKash no discount (payable ৳100).

## Owner scenarios

### A. Bangla QR first (discount), back, pay bKash full ৳100 — OK after fix 1

- Viewing the Bangla QR checkout does **not** persist anything: the payable
  amount is recomputed in memory per gateway on every render and every
  verify call (`pp_gateway_render`, `transaction-verify`,
  `transaction-verify-auto`). Transaction stayed `initiated`, gateway unset.
- Paying ৳100 via bKash then completed with discount ৳0, net ৳100.
- **But** if the customer first *submitted* Bangla QR proof (slip), the
  transaction became `pending` bound to Bangla QR (net ৳90). Paying bKash
  ৳100 afterwards matched the SMS but settlement was rejected
  ("This SMS was already used or payment verification could not be
  committed") and the invoice stayed pending forever. **Confirmed flaw,
  fixed (fix 1).** After the fix the same scenario completes via bKash,
  discount reset to ৳0, net ৳100, invoice `paid`.

### B. bKash first (no discount), back, pay Bangla QR ৳90 — OK

- Viewing bKash checkout persists nothing. Bangla QR auto-verify poll then
  matched the ৳90 SMS, completed with discount ৳10, net ৳90, invoice `paid`.
- Note: Bangla QR auto-verify deliberately refuses to auto-complete when
  another recent (30 min) pending/initiated order on the same gateway has
  the same payable amount — the SMS cannot be attributed safely. It waits
  (poll returns `waiting`) until the conflicting order resolves or the
  customer submits proof. This is correct anti-misattribution behaviour,
  but same-amount simultaneous Bangla QR orders need manual proof.

### C. Real-time invoice/checkout update — mostly OK, one gap fixed

- Checkout status polls `check-status` (transaction status) and Bangla QR
  polls verify every 5 s; completion shows without manual refresh.
- Amount shown updates immediately on method switch (recomputed per render).
- **Gap:** bKash/automation verify paths completed the transaction but did
  not sync the invoice row; the invoice only flipped to `paid` when the
  invoice page was viewed. **Fixed (fix 2)** — all automation commit paths
  now sync the invoice immediately. Verified: fresh invoice + bKash SMS →
  transaction `completed` and invoice `paid` in the same request.

### D. Duplicate transactions — protected, one race fixed

- Same SMS/TrxID verified twice, or against a second invoice: blocked.
  Settlement (`ppCommitPayment`) is transactional: row lock, provider+TrxID
  claim record, atomic SMS consumption (`approved` → `used`), legacy
  completed-TrxID check. Replays return pending/false, no double credit,
  no double completion. Verified live.
- **Race:** manual/unmatched "mark pending" writes were check-then-update
  with no status guard, so a concurrent request could overwrite a payment
  another request had just completed, and the same manual TrxID could be
  attached to two payments. **Fixed (fix 3)** with an atomic
  `ppMarkPaymentPending()` (row lock, status must be initiated/pending,
  duplicate-TrxID check inside the transaction).

## Fixes applied

1. `pp-content/pp-include/pp-payment-settlement.php` — `ppCommitPayment()`
   now allows a **pending** payment to switch gateway at settlement (fee,
   discount and net are recomputed for the new gateway by the caller; SMS
   claim/consumption remain atomic). Initiated payments stay bound.
2. `pp-content/pp-include/pp-adapter.php` — invoice sync
   (`ppSyncInvoicePayment`) after every successful automation commit
   (verify-auto, number-amount, TrxID paths; Bangla QR/bank already synced).
3. `pp-content/pp-include/pp-payment-settlement.php` +
   `pp-adapter.php` — new atomic `ppMarkPaymentPending()` used by all five
   manual/unmatched pending writes in `transaction-verify`.

All edited files pass `php -l`; scenarios A–D re-tested end-to-end over
HTTPS after deployment; site, admin login, installer 404 and sensitive-path
403 re-verified.

## Other checks

- Amount matching: exact payable amount with configurable tolerance
  (brand/gateway), paisa-exact by default (tolerance 0 on this deployment).
- Checkout expiry guard on verify (initiated sessions), SMS validity window
  and brand scoping on SMS matching.
- Cron: `POST /cron` requires Bearer key (constant-time compare), lock file
  prevents overlap; 1-minute server cron verified executing (HTTP 200,
  `last-cron-invocation` advancing).
- Installer: `/install/` returns 404 post-install; `pp-config.php`,
  `database.sql`, `.git` return 403; admin login renders.
- Still needs the owner: one real-money end-to-end test per method
  (Bangla QR scan-pay and bKash send-money) — simulated SMS cannot prove
  the phone-side SMS forwarding/device pairing.

## Round 2 — owner 7-point audit + Bangla QR merchant-name auto-fill (17 Dec 2026)

Method: code trace + throwaway transactions/SMS over real HTTPS endpoints,
simulated SMS only, test rows deleted, settings unchanged. Final regression
re-ran round-1 scenarios (method switch, duplicate TrxID, real-time sync)
plus every round-2 scenario below before push.

1. **Method switch (QR discount ↔ bKash/Nagad):** backend already recomputed
   amounts per gateway, but a customer who had submitted QR proof was stuck
   on the status page with no way back. Pending transactions now render
   checkout again (both themes) with a "previous payment pending — do not
   pay again if already paid" note and a status link. Own-row duplicate
   TrxID trap fixed (own pending claim can complete when SMS arrives).
   Verified: QR-pending ৳90 → bKash ৳100 completes, discount ৳0.
2. **Unique Amount:** no such feature/setting exists in this codebase or the
   live panel (amounts are whole-taka; QR embeds exact payable). Nothing to
   release on switch; the equivalent discount-vs-full scenario is point 1.
   Related bug fixed: Bangla QR sender-last4 was collected in UI but the
   server read a wrong option name (`verify_sender_last4`), so it was never
   enforced — now reads `require_sender_last4`.
3. **Wrong payer number:** TrxID self-verify now honoured in
   `number_amount` mode (previously the posted TrxID was ignored). Checkout
   shows animated guidance ("write the number you will pay from", same vs
   different number) beside the terms, plus a step-2 "Paid from a different
   number?" rescue (correct the number and re-check, or enter TrxID).
   Verified: wrong entered number + correct TrxID completes, no re-pay.
4. **SMS brand scoping:** device brand was never written at pairing, so all
   app SMS was unbranded (`--`) and matchable by every brand. Pairing and
   receipt-stamping now write/backfill `device.brand_id`; SMS list,
   checkout matching, cron matching and settlement consumption are strict
   same-brand. Existing devices/SMS backfilled from the pairing link.
   Verified: other-brand SMS cannot complete this brand's invoice.
5. **Manual SMS + wrong-TrxID abuse:** manual entry is own-brand only
   (active brand required, device must belong to the brand, TrxID format +
   11-digit number validated); `used` SMS cannot be edited/deleted back
   into circulation; approved rows' amount/TrxID/number/method are frozen.
   Failed verify attempts are throttled (10 per transaction+IP per 15 min).
   Verified: 11th wrong attempt returns "Too Many Attempts".
6. **Security:** no unauthenticated mark-paid path (completion needs
   matching approved SMS / provider re-verification / signed webhook).
   Fixed IDORs: brand list/edit/delete/bulk, staff list/update/delete/bulk
   and device delete/bulk are now scoped to brands the caller holds;
   suspended accounts no longer keep login/2FA access; staff creating a
   brand get clamped permissions, not full schema. `.env`, `pp-config.php`,
   `database.sql`, `.git`, storage all return 403; installer 404.
7. **24h expiry:** cron expires `pending` (>24h since update) and
   `initiated` (>24h since creation) to new `expired` status, after the
   pending auto-complete step so late SMS still wins. Admin bulk-approve of
   an expired order requires same-brand approved SMS evidence, consumed
   atomically; without evidence it is refused. Bulk cancel can no longer
   cancel completed/refunded rows; bulk approve now syncs the invoice.
   Verified live: old pending/initiated expired by cron; expired+evidence
   approved and SMS consumed; expired without evidence refused.
   Note: Telegram approve remains pending-only by design.

**Bangla QR merchant name auto-fill:** gateway edit page already decoded the
uploaded QR with jsQR into the hidden EMV payload; it now also parses the
EMVCo TLV and fills Merchant Display Name from tag 59 on new upload
(overwrite + toast; silent fill-if-empty for existing QR; field stays
editable; missing tag 59 asks for manual entry). Existing-load selector bug
fixed. Parser unit-tested (nested template fake tag 59 skipped, real name
extracted, cap/control-char handling).

Still needs the owner: one real-money test per method and one real Bangla
QR upload to see the merchant name auto-fill on his phone.

## Round 3 — staff security & isolation audit (17 Dec 2026)

Owner order: one brand's staff must not see another brand's data; staff stay
limited to exactly the permissions given; full server access must never end
up in a staff member's hands. Every staff-reachable page, AJAX action and
endpoint was inventoried against the permission schema (roles are only
`admin` = owner-equivalent and `staff`; permissions are per brand).
Throwaway brands/staff/devices were used for live tests and deleted after.

### Critical/high flaws found and fixed (server-side, not UI hiding)

1. **SQL injection via POST field names** in gateway/addon/theme setting
   updates: arbitrary `$_POST` keys were interpolated unescaped as
   `option_name`, letting gateway-edit staff extract DB contents (admin
   password hash, 2FA secret, API keys). Option names are now allowlisted
   (`[A-Za-z0-9_-]{1,100}`) and escaped.
2. **Permission-clamp transplant:** staff creation / brand assignment /
   permission editing clamped against the caller's *current-brand*
   permissions while assigning to other brands — rich on brand A, minimal
   on brand B could grant A-level rights on B. Clamping is now per target
   brand.
3. **Staff account takeover:** account actions were allowed if caller and
   target shared any brand, so `staff.edit` could reset another staff
   member's global password and inherit all their brands. Now the target's
   every brand must be caller-managed with permissions never exceeding the
   caller's there.
4. **Brand destruction by mere membership:** brand edit/delete checked the
   permission on the current brand but only required any row on the target.
   Now `brands.edit/delete` is required on the target brand itself.
5. **Device + balance-verification cross-brand chain:** device list showed
   all brands; leaked IDs enabled cross-brand balance read/create/update/
   delete, payment-review toggle and rename. All scoped to the current
   brand; rename needs the new `device.edit` permission.
6. **Global objects under per-brand permissions:** addons and system
   settings (general, cron secret rotation, update channel) are now
   owner-only; they can no longer be delegated to staff at all.
7. **Legacy updater bypass:** any logged-in staff could call
   `process-system-update` step 4 / `system-update-progress`. Owner-only.
8. **Password-recovery interception:** recovery mail fell back to the first
   brand's SMTP, which brand staff could point at their own server to
   intercept the owner's sign-in token. Recovery mail now uses only
   environment SMTP variables or local `mail()` — never brand SMTP.
9. **Secret disclosure:** view-only staff could read SMTP password, Telegram
   token, webhook secret and full API keys; iPhone SMS secret needed only
   the device page; SMTP test could reuse stored credentials against an
   attacker/private host; plaintext `temp_password` was stored. Secrets are
   masked without edit permission (empty save keeps the stored value),
   iPhone secret needs `device.connect`, SMTP credential reuse requires
   matching host+username and public IPs only, `temp_password` is no
   longer stored.
10. **Stored XSS on public checkout** via brand name, gateway colors and
    theme watermark/text (same origin as admin): colors validated as hex,
    theme rendering escapes/validates all staff-controlled values.
11. **Slug path traversal:** theme/gateway/addon slugs are allowlisted
    before include paths; theme activation requires the theme file to exist.
12. Page-level scoping: brand/staff edit & permission pages, staff
    create/assign dropdowns, plugins + update history (owner-only),
    notification device counts, SMS duplicate-TrxID check, staff-list
    count/search oracle, transaction quick-view permission.

### Already safe (verified)

Active-brand cookie is validated against an active permission row on every
request (no brand switching by tampering); transactions, invoices, payment
links, customers, gateways/credentials, API keys, brand settings, currency/
FAQ/domains, SMS, dashboard/reports/exports are brand-scoped; uploads cannot
execute as PHP (image re-encode, random names, storage rules); no
plugin/theme/addon upload path exists; suspended staff are blocked at login
and per request; staff cannot edit own permissions, self-assign brands,
delete self, target the owner, or set their own role; webhook SSRF
protections were already strong.

### Residual / low (documented, not hidden)

Media in `pp-media/storage/` is public-by-URL with random names (a leaked
link exposes that file); a few mutate-by-ref actions pre-check brand then
mutate by non-unique ref, so a cross-brand ref collision could touch both
rows; TOTP codes have no replay cache inside their validity window;
`pp_admin.role` defaults to `admin` (latent risk for future partial
inserts). Recovery-mail delivery now needs environment SMTP or working
local `mail()` on the server.

### Live verification

13/13 attack scenarios denied for a full-permission brand-A staff member
against brand B (device list, balance read/delete, device rename, victim
password reset, brand delete, addon create, cron rotation, legacy updater,
SQLi field name, plugin download, cron page), legitimate own-brand device
list still works, DB state unchanged, all test data deleted (0 left).

## Round 4 — payment amount manipulation / integration tampering (17 Dec 2026)

Owner scenario: gateway integrated into an e-commerce platform, price ৳100 —
can the customer hack the browser/code to pay ৳50 and still complete?

**Verdict:** no direct hidden-field amount hole. Invoice/API amounts are
server-side; SMS verification compares the received amount against a
server-recomputed net (converted − gateway discount + fee, bcmath, paid must
be ≥ net and ≤ net + tolerance; underpayment only if the merchant configured
`underpaid_tolerance`). Live test: ৳100 order + ৳50 SMS rejected, exact ৳100
completed.

### Edge flaws found and fixed

1. **Gateway restrictions were display-only (high, config-dependent):**
   `allowed_gateways`, min/max and pause hours were enforced only when
   listing gateways; verify endpoints accepted any active same-brand
   gateway — e.g. a link restricted to a no-discount gateway could be paid
   through a 50%-discount gateway by posting its ID. Restrictions are now
   copied into transaction metadata for all payment links and enforced in
   both verify actions (live test: restricted discount gateway rejected
   with "Gateway Not Available"). Net amount ≤ 0 is also rejected.
2. **BanglaQR auto-verify amount-only + fake TrxID (high when auto mode on,
   last-4 off):** a supplied TrxID that did not match the SMS still fell
   through to amount-only matching and was stored as final. A supplied
   TrxID must now match the SMS exactly; the stored TrxID comes from the
   SMS. (Amount-only matching with no TrxID remains, guarded by the
   same-amount conflict check and optional sender-last4 — enable last-4
   for stronger binding.)
3. **Rocket number+amount used only 3 digits:** now 8 digits like other MFS,
   in both verify paths.
4. **Unauthenticated `force-pending-status`** overwrote status+TrxID with no
   validation (TrxID squatting/DoS, fake pending rows): now requires a
   format-valid TrxID, no duplicate on another pending/completed txn, and
   only from initiated/pending.
5. **Default payment link:** POST handler did not recheck paused status,
   `$` in the amount silently switched currency to USDT, negative/zero
   amounts were accepted. All fixed in both payment-link handlers; currency
   always comes from server configuration.
6. **Payment-link quantity race:** stock was decremented before the
   active/expiry check, non-atomically. Now status first, then one atomic
   conditional decrement.
7. **Webhook docs mismatch:** docs said the HMAC key is the API key and
   promised a header that is never sent; code signs with the per-brand
   Webhook Signing Secret. Docs corrected (secret location + example).

### Already safe (verified)

Creation amounts server-side (invoice recomputed from DB items; fixed link
amount from DB; API amount from authenticated merchant, brand from API-key
row, return/webhook hosts must be brand-whitelisted domains); settlement is
atomic with unique provider-TrxID claim and same-brand SMS/gateway checks;
external API gateways re-query the provider and check amount within
1 paisa/cent + currency; manual gateways only create pending; no
customer-callable mark-paid; bundled plugins re-verify via API and check
order binding + amount + currency before crediting.

### Residual (documented)

BanglaQR amount-only mode (no TrxID, last-4 off) can still claim an
unrelated same-amount credit when no conflicting checkout exists — enable
sender-last4. Webhook retries re-sign the stored payload with a fresh
timestamp (merchant idempotency required, documented; no event ID).
Return-URL status is unsigned — merchants must re-verify via API (plugins
do). API create-payment has no idempotency key. Stripe IPN expected-amount
comparison can fail closed with discount/conversion (redirect path works).

## Round 5 — upstream PR review feedback (17 Dec 2026)

1. **Rocket last-3-digits restored:** round 4 changed number+amount
   matching to last 8 digits for all gateways, but real Rocket SMS only
   carries the last 3 digits of the sender account (`A/C:***382`), so
   Rocket auto-verification would break. Both verify paths now match
   Rocket (`sender_key = rocket`) on the last 3 digits and every other
   gateway on the last 8.
2. **database.sql line endings:** restored to upstream LF endings; the
   only diff is now the `expired` status in the transaction enum.
   `.github/badges/` download-count files restored to upstream content
   so they no longer appear in the PR diff.
3. **Recovery mail compromise:** preference is Env SMTP → local
   `mail()` → brand SMTP only when no non-owner account holds
   `brand_settings.edit` on that brand (nobody who could intercept the
   token could have configured the SMTP server). This keeps recovery
   working on hosting where `mail()` is disabled and no Env SMTP is
   set, without reopening the staff-interception path.
