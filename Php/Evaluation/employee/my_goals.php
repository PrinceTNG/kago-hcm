<?php
$pageTitle = 'My Goals';
$currentPage = 'goals';

require_once '../config/database.php';
require_once '../config/use_employees_data.php';

// Start session to get logged-in employee
if (session_status() === PHP_SESSION_NONE) { session_set_cookie_params(['path' => '/', 'lifetime' => 0]); session_start(); }
$_sessionEmpId = $_SESSION['employee_id'] ?? $_SESSION['user_id'] ?? null;

$db = Database::getInstance();

// Handle goal creation BEFORE any output so redirect can send headers
$goalError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_goal') {
    // Resolve current user id from session
    if (useEmployeesTable($db)) {
        $e = getCurrentEmployee($db, $_sessionEmpId);
        $userId = $e ? (int)$e['id'] : 0;
    } else {
        $empRes = $db->query("SELECT id FROM users WHERE role = 'employee' LIMIT 1");
        $userId = ($empRes && $empRes->num_rows > 0) ? (int)$empRes->fetch_assoc()['id'] : 1;
    }
    if ($userId <= 0) $userId = 1;

    $title = sanitize($_POST['title'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $category = sanitize($_POST['category'] ?? 'performance');
    $priority = sanitize($_POST['priority'] ?? 'medium');
    $target_value = isset($_POST['target_value']) && $_POST['target_value'] !== '' ? floatval($_POST['target_value']) : 0;
    $unit = sanitize($_POST['unit'] ?? '');
    $due_date = sanitize(trim($_POST['due_date'] ?? ''));
    $weight = isset($_POST['weight']) && $_POST['weight'] !== '' ? floatval($_POST['weight']) : 0;

    // When using employees table, user_id stores employee_id — drop FK to users(id) so insert succeeds (run once)
    if (useEmployeesTable($db)) {
        $fk = $db->query("SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'employee_goals' AND REFERENCED_TABLE_NAME = 'users' LIMIT 1");
        if ($fk && $fk->num_rows > 0) {
            $name = $fk->fetch_assoc()['CONSTRAINT_NAME'];
            $safeName = '`' . str_replace('`', '``', $name) . '`';
            @$db->query("ALTER TABLE employee_goals DROP FOREIGN KEY $safeName");
        }
    }

    $stmt = $db->prepare("INSERT INTO employee_goals (user_id, title, description, category, priority, target_value, unit, due_date, weight, status, start_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending_approval', CURDATE())");
    $stmt->bind_param("issssdssd", $userId, $title, $description, $category, $priority, $target_value, $unit, $due_date, $weight);
    if ($stmt->execute()) {
        header("Location: my_goals.php?success=1");
        exit;
    }
    $goalError = $db->error() ?: 'Could not create goal. Please try again.';
}

require_once '../includes/header.php';

$db = Database::getInstance();
$userId = $currentUser['id'];
if ($userId <= 0 && useEmployeesTable($db)) {
    $e = getCurrentEmployee($db, $_sessionEmpId);
    $userId = $e ? (int)$e['id'] : 0;
}
if ($userId <= 0) {
    $empRes = $db->query("SELECT id FROM users WHERE role = 'employee' LIMIT 1");
    $userRow = ($empRes && $empRes->num_rows > 0) ? $empRes->fetch_assoc() : null;
    if ($userRow) $userId = (int)$userRow['id']; else $userId = 1;
}

// Filter from query string
$filterCategory = isset($_GET['category']) && $_GET['category'] !== '' ? trim($_GET['category']) : '';
$filterStatus = isset($_GET['status']) && $_GET['status'] !== '' ? trim($_GET['status']) : '';

$allowedCategories = ['performance', 'development', 'project', 'behavioral', 'strategic'];
$allowedStatuses = ['draft', 'pending_approval', 'approved', 'in_progress', 'completed', 'cancelled'];
if ($filterCategory !== '' && !in_array($filterCategory, $allowedCategories, true)) {
    $filterCategory = '';
}
if ($filterStatus !== '' && !in_array($filterStatus, $allowedStatuses, true)) {
    $filterStatus = '';
}

// Build goals query with optional filters
$goalsSql = "
    SELECT * FROM employee_goals 
    WHERE user_id = " . (int)$userId;
$params = [];
$types = '';
if ($filterCategory !== '') {
    $goalsSql .= " AND category = ?";
    $params[] = $filterCategory;
    $types .= 's';
}
if ($filterStatus !== '') {
    $goalsSql .= " AND status = ?";
    $params[] = $filterStatus;
    $types .= 's';
}
$goalsSql .= "
    ORDER BY 
        CASE status 
            WHEN 'in_progress' THEN 1 
            WHEN 'approved' THEN 2 
            WHEN 'pending_approval' THEN 3 
            WHEN 'completed' THEN 4 
            ELSE 5 
        END,
        due_date ASC
";

if (count($params) > 0) {
    $stmt = $db->prepare($goalsSql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $goalsResult = $stmt->get_result();
} else {
    $goalsResult = $db->query($goalsSql);
}
if (!$goalsResult) {
    $goalsResult = $db->query("SELECT * FROM employee_goals WHERE 0");
}

// Get goal statistics (all goals for this user, not filtered)
$statsResult = $db->query("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
        SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
        SUM(CASE WHEN status = 'pending_approval' THEN 1 ELSE 0 END) as pending,
        AVG(CASE WHEN status != 'cancelled' THEN progress_percentage ELSE NULL END) as avg_progress
    FROM employee_goals 
    WHERE user_id = $userId
");
$stats = $statsResult->fetch_assoc();

require_once '../includes/sidebar_employee.php';
?>
        <?php if (isset($_GET['success'])): ?>
        <div class="mb-6 p-4 rounded-lg bg-success-50 border border-success-200 dark:bg-success-900/20 dark:border-success-800">
            <p class="text-sm text-success-700 dark:text-success-400">Goal created successfully! It's now pending approval from your manager.</p>
        </div>
        <?php endif; ?>
        <?php if (!empty($goalError)): ?>
        <div class="mb-6 p-4 rounded-lg bg-error-50 border border-error-200 dark:bg-error-900/20 dark:border-error-800">
            <p class="text-sm text-error-700 dark:text-error-400"><?php echo htmlspecialchars($goalError); ?></p>
        </div>
        <?php endif; ?>

        <!-- Stats Cards -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
            <div class="bg-white rounded-xl p-4 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                <div class="text-2xl font-bold text-gray-900 dark:text-white"><?php echo $stats['total'] ?? 0; ?></div>
                <div class="text-sm text-gray-500 dark:text-gray-400">Total Goals</div>
            </div>
            <div class="bg-white rounded-xl p-4 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                <div class="text-2xl font-bold text-brand-600 dark:text-brand-400"><?php echo $stats['in_progress'] ?? 0; ?></div>
                <div class="text-sm text-gray-500 dark:text-gray-400">In Progress</div>
            </div>
            <div class="bg-white rounded-xl p-4 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                <div class="text-2xl font-bold text-success-600 dark:text-success-400"><?php echo $stats['completed'] ?? 0; ?></div>
                <div class="text-sm text-gray-500 dark:text-gray-400">Completed</div>
            </div>
            <div class="bg-white rounded-xl p-4 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                <div class="text-2xl font-bold text-gray-900 dark:text-white"><?php echo round($stats['avg_progress'] ?? 0); ?>%</div>
                <div class="text-sm text-gray-500 dark:text-gray-400">Avg Progress</div>
            </div>
        </div>

        <!-- Goals List -->
        <div class="bg-white rounded-2xl border border-gray-100 dark:bg-gray-800 dark:border-gray-700 overflow-hidden">
            <div class="p-6 border-b border-gray-100 dark:border-gray-700">
                <div class="flex items-center justify-between gap-4 flex-wrap">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white">All Goals</h2>
                    <div class="flex items-center gap-3 flex-wrap">
                        <button type="button" onclick="document.getElementById('goalModal').classList.remove('hidden')" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-brand-500 text-sm font-medium text-white hover:bg-brand-600 transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                            Create Goal
                        </button>
                        <form method="get" class="flex items-center gap-2" id="goalsFilterForm">
                        <?php if (isset($_GET['success'])): ?>
                        <input type="hidden" name="success" value="1">
                        <?php endif; ?>
                        <select name="category" class="text-sm border border-gray-200 rounded-lg px-3 py-2 bg-white dark:bg-gray-700 dark:border-gray-600 dark:text-gray-300" onchange="this.form.submit()">
                            <option value="">All Categories</option>
                            <option value="performance" <?php echo $filterCategory === 'performance' ? 'selected' : ''; ?>>Performance</option>
                            <option value="development" <?php echo $filterCategory === 'development' ? 'selected' : ''; ?>>Development</option>
                            <option value="project" <?php echo $filterCategory === 'project' ? 'selected' : ''; ?>>Project</option>
                            <option value="behavioral" <?php echo $filterCategory === 'behavioral' ? 'selected' : ''; ?>>Behavioral</option>
                            <option value="strategic" <?php echo $filterCategory === 'strategic' ? 'selected' : ''; ?>>Strategic</option>
                        </select>
                        <select name="status" class="text-sm border border-gray-200 rounded-lg px-3 py-2 bg-white dark:bg-gray-700 dark:border-gray-600 dark:text-gray-300" onchange="this.form.submit()">
                            <option value="">All Statuses</option>
                            <option value="draft" <?php echo $filterStatus === 'draft' ? 'selected' : ''; ?>>Draft</option>
                            <option value="pending_approval" <?php echo $filterStatus === 'pending_approval' ? 'selected' : ''; ?>>Pending Approval</option>
                            <option value="approved" <?php echo $filterStatus === 'approved' ? 'selected' : ''; ?>>Approved</option>
                            <option value="in_progress" <?php echo $filterStatus === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                            <option value="completed" <?php echo $filterStatus === 'completed' ? 'selected' : ''; ?>>Completed</option>
                            <option value="cancelled" <?php echo $filterStatus === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                        </select>
                    </form>
                </div>
            </div>

            <?php if ($goalsResult->num_rows > 0): ?>
            <div class="divide-y divide-gray-100 dark:divide-gray-700">
                <?php while ($goal = $goalsResult->fetch_assoc()): ?>
                <div class="p-6 hover:bg-gray-50 dark:hover:bg-gray-700/50 transition" x-data="{ expanded: false }">
                    <div class="flex items-start gap-4">
                        <!-- Priority Indicator -->
                        <div class="flex-shrink-0">
                            <?php
                            $priorityColors = [
                                'critical' => 'bg-error-500',
                                'high' => 'bg-warning-500',
                                'medium' => 'bg-brand-500',
                                'low' => 'bg-gray-400'
                            ];
                            ?>
                            <div class="w-2 h-full min-h-[60px] rounded-full <?php echo $priorityColors[$goal['priority']] ?? 'bg-gray-400'; ?>"></div>
                        </div>

                        <!-- Goal Content -->
                        <div class="flex-1 min-w-0">
                            <div class="flex items-start justify-between gap-4 mb-3">
                                <div>
                                    <div class="flex items-center gap-2 mb-1">
                                        <h3 class="text-base font-semibold text-gray-900 dark:text-white"><?php echo $goal['title']; ?></h3>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium <?php echo getStatusBadgeClass($goal['status']); ?>">
                                            <?php echo ucfirst(str_replace('_', ' ', $goal['status'])); ?>
                                        </span>
                                    </div>
                                    <div class="flex items-center gap-3 text-sm text-gray-500 dark:text-gray-400">
                                        <span class="inline-flex items-center gap-1">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"></path>
                                            </svg>
                                            <?php echo ucfirst($goal['category']); ?>
                                        </span>
                                        <?php if ($goal['due_date']): ?>
                                        <span class="inline-flex items-center gap-1">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                            </svg>
                                            Due <?php echo formatDate($goal['due_date']); ?>
                                        </span>
                                        <?php endif; ?>
                                        <?php if ($goal['weight'] > 0): ?>
                                        <span class="inline-flex items-center gap-1">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3"></path>
                                            </svg>
                                            <?php echo $goal['weight']; ?>% weight
                                        </span>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div class="flex items-center gap-2">
                                    <span class="text-xl font-bold text-brand-600 dark:text-brand-400"><?php echo round($goal['progress_percentage']); ?>%</span>
                                    <button @click="expanded = !expanded" class="p-2 rounded-lg text-gray-400 hover:text-gray-600 hover:bg-gray-100 dark:hover:bg-gray-700 dark:hover:text-gray-300">
                                        <svg :class="expanded ? 'rotate-180' : ''" class="w-5 h-5 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                        </svg>
                                    </button>
                                </div>
                            </div>

                            <!-- Progress Bar -->
                            <div class="w-full h-2 bg-gray-100 rounded-full dark:bg-gray-700">
                                <div class="h-2 rounded-full bg-brand-500 animate-progress transition-all duration-500" style="width: <?php echo $goal['progress_percentage']; ?>%"></div>
                            </div>

                            <!-- Expanded Content -->
                            <div x-show="expanded" x-collapse class="mt-4 pt-4 border-t border-gray-100 dark:border-gray-700">
                                <?php if ($goal['description']): ?>
                                <p class="text-sm text-gray-600 dark:text-gray-400 mb-4"><?php echo $goal['description']; ?></p>
                                <?php endif; ?>

                                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-4">
                                    <?php if ($goal['target_value']): ?>
                                    <div>
                                        <span class="block text-xs text-gray-500 dark:text-gray-400">Target</span>
                                        <span class="text-sm font-medium text-gray-900 dark:text-white"><?php echo $goal['target_value']; ?> <?php echo $goal['unit']; ?></span>
                                    </div>
                                    <?php endif; ?>
                                    <div>
                                        <span class="block text-xs text-gray-500 dark:text-gray-400">Current</span>
                                        <span class="text-sm font-medium text-gray-900 dark:text-white"><?php echo $goal['current_value'] ?? 0; ?> <?php echo $goal['unit']; ?></span>
                                    </div>
                                    <div>
                                        <span class="block text-xs text-gray-500 dark:text-gray-400">Priority</span>
                                        <span class="text-sm font-medium text-gray-900 dark:text-white capitalize"><?php echo $goal['priority']; ?></span>
                                    </div>
                                    <div>
                                        <span class="block text-xs text-gray-500 dark:text-gray-400">Created</span>
                                        <span class="text-sm font-medium text-gray-900 dark:text-white"><?php echo formatDate($goal['created_at']); ?></span>
                                    </div>
                                </div>

                                <div class="flex items-center gap-2">
                                    <?php if ($goal['status'] === 'in_progress' || $goal['status'] === 'approved'): ?>
                                    <button onclick="updateProgress(<?php echo $goal['id']; ?>)" class="inline-flex items-center gap-2 px-3 py-2 rounded-lg bg-brand-50 text-brand-600 text-sm font-medium hover:bg-brand-100 dark:bg-brand-500/10 dark:text-brand-400 dark:hover:bg-brand-500/20">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                                        </svg>
                                        Update Progress
                                    </button>
                                    <?php endif; ?>
                                    <button onclick="viewGoal(<?php echo $goal['id']; ?>)" class="inline-flex items-center gap-2 px-3 py-2 rounded-lg border border-gray-200 text-gray-600 text-sm font-medium hover:bg-gray-50 dark:border-gray-600 dark:text-gray-400 dark:hover:bg-gray-700">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                        </svg>
                                        View Details
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
            <?php else: ?>
            <div class="p-12 text-center">
                <div class="w-20 h-20 rounded-full bg-gray-100 dark:bg-gray-700 flex items-center justify-center mx-auto mb-4">
                    <svg class="w-10 h-10 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                    </svg>
                </div>
                <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-2">No goals yet</h3>
                <p class="text-gray-500 dark:text-gray-400 mb-6">Set your first goal to start tracking your                <p class="text-gray-500 dark:text-gray-400 mb-6">Set your first goal to start tracking your progress and achievements</p>
                <button onclick="openGoalModal()" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-brand-500 text-white text-sm font-medium hover:bg-brand-600 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                    </svg>
                    Create Your First Goal
                </button>
            </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<!-- Create Goal Modal -->
<div id="goalModal" class="fixed inset-0 z-[99999] hidden" x-data="{ show: false }">
    <div class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm" onclick="closeGoalModal()"></div>
    <div class="fixed inset-0 flex items-center justify-center p-4">
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
            <div class="p-6 border-b border-gray-100 dark:border-gray-700">
                <div class="flex items-center justify-between">
                    <h2 class="text-xl font-semibold text-gray-900 dark:text-white">Create New Goal</h2>
                    <button onclick="closeGoalModal()" class="p-2 rounded-lg text-gray-400 hover:text-gray-600 hover:bg-gray-100 dark:hover:bg-gray-700">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>
            </div>

            <form method="POST" class="p-6 space-y-6">
                <input type="hidden" name="action" value="create_goal">

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Goal Title *</label>
                    <input type="text" name="title" required 
                           class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 placeholder-gray-400 focus:ring-2 focus:ring-brand-500 focus:border-transparent dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                           placeholder="e.g., Improve code review turnaround time">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Description</label>
                    <textarea name="description" rows="3"
                              class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 placeholder-gray-400 focus:ring-2 focus:ring-brand-500 focus:border-transparent dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                              placeholder="Describe what you want to achieve and how you plan to accomplish it"></textarea>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Category *</label>
                        <select name="category" required
                                class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 focus:ring-2 focus:ring-brand-500 focus:border-transparent dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                            <option value="">Select category</option>
                            <option value="performance">Performance</option>
                            <option value="development">Development</option>
                            <option value="project">Project</option>
                            <option value="behavioral">Behavioral</option>
                            <option value="strategic">Strategic</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Priority *</label>
                        <select name="priority" required
                                class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 focus:ring-2 focus:ring-brand-500 focus:border-transparent dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                            <option value="medium">Medium</option>
                            <option value="low">Low</option>
                            <option value="high">High</option>
                            <option value="critical">Critical</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Target Value</label>
                        <input type="number" name="target_value" step="0.01"
                               class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 placeholder-gray-400 focus:ring-2 focus:ring-brand-500 focus:border-transparent dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                               placeholder="100">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Unit</label>
                        <input type="text" name="unit"
                               class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 placeholder-gray-400 focus:ring-2 focus:ring-brand-500 focus:border-transparent dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                               placeholder="e.g., %, hours, tasks">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Weight (%)</label>
                        <input type="number" name="weight" min="0" max="100"
                               class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 placeholder-gray-400 focus:ring-2 focus:ring-brand-500 focus:border-transparent dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                               placeholder="10">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Due Date</label>
                    <input type="date" name="due_date"
                           class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 focus:ring-2 focus:ring-brand-500 focus:border-transparent dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                </div>

                <div class="flex items-center gap-3 pt-4 border-t border-gray-100 dark:border-gray-700">
                    <button type="button" onclick="closeGoalModal()" class="flex-1 px-4 py-3 rounded-lg border border-gray-200 text-gray-700 text-sm font-medium hover:bg-gray-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700">
                        Cancel
                    </button>
                    <button type="submit" class="flex-1 px-4 py-3 rounded-lg bg-brand-500 text-white text-sm font-medium hover:bg-brand-600">
                        Create Goal
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Update Progress Modal -->
<div id="progressModal" class="fixed inset-0 z-[99999] hidden">
    <div class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm" onclick="closeProgressModal()"></div>
    <div class="fixed inset-0 flex items-center justify-center p-4">
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl max-w-md w-full">
            <div class="p-6 border-b border-gray-100 dark:border-gray-700">
                <h2 class="text-xl font-semibold text-gray-900 dark:text-white">Update Progress</h2>
            </div>
            <form id="progressForm" class="p-6 space-y-4">
                <input type="hidden" name="goal_id" id="progress_goal_id">
                <input type="hidden" name="user_id" value="<?php echo (int)$userId; ?>">
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Current Progress (%)</label>
                    <input type="range" name="progress" id="progress_slider" min="0" max="100" value="0" 
                           class="w-full h-2 bg-gray-200 rounded-lg appearance-none cursor-pointer dark:bg-gray-700"
                           oninput="document.getElementById('progress_value').textContent = this.value + '%'">
                    <div class="text-center mt-2">
                        <span id="progress_value" class="text-2xl font-bold text-brand-600 dark:text-brand-400">0%</span>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Current Value</label>
                    <input type="number" name="current_value" step="0.01"
                           class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 focus:ring-2 focus:ring-brand-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Update Note</label>
                    <textarea name="note" rows="3"
                              class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 focus:ring-2 focus:ring-brand-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                              placeholder="Describe your progress..."></textarea>
                </div>

                <div class="flex items-center gap-3 pt-4">
                    <button type="button" onclick="closeProgressModal()" class="flex-1 px-4 py-3 rounded-lg border border-gray-200 text-gray-700 text-sm font-medium hover:bg-gray-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700">
                        Cancel
                    </button>
                    <button type="submit" class="flex-1 px-4 py-3 rounded-lg bg-brand-500 text-white text-sm font-medium hover:bg-brand-600">
                        Save Progress
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openGoalModal() {
    document.getElementById('goalModal').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}

function closeGoalModal() {
    document.getElementById('goalModal').classList.add('hidden');
    document.body.style.overflow = '';
}

function updateProgress(goalId) {
    document.getElementById('progress_goal_id').value = goalId;
    document.getElementById('progressModal').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}

function closeProgressModal() {
    document.getElementById('progressModal').classList.add('hidden');
    document.body.style.overflow = '';
}

function viewGoal(goalId) {
    window.location.href = 'goal_details.php?id=' + goalId;
}

// Handle progress form submission
document.getElementById('progressForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    formData.append('progress', document.getElementById('progress_slider').value);

    fetch('../api/update_goal_progress.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            alert('Error: ' + data.message);
        }
    });
});
</script>

<?php require_once '../includes/footer.php'; ?>