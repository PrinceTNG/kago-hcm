<?php
$pageTitle = '9-Box Grid';
$currentPage = 'nine_box';

require_once '../config/database.php';
require_once '../includes/header.php';
require_once '../config/use_employees_data.php';

$db = Database::getInstance();
$useEmployees = useEmployeesTable($db);

// Get latest placements (user_id in nine_box_placements = employee_id when using employees table)
if ($useEmployees) {
    $placementsResult = $db->query("
        SELECT nb.*, 
               e.full_name as employee_name,
               e.position, NULL as profile_image,
               d.name as department_name
        FROM nine_box_placements nb
        JOIN employees e ON nb.user_id = e.employee_id
        LEFT JOIN kpi_departments d ON (d.name = e.department OR d.code = e.department)
        WHERE nb.id IN (
            SELECT MAX(id) FROM nine_box_placements GROUP BY user_id
        )
        ORDER BY nb.assessed_at DESC
    ");
} else {
    $placementsResult = $db->query("
        SELECT nb.*, 
               CONCAT(u.first_name, ' ', u.last_name) as employee_name,
               u.position, u.profile_image,
               d.name as department_name
        FROM nine_box_placements nb
        JOIN users u ON nb.user_id = u.id
        LEFT JOIN kpi_departments d ON u.department_id = d.id
        WHERE nb.id IN (
            SELECT MAX(id) FROM nine_box_placements GROUP BY user_id
        )
        ORDER BY nb.assessed_at DESC
    ");
}

// Organize into grid positions
$grid = [
    'high_low' => [], 'high_medium' => [], 'high_high' => [],
    'medium_low' => [], 'medium_medium' => [], 'medium_high' => [],
    'low_low' => [], 'low_medium' => [], 'low_high' => []
];

while ($placement = $placementsResult->fetch_assoc()) {
    $key = $placement['potential_rating'] . '_' . $placement['performance_rating'];
    if (isset($grid[$key])) {
        $grid[$key][] = $placement;
    }
}

// Box definitions
$boxDefinitions = [
    'high_high' => ['title' => 'Stars', 'description' => 'High performers with high potential', 'color' => 'success', 'action' => 'Accelerate development, stretch assignments'],
    'high_medium' => ['title' => 'High Potentials', 'description' => 'Good performance, high potential', 'color' => 'brand', 'action' => 'Develop for future roles'],
    'high_low' => ['title' => 'Enigmas', 'description' => 'High potential, needs performance improvement', 'color' => 'warning', 'action' => 'Coach and develop'],
    'medium_high' => ['title' => 'High Performers', 'description' => 'Strong performers, moderate potential', 'color' => 'brand', 'action' => 'Retain and reward'],
    'medium_medium' => ['title' => 'Core Contributors', 'description' => 'Solid performance and potential', 'color' => 'gray', 'action' => 'Develop in current role'],
    'medium_low' => ['title' => 'Inconsistent Players', 'description' => 'Moderate potential, needs improvement', 'color' => 'warning', 'action' => 'Performance coaching'],
    'low_high' => ['title' => 'Workhorses', 'description' => 'Strong performers, limited potential', 'color' => 'purple', 'action' => 'Recognize and retain'],
    'low_medium' => ['title' => 'Average Performers', 'description' => 'Average in both areas', 'color' => 'gray', 'action' => 'Monitor and develop'],
    'low_low' => ['title' => 'Underperformers', 'description' => 'Low performance and potential', 'color' => 'error', 'action' => 'Performance management']
];

require_once '../includes/sidebar_admin.php';

// Base URL for API calls (same server, so Evaluation API path)
$eval_api_base = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/') . '/api/';
?>
        <?php if (isset($_GET['error'])): ?>
        <div class="mb-6 p-4 rounded-lg bg-red-50 border border-red-200 dark:bg-red-900/20 dark:border-red-800">
            <p class="text-sm text-red-700 dark:text-red-400">
                <?php
                if ($_GET['error'] === 'invalid') echo 'Please select an employee and both ratings.';
                elseif ($_GET['error'] === 'save') echo 'Could not save assessment. Please try again.';
                else echo 'Something went wrong. Please try again.';
                ?>
            </p>
        </div>
        <?php endif; ?>
        <?php if (isset($_GET['success']) && $_GET['success'] == '1'): ?>
        <div class="mb-6 p-4 rounded-lg bg-green-50 border border-green-200 dark:bg-green-900/20 dark:border-green-800">
            <p class="text-sm text-green-700 dark:text-green-400">9-Box assessment saved successfully.</p>
        </div>
        <?php endif; ?>

        <!-- Page header with page-specific action (buttons that were on the header) -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <h1 class="text-xl font-bold text-gray-900 dark:text-white">9-Box Grid</h1>
            <div class="flex flex-wrap items-center gap-3">
                <button type="button" onclick="openAssessmentModal()" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-brand-500 text-sm font-medium text-white hover:bg-brand-600 transition shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    Add 9-Box Assessment
                </button>
                <a href="review_cycles.php" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg border border-gray-200 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50 dark:bg-gray-800 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700 transition shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                    Review Cycles
                </a>
                <a href="dashboard.php" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg border border-gray-200 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50 dark:bg-gray-800 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700 transition shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
                    Dashboard
                </a>
            </div>
        </div>

        <!-- 9-Box Grid -->
        <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
            <!-- Y-Axis Label -->
            <div class="flex">
                <div class="w-12 flex flex-col items-center justify-center">
                    <span class="text-xs font-medium text-gray-500 dark:text-gray-400 transform -rotate-90 whitespace-nowrap">POTENTIAL →</span>
                </div>
                
                <div class="flex-1">
                    <!-- Grid -->
                    <div class="grid grid-cols-3 gap-4">
                        <?php 
                        $positions = [
                            ['high_low', 'high_medium', 'high_high'],
                            ['medium_low', 'medium_medium', 'medium_high'],
                            ['low_low', 'low_medium', 'low_high']
                        ];
                        
                        foreach ($positions as $rowIndex => $row):
                            foreach ($row as $position):
                                $def = $boxDefinitions[$position];
                                $employees = $grid[$position];
                                $colorClasses = [
                                    'success' => 'bg-success-50 border-success-200 dark:bg-success-900/20 dark:border-success-800',
                                    'brand' => 'bg-brand-50 border-brand-200 dark:bg-brand-900/20 dark:border-brand-800',
                                    'warning' => 'bg-warning-50 border-warning-200 dark:bg-warning-900/20 dark:border-warning-800',
                                    'error' => 'bg-error-50 border-error-200 dark:bg-error-900/20 dark:border-error-800',
                                    'purple' => 'bg-purple-50 border-purple-200 dark:bg-purple-900/20 dark:border-purple-800',
                                    'gray' => 'bg-gray-50 border-gray-200 dark:bg-gray-700/50 dark:border-gray-600'
                                ];
                        ?>
                        <div class="min-h-[200px] p-4 rounded-xl border-2 <?php echo $colorClasses[$def['color']]; ?>"
                             x-data="{ showInfo: false }">
                            <div class="flex items-start justify-between mb-3">
                                <div>
                                    <h4 class="font-semibold text-gray-900 dark:text-white text-sm"><?php echo $def['title']; ?></h4>
                                    <p class="text-xs text-gray-500 dark:text-gray-400"><?php echo count($employees); ?> employees</p>
                                </div>
                                <button @click="showInfo = !showInfo" class="p-1 rounded text-gray-400 hover:text-gray-600">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                </button>
                            </div>
                            
                            <!-- Info tooltip -->
                            <div x-show="showInfo" class="mb-3 p-2 rounded-lg bg-white dark:bg-gray-800 text-xs">
                                <p class="text-gray-600 dark:text-gray-400 mb-1"><?php echo $def['description']; ?></p>
                                <p class="text-gray-500 dark:text-gray-500"><strong>Action:</strong> <?php echo $def['action']; ?></p>
                            </div>
                            
                            <!-- Employee avatars -->
                            <div class="flex flex-wrap gap-2">
                                <?php foreach (array_slice($employees, 0, 8) as $emp): ?>
                                <div class="group relative">
                                    <div class="w-8 h-8 rounded-full bg-gray-200 dark:bg-gray-600 flex items-center justify-center text-xs font-medium text-gray-600 dark:text-gray-300 cursor-pointer hover:ring-2 hover:ring-brand-500">
                                        <?php echo getInitials(explode(' ', $emp['employee_name'])[0], explode(' ', $emp['employee_name'])[1] ?? ''); ?>
                                    </div>
                                    <!-- Tooltip -->
                                    <div class="absolute bottom-full left-1/2 -translate-x-1/2 mb-2 px-2 py-1 bg-gray-900 text-white text-xs rounded whitespace-nowrap opacity-0 group-hover:opacity-100 transition pointer-events-none z-10">
                                        <?php echo $emp['employee_name']; ?>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                                <?php if (count($employees) > 8): ?>
                                <div class="w-8 h-8 rounded-full bg-gray-300 dark:bg-gray-500 flex items-center justify-center text-xs font-medium text-gray-600 dark:text-gray-200">
                                    +<?php echo count($employees) - 8; ?>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php 
                            endforeach;
                        endforeach; 
                        ?>
                    </div>
                    
                    <!-- X-Axis Label -->
                    <div class="flex justify-center mt-4">
                        <span class="text-xs font-medium text-gray-500 dark:text-gray-400">PERFORMANCE →</span>
                    </div>
                    
                    <!-- X-Axis Markers -->
                    <div class="grid grid-cols-3 mt-2">
                        <div class="text-center text-xs text-gray-400">Low</div>
                        <div class="text-center text-xs text-gray-400">Medium</div>
                        <div class="text-center text-xs text-gray-400">High</div>
                    </div>
                </div>
                
                <!-- Y-Axis Markers -->
                <div class="w-12 flex flex-col justify-around text-right pr-2">
                    <span class="text-xs text-gray-400">High</span>
                    <span class="text-xs text-gray-400">Medium</span>
                    <span class="text-xs text-gray-400">Low</span>
                </div>
            </div>
        </div>

        <!-- Legend -->
        <div class="mt-6 bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Box Definitions & Actions</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <?php foreach ($boxDefinitions as $key => $def): ?>
                <div class="p-4 rounded-lg border border-gray-100 dark:border-gray-700">
                    <h4 class="font-medium text-gray-900 dark:text-white"><?php echo $def['title']; ?></h4>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1"><?php echo $def['description']; ?></p>
                    <p class="text-xs text-brand-600 dark:text-brand-400 mt-2">
                        <strong>Action:</strong> <?php echo $def['action']; ?>
                    </p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </main>
</div>

<!-- Assessment Modal -->
<div id="assessmentModal" class="fixed inset-0 z-[99999] hidden">
    <div class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm" onclick="closeAssessmentModal()"></div>
    <div class="fixed inset-0 flex items-center justify-center p-4">
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl max-w-lg w-full">
            <div class="p-6 border-b border-gray-100 dark:border-gray-700">
                <h2 class="text-xl font-semibold text-gray-900 dark:text-white">Add 9-Box Assessment</h2>
            </div>
            <form action="<?php echo htmlspecialchars($eval_api_base); ?>save_nine_box.php" method="POST" class="p-6 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Employee</label>
                    <select name="user_id" required class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                        <option value="">Loading employees…</option>
                    </select>
                    <p id="ninebox-no-employees" class="mt-2 text-sm text-amber-600 dark:text-amber-400 hidden">No employees found. Add employees in the main system (Employer) first — they will appear here.</p>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Performance Rating</label>
                    <div class="grid grid-cols-3 gap-2">
                        <label class="cursor-pointer">
                            <input type="radio" name="performance_rating" value="low" class="hidden peer" required>
                            <div class="p-3 text-center rounded-lg border-2 border-gray-200 peer-checked:border-brand-500 peer-checked:bg-brand-50 dark:border-gray-600 dark:peer-checked:border-brand-500 dark:peer-checked:bg-brand-500/10">
                                <span class="text-sm font-medium">Low</span>
                            </div>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="performance_rating" value="medium" class="hidden peer">
                            <div class="p-3 text-center rounded-lg border-2 border-gray-200 peer-checked:border-brand-500 peer-checked:bg-brand-50 dark:border-gray-600 dark:peer-checked:border-brand-500 dark:peer-checked:bg-brand-500/10">
                                <span class="text-sm font-medium">Medium</span>
                            </div>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="performance_rating" value="high" class="hidden peer">
                            <div class="p-3 text-center rounded-lg border-2 border-gray-200 peer-checked:border-brand-500 peer-checked:bg-brand-50 dark:border-gray-600 dark:peer-checked:border-brand-500 dark:peer-checked:bg-brand-500/10">
                                <span class="text-sm font-medium">High</span>
                            </div>
                        </label>
                    </div>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Potential Rating</label>
                    <div class="grid grid-cols-3 gap-2">
                        <label class="cursor-pointer">
                            <input type="radio" name="potential_rating" value="low" class="hidden peer" required>
                            <div class="p-3 text-center rounded-lg border-2 border-gray-200 peer-checked:border-brand-500 peer-checked:bg-brand-50 dark:border-gray-600 dark:peer-checked:border-brand-500 dark:peer-checked:bg-brand-500/10">
                                <span class="text-sm font-medium">Low</span>
                            </div>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="potential_rating" value="medium" class="hidden peer">
                            <div class="p-3 text-center rounded-lg border-2 border-gray-200 peer-checked:border-brand-500 peer-checked:bg-brand-50 dark:border-gray-600 dark:peer-checked:border-brand-500 dark:peer-checked:bg-brand-500/10">
                                <span class="text-sm font-medium">Medium</span>
                            </div>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="potential_rating" value="high" class="hidden peer">
                            <div class="p-3 text-center rounded-lg border-2 border-gray-200 peer-checked:border-brand-500 peer-checked:bg-brand-50 dark:border-gray-600 dark:peer-checked:border-brand-500 dark:peer-checked:bg-brand-500/10">
                                <span class="text-sm font-medium">High</span>
                            </div>
                        </label>
                    </div>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Notes</label>
                    <textarea name="notes" rows="3" class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white dark:bg-gray-700 dark:border-gray-600 dark:text-white" placeholder="Additional notes..."></textarea>
                </div>
                
                <div class="flex items-center gap-3 pt-4">
                    <button type="button" onclick="closeAssessmentModal()" class="flex-1 px-4 py-3 rounded-lg border border-gray-200 text-gray-700 text-sm font-medium hover:bg-gray-50 dark:border-gray-600 dark:text-gray-300">
                        Cancel
                    </button>
                    <button type="submit" class="flex-1 px-4 py-3 rounded-lg bg-brand-500 text-white text-sm font-medium hover:bg-brand-600">
                        Save Assessment
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
var EVAL_API_BASE = <?php echo json_encode($eval_api_base); ?>;

function openAssessmentModal() {
    document.getElementById('assessmentModal').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
    var select = document.querySelector('select[name="user_id"]');
    var noEmp = document.getElementById('ninebox-no-employees');
    select.innerHTML = '<option value="">Loading…</option>';
    if (noEmp) noEmp.classList.add('hidden');

    fetch(EVAL_API_BASE + 'get_employees.php')
        .then(function(res) { if (!res.ok) throw new Error('Network error'); return res.json(); })
        .then(function(data) {
            select.innerHTML = '<option value="">Select Employee</option>';
            if (Array.isArray(data) && data.length > 0) {
                data.forEach(function(emp) {
                    select.innerHTML += '<option value="' + emp.id + '">' + (emp.first_name || '') + ' ' + (emp.last_name || '') + '</option>';
                });
            } else {
                select.innerHTML = '<option value="">No employees in system</option>';
                if (noEmp) noEmp.classList.remove('hidden');
            }
        })
        .catch(function() {
            select.innerHTML = '<option value="">Failed to load employees</option>';
            if (noEmp) { noEmp.textContent = 'Could not load employee list. Check that employees exist in the main system.'; noEmp.classList.remove('hidden'); }
        });
}

function closeAssessmentModal() {
    document.getElementById('assessmentModal').classList.add('hidden');
    document.body.style.overflow = '';
}
</script>

<?php require_once '../includes/footer.php'; ?>