<?php
$pageTitle = 'My Profile';
$currentPage = 'profile';

require_once '../config/database.php';
require_once '../includes/header.php';
require_once '../config/use_employees_data.php';

$userId = $currentUser['id'];
$db = Database::getInstance();

// Get user/employee details (from HumanCapital employees when available)
if (useEmployeesTable($db)) {
    $user = getCurrentEmployee($db, $userId);
    if (!$user) $user = ['full_name' => '', 'department_name' => '', 'first_name' => '', 'last_name' => '', 'position' => '', 'employee_id' => '', 'email' => '', 'manager_name' => '', 'hire_date' => '', 'phone' => '', 'role' => 'employee'];
} else {
    $user = $db->query("
        SELECT u.*, d.name as department_name,
               CONCAT(m.first_name, ' ', m.last_name) as manager_name
        FROM users u
        LEFT JOIN kpi_departments d ON u.department_id = d.id
        LEFT JOIN users m ON u.manager_id = m.id
        WHERE u.id = " . (int)$userId . "
    ")->fetch_assoc();
}

// Handle profile update (phone: update employees or users)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone = sanitize($_POST['phone'] ?? '');
    if (useEmployeesTable($db)) {
        $stmt = $db->prepare("UPDATE employees SET phone = ? WHERE employee_id = ?");
        $stmt->bind_param("si", $phone, $userId);
        $stmt->execute();
    } else {
        $stmt = $db->prepare("UPDATE users SET phone = ?, updated_at = NOW() WHERE id = ?");
        $stmt->bind_param("si", $phone, $userId);
        $stmt->execute();
    }
    $success = 'Profile updated successfully!';
    if (useEmployeesTable($db)) {
        $user = getCurrentEmployee($db, $userId);
    } else {
        $user = $db->query("SELECT u.*, d.name as department_name FROM users u LEFT JOIN kpi_departments d ON u.department_id = d.id WHERE u.id = " . (int)$userId)->fetch_assoc();
    }
}

require_once '../includes/sidebar_employee.php';
?>
        <div class="max-w-3xl mx-auto">
            <?php if (isset($success)): ?>
            <div class="mb-6 p-4 rounded-lg bg-success-50 border border-success-200 dark:bg-success-900/20 dark:border-success-800">
                <p class="text-sm text-success-700 dark:text-success-400"><?php echo $success; ?></p>
            </div>
            <?php endif; ?>
            
            <?php if (isset($error)): ?>
            <div class="mb-6 p-4 rounded-lg bg-error-50 border border-error-200 dark:bg-error-900/20 dark:border-error-800">
                <p class="text-sm text-error-700 dark:text-error-400"><?php echo $error; ?></p>
            </div>
            <?php endif; ?>

            <!-- Profile Header -->
            <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700 mb-6">
                <div class="flex items-center gap-6">
                    <div class="w-24 h-24 rounded-2xl bg-gradient-to-br from-brand-400 to-brand-600 flex items-center justify-center text-white text-3xl font-bold">
                        <?php echo getInitials($user['first_name'] ?? '', $user['last_name'] ?? ''); ?>
                    </div>
                    <div>
                        <h2 class="text-2xl font-bold text-gray-900 dark:text-white">
                            <?php echo htmlspecialchars($user['full_name'] ?? ($user['first_name'] . ' ' . $user['last_name'])); ?>
                        </h2>
                        <p class="text-gray-500 dark:text-gray-400"><?php echo $user['position'] ?: 'No position'; ?></p>
                        <p class="text-sm text-gray-400 dark:text-gray-500 mt-1"><?php echo $user['department_name'] ?: 'No department'; ?></p>
                    </div>
                </div>
            </div>

            <form method="POST" class="space-y-6">
                <!-- Basic Info (Read-only) -->
                <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-6">Basic Information</h3>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-500 dark:text-gray-400 mb-2">Employee ID</label>
                            <div class="px-4 py-3 rounded-lg bg-gray-50 text-gray-700 dark:bg-gray-700 dark:text-gray-300">
                                <?php echo htmlspecialchars($user['employee_id'] ?? ''); ?>
                            </div>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-500 dark:text-gray-400 mb-2">Email</label>
                            <div class="px-4 py-3 rounded-lg bg-gray-50 text-gray-700 dark:bg-gray-700 dark:text-gray-300">
                                <?php echo $user['email']; ?>
                            </div>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-500 dark:text-gray-400 mb-2">Role</label>
                            <div class="px-4 py-3 rounded-lg bg-gray-50 text-gray-700 dark:bg-gray-700 dark:text-gray-300 capitalize">
                                <?php echo htmlspecialchars($user['role'] ?? 'employee'); ?>
                            </div>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-500 dark:text-gray-400 mb-2">Reports To</label>
                            <div class="px-4 py-3 rounded-lg bg-gray-50 text-gray-700 dark:bg-gray-700 dark:text-gray-300">
                                <?php echo $user['manager_name'] ?: 'N/A'; ?>
                            </div>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-500 dark:text-gray-400 mb-2">Hire Date</label>
                            <div class="px-4 py-3 rounded-lg bg-gray-50 text-gray-700 dark:bg-gray-700 dark:text-gray-300">
                                <?php echo !empty($user['hire_date']) ? formatDate($user['hire_date']) : 'N/A'; ?>
                            </div>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Phone Number</label>
                            <input type="tel" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>"
                                   class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 focus:ring-2 focus:ring-brand-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                                   placeholder="+1 234 567 8900">
                        </div>
                    </div>
                </div>

                <!-- Save Button -->
                <div class="flex justify-end">
                    <button type="submit" class="px-6 py-3 rounded-lg bg-brand-500 text-white text-sm font-medium hover:bg-brand-600">
                        Save Changes
                    </button>
                </div>
            </form>
        </div>
    </main>
</div>

<?php require_once '../includes/footer.php'; ?>