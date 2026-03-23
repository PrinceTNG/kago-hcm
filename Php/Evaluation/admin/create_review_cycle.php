<?php
$pageTitle = 'Create Review Cycle';
$currentPage = 'reviews';

require_once '../config/database.php';
require_once '../config/use_employees_data.php';

$db = Database::getInstance();
$useEmployees = useEmployeesTable($db);
if ($useEmployees) {
    $empRes = $db->query("SELECT employee_id FROM employees WHERE status = 'active' ORDER BY employee_id ASC LIMIT 1");
    $created_by = ($empRes && $empRes->num_rows > 0) ? (int)$empRes->fetch_assoc()['employee_id'] : 1;
} else {
    $userRes = $db->query("SELECT id FROM users LIMIT 1");
    $userRow = ($userRes && $userRes->num_rows > 0) ? $userRes->fetch_assoc() : null;
    $created_by = $userRow['id'] ?? 1;
}

$error = '';

// Handle form submission BEFORE any output (so redirect works)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name'] ?? '');
    $start_date = sanitize($_POST['start_date'] ?? '');
    $end_date = sanitize($_POST['end_date'] ?? '');
    $self_review_deadline = sanitize($_POST['self_review_deadline'] ?? '');
    $manager_review_deadline = sanitize($_POST['manager_review_deadline'] ?? '');
    $calibration_deadline = !empty(trim($_POST['calibration_deadline'] ?? '')) ? sanitize($_POST['calibration_deadline']) : null;
    $template_id = intval($_POST['template_id'] ?? 0);
    $department_ids = $_POST['departments'] ?? [];
    $auto_assign = isset($_POST['auto_assign']);

    if ($name !== '' && $start_date !== '' && $end_date !== '' && $template_id > 0) {
        $stmt = $db->prepare("INSERT INTO review_cycles (name, start_date, end_date, self_review_deadline, manager_review_deadline, calibration_deadline, status, created_by) VALUES (?, ?, ?, ?, ?, ?, 'draft', ?)");
        $stmt->bind_param("ssssssi", $name, $start_date, $end_date, $self_review_deadline, $manager_review_deadline, $calibration_deadline, $created_by);
        if ($stmt->execute()) {
            $cycle_id = $db->lastInsertId();

            if ($auto_assign) {
                if ($useEmployees) {
                    $where = "e.status = 'active'";
                    if (!empty($department_ids)) {
                        $placeholders = implode(',', array_fill(0, count($department_ids), '?'));
                        $deptNames = [];
                        $stmtDept = $db->prepare("SELECT name, code FROM kpi_departments WHERE id IN ($placeholders)");
                        $stmtDept->bind_param(str_repeat('i', count($department_ids)), ...$department_ids);
                        $stmtDept->execute();
                        $resDept = $stmtDept->get_result();
                        while ($d = $resDept->fetch_assoc()) {
                            $deptNames[] = $db->escape($d['name']);
                            if ($d['code']) $deptNames[] = $db->escape($d['code']);
                        }
                        if (!empty($deptNames)) {
                            $inList = "'" . implode("','", $deptNames) . "'";
                            $where .= " AND (e.department IN ($inList))";
                        }
                    }
                    $employees = $db->query("SELECT e.employee_id AS id, e.reporting_manager AS manager_id FROM employees e WHERE $where ORDER BY e.employee_id");
                } else {
                    $where = "status = 'active'";
                    if (!empty($department_ids)) {
                        $dept_ids = implode(',', array_map('intval', $department_ids));
                        $where .= " AND department_id IN ($dept_ids)";
                    }
                    $employees = $db->query("SELECT id, manager_id FROM users WHERE $where");
                }
                if ($employees) {
                    while ($emp = $employees->fetch_assoc()) {
                        $empId = (int)$emp['id'];
                        $stmt = $db->prepare("INSERT INTO performance_reviews (employee_id, reviewer_id, cycle_id, template_id, review_type, status) VALUES (?, ?, ?, ?, 'self', 'not_started')");
                        $stmt->bind_param("iiii", $empId, $empId, $cycle_id, $template_id);
                        $stmt->execute();
                        $managerId = !empty($emp['manager_id']) ? (int)$emp['manager_id'] : null;
                        if ($managerId) {
                            $stmt = $db->prepare("INSERT INTO performance_reviews (employee_id, reviewer_id, cycle_id, template_id, review_type, status) VALUES (?, ?, ?, ?, 'manager', 'not_started')");
                            $stmt->bind_param("iiii", $empId, $managerId, $cycle_id, $template_id);
                            $stmt->execute();
                        }
                        $notif_stmt = $db->prepare("INSERT INTO notifications (user_id, type, title, message) VALUES (?, 'review_cycle', 'New Review Cycle', ?)");
                        $message = "A new review cycle '$name' has been initiated. Please complete your self-assessment.";
                        $notif_stmt->bind_param("is", $empId, $message);
                        $notif_stmt->execute();
                    }
                }
            }

            header("Location: review_cycles.php?success=created");
            exit;
        }
    }
    $error = 'Please fill in all required fields';
}

require_once '../includes/header.php';

$db = Database::getInstance();

// Get templates
$templates = $db->query("SELECT id, name, role_type FROM kpi_templates WHERE is_active = 1 ORDER BY name");
if (!$templates) {
    $templates = $db->query("SELECT id, name, role_type FROM kpi_templates WHERE 0");
}

// Get departments
$departments = $db->query("SELECT id, name FROM kpi_departments ORDER BY name");
if (!$departments) {
    $departments = $db->query("SELECT id, name FROM kpi_departments WHERE 0");
}

require_once '../includes/sidebar_admin.php';
?>
        <!-- Page header with page-specific action -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <a href="review_cycles.php" class="inline-flex items-center gap-2 text-sm font-medium text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white w-fit">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                Back to Review Cycles
            </a>
        </div>

        <div class="max-w-3xl mx-auto">
            <?php if ($error): ?>
            <div class="mb-6 p-4 rounded-lg bg-error-50 border border-error-200 dark:bg-error-900/20 dark:border-error-800">
                <p class="text-sm text-error-700 dark:text-error-400"><?php echo $error; ?></p>
            </div>
            <?php endif; ?>

            <form method="POST" class="space-y-6">
                <!-- Basic Info -->
                <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-6">Cycle Information</h2>
                    
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Cycle Name *</label>
                            <input type="text" name="name" required 
                                   class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 focus:ring-2 focus:ring-brand-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                                   placeholder="e.g., Q1 2025 Performance Review">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">KPI Template *</label>
                            <select name="template_id" required
                                    class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 focus:ring-2 focus:ring-brand-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                <option value="">Select Template</option>
                                <?php while ($tpl = $templates->fetch_assoc()): ?>
                                <option value="<?php echo $tpl['id']; ?>"><?php echo $tpl['name']; ?> (<?php echo ucfirst($tpl['role_type']); ?>)</option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Start Date *</label>
                                <input type="date" name="start_date" required 
                                       class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 focus:ring-2 focus:ring-brand-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">End Date *</label>
                                <input type="date" name="end_date" required 
                                       class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 focus:ring-2 focus:ring-brand-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Deadlines -->
                <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-6">Deadlines</h2>
                    
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Self-Review Deadline</label>
                            <input type="date" name="self_review_deadline"
                                   class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 focus:ring-2 focus:ring-brand-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Manager Review Deadline</label>
                            <input type="date" name="manager_review_deadline"
                                   class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 focus:ring-2 focus:ring-brand-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Calibration Deadline</label>
                            <input type="date" name="calibration_deadline"
                                   class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 focus:ring-2 focus:ring-brand-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                        </div>
                    </div>
                </div>

                <!-- Assignment -->
                <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-6">Assignment</h2>
                    
                    <div class="space-y-4">
                        <div class="flex items-center gap-3 p-4 rounded-lg border border-gray-100 dark:border-gray-700">
                            <input type="checkbox" name="auto_assign" id="auto_assign" checked
                                   class="w-5 h-5 rounded border-gray-300 text-brand-500 focus:ring-brand-500">
                            <div>
                                <label for="auto_assign" class="font-medium text-gray-900 dark:text-white cursor-pointer">Auto-assign reviews</label>
                                <p class="text-sm text-gray-500 dark:text-gray-400">Automatically create review assignments for all selected employees</p>
                            </div>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Departments (leave empty for all)</label>
                            <div class="grid grid-cols-2 md:grid-cols-3 gap-2">
                                <?php 
                                $departments->data_seek(0);
                                while ($dept = $departments->fetch_assoc()): 
                                ?>
                                <label class="flex items-center gap-2 p-3 rounded-lg border border-gray-200 dark:border-gray-600 cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-700">
                                    <input type="checkbox" name="departments[]" value="<?php echo $dept['id']; ?>"
                                           class="w-4 h-4 rounded border-gray-300 text-brand-500 focus:ring-brand-500">
                                    <span class="text-sm text-gray-700 dark:text-gray-300"><?php echo $dept['name']; ?></span>
                                </label>
                                <?php endwhile; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Actions -->
                <div class="flex items-center justify-end gap-4">
                    <a href="review_cycles.php" class="px-6 py-3 rounded-lg border border-gray-200 text-gray-700 text-sm font-medium hover:bg-gray-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700">
                        Cancel
                    </a>
                    <button type="submit" class="px-6 py-3 rounded-lg bg-brand-500 text-white text-sm font-medium hover:bg-brand-600">
                        Create Cycle
                    </button>
                </div>
            </form>
        </div>
    </main>
</div>

<?php require_once '../includes/footer.php'; ?>