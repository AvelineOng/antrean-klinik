<?php
/**
 * Automated Test Suite: Cashier Void Approval & Auto-Refund System
 * Dual-control cancellation workflow: Receptionist requests -> Admin reviews (ACC / Reject)
 */

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

require_once __DIR__ . '/../app/Config/Database.php';
require_once __DIR__ . '/../app/Config/App.php';
require_once __DIR__ . '/../app/Models/Setting.php';
require_once __DIR__ . '/../app/Services/WhatsAppCloudApiService.php';
require_once __DIR__ . '/../app/Services/AuthService.php';
require_once __DIR__ . '/../app/Services/CashierService.php';
require_once __DIR__ . '/../app/Controllers/CashierController.php';

use App\Config\Database;
use App\Services\AuthService;
use App\Services\CashierService;
use App\Controllers\CashierController;

echo "=== MEMULAI TEST SISTEM PERSETUJUAN PEMBATALAN TRANSAKSI KASIR (VOID) ===\n\n";

// In-Memory SQLite Setup
$sqlite = new PDO('sqlite::memory:');
$sqlite->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Create required tables
$sqlite->exec("
    CREATE TABLE users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        email TEXT NOT NULL UNIQUE,
        password TEXT NOT NULL,
        role TEXT NOT NULL DEFAULT 'admin',
        phone TEXT NULL,
        created_at TEXT DEFAULT CURRENT_TIMESTAMP,
        updated_at TEXT DEFAULT CURRENT_TIMESTAMP,
        deleted_at TEXT NULL
    );

    CREATE TABLE patients (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NULL,
        nik TEXT NULL,
        name TEXT NOT NULL,
        phone TEXT NOT NULL,
        gender TEXT DEFAULT 'L',
        birth_date TEXT NULL,
        address TEXT NULL,
        medical_history TEXT NULL,
        deposit_balance REAL DEFAULT 0,
        created_at TEXT DEFAULT CURRENT_TIMESTAMP,
        updated_at TEXT DEFAULT CURRENT_TIMESTAMP
    );

    CREATE TABLE clinic_services (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        service_name TEXT NOT NULL,
        category TEXT DEFAULT 'Umum',
        therapist_code TEXT NULL,
        description TEXT NULL,
        duration_minutes INTEGER DEFAULT 60,
        price REAL DEFAULT 150000.00,
        is_active INTEGER DEFAULT 1,
        sort_order INTEGER DEFAULT 0,
        created_at TEXT DEFAULT CURRENT_TIMESTAMP,
        updated_at TEXT DEFAULT CURRENT_TIMESTAMP
    );

    CREATE TABLE invoices (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        invoice_number TEXT NOT NULL UNIQUE,
        patient_id INTEGER NOT NULL,
        appointment_id INTEGER NULL,
        invoice_date TEXT NOT NULL,
        subtotal REAL NOT NULL DEFAULT 0.00,
        discount REAL DEFAULT 0.00,
        total_amount REAL NOT NULL DEFAULT 0.00,
        payment_method TEXT NOT NULL DEFAULT 'cash',
        deposit_deducted REAL DEFAULT 0.00,
        amount_paid REAL NOT NULL DEFAULT 0.00,
        change_amount REAL DEFAULT 0.00,
        payment_status TEXT NOT NULL DEFAULT 'paid',
        notes TEXT NULL,
        cashier_id INTEGER NULL,
        cashier_name TEXT NULL,
        cancellation_status TEXT NOT NULL DEFAULT 'none',
        cancel_reason TEXT NULL,
        cancel_requested_by INTEGER NULL,
        cancel_requested_by_name TEXT NULL,
        cancel_requested_at TEXT NULL,
        cancel_reviewed_by INTEGER NULL,
        cancel_reviewed_by_name TEXT NULL,
        cancel_reviewed_at TEXT NULL,
        cancel_review_notes TEXT NULL,
        created_at TEXT DEFAULT CURRENT_TIMESTAMP,
        updated_at TEXT DEFAULT CURRENT_TIMESTAMP
    );

    CREATE TABLE invoice_items (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        invoice_id INTEGER NOT NULL,
        service_id INTEGER NULL,
        item_name TEXT NOT NULL,
        item_type TEXT NOT NULL DEFAULT 'service',
        quantity INTEGER NOT NULL DEFAULT 1,
        unit_price REAL NOT NULL,
        subtotal REAL NOT NULL,
        created_at TEXT DEFAULT CURRENT_TIMESTAMP
    );

    CREATE TABLE patient_deposits (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        patient_id INTEGER NOT NULL,
        transaction_type TEXT NOT NULL,
        amount REAL NOT NULL,
        balance_before REAL NOT NULL DEFAULT 0.00,
        balance_after REAL NOT NULL DEFAULT 0.00,
        invoice_id INTEGER NULL,
        payment_method TEXT DEFAULT 'cash',
        notes TEXT NULL,
        created_by INTEGER NULL,
        created_at TEXT DEFAULT CURRENT_TIMESTAMP
    );

    CREATE TABLE appointments (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        booking_code TEXT,
        patient_id INTEGER,
        updated_at TEXT DEFAULT CURRENT_TIMESTAMP
    );

    CREATE TABLE queues (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        appointment_id INTEGER,
        queue_number TEXT
    );
");

Database::setConnection($sqlite);

// Insert Users
$sqlite->exec("
    INSERT INTO users (id, name, email, password, role) VALUES 
    (1, 'Administrator Utama', 'admin@klinik.com', 'hash', 'admin'),
    (2, 'Resepsionis Pagi', 'resepsionis@klinik.com', 'hash', 'receptionist');
");

// 1. Setup Test Patient
$sqlite->exec("
    INSERT INTO patients (id, name, phone, gender, nik, birth_date, address, deposit_balance)
    VALUES (1, 'Pasien Test Void', '081299990001', 'P', '3578000000000002', '1992-08-20', 'Jl. Test Void No. 8', 500000.00);
");

$patientId = 1;
$initialBalance = CashierService::getPatientDepositBalance($patientId);
echo "[SETUP] Pasien ID {$patientId} disiapkan dengan saldo deposit Rp " . number_format($initialBalance, 0, ',', '.') . "\n\n";
assert($initialBalance == 500000.0, "Saldo awal harus 500.000");

// -------------------------------------------------------------
// SCENARIO 1: Transaksi Tunai -> Ajukan Batal -> Tolak -> Ajukan Ulang -> ACC Admin
// -------------------------------------------------------------
echo "[SCENARIO 1] Transaksi Tunai: Ajukan Batal -> Tolak -> Ajukan Ulang -> ACC Admin...\n";

// 1a. Buat nota tunai Rp 270.000
$cashInvRes = CashierService::createInvoice([
    'patient_id' => $patientId,
    'payment_method' => 'Cash',
    'discount' => 0,
    'amount_paid' => 270000,
    'cashier_id' => 2,
    'cashier_name' => 'Resepsionis Pagi',
    'notes' => 'Test nota tunai untuk void',
    'items' => [
        [
            'service_id' => null,
            'item_name' => 'Akp L stroke physio 1',
            'quantity' => 1,
            'unit_price' => 270000,
            'subtotal' => 270000,
        ]
    ]
]);
assert($cashInvRes['success'] === true, "Pembuatan nota tunai harus berhasil");
$cashInvId = (int) $cashInvRes['invoice']['id'];
echo "  -> OK: E-Nota tunai dibuat (ID: {$cashInvId}, No: {$cashInvRes['invoice']['invoice_number']}).\n";

$inv = CashierService::getInvoice($cashInvId);
assert($inv['payment_status'] === 'paid', "Status pembayaran awal harus paid");
assert($inv['cancellation_status'] === 'none', "Status pembatalan awal harus none");

// 1b. Resepsionis ajukan pembatalan
$reqRes = CashierService::requestCancellation(
    $cashInvId,
    2,
    'Resepsionis Pagi',
    'Salah klik jenis terapi, seharusnya paket 2'
);
assert($reqRes['success'] === true, "Pengajuan pembatalan harus berhasil");
$invReq = CashierService::getInvoice($cashInvId);
assert($invReq['cancellation_status'] === 'pending', "cancellation_status harus pending");
assert($invReq['payment_status'] === 'paid', "payment_status tetap paid sampai di-ACC");
assert($invReq['cancel_requested_by_name'] === 'Resepsionis Pagi', "Pemohon harus tercatat");
assert(str_contains($invReq['cancel_reason'], 'Salah klik'), "Alasan harus tercatat");
echo "  -> OK: Resepsionis berhasil mengajukan pembatalan (Status: pending).\n";

// 1c. Admin menolak permohonan pembatalan
$rejectRes = CashierService::reviewCancellation(
    $cashInvId,
    1,
    'Administrator Utama',
    'reject',
    'Kwitansi fisik sudah dibawa pulang pasien, tidak bisa dibatalkan'
);
assert($rejectRes['success'] === true, "Admin menolak permohonan harus sukses");
$invRej = CashierService::getInvoice($cashInvId);
assert($invRej['cancellation_status'] === 'rejected', "cancellation_status harus rejected");
assert($invRej['payment_status'] === 'paid', "payment_status tetap paid");
assert(str_contains($invRej['cancel_review_notes'], 'Kwitansi fisik'), "Catatan penolakan harus tercatat");
echo "  -> OK: Admin menolak permohonan (Status: rejected, payment_status tetap paid).\n";

// 1d. Resepsionis mengajukan ulang setelah konfirmasi
$reReqRes = CashierService::requestCancellation(
    $cashInvId,
    2,
    'Resepsionis Pagi',
    'Pasien datang kembali mengembalikan kwitansi fisik'
);
assert($reReqRes['success'] === true, "Pengajuan ulang harus sukses");
$invReReq = CashierService::getInvoice($cashInvId);
assert($invReReq['cancellation_status'] === 'pending', "cancellation_status kembali pending");

// 1e. Admin menyetujui (ACC) pembatalan
$approveRes = CashierService::reviewCancellation(
    $cashInvId,
    1,
    'Administrator Utama',
    'approve',
    'Disetujui. Nota dibatalkan resmi.'
);
assert($approveRes['success'] === true, "Admin ACC pembatalan harus sukses");
$invApp = CashierService::getInvoice($cashInvId);
assert($invApp['payment_status'] === 'cancelled', "payment_status harus berubah jadi cancelled (VOID)");
assert($invApp['cancellation_status'] === 'approved', "cancellation_status harus approved");
assert($invApp['cancel_reviewed_by_name'] === 'Administrator Utama', "Reviewer harus admin");
echo "  -> OK: Admin ACC pembatalan (Status: VOID / cancelled, approved).\n\n";

// -------------------------------------------------------------
// SCENARIO 2: Transaksi Potong Deposit -> Void Disetujui -> Auto-Refund ke Saldo Pasien
// -------------------------------------------------------------
echo "[SCENARIO 2] Transaksi Potong Deposit: Void Disetujui -> Auto Refund ke Saldo Pasien...\n";

$balBefore = CashierService::getPatientDepositBalance($patientId);
echo "  -> Saldo deposit sebelum transaksi: Rp " . number_format($balBefore, 0, ',', '.') . "\n";

// 2a. Buat nota potong saldo deposit Rp 200.000
$depInvRes = CashierService::createInvoice([
    'patient_id' => $patientId,
    'payment_method' => 'Deposit',
    'discount' => 0,
    'amount_paid' => 0,
    'cashier_id' => 2,
    'cashier_name' => 'Resepsionis Pagi',
    'notes' => 'Pembayaran akupunktur via deposit',
    'items' => [
        [
            'service_id' => null,
            'item_name' => 'Akupunktur Stroke & Fisio',
            'quantity' => 1,
            'unit_price' => 200000,
            'subtotal' => 200000,
        ]
    ]
]);
assert($depInvRes['success'] === true, "Checkout deposit harus berhasil");
$depInvId = (int) $depInvRes['invoice']['id'];
$depInvNum = $depInvRes['invoice']['invoice_number'];

$balAfterDeduct = CashierService::getPatientDepositBalance($patientId);
echo "  -> Saldo deposit setelah dipotong Rp 200.000: Rp " . number_format($balAfterDeduct, 0, ',', '.') . "\n";
assert($balAfterDeduct == ($balBefore - 200000), "Saldo harus berkurang tepat 200.000");

// 2b. Kasir ajukan batal
$reqDepRes = CashierService::requestCancellation(
    $depInvId,
    2,
    'Resepsionis Pagi',
    'Pasien batal tindakan karena mendadak ada keperluan'
);
assert($reqDepRes['success'] === true, "Permohonan batal deposit berhasil");

// 2c. Admin ACC pembatalan
$accDepRes = CashierService::reviewCancellation(
    $depInvId,
    1,
    'Administrator Utama',
    'approve',
    'ACC pembatalan, saldo deposit dikembalikan utuh'
);
assert($accDepRes['success'] === true, "ACC pembatalan deposit harus sukses");

// 2d. Verifikasi saldo pasien otomatis kembali ke nilai awal
$balRefunded = CashierService::getPatientDepositBalance($patientId);
echo "  -> Saldo deposit setelah Void di-ACC (Auto-Refund): Rp " . number_format($balRefunded, 0, ',', '.') . "\n";
assert($balRefunded == $balBefore, "Saldo harus kembali utuh seperti sebelum transaksi ({$balBefore})");

// 2e. Verifikasi mutasi tercatat di buku besar patient_deposits
$ledgerStmt = $sqlite->prepare("
    SELECT * FROM patient_deposits 
    WHERE patient_id = ? AND transaction_type = 'refund' 
    ORDER BY id DESC LIMIT 1
");
$ledgerStmt->execute([$patientId]);
$refundLog = $ledgerStmt->fetch();
assert(!empty($refundLog), "Harus ada catatan mutasi 'refund' di ledger patient_deposits");
assert((float)$refundLog['amount'] == 200000.0, "Nominal refund di buku besar harus 200.000");
assert(str_contains($refundLog['notes'], $depInvNum), "Catatan refund harus memuat nomor E-Nota");
echo "  -> OK: Ledger mutasi refund deposit tercatat sempurna (ID {$refundLog['id']}).\n\n";

// -------------------------------------------------------------
// SCENARIO 3: Admin Direct Void (Pembatalan Instan Tanpa Permohonan)
// -------------------------------------------------------------
echo "[SCENARIO 3] Admin Direct Void: Pembatalan Instan oleh Admin...\n";

// 3a. Buat transaksi deposit Rp 150.000
$dirInvRes = CashierService::createInvoice([
    'patient_id' => $patientId,
    'payment_method' => 'Deposit',
    'discount' => 0,
    'amount_paid' => 0,
    'cashier_id' => 1,
    'cashier_name' => 'Administrator',
    'notes' => 'Test direct void',
    'items' => [
        [
            'service_id' => null,
            'item_name' => 'Tindakan Terapi Khusus',
            'quantity' => 1,
            'unit_price' => 150000,
            'subtotal' => 150000,
        ]
    ]
]);
assert($dirInvRes['success'] === true);
$dirInvId = (int) $dirInvRes['invoice']['id'];

$balAfterDirDeduct = CashierService::getPatientDepositBalance($patientId);
assert($balAfterDirDeduct == ($balBefore - 150000));

// 3b. Admin lakukan Direct Void
$dirVoidRes = CashierService::directAdminVoid(
    $dirInvId,
    1,
    'Administrator',
    'Direct Void: Pembatalan langsung oleh Administrator'
);
assert($dirVoidRes['success'] === true, "Direct void harus sukses");

$invDir = CashierService::getInvoice($dirInvId);
assert($invDir['payment_status'] === 'cancelled', "Status harus cancelled");
assert($invDir['cancellation_status'] === 'approved', "cancellation_status harus approved");

// Verifikasi auto-refund juga berjalan pada direct void
$balAfterDirVoid = CashierService::getPatientDepositBalance($patientId);
assert($balAfterDirVoid == $balBefore, "Saldo deposit harus dikembalikan otomatis pada Direct Void");
echo "  -> OK: Direct Void berhasil dan saldo deposit Rp 150.000 otomatis kembali utuh.\n\n";

// -------------------------------------------------------------
// SCENARIO 4: Filter dan Omzet Kasir Bebas Discrepancy
// -------------------------------------------------------------
echo "[SCENARIO 4] Verifikasi Filter & Omzet Kasir...\n";

$pendingCount = CashierService::getPendingVoidCount();
echo "  -> Jumlah void pending saat ini: {$pendingCount}\n";
assert(is_int($pendingCount), "Pending count harus integer");
assert($pendingCount === 0, "Pending count harus 0 setelah semua permohonan selesai di-review");

// Test filter cancellation_status di getInvoices()
$voidedInvoices = CashierService::getInvoices([
    'cancellation_status' => 'approved',
    'limit' => 50
]);
assert(!empty($voidedInvoices), "Harus menemukan nota yang sudah di-void");
foreach ($voidedInvoices as $vi) {
    assert($vi['cancellation_status'] === 'approved', "Semua hasil filter harus berstatus approved");
}
echo "  -> OK: Filter cancellation_status = 'approved' bekerja sempurna.\n";

echo "\n=======================================================\n";
echo "🎉 SEMUA TEST PERSETUJUAN PEMBATALAN (VOID) KASIR BERHASIL 100%!\n";
echo "=======================================================\n";
