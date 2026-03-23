<?php
require_once '../config/database.php';
require_once '../config/use_employees_data.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$db = Database::getInstance();

try {
    $name = sanitize($_POST['name'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $role_type = sanitize($_POST['role_type'] ?? 'all');
    $department_id = !empty($_POST['department_id']) ? intval($_POST['department_id']) : null;
    $review_period = sanitize($_POST['review_period'] ?? 'quarterly');
    $is_active = ($_POST['is_active'] ?? '0') === '1' ? 1 : 0;
    $categories = json_decode($_POST['categories'] ?? '[]', true);
    
    // created_by: use employee_id when using HumanCapital employees table
    if (useEmployeesTable($db)) {
        $empRes = $db->query("SELECT employee_id FROM employees WHERE status = 'active' ORDER BY employee_id ASC LIMIT 1");
        $created_by = ($empRes && $empRes->num_rows > 0) ? (int)$empRes->fetch_assoc()['employee_id'] : 1;
    } else {
        $userResult = $db->query("SELECT id FROM users LIMIT 1");
        $user = $userResult ? $userResult->fetch_assoc() : null;
        $created_by = $user['id'] ?? 1;
    }

    if (empty($name)) {
        echo json_encode(['success' => false, 'message' => 'Template name is required']);
        exit;
    }

    // Insert template
    $stmt = $db->prepare("INSERT INTO kpi_templates (name, description, role_type, department_id, review_period, is_active, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssisii", $name, $description, $role_type, $department_id, $review_period, $is_active, $created_by);
    $stmt->execute();
    $template_id = $db->lastInsertId();

    // Insert categories and metrics
    foreach ($categories as $catIndex => $category) {
        if (empty($category['name'])) continue;

        $cat_stmt = $db->prepare("INSERT INTO kpi_categories (template_id, name, weight, sort_order) VALUES (?, ?, ?, ?)");
        $cat_weight = floatval($category['weight'] ?? 0);
        $cat_stmt->bind_param("isdi", $template_id, $category['name'], $cat_weight, $catIndex);
        $cat_stmt->execute();
        $category_id = $db->lastInsertId();

        // Insert metrics for this category
        if (!empty($category['metrics'])) {
            foreach ($category['metrics'] as $metIndex => $metric) {
                if (empty($metric['name'])) continue;

                $met_stmt = $db->prepare("INSERT INTO kpi_metrics (category_id, template_id, name, measurement_type, target_value, weight, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $met_target = floatval($metric['target'] ?? 0);
                $met_weight = floatval($metric['weight'] ?? 0);
                $met_type = $metric['type'] ?? 'rating';
                $met_stmt->bind_param("iissddi", $category_id, $template_id, $metric['name'], $met_type, $met_target, $met_weight, $metIndex);
                $met_stmt->execute();
            }
        }
    }

    // Log the action (non-fatal if audit_log missing or fails)
    try {
        $log_stmt = $db->prepare("INSERT INTO audit_log (user_id, action, entity_type, entity_id, new_values) VALUES (?, 'create', 'kpi_template', ?, ?)");
        $log_data = json_encode(['name' => $name, 'is_active' => $is_active]);
        $log_stmt->bind_param("iis", $created_by, $template_id, $log_data);
        $log_stmt->execute();
    } catch (Exception $e) { /* ignore */ }

    echo json_encode(['success' => true, 'message' => 'Template saved successfully', 'template_id' => $template_id]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>