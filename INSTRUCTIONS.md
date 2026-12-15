# zenX Product Tabs — Instructions

Version v1.0.0 · Requires Zen Cart 2.2.0, 2.2.1 or 2.2.2 · Author: zenX

## What it does

Admin manager for product page tabs: **Description, Reviews, Product Resources, and Specifications**, with multiple PDF uploads and structured specification rows, added to the admin product edit page. This package is the admin data manager only — see the note below about the storefront display.

## Requirements

Zen Cart 2.2.x only. **Storefront display requires the zenX template** (or a template that reads the product tabs tables this plugin creates). On any other template, the admin side works but shoppers will not see the tabs unless your template is adapted to display them.

## Install

1. In your Zen Cart admin, go to **Modules > Plugin Manager**.
2. If the plugin is already listed, skip to step 4. Otherwise, upload the
   plugin folder (`JnsProductTabs`) into your store's
   `zc_plugins/` directory, keeping the version folder inside it
   (`zc_plugins/JnsProductTabs/v1.0.0/`).
3. In **Modules > Plugin Manager**, find the plugin in the list and click
   **Install**. The installer creates the tables and settings it needs.
4. If your admin profile does not see the new menu item, go to
   **Admin > Admins > Admin Profiles**, edit your profile, and tick the
   new page.
5. Test on a copy of your store first if you can, and take a backup
   (files + database) before installing any plugin.

## Uninstall

Go to **Modules > Plugin Manager**, select the plugin and click
**Uninstall**. Uninstalling removes the plugin's files from the store
and its admin pages. Check the plugin's own notes below for anything
it stores in the database that uninstalling does or does not remove.

## Configure

There are no settings to configure. Resources and specifications are entered per product.

## How to use it

1. Edit a product in **Catalog > Categories/Products**.
2. In the Product Resources & Specifications panel, upload PDFs (for example installation sheets or spec sheets) and add specification rows (label and value).
3. Save the product. On the zenX template the files and specs appear under the product page tabs.

Day to day: add the PDFs and specs when you create or update a product, so the product page answers the questions customers would otherwise phone in about.

## Notes and conflicts

If your template does not show the tabs, the data is still stored and will appear if you switch to a template that reads it. Do not delete the plugin's tables by hand.
## Tested on a clean store

Test-installed Dec 11, 2026 on a fresh Zen Cart 2.2.2 store with only the demo catalog, with the zenX template installed. The Tools menu link originally opened the plugin's JSON endpoint directly, which answered `POST required` (HTTP 405) because the endpoint is only meant to be called from the product edit page. Fixed: opening it directly now shows a short page explaining the manager lives on the product edit page. Verified end to end: a specification added from the product edit page shows in the Specifications tab on the storefront product page.

---
*zenX plugin for Zen Cart. Install on a test copy of your store first, and keep a backup.*

## License

Licensed under the GNU General Public License v2.0 — see LICENSE.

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
