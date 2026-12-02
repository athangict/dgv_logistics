# Deployment guide (dgv_logistics)

Deployment files only. No PHP application code was changed.

## ⚠️ Blocker: no full database
`data/updatedDB.sql` only creates `sys_users` (17 users). The app also needs
the `session` table and all its business tables, so the login page fails with
`Table 'dheyma_logistics_25.session' doesn't exist`. Get a full export of
`dheyma_logistics_25` from the developers or client before deploying. The two
files under `module/Assignmet/` are partial exports (one is `dheyma_mining`);
do not import them.

## Local
- Start: `docker compose up -d --build`, then open http://localhost:8084/
- Uses its own local database (`dheyma_logistics_25`, imported from
  `data/updatedDB.sql` on first start only). With a full export, replace that
  file and run `docker compose down -v && docker compose up -d` (this deletes
  the local database only).
- SendGrid is blocked. SSO and other outside calls are **not** blocked: do not
  use real CID numbers.
- Local SSO needs port 80: see `docker-compose.yml`.

## Dokploy development
1. Compose service, branch `develop`, path `./docker-compose.dev.yml`.
   Turn Autodeploy off (new services start with it on).
2. Use the shared database server's **internal** host, port 3306, with
   logistics' own database and user. Never use root, `dheyma` or another app's
   user:
   ```sql
   CREATE DATABASE dheyma_logistics_25 CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
   CREATE USER 'dgv_logistics_app'@'%' IDENTIFIED BY '<new password>';
   GRANT ALL PRIVILEGES ON `dheyma\_logistics\_25`.* TO 'dgv_logistics_app'@'%';
   ```
3. Import the **full** export into an **empty** database only. Dumps contain
   `DROP TABLE` statements, so importing again deletes live data. Then empty
   the `session` table.
4. Set the environment values in Dokploy, with "Create Environment File" on.
   `DB_PASS` and `INITIAL_DEFAULT_PASSWORD` are required and must be
   **different**. Never reuse passwords between apps.
5. `APP_NAME` changed from MONAL to LOGISTIC and is part of the password salt.
   Set `LEGACY_STATIC_SALT=MONAL-ERP@APL_BTN` so imported passwords can still
   work (not tested with a real login). Do not change `APP_NAME`, `ERP_TAG` or
   `APL_CLIENT` again.
6. SSO needs its own **Development** client. Its redirect address must be
   exactly `https://<domain>/auth/callback`.
7. Domain: service `app`, port 80, HTTPS. Limit who can reach the site first
   (see the first known risk). Check the page content, not only HTTP 200:
   PHP fatal errors also return 200, and the health check still passes.
8. Back up the database and the three upload volumes.

Production uses `docker-compose.prod.yml`. It does **not** block email, and it
needs a default password of 12+ characters with upper and lower case letters,
a number and a symbol.

## Known risks (for the developers)
- **Pages run without a login.** The shared code redirects logged-out users in
  `init()` but does not stop, so the page still runs (same as tourism and
  agri). Fix this in one shared place, and restrict who can reach the site
  until then.
- `FlashMessage.php` prints messages into JavaScript unescaped. This hides SSO
  errors (`missing ) after argument list`) and is an XSS risk.
- The SSO link requests only `openid`, so SSO may not send an email. None of
  the 17 users has a `uuid`, so SSO account matching may fail.
- The SendGrid login is hard-coded in `EmailPlugin.php`. `global.php` also
  has a hard-coded default password.
- `.env` and the SQL files are in git **temporarily** and stay in its history.
  Replace the exposed secrets before production.
- Any password login attempt resets an account to the default password if
  `logins = 0` and it has a salt.
- PHP syntax errors (Pswf, party-adjustment):
  `editpartyadjustment.phtml:153` and `getsalesmemo.phtml:42`.
- `composer.lock` had `"platform": {"php": {}}`, which Composer cannot read.
  Only that value was changed, to `"^7.3"`. The lock is still older than
  `composer.json` (Composer warns), but it installs the same packages as the
  committed `vendor/` apart from the setup-only skeleton installer.
- Old copies (`FleetCopy`, `SalesOLD`, `StockOLD`) and `Assignmet` are in the
  code but not loaded.
- `main`'s `.env` has a `/* */` comment that Docker Compose cannot read.
  On `develop` it starts with `#`. Keep that when merging from `main`.
