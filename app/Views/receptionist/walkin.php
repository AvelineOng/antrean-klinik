<div style="margin-top: 1rem;">

    <!-- Top Action & Navigation Bar -->
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.5rem;">
        <div>
            <div style="display: flex; align-items: center; gap: 0.65rem;">
                <span style="font-size: 1.85rem;">🪑</span>
                <h1 style="font-size: 1.6rem; font-weight: 800; color: #0f172a; margin: 0;">
                    Meja Pendaftaran Pasien Walk-in
                </h1>
            </div>
            <p style="font-size: 0.9rem; color: #64748b; margin-top: 0.25rem;">
                Pendaftaran di tempat (on-the-spot). Pilih pasien terdaftar dari database atau daftarkan pasien baru.
            </p>
        </div>
        <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
            <a href="<?= \App\Config\App::baseUrl('/receptionist?date=' . urlencode($selectedDate)) ?>" class="btn btn-secondary" style="font-weight: 700; font-size: 0.9rem; padding: 0.55rem 1.15rem; display: inline-flex; align-items: center; gap: 0.4rem;">
                <span>←</span> Kembali ke Dashboard Antrean
            </a>
            <a href="<?= \App\Config\App::baseUrl('/display') ?>" target="_blank" class="btn btn-outline" style="font-weight: 700; font-size: 0.9rem; padding: 0.55rem 1rem; color: #0284c7;">
                <span>📺</span> TV Antrean ↗
            </a>
        </div>
    </div>

    <!-- Emergency Medical Triage Notice -->
    <div style="background: #fef2f2; border: 1.5px solid #fecaca; border-radius: 10px; padding: 0.85rem 1.25rem; margin-bottom: 1.5rem; font-size: 0.85rem; color: #991b1b; line-height: 1.45; display: flex; align-items: flex-start; gap: 0.75rem;">
        <span style="font-size: 1.35rem; line-height: 1;">⚠️</span>
        <div>
            <strong style="font-weight: 800;">Protokol Kegawatdaruratan Medis:</strong>
            Jika pasien menunjukkan tanda bahaya atau kegawatdaruratan (sesak nafas akut, nyeri dada kiri menjalar, penurunan kesadaran, kejang berulang, trauma berat), segera hubungi ambulans atau arahkan ke IGD Rumah Sakit terdekat, bukan ke antrean akupunktur reguler.
        </div>
    </div>

    <style>
        .walkin-page-grid {
            display: grid;
            grid-template-columns: 1fr 390px;
            gap: 1.5rem;
            align-items: start;
        }
        @media (max-width: 1080px) {
            .walkin-page-grid {
                grid-template-columns: 1fr;
            }
        }
        .mode-tab-group {
            display: flex;
            background: #f1f5f9;
            padding: 4px;
            border-radius: 10px;
            gap: 4px;
            margin-bottom: 1.25rem;
        }
        .mode-tab-btn {
            flex: 1;
            padding: 0.65rem 1rem;
            border: none;
            background: transparent;
            font-weight: 700;
            font-size: 0.88rem;
            color: #64748b;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
        }
        .mode-tab-btn.active {
            background: #ffffff;
            color: #0f172a;
            box-shadow: 0 2px 4px rgba(0,0,0,0.08);
        }
        .mode-tab-btn:hover:not(.active) {
            color: #1e293b;
            background: #e2e8f0;
        }
        .patient-search-dropdown-item {
            padding: 0.75rem 1rem;
            border-bottom: 1px solid #f1f5f9;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: space-between;
            transition: background 0.15s ease;
            user-select: none !important;
            -webkit-user-select: none !important;
            -webkit-touch-callout: none !important;
            touch-action: manipulation !important;
            -webkit-tap-highlight-color: transparent !important;
        }
        .patient-search-dropdown-item:hover,
        .patient-search-dropdown-item.active-item {
            background: #ecfdf5;
        }
        .patient-search-dropdown-item * {
            pointer-events: none !important;
            user-select: none !important;
            -webkit-user-select: none !important;
            -webkit-touch-callout: none !important;
        }
    </style>

    <div class="walkin-page-grid">

        <!-- LEFT COLUMN: Walk-in Registration Form -->
        <div style="min-width: 0;">
            <div class="card" style="border-radius: 12px; box-shadow: 0 1px 4px rgba(0,0,0,0.06); overflow: visible !important;">
                <div class="card-header" style="background: #fffbeb; border-bottom: 1px solid #fef3c7; padding: 1.25rem 1.5rem; display: flex; justify-content: space-between; align-items: center;">
                    <h3 style="font-size: 1.15rem; font-weight: 800; color: #92400e; margin: 0; display: flex; align-items: center; gap: 0.5rem;">
                        <span>📝</span> Formulir Pendaftaran Pasien Walk-in
                    </h3>
                    <span style="font-size: 0.78rem; font-weight: 700; background: #fef3c7; color: #92400e; padding: 3px 9px; border-radius: 999px; border: 1px solid #fde68a;">
                        Tgl: <?= htmlspecialchars($formattedDate) ?>
                    </span>
                </div>

                <div class="card-body" style="padding: 1.5rem;">

                    <!-- Mode Switcher Tabs -->
                    <div class="mode-tab-group">
                        <button type="button" class="mode-tab-btn active" id="btnModeExisting" onclick="setWalkinMode('existing')">
                            <span>🔍</span> Pilih Pasien Terdaftar (Member)
                        </button>
                        <button type="button" class="mode-tab-btn" id="btnModeNew" onclick="setWalkinMode('new')">
                            <span>➕</span> Daftarkan Pasien Baru
                        </button>
                    </div>

                    <form action="<?= \App\Config\App::baseUrl('/receptionist/store') ?>" method="POST" id="walkinForm">
                        <input type="hidden" name="booking_date" value="<?= htmlspecialchars($selectedDate) ?>">
                        <input type="hidden" name="redirect_to" value="walkin">
                        <input type="hidden" name="walkin_mode" id="walkin_mode" value="existing">
                        <input type="hidden" name="patient_id" id="selected_patient_id" value="">

                        <!-- Hidden fields that hold the final submission data -->
                        <input type="hidden" name="patient_name" id="final_patient_name" value="">
                        <input type="hidden" name="patient_phone" id="final_patient_phone" value="">
                        <input type="hidden" name="patient_gender" id="final_patient_gender" value="L">
                        <input type="hidden" name="patient_nik" id="final_patient_nik" value="">

                        <!-- ============================================================== -->
                        <!-- MODE 1: PILIH PASIEN TERDAFTAR (EXISTING) -->
                        <!-- ============================================================== -->
                        <div id="sectionModeExisting">
                            <div class="form-group" style="position: relative; z-index: 50; margin-bottom: 1.25rem;">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.4rem;">
                                    <label class="form-label" style="font-weight: 700; font-size: 0.9rem; color: #1e293b; margin: 0;">
                                        Cari Pasien Terdaftar (Nama / No. HP / NIK) <span style="color: red;">*</span>
                                    </label>
                                    <span style="font-size: 0.75rem; color: #059669; font-weight: 700; background: #ecfdf5; padding: 2px 8px; border-radius: 999px; border: 1px solid #a7f3d0;">
                                        <?= count($patients) ?> Pasien Tersedia
                                    </span>
                                </div>

                                <div style="position: relative; display: flex; align-items: center;">
                                    <span style="position: absolute; left: 0.85rem; color: #94a3b8; font-size: 1.1rem; pointer-events: none; z-index: 2;">🔍</span>
                                    <input type="text" 
                                           id="patientSearchInput" 
                                           class="form-control" 
                                           placeholder="Ketik nama pasien, nomor WhatsApp, atau NIK..." 
                                           autocomplete="off"
                                           style="padding-left: 2.6rem; padding-right: 2.4rem; font-weight: 600; width: 100%; height: 46px; border: 1.5px solid #cbd5e1; border-radius: 8px; font-size: 0.95rem; background: #ffffff;"
                                           onfocus="showPatientSearchDropdown()" 
                                           onclick="showPatientSearchDropdown()"
                                           oninput="filterPatientList(this.value)"
                                           onkeydown="handlePatientSearchKeydown(event)">
                                    <button type="button" 
                                            id="btnClearPatientSearch" 
                                            onclick="clearPatientSelection()" 
                                            style="position: absolute; right: 0.75rem; background: #e2e8f0; border: none; border-radius: 50%; width: 24px; height: 24px; display: none; align-items: center; justify-content: center; font-size: 0.75rem; color: #475569; cursor: pointer; z-index: 2;" 
                                            title="Hapus / Ganti Pasien">✕</button>
                                </div>

                                <!-- Floating Search Results Dropdown -->
                                <div id="patientDropdownList" 
                                     style="display: none; position: absolute; top: calc(100% + 6px); left: 0; right: 0; background: white; border: 2px solid #059669; border-radius: 10px; max-height: 320px; overflow-y: auto; z-index: 9999; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.25), 0 10px 10px -5px rgba(0,0,0,0.1);">
                                </div>
                            </div>

                            <!-- Selected Patient Live Profile Card -->
                            <div id="selectedPatientCard" style="display: none; background: #ecfdf5; border: 1.5px solid #10b981; border-radius: 10px; padding: 1rem 1.25rem; margin-bottom: 1.25rem;">
                                <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 1rem;">
                                    <div style="display: flex; gap: 0.75rem; align-items: center;">
                                        <div id="patientAvatarLetter" style="width: 44px; height: 44px; border-radius: 50%; background: #059669; color: white; display: flex; align-items: center; justify-content: center; font-size: 1.25rem; font-weight: 800; flex-shrink: 0;">
                                            P
                                        </div>
                                        <div>
                                            <div style="display: flex; align-items: center; gap: 0.5rem;">
                                                <h4 id="displayCardName" style="font-size: 1.1rem; font-weight: 800; color: #065f46; margin: 0;">-</h4>
                                                <span class="badge badge-available" style="font-size: 0.68rem; padding: 2px 7px;">MEMBER</span>
                                            </div>
                                            <div style="font-size: 0.82rem; color: #047857; margin-top: 0.2rem; display: flex; gap: 0.65rem; flex-wrap: wrap;">
                                                <span>📱 <span id="displayCardPhone">-</span></span>
                                                <span>•</span>
                                                <span>NIK: <span id="displayCardNik">-</span></span>
                                                <span>•</span>
                                                <span id="displayCardGender">-</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div style="text-align: right; flex-shrink: 0;">
                                        <div style="font-size: 0.72rem; font-weight: 700; color: #047857; text-transform: uppercase;">Saldo Deposit</div>
                                        <div id="displayCardDeposit" style="font-size: 1.15rem; font-weight: 900; color: #065f46;">Rp 0</div>
                                        <button type="button" onclick="clearPatientSelection()" style="margin-top: 4px; background: none; border: none; font-size: 0.76rem; color: #059669; font-weight: 700; text-decoration: underline; cursor: pointer;">
                                            Ganti Pasien
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- ============================================================== -->
                        <!-- MODE 2: DAFTARKAN PASIEN BARU (NEW) -->
                        <!-- ============================================================== -->
                        <div id="sectionModeNew" style="display: none;">
                            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 1.25rem; margin-bottom: 1.25rem;">
                                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.85rem;">
                                    <span style="font-weight: 800; font-size: 0.92rem; color: #1e293b; display: flex; align-items: center; gap: 0.4rem;">
                                        <span>👤</span> Identitas Pasien Baru
                                    </span>
                                    <span class="badge badge-walkin" style="font-size: 0.7rem;">PASIEN BARU</span>
                                </div>

                                <div class="form-group" style="margin-bottom: 1rem;">
                                    <label class="form-label">Nama Lengkap Pasien <span style="color: red;">*</span></label>
                                    <input type="text" id="new_patient_name" class="form-control" placeholder="Contoh: Budi Santoso / Nama Anak / Nama Orang Tua" style="height: 42px; font-weight: 600;">
                                </div>

                                <!-- Opsi Pilihan Identitas: No. HP vs NIK Saja (Lansia) -->
                                <div class="form-group" style="margin-bottom: 1rem; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0.75rem 1rem;">
                                    <label class="form-label" style="font-weight: 700; color: #334155; margin-bottom: 0.4rem; font-size: 0.85rem;">
                                        Pilih Metode Identitas Pendaftaran: <span style="color: red;">*</span>
                                    </label>
                                    <div style="display: flex; gap: 1.5rem; flex-wrap: wrap;">
                                        <label style="display: flex; align-items: center; gap: 0.4rem; cursor: pointer; font-size: 0.88rem; font-weight: 600; color: #1e293b;">
                                            <input type="radio" name="new_identity_type" value="phone" checked onchange="toggleNewIdentityType('phone')">
                                            <span>📱 No. WhatsApp / HP <small style="color: #64748b; font-weight: 400;">(bisa berbagi 1 nomor dgn keluarga/anak)</small></span>
                                        </label>
                                        <label style="display: flex; align-items: center; gap: 0.4rem; cursor: pointer; font-size: 0.88rem; font-weight: 600; color: #1e293b;">
                                            <input type="radio" name="new_identity_type" value="nik" onchange="toggleNewIdentityType('nik')">
                                            <span>🪪 Pasien Lansia / Tanpa HP <small style="color: #059669; font-weight: 700;">(Wajib NIK KTP)</small></span>
                                        </label>
                                    </div>
                                </div>

                                <!-- Field Nomor HP -->
                                <div class="form-group" id="group_new_patient_phone" style="margin-bottom: 1rem;">
                                    <label class="form-label">
                                        Nomor WhatsApp / HP Pasien <span style="color: red;" id="req_star_phone">*</span>
                                    </label>
                                    <div style="position: relative;">
                                        <input type="tel" id="new_patient_phone" class="form-control" placeholder="08xxxxxxxxxx" style="height: 42px; font-weight: 600; padding-left: 2.4rem;">
                                        <span style="position: absolute; left: 0.85rem; top: 50%; transform: translateY(-50%); font-size: 1rem;">📱</span>
                                    </div>
                                    <div id="new_phone_hint" style="font-size: 0.76rem; color: #64748b; margin-top: 0.25rem;">
                                        💡 <em>Catatan Kasus Ibu &amp; Anak:</em> 1 nomor HP dapat digunakan untuk mendaftarkan beberapa nama pasien yang berbeda secara aman tanpa saling menimpa.
                                    </div>
                                </div>

                                <div class="grid-2" style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                                    <div class="form-group" style="margin-bottom: 0;">
                                        <label class="form-label">Jenis Kelamin</label>
                                        <select id="new_patient_gender" class="form-control" style="height: 42px; font-weight: 600;">
                                            <option value="L">Laki-laki (L)</option>
                                            <option value="P">Perempuan (P)</option>
                                        </select>
                                    </div>
                                    <div class="form-group" id="group_new_patient_nik" style="margin-bottom: 0;">
                                        <label class="form-label">
                                            Nomor NIK KTP <span style="color: red; display: none;" id="req_star_nik">*</span>
                                            <span style="font-size: 0.75rem; color: #64748b;" id="opt_label_nik">(Opsional)</span>
                                        </label>
                                        <input type="text" id="new_patient_nik" class="form-control" placeholder="16 digit NIK KTP" maxlength="16" style="height: 42px; font-weight: 600;">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- ============================================================== -->
                        <!-- JADWAL PELAYANAN & ALOKASI BED -->
                        <!-- ============================================================== -->
                        <div style="border-top: 1.5px solid #e2e8f0; padding-top: 1.25rem; margin-top: 1.25rem;">
                            
                            <!-- Tanggal Kunjungan -->
                            <div class="form-group" style="margin-bottom: 1rem;">
                                <label class="form-label" style="font-weight: 700; color: #1e293b;">Tanggal Kunjungan Walk-in</label>
                                <div style="display: flex; gap: 0.5rem; align-items: center;">
                                    <input type="date" id="walkin_date_picker" value="<?= htmlspecialchars($selectedDate) ?>" min="<?= date('Y-m-d') ?>" class="form-control" style="max-width: 200px; height: 42px; font-weight: 700;" onchange="changeWalkinDate(this.value)">
                                    <button type="button" class="btn btn-secondary btn-sm" onclick="changeWalkinDate('<?= date('Y-m-d') ?>')" style="height: 42px;">Hari Ini</button>
                                    <button type="button" class="btn btn-secondary btn-sm" onclick="changeWalkinDate('<?= date('Y-m-d', strtotime('+1 day')) ?>')" style="height: 42px;">Besok</button>
                                </div>
                            </div>

                            <!-- Pilih Jam Pelayanan Terapis -->
                            <div class="form-group" style="margin-bottom: 1rem;">
                                <label class="form-label" style="font-weight: 700; color: #1e293b;">
                                    Pilih Jam Pelayanan Terapis <span style="color: red;">*</span>
                                </label>
                                <select name="start_time" id="walkin_start_time" class="form-control" required style="height: 46px; font-weight: 700; font-size: 0.95rem;" onchange="handleSlotChange(this.value)">
                                    <option value="">-- Pilih Jam Pelayanan --</option>
                                    <?php foreach ($slots as $s): ?>
                                        <?php
                                            $walkRem = $s['walkin_remaining'] ?? 3;
                                            $onlRem = $s['online_remaining'] ?? 8;
                                            $isEligible = empty($s['is_past']) && $s['status'] !== 'break' && $walkRem > 0;
                                            $label = "{$s['start_time']} - {$s['end_time']} WIB";
                                            if ($s['status'] === 'break') {
                                                $label .= " [☕ Istirahat]";
                                            } elseif (!empty($s['is_past'])) {
                                                $label .= " [⚫ Waktu Lewat]";
                                            } elseif ($walkRem > 0) {
                                                $label .= " [🟢 Sisa Walk-in: {$walkRem}/{$s['quota_walkin']} slot | Online: {$s['online_booked']}/{$s['quota_online']}]";
                                            } else {
                                                $label .= " [🔴 Kuota Walk-in Penuh ({$s['walkin_booked']}/{$s['quota_walkin']})]";
                                            }
                                        ?>
                                        <option value="<?= $s['start_time'] ?>" <?= !$isEligible ? 'disabled' : '' ?>>
                                            <?= $label ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <div style="font-size: 0.76rem; color: #92400e; margin-top: 0.35rem;">
                                    📌 Setiap slot jam memiliki kuota khusus untuk pasien walk-in di tempat.
                                </div>
                            </div>

                            <!-- Pilih Ruangan / Bed Tindakan (1 Bed 1 Orang) -->
                            <div class="form-group" style="margin-bottom: 1rem;">
                                <label class="form-label" style="font-weight: 700; color: #1e293b;">
                                    Pilih Ruangan / Bed Tindakan <span style="color: red;">*</span>
                                </label>
                                <select name="room_id" id="walkin_room_select" class="form-control" required style="height: 44px; font-weight: 700;">
                                    <?php foreach ($rooms as $r): ?>
                                        <option value="<?= $r['id'] ?>">🛏️ <?= htmlspecialchars($r['room_name']) ?> (Tersedia)</option>
                                    <?php endforeach; ?>
                                </select>
                                <div id="bedConflictNotice" style="font-size: 0.76rem; color: #64748b; margin-top: 0.25rem;">
                                    Pilih jam pelayanan di atas untuk melihat ketersediaan bed secara live.
                                </div>
                            </div>

                            <!-- Keluhan Pasien -->
                            <div class="form-group" style="margin-bottom: 1.5rem;">
                                <label class="form-label" style="font-weight: 700; color: #1e293b;">Keluhan / Gejala Utama (Opsional)</label>
                                <textarea name="complaint" class="form-control" rows="2" placeholder="Contoh: Sakit pinggang bawah, leher kaku, terapi stroke rutin, insomnia..."></textarea>
                            </div>

                            <!-- Submit Button -->
                            <button type="submit" class="btn btn-warning btn-lg" style="width: 100%; height: 50px; font-size: 1.05rem; font-weight: 800; border-radius: 10px; box-shadow: 0 4px 12px rgba(217, 119, 6, 0.25); display: flex; align-items: center; justify-content: center; gap: 0.5rem;">
                                <span>➕</span> Daftarkan Pasien Walk-in &amp; Terbitkan Antrean
                            </button>

                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- RIGHT COLUMN: Sidebar Info & Riwayat Walk-in Hari Ini -->
        <div style="min-width: 0;">
            
            <!-- Card 1: Status Kuota Walk-in Hari Ini -->
            <div class="card" style="margin-bottom: 1.5rem; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
                <div class="card-header" style="background: #f8fafc; padding: 1rem 1.25rem; border-bottom: 1px solid var(--border);">
                    <h3 style="font-size: 1rem; font-weight: 800; color: #0f172a; margin: 0; display: flex; align-items: center; gap: 0.4rem;">
                        <span>📊</span> Kuota Walk-in: <?= htmlspecialchars($formattedDate) ?>
                    </h3>
                </div>
                <div class="card-body" style="padding: 1rem 1.25rem;">
                    <div style="display: flex; flex-direction: column; gap: 0.5rem;">
                        <?php foreach ($slots as $s): ?>
                            <?php 
                                $wRem = $s['walkin_remaining'] ?? 3;
                                $wBk = $s['walkin_booked'] ?? 0;
                                $wQ = $s['quota_walkin'] ?? 3;
                                $isPast = !empty($s['is_past']);
                                $isBreak = ($s['status'] === 'break');
                            ?>
                            <div style="display: flex; justify-content: space-between; align-items: center; padding: 0.5rem 0.65rem; border-radius: 8px; background: <?= $isBreak ? '#f1f5f9' : ($isPast ? '#f8fafc' : ($wRem > 0 ? '#ecfdf5' : '#fef2f2')) ?>; border: 1px solid <?= $isBreak ? '#e2e8f0' : ($isPast ? '#e2e8f0' : ($wRem > 0 ? '#bbf7d0' : '#fecaca')) ?>;">
                                <div style="font-size: 0.82rem; font-weight: 700; color: #1e293b; font-family: monospace;">
                                    <?= substr($s['start_time'], 0, 5) ?> - <?= substr($s['end_time'], 0, 5) ?>
                                </div>
                                <div style="font-size: 0.75rem; font-weight: 700;">
                                    <?php if ($isBreak): ?>
                                        <span style="color: #64748b;">☕ Istirahat</span>
                                    <?php elseif ($isPast): ?>
                                        <span style="color: #94a3b8;">⚫ Lewat</span>
                                    <?php elseif ($wRem > 0): ?>
                                        <span style="color: #059669;">🟢 Sisa <?= $wRem ?>/<?= $wQ ?> Bed</span>
                                    <?php else: ?>
                                        <span style="color: #dc2626;">🔴 Penuh (<?= $wBk ?>)</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Card 2: Pasien Walk-in Terdaftar Hari Ini -->
            <div class="card" style="border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
                <div class="card-header" style="background: #f8fafc; padding: 1rem 1.25rem; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center;">
                    <h3 style="font-size: 1rem; font-weight: 800; color: #0f172a; margin: 0; display: flex; align-items: center; gap: 0.4rem;">
                        <span>🪑</span> Pasien Walk-in Hari Ini
                    </h3>
                    <span style="font-size: 0.75rem; font-weight: 800; color: #d97706; background: #fef3c7; padding: 2px 8px; border-radius: 999px;">
                        <?= count($walkinAppointments) ?> Pasien
                    </span>
                </div>
                <div class="card-body" style="padding: 1rem 1.25rem;">
                    <?php if (empty($walkinAppointments)): ?>
                        <div style="text-align: center; padding: 2rem 1rem; color: #94a3b8; font-size: 0.85rem;">
                            <span style="font-size: 2rem; display: block; margin-bottom: 0.35rem;">🪑</span>
                            Belum ada pasien walk-in yang didaftarkan pada tanggal ini.
                        </div>
                    <?php else: ?>
                        <div style="display: flex; flex-direction: column; gap: 0.65rem;">
                            <?php foreach ($walkinAppointments as $wa): ?>
                                <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.75rem; display: flex; justify-content: space-between; align-items: center; gap: 0.5rem;">
                                    <div>
                                        <div style="display: flex; align-items: center; gap: 0.4rem;">
                                            <strong style="color: #0f172a; font-size: 0.95rem;"><?= htmlspecialchars($wa['queue_number']) ?></strong>
                                            <span style="font-size: 0.85rem; font-weight: 700; color: #1e293b;"><?= htmlspecialchars($wa['patient_name']) ?></span>
                                        </div>
                                        <div style="font-size: 0.76rem; color: #64748b; margin-top: 2px;">
                                            ⏰ <?= substr($wa['start_time'], 0, 5) ?> WIB • 🛏️ <?= htmlspecialchars(str_replace('Ruang Terapi Akupunktur ', '', $wa['room_name'])) ?>
                                        </div>
                                    </div>
                                    <div style="display: flex; gap: 0.35rem; align-items: center; flex-shrink: 0;">
                                        <button type="button" class="btn btn-xs btn-secondary btn-voice-call"
                                                data-id="<?= $wa['id'] ?>"
                                                data-queue="<?= htmlspecialchars($wa['queue_number']) ?>" 
                                                data-patient="<?= htmlspecialchars($wa['patient_name']) ?>"
                                                data-room="<?= htmlspecialchars($wa['room_name']) ?>" 
                                                title="Panggil Antrean" style="padding: 3px 6px;">
                                            📢
                                        </button>
                                        <a href="<?= \App\Config\App::baseUrl('/receptionist/cashier?patient_id=' . $wa['patient_id'] . '&appointment_id=' . $wa['id']) ?>" 
                                           class="btn btn-xs btn-success" title="Kasir & E-Nota" style="padding: 3px 6px;">
                                            🧾
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        </div>

    </div>

</div>

<!-- Data & JavaScript Logic for Live Combobox, Mode Switching, and Dynamic Beds -->
<script>
const patientsData = <?= json_encode(array_map(function($p) {
    return [
        'id' => (int)$p['id'],
        'name' => (string)$p['name'],
        'phone' => (string)($p['phone'] ?? ''),
        'nik' => (string)($p['nik'] ?? ''),
        'gender' => (string)($p['gender'] ?? 'L'),
        'deposit' => (float)($p['deposit_balance'] ?? 0)
    ];
}, $patients), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

const occupiedBedsPerSlot = <?= json_encode($occupiedBedsPerSlot, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
const allRooms = <?= json_encode($rooms, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

let currentWalkinMode = 'existing';
let selectedPatient = null;
let currentDropdownIndex = -1;
let filteredPatients = [];

function setWalkinMode(mode) {
    currentWalkinMode = mode;
    document.getElementById('walkin_mode').value = mode;

    const btnExisting = document.getElementById('btnModeExisting');
    const btnNew = document.getElementById('btnModeNew');
    const secExisting = document.getElementById('sectionModeExisting');
    const secNew = document.getElementById('sectionModeNew');

    if (mode === 'existing') {
        btnExisting.classList.add('active');
        btnNew.classList.remove('active');
        secExisting.style.display = 'block';
        secNew.style.display = 'none';
        
        // Mode existing requires selecting from combobox
        const searchInput = document.getElementById('patientSearchInput');
        if (searchInput && !selectedPatient) searchInput.focus();
    } else {
        btnNew.classList.add('active');
        btnExisting.classList.remove('active');
        secNew.style.display = 'block';
        secExisting.style.display = 'none';

        // Clear existing selection
        clearPatientSelection();

        const newNameInput = document.getElementById('new_patient_name');
        if (newNameInput) newNameInput.focus();
    }
}

function showPatientSearchDropdown() {
    filterPatientList(document.getElementById('patientSearchInput').value);
}

function filterPatientList(term) {
    const listEl = document.getElementById('patientDropdownList');
    const cleanTerm = (term || '').trim().toLowerCase();
    const digitsOnly = cleanTerm.replace(/\D/g, '');

    if (!cleanTerm) {
        filteredPatients = patientsData.slice(0, 30);
    } else {
        filteredPatients = patientsData.filter(p => {
            const matchName = (p.name || '').toLowerCase().includes(cleanTerm);
            const matchPhone = digitsOnly.length >= 3 && (p.phone || '').replace(/\D/g, '').includes(digitsOnly);
            const matchNik = (p.nik || '').toLowerCase().includes(cleanTerm);
            return matchName || matchPhone || matchNik;
        }).slice(0, 30);
    }

    currentDropdownIndex = -1;

    if (filteredPatients.length === 0) {
        listEl.innerHTML = `
            <div style="padding: 1.25rem; text-align: center; color: #64748b; font-size: 0.85rem;">
                <span style="font-size: 1.5rem; display: block; margin-bottom: 0.35rem;">🔍</span>
                Tidak ada pasien cocok dengan "<strong>${escapeHtml(cleanTerm)}</strong>".
                <div style="margin-top: 0.75rem;">
                    <button type="button" class="btn btn-sm btn-primary" onclick="switchToNewWithTerm('${escapeHtml(cleanTerm)}')" style="font-weight: 700;">
                        ➕ Daftarkan "${escapeHtml(cleanTerm)}" Sebagai Pasien Baru
                    </button>
                </div>
            </div>
        `;
        listEl.style.display = 'block';
        return;
    }

    let html = '';
    filteredPatients.forEach((p, index) => {
        const initial = (p.name || 'U').charAt(0).toUpperCase();
        const depositFmt = 'Rp ' + Number(p.deposit).toLocaleString('id-ID');
        html += `
            <div class="patient-search-dropdown-item" 
                 data-index="${index}" 
                 onclick="selectPatient(${p.id})">
                <div style="display: flex; align-items: center; gap: 0.65rem;">
                    <div style="width: 32px; height: 32px; border-radius: 50%; background: #059669; color: white; display: flex; align-items: center; justify-content: center; font-size: 0.9rem; font-weight: 800; flex-shrink: 0;">
                        ${initial}
                    </div>
                    <div>
                        <div style="font-weight: 800; color: #0f172a; font-size: 0.9rem;">
                            ${escapeHtml(p.name)}
                            <span style="font-size: 0.7rem; font-weight: 600; color: #64748b; margin-left: 4px;">(${p.gender === 'P' ? 'Perempuan' : 'Laki-laki'})</span>
                        </div>
                        <div style="font-size: 0.76rem; color: #64748b; pointer-events: none;">
                            <span style="pointer-events: none;" x-ms-format-detection="none">📱 ${escapeHtml(p.phone || '-')}</span> ${p.nik ? '<span style="pointer-events: none;">• NIK: ' + escapeHtml(p.nik) + '</span>' : ''}
                        </div>
                    </div>
                </div>
                <div style="text-align: right; flex-shrink: 0;">
                    <span style="font-size: 0.72rem; font-weight: 700; color: #059669; background: #ecfdf5; padding: 2px 7px; border-radius: 4px; border: 1px solid #bbf7d0;">
                        ${depositFmt}
                    </span>
                </div>
            </div>
        `;
    });

    listEl.innerHTML = html;
    listEl.style.display = 'block';
}

function selectPatient(patientId) {
    const p = patientsData.find(item => item.id === patientId);
    if (!p) return;

    selectedPatient = p;
    document.getElementById('selected_patient_id').value = p.id;
    document.getElementById('final_patient_name').value = p.name;
    document.getElementById('final_patient_phone').value = p.phone || '';
    document.getElementById('final_patient_gender').value = p.gender || 'L';
    document.getElementById('final_patient_nik').value = p.nik || '';

    // Update Input Display
    const searchInput = document.getElementById('patientSearchInput');
    searchInput.value = `${p.name} (${p.phone || 'No HP -'})`;
    document.getElementById('btnClearPatientSearch').style.display = 'flex';
    document.getElementById('patientDropdownList').style.display = 'none';

    // Update Card Display
    document.getElementById('displayCardName').textContent = p.name;
    document.getElementById('displayCardPhone').textContent = p.phone || '-';
    document.getElementById('displayCardNik').textContent = p.nik || '-';
    document.getElementById('displayCardGender').textContent = (p.gender === 'P' ? 'Perempuan' : 'Laki-laki');
    document.getElementById('displayCardDeposit').textContent = 'Rp ' + Number(p.deposit).toLocaleString('id-ID');
    document.getElementById('patientAvatarLetter').textContent = (p.name || 'P').charAt(0).toUpperCase();

    document.getElementById('selectedPatientCard').style.display = 'block';
}

function clearPatientSelection() {
    selectedPatient = null;
    document.getElementById('selected_patient_id').value = '';
    document.getElementById('final_patient_name').value = '';
    document.getElementById('final_patient_phone').value = '';
    document.getElementById('final_patient_gender').value = 'L';
    document.getElementById('final_patient_nik').value = '';

    const searchInput = document.getElementById('patientSearchInput');
    if (searchInput) searchInput.value = '';
    const btnClear = document.getElementById('btnClearPatientSearch');
    if (btnClear) btnClear.style.display = 'none';
    const card = document.getElementById('selectedPatientCard');
    if (card) card.style.display = 'none';
}

function switchToNewWithTerm(term) {
    setWalkinMode('new');
    if (term) {
        const isNum = /^\d+$/.test(term.replace(/[\s\-\+]/g, ''));
        if (isNum) {
            document.getElementById('new_patient_phone').value = term.replace(/\D/g, '');
        } else {
            document.getElementById('new_patient_name').value = term;
        }
    }
}

function handlePatientSearchKeydown(e) {
    const listEl = document.getElementById('patientDropdownList');
    if (listEl.style.display === 'none') {
        if (e.key === 'ArrowDown') {
            showPatientSearchDropdown();
            e.preventDefault();
        }
        return;
    }

    const items = listEl.querySelectorAll('.patient-search-dropdown-item');
    if (!items.length) return;

    if (e.key === 'ArrowDown') {
        e.preventDefault();
        currentDropdownIndex++;
        if (currentDropdownIndex >= items.length) currentDropdownIndex = 0;
        updateActiveDropdownItem(items);
    } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        currentDropdownIndex--;
        if (currentDropdownIndex < 0) currentDropdownIndex = items.length - 1;
        updateActiveDropdownItem(items);
    } else if (e.key === 'Enter') {
        e.preventDefault();
        if (currentDropdownIndex >= 0 && currentDropdownIndex < items.length) {
            items[currentDropdownIndex].click();
        } else if (items.length === 1) {
            items[0].click();
        }
    } else if (e.key === 'Escape') {
        listEl.style.display = 'none';
    }
}

function updateActiveDropdownItem(items) {
    items.forEach((item, idx) => {
        if (idx === currentDropdownIndex) {
            item.classList.add('active-item');
            item.scrollIntoView({ block: 'nearest' });
        } else {
            item.classList.remove('active-item');
        }
    });
}

// Close search dropdown on click outside
document.addEventListener('click', function(e) {
    const searchInput = document.getElementById('patientSearchInput');
    const dropdown = document.getElementById('patientDropdownList');
    if (dropdown && !dropdown.contains(e.target) && e.target !== searchInput) {
        dropdown.style.display = 'none';
    }
});

// Dynamic Bed Allocation based on Selected Slot Time (1 Bed 1 Orang)
function handleSlotChange(slotTime) {
    const roomSelect = document.getElementById('walkin_room_select');
    const notice = document.getElementById('bedConflictNotice');
    if (!roomSelect || !slotTime) return;

    const shortTime = slotTime.substring(0, 5);
    const occupiedInThisSlot = occupiedBedsPerSlot[shortTime] || {};

    let firstAvailableRoomId = null;
    let availableCount = 0;

    roomSelect.innerHTML = '';

    allRooms.forEach(room => {
        const roomId = parseInt(room.id, 10);
        const occupied = occupiedInThisSlot[roomId];
        const opt = document.createElement('option');
        opt.value = roomId;

        if (occupied) {
            opt.disabled = true;
            opt.textContent = `🛏️ ${room.room_name} (⚠️ Terisi: ${occupied.queue} - ${occupied.name})`;
            opt.style.color = '#dc2626';
        } else {
            opt.disabled = false;
            opt.textContent = `🛏️ ${room.room_name} (Tersedia)`;
            opt.style.color = '#059669';
            availableCount++;
            if (!firstAvailableRoomId) {
                firstAvailableRoomId = roomId;
            }
        }
        roomSelect.appendChild(opt);
    });

    if (firstAvailableRoomId) {
        roomSelect.value = firstAvailableRoomId;
    }

    if (availableCount > 0) {
        notice.innerHTML = `✅ Tersedia <strong style="color: #059669;">${availableCount} Bed</strong> pada jam ${shortTime} WIB (Aturan 1 bed 1 orang).`;
    } else {
        notice.innerHTML = `<span style="color: #dc2626; font-weight: 700;">⚠️ Semua bed pada jam ${shortTime} WIB sudah terisi penuh!</span>`;
    }
}

function changeWalkinDate(newDate) {
    if (!newDate) return;
    const today = '<?= date('Y-m-d') ?>';
    if (newDate < today) {
        alert('Tanggal kunjungan walk-in tidak boleh memilih hari kemarin. Pendaftaran hanya berlaku mulai hari ini dan seterusnya.');
        document.getElementById('walkin_date_picker').value = today;
        return;
    }
    window.location.href = '<?= \App\Config\App::baseUrl('/receptionist/walkin') ?>?date=' + encodeURIComponent(newDate);
}

// Real-time space and separator auto-trim on inputs
document.addEventListener('DOMContentLoaded', function() {
    const newPhone = document.getElementById('new_patient_phone');
    if (newPhone) {
        newPhone.addEventListener('input', function() {
            this.value = this.value.replace(/[\s\-\.]+/g, '');
        });
    }

    // Form Submission Validation
    const form = document.getElementById('walkinForm');
    form.addEventListener('submit', function(e) {
        const mode = document.getElementById('walkin_mode').value;
        const slot = document.getElementById('walkin_start_time').value;

        if (!slot) {
            e.preventDefault();
            alert('Silakan pilih Jam Pelayanan Terapis terlebih dahulu.');
            document.getElementById('walkin_start_time').focus();
            return false;
        }

        if (mode === 'existing') {
            const pid = document.getElementById('selected_patient_id').value;
            if (!pid || parseInt(pid, 10) <= 0) {
                e.preventDefault();
                alert('Silakan cari dan pilih Pasien Terdaftar terlebih dahulu, atau beralih ke tab "Daftarkan Pasien Baru".');
                document.getElementById('patientSearchInput').focus();
                return false;
            }
        } else {
            // Mode New: transfer inputs to final hidden fields
            const name = document.getElementById('new_patient_name').value.trim();
            const phone = document.getElementById('new_patient_phone').value.trim();
            const gender = document.getElementById('new_patient_gender').value;
            const nik = document.getElementById('new_patient_nik').value.trim();
            const identityType = document.querySelector('input[name="new_identity_type"]:checked')?.value || 'phone';

            if (!name) {
                e.preventDefault();
                alert('Nama lengkap pasien baru wajib diisi.');
                document.getElementById('new_patient_name').focus();
                return false;
            }

            if (identityType === 'nik') {
                if (!nik) {
                    e.preventDefault();
                    alert('Untuk pendaftaran pasien lansia / tanpa HP, Nomor NIK KTP wajib diisi.');
                    document.getElementById('new_patient_nik').focus();
                    return false;
                }
            } else {
                if (!phone && !nik) {
                    e.preventDefault();
                    alert('Nomor WhatsApp / HP pasien baru wajib diisi (atau pilih opsi Lansia jika mendaftar menggunakan NIK).');
                    document.getElementById('new_patient_phone').focus();
                    return false;
                }
            }

            document.getElementById('selected_patient_id').value = '0';
            document.getElementById('final_patient_name').value = name;
            document.getElementById('final_patient_phone').value = phone;
            document.getElementById('final_patient_gender').value = gender;
            document.getElementById('final_patient_nik').value = nik;
        }
    });

    // Auto-select first slot if none selected
    const slotSelect = document.getElementById('walkin_start_time');
    if (slotSelect && slotSelect.value) {
        handleSlotChange(slotSelect.value);
    }
});

function toggleNewIdentityType(type) {
    const starPhone = document.getElementById('req_star_phone');
    const starNik = document.getElementById('req_star_nik');
    const optLabelNik = document.getElementById('opt_label_nik');
    const phoneInput = document.getElementById('new_patient_phone');
    const nikInput = document.getElementById('new_patient_nik');

    if (type === 'nik') {
        if (starPhone) starPhone.style.display = 'none';
        if (starNik) starNik.style.display = 'inline';
        if (optLabelNik) optLabelNik.style.display = 'none';
        if (phoneInput) phoneInput.placeholder = 'Tidak memiliki HP (opsional jika ada)';
        if (nikInput) {
            nikInput.placeholder = 'Wajib 16 digit NIK KTP';
            nikInput.focus();
        }
    } else {
        if (starPhone) starPhone.style.display = 'inline';
        if (starNik) starNik.style.display = 'none';
        if (optLabelNik) optLabelNik.style.display = 'inline';
        if (phoneInput) {
            phoneInput.placeholder = '08xxxxxxxxxx';
            phoneInput.focus();
        }
        if (nikInput) nikInput.placeholder = '16 digit NIK KTP (opsional)';
    }
}

function escapeHtml(string) {
    const entityMap = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;'
    };
    return String(string).replace(/[&<>"']/g, s => entityMap[s]);
}
</script>
