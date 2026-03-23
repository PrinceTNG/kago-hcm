<?php
// get_employees_demo.php - Use this if you don't have the database set up yet
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// Demo employee data
$demoEmployees = [
    [
        'employee_id' => 1,
        'employee_code' => 'EMP001',
        'full_name' => 'John Smith',
        'email' => 'john.smith@kagohc.co.za',
        'position' => 'Senior Doctor',
        'department' => 'Medical',
        'profile_picture' => null
    ],
    [
        'employee_id' => 2,
        'employee_code' => 'EMP002',
        'full_name' => 'Sarah Johnson',
        'email' => 'sarah.j@kagohc.co.za',
        'position' => 'Head Nurse',
        'department' => 'Nursing',
        'profile_picture' => null
    ],
    [
        'employee_id' => 3,
        'employee_code' => 'EMP003',
        'full_name' => 'David Wilson',
        'email' => 'david.w@kagohc.co.za',
        'position' => 'HR Manager',
        'department' => 'Human Resources',
        'profile_picture' => null
    ],
    [
        'employee_id' => 4,
        'employee_code' => 'EMP004',
        'full_name' => 'Lisa Brown',
        'email' => 'lisa.b@kagohc.co.za',
        'position' => 'Finance Officer',
        'department' => 'Finance',
        'profile_picture' => null
    ],
    [
        'employee_id' => 5,
        'employee_code' => 'EMP005',
        'full_name' => 'Michael Davis',
        'email' => 'michael.d@kagohc.co.za',
        'position' => 'IT Specialist',
        'department' => 'Information Technology',
        'profile_picture' => null
    ],
    [
        'employee_id' => 6,
        'employee_code' => 'EMP006',
        'full_name' => 'Emma Thompson',
        'email' => 'emma.t@kagohc.co.za',
        'position' => 'General Practitioner',
        'department' => 'Medical',
        'profile_picture' => null
    ],
    [
        'employee_id' => 7,
        'employee_code' => 'EMP007',
        'full_name' => 'Robert Miller',
        'email' => 'robert.m@kagohc.co.za',
        'position' => 'Pharmacist',
        'department' => 'Pharmacy',
        'profile_picture' => null
    ],
    [
        'employee_id' => 8,
        'employee_code' => 'EMP008',
        'full_name' => 'Sophia Garcia',
        'email' => 'sophia.g@kagohc.co.za',
        'position' => 'Lab Technician',
        'department' => 'Laboratory',
        'profile_picture' => null
    ],
    [
        'employee_id' => 9,
        'employee_code' => 'EMP009',
        'full_name' => 'James Wilson',
        'email' => 'james.w@kagohc.co.za',
        'position' => 'Administrator',
        'department' => 'Administration',
        'profile_picture' => null
    ],
    [
        'employee_id' => 10,
        'employee_code' => 'EMP010',
        'full_name' => 'Olivia Martinez',
        'email' => 'olivia.m@kagohc.co.za',
        'position' => 'Receptionist',
        'department' => 'Front Office',
        'profile_picture' => null
    ]
];

// Get pagination parameters
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = isset($_GET['limit']) ? intval($_GET['limit']) : 10;
$search = isset($_GET['search']) ? strtolower(trim($_GET['search'])) : '';

// Filter employees based on search
$filteredEmployees = $demoEmployees;
if (!empty($search)) {
    $filteredEmployees = array_filter($demoEmployees, function($employee) use ($search) {
        return strpos(strtolower($employee['full_name']), $search) !== false ||
               strpos(strtolower($employee['position']), $search) !== false ||
               strpos(strtolower($employee['department']), $search) !== false;
    });
}

// Apply pagination
$total = count($filteredEmployees);
$start = ($page - 1) * $limit;
$paginatedEmployees = array_slice(array_values($filteredEmployees), $start, $limit);

// Return JSON response
echo json_encode([
    'success' => true,
    'data' => $paginatedEmployees,
    'pagination' => [
        'page' => $page,
        'limit' => $limit,
        'total' => $total,
        'pages' => ceil($total / $limit)
    ]
]);
?>