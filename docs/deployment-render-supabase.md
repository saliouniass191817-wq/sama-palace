# Render and Supabase deployment

## Supabase database connection

Use the shared **Session pooler** connection string shown in the Supabase dashboard under **Connect**. Copy its host exactly; do not derive the pooler hostname from the region. The Session pooler uses port `5432`, database `postgres`, and a username in the form `postgres.<project-ref>`.

Do not use the Transaction pooler on port `6543` for this Laravel/PDO connection. Supabase documents that transaction mode does not support prepared statements.

Configure these variables in the Render service environment. Enter secret values directly in Render; never commit them or put them in this document.

| Variable | Value |
| --- | --- |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_URL` | `https://sama-palace.onrender.com` |
| `SESSION_DRIVER` | `database` |
| `SESSION_SECURE_COOKIE` | `true` |
| `LOG_CHANNEL` | `stderr` |
| `DB_CONNECTION` | `pgsql` |
| `DB_HOST` | Exact Session pooler host copied from Supabase **Connect** |
| `DB_PORT` | `5432` |
| `DB_DATABASE` | `postgres` |
| `DB_USERNAME` | `postgres.<project-ref>` from the copied connection string |
| `DB_PASSWORD` | Supabase database password, entered as a Render secret |
| `DB_SSLMODE` | `require` |
| `TRUSTED_PROXIES` | Optional Laravel trusted proxy list; leave unset to trust all proxies (`*`) when Render proxy IP ranges are not pinned |

Keep the current `APP_KEY` unchanged if Render already has one. If it has never been configured, generate it once and store it as a Render secret before deploying; do not rotate it as part of ordinary deployments.

## Administrator account

The administrator uses the regular phone-and-password login form. Set `ADMIN_PHONE` to a dedicated E.164 phone number and `ADMIN_PASSWORD` to a password of at least 12 characters in Render's environment settings. Optionally set `ADMIN_FIRST_NAME`, `ADMIN_LAST_NAME`, and `ADMIN_ADDRESS`. Keep the password in Render as a secret; do not send or commit it.

After the application migration has completed, create the administrator once from the Render Shell:

```sh
php artisan db:seed --class=AdminUserSeeder --force
```

The seeder is idempotent for an existing administrator and refuses to promote an existing seller account. It is intentionally not called by `DatabaseSeeder`; do not run the demo seeder in production. Administrators sign in at `/login` and are sent to `/admin`. The admin area can manage accounts, shops, and products; deleting a seller also deletes that seller's shop and products, so the interface requires confirmation. The last administrator and the current administrator cannot be deleted.

### If Render Shell is unavailable on the free plan

You can grant administrator access through the Supabase SQL Editor instead:

1. Wait until the Render deployment and database migrations have completed.
2. Register your own account through the app at `/register`, using the phone number you will use to sign in.
3. In the Supabase dashboard, open **SQL Editor** and run this query, replacing the example number with your registered phone number:

   ```sql
   UPDATE public.users
   SET role = 'admin'
   WHERE phone = '+221770000000'
     AND role = 'seller'
   RETURNING id, phone, role;
   ```

4. Confirm the result contains exactly your account and `role = admin`, then sign in at `/login` and open `/admin`.

This does not require Render Shell or the `ADMIN_*` environment variables. Use only a phone number belonging to an account you control. If the query returns no rows, confirm that registration finished and that the phone number matches exactly; an account already marked as admin does not need updating.

## Visitor statistics

The admin dashboard estimates unique visitors per day for the public storefront and each public shop page. It counts guest requests only, ignores common bot and prefetch requests, and uses an HMAC of the request IP and date; raw IP addresses are not stored. This is an estimate: people sharing an IP may count as one visitor, and a person whose IP changes may count more than once. Keep `APP_KEY` stable so daily hashes remain consistent.

For image uploads, enable the S3 protocol in Supabase Storage settings, and use the generated **S3 Access Key ID / Secret Access Key** (not the Supabase anon or service-role API keys). Copy the S3 endpoint and region exactly from the Supabase Storage S3 settings; the endpoint format is `https://<project-ref>.storage.supabase.co/storage/v1/s3`. `AWS_BUCKET` must exactly match an existing bucket name (for example, `products` if that is the bucket you created), and `AWS_USE_PATH_STYLE_ENDPOINT=true`. A public bucket permits public reads; it does not grant upload authorization by itself. Keep these credentials in Render secrets and out of Git or support messages.

Set `LOG_CHANNEL=stderr` in Render so storage exceptions are visible in the service logs. The upload form intentionally shows a generic error; Laravel logs the sanitized exception under `Unable to store uploaded media.` to help identify the underlying S3 response.

Laravel uses the `public` schema. The application also uses Supabase Storage through the existing `AWS_*` variables; keep those values unchanged during the database cutover.

## Data transfer from MySQL

Do not begin this step until the old database has been backed up and the owner confirms its data should be retained. Keep the old database read-only and available for rollback. Import data into the schema created by Laravel migrations; do not import the old `migrations` table or run `migrate:fresh`.

Use a one-time `pgloader` data-only import into a separate staging Supabase project first, or export/import individual tables with CSV and PostgreSQL `COPY`. Load parent tables before dependents: `users`, then `shops`, then `products`, then `clicks`; load `sessions` after `users`. Other cache and queue tables can be imported only if their transient contents matter. Convert date/time values consistently to UTC and retain decimal product prices exactly.

After import, reset each auto-increment sequence (`users`, `shops`, `products`, `clicks`, `jobs`, and `failed_jobs`) with `setval(pg_get_serial_sequence(...), MAX(id), true)`; use `setval(..., 1, false)` for an empty table. Compare source and target row counts table by table, check foreign-key orphans, and test sign-in and seller flows before switching traffic. Keep an export and the old database until this verification is complete.

## Deployment order

1. Keep the current MySQL database untouched. Take a backup/export and record row counts before cutover.
2. Apply Laravel migrations to the empty Supabase schema and import the MySQL data. Pause writes during the final export/import window so no records are lost between the snapshot and the switch.
3. Verify row counts, sequences, foreign keys, RLS, and the main application flows while the old database remains available.
4. Add the production variables in this document to Render using **Save only**. This avoids restarting the current image before the replacement image includes `pdo_pgsql`.
5. Deploy the reviewed PHP 8.4 image that installs `pdo_pgsql` and listens on Render's `PORT` (default `10000`). On container start, migrations run with `php artisan migrate --force --isolated`; if they fail, the container exits instead of starting Apache. Do not run the demo seeder in production.
6. Verify deployment logs and the application flows, then reopen writes. Keep the previous MySQL database and export available through the rollback window.

In Render's service settings, set **Health Check Path** to `/api/readyz`. This endpoint runs a simple database query and returns HTTP `200` only when Laravel can reach the configured database; it returns HTTP `503` while the database is unavailable. It uses Laravel's stateless API middleware so a database-backed session cannot fail before the readiness check runs. Keep the container start behavior independent of readiness: Apache starts even if migrations cannot reach the database, and Render can then report the instance unhealthy until the database recovers. The framework `/up` route only confirms the application process is serving requests and does not check database readiness.

## Tâches planifiées

Créez un Render Cron Job exécutant `php artisan schedule:run` chaque minute. C’est indispensable pour lancer `sessions:prune-expired` et `visitors:prune` chaque jour. La première commande supprime les sessions plus anciennes que `SESSION_LIFETIME`; la seconde supprime les visites de plus de 90 jours.

Laravel trusts forwarded host, scheme, and client IP headers from `TRUSTED_PROXIES`. The optional `TRUSTED_PROXIES` environment variable accepts Laravel's supported proxy value, such as `*` or a comma-separated list of trusted IPs/CIDRs. When unset, it defaults to `*` to preserve the current Render forwarded-IP behavior, including client IP based rate limits. Set an explicit list only when you have the complete proxy ranges for the deployment; an incomplete list can cause Laravel to read the proxy address instead of the client IP.

Render starts a new deployment when the code is deployed; its environment-variable page also offers **Save only**, which applies saved values on a later deploy. Schedule the cutover with the Render service settings and the availability of the old database in mind.

## Rollback

To roll back the application, deploy the previous image/commit and restore the prior MySQL environment variables. The old MySQL database is not modified by this migration. Keep both databases available until the rollback window is closed. Never use `migrate:fresh`, `DROP`, or `TRUNCATE` as a rollback procedure.

## Row-level security

The PostgreSQL migration enables RLS on the application's tables in `public` without adding policies. Supabase REST/API roles therefore receive no table access through RLS. Laravel connects from the server using its database credentials; keep those credentials private and never expose them in the browser.
