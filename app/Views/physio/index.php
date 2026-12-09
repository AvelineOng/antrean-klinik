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
</style>

<div style="margin-top: 1rem;">
    <!-- Header -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
        <div>
            <h1 style="font-size: 1.55rem; font-weight: 900; color: #0f172a;">
                🦴 Rekam Medik Fisioterapi &amp; Kontrol Perkembangan Pasien
            </h1>
            <p style="font-size: 0.92rem; color: #64748b; margin-top: 0.25rem;">
                Pantau progres pemulihan, skala nyeri (VAS), lingkup gerak sendi (ROM), dan evaluasi sesi setelah fisioterapi.
            </p>
        </div>
        <span class="badge badge-online" style="font-size: 0.82rem; padding: 0.4rem 0.85rem;">
            🦴 <?= htmlspecialchars($user['name'] ?? 'Fisioterapis') ?>
        </span>
    </div>

    <!-- TOP CLINICAL PATIENT SELECTOR & FILTER BAR -->
    <?php
        $clinicalBaseUrl = '/fisio';
        $clinicalMode = 'fisio';
        require __DIR__ . '/../layouts/_clinical_patient_top_bar.php';
    ?>

    <!-- Main Panel (Full Width) -->
    <div style="display: flex; flex-direction: column; gap: 1.5rem; min-width: 0;">
            <?php if (!$clinicalProfile): ?>
                <div class="card">
                    <div class="card-body" style="text-align: center; padding: 3rem;">
                        <div style="font-size: 2.5rem; margin-bottom: 0.5rem;">🦴</div>
                        <h3 style="font-weight: 800; color: #0f172a;">Pilih Pasien Terlebih Dahulu</h3>
                        <p style="color: #64748b; font-size: 0.9rem;">Pilih pasien dari antrean hari ini atau direktori pasien di sebelah kiri untuk mencatat kontrol perkembangan fisioterapi.</p>
                    </div>
                </div>
            <?php else:
                $patient = $clinicalProfile['patient'];
                $acupRecords = $clinicalProfile['acupuncture_records'];
                $physioRecords = $clinicalProfile['physiotherapy_records'];
                $recentAppts = $clinicalProfile['recent_appointments'];
                $nextSession = (int) ($clinicalProfile['next_physio_session'] ?? 1);
                $latestPhysio = $physioRecords[0] ?? null;
            ?>
                <!-- Patient Progress Summary Banner -->
                <div class="card" style="border-top: 4px solid #0284c7;">
                    <div class="card-body" style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem;">
                        <div>
                            <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                                <span style="font-size: 0.75rem; text-transform: uppercase; font-weight: 800; color: #0284c7;">Pasien Kontrol Fisioterapi</span>
                                <?php if (!empty($physioRecords)): ?>
                                    <span class="badge" style="background: #dcfce7; color: #166534; font-size: 0.72rem;">✅ Rekam Medik Fisio Sudah Diisi (<?= count($physioRecords) ?> Sesi)</span>
                                <?php else: ?>
                                    <span class="badge" style="background: #fee2e2; color: #991b1b; font-size: 0.72rem;">⏳ Rekam Medik Fisio Belum Diisi</span>
                                <?php endif; ?>
                            </div>
                            <h2 style="font-size: 1.35rem; font-weight: 900; color: #0f172a; margin-top: 0.15rem;">
                                <?= htmlspecialchars($patient['name']) ?>
                            </h2>
                            <div style="font-size: 0.85rem; color: #475569; margin-top: 0.25rem;">
                                📞 <?= htmlspecialchars((string)(($patient['phone'] ?? '') ?: 'Tanpa No. HP')) ?>
                                • <?= ($patient['gender'] ?? 'L') === 'P' ? 'Perempuan' : 'Laki-laki' ?>
                            </div>
                        </div>

                        <div style="display: flex; gap: 0.65rem; flex-wrap: wrap;">
                            <div style="background: #eff6ff; border: 1px solid #bfdbfe; padding: 0.55rem 0.9rem; border-radius: 10px; text-align: center;">
                                <div style="font-size: 1.25rem; font-weight: 900; color: #0284c7;"><?= count($physioRecords) ?></div>
                                <div style="font-size: 0.7rem; font-weight: 700; color: #1e40af;">Total Sesi Fisio</div>
                            </div>
                            <div style="background: #f0fdf4; border: 1px solid #bbf7d0; padding: 0.55rem 0.9rem; border-radius: 10px; text-align: center;">
                                <div style="font-size: 1.15rem; font-weight: 900; color: #059669;">
                                    <?php if ($latestPhysio && $latestPhysio['pain_score_after'] !== null): ?>
                                        <?= (int) ($latestPhysio['pain_score_before'] ?? '-') ?> &rarr; <?= (int) $latestPhysio['pain_score_after'] ?>/10
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </div>
                                <div style="font-size: 0.7rem; font-weight: 700; color: #065f46;">Skor Nyeri Terakhir</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Reference from Dokter Akupunktur -->
                <?php if (!empty($acupRecords)):
                    $latestAcup = $acupRecords[0];
                ?>
                    <div class="card" style="background: #f0fdf4; border: 1px solid #bbf7d0;">
                        <div class="card-body" style="padding: 1rem 1.25rem;">
                            <div style="font-size: 0.78rem; font-weight: 800; color: #065f46; text-transform: uppercase; margin-bottom: 0.35rem;">
                                🩺 Catatan Tindakan Dokter Akupunktur Terakhir (<?= date('d M Y', strtotime($latestAcup['visit_date'])) ?>)
                            </div>
                            <div style="font-size: 0.86rem; color: #1e293b; display: grid; gap: 0.25rem;">
                                <div><strong>Keluhan:</strong> <?= htmlspecialchars($latestAcup['chief_complaint']) ?></div>
                                <div><strong>Titik &amp; Tindakan Dokter:</strong> <span style="font-family: monospace; font-weight: 700;"><?= htmlspecialchars($latestAcup['acupuncture_points']) ?></span> — <?= htmlspecialchars($latestAcup['actions_performed']) ?></div>
                                <?php if (!empty($latestAcup['follow_up_plan'])): ?>
                                    <div><strong>Arahan Lanjutan Dokter:</strong> <?= htmlspecialchars($latestAcup['follow_up_plan']) ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Physiotherapy Progress Control Form (Always Visible for Unlimited Entries) -->
                <div class="card" id="physioFormCard" style="border-left: 5px solid #0284c7;">
                    <div class="card-header" style="background: #eff6ff; display: flex; justify-content: space-between; align-items: center;">
                        <h3 id="physioFormTitle" style="font-size: 1.08rem; font-weight: 800; color: #1e40af; margin: 0;">
                            📋 Catat Kontrol Perkembangan Setelah Fisioterapi (Sesi #<?= $nextSession ?>)
                        </h3>
                        <button type="button" id="physioResetBtn" onclick="resetPhysioForm(<?= $nextSession ?>)" class="btn btn-sm btn-secondary" style="display: none;">
                            ✕ Batal Edit (Catat Baru)
                        </button>
                    </div>
                    <form action="<?= \App\Config\App::baseUrl('/fisio/rekam-medik/save') ?>" method="POST">
                        <div class="card-body">
                            <input type="hidden" name="record_id" id="physio_record_id" value="0">
                            <input type="hidden" name="patient_id" value="<?= (int) $patient['id'] ?>">
                            <input type="hidden" name="appointment_id" id="physio_appointment_id" value="<?= (int) $selectedAppointmentId ?>">

                            <div class="grid-4" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
                                <div class="form-group">
                                    <label class="form-label">Tanggal Sesi Fisio *</label>
                                    <input type="date" name="session_date" id="physio_session_date" class="form-control" value="<?= htmlspecialchars($selectedDate) ?>" required>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Sesi Ke- *</label>
                                    <input type="number" name="session_number" id="physio_session_number" class="form-control" value="<?= $nextSession ?>" min="1" required>
                                </div>
                                <div class="form-group">
                                    <label class="form-label" style="font-weight: 700; color: #1e40af;">Fisioterapis Pelaksana *</label>
                                    <select name="physio_user_id" id="physio_user_id" class="form-control" style="border-color: #93c5fd; background: #f8fafc;" required>
                                        <?php foreach (($physioStaff ?? []) as $staff): ?>
                                            <option value="<?= (int) $staff['id'] ?>" <?= ((int)$staff['id'] === (int)($user['id'] ?? 0)) ? 'selected' : '' ?>>
                                                🦴 <?= htmlspecialchars($staff['name']) ?><?= $staff['role'] === 'admin' ? ' (Admin)' : ' (Fisioterapis)' ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Tautkan Rekam Akupunktur</label>
                                    <select name="acupuncture_record_id" id="physio_acup_id" class="form-control">
                                        <option value="">-- Tanpa Tautan --</option>
                                        <?php foreach ($acupRecords as $ar): ?>
                                            <option value="<?= (int) $ar['id'] ?>">
                                                <?= date('d/m/Y', strtotime($ar['visit_date'])) ?> • <?= htmlspecialchars(mb_strimwidth($ar['acupuncture_points'], 0, 24, '...')) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="grid-3">
                                <div class="form-group">
                                    <label class="form-label">Skala Nyeri VAS Sebelum (0–10)</label>
                                    <input type="number" name="pain_score_before" id="physio_pain_before" class="form-control" min="0" max="10" placeholder="0 = bebas nyeri, 10 = berat">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Skala Nyeri VAS Sesudah (0–10)</label>
                                    <input type="number" name="pain_score_after" id="physio_pain_after" class="form-control" min="0" max="10" placeholder="Nilai nyeri pasca sesi">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Status Perkembangan Pasien *</label>
                                    <select name="progress_status" id="physio_progress_status" class="form-control" required>
                                        <?php foreach ($progressLabels as $k => $lbl): ?>
                                            <option value="<?= htmlspecialchars($k) ?>" <?= $k === 'ada_progres' ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($lbl) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Modalitas &amp; Latihan Fisioterapi yang Dilakukan</label>
                                <div class="modality-check-grid" style="margin-bottom: 0.6rem;">
                                    <?php foreach ($physioModalities as $idx => $pm): ?>
                                        <label class="modality-check-item">
                                            <input type="checkbox" name="therapy_modalities[]" value="<?= htmlspecialchars($pm) ?>" class="physio-modality-chk" id="physio_mod_<?= $idx ?>">
                                            <span><?= htmlspecialchars($pm) ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                                <textarea name="therapy_given" id="physio_therapy_given" class="form-control" rows="2" placeholder="Detail tambahan intervensi fisioterapi (misal: Ultrasound area lutut 10 menit, latihan penguatan)..."></textarea>
                            </div>

                            <div class="grid-2">
                                <div class="form-group">
                                    <label class="form-label">Evaluasi ROM (Gerak Sendi) &amp; Kekuatan Otot (MMT)</label>
                                    <textarea name="rom_mmt_notes" id="physio_rom" class="form-control" rows="2" placeholder="Contoh: Fleksi lumbal meningkat dari 45° ke 65°, MMT ekstremitas bawah 4+/5..."></textarea>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Catatan Kontrol Perkembangan Pasien Setelah Fisioterapi *</label>
                                    <textarea name="progress_notes" id="physio_progress_notes" class="form-control" rows="2" placeholder="Evaluasi hasil &amp; respon pasien setelah melakukan fisioterapi hari ini..." required></textarea>
                                </div>
                            </div>

                            <div class="grid-2">
                                <div class="form-group">
                                    <label class="form-label">Program Latihan di Rumah (Home Exercise)</label>
                                    <textarea name="home_exercise_program" id="physio_home_ex" class="form-control" rows="2" placeholder="Contoh: Cat-cow stretch pagi/sore 10x, hindari angkat beban berat >5kg..."></textarea>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Jadwal Kontrol Fisioterapi Berikutnya</label>
                                    <input type="date" name="next_control_date" id="physio_next_control" class="form-control">
                                    <small style="color: #64748b; font-size: 0.75rem;">Opsional, sebagai target evaluasi sesi berikutnya.</small>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary" style="width: 100%; background: #0284c7; font-size: 0.95rem;">
                                💾 Simpan Kontrol Perkembangan Fisioterapi
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Physiotherapy Progress History (Fixed Scrollable Box) -->
                <div class="card">
                    <div class="card-header" style="background: #f8fafc; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem; border-bottom: 1px solid #e2e8f0;">
                        <div>
                            <h3 style="font-size: 1.05rem; font-weight: 800; color: #0f172a; margin: 0; display: flex; align-items: center; gap: 0.4rem;">
                                <span>📈</span> Riwayat Kontrol Perkembangan Fisioterapi
                                <span class="badge badge-online" style="font-size: 0.78rem; font-weight: 800;"><?= count($physioRecords) ?> Sesi</span>
                            </h3>
                            <div style="font-size: 0.78rem; color: #64748b; margin-top: 0.2rem;">
                                Catatan pemantauan perkembangan nyeri (VAS), lingkup gerak sendi (ROM), dan evaluasi tindakan
                            </div>
                        </div>
                        <?php if (count($physioRecords) > 1): ?>
                            <span style="font-size: 0.74rem; font-weight: 700; color: #0284c7; background: #ffffff; border: 1px solid #bae6fd; padding: 0.3rem 0.65rem; border-radius: 6px; white-space: nowrap;">
                                ↕️ Kotak Scroll (Max: 540px)
                            </span>
                        <?php endif; ?>
                    </div>
                    <div class="card-body clinical-scroll-container" style="max-height: 540px; overflow-y: auto; padding: 1.25rem; background: #fafafa; border-radius: 0 0 16px 16px;">
                        <?php if (empty($physioRecords)): ?>
                            <div style="text-align: center; padding: 2rem; color: #64748b;">
                                Belum ada catatan perkembangan fisioterapi untuk pasien ini.
                            </div>
                        <?php else: ?>
                            <div style="display: flex; flex-direction: column; gap: 1rem;">
                                <?php foreach ($physioRecords as $pr):
                                    $statusLbl = $progressLabels[$pr['progress_status']] ?? $pr['progress_status'];
                                    $statusBadge = $pr['progress_status'] === 'perlu_evaluasi' ? 'badge-booked' : ($pr['progress_status'] === 'membaik_signifikan' ? 'badge-available' : 'badge-online');
                                ?>
                                    <div class="clinical-record-card physio-card">
                                        <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 0.75rem;">
                                            <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                                                <span style="font-weight: 900; color: #0284c7; font-size: 1.05rem;">Sesi #<?= (int) $pr['session_number'] ?></span>
                                                <span style="font-weight: 700; color: #0f172a;">• <?= date('d M Y', strtotime($pr['session_date'])) ?></span>
                                                <span class="badge" style="background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; font-weight: 800; font-size: 0.8rem; padding: 0.3rem 0.65rem; border-radius: 6px;">
                                                    🦴 Terapis: <?= htmlspecialchars($pr['physio_name'] ?? 'Bima Pratama, S.Ft') ?>
                                                </span>
                                                <span class="badge <?= $statusBadge ?>"><?= htmlspecialchars($statusLbl) ?></span>
                                                <?php if ($pr['pain_score_before'] !== null || $pr['pain_score_after'] !== null): ?>
                                                    <span class="badge badge-walkin">
                                                        VAS Nyeri: <?= $pr['pain_score_before'] ?? '-' ?> &rarr; <?= $pr['pain_score_after'] ?? '-' ?>
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                            <div style="display: flex; gap: 0.4rem;">
                                                <button type="button" class="btn btn-sm" style="background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; font-size: 0.78rem; font-weight: 700; display: inline-flex; align-items: center; gap: 0.25rem;" onclick='openPhysioDetailModal(<?= json_encode($pr, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                                                    👁️ Detail
                                                </button>
                                                <button type="button" class="btn btn-sm btn-secondary" onclick='loadPhysioEdit(<?= json_encode($pr, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                                                    ✏️ Edit
                                                </button>
                                                <form action="<?= \App\Config\App::baseUrl('/fisio/rekam-medik/delete') ?>" method="POST" onsubmit="return confirm('Hapus catatan kontrol fisioterapi ini?');" style="display: inline;">
                                                    <input type="hidden" name="record_id" value="<?= (int) $pr['id'] ?>">
                                                    <input type="hidden" name="patient_id" value="<?= (int) $patient['id'] ?>">
                                                    <input type="hidden" name="appointment_id" value="<?= (int) ($pr['appointment_id'] ?: $selectedAppointmentId) ?>">
                                                    <input type="hidden" name="session_date" value="<?= htmlspecialchars($selectedDate) ?>">
                                                    <button type="submit" class="btn btn-sm btn-danger">🗑️</button>
                                                </form>
                                            </div>
                                        </div>

                                        <!-- Highlight Fisioterapis Pelaksana Sesi -->
                                        <div style="background: linear-gradient(135deg, #f0fdf4, #eff6ff); border: 1px solid #bfdbfe; border-radius: 8px; padding: 0.55rem 0.85rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 0.65rem;">
                                            <div style="display: flex; align-items: center; gap: 0.5rem; color: #1e40af; font-size: 0.88rem;">
                                                <span style="font-size: 1.2rem;">👨‍⚕️</span>
                                                <div>
                                                    <span style="color: #64748b; font-size: 0.75rem; display: block;">Fisioterapis Penanggung Jawab Sesi:</span>
                                                    <strong style="color: #0f172a; font-size: 0.95rem;"><?= htmlspecialchars($pr['physio_name']) ?></strong>
                                                    <span style="color: #059669; font-weight: 700; font-size: 0.8rem; margin-left: 0.35rem;">(Sesi #<?= (int) $pr['session_number'] ?> ditangani oleh <?= htmlspecialchars($pr['physio_name']) ?>)</span>
                                                </div>
                                            </div>
                                            <?php if (!empty($pr['next_control_date'])): ?>
                                                <div style="font-size: 0.8rem; color: #0369a1; background: #ffffff; padding: 0.25rem 0.6rem; border-radius: 6px; border: 1px solid #bae6fd;">
                                                    🎯 Target Kontrol: <strong><?= date('d M Y', strtotime($pr['next_control_date'])) ?></strong>
                                                </div>
                                            <?php endif; ?>
                                        </div>

                                        <div style="font-size: 0.88rem; display: grid; gap: 0.4rem; color: #1e293b;">
                                            <div><strong>Tindakan Fisio:</strong> <?= nl2br(htmlspecialchars($pr['therapy_given'])) ?></div>
                                            <?php if (!empty($pr['rom_mmt_notes'])): ?>
                                                <div><strong>ROM / Kekuatan Otot (MMT):</strong> <?= nl2br(htmlspecialchars($pr['rom_mmt_notes'])) ?></div>
                                            <?php endif; ?>
                                            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.6rem 0.75rem;">
                                                <strong>Perkembangan Setelah Fisioterapi:</strong><br>
                                                <?= nl2br(htmlspecialchars($pr['progress_notes'])) ?>
                                            </div>
                                            <?php if (!empty($pr['home_exercise_program'])): ?>
                                                <div><strong>Latihan di Rumah:</strong> <?= nl2br(htmlspecialchars($pr['home_exercise_program'])) ?></div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

<script>
const defaultPhysioApptId = <?= (int) $selectedAppointmentId ?>;
const defaultPhysioDate = <?= json_encode($selectedDate) ?>;

function loadPhysioEdit(rec) {
    const formCard = document.getElementById('physioFormCard');
    if (formCard) formCard.style.display = 'block';
    document.getElementById('physio_record_id').value = rec.id || 0;
    document.getElementById('physio_appointment_id').value = rec.appointment_id || defaultPhysioApptId || 0;
    document.getElementById('physio_session_date').value = rec.session_date || '';
    document.getElementById('physio_session_number').value = rec.session_number || 1;
    const physioSelect = document.getElementById('physio_user_id');
    if (physioSelect && rec.physio_user_id) {
        physioSelect.value = rec.physio_user_id;
    }
    document.getElementById('physio_acup_id').value = rec.acupuncture_record_id || '';
    document.getElementById('physio_pain_before').value = rec.pain_score_before !== null ? rec.pain_score_before : '';
    document.getElementById('physio_pain_after').value = rec.pain_score_after !== null ? rec.pain_score_after : '';
    document.getElementById('physio_progress_status').value = rec.progress_status || 'ada_progres';
    document.getElementById('physio_therapy_given').value = rec.therapy_given || '';
    document.getElementById('physio_rom').value = rec.rom_mmt_notes || '';
    document.getElementById('physio_progress_notes').value = rec.progress_notes || '';
    document.getElementById('physio_home_ex').value = rec.home_exercise_program || '';
    document.getElementById('physio_next_control').value = rec.next_control_date || '';
    document.querySelectorAll('.physio-modality-chk').forEach(chk => {
        const val = chk.value.toLowerCase();
        const given = (rec.therapy_given || '').toLowerCase();
        chk.checked = given.includes(val);
    });

    document.getElementById('physioFormTitle').textContent = '✏️ Edit Kontrol Fisioterapi Sesi #' + rec.session_number;
    document.getElementById('physioResetBtn').style.display = 'inline-flex';
    document.getElementById('physioFormTitle').scrollIntoView({ behavior: 'smooth', block: 'center' });
}

function resetPhysioForm(defaultSession) {
    document.getElementById('physio_record_id').value = 0;
    document.getElementById('physio_appointment_id').value = defaultPhysioApptId || 0;
    document.getElementById('physio_session_date').value = defaultPhysioDate || '';
    document.getElementById('physio_session_number').value = defaultSession || 1;
    const physioSelect = document.getElementById('physio_user_id');
    if (physioSelect) {
        physioSelect.value = '<?= (int) ($user['id'] ?? 0) ?>';
    }
    document.getElementById('physio_pain_before').value = '';
    document.getElementById('physio_pain_after').value = '';
    document.getElementById('physio_therapy_given').value = '';
    document.getElementById('physio_rom').value = '';
    document.getElementById('physio_progress_notes').value = '';
    document.getElementById('physio_home_ex').value = '';
    document.getElementById('physio_next_control').value = '';
    document.querySelectorAll('.physio-modality-chk').forEach(chk => { chk.checked = false; });
    document.getElementById('physioFormTitle').textContent = '📋 Catat Kontrol Perkembangan Setelah Fisioterapi (Sesi #' + (defaultSession || 1) + ')';
    document.getElementById('physioResetBtn').style.display = 'none';
}

// Client validation: ensure at least 1 modality checked or detail text filled
document.addEventListener('DOMContentLoaded', function() {
    const physioForm = document.querySelector('form[action*="/fisio/rekam-medik/save"]');
    if (physioForm) {
        physioForm.addEventListener('submit', function(e) {
            const anyChecked = Array.from(document.querySelectorAll('.physio-modality-chk')).some(c => c.checked);
            const textVal = (document.getElementById('physio_therapy_given').value || '').trim();
            if (!anyChecked && !textVal) {
                e.preventDefault();
                alert('Silakan pilih minimal salah satu tindakan modalitas fisioterapi (Ultrasound, Laser, TENS, NMES, Traksi, Latihan) atau isi detail tindakan.');
                document.getElementById('physio_therapy_given').focus();
            }
        });
    }
});
</script>

