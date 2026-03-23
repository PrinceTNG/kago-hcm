<?php
$pageTitle = 'Employee Details';
$currentPage = 'employees';

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/use_employees_data.php';

$db = Database::getInstance();

// Handle admin "Give feedback" POST before any output (redirect must run with no output)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'give_feedback') {
    $to_user_id = isset($_POST['to_user_id']) ? (int)$_POST['to_user_id'] : 0;
    $content = trim($_POST['content'] ?? '');
    $feedback_type = isset($_POST['feedback_type']) ? trim($_POST['feedback_type']) : 'recognition';
    if (!in_array($feedback_type, ['praise', 'recognition', 'constructive', 'suggestion'], true)) $feedback_type = 'recognition';
    if ($to_user_id > 0 && $content !== '') {
        if (useEmployeesTable($db)) {
            $fromRes = $db->query("SELECT employee_id FROM employees WHERE status = 'active' ORDER BY employee_id ASC LIMIT 1");
            $from_user_id = ($fromRes && $fromRes->num_rows > 0) ? (int)$fromRes->fetch_assoc()['employee_id'] : 1;
            $fks = $db->query("SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'feedback' AND REFERENCED_TABLE_NAME = 'users'");
            if ($fks && $fks->num_rows > 0) {
                while ($row = $fks->fetch_assoc()) {
                    $name = $row['CONSTRAINT_NAME'];
                    $safeName = '`' . str_replace('`', '``', $name) . '`';
                    @$db->query("ALTER TABLE feedback DROP FOREIGN KEY $safeName");
                }
            }
        } else {
            $fromRes = $db->query("SELECT id FROM users LIMIT 1");
            $from_user_id = ($fromRes && $fromRes->num_rows > 0) ? (int)$fromRes->fetch_assoc()['id'] : 1;
        }
        $stmt = $db->prepare("INSERT INTO feedback (from_user_id, to_user_id, feedback_type, category, content, is_anonymous, visibility) VALUES (?, ?, ?, '', ?, 0, 'private')");
        $stmt->bind_param("iiss", $from_user_id, $to_user_id, $feedback_type, $content);
        if ($stmt->execute()) {
            if (useEmployeesTable($db)) {
                $nfk = @$db->query("SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'notifications' AND REFERENCED_TABLE_NAME = 'users'");
                if ($nfk && $nfk->num_rows > 0) {
                    while ($nrow = $nfk->fetch_assoc()) {
                        $sn = '`' . str_replace('`', '``', $nrow['CONSTRAINT_NAME']) . '`';
                        @$db->query("ALTER TABLE notifications DROP FOREIGN KEY $sn");
                    }
                }
            }
            @$db->query("INSERT INTO notifications (user_id, type, title, message) VALUES ($to_user_id, 'feedback', 'New Feedback Received', 'You have received feedback from your manager/HR')");
            header("Location: employee_detail.php?id=" . $to_user_id . "&success=feedback_sent");
            exit;
        }
    }
}

require_once __DIR__ . '/../includes/header.php';

$db = Database::getInstance();

$employeeId = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (!$employeeId) {
    redirect('employees.php');
}

// Get employee details (from HumanCapital employees or users)
if (useEmployeesTable($db)) {
    $employee = getCurrentEmployee($db, $employeeId);
} else {
    $employee = $db->query("
        SELECT u.*, d.name as department_name, CONCAT(m.first_name, ' ', m.last_name) as manager_name
        FROM users u
        LEFT JOIN kpi_departments d ON u.department_id = d.id
        LEFT JOIN users m ON u.manager_id = m.id
        WHERE u.id = $employeeId
    ")->fetch_assoc();
}

if (!$employee) {
    redirect('employees.php');
}

// Get performance reviews
$reviews = $db->query("
    SELECT pr.*, rc.name as cycle_name, kt.name as template_name
    FROM performance_reviews pr
    JOIN review_cycles rc ON pr.cycle_id = rc.id
    JOIN kpi_templates kt ON pr.template_id = kt.id
    WHERE pr.employee_id = $employeeId
    ORDER BY pr.created_at DESC
    LIMIT 10
");

// Get goals
$goals = $db->query("
    SELECT * FROM employee_goals 
    WHERE user_id = $employeeId 
    ORDER BY created_at DESC 
    LIMIT 10
");

// Get badges
$badges = $db->query("
    SELECT b.*, eb.awarded_at, eb.reason
    FROM employee_badges eb
    JOIN badges b ON eb.badge_id = b.id
    WHERE eb.user_id = $employeeId
    ORDER BY eb.awarded_at DESC
");

// Get feedback received (from_user_id = employees.employee_id when using HumanCapital)
if (useEmployeesTable($db)) {
    $feedback = $db->query("
        SELECT f.*, COALESCE(e.full_name, 'User') as from_name
        FROM feedback f
        LEFT JOIN employees e ON f.from_user_id = e.employee_id
        WHERE f.to_user_id = $employeeId AND (f.is_anonymous = 0 OR f.is_anonymous IS NULL)
        ORDER BY f.created_at DESC
        LIMIT 5
    ");
} else {
    $feedback = $db->query("
        SELECT f.*, CONCAT(u.first_name, ' ', u.last_name) as from_name
        FROM feedback f
        LEFT JOIN users u ON f.from_user_id = u.id
        WHERE f.to_user_id = $employeeId AND f.is_anonymous = 0
        ORDER BY f.created_at DESC
        LIMIT 5
    ");
}

// Calculate stats
$stats = $db->query("
    SELECT 
        (SELECT AVG(overall_score) FROM performance_reviews WHERE employee_id = $employeeId AND status = 'finalized') as avg_score,
        (SELECT COUNT(*) FROM employee_goals WHERE user_id = $employeeId AND status = 'completed') as completed_goals,
        (SELECT COUNT(*) FROM employee_goals WHERE user_id = $employeeId AND status = 'in_progress') as active_goals,
        (SELECT COUNT(*) FROM employee_badges WHERE user_id = $employeeId) as badge_count
")->fetch_assoc();

require_once '../includes/sidebar_admin.php';
?>
        <?php if (isset($_GET['success']) && $_GET['success'] === 'feedback_sent'): ?>
        <div class="mb-6 p-4 rounded-xl bg-success-50 dark:bg-success-900/20 text-success-800 dark:text-success-200 text-sm">Feedback sent successfully.</div>
        <?php endif; ?>
        <?php if (isset($_GET['success']) && $_GET['success'] === 'updated'): ?>
        <div class="mb-6 p-4 rounded-xl bg-success-50 dark:bg-success-900/20 text-success-800 dark:text-success-200 text-sm">Employee updated successfully.</div>
        <?php endif; ?>
        <!-- Profile Header -->
        <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700 mb-6">
            <div class="flex flex-col md:flex-row md:items-center gap-6">
                <div class="w-24 h-24 rounded-2xl bg-gradient-to-br from-brand-400 to-brand-600 flex items-center justify-center text-white text-3xl font-bold">
                    <?php echo getInitials($employee['first_name'] ?? '', $employee['last_name'] ?? ''); ?>
                </div>
                <div class="flex-1">
                    <div class="flex items-center gap-3 mb-2">
                        <h2 class="text-2xl font-bold text-gray-900 dark:text-white">
                            <?php echo htmlspecialchars($employee['full_name'] ?? trim(($employee['first_name'] ?? '') . ' ' . ($employee['last_name'] ?? ''))); ?>
                        </h2>
                        <span class="px-3 py-1 rounded-full text-xs font-medium <?php $st = $employee['status'] ?? 'active'; echo $st === 'active' ? 'bg-success-100 text-success-700 dark:bg-success-500/20 dark:text-success-400' : 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-400'; ?>">
                            <?php echo ucfirst($st); ?>
                        </span>
                    </div>
                    <p class="text-gray-500 dark:text-gray-400"><?php echo $employee['position'] ?: 'No position'; ?> • <?php echo $employee['department_name'] ?: 'No department'; ?></p>
                    <div class="flex items-center gap-4 mt-3 text-sm text-gray-500 dark:text-gray-400">
                        <span class="flex items-center gap-1">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                            </svg>
                            <?php echo $employee['email']; ?>
                        </span>
                        <?php if ($employee['phone']): ?>
                        <span class="flex items-center gap-1">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"></path>
                            </svg>
                            <?php echo $employee['phone']; ?>
                        </span>
                        <?php endif; ?>
                        <?php if ($employee['hire_date']): ?>
                        <span class="flex items-center gap-1">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                            </svg>
                            Joined <?php echo formatDate($employee['hire_date']); ?>
                        </span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    <div class="text-center p-4 rounded-xl bg-gray-50 dark:bg-gray-700/50">
                        <div class="text-2xl font-bold text-gray-900 dark:text-white"><?php echo $stats['avg_score'] ? round($stats['avg_score'], 1) : '-'; ?></div>
                        <div class="text-xs text-gray-500 dark:text-gray-400">Avg Score</div>
                    </div>
                    <div class="text-center p-4 rounded-xl bg-gray-50 dark:bg-gray-700/50">
                        <div class="text-2xl font-bold text-success-600 dark:text-success-400"><?php echo $stats['completed_goals']; ?></div>
                        <div class="text-xs text-gray-500 dark:text-gray-400">Goals Done</div>
                    </div>
                    <div class="text-center p-4 rounded-xl bg-gray-50 dark:bg-gray-700/50">
                        <div class="text-2xl font-bold text-brand-600 dark:text-brand-400"><?php echo $stats['active_goals']; ?></div>
                        <div class="text-xs text-gray-500 dark:text-gray-400">Active</div>
                    </div>
                    <div class="text-center p-4 rounded-xl bg-gray-50 dark:bg-gray-700/50">
                        <div class="text-2xl font-bold text-warning-600 dark:text-warning-400"><?php echo $stats['badge_count']; ?></div>
                        <div class="text-xs text-gray-500 dark:text-gray-400">Badges</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Performance Reviews -->
            <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Performance Reviews</h3>
                <?php if ($reviews->num_rows > 0): ?>
                <div class="space-y-3">
                    <?php while ($review = $reviews->fetch_assoc()): ?>
                    <div class="flex items-center justify-between p-3 rounded-lg border border-gray-100 dark:border-gray-700">
                        <div>
                            <h4 class="font-medium text-gray-900 dark:text-white"><?php echo $review['cycle_name']; ?></h4>
                            <p class="text-xs text-gray-500 dark:text-gray-400"><?php echo $review['template_name']; ?></p>
                        </div>
                        <div class="text-right">
                            <?php if ($review['overall_score']): ?>
                            <div class="text-lg font-bold text-gray-900 dark:text-white"><?php echo round($review['overall_score'], 1); ?>/5</div>
                            <?php endif; ?>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium <?php echo getStatusBadgeClass($review['status']); ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $review['status'])); ?>
                            </span>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
                <?php else: ?>
                <p class="text-gray-500 dark:text-gray-400 text-center py-4">No reviews yet</p>
                <?php endif; ?>
            </div>

            <!-- Goals -->
            <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Goals</h3>
                <?php if ($goals->num_rows > 0): ?>
                <div class="space-y-3">
                    <?php while ($goal = $goals->fetch_assoc()): ?>
                    <div class="p-3 rounded-lg border border-gray-100 dark:border-gray-700">
                        <div class="flex items-center justify-between mb-2">
                            <h4 class="font-medium text-gray-900 dark:text-white text-sm"><?php echo $goal['title']; ?></h4>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium <?php echo getStatusBadgeClass($goal['status']); ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $goal['status'])); ?>
                            </span>
                        </div>
                        <div class="w-full h-1.5 bg-gray-100 rounded-full dark:bg-gray-700">
                            <div class="h-1.5 rounded-full bg-brand-500" style="width: <?php echo $goal['progress_percentage']; ?>%"></div>
                        </div>
                        <div class="text-xs text-gray-500 dark:text-gray-400 mt-1"><?php echo round($goal['progress_percentage']); ?>% complete</div>
                    </div>
                    <?php endwhile; ?>
                </div>
                <?php else: ?>
                <p class="text-gray-500 dark:text-gray-400 text-center py-4">No goals set</p>
                <?php endif; ?>
            </div>

            <!-- Badges -->
            <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Badges & Recognition</h3>
                <?php if ($badges->num_rows > 0): ?>
                <div class="grid grid-cols-4 gap-3">
                    <?php while ($badge = $badges->fetch_assoc()): ?>
                    <div class="text-center p-3 rounded-lg border border-gray-100 dark:border-gray-700">
                        <div class="text-2xl mb-1"><?php echo $badge['icon'] ?? '🏆'; ?></div>
                        <div class="text-xs font-medium text-gray-900 dark:text-white"><?php echo $badge['name']; ?></div>
                    </div>
                    <?php endwhile; ?>
                </div>
                <?php else: ?>
                <p class="text-gray-500 dark:text-gray-400 text-center py-4">No badges earned</p>
                <?php endif; ?>
            </div>

            <!-- Give feedback (admin) -->
            <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700 mb-6">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Give Feedback</h3>
                <form method="POST" class="space-y-3">
                    <input type="hidden" name="action" value="give_feedback">
                    <input type="hidden" name="to_user_id" value="<?php echo (int)$employeeId; ?>">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Type</label>
                        <select name="feedback_type" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2 text-sm">
                            <option value="recognition">Recognition</option>
                            <option value="praise">Praise</option>
                            <option value="constructive">Constructive</option>
                            <option value="suggestion">Suggestion</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Message</label>
                        <textarea name="content" required rows="3" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2 text-sm" placeholder="Write feedback for this employee..."></textarea>
                    </div>
                    <button type="submit" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-brand-500 text-white text-sm font-medium hover:bg-brand-600">Send feedback</button>
                </form>
            </div>

            <!-- Recent Feedback -->
            <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Recent Feedback</h3>
                <?php if ($feedback->num_rows > 0): ?>
                <div class="space-y-3">
                    <?php while ($fb = $feedback->fetch_assoc()): ?>
                    <div class="p-3 rounded-lg border border-gray-100 dark:border-gray-700">
                        <div class="flex items-center justify-between mb-2">
                            <span class="font-medium text-gray-900 dark:text-white text-sm"><?php echo $fb['from_name']; ?></span>
                            <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-success-100 text-success-700 dark:bg-success-500/20 dark:text-success-400 capitalize">
                                <?php echo $fb['feedback_type']; ?>
                            </span>
                        </div>
                        <p class="text-sm text-gray-600 dark:text-gray-400"><?php echo strlen($fb['content']) > 100 ? substr($fb['content'], 0, 100) . '...' : $fb['content']; ?></p>
                    </div>
                    <?php endwhile; ?>
                </div>
                <?php else: ?>
                <p class="text-gray-500 dark:text-gray-400 text-center py-4">No feedback received</p>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>

<?php require_once '../includes/footer.php'; ?>