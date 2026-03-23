<?php
$pageTitle = 'Development Plan';
$currentPage = 'development';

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

// Handle create plan BEFORE any output (so redirect works)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_plan') {
    $title = sanitize($_POST['title'] ?? '');
    $development_area = sanitize($_POST['development_area'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $action_items = sanitize($_POST['action_items'] ?? '');
    $success_criteria = sanitize($_POST['success_criteria'] ?? '');
    $start_date = !empty($_POST['start_date']) ? sanitize($_POST['start_date']) : null;
    $target_date = !empty($_POST['target_date']) ? sanitize($_POST['target_date']) : null;
    $plan_user_id = isset($_POST['user_id']) ? (int)$_POST['user_id'] : $userId;
    if ($plan_user_id <= 0) $plan_user_id = $userId;
    if ($title !== '' && $development_area !== '') {
        if (useEmployeesTable($db)) {
            $fk = $db->query("SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'development_plans' AND REFERENCED_TABLE_NAME = 'users' LIMIT 1");
            if ($fk && $fk->num_rows > 0) {
                $name = $fk->fetch_assoc()['CONSTRAINT_NAME'];
                $safeName = '`' . str_replace('`', '``', $name) . '`';
                @$db->query("ALTER TABLE development_plans DROP FOREIGN KEY $safeName");
            }
        }
        $stmt = $db->prepare("INSERT INTO development_plans (user_id, title, development_area, description, action_items, success_criteria, start_date, target_date, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'planned')");
        $stmt->bind_param("isssssss", $plan_user_id, $title, $development_area, $description, $action_items, $success_criteria, $start_date, $target_date);
        if ($stmt->execute()) {
            header("Location: development.php?success=created");
            exit;
        }
    }
}

require_once '../includes/header.php';

$userId = $currentUser['id'];
$db = Database::getInstance();
if ($userId <= 0 && useEmployeesTable($db)) {
    $e = getCurrentEmployee($db, $_sessionEmpId);
    $userId = $e ? (int)$e['id'] : 0;
}
if ($userId <= 0) $userId = 1;

// Get development plans
$plansResult = @$db->query("
    SELECT * FROM development_plans 
    WHERE user_id = " . (int)$userId . " 
    ORDER BY status = 'in_progress' DESC, created_at DESC
");
$plans = ($plansResult && $plansResult->num_rows >= 0) ? $plansResult : null;

// Get competencies (handle missing tables)
$competencyGroups = [];
$competencies = $db->query("
    SELECT c.*, ec.current_level, ec.target_level, ec.notes
    FROM competencies c
    LEFT JOIN employee_competencies ec ON ec.competency_id = c.id AND ec.user_id = " . (int)$userId . "
    WHERE (c.is_active = 1 OR c.is_active IS NULL)
    ORDER BY c.category, c.name
");
if ($competencies) {
    while ($comp = $competencies->fetch_assoc()) {
        $category = $comp['category'] ?? 'core';
        if (!isset($competencyGroups[$category])) {
            $competencyGroups[$category] = [];
        }
        $competencyGroups[$category][] = $comp;
    }
}

require_once '../includes/sidebar_employee.php';
?>
        <!-- Competency Overview -->
        <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700 mb-6">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-6">Competency Assessment</h2>
            
            <?php if (!empty($competencyGroups)): ?>
            <div class="space-y-6">
                <?php foreach ($competencyGroups as $category => $comps): ?>
                <div>
                    <h3 class="text-sm font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-3"><?php echo ucfirst($category); ?> Competencies</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <?php foreach ($comps as $comp): ?>
                        <div class="p-4 rounded-xl border border-gray-100 dark:border-gray-700">
                            <div class="flex items-center justify-between mb-3">
                                <h4 class="font-medium text-gray-900 dark:text-white"><?php echo $comp['name']; ?></h4>
                                <span class="text-sm text-gray-500 dark:text-gray-400">
                                    Level <?php echo $comp['current_level'] ?? 1; ?>/<?php echo $comp['target_level'] ?? 3; ?>
                                </span>
                            </div>
                            <div class="flex gap-1 mb-2">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                <div class="flex-1 h-2 rounded-full <?php 
                                    $current = $comp['current_level'] ?? 1;
                                    $target = $comp['target_level'] ?? 3;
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
                            <p class="text-xs text-gray-500 dark:text-gray-400"><?php echo $comp['description']; ?></p>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="text-center py-8">
                <p class="text-gray-500 dark:text-gray-400">No competencies assigned yet.</p>
            </div>
            <?php endif; ?>
        </div>

        <!-- Development Plans -->
        <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-white">My Development Plans</h2>
                <button type="button" onclick="openPlanModal()" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-brand-500 text-white text-sm font-medium hover:bg-brand-600 shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    Create Development Plan
                </button>
            </div>
            <?php if (isset($_GET['success']) && $_GET['success'] === 'created'): ?>
            <div class="mb-4 p-4 rounded-xl bg-success-50 dark:bg-success-900/20 text-success-800 dark:text-success-200 text-sm">Development plan created successfully.</div>
            <?php endif; ?>
            
            <?php if ($plans && $plans->num_rows > 0): ?>
            <div class="space-y-4">
                <?php while ($plan = $plans->fetch_assoc()): ?>
                <div class="p-4 rounded-xl border border-gray-100 dark:border-gray-700 hover:border-brand-200 dark:hover:border-brand-800 transition" x-data="{ expanded: false }">
                    <div class="flex items-start justify-between">
                        <div class="flex-1">
                            <div class="flex items-center gap-2 mb-1">
                                <h3 class="font-medium text-gray-900 dark:text-white"><?php echo $plan['title']; ?></h3>
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium <?php echo getStatusBadgeClass($plan['status']); ?>">
                                    <?php echo ucfirst(str_replace('_', ' ', $plan['status'])); ?>
                                </span>
                            </div>
                            <p class="text-sm text-gray-500 dark:text-gray-400">
                                <?php echo $plan['development_area']; ?> • 
                                <?php if ($plan['target_date']): ?>Due <?php echo formatDate($plan['target_date']); ?><?php endif; ?>
                            </p>
                        </div>
                        <div class="flex items-center gap-3">
                            <div class="text-right">
                                <span class="text-lg font-bold text-brand-600 dark:text-brand-400"><?php echo round($plan['progress_percentage']); ?>%</span>
                            </div>
                            <button @click="expanded = !expanded" class="p-2 rounded-lg text-gray-400 hover:text-gray-600 hover:bg-gray-100 dark:hover:bg-gray-700">
                                <svg :class="expanded ? 'rotate-180' : ''" class="w-5 h-5 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                </svg>
                            </button>
                        </div>
                    </div>
                    
                    <!-- Progress bar -->
                    <div class="mt-3">
                        <div class="w-full h-2 bg-gray-100 rounded-full dark:bg-gray-700">
                            <div class="h-2 rounded-full bg-brand-500" style="width: <?php echo $plan['progress_percentage']; ?>%"></div>
                        </div>
                    </div>
                    
                    <!-- Expanded content -->
                    <div x-show="expanded" x-collapse class="mt-4 pt-4 border-t border-gray-100 dark:border-gray-700">
                        <?php if ($plan['description']): ?>
                        <div class="mb-4">
                            <h4 class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Description</h4>
                            <p class="text-sm text-gray-600 dark:text-gray-400"><?php echo nl2br(htmlspecialchars($plan['description'])); ?></p>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($plan['action_items']): ?>
                        <div class="mb-4">
                            <h4 class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Action Items</h4>
                            <p class="text-sm text-gray-600 dark:text-gray-400"><?php echo nl2br(htmlspecialchars($plan['action_items'])); ?></p>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($plan['success_criteria']): ?>
                        <div class="mb-4">
                            <h4 class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Success Criteria</h4>
                            <p class="text-sm text-gray-600 dark:text-gray-400"><?php echo nl2br(htmlspecialchars($plan['success_criteria'])); ?></p>
                        </div>
                        <?php endif; ?>
                        
                        <div class="flex flex-wrap items-center gap-3 pt-2">
                            <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Update progress:</span>
                            <div class="flex items-center gap-2">
                                <input type="number" id="progress-input-<?php echo (int)$plan['id']; ?>" min="0" max="100" step="1" value="<?php echo (int)round($plan['progress_percentage']); ?>"
                                       class="w-20 px-3 py-2 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white text-sm">
                                <span class="text-sm text-gray-500 dark:text-gray-400">%</span>
                                <button type="button" onclick="submitPlanProgress(<?php echo (int)$plan['id']; ?>)" class="inline-flex items-center gap-2 px-3 py-2 rounded-lg bg-brand-500 text-white text-sm font-medium hover:bg-brand-600">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                                    </svg>
                                    Update
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
            <?php else: ?>
            <div class="text-center py-12">
                <div class="w-16 h-16 rounded-full bg-gray-100 dark:bg-gray-700 flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                    </svg>
                </div>
                <h3 class="text-lg font-medium text-gray-900 dark:text-white">No Development Plans Yet</h3>
                <p class="text-gray-500 dark:text-gray-400 mt-2">Create a development plan to track your growth</p>
                <button onclick="openPlanModal()" class="inline-flex items-center gap-2 mt-4 px-4 py-2 rounded-lg bg-brand-500 text-white text-sm font-medium hover:bg-brand-600">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                    </svg>
                    Create Development Plan
                </button>
            </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<!-- Create Plan Modal -->
<div id="planModal" class="fixed inset-0 z-[99999] hidden">
    <div class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm" onclick="closePlanModal()"></div>
    <div class="fixed inset-0 flex items-center justify-center p-4">
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
            <div class="p-6 border-b border-gray-100 dark:border-gray-700">
                <div class="flex items-center justify-between">
                    <h2 class="text-xl font-semibold text-gray-900 dark:text-white">Create Development Plan</h2>
                    <button onclick="closePlanModal()" class="p-2 rounded-lg text-gray-400 hover:text-gray-600 hover:bg-gray-100 dark:hover:bg-gray-700">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>
            </div>

            <form action="development.php" method="POST" class="p-6 space-y-4">
                <input type="hidden" name="action" value="create_plan">
                <input type="hidden" name="user_id" value="<?php echo (int)$userId; ?>">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Plan Title *</label>
                    <input type="text" name="title" required 
                           class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 focus:ring-2 focus:ring-brand-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                           placeholder="e.g., Leadership Development">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Development Area *</label>
                    <select name="development_area" required
                            class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 focus:ring-2 focus:ring-brand-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                        <option value="">Select area</option>
                        <option value="Technical Skills">Technical Skills</option>
                        <option value="Leadership">Leadership</option>
                        <option value="Communication">Communication</option>
                        <option value="Project Management">Project Management</option>
                        <option value="Problem Solving">Problem Solving</option>
                        <option value="Teamwork">Teamwork</option>
                        <option value="Time Management">Time Management</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Description</label>
                    <textarea name="description" rows="3"
                              class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 focus:ring-2 focus:ring-brand-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                              placeholder="Describe your development goals..."></textarea>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Action Items</label>
                    <textarea name="action_items" rows="3"
                              class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 focus:ring-2 focus:ring-brand-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                              placeholder="List specific actions you'll take..."></textarea>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Success Criteria</label>
                    <textarea name="success_criteria" rows="2"
                              class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 focus:ring-2 focus:ring-brand-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                              placeholder="How will you measure success?"></textarea>
                </div>
                
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Start Date</label>
                        <input type="date" name="start_date"
                               class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 focus:ring-2 focus:ring-brand-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Target Date</label>
                        <input type="date" name="target_date"
                               class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 focus:ring-2 focus:ring-brand-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                    </div>
                </div>
                
                <div class="flex items-center gap-3 pt-4 border-t border-gray-100 dark:border-gray-700">
                    <button type="button" onclick="closePlanModal()" class="flex-1 px-4 py-3 rounded-lg border border-gray-200 text-gray-700 text-sm font-medium hover:bg-gray-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700">
                        Cancel
                    </button>
                    <button type="submit" class="flex-1 px-4 py-3 rounded-lg bg-brand-500 text-white text-sm font-medium hover:bg-brand-600">
                        Create Plan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openPlanModal() {
    document.getElementById('planModal').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}

function closePlanModal() {
    document.getElementById('planModal').classList.add('hidden');
    document.body.style.overflow = '';
}

function submitPlanProgress(planId) {
    const input = document.getElementById('progress-input-' + planId);
    if (!input) return;
    let progress = parseFloat(input.value);
    if (isNaN(progress) || progress < 0) progress = 0;
    if (progress > 100) progress = 100;
    input.value = Math.round(progress);
    fetch('../api/update_development_plan.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ plan_id: planId, progress: progress, user_id: <?php echo (int)$userId; ?> })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            alert('Error: ' + (data.message || 'Could not update progress'));
        }
    })
    .catch(function() { alert('Network error. Please try again.'); });
}
</script>

<?php require_once '../includes/footer.php'; ?>