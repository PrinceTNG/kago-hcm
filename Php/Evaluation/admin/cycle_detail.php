<?php
$pageTitle = 'Review Cycle Details';
$currentPage = 'reviews';

require_once '../config/database.php';
require_once '../includes/header.php';
require_once '../config/use_employees_data.php';

$db = Database::getInstance();
$useEmployees = useEmployeesTable($db);

$cycle_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($cycle_id < 1) {
    header('Location: review_cycles.php');
    exit;
}

// Load cycle
if ($useEmployees) {
    $cycleResult = $db->query("
        SELECT rc.*, 
               e.full_name as created_by_name,
               (SELECT COUNT(*) FROM performance_reviews WHERE cycle_id = rc.id) as review_count,
               (SELECT COUNT(*) FROM performance_reviews WHERE cycle_id = rc.id AND status = 'finalized') as completed_count
        FROM review_cycles rc
        LEFT JOIN employees e ON rc.created_by = e.employee_id
        WHERE rc.id = $cycle_id
    ");
} else {
    $cycleResult = $db->query("
        SELECT rc.*, 
               CONCAT(u.first_name, ' ', u.last_name) as created_by_name,
               (SELECT COUNT(*) FROM performance_reviews WHERE cycle_id = rc.id) as review_count,
               (SELECT COUNT(*) FROM performance_reviews WHERE cycle_id = rc.id AND status = 'finalized') as completed_count
        FROM review_cycles rc
        LEFT JOIN users u ON rc.created_by = u.id
        WHERE rc.id = $cycle_id
    ");
}
$cycle = $cycleResult && $cycleResult->num_rows > 0 ? $cycleResult->fetch_assoc() : null;

if (!$cycle) {
    header('Location: review_cycles.php?error=notfound');
    exit;
}

$progress = $cycle['review_count'] > 0 ? round(($cycle['completed_count'] / $cycle['review_count']) * 100) : 0;

// Load reviews in this cycle
if ($useEmployees) {
    $reviewsResult = $db->query("
        SELECT pr.*, 
               e.full_name as employee_name,
               e.position,
               kt.name as template_name,
               r.full_name as reviewer_name
        FROM performance_reviews pr
        JOIN employees e ON pr.employee_id = e.employee_id
        JOIN kpi_templates kt ON pr.template_id = kt.id
        LEFT JOIN employees r ON pr.reviewer_id = r.employee_id
        WHERE pr.cycle_id = $cycle_id
        ORDER BY pr.review_type, e.full_name
    ");
} else {
    $reviewsResult = $db->query("
        SELECT pr.*, 
               CONCAT(u.first_name, ' ', u.last_name) as employee_name,
               u.position,
               kt.name as template_name,
               CONCAT(r.first_name, ' ', r.last_name) as reviewer_name
        FROM performance_reviews pr
        JOIN users u ON pr.employee_id = u.id
        JOIN kpi_templates kt ON pr.template_id = kt.id
        LEFT JOIN users r ON pr.reviewer_id = r.id
        WHERE pr.cycle_id = $cycle_id
        ORDER BY pr.review_type, u.first_name, u.last_name
    ");
}
$reviews = [];
if ($reviewsResult) {
    while ($row = $reviewsResult->fetch_assoc()) {
        $reviews[] = $row;
    }
}

require_once '../includes/sidebar_admin.php';
?>
        <!-- Page header with page-specific actions -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <a href="review_cycles.php" class="inline-flex items-center gap-2 text-sm font-medium text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white w-fit">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                Back to Review Cycles
            </a>
            <a href="create_review_cycle.php" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-brand-500 text-sm font-medium text-white hover:bg-brand-600 transition shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                New Review Cycle
            </a>
        </div>

        <div class="max-w-4xl mx-auto">
            <!-- Cycle info -->
            <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700 mb-6">
                <div class="flex items-start justify-between gap-4 mb-6">
                    <div>
                        <h2 class="text-xl font-semibold text-gray-900 dark:text-white"><?php echo htmlspecialchars($cycle['name']); ?></h2>
                        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Created by <?php echo htmlspecialchars($cycle['created_by_name'] ?? 'N/A'); ?></p>
                    </div>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium <?php echo getStatusBadgeClass($cycle['status']); ?>">
                        <?php echo htmlspecialchars(ucfirst($cycle['status'])); ?>
                    </span>
                </div>

                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
                    <div>
                        <span class="block text-xs text-gray-500 dark:text-gray-400">Period</span>
                        <span class="text-sm font-medium text-gray-900 dark:text-white"><?php echo formatDate($cycle['start_date']); ?> – <?php echo formatDate($cycle['end_date']); ?></span>
                    </div>
                    <?php if ($cycle['self_review_deadline']): ?>
                    <div>
                        <span class="block text-xs text-gray-500 dark:text-gray-400">Self-Review Deadline</span>
                        <span class="text-sm font-medium text-gray-900 dark:text-white"><?php echo formatDate($cycle['self_review_deadline']); ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if ($cycle['manager_review_deadline']): ?>
                    <div>
                        <span class="block text-xs text-gray-500 dark:text-gray-400">Manager Deadline</span>
                        <span class="text-sm font-medium text-gray-900 dark:text-white"><?php echo formatDate($cycle['manager_review_deadline']); ?></span>
                    </div>
                    <?php endif; ?>
                    <div>
                        <span class="block text-xs text-gray-500 dark:text-gray-400">Progress</span>
                        <span class="text-sm font-medium text-gray-900 dark:text-white"><?php echo $cycle['completed_count']; ?> / <?php echo $cycle['review_count']; ?> finalized</span>
                    </div>
                </div>

                <div class="h-2 rounded-full bg-gray-100 dark:bg-gray-700">
                    <div class="h-full rounded-full bg-brand-500 transition-all" style="width: <?php echo min(100, $progress); ?>%"></div>
                </div>
            </div>

            <!-- Reviews in this cycle -->
            <div class="bg-white rounded-2xl border border-gray-100 dark:bg-gray-800 dark:border-gray-700 overflow-hidden">
                <div class="p-4 border-b border-gray-100 dark:border-gray-700 flex items-center justify-between">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Reviews in this cycle</h3>
                    <a href="reviews.php?cycle=<?php echo (int)$cycle_id; ?>" class="text-sm font-medium text-brand-600 hover:text-brand-700 dark:text-brand-400">View all in Performance Reviews →</a>
                </div>
                <div class="overflow-x-auto">
                    <?php if (!empty($reviews)): ?>
                    <table class="w-full">
                        <thead>
                            <tr class="border-b border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-700/50">
                                <th class="text-left p-4 text-xs font-medium text-gray-500 uppercase tracking-wider">Employee</th>
                                <th class="text-left p-4 text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
                                <th class="text-left p-4 text-xs font-medium text-gray-500 uppercase tracking-wider">Reviewer</th>
                                <th class="text-left p-4 text-xs font-medium text-gray-500 uppercase tracking-wider">Template</th>
                                <th class="text-left p-4 text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                <th class="text-right p-4 text-xs font-medium text-gray-500 uppercase tracking-wider">Score</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            <?php foreach ($reviews as $r): ?>
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                <td class="p-4">
                                    <span class="font-medium text-gray-900 dark:text-white"><?php echo htmlspecialchars($r['employee_name']); ?></span>
                                    <?php if ($r['position']): ?><br><span class="text-xs text-gray-500 dark:text-gray-400"><?php echo htmlspecialchars($r['position']); ?></span><?php endif; ?>
                                </td>
                                <td class="p-4 text-sm text-gray-600 dark:text-gray-400 capitalize"><?php echo htmlspecialchars(str_replace('_', ' ', $r['review_type'])); ?></td>
                                <td class="p-4 text-sm text-gray-600 dark:text-gray-400"><?php echo htmlspecialchars($r['reviewer_name'] ?? '—'); ?></td>
                                <td class="p-4 text-sm text-gray-600 dark:text-gray-400"><?php echo htmlspecialchars($r['template_name']); ?></td>
                                <td class="p-4">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?php echo getStatusBadgeClass($r['status']); ?>">
                                        <?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $r['status']))); ?>
                                    </span>
                                </td>
                                <td class="p-4 text-right">
                                    <?php if ($r['overall_score'] !== null): ?>
                                    <span class="font-medium text-gray-900 dark:text-white"><?php echo number_format((float)$r['overall_score'], 1); ?></span>
                                    <?php else: ?>
                                    <span class="text-gray-400">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php else: ?>
                    <div class="p-12 text-center text-gray-500 dark:text-gray-400">
                        <p>No reviews have been created for this cycle yet.</p>
                        <p class="text-sm mt-2">Create a new cycle with "Auto-assign reviews" or assign reviews from the Performance Reviews page.</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="mt-6">
                <a href="review_cycles.php" class="inline-flex items-center gap-2 text-sm font-medium text-brand-600 hover:text-brand-700 dark:text-brand-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                    </svg>
                    Back to Review Cycles
                </a>
            </div>
        </div>
    </main>
</div>

<?php if ($cycle['status'] === 'draft'): ?>
<script>
function activateCycle(id) {
    if (confirm('Are you sure you want to activate this review cycle? Notifications will be sent to all assigned employees.')) {
        fetch('../api/activate_cycle.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ cycle_id: id })
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.success) {
                location.reload();
            } else {
                alert('Error: ' + (data.message || 'Could not activate'));
            }
        })
        .catch(function() { alert('Network error'); });
    }
}
</script>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>
