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
