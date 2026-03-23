<?php
$pageTitle = 'Employee Goals';
$currentPage = 'goals';

require_once '../config/database.php';
require_once '../includes/header.php';
require_once '../config/use_employees_data.php';

$db = Database::getInstance();
$useEmployees = useEmployeesTable($db);

if ($useEmployees) {
    $goalsResult = @$db->query("
        SELECT g.*, e.full_name as employee_name, e.position
        FROM employee_goals g
        LEFT JOIN employees e ON g.user_id = e.employee_id
        WHERE g.status != 'cancelled'
        ORDER BY g.created_at DESC
        LIMIT 100
    ");
} else {
    $goalsResult = @$db->query("
        SELECT g.*, CONCAT(u.first_name, ' ', u.last_name) as employee_name, u.position
        FROM employee_goals g
        LEFT JOIN users u ON g.user_id = u.id
        WHERE g.status != 'cancelled'
        ORDER BY g.created_at DESC
        LIMIT 100
    ");
}
$goals = [];
if ($goalsResult) {
    while ($row = $goalsResult->fetch_assoc()) {
        $goals[] = $row;
    }
}

require_once '../includes/sidebar_admin.php';
?>
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <h1 class="text-xl font-bold text-gray-900 dark:text-white">Employee Goals</h1>
            <div class="flex items-center gap-3">
                <a href="goal_approval.php" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-brand-500 text-sm font-medium text-white hover:bg-brand-600 transition shrink-0">
                    Pending Approvals
                </a>
                <a href="dashboard.php" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg border border-gray-200 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50 dark:bg-gray-800 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700 transition shrink-0">
                    Dashboard
                </a>
            </div>
        </div>

        <?php if (!empty($goals)): ?>
        <div class="bg-white rounded-2xl border border-gray-100 dark:bg-gray-800 dark:border-gray-700 overflow-hidden">
            <table class="w-full">
                <thead class="bg-gray-50 dark:bg-gray-700/50 border-b border-gray-100 dark:border-gray-700">
                    <tr>
                        <th class="text-left p-4 text-xs font-medium text-gray-500 uppercase tracking-wider">Employee</th>
                        <th class="text-left p-4 text-xs font-medium text-gray-500 uppercase tracking-wider">Goal</th>
                        <th class="text-left p-4 text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="text-left p-4 text-xs font-medium text-gray-500 uppercase tracking-wider">Progress</th>
                        <th class="text-left p-4 text-xs font-medium text-gray-500 uppercase tracking-wider">Due</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    <?php foreach ($goals as $g): ?>
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                        <td class="p-4 font-medium text-gray-900 dark:text-white"><?php echo htmlspecialchars($g['employee_name'] ?? '—'); ?></td>
                        <td class="p-4 text-sm text-gray-700 dark:text-gray-300"><?php $t = $g['title'] ?? ''; echo htmlspecialchars(strlen($t) > 50 ? substr($t, 0, 50) . '…' : $t); ?></td>
                        <td class="p-4"><span class="inline-flex px-2 py-1 rounded-full text-xs font-medium <?php echo getStatusBadgeClass($g['status']); ?>"><?php echo ucfirst(str_replace('_', ' ', $g['status'])); ?></span></td>
                        <td class="p-4 text-sm text-gray-600 dark:text-gray-400"><?php echo round($g['progress_percentage'] ?? 0); ?>%</td>
                        <td class="p-4 text-sm text-gray-500 dark:text-gray-400"><?php echo $g['due_date'] ? formatDate($g['due_date']) : '—'; ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="bg-white rounded-2xl p-12 border border-gray-100 dark:bg-gray-800 dark:border-gray-700 text-center">
            <p class="text-gray-500 dark:text-gray-400">No employee goals yet. Goals are created by employees in My Goals; approve them from Pending Approvals.</p>
            <a href="goal_approval.php" class="inline-flex items-center gap-2 mt-4 px-4 py-2 rounded-lg bg-brand-500 text-white text-sm font-medium hover:bg-brand-600">Pending Approvals</a>
        </div>
        <?php endif; ?>
    </main>
</div>
<?php require_once '../includes/footer.php'; ?>
