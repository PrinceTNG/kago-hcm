<?php
$pageTitle = 'Performance Reviews';
$currentPage = 'reviews';

require_once '../config/database.php';
require_once '../includes/header.php';

$db = Database::getInstance();

// Filters
$statusFilter = $_GET['status'] ?? '';
$departmentFilter = $_GET['department'] ?? '';
$cycleFilter = $_GET['cycle'] ?? '';

// Build query
$whereClause = "1=1";
if ($statusFilter) $whereClause .= " AND pr.status = '" . $db->escape($statusFilter) . "'";
if ($departmentFilter) $whereClause .= " AND u.department_id = " . intval($departmentFilter);
if ($cycleFilter) $whereClause .= " AND pr.cycle_id = " . intval($cycleFilter);

// Get reviews
$reviewsResult = $db->query("
    SELECT pr.*, 
           CONCAT(u.first_name, ' ', u.last_name) as employee_name,
           u.position, u.profile_image, u.department_id,
           d.name as department_name,
           rc.name as cycle_name,
           kt.name as template_name,
           CONCAT(r.first_name, ' ', r.last_name) as reviewer_name
    FROM performance_reviews pr
    JOIN users u ON pr.employee_id = u.id
    LEFT JOIN kpi_departments d ON u.department_id = d.id
    JOIN review_cycles rc ON pr.cycle_id = rc.id
    JOIN kpi_templates kt ON pr.template_id = kt.id
    LEFT JOIN users r ON pr.reviewer_id = r.id
    WHERE $whereClause
    ORDER BY pr.updated_at DESC
    LIMIT 50
");

// Get filter options
$departments = $db->query("SELECT id, name FROM kpi_departments ORDER BY name");
$cycles = $db->query("SELECT id, name FROM review_cycles ORDER BY start_date DESC");

// Stats
$statsResult = $db->query("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'not_started' THEN 1 ELSE 0 END) as not_started,
        SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
        SUM(CASE WHEN status = 'submitted' THEN 1 ELSE 0 END) as submitted,
        SUM(CASE WHEN status = 'finalized' THEN 1 ELSE 0 END) as finalized
    FROM performance_reviews
");
$stats = $statsResult->fetch_assoc();

require_once '../includes/sidebar_admin.php';
?>
        <!-- Page header with page-specific action -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <h1 class="text-xl font-bold text-gray-900 dark:text-white">Performance Reviews</h1>
            <a href="create_review_cycle.php" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-brand-500 text-sm font-medium text-white hover:bg-brand-600 transition shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                New Review Cycle
            </a>
        </div>

        <!-- Stats -->
        <div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-6">
            <div class="bg-white rounded-xl p-4 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                <div class="text-2xl font-bold text-gray-900 dark:text-white"><?php echo $stats['total']; ?></div>
                <div class="text-sm text-gray-500">Total</div>
            </div>
            <div class="bg-white rounded-xl p-4 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                <div class="text-2xl font-bold text-gray-400"><?php echo $stats['not_started']; ?></div>
                <div class="text-sm text-gray-500">Not Started</div>
            </div>
            <div class="bg-white rounded-xl p-4 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                <div class="text-2xl font-bold text-brand-500"><?php echo $stats['in_progress']; ?></div>
                <div class="text-sm text-gray-500">In Progress</div>
            </div>
            <div class="bg-white rounded-xl p-4 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                <div class="text-2xl font-bold text-warning-500"><?php echo $stats['submitted']; ?></div>
                <div class="text-sm text-gray-500">Pending Review</div>
            </div>
            <div class="bg-white rounded-xl p-4 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                <div class="text-2xl font-bold text-success-500"><?php echo $stats['finalized']; ?></div>
                <div class="text-sm text-gray-500">Completed</div>
            </div>
        </div>

        <!-- Filters -->
        <div class="bg-white rounded-2xl p-4 border border-gray-100 dark:bg-gray-800 dark:border-gray-700 mb-6">
            <form method="GET" class="flex flex-wrap items-center gap-4">
                <select name="status" class="text-sm border border-gray-200 rounded-lg px-3 py-2 bg-white dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                    <option value="">All Statuses</option>
                    <option value="not_started" <?php echo $statusFilter === 'not_started' ? 'selected' : ''; ?>>Not Started</option>
                    <option value="in_progress" <?php echo $statusFilter === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                    <option value="submitted" <?php echo $statusFilter === 'submitted' ? 'selected' : ''; ?>>Submitted</option>
                    <option value="finalized" <?php echo $statusFilter === 'finalized' ? 'selected' : ''; ?>>Finalized</option>
                </select>
                
                <select name="department" class="text-sm border border-gray-200 rounded-lg px-3 py-2 bg-white dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                    <option value="">All Departments</option>
                    <?php while ($dept = $departments->fetch_assoc()): ?>
                    <option value="<?php echo $dept['id']; ?>" <?php echo $departmentFilter == $dept['id'] ? 'selected' : ''; ?>>
                        <?php echo $dept['name']; ?>
                    </option>
                    <?php endwhile; ?>
                </select>
                
                <select name="cycle" class="text-sm border border-gray-200 rounded-lg px-3 py-2 bg-white dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                    <option value="">All Cycles</option>
                    <?php while ($cycle = $cycles->fetch_assoc()): ?>
                    <option value="<?php echo $cycle['id']; ?>" <?php echo $cycleFilter == $cycle['id'] ? 'selected' : ''; ?>>
                        <?php echo $cycle['name']; ?>
                    </option>
                    <?php endwhile; ?>
                </select>
                
                <button type="submit" class="px-4 py-2 rounded-lg bg-brand-500 text-white text-sm font-medium hover:bg-brand-600">
                    Apply Filters
                </button>
                
                <?php if ($statusFilter || $departmentFilter || $cycleFilter): ?>
                <a href="reviews.php" class="text-sm text-gray-500 hover:text-gray-700 dark:text-gray-400">Clear</a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Reviews Table -->
        <div class="bg-white rounded-2xl border border-gray-100 dark:bg-gray-800 dark:border-gray-700 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-700/50">
                            <th class="text-left p-4 text-xs font-medium text-gray-500 uppercase tracking-wider">Employee</th>
                            <th class="text-left p-4 text-xs font-medium text-gray-500 uppercase tracking-wider">Cycle</th>
                            <th class="text-left p-4 text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
                            <th class="text-left p-4 text-xs font-medium text-gray-500 uppercase tracking-wider">Score</th>
                            <th class="text-left p-4 text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="text-left p-4 text-xs font-medium text-gray-500 uppercase tracking-wider">Updated</th>
                            <th class="text-right p-4 text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        <?php while ($review = $reviewsResult->fetch_assoc()): ?>
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                            <td class="p-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-full bg-brand-100 dark:bg-brand-500/20 flex items-center justify-center text-brand-600 dark:text-brand-400 font-medium">
                                        <?php echo getInitials(explode(' ', $review['employee_name'])[0], explode(' ', $review['employee_name'])[1] ?? ''); ?>
                                    </div>
                                    <div>
                                        <div class="font-medium text-gray-900 dark:text-white"><?php echo $review['employee_name']; ?></div>
                                        <div class="text-xs text-gray-500 dark:text-gray-400"><?php echo $review['department_name'] ?? 'No Dept'; ?></div>
                                    </div>
                                </div>
                            </td>
                            <td class="p-4">
                                <div class="text-sm text-gray-900 dark:text-white"><?php echo $review['cycle_name']; ?></div>
                                <div class="text-xs text-gray-500 dark:text-gray-400"><?php echo $review['template_name']; ?></div>
                            </td>
                            <td class="p-4">
                                <span class="capitalize text-sm text-gray-700 dark:text-gray-300"><?php echo $review['review_type']; ?></span>
                            </td>
                            <td class="p-4">
                                <?php if ($review['overall_score']): ?>
                                <div class="flex items-center gap-2">
                                    <span class="text-lg font-bold text-gray-900 dark:text-white"><?php echo round($review['overall_score'], 1); ?></span>
                                    <div class="flex">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <svg class="w-4 h-4 <?php echo $i <= round($review['overall_score']) ? 'text-yellow-400' : 'text-gray-200 dark:text-gray-600'; ?>" fill="currentColor" viewBox="0 0 20 20">
                                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"></path>
                                        </svg>
                                        <?php endfor; ?>
                                    </div>
                                </div>
                                <?php else: ?>
                                <span class="text-gray-400">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="p-4">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?php echo getStatusBadgeClass($review['status']); ?>">
                                    <?php echo ucfirst(str_replace('_', ' ', $review['status'])); ?>
                                </span>
                            </td>
                            <td class="p-4 text-sm text-gray-500 dark:text-gray-400">
                                <?php echo formatDate($review['updated_at'], 'M d, Y'); ?>
                            </td>
                            <td class="p-4 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="review_detail.php?id=<?php echo $review['id']; ?>" 
                                       class="p-2 rounded-lg text-gray-500 hover:text-brand-600 hover:bg-brand-50 dark:hover:bg-brand-500/10" 
                                       title="View">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                        </svg>
                                    </a>
                                    <?php if ($review['status'] === 'submitted'): ?>
                                    <a href="conduct_review.php?id=<?php echo $review['id']; ?>" 
                                       class="px-3 py-1.5 rounded-lg bg-brand-500 text-white text-xs font-medium hover:bg-brand-600">
                                        Review
                                    </a>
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

<?php require_once '../includes/footer.php'; ?>