# zenX Product Tabs — Instructions

## Install

Copy `ZenxProductTabs` into `zc_plugins/`, then install it in
Admin > Modules > Plugin Manager. The installer creates the
`zenx_product_documents` / `zenx_product_specifications` tables (and
migrates any pre-rename table names, preserving data) and grants the
hidden product-edit endpoint page to the profiles that can already edit
products.

## Use

On the admin product edit page, upload product PDFs (up to 10 at a
time, 50 MB each, optional shared title) and add specification
name/value rows. Set sort order and status per document; changes save
immediately. The storefront product page shows them in its tabs when
the active template renders the Product Resources / Specifications
tabs.

## Product PDF folder

Uploaded PDFs are stored in `product_documents/<products_id>/`.
Legacy `product_extra_fields` file_1..file_4 PDFs are read from
`product_documents/` as of v1.0.3 (previously `product_extra_files/`);
move/merge any PDFs kept in `product_extra_files/` into
`product_documents/` when upgrading.

## Uninstall

Admin > Modules > Plugin Manager > uninstall. Documents,
specifications and uploaded PDFs are kept on uninstall so nothing is
lost by removing the UI. For complete removal, drop the
`zenx_product_documents` and `zenx_product_specifications` tables and
delete the uploaded PDF files, then delete
`zc_plugins/ZenxProductTabs/`.

## Upgrading from v1.0.1 or earlier (plugin renamed in v1.0.2)

v1.0.2 ships under the new plugin folder `ZenxProductTabs` (earlier releases used a different folder name). Upload `zc_plugins/ZenxProductTabs/v1.0.2/`, then install it in Admin > Modules > Plugin Manager. The installer migrates the old registration automatically: the old plugin entry and admin page are removed, admin-profile access moves to the new zenX Product Tabs page, and stored setting helpers are rewritten to the new names. Configuration keys, tables, settings and data are unchanged, so no setup is lost. After the new version shows as installed and enabled, delete the old plugin folder from `zc_plugins/`.

## License

GNU General Public License v2.0. See LICENSE.

## v1.0.4 (2026-12-21)

admin layout cleanup — product-edit panel as a card, status/count badges, dark-mode readable panel. Layout only — no settings, data or behavior changes.

## v1.0.5 (2026-12-23)

Zen Cart 2.0.0-2.2.3 compatibility: manifest widened; installer already used direct SQL only.


## v1.0.6 (2026-12-30)

- Direct-access guards: opening a plugin PHP file by its web address now shows "Illegal Access" instead of a server error.
