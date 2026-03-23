<?php
require_once '../config/database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Credentials: true');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Initialize response
$response = [
    'success' => false,
    'message' => '',
    'data' => []
];

try {
    // Start session to get employee ID
    session_start();
    
    // Check if user is logged in
    if (!isset($_SESSION['employee_id'])) {
        throw new Exception('Authentication required. Please log in.');
    }
    
    $employee_id = $_SESSION['employee_id'];
    $method = $_SERVER['REQUEST_METHOD'];
    
    // Get database connection
    $database = new Database();
    $db = $database->getConnection();
    
    switch ($method) {
        case 'GET':
            // Get employee profile
            // Fields employees can view (excluding sensitive admin-only fields)
            $allowed_fields = [
                'employee_id', 'employee_code', 'full_name', 'known_as', 'title',
                'email', 'work_email', 'personal_email', 'phone', 'work_phone', 
                'mobile_phone', 'whatsapp_number', 'date_of_birth', 'place_of_birth',
                'gender', 'marital_status', 'nationality', 'citizenship_status',
                'country_of_birth', 'home_language', 'other_languages',
                'position', 'job_title', 'department', 'sub_department', 'team',
                'employment_type', 'employment_status', 'start_date', 'probation_end_date',
                'confirmation_date', 'work_location', 'work_location_type',
                'normal_working_hours', 'weekly_hours', 'shift_worker', 'shift_details',
                'reporting_manager', 'second_line_manager', 'dotted_line_manager',
                'hr_business_partner', 'highest_qualification', 'qualification_field',
                'institution_name', 'year_completed', 'additional_qualifications',
                'professional_memberships', 'skills', 'residential_address',
                'residential_suburb', 'residential_city', 'residential_province',
                'residential_postal_code', 'postal_address', 'postal_suburb',
                'postal_city', 'postal_province', 'postal_postal_code', 'same_as_residential',
                'emergency_contact_name', 'emergency_contact_relationship',
                'emergency_contact_phone', 'emergency_contact_phone2',
                'emergency_contact_email', 'emergency_contact_address',
                'emergency_contact2_name', 'emergency_contact2_relationship',
                'emergency_contact2_phone', 'emergency_contact2_email',
                'next_of_kin_name', 'next_of_kin_relationship', 'next_of_kin_phone',
                'next_of_kin_address', 'blood_type', 'allergies', 'chronic_conditions',
                'dietary_restrictions', 'doctor_name', 'doctor_phone',
                'linkedin_url', 'twitter_url', 'facebook_url', 'github_url',
                'portfolio_url', 'bio', 'profile_picture',
                'popia_consent_date', 'data_sharing_consent', 'data_sharing_consent_date',
                'last_login', 'created_at'
            ];
            
            $field_list = implode(', ', $allowed_fields);
            
            $stmt = $db->prepare("
                SELECT $field_list 
                FROM employees 
                WHERE employee_id = ? AND employment_status != 'terminated'
            ");
            $stmt->execute([$employee_id]);
            $profile = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($profile) {
                // Format date fields
                $date_fields = ['date_of_birth', 'start_date', 'probation_end_date', 'confirmation_date', 
                              'popia_consent_date', 'data_sharing_consent_date', 'last_login', 'created_at'];
                foreach ($date_fields as $field) {
                    if (!empty($profile[$field]) && $profile[$field] != '0000-00-00') {
                        $profile[$field] = date('Y-m-d', strtotime($profile[$field]));
                    }
                }
                
                // Get manager names
                if ($profile['reporting_manager']) {
                    $stmt = $db->prepare("
                        SELECT full_name, position, email 
                        FROM employees 
                        WHERE employee_id = ?
                    ");
                    $stmt->execute([$profile['reporting_manager']]);
                    $reporting_manager = $stmt->fetch(PDO::FETCH_ASSOC);
                    $profile['reporting_manager_details'] = $reporting_manager;
                }
                
                // Get second line manager
                if ($profile['second_line_manager']) {
                    $stmt = $db->prepare("
                        SELECT full_name, position, email 
                        FROM employees 
                        WHERE employee_id = ?
                    ");
                    $stmt->execute([$profile['second_line_manager']]);
                    $second_line_manager = $stmt->fetch(PDO::FETCH_ASSOC);
                    $profile['second_line_manager_details'] = $second_line_manager;
                }
                
                $response['success'] = true;
                $response['data'] = $profile;
            } else {
                throw new Exception('Employee profile not found');
            }
            break;
            
        case 'PUT':
        case 'PATCH':
            // Get raw JSON input
            $json_input = file_get_contents('php://input');
            
            // Debug logging (remove in production)
            error_log("PUT/PATCH Request: " . $json_input);
            
            $data = json_decode($json_input, true);
            
            if (!$data) {
                throw new Exception('Invalid JSON data. Received: ' . substr($json_input, 0, 100));
            }
            
            // Fields employees can edit
            $editable_fields = [
                'known_as', 'phone', 'mobile_phone', 'whatsapp_number',
                'personal_email', 'marital_status', 'other_languages',
                'residential_address', 'residential_suburb', 'residential_city',
                'residential_province', 'residential_postal_code',
                'postal_address', 'postal_suburb', 'postal_city',
                'postal_province', 'postal_postal_code', 'same_as_residential',
                'emergency_contact_name', 'emergency_contact_relationship',
                'emergency_contact_phone', 'emergency_contact_phone2',
                'emergency_contact_email', 'emergency_contact_address',
                'emergency_contact2_name', 'emergency_contact2_relationship',
                'emergency_contact2_phone', 'emergency_contact2_email',
                'next_of_kin_name', 'next_of_kin_relationship', 'next_of_kin_phone',
                'next_of_kin_address', 'blood_type', 'allergies',
                'chronic_conditions', 'dietary_restrictions', 'doctor_name',
                'doctor_phone', 'linkedin_url', 'twitter_url', 'facebook_url',
                'github_url', 'portfolio_url', 'bio', 'home_language',
                'data_sharing_consent'
            ];
            
            // Validate and sanitize data
            $updates = [];
            $values = [];
            
            foreach ($editable_fields as $field) {
                if (isset($data[$field])) {
                    // Handle null/empty values
                    if ($data[$field] === '' || $data[$field] === null) {
                        $value = null;
                    } else {
                        // Special validation for specific fields
                        switch ($field) {
                            case 'phone':
                            case 'mobile_phone':
                            case 'whatsapp_number':
                            case 'emergency_contact_phone':
                            case 'emergency_contact_phone2':
                            case 'emergency_contact2_phone':
                            case 'next_of_kin_phone':
                            case 'doctor_phone':
                                // Basic phone validation
                                $value = preg_replace('/[^0-9+]/', '', $data[$field]);
                                if (empty($value) && $data[$field] !== '') {
                                    $value = $data[$field];
                                }
                                break;
                                
                            case 'personal_email':
                            case 'emergency_contact_email':
                            case 'emergency_contact2_email':
                                if ($data[$field] !== '' && !filter_var($data[$field], FILTER_VALIDATE_EMAIL)) {
                                    continue 2; // Skip this field if invalid email
                                }
                                $value = $data[$field];
                                break;
                                
                            case 'linkedin_url':
                            case 'twitter_url':
                            case 'facebook_url':
                            case 'github_url':
                            case 'portfolio_url':
                                if ($data[$field] !== '') {
                                    // Basic URL validation
                                    if (!filter_var($data[$field], FILTER_VALIDATE_URL)) {
                                        continue 2;
                                    }
                                }
                                $value = $data[$field];
                                break;
                                
                            case 'data_sharing_consent':
                                $value = (bool)$data[$field] ? 1 : 0;
                                // Update consent date if giving consent
                                if ($value == 1) {
                                    $updates[] = 'data_sharing_consent_date = ?';
                                    $values[] = date('Y-m-d');
                                }
                                break;
                                
                            case 'same_as_residential':
                                $value = (bool)$data[$field] ? 1 : 0;
                                break;
                                
                            case 'blood_type':
                                $value = strtoupper($data[$field]);
                                break;
                                
                            default:
                                $value = htmlspecialchars(strip_tags(trim($data[$field])));
                        }
                    }
                    
                    $updates[] = "$field = ?";
                    $values[] = $value;
                }
            }
            
            if (empty($updates)) {
                throw new Exception('No valid fields to update');
            }
            
            // Add updated_by and updated_at
            $updates[] = 'updated_by = ?';
            $values[] = $employee_id;
            $updates[] = 'updated_at = NOW()';
            
            // Add employee_id for WHERE clause
            $values[] = $employee_id;
            
            $update_sql = implode(', ', $updates);
            
            // Debug logging (remove in production)
            error_log("Update SQL: UPDATE employees SET $update_sql WHERE employee_id = ?");
            error_log("Values: " . json_encode($values));
            
            $stmt = $db->prepare("
                UPDATE employees 
                SET $update_sql 
                WHERE employee_id = ?
            ");
            
            if ($stmt->execute($values)) {
                // Try to log the update (gracefully handle missing table)
                try {
                    $log_stmt = $db->prepare("
                        INSERT INTO employee_profile_logs 
                        (employee_id, action, updated_fields, updated_by, ip_address)
                        VALUES (?, 'update', ?, ?, ?)
                    ");
                    $log_fields = array_keys($data);
                    $log_stmt->execute([
                        $employee_id,
                        json_encode($log_fields),
                        $employee_id,
                        $_SERVER['REMOTE_ADDR'] ?? 'unknown'
                    ]);
                } catch (Exception $e) {
                    // Log table might not exist - just log to error log
                    error_log("Logging failed (table might not exist): " . $e->getMessage());
                }
                
                $response['success'] = true;
                $response['message'] = 'Profile updated successfully';
                
                // Return updated data
                $stmt = $db->prepare("
                    SELECT $field_list 
                    FROM employees 
                    WHERE employee_id = ?
                ");
                $stmt->execute([$employee_id]);
                $updated_profile = $stmt->fetch(PDO::FETCH_ASSOC);
                
                // Format date fields in response
                $date_fields = ['date_of_birth', 'start_date', 'probation_end_date', 'confirmation_date', 
                              'popia_consent_date', 'data_sharing_consent_date', 'last_login', 'created_at'];
                foreach ($date_fields as $field) {
                    if (!empty($updated_profile[$field]) && $updated_profile[$field] != '0000-00-00') {
                        $updated_profile[$field] = date('Y-m-d', strtotime($updated_profile[$field]));
                    }
                }
                
                $response['data'] = $updated_profile;
            } else {
                $error_info = $stmt->errorInfo();
                throw new Exception('Failed to update profile: ' . $error_info[2]);
            }
            break;
            
        case 'POST':
            // Handle specific actions
            $action = $_POST['action'] ?? '';
            
            switch ($action) {
                case 'upload_profile_picture':
                    if (!isset($_FILES['profile_picture'])) {
                        throw new Exception('No file uploaded');
                    }
                    
                    $file = $_FILES['profile_picture'];
                    
                    // Validate file
                    $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                    $max_size = 2 * 1024 * 1024; // 2MB
                    
                    if (!in_array($file['type'], $allowed_types)) {
                        throw new Exception('Invalid file type. Only JPG, PNG, GIF, and WebP allowed. Received: ' . $file['type']);
                    }
                    
                    if ($file['size'] > $max_size) {
                        throw new Exception('File too large. Maximum size is 2MB. File size: ' . $file['size'] . ' bytes');
                    }
                    
                    if ($file['error'] !== UPLOAD_ERR_OK) {
                        throw new Exception('File upload error: ' . $file['error']);
                    }
                    
                    // Check if uploads directory exists
                    $upload_dir = dirname(__DIR__) . '/uploads/profile_pictures/';
                    if (!file_exists($upload_dir)) {
                        if (!mkdir($upload_dir, 0755, true)) {
                            throw new Exception('Failed to create upload directory: ' . $upload_dir);
                        }
                    }
                    
                    // Generate unique filename
                    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                    $filename = 'profile_' . $employee_id . '_' . time() . '.' . $extension;
                    $upload_path = $upload_dir . $filename;
                    
                    if (move_uploaded_file($file['tmp_name'], $upload_path)) {
                        // Update database
                        $stmt = $db->prepare("
                            UPDATE employees 
                            SET profile_picture = ?,
                                updated_at = NOW(),
                                updated_by = ?
                            WHERE employee_id = ?
                        ");
                        
                        if ($stmt->execute([$filename, $employee_id, $employee_id])) {
                            $response['success'] = true;
                            $response['message'] = 'Profile picture updated successfully';
                            $response['data']['profile_picture'] = $filename;
                            $response['data']['profile_picture_url'] = '/uploads/profile_pictures/' . $filename;
                        } else {
                            throw new Exception('Failed to update database');
                        }
                    } else {
                        throw new Exception('Failed to upload file. Check directory permissions. Path: ' . $upload_path);
                    }
                    break;
                    
                case 'change_password':
                    $current_password = $_POST['current_password'] ?? '';
                    $new_password = $_POST['new_password'] ?? '';
                    $confirm_password = $_POST['confirm_password'] ?? '';
                    
                    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
                        throw new Exception('All password fields are required');
                    }
                    
                    if ($new_password !== $confirm_password) {
                        throw new Exception('New passwords do not match');
                    }
                    
                    // Verify current password
                    $stmt = $db->prepare("
                        SELECT password_hash 
                        FROM employees 
                        WHERE employee_id = ?
                    ");
                    $stmt->execute([$employee_id]);
                    $employee_data = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if (!$employee_data) {
                        throw new Exception('Employee not found');
                    }
                    
                    if (!password_verify($current_password, $employee_data['password_hash'])) {
                        throw new Exception('Current password is incorrect');
                    }
                    
                    // Validate new password strength
                    if (strlen($new_password) < 8) {
                        throw new Exception('Password must be at least 8 characters long');
                    }
                    
                    if (!preg_match('/[A-Z]/', $new_password)) {
                        throw new Exception('Password must contain at least one uppercase letter');
                    }
                    
                    if (!preg_match('/[a-z]/', $new_password)) {
                        throw new Exception('Password must contain at least one lowercase letter');
                    }
                    
                    if (!preg_match('/[0-9]/', $new_password)) {
                        throw new Exception('Password must contain at least one number');
                    }
                    
                    if (!preg_match('/[!@#$%^&*()\-_=+{};:,<.>]/', $new_password)) {
                        throw new Exception('Password must contain at least one special character');
                    }
                    
                    // Check if new password is same as current
                    if (password_verify($new_password, $employee_data['password_hash'])) {
                        throw new Exception('New password cannot be the same as current password');
                    }
                    
                    // Update password
                    $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);
                    
                    $stmt = $db->prepare("
                        UPDATE employees 
                        SET password_hash = ?, 
                            password_changed_date = CURDATE(),
                            password_expiry_date = DATE_ADD(CURDATE(), INTERVAL 90 DAY),
                            last_password_reset = NOW(),
                            failed_login_attempts = 0,
                            account_locked_until = NULL,
                            updated_at = NOW(),
                            updated_by = ?
                        WHERE employee_id = ?
                    ");
                    
                    if ($stmt->execute([$new_password_hash, $employee_id, $employee_id])) {
                        // Try to log password change
                        try {
                            $log_stmt = $db->prepare("
                                INSERT INTO security_logs 
                                (employee_id, action, ip_address)
                                VALUES (?, 'password_change', ?)
                            ");
                            $log_stmt->execute([$employee_id, $_SERVER['REMOTE_ADDR'] ?? 'unknown']);
                        } catch (Exception $e) {
                            error_log("Failed to log password change: " . $e->getMessage());
                        }
                        
                        $response['success'] = true;
                        $response['message'] = 'Password changed successfully';
                    } else {
                        throw new Exception('Failed to change password');
                    }
                    break;
                    
                default:
                    throw new Exception('Invalid action: ' . $action);
            }
            break;
            
        default:
            throw new Exception('Method not allowed');
    }
    
} catch (Exception $e) {
    error_log("Profile API Error: " . $e->getMessage());
    $response['message'] = $e->getMessage();
    http_response_code(400);
}

// Ensure JSON is properly encoded
$json_response = json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

if ($json_response === false) {
    $error_response = [
        'success' => false,
        'message' => 'JSON encoding error: ' . json_last_error_msg(),
        'data' => []
    ];
    echo json_encode($error_response);
} else {
    echo $json_response;
}
?>