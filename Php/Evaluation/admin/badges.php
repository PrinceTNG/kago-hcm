<?php
$pageTitle = 'Badges & Awards';
$currentPage = 'badges';

require_once '../config/database.php';
require_once '../config/use_employees_data.php';

$db = Database::getInstance();
$useEmployees = useEmployeesTable($db);

// Awarded_by: use first active employee when using employees table, else first user
if ($useEmployees) {
    $adminRes = $db->query("SELECT employee_id FROM employees WHERE status = 'active' ORDER BY employee_id ASC LIMIT 1");
    $adminId = ($adminRes && $adminRes->num_rows > 0) ? (int)$adminRes->fetch_assoc()['employee_id'] : 0;
} else {
    $userRes = $db->query("SELECT id FROM users LIMIT 1");
    $adminId = ($userRes && $userRes->num_rows > 0) ? (int)$userRes->fetch_assoc()['id'] : 1;
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'create_badge') {
        $name = trim(sanitize($_POST['name'] ?? ''));
        $description = trim(sanitize($_POST['description'] ?? ''));
        $icon = trim(sanitize($_POST['icon'] ?? '🏆'));
        $category = trim(sanitize($_POST['category'] ?? 'general'));
        $points = isset($_POST['points']) ? (int)$_POST['points'] : 0;
        if ($name !== '') {
            $stmt = $db->prepare("INSERT INTO badges (name, description, icon, category, points, is_active) VALUES (?, ?, ?, ?, ?, 1)");
            $stmt->bind_param("ssssi", $name, $description, $icon, $category, $points);
            if ($stmt->execute()) {
                $message = 'Badge created.';
            } else {
                $error = 'Could not create badge.';
            }
        } else {
            $error = 'Badge name is required.';
        }
    } elseif (isset($_POST['action']) && $_POST['action'] === 'award_badge') {
        // user_id in form = employee_id when using employees table, else users.id
        $user_id = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
        $badge_id = isset($_POST['badge_id']) ? (int)$_POST['badge_id'] : 0;
        $reason = trim(sanitize($_POST['reason'] ?? ''));
        if ($user_id > 0 && $badge_id > 0) {
            $stmt = $db->prepare("INSERT INTO employee_badges (user_id, badge_id, awarded_by, reason) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("iiis", $user_id, $badge_id, $adminId, $reason);
            if ($stmt->execute()) {
                $message = 'Badge awarded.';
            } else {
                $error = 'Could not award badge.';
            }
        } else {
            $error = 'Please select an employee and a badge.';
        }
    }
    if ($message || $error) {
        header('Location: badges.php?' . ($message ? 'success=1' : 'error=1'));
        exit;
    }
}

require_once '../includes/header.php';

$db = Database::getInstance();
$useEmployees = useEmployeesTable($db);

if (isset($_GET['success'])) {
    $message = 'Action completed successfully.';
}
if (isset($_GET['error'])) {
    $error = 'Something went wrong. Please try again.';
}

$badgesResult = $db->query("
    SELECT b.*, COUNT(eb.id) as award_count
    FROM badges b
    LEFT JOIN employee_badges eb ON eb.badge_id = b.id
    WHERE b.is_active = 1
    GROUP BY b.id
    ORDER BY b.category, b.name
");
$badges = [];
if ($badgesResult) {
    while ($row = $badgesResult->fetch_assoc()) {
        $badges[] = $row;
    }
}

// Recent awards: join employees table when in use (user_id = employee_id, awarded_by = employee_id)
if ($useEmployees) {
    $awardsResult = $db->query("
        SELECT eb.*, b.name as badge_name, b.icon, b.points,
               e.full_name as employee_name,
               COALESCE(a.full_name, 'Admin') as awarded_by_name
        FROM employee_badges eb
        JOIN badges b ON eb.badge_id = b.id
        LEFT JOIN employees e ON eb.user_id = e.employee_id
        LEFT JOIN employees a ON eb.awarded_by = a.employee_id
        ORDER BY eb.awarded_at DESC
        LIMIT 50
    ");
} else {
    $awardsResult = $db->query("
        SELECT eb.*, b.name as badge_name, b.icon, b.points,
               CONCAT(u.first_name, ' ', u.last_name) as employee_name,
               CONCAT(a.first_name, ' ', a.last_name) as awarded_by_name
        FROM employee_badges eb
        JOIN badges b ON eb.badge_id = b.id
        JOIN users u ON eb.user_id = u.id
        LEFT JOIN users a ON eb.awarded_by = a.id
        ORDER BY eb.awarded_at DESC
        LIMIT 50
    ");
}
$awards = [];
if ($awardsResult) {
    while ($row = $awardsResult->fetch_assoc()) {
        $awards[] = $row;
    }
}

// Employee dropdown for award: from employees table when in use (same as employer)
if ($useEmployees) {
    $usersForAward = $db->query("SELECT employee_id AS id, full_name FROM employees WHERE status = 'active' ORDER BY full_name");
} else {
    $usersForAward = $db->query("SELECT id, first_name, last_name FROM users ORDER BY first_name, last_name");
}
$badgesForAward = $db->query("SELECT id, name FROM badges WHERE is_active = 1 ORDER BY name");

require_once '../includes/sidebar_admin.php';
?>
        <?php if ($message): ?>
        <div class="mb-6 p-4 rounded-lg bg-success-50 border border-success-200 dark:bg-success-900/20 dark:border-success-800">
            <p class="text-sm text-success-700 dark:text-success-400"><?php echo htmlspecialchars($message); ?></p>
        </div>
        <?php endif; ?>
        <?php if ($error): ?>
        <div class="mb-6 p-4 rounded-lg bg-error-50 border border-error-200 dark:bg-error-900/20 dark:border-error-800">
            <p class="text-sm text-error-700 dark:text-error-400"><?php echo htmlspecialchars($error); ?></p>
        </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
            <!-- Create badge -->
            <div class="bg-white rounded-2xl border border-gray-100 dark:bg-gray-800 dark:border-gray-700 overflow-hidden">
                <div class="p-4 border-b border-gray-100 dark:border-gray-700">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Create badge</h2>
                </div>
                <form method="post" class="p-6">
                    <input type="hidden" name="action" value="create_badge">
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Name</label>
                            <input type="text" name="name" required class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Description</label>
                            <textarea name="description" rows="2" class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white"></textarea>
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Icon (emoji)</label>
                                <input type="text" name="icon" value="🏆" maxlength="10" class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Points</label>
                                <input type="number" name="points" value="50" min="0" class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Category</label>
                            <input type="text" name="category" value="general" placeholder="e.g. performance, collaboration" class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                        </div>
                        <button type="submit" class="px-4 py-2 rounded-lg bg-brand-500 text-white text-sm font-medium hover:bg-brand-600">Create badge</button>
                    </div>
                </form>
            </div>

            <!-- Award badge -->
            <div class="bg-white rounded-2xl border border-gray-100 dark:bg-gray-800 dark:border-gray-700 overflow-hidden">
                <div class="p-4 border-b border-gray-100 dark:border-gray-700">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Award badge to employee</h2>
                </div>
                <form method="post" class="p-6">
                    <input type="hidden" name="action" value="award_badge">
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Employee</label>
                            <select name="user_id" required class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                <option value="">Select employee</option>
                                <?php if ($usersForAward): while ($u = $usersForAward->fetch_assoc()): ?>
                                <option value="<?php echo (int)$u['id']; ?>"><?php echo htmlspecialchars($u['full_name'] ?? trim(($u['first_name'] ?? '') . ' ' . ($u['last_name'] ?? ''))); ?></option>
                                <?php endwhile; endif; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Badge</label>
                            <select name="badge_id" required class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                <option value="">Select badge</option>
                                <?php if ($badgesForAward): while ($b = $badgesForAward->fetch_assoc()): ?>
                                <option value="<?php echo (int)$b['id']; ?>"><?php echo htmlspecialchars($b['name']); ?></option>
                                <?php endwhile; endif; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Reason (optional)</label>
                            <textarea name="reason" rows="2" class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white"></textarea>
                        </div>
                        <button type="submit" class="px-4 py-2 rounded-lg bg-warning-500 text-white text-sm font-medium hover:bg-warning-600">Award badge</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Badges list -->
        <div class="bg-white rounded-2xl border border-gray-100 dark:bg-gray-800 dark:border-gray-700 overflow-hidden mb-6">
            <div class="p-4 border-b border-gray-100 dark:border-gray-700">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Badges</h2>
            </div>
            <?php if (!empty($badges)): ?>
            <div class="p-4 grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4">
                <?php foreach ($badges as $b): ?>
                <div class="p-4 rounded-xl border border-gray-100 dark:border-gray-700 text-center">
                    <div class="text-3xl mb-2"><?php echo htmlspecialchars($b['icon'] ?? '🏆'); ?></div>
                    <h4 class="font-semibold text-gray-900 dark:text-white text-sm"><?php echo htmlspecialchars($b['name']); ?></h4>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1"><?php echo (int)$b['award_count']; ?> awarded</p>
                    <p class="text-xs text-warning-600 dark:text-warning-400 mt-0.5"><?php echo (int)$b['points']; ?> pts</p>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="p-12 text-center text-gray-500 dark:text-gray-400">No badges yet. Create one above.</div>
            <?php endif; ?>
        </div>

        <!-- Recent awards -->
        <div class="bg-white rounded-2xl border border-gray-100 dark:bg-gray-800 dark:border-gray-700 overflow-hidden">
            <div class="p-4 border-b border-gray-100 dark:border-gray-700">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Recent awards</h2>
            </div>
            <?php if (!empty($awards)): ?>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-700/50">
                            <th class="text-left p-4 text-xs font-medium text-gray-500 uppercase tracking-wider">Employee</th>
                            <th class="text-left p-4 text-xs font-medium text-gray-500 uppercase tracking-wider">Badge</th>
                            <th class="text-left p-4 text-xs font-medium text-gray-500 uppercase tracking-wider">Awarded by</th>
                            <th class="text-left p-4 text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        <?php foreach ($awards as $a): ?>
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                            <td class="p-4">
                                <a href="employee_detail.php?id=<?php echo (int)$a['user_id']; ?>" class="font-medium text-brand-600 hover:text-brand-700 dark:text-brand-400"><?php echo htmlspecialchars($a['employee_name']); ?></a>
                            </td>
                            <td class="p-4">
                                <span class="inline-flex items-center gap-1"><?php echo htmlspecialchars($a['icon'] ?? '🏆'); ?> <?php echo htmlspecialchars($a['badge_name']); ?></span>
                            </td>
                            <td class="p-4 text-sm text-gray-600 dark:text-gray-400"><?php echo htmlspecialchars($a['awarded_by_name'] ?? '—'); ?></td>
                            <td class="p-4 text-sm text-gray-500 dark:text-gray-400"><?php echo formatDate($a['awarded_at'], 'M d, Y'); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="p-12 text-center text-gray-500 dark:text-gray-400">No awards yet. Award a badge above.</div>
            <?php endif; ?>
        </div>
    </main>
</div>

<?php require_once '../includes/footer.php'; ?>
