<?php
/**
 * Use the same HumanCapital employees table as build12/employer (manage-employees/employees.html).
 * Evaluation must NOT use the users table for employees; all employee data comes from the employees table.
 * Column for active state matches employer: "status" (e.g. active, on_leave, inactive).
 */

/** Status column and active value used by employer employees table */
function employeesStatusColumn() { return 'status'; }
function employeesActiveValue() { return 'active'; }

/**
 * Get current employee row from employees table (same table as employer).
 * Returns array with keys compatible with legacy "user" shape: id, first_name, last_name, employee_id (code), email, position, department_id, department_name, manager_id, hire_date, status, phone, manager_name.
 * $employeeId = optional; if not set, uses first active employee (for demo).
 */
function getCurrentEmployee($db, $employeeId = null) {
    $statusCol = employeesStatusColumn();
    if ($employeeId !== null) {
        $id = (int) $employeeId;
        $q = "SELECT e.employee_id AS id, e.employee_code AS employee_id, e.full_name, e.email, e.position, 
               e.reporting_manager AS manager_id, e.start_date AS hire_date, e.$statusCol AS status, e.phone,
               e.department,
               d.id AS department_id, d.name AS department_name,
               m.full_name AS manager_name
               FROM employees e
               LEFT JOIN kpi_departments d ON (d.name = e.department OR d.code = e.department)
               LEFT JOIN employees m ON m.employee_id = e.reporting_manager
               WHERE e.employee_id = $id";
    } else {
        $active = employeesActiveValue();
        $q = "SELECT e.employee_id AS id, e.employee_code AS employee_id, e.full_name, e.email, e.position, 
               e.reporting_manager AS manager_id, e.start_date AS hire_date, e.$statusCol AS status, e.phone,
               e.department,
               d.id AS department_id, d.name AS department_name,
               m.full_name AS manager_name
               FROM employees e
               LEFT JOIN kpi_departments d ON (d.name = e.department OR d.code = e.department)
               LEFT JOIN employees m ON m.employee_id = e.reporting_manager
               WHERE e.$statusCol = '" . $db->escape($active) . "'
               ORDER BY e.employee_id ASC
               LIMIT 1";
    }
    $res = $db->query($q);
    if (!$res || $res->num_rows === 0) return null;
    $row = $res->fetch_assoc();
    $row['first_name'] = trim((string) (preg_match('/\s/', $row['full_name']) ? substr($row['full_name'], 0, strpos($row['full_name'], ' ')) : $row['full_name']));
    $row['last_name'] = trim((string) (preg_match('/\s/', $row['full_name']) ? substr($row['full_name'], strrpos($row['full_name'], ' ') + 1) : ''));
    if ($row['last_name'] === '' && $row['first_name'] !== '') $row['last_name'] = $row['first_name'];
    return $row;
}

/**
 * Whether to use the employer's employees table (same as manage-employees/employees.html).
 * When DB is humancapital2 we always use the employees table; do not use users as employees.
 */
function useEmployeesTable($db) {
    $dbName = defined('DB_NAME') ? DB_NAME : '';
    if ($dbName === 'humancapital2' || $dbName === 'wxanmtnd_humancapital2' || strpos($dbName, 'humancapital') !== false) {
        $r = @$db->query("SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'employees' LIMIT 1");
        return $r && $r->num_rows > 0;
    }
    $r = @$db->query("SELECT 1 FROM employees LIMIT 1");
    return $r && $r->num_rows > 0;
}

/**
 * Admin: list employees from the same employees table as employer (never users when using employees).
 * Returns mysqli result. Rows have: id (employee_id), full_name, email, position, department_name, manager_name, status.
 */
function getEmployeesListResult($db, $whereClause = '1=1', $orderBy = 'full_name') {
    if (useEmployeesTable($db)) {
        $sc = employeesStatusColumn();
        $orderCol = $orderBy === 'full_name' ? 'e.full_name' : 'e.employee_id';
        return $db->query("
            SELECT e.employee_id AS id, e.employee_code AS employee_id, e.full_name, e.email, e.position, e.$sc AS status,
                   d.name as department_name, m.full_name as manager_name,
                   (SELECT AVG(overall_score) FROM performance_reviews WHERE employee_id = e.employee_id AND status = 'finalized') as avg_score,
                   (SELECT COUNT(*) FROM employee_goals WHERE user_id = e.employee_id AND status = 'in_progress') as active_goals
            FROM employees e
            LEFT JOIN kpi_departments d ON (d.name = e.department OR d.code = e.department)
            LEFT JOIN employees m ON m.employee_id = e.reporting_manager
            WHERE $whereClause
            ORDER BY $orderCol
        ");
    }
    return $db->query("
        SELECT u.id, u.employee_id, u.first_name, u.last_name, u.email, u.position, u.status,
               d.name as department_name, CONCAT(m.first_name, ' ', m.last_name) as manager_name,
               (SELECT AVG(overall_score) FROM performance_reviews WHERE employee_id = u.id AND status = 'finalized') as avg_score,
               (SELECT COUNT(*) FROM employee_goals WHERE user_id = u.id AND status = 'in_progress') as active_goals
        FROM users u
        LEFT JOIN kpi_departments d ON u.department_id = d.id
        LEFT JOIN users m ON u.manager_id = m.id
        WHERE $whereClause
        ORDER BY u.first_name, u.last_name
    ");
}
