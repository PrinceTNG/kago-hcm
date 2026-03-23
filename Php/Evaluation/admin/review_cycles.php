<?php
$pageTitle = 'Review Cycles';
$currentPage = 'reviews';

require_once '../config/database.php';
require_once '../includes/header.php';
require_once '../config/use_employees_data.php';

$db = Database::getInstance();
$useEmployees = useEmployeesTable($db);

// Get all review cycles (created_by = user id or employee_id)
if ($useEmployees) {
    $cycles = $db->query("
        SELECT rc.*, 
               e.full_name as created_by_name,
               (SELECT COUNT(*) FROM performance_reviews WHERE cycle_id = rc.id) as review_count,
               (SELECT COUNT(*) FROM performance_reviews WHERE cycle_id = rc.id AND status = 'finalized') as completed_count
        FROM review_cycles rc
        LEFT JOIN employees e ON rc.created_by = e.employee_id
        ORDER BY rc.start_date DESC
    ");
} else {
    $cycles = $db->query("
        SELECT rc.*, 
               CONCAT(u.first_name, ' ', u.last_name) as created_by_name,
               (SELECT COUNT(*) FROM performance_reviews WHERE cycle_id = rc.id) as review_count,
               (SELECT COUNT(*) FROM performance_reviews WHERE cycle_id = rc.id AND status = 'finalized') as completed_count
        FROM review_cycles rc
        LEFT JOIN users u ON rc.created_by = u.id
        ORDER BY rc.start_date DESC
    ");
}

require_once '../includes/sidebar_admin.php';
?>
        <!-- Page header with page-specific action -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <h1 class="text-xl font-bold text-gray-900 dark:text-white">Review Cycles</h1>
            <a href="create_review_cycle.php" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-brand-500 text-sm font-medium text-white hover:bg-brand-600 transition shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                New Review Cycle
            </a>
        </div>

        <?php if (isset($_GET['success'])): ?>
        <div class="mb-6 p-4 rounded-lg bg-success-50 border border-success-200 dark:bg-success-900/20 dark:border-success-800">
            <p class="text-sm text-success-700 dark:text-success-400">Review cycle created successfully!</p>
        </div>
        <?php endif; ?>

        <div class="bg-white rounded-2xl border border-gray-100 dark:bg-gray-800 dark:border-gray-700 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-700/50">
                            <th class="text-left p-4 text-xs font-medium text-gray-500 uppercase tracking-wider">Cycle Name</th>
                            <th class="text-left p-4 text-xs font-medium text-gray-500 uppercase tracking-wider">Period</th>
                            <th class="text-left p-4 text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="text-left p-4 text-xs font-medium text-gray-500 uppercase tracking-wider">Progress</th>
                            <th class="text-left p-4 text-xs font-medium text-gray-500 uppercase tracking-wider">Deadlines</th>
                            <th class="text-right p-4 text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        <?php while ($cycle = $cycles->fetch_assoc()): ?>
                        <?php 
                        $progress = $cycle['review_count'] > 0 ? round(($cycle['completed_count'] / $cycle['review_count']) * 100) : 0;
                        ?>
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                            <td class="p-4">
                                <div class="font-medium text-gray-900 dark:text-white"><?php echo $cycle['name']; ?></div>
                                <div class="text-xs text-gray-500 dark:text-gray-400">Created by <?php echo $cycle['created_by_name']; ?></div>
                            </td>
                            <td class="p-4">
                                <div class="text-sm text-gray-900 dark:text-white"><?php echo formatDate($cycle['start_date']); ?></div>
                                <div class="text-xs text-gray-500 dark:text-gray-400">to <?php echo formatDate($cycle['end_date']); ?></div>
                            </td>
                            <td class="p-4">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?php echo getStatusBadgeClass($cycle['status']); ?>">
                                    <?php echo ucfirst($cycle['status']); ?>
                                </span>
                            </td>
                            <td class="p-4">
                                <div class="flex items-center gap-3">
                                    <div class="flex-1 w-24">
                                        <div class="w-full h-2 bg-gray-100 rounded-full dark:bg-gray-700">
                                            <div class="h-2 rounded-full bg-brand-500" style="width: <?php echo $progress; ?>%"></div>
                                        </div>
                                    </div>
                                    <span class="text-sm text-gray-600 dark:text-gray-400"><?php echo $cycle['completed_count']; ?>/<?php echo $cycle['review_count']; ?></span>
                                </div>
                            </td>
                            <td class="p-4 text-sm">
                                <?php if ($cycle['self_review_deadline']): ?>
                                <div class="text-gray-600 dark:text-gray-400">Self: <?php echo formatDate($cycle['self_review_deadline'], 'M d'); ?></div>
                                <?php endif; ?>
                                <?php if ($cycle['manager_review_deadline']): ?>
                                <div class="text-gray-600 dark:text-gray-400">Manager: <?php echo formatDate($cycle['manager_review_deadline'], 'M d'); ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="p-4 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="cycle_detail.php?id=<?php echo $cycle['id']; ?>" class="p-2 rounded-lg text-gray-500 hover:text-brand-600 hover:bg-brand-50 dark:hover:bg-brand-500/10" title="View">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                        </svg>
                                    </a>
                                    <?php if ($cycle['status'] === 'draft'): ?>
                                    <button onclick="activateCycle(<?php echo $cycle['id']; ?>)" class="px-3 py-1.5 rounded-lg bg-success-500 text-white text-xs font-medium hover:bg-success-600">
                                        Activate
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<script>
function activateCycle(id) {
    if (confirm('Are you sure you want to activate this review cycle? Notifications will be sent to all assigned employees.')) {
        fetch('../api/activate_cycle.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ cycle_id: id })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Error: ' + data.message);
            }
        });
    }
}
</script>

<?php require_once '../includes/footer.php'; ?>