# Deploy to IONOS webspace

Requires PHP >= 8.3 in the IONOS package (Laravel 13).

1. Locally: `composer install --no-dev --optimize-autoloader`
2. Copy `.env.ionos.example` to `.env`, fill in DB name/user/password,
   then generate a key locally: `php artisan key:generate --show` and put it in `APP_KEY`.
3. Upload the whole project (including `vendor/`, `.env`; not `database/database.sqlite`, `node_modules`, `tests`).
4. In the IONOS panel set the domain's document root to the `public/` folder.
5. Create tables + admin user:
   - with SSH: `php artisan migrate --force --seed`
   - without SSH: run the same from a local machine that can reach the DB host
     (set the IONOS values in a local `.env`), or temporarily export/import via phpMyAdmin.
6. Log in with admin/admin and change the password right away.
7. Make sure `storage/` and `bootstrap/cache/` are writable (chmod 775).
