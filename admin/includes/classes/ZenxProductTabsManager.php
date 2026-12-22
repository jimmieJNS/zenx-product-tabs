<?php
/** zenX Product Tabs: PDFs + structured specifications admin helpers. */
if (!defined('IS_ADMIN_FLAG')) { die('Illegal Access'); }

class ZenxProductTabsManager
{
    public const MAX_FILES = 10;
    public const MAX_PDF_BYTES = 52428800; // 50 MB

    public static function ensureSchema(): void
    {
        global $db;
        $db->Execute("CREATE TABLE IF NOT EXISTS zenx_product_documents (
            id INT NOT NULL AUTO_INCREMENT,
            products_id INT NOT NULL,
            title VARCHAR(255) NOT NULL DEFAULT '',
            file_path VARCHAR(255) NOT NULL DEFAULT '',
            original_filename VARCHAR(255) NOT NULL DEFAULT '',
            sort_order INT NOT NULL DEFAULT 0,
            status TINYINT(1) NOT NULL DEFAULT 1,
            file_size BIGINT UNSIGNED NOT NULL DEFAULT 0,
            mime_type VARCHAR(100) NOT NULL DEFAULT 'application/pdf',
            date_added DATETIME NULL,
            last_modified DATETIME NULL,
            PRIMARY KEY (id),
            KEY idx_zenx_docs_product (products_id, status, sort_order, id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $db->Execute("CREATE TABLE IF NOT EXISTS zenx_product_specifications (
            id INT NOT NULL AUTO_INCREMENT,
            products_id INT NOT NULL,
            spec_name VARCHAR(255) NOT NULL DEFAULT '',
            spec_value TEXT NOT NULL,
            sort_order INT NOT NULL DEFAULT 0,
            date_added DATETIME NULL,
            last_modified DATETIME NULL,
            PRIMARY KEY (id),
            KEY idx_zenx_specs_product (products_id, sort_order, id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    public static function productExists(int $productsId): bool
    {
        global $db;
        if ($productsId <= 0) return false;
        $r = $db->Execute("SELECT products_id FROM " . TABLE_PRODUCTS . " WHERE products_id=" . $productsId . " LIMIT 1");
        return !$r->EOF;
    }

    public static function documents(int $productsId): array
    {
        global $db;
        self::ensureSchema();
        $rows = [];
        $r = $db->Execute("SELECT * FROM zenx_product_documents WHERE products_id=" . $productsId . " ORDER BY sort_order, id");
        while (!$r->EOF) { $rows[] = $r->fields; $r->MoveNext(); }
        return $rows;
    }

    public static function document(int $productsId, int $id): ?array
    {
        global $db;
        self::ensureSchema();
        $r = $db->Execute("SELECT * FROM zenx_product_documents WHERE id=" . $id . " AND products_id=" . $productsId . " LIMIT 1");
        return $r->EOF ? null : $r->fields;
    }

    /** Legacy Numinix-style PDFs in product_extra_fields file_1..file_4. */
    public static function legacyDocuments(int $productsId): array
    {
        global $db;
        if ($db->Execute("SHOW TABLES LIKE 'product_extra_fields'")->RecordCount() === 0) return [];
        $r = $db->Execute("SELECT file_1, file_2, file_3, file_4, file_1_title, file_2_title, file_3_title, file_4_title
            FROM product_extra_fields WHERE products_id=" . $productsId . " LIMIT 1");
        if ($r->EOF) return [];
        $out = [];
        for ($i = 1; $i <= 4; $i++) {
            $file = trim((string)($r->fields['file_' . $i] ?? ''));
            if ($file === '') continue;
            $title = trim(strip_tags((string)($r->fields['file_' . $i . '_title'] ?? '')));
            $title = trim(rtrim($title, ':'));
            if ($title === '') $title = trim(str_replace(['_', '-'], ' ', pathinfo($file, PATHINFO_FILENAME)));
            $out[] = [
                'slot' => $i,
                'title' => $title,
                'file' => basename($file),
                'url' => DIR_WS_CATALOG . 'product_documents/' . rawurlencode(basename($file)),
                'exists' => is_file(DIR_FS_CATALOG . 'product_documents/' . basename($file)),
            ];
        }
        return $out;
    }

    public static function specifications(int $productsId): array
    {
        global $db;
        self::ensureSchema();
        $rows = [];
        $r = $db->Execute("SELECT * FROM zenx_product_specifications WHERE products_id=" . $productsId . " ORDER BY sort_order, id");
        while (!$r->EOF) { $rows[] = $r->fields; $r->MoveNext(); }
        return $rows;
    }

    private static function nextSort(string $table, int $productsId): int
    {
        global $db;
        $r = $db->Execute("SELECT COALESCE(MAX(sort_order), -1) + 1 AS n FROM $table WHERE products_id=" . $productsId);
        return $r->EOF ? 0 : (int)$r->fields['n'];
    }

    private static function storageDir(int $productsId): string
    {
        $root = DIR_FS_CATALOG . 'product_documents/';
        if (!is_dir($root)) mkdir($root, 0755, true);
        if (!file_exists($root . 'index.html')) file_put_contents($root . 'index.html', '');
        if (!file_exists($root . '.htaccess')) {
            file_put_contents($root . '.htaccess', "Options -Indexes -ExecCGI\n<FilesMatch \"\\.(?:php[0-9]*|phtml|phar|cgi|pl|py|asp|aspx|shtml|sh)$\">\n  Require all denied\n</FilesMatch>\n");
        }
        $dir = $root . $productsId . '/';
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        return $dir;
    }

    public static function validatePdfUpload(array $file): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            throw new RuntimeException('PDF upload failed (error ' . (int)($file['error'] ?? UPLOAD_ERR_NO_FILE) . ').');
        }
        $size = (int)($file['size'] ?? 0);
        if ($size <= 0) throw new RuntimeException('The uploaded PDF is empty.');
        if ($size > self::MAX_PDF_BYTES) throw new RuntimeException('PDF is larger than the 50 MB limit.');
        $name = basename((string)($file['name'] ?? 'document.pdf'));
        if (strtolower(pathinfo($name, PATHINFO_EXTENSION)) !== 'pdf') {
            throw new RuntimeException('Only PDF files can be uploaded here.');
        }
        $head = (string)file_get_contents($file['tmp_name'], false, null, 0, 1024);
        if (strpos($head, '%PDF-') === false) {
            throw new RuntimeException('The file contents are not a valid PDF.');
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) ?: '';
        if (!in_array($mime, ['application/pdf', 'application/x-pdf'], true)) {
            throw new RuntimeException('The uploaded file was not recognized as a PDF.');
        }
        return ['name' => $name, 'size' => $size, 'mime' => 'application/pdf'];
    }

    public static function storePdfUpload(int $productsId, array $file, string $title = ''): int
    {
        global $db;
        self::ensureSchema();
        $valid = self::validatePdfUpload($file);
        $filename = bin2hex(random_bytes(16)) . '.pdf';
        $relative = 'product_documents/' . $productsId . '/' . $filename;
        $destination = self::storageDir($productsId) . $filename;
        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            throw new RuntimeException('Could not save the uploaded PDF.');
        }
        chmod($destination, 0644);
        if (trim($title) === '') {
            $title = trim(str_replace(['_', '-'], ' ', pathinfo($valid['name'], PATHINFO_FILENAME)));
        }
        try {
            zen_db_perform('zenx_product_documents', [
                'products_id' => $productsId,
                'title' => mb_substr(trim($title), 0, 255),
                'file_path' => $relative,
                'original_filename' => mb_substr($valid['name'], 0, 255),
                'sort_order' => self::nextSort('zenx_product_documents', $productsId),
                'status' => 1,
                'file_size' => $valid['size'],
                'mime_type' => $valid['mime'],
                'date_added' => 'now()',
                'last_modified' => 'now()',
            ]);
        } catch (Throwable $e) {
            @unlink($destination);
            throw $e;
        }
        return (int)$db->insert_ID();
    }

    public static function updateDocument(int $productsId, int $id, string $title, int $sortOrder, bool $status): void
    {
        self::ensureSchema();
        zen_db_perform('zenx_product_documents', [
            'title' => mb_substr(trim($title), 0, 255),
            'sort_order' => $sortOrder,
            'status' => $status ? 1 : 0,
            'last_modified' => 'now()',
        ], 'update', 'id=' . $id . ' AND products_id=' . $productsId);
    }

    public static function deleteDocument(int $productsId, int $id): void
    {
        global $db;
        $row = self::document($productsId, $id);
        if (!$row) throw new RuntimeException('PDF not found.');
        $db->Execute("DELETE FROM zenx_product_documents WHERE id=" . $id . " AND products_id=" . $productsId);
        $relative = ltrim((string)$row['file_path'], '/');
        if (preg_match('#^product_documents/\d+/[A-Za-z0-9._-]+\.pdf$#i', $relative)) {
            $r = $db->Execute("SELECT COUNT(*) AS total FROM zenx_product_documents WHERE file_path='" . zen_db_input($relative) . "'");
            if ($r->EOF || (int)$r->fields['total'] === 0) {
                $path = DIR_FS_CATALOG . $relative;
                if (is_file($path)) @unlink($path);
            }
        }
    }

    public static function addSpecification(int $productsId, string $name, string $value, ?int $sortOrder = null): int
    {
        global $db;
        self::ensureSchema();
        $name = mb_substr(trim($name), 0, 255);
        $value = trim($value);
        if ($name === '' || $value === '') throw new RuntimeException('Enter both a specification name and value.');
        zen_db_perform('zenx_product_specifications', [
            'products_id' => $productsId,
            'spec_name' => $name,
            'spec_value' => mb_substr($value, 0, 5000),
            'sort_order' => $sortOrder ?? self::nextSort('zenx_product_specifications', $productsId),
            'date_added' => 'now()',
            'last_modified' => 'now()',
        ]);
        return (int)$db->insert_ID();
    }

    public static function updateSpecification(int $productsId, int $id, string $name, string $value, int $sortOrder): void
    {
        self::ensureSchema();
        $name = mb_substr(trim($name), 0, 255);
        $value = trim($value);
        if ($name === '' || $value === '') throw new RuntimeException('Enter both a specification name and value.');
        zen_db_perform('zenx_product_specifications', [
            'spec_name' => $name,
            'spec_value' => mb_substr($value, 0, 5000),
            'sort_order' => $sortOrder,
            'last_modified' => 'now()',
        ], 'update', 'id=' . $id . ' AND products_id=' . $productsId);
    }

    public static function deleteSpecification(int $productsId, int $id): void
    {
        global $db;
        self::ensureSchema();
        $db->Execute("DELETE FROM zenx_product_specifications WHERE id=" . $id . " AND products_id=" . $productsId);
    }

    /** Bulk add: one "Name: Value" (or Name = Value / tab) per line. Returns count. */
    public static function bulkSpecifications(int $productsId, string $text): int
    {
        $added = 0;
        foreach (preg_split('/\r\n|\r|\n/', $text) as $line) {
            $line = trim($line);
            if ($line === '') continue;
            if (preg_match('/^([^:=\t]{1,255})\s*[:=\t]\s*(.+)$/', $line, $m)) {
                self::addSpecification($productsId, $m[1], $m[2]);
                $added++;
            }
        }
        if ($added === 0) throw new RuntimeException('No specifications found. Use one "Name: Value" per line.');
        return $added;
    }

    public static function e($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }

    public static function documentUrl(array $row): string
    {
        return DIR_WS_CATALOG . ltrim((string)$row['file_path'], '/');
    }

    public static function renderPanel(int $productsId): string
    {
        $token = self::e($_SESSION['securityToken'] ?? '');
        $html = '<div id="zenxProductTabs" class="well" data-products-id="' . $productsId . '" data-security-token="' . $token . '">';
        $html .= '<style>#zenxProductTabs{background:#fff;border:1px solid #dbe3ec;border-radius:12px;padding:16px 18px;margin:14px 0;color:#1c2733;box-shadow:0 1px 4px rgba(0,0,0,.06)}.zxmg-help{border:1px solid #dbe3ec;border-radius:12px;background:#fff;color:#1c2733;padding:12px 16px;margin:14px 0}.zxmg-help>summary{cursor:pointer;font-weight:700;font-size:16px;list-style:none}.zxmg-help>summary::-webkit-details-marker{display:none}.zxmg-help>summary:before{content:"\25B8 ";color:#2b6cb0}.zxmg-help[open]>summary:before{content:"\25BE "}.zxmg-help div{margin-top:8px}.zxmg-badge{display:inline-block;padding:3px 10px;border-radius:999px;background:#e8eef5;color:#1b3a5c;font-size:12px;font-weight:700;white-space:nowrap}.zxmg-badge.good{background:#dff2e2;color:#14532d}.zxmg-badge.warn{background:#fdf0d3;color:#713f12}.zxmg-badge.bad{background:#fbe0e0;color:#7f1d1d}.zxmg-badge.muted{background:#e5e7eb;color:#374151}.zxmg-savebar{position:sticky;bottom:0;z-index:25;display:flex;gap:14px;align-items:center;flex-wrap:wrap;background:#fff;border:1px solid #dbe3ec;border-radius:12px;padding:13px 16px;margin-top:16px;box-shadow:0 -2px 10px rgba(0,0,0,.08);color:#1c2733}.zxmg-unsaved{display:none;font-weight:700;color:#92400e;background:#fef3c7;border-radius:999px;padding:5px 13px}.zxmg-unsaved.on{display:inline-block}body.zenx-admin-skin.zenx-dark .zxmg-help{background:#1e242e;border-color:#39434f;color:#e2e8f0}body.zenx-admin-skin.zenx-dark .zxmg-badge{background:#31435a;color:#d6e7f8}body.zenx-admin-skin.zenx-dark .zxmg-badge.good{background:#1d4028;color:#b7e4c7}body.zenx-admin-skin.zenx-dark .zxmg-badge.warn{background:#4a3a17;color:#f5dfae}body.zenx-admin-skin.zenx-dark .zxmg-badge.bad{background:#4a2222;color:#f3c2c2}body.zenx-admin-skin.zenx-dark .zxmg-badge.muted{background:#374151;color:#e5e7eb}body.zenx-admin-skin.zenx-dark .zxmg-savebar{background:#232b36;border-color:#39434f;color:#e2e8f0}body.zenx-admin-skin.zenx-dark .zxmg-unsaved{color:#fde68a;background:#4a3a17}body.zenx-admin-skin.zenx-dark #zenxProductTabs{background:#1e242e;border-color:#39434f;color:#e2e8f0}body.zenx-admin-skin.zenx-dark #zenxProductTabs .form-control{background:#232b36;color:#dde3ea;border-color:#3a4452}body.zenx-admin-skin.zenx-dark #zenxProductTabs .help-block,body.zenx-admin-skin.zenx-dark #zenxProductTabs .text-muted{color:#aeb9c6}body.zenx-admin-skin.zenx-dark #zenxProductTabs .table>tbody>tr>td,body.zenx-admin-skin.zenx-dark #zenxProductTabs .table>thead>tr>th{border-color:#333c48}</style>';
        $html .= '<h4 style="margin-top:0">Product Resources &amp; Specifications</h4>';
        $html .= '<p class="help-block">These appear in the Product Resources and Specifications tabs on the product page. Changes here save immediately; you do not need to save the whole product. Existing legacy PDFs (file 1–4) are listed read-only below and keep showing in the Product Resources tab.</p>';
        $html .= '<div class="zenx-tabs-message" role="status" aria-live="polite"></div>';
        if ($productsId <= 0) {
            $html .= '<p class="alert alert-info">Save this new product first, then reopen it to add product resources and specifications.</p></div>';
            return $html;
        }
        $html .= '<div class="zenx-tabs-lists">' . self::renderLists($productsId) . '</div>';
        $html .= '<hr><h5>Upload PDFs</h5>';
        $html .= '<div class="form-group"><label for="zenxPdfFiles">PDF files (up to ' . self::MAX_FILES . ' at a time, 50 MB each)</label>';
        $html .= '<input id="zenxPdfFiles" class="form-control" type="file" name="zenx_pdf_files[]" accept="application/pdf,.pdf" multiple></div>';
        $html .= '<div class="form-group"><label for="zenxPdfTitle">Title for uploaded PDF(s) <span class="text-muted">(optional; file name is used if blank)</span></label>';
        $html .= '<input id="zenxPdfTitle" class="form-control" type="text" maxlength="255" placeholder="e.g. Installation Guide"></div>';
        $html .= '<button type="button" class="btn btn-primary zenx-pdf-upload">Upload selected PDFs</button>';
        $html .= '<hr><h5>Add specification</h5>';
        $html .= '<div class="row"><div class="col-sm-4"><div class="form-group"><label for="zenxSpecName">Name</label>';
        $html .= '<input id="zenxSpecName" class="form-control" type="text" maxlength="255" placeholder="e.g. Thickness"></div></div>';
        $html .= '<div class="col-sm-8"><div class="form-group"><label for="zenxSpecValue">Value</label>';
        $html .= '<input id="zenxSpecValue" class="form-control" type="text" maxlength="5000" placeholder="e.g. 5.5 mm"></div></div></div>';
        $html .= '<button type="button" class="btn btn-default zenx-spec-add">Add specification</button>';
        $html .= '<div class="form-group" style="margin-top:1rem"><label for="zenxSpecBulk">Or paste several at once <span class="text-muted">(one "Name: Value" per line)</span></label>';
        $html .= '<textarea id="zenxSpecBulk" class="form-control" rows="5" placeholder="Thickness: 5.5 mm&#10;Wear Layer: 20 mil&#10;Warranty: Lifetime residential"></textarea></div>';
        $html .= '<button type="button" class="btn btn-default zenx-spec-bulk">Add pasted specifications</button>';
        $html .= '</div>';
        $html .= self::renderScript();
        return $html;
    }

    public static function renderLists(int $productsId): string
    {
        $html = '<h5>Product Resources (PDFs) <span class="zxmg-badge">' . (count(self::legacyDocuments($productsId)) + count(self::documents($productsId))) . '</span></h5>';
        $legacy = self::legacyDocuments($productsId);
        $docs = self::documents($productsId);
        if (!$legacy && !$docs) {
            $html .= '<p class="text-muted">No product resources yet for this product.</p>';
        } else {
            $html .= '<div class="table-responsive"><table class="table table-condensed table-striped"><thead><tr>';
            $html .= '<th>Title</th><th>File</th><th style="width:6rem">Sort</th><th>Show</th><th>Actions</th></tr></thead><tbody>';
            foreach ($legacy as $row) {
                $html .= '<tr><td>' . self::e($row['title']) . ' <span class="zxmg-badge muted">existing</span></td>';
                $html .= '<td><a href="' . self::e($row['url']) . '" target="_blank" rel="noopener">View PDF</a><br><span class="small text-muted">' . self::e($row['file']) . ($row['exists'] ? '' : ' <span class="zxmg-badge bad">file missing</span>') . '</span></td>';
                $html .= '<td>' . (int)$row['slot'] . '</td><td><span class="zxmg-badge good">Shown</span></td><td><span class="small text-muted">Legacy file ' . (int)$row['slot'] . '</span></td></tr>';
            }
            foreach ($docs as $row) {
                $id = (int)$row['id'];
                $html .= '<tr data-doc-id="' . $id . '">';
                $html .= '<td><input class="form-control zenx-doc-title" type="text" maxlength="255" value="' . self::e($row['title']) . '"></td>';
                $html .= '<td><a href="' . self::e(self::documentUrl($row)) . '" target="_blank" rel="noopener">View PDF</a>';
                if (!empty($row['original_filename'])) $html .= '<br><span class="small text-muted">' . self::e($row['original_filename']) . '</span>';
                if (!empty($row['file_size'])) $html .= '<br><span class="small text-muted">' . number_format((int)$row['file_size'] / 1048576, 2) . ' MB</span>';
                $html .= '</td>';
                $html .= '<td><input class="form-control zenx-doc-sort" type="number" step="1" value="' . (int)$row['sort_order'] . '"></td>';
                $html .= '<td><label><input class="zenx-doc-status" type="checkbox" value="1"' . ((int)$row['status'] ? ' checked' : '') . '> Show</label> <span class="zxmg-badge ' . ((int)$row['status'] ? 'good' : 'muted') . '">' . ((int)$row['status'] ? 'Shown' : 'Hidden') . '</span></td>';
                $html .= '<td><button type="button" class="btn btn-xs btn-primary zenx-doc-save">Save</button> ';
                $html .= '<button type="button" class="btn btn-xs btn-danger zenx-doc-delete">Delete</button></td></tr>';
            }
            $html .= '</tbody></table></div>';
        }
        $html .= '<h5 style="margin-top:1.5rem">Specifications <span class="zxmg-badge">' . count(self::specifications($productsId)) . '</span></h5>';
        $specs = self::specifications($productsId);
        if (!$specs) {
            $html .= '<p class="text-muted">No structured specifications yet. Brand, model, weight, and dimensions still show automatically when present.</p>';
        } else {
            $html .= '<div class="table-responsive"><table class="table table-condensed table-striped"><thead><tr>';
            $html .= '<th style="width:30%">Name</th><th>Value</th><th style="width:6rem">Sort</th><th>Actions</th></tr></thead><tbody>';
            foreach ($specs as $row) {
                $id = (int)$row['id'];
                $html .= '<tr data-spec-id="' . $id . '">';
                $html .= '<td><input class="form-control zenx-spec-name" type="text" maxlength="255" value="' . self::e($row['spec_name']) . '"></td>';
                $html .= '<td><input class="form-control zenx-spec-value" type="text" maxlength="5000" value="' . self::e($row['spec_value']) . '"></td>';
                $html .= '<td><input class="form-control zenx-spec-sort" type="number" step="1" value="' . (int)$row['sort_order'] . '"></td>';
                $html .= '<td><button type="button" class="btn btn-xs btn-primary zenx-spec-save">Save</button> ';
                $html .= '<button type="button" class="btn btn-xs btn-danger zenx-spec-delete">Delete</button></td></tr>';
            }
            $html .= '</tbody></table></div>';
        }
        return $html;
    }

    private static function renderScript(): string
    {
        return <<<'HTML'
<script>
(function () {
  var root = document.getElementById('zenxProductTabs');
  if (!root || root.dataset.bound) return;
  root.dataset.bound = '1';
  var endpoint = 'index.php?cmd=zenx_product_tabs';
  var message = root.querySelector('.zenx-tabs-message');
  function esc(text) {
    return String(text).replace(/[&<>"']/g, function (c) {
      return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c];
    });
  }
  function show(text, ok) {
    message.innerHTML = '<div class="alert alert-' + (ok ? 'success' : 'danger') + '">' + esc(text) + '</div>';
  }
  function send(form, button) {
    form.append('products_id', root.dataset.productsId);
    form.append('securityToken', root.dataset.securityToken);
    if (button) button.disabled = true;
    return fetch(endpoint, {method: 'POST', body: form, credentials: 'same-origin', headers: {'X-Requested-With': 'XMLHttpRequest'}})
      .then(function (response) { return response.json(); })
      .then(function (data) {
        if (!data.success) throw new Error(data.message || 'Update failed.');
        if (data.list_html) root.querySelector('.zenx-tabs-lists').innerHTML = data.list_html;
        show(data.message || 'Saved.', true);
        return data;
      })
      .catch(function (error) { show(error.message || 'Update failed.', false); })
      .finally(function () { if (button) button.disabled = false; });
  }
  root.addEventListener('click', function (event) {
    var button = event.target.closest('button');
    if (!button || !root.contains(button)) return;
    var form = new FormData();
    if (button.classList.contains('zenx-pdf-upload')) {
      var files = root.querySelector('#zenxPdfFiles').files;
      if (!files.length) { show('Choose at least one PDF file.', false); return; }
      form.append('action', 'upload_docs');
      Array.prototype.forEach.call(files, function (file) { form.append('pdf_files[]', file); });
      form.append('title', root.querySelector('#zenxPdfTitle').value);
      send(form, button).then(function () {
        root.querySelector('#zenxPdfFiles').value = '';
        root.querySelector('#zenxPdfTitle').value = '';
      });
    } else if (button.classList.contains('zenx-doc-save') || button.classList.contains('zenx-doc-delete')) {
      var docRow = button.closest('[data-doc-id]');
      form.append('doc_id', docRow.dataset.docId);
      if (button.classList.contains('zenx-doc-delete')) {
        if (!window.confirm('Delete this PDF?')) return;
        form.append('action', 'delete_doc');
      } else {
        form.append('action', 'update_doc');
        form.append('title', docRow.querySelector('.zenx-doc-title').value);
        form.append('sort_order', docRow.querySelector('.zenx-doc-sort').value);
        form.append('status', docRow.querySelector('.zenx-doc-status').checked ? '1' : '0');
      }
      send(form, button);
    } else if (button.classList.contains('zenx-spec-add')) {
      form.append('action', 'add_spec');
      form.append('spec_name', root.querySelector('#zenxSpecName').value);
      form.append('spec_value', root.querySelector('#zenxSpecValue').value);
      send(form, button).then(function () {
        root.querySelector('#zenxSpecName').value = '';
        root.querySelector('#zenxSpecValue').value = '';
      });
    } else if (button.classList.contains('zenx-spec-bulk')) {
      form.append('action', 'bulk_specs');
      form.append('bulk', root.querySelector('#zenxSpecBulk').value);
      send(form, button).then(function () { root.querySelector('#zenxSpecBulk').value = ''; });
    } else if (button.classList.contains('zenx-spec-save') || button.classList.contains('zenx-spec-delete')) {
      var specRow = button.closest('[data-spec-id]');
      form.append('spec_id', specRow.dataset.specId);
      if (button.classList.contains('zenx-spec-delete')) {
        if (!window.confirm('Delete this specification?')) return;
        form.append('action', 'delete_spec');
      } else {
        form.append('action', 'update_spec');
        form.append('spec_name', specRow.querySelector('.zenx-spec-name').value);
        form.append('spec_value', specRow.querySelector('.zenx-spec-value').value);
        form.append('sort_order', specRow.querySelector('.zenx-spec-sort').value);
      }
      send(form, button);
    }
  });
})();
</script>
HTML;
    }
}
