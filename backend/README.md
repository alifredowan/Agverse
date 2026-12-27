# AGverse CMS

Laravel 13 provides the admin editor, content API, media storage, and all REST API endpoints (`/api/contact`, `/api/audit-request`, `/api/content`, `/api/ai/*`, `/api/health`). React renders published content.

## Local setup

From the repository root, install the existing Node dependencies and set up Laravel once.

```powershell
npm run install:all
Set-Location backend
composer install
Copy-Item .env.example .env
php artisan key:generate
```

By default, `backend/.env` uses **PostgreSQL** (`DB_CONNECTION=pgsql`) as the primary database (`users`, `sessions`, `cache`, `jobs`, `cms_entries`) and **MySQL** (`LEADS_DB_CONNECTION=mysql` with `MYSQL_HOST`, `MYSQL_PORT`, `MYSQL_DATABASE`, `MYSQL_USERNAME`, `MYSQL_PASSWORD`) for `contact_submissions` and `audit_requests`. For single-database local development, you can set both `DB_CONNECTION` and `LEADS_DB_CONNECTION` to `pgsql`, `mysql`, or `sqlite`.

```powershell
php artisan migrate --seed
Set-Location ..
npm run dev
```

On a fresh local database, seeding creates `admin@agverse.test` and prints its randomly generated password once. To choose the initial credentials, set `CMS_ADMIN_EMAIL` and `CMS_ADMIN_PASSWORD` in `backend/.env` before seeding. Re-running the seed preserves the existing account and password. Open [the CMS](http://localhost:5050/admin/media) through Vite so site previews and uploads share the Laravel session and origin.

For an already initialized database, run `php artisan db:seed --class=CmsAdminSeeder` from `backend/`. You can create additional admin accounts with `php artisan cms:admin your-email@example.com`.

## Edit and publish

- **Home** contains the imported sections. Open a block to edit its English and Arabic fields. Use the block controls to change order or visibility. Use **Add block** for text, images, videos and built-in sections.
- **Site** contains global settings, including branding, navigation and footer. Use links such as `/#contact`, `/articles`, or a published page's URL.
- **New article** creates an entry under `/articles/<slug>`. Blank Arabic article fields use the corresponding English content. Separate paragraphs with a blank line.
- Upload images or MP4s (up to 50 MB), or pick a previous upload in the same field. To embed a video, paste an HTTPS YouTube watch, share or Shorts link into the `youtube` field. YouTube takes precedence when both video sources are set.
- **Save draft** updates the private preview. **Publish** makes that snapshot public. **Unpublish** removes an article or custom page from the public API. Published entries can keep a newer draft.

The initial content is exported from the React defaults with `node client/scripts/export-cms-content.js`. Seeding creates the homepage and settings when absent and preserves existing CMS edits.

## Production routing

Use one HTTPS origin. Route `/admin` and descendants, `/api/*`, `/cms-media/*`, and `/cms-editor.js` to Laravel with `backend/public` as its document root. Preserve the public host on requests to Laravel so login redirects and draft previews use the site origin. Serve the files in `client/dist` (`/assets/*`, `/images/*`, `/robots.txt`) directly, and send every other URL, including `/`, `/ar/*` and `/sitemap.xml`, to Laravel. Laravel returns the built `index.html` with that page's title, description, canonical and language links already filled in, so search engines and link previews see them without running JavaScript. Do not let the web server answer `/` with the static `index.html`. Set `SPA_INDEX` if the build is not at `client/dist/index.html`.

## Leads, email and backups

- Set `CMS_NOTIFY_EMAIL` and real `MAIL_*` values. With `MAIL_MAILER=log`, emails are only written to `storage/logs/laravel.log`.
- `LEAD_WEBHOOK_URL` optionally receives every new lead as JSON.
- WhatsApp number and Google Analytics ID (`G-...`) are in **Site settings**. Analytics loads only after a visitor accepts all cookies.
- Certifications and "Verified" badges show on the site only when their `proof` field holds a link to the evidence.
- `php artisan cms:backup` saves a PostgreSQL dump to `storage/app/private/backups` and keeps the newest 14. Set `PG_DUMP_PATH` if `pg_dump` is not on PATH. It runs daily at 02:00 when the Laravel scheduler (`php artisan schedule:run` every minute) is set up. Copy the dumps off the server, and back up uploaded media separately.

## Team accounts and two-step sign-in

- **Admins** can do everything. **Editors** work on pages, articles and images; they cannot see leads, export them, change site settings, delete uploaded files or manage the team.
- Admins add people and change roles under **Team**. Everyone turns on two-step sign-in and changes their password under **Account security**.
- From the server: `cms:admins` lists accounts, `cms:admin <email> --role=editor` adds one, `cms:password` resets a password, `cms:remove-admin` removes an account, and `cms:reset-2fa` helps someone who lost both their phone and recovery codes.
- 2FA secrets are encrypted with `APP_KEY`. If that key changes, run `cms:reset-2fa` for each account that uses it.

Set `APP_ENV=production`, `APP_DEBUG=false`, the public `APP_URL`, and `SESSION_SECURE_COOKIE=true` in the Laravel environment. Keep Laravel's media storage persistent across deploys. Configure PHP's upload limit to 50 MB and its POST limit to 52 MB, and match the web server request limit. Public media URLs can be shared independently of page publication.

For administrator provisioning during production setup, supply both `CMS_ADMIN_EMAIL` and `CMS_ADMIN_PASSWORD` as deployment secrets, then remove them after the account is created. You can also provision the account interactively with `php artisan cms:admin your-email@example.com`.

Run backend checks with `php artisan test` from `backend/` and build React with `npm run build` from the repository root.

