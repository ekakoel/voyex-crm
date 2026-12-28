# Production Deployment Automation — Voyex CRM

## Target

- Production URL: https://crm.balikamitour.com
- Repository: https://github.com/ekakoel/voyex-crm
- Deployment branch: main
- Hosting: Hostinger Business Web Hosting
- Workflow: .github/workflows/laravel-tests.yml
- Hostinger Git integration: connected to ekakoel/voyex-crm, branch main
- Hostinger native auto-deploy: DISABLED. Do not enable it; it would deploy on push before GitHub Actions finishes.

## Release flow

1. A push to main starts the complete Laravel CI suite.
2. CI validates Composer, builds Vite assets, checks PHP syntax, migrates only the isolated MariaDB CI service, compiles Blade, runs shared PHPUnit and schema-isolated tests.
3. The production job runs only for a push to main and only after the complete tests job succeeds.
4. GitHub Actions connects to Hostinger over SSH using a dedicated deploy key and a pinned ED25519 server host-key fingerprint.
5. The job fast-forward updates the existing Git checkout in public_html, installs production Composer dependencies, builds Laravel caches, and uploads the Vite artifact from the successful CI run.
6. A final static smoke check confirms the Vite manifest is served and source/configuration paths are denied.

Pull requests and non-main branches never deploy. Hostinger's native auto-deploy remains OFF so it cannot bypass CI.

## Hostinger configuration verified

- Domain: crm.balikamitour.com, active with SSL.
- Hostinger Git repository: https://github.com/ekakoel/voyex-crm.
- Branch: main.
- Git source directory: ./.
- Git destination: public_html.
- SSH access is enabled for the hosting account.
- A dedicated public key named github-actions-voyex-crm-prod has been added to Hostinger SSH authorized keys.
- The Hostinger ED25519 host key fingerprint is pinned in the GitHub Actions workflow. The workflow refuses the connection if the fingerprint differs.
- A fresh manual Hostinger file backup was created before production file changes (2026-12-27 23:46, approximately 1.6 GB).

## Laravel web-root protection

Hostinger's document root is public_html, while the Laravel entry point is public/index.php. The repository root therefore must not be served directly.

The root .htaccess:
- Routes requests through Laravel's public/ directory without changing the visible URL.
- Blocks direct access to dotfiles, .env, .git, Laravel source/runtime directories, Composer manifests, test configuration, and project documentation.
- Routes public /storage URLs to public/storage while keeping the project-root storage directory private.
- Keeps .well-known available for domain verification.

A regression test, tests/Unit/HostingerRootHtaccessTest.php, protects the required rewrite and deny rules.

## Production environment configuration

The live public_html/.env was absent before the recovery. A domain-owned legacy environment file existed at:

/home/<hosting-account>/domains/crm.balikamitour.com/voyex-crm/.env

The recovery reused this existing file only after verifying, without printing values, that it contained the expected existing MySQL database/user, a non-empty APP_KEY and DB_PASSWORD. It preserved the existing credentials and normalized only these non-secret settings:

- APP_ENV=production
- APP_DEBUG=false
- LOG_LEVEL=error
- APP_TIMEZONE=Asia/Makassar
- APP_URL=https://crm.balikamitour.com

No credentials were generated or rotated.

## GitHub Actions secret

Add one repository Actions secret:

| Secret | Value |
|---|---|
| HOSTINGER_SSH_KEY | Unencrypted ED25519 private key corresponding to the public key `github-actions-voyex-crm-prod` installed in Hostinger. Store the complete private-key block, not the `.pub` line. Real multiline and literal `\\n` formatting are accepted; a base64-encoded private key is accepted with the `BASE64:` prefix. |

Never commit or share the private key. Do not store it in Obsidian, project documentation, or repository files. The automated deploy job remains skipped until this secret is configured.

## Database and production safety

- The automated workflow does not run php artisan migrate, any seeder, migrate:fresh, db:wipe, import, or reset.
- If a pushed commit changes files under database/migrations/, the deploy job deliberately fails closed. Review the migration, take a verified production backup, obtain explicit approval, and apply it through a controlled release procedure.
- The current production database is an existing database. Do not reset, recreate, rename, or change its password as part of deployment.
- The deploy script checks the expected database name and username but never prints the database password.
- The deploy script uses fast-forward-only Git updates; it does not force-reset the production checkout.
- The server working tree must be clean before Git updates.
- No database rollback or automatic schema migration is performed.

## First-time enablement checklist

- [x] Verify domain, SSL, repository, and branch.
- [x] Keep Hostinger native auto-deploy disabled.
- [x] Verify SSH access.
- [x] Add the dedicated public SSH key to Hostinger.
- [x] Pin and verify the Hostinger ED25519 server fingerprint in GitHub Actions.
- [x] Create a fresh manual file backup.
- [x] Add root Laravel .htaccess protection and its regression test.
- [x] Add HOSTINGER_SSH_KEY to repository Actions secrets (the workflow validates the private key format and its public-key fingerprint before SSH).
- [x] Confirm the latest GitHub CI run passes.
- [x] Verify the Vite manifest and protected source paths.
- [x] Complete approved read-only production database connectivity and table-count verification; write operations still require separate explicit approval.

## Production recovery record — 2026-12-28

- Production checkout was 12 commits behind origin/main (local 26c552f; origin/main 653f17e). The server working tree was clean and the intervening changes contained no database migrations.
- GitHub Actions run 52227423074 for 653f17efb770a7e12ad0545515341778045d3c1c completed successfully: Laravel Tests and Date Format Guard passed. The Deploy to Hostinger Production job was skipped because HOSTINGER_SSH_KEY was not configured.
- Direct Hostinger recovery used a fast-forward-only update to 653f17efb770a7e12ad0545515341778045d3c1c; no force reset or database operation was run.
- Restored public_html/.env from the existing sibling voyex-crm/.env, validated expected production settings without displaying secrets, set permissions to 600, and normalized production APP settings.
- Restored the repository root .htaccess. This routes requests through public/ and denies direct HTTP access to environment, Git metadata, source/runtime directories, Composer files and project documents.
- Ran Composer production dependency installation. Removing dev dependencies exposed stale generated bootstrap package manifests referencing the removed Collision provider; regenerated optimized autoload/package discovery with composer dump-autoload --no-dev.
- Rebuilt config, route and Blade caches. PHP's symlink() function was disabled, so created the public/storage symlink using the hosting shell: public/storage -> ../storage/app/public.
- HTTP smoke checks passed: /, /login and /build/manifest.json returned 200; composer.json, .env, .git/config, vendor/autoload.php and app/ returned 403.
- Login response contained the expected Bali Kami Tour login form. Vite manifest references were checked against files present on the server.
- No production database query, migration, seeder, reset, import or write was performed. Authenticated workflows and database connectivity were not verified and remain a separate controlled check.
- Hostinger native auto-deployment remains OFF. GitHub Actions deployment automation still requires HOSTINGER_SSH_KEY; the recovery was performed directly through Hostinger shell after CI passed.

## Operational note

CI green alone is not proof of production deployment. For automated releases, production is considered deployed only when the GitHub deploy job succeeds and its smoke checks pass. A skipped deploy job means its SSH secret is not configured. For manual recovery, record the deployed commit and production HTTP smoke checks as above. Dynamic database-dependent and authenticated workflow checks require separate authorization and verification.


## Read-only production database verification — 2026-12-28

- Explicit user approval was obtained before this check.
- Laravel bootstrapped successfully and connected to the configured production MariaDB database. The selected database matched the Laravel MySQL connection configuration.
- The check ran inside `START TRANSACTION READ ONLY` and ended with `ROLLBACK`. It executed only `SELECT` statements against the current database and `information_schema`; no INSERT, UPDATE, DELETE, DDL, migration, seeder, reset, import, or other data mutation was run.
- MariaDB version: 12.3.4-MariaDB-log. Base tables: 73. Migration records: 229.
- Row-count snapshot: users 13; customers 5; inquiries 6; inquiry communications 2; quotations 3; quotation items 34; quotation revisions 4; bookings 0; booking items 0; booking adjustments 0; booking item vouchers 0; invoices 0; payments 0; failed jobs 0.
- Application runtime checks: APP_KEY configured, APP_DEBUG=false, APP_ENV=production, session driver=file, config cache and route cache present.
- Live HTTP checks remained successful: /, /login, and /build/manifest.json returned 200.
- No database data was deleted or modified by this verification. The row counts are a point-in-time snapshot; they are not a comparison against an earlier backup. Authenticated end-to-end workflows were not tested.
- Any future database writes, migrations, or operational changes require separate explicit approval.


## SSH deploy-key validation hardening — 2026-12-28

- The first automated deployment attempt after adding the repository secret failed before authentication: OpenSSH reported `Load key ... error in libcrypto`, followed by `Permission denied (publickey,password)`.
- The CI test job passed; the secret was present and the Hostinger server host-key fingerprint check passed. The failure was isolated to the private deploy-key file supplied through `HOSTINGER_SSH_KEY`.
- Hostinger's authorized key entry `github-actions-voyex-crm-prod` was read through the Hostinger connector. Its public-key fingerprint is `SHA256:jm2+snLz0cq0LDRrSPHuYYnt7b0BSzfJE+xWqINep7g`.
- Workflow commit `ba7c9ab66dbe7b504d19e8a467c6f02087acd985` now normalizes CRLF and literal `\\n` separators, accepts a `BASE64:`-prefixed encoded private key, validates the unencrypted private key with `ssh-keygen`, and compares its derived public fingerprint with the exact Hostinger authorized key before attempting SSH.
- The private key is never printed or written to repository artifacts. A malformed, encrypted, public-only, or mismatched key is rejected before deployment.
- This hardening changes only the GitHub Actions workflow; it does not alter production files or database contents. The deployment must still be rerun and the production smoke check must pass before the release is marked deployed.


### Follow-up validation result

- GitHub Actions run `52243264361` (commit `dc4f920b65095cfc253f666de37000458d75b8ef`) passed the complete Laravel test job, including PHPUnit and schema-isolated tests.
- The new SSH preflight rejected `HOSTINGER_SSH_KEY` with the explicit message that it is not a readable unencrypted OpenSSH private key. SSH authentication and all production deployment commands were therefore skipped.
- This confirms the repository secret currently contains malformed/non-private/encrypted key material, not merely an escaped-newline formatting issue. The secret value is intentionally not readable through the GitHub connector and was never printed.
- Required operator action: replace the repository secret with the complete unencrypted OpenSSH private key corresponding to the Hostinger public-key fingerprint above. Do not paste the `.pub` public key. If the matching private key is unavailable, generate a new ED25519 pair, install its public key in Hostinger, then store its private key in the GitHub secret.
- After the secret is corrected, rerun the latest failed deployment job/run. Do not consider deployment complete until the deploy job and final production smoke check both succeed.


### Confirmed deploy-key fingerprint — 2026-12-28

- The user verified the local ED25519 public key paired with `$HOME\\.ssh\\voyex_crm_deploy` using `ssh-keygen -lf "$HOME\\.ssh\\voyex_crm_deploy.pub" -E sha256`.
- Confirmed fingerprint: `SHA256:uCg1KiIv0jaO/2rItyH2m37gLTr6Gt2PHhWsXK1sqVw`. It matches the Hostinger authorized key named `github-actions-voyex-crm-prod`.
- The earlier fingerprint `SHA256:jm2+snLz0cq0LDRrSPHuYYnt7b0BSzfJE+xWqINep7g` is historical and has been superseded.
- Workflow commit `b577b547b82e824dcaa45be366702cd6acafde4` updates `EXPECTED_DEPLOY_KEY_FINGERPRINT` to the confirmed value. The private key itself is never copied to GitHub chat, repository files, or Obsidian.
- Before deployment can pass, update repository Actions secret `HOSTINGER_SSH_KEY` with the matching unencrypted private key, preferably as `BASE64:` plus Base64 of the raw private-key file bytes. Never use the `.pub` file.
- No deployment retry, production SSH connection, or production file/database modification has occurred as part of this correction.


## Approved production migration — Guest module — 2026-12-28

- The production `/guests` page returned a server error because the configured production database did not contain the `quotation_guests` table. Laravel log confirmed MariaDB error `SQLSTATE[42S02]` for that table.
- Reviewed the exact repository migration `database/migrations/2026_12_04_000000_create_quotation_guests_table.php` on `main`. It creates the guest records table, links each guest to `quotations.id` with cascading delete behavior, and adds the quotation/guest-type index. Its `up()` method first checks whether the table already exists.
- The user explicitly approved applying this one migration to the configured production database. Executed only:
  `php artisan migrate --force --path=database/migrations/2026_12_04_000000_create_quotation_guests_table.php`
- Result: migration completed successfully; `migrate:status` reports the migration as `Ran` in batch 15. A read-only count returned 0 existing guest rows immediately after table creation.
- HTTP smoke check for `/guests` returned 302, which is the expected unauthenticated redirect rather than the previous database-driven 500. Authenticated browser rendering and guest CRUD were not tested in this operation.
- No database reset, table drop, seeder, import, or deletion was run. Existing business records and other tables were not intentionally modified.
- Historical log entries still contain the pre-fix missing-table exception; do not interpret those historical lines as a current failure. Check only new log entries for recurrence.
- Follow-up: perform an authenticated browser check of `/guests`, verify Guest list and authorized actions, and update this record if any further issue is found.
