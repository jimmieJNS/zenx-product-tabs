# zenX Product Tabs

Product Resources (PDF uploads) and Specifications manager for Zen Cart 2.2.x, encapsulated plugin.

- Adds a Product Resources & Specifications panel to the admin product edit page
- Multiple PDF uploads per product (validated as real PDFs, stored under `product_documents/`)
- Structured specification rows (label + value) per product
- Storefront tabs (Description / Reviews / Product Resources / Specifications) are rendered by a template that reads these tables — the zenX template does; other templates store the data but need adapting to display it
- Legacy product-extra-fields PDFs are shown read-only when that table exists
- No core files modified

## License
GNU General Public License v2.0. See LICENSE.

## Install

1. Back up your store files and database first, and test on a copy of your store if you can.
2. Unzip the package and upload the `JnsProductTabs` folder into your Zen Cart `zc_plugins/` directory so the plugin files sit at exactly `zc_plugins/JnsProductTabs/v1.0.0/` (with `manifest.php` inside that `v1.0.0` folder). Do not copy its `admin/` or `catalog/` files into your store's core folders — this is an encapsulated plugin and no core files are edited.
3. In Zen Cart admin go to **Modules > Plugin Manager**, find **zenX Product Tabs**, and click **Install**.
4. If your admin profile does not see the new menu item, go to **Admin > Admins > Admin Profiles**, edit your profile, and tick the new page (the Superuser profile is granted automatically).
5. Edit a product in **Catalog > Categories/Products** and use the Product Resources & Specifications panel to upload PDFs and add specification rows. Storefront display requires a template that reads these tables (the zenX template does); on other templates the admin side works and the data is stored, but shoppers will not see the tabs until the template is adapted.

## Upgrade

1. Back up files and database.
2. Replace the contents of `zc_plugins/JnsProductTabs/v1.0.0/` with the new package's `v1.0.0` contents (or, for a future version, upload the new version folder beside the old one, e.g. `zc_plugins/JnsProductTabs/v1.1.0/`).
3. In **Modules > Plugin Manager**, run **Upgrade** if offered, otherwise **Install** again. The installer is idempotent: existing tables, settings and data are kept, and only missing pieces are created.
- On a store with a `DB_PREFIX`, unprefixed document/specification tables left by a pre-fix build are adopted (renamed) automatically. Uploaded PDFs are not moved.

## Uninstall

In **Modules > Plugin Manager**, select **zenX Product Tabs** and click **Uninstall**, then delete the `zc_plugins/JnsProductTabs/` folder if Plugin Manager leaves it behind. Uninstalling removes the admin page registration only and deliberately keeps the document/specification data and uploaded PDFs (below).

## Purge / data retention

Retained after uninstall: tables `prefix_jns_product_documents` and `prefix_jns_product_specifications`, plus uploaded PDF files under `product_documents/` in your store root (with its protective `index.html`/`.htaccess`). Legacy PDFs in `product_extra_files/` (from a product-extra-fields plugin, if present) are only read, never modified.

To purge completely, uninstall first, back up anything you may want again, then run the SQL and delete the `product_documents/` folder from your store root:

```sql
DROP TABLE IF EXISTS prefix_jns_product_documents, prefix_jns_product_specifications;
```

In the SQL below, replace `prefix_` with your store's actual `DB_PREFIX` value from `includes/configure.php` (on many stores it is empty, in which case delete `prefix_` entirely). Take a database backup before running any purge SQL; purging is permanent and cannot be undone by reinstalling.

## External services

None. No external service is contacted and no data is sent to any third party; PDFs are uploaded to and served from your own store.
