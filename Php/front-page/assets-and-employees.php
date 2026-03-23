<?php
// stats.php - Get stats with growth calculation
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$host = 'localhost';
$dbname = 'kagohc';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Get current employee count
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM employees WHERE status IN ('active', 'on_leave')");
    $current_employees = (int)$stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Get employee count from 30 days ago (or earliest if less than 30 days)
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as total 
        FROM employees 
        WHERE status IN ('active', 'on_leave') 
        AND created_at <= DATE_SUB(NOW(), INTERVAL 30 DAY)
    ");
    $stmt->execute();
    $old_employees_result = $stmt->fetch(PDO::FETCH_ASSOC);
    $old_employees = $old_employees_result ? (int)$old_employees_result['total'] : 0;
    
    // Get oldest employee record date for baseline
    $stmt = $pdo->query("SELECT MIN(created_at) as oldest_date FROM employees");
    $oldest_employee_date = $stmt->fetch(PDO::FETCH_ASSOC)['oldest_date'];
    
    // Get employee count from oldest date (baseline)
    if ($oldest_employee_date) {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as total 
            FROM employees 
            WHERE status IN ('active', 'on_leave') 
            AND created_at <= ?
        ");
        $stmt->execute([$oldest_employee_date]);
        $baseline_employees = (int)$stmt->fetch(PDO::FETCH_ASSOC)['total'];
    } else {
        $baseline_employees = $old_employees;
    }
    
    // Calculate employee growth percentages
    $employee_monthly_growth = $old_employees > 0 ? 
        (($current_employees - $old_employees) / $old_employees * 100) : 0;
    
    $employee_overall_growth = $baseline_employees > 0 ? 
        (($current_employees - $baseline_employees) / $baseline_employees * 100) : 0;
    
    // Get current asset count
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM assets");
    $current_assets = (int)$stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Get asset count from 30 days ago
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as total 
        FROM assets 
        WHERE created_at <= DATE_SUB(NOW(), INTERVAL 30 DAY)
    ");
    $stmt->execute();
    $old_assets_result = $stmt->fetch(PDO::FETCH_ASSOC);
    $old_assets = $old_assets_result ? (int)$old_assets_result['total'] : 0;
    
    // Get oldest asset record date
    $stmt = $pdo->query("SELECT MIN(created_at) as oldest_date FROM assets");
    $oldest_asset_date = $stmt->fetch(PDO::FETCH_ASSOC)['oldest_date'];
    
    // Get asset count from oldest date (baseline)
    if ($oldest_asset_date) {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as total 
            FROM assets 
            WHERE created_at <= ?
        ");
        $stmt->execute([$oldest_asset_date]);
        $baseline_assets = (int)$stmt->fetch(PDO::FETCH_ASSOC)['total'];
    } else {
        $baseline_assets = $old_assets;
    }
    
    // Calculate asset growth percentages
    $asset_monthly_growth = $old_assets > 0 ? 
        (($current_assets - $old_assets) / $old_assets * 100) : 0;
    
    $asset_overall_growth = $baseline_assets > 0 ? 
        (($current_assets - $baseline_assets) / $baseline_assets * 100) : 0;
    
    // Return comprehensive data
    echo json_encode([
        'success' => true,
        'employees' => [
            'current' => $current_employees,
            'month_ago' => $old_employees,
            'baseline' => $baseline_employees,
            'monthly_growth' => round($employee_monthly_growth, 1),
            'overall_growth' => round($employee_overall_growth, 1)
        ],
        'assets' => [
            'current' => $current_assets,
            'month_ago' => $old_assets,
            'baseline' => $baseline_assets,
            'monthly_growth' => round($asset_monthly_growth, 1),
            'overall_growth' => round($asset_overall_growth, 1)
        ],
        'timestamps' => [
            'current' => date('Y-m-d H:i:s'),
            'employee_baseline_date' => $oldest_employee_date,
            'asset_baseline_date' => $oldest_asset_date
        ]
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>