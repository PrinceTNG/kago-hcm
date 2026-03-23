<?php
$pageTitle = 'Feedback & Recognition';
$currentPage = 'feedback';

require_once '../config/database.php';
require_once '../config/use_employees_data.php';
require_once '../includes/header.php';

$db = Database::getInstance();

$typeFilter = isset($_GET['type']) && $_GET['type'] !== '' ? $db->escape(trim($_GET['type'])) : '';

$where = "1=1";
if ($typeFilter !== '') {
    $where .= " AND f.feedback_type = '" . $typeFilter . "'";
}

if (useEmployeesTable($db)) {
    $feedbackResult = $db->query("
        SELECT f.*,
               CASE WHEN f.is_anonymous = 1 THEN 'Anonymous' ELSE COALESCE(e_fr.full_name, 'User') END as from_name,
               e_fr.position as from_position,
               COALESCE(e_to.full_name, 'User') as to_name,
               e_to.position as to_position
        FROM feedback f
        LEFT JOIN employees e_fr ON f.from_user_id = e_fr.employee_id
        LEFT JOIN employees e_to ON f.to_user_id = e_to.employee_id
        WHERE $where
        ORDER BY f.created_at DESC
        LIMIT 100
    ");
} else {
    $feedbackResult = $db->query("
        SELECT f.*,
               CONCAT(fr.first_name, ' ', fr.last_name) as from_name,
               fr.position as from_position,
               CONCAT(tu.first_name, ' ', tu.last_name) as to_name,
               tu.position as to_position
        FROM feedback f
        LEFT JOIN users fr ON f.from_user_id = fr.id
        JOIN users tu ON f.to_user_id = tu.id
        WHERE $where
        ORDER BY f.created_at DESC
        LIMIT 100
    ");
}

$feedbackList = [];
if ($feedbackResult) {
    while ($row = $feedbackResult->fetch_assoc()) {
        $feedbackList[] = $row;
    }
}

$statsResult = $db->query("
    SELECT COUNT(*) as total,
           SUM(CASE WHEN feedback_type = 'praise' THEN 1 ELSE 0 END) as praise,
           SUM(CASE WHEN feedback_type = 'recognition' THEN 1 ELSE 0 END) as recognition,
           SUM(CASE WHEN feedback_type = 'constructive' THEN 1 ELSE 0 END) as constructive,
           SUM(CASE WHEN feedback_type = 'suggestion' THEN 1 ELSE 0 END) as suggestion
    FROM feedback
");
$stats = $statsResult && $statsResult->num_rows > 0 ? $statsResult->fetch_assoc() : ['total' => 0, 'praise' => 0, 'recognition' => 0, 'constructive' => 0, 'suggestion' => 0];

require_once '../includes/sidebar_admin.php';
?>
        <div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-6">
            <div class="bg-white rounded-xl p-4 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                <div class="text-2xl font-bold text-gray-900 dark:text-white"><?php echo (int)$stats['total']; ?></div>
                <div class="text-sm text-gray-500 dark:text-gray-400">Total</div>
            </div>
            <div class="bg-white rounded-xl p-4 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                <div class="text-2xl font-bold text-success-500"><?php echo (int)$stats['praise']; ?></div>
                <div class="text-sm text-gray-500 dark:text-gray-400">Praise</div>
            </div>
            <div class="bg-white rounded-xl p-4 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                <div class="text-2xl font-bold text-warning-500"><?php echo (int)$stats['recognition']; ?></div>
                <div class="text-sm text-gray-500 dark:text-gray-400">Recognition</div>
            </div>
            <div class="bg-white rounded-xl p-4 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                <div class="text-2xl font-bold text-brand-500"><?php echo (int)$stats['constructive']; ?></div>
                <div class="text-sm text-gray-500 dark:text-gray-400">Constructive</div>
            </div>
            <div class="bg-white rounded-xl p-4 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                <div class="text-2xl font-bold text-gray-600 dark:text-gray-300"><?php echo (int)$stats['suggestion']; ?></div>
                <div class="text-sm text-gray-500 dark:text-gray-400">Suggestion</div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-gray-100 dark:bg-gray-800 dark:border-gray-700 overflow-hidden mb-6">
            <div class="p-4 border-b border-gray-100 dark:border-gray-700 flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-white">All feedback</h2>
                <form method="get" class="flex items-center gap-2">
                    <select name="type" onchange="this.form.submit()" class="rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                        <option value="">All types</option>
                        <option value="praise" <?php echo $typeFilter === 'praise' ? 'selected' : ''; ?>>Praise</option>
                        <option value="recognition" <?php echo $typeFilter === 'recognition' ? 'selected' : ''; ?>>Recognition</option>
                        <option value="constructive" <?php echo $typeFilter === 'constructive' ? 'selected' : ''; ?>>Constructive</option>
                        <option value="suggestion" <?php echo $typeFilter === 'suggestion' ? 'selected' : ''; ?>>Suggestion</option>
                    </select>
                </form>
            </div>
            <?php if (!empty($feedbackList)): ?>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-700/50">
                            <th class="text-left p-4 text-xs font-medium text-gray-500 uppercase tracking-wider">From</th>
                            <th class="text-left p-4 text-xs font-medium text-gray-500 uppercase tracking-wider">To</th>
                            <th class="text-left p-4 text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
                            <th class="text-left p-4 text-xs font-medium text-gray-500 uppercase tracking-wider">Content</th>
                            <th class="text-left p-4 text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        <?php foreach ($feedbackList as $fb): ?>
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                            <td class="p-4">
                                <span class="font-medium text-gray-900 dark:text-white"><?php echo $fb['is_anonymous'] ? 'Anonymous' : htmlspecialchars($fb['from_name'] ?? '—'); ?></span>
                            </td>
                            <td class="p-4">
                                <a href="employee_detail.php?id=<?php echo (int)$fb['to_user_id']; ?>" class="font-medium text-brand-600 hover:text-brand-700 dark:text-brand-400"><?php echo htmlspecialchars($fb['to_name']); ?></a>
                            </td>
                            <td class="p-4">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium capitalize
                                    <?php
                                    switch ($fb['feedback_type']) {
                                        case 'praise': echo 'bg-success-100 text-success-700 dark:bg-success-500/20 dark:text-success-400'; break;
                                        case 'recognition': echo 'bg-warning-100 text-warning-700 dark:bg-warning-500/20 dark:text-warning-400'; break;
                                        case 'constructive': echo 'bg-brand-100 text-brand-700 dark:bg-brand-500/20 dark:text-brand-400'; break;
                                        default: echo 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-400';
                                    }
                                    ?>">
                                    <?php echo htmlspecialchars($fb['feedback_type'] ?? '—'); ?>
                                </span>
                            </td>
                            <td class="p-4 text-sm text-gray-600 dark:text-gray-400 max-w-xs truncate"><?php echo htmlspecialchars(mb_substr($fb['content'], 0, 80)); ?><?php echo mb_strlen($fb['content']) > 80 ? '…' : ''; ?></td>
                            <td class="p-4 text-sm text-gray-500 dark:text-gray-400"><?php echo formatDate($fb['created_at'], 'M d, Y'); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="p-12 text-center text-gray-500 dark:text-gray-400">
                <p>No feedback yet. Employees can give recognition from the employee area.</p>
            </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<?php require_once '../includes/footer.php'; ?>
