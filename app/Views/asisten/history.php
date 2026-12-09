<div style="margin-top: 1rem;">
    <!-- Top Header -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
        <div>
            <h1 style="font-size: 1.55rem; font-weight: 900; color: #0f172a; display: flex; align-items: center; gap: 0.5rem; margin: 0;">
                <span>📋</span> Riwayat Log Aktivitas &amp; Tindakan Asisten
            </h1>
            <p style="font-size: 0.92rem; color: #64748b; margin-top: 0.25rem; margin-bottom: 0;">
                Daftar seluruh tindakan dan catatan kegiatan pasien yang ditangani oleh Anda.
            </p>
        </div>
        <div style="display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap;">
            <span class="badge" style="background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; font-size: 0.82rem; padding: 0.4rem 0.85rem; font-weight: 800;">
                👩‍⚕️ <?= htmlspecialchars($user['name'] ?? 'Asisten Medis') ?>
            </span>
            <a href="<?= \App\Config\App::baseUrl('/asisten') ?>" class="btn btn-primary btn-sm" style="font-weight: 700; background: #059669; border-color: #059669;">
                ← Kembali ke Meja Kerja Asisten
            </a>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="card" style="margin-bottom: 1.5rem; border-top: 3px solid #059669; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.04);">
        <div class="card-body" style="padding: 1.15rem 1.25rem;">
            <form action="<?= \App\Config\App::baseUrl('/asisten/history') ?>" method="GET" style="display: flex; gap: 1rem; align-items: flex-end; flex-wrap: wrap;">
                <div>
                    <label class="form-label" style="font-size: 0.78rem; font-weight: 800; color: #475569; text-transform: uppercase; margin-bottom: 0.25rem;">Dari Tanggal:</label>
                    <input type="date" name="start_date" value="<?= htmlspecialchars($startDate) ?>" class="form-control" style="font-size: 0.88rem; padding: 0.45rem 0.75rem; border-radius: 8px;">
                </div>
                <div>
                    <label class="form-label" style="font-size: 0.78rem; font-weight: 800; color: #475569; text-transform: uppercase; margin-bottom: 0.25rem;">Sampai Tanggal:</label>
                    <input type="date" name="end_date" value="<?= htmlspecialchars($endDate) ?>" class="form-control" style="font-size: 0.88rem; padding: 0.45rem 0.75rem; border-radius: 8px;">
                </div>
                <div style="display: flex; gap: 0.5rem; align-items: center;">
                    <button type="submit" class="btn btn-primary" style="padding: 0.5rem 1.15rem; font-size: 0.88rem; font-weight: 700; background: #059669; border-color: #059669; border-radius: 8px;">
                        🔍 Filter Riwayat
                    </button>
                    <?php if ($filterActive): ?>
                        <a href="<?= \App\Config\App::baseUrl('/asisten/history') ?>" class="btn btn-secondary" style="padding: 0.5rem 0.85rem; font-size: 0.88rem; font-weight: 700; border-radius: 8px; color: #64748b;">
                            ✕ Reset (Tampilkan Semua)
                        </a>
                    <?php endif; ?>
                </div>
                <?php if ($filterActive): ?>
                    <div style="margin-left: auto; align-self: center;">
                        <span class="badge" style="background: #fef3c7; color: #b45309; border: 1px solid #fde68a; font-size: 0.76rem; padding: 0.35rem 0.75rem; font-weight: 700;">
                            📅 Filter Aktif: <?= htmlspecialchars($startDate ?: '-') ?> s/d <?= htmlspecialchars($endDate ?: '-') ?> (<?= count($logs) ?> Tindakan Ditemukan)
                        </span>
                    </div>
                <?php else: ?>
                    <div style="margin-left: auto; align-self: center;">
                        <span class="badge" style="background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; font-size: 0.76rem; padding: 0.35rem 0.75rem; font-weight: 700;">
                            🌐 Menampilkan Semua Riwayat Tindakan Anda (<?= count($logs) ?> Data)
                        </span>
                    </div>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <!-- Table of Logs -->
    <div class="card" style="border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.04); overflow: hidden;">
        <div class="card-body" style="padding: 0;">
            <div class="table-responsive">
                <table class="table" style="margin-bottom: 0;">
                    <thead>
                        <tr style="background: #f8fafc; border-bottom: 2px solid #e2e8f0;">
                            <th style="width: 45px; text-align: center; font-size: 0.78rem; text-transform: uppercase;">No</th>
                            <th style="font-size: 0.78rem; text-transform: uppercase;">Tanggal &amp; Waktu</th>
                            <th style="font-size: 0.78rem; text-transform: uppercase;">Nama Pasien</th>
                            <th style="font-size: 0.78rem; text-transform: uppercase;">No. Antrean / Bed</th>
                            <th style="font-size: 0.78rem; text-transform: uppercase;">Tindakan / Layanan</th>
                            <th style="font-size: 0.78rem; text-transform: uppercase;">Catatan Kegiatan (Noted-Noted)</th>
                            <th style="font-size: 0.78rem; text-transform: uppercase; text-align: center;">Tensi (TD)</th>
                            <th style="font-size: 0.78rem; text-transform: uppercase; text-align: center; width: 110px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($logs)): ?>
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 3rem 1.5rem; color: #64748b;">
                                    <div style="font-size: 2.2rem; margin-bottom: 0.5rem; opacity: 0.6;">📋</div>
                                    Belum ada catatan tindakan asisten medis yang tersimpan.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($logs as $i => $log):
                                $logDate = !empty($log['activity_date']) ? date('d M Y', strtotime($log['activity_date'])) : '-';
                                $logTime = !empty($log['activity_time']) ? substr($log['activity_time'], 0, 5) : '';
                                $title = $log['activity_title'] ?: 'Catatan Tindakan';
                                $bp = $log['blood_pressure'] ?? null;
                            ?>
                                <tr style="border-bottom: 1px solid #f1f5f9;">
                                    <td style="text-align: center; font-weight: 700; color: #94a3b8;"><?= $i + 1 ?></td>
                                    <td>
                                        <div style="font-weight: 800; color: #0f172a; font-size: 0.88rem;">
                                            <?= $logDate ?>
                                        </div>
                                        <?php if ($logTime): ?>
                                            <div style="font-size: 0.75rem; color: #b45309; font-weight: 700;">
                                                🕒 <?= $logTime ?> WIB
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div style="font-weight: 800; color: #0f172a; font-size: 0.92rem;">
                                            <?= htmlspecialchars($log['patient_name']) ?>
                                        </div>
                                        <div style="font-size: 0.75rem; color: #64748b;">
                                            <?= htmlspecialchars($log['patient_phone'] ?? '-') ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 0.35rem; flex-wrap: wrap;">
                                            <?php if (!empty($log['queue_number'])): ?>
                                                <span class="badge" style="background: #f1f5f9; color: #334155; font-weight: 800; font-size: 0.74rem;">
                                                    <?= htmlspecialchars($log['queue_number']) ?>
                                                </span>
                                            <?php endif; ?>
                                            <span style="font-size: 0.74rem; font-weight: 700; color: #0284c7; background: #e0f2fe; padding: 0.15rem 0.45rem; border-radius: 4px;">
                                                <?= htmlspecialchars($log['room_code'] ?? 'BED-01') ?>
                                            </span>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge" style="background: #fffbeb; color: #b45309; border: 1.5px solid #fde68a; font-weight: 800; font-size: 0.78rem; white-space: normal; text-align: left; line-height: 1.35; padding: 0.35rem 0.6rem;">
                                            ⚡ <?= htmlspecialchars($title) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div style="font-size: 0.84rem; color: #334155; line-height: 1.5; white-space: pre-line; max-width: 420px; background: #f8fafc; padding: 0.5rem 0.75rem; border-radius: 6px; border: 1px solid #e2e8f0;">
                                            <?= htmlspecialchars($log['activity_notes']) ?>
                                        </div>
                                    </td>
                                    <td style="text-align: center;">
                                        <?php if (!empty($bp)): ?>
                                            <span class="badge" style="background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; font-weight: 800; font-size: 0.78rem;">
                                                🩸 <?= htmlspecialchars($bp) ?> mmHg
                                            </span>
                                        <?php else: ?>
                                            <span style="color: #94a3b8; font-size: 0.8rem;">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="text-align: center;">
                                        <a href="<?= \App\Config\App::baseUrl('/asisten?date=' . $log['activity_date'] . '&patient_id=' . $log['patient_id'] . (!empty($log['appointment_id']) ? '&appointment_id=' . $log['appointment_id'] : '')) ?>"
                                           class="btn btn-xs btn-outline-secondary"
                                           style="font-weight: 700; white-space: nowrap; font-size: 0.75rem; padding: 0.3rem 0.6rem; border-radius: 6px;"
                                           title="Buka Pasien di Meja Asisten">
                                            Buka Meja &rarr;
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
