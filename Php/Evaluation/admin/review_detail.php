<?php
$pageTitle = 'Performance Review Details';
$currentPage = 'reviews';

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/header.php';

$db = Database::getInstance();

$reviewId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$reviewId) {
    redirect('reviews.php');
}

$review = $db->query("
    SELECT pr.*,
           CONCAT(u.first_name, ' ', u.last_name) as employee_name,
           u.position, u.profile_image, u.department_id,
           d.name as department_name,
           rc.name as cycle_name,
           rc.start_date as cycle_start,
           rc.end_date as cycle_end,
           kt.name as template_name,
           CONCAT(r.first_name, ' ', r.last_name) as reviewer_name
    FROM performance_reviews pr
    JOIN users u ON pr.employee_id = u.id
    LEFT JOIN kpi_departments d ON u.department_id = d.id
    JOIN review_cycles rc ON pr.cycle_id = rc.id
    JOIN kpi_templates kt ON pr.template_id = kt.id
    LEFT JOIN users r ON pr.reviewer_id = r.id
    WHERE pr.id = $reviewId
")->fetch_assoc();

if (!$review) {
    redirect('reviews.php');
}

$scores = $db->query("
    SELECT rs.*, m.name as metric_name, m.description as metric_description
    FROM review_scores rs
    LEFT JOIN kpi_metrics m ON rs.metric_id = m.id
    WHERE rs.review_id = $reviewId
    ORDER BY rs.category_id, rs.id
");

require_once __DIR__ . '/../includes/sidebar_admin.php';
?>
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div class="flex items-center gap-3">
                <a href="reviews.php" class="p-2 rounded-lg text-gray-500 hover:text-brand-600 hover:bg-brand-50 dark:hover:bg-brand-500/10" title="Back to Performance Reviews">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                </a>
                <h1 class="text-xl font-bold text-gray-900 dark:text-white">Performance Review</h1>
            </div>
            <a href="reviews.php" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-gray-200 dark:border-gray-600 text-sm font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800 transition shrink-0">
                Back to Performance Reviews
            </a>
        </div>

        <div class="space-y-6">
            <!-- Header card: Employee, Cycle, Status -->
            <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div class="flex items-center gap-4">
                        <div class="w-14 h-14 rounded-full bg-brand-100 dark:bg-brand-500/20 flex items-center justify-center text-brand-600 dark:text-brand-400 text-lg font-medium">
                            <?php echo getInitials(explode(' ', $review['employee_name'])[0], explode(' ', $review['employee_name'])[1] ?? ''); ?>
                        </div>
                        <div>
                            <h2 class="text-lg font-semibold text-gray-900 dark:text-white"><?php echo htmlspecialchars($review['employee_name']); ?></h2>
                            <p class="text-sm text-gray-500 dark:text-gray-400"><?php echo htmlspecialchars($review['position'] ?? ''); ?> · <?php echo htmlspecialchars($review['department_name'] ?? 'No Dept'); ?></p>
                            <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">
                                <?php echo htmlspecialchars($review['cycle_name']); ?> · <?php echo htmlspecialchars($review['template_name']); ?>
                                · <?php echo ucfirst($review['review_type']); ?> review
                            </p>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-3">
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium <?php echo getStatusBadgeClass($review['status']); ?>">
                            <?php echo ucfirst(str_replace('_', ' ', $review['status'])); ?>
                        </span>
                        <?php if ($review['overall_score']): ?>
                        <div class="flex items-center gap-1">
                            <span class="text-2xl font-bold text-gray-900 dark:text-white"><?php echo round($review['overall_score'], 1); ?></span>
                            <span class="text-gray-500 dark:text-gray-400">/5</span>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php if (!empty($review['reviewer_name'])): ?>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-4">Reviewer: <span class="font-medium text-gray-700 dark:text-gray-300"><?php echo htmlspecialchars($review['reviewer_name']); ?></span></p>
                <?php endif; ?>
            </div>

            <!-- Metric scores (if any) -->
            <?php if ($scores && $scores->num_rows > 0): ?>
            <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Scores by metric</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-gray-100 dark:border-gray-700 text-left text-gray-500 dark:text-gray-400">
                                <th class="pb-3 font-medium">Metric</th>
                                <th class="pb-3 font-medium">Score</th>
                                <th class="pb-3 font-medium">Comments</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            <?php while ($row = $scores->fetch_assoc()): ?>
                            <tr>
                                <td class="py-3 text-gray-900 dark:text-white"><?php echo htmlspecialchars($row['metric_name'] ?? 'Metric #' . $row['metric_id']); ?></td>
                                <td class="py-3"><?php echo $row['score'] !== null ? round($row['score'], 1) : '–'; ?></td>
                                <td class="py-3 text-gray-600 dark:text-gray-400"><?php echo $row['comments'] ? htmlspecialchars($row['comments']) : '–'; ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>

            <!-- Strengths / Improvements / Comments -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <?php if (!empty(trim($review['strengths'] ?? ''))): ?>
                <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                    <h3 class="text-sm font-semibold text-gray-900 dark:text-white mb-2">Strengths</h3>
                    <p class="text-sm text-gray-600 dark:text-gray-400 whitespace-pre-wrap"><?php echo htmlspecialchars($review['strengths']); ?></p>
                </div>
                <?php endif; ?>
                <?php if (!empty(trim($review['improvements'] ?? ''))): ?>
                <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                    <h3 class="text-sm font-semibold text-gray-900 dark:text-white mb-2">Areas for improvement</h3>
                    <p class="text-sm text-gray-600 dark:text-gray-400 whitespace-pre-wrap"><?php echo htmlspecialchars($review['improvements']); ?></p>
                </div>
                <?php endif; ?>
                <?php if (!empty(trim($review['manager_comments'] ?? ''))): ?>
                <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                    <h3 class="text-sm font-semibold text-gray-900 dark:text-white mb-2">Manager comments</h3>
                    <p class="text-sm text-gray-600 dark:text-gray-400 whitespace-pre-wrap"><?php echo htmlspecialchars($review['manager_comments']); ?></p>
                </div>
                <?php endif; ?>
                <?php if (!empty(trim($review['employee_comments'] ?? ''))): ?>
                <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                    <h3 class="text-sm font-semibold text-gray-900 dark:text-white mb-2">Employee comments</h3>
                    <p class="text-sm text-gray-600 dark:text-gray-400 whitespace-pre-wrap"><?php echo htmlspecialchars($review['employee_comments']); ?></p>
                </div>
                <?php endif; ?>
                <?php if (!empty(trim($review['development_plan'] ?? ''))): ?>
                <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700 md:col-span-2">
                    <h3 class="text-sm font-semibold text-gray-900 dark:text-white mb-2">Development plan</h3>
                    <p class="text-sm text-gray-600 dark:text-gray-400 whitespace-pre-wrap"><?php echo htmlspecialchars($review['development_plan']); ?></p>
                </div>
                <?php endif; ?>
            </div>

            <!-- Dates -->
            <div class="bg-white rounded-2xl p-4 border border-gray-100 dark:bg-gray-800 dark:border-gray-700 text-sm text-gray-500 dark:text-gray-400">
                <?php if ($review['submitted_at']): ?>Submitted: <?php echo formatDate($review['submitted_at'], 'M d, Y H:i'); ?>. <?php endif; ?>
                <?php if ($review['finalized_at']): ?>Finalized: <?php echo formatDate($review['finalized_at'], 'M d, Y H:i'); ?>. <?php endif; ?>
                Last updated: <?php echo formatDate($review['updated_at'], 'M d, Y H:i'); ?>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
