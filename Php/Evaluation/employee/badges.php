<?php
$pageTitle = 'My Badges';
$currentPage = 'badges';

require_once '../config/database.php';
require_once '../includes/header.php';

$userId = $currentUser['id'];
$db = Database::getInstance();

// Get earned badges (user_id/awarded_by = employees.employee_id when using HumanCapital)
$earnedBadges = $db->query("
    SELECT b.*, eb.awarded_at, eb.reason,
           COALESCE(e.full_name, 'Admin') as awarded_by_name
    FROM employee_badges eb
    JOIN badges b ON eb.badge_id = b.id
    LEFT JOIN employees e ON eb.awarded_by = e.employee_id
    WHERE eb.user_id = " . (int)$userId . "
    ORDER BY eb.awarded_at DESC
");

// Get all available badges
$allBadges = $db->query("SELECT * FROM badges WHERE is_active = 1 ORDER BY category, name");

// Group by category
$badgesByCategory = [];
while ($badge = $allBadges->fetch_assoc()) {
    $category = $badge['category'] ?? 'general';
    if (!isset($badgesByCategory[$category])) {
        $badgesByCategory[$category] = [];
    }
    $badgesByCategory[$category][] = $badge;
}

// Get earned badge IDs
$earnedIds = [];
$earnedBadges->data_seek(0);
while ($eb = $earnedBadges->fetch_assoc()) {
    $earnedIds[] = $eb['id'];
}
$earnedBadges->data_seek(0);

// Calculate total points
$totalPoints = $db->query("
    SELECT SUM(b.points) as total 
    FROM employee_badges eb 
    JOIN badges b ON eb.badge_id = b.id 
    WHERE eb.user_id = " . (int)$userId . "
")->fetch_assoc()['total'] ?? 0;

require_once '../includes/sidebar_employee.php';
?>
        <!-- Stats -->
        <div class="grid grid-cols-2 md:grid-cols-3 gap-4 mb-8">
            <div class="bg-white rounded-xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700 text-center">
                <div class="text-3xl font-bold text-gray-900 dark:text-white"><?php echo $earnedBadges->num_rows; ?></div>
                <div class="text-sm text-gray-500 dark:text-gray-400">Badges Earned</div>
            </div>
            <div class="bg-white rounded-xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700 text-center">
                <div class="text-3xl font-bold text-warning-500"><?php echo number_format($totalPoints); ?></div>
                <div class="text-sm text-gray-500 dark:text-gray-400">Total Points</div>
            </div>
            <div class="bg-white rounded-xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700 text-center md:col-span-1 col-span-2">
                <div class="text-3xl font-bold text-brand-500"><?php echo count($badgesByCategory); ?></div>
                <div class="text-sm text-gray-500 dark:text-gray-400">Categories</div>
            </div>
        </div>

        <!-- Earned Badges -->
        <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700 mb-8">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-6">My Badges</h2>
            
            <?php if ($earnedBadges->num_rows > 0): ?>
            <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-4">
                <?php while ($badge = $earnedBadges->fetch_assoc()): ?>
                <div class="text-center p-4 rounded-xl border border-gray-100 dark:border-gray-700 hover:border-brand-200 dark:hover:border-brand-800 transition group">
                    <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-warning-400 to-warning-600 flex items-center justify-center mx-auto mb-3 text-3xl shadow-lg group-hover:scale-110 transition">
                        <?php echo $badge['icon'] ?? '🏆'; ?>
                    </div>
                    <h4 class="font-semibold text-gray-900 dark:text-white text-sm"><?php echo $badge['name']; ?></h4>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1"><?php echo formatDate($badge['awarded_at'], 'M d, Y'); ?></p>
                    <div class="mt-2 px-2 py-1 rounded-full bg-warning-100 text-warning-700 text-xs font-medium dark:bg-warning-500/20 dark:text-warning-400">
                        +<?php echo $badge['points']; ?> pts
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
            <?php else: ?>
            <div class="text-center py-12">
                <div class="flex justify-center gap-4 mb-4">
                    <div class="w-12 h-12 rounded-xl bg-gray-100 dark:bg-gray-700 flex items-center justify-center text-xl opacity-50">🏆</div>
                    <div class="w-12 h-12 rounded-xl bg-gray-100 dark:bg-gray-700 flex items-center justify-center text-xl opacity-50">🌟</div>
                    <div class="w-12 h-12 rounded-xl bg-gray-100 dark:bg-gray-700 flex items-center justify-center text-xl opacity-50">🎯</div>
                </div>
                <h3 class="text-lg font-medium text-gray-900 dark:text-white">Start Earning Badges!</h3>
                <p class="text-gray-500 dark:text-gray-400 mt-2">Complete goals and excel in your work to earn recognition</p>
            </div>
            <?php endif; ?>
        </div>

        <!-- Available Badges -->
        <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-6">All Badges</h2>
            
            <?php foreach ($badgesByCategory as $category => $badges): ?>
            <div class="mb-6">
                <h3 class="text-sm font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-3"><?php echo ucfirst($category); ?></h3>
                <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-4">
                    <?php foreach ($badges as $badge): ?>
                    <?php $earned = in_array($badge['id'], $earnedIds); ?>
                    <div class="text-center p-4 rounded-xl border <?php echo $earned ? 'border-success-200 bg-success-50 dark:border-success-800 dark:bg-success-900/20' : 'border-gray-100 dark:border-gray-700 opacity-60'; ?>">
                        <div class="w-12 h-12 rounded-xl <?php echo $earned ? 'bg-gradient-to-br from-warning-400 to-warning-600' : 'bg-gray-200 dark:bg-gray-700'; ?> flex items-center justify-center mx-auto mb-2 text-2xl <?php echo $earned ? '' : 'grayscale'; ?>">
                            <?php echo $badge['icon'] ?? '🏆'; ?>
                        </div>
                        <h4 class="font-medium text-gray-900 dark:text-white text-sm"><?php echo $badge['name']; ?></h4>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1"><?php echo $badge['points']; ?> pts</p>
                        <?php if ($earned): ?>
                        <span class="inline-flex items-center mt-2 px-2 py-0.5 rounded-full bg-success-100 text-success-700 text-xs font-medium dark:bg-success-500/20 dark:text-success-400">
                            ✓ Earned
                        </span>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </main>
</div>

<?php require_once '../includes/footer.php'; ?>