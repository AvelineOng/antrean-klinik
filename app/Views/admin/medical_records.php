<div style="margin-top: 1rem;">
    <!-- Header -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
        <div>
            <h1 style="font-size: 1.55rem; font-weight: 900; color: #0f172a;">
                🩺 Rekam Medis Pasien (Electronic Medical Record)
            </h1>
            <p style="font-size: 0.92rem; color: #64748b; margin-top: 0.25rem;">
                Kelola rekam medis akupunktur dan catatan kontrol perkembangan fisioterapi pasien dalam satu dashboard klinis terpadu.
            </p>
        </div>
        <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
            <a href="<?= \App\Config\App::baseUrl('/admin/patients') ?>" class="btn btn-outline" style="border: 1px solid #cbd5e1;">
                👥 Data Pasien
            </a>
            <a href="<?= \App\Config\App::baseUrl('/admin') ?>" class="btn btn-secondary">
                📅 Kalender Harian
            </a>
        </div>
    </div>

    <!-- Top Filter & Patient Selector Bar -->
    <?php
        $clinicalBaseUrl = '/admin/medical-records';
        $clinicalMode = 'dokter';
        require __DIR__ . '/../layouts/_clinical_patient_top_bar.php';
    ?>

    <!-- Main Medical Record Content (Full Width) -->
    <div style="display: flex; flex-direction: column; gap: 1.5rem; min-width: 0;">
        <?php if (!$clinicalProfile): ?>
            <div class="card">
                <div class="card-body" style="text-align: center; padding: 3.5rem 1.5rem;">
                    <div style="font-size: 3rem; margin-bottom: 0.75rem;">🩺</div>
                    <h3 style="font-weight: 800; color: #0f172a; margin-bottom: 0.5rem;">Pilih Pasien Terlebih Dahulu</h3>
                    <p style="color: #64748b; font-size: 0.92rem; max-width: 500px; margin: 0 auto;">
                        Pilih salah satu pasien dari kotak antrean di atas atau cari nama pasien di dropdown/kolom pencarian di atas untuk melihat dan mengelola rekam medisnya.
                    </p>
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
                <!-- Patient Summary Card -->
                <div class="card" style="border-top: 4px solid #059669;">
                    <div class="card-body" style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem;">
                        <div>
                            <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                                <span style="font-size: 0.75rem; text-transform: uppercase; font-weight: 800; color: #059669;">Pasien Terpilih</span>
                                <?php if (!empty($acupRecords) || !empty($physioRecords)): ?>
                                    <span class="badge" style="background: #dcfce7; color: #166534; font-size: 0.72rem;">
                                        ✅ Rekam Medis Aktif (<?= count($acupRecords) + count($physioRecords) ?> Sesi)
                                    </span>
                                <?php else: ?>
                                    <span class="badge" style="background: #fee2e2; color: #991b1b; font-size: 0.72rem;">
                                        ⏳ Belum Ada Rekam Medis
                                    </span>
                                <?php endif; ?>
                            </div>
                            <h2 style="font-size: 1.4rem; font-weight: 900; color: #0f172a; margin-top: 0.2rem;">
                                <?= htmlspecialchars($patient['name']) ?>
                            </h2>
                            <div style="font-size: 0.85rem; color: #475569; margin-top: 0.25rem;">
                                <?php if (!empty($patient['phone'])): ?>
                                    📱 <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', (string)$patient['phone']) ?>" target="_blank" style="color: #059669; font-weight: 700; text-decoration: none;">
                                        <?= htmlspecialchars((string)$patient['phone']) ?>
                                    </a>
                                <?php else: ?>
                                    <span style="color: #94a3b8; font-style: italic;">📱 Tanpa No. HP</span>
                                <?php endif; ?>
                                • <?= ($patient['gender'] ?? 'L') === 'P' ? 'Perempuan (P)' : 'Laki-laki (L)' ?>
                                <?php if (!empty($patient['nik'])): ?>
                                    • NIK: <span style="font-family: monospace; font-weight: 700;"><?= htmlspecialchars($patient['nik']) ?></span>
                                <?php endif; ?>
                                <?php if (!empty($patient['birth_date'])): ?>
                                    • Lahir: <?= date('d/m/Y', strtotime($patient['birth_date'])) ?>
                                <?php endif; ?>
                            </div>
                            <?php if (!empty($patient['medical_history'])): ?>
                                <div style="margin-top: 0.6rem; font-size: 0.82rem; background: #fffbeb; border: 1px solid #fde68a; color: #92400e; padding: 0.45rem 0.75rem; border-radius: 8px;">
                                    <strong>Riwayat Dasar / Alergi:</strong> <?= htmlspecialchars($patient['medical_history']) ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Stats Counts -->
                        <div style="display: flex; gap: 0.65rem; flex-wrap: wrap;">
                            <div style="background: #ecfdf5; border: 1px solid #bbf7d0; padding: 0.55rem 0.9rem; border-radius: 10px; text-align: center;">
                                <div style="font-size: 1.25rem; font-weight: 900; color: #059669;"><?= count($acupRecords) ?></div>
                                <div style="font-size: 0.7rem; font-weight: 700; color: #065f46;">Sesi Akupunktur</div>
                            </div>
                            <div style="background: #eff6ff; border: 1px solid #bfdbfe; padding: 0.55rem 0.9rem; border-radius: 10px; text-align: center;">
                                <div style="font-size: 1.25rem; font-weight: 900; color: #0284c7;"><?= count($physioRecords) ?></div>
                                <div style="font-size: 0.7rem; font-weight: 700; color: #1e40af;">Kontrol Fisio</div>
                            </div>
                            <div style="background: #fdf2f8; border: 1px solid #fbcfe8; padding: 0.55rem 0.9rem; border-radius: 10px; text-align: center;">
                                <div style="font-size: 1.15rem; font-weight: 900; color: #be185d;">
                                    <?= ($latestPhysio && $latestPhysio['pain_score_after'] !== null) ? (int)$latestPhysio['pain_score_before'] . ' &rarr; ' . (int)$latestPhysio['pain_score_after'] . '/10' : '-' ?>
                                </div>
                                <div style="font-size: 0.7rem; font-weight: 700; color: #9d174d;">VAS Nyeri</div>
                            </div>
                        </div>
                    </div>

                    <!-- Action Bar -->
                    <div style="padding: 0.85rem 1.25rem; background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; gap: 0.5rem; flex-wrap: wrap; justify-content: flex-end;">
                        <button type="button" class="btn btn-sm btn-primary" onclick="toggleForm('formAcup')">
                            ➕ Catat Sesi Akupunktur
                        </button>
                        <button type="button" class="btn btn-sm btn-info" onclick="toggleForm('formPhysio')" style="background: #0284c7; color: white;">
                            ➕ Catat Kontrol Fisioterapi
                        </button>
                    </div>
                </div>

                <!-- Form Catat / Edit Sesi Akupunktur (Hidden by Default) -->
                <div class="card" id="formAcup" style="display: none; border-left: 4px solid #059669;">
                    <div class="card-header" style="background: #ecfdf5; display: flex; justify-content: space-between; align-items: center;">
                        <h3 style="font-size: 1.05rem; font-weight: 800; color: #065f46; margin: 0;">
                            🩺 Form Rekam Medik Akupunktur Pasien
                        </h3>
                        <button type="button" onclick="toggleForm('formAcup')" style="background: none; border: none; font-size: 1.2rem; cursor: pointer; color: #64748b;">✕</button>
                    </div>
                    <div class="card-body">
                        <form action="<?= \App\Config\App::baseUrl('/admin/medical-records/save') ?>" method="POST">
                            <input type="hidden" name="record_type" value="acupuncture">
                            <input type="hidden" name="patient_id" value="<?= $patient['id'] ?>">
                            <input type="hidden" name="appointment_id" value="<?= $selectedAppointmentId ?>">
                            <input type="hidden" name="record_id" id="acupRecordId" value="0">

                            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; margin-bottom: 1rem;">
                                <div>
                                    <label class="form-label" style="font-weight: 700; font-size: 0.85rem;">Tanggal Kunjungan / Tindakan *</label>
                                    <input type="date" name="visit_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                                </div>
                                <div>
                                    <label class="form-label" style="font-weight: 700; font-size: 0.85rem;">Dokter Pemeriksa *</label>
                                    <select name="doctor_user_id" class="form-control" required>
                                        <?php foreach ($doctors as $d): ?>
                                            <option value="<?= $d['id'] ?>"><?= htmlspecialchars($d['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div>
                                    <label class="form-label" style="font-weight: 700; font-size: 0.85rem;">Durasi Tindakan (Menit)</label>
                                    <input type="number" name="session_duration_minutes" class="form-control" value="60" min="15" max="180">
                                </div>
                            </div>

                            <div style="margin-bottom: 1rem;">
                                <label class="form-label" style="font-weight: 700; font-size: 0.85rem;">Keluhan Utama Pasien *</label>
                                <textarea name="chief_complaint" class="form-control" rows="2" placeholder="Contoh: Nyeri bahu kanan menjalar ke leher sejak 1 minggu, kaku di pagi hari..." required></textarea>
                            </div>

                            <div style="margin-bottom: 1rem;">
                                <label class="form-label" style="font-weight: 700; font-size: 0.85rem;">Diagnosis TCM / Diferensiasi Sindrom</label>
                                <input type="text" name="tcm_diagnosis" class="form-control" placeholder="Contoh: Sindrom Bi (Wind-Cold-Damp), Stagnasi Qi &amp; Darah meridian Usus Kecil">
                            </div>

                            <div style="margin-bottom: 1rem;">
                                <label class="form-label" style="font-weight: 700; font-size: 0.85rem;">Titik Akupunktur yang Ditusuk *</label>
                                <input type="text" name="acupuncture_points" class="form-control" placeholder="Contoh: LI4 (Hegu), ST36 (Zusanli), GB34 (Yanglingquan), Ashi point bahu" required>
                            </div>

                            <div style="margin-bottom: 1rem;">
                                <label class="form-label" style="font-weight: 700; font-size: 0.85rem;">Tindakan yang Dilakukan *</label>
                                <textarea name="actions_performed" class="form-control" rows="2" placeholder="Contoh: Penusukan jarum filiform steril 0.25x40mm dengan kedalaman 1.5 cun, stimulasi deqi, retensi jarum 25 menit..." required></textarea>
                            </div>

                            <div style="margin-bottom: 1rem;">
                                <label class="form-label" style="font-weight: 700; font-size: 0.85rem;">Modalitas Tambahan</label>
                                <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
                                    <?php foreach ($modalitiesList as $mod): ?>
                                        <label style="display: inline-flex; align-items: center; gap: 0.35rem; font-size: 0.82rem; background: #f8fafc; border: 1px solid #e2e8f0; padding: 0.3rem 0.6rem; border-radius: 6px; cursor: pointer;">
                                            <input type="checkbox" name="modalities[]" value="<?= htmlspecialchars($mod) ?>">
                                            <?= htmlspecialchars($mod) ?>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                                <div>
                                    <label class="form-label" style="font-weight: 700; font-size: 0.85rem;">Respon / Reaksi Pasien</label>
                                    <textarea name="patient_response" class="form-control" rows="2" placeholder="Contoh: Sensasi Deqi tercapai, rasa pegal berkurang 40% setelah terapi..."></textarea>
                                </div>
                                <div>
                                    <label class="form-label" style="font-weight: 700; font-size: 0.85rem;">Rencana Tindak Lanjut / Edukasi</label>
                                    <textarea name="follow_up_plan" class="form-control" rows="2" placeholder="Contoh: Sesi lanjutan 3 hari lagi, hindari paparan angin dingin langsung..."></textarea>
                                </div>
                            </div>

                            <div style="margin-bottom: 1.25rem;">
                                <label style="display: inline-flex; align-items: center; gap: 0.5rem; font-size: 0.88rem; font-weight: 700; color: #0284c7; cursor: pointer;">
                                    <input type="checkbox" name="needs_physiotherapy" value="1">
                                    🦴 Rujuk Pasien untuk Kontrol &amp; Latihan Fisioterapi Tambahan
                                </label>
                            </div>

                            <div style="display: flex; justify-content: flex-end; gap: 0.5rem;">
                                <button type="button" class="btn btn-secondary" onclick="toggleForm('formAcup')">Batal</button>
                                <button type="submit" class="btn btn-primary">💾 Simpan Rekam Medik Akupunktur</button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Form Catat / Edit Sesi Fisioterapi (Hidden by Default) -->
                <div class="card" id="formPhysio" style="display: none; border-left: 4px solid #0284c7;">
                    <div class="card-header" style="background: #eff6ff; display: flex; justify-content: space-between; align-items: center;">
                        <h3 style="font-size: 1.05rem; font-weight: 800; color: #1e40af; margin: 0;">
                            🦴 Form Catatan Kontrol Perkembangan Fisioterapi
                        </h3>
                        <button type="button" onclick="toggleForm('formPhysio')" style="background: none; border: none; font-size: 1.2rem; cursor: pointer; color: #64748b;">✕</button>
                    </div>
                    <div class="card-body">
                        <form action="<?= \App\Config\App::baseUrl('/admin/medical-records/save') ?>" method="POST">
                            <input type="hidden" name="record_type" value="physiotherapy">
                            <input type="hidden" name="patient_id" value="<?= $patient['id'] ?>">
                            <input type="hidden" name="appointment_id" value="<?= $selectedAppointmentId ?>">
                            <input type="hidden" name="record_id" id="physioRecordId" value="0">

                            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 1rem;">
                                <div>
                                    <label class="form-label" style="font-weight: 700; font-size: 0.85rem;">Tanggal Sesi *</label>
                                    <input type="date" name="session_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                                </div>
                                <div>
                                    <label class="form-label" style="font-weight: 700; font-size: 0.85rem;">Fisioterapis *</label>
                                    <select name="physio_user_id" class="form-control" required>
                                        <?php foreach ($physios as $f): ?>
                                            <option value="<?= $f['id'] ?>"><?= htmlspecialchars($f['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div>
                                    <label class="form-label" style="font-weight: 700; font-size: 0.85rem;">Sesi Ke- *</label>
                                    <input type="number" name="session_number" class="form-control" value="<?= $nextSession ?>" min="1" required>
                                </div>
                            </div>

                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem; background: #f8fafc; padding: 1rem; border-radius: 8px; border: 1px solid #e2e8f0;">
                                <div>
                                    <label class="form-label" style="font-weight: 700; font-size: 0.85rem;">Skor Nyeri VAS SEBELUM Terapi (0 - 10)</label>
                                    <input type="number" name="pain_score_before" class="form-control" min="0" max="10" placeholder="0 = bebas nyeri, 10 = nyeri hebat">
                                </div>
                                <div>
                                    <label class="form-label" style="font-weight: 700; font-size: 0.85rem;">Skor Nyeri VAS SESUDAH Terapi (0 - 10)</label>
                                    <input type="number" name="pain_score_after" class="form-control" min="0" max="10" placeholder="0 = bebas nyeri, 10 = nyeri hebat">
                                </div>
                            </div>

                            <div style="margin-bottom: 1rem;">
                                <label class="form-label" style="font-weight: 700; font-size: 0.85rem;">Tindakan / Terapi Fisioterapi yang Diberikan *</label>
                                <textarea name="therapy_given" class="form-control" rows="2" placeholder="Contoh: Aplikasi TENS pada otot trapezius 15 menit, ultrasound therapy 1 MHz, active stretching leher dan bahu..." required></textarea>
                            </div>

                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                                <div>
                                    <label class="form-label" style="font-weight: 700; font-size: 0.85rem;">Evaluasi Lingkup Gerak (ROM &amp; MMT)</label>
                                    <textarea name="rom_mmt_notes" class="form-control" rows="2" placeholder="Contoh: Fleksi bahu aktif membaik dari 110° menjadi 140°, MMT 4/5..."></textarea>
                                </div>
                                <div>
                                    <label class="form-label" style="font-weight: 700; font-size: 0.85rem;">Status Perkembangan Pasien *</label>
                                    <select name="progress_status" class="form-control" required>
                                        <?php foreach ($progressLabels as $k => $lbl): ?>
                                            <option value="<?= $k ?>" <?= $k === 'ada_progres' ? 'selected' : '' ?>><?= htmlspecialchars($lbl) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div style="margin-bottom: 1rem;">
                                <label class="form-label" style="font-weight: 700; font-size: 0.85rem;">Catatan Perkembangan Klinis *</label>
                                <textarea name="progress_notes" class="form-control" rows="2" placeholder="Contoh: Pasien melaporkan rasa nyeri tajam hilang, rentang gerak jauh lebih leluasa..." required></textarea>
                            </div>

                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                                <div>
                                    <label class="form-label" style="font-weight: 700; font-size: 0.85rem;">Program Latihan di Rumah (HEP)</label>
                                    <textarea name="home_exercise_program" class="form-control" rows="2" placeholder="Contoh: Latihan isometric neck extension 3x sehari, kompres hangat malam hari..."></textarea>
                                </div>
                                <div>
                                    <label class="form-label" style="font-weight: 700; font-size: 0.85rem;">Jadwal Kontrol Berikutnya</label>
                                    <input type="date" name="next_control_date" class="form-control" value="<?= date('Y-m-d', strtotime('+3 days')) ?>">
                                </div>
                            </div>

                            <div style="display: flex; justify-content: flex-end; gap: 0.5rem;">
                                <button type="button" class="btn btn-secondary" onclick="toggleForm('formPhysio')">Batal</button>
                                <button type="submit" class="btn btn-info" style="background: #0284c7; color: white;">💾 Simpan Rekam Medik Fisioterapi</button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Clinical Timeline Tabs -->
                <div class="card">
                    <div class="card-header" style="padding: 0; background: #f8fafc; border-bottom: 1px solid #e2e8f0;">
                        <div style="display: flex; gap: 0; overflow-x: auto;">
                            <button type="button" class="tab-btn active" id="tabBtnAcup" onclick="switchClinicalTab('acup')">
                                🩺 Rekam Medik Akupunktur (<?= count($acupRecords) ?>)
                            </button>
                            <button type="button" class="tab-btn" id="tabBtnPhysio" onclick="switchClinicalTab('physio')">
                                🦴 Catatan Progres Fisio (<?= count($physioRecords) ?>)
                            </button>
                            <button type="button" class="tab-btn" id="tabBtnAppt" onclick="switchClinicalTab('appt')">
                                📅 Riwayat Antrean &amp; Kunjungan (<?= count($recentAppts) ?>)
                            </button>
                        </div>
                    </div>

                    <div class="card-body" style="padding: 1.25rem;">
                        <!-- TAB 1: ACUPUNCTURE TIMELINE -->
                        <div id="tabContentAcup">
                            <?php if (empty($acupRecords)): ?>
                                <div style="text-align: center; padding: 2.5rem 1rem; color: #64748b;">
                                    <div style="font-size: 2.5rem; margin-bottom: 0.5rem;">🩺</div>
                                    <div style="font-weight: 700; color: #0f172a;">Belum ada catatan rekam medik akupunktur.</div>
                                    <div style="font-size: 0.85rem; margin-top: 0.25rem;">Klik tombol <strong>➕ Catat Sesi Akupunktur</strong> di atas untuk menambahkan sesi pertama.</div>
                                </div>
                            <?php else: ?>
                                <div style="display: flex; flex-direction: column; gap: 1.25rem;">
                                    <?php foreach ($acupRecords as $idx => $ar): ?>
                                        <div style="border: 1px solid #e2e8f0; border-radius: 12px; padding: 1.25rem; background: #ffffff; box-shadow: 0 1px 3px rgba(0,0,0,0.05); border-left: 4px solid #059669;">
                                            <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 0.75rem;">
                                                <div>
                                                    <span class="badge" style="background: #ecfdf5; color: #065f46; font-size: 0.75rem; font-weight: 800;">
                                                        Sesi #<?= count($acupRecords) - $idx ?> • <?= date('d F Y', strtotime($ar['visit_date'])) ?>
                                                    </span>
                                                    <span style="font-size: 0.8rem; color: #64748b; margin-left: 0.5rem;">
                                                        👨‍⚕️ <?= htmlspecialchars($ar['doctor_name']) ?>
                                                        • ⏱️ <?= (int)$ar['session_duration_minutes'] ?> menit
                                                    </span>
                                                </div>
                                                <div style="display: flex; gap: 0.35rem;">
                                                    <form action="<?= \App\Config\App::baseUrl('/admin/medical-records/delete') ?>" method="POST" onsubmit="return confirm('Hapus rekam medis akupunktur tanggal <?= $ar['visit_date'] ?>?');" style="display: inline;">
                                                        <input type="hidden" name="record_type" value="acupuncture">
                                                        <input type="hidden" name="id" value="<?= $ar['id'] ?>">
                                                        <input type="hidden" name="patient_id" value="<?= $patient['id'] ?>">
                                                        <button type="submit" class="btn btn-sm btn-danger" style="padding: 0.2rem 0.5rem; font-size: 0.75rem;" title="Hapus Rekam Medis">
                                                            🗑️ Hapus
                                                        </button>
                                                    </form>
                                                </div>
                                            </div>

                                            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 0.75rem; font-size: 0.85rem;">
                                                <div style="background: #f8fafc; padding: 0.75rem; border-radius: 8px;">
                                                    <div style="font-size: 0.72rem; font-weight: 800; color: #64748b; text-transform: uppercase;">Keluhan Utama</div>
                                                    <div style="color: #0f172a; margin-top: 0.2rem; font-weight: 600;"><?= nl2br(htmlspecialchars($ar['chief_complaint'])) ?></div>
                                                </div>

                                                <?php if (!empty($ar['tcm_diagnosis'])): ?>
                                                    <div style="background: #f8fafc; padding: 0.75rem; border-radius: 8px;">
                                                        <div style="font-size: 0.72rem; font-weight: 800; color: #64748b; text-transform: uppercase;">Diagnosis TCM</div>
                                                        <div style="color: #0f172a; margin-top: 0.2rem; font-weight: 600;"><?= htmlspecialchars($ar['tcm_diagnosis']) ?></div>
                                                    </div>
                                                <?php endif; ?>
                                            </div>

                                            <div style="margin-top: 0.75rem; background: #ecfdf5; border: 1px solid #d1fae5; padding: 0.75rem; border-radius: 8px;">
                                                <div style="font-size: 0.72rem; font-weight: 800; color: #065f46; text-transform: uppercase;">Titik Akupunktur &amp; Tindakan</div>
                                                <div style="font-weight: 700; color: #047857; margin-top: 0.2rem; font-size: 0.9rem;">
                                                    📍 <?= htmlspecialchars($ar['acupuncture_points']) ?>
                                                </div>
                                                <div style="color: #334155; margin-top: 0.35rem; font-size: 0.85rem;">
                                                    <?= nl2br(htmlspecialchars($ar['actions_performed'])) ?>
                                                </div>
                                                <?php if (!empty($ar['modalities'])): ?>
                                                    <div style="margin-top: 0.4rem; font-size: 0.78rem; color: #065f46;">
                                                        <strong>Modalitas:</strong> <?= htmlspecialchars($ar['modalities']) ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>

                                            <?php if (!empty($ar['patient_response']) || !empty($ar['follow_up_plan'])): ?>
                                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; margin-top: 0.75rem; font-size: 0.82rem;">
                                                    <?php if (!empty($ar['patient_response'])): ?>
                                                        <div style="background: #f8fafc; padding: 0.65rem; border-radius: 8px;">
                                                            <div style="font-size: 0.7rem; font-weight: 800; color: #64748b; text-transform: uppercase;">Respon Pasien</div>
                                                            <div style="color: #334155; margin-top: 0.15rem;"><?= htmlspecialchars($ar['patient_response']) ?></div>
                                                        </div>
                                                    <?php endif; ?>
                                                    <?php if (!empty($ar['follow_up_plan'])): ?>
                                                        <div style="background: #f8fafc; padding: 0.65rem; border-radius: 8px;">
                                                            <div style="font-size: 0.7rem; font-weight: 800; color: #64748b; text-transform: uppercase;">Rencana Tindak Lanjut</div>
                                                            <div style="color: #334155; margin-top: 0.15rem;"><?= htmlspecialchars($ar['follow_up_plan']) ?></div>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endif; ?>

                                            <?php if (!empty($ar['needs_physiotherapy'])): ?>
                                                <div style="margin-top: 0.75rem; display: inline-flex; align-items: center; gap: 0.35rem; background: #e0f2fe; color: #0369a1; padding: 0.35rem 0.75rem; border-radius: 6px; font-size: 0.75rem; font-weight: 700;">
                                                    🦴 Pasien Dirujuk ke Fisioterapi
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- TAB 2: PHYSIOTHERAPY TIMELINE -->
                        <div id="tabContentPhysio" style="display: none;">
                            <?php if (empty($physioRecords)): ?>
                                <div style="text-align: center; padding: 2.5rem 1rem; color: #64748b;">
                                    <div style="font-size: 2.5rem; margin-bottom: 0.5rem;">🦴</div>
                                    <div style="font-weight: 700; color: #0f172a;">Belum ada catatan kontrol fisioterapi.</div>
                                    <div style="font-size: 0.85rem; margin-top: 0.25rem;">Klik tombol <strong>➕ Catat Kontrol Fisioterapi</strong> di atas untuk membuat sesi pertama.</div>
                                </div>
                            <?php else: ?>
                                <div style="display: flex; flex-direction: column; gap: 1.25rem;">
                                    <?php foreach ($physioRecords as $pr):
                                        $progKey = $pr['progress_status'] ?? 'ada_progres';
                                        $progLabel = $progressLabels[$progKey] ?? $progKey;
                                        $progBg = ($progKey === 'membaik_signifikan') ? '#dcfce7' : (($progKey === 'ada_progres') ? '#eff6ff' : '#fef3c7');
                                        $progColor = ($progKey === 'membaik_signifikan') ? '#166534' : (($progKey === 'ada_progres') ? '#1e40af' : '#92400e');
                                    ?>
                                        <div style="border: 1px solid #e2e8f0; border-radius: 12px; padding: 1.25rem; background: #ffffff; box-shadow: 0 1px 3px rgba(0,0,0,0.05); border-left: 4px solid #0284c7;">
                                            <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 0.75rem;">
                                                <div>
                                                    <span class="badge" style="background: #eff6ff; color: #1e40af; font-size: 0.75rem; font-weight: 800;">
                                                        Sesi Fisio #<?= (int)$pr['session_number'] ?> • <?= date('d F Y', strtotime($pr['session_date'])) ?>
                                                    </span>
                                                    <span class="badge" style="background: <?= $progBg ?>; color: <?= $progColor ?>; font-size: 0.72rem; font-weight: 800; margin-left: 0.35rem;">
                                                        <?= htmlspecialchars($progLabel) ?>
                                                    </span>
                                                    <span class="badge" style="background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; font-size: 0.75rem; font-weight: 800; margin-left: 0.35rem;">
                                                        🦴 Fisioterapis: <?= htmlspecialchars($pr['physio_name']) ?>
                                                    </span>
                                                </div>
                                                <div style="display: flex; gap: 0.35rem;">
                                                    <button type="button" class="btn btn-sm" style="background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; font-size: 0.75rem; padding: 0.2rem 0.5rem; font-weight: 700; display: inline-flex; align-items: center; gap: 0.25rem;" onclick='openPhysioDetailModal(<?= json_encode($pr, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                                                        👁️ Detail
                                                    </button>
                                                    <form action="<?= \App\Config\App::baseUrl('/admin/medical-records/delete') ?>" method="POST" onsubmit="return confirm('Hapus catatan fisioterapi tanggal <?= $pr['session_date'] ?>?');" style="display: inline;">
                                                        <input type="hidden" name="record_type" value="physiotherapy">
                                                        <input type="hidden" name="id" value="<?= $pr['id'] ?>">
                                                        <input type="hidden" name="patient_id" value="<?= $patient['id'] ?>">
                                                        <button type="submit" class="btn btn-sm btn-danger" style="padding: 0.2rem 0.5rem; font-size: 0.75rem;" title="Hapus Rekam Medis">
                                                            🗑️ Hapus
                                                        </button>
                                                    </form>
                                                </div>
                                            </div>

                                            <!-- VAS Pain Score Bar -->
                                            <?php if ($pr['pain_score_before'] !== null || $pr['pain_score_after'] !== null): ?>
                                                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.75rem; margin-bottom: 0.75rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.5rem;">
                                                    <div style="font-size: 0.82rem; font-weight: 700; color: #334155;">
                                                        Skor Nyeri VAS: 
                                                        <span style="color: #dc2626; font-size: 0.95rem;"><?= (int)$pr['pain_score_before'] ?>/10 (Sebelum)</span>
                                                        &rarr;
                                                        <span style="color: #16a34a; font-size: 0.95rem; font-weight: 900;"><?= (int)$pr['pain_score_after'] ?>/10 (Sesudah)</span>
                                                    </div>
                                                    <div style="display: flex; align-items: center; gap: 0.4rem; font-size: 0.75rem; color: #64748b;">
                                                        <?php
                                                            $diff = (int)$pr['pain_score_before'] - (int)$pr['pain_score_after'];
                                                            if ($diff > 0) {
                                                                echo '<span class="badge" style="background:#dcfce7;color:#166534;">Nyeri Turun ' . $diff . ' Poin 📉</span>';
                                                            } elseif ($diff === 0) {
                                                                echo '<span class="badge" style="background:#f1f5f9;color:#475569;">Nyeri Stabil</span>';
                                                            } else {
                                                                echo '<span class="badge" style="background:#fee2e2;color:#991b1b;">Nyeri Naik ' . abs($diff) . ' Poin</span>';
                                                            }
                                                        ?>
                                                    </div>
                                                </div>
                                            <?php endif; ?>

                                            <div style="background: #f8fafc; padding: 0.75rem; border-radius: 8px; font-size: 0.85rem; margin-bottom: 0.75rem;">
                                                <div style="font-size: 0.72rem; font-weight: 800; color: #64748b; text-transform: uppercase;">Terapi Fisioterapi yang Diberikan</div>
                                                <div style="color: #0f172a; margin-top: 0.2rem; font-weight: 600;"><?= nl2br(htmlspecialchars($pr['therapy_given'])) ?></div>
                                            </div>

                                            <div style="background: #ffffff; border: 1px solid #e2e8f0; padding: 0.75rem; border-radius: 8px; font-size: 0.85rem; margin-bottom: 0.75rem;">
                                                <div style="font-size: 0.72rem; font-weight: 800; color: #64748b; text-transform: uppercase;">Catatan Perkembangan Pasien</div>
                                                <div style="color: #334155; margin-top: 0.2rem;"><?= nl2br(htmlspecialchars($pr['progress_notes'])) ?></div>
                                            </div>

                                            <?php if (!empty($pr['rom_mmt_notes']) || !empty($pr['home_exercise_program'])): ?>
                                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; font-size: 0.82rem;">
                                                    <?php if (!empty($pr['rom_mmt_notes'])): ?>
                                                        <div style="background: #f8fafc; padding: 0.65rem; border-radius: 8px;">
                                                            <div style="font-size: 0.7rem; font-weight: 800; color: #64748b; text-transform: uppercase;">Evaluasi ROM / MMT</div>
                                                            <div style="color: #334155; margin-top: 0.15rem;"><?= htmlspecialchars($pr['rom_mmt_notes']) ?></div>
                                                        </div>
                                                    <?php endif; ?>
                                                    <?php if (!empty($pr['home_exercise_program'])): ?>
                                                        <div style="background: #f8fafc; padding: 0.65rem; border-radius: 8px;">
                                                            <div style="font-size: 0.7rem; font-weight: 800; color: #64748b; text-transform: uppercase;">Latihan di Rumah (HEP)</div>
                                                            <div style="color: #334155; margin-top: 0.15rem;"><?= htmlspecialchars($pr['home_exercise_program']) ?></div>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endif; ?>

                                            <?php if (!empty($pr['next_control_date'])): ?>
                                                <div style="margin-top: 0.75rem; font-size: 0.78rem; color: #0284c7; font-weight: 700;">
                                                    📅 Jadwal Kontrol Berikutnya: <?= date('d F Y', strtotime($pr['next_control_date'])) ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- TAB 3: APPOINTMENT HISTORY -->
                        <div id="tabContentAppt" style="display: none;">
                            <?php if (empty($recentAppts)): ?>
                                <div style="text-align: center; padding: 2.5rem 1rem; color: #64748b;">
                                    Belum ada data kunjungan.
                                </div>
                            <?php else: ?>
                                <div style="overflow-x: auto;">
                                    <table class="table" style="margin-bottom: 0;">
                                        <thead>
                                            <tr>
                                                <th>Tanggal</th>
                                                <th>Jam</th>
                                                <th>Kode Booking</th>
                                                <th>Keluhan Awal</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($recentAppts as $ap): ?>
                                                <tr>
                                                    <td style="font-weight: 700;"><?= date('d/m/Y', strtotime($ap['appointment_date'])) ?></td>
                                                    <td><?= substr($ap['start_time'], 0, 5) ?> WIB</td>
                                                    <td style="font-family: monospace; font-weight: 700;"><?= htmlspecialchars($ap['booking_code']) ?></td>
                                                    <td style="color: #475569;"><?= htmlspecialchars($ap['complaint'] ?: '-') ?></td>
                                                    <td>
                                                        <span class="badge badge-available">
                                                            <?= strtoupper($ap['appointment_status']) ?>
                                                        </span>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

<style>
.tab-btn {
    padding: 0.75rem 1.25rem;
    font-size: 0.88rem;
    font-weight: 700;
    color: #64748b;
    background: none;
    border: none;
    border-bottom: 3px solid transparent;
    cursor: pointer;
    white-space: nowrap;
    transition: all 0.15s ease;
}
.tab-btn:hover {
    color: #0f172a;
    background: #f1f5f9;
}
.tab-btn.active {
    color: #059669;
    border-bottom-color: #059669;
    background: #ffffff;
}
</style>

<script>
function toggleForm(formId) {
    const el = document.getElementById(formId);
    if (!el) return;
    if (el.style.display === 'none' || el.style.display === '') {
        el.style.display = 'block';
        el.scrollIntoView({ behavior: 'smooth', block: 'start' });
    } else {
        el.style.display = 'none';
    }
}

function switchClinicalTab(tabKey) {
    const tabAcup = document.getElementById('tabContentAcup');
    const tabPhysio = document.getElementById('tabContentPhysio');
    const tabAppt = document.getElementById('tabContentAppt');

    const btnAcup = document.getElementById('tabBtnAcup');
    const btnPhysio = document.getElementById('tabBtnPhysio');
    const btnAppt = document.getElementById('tabBtnAppt');

    [tabAcup, tabPhysio, tabAppt].forEach(t => { if (t) t.style.display = 'none'; });
    [btnAcup, btnPhysio, btnAppt].forEach(b => { if (b) b.classList.remove('active'); });

    if (tabKey === 'acup') {
        if (tabAcup) tabAcup.style.display = 'block';
        if (btnAcup) btnAcup.classList.add('active');
    } else if (tabKey === 'physio') {
        if (tabPhysio) tabPhysio.style.display = 'block';
        if (btnPhysio) btnPhysio.classList.add('active');
    } else if (tabKey === 'appt') {
        if (tabAppt) tabAppt.style.display = 'block';
        if (btnAppt) btnAppt.classList.add('active');
    }
}
</script>

