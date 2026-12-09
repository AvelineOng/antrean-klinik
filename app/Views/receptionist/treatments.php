<?php
/**
 * View: Catatan Tindakan & Treatment Pasien (Dokter, Fisio, dan Asisten Medis)
 * Dashboard terpadu untuk mempermudah Kasir / Resepsionis melihat rincian terapi sebelum cetak E-Nota.
 */
$patient = $clinicalProfile['patient'] ?? null;
$doctorRecord = $treatmentsSummary['doctor_record'] ?? null;
$physioRecord = $treatmentsSummary['physio_record'] ?? null;
$assistantInitial = $treatmentsSummary['assistant_record'] ?? null;
$assistantLogsList = $treatmentsSummary['assistant_logs'] ?? [];

$genderLabel = ($patient['gender'] ?? 'L') === 'P' ? 'Perempuan (P)' : 'Laki-laki (L)';
$birthYear = !empty($patient['birth_date']) ? (int)date('Y', strtotime($patient['birth_date'])) : 0;
$age = $birthYear > 0 ? (date('Y') - $birthYear) . ' tahun' : '-';
$currentRole = $user['role'] ?? 'receptionist';
?>

<div style="margin-top: 1rem;">
    <!-- Top Header -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
        <div>
            <h1 style="font-size: 1.55rem; font-weight: 900; color: #0f172a; display: flex; align-items: center; gap: 0.5rem; margin: 0;">
                <span>🩺</span> Catatan Tindakan &amp; Treatment Pasien
            </h1>
            <p style="font-size: 0.92rem; color: #64748b; margin-top: 0.25rem; margin-bottom: 0;">
                Rekam tindakan medis terpadu dari Dokter, Fisioterapis, dan Asisten Medis untuk mempermudah Resepsionis/Kasir membuat E-Nota.
            </p>
        </div>
        <div style="display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap;">
            <a href="<?= \App\Config\App::baseUrl($rolePrefix . '/cashier' . ($selectedPatientId > 0 ? '?patient_id=' . $selectedPatientId : '')) ?>" class="btn btn-primary btn-sm" style="font-weight: 800; background: #059669; border-color: #059669; display: inline-flex; align-items: center; gap: 0.4rem; box-shadow: 0 4px 10px rgba(5,150,105,0.25);">
                <span>🧾</span> Buka Meja Kasir (E-Nota)
            </a>
            <a href="<?= \App\Config\App::baseUrl($rolePrefix . '/timetable?date=' . $selectedDate) ?>" class="btn btn-secondary btn-sm" style="border: 1px solid #cbd5e1;">
                <span>🗓️</span> Jadwal Matriks
            </a>
        </div>
    </div>

    <!-- Top Live Searchable Filter & Queue Top Bar (Shared with Doctor, Physio, and Assistant) -->
    <?php require __DIR__ . '/../layouts/_clinical_patient_top_bar.php'; ?>

    <?php if (!$patient): ?>
        <div class="card" style="border-radius: 14px; text-align: center; padding: 3.5rem 1.5rem; background: white; border: 1px solid #e2e8f0; box-shadow: 0 2px 8px rgba(0,0,0,0.04);">
            <div style="font-size: 3rem; margin-bottom: 0.75rem;">🩺</div>
            <h2 style="font-size: 1.35rem; font-weight: 800; color: #0f172a; margin-bottom: 0.4rem;">Pilih Pasien Terlebih Dahulu</h2>
            <p style="color: #64748b; font-size: 0.92rem; max-width: 540px; margin: 0 auto;">
                Ketik nama pasien di kolom pencarian di atas atau klik salah satu antrean untuk melihat rekam tindakan terupdate dari Dokter, Fisioterapis, dan Asisten Medis.
            </p>
        </div>
    <?php else: ?>

        <!-- Patient Header Card & Fast Checkout CTA -->
        <div class="card" style="margin-bottom: 1.5rem; border-top: 4px solid #059669; border-radius: 14px; box-shadow: 0 4px 15px rgba(0,0,0,0.05);">
            <div class="card-body" style="padding: 1.25rem 1.5rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                <div>
                    <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.25rem; flex-wrap: wrap;">
                        <span style="font-size: 0.72rem; text-transform: uppercase; font-weight: 800; color: #059669; letter-spacing: 0.5px;">Pasien Terpilih</span>
                        <span class="badge" style="background: #e0f2fe; color: #0369a1; font-size: 0.72rem; font-weight: 700;">
                            ID: #<?= $patient['id'] ?>
                        </span>
                        <?php if (!empty($treatmentsSummary['has_today_treatments'])): ?>
                            <span class="badge" style="background: #dcfce7; color: #15803d; font-size: 0.74rem; font-weight: 800; border: 1px solid #bbf7d0;">
                                ✓ ADA TINDAKAN HARI INI
                            </span>
                        <?php elseif (!empty($treatmentsSummary['has_treatments'])): ?>
                            <span class="badge" style="background: #e0f2fe; color: #0369a1; font-size: 0.74rem; font-weight: 800; border: 1px solid #bae6fd;">
                                📌 REKAM TERUPDATE DITEMUKAN
                            </span>
                        <?php else: ?>
                            <span class="badge" style="background: #fef3c7; color: #92400e; font-size: 0.74rem; font-weight: 700; border: 1px solid #fde68a;">
                                ⏳ Belum Ada Catatan Tindakan
                            </span>
                        <?php endif; ?>
                    </div>
                    <h2 style="font-size: 1.45rem; font-weight: 900; color: #0f172a; margin: 0;">
                        <?= htmlspecialchars($patient['name']) ?>
                    </h2>
                    <div style="display: flex; gap: 1rem; font-size: 0.85rem; color: #64748b; margin-top: 0.4rem; flex-wrap: wrap;">
                        <span>📱 <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $patient['phone'] ?? '') ?>" target="_blank" style="color: #059669; font-weight: 700; text-decoration: none;"><?= htmlspecialchars($patient['phone'] ?? '-') ?></a></span>
                        <span>👤 <?= $genderLabel ?> (<?= $age ?>)</span>
                        <?php if (!empty($patient['nik'])): ?>
                            <span>💳 NIK: <strong style="color: #334155;"><?= htmlspecialchars($patient['nik']) ?></strong></span>
                        <?php endif; ?>
                        <span>💰 Saldo Deposit: <strong style="color: #059669;">Rp <?= number_format((float)($patient['deposit_balance'] ?? 0), 0, ',', '.') ?></strong></span>
                    </div>
                </div>

                <!-- BIG ACTION BUTTON: PULL TO CASHIER -->
                <div style="display: flex; flex-direction: column; align-items: flex-end; gap: 0.4rem;">
                    <a href="<?= \App\Config\App::baseUrl($rolePrefix . '/cashier?patient_id=' . $patient['id'] . ($selectedAppointmentId ? '&appointment_id=' . $selectedAppointmentId : '')) ?>"
                       class="btn btn-primary btn-lg"
                       style="background: #059669; border-color: #059669; font-weight: 800; font-size: 1rem; padding: 0.75rem 1.4rem; border-radius: 10px; display: inline-flex; align-items: center; gap: 0.5rem; box-shadow: 0 4px 12px rgba(5,150,105,0.3);">
                        <span>🧾</span>
                        <span>Buat E-Nota di Meja Kasir &rarr;</span>
                    </a>
                    <span style="font-size: 0.74rem; color: #64748b;">Klik untuk langsung memuat pasien &amp; catatan tindakan ke kasir</span>
                </div>
            </div>
        </div>

        <!-- 3 CLINICAL PILLARS: DOKTER, FISIO, DAN ASISTEN MEDIS -->
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; align-items: start; margin-bottom: 2rem;">
            
            <!-- KOLOM KIRI: 1. DOKTER & 2. FISIOTERAPIS -->
            <div style="display: flex; flex-direction: column; gap: 1.5rem;">
                
                <!-- CARD 1: TINDAKAN DOKTER (AKUPUNKTUR) -->
                <div class="card" style="border-top: 4px solid #0284c7; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.04);">
                    <div class="card-header" style="background: #f8fafc; display: flex; justify-content: space-between; align-items: center; padding: 0.9rem 1.25rem;">
                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                            <span style="font-size: 1.25rem;">🩺</span>
                            <div>
                                <h3 style="font-size: 1rem; font-weight: 800; color: #0f172a; margin: 0;">
                                    Tindakan Dokter (dr. Lenny Tandya, Sp.Ak)
                                </h3>
                                <div style="font-size: 0.75rem; color: #64748b;">Rekam Medik Akupunktur &amp; Terapi Medik</div>
                            </div>
                        </div>
                        <?php if ($doctorRecord): ?>
                            <?php if (!empty($treatmentsSummary['is_doctor_latest'])): ?>
                                <span class="badge" style="background: #e0f2fe; color: #0284c7; font-weight: 800; font-size: 0.74rem; border: 1px solid #bae6fd;">
                                    📌 Terupdate: <?= date('d/m/Y', strtotime($doctorRecord['visit_date'])) ?>
                                </span>
                            <?php else: ?>
                                <span class="badge" style="background: #dcfce7; color: #166534; font-weight: 800; font-size: 0.74rem; border: 1px solid #bbf7d0;">
                                    ✓ Hari Ini (<?= date('d/m/Y', strtotime($doctorRecord['visit_date'])) ?>)
                                </span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="badge" style="background: #fef3c7; color: #92400e; font-size: 0.74rem;">
                                ⏳ Belum Diisi Dokter
                            </span>
                        <?php endif; ?>
                    </div>
                    <div class="card-body" style="padding: 1.25rem;">
                        <?php if ($doctorRecord): ?>
                            <?php if (!empty($treatmentsSummary['is_doctor_latest'])): ?>
                                <div style="background: #f0f9ff; border: 1px solid #bae6fd; border-radius: 8px; padding: 0.5rem 0.75rem; font-size: 0.78rem; color: #0369a1; display: flex; align-items: center; gap: 0.4rem; margin-bottom: 0.85rem;">
                                    <span>📌</span>
                                    <span>Menampilkan <strong>rekam medis akupunktur terupdate</strong> pasien ini (kunjungan tanggal <strong><?= date('d/m/Y', strtotime($doctorRecord['visit_date'])) ?></strong>).</span>
                                </div>
                            <?php endif; ?>

                            <div style="display: flex; flex-direction: column; gap: 0.85rem;">
                                <div>
                                    <div style="font-size: 0.72rem; text-transform: uppercase; font-weight: 700; color: #64748b;">Keluhan &amp; Diagnosis:</div>
                                    <div style="font-weight: 800; font-size: 0.95rem; color: #0f172a; margin-top: 2px;">
                                        <?= htmlspecialchars($doctorRecord['chief_complaint'] ?? '-') ?>
                                    </div>
                                    <?php if (!empty($doctorRecord['tcm_diagnosis'])): ?>
                                        <div style="font-size: 0.82rem; color: #0284c7; font-weight: 600; margin-top: 2px;">
                                            Diagnosis TCM: <?= htmlspecialchars($doctorRecord['tcm_diagnosis']) ?>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.75rem 0.85rem;">
                                    <div style="font-size: 0.72rem; text-transform: uppercase; font-weight: 700; color: #64748b; margin-bottom: 0.25rem;">Tindakan &amp; Titik Akupunktur:</div>
                                    <div style="font-size: 0.88rem; font-weight: 700; color: #1e293b;">
                                        <?= htmlspecialchars($doctorRecord['actions_performed'] ?? 'Akupunktur Medik') ?>
                                    </div>
                                    <?php if (!empty($doctorRecord['acupuncture_points'])): ?>
                                        <div style="font-size: 0.8rem; color: #475569; margin-top: 3px;">
                                            Titik: <code style="color: #0369a1;"><?= htmlspecialchars($doctorRecord['acupuncture_points']) ?></code>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <?php if (!empty($doctorRecord['modalities'])): ?>
                                    <div>
                                        <div style="font-size: 0.72rem; text-transform: uppercase; font-weight: 700; color: #64748b; margin-bottom: 0.25rem;">Modalitas Terapi:</div>
                                        <div style="display: flex; gap: 0.35rem; flex-wrap: wrap;">
                                            <?php
                                                $mods = json_decode($doctorRecord['modalities'], true);
                                                if (is_array($mods)) {
                                                    foreach ($mods as $m) {
                                                        echo '<span class="badge" style="background: #e0f2fe; color: #0369a1; font-weight: 700; font-size: 0.75rem; border: 1px solid #bae6fd;">' . htmlspecialchars($m) . '</span>';
                                                    }
                                                } else {
                                                    echo '<span style="font-size: 0.85rem; color: #334155;">' . htmlspecialchars($doctorRecord['modalities']) . '</span>';
                                                }
                                            ?>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <div style="display: flex; justify-content: space-between; align-items: center; border-top: 1px solid #f1f5f9; padding-top: 0.65rem; font-size: 0.76rem; color: #64748b;">
                                    <span>Dokter: <strong><?= htmlspecialchars($doctorRecord['doctor_name'] ?? 'dr. Lenny Tandya') ?></strong></span>
                                    <span>Tanggal: <strong><?= date('d/m/Y', strtotime($doctorRecord['visit_date'])) ?></strong></span>
                                </div>
                            </div>

                            <!-- Expandable Past Acupuncture Visits -->
                            <?php
                            $allAcupRecords = $clinicalProfile['acupuncture_records'] ?? [];
                            if (count($allAcupRecords) > 1):
                            ?>
                                <details style="margin-top: 1rem; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.5rem 0.75rem; background: #ffffff;">
                                    <summary style="font-size: 0.8rem; font-weight: 800; color: #0369a1; cursor: pointer; user-select: none;">
                                        📂 Lihat Riwayat Kunjungan Dokter Sebelumnya (<?= count($allAcupRecords) ?> Kunjungan)
                                    </summary>
                                    <div style="margin-top: 0.65rem; display: flex; flex-direction: column; gap: 0.5rem;">
                                        <?php foreach ($allAcupRecords as $idx => $pastAcup):
                                            if ($idx === 0) continue; // skip the one already displayed
                                        ?>
                                            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 0.5rem 0.65rem; font-size: 0.78rem;">
                                                <div style="display: flex; justify-content: space-between; font-weight: 700; color: #1e293b; margin-bottom: 2px;">
                                                    <span>📅 <?= date('d/m/Y', strtotime($pastAcup['visit_date'])) ?></span>
                                                    <span style="color: #64748b;">dr. <?= htmlspecialchars($pastAcup['doctor_name'] ?? 'Lenny') ?></span>
                                                </div>
                                                <div style="color: #334155;"><strong>Keluhan:</strong> <?= htmlspecialchars($pastAcup['chief_complaint'] ?? '-') ?></div>
                                                <?php if (!empty($pastAcup['actions_performed'])): ?>
                                                    <div style="color: #0369a1; margin-top: 2px;">Tindakan: <?= htmlspecialchars($pastAcup['actions_performed']) ?></div>
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </details>
                            <?php endif; ?>

                        <?php else: ?>
                            <div style="background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 8px; padding: 1.5rem; text-align: center; color: #64748b; font-size: 0.88rem;">
                                <div>⏳ Belum ada rekam tindakan akupunktur dari dr. Lenny untuk pasien ini.</div>
                                <?php if (in_array($currentRole, ['dokter', 'admin'], true)): ?>
                                    <a href="<?= \App\Config\App::baseUrl('/dokter?patient_id=' . $patient['id'] . '&appointment_id=' . $selectedAppointmentId . '&date=' . $selectedDate) ?>" class="btn btn-sm btn-outline-primary" style="margin-top: 0.65rem; font-weight: 700;">
                                        🩺 Input Rekam Akupunktur Sekarang
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- CARD 2: TINDAKAN FISIOTERAPIS -->
                <div class="card" style="border-top: 4px solid #8b5cf6; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.04);">
                    <div class="card-header" style="background: #f8fafc; display: flex; justify-content: space-between; align-items: center; padding: 0.9rem 1.25rem;">
                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                            <span style="font-size: 1.25rem;">🦴</span>
                            <div>
                                <h3 style="font-size: 1rem; font-weight: 800; color: #0f172a; margin: 0;">
                                    Tindakan Fisioterapi
                                </h3>
                                <div style="font-size: 0.75rem; color: #64748b;">Kontrol Perkembangan &amp; Terapi Fisio</div>
                            </div>
                        </div>
                        <?php if ($physioRecord): ?>
                            <?php if (!empty($treatmentsSummary['is_physio_latest'])): ?>
                                <span class="badge" style="background: #f3e8ff; color: #6b21a8; font-weight: 800; font-size: 0.74rem; border: 1px solid #e9d5ff;">
                                    📌 Sesi Terupdate: #<?= $physioRecord['session_number'] ?? 1 ?> (<?= date('d/m/Y', strtotime($physioRecord['session_date'])) ?>)
                                </span>
                            <?php else: ?>
                                <span class="badge" style="background: #f3e8ff; color: #6b21a8; font-weight: 800; font-size: 0.74rem;">
                                    ✓ Sesi Hari Ini: #<?= $physioRecord['session_number'] ?? 1 ?>
                                </span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="badge" style="background: #f1f5f9; color: #64748b; font-size: 0.74rem;">
                                Tidak Ada Fisio
                            </span>
                        <?php endif; ?>
                    </div>
                    <div class="card-body" style="padding: 1.25rem;">
                        <?php if ($physioRecord): ?>
                            <?php if (!empty($treatmentsSummary['is_physio_latest'])): ?>
                                <div style="background: #faf5ff; border: 1px solid #e9d5ff; border-radius: 8px; padding: 0.5rem 0.75rem; font-size: 0.78rem; color: #6b21a8; display: flex; align-items: center; gap: 0.4rem; margin-bottom: 0.85rem;">
                                    <span>📌</span>
                                    <span>Menampilkan <strong>rekam kontrol fisioterapi terupdate</strong> (sesi tanggal <strong><?= date('d/m/Y', strtotime($physioRecord['session_date'])) ?></strong>).</span>
                                </div>
                            <?php endif; ?>

                            <div style="display: flex; flex-direction: column; gap: 0.85rem;">
                                <div>
                                    <div style="font-size: 0.72rem; text-transform: uppercase; font-weight: 700; color: #64748b;">Terapi yang Diberikan:</div>
                                    <div style="font-weight: 800; font-size: 0.95rem; color: #0f172a; margin-top: 2px;">
                                        <?= htmlspecialchars($physioRecord['therapy_given'] ?? '-') ?>
                                    </div>
                                </div>

                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.65rem; background: #faf5ff; border: 1px solid #e9d5ff; border-radius: 8px; padding: 0.75rem 0.85rem;">
                                    <div>
                                        <div style="font-size: 0.72rem; color: #6b21a8; font-weight: 700;">Nyeri Sebelum:</div>
                                        <div style="font-weight: 800; font-size: 1rem; color: #581c87;"><?= $physioRecord['pain_score_before'] !== null ? $physioRecord['pain_score_before'] . ' / 10' : '-' ?></div>
                                    </div>
                                    <div>
                                        <div style="font-size: 0.72rem; color: #6b21a8; font-weight: 700;">Nyeri Sesudah:</div>
                                        <div style="font-weight: 800; font-size: 1rem; color: #581c87;"><?= $physioRecord['pain_score_after'] !== null ? $physioRecord['pain_score_after'] . ' / 10' : '-' ?></div>
                                    </div>
                                </div>

                                <?php if (!empty($physioRecord['progress_notes'])): ?>
                                    <div style="font-size: 0.82rem; color: #475569;">
                                        <strong>Catatan Progres:</strong> <?= htmlspecialchars($physioRecord['progress_notes']) ?>
                                    </div>
                                <?php endif; ?>

                                <div style="display: flex; justify-content: space-between; align-items: center; border-top: 1px solid #f1f5f9; padding-top: 0.65rem; font-size: 0.76rem; color: #64748b;">
                                    <span>Fisioterapis: <strong><?= htmlspecialchars($physioRecord['physio_name'] ?? 'Bima Pratama') ?></strong></span>
                                    <span>Tanggal: <strong><?= date('d/m/Y', strtotime($physioRecord['session_date'])) ?></strong></span>
                                </div>
                            </div>

                            <!-- Expandable Past Physio Sessions -->
                            <?php
                            $allPhysioRecords = $clinicalProfile['physiotherapy_records'] ?? [];
                            if (count($allPhysioRecords) > 1):
                            ?>
                                <details style="margin-top: 1rem; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.5rem 0.75rem; background: #ffffff;">
                                    <summary style="font-size: 0.8rem; font-weight: 800; color: #6b21a8; cursor: pointer; user-select: none;">
                                        📂 Lihat Riwayat Sesi Fisioterapi Lainnya (<?= count($allPhysioRecords) ?> Sesi)
                                    </summary>
                                    <div style="margin-top: 0.65rem; display: flex; flex-direction: column; gap: 0.5rem;">
                                        <?php foreach ($allPhysioRecords as $pIdx => $pastPhysio):
                                            if ($pIdx === 0) continue; // skip the one already displayed
                                        ?>
                                            <div style="background: #faf5ff; border: 1px solid #e9d5ff; border-radius: 6px; padding: 0.5rem 0.65rem; font-size: 0.78rem;">
                                                <div style="display: flex; justify-content: space-between; font-weight: 700; color: #581c87; margin-bottom: 2px;">
                                                    <span>Sesi #<?= $pastPhysio['session_number'] ?? '-' ?> (<?= date('d/m/Y', strtotime($pastPhysio['session_date'])) ?>)</span>
                                                    <span style="color: #64748b;"><?= htmlspecialchars($pastPhysio['physio_name'] ?? 'Fisio') ?></span>
                                                </div>
                                                <div style="color: #334155;"><strong>Terapi:</strong> <?= htmlspecialchars($pastPhysio['therapy_given'] ?? '-') ?></div>
                                                <div style="color: #6b21a8; margin-top: 2px;">
                                                    Nyeri: <?= $pastPhysio['pain_score_before'] !== null ? $pastPhysio['pain_score_before'] . '/10' : '-' ?> &rarr; <?= $pastPhysio['pain_score_after'] !== null ? $pastPhysio['pain_score_after'] . '/10' : '-' ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </details>
                            <?php endif; ?>

                        <?php else: ?>
                            <div style="background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 8px; padding: 1.5rem; text-align: center; color: #64748b; font-size: 0.88rem;">
                                <div>Pasien tidak memiliki rekam fisioterapi.</div>
                                <?php if (in_array($currentRole, ['fisio', 'admin'], true)): ?>
                                    <a href="<?= \App\Config\App::baseUrl('/fisio?patient_id=' . $patient['id'] . '&appointment_id=' . $selectedAppointmentId . '&date=' . $selectedDate) ?>" class="btn btn-sm btn-outline-secondary" style="margin-top: 0.65rem; font-weight: 700;">
                                        🦴 Input Rekam Fisio
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

            </div>

            <!-- KOLOM KANAN: 3. CATATAN TINDAKAN ASISTEN MEDIS (MULTI-ASISTEN LIVE STREAM) -->
            <div style="display: flex; flex-direction: column; gap: 1.5rem;">
                
                <div class="card" style="border-top: 4px solid #f59e0b; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05);">
                    <div class="card-header" style="background: #fffbeb; display: flex; justify-content: space-between; align-items: center; padding: 0.9rem 1.25rem;">
                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                            <span style="font-size: 1.25rem;">👩‍⚕️</span>
                            <div>
                                <h3 style="font-size: 1rem; font-weight: 800; color: #78350f; margin: 0;">
                                    Catatan Tindakan Asisten Medis
                                </h3>
                                <div style="font-size: 0.75rem; color: #92400e;">Catatan langsung kegiatan (noted-noted) multi-tenaga asisten medis</div>
                            </div>
                        </div>
                        <?php if (!empty($assistantLogsList)): ?>
                            <?php if (!empty($treatmentsSummary['is_assistant_logs_latest'])): ?>
                                <span class="badge" style="background: #fef3c7; color: #92400e; font-weight: 800; font-size: 0.74rem; border: 1px solid #fde68a;">
                                    📌 Terupdate: <?= date('d/m/Y', strtotime($treatmentsSummary['assistant_logs_date'] ?? $assistantLogsList[0]['activity_date'])) ?> (<?= count($assistantLogsList) ?> Tindakan)
                                </span>
                            <?php else: ?>
                                <span class="badge" style="background: #fef3c7; color: #92400e; font-weight: 800; font-size: 0.74rem; border: 1px solid #fde68a;">
                                    ✓ Hari Ini: <?= count($assistantLogsList) ?> Tindakan
                                </span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="badge" style="background: #f1f5f9; color: #64748b; font-size: 0.74rem;">
                                0 Catatan Kegiatan
                            </span>
                        <?php endif; ?>
                    </div>

                    <div class="card-body" style="padding: 1.25rem;">

                        <?php if (!empty($treatmentsSummary['is_assistant_logs_latest']) && !empty($assistantLogsList)): ?>
                            <div style="background: #fffbeb; border: 1px solid #fed7aa; border-radius: 8px; padding: 0.5rem 0.75rem; font-size: 0.78rem; color: #92400e; display: flex; align-items: center; gap: 0.4rem; margin-bottom: 0.85rem;">
                                <span>📌</span>
                                <span>Menampilkan <strong>catatan tindakan asisten medis terupdate</strong> pasien ini dari tanggal <strong><?= date('d/m/Y', strtotime($treatmentsSummary['assistant_logs_date'] ?? $assistantLogsList[0]['activity_date'])) ?></strong>.</span>
                            </div>
                        <?php endif; ?>

                        <!-- TIMELINE CATATAN ASISTEN MEDIS (MULTI-ASISTEN - READ ONLY DARI MEJA ASISTEN) -->
                        <div>
                            <div style="font-weight: 800; font-size: 0.88rem; color: #0f172a; margin-bottom: 0.75rem; display: flex; justify-content: space-between; align-items: center;">
                                <span>📋 Rincian Tindakan Asisten Medis untuk Pasien Ini:</span>
                                <span style="font-size: 0.74rem; color: #64748b; font-weight: 600;">(Diinput langsung oleh Asisten di Meja Asisten)</span>
                            </div>

                            <?php if (empty($assistantLogsList)): ?>
                                <div style="background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 8px; padding: 2rem 1.25rem; text-align: center; color: #64748b; font-size: 0.88rem;">
                                    <div style="font-size: 2rem; margin-bottom: 0.5rem; opacity: 0.6;">👩‍⚕️</div>
                                    Belum ada catatan tindakan dari asisten medis untuk pasien ini.
                                    <div style="font-size: 0.76rem; color: #94a3b8; margin-top: 0.35rem;">Tindakan dicatat langsung oleh asisten medis melalui akun meja asisten masing-masing.</div>
                                </div>
                            <?php else: ?>
                                <div style="display: flex; flex-direction: column; gap: 0.85rem;">
                                    <?php foreach ($assistantLogsList as $log):
                                        $logTime = substr($log['activity_time'], 0, 5);
                                    ?>
                                        <div style="background: #ffffff; border: 1.5px solid #fed7aa; border-left: 5px solid #f59e0b; border-radius: 10px; padding: 1rem 1.15rem; box-shadow: 0 2px 8px rgba(245,158,11,0.08);">
                                            <!-- Info Pelaksana & Waktu -->
                                            <div style="display: flex; justify-content: space-between; align-items: center; gap: 0.5rem; margin-bottom: 0.5rem; padding-bottom: 0.45rem; border-bottom: 1px dashed #fed7aa; flex-wrap: wrap;">
                                                <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                                                    <span style="font-size: 0.76rem; font-weight: 700; color: #92400e; text-transform: uppercase; letter-spacing: 0.3px;">Dikerjakan Oleh:</span>
                                                    <span style="font-weight: 900; font-size: 0.95rem; color: #78350f; background: #fef3c7; padding: 0.2rem 0.65rem; border-radius: 6px; border: 1px solid #fde68a; display: inline-flex; align-items: center; gap: 0.35rem;">
                                                        <span>👩‍⚕️</span>
                                                        <span><?= htmlspecialchars($log['assistant_name']) ?></span>
                                                    </span>
                                                    <span class="badge" style="background: #e0f2fe; color: #0369a1; font-weight: 800; font-size: 0.72rem; border: 1px solid #bae6fd;">
                                                        ASISTEN MEDIS
                                                    </span>
                                                </div>
                                                <div style="font-size: 0.78rem; font-weight: 800; color: #b45309; background: #fffbeb; padding: 0.2rem 0.55rem; border-radius: 6px;">
                                                    📅 <?= date('d/m/Y', strtotime($log['activity_date'])) ?> • 🕒 <?= $logTime ?> WIB
                                                </div>
                                            </div>

                                            <!-- Judul Tindakan (Jika ada) -->
                                            <?php if (!empty($log['activity_title'])): ?>
                                                <div style="font-weight: 800; font-size: 0.92rem; color: #1e293b; margin-bottom: 0.35rem; display: flex; align-items: center; gap: 0.35rem;">
                                                    <span style="color: #d97706;">⚡</span>
                                                    <span><?= htmlspecialchars($log['activity_title']) ?></span>
                                                </div>
                                            <?php endif; ?>

                                            <!-- Rincian Catatan / Noted-noted Tindakan -->
                                            <div style="font-size: 0.88rem; color: #334155; line-height: 1.5; white-space: pre-line; background: #f8fafc; border-radius: 6px; padding: 0.65rem 0.85rem; border: 1px solid #e2e8f0;">
                                                <?= htmlspecialchars($log['activity_notes']) ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>

                            <!-- Info Tensi Tanda Vital (Jika sudah diperiksa di Triage) -->
                            <?php if ($assistantInitial && !empty($assistantInitial['systolic'])): ?>
                                <div style="margin-top: 1rem; background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 8px; padding: 0.75rem 0.85rem; display: flex; justify-content: space-between; align-items: center; font-size: 0.82rem; flex-wrap: wrap; gap: 0.5rem;">
                                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                                        <span style="font-size: 1.1rem;">🩸</span>
                                        <span style="color: #065f46;">
                                            Tanda Vital <?= !empty($treatmentsSummary['is_assistant_latest']) ? '(Terupdate ' . date('d/m/Y', strtotime($assistantInitial['record_date'])) . ')' : '(Hari Ini)' ?>: 
                                            <strong><?= $assistantInitial['systolic'] ?>/<?= $assistantInitial['diastolic'] ?> mmHg</strong>
                                            <?= !empty($assistantInitial['pulse_rate']) ? ' • Nadi: ' . $assistantInitial['pulse_rate'] . ' bpm' : '' ?>
                                        </span>
                                    </div>
                                    <span style="font-size: 0.74rem; color: #047857;">Dicatat oleh <strong><?= htmlspecialchars($assistantInitial['assistant_name'] ?? 'Asisten') ?></strong></span>
                                </div>
                            <?php endif; ?>

                        </div>

                    </div>
                </div>

            </div>

        </div>

        <!-- REKAPITULASI BILLING / NOTA KASIR DARI SEMUA TINDAKAN -->
        <div class="card" style="border-radius: 14px; background: linear-gradient(135deg, #065f46 0%, #047857 100%); color: white; padding: 1.5rem 1.75rem; box-shadow: 0 10px 25px rgba(5,150,105,0.25);">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                <div>
                    <div style="font-size: 0.76rem; text-transform: uppercase; font-weight: 800; letter-spacing: 0.5px; opacity: 0.85;">
                        PANDUAN KASIR / RESEPSIONIS:
                    </div>
                    <h3 style="margin: 0.25rem 0 0 0; font-size: 1.35rem; font-weight: 900; color: #ffffff;">
                        Semua Catatan Siap Diterbitkan Jadi E-Nota
                    </h3>
                    <p style="margin: 0.35rem 0 0 0; font-size: 0.88rem; opacity: 0.9; max-width: 600px;">
                        Resepsionis dapat langsung mengeklik tombol di samping untuk membuka Meja Kasir. Sistem akan memuat profil pasien secara otomatis dan Anda dapat langsung memilih layanan tarif sesuai tindakan yang tertera di atas.
                    </p>
                </div>
                <div>
                    <a href="<?= \App\Config\App::baseUrl($rolePrefix . '/cashier?patient_id=' . $patient['id'] . ($selectedAppointmentId ? '&appointment_id=' . $selectedAppointmentId : '')) ?>"
                       class="btn btn-lg"
                       style="background: #ffffff; color: #065f46; font-weight: 900; font-size: 1.05rem; padding: 0.85rem 1.6rem; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.2); text-decoration: none; display: inline-flex; align-items: center; gap: 0.5rem;">
                        <span>🧾</span>
                        <span>Buka Meja Kasir Sekarang &rarr;</span>
                    </a>
                </div>
            </div>
        </div>

    <?php endif; ?>
</div>
