<div style="margin-top: 1rem;">
    <!-- Top Header -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
        <div>
            <h1 style="font-size: 1.6rem; font-weight: 900; color: #0f172a; display: flex; align-items: center; gap: 0.5rem;">
                <span>📊</span> Laporan KPI &amp; Kinerja Asisten Medis
            </h1>
            <p style="font-size: 0.95rem; color: #64748b; margin-top: 0.25rem;">
                Evaluasi performa triase tanda vital (tensi), efisiensi penyiapan alat terapi, dan pendampingan dokter.
            </p>
        </div>
        <div style="display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap;">
            <a href="<?= \App\Config\App::baseUrl('/admin/kpi-asisten/export-csv?start_date=' . $startDate . '&end_date=' . $endDate . ($selectedAssistantId ? '&assistant_id=' . $selectedAssistantId : '')) ?>" class="btn btn-secondary" style="border: 1px solid #cbd5e1; font-weight: 700;">
                📥 Ekspor CSV / Excel
            </a>
            <a href="<?= \App\Config\App::baseUrl('/asisten') ?>" target="_blank" class="btn btn-primary">
                🩺 Buka Meja Kerja Asisten
            </a>
        </div>
    </div>

    <!-- Filter Bar Card -->
    <div class="card" style="margin-bottom: 1.5rem; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px;">
        <div class="card-body" style="padding: 1.15rem 1.5rem;">
            <form action="<?= \App\Config\App::baseUrl('/admin/kpi-asisten') ?>" method="GET" style="display: flex; gap: 1rem; align-items: flex-end; flex-wrap: wrap;">
                <div>
                    <label class="form-label" style="font-size: 0.78rem; font-weight: 700; color: #475569; margin-bottom: 0.25rem;">Dari Tanggal:</label>
                    <input type="date" name="start_date" value="<?= htmlspecialchars($startDate) ?>" class="form-control" style="font-size: 0.88rem; padding: 0.45rem 0.75rem;">
                </div>
                <div>
                    <label class="form-label" style="font-size: 0.78rem; font-weight: 700; color: #475569; margin-bottom: 0.25rem;">Sampai Tanggal:</label>
                    <input type="date" name="end_date" value="<?= htmlspecialchars($endDate) ?>" class="form-control" style="font-size: 0.88rem; padding: 0.45rem 0.75rem;">
                </div>
                <div>
                    <label class="form-label" style="font-size: 0.78rem; font-weight: 700; color: #475569; margin-bottom: 0.25rem;">Pilih Asisten Medis:</label>
                    <select name="assistant_id" class="form-control" style="font-size: 0.88rem; padding: 0.45rem 0.75rem; min-width: 200px;">
                        <option value="">-- Semua Asisten Medis --</option>
                        <?php foreach ($assistantsList as $ast): ?>
                            <option value="<?= $ast['id'] ?>" <?= ((int)$selectedAssistantId === (int)$ast['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($ast['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div style="display: flex; gap: 0.5rem;">
                    <button type="submit" class="btn btn-primary" style="padding: 0.45rem 1.15rem;">
                        🔍 Filter KPI
                    </button>
                    <a href="<?= \App\Config\App::baseUrl('/admin/kpi-asisten') ?>" class="btn btn-outline" style="border: 1px solid #cbd5e1; padding: 0.45rem 0.85rem;">
                        Reset
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- SUMMARY KPI METRIC CARDS -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 1rem; margin-bottom: 1.5rem;">
        
        <!-- Total Pasien Ditangani -->
        <div class="card" style="padding: 1.25rem; border-top: 4px solid #059669;">
            <div style="font-size: 0.75rem; color: #64748b; font-weight: 800; text-transform: uppercase; letter-spacing: 0.04em;">
                Volume Pasien Ditangani
            </div>
            <div style="font-size: 2.2rem; font-weight: 900; color: #0f172a; margin: 0.25rem 0;">
                <?= number_format($kpiSummary['total_records']) ?> <span style="font-size: 0.95rem; font-weight: 600; color: #64748b;">Sesi</span>
            </div>
            <div style="font-size: 0.8rem; color: #059669; font-weight: 700;">
                👥 <?= $kpiSummary['total_patients'] ?> Pasien Unik
            </div>
        </div>

        <!-- Tingkat Kepatuhan Pengukuran Tensi -->
        <div class="card" style="padding: 1.25rem; border-top: 4px solid #0284c7;">
            <div style="font-size: 0.75rem; color: #64748b; font-weight: 800; text-transform: uppercase; letter-spacing: 0.04em;">
                Kepatuhan Pengukuran Tensi
            </div>
            <div style="font-size: 2.2rem; font-weight: 900; color: #0284c7; margin: 0.25rem 0;">
                <?= $kpiSummary['bp_compliance_pct'] ?>%
            </div>
            <div style="font-size: 0.8rem; color: #0369a1; font-weight: 700;">
                ✓ <?= $kpiSummary['count_with_bp'] ?> dari <?= $kpiSummary['total_records'] ?> pasien diukur
            </div>
        </div>

        <!-- Kesiapan Alat Terapi -->
        <div class="card" style="padding: 1.25rem; border-top: 4px solid #f59e0b;">
            <div style="font-size: 0.75rem; color: #64748b; font-weight: 800; text-transform: uppercase; letter-spacing: 0.04em;">
                Sesi Penyiapan Alat Terapi
            </div>
            <div style="font-size: 2.2rem; font-weight: 900; color: #d97706; margin: 0.25rem 0;">
                <?= number_format($kpiSummary['count_modalities_prepared']) ?>
            </div>
            <div style="font-size: 0.8rem; color: #b45309; font-weight: 700;">
                ⚡ TDP, Elektro &amp; Sterilisasi Bed
            </div>
        </div>

        <!-- Rata-rata Durasi Bantuan -->
        <div class="card" style="padding: 1.25rem; border-top: 4px solid #7c3aed;">
            <div style="font-size: 0.75rem; color: #64748b; font-weight: 800; text-transform: uppercase; letter-spacing: 0.04em;">
                Rata-rata Waktu Bantuan
            </div>
            <div style="font-size: 2.2rem; font-weight: 900; color: #6d28d9; margin: 0.25rem 0;">
                <?= $kpiSummary['avg_duration_minutes'] ?> <span style="font-size: 0.95rem; font-weight: 600; color: #64748b;">Menit</span>
            </div>
            <div style="font-size: 0.8rem; color: #7c3aed; font-weight: 700;">
                ⏱️ Kecepatan triase &amp; kesiapan
            </div>
        </div>

    </div>

    <!-- GRID 2 KOLOM: PERINGKAT ASISTEN & DISTRIBUSI ALAT TERAPI -->
    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1.5rem; margin-bottom: 1.5rem;">
        
        <!-- Tabel Kinerja & Peringkat Asisten Medis -->
        <div class="card">
            <div class="card-header" style="background: #f8fafc;">
                <h3 style="font-size: 1.05rem; font-weight: 800; color: #0f172a; margin: 0; display: flex; align-items: center; gap: 0.4rem;">
                    <span>🏆</span> Rekapitulasi Kinerja Per Staf Asisten Medis
                </h3>
            </div>
            <div class="card-body" style="padding: 0;">
                <div class="table-responsive">
                    <table class="table" style="margin-bottom: 0;">
                        <thead>
                            <tr>
                                <th style="width: 45px; text-align: center;">Rank</th>
                                <th>Nama Asisten Medis</th>
                                <th style="text-align: center;">Total Sesi</th>
                                <th style="text-align: center;">Pasien Unik</th>
                                <th style="text-align: center;">Tensi Diukur</th>
                                <th style="text-align: center;">Rata-rata Menit</th>
                                <th>Terakhir Aktif</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($kpiSummary['assistant_rankings'])): ?>
                                <tr>
                                    <td colspan="7" style="text-align: center; padding: 2rem; color: #64748b;">
                                        Belum ada data aktivitas asisten medis pada periode ini.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($kpiSummary['assistant_rankings'] as $idx => $rnk):
                                    $rankBadge = ($idx === 0) ? '🥇 #1' : (($idx === 1) ? '🥈 #2' : (($idx === 2) ? '🥉 #3' : '#' . ($idx + 1)));
                                ?>
                                    <tr>
                                        <td style="text-align: center; font-weight: 800; color: #059669;"><?= $rankBadge ?></td>
                                        <td>
                                            <div style="font-weight: 800; color: #0f172a;">
                                                <?= htmlspecialchars($rnk['assistant_name']) ?>
                                            </div>
                                            <div style="font-size: 0.75rem; color: #64748b;">
                                                <?= htmlspecialchars($rnk['assistant_email']) ?>
                                            </div>
                                        </td>
                                        <td style="text-align: center; font-weight: 900; font-size: 1.1rem; color: #0f172a;">
                                            <?= $rnk['total_sessions'] ?>
                                        </td>
                                        <td style="text-align: center; font-weight: 700; color: #475569;">
                                            <?= $rnk['unique_patients'] ?>
                                        </td>
                                        <td style="text-align: center;">
                                            <span class="badge" style="background: #dcfce7; color: #166534; font-weight: 800;">
                                                <?= $rnk['bp_recorded_count'] ?> Pasien
                                            </span>
                                        </td>
                                        <td style="text-align: center; font-weight: 700; color: #64748b;">
                                            <?= $rnk['avg_duration_mins'] ?> m
                                        </td>
                                        <td style="font-size: 0.78rem; color: #64748b;">
                                            <?= !empty($rnk['last_active_at']) ? date('d/m H:i', strtotime($rnk['last_active_at'])) : '-' ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Distribusi Alat Terapi & Insight Tensi -->
        <div style="display: flex; flex-direction: column; gap: 1.5rem;">
            
            <!-- Insight Tensi Pasien -->
            <div class="card">
                <div class="card-header" style="background: #f8fafc;">
                    <h3 style="font-size: 0.95rem; font-weight: 800; color: #0f172a; margin: 0; display: flex; align-items: center; gap: 0.4rem;">
                        <span>🩸</span> Skrining Tensi Pasien
                    </h3>
                </div>
                <div class="card-body">
                    <div style="display: flex; flex-direction: column; gap: 0.65rem;">
                        <div style="display: flex; justify-content: space-between; align-items: center; background: #ecfdf5; border: 1px solid #a7f3d0; padding: 0.65rem 0.85rem; border-radius: 8px;">
                            <span style="font-size: 0.85rem; font-weight: 700; color: #047857;">Tensi Normal (&lt; 130/85)</span>
                            <strong style="font-size: 1.15rem; color: #065f46;"><?= $kpiSummary['count_bp_normal'] ?> Pasien</strong>
                        </div>
                        <div style="display: flex; justify-content: space-between; align-items: center; background: #fef2f2; border: 1px solid #fecaca; padding: 0.65rem 0.85rem; border-radius: 8px;">
                            <span style="font-size: 0.85rem; font-weight: 700; color: #b91c1c;">Waspada / Hipertensi (≥ 140/90)</span>
                            <strong style="font-size: 1.15rem; color: #991b1b;"><?= $kpiSummary['count_bp_hypertensive'] ?> Pasien</strong>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Frekuensi Alat Terapi -->
            <div class="card">
                <div class="card-header" style="background: #f8fafc;">
                    <h3 style="font-size: 0.95rem; font-weight: 800; color: #0f172a; margin: 0; display: flex; align-items: center; gap: 0.4rem;">
                        <span>⚡</span> Alat Terapi Paling Banyak Disiapkan
                    </h3>
                </div>
                <div class="card-body">
                    <?php if (empty($kpiSummary['modality_stats'])): ?>
                        <div style="text-align: center; color: #64748b; font-size: 0.85rem; padding: 1rem;">
                            Belum ada checklist alat terapi.
                        </div>
                    <?php else: ?>
                        <div style="display: flex; flex-direction: column; gap: 0.5rem;">
                            <?php foreach ($kpiSummary['modality_stats'] as $modName => $modCount): ?>
                                <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.85rem;">
                                    <span style="font-weight: 600; color: #1e293b;"><?= htmlspecialchars($modName) ?></span>
                                    <span class="badge" style="background: #e0f2fe; color: #0369a1; font-weight: 800;">
                                        <?= $modCount ?> kali
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        </div>

    </div>

    <!-- LOG AKTIVITAS AUDIT TRAIL RINCI -->
    <div class="card">
        <div class="card-header" style="background: #f8fafc; display: flex; justify-content: space-between; align-items: center;">
            <h3 style="font-size: 1.05rem; font-weight: 800; color: #0f172a; margin: 0; display: flex; align-items: center; gap: 0.4rem;">
                <span>📋</span> Log Aktivitas Terakhir (Audit Trail)
            </h3>
            <span style="font-size: 0.8rem; color: #64748b;">Menampilkan 50 entri terbaru</span>
        </div>
        <div class="card-body" style="padding: 0;">
            <div class="table-responsive">
                <table class="table" style="margin-bottom: 0;">
                    <thead>
                        <tr>
                            <th style="width: 45px; text-align: center;">No</th>
                            <th>Waktu &amp; Tanggal</th>
                            <th>Asisten Medis</th>
                            <th>Pasien</th>
                            <th>Bilik &amp; Antrean</th>
                            <th>Hasil Tensi (TD)</th>
                            <th>Tanda Vital Lain</th>
                            <th>Alat Disiapkan</th>
                            <th>Keluhan Awal Pasien</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($logs)): ?>
                            <tr>
                                <td colspan="9" style="text-align: center; padding: 2.5rem; color: #64748b;">
                                    Belum ada log tindakan asisten medis yang tercatat.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($logs as $i => $log):
                                $mods = json_decode($log['prepared_modalities'] ?? '[]', true) ?: [];
                                $sys = (int)($log['systolic'] ?? 0);
                                $dia = (int)($log['diastolic'] ?? 0);
                                $bpColor = ($sys >= 140 || $dia >= 90) ? '#fee2e2; color: #dc2626;' : (($sys >= 120 || $dia >= 80) ? '#fef3c7; color: #b45309;' : '#dcfce7; color: #166534;');
                            ?>
                                <tr>
                                    <td style="text-align: center; font-weight: 700; color: #94a3b8;"><?= $i + 1 ?></td>
                                    <td>
                                        <div style="font-weight: 700; color: #0f172a;"><?= date('d/m/Y', strtotime($log['record_date'])) ?></div>
                                        <div style="font-size: 0.72rem; color: #64748b;"><?= date('H:i', strtotime($log['created_at'])) ?> WIB</div>
                                    </td>
                                    <td>
                                        <span class="badge" style="background: #e0f2fe; color: #0369a1; font-weight: 700;">
                                            👩‍⚕️ <?= htmlspecialchars($log['assistant_name']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div style="font-weight: 800; color: #0f172a;"><?= htmlspecialchars($log['patient_name']) ?></div>
                                        <div style="font-size: 0.75rem; color: #64748b;"><?= htmlspecialchars($log['patient_phone'] ?? '-') ?></div>
                                    </td>
                                    <td>
                                        <span class="badge" style="background: #f1f5f9; color: #334155; font-weight: 800;">
                                            <?= htmlspecialchars($log['queue_number'] ?? '-') ?>
                                        </span>
                                        <div style="font-size: 0.72rem; color: #64748b; margin-top: 2px;">
                                            <?= htmlspecialchars($log['room_code'] ?? 'Bilik 01') ?>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if ($sys > 0 && $dia > 0): ?>
                                            <span class="badge" style="background: <?= $bpColor ?> font-weight: 800;">
                                                <?= $sys ?> / <?= $dia ?> mmHg
                                            </span>
                                        <?php else: ?>
                                            <span style="color: #94a3b8; font-size: 0.8rem;">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="font-size: 0.75rem; color: #475569;">
                                        <?php
                                            $v = [];
                                            if (!empty($log['pulse_rate'])) $v[] = 'Nadi: ' . $log['pulse_rate'];
                                            if (!empty($log['temperature'])) $v[] = 'Suhu: ' . $log['temperature'] . '°C';
                                            if (!empty($log['spo2'])) $v[] = 'SpO2: ' . $log['spo2'] . '%';
                                            echo !empty($v) ? implode('<br>', $v) : '<span style="color:#94a3b8;">-</span>';
                                        ?>
                                    </td>
                                    <td>
                                        <?php if (empty($mods)): ?>
                                            <span style="color: #94a3b8; font-size: 0.8rem;">-</span>
                                        <?php else: ?>
                                            <div style="display: flex; gap: 0.25rem; flex-wrap: wrap; max-width: 200px;">
                                                <?php foreach ($mods as $m): ?>
                                                    <span style="background: #f1f5f9; color: #334155; padding: 1px 5px; border-radius: 4px; font-size: 0.7rem; font-weight: 600;">
                                                        <?= htmlspecialchars($m) ?>
                                                    </span>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td style="font-size: 0.82rem; color: #334155; max-width: 220px;">
                                        <?= !empty($log['chief_complaint']) ? htmlspecialchars($log['chief_complaint']) : '<span style="color:#94a3b8;">-</span>' ?>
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
