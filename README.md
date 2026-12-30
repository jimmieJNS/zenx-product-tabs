# zenX Product Tabs v1.0.5
Product-page tabs for Zen Cart 2.0.0 through 2.2.3: Description, Reviews, Product
Resources (multiple PDF uploads per product) and Specifications
(structured name/value rows), managed from the admin product edit page.

Encapsulated plugin, no core file changes. Data lives in the
`zenx_product_documents` and `zenx_product_specifications` tables;
uploaded PDFs are stored under `product_documents/<products_id>/`
in the catalog root. Legacy `product_extra_fields` file_1..file_4 PDFs
are also read from `product_documents/` (v1.0.3; previously
`product_extra_files/` — move/merge that folder's contents into
`product_documents/` when upgrading). Up to 10 PDFs at a time, 50 MB each.

## Install

1. Copy `ZenxProductTabs` into `zc_plugins/` so the plugin lives at
   `zc_plugins/ZenxProductTabs/v1.0.6/`.
2. Admin > Modules > Plugin Manager > install **zenX Product Tabs**.
3. Edit a product in admin to add PDFs and specification rows; changes
   save immediately from the product edit page.

## Upgrading from v1.0.1 or earlier (plugin renamed in v1.0.2)

v1.0.2 ships under the new plugin folder `ZenxProductTabs` (earlier releases used a different folder name). Upload `zc_plugins/ZenxProductTabs/v1.0.2/`, then install it in Admin > Modules > Plugin Manager. The installer migrates the old registration automatically: the old plugin entry and admin page are removed, admin-profile access moves to the new zenX Product Tabs page, and stored setting helpers are rewritten to the new names. Configuration keys, tables, settings and data are unchanged, so no setup is lost. After the new version shows as installed and enabled, delete the old plugin folder from `zc_plugins/`.

## Changelog

- **v1.0.3** (2026-12-20) — legacy `product_extra_fields`
  file_1..file_4 PDFs now resolve from `product_documents/`, the same
  folder uploaded PDFs use, instead of `product_extra_files/`.
- **v1.0.2** (2026-12-17) — plugin renamed to zenX (see upgrade note
  above).

## License

GNU General Public License v2.0. See LICENSE.

## v1.0.4 (2026-12-21)

admin layout cleanup — product-edit panel as a card, status/count badges, dark-mode readable panel. Layout only — no settings, data or behavior changes.

## v1.0.5 (2026-12-23)

Zen Cart 2.0.0-2.2.3 compatibility: manifest widened; installer already used direct SQL only.


## v1.0.6 (2026-12-30)

- Direct-access guards: opening a plugin PHP file by its web address now shows "Illegal Access" instead of a server error.
