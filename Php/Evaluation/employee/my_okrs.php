<?php
$pageTitle = 'My OKRs';
$currentPage = 'okrs';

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

// Get employee's OKRs (user_id = employee_id when using employees table)
$okrsResult = @$db->query("
    SELECT * FROM okrs 
    WHERE user_id = " . $userId . " 
    AND status != 'cancelled'
    ORDER BY year DESC, quarter DESC, created_at DESC
");

$okrs = [];
if ($okrsResult) {
    while ($row = $okrsResult->fetch_assoc()) {
        $okrs[] = $row;
    }
}

// For each OKR, fetch key results
foreach ($okrs as &$okr) {
    $krResult = @$db->query("
        SELECT * FROM key_results 
        WHERE okr_id = " . (int)$okr['id'] . " 
        ORDER BY id
    ");
    $okr['key_results'] = [];
    if ($krResult) {
        while ($kr = $krResult->fetch_assoc()) {
            $okr['key_results'][] = $kr;
        }
    }
}
unset($okr);

require_once '../includes/sidebar_employee.php';
?>
        <div class="max-w-4xl mx-auto">
            <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">Objectives and Key Results (OKRs) help you align your work with measurable outcomes. Track your objectives and key results here.</p>

            <div class="flex flex-wrap items-center gap-3 mb-6">
                <button type="button" onclick="document.getElementById('createOkrModal').classList.remove('hidden')" class="inline-flex items-center px-4 py-2 rounded-xl bg-brand-600 text-white text-sm font-medium hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    Create OKR
                </button>
            </div>

            <?php if (isset($_GET['success']) && $_GET['success'] === '1'): ?>
            <div class="mb-4 p-4 rounded-xl bg-success-50 dark:bg-success-900/20 text-success-800 dark:text-success-200 text-sm">OKR created successfully.</div>
            <?php endif; ?>

            <?php if (!empty($okrs)): ?>
            <div class="space-y-6">
                <?php foreach ($okrs as $okr): 
                    $progress = (float)($okr['progress_percentage'] ?? 0);
                    $period = trim(($okr['quarter'] ?? '') . ' ' . ($okr['year'] ?? ''));
                ?>
                <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                    <div class="flex items-start justify-between gap-4 mb-4">
                        <div class="flex-1">
                            <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-1"><?php echo htmlspecialchars($okr['objective']); ?></h2>
                            <?php if ($period): ?>
                            <p class="text-sm text-gray-500 dark:text-gray-400"><?php echo htmlspecialchars($period); ?> · <?php echo htmlspecialchars(ucfirst($okr['level'] ?? 'individual')); ?></p>
                            <?php endif; ?>
                        </div>
                        <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-medium <?php echo getStatusBadgeClass($okr['status'] ?? 'draft'); ?>">
                            <?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $okr['status'] ?? 'draft'))); ?>
                        </span>
                    </div>
                    <?php if (!empty($okr['description'])): ?>
                    <p class="text-sm text-gray-600 dark:text-gray-300 mb-4"><?php echo htmlspecialchars($okr['description']); ?></p>
                    <?php endif; ?>
                    <div class="mb-4">
                        <div class="flex justify-between text-sm mb-1">
                            <span class="text-gray-500 dark:text-gray-400">Overall progress</span>
                            <span class="font-medium text-gray-700 dark:text-gray-300"><?php echo number_format($progress, 0); ?>%</span>
                        </div>
                        <div class="h-2 rounded-full bg-gray-100 dark:bg-gray-700 overflow-hidden">
                            <div class="h-full rounded-full bg-brand-500 transition-all duration-500" style="width: <?php echo min(100, max(0, $progress)); ?>%"></div>
                        </div>
                    </div>
                    <?php if (!empty($okr['key_results'])): ?>
                    <div class="border-t border-gray-100 dark:border-gray-700 pt-4 mt-4">
                        <h3 class="text-sm font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-3">Key Results</h3>
                        <ul class="space-y-3">
                            <?php foreach ($okr['key_results'] as $kr): 
                                $krProgress = 0;
                                $target = (float)($kr['target_value'] ?? 0);
                                $current = (float)($kr['current_value'] ?? 0);
                                $start = (float)($kr['start_value'] ?? 0);
                                if ($target != $start && $target != 0) {
                                    $krProgress = round((($current - $start) / ($target - $start)) * 100, 0);
                                } elseif ($target != 0) {
                                    $krProgress = $target > 0 ? round(($current / $target) * 100, 0) : 0;
                                }
                                $krProgress = min(100, max(0, $krProgress));
                            ?>
                            <li class="p-3 rounded-lg bg-gray-50 dark:bg-gray-700/50">
                                <div class="flex items-center justify-between gap-3 mb-2">
                                    <p class="text-sm font-medium text-gray-900 dark:text-white flex-1 min-w-0"><?php echo htmlspecialchars($kr['title']); ?></p>
                                    <div class="flex items-center gap-2 shrink-0">
                                        <span class="inline-flex px-2 py-0.5 rounded text-xs font-medium <?php echo getStatusBadgeClass($kr['status'] ?? 'on_track'); ?>">
                                            <?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $kr['status'] ?? 'on_track'))); ?>
                                        </span>
                                        <span class="text-sm font-medium text-gray-700 dark:text-gray-300 w-10 text-right"><?php echo $krProgress; ?>%</span>
                                    </div>
                                </div>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mb-2">
                                    <?php echo htmlspecialchars($current . ($kr['unit'] ? ' ' . $kr['unit'] : '')); ?> 
                                    / <?php echo htmlspecialchars($target . ($kr['unit'] ? ' ' . $kr['unit'] : '')); ?>
                                </p>
                                <div class="h-1.5 rounded-full bg-gray-200 dark:bg-gray-600 overflow-hidden">
                                    <div class="h-full rounded-full bg-brand-500 transition-all" style="width: <?php echo $krProgress; ?>%"></div>
                                </div>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="bg-white rounded-2xl p-12 border border-gray-100 dark:bg-gray-800 dark:border-gray-700 text-center">
                <div class="w-16 h-16 rounded-full bg-gray-100 dark:bg-gray-700 flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7m0 10a2 2 0 002 2h2a2 2 0 002-2V7a2 2 0 00-2-2h-2a2 2 0 00-2 2"></path>
                    </svg>
                </div>
                <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-2">No OKRs yet</h3>
                <p class="text-gray-500 dark:text-gray-400">Your objectives and key results will appear here once they are set. OKRs are typically created by you or your manager at the start of a quarter.</p>
            </div>
            <?php endif; ?>
        </div>

        <!-- Create OKR modal -->
        <div id="createOkrModal" class="hidden fixed inset-0 z-[100000] overflow-y-auto" aria-modal="true" style="position: fixed;">
            <div class="flex min-h-full items-center justify-center p-4 pt-20">
                <div class="fixed inset-0 z-[100000] bg-gray-900/60 dark:bg-gray-900/80" onclick="document.getElementById('createOkrModal').classList.add('hidden')"></div>
                <div class="relative z-[100001] bg-white dark:bg-gray-800 rounded-2xl shadow-xl max-w-lg w-full p-6">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Create OKR</h3>
                    <form id="createOkrForm" class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Objective *</label>
                            <input type="text" name="objective" required maxlength="300" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2 text-sm" placeholder="e.g. Improve customer satisfaction">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Description</label>
                            <textarea name="description" rows="2" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2 text-sm" placeholder="Optional details"></textarea>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Quarter</label>
                                <select name="quarter" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2 text-sm">
                                    <option value="">—</option>
                                    <option value="Q1">Q1</option>
                                    <option value="Q2">Q2</option>
                                    <option value="Q3">Q3</option>
                                    <option value="Q4">Q4</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Year</label>
                                <input type="number" name="year" value="<?php echo (int)date('Y'); ?>" min="2020" max="2030" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2 text-sm">
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Level</label>
                            <select name="level" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2 text-sm">
                                <option value="individual">Individual</option>
                                <option value="team">Team</option>
                                <option value="department">Department</option>
                                <option value="company">Company</option>
                            </select>
                        </div>
                        <div class="border-t border-gray-200 dark:border-gray-600 pt-4">
                            <h4 class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Key result (at least one)</h4>
                            <input type="text" name="kr_title" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2 text-sm mb-2" placeholder="Key result title">
                            <div class="grid grid-cols-2 gap-2">
                                <input type="number" name="kr_target" step="any" value="100" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2 text-sm" placeholder="Target">
                                <input type="text" name="kr_unit" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3 py-2 text-sm" placeholder="Unit (e.g. %, count)">
                            </div>
                        </div>
                        <div id="createOkrError" class="hidden text-sm text-red-600 dark:text-red-400"></div>
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" onclick="document.getElementById('createOkrModal').classList.add('hidden')" class="px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 text-sm font-medium hover:bg-gray-50 dark:hover:bg-gray-700">Cancel</button>
                            <button type="submit" id="createOkrSubmit" class="px-4 py-2 rounded-lg bg-brand-600 text-white text-sm font-medium hover:bg-brand-700">Create</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <script>
        document.getElementById('createOkrForm').addEventListener('submit', function(e) {
            e.preventDefault();
            var form = this;
            var errEl = document.getElementById('createOkrError');
            var btn = document.getElementById('createOkrSubmit');
            errEl.classList.add('hidden');
            btn.disabled = true;
            var fd = new FormData(form);
            var data = {
                objective: fd.get('objective'),
                description: fd.get('description') || '',
                quarter: fd.get('quarter') || '',
                year: parseInt(fd.get('year'), 10) || new Date().getFullYear(),
                level: fd.get('level') || 'individual',
                key_results: [{ title: fd.get('kr_title') || '', target_value: parseFloat(fd.get('kr_target')) || 0, unit: fd.get('kr_unit') || '' }]
            };
            if (!data.objective.trim()) { errEl.textContent = 'Objective is required.'; errEl.classList.remove('hidden'); btn.disabled = false; return; }
            if (!(data.key_results && data.key_results[0] && data.key_results[0].title && data.key_results[0].title.trim())) { errEl.textContent = 'Add at least one key result with a title.'; errEl.classList.remove('hidden'); btn.disabled = false; return; }
            fetch('../api/save_okr.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            }).then(function(r) { return r.json(); }).then(function(res) {
                if (res.success) {
                    window.location.href = 'my_okrs.php?success=1';
                } else {
                    errEl.textContent = res.message || 'Could not create OKR.';
                    errEl.classList.remove('hidden');
                    btn.disabled = false;
                }
            }).catch(function() {
                errEl.textContent = 'Network error. Please try again.';
                errEl.classList.remove('hidden');
                btn.disabled = false;
            });
        });
        </script>
    </main>
</div>

<?php require_once '../includes/footer.php'; ?>
