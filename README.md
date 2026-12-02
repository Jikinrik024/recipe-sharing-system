# Savore

A single PHP app backed by MySQL or PostgreSQL. One web root (`public/`) serves both the pages and the JSON API, so there is no CORS setup, no separate frontend server, and no hard-coded ports.

## Structure

```
config/db.php            MySQL/PostgreSQL connection (local.php or DATABASE_URL)
database/schema.sql      MySQL schema + seed data
database/schema.postgres.sql  PostgreSQL schema for Supabase
database/seed_recipes.php  Add 10 Asian sample recipes (safe to rerun)
Dockerfile               Apache/PHP container for Vercel
src/helpers/             response, auth/CSRF, uploads, view helpers
src/controllers/         Auth, Recipe, Admin logic
src/routes/api.php       /api/* router
views/                   layout.php + one PHP view per page (nav is server-rendered)
public/index.php         Front controller: the only entry point
public/assets/           css + js
public/uploads/          user-uploaded images
```

## Routes

| URL | Page |
| --- | --- |
| `/` | Discover |
| `/login`, `/register` | Auth |
| `/account` | Set or verify account email (login required) |
| `/verify-email`, `/forgot-password`, `/reset-password` | Email verification and password recovery |
| `/create`, `/saved` | Require login (redirects to `/login`) |
| `/recipe?id=N` | Recipe detail |
| `/admin/deletions` | Recipe approval and removal moderation (admins only) |
| `/api/...` | JSON API (same endpoints as before) |

Accounts register with a username, email, and password and sign in with a username and password. Registration also requires a matching password confirmation. Login is allowed before email verification, but recipe submissions require a verified email. Existing accounts can add an email from Account.
New recipe submissions wait for admin approval before appearing in Discover. The submitter and admins can preview a pending recipe; admins approve it from the moderation page.

## Run locally

1. Import `database/schema.sql` into MySQL/MariaDB, or `database/schema.postgres.sql` into PostgreSQL/Supabase.
2. For an existing database, run `database/migrations/20261202_username_auth.sql`, the recipe approval migration for your database (`20261202_recipe_approval.mysql.sql` or `20261202_recipe_approval.postgres.sql`), and the email workflow migration (`20261202_email_auth.mysql.sql` or `20261202_email_auth.postgres.sql`). Existing accounts keep their login access and can add an email later.
3. Add the sample recipes with `php database/seed_recipes.php` (the script only adds missing recipes).
4. Either use the built-in server:

   ```
   php -S localhost:8000 -t public public/index.php
   ```

   or put the folder in XAMPP's `htdocs` and open `http://localhost/savore/public/`
   (the app detects its own sub-folder, so links work either way).

For production, point the web server's document root at `public/` and put DB credentials in `config/local.php`:

```php
<?php return ['host' => '...', 'database' => '...', 'username' => '...', 'password' => '...'];
```

## Vercel and Supabase

The project includes a Dockerfile for Vercel's Container Runtime. Keep local MySQL as the default, or set `DATABASE_URL` to use an external MySQL or Supabase PostgreSQL database. The application uses one configured database per deployment; it does not synchronize between two database servers. For Supabase:

1. Create a Supabase project and run `database/schema.postgres.sql` in its SQL Editor. This enables RLS on the app's tables. Savore accesses the database server-side using the project database role, which bypasses RLS; do not expose `DATABASE_URL` to the browser. If you later access these tables through Supabase's Data API, add appropriate RLS policies first.
2. Create a **public** Storage bucket named `recipe-images`.
3. In Vercel project settings, add these server-side environment variables:
   - `DATABASE_URL`: Supabase PostgreSQL connection URI; use the transaction pooler URI for serverless deployments and include `sslmode=require`.
   - `SUPABASE_URL`: the project URL.
   - `SUPABASE_SERVICE_ROLE_KEY`: the private server-side service role key.
   - `SUPABASE_STORAGE_BUCKET`: `recipe-images`.
   - `SMTP_HOST`, `SMTP_PORT`, `SMTP_USERNAME`, `SMTP_PASSWORD`, `SMTP_ENCRYPTION`
   - `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`, `APP_URL`
4. Import the project into Vercel and deploy using the Container preset. Keep Vercel's system environment variables enabled so `VERCEL=1` selects database-backed sessions. If using a database created before `app_sessions` was added, run `database/migrations/20261202_sessions.postgres.sql` for PostgreSQL, or `database/migrations/20261202_sessions.mysql.sql` for MySQL. For an existing Supabase database, also run `database/migrations/20261202_recipe_approval.postgres.sql` and `database/migrations/20261202_email_auth.postgres.sql` in the SQL Editor. For an existing Supabase database where RLS is still disabled, run `database/migrations/20261202_enable_rls.postgres.sql` after creating the session table. The Docker image includes both MySQL and PostgreSQL PDO drivers; without `DATABASE_URL`, the existing local MySQL configuration remains active.

The service role key must stay in Vercel's environment settings and must never be exposed in browser code. Supabase Storage is used for recipe images when configured; without it, uploads use local disk and are not suitable for serverless deployment. Vercel's filesystem is temporary and instance-local, so Vercel sessions are stored in the configured database; the `app_sessions` table is included in both schemas. Local deployments continue to use PHP's default file-backed sessions.

For email workflows, add these server-side environment variables in Vercel or the local web server:

- `SMTP_HOST`, `SMTP_PORT`, `SMTP_USERNAME`, `SMTP_PASSWORD`
- `SMTP_ENCRYPTION`: `tls` (default), `ssl`, or `none`
- `MAIL_FROM_ADDRESS`: an address accepted by your SMTP provider
- `MAIL_FROM_NAME`: optional sender label (defaults to `Savore`)
- `APP_URL`: canonical site URL, such as `https://your-domain.vercel.app` (no trailing slash required)

The app sends signup verification, password reset, and recipe-approval messages through SMTP. To send a configuration test to an address you control, run `php scripts/send_test_email.php recipient@example.com` after setting the SMTP variables. Keep all SMTP credentials server-side and never commit them.

The sample recipes are original write-ups informed by common preparation methods described by:

| Dish | Reference |
| --- | --- |
| Chicken teriyaki, miso soup | [Just One Cookbook](https://www.justonecookbook.com/chicken-teriyaki/), [miso soup](https://www.justonecookbook.com/homemade-miso-soup/) |
| Bibimbap, kimchi fried rice | [Maangchi](https://www.maangchi.com/recipe/bibimbap), [kimchi fried rice](https://www.maangchi.com/recipe/kimchi-bokkeumbap) |
| Chicken katsu curry, chicken tikka masala | [BBC Good Food](https://www.bbcgoodfood.com/recipes/chicken-katsu-curry), [tikka masala](https://www.bbcgoodfood.com/recipes/chicken-tikka-masala) |
| Pad Thai, green curry | [Hot Thai Kitchen](https://hot-thai-kitchen.com/best-pad-thai/), [green curry](https://hot-thai-kitchen.com/green-curry-new-2/) |
| Vietnamese pho, nasi goreng | [RecipeTin Eats](https://www.recipetineats.com/vietnamese-pho-recipe/), [nasi goreng](https://www.recipetineats.com/nasi-goreng-indonesian-fried-rice/) |
