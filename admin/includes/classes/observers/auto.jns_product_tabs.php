<?php
/** Adds the Product Resources & Specifications manager to the admin product edit page. */
if (!defined('IS_ADMIN_FLAG')) { die('Illegal Access'); }

class zcObserverJnsProductTabs extends base
{
    public function __construct()
    {
        $this->attach($this, ['NOTIFY_ADMIN_PRODUCT_COLLECT_INFO_EXTRA_INPUTS']);
    }

    public function update(&$class, $eventID, $pInfo, &$extraProductInputs)
    {
        if ($eventID !== 'NOTIFY_ADMIN_PRODUCT_COLLECT_INFO_EXTRA_INPUTS') return;
        require_once dirname(__DIR__) . '/JnsProductTabsManager.php';
        $productsId = isset($pInfo->products_id) ? (int)$pInfo->products_id : 0;
        $extraProductInputs[] = [
            'label' => [
                'text' => 'Product Resources & Specifications:',
                'field_name' => 'jnsPdfFiles',
            ],
            'input' => JnsProductTabsManager::renderPanel($productsId),
        ];
    }
}
