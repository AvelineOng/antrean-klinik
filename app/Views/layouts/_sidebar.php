<?php
/**
 * Shared Left Sidebar for all authenticated roles:
 * admin, receptionist, petugas, patient.
 */
$sidebarUser = \App\Services\AuthService::user() ?? [];
$sidebarRole = $sidebarUser['role'] ?? 'patient';
$sidebarName = trim((string)($sidebarUser['name'] ?? 'Pengguna'));
$sidebarInitial = strtoupper(substr($sidebarName !== '' ? $sidebarName : 'U', 0, 1));

$roleLabels = [
    'admin'        => 'ADMIN',
    'dokter'       => 'DOKTER',
    'fisio'        => 'FISIOTERAPIS',
    'asisten'      => 'ASISTEN MEDIS',
    'receptionist' => 'RESEPSIONIS',
    'petugas'      => 'PETUGAS',
    'patient'      => 'PASIEN',
];
$roleLabel = $roleLabels[$sidebarRole] ?? strtoupper($sidebarRole);

$homeRoutes = [
    'admin'        => '/admin',
    'dokter'       => '/dokter',
    'fisio'        => '/fisio',
    'asisten'      => '/asisten',
    'receptionist' => '/receptionist',
    'petugas'      => '/receptionist',
    'patient'      => '/patient/dashboard',
];
$homeRoute = $homeRoutes[$sidebarRole] ?? '/patient/dashboard';

$menusByRole = [
    'admin' => [
        ['label' => 'Kalender Harian',      'icon' => '📅', 'path' => '/admin',                    'match' => 'exact'],
        ['label' => 'Jadwal Matriks Pasien', 'icon' => '🗓️', 'path' => '/admin/timetable',        'match' => 'contains:/admin/timetable'],
        ['label' => 'Data Pasien',          'icon' => '👥', 'path' => '/admin/patients',           'match' => 'contains:/admin/patients'],
        ['label' => 'Catatan Treatment & RM', 'icon' => '🩺', 'path' => '/admin/treatments',       'match' => 'contains:treatments'],
        ['label' => 'Meja Kasir (E-Nota)',  'icon' => '🧾', 'path' => '/admin/cashier',            'match' => 'exact:/admin/cashier'],
        ['label' => 'Riwayat E-Nota',       'icon' => '📜', 'path' => '/admin/invoices',           'match' => 'exact:/admin/invoices'],
        ['label' => 'Bayar Hutang Pasien',  'icon' => '💳', 'path' => '/admin/invoices?status=unpaid', 'match' => 'contains:status=unpaid'],
        ['label' => 'Persetujuan Batal Kasir', 'icon' => '⚠️', 'path' => '/admin/cashier/void-requests', 'match' => 'contains:void-requests'],
        ['label' => 'Master Tarif Kasir',   'icon' => '🏷️', 'path' => '/admin/services',           'match' => 'contains:/admin/services'],
        ['label' => 'Top-Up Deposit',       'icon' => '💰', 'path' => '/admin/deposit',            'match' => 'exact:/admin/deposit'],
        ['label' => 'Riwayat Deposit',      'icon' => '📋', 'path' => '/admin/deposit/history',    'match' => 'contains:deposit/history'],
        ['label' => 'Cek Antrean',          'icon' => '🔍', 'path' => '/booking/status',           'match' => 'contains:/booking/status'],
        ['label' => 'Rekam Medis (EMR)',    'icon' => '🩺', 'path' => '/admin/medical-records',   'match' => 'contains:/admin/medical-records'],
        ['label' => 'KPI Asisten Medis',    'icon' => '📊', 'path' => '/admin/kpi-asisten',        'match' => 'contains:kpi-asisten'],
        ['label' => 'Kelola Akun',          'icon' => '🔐', 'path' => '/admin/users',             'match' => 'contains:/admin/users'],
        ['label' => 'Aturan Jadwal',        'icon' => '⚙️', 'path' => '/admin/schedule-settings',  'match' => 'contains:schedule-settings'],
        ['label' => 'WhatsApp API',         'icon' => '💬', 'path' => '/admin/whatsapp-settings',  'match' => 'contains:whatsapp-settings'],
    ],
    'dokter' => [
        ['label' => 'Rekam Medik Akupunktur', 'icon' => '🩺', 'path' => '/dokter',  'match' => 'contains:/dokter'],
        ['label' => 'Catatan Treatment Semua', 'icon' => '📋', 'path' => '/receptionist/treatments', 'match' => 'contains:treatments'],
    ],
    'fisio' => [
        ['label' => 'Kontrol & RM Fisio', 'icon' => '🦴', 'path' => '/fisio',   'match' => 'contains:/fisio'],
        ['label' => 'Catatan Treatment Semua', 'icon' => '📋', 'path' => '/receptionist/treatments', 'match' => 'contains:treatments'],
    ],
    'asisten' => [
        ['label' => 'Catatan Tindakan Pasien', 'icon' => '📝', 'path' => '/asisten',         'match' => 'exact'],
        ['label' => 'Riwayat Log Saya',        'icon' => '📊', 'path' => '/asisten/history', 'match' => 'contains:history'],
    ],
    'receptionist' => [
        ['label' => 'Dashboard Antrean',    'icon' => '📊', 'path' => '/receptionist',                 'match' => 'exact'],
        ['label' => 'Meja Walk-in',         'icon' => '🪑', 'path' => '/receptionist/walkin',          'match' => 'contains:walkin'],
        ['label' => 'Jadwal Matriks Pasien', 'icon' => '🗓️', 'path' => '/receptionist/timetable',     'match' => 'contains:timetable'],
        ['label' => 'Data Pasien',          'icon' => '👥', 'path' => '/receptionist/patients',        'match' => 'contains:patients'],
        ['label' => 'Catatan Treatment & RM', 'icon' => '🩺', 'path' => '/receptionist/treatments',    'match' => 'contains:treatments'],
        ['label' => 'Meja Kasir (E-Nota)',   'icon' => '🧾', 'path' => '/receptionist/cashier',          'match' => 'exact:/receptionist/cashier'],
        ['label' => 'Riwayat E-Nota',        'icon' => '📜', 'path' => '/receptionist/invoices',         'match' => 'exact:/receptionist/invoices'],
        ['label' => 'Bayar Hutang Pasien',   'icon' => '💳', 'path' => '/receptionist/invoices?status=unpaid', 'match' => 'contains:status=unpaid'],
        ['label' => 'Top-Up Deposit',       'icon' => '💰', 'path' => '/receptionist/deposit',          'match' => 'exact:/receptionist/deposit'],
        ['label' => 'Riwayat Deposit',      'icon' => '📋', 'path' => '/receptionist/deposit/history',  'match' => 'contains:deposit/history'],
        ['label' => 'Cek Antrean',          'icon' => '🔍', 'path' => '/booking/status',               'match' => 'contains:/booking/status'],
    ],
    'petugas' => [
        ['label' => 'Dashboard Antrean',    'icon' => '📊', 'path' => '/receptionist',                 'match' => 'exact'],
        ['label' => 'Meja Walk-in',         'icon' => '🪑', 'path' => '/receptionist/walkin',          'match' => 'contains:walkin'],
        ['label' => 'Jadwal Matriks Pasien', 'icon' => '🗓️', 'path' => '/receptionist/timetable',     'match' => 'contains:timetable'],
        ['label' => 'Data Pasien',          'icon' => '👥', 'path' => '/receptionist/patients',        'match' => 'contains:patients'],
        ['label' => 'Catatan Treatment & RM', 'icon' => '🩺', 'path' => '/receptionist/treatments',    'match' => 'contains:treatments'],
        ['label' => 'Meja Kasir (E-Nota)',   'icon' => '🧾', 'path' => '/receptionist/cashier',          'match' => 'exact:/receptionist/cashier'],
        ['label' => 'Riwayat E-Nota',        'icon' => '📜', 'path' => '/receptionist/invoices',         'match' => 'exact:/receptionist/invoices'],
        ['label' => 'Bayar Hutang Pasien',   'icon' => '💳', 'path' => '/receptionist/invoices?status=unpaid', 'match' => 'contains:status=unpaid'],
        ['label' => 'Top-Up Deposit',       'icon' => '💰', 'path' => '/receptionist/deposit',          'match' => 'exact:/receptionist/deposit'],
        ['label' => 'Riwayat Deposit',      'icon' => '📋', 'path' => '/receptionist/deposit/history',  'match' => 'contains:deposit/history'],
        ['label' => 'Cek Antrean',          'icon' => '🔍', 'path' => '/booking/status',               'match' => 'contains:/booking/status'],
    ],
    'patient' => [
        ['label' => 'Beranda',            'icon' => '🏠', 'path' => '/',                  'match' => 'exact'],
        ['label' => 'Akun Pasien',        'icon' => '📊', 'path' => '/patient/dashboard', 'match' => 'exact:/patient/dashboard'],
        ['label' => 'Profil Pasien',      'icon' => '👤', 'path' => '/patient/profile',   'match' => 'contains:patient/profile'],
        ['label' => 'Mutasi Deposit',     'icon' => '💰', 'path' => '/patient/deposit',   'match' => 'contains:/patient/deposit'],
        ['label' => 'Pendaftaran Online', 'icon' => '📅', 'path' => '/booking',           'match' => 'exact'],
        ['label' => 'Cek Antrean',        'icon' => '🔍', 'path' => '/booking/status',    'match' => 'contains:/booking/status'],
    ],
];

$navItems = $menusByRole[$sidebarRole] ?? $menusByRole['patient'];
$reqPath = rtrim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/', '/') ?: '/';
?>
<div class="sidebar-backdrop" id="sidebarBackdrop" onclick="closeSidebarMobile(event)"></div>

<aside class="sidebar" id="appSidebar" aria-label="Navigasi Utama">
    <div class="sidebar-brand">
        <a href="<?= \App\Config\App::baseUrl($homeRoute) ?>" class="sidebar-brand-link">
            <img src="<?= \App\Config\App::asset('/images/logo.jpg') ?>" alt="Logo Klinik" class="sidebar-brand-logo">
            <div>
                <div class="sidebar-brand-title">Klinik Dr. Lenny Tandya</div>
                <div class="sidebar-brand-subtitle">Akupunktur &amp; Terapi</div>
            </div>
        </a>
        <button type="button" class="sidebar-close-btn mobile-only" id="sidebarCloseBtn" aria-label="Tutup Menu" title="Tutup Menu" onclick="closeSidebarMobile(event)" style="display: none;">✕</button>
    </div>

    <div class="sidebar-user">
        <div class="sidebar-user-avatar"><?= htmlspecialchars($sidebarInitial) ?></div>
        <div class="sidebar-user-meta">
            <div class="sidebar-user-name"><?= htmlspecialchars($sidebarName) ?></div>
            <span class="sidebar-user-role"><?= htmlspecialchars($roleLabel) ?></span>
        </div>
    </div>

    <div class="sidebar-section-label">Menu Utama</div>
    <nav aria-label="Menu Role" style="flex: 1; display: flex; flex-direction: column; min-height: 0;">
        <ul class="sidebar-nav" id="mainNavLinks">
            <?php foreach ($navItems as $item):
                $targetPath = rtrim(parse_url(\App\Config\App::baseUrl($item['path']), PHP_URL_PATH) ?: '/', '/') ?: '/';
                $currentQuery = $_SERVER['QUERY_STRING'] ?? '';

                if ($item['match'] === 'exact') {
                    $isActive = ($reqPath === $targetPath || $reqPath === $item['path']);
                } elseif (str_starts_with($item['match'], 'exact:')) {
                    $needle = substr($item['match'], 6);
                    $needleTarget = rtrim(parse_url(\App\Config\App::baseUrl($needle), PHP_URL_PATH) ?: '/', '/') ?: '/';
                    $isActive = ($reqPath === $needleTarget || $reqPath === $needle || str_ends_with($reqPath, $needle)) && !str_contains($currentQuery, 'status=unpaid');
                } elseif (str_contains($item['match'], 'status=unpaid')) {
                    $isActive = str_contains($currentQuery, 'status=unpaid') || str_contains($currentQuery, 'payment_status=unpaid');
                } else {
                    $needle = substr($item['match'], 9);
                    $isActive = str_contains($reqPath, $needle);
                }

                // If currently on unpaid status, don't mark regular invoices menu as active
                if (str_contains($item['path'], 'invoices') && !str_contains($item['path'], 'status=unpaid')) {
                    if (str_contains($currentQuery, 'status=unpaid') || str_contains($currentQuery, 'payment_status=unpaid')) {
                        $isActive = false;
                    }
                }

                if (str_contains($reqPath, 'void-requests') && !str_contains($item['path'], 'void-requests')) {
                    $isActive = false;
                }

                $badgeCount = 0;
                $badgeBg = '#ef4444';
                if ($sidebarRole === 'admin' && str_contains($item['path'], 'void-requests')) {
                    try {
                        $badgeCount = \App\Services\CashierService::getPendingVoidCount();
                    } catch (\Throwable $e) {}
                } elseif (str_contains($item['path'], 'status=unpaid')) {
                    try {
                        $badgeCount = \App\Services\CashierService::getUnpaidDebtCount();
                        $badgeBg = '#d97706';
                    } catch (\Throwable $e) {}
                }
            ?>
                <li>
                    <a href="<?= \App\Config\App::baseUrl($item['path']) ?>" class="nav-link <?= $isActive ? 'active' : '' ?>" style="display: flex; align-items: center; justify-content: space-between;">
                        <span style="display: inline-flex; align-items: center; gap: 0.5rem;">
                            <span><?= $item['icon'] ?></span>
                            <span><?= htmlspecialchars($item['label']) ?></span>
                        </span>
                        <?php if ($badgeCount > 0): ?>
                            <span class="badge" style="background: <?= $badgeBg ?>; color: #ffffff; font-size: 0.72rem; font-weight: 800; padding: 2px 7px; border-radius: 9999px; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.25);">
                                <?= $badgeCount ?>
                            </span>
                        <?php endif; ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </nav>

    <div class="sidebar-footer">
        <a href="<?= \App\Config\App::baseUrl('/display') ?>" target="_blank" class="nav-link" style="color: #0284c7;">
            <span>📺</span>
            <span>TV Antrean ↗</span>
        </a>
        <a href="<?= \App\Config\App::baseUrl('/logout') ?>" class="btn btn-sm btn-secondary" style="width: 100%; justify-content: center;">
            🚪 Keluar
        </a>
    </div>
</aside>

