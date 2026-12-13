# TrustifyBD

A mobile-first PHP/MySQL storefront and protected store-admin area built with vanilla JavaScript and modular CSS. The cPanel package is generated in `dist/`.

## Requirements

- PHP 8.1+ with PDO MySQL, Fileinfo, JSON and cURL extensions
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

Customer accounts are available at `/account.php`. To enable Google sign-in, create a Google OAuth client of type **Web application**, add the exact callback URI `https://YOUR_DOMAIN/backend/api/customer-auth.php?action=google-callback` to its authorized redirect URIs, and set `google_client_id`, `google_client_secret` and `google_redirect_uri` in the untracked `backend/config/local.php` (or set `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` and `GOOGLE_REDIRECT_URI` in the PHP environment). For local development, use the exact `http://localhost:PORT/backend/api/customer-auth.php?action=google-callback` URL in Google and configuration. Google sign-in uses a verified Google email; customers must add a Bangladesh mobile number and delivery address before checkout.

The sample schema seeds four collections and two example products. Replace their descriptions, prices and images before opening the store to customers. Product uploads are stored in `backend/uploads/products`; ensure that directory is writable by PHP in production. PHP execution in uploads is denied by its `.htaccess`.

## Build and cPanel deployment

1. Configure and import the production database as above. Keep database credentials out of the web root where possible; use environment variables on the host. If that is unavailable, create `backend/config/local.php` on the server from the example and do not publish or commit it.
2. Run `php scripts/build-dist.php`. The script recreates `dist/` with public pages, assets, APIs, backend code, uploads protection, and the SQL schema. Do not edit `dist/` by hand; rebuild after source changes.
3. Upload the **contents** of `dist/` to the intended cPanel `public_html` directory. Preserve `.htaccess`. In cPanel, create and select the database before importing `database/schema.sql`; the schema deliberately does not create a database.
4. Configure PHP's `backend/config/local.php` on the server or set database and Google OAuth environment variables, create the initial admin using a CLI-capable host, and grant PHP write access to `backend/uploads/`.
5. Test a product browse, a COD checkout, an order tracking lookup and the admin status workflow. Set the production HTTPS certificate before taking orders.

### Updating an existing database

Run `database/migrate-product-variants.sql` against the existing store database. It creates the product variation, gallery, review and customer tables if missing, adds the customer-order link and order-item columns if missing, publishes existing reviews, sets new reviews to publish immediately, and converts the store tables to `utf8mb4` for Bangla text; it can be run again if needed. Existing orders remain unlinked to a customer and will not appear in a customer's account history. Keep using `database/schema.sql` for a fresh database. Customers must sign in or create an account to submit a review. Reviews publish immediately; admins can hide or delete them in Admin → Reviews. If product text was already saved as `?`, the original Bangla characters cannot be recovered from that value; re-enter those descriptions after the migration.

The cart is kept in browser local storage for convenience. Customers must sign in or create an account before checkout; orders are linked to that account and shown on the customer dashboard. The storefront uses an essential PHP session cookie and asks visitors to acknowledge cookie use; the preference is stored in a first-party cookie for up to 12 months. No advertising or analytics cookies are used. At checkout the server re-reads current product prices and stock, computes delivery from the saved site settings, and creates the order transactionally. Never treat browser cart prices as authoritative.

## Application map

- `frontend/pages/`, `frontend/components/`, `frontend/assets/` — public PHP views, customer account/dashboard, reusable markup, CSS and JavaScript
- `frontend/admin/` — protected admin views
- `backend/config/`, `backend/controllers/`, `backend/helpers/`, `backend/api/` — PDO, session/CSRF, request validation, uploads, data access and JSON endpoints
- `database/schema.sql` — indexed InnoDB tables, customer accounts and starter content
- `scripts/build-dist.php` — production package export

The storefront exposes dynamic titles, description/OpenGraph metadata, Product and BreadcrumbList JSON-LD, `robots.txt` and a generated sitemap at `/sitemap.xml`. An Apache rewrite also enables `/product/{slug}` URLs.

Product detail photos support hover zoom on pointer devices and tap/click zoom on touch and keyboard-accessible controls. Product options are shown as inline choices. Typography uses Plus Jakarta Sans for English and Hind Siliguri for Bengali, loaded from Google Fonts with `display=swap`.
