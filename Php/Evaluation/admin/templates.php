<?php
$pageTitle = 'KPI Templates';
$currentPage = 'templates';

require_once '../config/database.php';
require_once '../includes/header.php';
require_once '../config/use_employees_data.php';

$db = Database::getInstance();
$useEmployees = useEmployeesTable($db);

// Get all templates (created_by = user id or employee_id)
if ($useEmployees) {
    $templatesResult = $db->query("
        SELECT t.*, 
               e.full_name as creator_name,
               NULL as first_name, NULL as last_name,
               d.name as department_name,
               COUNT(DISTINCT c.id) as category_count,
               COUNT(DISTINCT m.id) as metric_count,
               COUNT(DISTINCT pr.id) as usage_count
        FROM kpi_templates t
        LEFT JOIN employees e ON t.created_by = e.employee_id
        LEFT JOIN kpi_departments d ON t.department_id = d.id
        LEFT JOIN kpi_categories c ON c.template_id = t.id
        LEFT JOIN kpi_metrics m ON m.template_id = t.id
        LEFT JOIN performance_reviews pr ON pr.template_id = t.id
        GROUP BY t.id
        ORDER BY t.created_at DESC
    ");
} else {
    $templatesResult = $db->query("
        SELECT t.*, 
               u.first_name, u.last_name,
               NULL as creator_name,
               d.name as department_name,
               COUNT(DISTINCT c.id) as category_count,
               COUNT(DISTINCT m.id) as metric_count,
               COUNT(DISTINCT pr.id) as usage_count
        FROM kpi_templates t
        LEFT JOIN users u ON t.created_by = u.id
        LEFT JOIN kpi_departments d ON t.department_id = d.id
        LEFT JOIN kpi_categories c ON c.template_id = t.id
        LEFT JOIN kpi_metrics m ON m.template_id = t.id
        LEFT JOIN performance_reviews pr ON pr.template_id = t.id
        GROUP BY t.id
        ORDER BY t.created_at DESC
    ");
}

require_once '../includes/sidebar_admin.php';
?>
        <?php if (isset($_GET['success'])): ?>
        <div class="mb-6 p-4 rounded-lg bg-green-50 border border-green-200 dark:bg-green-900/20 dark:border-green-800">
            <p class="text-sm text-green-700 dark:text-green-400">
                <?php echo $_GET['success'] === 'published' ? 'Template published successfully.' : ($_GET['success'] === 'draft' ? 'Template saved as draft.' : 'Template updated successfully.'); ?>
            </p>
        </div>
        <?php endif; ?>

        <!-- Page header with page-specific actions (buttons that were on the header) -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <h1 class="text-xl font-bold text-gray-900 dark:text-white">KPI Templates</h1>
            <div class="flex flex-wrap items-center gap-3">
                <a href="create_template.php" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-brand-500 text-sm font-medium text-white hover:bg-brand-600 transition shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    Create New Template
                </a>
                <a href="review_cycles.php" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg border border-gray-200 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50 dark:bg-gray-800 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700 transition shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                    Review Cycles
                </a>
                <a href="create_review_cycle.php" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg border border-gray-200 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50 dark:bg-gray-800 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700 transition shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    New Review Cycle
                </a>
                <a href="dashboard.php" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg border border-gray-200 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50 dark:bg-gray-800 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700 transition shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
                    Dashboard
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php while ($template = $templatesResult->fetch_assoc()): ?>
            <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700 card-hover">
                <div class="flex items-start justify-between mb-4">
                    <div class="flex-1">
                        <div class="flex items-center gap-2 mb-2">
                            <h3 class="font-semibold text-gray-900 dark:text-white"><?php echo $template['name']; ?></h3>
                            <?php if ($template['is_active']): ?>
                            <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-success-100 text-success-700 dark:bg-success-500/20 dark:text-success-400">Active</span>
                            <?php else: ?>
                            <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-400">Draft</span>
                            <?php endif; ?>
                        </div>
                        <p class="text-sm text-gray-500 dark:text-gray-400 line-clamp-2"><?php echo $template['description'] ?: 'No description'; ?></p>
                    </div>
                    <div x-data="{ open: false }" class="relative">
                        <button @click="open = !open" class="p-2 rounded-lg text-gray-400 hover:text-gray-600 hover:bg-gray-100 dark:hover:bg-gray-700">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v.01M12 12v.01M12 19v.01M12 6a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2z"></path>
                            </svg>
                        </button>
                        <div x-show="open" @click.away="open = false" class="absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-lg border border-gray-200 py-1 z-10 dark:bg-gray-800 dark:border-gray-700">
                            <a href="edit_template.php?id=<?php echo $template['id']; ?>" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700">Edit</a>
                            <a href="duplicate_template.php?id=<?php echo $template['id']; ?>" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700">Duplicate</a>
                            <?php if ($template['usage_count'] == 0): ?>
                            <button onclick="deleteTemplate(<?php echo $template['id']; ?>)" class="block w-full text-left px-4 py-2 text-sm text-error-600 hover:bg-error-50 dark:hover:bg-error-900/20">Delete</button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap gap-2 mb-4">
                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-gray-100 text-xs font-medium text-gray-700 dark:bg-gray-700 dark:text-gray-300 capitalize">
                        <?php echo $template['role_type']; ?>
                    </span>
                    <?php if ($template['department_name']): ?>
                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-brand-50 text-xs font-medium text-brand-700 dark:bg-brand-500/20 dark:text-brand-400">
                        <?php echo $template['department_name']; ?>
                    </span>
                    <?php endif; ?>
                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-purple-50 text-xs font-medium text-purple-700 dark:bg-purple-500/20 dark:text-purple-400 capitalize">
                        <?php echo $template['review_period']; ?>
                    </span>
                </div>

                <div class="grid grid-cols-3 gap-4 pt-4 border-t border-gray-100 dark:border-gray-700">
                    <div class="text-center">
                        <div class="text-lg font-bold text-gray-900 dark:text-white"><?php echo $template['category_count']; ?></div>
                        <div class="text-xs text-gray-500 dark:text-gray-400">Categories</div>
                    </div>
                    <div class="text-center">
                        <div class="text-lg font-bold text-gray-900 dark:text-white"><?php echo $template['metric_count']; ?></div>
                        <div class="text-xs text-gray-500 dark:text-gray-400">Metrics</div>
                    </div>
                    <div class="text-center">
                        <div class="text-lg font-bold text-gray-900 dark:text-white"><?php echo $template['usage_count']; ?></div>
                        <div class="text-xs text-gray-500 dark:text-gray-400">Uses</div>
                    </div>
                </div>

                <div class="mt-4 pt-4 border-t border-gray-100 dark:border-gray-700 flex items-center justify-between text-xs text-gray-500 dark:text-gray-400">
                    <span>By <?php echo htmlspecialchars(!empty($template['creator_name']) ? $template['creator_name'] : (trim(($template['first_name'] ?? '') . ' ' . ($template['last_name'] ?? '')) ?: '—')); ?></span>
                    <span><?php echo formatDate($template['created_at']); ?></span>
                </div>
            </div>
            <?php endwhile; ?>

                       <!-- Create New Template Card -->
            <a href="create_template.php" class="bg-gray-50 rounded-2xl p-6 border-2 border-dashed border-gray-200 dark:bg-gray-800/50 dark:border-gray-700 flex flex-col items-center justify-center min-h-[280px] hover:border-brand-300 hover:bg-brand-50/50 dark:hover:border-brand-700 dark:hover:bg-brand-900/10 transition group">
                <div class="w-16 h-16 rounded-2xl bg-gray-100 dark:bg-gray-700 flex items-center justify-center mb-4 group-hover:bg-brand-100 dark:group-hover:bg-brand-500/20 transition">
                    <svg class="w-8 h-8 text-gray-400 group-hover:text-brand-500 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                    </svg>
                </div>
                <h3 class="font-medium text-gray-700 dark:text-gray-300 group-hover:text-brand-600 dark:group-hover:text-brand-400">Create New Template</h3>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Build custom KPI evaluation criteria</p>
            </a>
        </div>
    </main>
</div>

<script>
function deleteTemplate(id) {
    if (confirm('Are you sure you want to delete this template? This action cannot be undone.')) {
        fetch('../api/delete_template.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ template_id: id })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Error: ' + data.message);
            }
        });
    }
}
</script>

<?php require_once '../includes/footer.php'; ?>