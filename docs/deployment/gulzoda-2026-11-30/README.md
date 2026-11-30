# Gulzoda production deployment — 2026-11-30

The Gulzoda storefront and admin are live at https://new.art-mokhitobon.uz. Both HTTP hostnames and HTTPS `www.new.art-mokhitobon.uz` redirect to this canonical HTTPS address.

## Installed application

- Server: `169.58.252.161`; Ubuntu 24.04, Nginx 1.24, PHP 8.3.6 FPM, MariaDB 10.11.
- Application: Laravel 12.54.1, production mode, debug off, dedicated `gulzoda_shop` database and `gulzoda_app` database user. Existing CRM and Avto application directories/databases were not replaced.
- Release: `/var/www/gulzoda_shop/releases/20261130T160912Z`; `/var/www/gulzoda_shop/current` points to this release.
- Persistent environment/storage: `/var/www/gulzoda_shop/shared/.env` and `shared/storage`. Environment permissions are `0640 root:gulzoda-shop`; private uploads are `0700` and not served by Nginx.
- FPM pool: `gulzoda-shop`, system user `gulzoda-shop`, socket `/run/php/gulzoda-shop.sock`. Only this site's Nginx configuration was added; PHP-FPM and Nginx were gracefully reloaded after their configuration checks passed.
- Optimized production Composer dependencies installed without development packages; all 24 migrations recorded; Laravel configuration/routes/views cached; public storage linked.
- Imported the existing dedicated local Gulzoda catalog and content: 23 products, 5 categories, 6 portfolio works, 11 content blocks and one administrator. No production seeder overwrote those edits.

The initial release archive contains 467 files, is 53,603,319 bytes and has SHA256 `1f004945f38cbc8e8f4d8c3a675de35bd4a8ce914c26853ea9e32b5ca5bcb131`. It excludes local secrets, `.codex`, Git, database dumps, development dependencies, tests/docs and runtime logs/caches. A concurrent authorized Telegram-link update changed three runtime files after packaging; their server hashes match the current local files and are recorded in `production-runtime-verification.json`. The archive hash identifies the initial package, not those subsequent changes.

The subsequently approved **Atelye dastxati** navigation is now permanent on the default homepage, with local Marck Script fonts and stitched fabric labels. Six navigation/view/comparison files were updated after checking their original server hashes and preserving root-only backups; compiled views were refreshed. This patch is recorded separately in `selected-navigation-deployment.json`. It preserves the Chok icons, Islimiy ornaments, five navigation destinations and catalog/cart behavior.

## HTTPS and access

Let's Encrypt certificate covers the canonical hostname and its www alias, valid until 2027-02-28. `certbot.timer` is enabled/active; a simulated renewal passed. The renewal deploy hook validates and reloads Nginx for this certificate lineage.

Admin: https://new.art-mokhitobon.uz/login, login `admin`. The production account's demonstration password was replaced with a generated password. It is stored only in the ignored local deployment state, protected with Windows DPAPI. From the local project directory, run:

```powershell
.\.codex\deploy\copy-admin-password.ps1
```

This copies the password to the clipboard without printing it. Deployment credentials and SSH/database passwords are not part of this report or the release archive. Local admin credentials were not changed.

## Verification

- Preflight: 142 PHP tests / 1,480 assertions and Vite build passed. The Telegram-link change also has its separate 21-test / 301-assertion report in the project context.
- Public production browser QA: 22/22 checks passed at 1440, 390 and 320 pixels with normal HTTPS certificate verification. Selected Chok icons and Islimiy ornament, search/category filtering, product configuration/modal, local cart/favorites and reload worked. All 53 actual photo sources loaded; no JavaScript or failed application HTTP responses. Eagerly loading every photograph exceeded an initial 15-second cold-load QA deadline, then completed in the targeted 45-second recheck; exact total transfer time was not measured.
- Admin production QA: authentication, secure dedicated session cookie, 23 resource/page routes, simplified banner editor, account menu, mobile sidebar and logout passed. The initial immediate visibility probe raced the account menu's exit animation; the targeted check waited for it and passed. The final targeted report also verifies a real HTTPS Livewire dashboard refresh (200) and rejection of empty order/custom-order/feedback requests (422). No test order, custom request or feedback was created; business counts remained zero.
- Runtime: homepage, `/up` and `/login` return 200; guest `/admin` redirects to login. `.env` and `.git` paths are denied. PHP error log has no application failures. The two Laravel log entries before activation record the corrected CLI storage-link permission issue; subsequent browser/API checks produced no application failure.
- Authoritative DNS servers return A `169.58.252.161` for both names. Trusted TLS/SNI and canonical redirects passed. Globalvoice redirect and the two Avto HTTPS sites remained functional. The existing `db.globalvoice.uz` vhost listens only on HTTP: its HTTPS hostname mismatch predates this site's deployment and its configuration was not changed.

Reports/screens are alongside this file. `production-admin-verification.json` preserves the initial probe result; its resolved animation check and the Livewire/API checks are in `production-admin-targeted-verification.json`. `production-domains-verification.json` preserves the independent domain audit with the existing database-host TLS limitation annotated.

## Runtime boundaries

Approved sample prices, test contacts and reference photography labels remain in place. Orders and custom requests save to the dedicated Gulzoda database; no payment provider or website-to-bot order synchronization was added. The separate Telegram bot link is configured, while its own service/database are maintained separately.

The first release and private import files remain under the root-only staging directory for recovery. Future releases should preserve shared storage/environment and back up this site's database before migrations. Do not rerun the initial provisioning/import scripts against the populated database.
