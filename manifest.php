<?php
return [
    'pluginVersion' => 'v1.0.6',
    'pluginName' => 'zenX Product Tabs',
    'pluginDescription' => 'Product page Description, Reviews, Product Resources, and Specifications tabs, with multiple PDF uploads and structured specification rows in admin.',
    'pluginAuthor' => 'zenX',
    'pluginId' => 0,
    'zcVersions' => ['v200', 'v201', 'v210', 'v221', 'v222', 'v223'],
    'changelog' => 'v1.0.6 2026-12-30: direct-access guards on plugin PHP files (typing a plugin file URL now shows Illegal Access instead of a server error). v1.0.5 2026-12-23: Zen Cart 2.0.0-2.2.3 compatibility: manifest widened; installer already used direct SQL only. No settings or data changes. v1.0.4 2026-12-21: admin layout cleanup — product-edit panel as a card, status/count badges, dark-mode readable panel; v1.0.3 2026-12-20: legacy product_extra_fields file_1..file_4 PDFs now resolve from product_documents/ (same folder as uploaded PDFs) instead of product_extra_files/ - move/merge any PDFs kept in product_extra_files/ into product_documents/ when upgrading; v1.0.2 2026-12-17: plugin folder and internal names renamed to zenX (ZenxProductTabs folder, zenx_* classes/functions/admin page/CSS/JS/session/language names), with installer migration from the pre-rename registration, admin page and stored setting helpers - configuration keys, tables, settings and data unchanged, delete the old plugin folder after installing; v1.0.1 2026-12-17: database tables renamed to zenx_ prefix (installer migrates legacy table names preserving data; uninstall/purge lists zenx_ tables only). v1.0.0 initial release 2026-12-09',
    'github_repo' => '',
    'pluginGroups' => [],
];
