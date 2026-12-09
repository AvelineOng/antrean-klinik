<style>
/* Sleek internal scrollable containers for clinical workstation */
.clinical-scroll-container {
    overflow-y: auto;
    overscroll-behavior: contain;
    scrollbar-width: thin;
    scrollbar-color: #cbd5e1 #f8fafc;
}
.clinical-scroll-container::-webkit-scrollbar {
    width: 7px;
    height: 7px;
}
.clinical-scroll-container::-webkit-scrollbar-track {
    background: #f1f5f9;
    border-radius: 6px;
}
.clinical-scroll-container::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 6px;
    border: 1px solid #f1f5f9;
}
.clinical-scroll-container::-webkit-scrollbar-thumb:hover {
    background: #94a3b8;
}
.sticky-table-header th {
    position: sticky;
    top: 0;
    z-index: 10;
    background: #f8fafc !important;
    box-shadow: 0 2px 4px rgba(0,0,0,0.06);
}

/* 3 Main Category Tabs: Akupunktur, Fisio, Asisten */
.cat-tabs-bar {
    display: flex;
    gap: 0.65rem;
    align-items: center;
    flex-wrap: wrap;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 0.65rem 1rem;
    margin-bottom: 0.25rem;
}
.cat-tab-btn {
    border: 1.5px solid #cbd5e1;
    background: #ffffff;
    color: #334155;
    padding: 0.55rem 1.3rem;
    border-radius: 9999px;
    font-size: 0.92rem;
    font-weight: 800;
    cursor: pointer;
    transition: all 0.2s ease;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    user-select: none;
}
.cat-tab-btn:hover {
    background: #f8fafc;
    border-color: #94a3b8;
    color: #0f172a;
}
.cat-tab-btn.active-acup {
    background: #059669 !important;
    color: #ffffff !important;
    border-color: #059669 !important;
    box-shadow: 0 2px 8px rgba(5, 150, 105, 0.3);
}
.cat-tab-btn.active-physio {
    background: #2563eb !important;
    color: #ffffff !important;
    border-color: #2563eb !important;
    box-shadow: 0 2px 8px rgba(37, 99, 235, 0.3);
}
.cat-tab-btn.active-asisten {
    background: #0284c7 !important;
    color: #ffffff !important;
    border-color: #0284c7 !important;
    box-shadow: 0 2px 8px rgba(2, 132, 199, 0.3);
}
.cat-badge {
    font-size: 0.74rem;
    font-weight: 800;
    padding: 0.15rem 0.55rem;
    border-radius: 9999px;
    background: rgba(0, 0, 0, 0.08);
}
.cat-tab-btn.active-acup .cat-badge,
.cat-tab-btn.active-physio .cat-badge,
.cat-tab-btn.active-asisten .cat-badge {
    background: rgba(255, 255, 255, 0.25);
    color: #ffffff;
}
</style>

<div style="margin-top: 1rem;">
    <!-- Header -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
        <div>
            <h1 style="font-size: 1.55rem; font-weight: 900; color: #0f172a;">
                🩺 Rekam Medik Akupunktur (Dokter)
            </h1>
            <p style="font-size: 0.92rem; color: #64748b; margin-top: 0.25rem;">
                Pemeriksaan terpadu pasien: kelola rekam medik akupunktur, evaluasi fisioterapi, dan pantau triase asisten medis.
            </p>
        </div>
        <span class="badge badge-available" style="font-size: 0.82rem; padding: 0.4rem 0.85rem;">
            👨‍⚕️ <?= htmlspecialchars($user['name'] ?? 'Dokter') ?>
        </span>
    </div>

    <!-- TOP CLINICAL PATIENT SELECTOR & FILTER BAR -->
    <?php
        $clinicalBaseUrl = '/dokter';
        $clinicalMode = 'dokter';
        require __DIR__ . '/../layouts/_clinical_patient_top_bar.php';
    ?>

    <!-- Main Panel: Patient Record Banner & Category Workstation -->
    <div style="display: flex; flex-direction: column; gap: 1.25rem; min-width: 0;">
            <?php if (!$clinicalProfile): ?>
                <div class="card">
                    <div class="card-body" style="text-align: center; padding: 3rem;">
                        <div style="font-size: 2.5rem; margin-bottom: 0.5rem;">🩺</div>
                        <h3 style="font-weight: 800; color: #0f172a;">Pilih Pasien Terlebih Dahulu</h3>
                        <p style="color: #64748b; font-size: 0.9rem;">Pilih pasien dari antrean hari ini atau direktori pasien di sebelah kiri untuk mencatat rekam medik akupunktur.</p>
                    </div>
                </div>
            <?php else:
                $patient = $clinicalProfile['patient'];
                $acupRecords = $clinicalProfile['acupuncture_records'];
                $physioRecords = $clinicalProfile['physiotherapy_records'];
                $recentAppts = $clinicalProfile['recent_appointments'];

                $isSelectedAppointmentFilled = false;
                if ($selectedAppointmentId > 0) {
                    foreach ($acupRecords as $rec) {
                        if ((int) ($rec['appointment_id'] ?? 0) === $selectedAppointmentId) {
                            $isSelectedAppointmentFilled = true;
                            break;
                        }
                    }
                    if (!$isSelectedAppointmentFilled) {
                        foreach ($acupRecords as $rec) {
                            if (empty($rec['appointment_id']) && ($rec['visit_date'] ?? '') === $selectedDate) {
                                $isSelectedAppointmentFilled = true;
                                break;
                            }
                        }
                    }
                }

                // Pre-compute assistant variables safely to prevent undefined variable errors
                $sys = 0;
                $dia = 0;
                $bpBadge = '#dcfce7; color: #166534; border: 1px solid #bbf7d0;';
                $mods = [];
                $tasks = [];
                if (!empty($assistantRecord)) {
                    $sys = (int)($assistantRecord['systolic'] ?? 0);
                    $dia = (int)($assistantRecord['diastolic'] ?? 0);
                    if ($sys >= 140 || $dia >= 90) {
                        $bpBadge = '#fee2e2; color: #991b1b; border: 1px solid #fecaca;';
                    } elseif ($sys >= 120 || $dia >= 80) {
                        $bpBadge = '#fef3c7; color: #92400e; border: 1px solid #fde68a;';
                    }
                    $mods = json_decode($assistantRecord['prepared_modalities'] ?? '[]', true) ?: [];
                    $tasks = json_decode($assistantRecord['tasks_checklist'] ?? '[]', true) ?: [];
                }
            ?>
                <!-- Patient Summary Header Card -->
                <div class="card" style="border-top: 4px solid #059669;">
                    <div class="card-body" style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem;">
                        <div>
                            <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                                <span style="font-size: 0.75rem; text-transform: uppercase; font-weight: 800; color: #059669;">Pasien Terpilih</span>
                                <?php if (!empty($acupRecords)): ?>
                                    <span class="badge" style="background: #dcfce7; color: #166534; font-size: 0.72rem;">✅ Rekam Medik Sudah Diisi (<?= count($acupRecords) ?> Sesi)</span>
                                <?php else: ?>
                                    <span class="badge" style="background: #fee2e2; color: #991b1b; font-size: 0.72rem;">⏳ Rekam Medik Belum Diisi</span>
                                <?php endif; ?>
                            </div>
                            <h2 style="font-size: 1.35rem; font-weight: 900; color: #0f172a; margin-top: 0.15rem;">
                                <?= htmlspecialchars($patient['name']) ?>
                            </h2>
                            <div style="font-size: 0.85rem; color: #475569; margin-top: 0.25rem;">
                                📞 <?= htmlspecialchars((string)(($patient['phone'] ?? '') ?: 'Tanpa No. HP')) ?>
                                • <?= ($patient['gender'] ?? 'L') === 'P' ? 'Perempuan' : 'Laki-laki' ?>
                                <?php if (!empty($patient['nik'])): ?>
                                    • NIK: <span style="font-family: monospace;"><?= htmlspecialchars($patient['nik']) ?></span>
                                <?php endif; ?>
                            </div>
                            <?php if (!empty($patient['medical_history'])): ?>
                                <div style="margin-top: 0.5rem; font-size: 0.82rem; background: #fffbeb; border: 1px solid #fde68a; color: #92400e; padding: 0.45rem 0.7rem; border-radius: 8px;">
                                    <strong>Riwayat Dasar / Alergi:</strong> <?= htmlspecialchars($patient['medical_history']) ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Summary Badges & Direct Category Links -->
                        <div style="display: flex; gap: 0.65rem; flex-wrap: wrap; align-items: center;">
                            <?php if (!empty($assistantRecord) && $sys > 0): ?>
                                <div style="background: #f0fdf4; border: 1px solid #bbf7d0; padding: 0.55rem 0.9rem; border-radius: 10px; text-align: center; cursor: pointer;" onclick="switchCategory('asisten')" title="Klik untuk lihat data Asisten Medis">
                                    <div style="font-size: 1.15rem; font-weight: 900; color: #166534;"><?= $sys ?>/<?= $dia ?></div>
                                    <div style="font-size: 0.7rem; font-weight: 700; color: #166534;">Tensi (Asisten)</div>
                                </div>
                            <?php endif; ?>
                            <div style="background: #ecfdf5; border: 1px solid #bbf7d0; padding: 0.55rem 0.9rem; border-radius: 10px; text-align: center; cursor: pointer;" onclick="switchCategory('acup')" title="Klik untuk lihat data Akupunktur">
                                <div style="font-size: 1.15rem; font-weight: 900; color: #059669;"><?= count($acupRecords) ?></div>
                                <div style="font-size: 0.7rem; font-weight: 700; color: #065f46;">Sesi Akupunktur</div>
                            </div>
                            <div style="background: #eff6ff; border: 1px solid #bfdbfe; padding: 0.55rem 0.9rem; border-radius: 10px; text-align: center; cursor: pointer;" onclick="switchCategory('physio')" title="Klik untuk lihat data Fisioterapi">
                                <div style="font-size: 1.15rem; font-weight: 900; color: #0284c7;"><?= count($physioRecords) ?></div>
                                <div style="font-size: 0.7rem; font-weight: 700; color: #1e40af;">Kontrol Fisio</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 3 KATEGORI UTAMA: AKUPUNKTUR, FISIO, ASISTEN -->
                <div class="cat-tabs-bar">
                    <button type="button" class="cat-tab-btn active-acup" id="tabCatAcup" onclick="switchCategory('acup')">
                        <span>💉</span>
                        <span>Akupunktur</span>
                        <span class="cat-badge"><?= count($acupRecords) ?> Sesi</span>
                    </button>
                    <button type="button" class="cat-tab-btn" id="tabCatPhysio" onclick="switchCategory('physio')">
                        <span>🦴</span>
                        <span>Fisio</span>
                        <span class="cat-badge"><?= count($physioRecords) ?> Sesi</span>
                    </button>
                    <button type="button" class="cat-tab-btn" id="tabCatAssistant" onclick="switchCategory('asisten')">
                        <span>🩺</span>
                        <span>Asisten</span>
                        <?php if (!empty($assistantRecord) && $sys > 0): ?>
                            <span class="cat-badge"><?= $sys ?>/<?= $dia ?> mmHg</span>
                        <?php endif; ?>
                    </button>
                </div>

                <!-- ==================== KATEGORI 1: AKUPUNKTUR ==================== -->
                <div id="secAcup" style="display: flex; flex-direction: column; gap: 1.5rem;">
                    
                    <!-- Quick Assistant Vital Pill if available -->
                    <?php if (!empty($assistantRecord) && $sys > 0): ?>
                        <div style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 10px; padding: 0.65rem 1rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
                            <div style="display: flex; align-items: center; gap: 0.65rem; font-size: 0.85rem; color: #166534; flex-wrap: wrap;">
                                <span style="font-weight: 800;">🩺 Triase Asisten:</span>
                                <span>Tensi: <strong><?= $sys ?>/<?= $dia ?> mmHg</strong></span>
                                <?php if (!empty($assistantRecord['pulse_rate'])): ?>
                                    • Nadi: <strong><?= $assistantRecord['pulse_rate'] ?> bpm</strong>
                                <?php endif; ?>
                                <?php if (!empty($assistantRecord['chief_complaint'])): ?>
                                    • Keluhan: <em>"<?= htmlspecialchars($assistantRecord['chief_complaint']) ?>"</em>
                                <?php endif; ?>
                            </div>
                            <button type="button" onclick="switchCategory('asisten')" class="btn btn-sm" style="background: #ffffff; border: 1px solid #86efac; color: #166534; font-size: 0.76rem; font-weight: 700; padding: 0.25rem 0.65rem;">
                                Lihat Lengkap Asisten ↗
                            </button>
                        </div>
                    <?php endif; ?>

                    <!-- FORM REKAM MEDIK AKUPUNKTUR DOKTER (SELALU TERBUKA) -->
                    <div class="card" id="acupFormCard" style="border-left: 5px solid #059669; background: #ffffff;">
                        <div class="card-header" style="background: #f0fdf4; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #dcfce7; padding: 0.85rem 1.25rem;">
                            <h3 id="acupFormTitle" style="font-size: 1.05rem; font-weight: 800; color: #065f46; margin: 0;">
                                ✍️ Catat Rekam Medik Tindakan Akupunktur Baru
                            </h3>
                            <button type="button" id="acupResetBtn" onclick="resetAcupForm()" class="btn btn-sm btn-secondary" style="display: none;">
                                ✕ Batal Edit (Catat Baru)
                            </button>
                        </div>
                        <form action="<?= \App\Config\App::baseUrl('/dokter/rekam-medik/save') ?>" method="POST">
                            <div class="card-body" style="padding: 1.25rem;">
                                <input type="hidden" name="record_id" id="acup_record_id" value="0">
                                <input type="hidden" name="patient_id" value="<?= (int) $patient['id'] ?>">

                                <div class="grid-3" style="margin-bottom: 1rem;">
                                    <div class="form-group">
                                        <label class="form-label" style="font-weight: 700; color: #1e293b;">Tanggal Tindakan *</label>
                                        <input type="date" name="visit_date" id="acup_visit_date" class="form-control" value="<?= htmlspecialchars($selectedDate) ?>" required>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label" style="font-weight: 700; color: #1e293b;">Terkait Kunjungan / Antrean</label>
                                        <select name="appointment_id" id="acup_appointment_id" class="form-control">
                                            <option value="">-- Kunjungan / Catatan Umum --</option>
                                            <?php foreach ($recentAppts as $ra): ?>
                                                <option value="<?= (int) $ra['id'] ?>" <?= ((int) $selectedAppointmentId === (int) $ra['id']) ? 'selected' : '' ?>>
                                                    <?= date('d/m/Y', strtotime($ra['appointment_date'])) ?> <?= substr($ra['start_time'], 0, 5) ?> • <?= htmlspecialchars($ra['booking_code']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label" style="font-weight: 700; color: #1e293b;">Durasi Sesi (Menit)</label>
                                        <input type="number" name="session_duration_minutes" id="acup_duration" class="form-control" value="60" min="10" max="180">
                                    </div>
                                </div>

                                <div class="grid-2" style="margin-bottom: 1rem;">
                                    <div class="form-group">
                                        <label class="form-label" style="font-weight: 700; color: #1e293b;">Keluhan Utama / Anamnesa Pasien *</label>
                                        <textarea name="chief_complaint" id="acup_complaint" class="form-control" rows="2" placeholder="Contoh: Nyeri pinggang bawah menjalar ke kaki kanan sejak 2 minggu..." required></textarea>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label" style="font-weight: 700; color: #1e293b;">Diagnosa Medis &amp; Pemeriksaan TCM (Lidah / Nadi / Sindrom)</label>
                                        <textarea name="tcm_diagnosis" id="acup_tcm" class="form-control" rows="2" placeholder="Contoh: Ischialgia / HNP Lumbal — Sindrom Stagnasi Qi &amp; Darah meridian BL..."></textarea>
                                    </div>
                                </div>

                                <div class="form-group" style="margin-bottom: 1rem;">
                                    <label class="form-label" style="font-weight: 700; color: #1e293b;">Titik Akupunktur yang Ditusuk *</label>
                                    <input type="text" name="acupuncture_points" id="acup_points" class="form-control" placeholder="Contoh: BL23, BL25, BL40, GB30, GB34, Ashi Point" required>
                                </div>

                                <div class="form-group" style="margin-bottom: 1rem;">
                                    <label class="form-label" style="font-weight: 700; color: #1e293b;">Modalitas &amp; Alat Terapi yang Digunakan</label>
                                    <div class="modality-check-grid">
                                        <?php foreach ($modalitiesList as $idx => $mod): ?>
                                            <label class="modality-check-item">
                                                <input type="checkbox" name="modalities[]" value="<?= htmlspecialchars($mod) ?>" class="acup-modality-chk" id="acup_mod_<?= $idx ?>">
                                                <span><?= htmlspecialchars($mod) ?></span>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                </div>

                                <div class="form-group" style="margin-bottom: 1rem;">
                                    <label class="form-label" style="font-weight: 700; color: #1e293b;">Detail Tindakan yang Dilakukan *</label>
                                    <textarea name="actions_performed" id="acup_actions" class="form-control" rows="3" placeholder="Jelaskan detail tindakan: misal penusukan jarum filiform 0.25x40mm titik BL23-GB34 selama 25 menit + elektro-akupunktur 2Hz + TDP..." required></textarea>
                                </div>

                                <div class="grid-2" style="margin-bottom: 1rem;">
                                    <div class="form-group">
                                        <label class="form-label" style="font-weight: 700; color: #1e293b;">Respon &amp; Kondisi Pasien Setelah Tindakan</label>
                                        <textarea name="patient_response" id="acup_response" class="form-control" rows="2" placeholder="Contoh: Rasa tegang berkurang, sensasi hangat nyaman di lumbal..."></textarea>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label" style="font-weight: 700; color: #1e293b;">Rencana Lanjutan &amp; Edukasi Pasien</label>
                                        <textarea name="follow_up_plan" id="acup_plan" class="form-control" rows="2" placeholder="Contoh: Jadwalkan kembali 2x seminggu, kompres hangat..."></textarea>
                                    </div>
                                </div>

                                <div style="display: flex; gap: 1.25rem; flex-wrap: wrap; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 0.85rem 1rem; margin-bottom: 1.25rem;">
                                    <label style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.88rem; font-weight: 700; color: #0284c7; cursor: pointer;">
                                        <input type="checkbox" name="needs_physiotherapy" id="acup_needs_physio" value="1" style="width: 1.1rem; height: 1.1rem; accent-color: #0284c7;">
                                        🦴 Rujuk / Lanjutkan ke Kontrol Fisioterapi
                                    </label>
                                </div>

                                <button type="submit" class="btn btn-primary" style="width: 100%; font-size: 1rem; padding: 0.75rem; font-weight: 800;">
                                    💾 Simpan Rekam Medik Akupunktur
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- RIWAYAT REKAM MEDIK AKUPUNKTUR -->
                    <div class="card" id="acupHistorySection" style="border-left: 5px solid #059669; background: #ffffff;">
                        <div class="card-header" style="background: #f8fafc; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem; border-bottom: 1px solid #e2e8f0; padding: 0.85rem 1.25rem;">
                            <div>
                                <h3 style="font-size: 1.05rem; font-weight: 800; color: #0f172a; margin: 0; display: flex; align-items: center; gap: 0.4rem;">
                                    <span>📚</span> Riwayat Rekam Medik Akupunktur Dokter
                                    <span class="badge" style="background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; font-size: 0.78rem; font-weight: 800;">
                                        <?= count($acupRecords) ?> Sesi Terapi
                                    </span>
                                </h3>
                                <div style="font-size: 0.8rem; color: #64748b; margin-top: 0.2rem;">
                                    Seluruh catatan tindakan akupunktur pasien yang pernah dilakukan di klinik
                                </div>
                            </div>
                            <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                                <?php if (!empty($acupRecords)): ?>
                                    <input type="text" id="acupSearchInput" oninput="filterAcupCards()" placeholder="🔍 Cari keluhan, titik, diagnosa..." class="form-control" style="width: 240px; font-size: 0.82rem; padding: 0.35rem 0.65rem; border-radius: 6px;">
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="card-body clinical-scroll-container" style="max-height: 560px; overflow-y: auto; padding: 1.25rem; background: #fafafa;">
                            <?php if (empty($acupRecords)): ?>
                                <div style="text-align: center; padding: 3rem 1.5rem; color: #64748b;">
                                    <div style="font-size: 2.2rem; margin-bottom: 0.4rem;">📝</div>
                                    <div style="font-weight: 700; color: #334155; font-size: 0.95rem;">Belum ada catatan rekam medik akupunktur</div>
                                    <div style="font-size: 0.82rem; margin-top: 0.25rem;">Gunakan formulir di atas untuk mencatat sesi tindakan akupunktur pertama pasien ini.</div>
                                </div>
                            <?php else: 
                                $totalAcup = count($acupRecords);
                            ?>
                                <div id="acupCardsContainer" style="display: flex; flex-direction: column; gap: 1rem;">
                                    <?php foreach ($acupRecords as $idx => $rec): 
                                        $searchBlob = strtolower(htmlspecialchars($rec['chief_complaint'] . ' ' . ($rec['tcm_diagnosis'] ?? '') . ' ' . $rec['acupuncture_points'] . ' ' . ($rec['modalities'] ?? '') . ' ' . $rec['visit_date']));
                                    ?>
                                        <div class="clinical-record-card acup-item-card" data-search="<?= $searchBlob ?>" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 1rem 1.25rem; box-shadow: 0 1px 3px rgba(0,0,0,0.04);">
                                            <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 0.65rem;">
                                                <div>
                                                    <span style="font-weight: 900; color: #059669; font-size: 1.02rem;">
                                                        Sesi #<?= $totalAcup - $idx ?> • 📅 <?= date('d M Y', strtotime($rec['visit_date'])) ?>
                                                    </span>
                                                    <span style="font-size: 0.82rem; color: #64748b; margin-left: 0.35rem;">
                                                        • <?= (int) $rec['session_duration_minutes'] ?> menit • Oleh <strong><?= htmlspecialchars($rec['doctor_name']) ?></strong>
                                                    </span>
                                                    <?php if (!empty($rec['booking_code'])): ?>
                                                        <span class="badge badge-online" style="font-size: 0.68rem;"><?= htmlspecialchars($rec['booking_code']) ?></span>
                                                    <?php endif; ?>
                                                    <?php if ((int) $rec['needs_physiotherapy'] === 1): ?>
                                                        <span class="badge badge-walkin" style="font-size: 0.68rem;">🦴 Rujuk Fisioterapi</span>
                                                    <?php endif; ?>
                                                </div>
                                                <div style="display: flex; gap: 0.4rem;">
                                                    <button type="button" class="btn btn-sm btn-secondary" onclick='loadAcupEdit(<?= json_encode($rec, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                                                        ✏️ Edit
                                                    </button>
                                                    <form action="<?= \App\Config\App::baseUrl('/dokter/rekam-medik/delete') ?>" method="POST" onsubmit="return confirm('Hapus catatan rekam medik akupunktur ini?');" style="display: inline;">
                                                        <input type="hidden" name="record_id" value="<?= (int) $rec['id'] ?>">
                                                        <input type="hidden" name="patient_id" value="<?= (int) $patient['id'] ?>">
                                                        <input type="hidden" name="appointment_id" value="<?= (int) ($rec['appointment_id'] ?: $selectedAppointmentId) ?>">
                                                        <input type="hidden" name="visit_date" value="<?= htmlspecialchars($selectedDate) ?>">
                                                        <button type="submit" class="btn btn-sm btn-danger">🗑️</button>
                                                    </form>
                                                </div>
                                            </div>

                                            <div style="font-size: 0.88rem; display: grid; gap: 0.45rem; color: #1e293b;">
                                                <div><strong>Keluhan Utama:</strong> <?= nl2br(htmlspecialchars($rec['chief_complaint'])) ?></div>
                                                <?php if (!empty($rec['tcm_diagnosis'])): ?>
                                                    <div><strong>Diagnosa / TCM:</strong> <?= nl2br(htmlspecialchars($rec['tcm_diagnosis'])) ?></div>
                                                <?php endif; ?>
                                                <div>
                                                    <strong>Titik Akupunktur:</strong>
                                                    <span style="font-family: monospace; background: #ecfdf5; color: #065f46; padding: 0.15rem 0.5rem; border-radius: 6px; font-weight: 700; border: 1px solid #a7f3d0;">
                                                        <?= htmlspecialchars($rec['acupuncture_points']) ?>
                                                    </span>
                                                </div>
                                                <?php if (!empty($rec['modalities'])): ?>
                                                    <div><strong>Modalitas:</strong> <?= htmlspecialchars($rec['modalities']) ?></div>
                                                <?php endif; ?>
                                                <div style="background: #f8fafc; border-radius: 8px; padding: 0.65rem 0.85rem; border: 1px solid #e2e8f0;">
                                                    <strong style="color: #0f172a;">Tindakan yang Dilakukan:</strong><br>
                                                    <span style="color: #334155; line-height: 1.45;"><?= nl2br(htmlspecialchars($rec['actions_performed'])) ?></span>
                                                </div>
                                                <?php if (!empty($rec['patient_response'])): ?>
                                                    <div><strong>Respon Pasien:</strong> <?= nl2br(htmlspecialchars($rec['patient_response'])) ?></div>
                                                <?php endif; ?>
                                                <?php if (!empty($rec['follow_up_plan'])): ?>
                                                    <div><strong>Rencana Lanjutan:</strong> <?= nl2br(htmlspecialchars($rec['follow_up_plan'])) ?></div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                </div>

                <!-- ==================== KATEGORI 2: FISIOTERAPI ==================== -->
                <div id="secPhysio" style="display: none; flex-direction: column; gap: 1.5rem;">
                    
                    <div class="card" id="physioHistorySection" style="border-left: 5px solid #2563eb; background: #ffffff;">
                        <div class="card-header" style="background: #eff6ff; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem; border-bottom: 1px solid #dbeafe; padding: 0.85rem 1.25rem;">
                            <div>
                                <h3 style="font-size: 1.05rem; font-weight: 800; color: #1e40af; margin: 0; display: flex; align-items: center; gap: 0.4rem;">
                                    <span>🦴</span> Riwayat Kontrol Fisioterapi Pasien (Koordinasi Tim)
                                    <span class="badge badge-online" style="font-size: 0.78rem; font-weight: 800;"><?= count($physioRecords) ?> Sesi</span>
                                </h3>
                                <div style="font-size: 0.8rem; color: #3b82f6; margin-top: 0.2rem;">
                                    Evaluasi nyeri VAS, intervensi modalitas, dan catatan perkembangan dari fisioterapis (Bima Pratama, S.Ft)
                                </div>
                            </div>
                        </div>
                        <?php if (empty($physioRecords)): ?>
                            <div class="card-body" style="text-align: center; padding: 3rem; color: #64748b;">
                                <div style="font-size: 2.2rem; margin-bottom: 0.4rem;">🦴</div>
                                <div style="font-weight: 700; color: #334155; font-size: 0.95rem;">Belum ada riwayat terapi fisik / fisioterapi</div>
                                <div style="font-size: 0.82rem; margin-top: 0.25rem;">Pasien belum pernah menjalani sesi di bagian fisioterapi atau belum dirujuk.</div>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive clinical-scroll-container" style="max-height: 520px; overflow-y: auto;">
                                <table class="table" style="font-size: 0.84rem; margin-bottom: 0;">
                                    <thead class="sticky-table-header">
                                        <tr>
                                            <th style="min-width: 130px;">Sesi &amp; Tgl</th>
                                            <th style="min-width: 100px;">Nyeri (VAS)</th>
                                            <th style="min-width: 180px;">Tindakan Fisio</th>
                                            <th style="min-width: 150px;">Status Perkembangan</th>
                                            <th style="min-width: 220px;">Catatan Fisio</th>
                                            <th style="text-align: center; width: 120px;">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($physioRecords as $pr):
                                            $pStatus = $pr['progress_status'] ?? 'ada_progres';
                                            $badgeCls = $pStatus === 'membaik_signifikan' ? 'badge-available' : ($pStatus === 'perlu_evaluasi' ? 'badge-booked' : 'badge-online');
                                        ?>
                                            <tr>
                                                <td>
                                                    <strong style="color: #0284c7;">Sesi #<?= (int) $pr['session_number'] ?></strong>
                                                    <div style="font-size: 0.75rem; color: #64748b;"><?= date('d/m/Y', strtotime($pr['session_date'])) ?></div>
                                                    <div style="font-size: 0.74rem; color: #1e40af; font-weight: 700; margin-top: 0.2rem;">
                                                        🦴 <?= htmlspecialchars($pr['physio_name'] ?? 'Bima Pratama, S.Ft') ?>
                                                    </div>
                                                </td>
                                                <td>
                                                    <?= $pr['pain_score_before'] !== null ? (int) $pr['pain_score_before'] : '-' ?>
                                                    &rarr;
                                                    <strong style="color: #059669;"><?= $pr['pain_score_after'] !== null ? (int) $pr['pain_score_after'] : '-' ?></strong>
                                                </td>
                                                <td><?= htmlspecialchars($pr['therapy_given']) ?></td>
                                                <td><span class="badge <?= $badgeCls ?>"><?= htmlspecialchars($progressLabels[$pStatus] ?? $pStatus) ?></span></td>
                                                <td style="max-width: 260px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="<?= htmlspecialchars($pr['progress_notes']) ?>">
                                                    <?= htmlspecialchars($pr['progress_notes']) ?>
                                                </td>
                                                <td style="text-align: center; white-space: nowrap;">
                                                    <button type="button" 
                                                            class="btn btn-sm" 
                                                            style="background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; font-size: 0.78rem; padding: 0.35rem 0.65rem; border-radius: 6px; font-weight: 700; display: inline-flex; align-items: center; gap: 0.3rem;"
                                                            onclick='openPhysioDetailModal(<?= json_encode($pr, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                                                        👁️ Lihat Detail
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>

                </div>

                <!-- ==================== KATEGORI 3: ASISTEN MEDIS ==================== -->
                <div id="secAssistant" style="display: none; flex-direction: column; gap: 1.5rem;">
                    
                    <?php if (!empty($assistantRecord)): ?>
                        <div class="card" id="assistantInfoSection" style="border-left: 5px solid #0284c7; background: #ffffff;">
                            <div class="card-header" style="background: #f8fafc; padding: 0.85rem 1.25rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem; border-bottom: 1px solid #e2e8f0;">
                                <div style="font-size: 0.92rem; font-weight: 800; color: #0369a1; display: flex; align-items: center; gap: 0.4rem;">
                                    <span>🩺</span> Data Triase Asisten Medis: <strong><?= htmlspecialchars($assistantRecord['assistant_name'] ?? 'Asisten Medis') ?></strong>
                                    <span style="font-size: 0.78rem; color: #64748b; font-weight: 600;">(<?= date('H:i', strtotime($assistantRecord['created_at'])) ?> WIB)</span>
                                </div>
                                <span class="badge" style="background: <?= $bpBadge ?> font-weight: 800; font-size: 0.9rem; padding: 0.35rem 0.85rem; border-radius: 9999px;">
                                    Tensi (TD): <?= $sys ?> / <?= $dia ?> mmHg
                                </span>
                            </div>

                            <div class="card-body" style="padding: 1.25rem;">
                                <div style="display: flex; gap: 0.75rem; flex-wrap: wrap; font-size: 0.84rem; color: #334155; margin-bottom: 1rem;">
                                    <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.5rem 0.85rem;">
                                        <strong style="color: #64748b; display: block; font-size: 0.72rem; text-transform: uppercase;">Denyut Nadi</strong>
                                        <span style="font-size: 1.1rem; font-weight: 800; color: #0f172a;"><?= !empty($assistantRecord['pulse_rate']) ? $assistantRecord['pulse_rate'].' <small style="font-size:0.75rem;font-weight:normal;">bpm</small>' : '-' ?></span>
                                    </div>
                                    <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.5rem 0.85rem;">
                                        <strong style="color: #64748b; display: block; font-size: 0.72rem; text-transform: uppercase;">Suhu Tubuh</strong>
                                        <span style="font-size: 1.1rem; font-weight: 800; color: #0f172a;"><?= !empty($assistantRecord['temperature']) ? $assistantRecord['temperature'].' <small style="font-size:0.75rem;font-weight:normal;">°C</small>' : '-' ?></span>
                                    </div>
                                    <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.5rem 0.85rem;">
                                        <strong style="color: #64748b; display: block; font-size: 0.72rem; text-transform: uppercase;">Saturasi O2</strong>
                                        <span style="font-size: 1.1rem; font-weight: 800; color: #0f172a;"><?= !empty($assistantRecord['spo2']) ? $assistantRecord['spo2'].' <small style="font-size:0.75rem;font-weight:normal;">%</small>' : '-' ?></span>
                                    </div>
                                    <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.5rem 0.85rem;">
                                        <strong style="color: #64748b; display: block; font-size: 0.72rem; text-transform: uppercase;">Berat Badan</strong>
                                        <span style="font-size: 1.1rem; font-weight: 800; color: #0f172a;"><?= !empty($assistantRecord['weight_kg']) ? $assistantRecord['weight_kg'].' <small style="font-size:0.75rem;font-weight:normal;">kg</small>' : '-' ?></span>
                                    </div>
                                </div>

                                <?php if (!empty($assistantRecord['chief_complaint'])): ?>
                                    <div style="background: #ffffff; border: 1px solid #e2e8f0; padding: 0.75rem 1rem; border-radius: 8px; margin-bottom: 0.85rem;">
                                        <strong style="color: #0f172a; font-size: 0.84rem; display: block; margin-bottom: 3px;">📝 Keluhan Awal Saat Pasien Tiba:</strong>
                                        <div style="font-size: 0.9rem; color: #334155; line-height: 1.5;"><?= nl2br(htmlspecialchars($assistantRecord['chief_complaint'])) ?></div>
                                    </div>
                                <?php endif; ?>

                                <?php if (!empty($assistantRecord['triage_notes'])): ?>
                                    <div style="background: #fffbeb; border: 1px solid #fef08a; padding: 0.75rem 1rem; border-radius: 8px; margin-bottom: 0.85rem;">
                                        <strong style="color: #92400e; font-size: 0.84rem; display: block; margin-bottom: 3px;">💬 Catatan Tambahan untuk Dokter dr. Lenny:</strong>
                                        <div style="font-size: 0.9rem; color: #78350f; line-height: 1.5;"><?= nl2br(htmlspecialchars($assistantRecord['triage_notes'])) ?></div>
                                    </div>
                                <?php endif; ?>

                                <?php if (!empty($mods)): ?>
                                    <div style="background: #f0f9ff; border: 1px solid #bae6fd; padding: 0.65rem 1rem; border-radius: 8px; margin-bottom: 0.85rem;">
                                        <strong style="color: #0369a1; font-size: 0.84rem; display: block; margin-bottom: 0.4rem;">⚡ Alat Medis yang Sudah Disiapkan di Bilik:</strong>
                                        <div style="display: flex; align-items: center; gap: 0.45rem; flex-wrap: wrap;">
                                            <?php foreach ($mods as $m): ?>
                                                <span style="background: #ffffff; color: #0284c7; border: 1px solid #93c5fd; padding: 4px 10px; border-radius: 6px; font-size: 0.78rem; font-weight: 700;">
                                                    ✓ <?= htmlspecialchars($m) ?>
                                                </span>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <div style="display: flex; justify-content: flex-end; margin-top: 0.5rem;">
                                    <a href="<?= \App\Config\App::baseUrl('/asisten?patient_id=' . (int)$patient['id'] . '&appointment_id=' . (int)$selectedAppointmentId . '&date=' . urlencode($selectedDate)) ?>" target="_blank" class="btn btn-sm" style="background: #f0f9ff; border: 1px solid #bae6fd; color: #0284c7; font-weight: 700; font-size: 0.8rem; padding: 0.35rem 0.8rem;">
                                        Buka Meja Asisten Medis ↗
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <!-- Assistant record placeholder if not filled yet -->
                        <div class="card" id="assistantInfoSection" style="border-left: 5px solid #94a3b8; background: #ffffff;">
                            <div class="card-body" style="padding: 2.5rem 1.5rem; text-align: center; color: #64748b;">
                                <div style="font-size: 2.2rem; margin-bottom: 0.4rem;">🩺</div>
                                <div style="font-weight: 800; color: #334155; font-size: 1rem;">Belum Ada Input Triase Asisten Medis</div>
                                <div style="font-size: 0.84rem; margin-top: 0.25rem; max-width: 500px; margin-left: auto; margin-right: auto;">
                                    Asisten medis belum menginput pemeriksaan tanda vital awal untuk pasien ini hari ini (opsional).
                                </div>
                                <div style="margin-top: 1rem; display: flex; gap: 0.5rem; justify-content: center;">
                                    <a href="<?= \App\Config\App::baseUrl('/asisten?patient_id=' . (int)$patient['id'] . '&appointment_id=' . (int)$selectedAppointmentId . '&date=' . urlencode($selectedDate)) ?>" target="_blank" class="btn btn-sm" style="background: #f0f9ff; border: 1px solid #bae6fd; color: #0284c7; font-weight: 700;">
                                        Buka Meja Asisten Medis ↗
                                    </a>
                                    <button type="button" onclick="switchCategory('acup')" class="btn btn-sm btn-primary">
                                        💉 Kembali ke Akupunktur
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                </div>

            <?php endif; ?>
    </div>
</div>

<!-- Included Physiotherapy Detail Modal -->
<?php require __DIR__ . '/../layouts/_physio_detail_modal.php'; ?>

<script>
function switchCategory(cat) {
    const secAcup = document.getElementById('secAcup');
    const secPhysio = document.getElementById('secPhysio');
    const secAssistant = document.getElementById('secAssistant');

    const btnAcup = document.getElementById('tabCatAcup');
    const btnPhysio = document.getElementById('tabCatPhysio');
    const btnAssistant = document.getElementById('tabCatAssistant');

    // Reset button states
    [btnAcup, btnPhysio, btnAssistant].forEach(btn => {
        if (btn) {
            btn.classList.remove('active-acup', 'active-physio', 'active-asisten');
        }
    });

    // Hide all category sections
    if (secAcup) secAcup.style.display = 'none';
    if (secPhysio) secPhysio.style.display = 'none';
    if (secAssistant) secAssistant.style.display = 'none';

    if (cat === 'physio') {
        if (secPhysio) secPhysio.style.display = 'flex';
        if (btnPhysio) btnPhysio.classList.add('active-physio');
    } else if (cat === 'asisten') {
        if (secAssistant) secAssistant.style.display = 'flex';
        if (btnAssistant) btnAssistant.classList.add('active-asisten');
    } else {
        // Default to 'acup'
        cat = 'acup';
        if (secAcup) secAcup.style.display = 'flex';
        if (btnAcup) btnAcup.classList.add('active-acup');
    }

    try {
        localStorage.setItem('doctor_active_category', cat);
    } catch (e) {}
}

function loadAcupEdit(rec) {
    // Make sure Akupunktur category is active
    switchCategory('acup');

    document.getElementById('acup_record_id').value = rec.id || 0;
    document.getElementById('acup_visit_date').value = rec.visit_date || '';
    document.getElementById('acup_appointment_id').value = rec.appointment_id || '';
    document.getElementById('acup_duration').value = rec.session_duration_minutes || 60;
    document.getElementById('acup_complaint').value = rec.chief_complaint || '';
    document.getElementById('acup_tcm').value = rec.tcm_diagnosis || '';
    document.getElementById('acup_points').value = rec.acupuncture_points || '';
    document.getElementById('acup_actions').value = rec.actions_performed || '';
    document.getElementById('acup_response').value = rec.patient_response || '';
    document.getElementById('acup_plan').value = rec.follow_up_plan || '';
    document.getElementById('acup_needs_physio').checked = Number(rec.needs_physiotherapy) === 1;

    const chosen = (rec.modalities || '').split(',').map(s => s.trim());
    document.querySelectorAll('.acup-modality-chk').forEach(chk => {
        chk.checked = chosen.includes(chk.value);
    });

    document.getElementById('acupFormTitle').textContent = '✏️ Edit Rekam Medik Akupunktur #' + rec.id;
    document.getElementById('acupResetBtn').style.display = 'inline-flex';
    document.getElementById('acupFormCard').scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function resetAcupForm() {
    document.getElementById('acup_record_id').value = 0;
    document.getElementById('acup_complaint').value = '';
    document.getElementById('acup_tcm').value = '';
    document.getElementById('acup_points').value = '';
    document.getElementById('acup_actions').value = '';
    document.getElementById('acup_response').value = '';
    document.getElementById('acup_plan').value = '';
    document.getElementById('acup_needs_physio').checked = false;
    document.querySelectorAll('.acup-modality-chk').forEach(chk => { chk.checked = false; });
    document.getElementById('acupFormTitle').textContent = '✍️ Catat Rekam Medik Tindakan Akupunktur Baru';
    document.getElementById('acupResetBtn').style.display = 'none';
}

function filterAcupCards() {
    const input = document.getElementById('acupSearchInput');
    if (!input) return;
    const query = input.value.toLowerCase().trim();
    const cards = document.querySelectorAll('.acup-item-card');
    cards.forEach(card => {
        const searchBlob = card.getAttribute('data-search') || '';
        if (!query || searchBlob.includes(query)) {
            card.style.display = 'block';
        } else {
            card.style.display = 'none';
        }
    });
}

// Restore active category on load
document.addEventListener('DOMContentLoaded', function() {
    try {
        const savedCat = localStorage.getItem('doctor_active_category');
        if (savedCat === 'physio' || savedCat === 'asisten') {
            switchCategory(savedCat);
        } else {
            switchCategory('acup');
        }
    } catch (e) {
        switchCategory('acup');
    }
});
</script>
