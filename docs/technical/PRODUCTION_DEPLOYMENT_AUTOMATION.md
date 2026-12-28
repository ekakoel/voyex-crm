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

The live public_html/.env was absent. A domain-owned legacy environment file exists at:

/home/<hosting-account>/domains/crm.balikamitour.com/voyex-crm/.env

The deployment job reuses this existing file only when public_html/.env is absent. It does not print or store secret values. It preserves the existing APP_KEY, database password, and mail credentials, then normalizes only these non-secret settings:

- APP_ENV=production
- APP_DEBUG=false
- LOG_LEVEL=error
- APP_TIMEZONE=Asia/Makassar
- APP_URL=https://crm.balikamitour.com

Before deploying, the script fails closed unless the environment file contains the existing MySQL configuration for the CRM database and a non-empty existing APP_KEY and DB_PASSWORD. It does not generate or rotate credentials.

## GitHub Actions secret

Add one repository Actions secret:

| Secret | Value |
|---|---|
| HOSTINGER_SSH_KEY | Dedicated ED25519 private key corresponding to the public key github-actions-voyex-crm-prod already installed in Hostinger |

Never commit or share the private key. Do not store it in Obsidian, project documentation, or repository files. The deploy job remains skipped until this secret is configured.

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
- [ ] Connect GitHub browser session and add HOSTINGER_SSH_KEY to repository Actions secrets.
- [ ] Confirm the latest GitHub CI run passes.
- [ ] Rerun the workflow after the secret is added and verify the production deploy job.
- [ ] Verify the Vite manifest and protected source paths.
- [ ] Obtain explicit approval before any production database query, migration, or other database operation.

## Operational note

CI green is not proof of production deployment. Production is considered deployed only when the GitHub deploy job succeeds and the static smoke checks pass. A skipped deploy job means the SSH secret has not been configured. The dynamic Laravel application/database health check remains a separate controlled verification step.
