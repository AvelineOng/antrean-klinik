<style>
/* Stats Grid Compact & Responsive */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    gap: 0.75rem;
    margin-bottom: 1rem;
}
@media (max-width: 1200px) {
    .stats-grid { grid-template-columns: repeat(3, 1fr); }
}
@media (max-width: 768px) {
    .stats-grid { grid-template-columns: repeat(2, 1fr); }
}
@media (max-width: 480px) {
    .stats-grid { grid-template-columns: 1fr; }
}

.stat-card {
    background: #ffffff;
    border: 1px solid var(--border);
    border-radius: var(--radius-md);
    padding: 0.75rem 1rem;
    display: flex;
    align-items: center;
    gap: 0.75rem;
    box-shadow: 0 1px 2px rgba(0,0,0,0.03);
}
.stat-icon {
    width: 2.5rem;
    height: 2.5rem;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.25rem;
    flex-shrink: 0;
}
.stat-value {
    font-size: 1.35rem;
    font-weight: 900;
    color: #0f172a;
    line-height: 1.1;
}
.stat-label {
    font-size: 0.74rem;
    color: #64748b;
    font-weight: 600;
    margin-top: 0.15rem;
}

/* User Table Compact Styling */
.user-table th {
    padding: 0.65rem 0.85rem;
    font-size: 0.82rem;
    letter-spacing: 0.02em;
    white-space: nowrap;
    background: #f8fafc;
}
.user-table td {
    padding: 0.6rem 0.85rem;
    vertical-align: middle;
    font-size: 0.86rem;
}
.user-table tr:hover td {
    background-color: #f8fafc;
}
</style>

<div style="margin-top: 0.75rem;">
    <!-- Inline Flash Alerts -->
    <?php if (\App\Config\App::hasFlash('success')): ?>
        <div style="background: #f0fdf4; border: 1.5px solid #86efac; color: #166534; padding: 0.85rem 1.25rem; border-radius: 10px; margin-bottom: 1rem; display: flex; align-items: center; gap: 0.75rem; font-weight: 700; box-shadow: 0 2px 6px rgba(5,150,105,0.08);">
            <span style="font-size: 1.3rem;">✅</span>
            <div style="flex: 1;"><?= htmlspecialchars(\App\Config\App::getFlash('success')) ?></div>
        </div>
    <?php endif; ?>
    <?php if (\App\Config\App::hasFlash('error')): ?>
        <div style="background: #fef2f2; border: 1.5px solid #fca5a5; color: #991b1b; padding: 0.85rem 1.25rem; border-radius: 10px; margin-bottom: 1rem; display: flex; align-items: center; gap: 0.75rem; font-weight: 700; box-shadow: 0 2px 6px rgba(220,38,38,0.08);">
            <span style="font-size: 1.3rem;">⚠️</span>
            <div style="flex: 1;"><?= htmlspecialchars(\App\Config\App::getFlash('error')) ?></div>
        </div>
    <?php endif; ?>

    <!-- Page Header -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; flex-wrap: wrap; gap: 0.75rem;">
        <div>
            <h1 style="font-size: 1.4rem; font-weight: 900; color: #0f172a; margin: 0; display: flex; align-items: center; gap: 0.5rem;">
                🔐 Kelola Akun &amp; Hak Akses Pengguna
            </h1>
            <p style="font-size: 0.84rem; color: #64748b; margin-top: 0.2rem;">
                Manajemen akun pengguna klinik: Administrator, Dokter Spesialis, Fisioterapis, Asisten Medis, Resepsionis, dan Pasien.
            </p>
        </div>
        <div style="display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap;">
            <button type="button" class="btn btn-sm btn-primary" id="btnOpenChangeAdminPass" style="display: inline-flex; align-items: center; gap: 0.45rem; font-weight: 800; background: #059669; border-color: #059669; box-shadow: 0 2px 4px rgba(5,150,105,0.25);">
                🔑 Ganti Password
            </button>
            <button type="button" class="btn btn-sm btn-outline-secondary" id="btnOpenAddUserModal" style="display: inline-flex; align-items: center; gap: 0.4rem; font-weight: 700; border-color: #cbd5e1;">
                ➕ Tambah Akun Baru
            </button>
        </div>
    </div>

    <!-- Stats Summary Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon" style="background: #f1f5f9; color: #334155;">👥</div>
            <div>
                <div class="stat-value"><?= number_format($stats['total'] ?? 0) ?></div>
                <div class="stat-label">Total Semua Akun</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background: #ecfdf5; color: #059669;">🟢</div>
            <div>
                <div class="stat-value" style="color: #059669;"><?= number_format($stats['active_count'] ?? $stats['total']) ?></div>
                <div class="stat-label">Akun Aktif</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background: #fef2f2; color: #dc2626;">🔴</div>
            <div>
                <div class="stat-value" style="color: #dc2626;"><?= number_format($stats['deleted_count'] ?? 0) ?></div>
                <div class="stat-label">Akun Nonaktif (Soft Delete)</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background: #ecfdf5; color: #059669;">🩺</div>
            <div>
                <div class="stat-value"><?= number_format(($stats['doctor_count'] ?? 0) + ($stats['physio_count'] ?? 0) + ($stats['assistant_count'] ?? 0)) ?></div>
                <div class="stat-label">Dokter, Fisio &amp; Asisten</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background: #e0f2fe; color: #0284c7;">👤</div>
            <div>
                <div class="stat-value"><?= number_format($stats['patient_count'] ?? 0) ?></div>
                <div class="stat-label">Akun Pasien</div>
            </div>
        </div>
    </div>

    <!-- Filter & Search Card -->
    <div class="card" style="margin-bottom: 1rem;">
        <div class="card-body" style="padding: 0.75rem 1rem;">
            <form action="<?= \App\Config\App::baseUrl('/admin/users') ?>" method="GET" style="display: flex; gap: 0.65rem; align-items: center; flex-wrap: wrap;">
                <div style="flex: 1; min-width: 220px;">
                    <input type="text" name="q" class="form-control" style="padding: 0.5rem 0.75rem; font-size: 0.88rem;" placeholder="Cari nama pengguna, email, atau nomor HP..." value="<?= htmlspecialchars($search) ?>">
                </div>
                <div style="width: 180px;">
                    <select name="role" class="form-control" style="padding: 0.5rem 0.75rem; font-size: 0.88rem;">
                        <option value="">Semua Peran / Hak Akses</option>
                        <option value="admin" <?= $roleFilter === 'admin' ? 'selected' : '' ?>>🛡️ Administrator</option>
                        <option value="dokter" <?= $roleFilter === 'dokter' ? 'selected' : '' ?>>🩺 Dokter Spesialis</option>
                        <option value="fisio" <?= $roleFilter === 'fisio' ? 'selected' : '' ?>>🦴 Fisioterapis</option>
                        <option value="asisten" <?= $roleFilter === 'asisten' ? 'selected' : '' ?>>🩺 Asisten Medis</option>
                        <option value="receptionist" <?= $roleFilter === 'receptionist' ? 'selected' : '' ?>>🪑 Resepsionis / Staf</option>
                        <option value="patient" <?= $roleFilter === 'patient' ? 'selected' : '' ?>>👤 Pasien / Member</option>
                    </select>
                </div>
                <div style="width: 180px;">
                    <select name="status" class="form-control" style="padding: 0.5rem 0.75rem; font-size: 0.88rem;">
                        <option value="active" <?= ($statusFilter ?? 'active') === 'active' ? 'selected' : '' ?>>🟢 Akun Aktif</option>
                        <option value="deleted" <?= ($statusFilter ?? '') === 'deleted' ? 'selected' : '' ?>>🔴 Akun Nonaktif (Soft Deleted)</option>
                        <option value="all" <?= ($statusFilter ?? '') === 'all' ? 'selected' : '' ?>>Semua Status</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-secondary" style="padding: 0.5rem 0.95rem; font-size: 0.88rem;">🔍 Filter</button>
                <?php if ($search !== '' || $roleFilter !== '' || ($statusFilter ?? 'active') !== 'active'): ?>
                    <a href="<?= \App\Config\App::baseUrl('/admin/users') ?>" class="btn btn-outline" style="border: 1px solid #cbd5e1; padding: 0.5rem 0.85rem; font-size: 0.88rem;">Reset</a>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <!-- Users Table Card -->
    <div class="card">
        <div class="card-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem; padding: 0.85rem 1.25rem;">
            <h2 style="font-size: 1.05rem; font-weight: 800; color: #0f172a; margin: 0;">
                📋 Daftar Akun Pengguna (<?= count($users) ?>)
            </h2>
            <span style="font-size: 0.78rem; color: #64748b;">
                Kelola hak akses dan kredensial login akun
            </span>
        </div>
        <div class="card-body" style="padding: 0; overflow-x: auto;">
            <table class="table user-table" style="width: 100%; min-width: 1050px; margin-bottom: 0;">
                <thead>
                    <tr>
                        <th style="width: 45px; text-align: center;">No</th>
                        <th style="min-width: 250px;">Pengguna &amp; Kontak</th>
                        <th style="min-width: 140px; text-align: center;">Peran / Hak Akses</th>
                        <th style="min-width: 170px;">Profil Terkait</th>
                        <th style="width: 105px; text-align: center;">Status</th>
                        <th style="width: 135px; white-space: nowrap;">Dibuat Pada</th>
                        <th style="text-align: right; width: 230px; min-width: 230px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($users)): ?>
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 3rem; color: #64748b;">
                                <div style="font-size: 2rem; margin-bottom: 0.5rem;">🔍</div>
                                <div style="font-weight: 700;">Tidak ada akun yang sesuai kriteria pencarian.</div>
                                <div style="font-size: 0.85rem; margin-top: 0.25rem;">Coba ubah kata kunci pencarian atau tambahkan akun baru.</div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($users as $idx => $u):
                            $initial = strtoupper(substr(trim($u['name']), 0, 1) ?: 'U');
                            $isSelf = ((int)$u['id'] === (int)($currentUser['id'] ?? 0));
                            $isDeleted = !empty($u['deleted_at']);
                            
                            // Role Badge Styling
                            $roleMeta = [
                                'admin' => ['label' => '🛡️ Administrator', 'bg' => '#f3e8ff', 'color' => '#7e22ce', 'border' => '#e9d5ff'],
                                'dokter' => ['label' => '🩺 Dokter Spesialis', 'bg' => '#ecfdf5', 'color' => '#047857', 'border' => '#a7f3d0'],
                                'fisio' => ['label' => '🦴 Fisioterapis', 'bg' => '#e0f2fe', 'color' => '#0369a1', 'border' => '#bae6fd'],
                                'asisten' => ['label' => '🩺 Asisten Medis', 'bg' => '#ecfeff', 'color' => '#0e7490', 'border' => '#a5f3fc'],
                                'receptionist' => ['label' => '🪑 Resepsionis', 'bg' => '#fef3c7', 'color' => '#b45309', 'border' => '#fde68a'],
                                'petugas' => ['label' => '📋 Petugas Staf', 'bg' => '#fef3c7', 'color' => '#b45309', 'border' => '#fde68a'],
                                'patient' => ['label' => '👤 Pasien', 'bg' => '#f1f5f9', 'color' => '#334155', 'border' => '#e2e8f0'],
                            ];
                            $rm = $roleMeta[$u['role']] ?? ['label' => strtoupper($u['role']), 'bg' => '#f1f5f9', 'color' => '#334155', 'border' => '#e2e8f0'];
                        ?>
                            <tr style="<?= $isDeleted ? 'background-color: #fef2f2; opacity: 0.85;' : '' ?>">
                                <td style="text-align: center; color: #94a3b8; font-weight: 700; font-size: 0.85rem;">
                                    <?= $idx + 1 ?>
                                </td>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 0.65rem;">
                                        <div style="width: 2.2rem; height: 2.2rem; border-radius: 50%; background: <?= $isDeleted ? '#94a3b8' : ($u['role'] === 'admin' ? '#7e22ce' : ($u['role'] === 'dokter' ? '#059669' : ($u['role'] === 'fisio' ? '#0284c7' : ($u['role'] === 'asisten' ? '#0891b2' : '#64748b')))) ?>; color: white; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 0.88rem; flex-shrink: 0;">
                                            <?= htmlspecialchars($initial) ?>
                                        </div>
                                        <div style="min-width: 0;">
                                            <div style="display: flex; align-items: center; gap: 0.4rem; flex-wrap: nowrap;">
                                                <strong style="color: <?= $isDeleted ? '#64748b' : '#0f172a' ?>; font-size: 0.92rem; white-space: nowrap; <?= $isDeleted ? 'text-decoration: line-through;' : '' ?>">
                                                    <?= htmlspecialchars($u['name']) ?>
                                                </strong>
                                                <?php if ($isSelf): ?>
                                                    <span class="badge" style="background: #fef08a; color: #854d0e; font-size: 0.62rem; padding: 0.1rem 0.35rem; font-weight: 800; border: 1px solid #fde047;">(Anda)</span>
                                                <?php endif; ?>
                                                <?php if ($u['role'] === 'admin'): ?>
                                                    <span class="badge" style="background: #f1f5f9; color: #475569; font-size: 0.62rem; padding: 0.1rem 0.35rem; font-weight: 800; border: 1px solid #cbd5e1;" title="Akun Administrator dipatenkan sistem">🔒 Paten</span>
                                                <?php endif; ?>
                                            </div>
                                            <div style="font-size: 0.78rem; color: #475569; margin-top: 0.15rem; display: flex; align-items: center; gap: 0.5rem; flex-wrap: nowrap;">
                                                <span style="color: #0284c7;">✉️ <?= htmlspecialchars($u['email']) ?></span>
                                                <?php if (!empty($u['phone'])): ?>
                                                    <span style="color: #cbd5e1;">•</span>
                                                    <span>📱 <?= htmlspecialchars($u['phone']) ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td style="text-align: center; white-space: nowrap;">
                                    <span class="badge" style="background: <?= $rm['bg'] ?>; color: <?= $rm['color'] ?>; border: 1px solid <?= $rm['border'] ?>; font-size: 0.72rem; padding: 0.25rem 0.55rem; font-weight: 800;">
                                        <?= $rm['label'] ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($u['role'] === 'patient' && !empty($u['patient_id'])): ?>
                                        <div style="font-size: 0.82rem; color: #0f172a; font-weight: 700; white-space: nowrap;">
                                            🏥 <?= htmlspecialchars($u['patient_name'] ?? $u['name']) ?>
                                        </div>
                                        <div style="font-size: 0.75rem; color: #059669; font-weight: 700; margin-top: 0.15rem; white-space: nowrap;">
                                            💰 Saldo: Rp <?= number_format((float)($u['deposit_balance'] ?? 0), 0, ',', '.') ?>
                                        </div>
                                    <?php elseif ($u['role'] === 'patient'): ?>
                                        <span style="font-size: 0.76rem; color: #94a3b8; font-style: italic;">Belum ditautkan ke pasien</span>
                                    <?php else: ?>
                                        <span class="badge" style="background: #f8fafc; color: #64748b; border: 1px solid #e2e8f0; font-size: 0.7rem; font-weight: 700;">
                                            Staf Internal Klinik
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align: center; white-space: nowrap;">
                                    <?php if ($isDeleted): ?>
                                        <span class="badge" style="background: #fee2e2; color: #dc2626; border: 1px solid #fecaca; font-size: 0.7rem; padding: 0.2rem 0.55rem; font-weight: 800;" title="Dinonaktifkan pada <?= date('d/m/Y H:i', strtotime($u['deleted_at'])) ?>">
                                            🔴 Nonaktif
                                        </span>
                                    <?php else: ?>
                                        <span class="badge" style="background: #ecfdf5; color: #059669; border: 1px solid #a7f3d0; font-size: 0.7rem; padding: 0.2rem 0.55rem; font-weight: 800;">
                                            🟢 Aktif
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td style="white-space: nowrap; font-size: 0.78rem; color: #64748b;">
                                    <?= !empty($u['created_at']) ? date('d/m/Y H:i', strtotime($u['created_at'])) : '-' ?>
                                </td>
                                <td style="text-align: right; white-space: nowrap;">
                                    <div style="display: inline-flex; gap: 0.3rem; justify-content: flex-end; align-items: center; white-space: nowrap;">
                                        <?php if ($isDeleted): ?>
                                            <!-- Tombol Pulihkan (Restore Soft-Deleted User) -->
                                            <button type="button" 
                                                    class="btn btn-sm btn-trigger-restore"
                                                    style="padding: 0.3rem 0.65rem; font-size: 0.76rem; font-weight: 800; border-radius: 6px; white-space: nowrap; background: #ecfdf5; border: 1px solid #a7f3d0; color: #059669;"
                                                    data-id="<?= $u['id'] ?>"
                                                    data-name="<?= htmlspecialchars($u['name'], ENT_QUOTES) ?>"
                                                    data-email="<?= htmlspecialchars($u['email'], ENT_QUOTES) ?>"
                                                    title="Pulihkan &amp; Aktifkan Kembali Akun Ini">
                                                ♻️ Pulihkan
                                            </button>
                                        <?php else: ?>
                                            <!-- Edit User Trigger -->
                                            <button type="button" 
                                                    class="btn btn-sm btn-secondary btn-edit-user"
                                                    style="padding: 0.3rem 0.55rem; font-size: 0.76rem; font-weight: 700; border-radius: 6px; white-space: nowrap;"
                                                    data-user='<?= htmlspecialchars(json_encode($u), ENT_QUOTES, 'UTF-8') ?>'
                                                    title="Edit Data Akun">
                                                ✏️ Edit
                                            </button>

                                            <!-- Reset / Ganti Password Trigger -->
                                            <?php if ($isSelf): ?>
                                                <button type="button" 
                                                        class="btn btn-sm btn-reset-password"
                                                        style="padding: 0.3rem 0.55rem; font-size: 0.76rem; font-weight: 800; border-radius: 6px; white-space: nowrap; background: #ecfdf5; border: 1.5px solid #059669; color: #047857;"
                                                        data-id="<?= $u['id'] ?>"
                                                        data-name="<?= htmlspecialchars($u['name'], ENT_QUOTES) ?>"
                                                        data-email="<?= htmlspecialchars($u['email'], ENT_QUOTES) ?>"
                                                        data-is-self="1"
                                                        title="Ganti Kata Sandi Akun Administrator Anda">
                                                    🔑 Sandi
                                                </button>
                                            <?php else: ?>
                                                <button type="button" 
                                                        class="btn btn-sm btn-outline-success btn-reset-password"
                                                        style="padding: 0.3rem 0.55rem; font-size: 0.76rem; font-weight: 700; border-radius: 6px; white-space: nowrap;"
                                                        data-id="<?= $u['id'] ?>"
                                                        data-name="<?= htmlspecialchars($u['name'], ENT_QUOTES) ?>"
                                                        data-email="<?= htmlspecialchars($u['email'], ENT_QUOTES) ?>"
                                                        data-is-self="0"
                                                        title="Reset Kata Sandi Akun">
                                                    🔑 Sandi
                                                </button>
                                            <?php endif; ?>

                                            <!-- Soft Delete Trigger (Buka Pop Up Cantik) -->
                                            <?php if ($u['role'] === 'admin' || $isSelf): ?>
                                                <button type="button" class="btn btn-sm btn-secondary" style="padding: 0.3rem 0.45rem; font-size: 0.76rem; opacity: 0.4; cursor: not-allowed;" title="Akun Administrator dipatenkan oleh sistem dan tidak dapat dinonaktifkan">
                                                    🔒
                                                </button>
                                            <?php else: ?>
                                                <button type="button" 
                                                        class="btn btn-sm btn-trigger-delete" 
                                                        style="padding: 0.3rem 0.5rem; font-size: 0.76rem; border-radius: 6px; line-height: 1; background: #fee2e2; border: 1px solid #fecaca; color: #dc2626; cursor: pointer;"
                                                        data-id="<?= $u['id'] ?>"
                                                        data-name="<?= htmlspecialchars($u['name'], ENT_QUOTES) ?>"
                                                        data-email="<?= htmlspecialchars($u['email'], ENT_QUOTES) ?>"
                                                        data-role="<?= htmlspecialchars($rm['label'], ENT_QUOTES) ?>"
                                                        title="Nonaktifkan / Hapus Akun (Soft Delete)">
                                                    🗑️
                                                </button>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Tambah / Edit Pengguna (Scrollable Body & Sticky Footer) -->
<div class="modal" id="userModal" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(2px); z-index: 1050; align-items: center; justify-content: center; padding: 1.25rem 1rem; overflow-y: auto;">
    <div style="background: white; border-radius: 16px; max-width: 540px; width: 100%; max-height: calc(100vh - 2.5rem); display: flex; flex-direction: column; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25); overflow: hidden; animation: popIn 0.2s cubic-bezier(0.16, 1, 0.3, 1); margin: auto; border: 1px solid rgba(0,0,0,0.08);">
        <div style="padding: 1.15rem 1.5rem; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; background: #f8fafc; flex-shrink: 0;">
            <h3 id="userModalTitle" style="margin: 0; font-size: 1.15rem; font-weight: 800; color: #0f172a;">
                ➕ Tambah Akun Baru
            </h3>
            <button type="button" id="btnCloseUserModal" style="background: none; border: none; font-size: 1.35rem; color: #64748b; cursor: pointer; line-height: 1; padding: 0.25rem;">✕</button>
        </div>

        <form action="<?= \App\Config\App::baseUrl('/admin/users/save') ?>" method="POST" id="userForm" style="display: flex; flex-direction: column; flex: 1; min-height: 0; margin: 0; overflow: hidden;">
            <input type="hidden" name="user_id" id="inpUserId" value="0">

            <div style="padding: 1.25rem 1.5rem; overflow-y: auto; flex: 1; -webkit-overflow-scrolling: touch;">
                <div style="display: flex; flex-direction: column; gap: 1rem;">
                    <div>
                        <label class="form-label" style="font-weight: 700; font-size: 0.85rem;">Nama Lengkap Pengguna *</label>
                        <input type="text" name="name" id="inpUserName" class="form-control" placeholder="Contoh: dr. Lenny Tandya / Siti Rahma" required>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                        <div>
                            <label class="form-label" style="font-weight: 700; font-size: 0.85rem;">Email Login / Username *</label>
                            <input type="text" name="email" id="inpUserEmail" class="form-control" placeholder="user@klinik.com atau username" required>
                        </div>
                        <div>
                            <label class="form-label" style="font-weight: 700; font-size: 0.85rem;">Nomor WhatsApp / HP</label>
                            <input type="text" name="phone" id="inpUserPhone" class="form-control" placeholder="Contoh: 081234567890">
                        </div>
                    </div>

                    <div>
                        <label class="form-label" style="font-weight: 700; font-size: 0.85rem;">Peran / Hak Akses Akun *</label>
                        <select name="role" id="inpUserRole" class="form-control" required>
                            <option value="admin">🛡️ Administrator (Akses Penuh Seluruh Sistem)</option>
                            <option value="dokter">🩺 Dokter Spesialis (Rekam Medik Akupunktur &amp; EMR)</option>
                            <option value="fisio">🦴 Fisioterapis (Kontrol &amp; Rekam Medik Fisio)</option>
                            <option value="asisten">🩺 Asisten Medis (Triage, Tensi &amp; Kesiapan Alat)</option>
                            <option value="receptionist">🪑 Resepsionis (Meja Walk-in, Pendaftaran, Meja Kasir)</option>
                            <option value="petugas">📋 Petugas Staf</option>
                            <option value="patient" selected>👤 Pasien / Member Klinik (Dashboard Pasien)</option>
                        </select>
                    </div>

                    <div id="passwordFieldGroup">
                        <label class="form-label" style="font-weight: 700; font-size: 0.85rem;">
                            Kata Sandi / Password
                            <span id="passwordHelpText" style="font-weight: normal; color: #64748b; font-size: 0.75rem;">(Kosongkan jika default: klinik123)</span>
                        </label>
                        <input type="password" name="password" id="inpUserPassword" class="form-control" placeholder="Masukkan kata sandi...">
                        <small id="passwordEditNote" style="color: #64748b; font-size: 0.72rem; display: none;">Biarkan kosong jika tidak ingin mengubah password akun ini.</small>
                    </div>
                </div>
            </div>

            <div style="display: flex; justify-content: flex-end; align-items: center; gap: 0.65rem; border-top: 1px solid #e2e8f0; padding: 0.85rem 1.5rem; background: #f8fafc; flex-shrink: 0;">
                <button type="button" class="btn btn-secondary" id="btnCancelUserModal" style="font-weight: 700; padding: 0.55rem 1.25rem;">Batal</button>
                <button type="submit" class="btn btn-primary" id="btnSubmitUserModal" style="font-weight: 800; padding: 0.55rem 1.5rem; box-shadow: 0 4px 10px rgba(5,150,105,0.25);">💾 Simpan Akun</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Quick Reset / Ganti Password (Z-Index Tinggi & Responsif) -->
<div class="modal" id="resetPasswordModal" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.65); backdrop-filter: blur(4px); z-index: 9999; align-items: center; justify-content: center; padding: 1.25rem 1rem; overflow-y: auto;">
    <div style="background: white; border-radius: 16px; max-width: 480px; width: 100%; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25); overflow: hidden; animation: popIn 0.2s ease; border: 1px solid rgba(0,0,0,0.08); margin: auto;">
        <div style="padding: 1.15rem 1.5rem; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; background: #ecfdf5;">
            <div>
                <h3 id="resetModalTitle" style="margin: 0; font-size: 1.15rem; font-weight: 800; color: #065f46;">
                    🔑 Ganti Kata Sandi
                </h3>
                <div id="resetModalSubtitle" style="font-size: 0.8rem; color: #047857;">Atur kata sandi login pengguna</div>
            </div>
            <button type="button" id="btnCloseResetModal" style="background: none; border: none; font-size: 1.35rem; color: #64748b; cursor: pointer; padding: 0.2rem; line-height: 1;">✕</button>
        </div>

        <form action="<?= \App\Config\App::baseUrl('/admin/users/reset-password') ?>" method="POST" id="resetPassForm" style="padding: 1.5rem; margin: 0;">
            <input type="hidden" name="id" id="resetUserId" value="0">

            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.85rem 1rem; margin-bottom: 1.25rem;">
                <div style="font-size: 0.76rem; color: #64748b; font-weight: 600;">Akun Terpilih:</div>
                <div style="font-weight: 800; font-size: 1rem; color: #0f172a; margin-top: 0.15rem;" id="resetUserName">-</div>
                <div style="font-size: 0.82rem; color: #0284c7; margin-top: 0.15rem;" id="resetUserEmail">-</div>
            </div>

            <!-- Input Kata Sandi Baru -->
            <div style="margin-bottom: 1rem;">
                <label style="display: block; font-weight: 700; font-size: 0.85rem; margin-bottom: 0.35rem; color: #334155;">
                    Kata Sandi Baru *
                </label>
                <div style="position: relative;">
                    <input type="password" name="new_password" id="inpResetNewPassword" class="form-control" style="font-size: 1rem; font-weight: 700; padding-right: 42px;" placeholder="Ketik kata sandi baru (min 4 karakter)..." required minlength="4">
                    <button type="button" class="btn-toggle-eye" onclick="togglePassVisibility('inpResetNewPassword', this)" style="position: absolute; right: 8px; top: 50%; transform: translateY(-50%); background: none; border: none; font-size: 1.1rem; cursor: pointer; color: #64748b; padding: 4px;" title="Lihat/Sembunyikan Kata Sandi">
                        👁️
                    </button>
                </div>
            </div>

            <!-- Input Konfirmasi Kata Sandi Baru -->
            <div style="margin-bottom: 1.25rem;" id="groupConfirmPassword">
                <label style="display: block; font-weight: 700; font-size: 0.85rem; margin-bottom: 0.35rem; color: #334155;">
                    Ulangi Kata Sandi Baru *
                </label>
                <div style="position: relative;">
                    <input type="password" name="confirm_password" id="inpResetConfirmPassword" class="form-control" style="font-size: 1rem; font-weight: 700; padding-right: 42px;" placeholder="Ketik ulang kata sandi baru...">
                    <button type="button" class="btn-toggle-eye" onclick="togglePassVisibility('inpResetConfirmPassword', this)" style="position: absolute; right: 8px; top: 50%; transform: translateY(-50%); background: none; border: none; font-size: 1.1rem; cursor: pointer; color: #64748b; padding: 4px;" title="Lihat/Sembunyikan Kata Sandi">
                        👁️
                    </button>
                </div>
                <div id="passMatchIndicator" style="display: none; font-size: 0.76rem; font-weight: 700; margin-top: 0.35rem;"></div>
            </div>

            <!-- Pilihan Cepat (Khusus Reset Staf/Pasien) -->
            <div id="quickPassContainer" style="margin-bottom: 1.25rem; background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 8px; padding: 0.75rem 0.85rem;">
                <span style="font-size: 0.74rem; color: #64748b; font-weight: 700; display: block; margin-bottom: 0.35rem;">Pilihan Cepat (Klik untuk isi otomatis):</span>
                <div style="display: flex; gap: 0.4rem; flex-wrap: wrap;">
                    <button type="button" class="btn btn-sm btn-outline-secondary btn-quick-pass" data-val="klinik123">klinik123</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary btn-quick-pass" data-val="admin123">admin123</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary btn-quick-pass" data-val="dokter123">dokter123</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary btn-quick-pass" data-val="fisio123">fisio123</button>
                </div>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 0.65rem; border-top: 1px solid #e2e8f0; padding-top: 1rem;">
                <button type="button" class="btn btn-secondary" id="btnCancelResetModal" style="font-weight: 700;">Batal</button>
                <button type="submit" class="btn btn-primary" id="btnSubmitResetPass" style="font-weight: 800; background: #059669; border-color: #059669;">💾 Simpan Password Baru</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Konfirmasi Soft Delete Akun (Pop Up Cantik & Responsif) -->
<div class="modal" id="deleteUserModal" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.65); backdrop-filter: blur(4px); z-index: 1070; align-items: center; justify-content: center; padding: 1.25rem 1rem;">
    <div style="background: white; border-radius: 16px; max-width: 480px; width: 100%; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.3); overflow: hidden; animation: popIn 0.2s cubic-bezier(0.16, 1, 0.3, 1); border: 1px solid rgba(0,0,0,0.08); border-top: 5px solid #ef4444; margin: auto;">
        
        <!-- Header Pop Up -->
        <div style="padding: 1.25rem 1.5rem 0.5rem 1.5rem; display: flex; align-items: flex-start; gap: 1rem;">
            <div style="width: 46px; height: 46px; border-radius: 12px; background: #fef2f2; border: 1px solid #fee2e2; color: #dc2626; display: flex; align-items: center; justify-content: center; font-size: 1.4rem; flex-shrink: 0;">
                🗑️
            </div>
            <div style="flex: 1;">
                <h3 style="margin: 0; font-size: 1.15rem; font-weight: 800; color: #0f172a; line-height: 1.3;">
                    Nonaktifkan Akun Pengguna?
                </h3>
                <p style="margin: 0.25rem 0 0 0; font-size: 0.82rem; color: #64748b;">
                    Akun akan di-<b>soft delete</b> (dinonaktifkan). Pengguna tidak dapat login ke sistem, namun riwayat transaksi dan data medis tetap terjaga aman.
                </p>
            </div>
            <button type="button" id="btnCloseDeleteModal" style="background: none; border: none; font-size: 1.35rem; color: #94a3b8; cursor: pointer; padding: 0.2rem; line-height: 1;">✕</button>
        </div>

        <form action="<?= \App\Config\App::baseUrl('/admin/users/delete') ?>" method="POST" style="margin: 0;">
            <input type="hidden" name="id" id="deleteTargetUserId" value="0">

            <div style="padding: 1rem 1.5rem;">
                <!-- Kotak Info Akun yang akan Dihapus -->
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 0.85rem 1rem;">
                    <div style="font-size: 0.72rem; text-transform: uppercase; font-weight: 700; color: #64748b; margin-bottom: 0.25rem;">
                        Akun yang Dipilih:
                    </div>
                    <div style="font-weight: 800; font-size: 1.05rem; color: #0f172a;" id="deleteTargetUserName">
                        -
                    </div>
                    <div style="display: flex; align-items: center; gap: 0.5rem; margin-top: 0.35rem; font-size: 0.82rem; flex-wrap: wrap;">
                        <span style="color: #0284c7;" id="deleteTargetUserEmail">-</span>
                        <span style="color: #cbd5e1;">•</span>
                        <span class="badge" style="background: #f1f5f9; color: #334155; font-size: 0.7rem; font-weight: 700;" id="deleteTargetUserRole">-</span>
                    </div>
                </div>

                <div style="margin-top: 0.85rem; font-size: 0.78rem; color: #059669; background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 8px; padding: 0.65rem 0.85rem; display: flex; align-items: center; gap: 0.45rem;">
                    <span>🛡️</span>
                    <span><b>Aman:</b> Akun dapat dipulihkan sewaktu-waktu melalui tombol <b>Pulihkan</b>.</span>
                </div>
            </div>

            <!-- Footer Pop Up -->
            <div style="display: flex; justify-content: flex-end; align-items: center; gap: 0.75rem; border-top: 1px solid #e2e8f0; padding: 0.95rem 1.5rem; background: #f8fafc;">
                <button type="button" class="btn btn-secondary" id="btnCancelDeleteModal" style="font-weight: 700; padding: 0.55rem 1.25rem;">
                    Batal
                </button>
                <button type="submit" class="btn btn-danger" style="font-weight: 800; padding: 0.55rem 1.35rem; background: #dc2626; border-color: #dc2626; box-shadow: 0 4px 10px rgba(220, 38, 38, 0.25);">
                    🗑️ Ya, Nonaktifkan Akun
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Konfirmasi Pulihkan Akun (Restore) -->
<div class="modal" id="restoreUserModal" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.65); backdrop-filter: blur(4px); z-index: 1070; align-items: center; justify-content: center; padding: 1.25rem 1rem;">
    <div style="background: white; border-radius: 16px; max-width: 480px; width: 100%; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.3); overflow: hidden; animation: popIn 0.2s ease; border: 1px solid rgba(0,0,0,0.08); border-top: 5px solid #059669; margin: auto;">
        
        <div style="padding: 1.25rem 1.5rem 0.5rem 1.5rem; display: flex; align-items: flex-start; gap: 1rem;">
            <div style="width: 46px; height: 46px; border-radius: 12px; background: #ecfdf5; border: 1px solid #a7f3d0; color: #059669; display: flex; align-items: center; justify-content: center; font-size: 1.4rem; flex-shrink: 0;">
                ♻️
            </div>
            <div style="flex: 1;">
                <h3 style="margin: 0; font-size: 1.15rem; font-weight: 800; color: #065f46; line-height: 1.3;">
                    Pulihkan Akun Pengguna?
                </h3>
                <p style="margin: 0.25rem 0 0 0; font-size: 0.82rem; color: #64748b;">
                    Akun ini akan diaktifkan kembali. Pengguna dapat login kembali ke sistem seperti biasa.
                </p>
            </div>
            <button type="button" id="btnCloseRestoreModal" style="background: none; border: none; font-size: 1.35rem; color: #94a3b8; cursor: pointer; padding: 0.2rem; line-height: 1;">✕</button>
        </div>

        <form action="<?= \App\Config\App::baseUrl('/admin/users/restore') ?>" method="POST" style="margin: 0;">
            <input type="hidden" name="id" id="restoreTargetUserId" value="0">

            <div style="padding: 1rem 1.5rem;">
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 0.85rem 1rem;">
                    <div style="font-size: 0.72rem; text-transform: uppercase; font-weight: 700; color: #64748b; margin-bottom: 0.25rem;">
                        Akun yang Dipulihkan:
                    </div>
                    <div style="font-weight: 800; font-size: 1.05rem; color: #0f172a;" id="restoreTargetUserName">
                        -
                    </div>
                    <div style="font-size: 0.82rem; color: #0284c7; margin-top: 0.2rem;" id="restoreTargetUserEmail">
                        -
                    </div>
                </div>
            </div>

            <div style="display: flex; justify-content: flex-end; align-items: center; gap: 0.75rem; border-top: 1px solid #e2e8f0; padding: 0.95rem 1.5rem; background: #f8fafc;">
                <button type="button" class="btn btn-secondary" id="btnCancelRestoreModal" style="font-weight: 700; padding: 0.55rem 1.25rem;">
                    Batal
                </button>
                <button type="submit" class="btn btn-success" style="font-weight: 800; padding: 0.55rem 1.35rem; background: #059669; border-color: #059669; box-shadow: 0 4px 10px rgba(5, 150, 105, 0.25);">
                    ♻️ Ya, Pulihkan Akun
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Modal Tambah / Edit
    const userModal = document.getElementById('userModal');
    const btnOpenAdd = document.getElementById('btnOpenAddUserModal');
    const btnCloseUser = document.getElementById('btnCloseUserModal');
    const btnCancelUser = document.getElementById('btnCancelUserModal');
    const userModalTitle = document.getElementById('userModalTitle');
    const inpUserId = document.getElementById('inpUserId');
    const inpUserName = document.getElementById('inpUserName');
    const inpUserEmail = document.getElementById('inpUserEmail');
    const inpUserPhone = document.getElementById('inpUserPhone');
    const inpUserRole = document.getElementById('inpUserRole');
    const inpUserPassword = document.getElementById('inpUserPassword');
    const passwordHelpText = document.getElementById('passwordHelpText');
    const passwordEditNote = document.getElementById('passwordEditNote');

    function openAddModal() {
        if (!userModal) return;
        userModalTitle.textContent = '➕ Tambah Akun Baru';
        inpUserId.value = '0';
        inpUserName.value = '';
        inpUserEmail.value = '';
        inpUserPhone.value = '';
        inpUserRole.value = 'patient';
        if (inpUserRole) {
            Array.from(inpUserRole.options).forEach(opt => { opt.disabled = false; });
        }
        inpUserPassword.value = '';
        inpUserPassword.required = false;
        if (passwordHelpText) passwordHelpText.textContent = '(Kosongkan jika default: klinik123)';
        if (passwordEditNote) passwordEditNote.style.display = 'none';
        userModal.style.display = 'flex';
        inpUserName.focus();
    }

    function openEditModal(user) {
        if (!userModal || !user) return;
        userModalTitle.textContent = '✏️ Edit Akun: ' + user.name;
        inpUserId.value = user.id;
        inpUserName.value = user.name || '';
        inpUserEmail.value = user.email || '';
        inpUserPhone.value = user.phone || '';
        inpUserRole.value = user.role || 'patient';
        if (inpUserRole) {
            if (user.role === 'admin') {
                Array.from(inpUserRole.options).forEach(opt => {
                    opt.disabled = (opt.value !== 'admin');
                });
            } else {
                Array.from(inpUserRole.options).forEach(opt => {
                    opt.disabled = false;
                });
            }
        }
        inpUserPassword.value = '';
        inpUserPassword.required = false;
        if (passwordHelpText) passwordHelpText.textContent = '(Opsional)';
        if (passwordEditNote) passwordEditNote.style.display = 'block';
        userModal.style.display = 'flex';
        inpUserName.focus();
    }

    function closeUserModal() {
        if (userModal) userModal.style.display = 'none';
    }

    if (btnOpenAdd) btnOpenAdd.addEventListener('click', openAddModal);
    if (btnCloseUser) btnCloseUser.addEventListener('click', closeUserModal);
    if (btnCancelUser) btnCancelUser.addEventListener('click', closeUserModal);
    if (userModal) {
        userModal.addEventListener('click', function (e) {
            if (e.target === userModal) closeUserModal();
        });
    }

    document.querySelectorAll('.btn-edit-user').forEach(function (btn) {
        btn.addEventListener('click', function () {
            try {
                const data = JSON.parse(btn.getAttribute('data-user'));
                openEditModal(data);
            } catch (err) {
                console.error('Error parsing user data:', err);
            }
        });
    });

    // Global helper toggle eye password
    window.togglePassVisibility = function (inputId, btn) {
        const inp = document.getElementById(inputId);
        if (!inp) return;
        if (inp.type === 'password') {
            inp.type = 'text';
            btn.textContent = '🙈';
        } else {
            inp.type = 'password';
            btn.textContent = '👁️';
        }
    };

    // 2. Modal Reset / Ganti Password
    const resetModal = document.getElementById('resetPasswordModal');
    const btnCloseReset = document.getElementById('btnCloseResetModal');
    const btnCancelReset = document.getElementById('btnCancelResetModal');
    const resetModalTitle = document.getElementById('resetModalTitle');
    const resetModalSubtitle = document.getElementById('resetModalSubtitle');
    const resetUserId = document.getElementById('resetUserId');
    const resetUserName = document.getElementById('resetUserName');
    const resetUserEmail = document.getElementById('resetUserEmail');
    const inpResetNewPassword = document.getElementById('inpResetNewPassword');
    const inpResetConfirmPassword = document.getElementById('inpResetConfirmPassword');
    const groupConfirmPassword = document.getElementById('groupConfirmPassword');
    const passMatchIndicator = document.getElementById('passMatchIndicator');
    const quickPassContainer = document.getElementById('quickPassContainer');
    const btnOpenChangeAdminPass = document.getElementById('btnOpenChangeAdminPass');
    const resetPassForm = document.getElementById('resetPassForm');

    function closeResetModal() {
        if (resetModal) resetModal.style.display = 'none';
        if (passMatchIndicator) passMatchIndicator.style.display = 'none';
    }

    if (btnCloseReset) btnCloseReset.addEventListener('click', closeResetModal);
    if (btnCancelReset) btnCancelReset.addEventListener('click', closeResetModal);
    if (resetModal) {
        resetModal.addEventListener('click', function (e) {
            if (e.target === resetModal) closeResetModal();
        });
    }

    function checkPasswordMatch() {
        if (!inpResetNewPassword || !inpResetConfirmPassword || !passMatchIndicator) return true;
        const p1 = inpResetNewPassword.value;
        const p2 = inpResetConfirmPassword.value;

        if (p2 === '') {
            passMatchIndicator.style.display = 'none';
            return true;
        }

        passMatchIndicator.style.display = 'block';
        if (p1 === p2) {
            passMatchIndicator.textContent = '✓ Kata sandi cocok';
            passMatchIndicator.style.color = '#059669';
            return true;
        } else {
            passMatchIndicator.textContent = '✕ Kata sandi tidak cocok';
            passMatchIndicator.style.color = '#dc2626';
            return false;
        }
    }

    if (inpResetNewPassword) inpResetNewPassword.addEventListener('input', checkPasswordMatch);
    if (inpResetConfirmPassword) inpResetConfirmPassword.addEventListener('input', checkPasswordMatch);

    if (resetPassForm) {
        resetPassForm.addEventListener('submit', function (e) {
            const p1 = (inpResetNewPassword ? inpResetNewPassword.value.trim() : '');
            const p2 = (inpResetConfirmPassword ? inpResetConfirmPassword.value.trim() : '');

            if (p1.length < 4) {
                e.preventDefault();
                alert('Kata sandi baru minimal 4 karakter.');
                if (inpResetNewPassword) inpResetNewPassword.focus();
                return;
            }

            if (p2 !== '' && p1 !== p2) {
                e.preventDefault();
                alert('Konfirmasi kata sandi baru tidak cocok dengan kata sandi baru.');
                if (inpResetConfirmPassword) inpResetConfirmPassword.focus();
                return;
            }
        });
    }

    function openPasswordModal(id, name, email, isSelf) {
        if (resetUserId) resetUserId.value = id;
        if (resetUserName) resetUserName.textContent = name;
        if (resetUserEmail) resetUserEmail.textContent = email;

        if (inpResetNewPassword) {
            inpResetNewPassword.type = 'password';
            inpResetNewPassword.value = '';
        }
        if (inpResetConfirmPassword) {
            inpResetConfirmPassword.type = 'password';
            inpResetConfirmPassword.value = '';
        }
        if (passMatchIndicator) passMatchIndicator.style.display = 'none';

        if (isSelf) {
            if (resetModalTitle) resetModalTitle.textContent = '🔑 Ganti Kata Sandi Akun Saya';
            if (resetModalSubtitle) resetModalSubtitle.textContent = 'Perbarui kata sandi login Administrator Anda';
            if (quickPassContainer) quickPassContainer.style.display = 'none';
            if (groupConfirmPassword) groupConfirmPassword.style.display = 'block';
            if (inpResetConfirmPassword) inpResetConfirmPassword.required = true;
        } else {
            if (resetModalTitle) resetModalTitle.textContent = '🔑 Reset Kata Sandi Pengguna';
            if (resetModalSubtitle) resetModalSubtitle.textContent = 'Setel ulang kata sandi login pengguna';
            if (quickPassContainer) quickPassContainer.style.display = 'block';
            if (inpResetNewPassword) inpResetNewPassword.value = 'klinik123';
            if (groupConfirmPassword) groupConfirmPassword.style.display = 'none';
            if (inpResetConfirmPassword) inpResetConfirmPassword.required = false;
        }

        if (resetModal) {
            resetModal.style.display = 'flex';
            setTimeout(() => {
                if (inpResetNewPassword) inpResetNewPassword.focus();
            }, 100);
        }
    }

    // Tombol Ganti Password Saya di Header
    if (btnOpenChangeAdminPass) {
        btnOpenChangeAdminPass.addEventListener('click', function () {
            const myId = "<?= (int)($currentUser['id'] ?? 1) ?>";
            const myName = "<?= htmlspecialchars($currentUser['name'] ?? 'Administrator Klinik', ENT_QUOTES) ?>";
            const myEmail = "<?= htmlspecialchars($currentUser['email'] ?? 'admin@klinik.com', ENT_QUOTES) ?>";
            openPasswordModal(myId, myName, myEmail, true);
        });
    }

    // Tombol Sandi / Ganti Password di Tabel
    document.querySelectorAll('.btn-reset-password').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const id = btn.getAttribute('data-id');
            const name = btn.getAttribute('data-name');
            const email = btn.getAttribute('data-email');
            const isSelf = btn.getAttribute('data-is-self') === '1';
            openPasswordModal(id, name, email, isSelf);
        });
    });

    document.querySelectorAll('.btn-quick-pass').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const val = btn.getAttribute('data-val');
            if (inpResetNewPassword && val) {
                inpResetNewPassword.value = val;
                if (inpResetConfirmPassword && groupConfirmPassword.style.display !== 'none') {
                    inpResetConfirmPassword.value = val;
                }
                checkPasswordMatch();
            }
        });
    });

    // Otomatis buka modal ganti password jika diarahkan dari topbar dropdown (?action=change_password)
    try {
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('action') === 'change_password') {
            const myId = "<?= (int)($currentUser['id'] ?? 1) ?>";
            const myName = "<?= htmlspecialchars($currentUser['name'] ?? 'Administrator Klinik', ENT_QUOTES) ?>";
            const myEmail = "<?= htmlspecialchars($currentUser['email'] ?? 'admin@klinik.com', ENT_QUOTES) ?>";
            setTimeout(() => openPasswordModal(myId, myName, myEmail, true), 150);
        }
    } catch (e) {}

    // 3. Modal Soft Delete Akun (Pop Up Cantik)
    const deleteModal = document.getElementById('deleteUserModal');
    const btnCloseDelete = document.getElementById('btnCloseDeleteModal');
    const btnCancelDelete = document.getElementById('btnCancelDeleteModal');
    const deleteTargetUserId = document.getElementById('deleteTargetUserId');
    const deleteTargetUserName = document.getElementById('deleteTargetUserName');
    const deleteTargetUserEmail = document.getElementById('deleteTargetUserEmail');
    const deleteTargetUserRole = document.getElementById('deleteTargetUserRole');

    function closeDeleteModal() {
        if (deleteModal) deleteModal.style.display = 'none';
    }

    if (btnCloseDelete) btnCloseDelete.addEventListener('click', closeDeleteModal);
    if (btnCancelDelete) btnCancelDelete.addEventListener('click', closeDeleteModal);
    if (deleteModal) {
        deleteModal.addEventListener('click', function (e) {
            if (e.target === deleteModal) closeDeleteModal();
        });
    }

    document.querySelectorAll('.btn-trigger-delete').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const id = btn.getAttribute('data-id');
            const name = btn.getAttribute('data-name');
            const email = btn.getAttribute('data-email');
            const role = btn.getAttribute('data-role');

            if (deleteTargetUserId) deleteTargetUserId.value = id;
            if (deleteTargetUserName) deleteTargetUserName.textContent = name;
            if (deleteTargetUserEmail) deleteTargetUserEmail.textContent = email;
            if (deleteTargetUserRole) deleteTargetUserRole.textContent = role;

            if (deleteModal) deleteModal.style.display = 'flex';
        });
    });

    // 4. Modal Restore Akun
    const restoreModal = document.getElementById('restoreUserModal');
    const btnCloseRestore = document.getElementById('btnCloseRestoreModal');
    const btnCancelRestore = document.getElementById('btnCancelRestoreModal');
    const restoreTargetUserId = document.getElementById('restoreTargetUserId');
    const restoreTargetUserName = document.getElementById('restoreTargetUserName');
    const restoreTargetUserEmail = document.getElementById('restoreTargetUserEmail');

    function closeRestoreModal() {
        if (restoreModal) restoreModal.style.display = 'none';
    }

    if (btnCloseRestore) btnCloseRestore.addEventListener('click', closeRestoreModal);
    if (btnCancelRestore) btnCancelRestore.addEventListener('click', closeRestoreModal);
    if (restoreModal) {
        restoreModal.addEventListener('click', function (e) {
            if (e.target === restoreModal) closeRestoreModal();
        });
    }

    document.querySelectorAll('.btn-trigger-restore').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const id = btn.getAttribute('data-id');
            const name = btn.getAttribute('data-name');
            const email = btn.getAttribute('data-email');

            if (restoreTargetUserId) restoreTargetUserId.value = id;
            if (restoreTargetUserName) restoreTargetUserName.textContent = name;
            if (restoreTargetUserEmail) restoreTargetUserEmail.textContent = email;

            if (restoreModal) restoreModal.style.display = 'flex';
        });
    });

    // Global ESC key listener
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeUserModal();
            closeResetModal();
            closeDeleteModal();
            closeRestoreModal();
        }
    });
});
</script>
