<?php
/**
 * Universal Responsive App Topbar (Laptop, Tablet, HP)
 * Shared across all authenticated roles: admin, dokter, fisio, receptionist, petugas, patient.
 */
$topbarUser = \App\Services\AuthService::user() ?? [];
$topbarRole = $topbarUser['role'] ?? ($sidebarRole ?? 'patient');
$topbarName = trim((string)($topbarUser['name'] ?? ($sidebarName ?? 'Pengguna')));
$topbarInitial = strtoupper(substr($topbarName !== '' ? $topbarName : 'U', 0, 1));
$topbarRoleLabel = $roleLabel ?? strtoupper($topbarRole);
$topbarHomeRoute = $homeRoute ?? '/';
?>
<header class="app-topbar mobile-topbar" id="appTopbar" style="position: sticky; top: 0; z-index: 100 !important; background: #ffffff;" aria-label="Topbar Navigasi">
    <div class="app-topbar-left">
        <!-- Sidebar Toggle Hamburger Button (Desktop Collapse & Mobile Drawer) -->
        <button type="button" 
                class="sidebar-toggle-btn mobile-nav-toggle" 
                id="sidebarToggleBtn" 
                onclick="toggleSidebarMenu(event)"
                aria-label="Buka atau Tutup Menu Navigasi (Sidebar)" 
                title="Buka / Tutup Sidebar (Toggle Menu)">
            <span class="sidebar-toggle-icon" id="sidebarToggleIcon">☰</span>
        </button>

        <a href="<?= \App\Config\App::baseUrl($topbarHomeRoute) ?>" class="app-topbar-brand">
            <img src="<?= \App\Config\App::asset('/images/logo.jpg') ?>" alt="Logo Klinik" class="app-topbar-logo">
            <div class="app-topbar-brand-text">
                <div class="app-topbar-title">Klinik Dr. Lenny Tandya</div>
                <div class="app-topbar-subtitle">Akupunktur &amp; Terapi Medik</div>
            </div>
        </a>
    </div>

    <div class="app-topbar-right">
        <!-- TV Antrean Quick Link -->
        <a href="<?= \App\Config\App::baseUrl('/display') ?>" target="_blank" class="app-topbar-tv-link" title="Buka Monitor TV Ruang Tunggu di Tab Baru">
            <span>📺</span>
            <span class="app-topbar-tv-text">TV Antrean</span>
        </a>

        <!-- User Role Pill -->
        <span class="app-topbar-role-badge mobile-role-pill"><?= htmlspecialchars($topbarRoleLabel) ?></span>

        <!-- User Profile Meta -->
        <?php if ($topbarRole === 'patient'): ?>
            <a href="<?= \App\Config\App::baseUrl('/patient/profile') ?>" class="app-topbar-user" style="text-decoration: none; color: inherit;" title="Lihat &amp; Edit Profil Pasien: <?= htmlspecialchars($topbarName) ?>">
                <div class="app-topbar-avatar"><?= htmlspecialchars($topbarInitial) ?></div>
                <span class="app-topbar-username"><?= htmlspecialchars($topbarName) ?></span>
            </a>
        <?php elseif ($topbarRole === 'admin'): ?>
            <div style="position: relative;" id="adminProfileWrapper">
                <button type="button" class="app-topbar-user" id="btnAdminProfileDropdown" onclick="toggleAdminProfileMenu(event)" style="background: none; border: none; cursor: pointer; text-decoration: none; color: inherit; padding: 0.25rem 0.5rem; border-radius: 8px; display: inline-flex; align-items: center; gap: 0.45rem;" title="Menu Akun: <?= htmlspecialchars($topbarName) ?>">
                    <div class="app-topbar-avatar" style="background: #7e22ce; color: white;"><?= htmlspecialchars($topbarInitial) ?></div>
                    <span class="app-topbar-username" style="font-weight: 700;"><?= htmlspecialchars($topbarName) ?></span>
                    <span style="font-size: 0.65rem; color: #64748b; margin-left: 2px;">▼</span>
                </button>
                <div id="adminProfileDropdownMenu" style="display: none; position: absolute; right: 0; top: calc(100% + 8px); background: white; border: 1px solid #e2e8f0; border-radius: 12px; box-shadow: 0 10px 25px -5px rgba(0,0,0,0.15); min-width: 220px; z-index: 9999; padding: 0.5rem 0; overflow: hidden; animation: popIn 0.15s ease;">
                    <div style="padding: 0.65rem 1rem; border-bottom: 1px solid #f1f5f9; background: #faf5ff;">
                        <div style="font-weight: 800; font-size: 0.88rem; color: #581c87;"><?= htmlspecialchars($topbarName) ?></div>
                        <div style="font-size: 0.75rem; color: #7e22ce; margin-top: 0.1rem;"><?= htmlspecialchars($topbarUser['email'] ?? 'admin@klinik.com') ?></div>
                        <span class="badge" style="background: #f3e8ff; color: #7e22ce; font-size: 0.65rem; padding: 0.15rem 0.45rem; margin-top: 0.35rem; font-weight: 800;">ADMINISTRATOR</span>
                    </div>
                    <a href="<?= \App\Config\App::baseUrl('/admin/users?action=change_password') ?>" style="display: flex; align-items: center; gap: 0.55rem; padding: 0.65rem 1rem; font-size: 0.85rem; color: #047857; text-decoration: none; font-weight: 700; background: #ecfdf5; border-bottom: 1px solid #f1f5f9;">
                        <span>🔑</span>
                        <span>Ganti Password</span>
                    </a>
                    <a href="<?= \App\Config\App::baseUrl('/admin/users') ?>" style="display: flex; align-items: center; gap: 0.55rem; padding: 0.6rem 1rem; font-size: 0.85rem; color: #0f172a; text-decoration: none; font-weight: 600;">
                        <span>👥</span>
                        <span>Kelola Semua Akun</span>
                    </a>
                    <div style="border-top: 1px solid #f1f5f9; margin-top: 0.25rem; padding-top: 0.25rem;">
                        <a href="<?= \App\Config\App::baseUrl('/logout') ?>" style="display: flex; align-items: center; gap: 0.55rem; padding: 0.6rem 1rem; font-size: 0.85rem; color: #dc2626; text-decoration: none; font-weight: 700;">
                            <span>🚪</span>
                            <span>Keluar Sistem</span>
                        </a>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="app-topbar-user" title="<?= htmlspecialchars($topbarName) ?> (<?= htmlspecialchars($topbarRoleLabel) ?>)">
                <div class="app-topbar-avatar"><?= htmlspecialchars($topbarInitial) ?></div>
                <span class="app-topbar-username"><?= htmlspecialchars($topbarName) ?></span>
            </div>
        <?php endif; ?>

        <!-- Logout Button -->
        <a href="<?= \App\Config\App::baseUrl('/logout') ?>" class="app-topbar-logout-btn" title="Keluar dari Sistem">
            <span>🚪</span>
            <span class="app-topbar-logout-text">Keluar</span>
        </a>
    </div>
</header>

<script>
function toggleAdminProfileMenu(e) {
    if (e) {
        e.preventDefault();
        e.stopPropagation();
    }
    const menu = document.getElementById('adminProfileDropdownMenu');
    if (!menu) return;
    const isShown = menu.style.display === 'block';
    menu.style.display = isShown ? 'none' : 'block';
}

document.addEventListener('click', function (e) {
    const wrapper = document.getElementById('adminProfileWrapper');
    const menu = document.getElementById('adminProfileDropdownMenu');
    if (menu && wrapper && !wrapper.contains(e.target)) {
        menu.style.display = 'none';
    }
});

function toggleSidebarMenu(e) {
    if (e) {
        e.preventDefault();
        e.stopPropagation();
        if (typeof e.stopImmediatePropagation === 'function') {
            e.stopImmediatePropagation();
        }
    }
    const appShell = document.querySelector('.app-shell');
    const appSidebar = document.getElementById('appSidebar');
    const backdrop = document.getElementById('sidebarBackdrop');
    const toggleBtn = document.getElementById('sidebarToggleBtn');

    if (!appSidebar || !appShell) return;

    if (window.innerWidth > 992) {
        // Desktop / Laptop mode: toggle .sidebar-collapsed on .app-shell
        const willCollapse = !appShell.classList.contains('sidebar-collapsed');
        appShell.classList.toggle('sidebar-collapsed', willCollapse);
        try {
            localStorage.setItem('sidebar_collapsed_desktop', willCollapse ? '1' : '0');
        } catch (err) {}
    } else {
        // Tablet / Mobile mode: toggle .open on #appSidebar and #sidebarBackdrop
        const willOpen = !appSidebar.classList.contains('open');
        appSidebar.classList.toggle('open', willOpen);
        if (backdrop) backdrop.classList.toggle('open', willOpen);
        if (toggleBtn) toggleBtn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
        document.body.style.overflow = willOpen ? 'hidden' : '';
    }
}

function closeSidebarMobile(e) {
    if (e) {
        e.preventDefault();
        e.stopPropagation();
        if (typeof e.stopImmediatePropagation === 'function') {
            e.stopImmediatePropagation();
        }
    }
    const appSidebar = document.getElementById('appSidebar');
    const backdrop = document.getElementById('sidebarBackdrop');
    const toggleBtn = document.getElementById('sidebarToggleBtn');
    if (appSidebar) appSidebar.classList.remove('open');
    if (backdrop) backdrop.classList.remove('open');
    if (toggleBtn) toggleBtn.setAttribute('aria-expanded', 'false');
    document.body.style.overflow = '';
}

// Immediate check on load to restore desktop collapse preference
(function() {
    try {
        if (window.innerWidth > 992 && localStorage.getItem('sidebar_collapsed_desktop') === '1') {
            document.querySelector('.app-shell')?.classList.add('sidebar-collapsed');
        }
    } catch(err) {}
})();
</script>
