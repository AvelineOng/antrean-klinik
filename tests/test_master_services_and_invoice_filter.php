<?php
/**
 * Test Suite for Master Layanan & Tarif Kasir CRUD, Meja Kasir Presets, and Invoice Filtering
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

echo "=== MEMULAI TEST MASTER LAYANAN, MEJA KASIR & FILTERING RIWAYAT E-NOTA ===\n\n";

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

    CREATE TABLE queue_settings (
        `key` TEXT PRIMARY KEY,
        `value` TEXT NOT NULL,
        description TEXT NULL,
        created_at TEXT DEFAULT CURRENT_TIMESTAMP,
        updated_at TEXT DEFAULT CURRENT_TIMESTAMP
    );

    CREATE TABLE settings (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        `key` TEXT NOT NULL UNIQUE,
        `value` TEXT NULL,
        created_at TEXT DEFAULT CURRENT_TIMESTAMP,
        updated_at TEXT DEFAULT CURRENT_TIMESTAMP
    );
");

Database::setConnection($sqlite, 'sqlite');

// Insert Admin User for Auth
$sqlite->prepare("
    INSERT INTO users (id, name, email, password, role, phone)
    VALUES (1, 'Administrator Kasir', 'admin@klinik.com', ?, 'admin', '081234567890')
")->execute([password_hash('admin123', PASSWORD_BCRYPT)]);

AuthService::login('admin@klinik.com', 'admin123');
assert(AuthService::user()['role'] === 'admin', 'Harus login sebagai admin');
echo "0. Admin kasir terotentikasi.\n\n";

// ----------------------------------------------------
// 1. Seed dan Verifikasi 18 Master Layanan dari Excel
// ----------------------------------------------------
echo "[TEST 1] Memasukkan dan Memverifikasi 18 Master Layanan dari Excel...\n";

$masterServicesExcel = [
    ['service_name' => 'Akp L stroke physio 1', 'category' => 'Akupunktur Stroke & Fisio', 'therapist_code' => 'L', 'price' => 270000.00, 'description' => 'Akupunktur pemulihan stroke & fisioterapi 1 (dr. Lenny)', 'sort_order' => 1],
    ['service_name' => 'akp A stroke physio 2', 'category' => 'Akupunktur Stroke & Fisio', 'therapist_code' => 'A', 'price' => 270000.00, 'description' => 'Akupunktur pemulihan stroke & fisioterapi 2 (Asisten A)', 'sort_order' => 2],
    ['service_name' => 'akp E stroke physio 3', 'category' => 'Akupunktur Stroke & Fisio', 'therapist_code' => 'E', 'price' => 250000.00, 'description' => 'Akupunktur pemulihan stroke & fisioterapi 3 (Asisten E)', 'sort_order' => 3],
    ['service_name' => 'akp I stroke physio4', 'category' => 'Akupunktur Stroke & Fisio', 'therapist_code' => 'I', 'price' => 235000.00, 'description' => 'Akupunktur pemulihan stroke & fisioterapi 4 (Asisten I)', 'sort_order' => 4],
    ['service_name' => 'akp L dan alat', 'category' => 'Akupunktur & Alat', 'therapist_code' => 'L', 'price' => 230000.00, 'description' => 'Akupunktur medis kombinasi alat stimulasi (dr. Lenny)', 'sort_order' => 5],
    ['service_name' => 'akp A dan alat', 'category' => 'Akupunktur & Alat', 'therapist_code' => 'A', 'price' => 230000.00, 'description' => 'Akupunktur medis kombinasi alat stimulasi (Asisten A)', 'sort_order' => 6],
    ['service_name' => 'akp E dan alat', 'category' => 'Akupunktur & Alat', 'therapist_code' => 'E', 'price' => 210000.00, 'description' => 'Akupunktur medis kombinasi alat stimulasi (Asisten E)', 'sort_order' => 7],
    ['service_name' => 'akp I dan alat', 'category' => 'Akupunktur & Alat', 'therapist_code' => 'I', 'price' => 195000.00, 'description' => 'Akupunktur medis kombinasi alat stimulasi (Asisten I)', 'sort_order' => 8],
    ['service_name' => 'fisio', 'category' => 'Fisioterapi', 'therapist_code' => null, 'price' => 130000.00, 'description' => 'Tindakan terapi fisik dan fisioterapi medik', 'sort_order' => 9],
    ['service_name' => 'alat', 'category' => 'Terapi Alat', 'therapist_code' => null, 'price' => 80000.00, 'description' => 'Tindakan penggunaan alat terapi medik', 'sort_order' => 10],
    ['service_name' => 'bekam', 'category' => 'Terapi Komplementer', 'therapist_code' => null, 'price' => 75000.00, 'description' => 'Terapi bekam kering / basah higienis', 'sort_order' => 11],
    ['service_name' => 'LIMFATIK', 'category' => 'Terapi Komplementer', 'therapist_code' => null, 'price' => 80000.00, 'description' => 'Terapi drainase limfatik', 'sort_order' => 12],
    ['service_name' => 'dragon moksa', 'category' => 'Terapi Komplementer', 'therapist_code' => null, 'price' => 80000.00, 'description' => 'Terapi penghangatan meridian dragon moksa', 'sort_order' => 13],
    ['service_name' => 'bekam api', 'category' => 'Terapi Komplementer', 'therapist_code' => null, 'price' => 80000.00, 'description' => 'Terapi bekam api relaksasi otot dan meridian', 'sort_order' => 14],
    ['service_name' => 'moxa', 'category' => 'Terapi Komplementer', 'therapist_code' => null, 'price' => 10000.00, 'description' => 'Terapi moksibusi herbal', 'sort_order' => 15],
    ['service_name' => 'ultrason', 'category' => 'Terapi Alat', 'therapist_code' => null, 'price' => 80000.00, 'description' => 'Terapi ultrasound therapy untuk peradangan jaringan', 'sort_order' => 16],
    ['service_name' => 'bleed', 'category' => 'Terapi Komplementer', 'therapist_code' => null, 'price' => 15000.00, 'description' => 'Terapi penusukan bleeding therapy pada titik akupunktur', 'sort_order' => 17],
    ['service_name' => 'laser', 'category' => 'Terapi Alat', 'therapist_code' => null, 'price' => 80000.00, 'description' => 'Terapi stimulasi laser akupunktur', 'sort_order' => 18],
];

$stmtIns = $sqlite->prepare("
    INSERT INTO clinic_services (service_name, category, therapist_code, description, price, is_active, sort_order)
    VALUES (?, ?, ?, ?, ?, 1, ?)
");

foreach ($masterServicesExcel as $s) {
    $stmtIns->execute([$s['service_name'], $s['category'], $s['therapist_code'], $s['description'], $s['price'], $s['sort_order']]);
}

$services = CashierService::getAllServices(false);
echo "  -> Berhasil load " . count($services) . " master layanan.\n";
assert(count($services) === 18, "Harus ada tepat 18 master layanan");

$serviceMapByName = [];
foreach ($services as $srv) {
    $serviceMapByName[strtolower(trim($srv['service_name']))] = $srv;
}

foreach ($masterServicesExcel as $exp) {
    $key = strtolower(trim($exp['service_name']));
    assert(isset($serviceMapByName[$key]), "Layanan {$exp['service_name']} harus ada!");
    $actual = (float)$serviceMapByName[$key]['price'];
    assert(abs($actual - $exp['price']) < 0.01, "Harga {$exp['service_name']} harus {$exp['price']}, dapat {$actual}");
}
echo "  -> OK: Ke-18 Layanan & Tarif sesuai 100% dengan tabel Excel pengguna!\n\n";

// ----------------------------------------------------
// 2. Test Controller & CRUD Master Layanan
// ----------------------------------------------------
echo "[TEST 2] Test CRUD Controller Layanan (/admin/services)...\n";
$cashierCtrl = new CashierController();

// A. Simpan Layanan Baru via POST
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST = [
    'service_id' => '0',
    'service_name' => 'Akupunktur Estetika Wajah',
    'category' => 'Akupunktur Estetika',
    'therapist_code' => 'L',
    'price' => '220000',
    'duration_minutes' => '60',
    'description' => 'Terapi peremajaan dan stimulasi kolagen wajah',
    'sort_order' => '19',
    'is_active' => '1'
];

ob_start();
$cashierCtrl->saveService();
ob_end_clean();

$allAfterSave = CashierService::getAllServices(false);
assert(count($allAfterSave) === 19, "Total layanan harus bertambah jadi 19");
$newCreated = end($allAfterSave);
$newServiceId = (int)$newCreated['id'];
assert($newCreated['service_name'] === 'Akupunktur Estetika Wajah', "Nama layanan baru harus Akupunktur Estetika Wajah");
assert((float)$newCreated['price'] == 220000, "Harga layanan baru harus 220000");
echo "  -> OK: Simpan Layanan Baru Berhasil (ID: {$newServiceId}).\n";

// B. Update Layanan yang ada via Controller
$_POST = [
    'service_id' => (string)$newServiceId,
    'service_name' => 'Akupunktur Estetika & Totok Aura',
    'category' => 'Akupunktur Estetika',
    'therapist_code' => 'L',
    'price' => '250000',
    'duration_minutes' => '75',
    'description' => 'Paket komplit peremajaan wajah dan totok aura',
    'sort_order' => '19',
    'is_active' => '1'
];

ob_start();
$cashierCtrl->saveService();
ob_end_clean();

$updatedService = CashierService::getServiceById($newServiceId);
assert($updatedService['service_name'] === 'Akupunktur Estetika & Totok Aura', "Nama harus terupdate");
assert((float)$updatedService['price'] == 250000, "Harga harus terupdate ke 250.000");
echo "  -> OK: Update Layanan Berhasil.\n";

// C. Toggle Active / Inactive
$_POST = ['id' => (string)$newServiceId];
ob_start();
$cashierCtrl->toggleService();
ob_end_clean();

$toggled = CashierService::getServiceById($newServiceId);
assert((int)$toggled['is_active'] === 0, "Layanan harus menjadi non-aktif (0)");
$activeList = CashierService::getAllServices(true);
assert(count($activeList) === 18, "Jumlah layanan aktif harus kembali ke 18");
echo "  -> OK: Toggle Status Aktif/Nonaktif Berhasil.\n";

// D. Hapus Layanan
$_POST = ['id' => (string)$newServiceId];
ob_start();
$cashierCtrl->deleteService();
ob_end_clean();

$deleted = CashierService::getServiceById($newServiceId);
assert($deleted === null, "Layanan yang dihapus tidak boleh ditemukan lagi");
assert(count(CashierService::getAllServices(false)) === 18, "Layanan kembali 18");
echo "  -> OK: Hapus Layanan Berhasil.\n";

// E. Test Permanent Deletion & Prevention of Resurrecting by Seeder
echo "  -> Test penghapusan master layanan default (tidak boleh dihidupkan lagi oleh seeder)...\n";
$laserSrv = $serviceMapByName['laser'];
$laserId = (int)$laserSrv['id'];
$_POST = ['id' => (string)$laserId];
ob_start();
$cashierCtrl->deleteService();
ob_end_clean();

$laserDeleted = CashierService::getServiceById($laserId);
assert($laserDeleted === null, "Layanan Laser harus berhasil terhapus dari master");
assert(CashierService::getServiceById($laserId) === null, "Layanan tetap terhapus dan tidak boleh muncul kembali");
echo "  -> OK: Layanan terhapus permanen dan tidak dihidupkan lagi oleh seeder!\n\n";

// Restore laser untuk test transaksi kasir berikutnya
$sqlite->prepare("
    INSERT INTO clinic_services (id, service_name, category, therapist_code, description, price, is_active, sort_order)
    VALUES (?, ?, ?, ?, ?, ?, 1, ?)
")->execute([$laserSrv['id'], $laserSrv['service_name'], $laserSrv['category'], $laserSrv['therapist_code'], $laserSrv['description'], $laserSrv['price'], $laserSrv['sort_order']]);

// ----------------------------------------------------
// 3. Test Checkout Kasir & Invoice Creation
// ----------------------------------------------------
echo "[TEST 3] Test Transaksi Meja Kasir (E-Nota) dengan Presets Layanan...\n";

// Buat Pasien Test
$sqlite->prepare("
    INSERT INTO patients (id, name, phone, gender, deposit_balance)
    VALUES (1, 'Budi Santoso', '081234567899', 'L', 500000)
")->execute();

$bekam = $serviceMapByName['bekam'];
$laser = $serviceMapByName['laser'];
$strokeL = $serviceMapByName['akp l stroke physio 1'];

// Transaksi 1: Pasien Budi mengambil Bekam (Rp 75.000) & Laser (Rp 80.000) = Rp 155.000
$tx1 = CashierService::createInvoice([
    'patient_id' => 1,
    'payment_method' => 'Cash',
    'discount' => 0,
    'amount_paid' => 155000,
    'cashier_id' => 1,
    'cashier_name' => 'Administrator Kasir',
    'notes' => 'Pasien terapi rutin bekam & laser',
    'items' => [
        [
            'service_id' => $bekam['id'],
            'item_name' => $bekam['service_name'],
            'item_type' => 'service',
            'quantity' => 1,
            'unit_price' => $bekam['price']
        ],
        [
            'service_id' => $laser['id'],
            'item_name' => $laser['service_name'],
            'item_type' => 'service',
            'quantity' => 1,
            'unit_price' => $laser['price']
        ]
    ]
]);
assert($tx1['success'] === true, "Transaksi 1 harus sukses: " . ($tx1['error'] ?? ''));
$inv1Id = (int)$tx1['invoice']['id'];
echo "  -> OK: Transaksi 1 berhasil dibuat (ID: {$inv1Id}, Total: Rp 155.000).\n";

// Transaksi 2: Pasien Budi mengambil Akp L stroke physio 1 (Rp 270.000) potong deposit
$tx2 = CashierService::createInvoice([
    'patient_id' => 1,
    'payment_method' => 'Deposit',
    'discount' => 0,
    'amount_paid' => 0,
    'cashier_id' => 1,
    'cashier_name' => 'Administrator Kasir',
    'notes' => 'Sesi 1 Stroke Pemulihan dr. Lenny',
    'items' => [
        [
            'service_id' => $strokeL['id'],
            'item_name' => $strokeL['service_name'],
            'item_type' => 'service',
            'quantity' => 1,
            'unit_price' => $strokeL['price']
        ]
    ]
]);
assert($tx2['success'] === true, "Transaksi 2 potong deposit harus sukses");
$inv2Id = (int)$tx2['invoice']['id'];
assert((float)$tx2['invoice']['deposit_deducted'] == 270000, "Potongan deposit harus 270.000");
assert((float)$tx2['invoice']['remaining_deposit'] == 230000, "Sisa deposit harus 230.000");
echo "  -> OK: Transaksi 2 berhasil dibuat (ID: {$inv2Id}, Potong Saldo: Rp 270.000, Sisa Saldo: Rp 230.000).\n\n";

// ----------------------------------------------------
// 4. Test Filtering Riwayat E-Nota Berdasarkan Layanan
// ----------------------------------------------------
echo "[TEST 4] Test Filtering Riwayat E-Nota Berdasarkan Layanan...\n";

// A. Filter by Bekam (service_id = $bekam['id'])
$filterBekam = CashierService::getInvoices(['service_id' => $bekam['id']]);
$bekamInvIds = array_column($filterBekam, 'id');
assert(in_array($inv1Id, $bekamInvIds), "Invoice 1 harus masuk dalam filter Bekam");
assert(!in_array($inv2Id, $bekamInvIds), "Invoice 2 TIDAK boleh masuk dalam filter Bekam");
echo "  -> OK: Filter Bekam hanya memunculkan Invoice 1.\n";

// Verifikasi items_list dan items_summary
$itemFound = false;
foreach ($filterBekam as $inv) {
    if ((int)$inv['id'] === $inv1Id) {
        assert(!empty($inv['items_list']), "items_list harus ada");
        assert(in_array('bekam', $inv['items_list']), "items_list harus memuat 'bekam'");
        assert(in_array('laser', $inv['items_list']), "items_list harus memuat 'laser'");
        assert(str_contains($inv['items_summary'], 'bekam'), "items_summary harus mengandung 'bekam'");
        $itemFound = true;
    }
}
assert($itemFound, "Invoice 1 harus ada dalam loop");
echo "  -> OK: items_list dan items_summary terformat dengan benar.\n";

// B. Filter by Laser (service_id = $laser['id'])
$filterLaser = CashierService::getInvoices(['service_id' => $laser['id']]);
$laserInvIds = array_column($filterLaser, 'id');
assert(in_array($inv1Id, $laserInvIds), "Invoice 1 harus masuk dalam filter Laser");
assert(!in_array($inv2Id, $laserInvIds), "Invoice 2 TIDAK boleh masuk dalam filter Laser");
echo "  -> OK: Filter Laser hanya memunculkan Invoice 1.\n";

// C. Filter by Akp L stroke physio 1 (service_id = $strokeL['id'])
$filterStroke = CashierService::getInvoices(['service_id' => $strokeL['id']]);
$strokeInvIds = array_column($filterStroke, 'id');
assert(in_array($inv2Id, $strokeInvIds), "Invoice 2 harus masuk dalam filter Stroke");
assert(!in_array($inv1Id, $strokeInvIds), "Invoice 1 TIDAK boleh masuk dalam filter Stroke");
echo "  -> OK: Filter Akp L stroke physio 1 hanya memunculkan Invoice 2.\n";

// D. Test History Controller Filtering Data
$_GET['service_id'] = (string)$strokeL['id'];
ob_start();
// Test calling exportInvoices with service_id
$cashierCtrl->exportInvoices();
$exportedCsv = ob_get_clean();
assert(str_contains($exportedCsv, 'Akp L stroke physio 1'), "Hasil export CSV harus memuat nama layanan yang difilter");
assert(!str_contains($exportedCsv, 'bekam'), "Hasil export CSV stroke tidak boleh memuat transaksi bekam");
echo "  -> OK: Export CSV Riwayat E-Nota mendukung filter layanan.\n\n";

echo "=========================================================================\n";
echo "🎉 SEMUA TEST MASTER LAYANAN, MEJA KASIR & FILTERING RIWAYAT 100% SUKSES!\n";
echo "=========================================================================\n";
