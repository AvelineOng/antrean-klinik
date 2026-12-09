<?php
/**
 * Test: WhatsApp Handover in Admin & Cek Antrean Sidebar Persistence
 */
require_once __DIR__ . '/../app/Config/App.php';
require_once __DIR__ . '/../app/Config/Database.php';
require_once __DIR__ . '/../app/Models/Setting.php';
require_once __DIR__ . '/../app/Services/AuthService.php';
require_once __DIR__ . '/../app/Services/SingleTherapistSchedulingService.php';

use App\Config\App;
use App\Config\Database;
use App\Services\AuthService;

$sqlite = new PDO('sqlite::memory:', null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

$sqlite->exec("
    CREATE TABLE users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT,
        email TEXT,
        password TEXT,
        role TEXT
    );
    CREATE TABLE treatment_rooms (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        room_name TEXT,
        room_code TEXT,
        capacity INTEGER DEFAULT 1,
        is_active INTEGER DEFAULT 1
    );
    CREATE TABLE queue_settings (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        `key` TEXT UNIQUE,
        value TEXT
    );
    CREATE TABLE appointments (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        patient_id INTEGER,
        therapist_id INTEGER,
        room_id INTEGER,
        appointment_date TEXT,
        start_time TEXT,
        end_time TEXT,
        appointment_status TEXT,
        registration_source TEXT
    );
    CREATE TABLE whatsapp_conversations (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        phone_number TEXT UNIQUE,
        current_state TEXT,
        state_data TEXT,
        is_bot_active INTEGER DEFAULT 1,
        last_interaction_at TEXT DEFAULT CURRENT_TIMESTAMP,
        created_at TEXT DEFAULT CURRENT_TIMESTAMP,
        updated_at TEXT DEFAULT CURRENT_TIMESTAMP
    );
    CREATE TABLE whatsapp_messages (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        conversation_id INTEGER,
        phone_number TEXT,
        direction TEXT,
        message_type TEXT,
        message_body TEXT,
        status TEXT,
        meta_message_id TEXT,
        payload TEXT,
        created_at TEXT DEFAULT CURRENT_TIMESTAMP
    );
");

Database::setConnection($sqlite, 'sqlite');

echo "=== TEST: CEK ANTREAN SIDEBAR & ADMIN WHATSAPP HANDOVER ===\n\n";

// -------------------------------------------------------------
// CASE 1: Logged-in receptionist visiting /booking/status
// Must keep 'admin' layout with active sidebar
// -------------------------------------------------------------
echo "[CASE 1] Receptionist clicks 'Cek Antrean' in sidebar -> Must keep 'admin' layout & sidebar\n";
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}
$_SESSION['user'] = [
    'id' => 4,
    'name' => 'Rina Wijaya (Resepsionis)',
    'role' => 'receptionist',
    'email' => 'resepsionis@klinik.com'
];
$_SERVER['REQUEST_URI'] = '/booking/status';

ob_start();
App::view('booking/status', [
    'code' => '',
    'results' => []
], 'main');
$htmlLogged = ob_get_clean();

assert(str_contains($htmlLogged, 'appSidebar'), 'Must include sidebar element for logged in receptionist!');
assert(str_contains($htmlLogged, 'RESEPSIONIS'), 'Must show receptionist role label in sidebar/topbar!');
assert(str_contains($htmlLogged, 'Cek Status Pendaftaran & Antrean'), 'Must render booking status content!');
assert(str_contains($htmlLogged, 'Dashboard Antrean'), 'Must have Dashboard Antrean in sidebar!');
echo "  -> OK: Logged-in receptionist retains full sidebar and app shell on /booking/status!\n\n";

// -------------------------------------------------------------
// CASE 2: Guest / Anonymous user visiting /booking/status
// Must use 'main' public layout (NO sidebar)
// -------------------------------------------------------------
echo "[CASE 2] Guest / Unauthenticated visitor visiting /booking/status -> Must use clean public layout\n";
unset($_SESSION['user']);
$_SERVER['REQUEST_URI'] = '/booking/status';

ob_start();
App::view('booking/status', [
    'code' => '',
    'results' => []
], 'main');
$htmlGuest = ob_get_clean();

assert(!str_contains($htmlGuest, 'appSidebar'), 'Public visitor must NOT see sidebar!');
assert(str_contains($htmlGuest, 'Cek Status Pendaftaran & Antrean'), 'Must render booking status content for public!');
echo "  -> OK: Public visitor gets clean public layout without internal staff sidebar!\n\n";

// -------------------------------------------------------------
// CASE 3: WhatsApp Handover Panel Partial Rendering
// -------------------------------------------------------------
echo "[CASE 3] WhatsApp Handover Panel renders with conversations list and action buttons\n";
$waConversations = [
    [
        'id' => 1,
        'phone_number' => '6285825110090',
        'current_state' => 'SELECT_TIME',
        'state_data' => json_encode(['handover_reason' => 'user_request', 'wa_profile_name' => 'Budi']),
        'is_bot_active' => 0,
        'last_message' => 'Tolong dibantu pendaftaran saya'
    ],
    [
        'id' => 2,
        'phone_number' => '6281234567890',
        'current_state' => 'MAIN_MENU',
        'state_data' => '{}',
        'is_bot_active' => 1,
        'last_message' => 'Halo dokter'
    ]
];

ob_start();
require __DIR__ . '/../app/Views/partials/whatsapp_handover_panel.php';
$htmlHandover = ob_get_clean();

assert(str_contains($htmlHandover, 'Pengalihan Percakapan WhatsApp (Human Handover)'), 'Must contain header');
assert(str_contains($htmlHandover, '6285825110090'), 'Must contain phone number 1');
assert(str_contains($htmlHandover, 'Petugas Mengambil Alih'), 'Must show takeover badge');
assert(str_contains($htmlHandover, 'Kembalikan ke Bot'), 'Must show restore bot button');
assert(str_contains($htmlHandover, 'Ambil Alih'), 'Must show take over button');
assert(str_contains($htmlHandover, '1 Butuh Respon Staf'), 'Must count 1 active handover request');
echo "  -> OK: Handover panel rendered properly with conversation badges and action buttons!\n\n";

// -------------------------------------------------------------
// CASE 4: Admin Sidebar includes 'Cek Antrean'
// -------------------------------------------------------------
echo "[CASE 4] Admin Sidebar includes 'Cek Antrean' menu item\n";
$_SESSION['user'] = [
    'id' => 1,
    'name' => 'Administrator Klinik',
    'role' => 'admin',
    'email' => 'admin@klinik.com'
];
$_SERVER['REQUEST_URI'] = '/admin';

ob_start();
require __DIR__ . '/../app/Views/layouts/_sidebar.php';
$htmlAdminSidebar = ob_get_clean();

assert(str_contains($htmlAdminSidebar, '/booking/status'), 'Admin sidebar must contain link to /booking/status');
assert(str_contains($htmlAdminSidebar, 'Cek Antrean'), 'Admin sidebar must contain label Cek Antrean');
echo "  -> OK: Admin sidebar successfully has 'Cek Antrean' navigation item!\n\n";

echo "ALL TESTS PASSED 100% SUCCESSFULLY!\n";
