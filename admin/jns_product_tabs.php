<?php
/** Authenticated JSON endpoint for the JNS product PDFs/specifications manager. */
require 'includes/application_top.php';
require_once __DIR__ . '/includes/classes/JnsProductTabsManager.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function jns_tabs_json(bool $success, string $message, int $productsId = 0, int $status = 200): void
{
    http_response_code($status);
    $payload = ['success' => $success, 'message' => $message];
    if ($productsId > 0) {
        $payload['list_html'] = JnsProductTabsManager::renderLists($productsId);
        $payload['documents'] = array_map(static function ($row) {
            return [
                'id' => (int)$row['id'],
                'title' => $row['title'],
                'sort_order' => (int)$row['sort_order'],
                'status' => (int)$row['status'],
                'url' => JnsProductTabsManager::documentUrl($row),
            ];
        }, JnsProductTabsManager::documents($productsId));
        $payload['specifications'] = array_map(static function ($row) {
            return [
                'id' => (int)$row['id'],
                'name' => $row['spec_name'],
                'value' => $row['spec_value'],
                'sort_order' => (int)$row['sort_order'],
            ];
        }, JnsProductTabsManager::specifications($productsId));
    }
    echo json_encode($payload);
    require DIR_WS_INCLUDES . 'application_bottom.php';
    exit;
}

try {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        // Direct visit (e.g. the Tools menu link): this file is a JSON endpoint
        // used by the product edit page, not a standalone page.
        http_response_code(200);
        header('Content-Type: text/html; charset=utf-8');
        echo '<!doctype html><html><head><title>Product Tabs</title></head><body style="font-family:sans-serif;margin:2em">'
            . '<h1>Product Tabs</h1>'
            . '<p>This page is the behind-the-scenes endpoint for the product Tabs manager. '
            . 'There is nothing to fill in here.</p>'
            . '<p>To manage a product\'s tabs, go to <a href="index.php?cmd=categories">Catalog &gt; Categories / Products</a>, '
            . 'edit the product, and use the Tabs panel on the edit page.</p>'
            . '</body></html>';
        require DIR_WS_INCLUDES . 'application_bottom.php';
        exit;
    }
    $token = (string)($_POST['securityToken'] ?? '');
    if (empty($_SESSION['securityToken']) || !hash_equals((string)$_SESSION['securityToken'], $token)) {
        jns_tabs_json(false, 'Security token mismatch. Reload the product page and try again.', 0, 403);
    }
    $productsId = (int)($_POST['products_id'] ?? 0);
    if (!JnsProductTabsManager::productExists($productsId)) {
        jns_tabs_json(false, 'Product not found.', 0, 404);
    }
    $action = (string)($_POST['action'] ?? '');
    JnsProductTabsManager::ensureSchema();

    if ($action === 'upload_docs') {
        if (empty($_FILES['pdf_files']) || !is_array($_FILES['pdf_files']['name'] ?? null)) {
            throw new RuntimeException('Choose at least one PDF file.');
        }
        $files = [];
        foreach ($_FILES['pdf_files']['name'] as $i => $name) {
            if (($name ?? '') === '' && (($_FILES['pdf_files']['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE)) continue;
            $files[] = [
                'name' => $name,
                'type' => $_FILES['pdf_files']['type'][$i] ?? '',
                'tmp_name' => $_FILES['pdf_files']['tmp_name'][$i] ?? '',
                'error' => $_FILES['pdf_files']['error'][$i] ?? UPLOAD_ERR_NO_FILE,
                'size' => $_FILES['pdf_files']['size'][$i] ?? 0,
            ];
        }
        if (!$files) throw new RuntimeException('Choose at least one PDF file.');
        if (count($files) > JnsProductTabsManager::MAX_FILES) {
            throw new RuntimeException('Upload no more than ' . JnsProductTabsManager::MAX_FILES . ' PDFs at a time.');
        }
        foreach ($files as $file) JnsProductTabsManager::validatePdfUpload($file);
        $baseTitle = trim((string)($_POST['title'] ?? ''));
        $added = 0;
        foreach ($files as $index => $file) {
            $title = $baseTitle;
            if ($title !== '' && count($files) > 1) $title .= ' ' . ($index + 1);
            JnsProductTabsManager::storePdfUpload($productsId, $file, $title);
            $added++;
        }
        jns_tabs_json(true, $added . ' PDF' . ($added === 1 ? '' : 's') . ' uploaded.', $productsId);
    }
    if ($action === 'update_doc') {
        $id = (int)($_POST['doc_id'] ?? 0);
        if (!JnsProductTabsManager::document($productsId, $id)) throw new RuntimeException('PDF not found.');
        JnsProductTabsManager::updateDocument($productsId, $id, (string)($_POST['title'] ?? ''),
            (int)($_POST['sort_order'] ?? 0), !empty($_POST['status']));
        jns_tabs_json(true, 'PDF saved.', $productsId);
    }
    if ($action === 'delete_doc') {
        JnsProductTabsManager::deleteDocument($productsId, (int)($_POST['doc_id'] ?? 0));
        jns_tabs_json(true, 'PDF deleted.', $productsId);
    }
    if ($action === 'add_spec') {
        JnsProductTabsManager::addSpecification($productsId, (string)($_POST['spec_name'] ?? ''), (string)($_POST['spec_value'] ?? ''));
        jns_tabs_json(true, 'Specification added.', $productsId);
    }
    if ($action === 'bulk_specs') {
        $added = JnsProductTabsManager::bulkSpecifications($productsId, (string)($_POST['bulk'] ?? ''));
        jns_tabs_json(true, $added . ' specification' . ($added === 1 ? '' : 's') . ' added.', $productsId);
    }
    if ($action === 'update_spec') {
        JnsProductTabsManager::updateSpecification($productsId, (int)($_POST['spec_id'] ?? 0),
            (string)($_POST['spec_name'] ?? ''), (string)($_POST['spec_value'] ?? ''), (int)($_POST['sort_order'] ?? 0));
        jns_tabs_json(true, 'Specification saved.', $productsId);
    }
    if ($action === 'delete_spec') {
        JnsProductTabsManager::deleteSpecification($productsId, (int)($_POST['spec_id'] ?? 0));
        jns_tabs_json(true, 'Specification deleted.', $productsId);
    }
    jns_tabs_json(false, 'Unknown action.', $productsId, 400);
} catch (Throwable $e) {
    $productsId = (int)($_POST['products_id'] ?? 0);
    jns_tabs_json(false, $e->getMessage(), JnsProductTabsManager::productExists($productsId) ? $productsId : 0, 422);
}
