<?php
// extract_document.php - Extract Employee Data from Documents

require_once 'config.php';
header('Content-Type: application/json');

if (!isset($_FILES['document'])) {
    echo json_encode(['success' => false, 'message' => 'No file uploaded']);
    exit;
}

$file = $_FILES['document'];
$fileName = $file['name'];
$fileTmp = $file['tmp_name'];
$fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

$employees = [];

try {
    // Handle CSV files
    if ($fileExt === 'csv') {
        $handle = fopen($fileTmp, 'r');
        $headers = fgetcsv($handle); // First row as headers
        
        while (($row = fgetcsv($handle)) !== false) {
            $employee = [];
            foreach ($headers as $index => $header) {
                $header = strtolower(trim($header));
                
                // Map headers to fields
                if (strpos($header, 'name') !== false) {
                    $employee['full_name'] = $row[$index];
                } elseif (strpos($header, 'email') !== false) {
                    $employee['email'] = $row[$index];
                } elseif (strpos($header, 'id') !== false || strpos($header, 'identification') !== false) {
                    $employee['id_number'] = $row[$index];
                } elseif (strpos($header, 'phone') !== false) {
                    $employee['phone'] = $row[$index];
                } elseif (strpos($header, 'department') !== false) {
                    $employee['department'] = $row[$index];
                } elseif (strpos($header, 'position') !== false || strpos($header, 'job') !== false) {
                    $employee['position'] = $row[$index];
                } elseif (strpos($header, 'start') !== false || strpos($header, 'date') !== false) {
                    $employee['start_date'] = $row[$index];
                } elseif (strpos($header, 'location') !== false) {
                    $employee['work_location'] = $row[$index];
                }
            }
            
            if (!empty($employee['full_name'])) {
                $employees[] = $employee;
            }
        }
        
        fclose($handle);
    }
    
    // Handle Excel files (.xlsx, .xls)
    elseif ($fileExt === 'xlsx' || $fileExt === 'xls') {
        // Requires PHPExcel or PhpSpreadsheet library
        // For this prototype, we'll simulate extraction
        
        // In production, use:
        // require 'vendor/autoload.php';
        // use PhpOffice\PhpSpreadsheet\IOFactory;
        // $spreadsheet = IOFactory::load($fileTmp);
        
        // Simulated data for demo
        $employees = [
            [
                'full_name' => 'John Doe',
                'email' => 'john.doe@company.com',
                'id_number' => '8501015009087',
                'phone' => '+27 11 123 4567',
                'department' => 'Sales',
                'position' => 'Sales Representative',
                'start_date' => '2024-02-01',
                'work_location' => 'Johannesburg Office',
                'employment_type' => 'Full Time'
            ],
            [
                'full_name' => 'Jane Smith',
                'email' => 'jane.smith@company.com',
                'id_number' => '9203124567890',
                'phone' => '+27 82 234 5678',
                'department' => 'IT',
                'position' => 'Developer',
                'start_date' => '2024-02-01',
                'work_location' => 'Cape Town Office',
                'employment_type' => 'Full Time'
            ]
        ];
    }
    
    // Handle PDF files
    elseif ($fileExt === 'pdf') {
        // Requires PDF parsing library
        // For demo, return simulated data
        
        $employees = [
            [
                'full_name' => 'PDF Test Employee',
                'email' => 'pdf.test@company.com',
                'id_number' => '8705123456789',
                'department' => 'HR',
                'position' => 'Manager'
            ]
        ];
    }
    
    // Handle Word files (.docx)
    elseif ($fileExt === 'docx') {
        // Requires DOCX parsing library
        // For demo, return simulated data
        
        $employees = [
            [
                'full_name' => 'Word Test Employee',
                'email' => 'word.test@company.com',
                'id_number' => '9012015678901',
                'department' => 'Finance',
                'position' => 'Analyst'
            ]
        ];
    }
    
    else {
        throw new Exception('Unsupported file format');
    }
    
    echo json_encode([
        'success' => true,
        'employees' => $employees,
        'count' => count($employees)
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>