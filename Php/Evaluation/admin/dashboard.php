<?php
$pageTitle = 'Admin Dashboard';
$currentPage = 'dashboard';

require_once '../config/database.php';
require_once '../includes/header.php';
require_once '../config/use_employees_data.php';

$db = Database::getInstance();

// Get dashboard statistics
$stats = [];

// Total employees (from HumanCapital employees or users)
if (useEmployeesTable($db)) {
    $result = $db->query("SELECT COUNT(*) as count FROM employees WHERE status = 'active'");
} else {
    $result = $db->query("SELECT COUNT(*) as count FROM users WHERE status = 'active'");
}
$stats['total_employees'] = $result ? $result->fetch_assoc()['count'] : 0;

// Active review cycles
$result = $db->query("SELECT COUNT(*) as count FROM review_cycles WHERE status = 'active'");
$stats['active_cycles'] = $result->fetch_assoc()['count'];

// Pending reviews
$result = $db->query("SELECT COUNT(*) as count FROM performance_reviews WHERE status IN ('not_started', 'in_progress')");
$stats['pending_reviews'] = $result->fetch_assoc()['count'];

// Completed reviews
$result = $db->query("SELECT COUNT(*) as count FROM performance_reviews WHERE status = 'finalized'");
$stats['completed_reviews'] = $result->fetch_assoc()['count'];

// Average performance score
$result = $db->query("SELECT AVG(overall_score) as avg_score FROM performance_reviews WHERE status = 'finalized' AND overall_score IS NOT NULL");
$stats['avg_score'] = round($result->fetch_assoc()['avg_score'] ?? 0, 1);

// Goals statistics
$result = $db->query("SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
    SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
    AVG(progress_percentage) as avg_progress
    FROM employee_goals WHERE status != 'cancelled'");
$goalStats = $result->fetch_assoc();

// Recent reviews (employee_id/reviewer_id = employees.employee_id when using HumanCapital)
if (useEmployeesTable($db)) {
    $recentReviews = $db->query("
        SELECT pr.*, e.full_name as employee_name, r.full_name as reviewer_name, e.position, NULL as profile_image
        FROM performance_reviews pr
        LEFT JOIN employees e ON pr.employee_id = e.employee_id
        LEFT JOIN employees r ON pr.reviewer_id = r.employee_id
        ORDER BY pr.updated_at DESC
        LIMIT 5
    ");
    $deptPerformance = $db->query("
        SELECT d.name as department, 
               COUNT(DISTINCT e.employee_id) as employees,
               AVG(pr.overall_score) as avg_score,
               COUNT(pr.id) as reviews
        FROM kpi_departments d
        LEFT JOIN employees e ON (e.department = d.name OR e.department = d.code) AND e.status = 'active'
        LEFT JOIN performance_reviews pr ON pr.employee_id = e.employee_id AND pr.status = 'finalized'
        GROUP BY d.id, d.name
        ORDER BY avg_score DESC
    ");
    $pendingGoals = $db->query("
        SELECT g.*, e.full_name as employee_name, e.position
        FROM employee_goals g
        LEFT JOIN employees e ON g.user_id = e.employee_id
        WHERE g.status = 'pending_approval'
        ORDER BY g.created_at DESC
        LIMIT 5
    ");
} else {
    $recentReviews = $db->query("
        SELECT pr.*, CONCAT(e.first_name, ' ', e.last_name) as employee_name, CONCAT(r.first_name, ' ', r.last_name) as reviewer_name, e.position, e.profile_image
        FROM performance_reviews pr
        JOIN users e ON pr.employee_id = e.id
        JOIN users r ON pr.reviewer_id = r.id
        ORDER BY pr.updated_at DESC
        LIMIT 5
    ");
    $deptPerformance = $db->query("
        SELECT d.name as department, COUNT(DISTINCT u.id) as employees, AVG(pr.overall_score) as avg_score, COUNT(pr.id) as reviews
        FROM kpi_departments d
        LEFT JOIN users u ON u.department_id = d.id AND u.status = 'active'
        LEFT JOIN performance_reviews pr ON pr.employee_id = u.id AND pr.status = 'finalized'
        GROUP BY d.id, d.name
        ORDER BY avg_score DESC
    ");
    $pendingGoals = $db->query("
        SELECT g.*, CONCAT(u.first_name, ' ', u.last_name) as employee_name, u.position
        FROM employee_goals g
        JOIN users u ON g.user_id = u.id
        WHERE g.status = 'pending_approval'
        ORDER BY g.created_at DESC
        LIMIT 5
    ");
}

// Performance distribution for chart
$performanceDistribution = $db->query("
    SELECT 
        CASE 
            WHEN overall_score >= 4.5 THEN 'Outstanding'
            WHEN overall_score >= 3.5 THEN 'Exceeds'
            WHEN overall_score >= 2.5 THEN 'Meets'
            WHEN overall_score >= 1.5 THEN 'Developing'
            ELSE 'Needs Improvement'
        END as rating_label,
        COUNT(*) as count
    FROM performance_reviews 
    WHERE status = 'finalized' AND overall_score IS NOT NULL
    GROUP BY rating_label
    ORDER BY overall_score DESC
");

$distributionData = [];
while ($row = $performanceDistribution->fetch_assoc()) {
    $distributionData[$row['rating_label']] = $row['count'];
}

require_once '../includes/sidebar_admin.php';
?>
        <!-- Page Header -->
        <div class="mb-8">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Performance Dashboard</h1>
                    <p class="text-gray-500 dark:text-gray-400 mt-1">Overview of your organization's performance metrics</p>
                </div>
                <div class="flex items-center gap-3">
                    <button class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg border border-gray-200 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50 dark:bg-gray-800 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                        </svg>
                        Export Report
                    </button>
                    <a href="create_review_cycle.php" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-brand-500 text-sm font-medium text-white hover:bg-brand-600 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                        </svg>
                        New Review Cycle
                    </a>
                </div>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <!-- Total Employees -->
            <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700 card-hover">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-12 h-12 rounded-xl bg-brand-50 dark:bg-brand-500/10 flex items-center justify-center">
                        <svg class="w-6 h-6 text-brand-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                        </svg>
                    </div>
                    <span class="inline-flex items-center gap-1 text-sm font-medium text-success-600">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 10l7-7m0 0l7 7m-7-7v18"></path>
                        </svg>
                        12%
                    </span>
                </div>
                <h3 class="text-3xl font-bold text-gray-900 dark:text-white"><?php echo number_format($stats['total_employees']); ?></h3>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Total Employees</p>
            </div>

            <!-- Active Cycles -->
            <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700 card-hover">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-12 h-12 rounded-xl bg-success-50 dark:bg-success-500/10 flex items-center justify-center">
                        <svg class="w-6 h-6 text-success-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                        </svg>
                    </div>
                    <span class="px-2 py-1 text-xs font-medium rounded-full bg-success-100 text-success-700 dark:bg-success-500/20 dark:text-success-400">
                        Active
                    </span>
                </div>
                <h3 class="text-3xl font-bold text-gray-900 dark:text-white"><?php echo $stats['active_cycles']; ?></h3>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Active Review Cycles</p>
            </div>

            <!-- Pending Reviews -->
            <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700 card-hover">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-12 h-12 rounded-xl bg-warning-50 dark:bg-warning-500/10 flex items-center justify-center">
                        <svg class="w-6 h-6 text-warning-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <span class="px-2 py-1 text-xs font-medium rounded-full bg-warning-100 text-warning-700 dark:bg-warning-500/20 dark:text-warning-400">
                        Pending
                    </span>
                </div>
                <h3 class="text-3xl font-bold text-gray-900 dark:text-white"><?php echo number_format($stats['pending_reviews']); ?></h3>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Pending Reviews</p>
            </div>

            <!-- Average Score -->
            <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700 card-hover">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-12 h-12 rounded-xl bg-purple-50 dark:bg-purple-500/10 flex items-center justify-center">
                        <svg class="w-6 h-6 text-purple-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"></path>
                        </svg>
                    </div>
                    <div class="flex items-center gap-1">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                        <svg class="w-4 h-4 <?php echo $i <= round($stats['avg_score']) ? 'text-yellow-400' : 'text-gray-200 dark:text-gray-600'; ?>" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"></path>
                        </svg>
                        <?php endfor; ?>
                    </div>
                </div>
                <h3 class="text-3xl font-bold text-gray-900 dark:text-white"><?php echo $stats['avg_score']; ?><span class="text-lg text-gray-400">/5</span></h3>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Average Performance Score</p>
            </div>
        </div>

        <!-- Charts Row -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
            <!-- Performance Distribution Chart -->
            <div class="lg:col-span-2 bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Performance Distribution</h3>
                    <select class="text-sm border border-gray-200 rounded-lg px-3 py-1.5 bg-white dark:bg-gray-700 dark:border-gray-600 dark:text-gray-300">
                        <option>This Quarter</option>
                        <option>Last Quarter</option>
                        <option>This Year</option>
                    </select>
                </div>
                <div id="performanceDistributionChart" class="h-72"></div>
            </div>

            <!-- Goal Progress -->
            <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-6">Goal Progress</h3>
                <div id="goalProgressChart" class="h-72"></div>
                <div class="mt-4 space-y-3">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <div class="w-3 h-3 rounded-full bg-success-500"></div>
                            <span class="text-sm text-gray-600 dark:text-gray-400">Completed</span>
                        </div>
                        <span class="text-sm font-medium text-gray-900 dark:text-white"><?php echo $goalStats['completed'] ?? 0; ?></span>
                    </div>
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <div class="w-3 h-3 rounded-full bg-brand-500"></div>
                            <span class="text-sm text-gray-600 dark:text-gray-400">In Progress</span>
                        </div>
                        <span class="text-sm font-medium text-gray-900 dark:text-white"><?php echo $goalStats['in_progress'] ?? 0; ?></span>
                    </div>
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <div class="w-3 h-3 rounded-full bg-gray-300"></div>
                            <span class="text-sm text-gray-600 dark:text-gray-400">Not Started</span>
                        </div>
                        <span class="text-sm font-medium text-gray-900 dark:text-white"><?php echo ($goalStats['total'] ?? 0) - ($goalStats['completed'] ?? 0) - ($goalStats['in_progress'] ?? 0); ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Department Performance & Recent Reviews -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
            <!-- Department Performance -->
            <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Department Performance</h3>
                    <a href="analytics.php" class="text-sm text-brand-500 hover:text-brand-600 font-medium">View All →</a>
                </div>
                <div class="space-y-4">
                    <?php while ($dept = $deptPerformance->fetch_assoc()): ?>
                    <?php $score = round($dept['avg_score'] ?? 0, 1); ?>
                    <div class="flex items-center gap-4">
                        <div class="flex-1">
                            <div class="flex items-center justify-between mb-1">
                                <span class="text-sm font-medium text-gray-900 dark:text-white"><?php echo $dept['department']; ?></span>
                                <span class="text-sm font-semibold text-gray-900 dark:text-white"><?php echo $score; ?>/5</span>
                            </div>
                            <div class="w-full h-2 bg-gray-100 rounded-full dark:bg-gray-700">
                                <div class="h-2 rounded-full animate-progress <?php echo $score >= 4 ? 'bg-success-500' : ($score >= 3 ? 'bg-brand-500' : ($score >= 2 ? 'bg-warning-500' : 'bg-error-500')); ?>" 
                                     style="width: <?php echo ($score / 5) * 100; ?>%"></div>
                            </div>
                        </div>
                        <span class="text-xs text-gray-500 dark:text-gray-400 w-20 text-right"><?php echo $dept['employees']; ?> employees</span>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>

            <!-- Recent Reviews -->
            <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Recent Reviews</h3>
                    <a href="reviews.php" class="text-sm text-brand-500 hover:text-brand-600 font-medium">View All →</a>
                </div>
                <div class="space-y-4">
                    <?php while ($review = $recentReviews->fetch_assoc()): ?>
                    <div class="flex items-center gap-4 p-3 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-700/50 transition">
                        <div class="w-10 h-10 rounded-full bg-brand-100 dark:bg-brand-500/20 flex items-center justify-center text-brand-600 dark:text-brand-400 font-medium text-sm">
                            <?php echo getInitials(explode(' ', $review['employee_name'])[0], explode(' ', $review['employee_name'])[1] ?? ''); ?>
                        </div>
                        <div class="flex-1 min-w-0">
                            <h4 class="text-sm font-medium text-gray-900 dark:text-white truncate"><?php echo $review['employee_name']; ?></h4>
                            <p class="text-xs text-gray-500 dark:text-gray-400"><?php echo $review['position']; ?></p>
                        </div>
                        <div class="text-right">
                            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium <?php echo getStatusBadgeClass($review['status']); ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $review['status'])); ?>
                            </span>
                            <?php if ($review['overall_score']): ?>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1"><?php echo round($review['overall_score'], 1); ?>/5</p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>
        </div>

        <!-- Pending Approvals & Quick Actions -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Pending Goal Approvals -->
            <div class="lg:col-span-2 bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Pending Goal Approvals</h3>
                    <a href="goal_approval.php" class="text-sm text-brand-500 hover:text-brand-600 font-medium">View All →</a>
                </div>
                
                <?php if ($pendingGoals->num_rows > 0): ?>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="text-left border-b border-gray-100 dark:border-gray-700">
                                <th class="pb-3 text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Employee</th>
                                <th class="pb-3 text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Goal</th>
                                <th class="pb-3 text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Category</th>
                                <th class="pb-3 text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Due Date</th>
                                <th class="pb-3 text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            <?php while ($goal = $pendingGoals->fetch_assoc()): ?>
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                <td class="py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-8 h-8 rounded-full bg-gray-100 dark:bg-gray-700 flex items-center justify-center text-gray-600 dark:text-gray-300 text-xs font-medium">
                                            <?php echo getInitials(explode(' ', $goal['employee_name'])[0], explode(' ', $goal['employee_name'])[1] ?? ''); ?>
                                        </div>
                                        <span class="text-sm font-medium text-gray-900 dark:text-white"><?php echo $goal['employee_name']; ?></span>
                                    </div>
                                </td>
                                <td class="py-4">
                                    <span class="text-sm text-gray-700 dark:text-gray-300"><?php echo strlen($goal['title']) > 40 ? substr($goal['title'], 0, 40) . '...' : $goal['title']; ?></span>
                                </td>
                                <td class="py-4">
                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300 capitalize">
                                        <?php echo $goal['category']; ?>
                                    </span>
                                </td>
                                <td class="py-4 text-sm text-gray-500 dark:text-gray-400">
                                    <?php echo $goal['due_date'] ? formatDate($goal['due_date']) : '-'; ?>
                                </td>
                                <td class="py-4">
                                    <div class="flex items-center gap-2">
                                        <button onclick="approveGoal(<?php echo $goal['id']; ?>)" class="p-1.5 rounded-lg text-success-600 hover:bg-success-50 dark:hover:bg-success-500/10" title="Approve">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                            </svg>
                                        </button>
                                        <button onclick="rejectGoal(<?php echo $goal['id']; ?>)" class="p-1.5 rounded-lg text-error-600 hover:bg-error-50 dark:hover:bg-error-500/10" title="Reject">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                            </svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="text-center py-8">
                    <div class="w-16 h-16 rounded-full bg-gray-100 dark:bg-gray-700 flex items-center justify-center mx-auto mb-4">
                        <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <h4 class="text-sm font-medium text-gray-900 dark:text-white">All caught up!</h4>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">No pending goal approvals</p>
                </div>
                <?php endif; ?>
            </div>

            <!-- Quick Actions -->
            <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-6">Quick Actions</h3>
                <div class="space-y-3">
                    <a href="create_template.php" class="flex items-center gap-4 p-4 rounded-xl border border-gray-100 hover:border-brand-200 hover:bg-brand-50/50 dark:border-gray-700 dark:hover:border-brand-800 dark:hover:bg-brand-500/5 transition group">
                        <div class="w-10 h-10 rounded-lg bg-brand-100 dark:bg-brand-500/20 flex items-center justify-center">
                            <svg class="w-5 h-5 text-brand-600 dark:text-brand-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                            </svg>
                        </div>
                        <div>
                            <h4 class="text-sm font-medium text-gray-900 dark:text-white group-hover:text-brand-600 dark:group-hover:text-brand-400">Create KPI Template</h4>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Build new evaluation templates</p>
                        </div>
                    </a>

                    <a href="create_review_cycle.php" class="flex items-center gap-4 p-4 rounded-xl border border-gray-100 hover:border-success-200 hover:bg-success-50/50 dark:border-gray-700 dark:hover:border-success-800 dark:hover:bg-success-500/5 transition group">
                        <div class="w-10 h-10 rounded-lg bg-success-100 dark:bg-success-500/20 flex items-center justify-center">
                            <svg class="w-5 h-5 text-success-600 dark:text-success-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                            </svg>
                        </div>
                        <div>
                            <h4 class="text-sm font-medium text-gray-900 dark:text-white group-hover:text-success-600 dark:group-hover:text-success-400">Start Review Cycle</h4>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Launch new review period</p>
                        </div>
                    </a>

                    <a href="employees.php?action=add" class="flex items-center gap-4 p-4 rounded-xl border border-gray-100 hover:border-purple-200 hover:bg-purple-50/50 dark:border-gray-700 dark:hover:border-purple-800 dark:hover:bg-purple-500/5 transition group">
                        <div class="w-10 h-10 rounded-lg bg-purple-100 dark:bg-purple-500/20 flex items-center justify-center">
                            <svg class="w-5 h-5 text-purple-600 dark:text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path>
                            </svg>
                        </div>
                        <div>
                            <h4 class="text-sm font-medium text-gray-900 dark:text-white group-hover:text-purple-600 dark:group-hover:text-purple-400">Add Employee</h4>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Onboard new team members</p>
                        </div>
                    </a>

                    <a href="reports.php" class="flex items-center gap-4 p-4 rounded-xl border border-gray-100 hover:border-warning-200 hover:bg-warning-50/50 dark:border-gray-700 dark:hover:border-warning-800 dark:hover:bg-warning-500/5 transition group">
                        <div class="w-10 h-10 rounded-lg bg-warning-100 dark:bg-warning-500/20 flex items-center justify-center">
                            <svg class="w-5 h-5 text-warning-600 dark:text-warning-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                        </div>
                        <div>
                            <h4 class="text-sm font-medium text-gray-900 dark:text-white group-hover:text-warning-600 dark:group-hover:text-warning-400">Generate Report</h4>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Export performance data</p>
                        </div>
                    </a>
                </div>
            </div>
        </div>
    </main>
</div>

<!-- Charts Initialization -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Performance Distribution Chart
    var performanceOptions = {
        series: [{
            name: 'Employees',
            data: [
                <?php echo $distributionData['Outstanding'] ?? 0; ?>,
                <?php echo $distributionData['Exceeds'] ?? 0; ?>,
                <?php echo $distributionData['Meets'] ?? 0; ?>,
                <?php echo $distributionData['Developing'] ?? 0; ?>,
                <?php echo $distributionData['Needs Improvement'] ?? 0; ?>
            ]
        }],
        chart: {
            type: 'bar',
            height: 280,
            toolbar: { show: false },
            fontFamily: 'Outfit, sans-serif'
        },
        colors: ['#8B5CF6', '#10B981', '#3B82F6', '#F59E0B', '#EF4444'],
        plotOptions: {
            bar: {
                horizontal: false,
                borderRadius: 8,
                columnWidth: '50%',
                distributed: true
            }
        },
        dataLabels: { enabled: false },
        legend: { show: false },
        xaxis: {
            categories: ['Outstanding', 'Exceeds', 'Meets', 'Developing', 'Needs Improvement'],
            labels: {
                style: {
                    colors: '#667085',
                    fontSize: '12px'
                }
            }
        },
        yaxis: {
            labels: {
                style: {
                    colors: '#667085',
                    fontSize: '12px'
                }
            }
        },
        grid: {
            borderColor: '#E4E7EC',
            strokeDashArray: 4
        },
        tooltip: {
            theme: document.documentElement.classList.contains('dark') ? 'dark' : 'light'
        }
    };

    var performanceChart = new ApexCharts(document.querySelector("#performanceDistributionChart"), performanceOptions);
    performanceChart.render();

    // Goal Progress Chart
    var goalOptions = {
        series: [
            <?php echo $goalStats['completed'] ?? 0; ?>,
            <?php echo $goalStats['in_progress'] ?? 0; ?>,
            <?php echo ($goalStats['total'] ?? 0) - ($goalStats['completed'] ?? 0) - ($goalStats['in_progress'] ?? 0); ?>
        ],
        chart: {
            type: 'donut',
            height: 280,
            fontFamily: 'Outfit, sans-serif'
        },
        colors: ['#10B981', '#465FFF', '#D0D5DD'],
        labels: ['Completed', 'In Progress', 'Not Started'],
        legend: { show: false },
        plotOptions: {
            pie: {
                donut: {
                    size: '70%',
                    labels: {
                        show: true,
                        total: {
                            show: true,
                            label: 'Total Goals',
                            fontSize: '14px',
                            fontWeight: 500,
                            color: '#667085',
                            formatter: function(w) {
                                return w.globals.seriesTotals.reduce((a, b) => a + b, 0);
                            }
                        }
                    }
                }
            }
        },
        dataLabels: { enabled: false },
        tooltip: {
            theme: document.documentElement.classList.contains('dark') ? 'dark' : 'light'
        }
    };

    var goalChart = new ApexCharts(document.querySelector("#goalProgressChart"), goalOptions);
    goalChart.render();
});

// Goal approval functions
function approveGoal(goalId) {
    if (confirm('Are you sure you want to approve this goal?')) {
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
        });
    }
}

function rejectGoal(goalId) {
    const reason = prompt('Please provide a reason for rejection:');
    if (reason) {
        fetch('../api/approve_goal.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ goal_id: goalId, action: 'reject', reason: reason })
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