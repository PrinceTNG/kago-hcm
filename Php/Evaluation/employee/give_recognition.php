<?php
$pageTitle = 'Give Recognition';
$currentPage = 'feedback';

require_once '../config/database.php';
require_once '../config/use_employees_data.php';

// Start session to get logged-in employee
if (session_status() === PHP_SESSION_NONE) { session_set_cookie_params(['path' => '/', 'lifetime' => 0]); session_start(); }
$_sessionEmpId = $_SESSION['employee_id'] ?? $_SESSION['user_id'] ?? null;

$db = Database::getInstance();

// Resolve current user id from session
if (useEmployeesTable($db)) {
    $e = getCurrentEmployee($db, $_sessionEmpId);
    $userId = $e ? (int)$e['id'] : 0;
} else {
    $r = $db->query("SELECT id FROM users LIMIT 1");
    $userId = ($r && $r->num_rows > 0) ? (int)$r->fetch_assoc()['id'] : 1;
}
if ($userId <= 0) $userId = 1;

// Handle form submission BEFORE any output (so redirect works)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $to_user_id = intval($_POST['to_user_id'] ?? 0);
    $feedback_type = sanitize($_POST['feedback_type'] ?? 'praise');
    $category = sanitize($_POST['category'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $is_anonymous = isset($_POST['is_anonymous']) ? 1 : 0;
    $visibility = sanitize($_POST['visibility'] ?? 'private');

    if ($to_user_id > 0 && $content !== '') {
        // When using employees table, feedback stores employee_id in from_user_id/to_user_id — drop FKs to users so insert succeeds
        if (useEmployeesTable($db)) {
            $fks = $db->query("SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'feedback' AND REFERENCED_TABLE_NAME = 'users'");
            if ($fks && $fks->num_rows > 0) {
                while ($row = $fks->fetch_assoc()) {
                    $name = $row['CONSTRAINT_NAME'];
                    $safeName = '`' . str_replace('`', '``', $name) . '`';
                    @$db->query("ALTER TABLE feedback DROP FOREIGN KEY $safeName");
                }
            }
        }
        $stmt = $db->prepare("INSERT INTO feedback (from_user_id, to_user_id, feedback_type, category, content, is_anonymous, visibility) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("iisssis", $userId, $to_user_id, $feedback_type, $category, $content, $is_anonymous, $visibility);
        if ($stmt->execute()) {
            // When using employees table, notifications.user_id stores employee_id — drop FK to users so insert succeeds
            if (useEmployeesTable($db)) {
                $nfk = @$db->query("SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'notifications' AND REFERENCED_TABLE_NAME = 'users'");
                if ($nfk && $nfk->num_rows > 0) {
                    while ($nrow = $nfk->fetch_assoc()) {
                        $sn = '`' . str_replace('`', '``', $nrow['CONSTRAINT_NAME']) . '`';
                        @$db->query("ALTER TABLE notifications DROP FOREIGN KEY $sn");
                    }
                }
            }
            @$db->query("INSERT INTO notifications (user_id, type, title, message) VALUES ($to_user_id, 'feedback', 'New Feedback Received', 'You have received new feedback from a colleague')");
            header("Location: feedback.php?success=sent");
            exit;
        }
    }
}

require_once '../includes/header.php';

$userId = (int)($currentUser['id'] ?? 0);
if ($userId <= 0 && useEmployeesTable($db)) {
    $e = getCurrentEmployee($db, $_sessionEmpId);
    $userId = $e ? (int)$e['id'] : 0;
}
if ($userId <= 0) {
    $ur = $db->query("SELECT id FROM users LIMIT 1");
    $userId = ($ur && $ur->num_rows > 0) ? (int)$ur->fetch_assoc()['id'] : 1;
}
$db = Database::getInstance();

// Get colleagues (from HumanCapital employees when available)
if (useEmployeesTable($db)) {
    $colleagues = $db->query("SELECT employee_id AS id, full_name, position, department FROM employees WHERE status = 'active' ORDER BY full_name");
} else {
    $colleagues = $db->query("SELECT id, first_name, last_name, position, department_id FROM users WHERE id != " . (int)$userId . " AND status = 'active' ORDER BY first_name, last_name");
}
if (!$colleagues) {
    $colleagues = $db->query("SELECT 0 AS id, '' AS full_name, '' AS position, '' AS department WHERE 0");
}
$colleaguesList = [];
if ($colleagues) {
    while ($c = $colleagues->fetch_assoc()) {
        if ((int)($c['id'] ?? 0) !== (int)$userId) {
            $colleaguesList[] = $c;
        }
    }
}

require_once '../includes/sidebar_employee.php';
?>
        <!-- Page header with page-specific action -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <h1 class="text-xl font-bold text-gray-900 dark:text-white">Give Recognition</h1>
            <a href="feedback.php" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg border border-gray-200 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50 dark:bg-gray-800 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700 transition shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                View my feedback
            </a>
        </div>

        <div class="max-w-2xl mx-auto">
            <form method="POST" class="space-y-6">
                <!-- Recipient -->
                <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Who would you like to recognize?</h2>
                    
                    <select name="to_user_id" <?php echo empty($colleaguesList) ? 'disabled' : ''; ?> <?php echo empty($colleaguesList) ? '' : 'required'; ?>
                            class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 focus:ring-2 focus:ring-brand-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                        <option value=""><?php echo empty($colleaguesList) ? 'No other colleagues to recognize' : 'Select a colleague'; ?></option>
                        <?php foreach ($colleaguesList as $colleague): ?>
                        <option value="<?php echo (int)$colleague['id']; ?>">
                            <?php echo htmlspecialchars($colleague['full_name'] ?? trim(($colleague['first_name'] ?? '') . ' ' . ($colleague['last_name'] ?? ''))); ?>
                            <?php if (!empty($colleague['position'])): ?>(<?php echo htmlspecialchars($colleague['position']); ?>)<?php endif; ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (empty($colleaguesList)): ?>
                    <p class="text-sm text-amber-600 dark:text-amber-400 mt-2">Add more active employees in the system to give recognition.</p>
                    <?php endif; ?>
                </div>

                <!-- Feedback Type -->
                <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Type of feedback</h2>
                    
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                        <label class="cursor-pointer">
                            <input type="radio" name="feedback_type" value="praise" class="hidden peer" checked>
                            <div class="p-4 text-center rounded-xl border-2 border-gray-200 peer-checked:border-success-500 peer-checked:bg-success-50 dark:border-gray-600 dark:peer-checked:border-success-500 dark:peer-checked:bg-success-500/10 transition">
                                <span class="text-2xl mb-2 block">👏</span>
                                <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Praise</span>
                            </div>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="feedback_type" value="recognition" class="hidden peer">
                            <div class="p-4 text-center rounded-xl border-2 border-gray-200 peer-checked:border-warning-500 peer-checked:bg-warning-50 dark:border-gray-600 dark:peer-checked:border-warning-500 dark:peer-checked:bg-warning-500/10 transition">
                                <span class="text-2xl mb-2 block">🌟</span>
                                <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Recognition</span>
                            </div>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="feedback_type" value="constructive" class="hidden peer">
                            <div class="p-4 text-center rounded-xl border-2 border-gray-200 peer-checked:border-brand-500 peer-checked:bg-brand-50 dark:border-gray-600 dark:peer-checked:border-brand-500 dark:peer-checked:bg-brand-500/10 transition">
                                <span class="text-2xl mb-2 block">💡</span>
                                <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Constructive</span>
                            </div>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="feedback_type" value="suggestion" class="hidden peer">
                            <div class="p-4 text-center rounded-xl border-2 border-gray-200 peer-checked:border-purple-500 peer-checked:bg-purple-50 dark:border-gray-600 dark:peer-checked:border-purple-500 dark:peer-checked:bg-purple-500/10 transition">
                                <span class="text-2xl mb-2 block">💭</span>
                                <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Suggestion</span>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Category & Content -->
                <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Your message</h2>
                    
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Category (optional)</label>
                            <select name="category"
                                    class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 focus:ring-2 focus:ring-brand-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                <option value="">Select category</option>
                                <option value="Teamwork">Teamwork</option>
                                <option value="Leadership">Leadership</option>
                                <option value="Innovation">Innovation</option>
                                <option value="Communication">Communication</option>
                                <option value="Problem Solving">Problem Solving</option>
                                <option value="Customer Focus">Customer Focus</option>
                                <option value="Technical Skills">Technical Skills</option>
                                <option value="Mentorship">Mentorship</option>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Message *</label>
                            <textarea name="content" rows="5" required
                                      class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 placeholder-gray-400 focus:ring-2 focus:ring-brand-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                                      placeholder="Share specific examples and the impact of their actions..."></textarea>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Be specific about what they did and why it mattered</p>
                        </div>
                    </div>
                </div>

                <!-- Options -->
                <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Options</h2>
                    
                    <div class="space-y-4">
                        <label class="flex items-center gap-3 cursor-pointer">
                            <input type="checkbox" name="is_anonymous" 
                                   class="w-5 h-5 rounded border-gray-300 text-brand-500 focus:ring-brand-500">
                            <div>
                                <span class="font-medium text-gray-900 dark:text-white">Send anonymously</span>
                                <p class="text-sm text-gray-500 dark:text-gray-400">Your name won't be shown to the recipient</p>
                            </div>
                        </label>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Visibility</label>
                            <select name="visibility"
                                    class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 focus:ring-2 focus:ring-brand-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                <option value="private">Private (only recipient can see)</option>
                                <option value="manager">Visible to recipient's manager</option>
                                <option value="team">Visible to team</option>
                                <option value="public">Public (visible to everyone)</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Submit -->
                <div class="flex items-center justify-end gap-4">
                    <a href="feedback.php" class="px-6 py-3 rounded-lg border border-gray-200 text-gray-700 text-sm font-medium hover:bg-gray-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700">
                        Cancel
                    </a>
                    <button type="submit" <?php echo empty($colleaguesList) ? 'disabled' : ''; ?> class="px-6 py-3 rounded-lg bg-brand-500 text-white text-sm font-medium hover:bg-brand-600 disabled:opacity-50 disabled:cursor-not-allowed">
                        Send Feedback
                    </button>
                </div>
            </form>
        </div>
    </main>
</div>

<?php require_once '../includes/footer.php'; ?>