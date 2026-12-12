# Symbiotech Properties & Construction – WordPress site

Website of Symbiotech Properties and Construction BD: WordPress with the custom theme
`wp-content/themes/premiumhomes` and the plugins Polylang (English/Bangla), Yoast SEO and WP Mail SMTP.

Live site: http://www.symbiotechpropertiesandconstructionbd.wuaze.com (InfinityFree)

`wp-config.php` and the database are not in the repository.

## Running it locally (XAMPP)

1. Clone into `C:\xampp\htdocs`:
   ```
   git clone https://github.com/mdnasim1552/SymbiotechPropertiesConstruction.git premiumhomes
   ```
2. In phpMyAdmin, create a database `premiumhomes` (collation `utf8mb4_unicode_520_ci`) and import a
   `.sql` export of the site.
3. Copy `wp-config-sample.php` to `wp-config.php` and set `DB_NAME` = `premiumhomes`,
   `DB_USER` = `root`, `DB_PASSWORD` = empty.
4. Open http://localhost:8080/premiumhomes.

If phpMyAdmin says no data was received, raise `upload_max_filesize` and `post_max_size` in
`php/php.ini`, then restart Apache.

## Managing content

- **Projects, team, FAQs, testimonials:** their own menus in the dashboard.
- **Contact details, homepage text, footer logo, colours:** **Appearance → Customize → Premium Homes settings**.
- **Header logo and site icon:** **Appearance → Customize → Site Identity**.
- **Bangla versions:** Polylang (**Languages** menu and the language box on each page).

## Publishing to the live site

### 1. Generate the publish files

Start **MySQL** in the XAMPP Control Panel, then run in PowerShell:

```
powershell -ExecutionPolicy Bypass -File C:\xampp\htdocs\premiumhomes\deploy\package.ps1
```

It creates `C:\xampp\htdocs\premiumhomes-deploy\`:

| File | Contents |
|---|---|
| `site-files.zip` | All site files (without `.git`, `deploy`, `wp-config.php`, logs and `.sql` files) |
| `database.sql` | A copy of the local database with all links changed to the live address |
| `wp-config.php` | Live config template with the live address already set |

To publish to another address, add `-SiteUrl https://www.example.com`.

### 2. Upload (InfinityFree control panel)

1. **File Manager:** open `htdocs` → **Upload → Zip & Extract** → `site-files.zip`.
2. **phpMyAdmin:** select all tables → **Drop**, then **Import** `database.sql`.
3. **First time only:** fill in the database details and security keys in the generated
   `wp-config.php` and upload it to `htdocs`. Later uploads leave it in place.

### Notes

- Importing `database.sql` replaces the whole live database, including leads and accounts made on the
  live site. Export a backup first. For theme-only changes, upload just
  `wp-content/themes/premiumhomes/`.
- InfinityFree rejects files over 10 MB, so `wp-includes/js/dist/script-modules/vips/worker.min.js`
  won't upload. The site works without it.

## Moving the live site to another server

The live site has the real data (leads, accounts, edits, new images), so first copy it back to
local, then publish from local as usual.

1. **Back up the live site**
   - Live phpMyAdmin → **Export** → save as `live.sql`.
   - With FTP (e.g. FileZilla), download `htdocs/wp-content/uploads` into
     `C:\xampp\htdocs\premiumhomes\wp-content\uploads`, overwriting.
2. **Load it into local**
   - Local phpMyAdmin → `premiumhomes` → select all tables → **Drop**, then **Import** `live.sql`.
   - Change the links back to the local address:
     ```
     C:\xampp\php\php.exe C:\xampp\htdocs\premiumhomes\deploy\search-replace.php --db=premiumhomes --from=http://www.symbiotechpropertiesandconstructionbd.wuaze.com --to=http://localhost:8080/premiumhomes
     ```
   - Check http://localhost:8080/premiumhomes shows the latest content.
3. **Build for the new server**
   ```
   powershell -ExecutionPolicy Bypass -File C:\xampp\htdocs\premiumhomes\deploy\package.ps1 -SiteUrl https://www.newdomain.com
   ```
4. **Upload** as in "Publishing to the live site", including the first-time `wp-config.php` step.
5. **Switch over:** for the same domain, point its DNS to the new host. Then set up WP Mail SMTP
   and test the contact form.

Make no changes on the old site between step 1 and the switch, or they will be lost.
