# Deploy CargoTrace on alwaysdata Free

This route is intended for a class presentation. alwaysdata Free currently offers PHP, MariaDB, SSH, an `alwaysdata.net` address, and 1 GB of storage without a payment card. Its 256 MB RAM and shared CPU are suitable for a small demonstration, not a traffic-heavy release. Check the current plan terms before signing up.

## 1. Create the hosting resources

1. Create a **Free** account at [alwaysdata](https://www.alwaysdata.com/en/). The account owner completes registration and accepts its terms.
2. In **Environment > PHP**, select PHP **8.3 or newer** for the account.
3. In **Databases > MySQL**, create a MariaDB database and user. Save the exact host, database name, username, and password shown in the panel. The host normally follows `mysql-ACCOUNT.alwaysdata.net`; use the panel's value if different.
4. In **Web > Sites**, create a **PHP** site for the account's `alwaysdata.net` address. After the repository is cloned below, set its root directory to `/home/ACCOUNT/www/cargotrace/public`. The `public` directory must be the web root; the repository root contains `.env` and application code and must never be served directly.

For this project, `ACCOUNT` is `cargotrace-lutpiuuww` and the site address is `https://cargotrace-lutpiuuww.alwaysdata.net`. The GitHub account name is `Lutpiuuww`.

## 2. Install the repository over SSH

Connect with the SSH user shown under **Remote access > SSH/SFTP**, then run:

```sh
mkdir -p ~/www
git clone https://github.com/Lutpiuuww/CargoTrace-Global-Shipment-Visibility.git ~/www/cargotrace
cd ~/www/cargotrace
composer install --no-dev --prefer-dist --optimize-autoloader
cp .env.example .env
```

The repository already contains the site's built CSS and JavaScript, so Node/Vite is not needed on the server. Do not upload local `.env`, `vendor`, or `node_modules` and do not add secrets to Git.

Edit the new `.env` with `nano .env` (or another server editor). Set at least:

```env
APP_NAME=CargoTrace
APP_ENV=production
APP_DEBUG=false
APP_URL=https://ACCOUNT.alwaysdata.net
DB_CONNECTION=mysql
DB_HOST=mysql-ACCOUNT.alwaysdata.net
DB_PORT=3306
DB_DATABASE=DATABASE_FROM_PANEL
DB_USERNAME=USER_FROM_PANEL
DB_PASSWORD=PASSWORD_FROM_PANEL
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=sync
MAIL_MAILER=log
```

Use your site's actual HTTPS address for `APP_URL`. Keep `GROQ_API_KEY` empty if the assistant is not needed for the presentation; if used, set it only in `.env` on the server. Generate the app key and prepare the schema:

```sh
php artisan key:generate
php artisan cargotrace:check-deploy --connection-only
php artisan migrate --force
php artisan cargotrace:check-deploy --database --skip-admin
```

Every deployment check should print `PASS`. A connection failure usually means the MySQL host, database, user, password, or database-user permissions are wrong. Clear cached configuration with `php artisan config:clear` after changing `.env`.

## 3. Add data and verify

For a fresh database, create the first administrator interactively with `php artisan cargotrace:create-admin`. Then add the carriers, locations, booking rates, and shipments needed for the presentation through the application. A fresh database will not automatically contain accounts or shipments from your local XAMPP database.

The presentation site was initialized with migrations, then populated with a **data-only** export from the local XAMPP database through phpMyAdmin. This preserved the server schema and migrations. The import included shipments, tracking events, related records, and role accounts; it excluded sessions, cache, jobs, and tokens. A database copy named `cargotrace-lutpiuuww_backup` was made first, and the administrator created on the server was retained. The imported data contains 66 shipments, 245 tracking events, 3 orders, and 3 payment records as of 29 November 2026. Keep SQL exports outside Git and remove temporary copies after verification. Avoid `php artisan db:seed` on the public site because it creates sample accounts with predictable credentials.

An import of local accounts invalidates existing browser sessions. Sign in again with the administrator account created on the server. Before repeating an import, take a fresh backup and check whether the server has received any new registrations or orders; a repeat data import can overwrite matching IDs.
The old local accounts were retained and remain active: 1 original administrator, 9 customers, and 3 logistics operators. The separately created server administrator also remains active. Users can sign in with their existing passwords. Do not publish account credentials in the repository.

Check `https://ACCOUNT.alwaysdata.net/up`, `/login`, and `/register`, then sign in as administrator and customer. Open a shipment, the 2D map, the 3D globe, and the PDF export. `/up` alone does not verify database-backed sessions. If a page fails, inspect `storage/logs/laravel.log` over SSH and the PHP/site logs in the alwaysdata panel.

## 4. Automatic deployment after each push

`.github/workflows/deploy-alwaysdata.yml` deploys every push to `main` and can also be started from GitHub **Actions > Deploy to alwaysdata > Run workflow**. It updates the existing checkout, installs locked Composer dependencies, applies pending migrations, clears Laravel caches, checks the database, then checks the public `/up` endpoint. It does not import or replace the production database. The workflow stops if tracked server files have local edits, so those edits are not overwritten.

One-time SSH setup is required before the first push-triggered run:

1. A dedicated ED25519 key pair was generated on this computer at `C:\Users\USER\.ssh\cargotrace_github_actions` (private) and `C:\Users\USER\.ssh\cargotrace_github_actions.pub` (public). Keep the private file outside the repository. If setting up from another computer, generate a new dedicated key pair there.
2. Sign in to the alwaysdata administration panel. Under **Remote access > SSH/SFTP**, open the SSH user `cargotrace-lutpiuuww`, then **SSH Keys > Add a SSH Key**. Paste the entire contents of the `.pub` file. Do not paste the private key there.
3. In the same alwaysdata SSH page, compare its ED25519 server fingerprint with the candidate in `C:\Users\USER\.ssh\cargotrace_known_hosts_candidate` using `ssh-keygen -lf` on that file. Only use the host key after the fingerprints match. If the candidate file is missing or does not match, obtain the current key and verify it again against the panel.
4. In [GitHub repository Actions secrets](https://github.com/Lutpiuuww/CargoTrace-Global-Shipment-Visibility/settings/secrets/actions), create `ALWAYSDATA_SSH_PRIVATE_KEY` with the entire private key file contents and `ALWAYSDATA_SSH_KNOWN_HOSTS` with the verified host-key line. Both must be repository **secrets**, never ordinary variables or committed files.
5. Push the workflow and code changes to `main`. Open **Actions > Deploy to alwaysdata** and confirm the run succeeds. If desired, use **Run workflow** to retry without a new push. The server must already have `~/www/cargotrace` on branch `main` and its own private `.env`.

After setup, every successful push to `main` replaces this manual update sequence:

```sh
cd ~/www/cargotrace
git pull --ff-only origin main
composer install --no-dev --prefer-dist --optimize-autoloader
php artisan migrate --force
php artisan config:clear
php artisan view:clear
```

If a run fails, inspect its GitHub Actions log. Missing secrets fail before SSH; an SSH host-key mismatch stops before any remote command; a dirty server checkout stops before Git updates; Composer or migration failures stop the run and need a manual fix. The workflow does not push to GitHub or change account passwords.

Sources: [alwaysdata Free plan](https://www.alwaysdata.com/en/offers/), [PHP setup](https://help.alwaysdata.com/en/docs/web-hosting/languages/php/configuration/), [Composer](https://help.alwaysdata.com/en/docs/web-hosting/languages/php/packages/), [MariaDB connection](https://help.alwaysdata.com/en/docs/web-hosting/databases/mariadb/), [SSH](https://help.alwaysdata.com/en/docs/web-hosting/remote-access/ssh/).
