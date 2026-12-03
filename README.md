# Symbiotech Properties & Construction – WordPress site

This is a WordPress site with a custom theme (`wp-content/themes/premiumhomes`). It includes:

- projects, team, FAQ and reviews pages
- customer accounts with a member portal at `/my-account/` (`/user/dashboard` redirects there)
- an English and Bangla version (Polylang, with Bangla pages under `/bn/`)
- SEO through Yoast SEO plus the theme's own schema

## What is in this repository

- WordPress core, plugins, the theme, languages and all media in `wp-content/uploads`.
- It does **not** include `wp-config.php` (database password and security keys).
- It does **not** include the database. The database holds the pages, projects, settings and customer accounts.

## Running it locally (XAMPP)

1. Clone the repository into `xampp/htdocs/premiumhomes`.
2. Create a MySQL/MariaDB database, for example `premiumhomes`, and import a database export from the existing site.
3. Copy `wp-config-sample.php` to `wp-config.php` and fill in:
   - `DB_NAME`, `DB_USER` and `DB_PASSWORD`
   - fresh security keys from https://api.wordpress.org/secret-key/1.1/salt/
4. If the site's address differs from `http://localhost:8080/premiumhomes`, update it:
   `wp search-replace http://localhost:8080/premiumhomes https://your-domain --all-tables`
5. In **Settings → Permalinks**, click Save to rebuild the rewrite rules.

## Re-importing content

The import scripts live in `wp-content/themes/premiumhomes/tools/` and run with WP-CLI. For example:

```
wp eval-file wp-content/themes/premiumhomes/tools/import-dpremiumhomes.php
```
