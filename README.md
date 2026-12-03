# Symbiotech Properties & Construction – WordPress site

The website of Symbiotech Properties and Construction BD, built on WordPress with a custom theme
(`wp-content/themes/premiumhomes`).

## Features

- Projects with a filterable listing, project detail pages and a wishlist
- About, Team, FAQ, Reviews, Progress, Contact and policy pages
- Lead and contact forms (saved under **Leads** in the dashboard and emailed through WP Mail SMTP)
- Customer accounts: login, registration, password reset and a member portal at `/my-account/`
  (`/user/dashboard` redirects there)
- English and Bangla versions (Polylang; Bangla pages live under `/bn/`)
- SEO through Yoast SEO plus the theme's own structured data (schema)

## Requirements

- PHP 8.0 or newer (8.2 recommended)
- MySQL 5.7+ or MariaDB 10.4+
- Apache with `mod_rewrite` (for pretty permalinks)

## Repository contents

| Path | What it is |
| --- | --- |
| WordPress core | `wp-admin`, `wp-includes` and the root PHP files |
| `wp-content/themes/premiumhomes` | The custom theme |
| `wp-content/plugins` | Polylang, Yoast SEO, WP Mail SMTP |
| `wp-content/uploads` | All media |

Not in the repository (see `.gitignore`):

- `wp-config.php` – database credentials and security keys
- The database – pages, projects, settings, menus and customer accounts
- Database dumps (`*.sql`), logs and caches

## Running it locally (XAMPP)

1. Clone the repository into `xampp/htdocs/premiumhomes`:
   ```
   cd C:\xampp\htdocs
   git clone https://github.com/mdnasim1552/SymbiotechPropertiesConstruction.git premiumhomes
   ```
2. In phpMyAdmin, create a database named `premiumhomes` with collation `utf8mb4_unicode_520_ci`,
   select it, and import a database export (`.sql`) of the site.
3. Copy `wp-config-sample.php` to `wp-config.php` and fill in:
   - `DB_NAME`, `DB_USER`, `DB_PASSWORD` (XAMPP default: `premiumhomes`, `root`, empty password)
   - security keys from https://api.wordpress.org/secret-key/1.1/salt/
4. Open http://localhost:8080/premiumhomes and go to **Settings → Permalinks → Save** to rebuild
   the rewrite rules.

The site expects the address `http://localhost:8080/premiumhomes`. If yours is different (for example
Apache on port 80), update the stored address after importing:

```
wp search-replace http://localhost:8080/premiumhomes http://localhost/premiumhomes --all-tables
```

Without WP-CLI, the Better Search Replace plugin does the same from the dashboard.

**Large database imports:** if phpMyAdmin reports that no data was received, raise `upload_max_filesize`
and `post_max_size` in `php/php.ini`, and `max_allowed_packet` in `mysql/bin/my.ini`, then restart
Apache and MySQL.

## Managing content

- **Projects, team members, FAQs, testimonials:** their own menus in the WordPress dashboard.
- **Contact details, social links, homepage text, header buttons and colours:**
  **Appearance → Customize → Premium Homes settings**.
- **Bangla versions:** create or link translations with Polylang (**Languages** menu and the language
  box on each page or project).
- **Account pages:** Login (`/account/`), Register (`/register/`), Forgot password
  (`/forgot-password/`) and My Account (`/my-account/`) are ordinary pages using the theme's
  *Account* templates.

## Theme translations

The theme's own Bangla strings are listed in `wp-content/themes/premiumhomes/languages/build-bn.php`.
After editing that list, rebuild `bn_BD.po` and `bn_BD.mo`:

```
wp eval-file wp-content/themes/premiumhomes/languages/build-bn.php
```

## Deploying to a server

1. Upload the files (or `git pull` on the server) and create `wp-config.php` with the server's
   database details and fresh security keys.
2. Import the database, then replace the local address with the live one:
   ```
   wp search-replace http://localhost:8080/premiumhomes https://your-domain --all-tables
   ```
3. In **Settings → Permalinks**, click Save.
4. Set up outgoing mail in **WP Mail SMTP** so form notifications are delivered.
