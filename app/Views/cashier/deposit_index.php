<style>
/* Equal Height Grid Layout for Top-Up Deposit */
.deposit-grid-layout {
    display: grid;
    grid-template-columns: 1.15fr 1fr;
    gap: 1.5rem;
    align-items: stretch;
}

.deposit-col-left,
.deposit-col-right {
    min-width: 0;
    max-width: 100%;
    width: 100%;
    box-sizing: border-box;
    display: flex;
    flex-direction: column;
}

.deposit-card-equal {
    height: 100%;
    display: flex;
    flex-direction: column;
    box-shadow: 0 4px 15px rgba(0,0,0,0.04);
}

.deposit-recent-body {
    flex: 1;
    display: flex;
    flex-direction: column;
    overflow-y: auto;
}

.recent-topup-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.9rem 1.25rem;
    border-bottom: 1px solid #f1f5f9;
    transition: background 0.15s ease;
}

.recent-topup-item:hover {
    background: #f8fafc;
}

/* Live Search Combobox Styling */
.patient-search-combobox {
    position: relative;
    width: 100%;
}
.patient-search-dropdown {
    scrollbar-width: thin;
    scrollbar-color: #cbd5e1 #f8fafc;
}
.patient-search-dropdown::-webkit-scrollbar {
    width: 6px;
}
.patient-search-dropdown::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 4px;
}
.patient-dropdown-item {
    transition: background 0.15s ease;
}
.patient-dropdown-item:hover {
    background: #f0fdf4 !important;
}

/* Cara Kerja Sistem Full-Width Layout Below Cards */
.deposit-guide-card {
    margin-top: 1.5rem;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-left: 5px solid #059669;
    border-radius: 12px;
    padding: 1.35rem 1.5rem;
    box-shadow: 0 4px 15px rgba(0,0,0,0.03);
}

.deposit-guide-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 1.25rem;
}

.deposit-guide-item {
    display: flex;
    gap: 0.85rem;
    align-items: flex-start;
    background: #f8fafc;
    border: 1px solid #f1f5f9;
    border-radius: 10px;
    padding: 1rem;
    transition: transform 0.15s ease, box-shadow 0.15s ease;
}

.deposit-guide-item:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 10px rgba(0,0,0,0.04);
}

/* Mobile & Tablet Responsiveness */
@media (max-width: 992px) {
    .deposit-grid-layout {
        display: flex !important;
        flex-direction: column !important;
        gap: 1.25rem !important;
    }
    .deposit-col-left,
    .deposit-col-right {
        width: 100% !important;
    }
    .deposit-card-equal {
        height: auto !important;
    }
    .deposit-guide-grid {
        grid-template-columns: 1fr !important;
        gap: 0.85rem !important;
    }
}

@media (max-width: 640px) {
    .header-action-group {
        width: 100%;
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
        margin-top: 0.75rem;
    }
    .header-action-group .btn {
        width: 100%;
        text-align: center;
        justify-content: center;
    }
    .quick-amount-group button {
        flex: 1 1 calc(33.333% - 0.4rem);
        padding: 0.45rem 0.2rem !important;
        font-size: 0.78rem !important;
        text-align: center;
    }
    .recent-topup-item {
        flex-wrap: wrap;
        gap: 0.5rem;
        padding: 0.75rem 1rem;
    }
    .deposit-btn-actions {
        flex-direction: column-reverse;
        width: 100%;
    }
    .deposit-btn-actions .btn {
        width: 100%;
        text-align: center;
        justify-content: center;
    }
}
</style>

<div style="padding-top: 1rem; padding-bottom: 3rem;">

    <!-- Header Banner -->
    <div class="card" style="margin-bottom: 1.5rem; background: linear-gradient(135deg, #ffffff 0%, #f0fdf4 100%); border-left: 5px solid #059669; padding: 1.5rem; box-shadow: 0 4px 12px rgba(5,150,105,0.06);">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.25rem;">
                    <span style="font-size: 1.75rem;">💰</span>
                    <h1 style="font-size: 1.5rem; font-weight: 800; color: #0f172a; margin: 0;">
                        Top-Up Saldo Deposit Pasien
                    </h1>
                </div>
                <p style="font-size: 0.88rem; color: #64748b; margin: 0;">
                    Kelola pengisian saldo deposit pasien untuk mempermudah pembayaran paket terapi, akupunktur, dan tindakan medis berkelanjutan.
                </p>
            </div>
            <div class="header-action-group">
                <?php
                    $rolePrefix = (($user['role'] ?? 'admin') === 'admin') ? '/admin' : '/receptionist';
                    $isAdmin = (($user['role'] ?? (\App\Services\AuthService::user()['role'] ?? 'admin')) === 'admin');
                ?>
                <a href="<?= \App\Config\App::baseUrl($rolePrefix . '/deposit/history') ?>" class="btn btn-sm btn-secondary" style="font-weight: 700;">
                    📋 Riwayat Saldo Deposit
                </a>
                <a href="<?= \App\Config\App::baseUrl($rolePrefix . '/cashier') ?>" class="btn btn-sm btn-primary" style="font-weight: 700;">
                    🧾 Meja Kasir (E-Nota)
                </a>
            </div>
        </div>
    </div>

    <!-- Quick Stats Grid (Khusus Admin, disembunyikan untuk Resepsionis) -->
    <?php if ($isAdmin): ?>
    <div class="grid-4" style="margin-bottom: 1.75rem;">
        <div class="card" style="padding: 1.15rem 1.25rem; display: flex; align-items: center; gap: 1rem; border-left: 4px solid #059669;">
            <div style="font-size: 1.85rem; background: #ecfdf5; width: 48px; height: 48px; border-radius: 10px; display: flex; align-items: center; justify-content: center; border: 1px solid #a7f3d0;">💰</div>
            <div>
                <div style="font-size: 1.25rem; font-weight: 900; color: #059669; line-height: 1.1;">
                    Rp <?= number_format($stats['total_balance'] ?? 0, 0, ',', '.') ?>
                </div>
                <div style="font-size: 0.78rem; font-weight: 700; color: #64748b; text-transform: uppercase; margin-top: 0.2rem;">Total Saldo Pasien Aktif</div>
            </div>
        </div>

        <div class="card" style="padding: 1.15rem 1.25rem; display: flex; align-items: center; gap: 1rem; border-left: 4px solid #0284c7;">
            <div style="font-size: 1.85rem; background: #eff6ff; width: 48px; height: 48px; border-radius: 10px; display: flex; align-items: center; justify-content: center; border: 1px solid #bfdbfe;">👥</div>
            <div>
                <div style="font-size: 1.4rem; font-weight: 900; color: #0284c7; line-height: 1.1;">
                    <?= number_format($stats['active_patients_count'] ?? 0, 0, ',', '.') ?> Pasien
                </div>
                <div style="font-size: 0.78rem; font-weight: 700; color: #64748b; text-transform: uppercase; margin-top: 0.2rem;">Memiliki Saldo Deposit</div>
            </div>
        </div>

        <div class="card" style="padding: 1.15rem 1.25rem; display: flex; align-items: center; gap: 1rem; border-left: 4px solid #10b981;">
            <div style="font-size: 1.85rem; background: #f0fdf4; width: 48px; height: 48px; border-radius: 10px; display: flex; align-items: center; justify-content: center; border: 1px solid #bbf7d0;">📈</div>
            <div>
                <div style="font-size: 1.25rem; font-weight: 900; color: #047857; line-height: 1.1;">
                    Rp <?= number_format($stats['today_topup'] ?? 0, 0, ',', '.') ?>
                </div>
                <div style="font-size: 0.78rem; font-weight: 700; color: #64748b; text-transform: uppercase; margin-top: 0.2rem;">Top-Up Masuk Hari Ini</div>
            </div>
        </div>

        <div class="card" style="padding: 1.15rem 1.25rem; display: flex; align-items: center; gap: 1rem; border-left: 4px solid #d97706;">
            <div style="font-size: 1.85rem; background: #fffbeb; width: 48px; height: 48px; border-radius: 10px; display: flex; align-items: center; justify-content: center; border: 1px solid #fde68a;">📉</div>
            <div>
                <div style="font-size: 1.25rem; font-weight: 900; color: #b45309; line-height: 1.1;">
                    Rp <?= number_format($stats['today_deducted'] ?? 0, 0, ',', '.') ?>
                </div>
                <div style="font-size: 0.78rem; font-weight: 700; color: #64748b; text-transform: uppercase; margin-top: 0.2rem;">Terpotong di Kasir Hari Ini</div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Main Form & Recent Activity Layout (Responsive Grid) -->
    <div class="deposit-grid-layout">
        
        <!-- LEFT: FORM TOP-UP -->
        <div class="deposit-col-left" style="overflow: visible !important;">
            <div class="card deposit-card-equal" style="box-shadow: 0 4px 15px rgba(0,0,0,0.04); border-top: 4px solid #059669; overflow: visible !important; position: relative;">
                <div class="card-header" style="background: #f8fafc; padding: 1.15rem 1.5rem;">
                    <h2 style="font-size: 1.15rem; font-weight: 800; color: #0f172a; margin: 0; display: flex; align-items: center; gap: 0.5rem;">
                        <span>📝</span> Formulir Pengisian Saldo Deposit
                    </h2>
                </div>
                <div class="card-body" style="padding: 1.5rem; display: flex; flex-direction: column; flex: 1; overflow: visible !important; position: relative;">
                    <form action="<?= \App\Config\App::baseUrl('/deposit/topup') ?>" method="POST" id="mainTopupForm" onsubmit="return validateDepositForm();" style="display: flex; flex-direction: column; flex: 1; justify-content: space-between;">
                        <input type="hidden" name="redirect_to" value="<?= $rolePrefix ?>/deposit/history">

                        <div>
                            <!-- 1. Searchable Patient Combobox -->
                            <div style="margin-bottom: 1.25rem; position: relative;">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.4rem;">
                                    <label class="form-label" style="font-weight: 700; font-size: 0.9rem; color: #1e293b; margin: 0;">
                                        Pilih Pasien yang Top-Up *
                                    </label>
                                    <span style="font-size: 0.75rem; color: #059669; font-weight: 700; background: #ecfdf5; padding: 2px 8px; border-radius: 999px; border: 1px solid #a7f3d0;">
                                        🔍 Pencarian Cepat Aktif
                                    </span>
                                </div>

                                <!-- Hidden input for form submission -->
                                <input type="hidden" name="patient_id" id="selectedPatientId" value="<?= !empty($preloadedPatient) ? (int)$preloadedPatient['id'] : '' ?>" required>
                                
                                <!-- Hidden select element kept in DOM for backwards compatibility -->
                                <select id="patientSelect" style="display: none;">
                                    <option value="">-- Cari / Pilih Pasien Terdaftar --</option>
                                    <?php foreach ($patients as $p): ?>
                                        <option value="<?= (int) $p['id'] ?>"
                                                data-name="<?= htmlspecialchars((string)($p['name'] ?? '')) ?>"
                                                data-phone="<?= htmlspecialchars((string)($p['phone'] ?? '')) ?>"
                                                data-nik="<?= htmlspecialchars((string)($p['nik'] ?? '')) ?>"
                                                data-balance="<?= (float) ($p['deposit_balance'] ?? 0) ?>"
                                                <?= ($preloadedPatient && (int)$preloadedPatient['id'] === (int)$p['id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars((string)($p['name'] ?? '')) ?> (<?= htmlspecialchars((string)(($p['phone'] ?? '') ?: ($p['nik'] ?? 'Tanpa HP'))) ?>) - Saldo: Rp <?= number_format((float)($p['deposit_balance'] ?? 0), 0, ',', '.') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>

                                <!-- Live Search Input & Dropdown -->
                                <div class="patient-search-combobox" style="position: relative; width: 100%; z-index: 60;">
                                    <div style="position: relative; display: flex; align-items: center;">
                                        <span style="position: absolute; left: 0.85rem; color: #059669; font-size: 1.05rem; pointer-events: none; z-index: 2;">🔍</span>
                                        <input type="text" 
                                               id="patientSearchInput" 
                                               class="form-control" 
                                               placeholder="Ketik nama pasien, nomor WhatsApp, atau NIK..." 
                                               autocomplete="off"
                                               style="padding-left: 2.6rem; padding-right: 2.4rem; font-weight: 600; width: 100%; height: 44px; border: 1.5px solid #cbd5e1; border-radius: 8px; font-size: 0.95rem; background: #ffffff;"
                                               value="<?= !empty($preloadedPatient) ? htmlspecialchars($preloadedPatient['name'] . ' (' . $preloadedPatient['phone'] . ')') : '' ?>"
                                               onfocus="this.select(); showPatientSearchDropdown();" 
                                               onclick="showPatientSearchDropdown()"
                                               oninput="filterPatientList(this.value)"
                                               onkeydown="handlePatientSearchKeydown(event)">
                                        <button type="button" 
                                                id="btnClearPatientSearch" 
                                                onclick="clearPatientSelection()" 
                                                style="position: absolute; right: 0.75rem; background: #e2e8f0; border: none; border-radius: 50%; width: 22px; height: 22px; display: <?= !empty($preloadedPatient) ? 'flex' : 'none' ?>; align-items: center; justify-content: center; font-size: 0.75rem; color: #475569; cursor: pointer; z-index: 2;" 
                                                title="Hapus / Ganti Pasien">✕</button>
                                    </div>

                                    <!-- Floating Dropdown Hasil Pencarian -->
                                    <div id="patientDropdownList" 
                                         class="patient-search-dropdown" 
                                         style="display: none; position: absolute; top: calc(100% + 4px); left: 0; right: 0; background: white; border: 2px solid #059669; border-radius: 10px; max-height: 280px; overflow-y: auto; z-index: 9999; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.2), 0 10px 10px -5px rgba(0, 0, 0, 0.08);">
                                    </div>
                                </div>
                            </div>

                            <!-- Selected Patient Live Profile Card -->
                            <div id="patientInfoCard" style="display: none; background: #f0fdf4; border: 1.5px solid #86efac; border-radius: 12px; padding: 1rem 1.25rem; margin-bottom: 1.25rem;">
                                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
                                    <div>
                                        <div style="font-weight: 800; font-size: 1.1rem; color: #0f172a;" id="infoPatientName">-</div>
                                        <div style="font-size: 0.82rem; color: #475569; margin-top: 0.15rem;">
                                            WhatsApp: <strong id="infoPatientPhone">-</strong>
                                            <span id="infoPatientNikContainer" style="margin-left: 0.5rem;">• NIK: <strong id="infoPatientNik">-</strong></span>
                                        </div>
                                    </div>
                                    <div style="text-align: right;">
                                        <div style="font-size: 0.75rem; text-transform: uppercase; font-weight: 700; color: #047857;">Saldo Saat Ini:</div>
                                        <div style="font-size: 1.35rem; font-weight: 900; color: #047857;" id="infoCurrentBalance">Rp 0</div>
                                    </div>
                                </div>
                            </div>

                            <!-- 2. Nominal Top-Up -->
                            <div style="margin-bottom: 1.25rem;">
                                <label class="form-label" style="font-weight: 700; font-size: 0.9rem; color: #1e293b;">
                                    Nominal Top-Up Deposit (Rp) *
                                </label>
                                <div style="display: flex; align-items: center; gap: 0.5rem;">
                                    <span style="font-weight: 900; font-size: 1.35rem; color: #0f172a;">Rp</span>
                                    <input type="number" name="amount" id="inputDepositAmount" class="form-control" required min="1000" step="any" placeholder="Contoh: 2000000" style="font-size: 1.35rem; font-weight: 900; color: #059669; letter-spacing: 0.02em;" oninput="updateBalancePreview()">
                                </div>

                                <!-- Quick Nominal Buttons -->
                                <div class="quick-amount-group" style="margin-top: 0.65rem;">
                                    <button type="button" class="btn btn-sm btn-secondary" onclick="setNominal(500000)">500 Rb</button>
                                    <button type="button" class="btn btn-sm btn-secondary" onclick="setNominal(1000000)">1 Juta</button>
                                    <button type="button" class="btn btn-sm btn-secondary" onclick="setNominal(2000000)" style="border-color: #059669; color: #059669; font-weight: 700;">2 Juta (Paket Sesi)</button>
                                    <button type="button" class="btn btn-sm btn-secondary" onclick="setNominal(3000000)">3 Juta</button>
                                    <button type="button" class="btn btn-sm btn-secondary" onclick="setNominal(5000000)">5 Juta</button>
                                    <button type="button" class="btn btn-sm btn-secondary" onclick="setNominal(10000000)">10 Juta</button>
                                </div>

                                <!-- Balance Simulation Banner -->
                                <div id="simulationBox" style="display: none; margin-top: 0.75rem; background: #ecfdf5; border: 1px dashed #059669; border-radius: 8px; padding: 0.65rem 1rem; font-size: 0.88rem; color: #065f46;">
                                    Saldo Baru Pasien Setelah Top-Up: <strong id="simulatedNewBalance" style="font-size: 1.05rem; color: #047857;">Rp 0</strong>
                                </div>
                            </div>

                            <!-- 3. Metode Pembayaran -->
                            <div style="margin-bottom: 1.25rem;">
                                <label class="form-label" style="font-weight: 700; font-size: 0.9rem; color: #1e293b;">
                                    Metode Pembayaran Deposit *
                                </label>
                                <select name="payment_method" class="form-control" required style="font-weight: 700; font-size: 0.95rem;">
                                    <option value="Transfer Bank" selected>🏦 Transfer Bank (BCA / Mandiri / BNI Klinik)</option>
                                    <option value="Tunai">💵 Tunai (Cash di Meja Kasir)</option>
                                    <option value="QRIS">📱 Scan QRIS Dinamis / Statis</option>
                                    <option value="Debit">💳 Kartu Debit / EDC</option>
                                </select>
                            </div>

                            <!-- 4. Catatan / Referensi -->
                            <div style="margin-bottom: 1rem;">
                                <label class="form-label" style="font-weight: 700; font-size: 0.9rem; color: #1e293b;">
                                    Catatan / Keterangan Pembayaran (Opsional)
                                </label>
                                <input type="text" name="notes" class="form-control" placeholder="Contoh: Transfer m-Banking BCA an Ibu Rina / Titip deposit 10 sesi">
                            </div>
                        </div>

                        <!-- Submit Button -->
                        <div class="deposit-btn-actions" style="display: flex; justify-content: flex-end; gap: 0.75rem; margin-top: 1.5rem; padding-top: 1rem; border-top: 1px solid #f1f5f9;">
                            <button type="reset" class="btn btn-sm btn-secondary" onclick="resetForm()">Reset</button>
                            <button type="submit" class="btn btn-sm btn-primary" style="padding: 0.55rem 1.15rem; font-weight: 700; font-size: 0.9rem; border-radius: 8px; box-shadow: 0 2px 6px rgba(5,150,105,0.2);">
                                💾 Simpan &amp; Tambahkan Saldo Deposit
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- RIGHT: TOP-UP TERAKHIR -->
        <div class="deposit-col-right">
            <div class="card deposit-card-equal" style="box-shadow: 0 4px 15px rgba(0,0,0,0.04); border-top: 4px solid #0284c7;">
                <div class="card-header" style="background: #f8fafc; padding: 1.15rem 1.25rem; display: flex; justify-content: space-between; align-items: center;">
                    <h3 style="font-size: 1.05rem; font-weight: 800; color: #0f172a; margin: 0; display: flex; align-items: center; gap: 0.4rem;">
                        <span>⚡</span> Top-Up Terakhir
                    </h3>
                    <a href="<?= \App\Config\App::baseUrl($rolePrefix . '/deposit/history') ?>" style="font-size: 0.8rem; font-weight: 700; color: #0284c7; text-decoration: none;">
                        Lihat Semua &rarr;
                    </a>
                </div>
                <div class="deposit-recent-body" style="padding: 0;">
                    <?php if (empty($recentTopups)): ?>
                        <div style="text-align: center; padding: 3rem 1rem; color: #64748b; margin: auto;">
                            <div style="font-size: 2.25rem; margin-bottom: 0.5rem;">💳</div>
                            <div style="font-weight: 700; font-size: 0.95rem; color: #334155;">Belum ada transaksi top-up terbaru.</div>
                            <div style="font-size: 0.82rem; color: #94a3b8; margin-top: 0.25rem;">Isi formulir di sebelah kiri untuk menambah saldo deposit pasien.</div>
                        </div>
                    <?php else: ?>
                        <div style="display: flex; flex-direction: column;">
                            <?php foreach ($recentTopups as $rt): ?>
                                <div class="recent-topup-item">
                                    <div style="min-width: 0; flex: 1; padding-right: 0.75rem;">
                                        <div style="font-weight: 800; color: #0f172a; font-size: 0.92rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                            <?= htmlspecialchars($rt['patient_name']) ?>
                                        </div>
                                        <div style="font-size: 0.78rem; color: #64748b; margin-top: 0.15rem; display: flex; align-items: center; gap: 0.4rem; flex-wrap: wrap;">
                                            <span><?= date('d/m/Y H:i', strtotime($rt['created_at'])) ?></span>
                                            <span>•</span>
                                            <span class="badge badge-available" style="font-size: 0.68rem; padding: 0.15rem 0.45rem; font-weight: 700;"><?= htmlspecialchars($rt['payment_method'] ?? 'Transfer') ?></span>
                                        </div>
                                    </div>
                                    <div style="text-align: right; flex-shrink: 0;">
                                        <div style="font-weight: 900; color: #059669; font-size: 1rem;">
                                            + Rp <?= number_format((float)$rt['amount'], 0, ',', '.') ?>
                                        </div>
                                        <div style="margin-top: 0.2rem;">
                                            <a href="<?= \App\Config\App::baseUrl('/deposit/receipt/' . $rt['id']) ?>" target="_blank" class="btn btn-xs btn-secondary" style="font-size: 0.72rem; padding: 0.2rem 0.5rem; font-weight: 600;">
                                                🖨️ Kwitansi
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
                <!-- Card Footer to anchor the bottom cleanly -->
                <div style="margin-top: auto; padding: 0.85rem 1.25rem; background: #f8fafc; border-top: 1px solid #f1f5f9; font-size: 0.8rem; color: #64748b; display: flex; align-items: center; justify-content: space-between; border-bottom-left-radius: 12px; border-bottom-right-radius: 12px;">
                    <span style="display: flex; align-items: center; gap: 0.4rem; font-weight: 600;">
                        <span style="color: #059669; font-size: 0.9rem;">●</span> Menampilkan <?= count($recentTopups) ?> transaksi terbaru
                    </span>
                    <a href="<?= \App\Config\App::baseUrl($rolePrefix . '/deposit/history') ?>" style="font-weight: 700; color: #0284c7; text-decoration: none; font-size: 0.8rem;">
                        Riwayat Lengkap &rarr;
                    </a>
                </div>
            </div>
        </div>

    </div>

    <!-- CARA KERJA SISTEM (BELOW THE 2 EQUAL-HEIGHT CARDS, FULL WIDTH) -->
    <div class="deposit-guide-card">
        <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 1rem;">
            <span style="font-size: 1.35rem;">💡</span>
            <h3 style="font-size: 1.05rem; font-weight: 800; color: #1e293b; margin: 0;">
                Cara Kerja Sistem Saldo Deposit:
            </h3>
        </div>
        <div class="deposit-guide-grid">
            <div class="deposit-guide-item">
                <div style="font-size: 1.35rem; background: #ecfdf5; border-radius: 8px; width: 42px; height: 42px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; border: 1px solid #a7f3d0;">💳</div>
                <div>
                    <strong style="font-size: 0.92rem; color: #0f172a; display: block; margin-bottom: 0.25rem;">Praktis &amp; Bebas Tunai</strong>
                    <span style="font-size: 0.83rem; color: #475569; line-height: 1.5;">Pasien yang telah mengisi saldo tidak perlu membawa uang tunai setiap kali kontrol terapi atau tindakan medis.</span>
                </div>
            </div>
            <div class="deposit-guide-item">
                <div style="font-size: 1.35rem; background: #eff6ff; border-radius: 8px; width: 42px; height: 42px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; border: 1px solid #bfdbfe;">⚡</div>
                <div>
                    <strong style="font-size: 0.92rem; color: #0f172a; display: block; margin-bottom: 0.25rem;">Potong Otomatis di Meja Kasir</strong>
                    <span style="font-size: 0.83rem; color: #475569; line-height: 1.5;">Petugas kasir cukup memilih metode pembayaran <em>"Potong Saldo Deposit"</em> saat checkout layanan terapi atau obat.</span>
                </div>
            </div>
            <div class="deposit-guide-item">
                <div style="font-size: 1.35rem; background: #fffbeb; border-radius: 8px; width: 42px; height: 42px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; border: 1px solid #fde68a;">📖</div>
                <div>
                    <strong style="font-size: 0.92rem; color: #0f172a; display: block; margin-bottom: 0.25rem;">Buku Besar Transparan</strong>
                    <span style="font-size: 0.83rem; color: #475569; line-height: 1.5;">Setiap penambahan saldo maupun pemotongan otomatis dicatat lengkap dengan timestamp, kwitansi, dan nama petugas.</span>
                </div>
            </div>
        </div>
    </div>

</div>

<script>
const allDepositPatients = <?= json_encode($patients, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
let selectedPatientId = <?= !empty($preloadedPatient) ? (int)$preloadedPatient['id'] : 0 ?>;
let selectedPatientName = <?= !empty($preloadedPatient) ? json_encode($preloadedPatient['name']) : "''" ?>;
let currentSelectedBalance = <?= !empty($preloadedPatient) ? (float)$preloadedPatient['deposit_balance'] : 0 ?>;

function escapeHtml(text) {
    if (!text) return '';
    const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return text.toString().replace(/[&<>"']/g, m => map[m]);
}

function formatRupiah(num) {
    return 'Rp ' + Math.round(parseFloat(num) || 0).toLocaleString('id-ID');
}

function showPatientSearchDropdown() {
    const inp = document.getElementById('patientSearchInput');
    filterPatientList(inp ? inp.value : '');
}

function filterPatientList(term) {
    const list = document.getElementById('patientDropdownList');
    if (!list) return;

    const q = (term || '').trim().toLowerCase();
    
    // Filter matches
    const matches = allDepositPatients.filter(p => {
        if (!q) return true;
        const name = (p.name || '').toLowerCase();
        const phone = (p.phone || '').toLowerCase();
        const nik = (p.nik || '').toLowerCase();
        return name.includes(q) || phone.includes(q) || nik.includes(q);
    });

    if (matches.length === 0) {
        list.innerHTML = `
            <div style="padding: 1.25rem; text-align: center; color: #64748b; font-size: 0.85rem;">
                <span style="font-size: 1.5rem; display: block; margin-bottom: 0.35rem;">🔍</span>
                Tidak ada pasien yang cocok dengan pencarian "<strong>${escapeHtml(term)}</strong>".
            </div>
        `;
    } else {
        let html = '';
        matches.forEach(p => {
            const initial = (p.name || 'P').charAt(0).toUpperCase();
            const depBal = parseFloat(p.deposit_balance || 0);
            const isDepPositive = depBal > 0;
            const isSelected = selectedPatientId === parseInt(p.id, 10);
            
            html += `
                <div class="patient-dropdown-item" 
                     onclick="selectPatientById(${p.id})" 
                     style="padding: 0.75rem 1rem; border-bottom: 1px solid #f1f5f9; cursor: pointer; display: flex; justify-content: space-between; align-items: center; background: ${isSelected ? '#ecfdf5' : 'white'};"
                     onmouseover="this.style.background='#f0fdf4'" 
                     onmouseout="this.style.background='${isSelected ? '#ecfdf5' : 'white'}'">
                    <div style="display: flex; align-items: center; gap: 0.65rem; min-width: 0;">
                        <div style="width: 2.25rem; height: 2.25rem; border-radius: 50%; background: #059669; color: white; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 0.88rem; flex-shrink: 0; box-shadow: 0 2px 4px rgba(5,150,105,0.2);">
                            ${escapeHtml(initial)}
                        </div>
                        <div style="min-width: 0;">
                            <div style="font-weight: 800; color: #0f172a; font-size: 0.95rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                ${escapeHtml(p.name)}
                            </div>
                            <div style="font-size: 0.78rem; color: #64748b; margin-top: 0.15rem; pointer-events: none;">
                                <span style="pointer-events: none;" x-ms-format-detection="none">📱 ${escapeHtml(p.phone || '-')}</span> ${p.nik ? `<span style="pointer-events: none;">&bull; NIK: ${escapeHtml(p.nik)}</span>` : ''}
                            </div>
                        </div>
                    </div>
                    <div style="text-align: right; flex-shrink: 0; margin-left: 0.75rem;">
                        <span style="font-size: 0.78rem; font-weight: 800; color: ${isDepPositive ? '#047857' : '#64748b'}; background: ${isDepPositive ? '#ecfdf5' : '#f8fafc'}; padding: 0.25rem 0.55rem; border-radius: 6px; border: 1px solid ${isDepPositive ? '#a7f3d0' : '#e2e8f0'}; display: inline-block;">
                            Saldo: ${formatRupiah(depBal)}
                        </span>
                    </div>
                </div>
            `;
        });
        list.innerHTML = html;
    }
    list.style.display = 'block';
}

function handlePatientSearchKeydown(e) {
    if (e.key === 'Escape') {
        const list = document.getElementById('patientDropdownList');
        if (list) list.style.display = 'none';
    } else if (e.key === 'Enter') {
        e.preventDefault();
        const list = document.getElementById('patientDropdownList');
        const firstItem = list ? list.querySelector('.patient-dropdown-item') : null;
        if (firstItem) {
            firstItem.click();
        }
    }
}

function selectPatientById(patientId) {
    const id = parseInt(patientId, 10);
    const p = allDepositPatients.find(x => parseInt(x.id, 10) === id);
    if (p) {
        selectPatient(p);
    }
}

function selectPatient(p) {
    selectedPatientId = parseInt(p.id, 10);
    selectedPatientName = p.name || '';
    currentSelectedBalance = parseFloat(p.deposit_balance || 0);

    document.getElementById('selectedPatientId').value = selectedPatientId;
    document.getElementById('patientSearchInput').value = p.name + ' (' + (p.phone || '-') + ')';
    
    // Sync backup select
    const sel = document.getElementById('patientSelect');
    if (sel) sel.value = selectedPatientId;

    const clearBtn = document.getElementById('btnClearPatientSearch');
    if (clearBtn) clearBtn.style.display = 'flex';

    const list = document.getElementById('patientDropdownList');
    if (list) list.style.display = 'none';

    // Populate patient live profile card
    document.getElementById('infoPatientName').innerText = p.name;
    document.getElementById('infoPatientPhone').innerText = p.phone || '-';
    if (p.nik && p.nik !== '') {
        document.getElementById('infoPatientNik').innerText = p.nik;
        document.getElementById('infoPatientNikContainer').style.display = 'inline';
    } else {
        document.getElementById('infoPatientNikContainer').style.display = 'none';
    }
    document.getElementById('infoCurrentBalance').innerText = formatRupiah(currentSelectedBalance);
    document.getElementById('patientInfoCard').style.display = 'block';

    updateBalancePreview();
}

function clearPatientSelection() {
    selectedPatientId = 0;
    selectedPatientName = '';
    currentSelectedBalance = 0;

    document.getElementById('selectedPatientId').value = '';
    const inp = document.getElementById('patientSearchInput');
    inp.value = '';
    
    const sel = document.getElementById('patientSelect');
    if (sel) sel.value = '';

    const clearBtn = document.getElementById('btnClearPatientSearch');
    if (clearBtn) clearBtn.style.display = 'none';

    document.getElementById('patientInfoCard').style.display = 'none';
    document.getElementById('simulationBox').style.display = 'none';

    inp.focus();
    showPatientSearchDropdown();
}

// Close dropdown when clicking outside
document.addEventListener('click', function(e) {
    const combobox = document.querySelector('.patient-search-combobox');
    if (combobox && !combobox.contains(e.target)) {
        const list = document.getElementById('patientDropdownList');
        if (list) list.style.display = 'none';
    }
});

function setNominal(val) {
    document.getElementById('inputDepositAmount').value = val;
    updateBalancePreview();
}

function updateBalancePreview() {
    const amt = parseFloat(document.getElementById('inputDepositAmount').value) || 0;
    const simBox = document.getElementById('simulationBox');
    const simLbl = document.getElementById('simulatedNewBalance');

    if (amt > 0 && selectedPatientId > 0) {
        const newBal = currentSelectedBalance + amt;
        simLbl.innerText = formatRupiah(newBal);
        simBox.style.display = 'block';
    } else {
        simBox.style.display = 'none';
    }
}

function validateDepositForm() {
    const pid = document.getElementById('selectedPatientId').value;
    if (!pid || parseInt(pid, 10) <= 0) {
        alert('Silakan cari dan pilih pasien yang melakukan top-up terlebih dahulu.');
        const inp = document.getElementById('patientSearchInput');
        if (inp) inp.focus();
        showPatientSearchDropdown();
        return false;
    }
    const amt = parseFloat(document.getElementById('inputDepositAmount').value) || 0;
    if (amt <= 0) {
        alert('Nominal top-up deposit harus lebih dari Rp 0.');
        document.getElementById('inputDepositAmount').focus();
        return false;
    }
    return confirm('Konfirmasi Top-Up Saldo:\n\nPasien: ' + (selectedPatientName || 'Pasien') + '\nNominal: ' + formatRupiah(amt) + '\n\nApakah data sudah benar?');
}

function resetForm() {
    clearPatientSelection();
    document.getElementById('inputDepositAmount').value = '';
    updateBalancePreview();
}

// Auto-trigger if preloaded
document.addEventListener('DOMContentLoaded', function() {
    if (selectedPatientId > 0) {
        selectPatientById(selectedPatientId);
    }
});
</script>
