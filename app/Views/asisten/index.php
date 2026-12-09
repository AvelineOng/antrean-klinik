<?php
/**
 * View: Catatan Tindakan Asisten Medis (Noted-Noted Langsung Multi-Asisten)
 */
?>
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
    <!-- Top Header -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
        <div>
            <h1 style="font-size: 1.55rem; font-weight: 900; color: #0f172a; display: flex; align-items: center; gap: 0.5rem; margin: 0;">
                <span>📝</span> Catatan Tindakan Asisten Medis
            </h1>
            <p style="font-size: 0.92rem; color: #64748b; margin-top: 0.25rem; margin-bottom: 0;">
                Catatan langsung kegiatan (noted-noted) multi-tenaga asisten medis untuk pasien yang sedang dirawat.
            </p>
        </div>
        <div style="display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap;">
            <span class="badge" style="background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; font-size: 0.82rem; padding: 0.4rem 0.85rem; font-weight: 800;">
                👩‍⚕️ <?= htmlspecialchars($user['name'] ?? 'Asisten Medis') ?>
            </span>
            <a href="<?= \App\Config\App::baseUrl('/asisten/history') ?>" class="btn btn-secondary btn-sm" style="border: 1px solid #cbd5e1; font-weight: 700;">
                📊 Riwayat Log Saya
            </a>
        </div>
    </div>

    <!-- TOP CLINICAL PATIENT SELECTOR & FILTER BAR -->
    <?php
        $clinicalBaseUrl = '/asisten';
        $clinicalMode = 'asisten';
        require __DIR__ . '/../layouts/_clinical_patient_top_bar.php';
    ?>

    <?php if (!$clinicalProfile): ?>
        <div class="card" style="border-radius: 12px;">
            <div class="card-body" style="text-align: center; padding: 3rem;">
                <div style="font-size: 2.5rem; margin-bottom: 0.5rem;">📝</div>
                <h3 style="font-weight: 800; color: #0f172a;">Pilih Pasien Terlebih Dahulu</h3>
                <p style="color: #64748b; font-size: 0.9rem;">Pilih pasien dari daftar antrean di atas untuk mencatat tindakan yang dikerjakan.</p>
            </div>
        </div>
    <?php else:
        $patient = $clinicalProfile['patient'];
        $birthYear = !empty($patient['birth_date']) ? (int)date('Y', strtotime($patient['birth_date'])) : 0;
        $age = $birthYear > 0 ? (date('Y') - $birthYear) . ' tahun' : '-';
        $genderLabel = ($patient['gender'] ?? 'L') === 'L' ? 'Laki-laki' : 'Perempuan';
    ?>
        <!-- Patient Identity Banner -->
        <div class="card" style="margin-bottom: 1.25rem; border-top: 4px solid #f59e0b; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.04);">
            <div class="card-body" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; padding: 1rem 1.25rem;">
                <div>
                    <div style="font-size: 0.74rem; text-transform: uppercase; font-weight: 800; color: #b45309; margin-bottom: 2px;">
                        Pasien yang Sedang Dilayani
                    </div>
                    <h2 style="font-size: 1.35rem; font-weight: 900; color: #0f172a; margin: 0;">
                        <?= htmlspecialchars($patient['name']) ?>
                    </h2>
                    <div style="display: flex; gap: 1rem; font-size: 0.85rem; color: #64748b; margin-top: 0.35rem; flex-wrap: wrap;">
                        <span>📱 <?= htmlspecialchars($patient['phone'] ?? '-') ?></span>
                        <span>👤 <?= $genderLabel ?> (<?= $age ?>)</span>
                        <span>💳 NIK: <?= htmlspecialchars($patient['nik'] ?? '-') ?></span>
                    </div>
                    <?php if (!empty($patient['medical_history'])): ?>
                        <div style="margin-top: 0.45rem; font-size: 0.82rem; background: #fffbeb; border: 1px solid #fef08a; padding: 0.35rem 0.65rem; border-radius: 6px; color: #92400e;">
                            ⚠️ <strong>Riwayat Medis:</strong> <?= htmlspecialchars($patient['medical_history']) ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div style="text-align: right;">
                    <div style="font-size: 0.74rem; color: #64748b; font-weight: 700;">KODE BOOKING</div>
                    <div style="font-size: 1.15rem; font-weight: 900; color: #059669;">
                        <?= htmlspecialchars($queueAppointments[0]['booking_code'] ?? 'WALK-IN') ?>
                    </div>
                    <div style="font-size: 0.8rem; font-weight: 700; color: #b45309; margin-top: 4px;">
                        <?= count($assistantLogs ?? []) ?> Catatan Tindakan Tercatat
                    </div>
                </div>
            </div>
        </div>

        <!-- MULTI-ASISTEN ACTIVITY LOGS (NOTED-NOTED KEGIATAN TINDAKAN REAL-TIME) -->
        <div class="card" style="border-top: 4px solid #f59e0b; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); margin-bottom: 2rem;">
            <div class="card-header" style="background: #fffbeb; display: flex; justify-content: space-between; align-items: center; padding: 1rem 1.25rem;">
                <div style="display: flex; align-items: center; gap: 0.5rem;">
                    <span style="font-size: 1.3rem;">📝</span>
                    <div>
                        <h3 style="font-size: 1.05rem; font-weight: 800; color: #78350f; margin: 0;">
                            Catatan Langsung Kegiatan Tindakan (Noted-Noted Asisten)
                        </h3>
                        <div style="font-size: 0.78rem; color: #92400e;">
                            Catat setiap tindakan yang Anda lakukan untuk pasien ini. 1 Pasien bisa dicatat oleh beberapa asisten secara real-time.
                        </div>
                    </div>
                </div>
                <span class="badge" style="background: #fef3c7; color: #92400e; font-weight: 800; font-size: 0.78rem; border: 1px solid #fde68a;">
                    <?= count($assistantLogs ?? []) ?> Catatan Tindakan
                </span>
            </div>

            <div class="card-body" style="padding: 1.25rem;">
                <!-- Form Tambah Catatan Tindakan Asisten -->
                <div style="background: #f8fafc; border: 1.5px solid #e2e8f0; border-radius: 10px; padding: 1.15rem; margin-bottom: 1.5rem;">
                    <form action="<?= \App\Config\App::baseUrl('/asisten/activity/save') ?>" method="POST" id="formAssistantActivityNote">
                        <input type="hidden" name="patient_id" value="<?= $selectedPatientId ?>">
                        <input type="hidden" name="appointment_id" value="<?= $selectedAppointmentId ?>">
                        <input type="hidden" name="activity_date" value="<?= htmlspecialchars($selectedDate) ?>">
                        <input type="hidden" name="activity_time" value="<?= date('H:i:s') ?>">
                        <input type="hidden" name="redirect_back" value="<?= htmlspecialchars($_SERVER['REQUEST_URI'] ?? '') ?>">

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; margin-bottom: 0.75rem;">
                            <div>
                                <label style="display: block; font-size: 0.78rem; font-weight: 700; color: #334155; margin-bottom: 4px;">
                                    Tenaga Asisten yang Melakukan: *
                                </label>
                                <select name="assistant_user_id" class="form-control" style="font-size: 0.85rem; font-weight: 700;" required>
                                    <?php foreach (($assistantStaff ?? []) as $asst): ?>
                                        <option value="<?= $asst['id'] ?>" <?= ((int)$asst['id'] === (int)$user['id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($asst['name']) ?> (<?= strtoupper($asst['role']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label style="display: block; font-size: 0.78rem; font-weight: 700; color: #334155; margin-bottom: 4px;">
                                    Judul / Jenis Tindakan:
                                </label>
                                <input type="text" name="activity_title" id="inpAsstTitle" class="form-control" list="asstTitleDatalist" placeholder="Contoh: Ultrasound, Bekam Api..." style="font-size: 0.85rem; font-weight: 700;">
                                <datalist id="asstTitleDatalist">
                                    <?php
                                    $asstActions = $assistantActions ?? \App\Services\AssistantService::ASSISTANT_ACTIONS;
                                    foreach ($asstActions as $actKey => $actDesc):
                                    ?>
                                        <option value="<?= htmlspecialchars($actKey) ?>"></option>
                                    <?php endforeach; ?>
                                </datalist>
                            </div>
                        </div>

                        <!-- Pilihan Tindakan Asisten Medis (Checkboxes / Multi-Pilih) -->
                        <div style="margin-bottom: 0.85rem; background: #ffffff; border: 1.5px solid #fed7aa; border-radius: 10px; padding: 0.85rem; box-shadow: 0 1px 3px rgba(245,158,11,0.06);">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.6rem; flex-wrap: wrap; gap: 0.25rem;">
                                <span style="font-size: 0.8rem; font-weight: 800; color: #92400e; display: flex; align-items: center; gap: 0.35rem;">
                                    <span>⚡</span> Pilihan Tindakan Asisten Medis (Bisa pilih lebih dari satu):
                                </span>
                                <span style="font-size: 0.7rem; font-weight: 600; color: #b45309; background: #fef3c7; padding: 0.15rem 0.5rem; border-radius: 4px; border: 1px solid #fde68a;">
                                    Centang tindakan yang Anda kerjakan
                                </span>
                            </div>
                            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(130px, 1fr)); gap: 0.5rem;">
                                <?php foreach ($asstActions as $actKey => $actDesc): ?>
                                    <label class="asst-action-item" style="display: flex; align-items: center; gap: 0.45rem; background: #f8fafc; border: 1.5px solid #cbd5e1; border-radius: 8px; padding: 0.45rem 0.65rem; cursor: pointer; font-size: 0.82rem; font-weight: 700; color: #1e293b; transition: all 0.15s; user-select: none;">
                                        <input type="checkbox" name="assistant_actions[]" value="<?= htmlspecialchars($actKey) ?>" data-desc="<?= htmlspecialchars($actDesc) ?>" class="asst-action-chk" onchange="syncAsstActionSelections()" style="width: 16px; height: 16px; accent-color: #f59e0b; cursor: pointer;">
                                        <span><?= htmlspecialchars($actKey) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- Quick Chips (1-Click Fill) -->
                        <div style="margin-bottom: 0.75rem;">
                            <span style="font-size: 0.72rem; font-weight: 700; color: #64748b; display: block; margin-bottom: 5px;">Pilihan Cepat (Klik 1x untuk langsung isi):</span>
                            <div style="display: flex; gap: 0.35rem; flex-wrap: wrap;">
                                <?php foreach ($asstActions as $actKey => $actDesc): ?>
                                    <button type="button" class="btn btn-xs btn-outline-secondary" onclick="fillQuickAsstAction('<?= htmlspecialchars($actKey) ?>', '<?= htmlspecialchars($actDesc) ?>')" style="font-size: 0.74rem; font-weight: 700; background: #ffffff; border-color: #cbd5e1; color: #334155; padding: 0.25rem 0.55rem; border-radius: 6px;">
                                        ⚡ <?= htmlspecialchars($actKey) ?>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div style="margin-bottom: 0.75rem;">
                            <label style="display: block; font-size: 0.78rem; font-weight: 700; color: #334155; margin-bottom: 4px;">
                                Catatan Kegiatan (Apa saja yang Anda lakukan untuk pasien ini): *
                            </label>
                            <textarea name="activity_notes" id="inpAsstNotes" class="form-control" rows="3" placeholder="Tuliskan tindakan/kegiatan yang Anda lakukan..." required style="font-size: 0.88rem;"></textarea>
                        </div>

                        <div style="display: flex; justify-content: flex-end;">
                            <button type="submit" class="btn btn-primary" style="background: #f59e0b; border-color: #d97706; color: white; font-weight: 800; padding: 0.55rem 1.35rem; font-size: 0.92rem; border-radius: 8px; box-shadow: 0 4px 12px rgba(245,158,11,0.25);">
                                💾 Simpan Catatan Tindakan Ini
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Timeline Daftar Catatan Kegiatan Pasien Hari Ini -->
                <div>
                    <div style="font-weight: 800; font-size: 0.92rem; color: #0f172a; margin-bottom: 0.75rem;">
                        📋 Riwayat Tindakan yang Sudah Dikerjakan untuk Pasien Ini:
                    </div>

                    <?php if (empty($assistantLogs)): ?>
                        <div style="background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 8px; padding: 2rem 1.25rem; text-align: center; color: #64748b; font-size: 0.88rem;">
                            <div style="font-size: 2rem; margin-bottom: 0.5rem; opacity: 0.6;">📝</div>
                            Belum ada catatan tindakan kegiatan asisten untuk pasien ini hari ini.
                            <div style="font-size: 0.78rem; color: #94a3b8; margin-top: 0.35rem;">Gunakan form di atas untuk mencatat tindakan yang Anda kerjakan.</div>
                        </div>
                    <?php else: ?>
                        <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                            <?php foreach ($assistantLogs as $log):
                                $logTime = substr($log['activity_time'], 0, 5);
                            ?>
                                <div style="background: #ffffff; border: 1.5px solid #fed7aa; border-left: 5px solid #f59e0b; border-radius: 10px; padding: 0.95rem 1.15rem; box-shadow: 0 2px 6px rgba(0,0,0,0.03);">
                                    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 0.5rem; margin-bottom: 0.45rem;">
                                        <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                                            <span style="font-weight: 800; font-size: 0.9rem; color: #0f172a;">
                                                👩‍⚕️ <?= htmlspecialchars($log['assistant_name']) ?>
                                            </span>
                                            <span class="badge" style="background: #fef3c7; color: #92400e; font-weight: 800; font-size: 0.72rem; border: 1px solid #fde68a;">
                                                <?= htmlspecialchars($log['activity_title'] ?? 'Catatan Tindakan') ?>
                                            </span>
                                        </div>
                                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                                            <span style="font-size: 0.78rem; font-weight: 700; color: #64748b;">
                                                🕒 <?= $logTime ?> WIB
                                            </span>
                                        </div>
                                    </div>
                                    <div style="font-size: 0.88rem; color: #334155; line-height: 1.5; white-space: pre-line; background: #f8fafc; border-radius: 6px; padding: 0.65rem 0.85rem; border: 1px solid #e2e8f0;">
                                        <?= htmlspecialchars($log['activity_notes']) ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    <?php endif; ?>
</div>

<script>
function syncAsstActionSelections() {
    const checked = Array.from(document.querySelectorAll('.asst-action-chk:checked'));
    const titles = checked.map(c => c.value);
    const inpT = document.getElementById('inpAsstTitle');
    const inpN = document.getElementById('inpAsstNotes');

    // Visual highlight on checked items
    document.querySelectorAll('.asst-action-item').forEach(lbl => {
        const chk = lbl.querySelector('input[type="checkbox"]');
        if (chk && chk.checked) {
            lbl.style.borderColor = '#f59e0b';
            lbl.style.background = '#fffbeb';
            lbl.style.color = '#b45309';
        } else {
            lbl.style.borderColor = '#cbd5e1';
            lbl.style.background = '#f8fafc';
            lbl.style.color = '#1e293b';
        }
    });

    if (titles.length > 0) {
        if (inpT) inpT.value = titles.join(', ');
        const descs = checked.map(c => c.dataset.desc || c.value);
        if (inpN && (!inpN.value || inpN.dataset.autofilled === '1')) {
            inpN.value = descs.join('\n');
            inpN.dataset.autofilled = '1';
        }
    } else {
        if (inpT && inpT.dataset.autofilled === '1') {
            inpT.value = '';
            inpT.dataset.autofilled = '0';
        }
        if (inpN && inpN.dataset.autofilled === '1') {
            inpN.value = '';
            inpN.dataset.autofilled = '0';
        }
    }
}

function fillQuickAsstAction(name, desc) {
    // Check the corresponding checkbox
    const chk = Array.from(document.querySelectorAll('.asst-action-chk')).find(c => c.value.toLowerCase() === name.toLowerCase());
    if (chk) {
        chk.checked = true;
    }
    const inpT = document.getElementById('inpAsstTitle');
    const inpN = document.getElementById('inpAsstNotes');
    if (inpT) {
        inpT.value = name;
        inpT.dataset.autofilled = '1';
    }
    if (inpN) {
        inpN.value = desc;
        inpN.dataset.autofilled = '1';
        inpN.focus();
    }
    syncAsstActionSelections();
}

function fillQuickAsstNote(title, text) {
    fillQuickAsstAction(title, text);
}
</script>
