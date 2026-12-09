<?php
/**
 * Shared Top Patient Selector & Filter Bar for Clinical Views:
 * - Admin Medical Records (/admin/medical-records)
 * - Dokter Acupuncture Records (/dokter)
 * - Fisioterapis Progress Records (/fisio)
 *
 * Expected vars: $clinicalBaseUrl, $patients, $queueAppointments, $search, $selectedPatientId, $selectedDate, $formattedDate
 * Optional vars: $clinicalMode ('dokter'|'fisio'), $selectedAppointmentId, $rmStatus, $directorySummary
 */
$clinicalMode = $clinicalMode ?? 'dokter';
$rmStatus = $rmStatus ?? 'all';
$selectedAppointmentId = (int) ($selectedAppointmentId ?? 0);
if ($clinicalMode === 'asisten') {
    $queueField = 'asst_recorded';
    $dirCountField = 'asst_count';
} elseif ($clinicalMode === 'fisio') {
    $queueField = 'physio_recorded';
    $dirCountField = 'physio_count';
} elseif ($clinicalMode === 'treatments') {
    $queueField = 'any_recorded';
    $dirCountField = 'any_count';
} else {
    $queueField = 'acup_recorded';
    $dirCountField = 'acup_count';
}

$qFilledCount = 0;
$qUnfilledCount = 0;
foreach ($queueAppointments as $qaItem) {
    if ($clinicalMode === 'treatments') {
        $isItemFilled = (((int) ($qaItem['acup_recorded'] ?? 0) > 0) || ((int) ($qaItem['physio_recorded'] ?? 0) > 0) || ((int) ($qaItem['asst_recorded'] ?? 0) > 0));
    } else {
        $isItemFilled = ((int) ($qaItem[$queueField] ?? 0) > 0);
    }
    if ($isItemFilled) {
        $qFilledCount++;
    } else {
        $qUnfilledCount++;
    }
}

$dirSummary = $directorySummary ?? [
    'total' => count($patients),
    'filled' => 0,
    'unfilled' => count($patients)
];

$buildUrl = function (array $overrides) use ($clinicalBaseUrl, $selectedDate, $selectedPatientId, $selectedAppointmentId, $search, $rmStatus): string {
    $params = [
        'date' => $selectedDate,
        'patient_id' => $selectedPatientId,
        'appointment_id' => $selectedAppointmentId,
        'rm_status' => $rmStatus,
    ];
    if ($search !== '') {
        $params['q'] = $search;
    }
    foreach ($overrides as $k => $v) {
        if ($v === null || $v === '') {
            unset($params[$k]);
        } else {
            $params[$k] = $v;
        }
    }
    return \App\Config\App::baseUrl($clinicalBaseUrl . '?' . http_build_query($params));
};

$selectedPatientDisplay = '';
$selectedPatientBadge = '';

$clinicalQueueJson = [];
if (!empty($queueAppointments)) {
    foreach ($queueAppointments as $qa) {
        if ($clinicalMode === 'treatments') {
            $isQueueFilled = (((int) ($qa['acup_recorded'] ?? 0) > 0) || ((int) ($qa['physio_recorded'] ?? 0) > 0) || ((int) ($qa['asst_recorded'] ?? 0) > 0));
            $statusMark = $isQueueFilled ? '✅ Ada Tindakan' : '⏳ Belum Tindakan';
        } else {
            $isQueueFilled = ((int) ($qa[$queueField] ?? 0) > 0);
            $statusMark = $isQueueFilled 
                ? ($clinicalMode === 'asisten' ? '✅ Ada Catatan' : '✅ Sudah RM') 
                : ($clinicalMode === 'asisten' ? '⏳ Belum Dicatat' : '⏳ Belum RM');
        }
        $isSel = ($selectedAppointmentId > 0 && (int) $qa['id'] === $selectedAppointmentId)
            || ($selectedAppointmentId <= 0 && (int) $qa['patient_id'] === (int) $selectedPatientId);
        $optUrl = $buildUrl([
            'patient_id' => (int) $qa['patient_id'],
            'appointment_id' => (int) $qa['id'],
            'date' => $selectedDate,
        ]);
        if ($isSel) {
            $selectedPatientDisplay = '[' . ($qa['queue_number'] ?: $qa['booking_code']) . '] ' . $qa['patient_name'] . ' (' . substr($qa['start_time'], 0, 5) . ' WIB)';
            $selectedPatientBadge = $statusMark;
        }
        $clinicalQueueJson[] = [
            'type' => 'queue',
            'patient_id' => (int) $qa['patient_id'],
            'appointment_id' => (int) $qa['id'],
            'queue_number' => $qa['queue_number'] ?: $qa['booking_code'],
            'name' => $qa['patient_name'],
            'time' => substr($qa['start_time'], 0, 5) . ' WIB',
            'is_filled' => $isQueueFilled,
            'status_mark' => $statusMark,
            'url' => $optUrl,
            'is_selected' => $isSel,
        ];
    }
}

$clinicalDirectoryJson = [];
foreach ($patients as $pItem) {
    if ($clinicalMode === 'treatments') {
        $pFilled = (((int) ($pItem['acup_count'] ?? 0) > 0) || ((int) ($pItem['physio_count'] ?? 0) > 0) || ((int) ($pItem['asst_count'] ?? 0) > 0));
        $pMark = $pFilled ? '✅ Ada Tindakan' : '⏳ Belum Ada Tindakan';
    } else {
        $pFilled = ((int) ($pItem[$dirCountField] ?? 0) > 0);
        $pMark = $pFilled 
            ? ($clinicalMode === 'asisten' ? '✅ Ada Catatan' : '✅ Ada RM') 
            : ($clinicalMode === 'asisten' ? '⏳ Belum Ada Catatan' : '⏳ Belum Ada RM');
    }
    $isSel = ((int) $pItem['id'] === (int) $selectedPatientId && $selectedAppointmentId <= 0);
    $optUrl = $buildUrl([
        'patient_id' => (int) $pItem['id'],
        'appointment_id' => 0,
    ]);
    if ($isSel && $selectedPatientDisplay === '') {
        $selectedPatientDisplay = $pItem['name'] . ' (' . ($pItem['phone'] ?? '-') . ')';
        $selectedPatientBadge = $pMark;
    }
    $clinicalDirectoryJson[] = [
        'type' => 'directory',
        'patient_id' => (int) $pItem['id'],
        'name' => $pItem['name'],
        'phone' => $pItem['phone'] ?? '',
        'nik' => $pItem['nik'] ?? '',
        'is_filled' => $pFilled,
        'status_mark' => $pMark,
        'url' => $optUrl,
        'is_selected' => $isSel,
    ];
}
?>

<!-- TOP CLINICAL FILTER & PATIENT SELECTOR CARD -->
<div class="card clinical-topbar-card" style="margin-bottom: 1.5rem; border-top: 4px solid #059669; box-shadow: 0 2px 8px rgba(0,0,0,0.06); overflow: visible !important; position: relative; z-index: 20;">
    <div class="card-body" style="padding: 1.25rem; overflow: visible !important;">
        <!-- Top Row: Form Filters (Dropdown Pasien, Search, Filter RM, Tanggal) -->
        <form action="<?= \App\Config\App::baseUrl($clinicalBaseUrl) ?>" method="GET" style="display: grid; grid-template-columns: 2.2fr 1.3fr 1fr 1fr auto; gap: 0.75rem; align-items: flex-end; flex-wrap: wrap;">
            <!-- 1. Live Searchable Combobox Pilih Pasien Langsung -->
            <div style="position: relative; z-index: 25;">
                <label class="form-label" style="font-weight: 800; font-size: 0.75rem; color: #475569; text-transform: uppercase; margin-bottom: 0.35rem; display: flex; align-items: center; justify-content: space-between;">
                    <span style="display: flex; align-items: center; gap: 0.35rem;">
                        👤 Pilih Pasien Langsung:
                    </span>
                    <?php if (!empty($selectedPatientBadge)): ?>
                        <span class="badge" style="font-size: 0.65rem; padding: 0.1rem 0.4rem; background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0;">
                            <?= $selectedPatientBadge ?>
                        </span>
                    <?php endif; ?>
                </label>
                
                <div class="clinical-patient-combobox" style="position: relative; width: 100%;">
                    <div style="position: relative; display: flex; align-items: center;">
                        <span style="position: absolute; left: 0.8rem; color: #94a3b8; font-size: 0.95rem; pointer-events: none; z-index: 2;">🔍</span>
                        <input type="text" 
                               id="clinicalPatientSearchInput" 
                               class="form-control" 
                               placeholder="Cari nama pasien, No. HP, atau NIK..." 
                               autocomplete="off"
                               style="padding-left: 2.35rem; padding-right: 2rem; font-weight: 700; font-size: 0.88rem; border: 1.5px solid #cbd5e1; border-radius: 8px; background-color: #ffffff; height: 38px;"
                               value="<?= htmlspecialchars($selectedPatientDisplay) ?>"
                               onfocus="this.select(); showClinicalSearchDropdown();" 
                               onclick="showClinicalSearchDropdown();"
                               oninput="filterClinicalPatients(this.value)"
                               onkeydown="handleClinicalSearchKeydown(event)">
                        <button type="button" 
                                id="btnClearClinicalSearch" 
                                onclick="clearClinicalSearch()" 
                                style="position: absolute; right: 0.55rem; background: #e2e8f0; border: none; border-radius: 50%; width: 20px; height: 20px; display: <?= !empty($selectedPatientDisplay) ? 'flex' : 'none' ?>; align-items: center; justify-content: center; font-size: 0.7rem; color: #475569; cursor: pointer; z-index: 2;" 
                                title="Hapus / Cari Pasien Lain">✕</button>
                    </div>

                    <!-- Dropdown List Hasil Pencarian Live -->
                    <div id="clinicalPatientDropdownList" 
                         class="clinical-patient-dropdown" 
                         style="display: none; position: absolute; top: calc(100% + 5px); left: 0; right: 0; min-width: 320px; background: white; border: 2px solid #059669; border-radius: 10px; max-height: 380px; overflow-y: auto; z-index: 9999; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.22), 0 10px 10px -5px rgba(0,0,0,0.08);">
                    </div>
                </div>
            </div>

            <!-- 2. Pencarian Cepat -->
            <div>
                <label class="form-label" style="font-weight: 800; font-size: 0.75rem; color: #475569; text-transform: uppercase; margin-bottom: 0.35rem;">
                    🔍 Cari Nama / No. HP / NIK:
                </label>
                <div style="display: flex; gap: 0.35rem;">
                    <input type="text" name="q" class="form-control" placeholder="Ketik kata kunci..." value="<?= htmlspecialchars($search) ?>" style="font-size: 0.85rem;">
                    <button type="submit" class="btn btn-secondary" style="padding: 0.45rem 0.75rem; font-size: 0.85rem;" title="Cari">
                        Cari
                    </button>
                </div>
            </div>

            <!-- 3. Filter Status Rekam Medis / Catatan -->
            <div>
                <label class="form-label" style="font-weight: 800; font-size: 0.75rem; color: #475569; text-transform: uppercase; margin-bottom: 0.35rem;">
                    <?= ($clinicalMode === 'asisten') ? 'Status Catatan:' : (($clinicalMode === 'treatments') ? 'Status Tindakan:' : 'Status RM:') ?>
                </label>
                <select name="rm_status" class="form-control" onchange="this.form.submit()" style="font-size: 0.85rem;">
                    <option value="all" <?= $rmStatus === 'all' ? 'selected' : '' ?>>Semua (<?= (int) ($dirSummary['total'] ?? 0) ?>)</option>
                    <option value="unfilled" <?= $rmStatus === 'unfilled' ? 'selected' : '' ?>><?= ($clinicalMode === 'asisten' || $clinicalMode === 'treatments') ? '⏳ Belum Tindakan' : '⏳ Belum RM' ?> (<?= (int) ($dirSummary['unfilled'] ?? $dirSummary['without_rm'] ?? 0) ?>)</option>
                    <option value="filled" <?= $rmStatus === 'filled' ? 'selected' : '' ?>><?= ($clinicalMode === 'asisten' || $clinicalMode === 'treatments') ? '✅ Ada Tindakan' : '✅ Sudah RM' ?> (<?= (int) ($dirSummary['filled'] ?? $dirSummary['with_rm'] ?? 0) ?>)</option>
                </select>
            </div>

            <!-- 4. Pilih Tanggal Antrean -->
            <div>
                <label class="form-label" style="font-weight: 800; font-size: 0.75rem; color: #475569; text-transform: uppercase; margin-bottom: 0.35rem;">
                    Tanggal Antrean:
                </label>
                <input type="date" name="date" class="form-control" value="<?= htmlspecialchars($selectedDate) ?>" onchange="this.form.submit()" style="font-size: 0.85rem;">
            </div>

            <!-- 5. Reset Filter Button (jika sedang memfilter) -->
            <?php if ($search !== '' || $rmStatus !== 'all' || $selectedDate !== date('Y-m-d')): ?>
                <div>
                    <a href="<?= \App\Config\App::baseUrl($clinicalBaseUrl . ($selectedPatientId > 0 ? '?patient_id=' . $selectedPatientId : '')) ?>" class="btn btn-outline" style="border: 1px solid #cbd5e1; padding: 0.45rem 0.75rem; font-size: 0.85rem;" title="Reset Filter">
                        🔄 Reset
                    </a>
                </div>
            <?php endif; ?>
        </form>

        <!-- Bottom Row: Quick Horizontal Patient Chips (Antrean Hari Ini) -->
        <div style="margin-top: 1rem; padding-top: 0.85rem; border-top: 1px solid #f1f5f9;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem; flex-wrap: wrap; gap: 0.5rem;">
                <div style="font-size: 0.8rem; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 0.4rem;">
                    <span>📋 Antrean Pasien Tanggal <?= htmlspecialchars($formattedDate) ?>:</span>
                    <span class="badge" style="background: #dcfce7; color: #166534; font-size: 0.68rem;"><?= ($clinicalMode === 'asisten' || $clinicalMode === 'treatments') ? '✅ Ada Tindakan' : '✅ Selesai RM' ?>: <?= $qFilledCount ?></span>
                    <span class="badge" style="background: #fef3c7; color: #92400e; font-size: 0.68rem;"><?= ($clinicalMode === 'asisten' || $clinicalMode === 'treatments') ? '⏳ Belum Tindakan' : '⏳ Belum Diisi RM' ?>: <?= $qUnfilledCount ?></span>
                </div>
                <div style="font-size: 0.75rem; color: #64748b;">
                    Klik salah satu kotak pasien di bawah untuk langsung membuka rekam medisnya:
                </div>
            </div>

            <?php if (empty($queueAppointments)): ?>
                <div style="background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 8px; padding: 0.75rem 1rem; font-size: 0.82rem; color: #64748b; text-align: center;">
                    Tidak ada jadwal antrean pasien aktif pada tanggal <strong><?= htmlspecialchars($formattedDate) ?></strong>. Silakan pilih pasien dari menu dropdown di atas.
                </div>
            <?php else: ?>
                <!-- Horizontally Scrollable Patient Chips -->
                <div class="clinical-chips-bar" style="display: flex; gap: 0.65rem; overflow-x: auto; padding: 0.25rem 0 0.5rem 0;">
                    <?php foreach ($queueAppointments as $qa):
                        if ($clinicalMode === 'treatments') {
                            $isQueueFilled = (((int) ($qa['acup_recorded'] ?? 0) > 0) || ((int) ($qa['physio_recorded'] ?? 0) > 0) || ((int) ($qa['asst_recorded'] ?? 0) > 0));
                        } else {
                            $isQueueFilled = ((int) ($qa[$queueField] ?? 0) > 0);
                        }
                        $isSel = ($selectedAppointmentId > 0 && (int) $qa['id'] === $selectedAppointmentId)
                            || ($selectedAppointmentId <= 0 && (int) $qa['patient_id'] === (int) $selectedPatientId);
                        $chipUrl = $buildUrl([
                            'patient_id' => (int) $qa['patient_id'],
                            'appointment_id' => (int) $qa['id'],
                            'date' => $selectedDate,
                        ]);
                    ?>
                        <a href="<?= $chipUrl ?>" 
                           class="clinical-patient-chip <?= $isSel ? 'active' : '' ?>"
                           style="display: flex; flex-direction: column; gap: 0.2rem; min-width: 175px; padding: 0.55rem 0.8rem; border-radius: 10px; border: 2px solid <?= $isSel ? '#059669' : ($isQueueFilled ? '#bbf7d0' : '#fde68a') ?>; background: <?= $isSel ? '#ecfdf5' : '#ffffff' ?>; text-decoration: none; color: inherit; transition: all 0.15s ease; flex-shrink: 0; box-shadow: 0 1px 3px rgba(0,0,0,0.04);">
                            <div style="display: flex; justify-content: space-between; align-items: center; gap: 0.35rem;">
                                <strong style="font-size: 0.9rem; color: #0f172a; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 110px;">
                                    <?= htmlspecialchars($qa['patient_name']) ?>
                                </strong>
                                <span class="badge" style="background: #0f172a; color: white; font-size: 0.68rem; font-weight: 800; padding: 0.15rem 0.35rem;">
                                    <?= htmlspecialchars($qa['queue_number'] ?: $qa['booking_code']) ?>
                                </span>
                            </div>
                            <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.72rem; color: #64748b; margin-top: 0.15rem;">
                                <span>⏰ <?= substr($qa['start_time'], 0, 5) ?> WIB</span>
                                <?php if ($isQueueFilled): ?>
                                    <span style="color: #059669; font-weight: 800;"><?= ($clinicalMode === 'asisten' || $clinicalMode === 'treatments') ? '✓ Ada Tindakan' : '✓ Sudah RM' ?></span>
                                <?php else: ?>
                                    <span style="color: #d97706; font-weight: 800;"><?= ($clinicalMode === 'asisten' || $clinicalMode === 'treatments') ? '⏳ Belum Tindakan' : '⏳ Belum RM' ?></span>
                                <?php endif; ?>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
.clinical-search-item {
    user-select: none !important;
    -webkit-user-select: none !important;
    -webkit-touch-callout: none !important;
    touch-action: manipulation !important;
    -webkit-tap-highlight-color: transparent !important;
}
.clinical-search-item * {
    pointer-events: none !important;
    user-select: none !important;
    -webkit-user-select: none !important;
    -webkit-touch-callout: none !important;
}
.clinical-search-item:hover {
    background: #f0fdf4 !important;
}
.clinical-patient-dropdown::-webkit-scrollbar {
    width: 6px;
}
.clinical-patient-dropdown::-webkit-scrollbar-track {
    background: #f8fafc;
}
.clinical-patient-dropdown::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 4px;
}
.clinical-patient-dropdown::-webkit-scrollbar-thumb:hover {
    background: #94a3b8;
}
.clinical-chips-bar::-webkit-scrollbar {
    height: 6px;
}
.clinical-chips-bar::-webkit-scrollbar-track {
    background: #f1f5f9;
    border-radius: 4px;
}
.clinical-chips-bar::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 4px;
}
.clinical-chips-bar::-webkit-scrollbar-thumb:hover {
    background: #94a3b8;
}
.clinical-patient-chip:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);
    border-color: #059669 !important;
}
@media (max-width: 900px) {
    form[action*="medical-records"], form[action*="dokter"], form[action*="fisio"], form[action*="asisten"] {
        grid-template-columns: 1fr 1fr !important;
    }
}
@media (max-width: 600px) {
    form[action*="medical-records"], form[action*="dokter"], form[action*="fisio"], form[action*="asisten"] {
        grid-template-columns: 1fr !important;
    }
}
</style>

<script>
(function() {
    const clinicalQueueData = <?= json_encode($clinicalQueueJson, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const clinicalDirectoryData = <?= json_encode($clinicalDirectoryJson, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const selectedDisplay = "<?= htmlspecialchars($selectedPatientDisplay, ENT_QUOTES, 'UTF-8') ?>";

    window.showClinicalSearchDropdown = function() {
        const list = document.getElementById('clinicalPatientDropdownList');
        if (!list) return;
        const inp = document.getElementById('clinicalPatientSearchInput');
        const q = inp ? inp.value.trim() : '';
        if (selectedDisplay && q.includes(selectedDisplay)) {
            filterClinicalPatients('');
        } else {
            filterClinicalPatients(q);
        }
    };

    window.filterClinicalPatients = function(query) {
        const list = document.getElementById('clinicalPatientDropdownList');
        if (!list) return;

        const q = (query || '').toLowerCase().trim();
        const rawQ = q.replace(/[^0-9]/g, '');

        // 1. Filter Queue Matches
        const queueMatches = clinicalQueueData.filter(qa => {
            if (q === '') return true;
            const nameMatch = (qa.name || '').toLowerCase().includes(q);
            const qNumMatch = (qa.queue_number || '').toLowerCase().includes(q);
            return nameMatch || qNumMatch;
        });

        // 2. Filter Directory Matches
        const dirMatches = clinicalDirectoryData.filter(p => {
            if (q === '') return true;
            const nameMatch = (p.name || '').toLowerCase().includes(q);
            const rawPhone = (p.phone || '').replace(/[^0-9]/g, '');
            const phoneMatch = rawQ !== '' && rawPhone.includes(rawQ);
            const nikMatch = p.nik ? p.nik.includes(q) : false;
            return nameMatch || phoneMatch || nikMatch;
        });

        if (queueMatches.length === 0 && dirMatches.length === 0) {
            list.innerHTML = `
                <div style="padding: 1.5rem 1rem; text-align: center; color: #64748b; font-size: 0.85rem;">
                    <div style="font-size: 1.5rem; margin-bottom: 0.35rem;">🔍</div>
                    <div>Tidak ada pasien dengan kata kunci "<b>${escapeClinicalHtml(query)}</b>"</div>
                </div>
            `;
        } else {
            let html = '';

            // Section 1: Antrean Hari Ini
            if (queueMatches.length > 0) {
                html += `
                    <div style="padding: 0.5rem 0.85rem; background: #f8fafc; border-bottom: 1px solid #e2e8f0; font-size: 0.74rem; font-weight: 800; color: #0284c7; text-transform: uppercase; letter-spacing: 0.04em; display: flex; align-items: center; justify-content: space-between;">
                        <span>📋 Antrean Hari Ini (${queueMatches.length})</span>
                        <span style="font-size: 0.68rem; color: #64748b; font-weight: normal; text-transform: none;">Klik untuk buka</span>
                    </div>
                `;
                queueMatches.forEach(qa => {
                    const isSel = qa.is_selected;
                    html += `
                        <div class="clinical-search-item" 
                             onclick="selectClinicalPatient('${qa.url}')" 
                             style="padding: 0.65rem 0.85rem; border-bottom: 1px solid #f1f5f9; cursor: pointer; display: flex; justify-content: space-between; align-items: center; background: ${isSel ? '#ecfdf5' : '#ffffff'}; transition: background 0.12s ease;">
                            <div style="display: flex; align-items: center; gap: 0.65rem; min-width: 0;">
                                <span class="badge" style="background: #0f172a; color: white; font-size: 0.72rem; font-weight: 800; padding: 0.2rem 0.45rem; flex-shrink: 0;">
                                    ${escapeClinicalHtml(qa.queue_number)}
                                </span>
                                <div style="min-width: 0;">
                                    <div style="font-weight: 800; color: #0f172a; font-size: 0.92rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                        ${escapeClinicalHtml(qa.name)}
                                    </div>
                                    <div style="font-size: 0.75rem; color: #64748b; margin-top: 0.1rem;">
                                        ⏰ ${escapeClinicalHtml(qa.time)}
                                    </div>
                                </div>
                            </div>
                            <div style="text-align: right; flex-shrink: 0; margin-left: 0.5rem;">
                                <span class="badge" style="font-size: 0.7rem; font-weight: 800; padding: 0.2rem 0.45rem; background: ${qa.is_filled ? '#dcfce7' : '#fef3c7'}; color: ${qa.is_filled ? '#166534' : '#92400e'}; border: 1px solid ${qa.is_filled ? '#bbf7d0' : '#fde68a'};">
                                    ${escapeClinicalHtml(qa.status_mark)}
                                </span>
                            </div>
                        </div>
                    `;
                });
            }

            // Section 2: Direktori Seluruh Pasien
            if (dirMatches.length > 0) {
                html += `
                    <div style="padding: 0.5rem 0.85rem; background: #f8fafc; border-bottom: 1px solid #e2e8f0; font-size: 0.74rem; font-weight: 800; color: #166534; text-transform: uppercase; letter-spacing: 0.04em; display: flex; align-items: center; justify-content: space-between;">
                        <span>👥 Direktori Seluruh Pasien (${dirMatches.length})</span>
                        <span style="font-size: 0.68rem; color: #64748b; font-weight: normal; text-transform: none;">Database klinik</span>
                    </div>
                `;
                dirMatches.forEach(p => {
                    const initial = (p.name || 'P').charAt(0).toUpperCase();
                    const isSel = p.is_selected;
                    html += `
                        <div class="clinical-search-item" 
                             onclick="selectClinicalPatient('${p.url}')" 
                             style="padding: 0.65rem 0.85rem; border-bottom: 1px solid #f1f5f9; cursor: pointer; display: flex; justify-content: space-between; align-items: center; background: ${isSel ? '#ecfdf5' : '#ffffff'}; transition: background 0.12s ease;">
                            <div style="display: flex; align-items: center; gap: 0.65rem; min-width: 0;">
                                <div style="width: 2rem; height: 2rem; border-radius: 50%; background: #059669; color: white; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 0.85rem; flex-shrink: 0;">
                                    ${escapeClinicalHtml(initial)}
                                </div>
                                <div style="min-width: 0;">
                                    <div style="font-weight: 800; color: #0f172a; font-size: 0.92rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                        ${escapeClinicalHtml(p.name)}
                                    </div>
                                    <div style="font-size: 0.75rem; color: #64748b; margin-top: 0.1rem; pointer-events: none;">
                                        <span style="pointer-events: none;" x-ms-format-detection="none">📱 ${escapeClinicalHtml(p.phone || '-')}</span> ${p.nik ? `<span style="pointer-events: none;">&bull; NIK: ${escapeClinicalHtml(p.nik)}</span>` : ''}
                                    </div>
                                </div>
                            </div>
                            <div style="text-align: right; flex-shrink: 0; margin-left: 0.5rem;">
                                <span class="badge" style="font-size: 0.7rem; font-weight: 800; padding: 0.2rem 0.45rem; background: ${p.is_filled ? '#dcfce7' : '#f8fafc'}; color: ${p.is_filled ? '#166534' : '#64748b'}; border: 1px solid ${p.is_filled ? '#bbf7d0' : '#e2e8f0'};">
                                    ${escapeClinicalHtml(p.status_mark)}
                                </span>
                            </div>
                        </div>
                    `;
                });
            }

            list.innerHTML = html;
        }

        list.style.display = 'block';
    };

    window.selectClinicalPatient = function(url) {
        if (url) {
            window.location.href = url;
        }
    };

    window.clearClinicalSearch = function() {
        const inp = document.getElementById('clinicalPatientSearchInput');
        if (inp) {
            inp.value = '';
            inp.focus();
        }
        const clearBtn = document.getElementById('btnClearClinicalSearch');
        if (clearBtn) clearBtn.style.display = 'none';
        filterClinicalPatients('');
    };

    window.handleClinicalSearchKeydown = function(e) {
        if (e.key === 'Escape') {
            const list = document.getElementById('clinicalPatientDropdownList');
            if (list) list.style.display = 'none';
        } else if (e.key === 'Enter') {
            e.preventDefault();
            e.stopPropagation();
            const list = document.getElementById('clinicalPatientDropdownList');
            const firstItem = list ? list.querySelector('.clinical-search-item') : null;
            if (firstItem) {
                firstItem.click();
            }
        }
    };

    function escapeClinicalHtml(text) {
        if (!text) return '';
        return text.toString()
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }

    // Click outside combobox to close dropdown
    document.addEventListener('click', function(e) {
        const combobox = document.querySelector('.clinical-patient-combobox');
        if (combobox && !combobox.contains(e.target)) {
            const list = document.getElementById('clinicalPatientDropdownList');
            if (list) list.style.display = 'none';
        }
    });

    // Close search dropdown on scroll to avoid any floating overlay over header
    window.addEventListener('scroll', function() {
        const list = document.getElementById('clinicalPatientDropdownList');
        if (list && list.style.display !== 'none') {
            list.style.display = 'none';
        }
    }, { passive: true });
})();
</script>

