<div style="margin-top: 1rem;">

    <!-- Dashboard Header with Direct Walk-in Action -->
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.5rem;">
        <div>
            <div style="display: flex; align-items: center; gap: 0.65rem;">
                <span style="font-size: 1.85rem;">📊</span>
                <h1 style="font-size: 1.6rem; font-weight: 800; color: #0f172a; margin: 0;">
                    Dashboard Resepsionis &amp; Antrean Pasien
                </h1>
            </div>
            <p style="font-size: 0.9rem; color: #64748b; margin-top: 0.25rem;">
                Pantau antrean pasien harian, check-in kode booking, panggil suara antrean, dan kelola alokasi bed tindakan.
            </p>
        </div>
        <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
            <a href="<?= \App\Config\App::baseUrl('/receptionist/timetable') ?>" class="btn btn-primary" style="font-weight: 800; font-size: 0.92rem; padding: 0.6rem 1.25rem; background: #059669; border-color: #059669;">
                <span>🗓️</span> Jadwal Matriks (Hari × Jam)
            </a>
            <a href="<?= \App\Config\App::baseUrl('/receptionist/walkin?date=' . urlencode($selectedDate)) ?>" class="btn btn-warning" style="font-weight: 800; font-size: 0.92rem; padding: 0.6rem 1.25rem; box-shadow: 0 2px 6px rgba(217, 119, 6, 0.3);">
                <span>➕</span> Meja Pendaftaran Walk-in
            </a>
            <a href="<?= \App\Config\App::baseUrl('/display') ?>" target="_blank" class="btn btn-secondary" style="font-weight: 700; font-size: 0.92rem; padding: 0.6rem 1.15rem; color: #0284c7;">
                <span>📺</span> Layar TV Antrean ↗
            </a>
        </div>
    </div>

    <!-- Top Stats Banner -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 1.5rem;">
        <div class="card" style="padding: 1.25rem; border-left: 4px solid #059669; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
            <div style="font-size: 0.75rem; color: #64748b; font-weight: 700; text-transform: uppercase;">Total Pasien Hari Ini</div>
            <div style="font-size: 2.25rem; font-weight: 900; color: #0f172a; line-height: 1.1; margin: 0.35rem 0;"><?= $stats['total'] ?></div>
            <div style="font-size: 0.82rem; color: #64748b; font-weight: 600;">
                <span style="color: #3b82f6;"><?= $stats['website'] ?> Web</span> • 
                <span style="color: #10b981;"><?= $stats['whatsapp'] ?> WA</span> • 
                <span style="color: #f59e0b;"><?= $stats['walk_in'] ?> Walk-in</span>
            </div>
        </div>
        <div class="card" style="padding: 1.25rem; border-left: 4px solid #d97706; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
            <div style="font-size: 0.75rem; color: #64748b; font-weight: 700; text-transform: uppercase;">Menunggu di Ruang Tunggu</div>
            <div style="font-size: 2.25rem; font-weight: 900; color: #d97706; line-height: 1.1; margin: 0.35rem 0;"><?= $stats['waiting'] ?></div>
            <div style="font-size: 0.82rem; color: #64748b; font-weight: 600;">Pasien siap dipanggil ke bed</div>
        </div>
        <div class="card" style="padding: 1.25rem; border-left: 4px solid #0284c7; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
            <div style="font-size: 0.75rem; color: #64748b; font-weight: 700; text-transform: uppercase;">Sedang Tindakan</div>
            <div style="font-size: 2.25rem; font-weight: 900; color: #0284c7; line-height: 1.1; margin: 0.35rem 0;"><?= $stats['in_progress'] ?></div>
            <div style="font-size: 0.82rem; color: #64748b; font-weight: 600;">Terapis &amp; Pasien di ruangan</div>
        </div>
        <div class="card" style="padding: 1.25rem; border-left: 4px solid #16a34a; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
            <div style="font-size: 0.75rem; color: #64748b; font-weight: 700; text-transform: uppercase;">Selesai Terapi</div>
            <div style="font-size: 2.25rem; font-weight: 900; color: #16a34a; line-height: 1.1; margin: 0.35rem 0;"><?= $stats['completed'] ?></div>
            <div style="font-size: 0.82rem; color: #64748b; font-weight: 600;">Pelayanan terapi tuntas</div>
        </div>
    </div>

    <!-- Quick Check-in & Date Header Bar -->
    <div class="card" style="margin-bottom: 1.5rem; padding: 1.25rem 1.5rem; background: white; border-radius: 12px;">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            
            <!-- Quick Check-in by QR / Booking Code -->
            <form action="<?= \App\Config\App::baseUrl('/receptionist/check-in') ?>" method="POST" style="display: flex; gap: 0.65rem; align-items: center; flex: 1; max-width: 520px; min-width: 280px;">
                <input type="hidden" name="date" value="<?= htmlspecialchars($selectedDate) ?>">
                <div style="position: relative; flex: 1; width: 100%;">
                    <input type="text" name="booking_code" class="form-control" placeholder="Scan QR / Ketik Kode Booking (KJ-001)..." required style="font-size: 0.95rem; font-weight: 600; padding-left: 2.5rem; height: 42px; border-radius: 8px;">
                    <span style="position: absolute; left: 0.85rem; top: 50%; transform: translateY(-50%); font-size: 1.15rem;">📷</span>
                </div>
                <button type="submit" class="btn btn-primary" style="white-space: nowrap; height: 42px; padding: 0 1.25rem; font-weight: 700;">
                    Check-in Pasien
                </button>
            </form>

            <!-- Date Selector & Shortcuts -->
            <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
                <form method="GET" action="<?= \App\Config\App::baseUrl('/receptionist') ?>" style="display: flex; align-items: center; gap: 0.5rem;">
                    <label style="font-size: 0.85rem; font-weight: 700; color: #475569; white-space: nowrap;">Pilih Tanggal:</label>
                    <input type="date" name="date" value="<?= htmlspecialchars($selectedDate) ?>" class="form-control" style="width: auto; padding: 0.45rem 0.85rem; height: 42px; border-radius: 8px; font-weight: 600;" onchange="this.form.submit()">
                    <a href="<?= \App\Config\App::baseUrl('/receptionist?date=' . date('Y-m-d')) ?>" class="btn btn-secondary" style="height: 42px; padding: 0 1rem; font-weight: 700;">Hari Ini</a>
                </form>
            </div>

        </div>
    </div>

    <!-- Full-Width Today's Queue List -->
    <div class="card" style="margin-bottom: 2rem; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); overflow: hidden;">
        <div class="card-header" style="background: #ffffff; padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
            <div>
                <h3 style="font-size: 1.15rem; font-weight: 800; color: #0f172a; margin: 0; display: flex; align-items: center; gap: 0.5rem;">
                    <span>📋</span> Antrean Pasien: <?= htmlspecialchars($formattedDate) ?> 
                    <span style="font-size: 0.9rem; font-weight: 700; color: #059669; background: #ecfdf5; padding: 2px 10px; border-radius: 999px; border: 1px solid #a7f3d0;">
                        <?= count($appointments) ?> Pasien
                    </span>
                </h3>
                <div style="font-size: 0.83rem; color: #64748b; margin-top: 0.2rem;">
                    Urutan berdasarkan jam pelayanan &amp; alokasi bed tindakan
                </div>
            </div>
            <div>
                <a href="<?= \App\Config\App::baseUrl('/receptionist/walkin?date=' . urlencode($selectedDate)) ?>" class="btn btn-sm btn-outline-success" style="font-weight: 700; display: inline-flex; align-items: center; gap: 0.35rem;">
                    <span>➕</span> Tambah Pasien Walk-in Baru
                </a>
            </div>
        </div>
        
        <div class="table-responsive">
            <table class="table" style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="background: #f8fafc; border-bottom: 2px solid #e2e8f0;">
                        <th style="padding: 0.65rem 0.65rem; width: 130px; font-weight: 800; color: #334155; font-size: 0.82rem; white-space: nowrap;">Jam</th>
                        <th style="padding: 0.65rem 0.65rem; width: 85px; font-weight: 800; color: #334155; font-size: 0.82rem; white-space: nowrap;">No. Antrean</th>
                        <th style="padding: 0.65rem 0.65rem; width: 170px; font-weight: 800; color: #334155; font-size: 0.82rem; white-space: nowrap;">Pasien</th>
                        <th style="padding: 0.65rem 0.65rem; width: 85px; font-weight: 800; color: #334155; font-size: 0.82rem; white-space: nowrap;">Kanal</th>
                        <th style="padding: 0.65rem 0.65rem; width: 80px; font-weight: 800; color: #334155; font-size: 0.82rem; white-space: nowrap;">Ruangan</th>
                        <th style="padding: 0.65rem 0.65rem; width: 95px; font-weight: 800; color: #334155; font-size: 0.82rem; white-space: nowrap;">Status</th>
                        <th style="padding: 0.65rem 0.75rem; width: 195px; text-align: right; font-weight: 800; color: #334155; font-size: 0.82rem; white-space: nowrap;">Aksi</th>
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
                            <td colspan="7" style="text-align: center; padding: 3.5rem 1.5rem; color: #64748b;">
                                <div style="font-size: 2.5rem; margin-bottom: 0.5rem;">📅</div>
                                <div style="font-weight: 700; font-size: 1.05rem; color: #334155;">Belum ada antrean terdaftar pada tanggal ini.</div>
                                <div style="font-size: 0.85rem; color: #94a3b8; margin-top: 0.25rem;">
                                    Gunakan tombol <a href="<?= \App\Config\App::baseUrl('/receptionist/walkin?date=' . urlencode($selectedDate)) ?>" style="color: #059669; font-weight: 700;">Meja Walk-in</a> untuk mendaftarkan pasien langsung di tempat.
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($appointments as $a): ?>
                            <tr style="border-bottom: 1px solid #f1f5f9; transition: background 0.15s ease;" onmouseover="this.style.background='#f8fafc'" onmouseout="this.style.background='white'">
                                <td style="padding: 0.65rem 0.65rem; vertical-align: middle; white-space: nowrap;">
                                    <strong style="color: #059669; font-size: 0.88rem; font-family: monospace; font-weight: 800; white-space: nowrap; display: inline-block;">
                                        <?= substr($a['start_time'], 0, 5) ?> - <?= substr($a['end_time'], 0, 5) ?> WIB
                                    </strong>
                                </td>
                                <td style="padding: 0.65rem 0.65rem; vertical-align: middle; white-space: nowrap;">
                                    <div style="font-size: 1.15rem; font-weight: 900; color: #0f172a; white-space: nowrap; line-height: 1.1;">
                                        <?= htmlspecialchars($a['queue_number']) ?>
                                    </div>
                                    <div style="font-size: 0.7rem; color: #64748b; font-family: monospace; white-space: nowrap; margin-top: 1px;">
                                        <?= htmlspecialchars($a['booking_code']) ?>
                                    </div>
                                </td>
                                <td style="padding: 0.65rem 0.65rem; vertical-align: middle; white-space: nowrap;">
                                    <div style="font-weight: 800; color: #0f172a; font-size: 0.92rem; line-height: 1.25; white-space: nowrap;">
                                        <?= htmlspecialchars($a['patient_name']) ?>
                                    </div>
                                    <div style="font-size: 0.76rem; color: #64748b; margin-top: 2px; white-space: nowrap;">
                                        📱 <?= htmlspecialchars($a['patient_phone']) ?>
                                    </div>
                                </td>
                                <td style="padding: 0.65rem 0.65rem; vertical-align: middle; white-space: nowrap;">
                                    <span class="badge <?= $a['registration_source'] === 'walk_in' ? 'badge-walkin' : ($a['registration_source'] === 'whatsapp' ? 'badge-available' : 'badge-online') ?>" style="font-size: 0.7rem; padding: 2px 7px; font-weight: 700;">
                                        <?= strtoupper($a['registration_source']) ?>
                                    </span>
                                </td>
                                <td style="padding: 0.65rem 0.65rem; vertical-align: middle; white-space: nowrap;">
                                    <div style="font-weight: 700; font-size: 0.85rem; color: #1e293b; display: flex; align-items: center; gap: 0.3rem;">
                                        <span>🛏️</span>
                                        <span><?= htmlspecialchars(str_replace(['Ruang Terapi Akupunktur ', 'Ruang '], '', $a['room_name'])) ?></span>
                                    </div>
                                </td>
                                <td style="padding: 0.65rem 0.65rem; vertical-align: middle; white-space: nowrap;">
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
                                    <span class="badge <?= $sBadge[1] ?>" style="font-size: 0.7rem; padding: 2px 8px; font-weight: 700;"><?= $sBadge[0] ?></span>
                                </td>
                                <td style="padding: 0.65rem 0.75rem; text-align: right; vertical-align: middle; white-space: nowrap;">
                                    <div style="display: inline-flex; gap: 0.25rem; justify-content: flex-end; align-items: center; white-space: nowrap;">
                                        <!-- Audio Voice Call Button -->
                                        <button type="button" class="btn btn-xs btn-secondary btn-voice-call" 
                                                data-id="<?= $a['id'] ?>"
                                                data-queue="<?= htmlspecialchars($a['queue_number']) ?>" 
                                                data-patient="<?= htmlspecialchars($a['patient_name']) ?>"
                                                data-room="<?= htmlspecialchars($a['room_name']) ?>" 
                                                title="Panggil Suara Antrean"
                                                style="padding: 0.32rem 0.5rem; font-size: 0.76rem; font-weight: 700; white-space: nowrap;">
                                            📢 Panggil
                                        </button>

                                        <!-- Status Update Modal Trigger -->
                                        <button type="button" class="btn btn-xs btn-primary btn-update-status" data-booking='<?= json_encode([
                                            'id' => $a['id'],
                                            'patient_name' => $a['patient_name'],
                                            'booking_code' => $a['booking_code'],
                                            'queue_number' => $a['queue_number'],
                                            'room_id' => $a['room_id'] ?? 1,
                                            'room_name' => $a['room_name'],
                                            'slot_time' => substr($a['start_time'], 0, 5) . ' - ' . substr($a['end_time'], 0, 5) . ' WIB',
                                            'occupied_in_slot' => $occupiedBedsPerSlot[substr($a['start_time'], 0, 5)] ?? [],
                                            'status' => $a['appointment_status']
                                        ]) ?>' style="padding: 0.32rem 0.5rem; font-size: 0.76rem; font-weight: 700; white-space: nowrap;">
                                            Kelola
                                        </button>

                                        <!-- Kasir POS & E-Nota Digital -->
                                        <a href="<?= \App\Config\App::baseUrl('/receptionist/cashier?patient_id=' . $a['patient_id'] . '&appointment_id=' . $a['id']) ?>" 
                                           class="btn btn-xs btn-success" 
                                           style="font-weight: 700; padding: 0.32rem 0.5rem; font-size: 0.76rem; white-space: nowrap;" 
                                           title="Proses Pembayaran Kasir &amp; E-Nota">
                                            🧾 Kasir
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- WhatsApp Chat Handover / Takeover Panel -->
    <?php require __DIR__ . '/../partials/whatsapp_handover_panel.php'; ?>

</div>
