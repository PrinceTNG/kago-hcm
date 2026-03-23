<?php
$pageTitle = 'My Competencies';
$currentPage = 'competencies';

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

// When using employees table, allow employee_competencies.user_id to store employee_id (drop FK to users if present)
if (useEmployeesTable($db)) {
    $fk = @$db->query("SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'employee_competencies' AND REFERENCED_TABLE_NAME = 'users' LIMIT 1");
    if ($fk && $fk->num_rows > 0) {
        $name = $fk->fetch_assoc()['CONSTRAINT_NAME'];
        $safeName = '`' . str_replace('`', '``', $name) . '`';
        @$db->query("ALTER TABLE employee_competencies DROP FOREIGN KEY $safeName");
    }
}

// Get all competencies with employee's current/target levels (user_id = employee_id when using employees)
$competenciesResult = @$db->query("
    SELECT c.*, ec.current_level, ec.target_level, ec.notes
    FROM competencies c
    LEFT JOIN employee_competencies ec ON ec.competency_id = c.id AND ec.user_id = " . $userId . "
    ORDER BY c.category, c.name
");

// Group competencies by category (handle query failure)
$competencyGroups = [];
if ($competenciesResult) {
    while ($comp = $competenciesResult->fetch_assoc()) {
        $category = $comp['category'] ?? 'core';
        if (!isset($competencyGroups[$category])) {
            $competencyGroups[$category] = [];
        }
        $competencyGroups[$category][] = $comp;
    }
}

require_once '../includes/sidebar_employee.php';
?>
        <div class="max-w-4xl mx-auto">
            <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">View your competency levels and progress. Competencies are assessed by your manager and linked to your development plan.</p>

            <div class="flex flex-wrap items-center gap-3 mb-6">
                <a href="give_recognition.php" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl border border-gray-200 bg-white dark:bg-gray-800 dark:border-gray-700 text-gray-700 dark:text-gray-300 text-sm font-medium hover:bg-gray-50 dark:hover:bg-gray-700">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path></svg>
                    Give Recognition
                </a>
                <a href="development.php" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl border border-gray-200 bg-white dark:bg-gray-800 dark:border-gray-700 text-gray-700 dark:text-gray-300 text-sm font-medium hover:bg-gray-50 dark:hover:bg-gray-700">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
                    Development Plan
                </a>
                <a href="self_assessment.php" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl border border-gray-200 bg-white dark:bg-gray-800 dark:border-gray-700 text-gray-700 dark:text-gray-300 text-sm font-medium hover:bg-gray-50 dark:hover:bg-gray-700">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    Self Assessment
                </a>
                <a href="feedback.php" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl border border-gray-200 bg-white dark:bg-gray-800 dark:border-gray-700 text-gray-700 dark:text-gray-300 text-sm font-medium hover:bg-gray-50 dark:hover:bg-gray-700">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                    View my feedback
                </a>
            </div>

            <?php if (!empty($competencyGroups)): ?>
            <div class="space-y-8">
                <?php foreach ($competencyGroups as $category => $comps): ?>
                <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                    <h2 class="text-sm font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-4"><?php echo htmlspecialchars(ucfirst($category)); ?> Competencies</h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <?php foreach ($comps as $comp): 
                            $current = isset($comp['current_level']) ? (int)$comp['current_level'] : 0;
                            $target = isset($comp['target_level']) ? (int)$comp['target_level'] : 3;
                            if ($current === 0) $current = 1;
                            if ($target === 0) $target = 3;
                        ?>
                        <div class="p-4 rounded-xl border border-gray-100 dark:border-gray-700 hover:border-brand-200 dark:hover:border-brand-800 transition">
                            <div class="flex items-center justify-between mb-3">
                                <h3 class="font-medium text-gray-900 dark:text-white"><?php echo htmlspecialchars($comp['name']); ?></h3>
                                <span class="text-sm text-gray-500 dark:text-gray-400">
                                    Level <?php echo $current; ?>/<?php echo $target; ?>
                                </span>
                            </div>
                            <div class="flex gap-1 mb-2">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                <div class="flex-1 h-2 rounded-full <?php 
                                    if ($i <= $current) {
                                        echo 'bg-brand-500';
                                    } elseif ($i <= $target) {
                                        echo 'bg-brand-200 dark:bg-brand-800';
                                    } else {
                                        echo 'bg-gray-100 dark:bg-gray-700';
                                    }
                                ?>"></div>
                                <?php endfor; ?>
                            </div>
                            <?php if (!empty($comp['description'])): ?>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mb-2"><?php echo htmlspecialchars($comp['description']); ?></p>
                            <?php endif; ?>
                            <?php if ($current > 0 && !empty($comp['level_' . $current . '_description'])): ?>
                            <p class="text-xs text-gray-600 dark:text-gray-300">Current: <?php echo htmlspecialchars($comp['level_' . $current . '_description']); ?></p>
                            <?php endif; ?>
                            <?php if (!empty($comp['notes'])): ?>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-2 italic"><?php echo htmlspecialchars($comp['notes']); ?></p>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="bg-white rounded-2xl p-12 border border-gray-100 dark:bg-gray-800 dark:border-gray-700 text-center">
                <div class="w-16 h-16 rounded-full bg-gray-100 dark:bg-gray-700 flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"></path>
                    </svg>
                </div>
                <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-2">No competencies yet</h3>
                <p class="text-gray-500 dark:text-gray-400 mb-6">Competencies will appear here once they are defined and assigned to you by your manager.</p>
                <a href="development.php" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-brand-500 text-sm font-medium text-white hover:bg-brand-600">
                    Go to Development Plan
                </a>
            </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<?php require_once '../includes/footer.php'; ?>
