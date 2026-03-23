<?php
$pageTitle = 'OKRs';
$currentPage = 'okrs';

require_once '../config/database.php';
require_once '../includes/header.php';
require_once '../config/use_employees_data.php';

$db = Database::getInstance();
$useEmployees = useEmployeesTable($db);

$okrsResult = @$db->query("
    SELECT o.*, 
           " . ($useEmployees ? "e.full_name as owner_name" : "CONCAT(u.first_name, ' ', u.last_name) as owner_name") . "
    FROM okrs o
    " . ($useEmployees ? "LEFT JOIN employees e ON o.user_id = e.employee_id" : "LEFT JOIN users u ON o.user_id = u.id") . "
    WHERE o.status != 'cancelled'
    ORDER BY o.year DESC, o.quarter DESC, o.created_at DESC
    LIMIT 100
");
$okrs = [];
if ($okrsResult) {
    while ($row = $okrsResult->fetch_assoc()) {
        $okrs[] = $row;
    }
}

require_once '../includes/sidebar_admin.php';
?>
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <h1 class="text-xl font-bold text-gray-900 dark:text-white">OKRs</h1>
            <a href="goal_approval.php" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg border border-gray-200 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50 dark:bg-gray-800 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700 transition shrink-0">
                Pending Approvals
            </a>
        </div>

        <p class="text-sm text-gray-500 dark:text-gray-400 mb-6">Objectives and Key Results across the organization. Employees manage their OKRs under My OKRs.</p>

        <?php if (!empty($okrs)): ?>
        <div class="space-y-4">
            <?php foreach ($okrs as $okr): ?>
            <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-semibold text-gray-900 dark:text-white"><?php echo htmlspecialchars($okr['objective']); ?></h2>
                        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1"><?php echo htmlspecialchars(($okr['quarter'] ?? '') . ' ' . ($okr['year'] ?? '')); ?> · <?php echo htmlspecialchars($okr['owner_name'] ?? '—'); ?></p>
                    </div>
                    <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-medium <?php echo getStatusBadgeClass($okr['status'] ?? 'draft'); ?>"><?php echo htmlspecialchars(ucfirst($okr['status'] ?? 'draft')); ?></span>
                </div>
                <div class="mt-2 h-2 rounded-full bg-gray-100 dark:bg-gray-700 overflow-hidden">
                    <div class="h-full rounded-full bg-brand-500" style="width: <?php echo min(100, max(0, (float)($okr['progress_percentage'] ?? 0))); ?>%"></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="bg-white rounded-2xl p-12 border border-gray-100 dark:bg-gray-800 dark:border-gray-700 text-center">
            <p class="text-gray-500 dark:text-gray-400">No OKRs yet. OKRs are created and managed by employees in My OKRs.</p>
        </div>
        <?php endif; ?>
    </main>
</div>
<?php require_once '../includes/footer.php'; ?>
