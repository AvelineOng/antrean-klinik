<?php
$currentUser = \App\Services\AuthService::user() ?? [];
$currentRole = $currentUser['role'] ?? 'admin';
$rolePrefix = ($currentRole === 'receptionist' || $currentRole === 'petugas') ? '/receptionist' : '/admin';
?>
<style>
/* Stats Grid Compact & Responsive */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 0.75rem;
    margin-bottom: 1rem;
}
@media (max-width: 992px) {
    .stats-grid { grid-template-columns: repeat(2, 1fr); }
}
@media (max-width: 576px) {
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
    font-size: 0.75rem;
    color: #64748b;
    font-weight: 600;
    margin-top: 0.15rem;
}

/* Patient Table Compact & Responsive (Mencegah kolom melebar tak terkendali) */
.patient-table {
    width: 100%;
    min-width: 860px;
    table-layout: fixed;
    margin-bottom: 0;
}
.patient-table th {
    padding: 0.6rem 0.5rem;
    font-size: 0.78rem;
    letter-spacing: 0.01em;
    white-space: nowrap;
    background: #f8fafc;
}
.patient-table td {
    padding: 0.55rem 0.5rem;
    vertical-align: middle;
    font-size: 0.83rem;
    overflow: hidden;
}
.patient-table tr:hover td {
    background-color: #f8fafc;
}
.patient-name-clamp {
    color: #0f172a;
    font-size: 0.88rem;
    font-weight: 700;
    line-height: 1.25;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    text-overflow: ellipsis;
    word-break: break-word;
    max-width: 100%;
}
</style>

<div style="margin-top: 0.75rem;">
    <!-- Page Header -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; flex-wrap: wrap; gap: 0.75rem;">
        <div>
            <h1 style="font-size: 1.4rem; font-weight: 900; color: #0f172a; margin: 0;">
                👥 Manajemen Data Pasien &amp; Member
            </h1>
            <p style="font-size: 0.84rem; color: #64748b; margin-top: 0.2rem;">
                Kelola data identitas pasien, nomor kontak WhatsApp, riwayat penyakit dasar, serta pantau rekam medis klinis.
            </p>
        </div>
        <div style="display: flex; gap: 0.65rem; align-items: center; flex-wrap: wrap;">
            <a href="<?= \App\Config\App::baseUrl($rolePrefix . '/medical-records') ?>" class="btn btn-sm btn-outline-success" style="font-weight: 700; box-shadow: 0 1px 2px rgba(0,0,0,0.04);">
                🩺 Buka Rekam Medis
            </a>
            <button type="button" class="btn btn-sm btn-primary" id="btnOpenAddPatientModal" style="font-weight: 700;">
                ➕ Tambah Pasien Baru
            </button>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon" style="background: #e0f2fe; color: #0284c7;">👥</div>
            <div>
                <div class="stat-value"><?= number_format($stats['total'] ?? 0) ?></div>
                <div class="stat-label">Total Pasien Terdaftar</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background: #ecfdf5; color: #059669;">🩺</div>
            <div>
                <div class="stat-value"><?= number_format($stats['with_rm'] ?? 0) ?></div>
                <div class="stat-label">Memiliki Rekam Medis (EMR)</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background: #f1f5f9; color: #3b82f6;">👨</div>
            <div>
                <div class="stat-value"><?= number_format($stats['male'] ?? 0) ?></div>
                <div class="stat-label">Pasien Laki-laki</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background: #fdf2f8; color: #ec4899;">👩</div>
            <div>
                <div class="stat-value"><?= number_format($stats['female'] ?? 0) ?></div>
                <div class="stat-label">Pasien Perempuan</div>
            </div>
        </div>
    </div>

    <!-- Filter & Search Card -->
    <div class="card" style="margin-bottom: 1rem;">
        <div class="card-body" style="padding: 0.75rem 1rem;">
            <form action="<?= \App\Config\App::baseUrl($rolePrefix . '/patients') ?>" method="GET" style="display: flex; gap: 0.65rem; align-items: center; flex-wrap: wrap;">
                <div style="flex: 1; min-width: 220px;">
                    <input type="text" name="q" class="form-control" style="padding: 0.5rem 0.75rem; font-size: 0.88rem;" placeholder="Cari nama pasien, no. HP, atau NIK..." value="<?= htmlspecialchars($search) ?>">
                </div>
                <div style="width: 170px;">
                    <select name="gender" class="form-control" style="padding: 0.5rem 0.75rem; font-size: 0.88rem;">
                        <option value="">Semua Gender</option>
                        <option value="L" <?= $gender === 'L' ? 'selected' : '' ?>>Laki-laki (L)</option>
                        <option value="P" <?= $gender === 'P' ? 'selected' : '' ?>>Perempuan (P)</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-secondary" style="padding: 0.5rem 0.95rem; font-size: 0.88rem;">🔍 Cari Pasien</button>
                <?php if ($search !== '' || $gender !== ''): ?>
                    <a href="<?= \App\Config\App::baseUrl($rolePrefix . '/patients') ?>" class="btn btn-outline" style="border: 1px solid #cbd5e1; padding: 0.5rem 0.85rem; font-size: 0.88rem;">Reset</a>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <!-- Patients Table Card -->
    <div class="card">
        <div class="card-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem; padding: 0.85rem 1.25rem;">
            <h2 style="font-size: 1.05rem; font-weight: 800; color: #0f172a; margin: 0;">
                📋 Daftar Pasien Klinik (<?= count($patients) ?>)
            </h2>
            <span style="font-size: 0.78rem; color: #64748b;">
                Menampilkan data pasien terdaftar dalam database
            </span>
        </div>
        <div class="card-body" style="padding: 0; overflow-x: auto;">
            <table class="table patient-table">
                <thead>
                    <tr>
                        <th style="width: 38px; text-align: center;">No</th>
                        <th style="width: 28%;">Data Pasien</th>
                        <th style="width: 134px;">NIK &amp; Tgl Lahir</th>
                        <th>Alamat &amp; Riwayat</th>
                        <th style="text-align: center; width: 74px;">Kunjungan</th>
                        <th style="text-align: center; width: 100px;">Rekam Medis</th>
                        <th style="text-align: center; width: 148px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($patients)): ?>
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 3rem; color: #64748b;">
                                <div style="font-size: 2rem; margin-bottom: 0.5rem;">🔍</div>
                                <div style="font-weight: 700;">Tidak ada data pasien yang sesuai.</div>
                                <div style="font-size: 0.85rem; margin-top: 0.25rem;">Coba ubah kata kunci pencarian atau tambahkan pasien baru.</div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($patients as $idx => $p):
                            $initial = strtoupper(substr(trim((string)($p['name'] ?? '')), 0, 1) ?: 'P');
                            $genderBadge = (($p['gender'] ?? 'L') === 'P')
                                ? '<span class="badge" style="background: #fce7f3; color: #be185d; font-size: 0.64rem; padding: 0.1rem 0.35rem; white-space: nowrap;">👩 P</span>'
                                : '<span class="badge" style="background: #e0f2fe; color: #0369a1; font-size: 0.64rem; padding: 0.1rem 0.35rem; white-space: nowrap;">👨 L</span>';
                            $acupCount = (int) ($p['acup_count'] ?? 0);
                            $physioCount = (int) ($p['physio_count'] ?? 0);
                            $totalVisits = (int) ($p['total_appointments'] ?? 0);
                            $safeName = (string)($p['name'] ?? '-');
                        ?>
                            <tr>
                                <td style="text-align: center; color: #94a3b8; font-weight: 700; font-size: 0.82rem;">
                                    <?= $idx + 1 ?>
                                </td>
                                <td>
                                    <div style="display: flex; align-items: flex-start; gap: 0.5rem; min-width: 0;">
                                        <div style="width: 1.95rem; height: 1.95rem; border-radius: 50%; background: #059669; color: white; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 0.82rem; flex-shrink: 0; margin-top: 2px;">
                                            <?= htmlspecialchars($initial) ?>
                                        </div>
                                        <div style="min-width: 0; flex: 1;">
                                            <!-- Baris 1: Nama Pasien + Gender + Status Akun Pasien -->
                                            <div style="display: flex; align-items: center; gap: 0.3rem; flex-wrap: wrap;">
                                                <strong class="patient-name-clamp" title="<?= htmlspecialchars($safeName) ?>">
                                                    <?= htmlspecialchars($safeName) ?>
                                                </strong>
                                                <?= $genderBadge ?>
                                                <?php if (!empty($p['user_account_id'])): ?>
                                                    <span class="badge" style="background: #e0f2fe; color: #0284c7; border: 1px solid #bae6fd; font-size: 0.62rem; font-weight: 800; padding: 0.1rem 0.35rem; white-space: nowrap;" title="Akun login pasien aktif (User ID: <?= $p['user_account_id'] ?> | Email: <?= htmlspecialchars((string)($p['user_email'] ?? '')) ?>)">
                                                        🔑 Akun Aktif
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                            <!-- Baris 2: No WhatsApp & Saldo Deposit Pasien -->
                                            <div style="display: flex; align-items: center; gap: 0.35rem; margin-top: 0.2rem; font-size: 0.74rem; flex-wrap: wrap;">
                                                <?php if (!empty($p['phone'])): ?>
                                                    <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', (string)$p['phone']) ?>" target="_blank" style="color: #059669; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 0.15rem; white-space: nowrap;">
                                                        📱 <?= htmlspecialchars((string)$p['phone']) ?>
                                                    </a>
                                                <?php else: ?>
                                                    <span style="color: #94a3b8; font-style: italic; display: inline-flex; align-items: center; gap: 0.15rem; white-space: nowrap;">
                                                        📱 Tanpa No. HP
                                                    </span>
                                                <?php endif; ?>
                                                <span style="color: #cbd5e1;">•</span>
                                                <span style="font-weight: 700; white-space: nowrap; color: <?= ((float)($p['deposit_balance'] ?? 0) > 0) ? '#047857' : '#64748b' ?>;">
                                                    💰 Saldo: Rp <?= number_format((float)($p['deposit_balance'] ?? 0), 0, ',', '.') ?>
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td style="white-space: nowrap;">
                                    <?php if (!empty($p['nik'])): ?>
                                        <div style="font-family: monospace; font-size: 0.76rem; font-weight: 700; color: #1e293b; overflow: hidden; text-overflow: ellipsis;" title="<?= htmlspecialchars($p['nik']) ?>">
                                            <?= htmlspecialchars($p['nik']) ?>
                                        </div>
                                    <?php else: ?>
                                        <div style="font-size: 0.72rem; color: #94a3b8; font-style: italic;">NIK belum diisi</div>
                                    <?php endif; ?>
                                    <div style="font-size: 0.72rem; color: #64748b; margin-top: 0.15rem;">
                                        <?= !empty($p['birth_date']) ? '📅 ' . date('d/m/Y', strtotime($p['birth_date'])) : '-' ?>
                                    </div>
                                </td>
                                <td>
                                    <div style="font-size: 0.78rem; color: #334155; width: 100%; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="<?= htmlspecialchars($p['address'] ?? '-') ?>">
                                        🏠 <?= htmlspecialchars($p['address'] ?: '-') ?>
                                    </div>
                                    <?php if (!empty($p['medical_history'])): ?>
                                        <div style="font-size: 0.71rem; color: #b45309; background: #fffbeb; border: 1px solid #fef3c7; border-radius: 4px; padding: 0.1rem 0.3rem; margin-top: 0.2rem; width: 100%; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="<?= htmlspecialchars($p['medical_history']) ?>">
                                            ⚠️ <?= htmlspecialchars($p['medical_history']) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align: center; white-space: nowrap;">
                                    <span class="badge" style="background: #f1f5f9; color: #334155; font-size: 0.72rem; font-weight: 800; white-space: nowrap; padding: 0.2rem 0.4rem;">
                                        <?= $totalVisits ?> Sesi
                                    </span>
                                    <?php if (!empty($p['last_visit_date'])): ?>
                                        <div style="font-size: 0.68rem; color: #64748b; margin-top: 0.15rem;">
                                            <?= date('d/m/y', strtotime($p['last_visit_date'])) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align: center;">
                                    <div style="display: flex; gap: 0.2rem; justify-content: center; align-items: center; flex-wrap: wrap;">
                                        <?php if ($acupCount > 0): ?>
                                            <span class="badge" style="background: #dcfce7; color: #166534; font-size: 0.65rem; font-weight: 700; white-space: nowrap; padding: 0.15rem 0.35rem;" title="<?= $acupCount ?> Catatan Akupunktur">
                                                🩺 <?= $acupCount ?> Akup
                                            </span>
                                        <?php endif; ?>
                                        <?php if ($physioCount > 0): ?>
                                            <span class="badge" style="background: #e0f2fe; color: #0369a1; font-size: 0.65rem; font-weight: 700; white-space: nowrap; padding: 0.15rem 0.35rem;" title="<?= $physioCount ?> Catatan Fisioterapi">
                                                🦴 <?= $physioCount ?> Fisio
                                            </span>
                                        <?php endif; ?>
                                        <?php if ($acupCount === 0 && $physioCount === 0): ?>
                                            <span class="badge" style="background: #fee2e2; color: #991b1b; font-size: 0.65rem; white-space: nowrap; padding: 0.18rem 0.4rem;">
                                                Belum Ada RM
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td style="text-align: center;">
                                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.25rem; width: 100%;">
                                        <!-- Top-Up Deposit Modal Trigger -->
                                        <button type="button" 
                                                class="btn btn-sm btn-outline-success btn-topup-deposit"
                                                style="padding: 0.22rem 0.3rem; font-size: 0.7rem; font-weight: 700; border-radius: 5px; white-space: nowrap; display: inline-flex; align-items: center; justify-content: center; gap: 2px;"
                                                data-id="<?= $p['id'] ?>"
                                                data-name="<?= htmlspecialchars((string)($p['name'] ?? ''), ENT_QUOTES) ?>"
                                                data-phone="<?= htmlspecialchars((string)($p['phone'] ?? ''), ENT_QUOTES) ?>"
                                                data-balance="<?= (float)($p['deposit_balance'] ?? 0) ?>"
                                                title="Top-Up Saldo Deposit Pasien">
                                            💰 Deposit
                                        </button>

                                        <!-- Meja Kasir Pre-selected -->
                                        <a href="<?= \App\Config\App::baseUrl($rolePrefix . '/cashier?patient_id=' . $p['id']) ?>" 
                                           class="btn btn-sm btn-success" 
                                           style="padding: 0.22rem 0.3rem; font-size: 0.7rem; font-weight: 700; border-radius: 5px; white-space: nowrap; display: inline-flex; align-items: center; justify-content: center; gap: 2px;"
                                           title="Buka Meja Kasir / Buat E-Nota">
                                            🧾 Kasir
                                        </a>

                                        <!-- Open Medical Record -->
                                        <a href="<?= \App\Config\App::baseUrl($rolePrefix . '/medical-records?patient_id=' . $p['id']) ?>" 
                                           class="btn btn-sm btn-outline-success" 
                                           style="padding: 0.22rem 0.3rem; font-size: 0.7rem; font-weight: 700; border-radius: 5px; white-space: nowrap; display: inline-flex; align-items: center; justify-content: center; gap: 2px;"
                                           title="Lihat &amp; Kelola Rekam Medis Pasien">
                                            🩺 RM
                                        </a>

                                        <!-- Edit Patient Modal -->
                                        <button type="button" 
                                                class="btn btn-sm btn-secondary btn-edit-patient"
                                                style="padding: 0.22rem 0.3rem; font-size: 0.7rem; font-weight: 700; border-radius: 5px; white-space: nowrap; display: inline-flex; align-items: center; justify-content: center; gap: 2px;"
                                                data-patient='<?= htmlspecialchars(json_encode($p), ENT_QUOTES, 'UTF-8') ?>'
                                                title="Edit Data Identitas Pasien">
                                            ✏️ Edit
                                        </button>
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

<!-- Modal Tambah / Edit Pasien (Scrollable Body & Sticky Footer) -->
<div class="modal" id="patientModal" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(2px); z-index: 1050; align-items: center; justify-content: center; padding: 1.25rem 1rem; overflow-y: auto;">
    <div style="background: white; border-radius: 16px; max-width: 600px; width: 100%; max-height: calc(100vh - 2.5rem); display: flex; flex-direction: column; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25); animation: popIn 0.2s cubic-bezier(0.16, 1, 0.3, 1); margin: auto; overflow: hidden; border: 1px solid rgba(0,0,0,0.08);">
        
        <!-- Header Modal (Selalu terlihat di atas) -->
        <div style="padding: 1.15rem 1.5rem; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; background: #f8fafc; flex-shrink: 0;">
            <h3 id="patientModalTitle" style="margin: 0; font-size: 1.15rem; font-weight: 800; color: #0f172a;">
                ➕ Tambah Pasien Baru
            </h3>
            <button type="button" id="btnClosePatientModal" style="background: none; border: none; font-size: 1.35rem; color: #64748b; cursor: pointer; line-height: 1; padding: 0.25rem;">✕</button>
        </div>

        <!-- Form Modal dengan Konten Scrollable & Footer Sticky -->
        <form action="<?= \App\Config\App::baseUrl($rolePrefix . '/patients/save') ?>" method="POST" id="patientForm" style="display: flex; flex-direction: column; flex: 1; min-height: 0; margin: 0; overflow: hidden;">
            <input type="hidden" name="patient_id" id="inpPatientId" value="0">

            <!-- Body Scrollable: Tempat scroll data pasien -->
            <div style="padding: 1.25rem 1.5rem; overflow-y: auto; flex: 1; -webkit-overflow-scrolling: touch;">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 0.5rem;">
                    <div style="grid-column: span 2;">
                        <label class="form-label" style="font-weight: 700; font-size: 0.85rem;">Nama Lengkap Pasien *</label>
                        <input type="text" name="name" id="inpPatientName" class="form-control" placeholder="Contoh: Budi Santoso" required>
                    </div>

                    <div>
                        <label class="form-label" style="font-weight: 700; font-size: 0.85rem;">Nomor WhatsApp / HP</label>
                        <input type="text" name="phone" id="inpPatientPhone" class="form-control" placeholder="Contoh: 081234567890">
                        <small style="color: #64748b; font-size: 0.72rem;">Bisa 1 nomor sama dgn keluarga (Ibu/Anak). Kosongkan jika lansia tanpa HP (isi NIK).</small>
                    </div>

                    <div>
                        <label class="form-label" style="font-weight: 700; font-size: 0.85rem;">Jenis Kelamin *</label>
                        <select name="gender" id="inpPatientGender" class="form-control" required>
                            <option value="L">Laki-laki (L)</option>
                            <option value="P">Perempuan (P)</option>
                        </select>
                    </div>

                    <div>
                        <label class="form-label" style="font-weight: 700; font-size: 0.85rem;">NIK KTP (16 Digit)</label>
                        <input type="text" name="nik" id="inpPatientNik" class="form-control" placeholder="16 digit angka" maxlength="16">
                    </div>

                    <div>
                        <label class="form-label" style="font-weight: 700; font-size: 0.85rem;">Tanggal Lahir</label>
                        <input type="date" name="birth_date" id="inpPatientBirthDate" class="form-control">
                    </div>

                    <div style="grid-column: span 2;">
                        <label class="form-label" style="font-weight: 700; font-size: 0.85rem;">Alamat Domisili</label>
                        <textarea name="address" id="inpPatientAddress" class="form-control" rows="2" placeholder="Alamat tempat tinggal pasien..."></textarea>
                    </div>

                    <div style="grid-column: span 2;">
                        <label class="form-label" style="font-weight: 700; font-size: 0.85rem;">Riwayat Penyakit Dasar </label>
                        <textarea name="medical_history" id="inpPatientMedicalHistory" class="form-control" rows="2" placeholder="Contoh: Nyeri punggung bawah kronis, riwayat stroke, alergi dingin..."></textarea>
                    </div>

                    <!-- Integrasi Akun Login Pasien -->
                    <div style="grid-column: span 2; background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px; padding: 0.85rem;">
                        <div style="font-size: 0.82rem; font-weight: 800; color: #166534; display: flex; align-items: center; gap: 0.35rem; margin-bottom: 0.25rem;">
                            <span>🔑</span> Akun Pasien Terintegrasi (Otomatis Dibuat / Aktif)
                        </div>
                        <div style="font-size: 0.74rem; color: #15803d; margin-bottom: 0.65rem;">
                            Pasien dapat login ke Dashboard Pasien menggunakan Nomor WhatsApp / HP atau Email di bawah ini.
                        </div>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                            <div>
                                <label class="form-label" style="font-weight: 700; font-size: 0.78rem; color: #166534;">Email Akun (Opsional)</label>
                                <input type="email" name="email" id="inpPatientEmail" class="form-control" placeholder="contoh: pasien@gmail.com" style="background: white;">
                                <small style="color: #64748b; font-size: 0.7rem;">Jika kosong: {no_hp}@pasien.klinik</small>
                            </div>
                            <div>
                                <label class="form-label" style="font-weight: 700; font-size: 0.78rem; color: #166534;">Password Akun</label>
                                <input type="text" name="password" id="inpPatientPassword" class="form-control" placeholder="Default: klinik123" style="background: white;">
                                <small style="color: #64748b; font-size: 0.7rem;">Default jika baru: <b>klinik123</b></small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Sticky Footer Modal (Selalu tampak & bisa di-klik simpan tanpa terpotong) -->
            <div style="display: flex; justify-content: flex-end; align-items: center; gap: 0.65rem; border-top: 1px solid #e2e8f0; padding: 0.85rem 1.5rem; background: #f8fafc; flex-shrink: 0;">
                <button type="button" class="btn btn-secondary" id="btnCancelPatientModal" style="font-weight: 700; padding: 0.55rem 1.25rem;">Batal</button>
                <button type="submit" class="btn btn-primary" id="btnSubmitPatientModal" style="font-weight: 800; padding: 0.55rem 1.5rem; box-shadow: 0 4px 10px rgba(5,150,105,0.25);">💾 Simpan Data Pasien</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Top-Up Deposit Pasien (Scrollable Body & Sticky Footer) -->
<div class="modal" id="depositModal" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(2px); z-index: 1060; align-items: center; justify-content: center; padding: 1.25rem 1rem; overflow-y: auto;">
    <div style="background: white; border-radius: 16px; max-width: 520px; width: 100%; max-height: calc(100vh - 2.5rem); display: flex; flex-direction: column; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25); overflow: hidden; animation: popIn 0.2s ease; margin: auto; border: 1px solid rgba(0,0,0,0.08);">
        <div style="padding: 1.15rem 1.5rem; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; background: #ecfdf5; flex-shrink: 0;">
            <div>
                <h3 style="margin: 0; font-size: 1.15rem; font-weight: 800; color: #065f46;">
                    💰 Top-Up Saldo Deposit Pasien
                </h3>
                <div style="font-size: 0.8rem; color: #047857;" id="depModalSubtitle">Pengisian deposit saldo prabayar</div>
            </div>
            <button type="button" id="btnCloseDepositModal" style="background: none; border: none; font-size: 1.35rem; color: #64748b; cursor: pointer; line-height: 1; padding: 0.25rem;">✕</button>
        </div>

        <form action="<?= \App\Config\App::baseUrl('/deposit/topup') ?>" method="POST" id="depositForm" style="display: flex; flex-direction: column; flex: 1; min-height: 0; margin: 0; overflow: hidden;">
            <input type="hidden" name="patient_id" id="depPatientId" value="">
            <input type="hidden" name="redirect_to" value="<?= $rolePrefix ?>/patients">

            <div style="padding: 1.25rem 1.5rem; overflow-y: auto; flex: 1; -webkit-overflow-scrolling: touch;">
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.85rem 1rem; margin-bottom: 1.25rem;">
                    <div style="font-size: 0.8rem; color: #64748b;">Pasien Terpilih:</div>
                    <div style="font-weight: 800; font-size: 1rem; color: #0f172a;" id="depPatientName">-</div>
                    <div style="font-size: 0.85rem; color: #059669; font-weight: 700; margin-top: 0.2rem;" id="depCurrentBalance">Saldo Saat Ini: Rp 0</div>
                </div>

                <div style="margin-bottom: 1rem;">
                    <label style="display: block; font-weight: 700; font-size: 0.85rem; margin-bottom: 0.35rem; color: #334155;">Nominal Top-Up (Rp) *</label>
                    <input type="number" name="amount" id="depAmount" class="form-control" style="font-size: 1.1rem; font-weight: 800; color: #047857;" placeholder="Contoh: 2000000" min="1000" step="any" required>
                    <div style="display: flex; gap: 0.5rem; margin-top: 0.5rem; flex-wrap: wrap;">
                        <button type="button" class="btn btn-sm btn-outline-secondary btn-quick-topup" data-val="500000">+500rb</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary btn-quick-topup" data-val="1000000">+1 Jt</button>
                        <button type="button" class="btn btn-sm btn-outline-success btn-quick-topup" data-val="2000000" style="font-weight: 700;">+2 Jt (Rekomendasi)</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary btn-quick-topup" data-val="5000000">+5 Jt</button>
                    </div>
                </div>

                <div style="margin-bottom: 1rem;">
                    <label style="display: block; font-weight: 700; font-size: 0.85rem; margin-bottom: 0.35rem; color: #334155;">Metode Pembayaran *</label>
                    <select name="payment_method" class="form-control" required>
                        <option value="Tunai">💵 Tunai (Cash)</option>
                        <option value="Transfer Bank" selected>🏦 Transfer Bank (BCA / Mandiri / BNI)</option>
                        <option value="QRIS">📱 QRIS</option>
                        <option value="Debit">💳 Kartu Debit</option>
                    </select>
                </div>

                <div style="margin-bottom: 0.5rem;">
                    <label style="display: block; font-weight: 700; font-size: 0.85rem; margin-bottom: 0.35rem; color: #334155;">Catatan / Keterangan (Opsional)</label>
                    <input type="text" name="notes" class="form-control" placeholder="Contoh: Deposit terapi via transfer">
                </div>
            </div>

            <div style="display: flex; gap: 0.75rem; justify-content: flex-end; border-top: 1px solid #e2e8f0; padding: 0.85rem 1.5rem; background: #f8fafc; flex-shrink: 0;">
                <button type="button" id="btnCancelDepositModal" class="btn btn-secondary" style="font-weight: 700;">Batal</button>
                <button type="submit" class="btn btn-success" style="font-weight: 700; background: #059669; border-color: #059669;">
                    💾 Simpan Top-Up Deposit
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('patientModal');
    const btnOpenAdd = document.getElementById('btnOpenAddPatientModal');
    const btnClose = document.getElementById('btnClosePatientModal');
    const btnCancel = document.getElementById('btnCancelPatientModal');
    const form = document.getElementById('patientForm');
    const modalTitle = document.getElementById('patientModalTitle');

    const inpId = document.getElementById('inpPatientId');
    const inpName = document.getElementById('inpPatientName');
    const inpPhone = document.getElementById('inpPatientPhone');
    const inpGender = document.getElementById('inpPatientGender');
    const inpNik = document.getElementById('inpPatientNik');
    const inpBirthDate = document.getElementById('inpPatientBirthDate');
    const inpAddress = document.getElementById('inpPatientAddress');
    const inpMedicalHistory = document.getElementById('inpPatientMedicalHistory');
    const inpEmail = document.getElementById('inpPatientEmail');
    const inpPassword = document.getElementById('inpPatientPassword');

    function openModal(isEdit = false, data = null) {
        if (isEdit && data) {
            modalTitle.textContent = '✏️ Edit Data Pasien: ' + (data.name || '');
            inpId.value = data.id || '0';
            inpName.value = data.name || '';
            inpPhone.value = data.phone || '';
            inpGender.value = data.gender || 'L';
            inpNik.value = data.nik || '';
            inpBirthDate.value = data.birth_date || '';
            inpAddress.value = data.address || '';
            inpMedicalHistory.value = data.medical_history || '';
            if (inpEmail) inpEmail.value = data.user_email || '';
            if (inpPassword) inpPassword.value = '';
        } else {
            modalTitle.textContent = '➕ Tambah Pasien Baru';
            form.reset();
            inpId.value = '0';
            if (inpPassword) inpPassword.value = 'klinik123';
        }
        modal.style.display = 'flex';
        inpName.focus();
    }

    function closeModal() {
        modal.style.display = 'none';
    }

    if (btnOpenAdd) {
        btnOpenAdd.addEventListener('click', function () {
            openModal(false);
        });
    }

    if (btnClose) btnClose.addEventListener('click', closeModal);
    if (btnCancel) btnCancel.addEventListener('click', closeModal);

    if (form) {
        form.addEventListener('submit', function (e) {
            const name = (inpName ? inpName.value : '').trim();
            const phone = (inpPhone ? inpPhone.value : '').trim();
            const nik = (inpNik ? inpNik.value : '').trim();

            if (!name) {
                e.preventDefault();
                alert('Nama lengkap pasien wajib diisi.');
                if (inpName) inpName.focus();
                return false;
            }

            if (!phone && !nik) {
                e.preventDefault();
                alert('Wajib mengisi salah satu: Nomor WhatsApp/HP atau NIK (untuk pasien lansia tanpa HP).');
                if (inpPhone) inpPhone.focus();
                return false;
            }
        });
    }

    modal.addEventListener('click', function (e) {
        if (e.target === modal) closeModal();
    });

    document.querySelectorAll('.btn-edit-patient').forEach(function (btn) {
        btn.addEventListener('click', function () {
            try {
                const data = JSON.parse(btn.getAttribute('data-patient'));
                openModal(true, data);
            } catch (e) {
                console.error(e);
            }
        });
    });

    // Top-Up Deposit Modal Logic
    const depModal = document.getElementById('depositModal');
    const depPatientId = document.getElementById('depPatientId');
    const depPatientName = document.getElementById('depPatientName');
    const depCurrentBalance = document.getElementById('depCurrentBalance');
    const depAmount = document.getElementById('depAmount');
    const btnCloseDep = document.getElementById('btnCloseDepositModal');
    const btnCancelDep = document.getElementById('btnCancelDepositModal');

    function closeDepositModal() {
        if (depModal) depModal.style.display = 'none';
    }

    if (btnCloseDep) btnCloseDep.addEventListener('click', closeDepositModal);
    if (btnCancelDep) btnCancelDep.addEventListener('click', closeDepositModal);

    if (depModal) {
        depModal.addEventListener('click', function (e) {
            if (e.target === depModal) closeDepositModal();
        });
    }

    document.querySelectorAll('.btn-topup-deposit').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const id = btn.getAttribute('data-id');
            const name = btn.getAttribute('data-name');
            const phone = btn.getAttribute('data-phone');
            const balance = parseFloat(btn.getAttribute('data-balance') || '0');

            if (depPatientId) depPatientId.value = id;
            if (depPatientName) depPatientName.textContent = name + ' (' + phone + ')';
            if (depCurrentBalance) depCurrentBalance.textContent = 'Saldo Saat Ini: Rp ' + balance.toLocaleString('id-ID');
            if (depAmount) {
                depAmount.value = '';
                setTimeout(() => depAmount.focus(), 100);
            }

            if (depModal) depModal.style.display = 'flex';
        });
    });

    document.querySelectorAll('.btn-quick-topup').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const val = btn.getAttribute('data-val');
            if (depAmount && val) {
                depAmount.value = val;
            }
        });
    });
});
</script>

