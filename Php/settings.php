<?php
// settings.php - Company Settings API
session_set_cookie_params(['path' => '/', 'lifetime' => 0]);
session_start();

header('Content-Type: application/json');
require_once 'config/database.php';

try {
    $database = new Database();
    $pdo = $database->getConnection();
} catch (Exception $e) {
    error_log("Database connection failed: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit();
}

// Check authentication
function checkAuth() {
    if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
        return ['success' => false, 'message' => 'Unauthorized access'];
    }
    return ['success' => true];
}

$auth = checkAuth();
if (!$auth['success']) {
    echo json_encode($auth);
    exit();
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$response = ['success' => false, 'message' => 'Invalid action'];

try {
    // Create company_settings table if it doesn't exist
    $pdo->exec("CREATE TABLE IF NOT EXISTS company_settings (
        setting_id INT AUTO_INCREMENT PRIMARY KEY,
        setting_key VARCHAR(100) UNIQUE NOT NULL,
        setting_value TEXT,
        setting_group VARCHAR(50),
        updated_by INT,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_key (setting_key),
        INDEX idx_group (setting_group)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    if ($action === 'get_settings') {
        // Get all settings
        $group = $_GET['group'] ?? null;
        
        if ($group) {
            $stmt = $pdo->prepare("SELECT setting_key, setting_value FROM company_settings WHERE setting_group = ?");
            $stmt->execute([$group]);
        } else {
            $stmt = $pdo->query("SELECT setting_key, setting_value FROM company_settings");
        }
        
        $settings = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $settings[$row['setting_key']] = json_decode($row['setting_value'], true) ?? $row['setting_value'];
        }
        
        $response = ['success' => true, 'settings' => $settings];
        
    } elseif ($action === 'save_company_details') {
        // Save company details
        $data = json_decode(file_get_contents('php://input'), true);
        
        $companyData = [
            'name' => trim($data['name'] ?? ''),
            'trading_name' => trim($data['trading_name'] ?? ''),
            'industry' => $data['industry'] ?? '',
            'size' => $data['size'] ?? '',
            'description' => trim($data['description'] ?? ''),
            'website' => trim($data['website'] ?? ''),
            'email' => trim($data['email'] ?? ''),
            'phone' => trim($data['phone'] ?? ''),
            'fax' => trim($data['fax'] ?? '')
        ];
        
        // Validate required fields
        if (empty($companyData['name']) || empty($companyData['email'])) {
            throw new Exception('Company name and email are required');
        }
        
        // Save to database
        $stmt = $pdo->prepare("
            INSERT INTO company_settings (setting_key, setting_value, setting_group, updated_by) 
            VALUES (?, ?, 'company', ?)
            ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_by = VALUES(updated_by)
        ");
        
        foreach ($companyData as $key => $value) {
            $stmt->execute(["company_$key", json_encode($value), $_SESSION['user_id']]);
        }
        
        $response = ['success' => true, 'message' => 'Company details saved successfully'];
        
    } elseif ($action === 'save_address') {
        // Save address details
        $data = json_decode(file_get_contents('php://input'), true);
        
        $addressData = [
            'street' => trim($data['street'] ?? ''),
            'suburb' => trim($data['suburb'] ?? ''),
            'city' => trim($data['city'] ?? ''),
            'province' => $data['province'] ?? '',
            'postal_code' => trim($data['postal_code'] ?? ''),
            'same_as_physical' => $data['same_as_physical'] ?? true,
            'postal_street' => trim($data['postal_street'] ?? ''),
            'postal_city' => trim($data['postal_city'] ?? ''),
            'postal_code_2' => trim($data['postal_code_2'] ?? '')
        ];
        
        $stmt = $pdo->prepare("
            INSERT INTO company_settings (setting_key, setting_value, setting_group, updated_by) 
            VALUES (?, ?, 'address', ?)
            ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_by = VALUES(updated_by)
        ");
        
        foreach ($addressData as $key => $value) {
            $stmt->execute(["address_$key", json_encode($value), $_SESSION['user_id']]);
        }
        
        $response = ['success' => true, 'message' => 'Address saved successfully'];
        
    } elseif ($action === 'save_sars_details') {
        // Save SARS details
        $data = json_decode(file_get_contents('php://input'), true);
        
        $sarsData = [
            'income_tax_number' => trim($data['income_tax_number'] ?? ''),
            'paye_reference' => trim($data['paye_reference'] ?? ''),
            'vat_number' => trim($data['vat_number'] ?? ''),
            'uif_reference' => trim($data['uif_reference'] ?? ''),
            'sdl_reference' => trim($data['sdl_reference'] ?? ''),
            'eti_reference' => trim($data['eti_reference'] ?? ''),
            'branch_code' => trim($data['branch_code'] ?? '')
        ];
        
        $stmt = $pdo->prepare("
            INSERT INTO company_settings (setting_key, setting_value, setting_group, updated_by) 
            VALUES (?, ?, 'sars', ?)
            ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_by = VALUES(updated_by)
        ");
        
        foreach ($sarsData as $key => $value) {
            $stmt->execute(["sars_$key", json_encode($value), $_SESSION['user_id']]);
        }
        
        $response = ['success' => true, 'message' => 'SARS details saved successfully'];
        
    } elseif ($action === 'save_tax_settings') {
        // Save tax settings
        $data = json_decode(file_get_contents('php://input'), true);
        
        $taxData = [
            'tax_year' => $data['tax_year'] ?? date('Y'),
            'tax_table_type' => $data['tax_table_type'] ?? 'monthly',
            'uif_employee_rate' => floatval($data['uif_employee_rate'] ?? 1.0),
            'uif_employer_rate' => floatval($data['uif_employer_rate'] ?? 1.0),
            'sdl_rate' => floatval($data['sdl_rate'] ?? 1.0),
            'sdl_min_amount' => floatval($data['sdl_min_amount'] ?? 500),
            'generate_irp5' => $data['generate_irp5'] ?? true,
            'auto_submit_sars' => $data['auto_submit_sars'] ?? false,
            'primary_rebate' => floatval($data['primary_rebate'] ?? 17235),
            'secondary_rebate' => floatval($data['secondary_rebate'] ?? 9444),
            'tertiary_rebate' => floatval($data['tertiary_rebate'] ?? 3145)
        ];
        
        $stmt = $pdo->prepare("
            INSERT INTO company_settings (setting_key, setting_value, setting_group, updated_by) 
            VALUES (?, ?, 'tax', ?)
            ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_by = VALUES(updated_by)
        ");
        
        foreach ($taxData as $key => $value) {
            $stmt->execute(["tax_$key", json_encode($value), $_SESSION['user_id']]);
        }
        
        $response = ['success' => true, 'message' => 'Tax settings saved successfully'];
        
    } elseif ($action === 'save_banking_details') {
        // Save banking details
        $data = json_decode(file_get_contents('php://input'), true);
        
        $bankingData = [
            'bank_name' => $data['bank_name'] ?? '',
            'other_bank_name' => trim($data['other_bank_name'] ?? ''),
            'account_holder' => trim($data['account_holder'] ?? ''),
            'account_type' => $data['account_type'] ?? 'business',
            'account_number' => trim($data['account_number'] ?? ''),
            'branch_code' => trim($data['branch_code'] ?? ''),
            'swift_code' => trim($data['swift_code'] ?? ''),
            'iban' => trim($data['iban'] ?? ''),
            'verified_date' => $data['verified_date'] ?? null
        ];
        
        // Validate required fields
        if (empty($bankingData['account_holder']) || empty($bankingData['account_number'])) {
            throw new Exception('Account holder and account number are required');
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO company_settings (setting_key, setting_value, setting_group, updated_by) 
            VALUES (?, ?, 'banking', ?)
            ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_by = VALUES(updated_by)
        ");
        
        foreach ($bankingData as $key => $value) {
            $stmt->execute(["banking_$key", json_encode($value), $_SESSION['user_id']]);
        }
        
        $response = ['success' => true, 'message' => 'Banking details saved successfully'];
        
    } elseif ($action === 'save_payment_settings') {
        // Save payment settings
        $data = json_decode(file_get_contents('php://input'), true);
        
        $paymentData = [
            'payment_gateway' => $data['payment_gateway'] ?? '',
            'merchant_id' => trim($data['merchant_id'] ?? ''),
            'api_key' => trim($data['api_key'] ?? ''),
            'secret_key' => trim($data['secret_key'] ?? ''),
            'auto_process_payments' => $data['auto_process_payments'] ?? true,
            'send_notifications' => $data['send_notifications'] ?? true,
            'batch_size_limit' => intval($data['batch_size_limit'] ?? 100),
            'cutoff_time' => $data['cutoff_time'] ?? '16:00',
            'verification_method' => $data['verification_method'] ?? 'instant'
        ];
        
        $stmt = $pdo->prepare("
            INSERT INTO company_settings (setting_key, setting_value, setting_group, updated_by) 
            VALUES (?, ?, 'payment', ?)
            ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_by = VALUES(updated_by)
        ");
        
        foreach ($paymentData as $key => $value) {
            $stmt->execute(["payment_$key", json_encode($value), $_SESSION['user_id']]);
        }
        
        $response = ['success' => true, 'message' => 'Payment settings saved successfully'];
        
    } elseif ($action === 'save_registration') {
        // Save registration details
        $data = json_decode(file_get_contents('php://input'), true);
        
        $regData = [
            'company_number' => trim($data['company_number'] ?? ''),
            'vat_number' => trim($data['vat_number'] ?? ''),
            'registration_date' => $data['registration_date'] ?? null,
            'bee_level' => $data['bee_level'] ?? '',
            'bee_certificate' => trim($data['bee_certificate'] ?? ''),
            'cipc_status' => $data['cipc_status'] ?? 'active'
        ];
        
        $stmt = $pdo->prepare("
            INSERT INTO company_settings (setting_key, setting_value, setting_group, updated_by) 
            VALUES (?, ?, 'registration', ?)
            ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_by = VALUES(updated_by)
        ");
        
        foreach ($regData as $key => $value) {
            $stmt->execute(["registration_$key", json_encode($value), $_SESSION['user_id']]);
        }
        
        $response = ['success' => true, 'message' => 'Registration details saved successfully'];
        
    } else {
        $response = ['success' => false, 'message' => 'Invalid action'];
    }
    
} catch (Exception $e) {
    error_log("Settings error: " . $e->getMessage());
    $response = ['success' => false, 'message' => $e->getMessage()];
}

echo json_encode($response);
