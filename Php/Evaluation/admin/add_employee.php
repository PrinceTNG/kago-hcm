<?php
$pageTitle = 'Add Employee';
$currentPage = 'employees';

require_once '../config/database.php';
require_once '../includes/header.php';

$db = Database::getInstance();
$error = '';
$success = '';

// Get departments and managers
$departments = $db->query("SELECT id, name FROM kpi_departments ORDER BY name");
$managers = $db->query("SELECT id, first_name, last_name FROM users WHERE role IN ('admin', 'manager', 'hr') AND status = 'active' ORDER BY first_name");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $employee_id = sanitize($_POST['employee_id']);
    $email = sanitize($_POST['email']);
    $first_name = sanitize($_POST['first_name']);
    $last_name = sanitize($_POST['last_name']);
    $role = sanitize($_POST['role']);
    $department_id = !empty($_POST['department_id']) ? intval($_POST['department_id']) : null;
    $position = sanitize($_POST['position']);
    $phone = sanitize($_POST['phone']);
    $hire_date = sanitize($_POST['hire_date']);
    $manager_id = !empty($_POST['manager_id']) ? intval($_POST['manager_id']) : null;
    
    // Validate
    if (empty($employee_id) || empty($email) || empty($first_name) || empty($last_name)) {
        $error = 'Please fill in all required fields';
    } else {
        // Check for duplicates
        $checkEmail = $db->query("SELECT id FROM users WHERE email = '" . $db->escape($email) . "'");
        $checkEmpId = $db->query("SELECT id FROM users WHERE employee_id = '" . $db->escape($employee_id) . "'");
        
        if ($checkEmail->num_rows > 0) {
            $error = 'Email already exists';
        } elseif ($checkEmpId->num_rows > 0) {
            $error = 'Employee ID already exists';
        } else {
            $stmt = $db->prepare("INSERT INTO users (employee_id, email, first_name, last_name, role, department_id, position, phone, hire_date, manager_id, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')");
            $stmt->bind_param("sssssisssi", $employee_id, $email, $first_name, $last_name, $role, $department_id, $position, $phone, $hire_date, $manager_id);
            
            if ($stmt->execute()) {
                $newUserId = $db->lastInsertId();
                
                // Get default user ID for audit log
                $userResult = $db->query("SELECT id FROM users LIMIT 1");
                $currentUserData = $userResult->fetch_assoc();
                $currentUser = $currentUserData['id'] ?? 1;
                
                // Log action
                $log_stmt = $db->prepare("INSERT INTO audit_log (user_id, action, entity_type, entity_id, new_values) VALUES (?, 'create', 'user', ?, ?)");
                $logData = json_encode(['email' => $email, 'name' => "$first_name $last_name"]);
                $log_stmt->bind_param("iis", $currentUser, $newUserId, $logData);
                $log_stmt->execute();
                
                // Create notification for new employee
                $notif_stmt = $db->prepare("INSERT INTO notifications (user_id, type, title, message) VALUES (?, 'welcome', 'Welcome to Kago HC!', 'Your account has been created. Start by setting up your goals.')");
                $notif_stmt->bind_param("i", $newUserId);
                $notif_stmt->execute();
                
                header("Location: employees.php?success=added");
                exit;
            } else {
                $error = 'Failed to create employee';
            }
        }
    }
}

require_once '../includes/sidebar_admin.php';
?>
        <!-- Page header with page-specific action -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <a href="employees.php" class="inline-flex items-center gap-2 text-sm font-medium text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white w-fit">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                Back to Employees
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
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-6">Basic Information</h2>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Employee ID *</label>
                            <input type="text" name="employee_id" required 
                                   class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 focus:ring-2 focus:ring-brand-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                                   placeholder="EMP001">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Email Address *</label>
                            <input type="email" name="email" required 
                                   class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 focus:ring-2 focus:ring-brand-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                                   placeholder="employee@kagohc.com">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">First Name *</label>
                            <input type="text" name="first_name" required 
                                   class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 focus:ring-2 focus:ring-brand-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                                   placeholder="John">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Last Name *</label>
                            <input type="text" name="last_name" required 
                                   class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 focus:ring-2 focus:ring-brand-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                                   placeholder="Doe">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Phone Number</label>
                            <input type="tel" name="phone" 
                                   class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 focus:ring-2 focus:ring-brand-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                                   placeholder="+1 234 567 8900">
                        </div>
                    </div>
                </div>

                <!-- Work Info -->
                <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-6">Work Information</h2>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Role *</label>
                            <select name="role" required
                                    class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 focus:ring-2 focus:ring-brand-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                <option value="employee">Employee</option>
                                <option value="developer">Developer</option>
                                <option value="it">IT</option>
                                <option value="hr">HR</option>
                                <option value="finance">Finance</option>
                                <option value="marketing">Marketing</option>
                                <option value="manager">Manager</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Department</label>
                            <select name="department_id"
                                    class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 focus:ring-2 focus:ring-brand-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                <option value="">Select Department</option>
                                <?php while ($dept = $departments->fetch_assoc()): ?>
                                <option value="<?php echo $dept['id']; ?>"><?php echo $dept['name']; ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Position/Title</label>
                            <input type="text" name="position" 
                                   class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 focus:ring-2 focus:ring-brand-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                                   placeholder="Software Engineer">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Hire Date</label>
                            <input type="date" name="hire_date" 
                                   class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 focus:ring-2 focus:ring-brand-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                        </div>
                        
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Reports To</label>
                            <select name="manager_id"
                                    class="w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-gray-900 focus:ring-2 focus:ring-brand-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                <option value="">Select Manager</option>
                                <?php while ($mgr = $managers->fetch_assoc()): ?>
                                <option value="<?php echo $mgr['id']; ?>"><?php echo $mgr['first_name'] . ' ' . $mgr['last_name']; ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Actions -->
                <div class="flex items-center justify-end gap-4">
                    <a href="employees.php" class="px-6 py-3 rounded-lg border border-gray-200 text-gray-700 text-sm font-medium hover:bg-gray-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700">
                        Cancel
                    </a>
                    <button type="submit" class="px-6 py-3 rounded-lg bg-brand-500 text-white text-sm font-medium hover:bg-brand-600">
                        Create Employee
                    </button>
                </div>
            </form>
        </div>
    </main>
</div>

<?php require_once '../includes/footer.php'; ?>