<?php
$pageTitle = 'Leaderboard';
$currentPage = 'leaderboard';

require_once '../config/database.php';
require_once '../includes/header.php';

$db = Database::getInstance();

// Top by feedback received (count of feedback where to_user_id = user)
$feedbackLeaders = $db->query("
    SELECT u.id, CONCAT(u.first_name, ' ', u.last_name) as name, u.position,
           d.name as department_name,
           COUNT(f.id) as feedback_count
    FROM users u
    LEFT JOIN feedback f ON f.to_user_id = u.id
    LEFT JOIN kpi_departments d ON u.department_id = d.id
    GROUP BY u.id, u.first_name, u.last_name, u.position, u.department_id, d.name
    HAVING feedback_count > 0
    ORDER BY feedback_count DESC
    LIMIT 20
");
$feedbackList = [];
if ($feedbackLeaders) {
    while ($row = $feedbackLeaders->fetch_assoc()) {
        $feedbackList[] = $row;
    }
}

// Top by badge points (sum of badge points from employee_badges)
$pointsLeaders = $db->query("
    SELECT u.id, CONCAT(u.first_name, ' ', u.last_name) as name, u.position,
           d.name as department_name,
           COALESCE(SUM(b.points), 0) as total_points,
           COUNT(eb.id) as badge_count
    FROM users u
    LEFT JOIN employee_badges eb ON eb.user_id = u.id
    LEFT JOIN badges b ON eb.badge_id = b.id
    LEFT JOIN kpi_departments d ON u.department_id = d.id
    GROUP BY u.id, u.first_name, u.last_name, u.position, u.department_id, d.name
    HAVING total_points > 0
    ORDER BY total_points DESC
    LIMIT 20
");
$pointsList = [];
if ($pointsLeaders) {
    while ($row = $pointsLeaders->fetch_assoc()) {
        $pointsList[] = $row;
    }
}

require_once '../includes/sidebar_admin.php';
?>
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Most feedback received -->
            <div class="bg-white rounded-2xl border border-gray-100 dark:bg-gray-800 dark:border-gray-700 overflow-hidden">
                <div class="p-4 border-b border-gray-100 dark:border-gray-700">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Most feedback received</h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Employees with the most recognition and feedback from colleagues</p>
                </div>
                <?php if (!empty($feedbackList)): ?>
                <ul class="divide-y divide-gray-100 dark:divide-gray-700">
                    <?php foreach ($feedbackList as $i => $row): ?>
                    <li class="p-4 flex items-center gap-4 hover:bg-gray-50 dark:hover:bg-gray-700/50">
                        <span class="flex-shrink-0 w-8 h-8 rounded-full flex items-center justify-center text-sm font-bold
                            <?php
                            if ($i === 0) echo 'bg-warning-100 text-warning-700 dark:bg-warning-500/20 dark:text-warning-400';
                            elseif ($i === 1) echo 'bg-gray-200 text-gray-600 dark:bg-gray-600 dark:text-gray-300';
                            elseif ($i === 2) echo 'bg-warning-200/50 text-warning-800 dark:bg-warning-600/30 dark:text-warning-300';
                            else echo 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-400';
                            ?>">
                            <?php echo $i + 1; ?>
                        </span>
                        <div class="flex-1 min-w-0">
                            <a href="employee_detail.php?id=<?php echo (int)$row['id']; ?>" class="font-medium text-gray-900 dark:text-white hover:text-brand-600 dark:hover:text-brand-400"><?php echo htmlspecialchars($row['name']); ?></a>
                            <?php if ($row['position'] || $row['department_name']): ?>
                            <p class="text-xs text-gray-500 dark:text-gray-400 truncate"><?php echo htmlspecialchars(trim(($row['position'] ?? '') . ($row['position'] && $row['department_name'] ? ' • ' : '') . ($row['department_name'] ?? ''))); ?></p>
                            <?php endif; ?>
                        </div>
                        <span class="flex-shrink-0 text-sm font-semibold text-brand-600 dark:text-brand-400"><?php echo (int)$row['feedback_count']; ?> feedback</span>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php else: ?>
                <div class="p-12 text-center text-gray-500 dark:text-gray-400">
                    <p>No feedback data yet. Recognition will appear here once employees give feedback.</p>
                </div>
                <?php endif; ?>
            </div>

            <!-- Most badge points -->
            <div class="bg-white rounded-2xl border border-gray-100 dark:bg-gray-800 dark:border-gray-700 overflow-hidden">
                <div class="p-4 border-b border-gray-100 dark:border-gray-700">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Top badge points</h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Employees with the highest total badge points</p>
                </div>
                <?php if (!empty($pointsList)): ?>
                <ul class="divide-y divide-gray-100 dark:divide-gray-700">
                    <?php foreach ($pointsList as $i => $row): ?>
                    <li class="p-4 flex items-center gap-4 hover:bg-gray-50 dark:hover:bg-gray-700/50">
                        <span class="flex-shrink-0 w-8 h-8 rounded-full flex items-center justify-center text-sm font-bold
                            <?php
                            if ($i === 0) echo 'bg-warning-100 text-warning-700 dark:bg-warning-500/20 dark:text-warning-400';
                            elseif ($i === 1) echo 'bg-gray-200 text-gray-600 dark:bg-gray-600 dark:text-gray-300';
                            elseif ($i === 2) echo 'bg-warning-200/50 text-warning-800 dark:bg-warning-600/30 dark:text-warning-300';
                            else echo 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-400';
                            ?>">
                            <?php echo $i + 1; ?>
                        </span>
                        <div class="flex-1 min-w-0">
                            <a href="employee_detail.php?id=<?php echo (int)$row['id']; ?>" class="font-medium text-gray-900 dark:text-white hover:text-brand-600 dark:hover:text-brand-400"><?php echo htmlspecialchars($row['name']); ?></a>
                            <?php if ($row['position'] || $row['department_name']): ?>
                            <p class="text-xs text-gray-500 dark:text-gray-400 truncate"><?php echo htmlspecialchars(trim(($row['position'] ?? '') . ($row['position'] && $row['department_name'] ? ' • ' : '') . ($row['department_name'] ?? ''))); ?></p>
                            <?php endif; ?>
                        </div>
                        <span class="flex-shrink-0 text-sm font-semibold text-warning-600 dark:text-warning-400"><?php echo (int)$row['total_points']; ?> pts</span>
                        <span class="flex-shrink-0 text-xs text-gray-500 dark:text-gray-400">(<?php echo (int)$row['badge_count']; ?> badges)</span>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php else: ?>
                <div class="p-12 text-center text-gray-500 dark:text-gray-400">
                    <p>No badge awards yet. Award badges from Badges & Awards to see rankings here.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>

<?php require_once '../includes/footer.php'; ?>
