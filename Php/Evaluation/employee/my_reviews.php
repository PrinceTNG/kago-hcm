<?php
$pageTitle = 'My Reviews';
$currentPage = 'reviews';

require_once '../config/database.php';
require_once '../includes/header.php';

$userId = $currentUser['id'];
$db = Database::getInstance();

// Get all reviews for this employee (reviewer_id = employees.employee_id when using HumanCapital)
$reviewsResult = $db->query("
    SELECT pr.*, 
           rc.name as cycle_name, rc.start_date, rc.end_date,
           kt.name as template_name,
           COALESCE(r.full_name, 'Manager') as reviewer_name
    FROM performance_reviews pr
    JOIN review_cycles rc ON pr.cycle_id = rc.id
    JOIN kpi_templates kt ON pr.template_id = kt.id
    LEFT JOIN employees r ON pr.reviewer_id = r.employee_id
    WHERE pr.employee_id = " . (int)$userId . "
    ORDER BY pr.created_at DESC
");

// Get review statistics
$statsResult = $db->query("
    SELECT 
        COUNT(*) as total,
        AVG(CASE WHEN status = 'finalized' THEN overall_score ELSE NULL END) as avg_score,
        MAX(CASE WHEN status = 'finalized' THEN overall_score ELSE NULL END) as best_score,
        SUM(CASE WHEN status = 'finalized' THEN 1 ELSE 0 END) as completed
    FROM performance_reviews 
    WHERE employee_id = " . (int)$userId . "
");
$stats = $statsResult->fetch_assoc();

require_once '../includes/sidebar_employee.php';
?>
        <!-- Stats -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
            <div class="bg-white rounded-xl p-4 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                <div class="text-2xl font-bold text-gray-900 dark:text-white"><?php echo $stats['total'] ?? 0; ?></div>
                <div class="text-sm text-gray-500 dark:text-gray-400">Total Reviews</div>
            </div>
            <div class="bg-white rounded-xl p-4 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                <div class="text-2xl font-bold text-success-600 dark:text-success-400"><?php echo $stats['completed'] ?? 0; ?></div>
                <div class="text-sm text-gray-500 dark:text-gray-400">Completed</div>
            </div>
            <div class="bg-white rounded-xl p-4 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                <div class="text-2xl font-bold text-brand-600 dark:text-brand-400"><?php echo $stats['avg_score'] ? round($stats['avg_score'], 1) : '-'; ?></div>
                <div class="text-sm text-gray-500 dark:text-gray-400">Avg Score</div>
            </div>
            <div class="bg-white rounded-xl p-4 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                <div class="text-2xl font-bold text-purple-600 dark:text-purple-400"><?php echo $stats['best_score'] ? round($stats['best_score'], 1) : '-'; ?></div>
                <div class="text-sm text-gray-500 dark:text-gray-400">Best Score</div>
            </div>
        </div>

        <!-- Reviews List -->
        <div class="bg-white rounded-2xl border border-gray-100 dark:bg-gray-800 dark:border-gray-700 overflow-hidden">
            <div class="p-6 border-b border-gray-100 dark:border-gray-700">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-white">All Reviews</h2>
            </div>

            <?php if ($reviewsResult->num_rows > 0): ?>
            <div class="divide-y divide-gray-100 dark:divide-gray-700">
                <?php while ($review = $reviewsResult->fetch_assoc()): ?>
                <div class="p-6 hover:bg-gray-50 dark:hover:bg-gray-700/50 transition">
                    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                        <div class="flex items-start gap-4">
                            <div class="w-12 h-12 rounded-xl bg-brand-50 dark:bg-brand-500/10 flex items-center justify-center">
                                <?php if ($review['review_type'] === 'self'): ?>
                                <svg class="w-6 h-6 text-brand-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                                </svg>
                                <?php elseif ($review['review_type'] === 'manager'): ?>
                                <svg class="w-6 h-6 text-brand-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                                </svg>
                                <?php else: ?>
                                <svg class="w-6 h-6 text-brand-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                                </svg>
                                <?php endif; ?>
                            </div>
                            <div>
                                <h3 class="font-medium text-gray-900 dark:text-white"><?php echo $review['cycle_name']; ?></h3>
                                <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
                                    <?php echo ucfirst($review['review_type']); ?> Review • <?php echo $review['template_name']; ?>
                                </p>
                                <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">
                                    <?php echo formatDate($review['start_date']); ?> - <?php echo formatDate($review['end_date']); ?>
                                </p>
                            </div>
                        </div>
                        
                        <div class="flex items-center gap-4">
                            <?php if ($review['overall_score']): ?>
                            <div class="text-right">
                                <div class="text-2xl font-bold text-gray-900 dark:text-white"><?php echo round($review['overall_score'], 1); ?></div>
                                <div class="text-xs text-gray-500 dark:text-gray-400">out of 5</div>
                            </div>
                            <?php endif; ?>
                            
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium <?php echo getStatusBadgeClass($review['status']); ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $review['status'])); ?>
                            </span>
                            
                            <?php if ($review['status'] === 'finalized'): ?>
                            <a href="review_details.php?id=<?php echo $review['id']; ?>" 
                               class="px-4 py-2 rounded-lg border border-gray-200 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700">
                                View Details
                            </a>
                            <?php elseif ($review['review_type'] === 'self' && in_array($review['status'], ['not_started', 'in_progress'])): ?>
                            <a href="self_assessment.php?review_id=<?php echo $review['id']; ?>" 
                               class="px-4 py-2 rounded-lg bg-brand-500 text-sm font-medium text-white hover:bg-brand-600">
                                <?php echo $review['status'] === 'not_started' ? 'Start' : 'Continue'; ?>
                            </a>
                            <?php elseif ($review['status'] === 'submitted'): ?>
                            <span class="text-sm text-gray-500 dark:text-gray-400">Pending Manager Review</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <?php if ($review['status'] === 'finalized' && ($review['strengths'] || $review['manager_comments'])): ?>
                    <div class="mt-4 pt-4 border-t border-gray-100 dark:border-gray-700">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <?php if ($review['strengths']): ?>
                            <div class="p-3 rounded-lg bg-success-50 dark:bg-success-900/20">
                                <h4 class="text-xs font-medium text-success-700 dark:text-success-400 mb-1">Key Strengths</h4>
                                <p class="text-sm text-success-600 dark:text-success-300"><?php echo strlen($review['strengths']) > 100 ? substr($review['strengths'], 0, 100) . '...' : $review['strengths']; ?></p>
                            </div>
                            <?php endif; ?>
                            <?php if ($review['manager_comments']): ?>
                            <div class="p-3 rounded-lg bg-brand-50 dark:bg-brand-900/20">
                                <h4 class="text-xs font-medium text-brand-700 dark:text-brand-400 mb-1">Manager Feedback</h4>
                                <p class="text-sm text-brand-600 dark:text-brand-300"><?php echo strlen($review['manager_comments']) > 100 ? substr($review['manager_comments'], 0, 100) . '...' : $review['manager_comments']; ?></p>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endwhile; ?>
            </div>
            <?php else: ?>
            <div class="p-12 text-center">
                <div class="w-16 h-16 rounded-full bg-gray-100 dark:bg-gray-700 flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
                <h3 class="text-lg font-medium text-gray-900 dark:text-white">No Reviews Yet</h3>
                <p class="text-gray-500 dark:text-gray-400 mt-2">Your performance reviews will appear here once review cycles are initiated.</p>
            </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<?php require_once '../includes/footer.php'; ?>