<?php
/**
 * Shared Timetable Matrix Component (Tabel Matriks Pasien: Hari x Jam)
 * Used by Admin (/admin/timetable) and Receptionist (/receptionist/timetable)
 */
$user = \App\Services\AuthService::user() ?? [];
$userRole = $user['role'] ?? 'receptionist';
$prefix = $rolePrefix ?? (($userRole === 'admin') ? '/admin' : '/receptionist');
?>

<div style="margin-top: 0.5rem;">

    <!-- Top Navigation & View Switcher -->
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.25rem;">
        <div>
            <div style="display: flex; align-items: center; gap: 0.65rem;">
                <span style="font-size: 1.85rem;">🗓️</span>
                <h1 style="font-size: 1.55rem; font-weight: 800; color: #0f172a; margin: 0;">
                    Jadwal Matriks Pasien (Tabel Hari × Jam)
                </h1>
            </div>
            <p style="font-size: 0.88rem; color: #64748b; margin-top: 0.25rem;">
                Lihat kapasitas per jam dalam 1 minggu dan klik tombol <strong>+ Add Pasien</strong> di jam manapun untuk pendaftaran cepat on-the-spot.
            </p>
        </div>

        <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
            <?php if ($userRole === 'admin'): ?>
                <a href="<?= \App\Config\App::baseUrl('/admin') ?>" class="btn btn-outline" style="font-weight: 700; font-size: 0.85rem; padding: 0.5rem 0.9rem;">
                    📅 Kalender Harian
                </a>
                <a href="<?= \App\Config\App::baseUrl('/admin/timetable') ?>" class="btn btn-primary" style="font-weight: 700; font-size: 0.85rem; padding: 0.5rem 0.9rem;">
                    🗓️ Jadwal Matriks
                </a>
                <a href="<?= \App\Config\App::baseUrl('/admin/cashier') ?>" class="btn btn-outline" style="font-weight: 700; font-size: 0.85rem; padding: 0.5rem 0.9rem;">
                    🧾 Meja Kasir
                </a>
            <?php else: ?>
                <a href="<?= \App\Config\App::baseUrl('/receptionist') ?>" class="btn btn-outline" style="font-weight: 700; font-size: 0.85rem; padding: 0.5rem 0.9rem;">
                    📊 Antrean Hari Ini
                </a>
                <a href="<?= \App\Config\App::baseUrl('/receptionist/walkin') ?>" class="btn btn-outline" style="font-weight: 700; font-size: 0.85rem; padding: 0.5rem 0.9rem;">
                    🪑 Meja Walk-in
                </a>
                <a href="<?= \App\Config\App::baseUrl('/receptionist/timetable') ?>" class="btn btn-primary" style="font-weight: 700; font-size: 0.85rem; padding: 0.5rem 0.9rem;">
                    🗓️ Jadwal Matriks
                </a>
                <a href="<?= \App\Config\App::baseUrl('/receptionist/cashier') ?>" class="btn btn-outline" style="font-weight: 700; font-size: 0.85rem; padding: 0.5rem 0.9rem;">
                    🧾 Meja Kasir
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Week Navigation Bar -->
    <div style="background: #ffffff; border: 1.5px solid #e2e8f0; border-radius: 12px; padding: 0.85rem 1.25rem; margin-bottom: 1.25rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
        <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
            <div style="display: flex; align-items: center; gap: 0.35rem;">
                <a href="<?= \App\Config\App::baseUrl($prefix . '/timetable?week_start=' . urlencode($prev_week)) ?>" class="btn btn-secondary btn-sm" style="font-weight: 700;" title="Minggu Sebelumnya">
                    ◀ Sebelumnya
                </a>
                <a href="<?= \App\Config\App::baseUrl($prefix . '/timetable?week_start=' . urlencode($current_week)) ?>" class="btn btn-secondary btn-sm" style="font-weight: 700;" title="Minggu Ini">
                    📅 Minggu Ini
                </a>
                <a href="<?= \App\Config\App::baseUrl($prefix . '/timetable?week_start=' . urlencode($next_week)) ?>" class="btn btn-secondary btn-sm" style="font-weight: 700;" title="Minggu Berikutnya">
                    Berikutnya ▶
                </a>
            </div>

            <div style="display: flex; align-items: center; gap: 0.5rem;">
                <span style="font-size: 0.85rem; color: #64748b; font-weight: 600;">Pilih Tanggal:</span>
                <input type="date" value="<?= htmlspecialchars($monday) ?>" class="form-control" style="height: 36px; padding: 0.25rem 0.5rem; font-size: 0.85rem; font-weight: 700; width: 150px;" onchange="window.location.href='<?= \App\Config\App::baseUrl($prefix . '/timetable?week_start=') ?>' + encodeURIComponent(this.value)">
            </div>
        </div>

        <div style="display: flex; align-items: center; gap: 1rem;">
            <div style="text-align: right;">
                <div style="font-size: 0.72rem; font-weight: 700; color: #64748b; text-transform: uppercase;">Rentang Periode</div>
                <div style="font-size: 1.05rem; font-weight: 800; color: #0f172a;">
                    <?= htmlspecialchars($week_label) ?>
                </div>
            </div>
            <div style="background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 8px; padding: 0.4rem 0.75rem; text-align: center;">
                <div style="font-size: 0.7rem; font-weight: 700; color: #047857; text-transform: uppercase;">Total Booking</div>
                <div style="font-size: 1.15rem; font-weight: 900; color: #065f46;">
                    <?= $total_week_appointments ?> Pasien
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Info Badge Legend -->
    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem; margin-bottom: 0.75rem; font-size: 0.82rem; color: #475569;">
        <div style="display: flex; align-items: center; gap: 1rem; flex-wrap: wrap;">
            <span style="display: inline-flex; align-items: center; gap: 0.35rem;">
                <span style="display: inline-block; width: 12px; height: 12px; border-radius: 3px; background: #0284c7;"></span>
                <span>Antrean Online (A-xx)</span>
            </span>
            <span style="display: inline-flex; align-items: center; gap: 0.35rem;">
                <span style="display: inline-block; width: 12px; height: 12px; border-radius: 3px; background: #059669;"></span>
                <span>Antrean Walk-in (W-xx)</span>
            </span>
            <span style="display: inline-flex; align-items: center; gap: 0.35rem;">
                <span style="display: inline-block; width: 12px; height: 12px; border-radius: 3px; background: #e2e8f0; border: 1px solid #cbd5e1;"></span>
                <span>Bed Pasien (1 Bed 1 Pasien)</span>
            </span>
        </div>
        <div>
            <span style="color: #64748b;">Kapasitas Maksimal per Slot: <strong>8 Bed Pasien</strong></span>
        </div>
    </div>

    <style>
        .timetable-scroll-wrapper {
            overflow-x: auto;
            background: #ffffff;
            border: 1.5px solid #e2e8f0;
            border-radius: 12px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            margin-bottom: 2rem;
            -webkit-overflow-scrolling: touch;
        }
        .timetable-grid-table {
            width: 100%;
            min-width: 1180px;
            border-collapse: separate;
            border-spacing: 0;
        }
        .timetable-grid-table th {
            position: sticky;
            top: 0;
            z-index: 20;
            background: #f8fafc;
            border-bottom: 2px solid #cbd5e1;
            border-right: 1px solid #e2e8f0;
            padding: 0.75rem 0.65rem;
            text-align: center;
        }
        .timetable-grid-table th.time-header-col {
            width: 110px;
            min-width: 110px;
            background: #0f172a;
            color: #ffffff;
            font-weight: 800;
            font-size: 0.85rem;
            border-right: 2px solid #334155;
        }
        .timetable-grid-table th.day-header-col {
            width: calc((100% - 110px) / 7);
            min-width: 155px;
        }
        .timetable-grid-table th.day-header-today {
            background: #ecfdf5 !important;
            border-bottom: 2px solid #059669 !important;
        }
        .timetable-grid-table td {
            border-bottom: 1px solid #e2e8f0;
            border-right: 1px solid #e2e8f0;
            vertical-align: top;
            padding: 0.5rem;
            background: #ffffff;
            transition: background 0.15s ease;
        }
        .timetable-grid-table tr:hover td {
            background: #fafafa;
        }
        .timetable-grid-table td.time-cell-col {
            background: #f8fafc !important;
            font-weight: 800;
            font-size: 0.85rem;
            color: #1e293b;
            text-align: center;
            border-right: 2px solid #cbd5e1;
            vertical-align: middle;
        }
        .timetable-grid-table td.cell-today {
            background: #f0fdf4 !important;
        }
        .timetable-grid-table td.cell-break {
            background: #fffbeb !important;
            vertical-align: middle;
            text-align: center;
        }
        .timetable-grid-table td.cell-past {
            background: #f8fafc;
            opacity: 0.9;
        }
        .tt-cell-box {
            display: flex;
            flex-direction: column;
            gap: 0.45rem;
            min-height: 95px;
            height: 100%;
        }
        .tt-cell-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.25rem;
            padding-bottom: 0.35rem;
            border-bottom: 1px dashed #e2e8f0;
        }
        .btn-add-patient-quick {
            background: #059669;
            color: #ffffff;
            border: none;
            border-radius: 6px;
            padding: 3px 8px;
            font-size: 0.73rem;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            transition: all 0.15s ease;
            box-shadow: 0 1px 2px rgba(5,150,105,0.25);
        }
        .btn-add-patient-quick:hover {
            background: #047857;
            transform: translateY(-1px);
        }
        .btn-add-patient-quick:disabled {
            background: #94a3b8;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }
        .tt-patient-chip {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            padding: 0.35rem 0.5rem;
            box-shadow: 0 1px 2px rgba(0,0,0,0.04);
            font-size: 0.78rem;
            line-height: 1.3;
            transition: all 0.15s ease;
        }
        .tt-patient-chip:hover {
            border-color: #059669;
            box-shadow: 0 2px 5px rgba(0,0,0,0.08);
        }
        .tt-patient-chip.source-online {
            border-left: 3.5px solid #0284c7;
        }
        .tt-patient-chip.source-walkin {
            border-left: 3.5px solid #059669;
        }
        .tt-patient-chip.status-completed {
            opacity: 0.75;
            background: #f8fafc;
        }
    </style>

    <!-- Matrix Grid Table -->
    <div class="timetable-scroll-wrapper">
        <table class="timetable-grid-table">
            <thead>
                <tr>
                    <th class="time-header-col">
                        <div>⏰ JAM</div>
                        <div style="font-size: 0.7rem; font-weight: 400; opacity: 0.85;">Pelayanan</div>
                    </th>
                    <?php foreach ($days as $day): ?>
                        <?php
                            $dayActive = $day['is_active'] ?? true;
                            $dayHoursText = $dayActive
                                ? (($day['open_time'] ?? '08:00') . ' - ' . ($day['close_time'] ?? '17:00'))
                                : 'Libur';
                        ?>
                        <th class="day-header-col <?= $day['is_today'] ? 'day-header-today' : '' ?>">
                            <div style="display: flex; align-items: center; justify-content: center; gap: 0.35rem;">
                                <span style="font-size: 0.95rem; font-weight: 800; color: <?= $day['is_today'] ? '#047857' : '#0f172a' ?>;">
                                    <?= htmlspecialchars($day['day_name']) ?>
                                </span>
                                <?php if ($day['is_today']): ?>
                                    <span class="badge" style="background: #059669; color: white; font-size: 0.65rem; padding: 1px 5px;">HARI INI</span>
                                <?php endif; ?>
                            </div>
                            <div style="font-size: 0.78rem; font-weight: 600; color: <?= $day['is_today'] ? '#059669' : '#64748b' ?>; margin-top: 2px;">
                                <?= htmlspecialchars($day['display_date']) ?>
                            </div>
                            <div style="margin-top: 3px;">
                                <span style="font-size: 0.66rem; font-weight: 700; padding: 1px 6px; border-radius: 999px; background: <?= $dayActive ? '#ecfdf5' : '#fef2f2' ?>; color: <?= $dayActive ? '#047857' : '#dc2626' ?>; border: 1px solid <?= $dayActive ? '#a7f3d0' : '#fecaca' ?>;">
                                    <?= $dayActive ? '🕒 ' : '🔒 ' ?><?= htmlspecialchars($dayHoursText) ?>
                                </span>
                            </div>
                        </th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($time_slots as $slot): ?>
                    <?php $slotKey = $slot['start_time']; ?>
                    <tr>
                        <!-- Left Row Header: Time -->
                        <td class="time-cell-col">
                            <div style="font-size: 0.95rem; font-weight: 800; color: #0f172a;">
                                <?= htmlspecialchars($slot['start_time']) ?>
                            </div>
                            <div style="font-size: 0.72rem; color: #64748b; font-weight: 600;">
                                s/d <?= htmlspecialchars($slot['end_time']) ?>
                            </div>
                        </td>

                        <!-- 7 Day Columns -->
                        <?php foreach ($days as $day): ?>
                            <?php
                                $dKey = $day['date'];
                                $cell = $grid[$slotKey][$dKey] ?? null;
                                $isBreak = $cell['is_break'] ?? $slot['is_break'];
                                $isClosedDay = $cell['is_closed_day'] ?? false;
                                $isOutsideHours = $cell['is_outside_hours'] ?? false;
                                $isToday = $day['is_today'];
                                $isPast = $cell['is_past'] ?? false;
                                $appts = $cell['appointments'] ?? [];
                                $bookedCount = count($appts);
                                $isFull = $bookedCount >= 8;
                                $canAdd = !$isBreak && !$isClosedDay && !$isOutsideHours && !$isPast && !$isFull;

                                $tdClass = '';
                                if ($isBreak) $tdClass = 'cell-break';
                                elseif ($isClosedDay || $isOutsideHours) $tdClass = 'cell-past';
                                elseif ($isToday) $tdClass = 'cell-today';
                                elseif ($isPast) $tdClass = 'cell-past';
                            ?>
                            <td class="<?= $tdClass ?>">
                                <?php if ($isClosedDay && empty($appts)): ?>
                                    <div style="padding: 1.5rem 0.5rem; text-align: center; color: #ef4444; font-size: 0.78rem; font-weight: 700;">
                                        🔒 Libur / Tutup
                                    </div>
                                <?php elseif ($isOutsideHours && empty($appts)): ?>
                                    <div style="padding: 1.5rem 0.5rem; text-align: center; color: #94a3b8; font-size: 0.74rem; font-weight: 600;">
                                        — Di Luar Jam Praktik
                                    </div>
                                <?php elseif ($isBreak && empty($appts)): ?>
                                    <div style="padding: 1.5rem 0.5rem; text-align: center; color: #b45309; font-size: 0.82rem; font-weight: 700;">
                                        ☕ Jam Istirahat Terapis
                                    </div>
                                <?php else: ?>
                                    <div class="tt-cell-box">
                                        <!-- Cell Top Bar: Counter & Quick Add Button -->
                                        <div class="tt-cell-header">
                                            <span style="font-size: 0.75rem; font-weight: 800; color: <?= $isFull ? '#dc2626' : ($bookedCount > 0 ? '#047857' : '#64748b') ?>;">
                                                👥 <?= $bookedCount ?>/8 Bed
                                            </span>

                                            <?php if ($canAdd): ?>
                                                <button type="button" 
                                                        class="btn-add-patient-quick" 
                                                        onclick="openQuickTimetableModal('<?= $dKey ?>', '<?= $day['day_name'] ?>, <?= $day['display_date'] ?>', '<?= $slot['start_time'] ?>', '<?= $slot['end_time'] ?>')"
                                                        title="Tambah / Daftarkan Pasien di Jam Ini">
                                                    ➕ Add Pasien
                                                </button>
                                            <?php elseif ($isClosedDay || $isOutsideHours): ?>
                                                <span style="font-size: 0.68rem; color: #ef4444; font-weight: 600;">Tutup</span>
                                            <?php elseif ($isPast): ?>
                                                <span style="font-size: 0.68rem; color: #94a3b8; font-weight: 600;">Waktu Lewat</span>
                                            <?php elseif ($isFull): ?>
                                                <span class="badge" style="background: #fee2e2; color: #991b1b; font-size: 0.68rem;">PENUH (8/8)</span>
                                            <?php endif; ?>
                                        </div>

                                        <!-- Patient Cards List -->
                                        <div style="display: flex; flex-direction: column; gap: 0.4rem;">
                                            <?php if (empty($appts)): ?>
                                                <div style="padding: 0.75rem 0.25rem; text-align: center; font-size: 0.75rem; color: #cbd5e1; font-style: italic;">
                                                    Belum ada pasien
                                                </div>
                                            <?php else: ?>
                                                <?php foreach ($appts as $a): ?>
                                                    <?php
                                                        $sourceClass = ($a['registration_source'] === 'walk_in') ? 'source-walkin' : 'source-online';
                                                        $isDone = ($a['appointment_status'] === 'completed');
                                                        $rawComplaint = trim($a['complaint'] ?? '');
                                                        $isPlaceholder = (
                                                            stripos($rawComplaint, 'Pendaftaran melalui') !== false ||
                                                            stripos($rawComplaint, 'Pendaftaran Pasien') !== false ||
                                                            stripos($rawComplaint, 'Pendaftaran Cepat') !== false
                                                        );
                                                        $realComplaint = $isPlaceholder ? '' : $rawComplaint;
                                                        $hasRealComplaint = ($realComplaint !== '');
                                                    ?>
                                                    <div class="tt-patient-chip <?= $sourceClass ?> <?= $isDone ? 'status-completed' : '' ?>" <?php if ($hasRealComplaint): ?>title="Keluhan: <?= htmlspecialchars($realComplaint, ENT_QUOTES) ?>"<?php endif; ?>>
                                                        <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 4px;">
                                                            <div style="font-weight: 800; color: #0f172a; font-size: 0.8rem; word-break: break-word;">
                                                                <?= htmlspecialchars($a['patient_name']) ?>
                                                            </div>
                                                            <span class="badge" style="font-size: 0.65rem; padding: 1px 4px; font-weight: 800; background: <?= $a['registration_source'] === 'walk_in' ? '#059669' : '#0284c7' ?>; color: white;">
                                                                <?= htmlspecialchars($a['queue_number'] ?? 'A') ?>
                                                            </span>
                                                        </div>

                                                        <div style="display: flex; align-items: center; justify-content: space-between; margin-top: 3px; font-size: 0.7rem; color: #64748b;">
                                                            <span style="font-weight: 700; color: #334155; background: #f1f5f9; padding: 1px 5px; border-radius: 4px;">
                                                                🛏️ <?= htmlspecialchars($a['room_name'] ?? 'Bed') ?>
                                                            </span>
                                                            <span>
                                                                <?php if ($a['appointment_status'] === 'completed'): ?>
                                                                    <span style="color: #059669; font-weight: 700;">✅ Selesai</span>
                                                                <?php elseif (in_array($a['appointment_status'], ['in_progress', 'called'])): ?>
                                                                    <span style="color: #2563eb; font-weight: 700;">🩺 Terapi</span>
                                                                <?php else: ?>
                                                                    <span style="color: #64748b;">⏳ Antre</span>
                                                                <?php endif; ?>
                                                            </span>
                                                        </div>

                                                        <div style="font-size: 0.68rem; color: #64748b; margin-top: 2px;">
                                                            <?php if (!empty($a['patient_phone'])): ?>
                                                                <span>📱 <?= htmlspecialchars($a['patient_phone']) ?></span>
                                                            <?php elseif (!empty($a['patient_nik'])): ?>
                                                                <span>🪪 NIK: <?= htmlspecialchars($a['patient_nik']) ?></span>
                                                            <?php else: ?>
                                                                <span style="font-style: italic;">Tanpa HP</span>
                                                            <?php endif; ?>
                                                        </div>

                                                        <!-- Complaint / Keluhan Section -->
                                                        <div id="complaint_section_<?= (int)$a['id'] ?>" style="margin-top: 5px;">
                                                            <?php if ($hasRealComplaint): ?>
                                                                <div onclick='openComplaintModal(<?= (int)$a['id'] ?>, <?= json_encode($a['patient_name'], JSON_UNESCAPED_UNICODE) ?>, <?= json_encode($a['queue_number'] ?? '', JSON_UNESCAPED_UNICODE) ?>, <?= json_encode($realComplaint, JSON_UNESCAPED_UNICODE) ?>)' 
                                                                     style="cursor: pointer; background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 6px; padding: 2px 6px; font-size: 0.68rem; color: #166534; display: flex; align-items: center; justify-content: space-between; gap: 4px; transition: all 0.15s ease;"
                                                                     title="Klik untuk ubah / lihat keluhan">
                                                                    <span style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 130px; font-weight: 600;">
                                                                        💬 <?= htmlspecialchars($realComplaint) ?>
                                                                    </span>
                                                                    <span style="color: #059669; font-size: 0.65rem; flex-shrink: 0;">✏️</span>
                                                                </div>
                                                            <?php else: ?>
                                                                <button type="button" 
                                                                        onclick='openComplaintModal(<?= (int)$a['id'] ?>, <?= json_encode($a['patient_name'], JSON_UNESCAPED_UNICODE) ?>, <?= json_encode($a['queue_number'] ?? '', JSON_UNESCAPED_UNICODE) ?>, "")' 
                                                                        style="width: 100%; border: 1px dashed #cbd5e1; background: #f8fafc; border-radius: 6px; padding: 2px 5px; font-size: 0.67rem; color: #64748b; font-weight: 600; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 3px; transition: all 0.15s ease;"
                                                                        onmouseover="this.style.borderColor='#3b82f6'; this.style.color='#2563eb'; this.style.background='#eff6ff';"
                                                                        onmouseout="this.style.borderColor='#cbd5e1'; this.style.color='#64748b'; this.style.background='#f8fafc';"
                                                                        title="Catat keluhan pasien ini">
                                                                    <span>➕ Catat Keluhan</span>
                                                                </button>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

</div>

<!-- ============================================================== -->
<!-- MODAL POPUP PENDAFTARAN CEPAT MATRIKS (QUICK TIMETABLE BOOKING) -->
<!-- ============================================================== -->
<div id="quickTimetableModal" style="display: none; position: fixed; inset: 0; background: rgba(15,23,42,0.6); backdrop-filter: blur(2px); z-index: 1050; align-items: center; justify-content: center; padding: 1rem; overflow-y: auto;">
    <div style="background: white; border-radius: 14px; max-width: 580px; width: 100%; max-height: calc(100vh - 2.5rem); display: flex; flex-direction: column; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25); animation: popIn 0.2s cubic-bezier(0.16, 1, 0.3, 1); margin: auto; overflow: hidden; border: 1px solid rgba(0,0,0,0.08);">
        
        <!-- Modal Header -->
        <div style="padding: 1.15rem 1.5rem; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; background: #f8fafc; flex-shrink: 0;">
            <div>
                <h3 style="margin: 0; font-size: 1.2rem; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 0.45rem;">
                    <span>➕</span> Tambah Pasien ke Jadwal
                </h3>
                <div id="modalSlotSubtitle" style="font-size: 0.82rem; font-weight: 700; color: #059669; margin-top: 3px;">
                    Jadwal: -
                </div>
            </div>
            <button type="button" onclick="closeQuickTimetableModal()" style="background: none; border: none; font-size: 1.35rem; color: #64748b; cursor: pointer; padding: 0.25rem; line-height: 1;">✕</button>
        </div>

        <!-- Form Booking Cepat -->
        <form action="<?= \App\Config\App::baseUrl('/receptionist/store') ?>" method="POST" id="quickTimetableForm" style="display: flex; flex-direction: column; flex: 1; min-height: 0; margin: 0; overflow: hidden;">
            <input type="hidden" name="booking_date" id="tt_booking_date" value="">
            <input type="hidden" name="start_time" id="tt_start_time" value="">
            <input type="hidden" name="redirect_to" value="<?= htmlspecialchars($redirectTo ?? 'timetable') ?>">
            <input type="hidden" name="walkin_mode" id="tt_walkin_mode" value="existing">
            <input type="hidden" name="patient_id" id="tt_selected_patient_id" value="">
            <input type="hidden" name="patient_name" id="tt_final_patient_name" value="">
            <input type="hidden" name="patient_phone" id="tt_final_patient_phone" value="">
            <input type="hidden" name="patient_gender" id="tt_final_patient_gender" value="L">
            <input type="hidden" name="patient_nik" id="tt_final_patient_nik" value="">

            <div style="padding: 1.25rem 1.5rem; overflow-y: auto; flex: 1; -webkit-overflow-scrolling: touch;">
                
                <!-- Tab Pilihan: Pasien Terdaftar vs Pasien Baru -->
                <div style="display: flex; background: #f1f5f9; padding: 4px; border-radius: 9px; gap: 4px; margin-bottom: 1.25rem;">
                    <button type="button" id="tabTtExisting" class="btn btn-sm" onclick="setTtMode('existing')" style="flex: 1; border: none; font-weight: 700; background: white; color: #0f172a; box-shadow: 0 1px 3px rgba(0,0,0,0.1); border-radius: 7px; padding: 0.55rem;">
                        🔍 Pasien Terdaftar
                    </button>
                    <button type="button" id="tabTtNew" class="btn btn-sm" onclick="setTtMode('new')" style="flex: 1; border: none; font-weight: 700; background: transparent; color: #64748b; border-radius: 7px; padding: 0.55rem;">
                        👤 Pasien Baru
                    </button>
                </div>

                <!-- SECTION MODE 1: PILIH PASIEN TERDAFTAR -->
                <div id="sectionTtExisting">
                    <div class="form-group" style="position: relative; margin-bottom: 1rem;">
                        <label class="form-label" style="font-weight: 700; font-size: 0.85rem;">
                            Cari Pasien (Nama / No. HP / NIK) <span style="color: red;">*</span>
                        </label>
                        <div style="position: relative; display: flex; align-items: center;">
                            <input type="text" 
                                   id="ttPatientSearchInput" 
                                   class="form-control" 
                                   placeholder="Ketik nama, no HP, atau NIK..." 
                                   autocomplete="off" 
                                   style="height: 42px; font-weight: 600; padding-left: 2.3rem;"
                                   oninput="filterTtPatientList(this.value)"
                                   onfocus="showTtPatientDropdown()">
                            <span style="position: absolute; left: 0.85rem; color: #94a3b8; pointer-events: none;">🔍</span>
                            <button type="button" id="btnClearTtPatient" onclick="clearTtPatientSelection()" style="position: absolute; right: 0.65rem; background: #e2e8f0; border: none; border-radius: 50%; width: 22px; height: 22px; display: none; align-items: center; justify-content: center; font-size: 0.75rem; color: #475569; cursor: pointer;">✕</button>
                        </div>

                        <!-- Dropdown Hasil Pencarian Pasien -->
                        <div id="ttPatientDropdownList" style="display: none; position: absolute; top: calc(100% + 4px); left: 0; right: 0; background: white; border: 1.5px solid #059669; border-radius: 8px; max-height: 250px; overflow-y: auto; z-index: 1000; box-shadow: 0 10px 15px -3px rgba(0,0,0,0.15);"></div>
                    </div>

                    <!-- Selected Patient Summary Card -->
                    <div id="ttSelectedPatientCard" style="display: none; background: #f0fdf4; border: 1.5px solid #bbf7d0; border-radius: 9px; padding: 0.85rem 1rem; margin-bottom: 1rem;">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <div>
                                <div id="ttDisplayCardName" style="font-weight: 800; font-size: 0.98rem; color: #065f46;">-</div>
                                <div style="font-size: 0.78rem; color: #047857; margin-top: 2px;">
                                    <span id="ttDisplayCardPhone">📱 -</span> &bull; 
                                    <span id="ttDisplayCardNik">NIK: -</span> &bull; 
                                    <span id="ttDisplayCardGender">L</span>
                                </div>
                            </div>
                            <div style="text-align: right;">
                                <div style="font-size: 0.7rem; font-weight: 700; color: #047857; text-transform: uppercase;">Saldo Deposit</div>
                                <div id="ttDisplayCardDeposit" style="font-size: 1.1rem; font-weight: 900; color: #065f46;">Rp 0</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- SECTION MODE 2: DAFTARKAN PASIEN BARU -->
                <div id="sectionTtNew" style="display: none;">
                    <div style="background: #f8fafc; border: 1.5px solid #e2e8f0; border-radius: 10px; padding: 1.1rem; margin-bottom: 1rem;">
                        
                        <!-- Nama Lengkap Pasien -->
                        <div class="form-group" style="margin-bottom: 0.85rem;">
                            <label class="form-label" style="font-weight: 700; font-size: 0.85rem;">Nama Lengkap Pasien <span style="color: red;">*</span></label>
                            <input type="text" id="tt_new_name" class="form-control" placeholder="Contoh: Budi Santoso / Nama Anak / Nama Orang Tua" style="height: 40px; font-weight: 600;">
                        </div>

                        <!-- Pilihan Metode Identitas (No. HP vs NIK Lansia) -->
                        <div class="form-group" style="margin-bottom: 0.85rem; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0.65rem 0.85rem;">
                            <label class="form-label" style="font-weight: 700; font-size: 0.82rem; color: #334155; margin-bottom: 0.35rem;">
                                Pilih Metode Identitas: <span style="color: red;">*</span>
                            </label>
                            <div style="display: flex; gap: 1.25rem; flex-wrap: wrap;">
                                <label style="display: flex; align-items: center; gap: 0.35rem; cursor: pointer; font-size: 0.85rem; font-weight: 600; color: #1e293b;">
                                    <input type="radio" name="tt_identity_type" value="phone" checked onchange="toggleTtIdentityType('phone')">
                                    <span>📱 No. WhatsApp / HP <small style="color: #64748b; font-weight: 400;">(bisa 1 nomor bersama keluarga/anak)</small></span>
                                </label>
                                <label style="display: flex; align-items: center; gap: 0.35rem; cursor: pointer; font-size: 0.85rem; font-weight: 600; color: #1e293b;">
                                    <input type="radio" name="tt_identity_type" value="nik" onchange="toggleTtIdentityType('nik')">
                                    <span>🪪 Pasien Lansia / Tanpa HP <small style="color: #059669; font-weight: 700;">(Wajib NIK)</small></span>
                                </label>
                            </div>
                        </div>

                        <!-- Input Nomor HP -->
                        <div class="form-group" id="group_tt_new_phone" style="margin-bottom: 0.85rem;">
                            <label class="form-label" style="font-weight: 700; font-size: 0.85rem;">
                                Nomor WhatsApp / HP <span style="color: red;" id="tt_req_star_phone">*</span>
                            </label>
                            <input type="tel" id="tt_new_phone" class="form-control" placeholder="08xxxxxxxxxx" style="height: 40px; font-weight: 600;">
                            <small style="color: #64748b; font-size: 0.72rem; display: block; margin-top: 2px;">
                                💡 Kasus Ibu &amp; Anak: 1 nomor HP dapat digunakan untuk beberapa nama pasien tanpa saling menimpa data.
                            </small>
                        </div>

                        <div class="grid-2" style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.85rem;">
                            <div class="form-group" style="margin-bottom: 0;">
                                <label class="form-label" style="font-weight: 700; font-size: 0.85rem;">Jenis Kelamin</label>
                                <select id="tt_new_gender" class="form-control" style="height: 40px; font-weight: 600;">
                                    <option value="L">Laki-laki (L)</option>
                                    <option value="P">Perempuan (P)</option>
                                </select>
                            </div>
                            <div class="form-group" style="margin-bottom: 0;">
                                <label class="form-label" style="font-weight: 700; font-size: 0.85rem;">
                                    Nomor NIK KTP <span style="color: red; display: none;" id="tt_req_star_nik">*</span>
                                    <span style="font-size: 0.72rem; color: #64748b;" id="tt_opt_nik">(Opsional)</span>
                                </label>
                                <input type="text" id="tt_new_nik" class="form-control" placeholder="16 digit NIK" maxlength="16" style="height: 40px; font-weight: 600;">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Alokasi Bed & Keluhan -->
                <div style="border-top: 1px solid #e2e8f0; padding-top: 1rem; margin-top: 0.5rem;">
                    <div class="form-group" style="margin-bottom: 0.85rem;">
                        <label class="form-label" style="font-weight: 700; font-size: 0.85rem;">
                            Alokasi Bed Terapi (1 Bed 1 Pasien) <span style="color: red;">*</span>
                        </label>
                        <select name="room_id" id="tt_room_select" class="form-control" style="height: 42px; font-weight: 700;">
                            <?php foreach ($rooms as $r): ?>
                                <option value="<?= $r['id'] ?>"><?= htmlspecialchars($r['room_name']) ?> (<?= htmlspecialchars($r['room_code']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                        <div id="ttRoomNotice" style="font-size: 0.73rem; color: #64748b; margin-top: 3px;">
                            Sistem otomatis memilihkan Bed yang masih kosong di jam tersebut.
                        </div>
                    </div>

                    <div class="form-group" style="margin-bottom: 0;">
                        <label class="form-label" style="font-weight: 700; font-size: 0.85rem; color: #334155;">
                            Keluhan / Catatan Medis <span style="font-weight: 500; color: #64748b; font-size: 0.78rem;">(Opsional - Boleh Dikosongkan)</span>
                        </label>
                        <input type="text" name="complaint" id="tt_complaint" class="form-control" placeholder="Boleh dikosongkan jika tidak ada keluhan..." style="height: 40px;">
                    </div>
                </div>

            </div>

            <!-- Modal Sticky Footer -->
            <div style="padding: 1rem 1.5rem; border-top: 1px solid #e2e8f0; background: #f8fafc; display: flex; justify-content: flex-end; gap: 0.75rem; flex-shrink: 0;">
                <button type="button" class="btn btn-secondary" onclick="closeQuickTimetableModal()" style="font-weight: 700;">
                    Batal
                </button>
                <button type="submit" id="btnSubmitQuickTt" class="btn btn-primary" style="font-weight: 800; padding: 0.6rem 1.35rem; display: inline-flex; align-items: center; gap: 0.4rem;">
                    💾 Daftarkan Pasien Sekarang
                </button>
            </div>
        </form>

    </div>
</div>

<!-- ============================================================== -->
<!-- MODAL POPUP CATAT / EDIT KELUHAN PASIEN MATRIKS                -->
<!-- ============================================================== -->
<div id="patientComplaintModal" style="display: none; position: fixed; inset: 0; background: rgba(15,23,42,0.6); backdrop-filter: blur(2px); z-index: 1060; align-items: center; justify-content: center; padding: 1rem; overflow-y: auto;">
    <div style="background: white; border-radius: 14px; max-width: 480px; width: 100%; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25); animation: popIn 0.2s cubic-bezier(0.16, 1, 0.3, 1); margin: auto; overflow: hidden; border: 1px solid rgba(0,0,0,0.08);">
        
        <!-- Header -->
        <div style="padding: 1.1rem 1.4rem; background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%); border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center;">
            <div>
                <h3 style="margin: 0; font-size: 1.05rem; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 0.5rem;">
                    <span>🩺</span> Catat / Ubah Keluhan Pasien
                </h3>
                <div id="pcmPatientInfo" style="font-size: 0.8rem; color: #475569; margin-top: 3px; font-weight: 600;">
                    Pasien: -
                </div>
            </div>
            <button type="button" onclick="closeComplaintModal()" style="background: #e2e8f0; border: none; font-size: 1.1rem; width: 30px; height: 30px; border-radius: 50%; display: flex; align-items: center; justify-content: center; cursor: pointer; color: #475569; font-weight: bold; transition: all 0.15s ease;">
                ✕
            </button>
        </div>

        <form id="formPatientComplaint" onsubmit="submitComplaintUpdate(event)">
            <input type="hidden" id="pcm_appointment_id" value="">

            <div style="padding: 1.25rem 1.4rem;">
                <label style="display: block; font-weight: 700; font-size: 0.85rem; color: #334155; margin-bottom: 6px;">
                    Keluhan / Catatan Pasien:
                </label>
                <textarea id="pcm_complaint_text" rows="3" class="form-control" placeholder="Contoh: Nyeri lutut kanan sejak 3 hari, migrain, dsb..." style="width: 100%; border: 1.5px solid #cbd5e1; border-radius: 8px; padding: 0.6rem 0.75rem; font-size: 0.88rem; font-family: inherit; resize: vertical; box-sizing: border-box;"></textarea>
                
                <!-- Quick complaint tags -->
                <div style="margin-top: 10px;">
                    <div style="font-size: 0.75rem; font-weight: 700; color: #64748b; margin-bottom: 6px;">Pilihan Cepat (Klik untuk menambahkan):</div>
                    <div style="display: flex; flex-wrap: wrap; gap: 5px;">
                        <button type="button" onclick="appendComplaintTag('Akupunktur Stroke')" style="font-size: 0.72rem; padding: 3px 8px; border-radius: 12px; border: 1px solid #cbd5e1; background: #f8fafc; color: #334155; cursor: pointer;">Akupunktur Stroke</button>
                        <button type="button" onclick="appendComplaintTag('Nyeri Pinggang')" style="font-size: 0.72rem; padding: 3px 8px; border-radius: 12px; border: 1px solid #cbd5e1; background: #f8fafc; color: #334155; cursor: pointer;">Nyeri Pinggang</button>
                        <button type="button" onclick="appendComplaintTag('Kram Otot')" style="font-size: 0.72rem; padding: 3px 8px; border-radius: 12px; border: 1px solid #cbd5e1; background: #f8fafc; color: #334155; cursor: pointer;">Kram Otot</button>
                        <button type="button" onclick="appendComplaintTag('Saraf Terjepit')" style="font-size: 0.72rem; padding: 3px 8px; border-radius: 12px; border: 1px solid #cbd5e1; background: #f8fafc; color: #334155; cursor: pointer;">Saraf Terjepit</button>
                        <button type="button" onclick="appendComplaintTag('Migrain / Pusing')" style="font-size: 0.72rem; padding: 3px 8px; border-radius: 12px; border: 1px solid #cbd5e1; background: #f8fafc; color: #334155; cursor: pointer;">Migrain / Pusing</button>
                        <button type="button" onclick="appendComplaintTag('Kontrol Rutin')" style="font-size: 0.72rem; padding: 3px 8px; border-radius: 12px; border: 1px solid #cbd5e1; background: #f8fafc; color: #334155; cursor: pointer;">Kontrol Rutin</button>
                        <button type="button" onclick="document.getElementById('pcm_complaint_text').value=''" style="font-size: 0.72rem; padding: 3px 8px; border-radius: 12px; border: 1px solid #fecaca; background: #fef2f2; color: #dc2626; cursor: pointer;">🗑️ Kosongkan</button>
                    </div>
                </div>
            </div>

            <!-- Modal Footer -->
            <div style="padding: 0.9rem 1.4rem; border-top: 1px solid #e2e8f0; background: #f8fafc; display: flex; justify-content: flex-end; gap: 0.6rem;">
                <button type="button" class="btn btn-secondary" onclick="closeComplaintModal()" style="font-weight: 700; font-size: 0.85rem; padding: 0.45rem 1rem;">
                    Batal
                </button>
                <button type="submit" id="btnSaveComplaint" class="btn btn-primary" style="font-weight: 800; font-size: 0.85rem; padding: 0.45rem 1.2rem; display: inline-flex; align-items: center; gap: 0.4rem; background: #059669; border-color: #059669;">
                    💾 Simpan Keluhan
                </button>
            </div>
        </form>

    </div>
</div>

<!-- JavaScript Data & Logic for Quick Timetable Booking -->
<script>
const ttPatientsData = <?= json_encode(array_map(function($p) {
    return [
        'id' => (int)$p['id'],
        'name' => $p['name'],
        'phone' => $p['phone'] ?? '',
        'nik' => $p['nik'] ?? '',
        'gender' => $p['gender'] ?? 'L',
        'deposit' => (float)($p['deposit_balance'] ?? 0)
    ];
}, $patients), JSON_UNESCAPED_UNICODE) ?>;

let ttSelectedPatient = null;
let ttFilteredPatients = [];

function openQuickTimetableModal(dateStr, dayLabel, startTime, endTime) {
    document.getElementById('tt_booking_date').value = dateStr;
    document.getElementById('tt_start_time').value = startTime;
    document.getElementById('modalSlotSubtitle').textContent = `Jadwal: ${dayLabel} • Pukul ${startTime} - ${endTime} WIB`;

    // Reset Form
    setTtMode('existing');
    clearTtPatientSelection();
    document.getElementById('tt_new_name').value = '';
    document.getElementById('tt_new_phone').value = '';
    document.getElementById('tt_new_nik').value = '';
    document.getElementById('tt_complaint').value = '';

    // Auto-select next free bed in this cell
    const modal = document.getElementById('quickTimetableModal');
    modal.style.display = 'flex';
    setTimeout(() => {
        const input = document.getElementById('ttPatientSearchInput');
        if (input) input.focus();
    }, 100);
}

function closeQuickTimetableModal() {
    document.getElementById('quickTimetableModal').style.display = 'none';
}

function setTtMode(mode) {
    document.getElementById('tt_walkin_mode').value = mode;
    const tabExist = document.getElementById('tabTtExisting');
    const tabNew = document.getElementById('tabTtNew');
    const secExist = document.getElementById('sectionTtExisting');
    const secNew = document.getElementById('sectionTtNew');

    if (mode === 'existing') {
        tabExist.style.background = 'white';
        tabExist.style.color = '#0f172a';
        tabExist.style.boxShadow = '0 1px 3px rgba(0,0,0,0.1)';
        tabNew.style.background = 'transparent';
        tabNew.style.color = '#64748b';
        tabNew.style.boxShadow = 'none';
        secExist.style.display = 'block';
        secNew.style.display = 'none';
    } else {
        tabNew.style.background = 'white';
        tabNew.style.color = '#0f172a';
        tabNew.style.boxShadow = '0 1px 3px rgba(0,0,0,0.1)';
        tabExist.style.background = 'transparent';
        tabExist.style.color = '#64748b';
        tabExist.style.boxShadow = 'none';
        secExist.style.display = 'none';
        secNew.style.display = 'block';
    }
}

function toggleTtIdentityType(type) {
    const starPhone = document.getElementById('tt_req_star_phone');
    const starNik = document.getElementById('tt_req_star_nik');
    const optNik = document.getElementById('tt_opt_nik');
    const phoneInput = document.getElementById('tt_new_phone');
    const nikInput = document.getElementById('tt_new_nik');

    if (type === 'nik') {
        if (starPhone) starPhone.style.display = 'none';
        if (starNik) starNik.style.display = 'inline';
        if (optNik) optNik.style.display = 'none';
        if (phoneInput) phoneInput.placeholder = 'Tidak punya HP (opsional jika ada)';
        if (nikInput) {
            nikInput.placeholder = 'Wajib 16 digit NIK KTP';
            nikInput.focus();
        }
    } else {
        if (starPhone) starPhone.style.display = 'inline';
        if (starNik) starNik.style.display = 'none';
        if (optNik) optNik.style.display = 'inline';
        if (phoneInput) {
            phoneInput.placeholder = '08xxxxxxxxxx';
            phoneInput.focus();
        }
        if (nikInput) nikInput.placeholder = '16 digit NIK KTP (opsional)';
    }
}

function showTtPatientDropdown() {
    filterTtPatientList(document.getElementById('ttPatientSearchInput').value);
}

function filterTtPatientList(term) {
    const listEl = document.getElementById('ttPatientDropdownList');
    const cleanTerm = (term || '').trim().toLowerCase();
    const digitsOnly = cleanTerm.replace(/\D/g, '');

    if (!cleanTerm) {
        ttFilteredPatients = ttPatientsData.slice(0, 30);
    } else {
        ttFilteredPatients = ttPatientsData.filter(p => {
            const matchName = (p.name || '').toLowerCase().includes(cleanTerm);
            const matchPhone = digitsOnly.length >= 3 && (p.phone || '').replace(/\D/g, '').includes(digitsOnly);
            const matchNik = (p.nik || '').toLowerCase().includes(cleanTerm);
            return matchName || matchPhone || matchNik;
        }).slice(0, 30);
    }

    if (ttFilteredPatients.length === 0) {
        listEl.innerHTML = `
            <div style="padding: 1rem; text-align: center; color: #64748b; font-size: 0.82rem;">
                Tidak ada pasien cocok dengan "<strong>${escapeHtml(cleanTerm)}</strong>".
                <div style="margin-top: 0.5rem;">
                    <button type="button" class="btn btn-xs btn-primary" onclick="switchTtToNew('${escapeHtml(cleanTerm)}')">
                        ➕ Daftarkan "${escapeHtml(cleanTerm)}" Pasien Baru
                    </button>
                </div>
            </div>
        `;
        listEl.style.display = 'block';
        return;
    }

    let html = '';
    ttFilteredPatients.forEach((p) => {
        const depositFmt = 'Rp ' + Number(p.deposit).toLocaleString('id-ID');
        html += `
            <div style="padding: 0.65rem 0.85rem; border-bottom: 1px solid #f1f5f9; cursor: pointer; display: flex; align-items: center; justify-content: space-between;"
                 onmouseover="this.style.background='#ecfdf5'" onmouseout="this.style.background='white'"
                 onclick="selectTtPatient(${p.id})">
                <div>
                    <div style="font-weight: 800; font-size: 0.88rem; color: #0f172a;">
                        ${escapeHtml(p.name)} 
                        <span style="font-size: 0.7rem; color: #64748b;">(${p.gender === 'P' ? 'Perempuan' : 'Laki-laki'})</span>
                    </div>
                    <div style="font-size: 0.75rem; color: #64748b;">
                        📱 ${escapeHtml(p.phone || '-')} ${p.nik ? '&bull; NIK: ' + escapeHtml(p.nik) : ''}
                    </div>
                </div>
                <div>
                    <span style="font-size: 0.7rem; font-weight: 700; color: #059669; background: #ecfdf5; padding: 2px 6px; border-radius: 4px; border: 1px solid #bbf7d0;">
                        ${depositFmt}
                    </span>
                </div>
            </div>
        `;
    });

    listEl.innerHTML = html;
    listEl.style.display = 'block';
}

function selectTtPatient(patientId) {
    const p = ttPatientsData.find(item => item.id === patientId);
    if (!p) return;

    ttSelectedPatient = p;
    document.getElementById('tt_selected_patient_id').value = p.id;
    document.getElementById('tt_final_patient_name').value = p.name;
    document.getElementById('tt_final_patient_phone').value = p.phone || '';
    document.getElementById('tt_final_patient_gender').value = p.gender || 'L';
    document.getElementById('tt_final_patient_nik').value = p.nik || '';

    // Update Input
    const searchInput = document.getElementById('ttPatientSearchInput');
    searchInput.value = `${p.name} (${p.phone || 'No HP -'})`;
    document.getElementById('btnClearTtPatient').style.display = 'flex';
    document.getElementById('ttPatientDropdownList').style.display = 'none';

    // Update Card
    document.getElementById('ttDisplayCardName').textContent = p.name;
    document.getElementById('ttDisplayCardPhone').textContent = '📱 ' + (p.phone || '-');
    document.getElementById('ttDisplayCardNik').textContent = 'NIK: ' + (p.nik || '-');
    document.getElementById('ttDisplayCardGender').textContent = (p.gender === 'P' ? 'Perempuan' : 'Laki-laki');
    document.getElementById('ttDisplayCardDeposit').textContent = 'Rp ' + Number(p.deposit).toLocaleString('id-ID');
    document.getElementById('ttSelectedPatientCard').style.display = 'block';
}

function clearTtPatientSelection() {
    ttSelectedPatient = null;
    document.getElementById('tt_selected_patient_id').value = '';
    document.getElementById('tt_final_patient_name').value = '';
    document.getElementById('tt_final_patient_phone').value = '';
    document.getElementById('tt_final_patient_gender').value = 'L';
    document.getElementById('tt_final_patient_nik').value = '';

    const input = document.getElementById('ttPatientSearchInput');
    if (input) input.value = '';
    const btnClear = document.getElementById('btnClearTtPatient');
    if (btnClear) btnClear.style.display = 'none';
    const card = document.getElementById('ttSelectedPatientCard');
    if (card) card.style.display = 'none';
}

function switchTtToNew(term) {
    setTtMode('new');
    if (term) {
        const isNum = /^\d+$/.test(term.replace(/[\s\-\+]/g, ''));
        if (isNum) {
            document.getElementById('tt_new_phone').value = term.replace(/\D/g, '');
        } else {
            document.getElementById('tt_new_name').value = term;
        }
    }
}

// Close Dropdown when clicking outside
document.addEventListener('click', function(e) {
    const listEl = document.getElementById('ttPatientDropdownList');
    const input = document.getElementById('ttPatientSearchInput');
    if (listEl && !listEl.contains(e.target) && e.target !== input) {
        listEl.style.display = 'none';
    }
});

// Form Submission Validation
document.getElementById('quickTimetableForm').addEventListener('submit', function(e) {
    const mode = document.getElementById('tt_walkin_mode').value;
    const slotTime = document.getElementById('tt_start_time').value;

    if (!slotTime) {
        e.preventDefault();
        alert('Slot jam pelayanan tidak valid.');
        return false;
    }

    if (mode === 'existing') {
        const pid = document.getElementById('tt_selected_patient_id').value;
        if (!pid || parseInt(pid, 10) <= 0) {
            e.preventDefault();
            alert('Silakan cari dan pilih Pasien Terdaftar terlebih dahulu, atau beralih ke tab "Pasien Baru".');
            document.getElementById('ttPatientSearchInput').focus();
            return false;
        }
    } else {
        const name = document.getElementById('tt_new_name').value.trim();
        const phone = document.getElementById('tt_new_phone').value.trim();
        const gender = document.getElementById('tt_new_gender').value;
        const nik = document.getElementById('tt_new_nik').value.trim();
        const idType = document.querySelector('input[name="tt_identity_type"]:checked')?.value || 'phone';

        if (!name) {
            e.preventDefault();
            alert('Nama lengkap pasien baru wajib diisi.');
            document.getElementById('tt_new_name').focus();
            return false;
        }

        if (idType === 'nik') {
            if (!nik) {
                e.preventDefault();
                alert('Untuk pendaftaran lansia / tanpa HP, Nomor NIK KTP wajib diisi.');
                document.getElementById('tt_new_nik').focus();
                return false;
            }
        } else {
            if (!phone && !nik) {
                e.preventDefault();
                alert('Nomor WhatsApp / HP pasien baru wajib diisi (atau pilih opsi Lansia jika mendaftar menggunakan NIK).');
                document.getElementById('tt_new_phone').focus();
                return false;
            }
        }

        document.getElementById('tt_selected_patient_id').value = '0';
        document.getElementById('tt_final_patient_name').value = name;
        document.getElementById('tt_final_patient_phone').value = phone;
        document.getElementById('tt_final_patient_gender').value = gender;
        document.getElementById('tt_final_patient_nik').value = nik;
    }
});

function escapeHtml(str) {
    if (!str) return '';
    return String(str).replace(/[&<>"']/g, s => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;'
    }[s]));
}

// -------------------------------------------------------------
// Keluhan Pasien Modal Handlers
// -------------------------------------------------------------
let currentComplaintTarget = {
    id: 0,
    patientName: '',
    queueNumber: ''
};

function openComplaintModal(apptId, patientName, queueNum, currentComplaint) {
    currentComplaintTarget.id = apptId;
    currentComplaintTarget.patientName = patientName;
    currentComplaintTarget.queueNumber = queueNum || '';

    const idInput = document.getElementById('pcm_appointment_id');
    const infoEl = document.getElementById('pcmPatientInfo');
    const txtArea = document.getElementById('pcm_complaint_text');
    const modal = document.getElementById('patientComplaintModal');

    if (idInput) idInput.value = apptId;
    if (infoEl) infoEl.textContent = `Pasien: ${patientName} (${queueNum ? 'No. ' + queueNum : 'Antrean'})`;
    if (txtArea) txtArea.value = currentComplaint || '';

    if (modal) {
        modal.style.display = 'flex';
        setTimeout(() => {
            if (txtArea) {
                txtArea.focus();
                txtArea.selectionStart = txtArea.selectionEnd = txtArea.value.length;
            }
        }, 100);
    }
}

function closeComplaintModal() {
    const modal = document.getElementById('patientComplaintModal');
    if (modal) modal.style.display = 'none';
}

function appendComplaintTag(tag) {
    const txt = document.getElementById('pcm_complaint_text');
    if (!txt) return;
    const current = txt.value.trim();
    if (!current) {
        txt.value = tag;
    } else {
        if (!current.includes(tag)) {
            txt.value = current + ', ' + tag;
        }
    }
    txt.focus();
}

async function submitComplaintUpdate(e) {
    e.preventDefault();
    const apptId = document.getElementById('pcm_appointment_id').value;
    const complaint = document.getElementById('pcm_complaint_text').value.trim();
    const btn = document.getElementById('btnSaveComplaint');
    const originalText = btn.innerHTML;

    btn.disabled = true;
    btn.innerHTML = '⏳ Menyimpan...';

    const postUrl = window.location.pathname.includes('/admin') 
        ? '/admin/timetable/update-complaint' 
        : '/receptionist/timetable/update-complaint';

    try {
        const formData = new FormData();
        formData.append('appointment_id', apptId);
        formData.append('complaint', complaint);

        const resp = await fetch(postUrl, {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: formData
        });

        const data = await resp.json();

        if (data && data.success) {
            const sec = document.getElementById(`complaint_section_${apptId}`);
            if (sec) {
                const pName = currentComplaintTarget.patientName;
                const qNum = currentComplaintTarget.queueNumber;
                if (complaint) {
                    sec.innerHTML = `
                        <div onclick='openComplaintModal(${apptId}, ${JSON.stringify(pName)}, ${JSON.stringify(qNum)}, ${JSON.stringify(complaint)})' 
                             style="cursor: pointer; background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 6px; padding: 2px 6px; font-size: 0.68rem; color: #166534; display: flex; align-items: center; justify-content: space-between; gap: 4px; transition: all 0.15s ease;"
                             title="Klik untuk ubah / lihat keluhan">
                            <span style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 130px; font-weight: 600;">
                                💬 ${escapeHtml(complaint)}
                            </span>
                            <span style="color: #059669; font-size: 0.65rem; flex-shrink: 0;">✏️</span>
                        </div>
                    `;
                } else {
                    sec.innerHTML = `
                        <button type="button" 
                                onclick='openComplaintModal(${apptId}, ${JSON.stringify(pName)}, ${JSON.stringify(qNum)}, "")' 
                                style="width: 100%; border: 1px dashed #cbd5e1; background: #f8fafc; border-radius: 6px; padding: 2px 5px; font-size: 0.67rem; color: #64748b; font-weight: 600; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 3px; transition: all 0.15s ease;"
                                onmouseover="this.style.borderColor='#3b82f6'; this.style.color='#2563eb'; this.style.background='#eff6ff';"
                                onmouseout="this.style.borderColor='#cbd5e1'; this.style.color='#64748b'; this.style.background='#f8fafc';"
                                title="Catat keluhan pasien ini">
                            <span>➕ Catat Keluhan</span>
                        </button>
                    `;
                }
            }
            closeComplaintModal();
        } else {
            alert(data.message || 'Gagal menyimpan keluhan.');
        }
    } catch (err) {
        console.error('Error updating complaint:', err);
        alert('Terjadi kesalahan koneksi saat menyimpan keluhan.');
    } finally {
        btn.disabled = false;
        btn.innerHTML = originalText;
    }
}

// Close modals when clicking backdrop
window.addEventListener('click', function(e) {
    const pcmModal = document.getElementById('patientComplaintModal');
    if (e.target === pcmModal) {
        closeComplaintModal();
    }
    const qttModal = document.getElementById('quickTimetableModal');
    if (e.target === qttModal) {
        closeQuickTimetableModal();
    }
});

// Close modals on Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeComplaintModal();
        closeQuickTimetableModal();
    }
});
</script>
