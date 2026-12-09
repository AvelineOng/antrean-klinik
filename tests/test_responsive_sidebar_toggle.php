<?php
/**
 * Test Responsive Sidebar Toggle across all roles: admin, dokter, fisio, receptionist, patient
 */
require_once __DIR__ . '/../public/index.php';

use App\Config\App;
use App\Controllers\AdminController;
use App\Controllers\DoctorController;
use App\Controllers\PhysioController;
use App\Controllers\ReceptionistController;
use App\Controllers\PatientDashboardController;

echo "=== TESTING RESPONSIVE SIDEBAR TOGGLE ACROSS ALL ROLES ===\n\n";

$rolesToTest = [
    'admin' => [
        'fn' => function() { (new AdminController())->dashboard(); },
        'name' => 'Admin Dashboard'
    ],
    'dokter' => [
        'fn' => function() { (new DoctorController())->index(); },
        'name' => 'Dokter Rekam Medik'
    ],
    'fisio' => [
        'fn' => function() { (new PhysioController())->index(); },
        'name' => 'Fisio Kontrol'
    ],
    'receptionist' => [
        'fn' => function() { (new ReceptionistController())->index(); },
        'name' => 'Resepsionis Walk-in'
    ],
    'patient' => [
        'fn' => function() { (new PatientDashboardController())->index(); },
        'name' => 'Patient Dashboard'
    ],
];

foreach ($rolesToTest as $role => $cfg) {
    echo "[TEST] Testing role '{$role}' ({$cfg['name']})...\n";

    $_SESSION['user'] = [
        'id' => ($role === 'patient' ? 2 : 1),
        'name' => 'User ' . ucfirst($role),
        'email' => $role . '@test.com',
        'role' => $role,
        'phone' => '08123456789'
    ];

    ob_start();
    try {
        $cfg['fn']();
    } catch (\Throwable $e) {
        ob_end_clean();
        echo "  FAILED with exception: " . $e->getMessage() . "\n";
        exit(1);
    }
    $html = ob_get_clean();

    assert(str_contains($html, 'id="sidebarToggleBtn"'), "Topbar toggle button #sidebarToggleBtn harus ada di HTML untuk role {$role}");
    assert(str_contains($html, 'id="appSidebar"'), "Sidebar #appSidebar harus ada di HTML untuk role {$role}");
    assert(str_contains($html, 'id="sidebarCloseBtn"'), "Sidebar close/collapse button #sidebarCloseBtn harus ada di HTML untuk role {$role}");
    assert(str_contains($html, 'id="sidebarBackdrop"'), "Sidebar backdrop overlay #sidebarBackdrop harus ada di HTML untuk role {$role}");
    assert(str_contains($html, 'app-topbar'), "Class .app-topbar harus ada di HTML untuk role {$role}");

    echo "  -> OK: Role '{$role}' memiliki toggle sidebar desktop (collapse) & mobile (drawer) lengkap!\n";
}

echo "\n=======================================================\n";
echo "🎉 SEMUA ROLE MEMILIKI TOGGLE SIDEBAR RESPONSIVE 100%!\n";
echo "=======================================================\n";
