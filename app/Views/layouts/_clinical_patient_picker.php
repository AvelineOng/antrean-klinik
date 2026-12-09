<?php
/**
 * Shared Left Patient Selector Panel for Dokter (/dokter) & Fisioterapis (/fisio).
 * Expected vars: $clinicalBaseUrl, $patients, $queueAppointments, $search, $selectedPatientId, $selectedDate, $formattedDate
 * Optional vars: $clinicalMode ('dokter'|'fisio'), $selectedAppointmentId, $rmStatus, $directorySummary
 */
$clinicalMode = $clinicalMode ?? 'dokter';
$rmStatus = $rmStatus ?? 'all';
$selectedAppointmentId = (int) ($selectedAppointmentId ?? 0);
$queueField = ($clinicalMode === 'fisio') ? 'physio_recorded' : 'acup_recorded';
$dirCountField = ($clinicalMode === 'fisio') ? 'physio_count' : 'acup_count';

$qFilledCount = 0;
$qUnfilledCount = 0;
foreach ($queueAppointments as $qaItem) {
    if ((int) ($qaItem[$queueField] ?? 0) > 0) {
        $qFilledCount++;
    } else {
        $qUnfilledCount++;
    }
}

$dirSummary = $directorySummary ?? ['total' => count($patients), 'filled' => 0, 'unfilled' => count($patients)];
if (!isset($directorySummary)) {
    $dirFilledTmp = 0;
    foreach ($patients as $pItem) {
        if ((int) ($pItem[$dirCountField] ?? 0) > 0) $dirFilledTmp++;
    }
    $dirSummary = [
        'total' => count($patients),
        'filled' => $dirFilledTmp,
        'unfilled' => max(0, count($patients) - $dirFilledTmp),
    ];
}

$buildDirUrl = function (string $statusFilter) use ($clinicalBaseUrl, $selectedDate, $selectedPatientId, $search): string {
    $q = ['date' => $selectedDate, 'rm_status' => $statusFilter];
    if ($selectedPatientId > 0) $q['patient_id'] = $selectedPatientId;
    if ($search !== '') $q['q'] = $search;
    return \App\Config\App::baseUrl($clinicalBaseUrl . '?' . http_build_query($q));
};
?>
<div style="display: flex; flex-direction: column; gap: 1.25rem;">
    <!-- Today's Queue Quick Pick -->
    <div class="card">
        <div class="card-header" style="background: #f0fdf4; flex-wrap: wrap; gap: 0.4rem;">
            <h3 style="font-size: 0.98rem; font-weight: 800; color: #065f46;">📋 Antrean Hari Ini</h3>
            <div style="display: flex; gap: 0.3rem; align-items: center; flex-wrap: wrap;">
                <span class="badge" style="background: #dcfce7; color: #166534; font-size: 0.68rem;">✅ Sudah: <?= $qFilledCount ?></span>
                <span class="badge" style="background: #fef3c7; color: #92400e; font-size: 0.68rem;">⏳ Belum: <?= $qUnfilledCount ?></span>
            </div>
        </div>
        <div class="card-body" style="padding: 0.85rem;">
            <div style="font-size: 0.76rem; color: #64748b; margin-bottom: 0.6rem;">
                <?= htmlspecialchars($formattedDate) ?>
            </div>
            <?php if (empty($queueAppointments)): ?>
                <div style="font-size: 0.82rem; color: #64748b; background: #f8fafc; padding: 0.75rem; border-radius: 8px; text-align: center;">
                    Belum ada antrean aktif pada tanggal ini. Pilih pasien dari direktori di bawah.
                </div>
            <?php else: ?>
                <div style="display: flex; flex-direction: column; gap: 0.45rem; max-height: 250px; overflow-y: auto;">
                    <?php foreach ($queueAppointments as $qa):
                        $isSel = $selectedAppointmentId > 0
                            ? ((int) $qa['id'] === $selectedAppointmentId)
                            : ((int) $qa['patient_id'] === (int) $selectedPatientId);
                        $isQueueFilled = ((int) ($qa[$queueField] ?? 0) > 0);
                        $href = \App\Config\App::baseUrl($clinicalBaseUrl . '?' . http_build_query([
                            'patient_id' => (int) $qa['patient_id'],
                            'appointment_id' => (int) $qa['id'],
                            'date' => $selectedDate,
                            'rm_status' => $rmStatus,
                        ]));
                    ?>
                        <a href="<?= $href ?>" class="clinical-patient-item <?= $isSel ? 'active' : '' ?>" style="border-left: 4px solid <?= $isQueueFilled ? '#10b981' : '#f59e0b' ?>;">
                            <div style="display: flex; justify-content: space-between; align-items: center; gap: 0.4rem;">
                                <strong style="font-size: 0.88rem;"><?= htmlspecialchars($qa['patient_name']) ?></strong>
                                <span class="badge badge-online" style="font-size: 0.68rem;">
                                    <?= htmlspecialchars($qa['queue_number'] ?: $qa['booking_code']) ?>
                                </span>
                            </div>
                            <div style="display: flex; justify-content: space-between; align-items: center; gap: 0.35rem; margin-top: 0.28rem; flex-wrap: wrap;">
                                <span style="font-size: 0.73rem; color: #64748b;">
                                    ⏰ <?= substr($qa['start_time'], 0, 5) ?> WIB • <?= strtoupper($qa['appointment_status']) ?>
                                </span>
                                <?php if ($isQueueFilled): ?>
                                    <span class="badge" style="background: #dcfce7; color: #166534; font-size: 0.65rem; font-weight: 800;">
                                        ✅ Sudah Diisi RM
                                    </span>
                                <?php else: ?>
                                    <span class="badge" style="background: #fef3c7; color: #92400e; font-size: 0.65rem; font-weight: 800;">
                                        ⏳ Belum Diisi RM
                                    </span>
                                <?php endif; ?>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- All Patients Directory & Search -->
    <div class="card">
        <div class="card-header" style="flex-wrap: wrap; gap: 0.4rem;">
            <h3 style="font-size: 0.98rem; font-weight: 800; color: #0f172a;">👥 Direktori Pasien</h3>
            <div style="display: flex; gap: 0.3rem; align-items: center; flex-wrap: wrap;">
                <span class="badge" style="background: #dcfce7; color: #166534; font-size: 0.68rem;">✅ <?= (int) $dirSummary['filled'] ?></span>
                <span class="badge" style="background: #fee2e2; color: #991b1b; font-size: 0.68rem;">⏳ <?= (int) $dirSummary['unfilled'] ?></span>
            </div>
        </div>
        <div class="card-body" style="padding: 0.9rem;">
            <form method="GET" action="<?= \App\Config\App::baseUrl($clinicalBaseUrl) ?>" style="display: flex; gap: 0.4rem; margin-bottom: 0.6rem;">
                <input type="hidden" name="date" value="<?= htmlspecialchars($selectedDate) ?>">
                <input type="hidden" name="rm_status" value="<?= htmlspecialchars($rmStatus) ?>">
                <?php if ($selectedPatientId > 0): ?>
                    <input type="hidden" name="patient_id" value="<?= (int) $selectedPatientId ?>">
                <?php endif; ?>
                <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" class="form-control" placeholder="Cari nama / HP / NIK..." style="font-size: 0.84rem; padding: 0.45rem 0.7rem;">
                <button type="submit" class="btn btn-sm btn-primary">Cari</button>
            </form>

            <!-- Filled vs Unfilled Filter Pills -->
            <div style="display: flex; gap: 0.35rem; margin-bottom: 0.75rem; flex-wrap: wrap;">
                <a href="<?= $buildDirUrl('all') ?>" class="btn btn-sm <?= $rmStatus === 'all' ? 'btn-primary' : 'btn-secondary' ?>" style="font-size: 0.72rem; padding: 0.25rem 0.6rem;">
                    Semua (<?= (int) $dirSummary['total'] ?>)
                </a>
                <a href="<?= $buildDirUrl('unfilled') ?>" class="btn btn-sm <?= $rmStatus === 'unfilled' ? 'btn-primary' : 'btn-secondary' ?>" style="font-size: 0.72rem; padding: 0.25rem 0.6rem;">
                    ⏳ Belum Diisi (<?= (int) $dirSummary['unfilled'] ?>)
                </a>
                <a href="<?= $buildDirUrl('filled') ?>" class="btn btn-sm <?= $rmStatus === 'filled' ? 'btn-primary' : 'btn-secondary' ?>" style="font-size: 0.72rem; padding: 0.25rem 0.6rem;">
                    ✅ Sudah Diisi (<?= (int) $dirSummary['filled'] ?>)
                </a>
            </div>

            <div class="clinical-patient-scroll">
                <?php if (empty($patients)): ?>
                    <div style="text-align: center; padding: 1.5rem; color: #64748b; font-size: 0.85rem;">
                        Pasien tidak ditemukan untuk filter ini.
                    </div>
                <?php else: ?>
                    <?php foreach ($patients as $p):
                        $isSel = ((int) $p['id'] === (int) $selectedPatientId);
                        $hasRecord = ((int) ($p[$dirCountField] ?? 0) > 0);
                        $href = \App\Config\App::baseUrl($clinicalBaseUrl . '?' . http_build_query(array_filter([
                            'patient_id' => (int) $p['id'],
                            'date' => $selectedDate,
                            'rm_status' => $rmStatus,
                            'q' => $search !== '' ? $search : null,
                        ], fn($v) => $v !== null)));
                    ?>
                        <a href="<?= $href ?>" class="clinical-patient-item <?= $isSel ? 'active' : '' ?>" style="border-left: 4px solid <?= $hasRecord ? '#10b981' : '#f59e0b' ?>;">
                            <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 0.35rem;">
                                <div style="font-weight: 800; font-size: 0.9rem;"><?= htmlspecialchars($p['name']) ?></div>
                                <?php if ($hasRecord): ?>
                                    <span class="badge" style="background: #dcfce7; color: #166534; font-size: 0.64rem; font-weight: 800; white-space: nowrap;">
                                        ✅ Sudah Diisi (<?= (int) $p[$dirCountField] ?>)
                                    </span>
                                <?php else: ?>
                                    <span class="badge" style="background: #fee2e2; color: #991b1b; font-size: 0.64rem; font-weight: 800; white-space: nowrap;">
                                        ⏳ Belum Diisi
                                    </span>
                                <?php endif; ?>
                            </div>
                            <div style="font-size: 0.75rem; color: #64748b; margin-top: 0.15rem;">
                                📞 <?= htmlspecialchars((string)(($p['phone'] ?? '') ?: ($p['nik'] ?? 'Tanpa No. HP'))) ?> • <?= ($p['gender'] ?? 'L') === 'P' ? 'Perempuan' : 'Laki-laki' ?>
                            </div>
                            <div style="display: flex; gap: 0.4rem; margin-top: 0.35rem; flex-wrap: wrap;">
                                <span class="badge badge-available" style="font-size: 0.66rem;">🩺 Akupunktur: <?= (int) $p['acup_count'] ?></span>
                                <span class="badge badge-online" style="font-size: 0.66rem;">🦴 Fisio: <?= (int) $p['physio_count'] ?></span>
                            </div>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

