<?php
$patientIdFormatted = !empty($patient['id']) ? 'RM-' . str_pad((string)$patient['id'], 5, '0', STR_PAD_LEFT) : 'RM-BARU';
$patientName = $patient['name'] ?? ($user['name'] ?? 'Pasien');
$patientPhone = $patient['phone'] ?? ($user['phone'] ?? '');
$patientGender = $patient['gender'] ?? 'L';
$patientNik = $patient['nik'] ?? '';
$patientBirthDate = $patient['birth_date'] ?? '';
$patientAddress = $patient['address'] ?? '';
$patientMedicalHistory = $patient['medical_history'] ?? '';
$patientDeposit = (float)($patient['deposit_balance'] ?? 0);
$joinDate = !empty($patient['created_at']) ? date('d M Y', strtotime($patient['created_at'])) : date('d M Y');

$age = null;
if (!empty($patientBirthDate)) {
    try {
        $age = (new DateTime($patientBirthDate))->diff(new DateTime())->y;
    } catch (\Exception $e) {
        $age = null;
    }
}
?>

<div class="container" style="padding-top: 1.5rem; padding-bottom: 3.5rem;">

    <!-- ======================================================== -->
    <!-- 1. HEADER BANNER                                         -->
    <!-- ======================================================== -->
    <div class="card" style="margin-bottom: 1.5rem; background: linear-gradient(135deg, #ffffff 0%, #f0fdf4 100%); border: 1px solid #bbf7d0; border-left: 5px solid #059669; padding: 1.5rem; box-shadow: 0 4px 14px rgba(5, 150, 105, 0.08);">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1.25rem;">
            <div style="display: flex; align-items: center; gap: 1rem;">
                <div style="width: 62px; height: 62px; border-radius: 50%; background: #dcfce7; color: #059669; font-size: 2rem; display: flex; align-items: center; justify-content: center; flex-shrink: 0; box-shadow: 0 4px 10px rgba(5,150,105,0.2); border: 2px solid #86efac;">
                    👤
                </div>
                <div>
                    <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap; margin-bottom: 0.25rem;">
                        <h1 style="font-size: 1.5rem; font-weight: 800; color: #065f46; margin: 0; line-height: 1.2;">
                            Profil &amp; Identitas Pasien
                        </h1>
                        <span class="badge badge-available" style="font-size: 0.72rem; padding: 0.25rem 0.6rem; font-weight: 800;">
                            <?= htmlspecialchars($patientIdFormatted) ?>
                        </span>
                    </div>
                    <p style="font-size: 0.88rem; color: #047857; margin: 0; opacity: 0.95;">
                        Kelola informasi pribadi, nomor kontak WhatsApp, alamat, catatan medis dasar, serta keamanan akun Anda.
                    </p>
                </div>
            </div>
            <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
                <a href="<?= \App\Config\App::baseUrl('/patient/dashboard') ?>" class="btn btn-secondary" style="padding: 0.65rem 1.15rem; font-weight: 700;">
                    📊 Dashboard Antrean
                </a>
                <a href="<?= \App\Config\App::baseUrl('/patient/deposit') ?>" class="btn btn-secondary" style="padding: 0.65rem 1.15rem; font-weight: 700; background: #fffbeb; border-color: #fde68a; color: #b45309;">
                    💰 Saldo Deposit
                </a>
                <a href="<?= \App\Config\App::baseUrl('/booking') ?>" class="btn btn-primary" style="padding: 0.65rem 1.25rem; font-weight: 700; box-shadow: 0 4px 10px rgba(5,150,105,0.25);">
                    📅 + Pendaftaran Baru
                </a>
            </div>
        </div>
    </div>

    <!-- ======================================================== -->
    <!-- 2. MAIN LAYOUT: DIGITAL CARD (LEFT) & FORM (RIGHT)        -->
    <!-- ======================================================== -->
    <div style="display: grid; grid-template-columns: 360px 1fr; gap: 1.75rem; align-items: start;" class="profile-layout-grid">

        <!-- ==================================================== -->
        <!-- LEFT COLUMN: DIGITAL ID CARD & SUMMARY STATS         -->
        <!-- ==================================================== -->
        <div style="display: flex; flex-direction: column; gap: 1.25rem;">

            <!-- Digital Patient ID Card -->
            <div style="background: linear-gradient(135deg, #064e3b 0%, #059669 65%, #10b981 100%); border-radius: 18px; padding: 1.5rem; color: #ffffff; box-shadow: 0 10px 25px -5px rgba(5, 150, 105, 0.4); position: relative; overflow: hidden; border: 1px solid rgba(255,255,255,0.2);">
                <!-- Background Graphic Accents -->
                <div style="position: absolute; right: -30px; bottom: -30px; width: 140px; height: 140px; border-radius: 50%; background: rgba(255,255,255,0.08); pointer-events: none;"></div>
                <div style="position: absolute; right: 20px; top: -40px; width: 100px; height: 100px; border-radius: 50%; background: rgba(255,255,255,0.05); pointer-events: none;"></div>

                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem;">
                    <div style="display: flex; align-items: center; gap: 0.6rem;">
                        <img src="<?= \App\Config\App::asset('/images/logo.jpg') ?>" alt="Logo Klinik" style="width: 32px; height: 32px; border-radius: 50%; border: 1.5px solid #ffffff; object-fit: cover;">
                        <div>
                            <div style="font-size: 0.78rem; font-weight: 800; letter-spacing: 0.05em; text-transform: uppercase;">Klinik Dr. Lenny Tandya</div>
                            <div style="font-size: 0.65rem; opacity: 0.85;">Akupunktur &amp; Terapi Medik</div>
                        </div>
                    </div>
                    <span style="font-size: 0.65rem; background: rgba(255,255,255,0.2); padding: 0.2rem 0.55rem; border-radius: 6px; font-weight: 700; letter-spacing: 0.05em;">
                        MEMBER RESMI
                    </span>
                </div>

                <div style="margin-bottom: 1.25rem;">
                    <div style="font-size: 0.68rem; opacity: 0.8; text-transform: uppercase; letter-spacing: 0.08em; font-weight: 700;">Nomor Rekam Medis (RM)</div>
                    <div style="font-size: 1.45rem; font-weight: 900; letter-spacing: 0.1em; font-family: monospace; text-shadow: 0 2px 4px rgba(0,0,0,0.15);">
                        <?= htmlspecialchars($patientIdFormatted) ?>
                    </div>
                </div>

                <div style="margin-bottom: 1rem;">
                    <div style="font-size: 1.15rem; font-weight: 800; line-height: 1.2; margin-bottom: 0.25rem;">
                        <?= htmlspecialchars($patientName) ?>
                    </div>
                    <div style="font-size: 0.8rem; opacity: 0.9; display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                        <span>📱 <?= htmlspecialchars($patientPhone) ?></span>
                        <?php if (!empty($patientNik)): ?>
                            <span>•</span>
                            <span style="font-family: monospace;">🪪 <?= htmlspecialchars($patientNik) ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <div style="border-top: 1px solid rgba(255,255,255,0.2); padding-top: 0.75rem; display: flex; justify-content: space-between; align-items: center; font-size: 0.72rem; opacity: 0.9;">
                    <div>
                        <span>Terdaftar: </span>
                        <strong><?= htmlspecialchars($joinDate) ?></strong>
                    </div>
                    <div>
                        <span>Status: </span>
                        <strong style="color: #a7f3d0;">AKTIF</strong>
                    </div>
                </div>
            </div>

            <!-- Quick Stats Card -->
            <div class="card" style="padding: 1.25rem; border: 1px solid #e2e8f0; box-shadow: 0 2px 8px rgba(0,0,0,0.03);">
                <h4 style="margin: 0 0 1rem 0; font-size: 0.95rem; font-weight: 800; color: #1e293b; display: flex; align-items: center; gap: 0.4rem;">
                    <span>📊</span> Ringkasan Layanan &amp; Deposit
                </h4>
                
                <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                    <!-- Saldo Deposit -->
                    <div style="display: flex; justify-content: space-between; align-items: center; background: #fffbeb; padding: 0.75rem 1rem; border-radius: 8px; border: 1px solid #fde68a;">
                        <div>
                            <div style="font-size: 0.72rem; font-weight: 700; color: #92400e; text-transform: uppercase;">Saldo Deposit Aktif</div>
                            <div style="font-size: 1.15rem; font-weight: 900; color: #b45309;">
                                Rp <?= number_format($patientDeposit, 0, ',', '.') ?>
                            </div>
                        </div>
                        <a href="<?= \App\Config\App::baseUrl('/patient/deposit') ?>" class="btn btn-sm" style="background: #f59e0b; color: white; font-weight: 700; font-size: 0.75rem; padding: 0.35rem 0.65rem; border: none;">
                            Mutasi &rarr;
                        </a>
                    </div>

                    <!-- Total Kunjungan -->
                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 0.6rem 0.85rem; background: #f8fafc; border-radius: 8px; border: 1px solid #e2e8f0;">
                        <span style="font-size: 0.82rem; color: #64748b; font-weight: 600;">Total Riwayat Kunjungan</span>
                        <span style="font-weight: 800; color: #0f172a; font-size: 0.9rem;"><?= (int)($totalVisits ?? 0) ?> Kali</span>
                    </div>

                    <!-- Sesi Akupunktur -->
                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 0.6rem 0.85rem; background: #f8fafc; border-radius: 8px; border: 1px solid #e2e8f0;">
                        <span style="font-size: 0.82rem; color: #64748b; font-weight: 600;">Sesi Akupunktur (dr. Lenny)</span>
                        <span style="font-weight: 800; color: #059669; font-size: 0.9rem;"><?= (int)($totalAcup ?? 0) ?> Sesi</span>
                    </div>

                    <!-- Sesi Fisioterapi -->
                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 0.6rem 0.85rem; background: #f8fafc; border-radius: 8px; border: 1px solid #e2e8f0;">
                        <span style="font-size: 0.82rem; color: #64748b; font-weight: 600;">Kontrol Fisioterapi</span>
                        <span style="font-weight: 800; color: #0284c7; font-size: 0.9rem;"><?= (int)($totalPhysio ?? 0) ?> Sesi</span>
                    </div>
                </div>
            </div>

            <!-- Medical Privacy Card -->
            <div class="card" style="padding: 1.15rem; background: #f0fdf4; border: 1px solid #bbf7d0; font-size: 0.82rem; color: #166534; line-height: 1.45;">
                <div style="font-weight: 800; margin-bottom: 0.35rem; display: flex; align-items: center; gap: 0.35rem;">
                    <span>🛡️</span> Kerahasiaan Data Medis Pasien
                </div>
                Data rekam medis akupunktur &amp; fisioterapi Anda dilindungi oleh kode etik kedokteran klinik. Informasi hanya dipergunakan untuk keperluan terapi dan pengobatan klinis.
            </div>

        </div>

        <!-- ==================================================== -->
        <!-- RIGHT COLUMN: PROFILE & CREDENTIALS EDIT FORM        -->
        <!-- ==================================================== -->
        <div>
            <form action="<?= \App\Config\App::baseUrl('/patient/profile') ?>" method="POST" id="profileForm">
                
                <!-- Card 1: Data Identitas Pasien -->
                <div class="card" style="margin-bottom: 1.5rem; border-top: 4px solid #059669; box-shadow: 0 4px 14px rgba(0,0,0,0.04);">
                    <div class="card-header" style="background: #f8fafc; padding: 1.15rem 1.5rem; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center;">
                        <div>
                            <h3 style="margin: 0; font-size: 1.15rem; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 0.4rem;">
                                <span>📋</span> Formulir Data Pribadi Pasien
                            </h3>
                            <div style="font-size: 0.8rem; color: #64748b; margin-top: 0.15rem;">
                                Pastikan nama dan nomor WhatsApp sesuai untuk validasi pemanggilan antrean klinik.
                            </div>
                        </div>
                    </div>
                    
                    <div class="card-body" style="padding: 1.5rem;">
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.25rem;" class="form-grid-responsive">
                            
                            <!-- Nama Lengkap -->
                            <div>
                                <label class="form-label" style="font-weight: 700; font-size: 0.85rem; color: #334155;">
                                    Nama Lengkap Pasien <span style="color: #ef4444;">*</span>
                                </label>
                                <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($patientName) ?>" placeholder="Contoh: Dewi Sartika" required style="font-weight: 600;">
                                <small style="color: #64748b; font-size: 0.72rem;">Nama yang tertera pada tiket antrean &amp; rekam medis.</small>
                            </div>

                            <!-- Nomor WhatsApp / HP -->
                            <div>
                                <label class="form-label" style="font-weight: 700; font-size: 0.85rem; color: #334155;">
                                    Nomor WhatsApp / HP <span style="color: #ef4444;">*</span>
                                </label>
                                <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($patientPhone) ?>" placeholder="Contoh: 081234567890" required style="font-weight: 600;">
                                <small style="color: #64748b; font-size: 0.72rem;">Digunakan untuk notifikasi tiket antrean &amp; chatbot WA.</small>
                            </div>

                            <!-- NIK KTP (16 Digit) -->
                            <div>
                                <label class="form-label" style="font-weight: 700; font-size: 0.85rem; color: #334155;">
                                    NIK KTP (16 Digit)
                                </label>
                                <input type="text" name="nik" class="form-control" value="<?= htmlspecialchars($patientNik) ?>" placeholder="16 digit angka KTP" maxlength="16" style="font-family: monospace;">
                                <small style="color: #64748b; font-size: 0.72rem;">Nomor Induk Kependudukan untuk kelengkapan administrasi klinik.</small>
                            </div>

                            <!-- Jenis Kelamin -->
                            <div>
                                <label class="form-label" style="font-weight: 700; font-size: 0.85rem; color: #334155;">
                                    Jenis Kelamin <span style="color: #ef4444;">*</span>
                                </label>
                                <select name="gender" class="form-control" required style="font-weight: 600;">
                                    <option value="L" <?= $patientGender === 'L' ? 'selected' : '' ?>>👨 Laki-laki (L)</option>
                                    <option value="P" <?= $patientGender === 'P' ? 'selected' : '' ?>>👩 Perempuan (P)</option>
                                </select>
                            </div>

                            <!-- Tanggal Lahir -->
                            <div style="grid-column: 1 / -1;">
                                <label class="form-label" style="font-weight: 700; font-size: 0.85rem; color: #334155;">
                                    Tanggal Lahir
                                </label>
                                <div style="display: flex; align-items: center; gap: 1rem; flex-wrap: wrap;">
                                    <input type="date" name="birth_date" class="form-control" value="<?= htmlspecialchars($patientBirthDate) ?>" style="max-width: 260px;">
                                    <?php if ($age !== null): ?>
                                        <span class="badge" style="background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; font-weight: 700; padding: 0.45rem 0.75rem;">
                                            🎂 Usia: <?= $age ?> Tahun
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <small style="color: #64748b; font-size: 0.72rem;">Membantu dokter menentukan dosis terapi &amp; titik akupunktur yang tepat.</small>
                            </div>

                            <!-- Alamat Domisili -->
                            <div style="grid-column: 1 / -1;">
                                <label class="form-label" style="font-weight: 700; font-size: 0.85rem; color: #334155;">
                                    Alamat Domisili Tempat Tinggal
                                </label>
                                <textarea name="address" class="form-control" rows="3" placeholder="Contoh: Jl. Diponegoro No. 12, RT 02/RW 03, Jakarta Pusat..."><?= htmlspecialchars($patientAddress) ?></textarea>
                            </div>

                            <!-- Riwayat Penyakit Dasar / Catatan Alergi -->
                            <div style="grid-column: 1 / -1;">
                                <label class="form-label" style="font-weight: 700; font-size: 0.85rem; color: #334155;">
                                    Riwayat Penyakit Dasar / Catatan Alergi Pasien
                                </label>
                                <textarea name="medical_history" class="form-control" rows="2" placeholder="Contoh: Alergi obat pereda nyeri tertentu, ada riwayat hipertensi, pasang ring jantung, dll."><?= htmlspecialchars($patientMedicalHistory) ?></textarea>
                                <small style="color: #b45309; font-size: 0.72rem; font-weight: 600;">⚠️ Informasi penting untuk kewaspadaan dan keselamatan tindakan terapi medis.</small>
                            </div>

                        </div>
                    </div>
                </div>

                <!-- Card 2: Pengaturan Akun & Keamanan Login -->
                <div class="card" style="margin-bottom: 2rem; border-top: 4px solid #0284c7; box-shadow: 0 4px 14px rgba(0,0,0,0.04);">
                    <div class="card-header" style="background: #f8fafc; padding: 1.15rem 1.5rem; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center;">
                        <div>
                            <h3 style="margin: 0; font-size: 1.15rem; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 0.4rem;">
                                <span>🔐</span> Pengaturan Akun &amp; Kata Sandi Login
                            </h3>
                            <div style="font-size: 0.8rem; color: #64748b; margin-top: 0.15rem;">
                                Anda dapat login menggunakan Nomor WhatsApp atau Email dengan kata sandi terdaftar.
                            </div>
                        </div>
                    </div>

                    <div class="card-body" style="padding: 1.5rem;">
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.25rem;" class="form-grid-responsive">
                            
                            <!-- Email Akun -->
                            <div style="grid-column: 1 / -1;">
                                <label class="form-label" style="font-weight: 700; font-size: 0.85rem; color: #334155;">
                                    Alamat Email Login
                                </label>
                                <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email'] ?? '') ?>" placeholder="contoh: pasien@gmail.com" required style="max-width: 480px;">
                                <small style="color: #64748b; font-size: 0.72rem;">Email yang digunakan untuk masuk ke portal pasien.</small>
                            </div>

                            <!-- Kata Sandi Baru -->
                            <div>
                                <label class="form-label" style="font-weight: 700; font-size: 0.85rem; color: #334155;">
                                    Kata Sandi Baru (Opsional)
                                </label>
                                <input type="password" name="new_password" class="form-control" placeholder="Minimal 6 karakter" minlength="6">
                                <small style="color: #64748b; font-size: 0.72rem;">Kosongkan jika tidak ingin mengubah kata sandi.</small>
                            </div>

                            <!-- Konfirmasi Kata Sandi Baru -->
                            <div>
                                <label class="form-label" style="font-weight: 700; font-size: 0.85rem; color: #334155;">
                                    Konfirmasi Kata Sandi Baru
                                </label>
                                <input type="password" name="confirm_password" class="form-control" placeholder="Ulangi kata sandi baru" minlength="6">
                            </div>

                        </div>
                    </div>
                </div>

                <!-- Action Submit Button Bar -->
                <div style="display: flex; justify-content: flex-end; align-items: center; gap: 1rem; flex-wrap: wrap;">
                    <a href="<?= \App\Config\App::baseUrl('/patient/dashboard') ?>" class="btn btn-secondary" style="padding: 0.75rem 1.5rem; font-weight: 700;">
                        Batal
                    </a>
                    <button type="submit" class="btn btn-primary" style="padding: 0.75rem 2rem; font-weight: 800; font-size: 1rem; box-shadow: 0 4px 12px rgba(5,150,105,0.3);">
                        💾 Simpan Perubahan Profil Pasien
                    </button>
                </div>

            </form>
        </div>

    </div>

</div>

<style>
@media (max-width: 900px) {
    .profile-layout-grid {
        grid-template-columns: 1fr !important;
    }
}
@media (max-width: 640px) {
    .form-grid-responsive {
        grid-template-columns: 1fr !important;
    }
    .form-grid-responsive > div {
        grid-column: 1 / -1 !important;
    }
}
</style>
