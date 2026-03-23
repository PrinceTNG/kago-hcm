<?php
$pageTitle = 'Feedback';
$currentPage = 'feedback';

require_once '../config/database.php';
require_once '../config/use_employees_data.php';
require_once '../includes/header.php';

$db = Database::getInstance();
$userId = (int)($currentUser['id'] ?? 0);
if ($userId <= 0 && useEmployeesTable($db)) {
    $sessionEmpId = $_SESSION['employee_id'] ?? $_SESSION['user_id'] ?? null;
    $e = getCurrentEmployee($db, $sessionEmpId);
    $userId = $e ? (int)$e['id'] : 0;
}
if ($userId <= 0) {
    $ur = $db->query("SELECT id FROM users LIMIT 1");
    $userId = ($ur && $ur->num_rows > 0) ? (int)$ur->fetch_assoc()['id'] : 1;
}

if (useEmployeesTable($db)) {
    $receivedFeedback = $db->query("
        SELECT f.*, CASE WHEN f.is_anonymous = 1 THEN 'Anonymous' ELSE COALESCE(e.full_name, 'User') END as from_name, e.position as from_position
        FROM feedback f LEFT JOIN employees e ON f.from_user_id = e.employee_id
        WHERE f.to_user_id = " . (int)$userId . " ORDER BY f.created_at DESC
    ");
    $givenFeedback = $db->query("
        SELECT f.*, COALESCE(e.full_name, 'User') as to_name, e.position as to_position
        FROM feedback f LEFT JOIN employees e ON f.to_user_id = e.employee_id
        WHERE f.from_user_id = " . (int)$userId . " ORDER BY f.created_at DESC
    ");
} else {
    $receivedFeedback = $db->query("
        SELECT f.*, CASE WHEN f.is_anonymous = 1 THEN 'Anonymous' ELSE CONCAT(u.first_name, ' ', u.last_name) END as from_name, u.position as from_position
        FROM feedback f LEFT JOIN users u ON f.from_user_id = u.id
        WHERE f.to_user_id = " . (int)$userId . " ORDER BY f.created_at DESC
    ");
    $givenFeedback = $db->query("
        SELECT f.*, CONCAT(u.first_name, ' ', u.last_name) as to_name, u.position as to_position
        FROM feedback f JOIN users u ON f.to_user_id = u.id
        WHERE f.from_user_id = " . (int)$userId . " ORDER BY f.created_at DESC
    ");
}
if (!$receivedFeedback) $receivedFeedback = $db->query("SELECT NULL as id LIMIT 0");
if (!$givenFeedback) $givenFeedback = $db->query("SELECT NULL as id LIMIT 0");

require_once '../includes/sidebar_employee.php';
?>
        <!-- Page header with page-specific action -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <h1 class="text-xl font-bold text-gray-900 dark:text-white">My Feedback</h1>
            <a href="give_recognition.php" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-brand-500 text-sm font-medium text-white hover:bg-brand-600 transition shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path></svg>
                Give Recognition
            </a>
        </div>

        <!-- Tabs -->
        <div x-data="{ activeTab: 'received' }" class="space-y-6">
            <div class="flex gap-2 border-b border-gray-200 dark:border-gray-700">
                <button @click="activeTab = 'received'" 
                        :class="activeTab === 'received' ? 'border-brand-500 text-brand-600' : 'border-transparent text-gray-500 hover:text-gray-700'"
                        class="px-4 py-3 text-sm font-medium border-b-2 -mb-px">
                    Received (<?php echo $receivedFeedback->num_rows; ?>)
                </button>
                <button @click="activeTab = 'given'" 
                        :class="activeTab === 'given' ? 'border-brand-500 text-brand-600' : 'border-transparent text-gray-500 hover:text-gray-700'"
                        class="px-4 py-3 text-sm font-medium border-b-2 -mb-px">
                    Given (<?php echo $givenFeedback->num_rows; ?>)
                </button>
            </div>

            <!-- Received Feedback -->
            <div x-show="activeTab === 'received'" class="space-y-4">
                <?php if ($receivedFeedback->num_rows > 0): ?>
                    <?php while ($fb = $receivedFeedback->fetch_assoc()): ?>
                    <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                        <div class="flex items-start justify-between mb-4">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-full bg-gray-100 dark:bg-gray-700 flex items-center justify-center">
                                    <?php if ($fb['feedback_type'] === 'praise'): ?>
                                    <span class="text-xl">👏</span>
                                    <?php elseif ($fb['feedback_type'] === 'recognition'): ?>
                                    <span class="text-xl">🌟</span>
                                    <?php elseif ($fb['feedback_type'] === 'constructive'): ?>
                                    <span class="text-xl">💡</span>
                                    <?php else: ?>
                                    <span class="text-xl">💬</span>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <h4 class="font-medium text-gray-900 dark:text-white"><?php echo $fb['from_name']; ?></h4>
                                    <?php if (!$fb['is_anonymous'] && $fb['from_position']): ?>
                                    <p class="text-xs text-gray-500 dark:text-gray-400"><?php echo $fb['from_position']; ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="px-2.5 py-1 rounded-full text-xs font-medium capitalize
                                    <?php 
                                    switch($fb['feedback_type']) {
                                        case 'praise': echo 'bg-success-100 text-success-700 dark:bg-success-500/20 dark:text-success-400'; break;
                                        case 'recognition': echo 'bg-warning-100 text-warning-700 dark:bg-warning-500/20 dark:text-warning-400'; break;
                                        case 'constructive': echo 'bg-brand-100 text-brand-700 dark:bg-brand-500/20 dark:text-brand-400'; break;
                                        default: echo 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-400';
                                    }
                                    ?>">
                                    <?php echo $fb['feedback_type']; ?>
                                </span>
                                <span class="text-xs text-gray-500 dark:text-gray-400"><?php echo formatDate($fb['created_at'], 'M d, Y'); ?></span>
                            </div>
                        </div>
                        <p class="text-gray-700 dark:text-gray-300"><?php echo nl2br(htmlspecialchars($fb['content'])); ?></p>
                        <?php if ($fb['category']): ?>
                        <div class="mt-3">
                            <span class="inline-flex items-center px-2 py-1 rounded bg-gray-100 text-xs text-gray-600 dark:bg-gray-700 dark:text-gray-400">
                                <?php echo $fb['category']; ?>
                            </span>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                <div class="bg-white rounded-2xl p-12 border border-gray-100 dark:bg-gray-800 dark:border-gray-700 text-center">
                    <div class="w-16 h-16 rounded-full bg-gray-100 dark:bg-gray-700 flex items-center justify-center mx-auto mb-4">
                        <span class="text-3xl">💬</span>
                    </div>
                    <h3 class="text-lg font-medium text-gray-900 dark:text-white">No feedback received yet</h3>
                    <p class="text-gray-500 dark:text-gray-400 mt-2">Feedback from your colleagues will appear here</p>
                </div>
                <?php endif; ?>
            </div>

            <!-- Given Feedback -->
            <div x-show="activeTab === 'given'" class="space-y-4">
                <?php if ($givenFeedback->num_rows > 0): ?>
                    <?php while ($fb = $givenFeedback->fetch_assoc()): ?>
                    <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                        <div class="flex items-start justify-between mb-4">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-full bg-brand-100 dark:bg-brand-500/20 flex items-center justify-center text-brand-600 dark:text-brand-400 font-medium">
                                    <?php echo getInitials(explode(' ', $fb['to_name'])[0], explode(' ', $fb['to_name'])[1] ?? ''); ?>
                                </div>
                                <div>
                                    <h4 class="font-medium text-gray-900 dark:text-white">To: <?php echo $fb['to_name']; ?></h4>
                                    <p class="text-xs text-gray-500 dark:text-gray-400"><?php echo $fb['to_position']; ?></p>
                                </div>
                            </div>
                            <span class="text-xs text-gray-500 dark:text-gray-400"><?php echo formatDate($fb['created_at'], 'M d, Y'); ?></span>
                        </div>
                        <p class="text-gray-700 dark:text-gray-300"><?php echo nl2br(htmlspecialchars($fb['content'])); ?></p>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                <div class="bg-white rounded-2xl p-12 border border-gray-100 dark:bg-gray-800 dark:border-gray-700 text-center">
                    <div class="w-16 h-16 rounded-full bg-gray-100 dark:bg-gray-700 flex items-center justify-center mx-auto mb-4">
                        <span class="text-3xl">✉️</span>
                    </div>
                    <h3 class="text-lg font-medium text-gray-900 dark:text-white">No feedback given yet</h3>
                    <p class="text-gray-500 dark:text-gray-400 mt-2">Start recognizing your colleagues' great work!</p>
                    <a href="give_recognition.php" class="inline-flex items-center gap-2 mt-4 px-4 py-2 rounded-lg bg-brand-500 text-white text-sm font-medium hover:bg-brand-600">
                        Give Feedback
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>

<?php require_once '../includes/footer.php'; ?>