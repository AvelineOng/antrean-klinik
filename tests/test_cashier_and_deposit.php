<?php
/**
 * Integration Test for Saldo Deposit Pasien & Sistem Kasir E-Nota Digital
 */
require_once __DIR__ . '/../public/index.php';

use App\Config\Database;
use App\Services\CashierService;
use App\Services\AuthService;

echo "=== MEMULAI TEST SALDO DEPOSIT & SISTEM KASIR E-NOTA ===\n\n";

$pdo = Database::getConnection();

// 1. Setup Test Patient
$testPhone = '081999888777';
$stmtP = $pdo->prepare("SELECT * FROM patients WHERE phone = ? LIMIT 1");
$stmtP->execute([$testPhone]);
$patient = $stmtP->fetch();

if (!$patient) {
    $stmtIns = $pdo->prepare("
        INSERT INTO patients (name, phone, gender, nik, birth_date, address, deposit_balance, created_at, updated_at)
        VALUES ('Pasien Test Deposit', ?, 'L', '3578000000000001', '1990-05-15', 'Jl. Test Kasir No. 12', 0.00, NOW(), NOW())
    ");
    $stmtIns->execute([$testPhone]);
    $patientId = (int)$pdo->lastInsertId();
} else {
    $patientId = (int)$patient['id'];
    $pdo->prepare("UPDATE patients SET deposit_balance = 0.00 WHERE id = ?")->execute([$patientId]);
}

$initialBalance = CashierService::getPatientDepositBalance($patientId);
echo "[TEST 1] Saldo awal pasien (ID {$patientId}): Rp " . number_format($initialBalance, 0, ',', '.') . "\n";
assert($initialBalance == 0.0, "Saldo awal harus 0.00");
echo "  -> OK: Saldo awal terverifikasi 0.\n\n";

// 2. Test Top-Up Deposit Rp 2.000.000
echo "[TEST 2] Melakukan Top-Up Deposit Rp 2.000.000 via Transfer Bank...\n";
$topupRes = CashierService::topupDeposit(
    $patientId,
    2000000,
    'Transfer Bank',
    'Deposit paket 10 sesi dari M-Banking BCA',
    1 // cashier user id
);

assert($topupRes['success'] === true, "Top-up deposit harus berhasil");
assert($topupRes['new_balance'] == 2000000, "Saldo baru harus Rp 2.000.000");

$currentBal = CashierService::getPatientDepositBalance($patientId);
echo "  -> OK: Top-Up berhasil! Saldo baru pasien: Rp " . number_format($currentBal, 0, ',', '.') . "\n";

// Cek riwayat deposit di database ledger
$depHistory = CashierService::getPatientDepositHistory($patientId);
assert(count($depHistory) >= 1, "Ledger deposit harus tercatat");
assert($depHistory[0]['transaction_type'] === 'topup', "Jenis transaksi ledger harus topup");
assert($depHistory[0]['amount'] == 2000000, "Nominal ledger harus 2000000");
echo "  -> OK: Buku besar patient_deposits tercatat rapi (ID: {$depHistory[0]['id']}).\n\n";

// 3. Test Checkout Kasir Menggunakan Saldo Deposit (Potong Deposit)
echo "[TEST 3] Checkout Kasir POS dengan Metode Potong Saldo Deposit...\n";
$checkoutRes = CashierService::createInvoice([
    'patient_id' => $patientId,
    'payment_method' => 'Deposit',
    'discount' => 0,
    'amount_paid' => 0, // diisi otomatis dari deposit
    'cashier_id' => 1,
    'cashier_name' => 'Administrator Kasir',
    'notes' => 'Tindakan Akupunktur & Jarum Steril',
    'items' => [
        [
            'service_id' => null,
            'item_name' => 'Terapi Akupunktur Medik (Sesi Privat)',
            'item_type' => 'service',
            'quantity' => 1,
            'unit_price' => 150000,
        ],
        [
            'service_id' => null,
            'item_name' => 'Herbal Salep TCM',
            'item_type' => 'product',
            'quantity' => 1,
            'unit_price' => 50000,
        ],
    ]
]);

assert($checkoutRes['success'] === true, "Checkout deposit harus berhasil: " . ($checkoutRes['error'] ?? ''));
$inv = $checkoutRes['invoice'];
$invoiceId = (int)$inv['id'];
$invoiceNumber = $inv['invoice_number'];

echo "  -> OK: E-Nota berhasil diterbitkan!\n";
echo "     Nomor E-Nota : {$invoiceNumber}\n";
echo "     Total Tagihan: Rp " . number_format($inv['total_amount'], 0, ',', '.') . "\n";
echo "     Potong Saldo : Rp " . number_format($inv['deposit_deducted'], 0, ',', '.') . "\n";
echo "     Sisa Saldo   : Rp " . number_format($inv['remaining_deposit'], 0, ',', '.') . "\n";

assert($inv['total_amount'] == 200000, "Total tagihan harus 200.000");
assert($inv['deposit_deducted'] == 200000, "Potongan deposit harus 200.000");
assert($inv['remaining_deposit'] == 1800000, "Sisa saldo harus 1.800.000 (2.000.000 - 200.000)");

$afterCheckoutBal = CashierService::getPatientDepositBalance($patientId);
assert($afterCheckoutBal == 1800000, "Saldo di tabel patients harus terupdate 1.800.000");
echo "  -> OK: Saldo deposit pasien berkurang secara atomik menjadi Rp " . number_format($afterCheckoutBal, 0, ',', '.') . "\n\n";

// 4. Test Format E-Nota WhatsApp
echo "[TEST 4] Memverifikasi Format E-Nota WhatsApp...\n";
$fullInv = CashierService::getInvoice($invoiceId);
assert($fullInv !== null, "Invoice harus dapat diambil");
$waText = CashierService::formatWhatsAppReceipt($fullInv);

assert(str_contains($waText, $invoiceNumber), "Pesan WA harus memuat nomor nota");
assert(str_contains($waText, 'Terapi Akupunktur Medik'), "Pesan WA harus memuat item rincian");
assert(str_contains($waText, 'Potong Saldo Deposit'), "Pesan WA harus memuat metode potong deposit");
assert(str_contains($waText, '1.800.000'), "Pesan WA harus memuat sisa saldo deposit pasien");

echo "  -> OK: Format Pesan WhatsApp E-Nota Valid!\n";
echo "--------------------------------------------------------\n";
echo substr($waText, 0, 320) . "\n...\n";
echo "--------------------------------------------------------\n\n";

// 5. Test Checkout Kasir Metode Tunai (Cash) dengan Uang Kembalian
echo "[TEST 5] Checkout Kasir Metode Tunai dengan Kembalian...\n";
$cashRes = CashierService::createInvoice([
    'patient_id' => $patientId,
    'payment_method' => 'Tunai',
    'discount' => 0,
    'amount_paid' => 200000, // Bayar uang 200.000 untuk tagihan 150.000
    'cashier_id' => 1,
    'cashier_name' => 'Administrator Kasir',
    'notes' => 'Pembayaran Tunai Pasien',
    'items' => [
        [
            'service_id' => null,
            'item_name' => 'Konsultasi & Pemeriksaan Lanjutan',
            'item_type' => 'service',
            'quantity' => 1,
            'unit_price' => 150000,
        ]
    ]
]);

assert($cashRes['success'] === true, "Checkout tunai harus berhasil");
$cashInv = $cashRes['invoice'];
assert($cashInv['total_amount'] == 150000, "Total harus 150.000");
assert($cashInv['amount_paid'] == 200000, "Uang dibayar harus 200.000");
assert($cashInv['change_amount'] == 50000, "Kembalian harus 50.000");
echo "  -> OK: Checkout Tunai berhasil. Total: Rp 150.000, Bayar: Rp 200.000, Kembalian: Rp " . number_format($cashInv['change_amount'], 0, ',', '.') . "\n\n";

// 6. Test Validasi Deposit Tidak Cukup
echo "[TEST 6] Validasi Proteksi Saldo Deposit Tidak Cukup...\n";
$insufficientRes = CashierService::createInvoice([
    'patient_id' => $patientId,
    'payment_method' => 'Deposit',
    'discount' => 0,
    'amount_paid' => 0,
    'cashier_id' => 1,
    'cashier_name' => 'Administrator Kasir',
    'items' => [
        [
            'service_id' => null,
            'item_name' => 'Paket Terapi VIP Super',
            'item_type' => 'service',
            'quantity' => 1,
            'unit_price' => 5000000, // Rp 5.000.000 > Saldo Rp 1.800.000
        ]
    ]
]);

assert($insufficientRes['success'] === false, "Checkout harus gagal karena saldo tidak mencukupi");
echo "  -> OK: Sistem menolak transaksi dengan pesan: '{$insufficientRes['error']}'\n\n";

// 7. Test Web Controller Endpoint Simulation
echo "[TEST 7] Simulasi Endpoint Web Kasir & Invoices...\n";
$controller = new \App\Controllers\CashierController();

// Simulate authenticated session
$_SESSION['user'] = [
    'id' => 1,
    'name' => 'Admin Kasir Test',
    'role' => 'admin',
    'phone' => '081234567890',
];

ob_start();
$controller->history();
$historyOutput = ob_get_clean();
assert(str_contains($historyOutput, $invoiceNumber), "Halaman riwayat E-Nota harus menampilkan nota yang baru dibuat");
echo "  -> OK: Halaman riwayat E-Nota memuat invoice {$invoiceNumber}.\n";

ob_start();
$controller->showInvoice($invoiceId);
$invoiceViewOutput = ob_get_clean();
assert(str_contains($invoiceViewOutput, 'Nomor E-Nota:'), "Tampilan E-Nota digital resmi harus dirender");
assert(str_contains($invoiceViewOutput, 'LUNAS'), "Cap status pembayaran LUNAS harus tampil");
echo "  -> OK: Tampilan E-Nota digital {$invoiceNumber} dirender lengkap dengan cap LUNAS & tombol WA.\n\n";

echo "========================================================\n";
echo "🎉 SEMUA TEST SALDO DEPOSIT & SISTEM KASIR LULUS 100%!\n";
echo "========================================================\n";
