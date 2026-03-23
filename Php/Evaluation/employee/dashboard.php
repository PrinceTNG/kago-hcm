<?php
$pageTitle = 'My Dashboard';
$currentPage = 'dashboard';

require_once '../config/database.php';
require_once '../includes/header.php';
require_once '../config/use_employees_data.php';

$db = Database::getInstance();
$userId = (int)($currentUser['id'] ?? 0);
if ($userId <= 0 && useEmployeesTable($db)) {
    // Use session employee_id instead of first-active fallback
    $sessionEmpId = $_SESSION['employee_id'] ?? $_SESSION['user_id'] ?? null;
    $e = getCurrentEmployee($db, $sessionEmpId);
    $userId = $e ? (int)$e['id'] : 0;
}
if ($userId <= 0) {
    $ur = $db->query("SELECT id FROM users LIMIT 1");
    $userId = ($ur && $ur->num_rows > 0) ? (int)$ur->fetch_assoc()['id'] : 1;
}

// Get user/employee details (from HumanCapital employees when available)
if (useEmployeesTable($db)) {
    $user = getCurrentEmployee($db, $userId);
    if (!$user) $user = ['full_name' => '', 'department_name' => '', 'first_name' => '', 'last_name' => ''];
} else {
    $userResult = $db->query("SELECT u.*, d.name as department_name FROM users u LEFT JOIN kpi_departments d ON u.department_id = d.id WHERE u.id = $userId");
    $user = $userResult ? $userResult->fetch_assoc() : [];
}

// Get my goals (user_id stores employees.employee_id when using HumanCapital)
$goalsResult = $db->query("
    SELECT * FROM employee_goals 
    WHERE user_id = " . (int)$userId . " AND status != 'cancelled'
    ORDER BY due_date ASC
    LIMIT 5
");

// Get my pending reviews
$reviewsResult = $db->query("
    SELECT pr.*, rc.name as cycle_name, kt.name as template_name
    FROM performance_reviews pr
    JOIN review_cycles rc ON pr.cycle_id = rc.id
    JOIN kpi_templates kt ON pr.template_id = kt.id
    WHERE pr.employee_id = " . (int)$userId . "
    ORDER BY pr.created_at DESC
    LIMIT 5
");

// Get goal statistics
$goalStatsResult = $db->query("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
        SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
        AVG(progress_percentage) as avg_progress
    FROM employee_goals 
    WHERE user_id = " . (int)$userId . " AND status != 'cancelled'
");
$goalStats = $goalStatsResult->fetch_assoc();

// Get latest review score
$latestReview = $db->query("
    SELECT overall_score, overall_rating, finalized_at
    FROM performance_reviews 
    WHERE employee_id = " . (int)$userId . " AND status = 'finalized'
    ORDER BY finalized_at DESC
    LIMIT 1
")->fetch_assoc();

// Get my badges
$badgesResult = $db->query("
    SELECT b.*, eb.awarded_at, eb.reason
    FROM employee_badges eb
    JOIN badges b ON eb.badge_id = b.id
    WHERE eb.user_id = " . (int)$userId . "
    ORDER BY eb.awarded_at DESC
    LIMIT 4
");

// Get recent feedback (from_user_id/to_user_id store employees.employee_id when using HumanCapital)
$feedbackResult = $db->query("
    SELECT f.*, e.full_name as from_name
    FROM feedback f
    LEFT JOIN employees e ON f.from_user_id = e.employee_id
    WHERE f.to_user_id = " . (int)$userId . " AND (f.is_anonymous = 0 OR f.is_anonymous IS NULL)
    ORDER BY f.created_at DESC
    LIMIT 3
");

// Get competency scores (handle missing tables)
$competencyResult = $db->query("
    SELECT c.name, ec.current_level, ec.target_level
    FROM employee_competencies ec
    JOIN competencies c ON ec.competency_id = c.id
    WHERE ec.user_id = " . (int)$userId . "
    LIMIT 5
");
if (!$competencyResult) {
    $competencyResult = null; // use as falsy for num_rows check below
}

// Total employees (for display: from HumanCapital employees or users)
if (useEmployeesTable($db)) {
    $totalEmployeesRow = @$db->query("SELECT COUNT(*) as count FROM employees WHERE status = 'active'");
} else {
    $totalEmployeesRow = @$db->query("SELECT COUNT(*) as count FROM users WHERE status = 'active'");
}
$totalEmployees = ($totalEmployeesRow && $row = $totalEmployeesRow->fetch_assoc()) ? (int)$row['count'] : 0;

require_once '../includes/sidebar_employee.php';
?>
        <!-- Welcome Card -->
        <div class="mb-8 bg-gradient-to-r from-brand-500 to-brand-700 rounded-2xl p-6 text-white">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold mb-2">Your Performance Journey</h1>
                    <p class="text-brand-100">Track your goals, view feedback, and grow your career<?php echo !empty($user['department_name']) ? ' at ' . htmlspecialchars($user['department_name']) : ''; ?></p>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    <a href="my_goals.php" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-white/20 backdrop-blur text-sm font-medium hover:bg-white/30 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                        My Goals
                    </a>
                    <a href="my_okrs.php" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-white/20 backdrop-blur text-sm font-medium hover:bg-white/30 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7m0 10a2 2 0 002 2h2a2 2 0 002-2V7a2 2 0 00-2-2h-2a2 2 0 00-2 2"></path></svg>
                        My OKRs
                    </a>
                    <a href="give_recognition.php" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-white/20 backdrop-blur text-sm font-medium hover:bg-white/30 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path></svg>
                        Give Recognition
                    </a>
                    <a href="self_assessment.php" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-white text-brand-600 text-sm font-medium hover:bg-gray-100 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        Self Assessment
                    </a>
                    <a href="development.php" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-white/20 backdrop-blur text-sm font-medium hover:bg-white/30 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
                        Development Plan
                    </a>
                </div>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-6 mb-8">
            <!-- Total Employees -->
            <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700 card-hover">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-12 h-12 rounded-xl bg-blue-50 dark:bg-blue-500/10 flex items-center justify-center">
                        <svg class="w-6 h-6 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                        </svg>
                    </div>
                </div>
                <h3 class="text-3xl font-bold text-gray-900 dark:text-white"><?php echo number_format($totalEmployees); ?></h3>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Total Employees</p>
            </div>

            <!-- Overall Score -->
            <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700 card-hover">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-12 h-12 rounded-xl bg-purple-50 dark:bg-purple-500/10 flex items-center justify-center">
                        <svg class="w-6 h-6 text-purple-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"></path>
                        </svg>
                    </div>
                    <?php if ($latestReview): ?>
                    <span class="text-xs text-gray-500 dark:text-gray-400">Last Review</span>
                    <?php endif; ?>
                </div>
                <h3 class="text-3xl font-bold text-gray-900 dark:text-white">
                    <?php echo $latestReview ? round($latestReview['overall_score'], 1) : '-'; ?>
                    <span class="text-lg text-gray-400">/5</span>
                </h3>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Performance Score</p>
            </div>

            <!-- Goal Progress -->
            <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700 card-hover">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-12 h-12 rounded-xl bg-success-50 dark:bg-success-500/10 flex items-center justify-center">
                        <svg class="w-6 h-6 text-success-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <span class="text-xs font-medium text-success-600 bg-success-50 px-2 py-1 rounded-full dark:bg-success-500/20 dark:text-success-400">
                        <?php echo $goalStats['completed'] ?? 0; ?> completed
                    </span>
                </div>
                <h3 class="text-3xl font-bold text-gray-900 dark:text-white"><?php echo round($goalStats['avg_progress'] ?? 0); ?>%</h3>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Average Goal Progress</p>
            </div>

            <!-- Active Goals -->
            <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700 card-hover">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-12 h-12 rounded-xl bg-brand-50 dark:bg-brand-500/10 flex items-center justify-center">
                        <svg class="w-6 h-6 text-brand-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                        </svg>
                    </div>
                </div>
                <h3 class="text-3xl font-bold text-gray-900 dark:text-white"><?php echo $goalStats['in_progress'] ?? 0; ?></h3>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Active Goals</p>
            </div>

            <!-- Badges Earned -->
            <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700 card-hover">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-12 h-12 rounded-xl bg-warning-50 dark:bg-warning-500/10 flex items-center justify-center">
                        <svg class="w-6 h-6 text-warning-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"></path>
                        </svg>
                    </div>
                </div>
                <h3 class="text-3xl font-bold text-gray-900 dark:text-white"><?php echo $badgesResult->num_rows; ?></h3>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Badges Earned</p>
            </div>
        </div>

        <!-- Main Content Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
            <!-- My Goals -->
            <div class="lg:col-span-2 bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">My Goals</h3>
                    <a href="my_goals.php" class="text-sm text-brand-500 hover:text-brand-600 font-medium">View All →</a>
                </div>

                <?php if ($goalsResult->num_rows > 0): ?>
                <div class="space-y-4">
                    <?php while ($goal = $goalsResult->fetch_assoc()): ?>
                    <div class="p-4 rounded-xl border border-gray-100 dark:border-gray-700 hover:border-brand-200 dark:hover:border-brand-800 transition">
                        <div class="flex items-start justify-between mb-3">
                            <div class="flex-1">
                                <div class="flex items-center gap-2 mb-1">
                                    <h4 class="text-sm font-medium text-gray-900 dark:text-white"><?php echo $goal['title']; ?></h4>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium <?php echo getStatusBadgeClass($goal['status']); ?>">
                                        <?php echo ucfirst(str_replace('_', ' ', $goal['status'])); ?>
                                    </span>
                                </div>
                                <p class="text-xs text-gray-500 dark:text-gray-400">
                                    Due: <?php echo $goal['due_date'] ? formatDate($goal['due_date']) : 'No due date'; ?>
                                </p>
                            </div>
                            <span class="text-lg font-bold text-brand-600 dark:text-brand-400"><?php echo round($goal['progress_percentage']); ?>%</span>
                        </div>
                        <div class="w-full h-2 bg-gray-100 rounded-full dark:bg-gray-700">
                            <div class="h-2 rounded-full bg-brand-500 animate-progress" style="width: <?php echo $goal['progress_percentage']; ?>%"></div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
                <?php else: ?>
                <div class="text-center py-8">
                    <div class="w-16 h-16 rounded-full bg-gray-100 dark:bg-gray-700 flex items-center justify-center mx-auto mb-4">
                        <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                        </svg>
                    </div>
                    <h4 class="text-sm font-medium text-gray-900 dark:text-white">No goals yet</h4>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Start by setting your first goal</p>
                    <a href="my_goals.php?action=new" class="inline-flex items-center gap-2 mt-4 px-4 py-2 rounded-lg bg-brand-500 text-white text-sm font-medium hover:bg-brand-600">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                        </svg>
                        Create Goal
                    </a>
                </div>
                <?php endif; ?>
            </div>

            <!-- Competencies -->
            <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">My Competencies</h3>
                    <a href="my_competencies.php" class="text-sm text-brand-500 hover:text-brand-600 font-medium">View All →</a>
                </div>

                <?php if ($competencyResult && $competencyResult->num_rows > 0): ?>
                <div class="space-y-4">
                    <?php while ($comp = $competencyResult->fetch_assoc()): ?>
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-sm font-medium text-gray-700 dark:text-gray-300"><?php echo htmlspecialchars($comp['name']); ?></span>
                            <span class="text-xs text-gray-500 dark:text-gray-400">
                                Level <?php echo (int)($comp['current_level'] ?? 1); ?>/<?php echo (int)($comp['target_level'] ?? 3); ?>
                            </span>
                        </div>
                        <div class="flex gap-1">
                            <?php for ($i = 1; $i <= 5; $i++): 
                                $cur = (int)($comp['current_level'] ?? 1);
                                $tgt = (int)($comp['target_level'] ?? 3);
                            ?>
                            <div class="flex-1 h-2 rounded-full <?php echo $i <= $cur ? 'bg-brand-500' : ($i <= $tgt ? 'bg-brand-200 dark:bg-brand-800' : 'bg-gray-100 dark:bg-gray-700'); ?>"></div>
                            <?php endfor; ?>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
                <?php else: ?>
                <div class="text-center py-6">
                    <p class="text-sm text-gray-500 dark:text-gray-400">No competencies assigned yet</p>
                    <a href="my_competencies.php" class="text-sm text-brand-500 hover:text-brand-600 font-medium mt-2 inline-block">View competencies →</a>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Reviews & Feedback Row -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
            <!-- My Reviews -->
            <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">My Reviews</h3>
                    <a href="my_reviews.php" class="text-sm text-brand-500 hover:text-brand-600 font-medium">View All →</a>
                </div>

                <?php if ($reviewsResult->num_rows > 0): ?>
                <div class="space-y-4">
                    <?php while ($review = $reviewsResult->fetch_assoc()): ?>
                    <div class="flex items-center gap-4 p-4 rounded-xl border border-gray-100 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700/50 transition">
                        <div class="w-10 h-10 rounded-lg bg-brand-50 dark:bg-brand-500/10 flex items-center justify-center">
                            <svg class="w-5 h-5 text-brand-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                        <div class="flex-1 min-w-0">
                            <h4 class="text-sm font-medium text-gray-900 dark:text-white truncate"><?php echo $review['cycle_name']; ?></h4>
                            <p class="text-xs text-gray-500 dark:text-gray-400"><?php echo $review['template_name']; ?></p>
                        </div>
                        <div class="text-right">
                            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium <?php echo getStatusBadgeClass($review['status']); ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $review['status'])); ?>
                            </span>
                            <?php if ($review['overall_score']): ?>
                            <p class="text-sm font-semibold text-gray-900 dark:text-white mt-1"><?php echo round($review['overall_score'], 1); ?>/5</p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
                <?php else: ?>
                <div class="text-center py-8">
                    <div class="w-16 h-16 rounded-full bg-gray-100 dark:bg-gray-700 flex items-center justify-center mx-auto mb-4">
                        <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <h4 class="text-sm font-medium text-gray-900 dark:text-white">No reviews yet</h4>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Your reviews will appear here</p>
                </div>
                <?php endif; ?>
            </div>

            <!-- Recent Feedback -->
            <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Recent Feedback</h3>
                    <a href="feedback.php" class="text-sm text-brand-500 hover:text-brand-600 font-medium">View All →</a>
                </div>

                <?php if ($feedbackResult->num_rows > 0): ?>
                <div class="space-y-4">
                    <?php while ($feedback = $feedbackResult->fetch_assoc()): ?>
                    <div class="p-4 rounded-xl border border-gray-100 dark:border-gray-700">
                        <div class="flex items-center gap-3 mb-3">
                            <div class="w-8 h-8 rounded-full bg-gray-100 dark:bg-gray-700 flex items-center justify-center">
                                <?php if ($feedback['feedback_type'] === 'praise'): ?>
                                <span class="text-lg">👏</span>
                                <?php elseif ($feedback['feedback_type'] === 'recognition'): ?>
                                <span class="text-lg">🌟</span>
                                <?php else: ?>
                                <span class="text-lg">💬</span>
                                <?php endif; ?>
                            </div>
                            <div class="flex-1">
                                <span class="text-sm font-medium text-gray-900 dark:text-white"><?php echo $feedback['from_name'] ?? 'Anonymous'; ?></span>
                                <span class="text-xs text-gray-500 dark:text-gray-400 ml-2"><?php echo formatDate($feedback['created_at'], 'M d'); ?></span>
                            </div>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-success-50 text-success-700 dark:bg-success-500/20 dark:text-success-400 capitalize">
                                <?php echo $feedback['feedback_type']; ?>
                            </span>
                        </div>
                        <p class="text-sm text-gray-600 dark:text-gray-400"><?php echo strlen($feedback['content']) > 150 ? substr($feedback['content'], 0, 150) . '...' : $feedback['content']; ?></p>
                    </div>
                    <?php endwhile; ?>
                </div>
                <?php else: ?>
                <div class="text-center py-8">
                    <div class="w-16 h-16 rounded-full bg-gray-100 dark:bg-gray-700 flex items-center justify-center mx-auto mb-4">
                        <span class="text-2xl">💬</span>
                    </div>
                    <h4 class="text-sm font-medium text-gray-900 dark:text-white">No feedback yet</h4>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Feedback from colleagues will appear here</p>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Badges Section -->
        <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">My Badges & Recognition</h3>
                <a href="badges.php" class="text-sm text-brand-500 hover:text-brand-600 font-medium">View All →</a>
            </div>

            <?php if ($badgesResult->num_rows > 0): ?>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <?php while ($badge = $badgesResult->fetch_assoc()): ?>
                <div class="text-center p-4 rounded-xl border border-gray-100 dark:border-gray-700 hover:border-brand-200 dark:hover:border-brand-800 transition">
                    <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-warning-400 to-warning-600 flex items-center justify-center mx-auto mb-3 text-3xl">
                        <?php echo $badge['icon'] ?? '🏆'; ?>
                    </div>
                    <h4 class="text-sm font-semibold text-gray-900 dark:text-white"><?php echo $badge['name']; ?></h4>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1"><?php echo formatDate($badge['awarded_at'], 'M d, Y'); ?></p>
                </div>
                <?php endwhile; ?>
            </div>
            <?php else: ?>
            <div class="text-center py-8">
                <div class="flex justify-center gap-4 mb-4">
                    <div class="w-12 h-12 rounded-xl bg-gray-100 dark:bg-gray-700 flex items-center justify-center text-xl opacity-50">🏆</div>
                    <div class="w-12 h-12 rounded-xl bg-gray-100 dark:bg-gray-700 flex items-center justify-center text-xl opacity-50">🌟</div>
                    <div class="w-12 h-12 rounded-xl bg-gray-100 dark:bg-gray-700 flex items-center justify-center text-xl opacity-50">🎯</div>
                </div>
                <h4 class="text-sm font-medium text-gray-900 dark:text-white">Start earning badges!</h4>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Complete goals and excel in your work to earn recognition</p>
            </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<?php require_once '../includes/footer.php'; ?>