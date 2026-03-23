<?php
$pageTitle = 'Goal Approvals';
$currentPage = 'goal_approval';

require_once '../config/database.php';
require_once '../includes/header.php';
require_once '../config/use_employees_data.php';

$db = Database::getInstance();
$useEmployees = useEmployeesTable($db);

// Get pending goals (user_id = employee_id when using employees table)
if ($useEmployees) {
    $pendingGoals = $db->query("
        SELECT g.*, 
               e.full_name as employee_name,
               e.position, NULL as profile_image,
               d.name as department_name
        FROM employee_goals g
        JOIN employees e ON g.user_id = e.employee_id
        LEFT JOIN kpi_departments d ON (d.name = e.department OR d.code = e.department)
        WHERE g.status = 'pending_approval'
        ORDER BY g.created_at DESC
    ");
} else {
    $pendingGoals = $db->query("
        SELECT g.*, 
               CONCAT(u.first_name, ' ', u.last_name) as employee_name,
               u.position, u.profile_image,
               d.name as department_name
        FROM employee_goals g
        JOIN users u ON g.user_id = u.id
        LEFT JOIN kpi_departments d ON u.department_id = d.id
        WHERE g.status = 'pending_approval'
        ORDER BY g.created_at DESC
    ");
}
if (!$pendingGoals) {
    $pendingGoals = $db->query("SELECT NULL as id LIMIT 0");
}

require_once '../includes/sidebar_admin.php';
?>
        <!-- Page header with page-specific action -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <h1 class="text-xl font-bold text-gray-900 dark:text-white">Goal Approvals</h1>
            <a href="dashboard.php" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg border border-gray-200 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50 dark:bg-gray-800 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700 transition shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
                Dashboard
            </a>
        </div>

        <?php if ($pendingGoals->num_rows > 0): ?>
        <div class="space-y-4">
            <?php while ($goal = $pendingGoals->fetch_assoc()): ?>
            <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700" x-data="{ expanded: false }">
                <div class="flex items-start justify-between">
                    <div class="flex items-start gap-4">
                        <div class="w-12 h-12 rounded-full bg-brand-100 dark:bg-brand-500/20 flex items-center justify-center text-brand-600 dark:text-brand-400 font-medium">
                            <?php echo getInitials(explode(' ', $goal['employee_name'])[0], explode(' ', $goal['employee_name'])[1] ?? ''); ?>
                        </div>
                        <div>
                            <h3 class="font-semibold text-gray-900 dark:text-white"><?php echo $goal['title']; ?></h3>
                            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                                <?php echo $goal['employee_name']; ?> • <?php echo $goal['department_name'] ?? 'No Department'; ?>
                            </p>
                            <div class="flex items-center gap-3 mt-2">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300 capitalize">
                                    <?php echo $goal['category']; ?>
                                </span>
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium 
                                    <?php 
                                    switch($goal['priority']) {
                                        case 'critical': echo 'bg-error-100 text-error-700 dark:bg-error-500/20 dark:text-error-400'; break;
                                        case 'high': echo 'bg-warning-100 text-warning-700 dark:bg-warning-500/20 dark:text-warning-400'; break;
                                        default: echo 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-400';
                                    }
                                    ?> capitalize">
                                    <?php echo $goal['priority']; ?> priority
                                </span>
                                <?php if ($goal['due_date']): ?>
                                <span class="text-xs text-gray-500 dark:text-gray-400">Due: <?php echo formatDate($goal['due_date']); ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <button @click="expanded = !expanded" class="p-2 rounded-lg text-gray-400 hover:text-gray-600 hover:bg-gray-100 dark:hover:bg-gray-700">
                            <svg :class="expanded ? 'rotate-180' : ''" class="w-5 h-5 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- Expanded details -->
                <div x-show="expanded" x-collapse class="mt-4 pt-4 border-t border-gray-100 dark:border-gray-700">
                    <?php if ($goal['description']): ?>
                    <div class="mb-4">
                        <h4 class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Description</h4>
                        <p class="text-sm text-gray-600 dark:text-gray-400"><?php echo nl2br(htmlspecialchars($goal['description'])); ?></p>
                    </div>
                    <?php endif; ?>

                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-4">
                        <?php if ($goal['target_value']): ?>
                        <div>
                            <span class="block text-xs text-gray-500 dark:text-gray-400">Target</span>
                            <span class="text-sm font-medium text-gray-900 dark:text-white"><?php echo $goal['target_value']; ?> <?php echo $goal['unit']; ?></span>
                        </div>
                        <?php endif; ?>
                        <?php if ($goal['weight']): ?>
                        <div>
                            <span class="block text-xs text-gray-500 dark:text-gray-400">Weight</span>
                            <span class="text-sm font-medium text-gray-900 dark:text-white"><?php echo $goal['weight']; ?>%</span>
                        </div>
                        <?php endif; ?>
                        <div>
                            <span class="block text-xs text-gray-500 dark:text-gray-400">Submitted</span>
                            <span class="text-sm font-medium text-gray-900 dark:text-white"><?php echo formatDate($goal['created_at']); ?></span>
                        </div>
                    </div>

                    <div class="flex items-center gap-3">
                        <button onclick="approveGoal(<?php echo $goal['id']; ?>)" 
                                class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-success-500 text-white text-sm font-medium hover:bg-success-600">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                            </svg>
                            Approve
                        </button>
                        <button onclick="rejectGoal(<?php echo $goal['id']; ?>)" 
                                class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-error-200 text-error-600 text-sm font-medium hover:bg-error-50 dark:border-error-800 dark:hover:bg-error-900/20">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                            Request Changes
                        </button>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
        <?php else: ?>
        <div class="bg-white rounded-2xl p-12 border border-gray-100 dark:bg-gray-800 dark:border-gray-700 text-center">
            <div class="w-16 h-16 rounded-full bg-success-100 dark:bg-success-500/20 flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8 text-success-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
            </div>
            <h3 class="text-lg font-medium text-gray-900 dark:text-white">All Caught Up!</h3>
            <p class="text-gray-500 dark:text-gray-400 mt-2">No goals pending approval at this time.</p>
        </div>
        <?php endif; ?>
    </main>
</div>

<script>
function approveGoal(goalId) {
    if (confirm('Approve this goal?')) {
        fetch('../api/approve_goal.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ goal_id: goalId, action: 'approve' })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(function() { alert('Network error. Please try again.'); });
    }
}

function rejectGoal(goalId) {
    const reason = prompt('Please provide feedback for the employee (optional):');
    if (reason !== null) {
        fetch('../api/approve_goal.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ goal_id: goalId, action: 'reject', reason: reason || '' })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(function() { alert('Network error. Please try again.'); });
    }
}
</script>

<?php require_once '../includes/footer.php'; ?>