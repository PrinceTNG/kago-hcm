<?php
$currentPage = 'reports';

require_once '../config/database.php';
require_once '../includes/header.php';
require_once '../config/use_employees_data.php';

$db = Database::getInstance();
$useEmployees = useEmployeesTable($db);

$type = isset($_GET['type']) ? trim($_GET['type']) : '';
$allowed = ['performance_summary', 'goal_completion', 'competency_gap', 'review_cycle', 'nine_box'];
if (!in_array($type, $allowed, true)) {
    header('Location: reports.php');
    exit;
}

$reportTitle = [
    'performance_summary' => 'Performance Summary',
    'goal_completion' => 'Goal Completion',
    'competency_gap' => 'Competency Gap Analysis',
    'review_cycle' => 'Review Cycle Status',
    'nine_box' => '9-Box Talent Grid'
][$type];

$reportData = [];
$reportColumns = [];

switch ($type) {
    case 'performance_summary':
        $reportColumns = ['Employee', 'Department', 'Cycle', 'Score', 'Status'];
        if ($useEmployees) {
            $res = $db->query("
                SELECT e.full_name as employee, d.name as department,
                       rc.name as cycle_name, pr.overall_score, pr.status
                FROM performance_reviews pr
                JOIN employees e ON pr.employee_id = e.employee_id
                LEFT JOIN kpi_departments d ON (d.name = e.department OR d.code = e.department)
                JOIN review_cycles rc ON pr.cycle_id = rc.id
                WHERE pr.review_type = 'manager'
                ORDER BY rc.start_date DESC, pr.overall_score DESC
                LIMIT 200
            ");
        } else {
            $res = $db->query("
                SELECT CONCAT(u.first_name, ' ', u.last_name) as employee, d.name as department,
                       rc.name as cycle_name, pr.overall_score, pr.status
                FROM performance_reviews pr
                JOIN users u ON pr.employee_id = u.id
                LEFT JOIN kpi_departments d ON u.department_id = d.id
                JOIN review_cycles rc ON pr.cycle_id = rc.id
                WHERE pr.review_type = 'manager'
                ORDER BY rc.start_date DESC, pr.overall_score DESC
                LIMIT 200
            ");
        }
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $reportData[] = $row;
            }
        }
        break;

    case 'goal_completion':
        $reportColumns = ['Employee', 'Department', 'Total', 'Completed', 'In Progress', 'Pending'];
        if ($useEmployees) {
            $res = $db->query("
                SELECT e.full_name as employee, d.name as department,
                       COUNT(g.id) as total,
                       SUM(CASE WHEN g.status = 'completed' THEN 1 ELSE 0 END) as completed,
                       SUM(CASE WHEN g.status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
                       SUM(CASE WHEN g.status IN ('pending_approval', 'approved', 'draft') THEN 1 ELSE 0 END) as pending
                FROM employees e
                LEFT JOIN employee_goals g ON g.user_id = e.employee_id
                LEFT JOIN kpi_departments d ON (d.name = e.department OR d.code = e.department)
                GROUP BY e.employee_id, e.full_name, e.department, d.name
                HAVING total > 0
                ORDER BY completed DESC, total DESC
                LIMIT 100
            ");
        } else {
            $res = $db->query("
                SELECT CONCAT(u.first_name, ' ', u.last_name) as employee, d.name as department,
                       COUNT(g.id) as total,
                       SUM(CASE WHEN g.status = 'completed' THEN 1 ELSE 0 END) as completed,
                       SUM(CASE WHEN g.status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
                       SUM(CASE WHEN g.status IN ('pending_approval', 'approved', 'draft') THEN 1 ELSE 0 END) as pending
                FROM users u
                LEFT JOIN employee_goals g ON g.user_id = u.id
                LEFT JOIN kpi_departments d ON u.department_id = d.id
                GROUP BY u.id, u.first_name, u.last_name, u.department_id, d.name
                HAVING total > 0
                ORDER BY completed DESC, total DESC
                LIMIT 100
            ");
        }
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $reportData[] = $row;
            }
        }
        break;

    case 'competency_gap':
        $reportColumns = ['Competency', 'Category', 'Employees assessed', 'Avg level'];
        $res = @$db->query("
            SELECT c.name as competency, c.category,
                   COUNT(DISTINCT ec.user_id) as employees,
                   ROUND(AVG(ec.current_level), 1) as avg_level
            FROM competencies c
            LEFT JOIN employee_competencies ec ON ec.competency_id = c.id
            GROUP BY c.id, c.name, c.category
            ORDER BY c.category, c.name
            LIMIT 100
        ");
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $reportData[] = $row;
            }
        }
        if (empty($reportData)) {
            $reportData = [];
            $reportColumns = ['Info'];
            $reportData[] = ['Info' => 'No competency data available. Add competencies and employee assessments to see gap analysis.'];
        }
        break;

    case 'review_cycle':
        $reportColumns = ['Cycle', 'Period', 'Status', 'Reviews', 'Completed'];
        $res = $db->query("
            SELECT rc.name as cycle_name,
                   CONCAT(rc.start_date, ' to ', rc.end_date) as period,
                   rc.status,
                   (SELECT COUNT(*) FROM performance_reviews WHERE cycle_id = rc.id) as reviews,
                   (SELECT COUNT(*) FROM performance_reviews WHERE cycle_id = rc.id AND status = 'finalized') as completed
            FROM review_cycles rc
            ORDER BY rc.start_date DESC
            LIMIT 50
        ");
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $reportData[] = $row;
            }
        }
        break;

    case 'nine_box':
        $reportColumns = ['Employee', 'Department', 'Performance', 'Potential', 'Assessed at'];
        if ($useEmployees) {
            $res = @$db->query("
                SELECT e.full_name as employee, d.name as department,
                       nb.performance_rating, nb.potential_rating, nb.assessed_at
                FROM nine_box_placements nb
                JOIN employees e ON nb.user_id = e.employee_id
                LEFT JOIN kpi_departments d ON (d.name = e.department OR d.code = e.department)
                WHERE nb.id IN (SELECT MAX(id) FROM nine_box_placements GROUP BY user_id)
                ORDER BY nb.assessed_at DESC
                LIMIT 100
            ");
        } else {
            $res = @$db->query("
                SELECT CONCAT(u.first_name, ' ', u.last_name) as employee, d.name as department,
                       nb.performance_rating, nb.potential_rating, nb.assessed_at
                FROM nine_box_placements nb
                JOIN users u ON nb.user_id = u.id
                LEFT JOIN kpi_departments d ON u.department_id = d.id
                WHERE nb.id IN (SELECT MAX(id) FROM nine_box_placements GROUP BY user_id)
                ORDER BY nb.assessed_at DESC
                LIMIT 100
            ");
        }
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $reportData[] = $row;
            }
        }
        if (empty($reportData)) {
            $reportData = [];
            $reportColumns = ['Info'];
            $reportData[] = ['Info' => 'No 9-box placements yet. Use the 9-Box Grid page to add placements.'];
        }
        break;
}

require_once '../includes/sidebar_admin.php';
?>
        <div class="bg-white rounded-2xl border border-gray-100 dark:bg-gray-800 dark:border-gray-700 overflow-hidden">
            <div class="p-4 border-b border-gray-100 dark:border-gray-700">
                <p class="text-sm text-gray-500 dark:text-gray-400">Generated on <?php echo date('F j, Y \a\t g:i A'); ?></p>
            </div>
            <?php if (!empty($reportData)): ?>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-700/50">
                            <?php foreach ($reportColumns as $col): ?>
                            <th class="text-left p-4 text-xs font-medium text-gray-500 uppercase tracking-wider"><?php echo htmlspecialchars(str_replace('_', ' ', $col)); ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        <?php foreach ($reportData as $row): ?>
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                            <?php foreach ($reportColumns as $col): ?>
                            <td class="p-4 text-sm text-gray-700 dark:text-gray-300"><?php echo htmlspecialchars($row[$col] ?? '—'); ?></td>
                            <?php endforeach; ?>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="p-12 text-center text-gray-500 dark:text-gray-400">
                <p>No data available for this report.</p>
            </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<?php require_once '../includes/footer.php'; ?>
