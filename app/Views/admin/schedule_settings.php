<div class="container" style="max-width: 1040px;">
    
    <div style="margin-bottom: 1.5rem;">
        <h1 style="font-size: 1.5rem; font-weight: 800; color: #0f172a;">Pengaturan Jadwal Operasional, Interval &amp; Dokter Penanggung Jawab</h1>
        <p style="color: #64748b; font-size: 0.9rem;">
            Hubungkan aturan jadwal praktik dengan <strong>Dokter Utama</strong> atau <strong>Asisten Dokter</strong> yang menangani, sekaligus atur slot dan kuota Walk-In.
        </p>
    </div>

    <!-- 1. Doctor / Assistant Assignment Card -->
    <?php
        $dayNames = [
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
            0 => 'Minggu',
        ];
        $schedulesByDay = [];
        foreach ($schedules ?? [] as $sc) {
            $schedulesByDay[(int) $sc['day_of_week']] = $sc;
        }
        $selectedDefaultTherapistId = (int) ($settings['active_therapist_id'] ?? ($activeTherapist['id'] ?? 1));
    ?>
    <form action="<?= \App\Config\App::baseUrl('/admin/schedule-settings/save') ?>" method="POST" id="form-section-therapist">
        <input type="hidden" name="section" value="therapist_assignment">
        <div class="card" id="section-therapist" style="margin-bottom: 1.5rem; scroll-margin-top: 80px;">
            <div class="card-header">
                <h3 style="font-weight: 800; font-size: 1.1rem;">👩‍⚕️ Dokter / Asisten Penanggung Jawab Jadwal</h3>
                <span class="badge badge-available">Terhubung ke Booking &amp; TV</span>
            </div>
            <div class="card-body">
                <div class="form-group">
                    <label class="form-label">Dokter / Asisten Utama Penanggung Jawab (Default) *</label>
                    <select name="active_therapist_id" class="form-control" required style="max-width: 520px; font-weight: 700;">
                        <?php foreach ($therapists ?? [] as $t): ?>
                            <?php if ((int) ($t['is_active'] ?? 1) !== 1 && (int) $t['id'] !== $selectedDefaultTherapistId) continue; ?>
                            <option value="<?= (int) $t['id'] ?>" <?= (int) $t['id'] === $selectedDefaultTherapistId ? 'selected' : '' ?>>
                                <?= htmlspecialchars($t['name']) ?> — <?= htmlspecialchars($t['title']) ?><?= (int) ($t['is_active'] ?? 1) === 0 ? ' (Nonaktif)' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small style="color: #64748b; font-size: 0.78rem; display: block; margin-top: 0.35rem;">
                        Dipakai sebagai penanggung jawab bawaan pada halaman Booking Online, WhatsApp Bot, Resepsionis, dan Monitor TV (kecuali ada jadwal khusus per hari di bawah).
                    </small>
                </div>

                <div style="margin-top: 1.25rem;">
                    <label class="form-label" style="margin-bottom: 0.5rem;">Penugasan per Hari (Opsional — mis. jika Asisten dr. Lenny menangani di hari tertentu):</label>
                    <div class="table-responsive">
                        <table class="table" style="font-size: 0.875rem;">
                            <thead>
                                <tr>
                                    <th style="width: 120px;">Hari</th>
                                    <th style="width: 130px;">Status Praktik</th>
                                    <th>Dokter / Asisten yang Menangani</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($dayNames as $dow => $dayLabel): ?>
                                    <?php
                                        $sc = $schedulesByDay[$dow] ?? ['therapist_id' => null, 'is_active' => ($dow === 0 ? 0 : 1)];
                                        $dayTid = (int) ($sc['therapist_id'] ?? 0);
                                        $dayAct = (int) ($sc['is_active'] ?? 1) === 1;
                                    ?>
                                    <tr>
                                        <td><strong><?= $dayLabel ?></strong></td>
                                        <td>
                                            <label style="display: inline-flex; align-items: center; gap: 0.45rem; cursor: pointer; font-weight: 600;">
                                                <input type="checkbox" name="day_active[<?= $dow ?>]" value="1" <?= $dayAct ? 'checked' : '' ?> style="width: 16px; height: 16px; accent-color: #059669;">
                                                <span><?= $dayAct ? 'Buka' : 'Libur' ?></span>
                                            </label>
                                        </td>
                                        <td>
                                            <select name="day_therapist[<?= $dow ?>]" class="form-control" style="padding: 0.45rem 0.65rem; max-width: 440px;">
                                                <option value="">-- Ikuti Dokter Utama Default --</option>
                                                <?php foreach ($therapists ?? [] as $t): ?>
                                                    <?php if ((int) ($t['is_active'] ?? 1) !== 1 && (int) $t['id'] !== $dayTid) continue; ?>
                                                    <option value="<?= (int) $t['id'] ?>" <?= $dayTid === (int) $t['id'] ? 'selected' : '' ?>>
                                                        <?= htmlspecialchars($t['name']) ?> (<?= htmlspecialchars($t['title']) ?>)
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div style="padding: 1rem 1.5rem; background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
                <div style="font-size: 0.825rem; color: #64748b;">
                    💡 Simpan perubahan dokter penanggung jawab default dan status operasional hari praktik.
                </div>
                <button type="submit" class="btn btn-primary" style="padding: 0.65rem 1.5rem; font-weight: 700; display: inline-flex; align-items: center; gap: 0.5rem;">
                    💾 Simpan Penanggung Jawab &amp; Jadwal Hari
                </button>
            </div>
        </div>
    </form>
        
    <!-- 2. Operasional & Interval Card -->
    <form action="<?= \App\Config\App::baseUrl('/admin/schedule-settings/save') ?>" method="POST" id="form-section-operational">
        <input type="hidden" name="section" value="operational_hours">
        <div class="card" id="section-operational" style="margin-bottom: 1.5rem; scroll-margin-top: 80px;">
            <div class="card-header">
                <h3 style="font-weight: 800; font-size: 1.1rem;">Jam Operasional & Interval Terapis</h3>
                <span class="badge badge-online">Single Therapist Scheduling</span>
            </div>
            <div class="card-body">
                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Jam Buka Praktik (Default) *</label>
                        <input type="time" name="operational_start" id="default_op_start" class="form-control" value="<?= htmlspecialchars($settings['operational_start'] ?? '08:00') ?>" required>
                        <small style="color: #64748b; font-size: 0.75rem;">Acuan bawaan awal pelayanan terapis.</small>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Jam Tutup Praktik (Default) *</label>
                        <input type="time" name="operational_end" id="default_op_end" class="form-control" value="<?= htmlspecialchars($settings['operational_end'] ?? '17:00') ?>" required>
                        <small style="color: #64748b; font-size: 0.75rem;">Acuan bawaan batas akhir sesi terakhir selesai.</small>
                    </div>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Mulai Waktu Istirahat (Default)</label>
                        <input type="time" name="break_start" id="default_break_start" class="form-control" value="<?= htmlspecialchars($settings['break_start'] ?? '12:00') ?>">
                        <small style="color: #64748b; font-size: 0.75rem;">Slot pada jam ini otomatis ditutup untuk istirahat terapis.</small>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Selesai Waktu Istirahat (Default)</label>
                        <input type="time" name="break_end" id="default_break_end" class="form-control" value="<?= htmlspecialchars($settings['break_end'] ?? '13:00') ?>">
                        <small style="color: #64748b; font-size: 0.75rem;">Praktik dimulai kembali setelah jam ini.</small>
                    </div>
                </div>

                <!-- Per-Day Custom Operational Hours Table (Senin - Minggu) -->
                <div style="background: #f8fafc; border: 1.5px solid #cbd5e1; border-radius: 12px; padding: 1rem 1.25rem; margin-top: 0.5rem; margin-bottom: 1.25rem;">
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 0.75rem;">
                        <div>
                            <div style="font-weight: 800; color: #0f172a; font-size: 0.95rem; display: flex; align-items: center; gap: 0.4rem;">
                                <span>📅</span> Jam Buka, Tutup &amp; Istirahat per Hari (Senin – Minggu)
                            </div>
                            <div style="font-size: 0.78rem; color: #64748b; margin-top: 2px;">
                                Atur jam praktik yang berbeda untuk setiap hari (misal: Senin–Jumat 07:00–17:00, Sabtu 07:00–12:00, Minggu Libur).
                            </div>
                        </div>
                        <button type="button" id="btnApplyDefaultHoursAllDays" class="btn btn-sm btn-secondary" style="font-size: 0.76rem; font-weight: 700; white-space: nowrap;">
                            ⚡ Samakan Semua Hari dgn Jam Default
                        </button>
                    </div>

                    <div class="table-responsive">
                        <table class="table" style="font-size: 0.85rem; margin-bottom: 0; background: #ffffff; border-radius: 8px; overflow: hidden;">
                            <thead style="background: #f1f5f9;">
                                <tr>
                                    <th style="width: 110px;">Hari</th>
                                    <th style="width: 115px;">Status</th>
                                    <th style="min-width: 125px;">Jam Buka *</th>
                                    <th style="min-width: 125px;">Jam Tutup *</th>
                                    <th style="min-width: 125px;">Istirahat Mulai</th>
                                    <th style="min-width: 125px;">Istirahat Selesai</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($dayNames as $dow => $dayLabel):
                                    $sc = $schedulesByDay[$dow] ?? [];
                                    $dActive = isset($sc['is_active']) ? ((int) $sc['is_active'] === 1) : ($dow !== 0);
                                    $dStart = substr((string)($sc['start_time'] ?? ($settings['operational_start'] ?? '08:00')), 0, 5);
                                    $dEnd = substr((string)($sc['end_time'] ?? ($settings['operational_end'] ?? '17:00')), 0, 5);
                                    $dBreakStart = substr((string)($sc['break_start'] ?? ($settings['break_start'] ?? '12:00')), 0, 5);
                                    $dBreakEnd = substr((string)($sc['break_end'] ?? ($settings['break_end'] ?? '13:00')), 0, 5);
                                ?>
                                    <tr class="day-hours-row" data-dow="<?= $dow ?>" style="<?= !$dActive ? 'background: #fef2f2; opacity: 0.72;' : '' ?>">
                                        <td><strong><?= $dayLabel ?></strong></td>
                                        <td>
                                            <label style="display: inline-flex; align-items: center; gap: 0.4rem; cursor: pointer; font-weight: 700; color: <?= $dActive ? '#059669' : '#dc2626' ?>;">
                                                <input type="checkbox" name="day_op_active[<?= $dow ?>]" class="day-op-active-chk" value="1" <?= $dActive ? 'checked' : '' ?> style="width: 16px; height: 16px; accent-color: #059669;">
                                                <span><?= $dActive ? 'Buka' : 'Libur' ?></span>
                                            </label>
                                        </td>
                                        <td>
                                            <input type="time" name="day_start_time[<?= $dow ?>]" class="form-control day-start-input" value="<?= htmlspecialchars($dStart) ?>" required style="padding: 0.35rem 0.5rem; font-size: 0.84rem; font-weight: 700;">
                                        </td>
                                        <td>
                                            <input type="time" name="day_end_time[<?= $dow ?>]" class="form-control day-end-input" value="<?= htmlspecialchars($dEnd) ?>" required style="padding: 0.35rem 0.5rem; font-size: 0.84rem; font-weight: 700;">
                                        </td>
                                        <td>
                                            <input type="time" name="day_break_start[<?= $dow ?>]" class="form-control day-bstart-input" value="<?= htmlspecialchars($dBreakStart) ?>" style="padding: 0.35rem 0.5rem; font-size: 0.84rem;">
                                        </td>
                                        <td>
                                            <input type="time" name="day_break_end[<?= $dow ?>]" class="form-control day-bend-input" value="<?= htmlspecialchars($dBreakEnd) ?>" style="padding: 0.35rem 0.5rem; font-size: 0.84rem;">
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Durasi / Interval Pelayanan (Menit) *</label>
                        <select name="slot_interval_minutes" class="form-control" required>
                            <option value="30" <?= ($settings['slot_interval_minutes'] ?? '60') == '30' ? 'selected' : '' ?>>30 Menit</option>
                            <option value="45" <?= ($settings['slot_interval_minutes'] ?? '60') == '45' ? 'selected' : '' ?>>45 Menit</option>
                            <option value="60" <?= ($settings['slot_interval_minutes'] ?? '60') == '60' ? 'selected' : '' ?>>60 Menit (1 Jam - Standar Akupunktur)</option>
                            <option value="90" <?= ($settings['slot_interval_minutes'] ?? '60') == '90' ? 'selected' : '' ?>>90 Menit</option>
                        </select>
                        <small style="color: #64748b; font-size: 0.75rem;">Durasi sesi tindakan per interval waktu pelayanan.</small>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Maksimal Hari Booking ke Depan *</label>
                        <input type="number" name="max_advance_booking_days" class="form-control" value="<?= htmlspecialchars($settings['max_advance_booking_days'] ?? '14') ?>" min="1" max="90" required>
                        <small style="color: #64748b; font-size: 0.75rem;">Pasien hanya dapat memesan hingga N hari ke depan.</small>
                    </div>
                </div>

                <!-- Multi-Capacity Quota Configuration per Hour Slot -->
                <div style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 10px; padding: 1.25rem; margin-top: 1rem; margin-bottom: 1rem;">
                    <div style="font-weight: 800; color: #166534; font-size: 0.95rem; margin-bottom: 0.25rem; display: flex; align-items: center; gap: 0.5rem;">
                        <span>👥 Kapasitas &amp; Kuota Pasien per Jam (Multi-Slot Sesi)</span>
                        <span class="badge badge-available" style="font-size: 0.7rem;">Multi-Capacity</span>
                    </div>
                    <div style="font-size: 0.8rem; color: #15803d; margin-bottom: 1rem;">
                        Atur berapa banyak pasien yang dapat ditangani dalam setiap 1 jam interval (misal: jam 08:00 - 09:00). Slot baru berstatus <strong>Penuh</strong> jika kuota online telah mencapai batas maksimal.
                    </div>

                    <div class="grid-2">
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label" style="color: #14532d; font-weight: 700;">Kuota Booking Online per Jam *</label>
                            <input type="number" name="quota_online_per_slot" class="form-control" value="<?= htmlspecialchars($settings['quota_online_per_slot'] ?? '8') ?>" min="1" max="50" required style="background: #ffffff;">
                            <small style="color: #166534; font-size: 0.75rem; display: block; margin-top: 0.25rem;">
                                Maksimal pasien yang dapat mendaftar via Website &amp; WhatsApp per sesi jam (Rekomendasi: 8 slot).
                            </small>
                        </div>

                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label" style="color: #14532d; font-weight: 700;">Kuota Pasien Walk-In per Jam *</label>
                            <input type="number" name="quota_walkin_per_slot" class="form-control" value="<?= htmlspecialchars($settings['quota_walkin_per_slot'] ?? '3') ?>" min="0" max="50" required style="background: #ffffff;">
                            <small style="color: #166534; font-size: 0.75rem; display: block; margin-top: 0.25rem;">
                                Cadangan pasien datang langsung (meja resepsionis) per sesi jam (Rekomendasi: 3 slot).
                            </small>
                        </div>
                    </div>

                    <div style="margin-top: 0.75rem; font-size: 0.75rem; color: #166534; background: #dcfce7; padding: 0.4rem 0.75rem; border-radius: 6px;">
                        ✨ Total kapasitas per jam: <strong><?= (int) ($settings['quota_online_per_slot'] ?? 8) ?> Online + <?= (int) ($settings['quota_walkin_per_slot'] ?? 3) ?> Walk-in = <?= (int) ($settings['quota_online_per_slot'] ?? 8) + (int) ($settings['quota_walkin_per_slot'] ?? 3) ?> Pasien per Sesi</strong>.
                    </div>
                </div>
            </div>
            <div style="padding: 1rem 1.5rem; background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
                <div style="font-size: 0.825rem; color: #64748b;">
                    💡 Simpan perubahan jam operasional buka/tutup, durasi interval sesi, dan alokasi kuota per jam.
                </div>
                <button type="submit" class="btn btn-primary" style="padding: 0.65rem 1.5rem; font-weight: 700; display: inline-flex; align-items: center; gap: 0.5rem;">
                    💾 Simpan Jam Operasional &amp; Kuota Sesi
                </button>
            </div>
        </div>
    </form>

    <!-- 3. Walk-in Quota & Automatic Release Card -->
    <form action="<?= \App\Config\App::baseUrl('/admin/schedule-settings/save') ?>" method="POST" id="form-section-walkin">
        <input type="hidden" name="section" value="walkin_rules">
        <div class="card" id="section-walkin" style="margin-bottom: 2rem; scroll-margin-top: 80px;">
            <div class="card-header">
                <h3 style="font-weight: 800; font-size: 1.1rem;">Kuota Khusus Walk-In & Aturan Pelepasan Otomatis</h3>
                <span class="badge badge-walkin">Walk-in Management</span>
            </div>
            <div class="card-body">
                
                <div class="form-group">
                    <label class="form-label">Batas Waktu Pelepasan Slot Walk-in ke Online (Jam) *</label>
                    <input type="number" name="walkin_release_hours" class="form-control" value="<?= htmlspecialchars($settings['walkin_release_hours'] ?? '2') ?>" min="1" max="24" required style="max-width: 250px;">
                    <p style="color: #64748b; font-size: 0.85rem; margin-top: 0.4rem;">
                        Jika slot walk-in belum dipesan oleh petugas dan waktu tersisa kurang dari <strong><?= htmlspecialchars($settings['walkin_release_hours'] ?? '2') ?> jam</strong> sebelum jadwal, slot tersebut akan <strong>otomatis dibuka</strong> untuk pendaftaran pasien online (Web & WhatsApp) agar utilitas dokter terapis optimal.
                    </p>
                </div>

                <div class="form-group" style="margin-top: 1.5rem; margin-bottom: 0;">
                    <label class="form-label">Pilih Jam yang Dicadangkan Khusus Walk-In:</label>
                    <p style="color: #64748b; font-size: 0.85rem; margin-bottom: 0.75rem;">
                        Centang jam di bawah ini untuk mengunci slot agar hanya bisa didaftarkan oleh resepsionis di meja klinik (kecuali sudah melewati batas waktu rilis otomatis).
                    </p>

                    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 0.75rem;">
                        <?php 
                            $possibleHours = ['08:00', '09:00', '10:00', '11:00', '13:00', '14:00', '15:00', '16:00'];
                            foreach ($possibleHours as $h):
                                $checked = in_array($h, $walkinSlots) ? 'checked' : '';
                        ?>
                            <label style="display: flex; align-items: center; gap: 0.5rem; padding: 0.75rem 1rem; border: 1px solid #e2e8f0; border-radius: 8px; background: #fffbeb; cursor: pointer; font-size: 0.925rem; font-weight: 700;">
                                <input type="checkbox" name="walkin_slots[]" value="<?= $h ?>" <?= $checked ?> style="width: 18px; height: 18px;">
                                <span><?= $h ?> WIB</span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

            </div>
            <div style="padding: 1rem 1.5rem; background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
                <div style="font-size: 0.825rem; color: #64748b;">
                    💡 Simpan perubahan batas waktu pelepasan otomatis dan jam yang dikunci khusus pasien datang langsung.
                </div>
                <button type="submit" class="btn btn-primary" style="padding: 0.65rem 1.5rem; font-weight: 700; display: inline-flex; align-items: center; gap: 0.5rem;">
                    💾 Simpan Aturan Kuota Walk-In
                </button>
            </div>
        </div>
    </form>

    <!-- Manage Doctors & Assistants List -->
    <div class="card" id="section-therapists-crud" style="margin-bottom: 2rem; scroll-margin-top: 80px;">
        <div class="card-header">
            <h3 style="font-weight: 800; font-size: 1.1rem;">🩺 Daftar Dokter &amp; Asisten Dokter</h3>
            <span class="badge badge-online"><?= count($therapists ?? []) ?> Terdaftar</span>
        </div>
        <div class="card-body">
            <p style="font-size: 0.85rem; color: #64748b; margin-bottom: 1rem;">
                Tambahkan dokter atau asisten dokter (misalnya asisten dr. Lenny Tandya) di sini agar dapat dipilih sebagai penanggung jawab jadwal di atas.
            </p>

            <div class="table-responsive" style="margin-bottom: 1.5rem;">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Nama Dokter / Asisten</th>
                            <th>Jabatan / Peran</th>
                            <th>SIP / STR</th>
                            <th>Akun Login</th>
                            <th>Status</th>
                            <th style="text-align: right;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($therapists ?? [] as $t): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($t['name']) ?></strong></td>
                                <td><?= htmlspecialchars($t['title']) ?></td>
                                <td style="font-family: monospace; font-size: 0.82rem;"><?= htmlspecialchars($t['sip_number'] ?: '-') ?></td>
                                <td style="font-size: 0.82rem; color: #475569;">
                                    <?= !empty($t['user_email']) ? htmlspecialchars($t['user_email']) . ' (' . strtoupper($t['user_role']) . ')' : '<span style="color:#94a3b8;">Tanpa akun login</span>' ?>
                                </td>
                                <td>
                                    <span class="badge <?= (int) ($t['is_active'] ?? 1) === 1 ? 'badge-available' : 'badge-break' ?>">
                                        <?= (int) ($t['is_active'] ?? 1) === 1 ? 'Aktif' : 'Nonaktif' ?>
                                    </span>
                                </td>
                                <td style="text-align: right;">
                                    <button type="button" class="btn btn-sm btn-secondary btn-edit-therapist"
                                            data-therapist='<?= htmlspecialchars(json_encode([
                                                'id' => (int) $t['id'],
                                                'name' => $t['name'],
                                                'title' => $t['title'],
                                                'sip_number' => $t['sip_number'] ?? '',
                                                'user_id' => (int) ($t['user_id'] ?? 0),
                                                'is_active' => (int) ($t['is_active'] ?? 1),
                                            ]), ENT_QUOTES, 'UTF-8') ?>'>
                                        ✏️ Edit
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <form action="<?= \App\Config\App::baseUrl('/admin/therapists/save') ?>" method="POST" id="therapistForm" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 1.25rem;">
                <input type="hidden" name="therapist_id" id="th_id" value="0">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 1rem;">
                    <h4 id="th_form_title" style="font-weight: 800; font-size: 1rem; color: #0f172a; margin: 0;">➕ Tambah Dokter / Asisten Dokter Baru</h4>
                    <button type="button" id="th_reset_btn" class="btn btn-sm btn-secondary" style="display: none;">Batal Edit</button>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Nama Lengkap &amp; Gelar *</label>
                        <input type="text" name="name" id="th_name" class="form-control" placeholder="cth: Asisten dr. Lenny / dr. ... / Ns. ..." required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Jabatan / Peran *</label>
                        <input type="text" name="title" id="th_title" class="form-control" placeholder="cth: Asisten Dokter Akupunktur" required>
                    </div>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">No. SIP / STR (Opsional)</label>
                        <input type="text" name="sip_number" id="th_sip" class="form-control" placeholder="cth: STR.446/...">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Hubungkan ke Akun Login Dokter/Fisio (Opsional)</label>
                        <select name="user_id" id="th_user_id" class="form-control">
                            <option value="0">-- Tidak dihubungkan ke akun login --</option>
                            <?php foreach ($dokterUsers ?? [] as $du): ?>
                                <option value="<?= (int) $du['id'] ?>">
                                    <?= htmlspecialchars($du['name']) ?> (<?= htmlspecialchars($du['email']) ?> • <?= strtoupper($du['role']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-top: 0.25rem;">
                    <label style="display: inline-flex; align-items: center; gap: 0.5rem; cursor: pointer; font-weight: 700; font-size: 0.9rem;">
                        <input type="checkbox" name="is_active" id="th_active" value="1" checked style="width: 17px; height: 17px; accent-color: #059669;">
                        <span>Aktif (Bisa dipilih di aturan jadwal)</span>
                    </label>
                    <button type="submit" class="btn btn-primary">
                        💾 Simpan Data Dokter / Asisten
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const idEl = document.getElementById('th_id');
    const nameEl = document.getElementById('th_name');
    const titleEl = document.getElementById('th_title');
    const sipEl = document.getElementById('th_sip');
    const userEl = document.getElementById('th_user_id');
    const activeEl = document.getElementById('th_active');
    const headingEl = document.getElementById('th_form_title');
    const resetBtn = document.getElementById('th_reset_btn');
    const formEl = document.getElementById('therapistForm');

    function resetTherapistForm() {
        idEl.value = '0';
        nameEl.value = '';
        titleEl.value = '';
        sipEl.value = '';
        userEl.value = '0';
        activeEl.checked = true;
        headingEl.textContent = '➕ Tambah Dokter / Asisten Dokter Baru';
        resetBtn.style.display = 'none';
    }

    document.querySelectorAll('.btn-edit-therapist').forEach(btn => {
        btn.addEventListener('click', () => {
            const data = JSON.parse(btn.getAttribute('data-therapist') || '{}');
            idEl.value = data.id || 0;
            nameEl.value = data.name || '';
            titleEl.value = data.title || '';
            sipEl.value = data.sip_number || '';
            userEl.value = data.user_id || 0;
            activeEl.checked = Number(data.is_active ?? 1) === 1;
            headingEl.textContent = '✏️ Edit Data: ' + (data.name || '');
            resetBtn.style.display = 'inline-flex';
            formEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
        });
    });

    if (resetBtn) {
        resetBtn.addEventListener('click', resetTherapistForm);
    }

    // Dynamic toggle text for day_active checkboxes (Buka / Libur)
    document.querySelectorAll('input[name^="day_active"]').forEach(function(cb) {
        cb.addEventListener('change', function() {
            const labelSpan = this.parentElement ? this.parentElement.querySelector('span') : null;
            if (labelSpan) {
                labelSpan.textContent = this.checked ? 'Buka' : 'Libur';
            }
        });
    });

    // Dynamic toggle style & label for per-day operational hours status checkboxes
    document.querySelectorAll('.day-op-active-chk').forEach(function(cb) {
        cb.addEventListener('change', function() {
            const label = this.closest('label');
            const labelSpan = label ? label.querySelector('span') : null;
            const row = this.closest('tr');
            if (labelSpan) {
                labelSpan.textContent = this.checked ? 'Buka' : 'Libur';
            }
            if (label) {
                label.style.color = this.checked ? '#059669' : '#dc2626';
            }
            if (row) {
                row.style.background = this.checked ? '#ffffff' : '#fef2f2';
                row.style.opacity = this.checked ? '1' : '0.72';
            }
        });
    });

    // Apply default operational & break hours to all 7 days in one click
    const btnApplyAll = document.getElementById('btnApplyDefaultHoursAllDays');
    if (btnApplyAll) {
        btnApplyAll.addEventListener('click', function() {
            const defStart = document.getElementById('default_op_start')?.value || '08:00';
            const defEnd = document.getElementById('default_op_end')?.value || '17:00';
            const defBStart = document.getElementById('default_break_start')?.value || '12:00';
            const defBEnd = document.getElementById('default_break_end')?.value || '13:00';

            document.querySelectorAll('.day-start-input').forEach(el => { el.value = defStart; });
            document.querySelectorAll('.day-end-input').forEach(el => { el.value = defEnd; });
            document.querySelectorAll('.day-bstart-input').forEach(el => { el.value = defBStart; });
            document.querySelectorAll('.day-bend-input').forEach(el => { el.value = defBEnd; });

            btnApplyAll.textContent = '✓ Diterapkan ke Semua Hari';
            setTimeout(() => {
                btnApplyAll.textContent = '⚡ Samakan Semua Hari dgn Jam Default';
            }, 1800);
        });
    }
});
</script>

