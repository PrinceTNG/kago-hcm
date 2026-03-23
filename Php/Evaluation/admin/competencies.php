<?php
$pageTitle = 'Competencies';
$currentPage = 'competencies';

require_once '../config/database.php';
require_once '../includes/header.php';
require_once '../config/use_employees_data.php';

$db = Database::getInstance();

$list = @$db->query("SELECT id, name, description, category, is_active FROM competencies ORDER BY category, name");
$competencies = [];
if ($list) {
    while ($row = $list->fetch_assoc()) {
        $competencies[] = $row;
    }
}

require_once '../includes/sidebar_admin.php';
?>
        <?php if (isset($_GET['success'])): ?>
        <div class="mb-6 p-4 rounded-lg bg-green-50 border border-green-200 dark:bg-green-900/20 dark:border-green-800">
            <p class="text-sm text-green-700 dark:text-green-400">Competency saved successfully.</p>
        </div>
        <?php endif; ?>

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <h1 class="text-xl font-bold text-gray-900 dark:text-white">Competencies</h1>
            <div class="flex flex-wrap items-center gap-3">
                <a href="add_competency.php" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-brand-500 text-sm font-medium text-white hover:bg-brand-600 transition shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    Add Competency
                </a>
                <a href="dashboard.php" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg border border-gray-200 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50 dark:bg-gray-800 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700 transition shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
                    Dashboard
                </a>
            </div>
        </div>

        <p class="text-sm text-gray-500 dark:text-gray-400 mb-6">Competency framework used for assessments. Employees view their levels on the employee side (My Competencies).</p>

        <?php if (!empty($competencies)): ?>
        <div class="bg-white rounded-2xl border border-gray-100 dark:bg-gray-800 dark:border-gray-700 overflow-hidden">
            <table class="w-full">
                <thead class="bg-gray-50 dark:bg-gray-700/50 border-b border-gray-100 dark:border-gray-700">
                    <tr>
                        <th class="text-left p-4 text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                        <th class="text-left p-4 text-xs font-medium text-gray-500 uppercase tracking-wider">Category</th>
                        <th class="text-left p-4 text-xs font-medium text-gray-500 uppercase tracking-wider">Description</th>
                        <th class="text-right p-4 text-xs font-medium text-gray-500 uppercase tracking-wider w-24">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    <?php foreach ($competencies as $c): ?>
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                        <td class="p-4 font-medium text-gray-900 dark:text-white"><?php echo htmlspecialchars($c['name']); ?></td>
                        <td class="p-4 text-sm text-gray-600 dark:text-gray-400 capitalize"><?php echo htmlspecialchars($c['category'] ?? '—'); ?></td>
                        <td class="p-4 text-sm text-gray-500 dark:text-gray-400"><?php echo htmlspecialchars(substr($c['description'] ?? '', 0, 80)); ?><?php echo strlen($c['description'] ?? '') > 80 ? '…' : ''; ?></td>
                        <td class="p-4 text-right">
                            <div x-data="{ open: false }" class="relative inline-block">
                                <button @click="open = !open" class="p-2 rounded-lg text-gray-400 hover:text-gray-600 hover:bg-gray-100 dark:hover:bg-gray-700" type="button">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v.01M12 12v.01M12 19v.01M12 6a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2z"></path></svg>
                                </button>
                                <div x-show="open" @click.away="open = false" class="absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-lg border border-gray-200 py-1 z-10 dark:bg-gray-800 dark:border-gray-700">
                                    <a href="edit_competency.php?id=<?php echo (int)$c['id']; ?>" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700">Edit</a>
                                    <button type="button" onclick="deleteCompetency(<?php echo (int)$c['id']; ?>)" class="block w-full text-left px-4 py-2 text-sm text-error-600 hover:bg-error-50 dark:hover:bg-error-900/20">Delete</button>
                                </div>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="bg-white rounded-2xl p-12 border border-gray-100 dark:bg-gray-800 dark:border-gray-700 text-center">
            <p class="text-gray-500 dark:text-gray-400">No competencies defined yet. Run the Evaluation install or seed script to add default competencies.</p>
        </div>
        <?php endif; ?>

<script>
function deleteCompetency(id) {
    if (confirm('Are you sure you want to delete this competency? Employees with this competency assigned may be affected.')) {
        fetch('../api/delete_competency.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ competency_id: id })
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.success) {
                location.reload();
            } else {
                alert('Error: ' + (data.message || 'Could not delete competency.'));
            }
        })
        .catch(function() { alert('Request failed.'); });
    }
}
</script>
    </main>
</div>
<?php require_once '../includes/footer.php'; ?>
