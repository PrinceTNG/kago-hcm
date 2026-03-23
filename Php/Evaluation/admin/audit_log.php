<?php
$pageTitle = 'Audit Log';
$currentPage = 'audit_log';

require_once '../config/database.php';
require_once '../includes/header.php';

$db = Database::getInstance();

$actionFilter = isset($_GET['action']) && $_GET['action'] !== '' ? $db->escape(trim($_GET['action'])) : '';
$entityFilter = isset($_GET['entity']) && $_GET['entity'] !== '' ? $db->escape(trim($_GET['entity'])) : '';

$where = "1=1";
if ($actionFilter !== '') {
    $where .= " AND al.action = '" . $actionFilter . "'";
}
if ($entityFilter !== '') {
    $where .= " AND al.entity_type = '" . $entityFilter . "'";
}

$logResult = $db->query("
    SELECT al.*, CONCAT(u.first_name, ' ', u.last_name) as user_name
    FROM audit_log al
    LEFT JOIN users u ON al.user_id = u.id
    WHERE $where
    ORDER BY al.created_at DESC
    LIMIT 200
");

$entries = [];
if ($logResult) {
    while ($row = $logResult->fetch_assoc()) {
        $entries[] = $row;
    }
}

// Distinct actions and entity types for filters
$actionsResult = $db->query("SELECT DISTINCT action FROM audit_log ORDER BY action");
$entityTypesResult = $db->query("SELECT DISTINCT entity_type FROM audit_log WHERE entity_type IS NOT NULL ORDER BY entity_type");

require_once '../includes/sidebar_admin.php';
?>
        <div class="bg-white rounded-2xl border border-gray-100 dark:bg-gray-800 dark:border-gray-700 overflow-hidden mb-6">
            <div class="p-4 border-b border-gray-100 dark:border-gray-700 flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Activity log</h2>
                <form method="get" class="flex flex-wrap items-center gap-2">
                    <select name="action" onchange="this.form.submit()" class="rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                        <option value="">All actions</option>
                        <?php if ($actionsResult): while ($a = $actionsResult->fetch_assoc()): ?>
                        <option value="<?php echo htmlspecialchars($a['action']); ?>" <?php echo $actionFilter === $a['action'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($a['action']); ?></option>
                        <?php endwhile; endif; ?>
                    </select>
                    <select name="entity" onchange="this.form.submit()" class="rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                        <option value="">All types</option>
                        <?php if ($entityTypesResult): while ($e = $entityTypesResult->fetch_assoc()): ?>
                        <option value="<?php echo htmlspecialchars($e['entity_type']); ?>" <?php echo $entityFilter === $e['entity_type'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($e['entity_type']); ?></option>
                        <?php endwhile; endif; ?>
                    </select>
                </form>
            </div>
            <?php if (!empty($entries)): ?>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-700/50">
                            <th class="text-left p-4 text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                            <th class="text-left p-4 text-xs font-medium text-gray-500 uppercase tracking-wider">User</th>
                            <th class="text-left p-4 text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
                            <th class="text-left p-4 text-xs font-medium text-gray-500 uppercase tracking-wider">Entity</th>
                            <th class="text-left p-4 text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                            <th class="text-left p-4 text-xs font-medium text-gray-500 uppercase tracking-wider">Details</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        <?php foreach ($entries as $entry): ?>
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                            <td class="p-4 text-sm text-gray-500 dark:text-gray-400 whitespace-nowrap"><?php echo formatDate($entry['created_at'], 'M d, Y H:i'); ?></td>
                            <td class="p-4 text-sm text-gray-700 dark:text-gray-300"><?php echo htmlspecialchars($entry['user_name'] ?? '—'); ?></td>
                            <td class="p-4">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300"><?php echo htmlspecialchars($entry['action']); ?></span>
                            </td>
                            <td class="p-4 text-sm text-gray-600 dark:text-gray-400"><?php echo htmlspecialchars($entry['entity_type'] ?? '—'); ?></td>
                            <td class="p-4 text-sm text-gray-600 dark:text-gray-400"><?php echo $entry['entity_id'] !== null ? (int)$entry['entity_id'] : '—'; ?></td>
                            <td class="p-4 text-sm text-gray-500 dark:text-gray-400 max-w-xs truncate" title="<?php echo htmlspecialchars($entry['new_values'] ?? ''); ?>"><?php echo htmlspecialchars(mb_substr($entry['new_values'] ?? '', 0, 60)); ?><?php echo mb_strlen($entry['new_values'] ?? '') > 60 ? '…' : ''; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="p-12 text-center text-gray-500 dark:text-gray-400">
                <p>No audit log entries yet. Actions such as creating users or templates will appear here.</p>
            </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<?php require_once '../includes/footer.php'; ?>
