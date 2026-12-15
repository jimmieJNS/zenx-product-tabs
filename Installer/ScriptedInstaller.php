<?php
use Zencart\PluginSupport\ScriptedInstaller as ScriptedInstallBase;

class ScriptedInstaller extends ScriptedInstallBase
{
    protected function executeInstall()
    {
        global $db;
        if (!defined('IS_ADMIN_FLAG')) define('IS_ADMIN_FLAG', true);
        require_once dirname(__DIR__) . '/admin/includes/classes/JnsProductTabsManager.php';
        JnsProductTabsManager::ensureSchema();

        zen_deregister_admin_pages(['toolsJnsProductTabs']);
        zen_register_admin_page('toolsJnsProductTabs', 'BOX_TOOLS_JNS_PRODUCT_TABS',
            'FILENAME_JNS_PRODUCT_TABS', '', 'tools', 'N', 17);
        $db->Execute("INSERT IGNORE INTO " . TABLE_ADMIN_PAGES_TO_PROFILES . " (profile_id, page_key)
            SELECT DISTINCT profile_id, 'toolsJnsProductTabs' FROM " . TABLE_ADMIN_PAGES_TO_PROFILES . "
            WHERE page_key IN ('toolsJnsTemplateSettings', 'toolsJnsProductVideos', 'categoriesProductListing', 'product')");
        // Superuser always gets the page, even on a store with none of the above.
        $db->Execute("INSERT IGNORE INTO " . TABLE_ADMIN_PAGES_TO_PROFILES
            . " (profile_id, page_key) VALUES (1, 'toolsJnsProductTabs')");
        parent::executeInstall();
    }

    protected function executeUninstall()
    {
        // Keep documents/specifications data and uploaded PDFs on uninstall.
        zen_deregister_admin_pages(['toolsJnsProductTabs']);
        parent::executeUninstall();
    }
}
