<?php
/**
 * Test: Hide financial totals on Top-Up Deposit & Riwayat Deposit for Receptionist, while keeping them for Admin.
 */
require_once __DIR__ . '/../public/index.php';

use App\Controllers\CashierController;
use App\Config\App;

function capture(callable $fn): string {
    ob_start();
    $fn();
    return ob_get_clean();
}

echo "=== TEST: STATS TOTAL UANG DEPOSIT (RESEPSIONIS VS ADMIN) ===\n\n";

// -------------------------------------------------------------
// 1. TEST AS RECEPTIONIST
// -------------------------------------------------------------
echo "[1] Testing as RECEPTIONIST (role = receptionist)...\n";
$_SESSION['user'] = [
    'id' => 99,
    'name' => 'Rina Wijaya',
    'role' => 'receptionist',
    'phone' => '08123456789'
];

// Test /receptionist/deposit
$_SERVER['REQUEST_URI'] = '/receptionist/deposit';
$recDepositHtml = capture(function() {
    (new CashierController())->depositIndex();
});

assert(!str_contains($recDepositHtml, 'Total Saldo Pasien Aktif'), 'Receptionist Top-Up page must NOT contain Total Saldo Pasien Aktif card');
assert(!str_contains($recDepositHtml, 'Top-Up Masuk Hari Ini'), 'Receptionist Top-Up page must NOT contain Top-Up Masuk Hari Ini card');
assert(!str_contains($recDepositHtml, 'Terpotong di Kasir Hari Ini'), 'Receptionist Top-Up page must NOT contain Terpotong di Kasir Hari Ini card');
assert(str_contains($recDepositHtml, 'Formulir Pengisian Saldo Deposit'), 'Receptionist Top-Up page must still render the topup form');
assert(str_contains($recDepositHtml, 'Top-Up Terakhir'), 'Receptionist Top-Up page must still render recent topups');
echo "  -> OK: Top-Up Deposit page (/receptionist/deposit) hides financial stats cards for Receptionist!\n";

// Test /receptionist/deposit/history
$_SERVER['REQUEST_URI'] = '/receptionist/deposit/history';
$recHistoryHtml = capture(function() {
    (new CashierController())->depositHistoryPage();
});

assert(!str_contains($recHistoryHtml, 'Total Top-Up Masuk (Filter)'), 'Receptionist History page must NOT contain Total Top-Up Masuk card');
assert(!str_contains($recHistoryHtml, 'Total Terpakai di Kasir (Filter)'), 'Receptionist History page must NOT contain Total Terpakai di Kasir card');
assert(!str_contains($recHistoryHtml, 'Total Saldo Pasien Aktif'), 'Receptionist History page must NOT contain Total Saldo Pasien Aktif card');
assert(str_contains($recHistoryHtml, 'Tabel Mutasi Saldo Pasien'), 'Receptionist History page must still render the ledger table');
echo "  -> OK: Riwayat Deposit page (/receptionist/deposit/history) hides 3 top boxes (+ top up, - terpakai, total saldo) for Receptionist!\n\n";

// -------------------------------------------------------------
// 2. TEST AS ADMIN (STILL VISIBLE)
// -------------------------------------------------------------
echo "[2] Testing as ADMIN (role = admin)...\n";
$_SESSION['user'] = [
    'id' => 1,
    'name' => 'Administrator',
    'role' => 'admin',
    'phone' => '08100000000'
];

// Test /admin/deposit
$_SERVER['REQUEST_URI'] = '/admin/deposit';
$adminDepositHtml = capture(function() {
    (new CashierController())->depositIndex();
});

assert(str_contains($adminDepositHtml, 'Total Saldo Pasien Aktif'), 'Admin Top-Up page MUST contain Total Saldo Pasien Aktif card');
assert(str_contains($adminDepositHtml, 'Top-Up Masuk Hari Ini'), 'Admin Top-Up page MUST contain Top-Up Masuk Hari Ini card');
assert(str_contains($adminDepositHtml, 'Terpotong di Kasir Hari Ini'), 'Admin Top-Up page MUST contain Terpotong di Kasir Hari Ini card');
echo "  -> OK: Admin Top-Up Deposit page still displays all 4 financial summary cards!\n";

// Test /admin/deposit/history
$_SERVER['REQUEST_URI'] = '/admin/deposit/history';
$adminHistoryHtml = capture(function() {
    (new CashierController())->depositHistoryPage();
});

assert(str_contains($adminHistoryHtml, 'Total Top-Up Masuk (Filter)'), 'Admin History page MUST contain Total Top-Up Masuk card');
assert(str_contains($adminHistoryHtml, 'Total Terpakai di Kasir (Filter)'), 'Admin History page MUST contain Total Terpakai di Kasir card');
assert(str_contains($adminHistoryHtml, 'Total Saldo Pasien Aktif'), 'Admin History page MUST contain Total Saldo Pasien Aktif card');
echo "  -> OK: Admin Riwayat Deposit page still displays 3 top ledger boxes (+ top up, - terpakai, total saldo)!\n\n";

echo "ALL TESTS PASSED SUCCESSFULLY!\n";
