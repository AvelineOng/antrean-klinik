<?php
require_once __DIR__ . '/../public/index.php';

use App\Controllers\AdminController;
use App\Models\User;

echo "=== TEST: WHATSAPP SETTINGS LOCK & EDIT BUTTON FEATURE ===\n\n";

// 1. Check file content directly
$viewFile = __DIR__ . '/../app/Views/admin/whatsapp_settings.php';
$html = file_get_contents($viewFile);

assert(str_contains($html, 'id="formWhatsAppSettings"'), "Must have form id 'formWhatsAppSettings'");
assert(str_contains($html, 'statusBadgeLock'), "Must have status badge lock");
assert(str_contains($html, 'Terkunci (Mode Lihat)'), "Must display locked status");
assert(str_contains($html, 'btn-unlock-action'), "Must have unlock action buttons");
assert(str_contains($html, 'Buka Kunci & Edit Pengaturan'), "Must have unlock button label");
assert(str_contains($html, 'footerLockedActions'), "Must have locked footer container");
assert(str_contains($html, 'footerUnlockedActions'), "Must have unlocked footer container with save & cancel");
assert(str_contains($html, 'wa-input-locked'), "Must have wa-input-locked class on inputs");
assert(str_contains($html, 'wa-input-unlocked'), "Must have wa-input-unlocked css class");
assert(str_contains($html, 'btnCancelEdit'), "Must have cancel button to re-lock");
assert(str_contains($html, 'noticeLocked'), "Must have locked banner alert");
assert(str_contains($html, 'noticeUnlocked'), "Must have unlocked banner alert");

echo "  -> [PASSED] View markup contains all security locking and unlock button components!\n";

// 2. Simulate GET /admin/whatsapp_settings
$_SESSION['user_id'] = 1;
$_SESSION['user_role'] = 'admin';
$_SESSION['user_name'] = 'Administrator Klinik';

ob_start();
$controller = new AdminController();
$controller->whatsappSettings();
$rendered = ob_get_clean();

assert(str_contains($rendered, 'Buka Kunci &amp; Edit Pengaturan') || str_contains($rendered, 'Buka Kunci & Edit Pengaturan'), "Rendered output must have Unlock button");
assert(str_contains($rendered, 'Terkunci (Mode Lihat)'), "Rendered output must show locked status");
assert(str_contains($rendered, 'wa-input-locked'), "Rendered output must have locked classes");

echo "  -> [PASSED] Rendered page displays locked form with unlock button for admin!\n\n";
echo "🎉 ALL WHATSAPP SETTINGS LOCK FEATURE TESTS PASSED 100%!\n";

