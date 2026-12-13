# TrustifyBD

A mobile-first PHP/MySQL storefront and protected store-admin area built with vanilla JavaScript and modular CSS. The cPanel package is generated in `dist/`.

## Requirements

- PHP 8.1+ with PDO MySQL, Fileinfo and JSON extensions
- MySQL 5.7+ or MariaDB 10.3+
- Apache with `mod_rewrite` (optional; clean product paths and the sitemap rewrite use it)

## Local setup

1. Create a MySQL database and user, then import the schema:

   ```sh
   mysql -u YOUR_DB_USER -p YOUR_DB_NAME < database/schema.sql
   ```

   Or select the database in phpMyAdmin and import `database/schema.sql`.
2. Copy `backend/config/local.php.example` to `backend/config/local.php` and enter the local database host, name, user and password. Alternatively set `DB_HOST`, `DB_NAME`, `DB_USER` and `DB_PASS` in the PHP process environment. Environment values take precedence.
3. Create the first admin user from a terminal. Use a unique password of at least 12 characters:

   ```sh
   php scripts/create-admin.php admin@example.com 'a-long-unique-password'
   ```
4. Start the PHP development server from the project root:

   ```sh
   php -S 127.0.0.1:8000
   ```

   Open `http://127.0.0.1:8000`. Admin sign-in is at `/admin/login.php`.

The sample schema seeds four collections and two example products. Replace their descriptions, prices and images before opening the store to customers. Product uploads are stored in `backend/uploads/products`; ensure that directory is writable by PHP in production. PHP execution in uploads is denied by its `.htaccess`.

## Build and cPanel deployment

1. Configure and import the production database as above. Keep database credentials out of the web root where possible; use environment variables on the host. If that is unavailable, create `backend/config/local.php` on the server from the example and do not publish or commit it.
2. Run `php scripts/build-dist.php`. The script recreates `dist/` with public pages, assets, APIs, backend code, uploads protection, and the SQL schema. Do not edit `dist/` by hand; rebuild after source changes.
3. Upload the **contents** of `dist/` to the intended cPanel `public_html` directory. Preserve `.htaccess`. In cPanel, create and select the database before importing `database/schema.sql`; the schema deliberately does not create a database.
4. Configure PHP's `backend/config/local.php` on the server or set database environment variables, create the initial admin using a CLI-capable host, and grant PHP write access to `backend/uploads/`.
5. Test a product browse, a COD checkout, an order tracking lookup and the admin status workflow. Set the production HTTPS certificate before taking orders.

### Updating an existing database

Run `database/migrate-product-variants.sql` against the existing store database. It creates the product variation, gallery and review tables if missing, safely adds the order-item columns if they are missing, and converts the store tables to `utf8mb4` for Bangla text; it can be run again if needed. Existing products continue to use their main image, price and stock until variations or gallery images are added in the admin. Keep using `database/schema.sql` for a fresh database. Product reviews remain pending until an administrator approves them in Admin → Reviews. If product text was already saved as `?`, the original Bangla characters cannot be recovered from that value; re-enter those descriptions after the migration.

The cart is kept in browser local storage for convenience. The storefront uses an essential PHP session cookie and asks visitors to acknowledge cookie use; the preference is stored in a first-party cookie for up to 12 months. No advertising or analytics cookies are used. At checkout the server re-reads current product prices and stock, computes delivery from the saved site settings, and creates the order transactionally. Never treat browser cart prices as authoritative.

## Application map

- `frontend/pages/`, `frontend/components/`, `frontend/assets/` — public PHP views, reusable markup, CSS and JavaScript
- `frontend/admin/` — protected admin views
- `backend/config/`, `backend/controllers/`, `backend/helpers/`, `backend/api/` — PDO, session/CSRF, request validation, uploads, data access and JSON endpoints
- `database/schema.sql` — indexed InnoDB tables and starter content
- `scripts/build-dist.php` — production package export

The storefront exposes dynamic titles, description/OpenGraph metadata, Product and BreadcrumbList JSON-LD, `robots.txt` and a generated sitemap at `/sitemap.xml`. An Apache rewrite also enables `/product/{slug}` URLs.

Product detail photos support hover zoom on pointer devices and tap/click zoom on touch and keyboard-accessible controls. Product options are shown as inline choices. Bengali text uses Hind Siliguri for UI, Noto Sans Bengali for longer reading text, Galada for headings, Atma for announcements and Mina for compact labels, loaded from Google Fonts with `display=swap`.
