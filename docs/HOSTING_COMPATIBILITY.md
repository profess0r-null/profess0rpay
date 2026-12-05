# Hosting compatibility: URL wrappers disabled

The core application no longer requires `allow_url_fopen`. cURL, PDO MySQL,
BCMath and the other checked extensions remain required. Hosting Site Isolation
and the choice of a native PHP handler do not need to change for this fix.

Replace these files from the project root, preserving their directory paths:

- `index.php` (the root router, not `install/index.php`)
- `pp-content/pp-include/pp-adapter.php`
- `pp-content/pp-include/pp-functions.php`
- `pp-content/pp-include/class-updater.php`

No database migration or reinstall is required. Back up the files being replaced,
upload all four together, then open `/admin/login`. Normal URL rewriting still
requires the project's root `.htaccess` on Apache/LiteSpeed.

For the redirect-loop correction, also replace the root `.htaccess` together
with the current `index.php`, `pp-adapter.php`, and `pp-functions.php`. The rewrite
must explicitly pass `page=$1`; base URLs must not be derived from a rewritten
`PHP_SELF`. Homepage redirects now use absolute installation-based URLs. Close
an existing looping tab and open a fresh `/admin/login` URL after upload.

Remote receipt logos are fetched with cURL, bounded timeouts, TLS validation and
a size limit, then passed to FPDF as temporary local files. Missing or invalid
optional logos no longer stop receipt generation. Local files and `php://input`
remain readable when `allow_url_fopen` is disabled.

Release checks already use cURL; they now handle timeouts, unsuccessful HTTP
responses and invalid JSON. The old, unconfigured manifest checker no longer
reads an empty path or interrupts payment cron. Its manual action reports that
the legacy source is unavailable; use the current System Settings update page.

Regression command:

```sh
php -d allow_url_fopen=0 tests/hosting_compatibility.php
php -d allow_url_fopen=0 tests/routing_regression.php
```

The checks use production function/requirements source with in-memory HTTP
doubles. They cover the requirements gate, missing cURL, remote read limits and
failures, optional logo cleanup, and release API failures. They do not bootstrap
the app, connect to a database, or make live provider requests. A hosted login
and real receipt download still need verification after upload.
