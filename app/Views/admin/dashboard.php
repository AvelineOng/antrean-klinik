<div style="margin-top: 1rem;">

    <!-- Top Admin Header -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
        <div>
            <h1 style="font-size: 1.6rem; font-weight: 900; color: #0f172a; display: flex; align-items: center; gap: 0.5rem;">
                📅 Dashboard Manajemen Antrean & Kalender Terapis
            </h1>
            <p style="font-size: 0.95rem; color: #64748b; margin-top: 0.25rem;">
                Konsep <strong>Single Therapist Scheduling</strong> • Penanggung Jawab Jadwal: <strong style="color: #059669;"><?= htmlspecialchars($therapist['name'] ?? 'dr. Lenny Tandya, Sp.Ak') ?></strong>
            </p>
        </div>
        <div style="display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap;">
            <a href="<?= \App\Config\App::baseUrl('/admin/timetable') ?>" class="btn btn-primary" style="font-weight: 800; background: #059669; border-color: #059669;">
                🗓️ Jadwal Matriks (Hari × Jam)
            </a>
            <a href="#kalender-slot" class="btn btn-secondary" style="border: 1px solid #059669; color: #059669; background: #f0fdf4; font-weight: 700;">
                📊 Cek Sisa Slot Jam ↓
            </a>
            <a href="<?= \App\Config\App::baseUrl('/admin/schedule-settings') ?>" class="btn btn-primary">
                ⚙️ Atur Dokter &amp; Jadwal
            </a>
            <a href="<?= \App\Config\App::baseUrl('/admin/export-csv?start_date=' . $selectedDate . '&end_date=' . $selectedDate) ?>" class="btn btn-secondary">
                📥 Ekspor CSV
            </a>
        </div>
    </div>

    <!-- Summary Cards (Section 7) -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(135px, 1fr)); gap: 0.85rem; margin-bottom: 1.5rem;">
        <div class="card" style="padding: 1rem; border-top: 4px solid #0f172a;">
            <div style="font-size: 0.72rem; color: #64748b; font-weight: 700; text-transform: uppercase;">Total Pasien</div>
            <div style="font-size: 1.85rem; font-weight: 900; color: #0f172a; margin: 0.2rem 0;"><?= $stats['total'] ?></div>
            <div style="font-size: 0.75rem; color: #64748b;">Semua kanal</div>
        </div>
        <div class="card" style="padding: 1rem; border-top: 4px solid #3b82f6;">
            <div style="font-size: 0.72rem; color: #64748b; font-weight: 700; text-transform: uppercase;">Website</div>
            <div style="font-size: 1.85rem; font-weight: 900; color: #3b82f6; margin: 0.2rem 0;"><?= $stats['website_count'] ?></div>
            <div style="font-size: 0.75rem; color: #64748b;">Online booking</div>
        </div>
        <div class="card" style="padding: 1rem; border-top: 4px solid #10b981;">
            <div style="font-size: 0.72rem; color: #64748b; font-weight: 700; text-transform: uppercase;">WhatsApp</div>
            <div style="font-size: 1.85rem; font-weight: 900; color: #10b981; margin: 0.2rem 0;"><?= $stats['whatsapp_count'] ?></div>
            <div style="font-size: 0.75rem; color: #64748b;">Chatbot bot</div>
        </div>
        <div class="card" style="padding: 1rem; border-top: 4px solid #f59e0b;">
            <div style="font-size: 0.72rem; color: #64748b; font-weight: 700; text-transform: uppercase;">Walk-in</div>
            <div style="font-size: 1.85rem; font-weight: 900; color: #f59e0b; margin: 0.2rem 0;"><?= $stats['walkin_count'] ?></div>
            <div style="font-size: 0.75rem; color: #64748b;">Meja resepsionis</div>
        </div>
        <div class="card" style="padding: 1rem; border-top: 4px solid #d97706;">
            <div style="font-size: 0.72rem; color: #64748b; font-weight: 700; text-transform: uppercase;">Menunggu</div>
            <div style="font-size: 1.85rem; font-weight: 900; color: #d97706; margin: 0.2rem 0;"><?= $stats['waiting_count'] ?></div>
            <div style="font-size: 0.75rem; color: #64748b;">Di ruang tunggu</div>
        </div>
        <div class="card" style="padding: 1rem; border-top: 4px solid #0284c7;">
            <div style="font-size: 0.72rem; color: #64748b; font-weight: 700; text-transform: uppercase;">Sedang Tindakan</div>
            <div style="font-size: 1.85rem; font-weight: 900; color: #0284c7; margin: 0.2rem 0;"><?= $stats['in_progress_count'] ?></div>
            <div style="font-size: 0.75rem; color: #64748b;">Terapis di ruangan</div>
        </div>
        <div class="card" style="padding: 1rem; border-top: 4px solid #16a34a;">
            <div style="font-size: 0.72rem; color: #64748b; font-weight: 700; text-transform: uppercase;">Selesai</div>
            <div style="font-size: 1.85rem; font-weight: 900; color: #16a34a; margin: 0.2rem 0;"><?= $stats['completed_count'] ?></div>
            <div style="font-size: 0.75rem; color: #64748b;">Tuntas terapi</div>
        </div>
        <div class="card" style="padding: 1rem; border-top: 4px solid #ef4444;">
            <div style="font-size: 0.72rem; color: #64748b; font-weight: 700; text-transform: uppercase;">Pembatalan</div>
            <div style="font-size: 1.85rem; font-weight: 900; color: #ef4444; margin: 0.2rem 0;"><?= $stats['cancelled_count'] ?></div>
            <div style="font-size: 0.75rem; color: #64748b;">Slot terbuka lagi</div>
        </div>
    </div>

    <!-- Date Navigation & Filter Bar -->
    <div class="card" style="margin-bottom: 1.5rem; padding: 1.25rem;">
        <form method="GET" action="<?= \App\Config\App::baseUrl('/admin') ?>" style="display: flex; gap: 1rem; align-items: flex-end; flex-wrap: wrap;">
            
            <div style="display: flex; align-items: center; gap: 0.4rem; flex-wrap: wrap;">
                <a href="<?= \App\Config\App::baseUrl('/admin?date=' . $prevDate) ?>" class="btn btn-sm btn-secondary">◀ Kemarin</a>
                <a href="<?= \App\Config\App::baseUrl('/admin?date=' . $today) ?>" class="btn btn-sm <?= $selectedDate === $today ? 'btn-primary' : 'btn-secondary' ?>">Hari Ini</a>
                <a href="<?= \App\Config\App::baseUrl('/admin?date=' . $nextDate) ?>" class="btn btn-sm btn-secondary">Besok ▶</a>
            </div>

            <div>
                <label class="form-label" style="font-size: 0.78rem;">Pilih Tanggal:</label>
                <input type="date" name="date" value="<?= htmlspecialchars($selectedDate) ?>" class="form-control" style="padding: 0.4rem 0.65rem;" onchange="this.form.submit()">
            </div>

            <div>
                <label class="form-label" style="font-size: 0.78rem;">Kanal Pendaftaran:</label>
                <select name="source" class="form-control" style="padding: 0.4rem 0.65rem;" onchange="this.form.submit()">
                    <option value="">Semua Kanal</option>
                    <option value="website" <?= $filterSource === 'website' ? 'selected' : '' ?>>Website</option>
                    <option value="whatsapp" <?= $filterSource === 'whatsapp' ? 'selected' : '' ?>>WhatsApp</option>
                    <option value="walk_in" <?= $filterSource === 'walk_in' ? 'selected' : '' ?>>Walk-in</option>
                </select>
            </div>

            <div>
                <label class="form-label" style="font-size: 0.78rem;">Status Pelayanan:</label>
                <select name="status" class="form-control" style="padding: 0.4rem 0.65rem;" onchange="this.form.submit()">
                    <option value="">Semua Status</option>
                    <option value="booked" <?= $filterStatus === 'booked' ? 'selected' : '' ?>>Booked</option>
                    <option value="checked_in" <?= $filterStatus === 'checked_in' ? 'selected' : '' ?>>Checked-in</option>
                    <option value="waiting" <?= $filterStatus === 'waiting' ? 'selected' : '' ?>>Waiting</option>
                    <option value="called" <?= $filterStatus === 'called' ? 'selected' : '' ?>>Called</option>
                    <option value="in_progress" <?= $filterStatus === 'in_progress' ? 'selected' : '' ?>>In Progress</option>
                    <option value="completed" <?= $filterStatus === 'completed' ? 'selected' : '' ?>>Completed</option>
                    <option value="cancelled" <?= $filterStatus === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                </select>
            </div>

            <a href="<?= \App\Config\App::baseUrl('/admin?date=' . $selectedDate) ?>" class="btn btn-secondary btn-sm" style="margin-bottom: 2px;">
                Reset Filter
            </a>
        </form>

        <?php
            $totalRemainingOnline = 0;
            $totalRemainingWalkin = 0;
            $totalCapacityOnline = 0;
            $totalCapacityWalkin = 0;
            $totalSlotsCount = 0;
            foreach ($slots as $sl) {
                if ($sl['status'] !== 'break') {
                    $totalRemainingOnline += ($sl['online_remaining'] ?? 0);
                    $totalRemainingWalkin += ($sl['walkin_remaining'] ?? 0);
                    $totalCapacityOnline += ($sl['quota_online'] ?? 8);
                    $totalCapacityWalkin += ($sl['quota_walkin'] ?? 3);
                    $totalSlotsCount++;
                }
            }
        ?>
        <div style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px; padding: 0.75rem 1.25rem; margin-top: 1rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem;">
            <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
                <span style="font-size: 1.35rem;">📊</span>
                <div>
                    <div style="font-weight: 800; color: #166534; font-size: 0.95rem;">
                        Ketersediaan Slot Tanggal <?= htmlspecialchars($formattedDate) ?>:
                    </div>
                    <div style="font-size: 0.825rem; color: #15803d; margin-top: 0.15rem;">
                        Sisa Slot Kosong: <strong style="color: #047857;"><?= $totalRemainingOnline ?> Online</strong> &amp; <strong style="color: #047857;"><?= $totalRemainingWalkin ?> Walk-In</strong> (Total <?= $totalRemainingOnline + $totalRemainingWalkin ?> kursi tersisa dari <?= $totalSlotsCount ?> sesi jam praktik)
                    </div>
                </div>
            </div>
            <a href="#kalender-slot" class="btn btn-sm btn-primary" style="font-size: 0.8rem; font-weight: 700;">
                Lihat Rincian Sisa Slot per Jam ↓
            </a>
        </div>
    </div>

    <!-- Section A: Queue Management Table (Section 7) -->
    <div class="card" style="margin-bottom: 2rem;">
        <div class="card-header" style="justify-content: space-between;">
            <h3 style="font-size: 1.15rem; font-weight: 800; color: #0f172a;">
                📋 Tabel Antrean Pasien: <?= htmlspecialchars($formattedDate) ?> (<?= count($appointments) ?>)
            </h3>
            <span style="font-size: 0.85rem; color: #64748b;">
                Pencegahan Double-Booking Terintegrasi
            </span>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th style="white-space: nowrap; width: 140px;">Jam Pelayanan</th>
                        <th style="white-space: nowrap; width: 95px;">Queue Number</th>
                        <th>Patient Name</th>
                        <th style="white-space: nowrap; width: 90px;">Registration Source</th>
                        <th style="white-space: nowrap; width: 120px;">Booking Code</th>
                        <th style="white-space: nowrap; width: 90px;">Queue Status</th>
                        <th style="text-align: right; white-space: nowrap; width: 180px;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                        $occupiedBedsPerSlot = [];
                        foreach ($appointments as $item) {
                            if (!in_array($item['appointment_status'], ['cancelled', 'no_show'], true) && !empty($item['room_id'])) {
                                $slotKey = substr($item['start_time'], 0, 5);
                                $occupiedBedsPerSlot[$slotKey][(int)$item['room_id']] = [
                                    'id' => (int)$item['id'],
                                    'queue' => $item['queue_number'],
                                    'name' => $item['patient_name']
                                ];
                            }
                        }
                    ?>
                    <?php if (empty($appointments)): ?>
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 2.5rem; color: #64748b;">
                                Tidak ada data pendaftaran yang cocok dengan filter yang dipilih.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($appointments as $a): ?>
                            <tr>
                                <td style="white-space: nowrap;">
                                    <strong style="color: #059669; font-size: 0.95rem; font-family: monospace; font-weight: 800; white-space: nowrap; display: inline-block;">
                                        <?= substr($a['start_time'], 0, 5) ?> - <?= substr($a['end_time'], 0, 5) ?> WIB
                                    </strong>
                                </td>
                                <td style="white-space: nowrap;">
                                    <div style="font-size: 1.25rem; font-weight: 900; color: #0f172a; white-space: nowrap;"><?= htmlspecialchars($a['queue_number']) ?></div>
                                </td>
                                <td>
                                    <a href="<?= \App\Config\App::baseUrl('/admin/medical-records?patient_id=' . $a['patient_id']) ?>" style="font-weight: 700; color: #0f172a; text-decoration: none;" title="Klik untuk lihat Rekam Medis Pasien">
                                        <?= htmlspecialchars($a['patient_name']) ?>
                                    </a>
                                    <div style="font-size: 0.75rem; color: #64748b; white-space: nowrap;"><?= htmlspecialchars($a['patient_phone']) ?></div>
                                </td>
                                <td style="white-space: nowrap;">
                                    <span class="badge <?= $a['registration_source'] === 'walk_in' ? 'badge-walkin' : ($a['registration_source'] === 'whatsapp' ? 'badge-available' : 'badge-online') ?>">
                                        <?= strtoupper($a['registration_source']) ?>
                                    </span>
                                </td>
                                <td style="white-space: nowrap;">
                                    <span style="font-family: monospace; font-weight: 700; color: #334155; white-space: nowrap;">
                                        <?= htmlspecialchars($a['booking_code']) ?>
                                    </span>
                                </td>
                                <td style="white-space: nowrap;">
                                    <?php
                                        $sBadge = [
                                            'booked' => ['Booked', 'badge-online'],
                                            'checked_in' => ['Checked-in', 'badge-walkin'],
                                            'waiting' => ['Waiting', 'badge-walkin'],
                                            'called' => ['Called', 'badge-available'],
                                            'in_progress' => ['In Progress', 'badge-available'],
                                            'completed' => ['Completed', 'badge-break'],
                                            'cancelled' => ['Cancelled', 'badge-booked'],
                                            'no_show' => ['No Show', 'badge-break']
                                        ][$a['appointment_status']] ?? [$a['appointment_status'], 'badge-break'];
                                    ?>
                                    <div style="display: flex; flex-direction: column; gap: 0.25rem;">
                                        <span class="badge <?= $sBadge[1] ?>"><?= $sBadge[0] ?></span>
                                        <span class="badge" style="background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; font-size: 0.72rem; font-weight: 700; white-space: nowrap;">
                                            🛏️ <?= htmlspecialchars($a['room_name'] ?? 'Bed 01') ?>
                                        </span>
                                    </div>
                                </td>
                                <td style="text-align: right; white-space: nowrap;">
                                    <div style="display: inline-flex; gap: 0.35rem; justify-content: flex-end; align-items: center; white-space: nowrap; flex-wrap: nowrap;">
                                        <!-- Voice Call Audio Button -->
                                        <button type="button" class="btn btn-sm btn-secondary btn-voice-call" 
                                                data-id="<?= $a['id'] ?>"
                                                data-queue="<?= htmlspecialchars($a['queue_number']) ?>" 
                                                data-patient="<?= htmlspecialchars($a['patient_name']) ?>"
                                                data-room="<?= htmlspecialchars($a['room_name'] ?? 'Bed 01') ?>"
                                                title="Panggil Suara Antrean"
                                                style="white-space: nowrap; padding: 0.35rem 0.6rem; font-size: 0.78rem;">
                                            📢 Panggil
                                        </button>

                                        <!-- Open Medical Record (EMR) -->
                                        <a href="<?= \App\Config\App::baseUrl('/admin/medical-records?patient_id=' . $a['patient_id'] . '&appointment_id=' . $a['id']) ?>" 
                                           class="btn btn-sm btn-outline-success" 
                                           title="Buka Rekam Medis Pasien"
                                           style="white-space: nowrap; padding: 0.35rem 0.6rem; font-size: 0.78rem;">
                                            🩺 RM
                                        </a>

                                        <!-- Update Status Modal -->
                                        <button type="button" class="btn btn-sm btn-primary btn-update-status" 
                                                style="white-space: nowrap; padding: 0.35rem 0.6rem; font-size: 0.78rem;"
                                                data-booking='<?= json_encode([
                                            'id' => $a['id'],
                                            'patient_name' => $a['patient_name'],
                                            'booking_code' => $a['booking_code'],
                                            'queue_number' => $a['queue_number'],
                                            'slot_time' => substr($a['start_time'], 0, 5) . ' - ' . substr($a['end_time'], 0, 5) . ' WIB',
                                            'room_id' => $a['room_id'] ?? 1,
                                            'room_name' => $a['room_name'] ?? 'Bed 01',
                                            'occupied_in_slot' => $occupiedBedsPerSlot[substr($a['start_time'], 0, 5)] ?? [],
                                            'status' => $a['appointment_status']
                                        ]) ?>'>
                                            Kelola
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- WhatsApp Chat Handover / Takeover Panel (Staf & Admin) -->
    <?php require __DIR__ . '/../partials/whatsapp_handover_panel.php'; ?>

    <!-- Section B: Single Therapist Daily Calendar Timeline -->
    <div class="card" id="kalender-slot" style="scroll-margin-top: 80px;">
        <div class="card-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
            <div>
                <h3 style="font-size: 1.15rem; font-weight: 800; color: #0f172a; margin: 0;">
                    📅 Rincian Sisa Slot &amp; Kalender Jam Praktik: <?= htmlspecialchars($formattedDate) ?>
                </h3>
                <div style="font-size: 0.8rem; color: #64748b; margin-top: 0.25rem;">
                    Pantau kapasitas terisi &amp; sisa slot kosong (Online &amp; Walk-In) setiap interval jam. Ganti tanggal di filter atas untuk melihat hari lainnya.
                </div>
            </div>
            <span class="badge badge-available" style="font-size: 0.825rem; padding: 0.4rem 0.85rem; font-weight: 800;">
                Sisa Tanggal Ini: <?= $totalRemainingOnline + $totalRemainingWalkin ?> Slot Tersedia
            </span>
        </div>
        <div class="card-body">
            <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                <?php foreach ($slots as $slot): ?>
                    <?php
                        $status = $slot['status'];
                        $b = $slot['booking'];
                        $bColor = '#e2e8f0';
                        $bgRow = '#ffffff';

                        if ($status === 'booked') {
                            $bColor = '#059669';
                            $bgRow = '#ffffff';
                        } elseif ($status === 'walkin_reserved') {
                            $bColor = '#f59e0b';
                            $bgRow = '#fffdfa';
                        } elseif ($status === 'walkin_released') {
                            $bColor = '#3b82f6';
                            $bgRow = '#f0f9ff';
                        } elseif ($status === 'break') {
                            $bColor = '#94a3b8';
                            $bgRow = '#f8fafc';
                        }
                    ?>
                    <div style="border: 1px solid #e2e8f0; border-left: 6px solid <?= $bColor ?>; border-radius: 10px; padding: 1rem 1.25rem; background: <?= $bgRow ?>; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
                        <div style="min-width: 140px;">
                            <div style="font-size: 1.25rem; font-weight: 900; color: #0f172a; line-height: 1.1;">
                                <?= $slot['start_time'] ?> - <?= $slot['end_time'] ?> WIB
                            </div>
                            <div style="font-size: 0.75rem; color: #64748b; margin-top: 0.2rem;">Interval 60 Menit</div>
                        </div>

                        <div style="flex: 1; min-width: 200px;">
                            <?php if (!empty($slot['bookings'])): ?>
                                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.5rem; flex-wrap: wrap; gap: 0.5rem;">
                                    <div style="font-size: 0.85rem; font-weight: 800; color: #065f46;">
                                        👥 Terisi <?= $slot['total_booked'] ?> dari <?= $slot['quota_total'] ?> Kapasitas Sesi
                                        <span style="font-size: 0.75rem; font-weight: normal; color: #64748b;">(Online: <?= $slot['online_booked'] ?>/<?= $slot['quota_online'] ?> • Walk-in: <?= $slot['walkin_booked'] ?>/<?= $slot['quota_walkin'] ?>)</span>
                                    </div>
                                    <?php if ($slot['online_remaining'] > 0 || $slot['walkin_remaining'] > 0): ?>
                                        <span class="badge badge-available" style="font-size: 0.7rem;">
                                            Sisa: <?= $slot['online_remaining'] ?> Online, <?= $slot['walkin_remaining'] ?> Walk-in
                                        </span>
                                    <?php else: ?>
                                        <span class="badge badge-booked" style="font-size: 0.7rem;">Kapasitas Jam Ini Penuh</span>
                                    <?php endif; ?>
                                </div>

                                <div style="display: flex; flex-direction: column; gap: 0.5rem;">
                                    <?php foreach ($slot['bookings'] as $b): ?>
                                        <div style="display: flex; align-items: center; justify-content: space-between; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.5rem 0.75rem; gap: 0.75rem;">
                                            <div style="display: flex; align-items: center; gap: 0.6rem;">
                                                <span style="background: #e0f2fe; color: #0284c7; font-weight: 900; font-size: 0.85rem; padding: 2px 8px; border-radius: 6px;">
                                                    <?= htmlspecialchars($b['queue_number']) ?>
                                                </span>
                                                <div>
                                                    <div style="font-weight: 700; color: #0f172a; font-size: 0.95rem;">
                                                        <?= htmlspecialchars($b['patient_name']) ?>
                                                        <span style="font-size: 0.75rem; font-family: monospace; color: #64748b;">(<?= htmlspecialchars($b['booking_code']) ?>)</span>
                                                    </div>
                                                    <div style="font-size: 0.75rem; color: #64748b;">
                                                        Kanal: <strong><?= strtoupper($b['registration_source']) ?></strong> • Status: <strong style="text-transform: capitalize;"><?= htmlspecialchars($b['appointment_status']) ?></strong>
                                                    </div>
                                                </div>
                                            </div>
                                            <button type="button" class="btn btn-sm btn-primary btn-update-status" style="font-size: 0.75rem; padding: 0.25rem 0.6rem;" data-booking='<?= json_encode([
                                                'id' => $b['id'],
                                                'patient_name' => $b['patient_name'],
                                                'booking_code' => $b['booking_code'],
                                                'queue_number' => $b['queue_number'],
                                                'slot_time' => substr($slot['start_time'], 0, 5) . ' - ' . substr($slot['end_time'], 0, 5) . ' WIB',
                                                'status' => $b['appointment_status']
                                            ]) ?>'>
                                                Kelola
                                            </button>
                                        </div>
                                    <?php endforeach; ?>
                                </div>

                            <?php elseif ($status === 'walkin_reserved'): ?>
                                <div style="font-weight: 700; color: #92400e; font-size: 0.95rem;">
                                    ⭐ Slot Cadangan Walk-in (Khusus Pendaftaran di Tempat)
                                </div>
                                <div style="font-size: 0.8rem; color: #64748b;">
                                    Disediakan khusus untuk pasien datang langsung. Terbuka otomatis untuk online pada H-<?= \App\Models\Setting::get('walkin_release_hours', '2') ?> jam sebelum slot.
                                </div>
                            <?php elseif ($status === 'walkin_released'): ?>
                                <div style="font-weight: 700; color: #0284c7; font-size: 0.95rem;">
                                    🔓 Slot Walk-in Terbuka untuk Online (Sudah Mencapai Batas Cutoff)
                                </div>
                                <div style="font-size: 0.8rem; color: #64748b;">
                                    Pasien online maupun walk-in dapat mengambil slot ini (Kapasitas: <?= $slot['quota_online'] ?> Online + <?= $slot['quota_walkin'] ?> Walk-in).
                                </div>
                            <?php elseif ($status === 'available'): ?>
                                <div style="font-weight: 800; color: #166534; font-size: 0.95rem;">
                                    🟢 Slot Masih Kosong — Tersedia Penuh
                                </div>
                                <div style="font-size: 0.8rem; color: #64748b;">
                                    Kapasitas: <strong><?= $slot['quota_online'] ?> Online</strong> + <strong><?= $slot['quota_walkin'] ?> Walk-in</strong>. Tersedia untuk pendaftaran Website, WhatsApp, dan Walk-in.
                                </div>
                            <?php elseif ($status === 'break'): ?>
                                <div style="font-weight: 700; color: #475569; font-size: 0.95rem;">
                                    ☕ Waktu Istirahat Dokter Terapis
                                </div>
                                <div style="font-size: 0.8rem; color: #64748b;">
                                    Waktu istirahat makan siang, sholat, dan sterilisasi alat.
                                </div>
                            <?php endif; ?>
                        </div>

                        <div>
                            <?php if (empty($slot['bookings']) && ($status === 'available' || str_starts_with($status, 'walkin'))): ?>
                                <span class="badge <?= $status === 'walkin_reserved' ? 'badge-walkin' : 'badge-available' ?>" style="font-size: 0.78rem; padding: 0.35rem 0.75rem; font-weight: 700;">
                                    <?= $status === 'walkin_reserved' ? '⭐ Cadangan Walk-in' : 'Sisa: ' . $slot['quota_online'] . ' Online, ' . $slot['quota_walkin'] . ' Walk-in' ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

</div>
