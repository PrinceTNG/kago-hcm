<?php
$pageTitle = 'Edit Employee';
$currentPage = 'employees';

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/use_employees_data.php';
require_once __DIR__ . '/../includes/header.php';

$db = Database::getInstance();
$employeeId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($employeeId < 1) {
    redirect('employees.php');
}

$error = '';
$success = '';

// Load employee or user
if (useEmployeesTable($db)) {
    $employee = getCurrentEmployee($db, $employeeId);
    if (!$employee) {
        redirect('employees.php');
    }
    $isEmployeesTable = true;
} else {
    $res = $db->query("SELECT u.*, d.name as department_name FROM users u LEFT JOIN kpi_departments d ON u.department_id = d.id WHERE u.id = $employeeId");
    $employee = ($res && $res->num_rows > 0) ? $res->fetch_assoc() : null;
    if (!$employee) {
        redirect('employees.php');
    }
    $isEmployeesTable = false;
}

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($isEmployeesTable) {
        $full_name = trim(sanitize($_POST['full_name'] ?? ''));
        $email = trim(sanitize($_POST['email'] ?? ''));
        $position = trim(sanitize($_POST['position'] ?? ''));
        $department = trim(sanitize($_POST['department'] ?? ''));
        $phone = trim(sanitize($_POST['phone'] ?? ''));
        $status = in_array($_POST['status'] ?? '', ['active', 'on_leave', 'inactive'], true) ? $_POST['status'] : 'active';
        if ($full_name === '' || $email === '') {
            $error = 'Full name and email are required.';
        } else {
            $sql = "UPDATE employees SET full_name = '" . $db->escape($full_name) . "', email = '" . $db->escape($email) . "', position = '" . $db->escape($position) . "', department = '" . $db->escape($department) . "', phone = '" . $db->escape($phone) . "', status = '" . $db->escape($status) . "' WHERE employee_id = " . (int)$employeeId;
            if (@$db->query($sql)) {
                header("Location: employee_detail.php?id=" . (int)$employeeId . "&success=updated");
                exit;
            }
            $error = 'Failed to update. The employees table may use different column names.';
        }
    } else {
        $first_name = trim(sanitize($_POST['first_name'] ?? ''));
        $last_name = trim(sanitize($_POST['last_name'] ?? ''));
        $email = trim(sanitize($_POST['email'] ?? ''));
        $position = trim(sanitize($_POST['position'] ?? ''));
        $phone = trim(sanitize($_POST['phone'] ?? ''));
        $department_id = !empty($_POST['department_id']) ? (int)$_POST['department_id'] : null;
        $role = sanitize($_POST['role'] ?? 'employee');
        $manager_id = !empty($_POST['manager_id']) ? (int)$_POST['manager_id'] : null;
        $status = in_array($_POST['status'] ?? '', ['active', 'inactive', 'on_leave'], true) ? $_POST['status'] : 'active';
        if ($first_name === '' || $last_name === '' || $email === '') {
            $error = 'First name, last name and email are required.';
        } else {
            $stmt = $db->prepare("UPDATE users SET first_name = ?, last_name = ?, email = ?, position = ?, phone = ?, department_id = ?, role = ?, manager_id = ?, status = ? WHERE id = ?");
            $stmt->bind_param("sssssisii", $first_name, $last_name, $email, $position, $phone, $department_id, $role, $manager_id, $status, $employeeId);
            if ($stmt->execute()) {
                header("Location: employee_detail.php?id=" . (int)$employeeId . "&success=updated");
                exit;
            }
            $error = 'Failed to update user.';
        }
    }
}

$departments = $db->query("SELECT id, name FROM kpi_departments ORDER BY name");
$managers = useEmployeesTable($db)
    ? $db->query("SELECT employee_id as id, full_name FROM employees WHERE status = 'active' AND employee_id != " . (int)$employeeId . " ORDER BY full_name")
    : $db->query("SELECT id, first_name, last_name FROM users WHERE role IN ('admin', 'manager', 'hr') AND status = 'active' AND id != " . (int)$employeeId . " ORDER BY first_name");

require_once __DIR__ . '/../includes/sidebar_admin.php';
?>
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <a href="employees.php" class="inline-flex items-center gap-2 text-sm font-medium text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white w-fit">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                Back to Employees
            </a>
            <a href="employee_detail.php?id=<?php echo (int)$employeeId; ?>" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-gray-200 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700">
                View profile
            </a>
        </div>

        <div class="max-w-3xl mx-auto">
            <?php if ($error): ?>
            <div class="mb-6 p-4 rounded-lg bg-red-50 border border-red-200 dark:bg-red-900/20 dark:border-red-800">
                <p class="text-sm text-red-700 dark:text-red-400"><?php echo htmlspecialchars($error); ?></p>
            </div>
            <?php endif; ?>

            <form method="POST" class="space-y-6">
                <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-6">Basic Information</h2>
                    <?php if ($isEmployeesTable): ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Full Name *</label>
                            <input type="text" name="full_name" required value="<?php echo htmlspecialchars($employee['full_name'] ?? ''); ?>"
                                   class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 focus:ring-2 focus:ring-brand-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Email *</label>
                            <input type="email" name="email" required value="<?php echo htmlspecialchars($employee['email'] ?? ''); ?>"
                                   class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 focus:ring-2 focus:ring-brand-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Phone</label>
                            <input type="tel" name="phone" value="<?php echo htmlspecialchars($employee['phone'] ?? ''); ?>"
                                   class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 focus:ring-2 focus:ring-brand-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Position</label>
                            <input type="text" name="position" value="<?php echo htmlspecialchars($employee['position'] ?? ''); ?>"
                                   class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 focus:ring-2 focus:ring-brand-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Department</label>
                            <input type="text" name="department" value="<?php echo htmlspecialchars($employee['department'] ?? $employee['department_name'] ?? ''); ?>"
                                   class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 focus:ring-2 focus:ring-brand-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Status</label>
                            <select name="status" class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 focus:ring-2 focus:ring-brand-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                <option value="active" <?php echo ($employee['status'] ?? '') === 'active' ? 'selected' : ''; ?>>Active</option>
                                <option value="on_leave" <?php echo ($employee['status'] ?? '') === 'on_leave' ? 'selected' : ''; ?>>On Leave</option>
                                <option value="inactive" <?php echo ($employee['status'] ?? '') === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                            </select>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">First Name *</label>
                            <input type="text" name="first_name" required value="<?php echo htmlspecialchars($employee['first_name'] ?? ''); ?>"
                                   class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 focus:ring-2 focus:ring-brand-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Last Name *</label>
                            <input type="text" name="last_name" required value="<?php echo htmlspecialchars($employee['last_name'] ?? ''); ?>"
                                   class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 focus:ring-2 focus:ring-brand-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Email *</label>
                            <input type="email" name="email" required value="<?php echo htmlspecialchars($employee['email'] ?? ''); ?>"
                                   class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 focus:ring-2 focus:ring-brand-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Phone</label>
                            <input type="tel" name="phone" value="<?php echo htmlspecialchars($employee['phone'] ?? ''); ?>"
                                   class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 focus:ring-2 focus:ring-brand-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Position</label>
                            <input type="text" name="position" value="<?php echo htmlspecialchars($employee['position'] ?? ''); ?>"
                                   class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 focus:ring-2 focus:ring-brand-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Department</label>
                            <select name="department_id" class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 focus:ring-2 focus:ring-brand-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                <option value="">Select Department</option>
                                <?php if ($departments) while ($d = $departments->fetch_assoc()): ?>
                                <option value="<?php echo $d['id']; ?>" <?php echo (isset($employee['department_id']) && (int)$employee['department_id'] === (int)$d['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($d['name']); ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Role</label>
                            <select name="role" class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 focus:ring-2 focus:ring-brand-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                <?php foreach (['employee', 'developer', 'it', 'hr', 'finance', 'marketing', 'manager', 'admin'] as $r): ?>
                                <option value="<?php echo $r; ?>" <?php echo ($employee['role'] ?? '') === $r ? 'selected' : ''; ?>><?php echo ucfirst($r); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Status</label>
                            <select name="status" class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 focus:ring-2 focus:ring-brand-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                <option value="active" <?php echo ($employee['status'] ?? '') === 'active' ? 'selected' : ''; ?>>Active</option>
                                <option value="inactive" <?php echo ($employee['status'] ?? '') === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                <option value="on_leave" <?php echo ($employee['status'] ?? '') === 'on_leave' ? 'selected' : ''; ?>>On Leave</option>
                            </select>
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Reports To</label>
                            <select name="manager_id" class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 focus:ring-2 focus:ring-brand-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                <option value="">Select Manager</option>
                                <?php if ($managers) while ($m = $managers->fetch_assoc()): ?>
                                <option value="<?php echo (int)$m['id']; ?>" <?php echo (isset($employee['manager_id']) && (int)$employee['manager_id'] === (int)$m['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($m['full_name'] ?? trim(($m['first_name'] ?? '') . ' ' . ($m['last_name'] ?? ''))); ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="flex items-center justify-end gap-4">
                    <a href="employee_detail.php?id=<?php echo (int)$employeeId; ?>" class="px-6 py-3 rounded-lg border border-gray-200 text-gray-700 text-sm font-medium hover:bg-gray-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700">Cancel</a>
                    <button type="submit" class="px-6 py-3 rounded-lg bg-brand-500 text-white text-sm font-medium hover:bg-brand-600">Save changes</button>
                </div>
            </form>
        </div>
    </main>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
