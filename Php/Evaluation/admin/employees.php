<?php
$pageTitle = 'Employees';
$currentPage = 'employees';

require_once '../config/database.php';
require_once '../includes/header.php';
require_once '../config/use_employees_data.php';

$db = Database::getInstance();

$search = $_GET['search'] ?? '';
$departmentFilter = $_GET['department'] ?? '';
$roleFilter = $_GET['role'] ?? '';
$statusFilter = $_GET['status'] ?? '';

$useEmployees = useEmployeesTable($db);

if ($useEmployees) {
    $whereClause = "1=1";
    if ($search) {
        $searchEsc = $db->escape($search);
        $whereClause .= " AND (e.full_name LIKE '%$searchEsc%' OR e.email LIKE '%$searchEsc%' OR e.employee_code LIKE '%$searchEsc%')";
    }
    if ($departmentFilter) {
        $deptId = intval($departmentFilter);
        $whereClause .= " AND (d.id = $deptId OR e.department = (SELECT name FROM kpi_departments WHERE id = $deptId LIMIT 1) OR e.department = (SELECT code FROM kpi_departments WHERE id = $deptId LIMIT 1))";
    }
    if ($statusFilter) $whereClause .= " AND e.status = '" . $db->escape($statusFilter) . "'";
    $employeesResult = getEmployeesListResult($db, $whereClause, 'full_name');
    $totalEmployees = $db->query("SELECT COUNT(*) as count FROM employees WHERE status = 'active'")->fetch_assoc()['count'];
    $newThisMonth = $db->query("SELECT COUNT(*) as count FROM employees WHERE MONTH(start_date) = MONTH(CURRENT_DATE()) AND YEAR(start_date) = YEAR(CURRENT_DATE())")->fetch_assoc()['count'];
} else {
    $whereClause = "1=1";
    if ($search) {
        $searchEsc = $db->escape($search);
        $whereClause .= " AND (u.first_name LIKE '%$searchEsc%' OR u.last_name LIKE '%$searchEsc%' OR u.email LIKE '%$searchEsc%' OR u.employee_id LIKE '%$searchEsc%')";
    }
    if ($departmentFilter) $whereClause .= " AND u.department_id = " . intval($departmentFilter);
    if ($roleFilter) $whereClause .= " AND u.role = '" . $db->escape($roleFilter) . "'";
    if ($statusFilter) $whereClause .= " AND u.status = '" . $db->escape($statusFilter) . "'";
    $employeesResult = getEmployeesListResult($db, $whereClause, 'first_name');
    $totalEmployees = $db->query("SELECT COUNT(*) as count FROM users WHERE status = 'active'")->fetch_assoc()['count'];
    $newThisMonth = $db->query("SELECT COUNT(*) as count FROM users WHERE MONTH(hire_date) = MONTH(CURRENT_DATE()) AND YEAR(hire_date) = YEAR(CURRENT_DATE())")->fetch_assoc()['count'];
}

$departments = $db->query("SELECT id, name FROM kpi_departments ORDER BY name");
$roles = ['admin', 'manager', 'hr', 'developer', 'it', 'finance', 'marketing', 'employee'];

require_once '../includes/sidebar_admin.php';
?>
        <!-- Page header with page-specific action -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <h1 class="text-xl font-bold text-gray-900 dark:text-white">Employees</h1>
            <a href="add_employee.php" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-brand-500 text-sm font-medium text-white hover:bg-brand-600 transition shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3z"></path></svg>
                Add Employee
            </a>
        </div>

        <!-- Stats -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-white rounded-xl p-4 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                <div class="text-2xl font-bold text-gray-900 dark:text-white"><?php echo $totalEmployees; ?></div>
                <div class="text-sm text-gray-500">Total Employees</div>
            </div>
            <div class="bg-white rounded-xl p-4 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                <div class="text-2xl font-bold text-success-600"><?php echo $newThisMonth; ?></div>
                <div class="text-sm text-gray-500">New This Month</div>
            </div>
            <div class="bg-white rounded-xl p-4 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                <div class="text-2xl font-bold text-brand-600"><?php echo $departments->num_rows; ?></div>
                <div class="text-sm text-gray-500">Departments</div>
            </div>
            <div class="bg-white rounded-xl p-4 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                <div class="text-2xl font-bold text-purple-600"><?php echo count($roles); ?></div>
                <div class="text-sm text-gray-500">Role Types</div>
            </div>
        </div>

        <!-- Search and Filters -->
        <div class="bg-white rounded-2xl p-4 border border-gray-100 dark:bg-gray-800 dark:border-gray-700 mb-6">
            <form method="GET" class="flex flex-wrap items-center gap-4">
                <div class="flex-1 min-w-[200px]">
                    <div class="relative">
                        <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                               placeholder="Search by name, email, or ID..."
                               class="w-full pl-10 pr-4 py-2 rounded-lg border border-gray-200 text-sm focus:ring-2 focus:ring-brand-500 focus:border-transparent dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                        <svg class="absolute left-3 top-2.5 w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                    </div>
                </div>
                
                <select name="department" class="text-sm border border-gray-200 rounded-lg px-3 py-2 bg-white dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                    <option value="">All Departments</option>
                    <?php 
                    $departments->data_seek(0);
                    while ($dept = $departments->fetch_assoc()): 
                    ?>
                    <option value="<?php echo $dept['id']; ?>" <?php echo $departmentFilter == $dept['id'] ? 'selected' : ''; ?>>
                        <?php echo $dept['name']; ?>
                    </option>
                    <?php endwhile; ?>
                </select>
                
                <select name="role" class="text-sm border border-gray-200 rounded-lg px-3 py-2 bg-white dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                    <option value="">All Roles</option>
                    <?php foreach ($roles as $role): ?>
                    <option value="<?php echo $role; ?>" <?php echo $roleFilter === $role ? 'selected' : ''; ?> class="capitalize">
                        <?php echo ucfirst($role); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                
                <select name="status" class="text-sm border border-gray-200 rounded-lg px-3 py-2 bg-white dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                    <option value="">All Statuses</option>
                    <option value="active" <?php echo $statusFilter === 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="inactive" <?php echo $statusFilter === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                    <option value="on_leave" <?php echo $statusFilter === 'on_leave' ? 'selected' : ''; ?>>On Leave</option>
                </select>
                
                <button type="submit" class="px-4 py-2 rounded-lg bg-brand-500 text-white text-sm font-medium hover:bg-brand-600">
                    Search
                </button>
                
                <?php if ($search || $departmentFilter || $roleFilter || $statusFilter): ?>
                <a href="employees.php" class="text-sm text-gray-500 hover:text-gray-700 dark:text-gray-400">Clear</a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Employees Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
            <?php 
            if (!$employeesResult) $employeesResult = $db->query("SELECT 0 as id LIMIT 0");
            while ($emp = $employeesResult->fetch_assoc()): 
                $empName = $emp['full_name'] ?? trim(($emp['first_name'] ?? '') . ' ' . ($emp['last_name'] ?? ''));
                $empFirst = $emp['first_name'] ?? (preg_match('/\s/', $empName) ? trim(substr($empName, 0, strpos($empName, ' '))) : $empName);
                $empLast = $emp['last_name'] ?? (preg_match('/\s/', $empName) ? trim(substr($empName, strrpos($empName, ' ') + 1)) : '');
                if ($empLast === '') $empLast = $empFirst;
            ?>
            <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700 card-hover">
                <div class="flex items-start justify-between mb-4">
                    <div class="flex items-center gap-3">
                        <div class="w-12 h-12 rounded-full bg-gradient-to-br from-brand-400 to-brand-600 flex items-center justify-center text-white font-semibold">
                            <?php echo getInitials($empFirst, $empLast); ?>
                        </div>
                        <div>
                            <h3 class="font-semibold text-gray-900 dark:text-white"><?php echo htmlspecialchars($empName); ?></h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400"><?php echo htmlspecialchars($emp['employee_id'] ?? $emp['id']); ?></p>
                        </div>
                    </div>
                    <span class="px-2 py-0.5 rounded-full text-xs font-medium <?php echo ($emp['status'] ?? '') === 'active' ? 'bg-success-100 text-success-700 dark:bg-success-500/20 dark:text-success-400' : 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-400'; ?>">
                        <?php echo ucfirst($emp['status'] ?? 'active'); ?>
                    </span>
                </div>

                <div class="space-y-2 mb-4">
                    <div class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                        </svg>
                        <?php echo $emp['position'] ?: 'No position'; ?>
                    </div>
                    <div class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                        </svg>
                        <?php echo $emp['department_name'] ?: 'No department'; ?>
                    </div>
                    <div class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                        </svg>
                        <?php echo $emp['email']; ?>
                    </div>
                </div>

                <div class="flex items-center justify-between pt-4 border-t border-gray-100 dark:border-gray-700">
                    <div class="flex items-center gap-4">
                        <?php if ($emp['avg_score']): ?>
                        <div class="text-center">
                            <div class="text-sm font-bold text-gray-900 dark:text-white"><?php echo round($emp['avg_score'], 1); ?></div>
                            <div class="text-xs text-gray-500">Score</div>
                        </div>
                        <?php endif; ?>
                        <div class="text-center">
                            <div class="text-sm font-bold text-gray-900 dark:text-white"><?php echo $emp['active_goals']; ?></div>
                            <div class="text-xs text-gray-500">Goals</div>
                        </div>
                    </div>
                    <div class="flex items-center gap-1">
                        <a href="employee_detail.php?id=<?php echo $emp['id']; ?>" class="p-2 rounded-lg text-gray-400 hover:text-brand-600 hover:bg-brand-50 dark:hover:bg-brand-500/10" title="View">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                            </svg>
                        </a>
                        <a href="edit_employee.php?id=<?php echo $emp['id']; ?>" class="p-2 rounded-lg text-gray-400 hover:text-brand-600 hover:bg-brand-50 dark:hover:bg-brand-500/10" title="Edit">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                            </svg>
                        </a>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </main>
</div>

<script>
function exportEmployees() {
    window.location.href = '../api/export_employees.php?' + new URLSearchParams(window.location.search).toString();
}
</script>

<?php require_once '../includes/footer.php'; ?>