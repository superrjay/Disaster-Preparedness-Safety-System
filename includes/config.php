<?php
session_start();

define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');
define('DB_NAME', 'osas_system');

// Attempt to connect to MySQL database
try {
    $pdo = new PDO("mysql:host=" . DB_SERVER . ";dbname=" . DB_NAME, DB_USERNAME, DB_PASSWORD);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("ERROR: Could not connect. " . $e->getMessage());
}

// Define module access by role
$module_access = [
    'emergency_contacts' => ['teacher' => 'no_access', 'safety_officer' => 'view_all', 'admin' => 'view_all'],
    'drill_scheduling' => ['teacher' => 'view_only', 'safety_officer' => 'full_access', 'admin' => 'full_access'],
    'evacuation_maps' => ['teacher' => 'view_only', 'safety_officer' => 'full_access', 'admin' => 'full_access'],
    'incident_logging' => ['teacher' => 'report_own', 'safety_officer' => 'view_all', 'admin' => 'view_all'],
    'safety_inspections' => ['teacher' => 'report_own', 'safety_officer' => 'full_access', 'admin' => 'view_all'],
    'risk_assessment' => ['teacher' => 'submit_own', 'safety_officer' => 'view_all', 'admin' => 'view_all'],
    'parent_notification' => ['teacher' => 'no_access', 'safety_officer' => 'send_only', 'admin' => 'send_only'],
    'compliance_reports' => ['teacher' => 'own_only', 'safety_officer' => 'generate_all', 'admin' => 'generate_all'],
    'role_assignment' => ['teacher' => 'no_access', 'safety_officer' => 'no_access', 'admin' => 'assign_roles'],
    'first_aid_monitor' => ['teacher' => 'view_only', 'safety_officer' => 'manage', 'admin' => 'manage'],
    'user_management' => ['teacher' => 'no_access', 'safety_officer' => 'no_access', 'admin' => 'full_access'],
];

// Function to check if user has access to a module
function hasAccess($module, $action = 'view') {
    global $module_access;
    
    if (!isset($_SESSION['user_role'])) {
        return false;
    }
    
    $role = $_SESSION['user_role'];
    
    if (!isset($module_access[$module][$role])) {
        return false;
    }
    
    $access_level = $module_access[$module][$role];
    
    // Check access based on action and access level
    switch($access_level) {
        case 'no_access':
            return false;
        case 'view_only':
        case 'view_all':
            return $action === 'view';
        case 'own':
        case 'own_only':
        case 'report_own':
        case 'submit_own':
            return true; // Can view and manage own
        case 'conduct':
        case 'send_only':
        case 'generate_all':
        case 'assign_roles':
        case 'manage':
        case 'full_access':
            return true; // Full access
        default:
            return false;
    }
}
?>