# Deploy CargoTrace on Laravel Cloud

Laravel Cloud runs this Laravel application and a managed MySQL database in the same environment. The deployment commands below stop the release when configuration, connectivity, or required tables are missing. They do not create an administrator or copy local data.

## Prepare the application

1. Import `Lutpiuuww/CargoTrace-Global-Shipment-Visibility` into Laravel Cloud and select the production branch. Set PHP to 8.3 or newer.
2. Attach **Laravel MySQL** to the application environment. Use MySQL because the project migrations and deployment checks target it. Laravel Cloud injects its connection values; do not copy `127.0.0.1`, XAMPP credentials, or blank Vercel variables.
3. Set the following environment variables for the application:

   ```env
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://YOUR-APP.laravel.cloud
   DB_CONNECTION=mysql
   SESSION_DRIVER=database
   SESSION_SECURE_COOKIE=true
   CACHE_STORE=database
   QUEUE_CONNECTION=sync
   ```

   Replace `APP_URL` with the actual HTTPS address. Laravel Cloud supplies `APP_KEY` for a new app. Keep an existing production key only if you are migrating existing encrypted sessions or data. `GROQ_API_KEY` is optional; add it as a secret if the assistant should work.

4. Set the **build command** to:

   ```sh
   composer install --no-dev --prefer-dist --optimize-autoloader && node tools/build-styles.cjs
   ```

   CargoTrace serves its committed `public/css` and `public/js` assets. The Node command regenerates the combined stylesheet from its source files; this project does not need the default Vite build for its active pages.

5. Set the **deploy command** to:

   ```sh
   php artisan cargotrace:check-deploy --connection-only && php artisan migrate --force && php artisan cargotrace:check-deploy --database --skip-admin
   ```

   The first check rejects missing configuration and an unreachable database. Migration creates the schema. The final check verifies the tables before the release receives traffic. `--skip-admin` is for the first release, when no administrator exists yet. Once the administrator has been created, remove `--skip-admin` from the deploy command so later releases verify it.

## First release and data

If you need the existing local accounts and shipments, export the local MySQL database and import it into the new, empty Laravel MySQL database **before the first application deployment**. The deploy command then applies any pending migrations. Follow [Laravel's MySQL import procedure](https://laravel.com/cloud/migrate/forge) for the Cloud connection details and import step. Keep the dump outside Git.

If this is a fresh database, create the first administrator after the first release. For an interactive terminal, run `php artisan cargotrace:create-admin` and enter your own email and password. For Laravel Cloud's one-off command runner, add a temporary secret named `CARGOTRACE_INITIAL_ADMIN_PASSWORD` with a unique password of at least 12 characters **before the first deployment**, then run:

```sh
php artisan cargotrace:create-admin --email=you@example.com --name="Your Name" --password-env=CARGOTRACE_INITIAL_ADMIN_PASSWORD
```

Remove that temporary secret after the account is created, then remove `--skip-admin` from the deploy command. The command refuses to replace an existing account and does not print the password. Do not put a password in Git or in the command itself. A fresh database starts without the old accounts and shipments.

On a fresh database, booking routes and carriers also start empty. Add the intended carriers, locations, and booking rates from the administrator workspace before inviting customers. Do not run `php artisan db:seed` against a live database: that seeder creates sample accounts and shipments.

After deployment, open `/up`, `/login`, and `/register`, then sign in and check the shipment list, a customer booking, and the administrator dashboard. `/up` alone does not test database-backed sessions. If a check fails, read its `FAIL` line in the deployment output; no secret value is printed.

The old `vercel.json` is not used by Laravel Cloud. Keep it only if you still need a separate Vercel deployment.
