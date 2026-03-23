<?php
$pageTitle = 'Goal Details';
$currentPage = 'goals';

require_once '../config/database.php';
require_once '../includes/header.php';

$userId = $currentUser['id'];
$db = Database::getInstance();

$goal_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($goal_id < 1) {
    header('Location: my_goals.php');
    exit;
}

// Load goal (only this user's goals)
$stmt = $db->prepare("SELECT * FROM employee_goals WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $goal_id, $userId);
$stmt->execute();
$result = $stmt->get_result();
$goal = $result->fetch_assoc();

if (!$goal) {
    header('Location: my_goals.php?error=notfound');
    exit;
}

// Load goal updates (check-ins)
$updatesResult = @$db->query("
    SELECT * FROM goal_updates 
    WHERE goal_id = $goal_id 
    ORDER BY created_at DESC 
    LIMIT 20
");
$updates = [];
if ($updatesResult) {
    while ($row = $updatesResult->fetch_assoc()) {
        $updates[] = $row;
    }
}

// Load milestones if table exists
$milestonesResult = @$db->query("
    SELECT * FROM goal_milestones 
    WHERE goal_id = $goal_id 
    ORDER BY due_date ASC
");
$milestones = [];
if ($milestonesResult) {
    while ($row = $milestonesResult->fetch_assoc()) {
        $milestones[] = $row;
    }
}

require_once '../includes/sidebar_employee.php';
?>
        <div class="max-w-3xl mx-auto">
            <!-- Goal header -->
            <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700 mb-6">
                <div class="flex items-start justify-between gap-4 mb-4">
                    <div>
                        <h2 class="text-xl font-semibold text-gray-900 dark:text-white mb-2"><?php echo htmlspecialchars($goal['title']); ?></h2>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?php echo getStatusBadgeClass($goal['status']); ?>">
                            <?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $goal['status']))); ?>
                        </span>
                        <span class="ml-2 inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300 capitalize">
                            <?php echo htmlspecialchars($goal['category']); ?>
                        </span>
                        <span class="ml-2 inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300 capitalize">
                            <?php echo htmlspecialchars($goal['priority']); ?> priority
                        </span>
                    </div>
                    <span class="text-2xl font-bold text-brand-600 dark:text-brand-400 shrink-0"><?php echo round($goal['progress_percentage']); ?>%</span>
                </div>

                <?php if (!empty($goal['description'])): ?>
                <p class="text-sm text-gray-600 dark:text-gray-400 mb-4"><?php echo nl2br(htmlspecialchars($goal['description'])); ?></p>
                <?php endif; ?>

                <div class="h-2 rounded-full bg-gray-100 dark:bg-gray-700 mb-6">
                    <div class="h-full rounded-full bg-brand-500 transition-all" style="width: <?php echo min(100, max(0, (float)$goal['progress_percentage'])); ?>%"></div>
                </div>

                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm">
                    <?php if ($goal['target_value'] !== null && $goal['target_value'] != ''): ?>
                    <div>
                        <span class="block text-xs text-gray-500 dark:text-gray-400">Target</span>
                        <span class="font-medium text-gray-900 dark:text-white"><?php echo htmlspecialchars($goal['target_value'] . ' ' . ($goal['unit'] ?? '')); ?></span>
                    </div>
                    <?php endif; ?>
                    <div>
                        <span class="block text-xs text-gray-500 dark:text-gray-400">Current</span>
                        <span class="font-medium text-gray-900 dark:text-white"><?php echo htmlspecialchars(($goal['current_value'] ?? 0) . ' ' . ($goal['unit'] ?? '')); ?></span>
                    </div>
                    <?php if (!empty($goal['due_date'])): ?>
                    <div>
                        <span class="block text-xs text-gray-500 dark:text-gray-400">Due Date</span>
                        <span class="font-medium text-gray-900 dark:text-white"><?php echo formatDate($goal['due_date']); ?></span>
                    </div>
                    <?php endif; ?>
                    <div>
                        <span class="block text-xs text-gray-500 dark:text-gray-400">Created</span>
                        <span class="font-medium text-gray-900 dark:text-white"><?php echo formatDate($goal['created_at']); ?></span>
                    </div>
                    <?php if ($goal['weight'] > 0): ?>
                    <div>
                        <span class="block text-xs text-gray-500 dark:text-gray-400">Weight</span>
                        <span class="font-medium text-gray-900 dark:text-white"><?php echo (int)$goal['weight']; ?>%</span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Update Progress (inline form) -->
            <?php if ($goal['status'] === 'in_progress' || $goal['status'] === 'approved'): ?>
            <div id="progress-form-section" class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700 mb-6">
                <h3 class="text-base font-semibold text-gray-900 dark:text-white mb-4">Update Progress</h3>
                <form id="progressFormDetail" class="space-y-4">
                    <input type="hidden" name="goal_id" value="<?php echo (int)$goal['id']; ?>">
                    <input type="hidden" name="user_id" value="<?php echo (int)$userId; ?>">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Progress (%)</label>
                        <input type="range" name="progress" id="progress_slider_detail" min="0" max="100" value="<?php echo (int)$goal['progress_percentage']; ?>"
                               class="w-full h-2 bg-gray-200 rounded-lg appearance-none cursor-pointer dark:bg-gray-700">
                        <span id="progress_value_detail" class="text-sm font-medium text-brand-600 dark:text-brand-400"><?php echo round($goal['progress_percentage']); ?>%</span>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Note (optional)</label>
                        <textarea name="note" rows="2" class="w-full px-4 py-2 rounded-lg border border-gray-200 bg-white text-gray-900 dark:bg-gray-700 dark:border-gray-600 dark:text-white" placeholder="Add a quick update..."></textarea>
                    </div>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-brand-500 text-white text-sm font-medium hover:bg-brand-600">Save Progress</button>
                </form>
            </div>
            <?php endif; ?>

            <!-- Activity / Updates -->
            <?php if (!empty($updates)): ?>
            <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700 mb-6">
                <h3 class="text-base font-semibold text-gray-900 dark:text-white mb-4">Activity</h3>
                <ul class="space-y-4">
                    <?php foreach ($updates as $u): ?>
                    <li class="flex gap-3 pb-4 border-b border-gray-100 dark:border-gray-700 last:border-0 last:pb-0">
                        <div class="w-2 h-2 mt-1.5 rounded-full bg-brand-500 shrink-0"></div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm text-gray-900 dark:text-white"><?php echo htmlspecialchars($u['content']); ?></p>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                                <?php echo ucfirst(str_replace('_', ' ', $u['update_type'])); ?>
                                <?php if ($u['progress_value'] !== null): ?> · <?php echo $u['progress_value']; ?>%<?php endif; ?>
                                · <?php echo formatDate($u['created_at']); ?>
                            </p>
                        </div>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>

            <!-- Milestones -->
            <?php if (!empty($milestones)): ?>
            <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                <h3 class="text-base font-semibold text-gray-900 dark:text-white mb-4">Milestones</h3>
                <ul class="space-y-3">
                    <?php foreach ($milestones as $m): ?>
                    <li class="flex items-center gap-3 p-3 rounded-lg bg-gray-50 dark:bg-gray-700/50">
                        <span class="inline-flex px-2 py-0.5 rounded text-xs font-medium <?php echo getStatusBadgeClass($m['status'] ?? 'pending'); ?>">
                            <?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $m['status'] ?? 'pending'))); ?>
                        </span>
                        <span class="font-medium text-gray-900 dark:text-white"><?php echo htmlspecialchars($m['title']); ?></span>
                        <?php if (!empty($m['due_date'])): ?>
                        <span class="text-sm text-gray-500 dark:text-gray-400">Due <?php echo formatDate($m['due_date']); ?></span>
                        <?php endif; ?>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>

            <div class="mt-6">
                <a href="my_goals.php" class="inline-flex items-center gap-2 text-sm font-medium text-brand-600 hover:text-brand-700 dark:text-brand-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                    </svg>
                    Back to My Goals
                </a>
            </div>
        </div>
    </main>
</div>

<script>
(function() {
    var slider = document.getElementById('progress_slider_detail');
    var display = document.getElementById('progress_value_detail');
    if (slider && display) {
        slider.addEventListener('input', function() {
            display.textContent = this.value + '%';
        });
    }
    var form = document.getElementById('progressFormDetail');
    if (form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            var formData = new FormData(this);
            formData.append('progress', document.getElementById('progress_slider_detail').value);
            formData.append('current_value', document.getElementById('progress_slider_detail').value);
            fetch('../api/update_goal_progress.php', { method: 'POST', body: formData })
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Error: ' + (data.message || 'Could not update progress'));
                    }
                })
                .catch(function() { alert('Network error'); });
        });
    }
})();
</script>

<?php require_once '../includes/footer.php'; ?>
