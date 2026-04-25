# ModernFarming (PHP + MySQL)

Responsive role-based farming website built with HTML, CSS, JavaScript, PHP, and MySQL for localhost (XAMPP).

## Features Included

- Login and signup system with secure password hashing.
- Google login via OAuth 2.0 for existing or new user accounts.
- Role-based access for:
  - Admin
  - Buyer
  - Farmer
  - Supplier
  - Advisor
- Separate dashboard/page for each role.
- Products marketplace.
- Buyer cart and checkout flow.
- Orders, payments, and delivery records.
- Farmer crop linking, sensor logs, and disease record entries.
- Advisor advice module for farmers.
- Forum posts and comments.
- Responsive UI for desktop/mobile.
- AI features excluded (as requested).

## Project Structure

- `config/` database and app bootstrap.
- `includes/` shared auth and layout files.
- `database/schema.sql` full database schema + seed data.
- `public/` web-access pages, CSS, JS.

## Setup on XAMPP Localhost

1. Copy project into:
   - `C:/xampp1/htdocs/ModernFarming`
2. Start Apache and MySQL in XAMPP.
3. Open phpMyAdmin and import:
   - `database/schema.sql`
4. Ensure DB connection in:
   - `config/db.php`
   - Default is `localhost`, database `modern_farming`, user `root`, empty password.
5. Set Google OAuth credentials in `config/init.php` or via environment variables:
   - `GOOGLE_CLIENT_ID`
   - `GOOGLE_CLIENT_SECRET`
   - Optional `GOOGLE_REDIRECT_URI` if you do not want the app to infer it automatically.
6. Register this redirect URL in Google Cloud Console:
   - `http://localhost/ModernFarming/public/google-callback.php`
7. Open in browser:
   - `http://localhost/ModernFarming/public/index.php`

## Default Admin Login

- Email: `admin@modernfarming.local`
- Password: `admin123`

If login fails, create a new admin user manually or update the hash in schema.

## Notes

- `BASE_URL` is configured in `config/init.php` as `/ModernFarming/public`.
- For production, move sensitive config to environment variables.
- For image upload in disease records, this build stores path text only; file upload can be added later.
