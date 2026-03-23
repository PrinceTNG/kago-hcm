<?php
$pageTitle = 'Analytics';
$currentPage = 'analytics';

require_once '../config/database.php';
require_once '../includes/header.php';
require_once '../config/use_employees_data.php';

$db = Database::getInstance();
$useEmployees = useEmployeesTable($db);

// Performance trends (last 6 months)
$trendsResult = $db->query("
    SELECT 
        DATE_FORMAT(finalized_at, '%Y-%m') as month,
        AVG(overall_score) as avg_score,
        COUNT(*) as review_count
    FROM performance_reviews 
    WHERE status = 'finalized' 
    AND finalized_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(finalized_at, '%Y-%m')
    ORDER BY month ASC
");

$trendLabels = [];
$trendScores = [];
while ($row = $trendsResult->fetch_assoc()) {
    $trendLabels[] = date('M Y', strtotime($row['month'] . '-01'));
    $trendScores[] = round($row['avg_score'], 2);
}

// Department comparison (use employees table when in use, same as employer)
if ($useEmployees) {
    $deptComparison = $db->query("
        SELECT 
            d.name as department,
            AVG(pr.overall_score) as avg_score,
            COUNT(DISTINCT e.employee_id) as employee_count,
            COUNT(pr.id) as review_count
        FROM kpi_departments d
        LEFT JOIN employees e ON (e.department = d.name OR e.department = d.code) AND e.status = 'active'
        LEFT JOIN performance_reviews pr ON pr.employee_id = e.employee_id AND pr.status = 'finalized'
        GROUP BY d.id, d.name
        HAVING review_count > 0
        ORDER BY avg_score DESC
    ");
    $topPerformers = $db->query("
        SELECT 
            e.employee_id as id, e.full_name, e.position, NULL as profile_image,
            d.name as department,
            AVG(pr.overall_score) as avg_score,
            COUNT(pr.id) as review_count
        FROM employees e
        JOIN performance_reviews pr ON pr.employee_id = e.employee_id
        LEFT JOIN kpi_departments d ON (d.name = e.department OR d.code = e.department)
        WHERE pr.status = 'finalized'
        GROUP BY e.employee_id, e.full_name, e.position, e.department, d.name
        HAVING review_count > 0
        ORDER BY avg_score DESC
        LIMIT 10
    ");
    $goalRates = $db->query("
        SELECT 
            d.name as department,
            COUNT(g.id) as total_goals,
            SUM(CASE WHEN g.status = 'completed' THEN 1 ELSE 0 END) as completed,
            ROUND(SUM(CASE WHEN g.status = 'completed' THEN 1 ELSE 0 END) / COUNT(g.id) * 100, 1) as completion_rate
        FROM kpi_departments d
        LEFT JOIN employees e ON (e.department = d.name OR e.department = d.code) AND e.status = 'active'
        LEFT JOIN employee_goals g ON g.user_id = e.employee_id AND g.status != 'cancelled'
        GROUP BY d.id, d.name
        HAVING total_goals > 0
        ORDER BY completion_rate DESC
    ");
} else {
    $deptComparison = $db->query("
        SELECT 
            d.name as department,
            AVG(pr.overall_score) as avg_score,
            COUNT(DISTINCT u.id) as employee_count,
            COUNT(pr.id) as review_count
        FROM kpi_departments d
        LEFT JOIN users u ON u.department_id = d.id
        LEFT JOIN performance_reviews pr ON pr.employee_id = u.id AND pr.status = 'finalized'
        GROUP BY d.id, d.name
        HAVING review_count > 0
        ORDER BY avg_score DESC
    ");
    $topPerformers = $db->query("
        SELECT 
            u.id, u.first_name, u.last_name, u.position, u.profile_image,
            d.name as department,
            AVG(pr.overall_score) as avg_score,
            COUNT(pr.id) as review_count
        FROM users u
        JOIN performance_reviews pr ON pr.employee_id = u.id
        LEFT JOIN kpi_departments d ON u.department_id = d.id
        WHERE pr.status = 'finalized'
        GROUP BY u.id
        HAVING review_count > 0
        ORDER BY avg_score DESC
        LIMIT 10
    ");
    $goalRates = $db->query("
        SELECT 
            d.name as department,
            COUNT(g.id) as total_goals,
            SUM(CASE WHEN g.status = 'completed' THEN 1 ELSE 0 END) as completed,
            ROUND(SUM(CASE WHEN g.status = 'completed' THEN 1 ELSE 0 END) / COUNT(g.id) * 100, 1) as completion_rate
        FROM kpi_departments d
        LEFT JOIN users u ON u.department_id = d.id
        LEFT JOIN employee_goals g ON g.user_id = u.id AND g.status != 'cancelled'
        GROUP BY d.id, d.name
        HAVING total_goals > 0
        ORDER BY completion_rate DESC
    ");
}

// Rating distribution
$ratingDistribution = $db->query("
    SELECT 
        CASE 
            WHEN overall_score >= 4.5 THEN 5
            WHEN overall_score >= 3.5 THEN 4
            WHEN overall_score >= 2.5 THEN 3
            WHEN overall_score >= 1.5 THEN 2
            ELSE 1
        END as rating,
        COUNT(*) as count
    FROM performance_reviews 
    WHERE status = 'finalized' AND overall_score IS NOT NULL
    GROUP BY rating
    ORDER BY rating DESC
");

$ratingData = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
while ($row = $ratingDistribution->fetch_assoc()) {
    $ratingData[$row['rating']] = $row['count'];
}

require_once '../includes/sidebar_admin.php';
?>
        <!-- Performance Trends Chart -->
        <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700 mb-6">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-6">Performance Trends</h3>
            <div id="trendsChart" class="h-80"></div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
            <!-- Rating Distribution -->
            <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-6">Rating Distribution</h3>
                <div id="ratingChart" class="h-64"></div>
            </div>

            <!-- Department Comparison -->
            <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-6">Department Comparison</h3>
                <div id="deptChart" class="h-64"></div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Top Performers -->
            <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-6">Top Performers</h3>
                <div class="space-y-4">
                    <?php $rank = 1; while ($performer = $topPerformers->fetch_assoc()): ?>
                    <div class="flex items-center gap-4">
                        <div class="w-8 h-8 rounded-full flex items-center justify-center text-sm font-bold
                            <?php echo $rank <= 3 ? 'bg-warning-100 text-warning-700 dark:bg-warning-500/20 dark:text-warning-400' : 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-400'; ?>">
                            <?php echo $rank; ?>
                        </div>
                        <div class="w-10 h-10 rounded-full bg-brand-100 dark:bg-brand-500/20 flex items-center justify-center text-brand-600 dark:text-brand-400 font-medium">
                            <?php echo getInitials($performer['first_name'] ?? trim(explode(' ', $performer['full_name'] ?? ' ')[0] ?? ''), $performer['last_name'] ?? trim(substr($performer['full_name'] ?? '', strrpos($performer['full_name'] ?? ' ', ' ') + 1))); ?>
                        </div>
                        <div class="flex-1 min-w-0">
                            <h4 class="text-sm font-medium text-gray-900 dark:text-white truncate">
                                <?php echo $performer['full_name'] ?? (trim(($performer['first_name'] ?? '') . ' ' . ($performer['last_name'] ?? ''))); ?>
                            </h4>
                            <p class="text-xs text-gray-500 dark:text-gray-400"><?php echo $performer['department'] ?? 'No Department'; ?></p>
                        </div>
                        <div class="text-right">
                            <div class="text-lg font-bold text-gray-900 dark:text-white"><?php echo round($performer['avg_score'], 1); ?></div>
                            <div class="text-xs text-gray-500 dark:text-gray-400"><?php echo $performer['review_count']; ?> reviews</div>
                        </div>
                    </div>
                    <?php $rank++; endwhile; ?>
                </div>
            </div>

            <!-- Goal Completion Rates -->
            <div class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-6">Goal Completion by Department</h3>
                <div class="space-y-4">
                    <?php while ($rate = $goalRates->fetch_assoc()): ?>
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-sm font-medium text-gray-700 dark:text-gray-300"><?php echo $rate['department']; ?></span>
                            <span class="text-sm font-semibold text-gray-900 dark:text-white"><?php echo $rate['completion_rate']; ?>%</span>
                        </div>
                        <div class="w-full h-2 bg-gray-100 rounded-full dark:bg-gray-700">
                            <div class="h-2 rounded-full <?php echo $rate['completion_rate'] >= 80 ? 'bg-success-500' : ($rate['completion_rate'] >= 50 ? 'bg-brand-500' : 'bg-warning-500'); ?>" 
                                 style="width: <?php echo $rate['completion_rate']; ?>%"></div>
                        </div>
                        <div class="flex justify-between mt-1 text-xs text-gray-500 dark:text-gray-400">
                            <span><?php echo $rate['completed']; ?> completed</span>
                            <span><?php echo $rate['total_goals']; ?> total</span>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>
        </div>
    </main>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Performance Trends Chart
    var trendsOptions = {
        series: [{
            name: 'Average Score',
            data: <?php echo json_encode($trendScores); ?>
        }],
        chart: {
            type: 'area',
            height: 320,
            toolbar: { show: false },
            fontFamily: 'Outfit, sans-serif'
        },
        colors: ['#465FFF'],
        fill: {
            type: 'gradient',
            gradient: {
                shadeIntensity: 1,
                opacityFrom: 0.4,
                opacityTo: 0.1,
                stops: [0, 100]
            }
        },
        stroke: {
            curve: 'smooth',
            width: 3
        },
        xaxis: {
            categories: <?php echo json_encode($trendLabels); ?>,
            labels: {
                style: { colors: '#667085', fontSize: '12px' }
            }
        },
        yaxis: {
            min: 0,
            max: 5,
            labels: {
                style: { colors: '#667085', fontSize: '12px' },
                formatter: function(val) { return val.toFixed(1); }
            }
        },
        grid: {
            borderColor: '#E4E7EC',
            strokeDashArray: 4
        },
        dataLabels: { enabled: false },
        tooltip: { theme: 'light' }
    };
    new ApexCharts(document.querySelector("#trendsChart"), trendsOptions).render();

    // Rating Distribution Chart
    var ratingOptions = {
        series: [<?php echo implode(',', array_reverse(array_values($ratingData))); ?>],
        chart: {
            type: 'donut',
            height: 256,
            fontFamily: 'Outfit, sans-serif'
        },
        colors: ['#EF4444', '#F59E0B', '#3B82F6', '#10B981', '#8B5CF6'],
        labels: ['Needs Improvement', 'Developing', 'Meets Expectations', 'Exceeds', 'Outstanding'],
        legend: {
            position: 'bottom',
            fontSize: '12px'
        },
        plotOptions: {
            pie: {
                donut: {
                    size: '65%'
                }
            }
        },
        dataLabels: { enabled: false }
    };
    new ApexCharts(document.querySelector("#ratingChart"), ratingOptions).render();

    // Department Comparison Chart
    var deptLabels = [];
    var deptScores = [];
    <?php 
    $deptComparison->data_seek(0);
    while ($dept = $deptComparison->fetch_assoc()): 
    ?>
    deptLabels.push('<?php echo $dept['department']; ?>');
    deptScores.push(<?php echo round($dept['avg_score'], 2); ?>);
    <?php endwhile; ?>

    var deptOptions = {
        series: [{
            name: 'Average Score',
            data: deptScores
        }],
        chart: {
            type: 'bar',
            height: 256,
            toolbar: { show: false },
            fontFamily: 'Outfit, sans-serif'
        },
        colors: ['#465FFF'],
        plotOptions: {
            bar: {
                horizontal: true,
                borderRadius: 6,
                barHeight: '60%'
            }
        },
        xaxis: {
            categories: deptLabels,
            max: 5,
            labels: {
                style: { colors: '#667085', fontSize: '12px' }
            }
        },
        yaxis: {
            labels: {
                style: { colors: '#667085', fontSize: '12px' }
            }
        },
        grid: {
            borderColor: '#E4E7EC',
            strokeDashArray: 4
        },
        dataLabels: { enabled: false }
    };
    new ApexCharts(document.querySelector("#deptChart"), deptOptions).render();
});
</script>

<?php require_once '../includes/footer.php'; ?>