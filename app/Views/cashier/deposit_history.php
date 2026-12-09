<div style="padding-top: 1rem; padding-bottom: 3.5rem;">

    <?php
        $rolePrefix = (($user['role'] ?? 'admin') === 'admin') ? '/admin' : '/receptionist';
        $isAdmin = (($user['role'] ?? (\App\Services\AuthService::user()['role'] ?? 'admin')) === 'admin');
        $filterExportParams = array_filter([
            'start_date' => $filters['start_date'] ?? '',
            'end_date'   => $filters['end_date'] ?? '',
            'type'       => $filters['type'] ?? '',
            'search'     => $filters['search'] ?? '',
        ], fn($v) => $v !== null && $v !== '');
        $filterExportQuery = !empty($filterExportParams) ? '&' . http_build_query($filterExportParams) : '';
        $exportDepositExcelUrl = \App\Config\App::baseUrl($rolePrefix . '/deposit/history/export?format=excel' . $filterExportQuery);
        $exportDepositCsvUrl   = \App\Config\App::baseUrl($rolePrefix . '/deposit/history/export?format=csv' . $filterExportQuery);
        $exportDepositAllUrl   = \App\Config\App::baseUrl($rolePrefix . '/deposit/history/export?format=excel');
    ?>

    <!-- Header Banner -->
    <div class="card" style="margin-bottom: 1rem; background: linear-gradient(135deg, #ffffff 0%, #f0fdf4 100%); border-left: 5px solid #059669; padding: 1rem 1.25rem; box-shadow: 0 2px 6px rgba(5,150,105,0.06);">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
            <div>
                <div style="display: flex; align-items: center; gap: 0.45rem; margin-bottom: 0.15rem;">
                    <span style="font-size: 1.4rem;">📋</span>
                    <h1 style="font-size: 1.35rem; font-weight: 800; color: #0f172a; margin: 0;">
                        Riwayat &amp; Buku Besar Saldo Deposit Pasien
                    </h1>
                </div>
                <p style="font-size: 0.82rem; color: #64748b; margin: 0;">
                    Log mutasi transaksi deposit: saldo masuk (top-up) dan pemotongan otomatis pembayaran kasir.
                </p>
            </div>
            <div class="header-action-group" style="display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap;">
                <!-- Dropdown Pilihan Ekspor Mutasi Deposit -->
                <div class="dropdown" style="position: relative; display: inline-block;">
                    <button type="button" id="btnExportDepositDropdown" class="btn btn-sm btn-outline-success" style="display: inline-flex; align-items: center; gap: 0.35rem; font-weight: 700; cursor: pointer;">
                        <span>📥</span> Ekspor Data ▾
                    </button>
                    <div id="exportDepositDropdownMenu" style="display: none; position: absolute; right: 0; top: 115%; background: #ffffff; min-width: 230px; box-shadow: 0 10px 25px rgba(0,0,0,0.15); border: 1px solid #cbd5e1; border-radius: 8px; z-index: 9999; overflow: hidden; padding: 0.35rem 0;">
                        <div style="padding: 0.4rem 0.85rem; font-size: 0.72rem; font-weight: 800; color: #64748b; text-transform: uppercase; background: #f8fafc; border-bottom: 1px solid #e2e8f0;">
                            Pilihan Format Ekspor
                        </div>
                        <a href="<?= $exportDepositExcelUrl ?>" style="display: flex; align-items: center; justify-content: space-between; padding: 0.6rem 0.85rem; font-size: 0.82rem; font-weight: 700; color: #047857; text-decoration: none; border-bottom: 1px solid #f1f5f9;">
                            <span>📊 Ekspor Excel (.xls)</span>
                            <span style="font-size: 0.68rem; color: #64748b; font-weight: 600;">Sesuai Filter</span>
                        </a>
                        <a href="<?= $exportDepositCsvUrl ?>" style="display: flex; align-items: center; justify-content: space-between; padding: 0.6rem 0.85rem; font-size: 0.82rem; font-weight: 700; color: #0284c7; text-decoration: none; border-bottom: 1px solid #f1f5f9;">
                            <span>📄 Ekspor CSV (.csv)</span>
                            <span style="font-size: 0.68rem; color: #64748b; font-weight: 600;">Sesuai Filter</span>
                        </a>
                        <a href="<?= $exportDepositAllUrl ?>" style="display: flex; align-items: center; justify-content: space-between; padding: 0.6rem 0.85rem; font-size: 0.82rem; font-weight: 700; color: #334155; text-decoration: none;">
                            <span>🌐 Ekspor Semua Mutasi</span>
                            <span style="font-size: 0.68rem; color: #64748b; font-weight: 600;">Semua Mutasi</span>
                        </a>
                    </div>
                </div>

                <a href="<?= \App\Config\App::baseUrl($rolePrefix . '/deposit') ?>" class="btn btn-sm btn-primary" style="font-weight: 700;">
                    💰 + Top-Up Baru
                </a>
                <a href="<?= \App\Config\App::baseUrl($rolePrefix . '/cashier') ?>" class="btn btn-sm btn-secondary" style="font-weight: 700;">
                    🧾 Meja Kasir
                </a>
            </div>
        </div>
    </div>

    <!-- Quick Ledger Stats (Khusus Admin, disembunyikan untuk Resepsionis) -->
    <?php if ($isAdmin): ?>
    <div class="grid-3" style="margin-bottom: 1rem; gap: 0.75rem;">
        <div class="card" style="padding: 0.75rem 1rem; display: flex; align-items: center; gap: 0.75rem; border-left: 4px solid #10b981;">
            <div style="font-size: 1.35rem; background: #ecfdf5; width: 38px; height: 38px; border-radius: 8px; display: flex; align-items: center; justify-content: center; border: 1px solid #a7f3d0; flex-shrink: 0;">➕</div>
            <div>
                <div style="font-size: 1.25rem; font-weight: 900; color: #047857; line-height: 1.1;">
                    Rp <?= number_format($totalTopup ?? 0, 0, ',', '.') ?>
                </div>
                <div style="font-size: 0.72rem; font-weight: 700; color: #64748b; text-transform: uppercase; margin-top: 0.15rem;">Total Top-Up Masuk (Filter)</div>
            </div>
        </div>

        <div class="card" style="padding: 0.75rem 1rem; display: flex; align-items: center; gap: 0.75rem; border-left: 4px solid #0284c7;">
            <div style="font-size: 1.35rem; background: #eff6ff; width: 38px; height: 38px; border-radius: 8px; display: flex; align-items: center; justify-content: center; border: 1px solid #bfdbfe; flex-shrink: 0;">➖</div>
            <div>
                <div style="font-size: 1.25rem; font-weight: 900; color: #0369a1; line-height: 1.1;">
                    Rp <?= number_format($totalDeducted ?? 0, 0, ',', '.') ?>
                </div>
                <div style="font-size: 0.72rem; font-weight: 700; color: #64748b; text-transform: uppercase; margin-top: 0.15rem;">Total Terpakai di Kasir (Filter)</div>
            </div>
        </div>

        <div class="card" style="padding: 0.75rem 1rem; display: flex; align-items: center; gap: 0.75rem; border-left: 4px solid #d97706;">
            <div style="font-size: 1.35rem; background: #fffbeb; width: 38px; height: 38px; border-radius: 8px; display: flex; align-items: center; justify-content: center; border: 1px solid #fde68a; flex-shrink: 0;">🏦</div>
            <div>
                <div style="font-size: 1.25rem; font-weight: 900; color: #b45309; line-height: 1.1;">
                    Rp <?= number_format($overallStats['total_balance'] ?? 0, 0, ',', '.') ?>
                </div>
                <div style="font-size: 0.72rem; font-weight: 700; color: #64748b; text-transform: uppercase; margin-top: 0.15rem;">Total Saldo Pasien Aktif</div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Filter Card Compact Horizontal (Tidak Menutup Halaman) -->
    <div class="card" style="margin-bottom: 1rem; padding: 0.75rem 1rem; background: #ffffff; border: 1px solid #e2e8f0;">
        <form method="GET" action="<?= \App\Config\App::baseUrl($rolePrefix . '/deposit/history') ?>" style="margin: 0;">
            <div style="display: flex; align-items: flex-end; gap: 0.65rem; flex-wrap: wrap;">
                <div style="width: 140px; min-width: 130px;">
                    <label class="form-label" style="font-size: 0.75rem; font-weight: 700; color: #475569; margin-bottom: 0.2rem; display: block;">Dari Tanggal:</label>
                    <input type="date" name="start_date" class="form-control" value="<?= htmlspecialchars($filters['start_date'] ?? '') ?>" style="font-size: 0.84rem; padding: 0.42rem 0.55rem; height: 36px;">
                </div>
                <div style="width: 140px; min-width: 130px;">
                    <label class="form-label" style="font-size: 0.75rem; font-weight: 700; color: #475569; margin-bottom: 0.2rem; display: block;">Sampai Tanggal:</label>
                    <input type="date" name="end_date" class="form-control" value="<?= htmlspecialchars($filters['end_date'] ?? '') ?>" style="font-size: 0.84rem; padding: 0.42rem 0.55rem; height: 36px;">
                </div>
                <div style="width: 180px; min-width: 160px;">
                    <label class="form-label" style="font-size: 0.75rem; font-weight: 700; color: #475569; margin-bottom: 0.2rem; display: block;">Jenis Transaksi:</label>
                    <select name="type" class="form-control" style="font-size: 0.84rem; font-weight: 600; padding: 0.42rem 0.55rem; height: 36px;">
                        <option value="">Semua Transaksi</option>
                        <option value="topup" <?= ($filters['type'] ?? '') === 'topup' ? 'selected' : '' ?>>➕ Hanya Top-Up</option>
                        <option value="payment_deduction" <?= ($filters['type'] ?? '') === 'payment_deduction' ? 'selected' : '' ?>>➖ Pemakaian Kasir</option>
                    </select>
                </div>
                <div style="flex: 1; min-width: 200px;">
                    <label class="form-label" style="font-size: 0.75rem; font-weight: 700; color: #475569; margin-bottom: 0.2rem; display: block;">Cari Pasien / Catatan:</label>
                    <input type="text" name="search" class="form-control" placeholder="Nama, No HP, NIK, Catatan..." value="<?= htmlspecialchars($filters['search'] ?? '') ?>" style="font-size: 0.84rem; padding: 0.42rem 0.75rem; height: 36px;">
                </div>
                <div style="display: flex; gap: 0.35rem; align-items: flex-end; flex-shrink: 0;">
                    <button type="submit" class="btn btn-primary" style="padding: 0.42rem 0.95rem; font-size: 0.84rem; font-weight: 700; height: 36px; white-space: nowrap;">
                        🔍 Filter
                    </button>
                    <a href="<?= $exportDepositExcelUrl ?>" class="btn btn-outline-success" style="padding: 0.42rem 0.85rem; font-size: 0.84rem; font-weight: 700; height: 36px; white-space: nowrap; display: inline-flex; align-items: center; gap: 0.35rem;" title="Unduh mutasi saldo deposit hasil filter ini ke Microsoft Excel">
                        📊 Ekspor Excel
                    </a>
                    <a href="<?= \App\Config\App::baseUrl($rolePrefix . '/deposit/history') ?>" class="btn btn-secondary" style="padding: 0.42rem 0.75rem; font-size: 0.84rem; height: 36px; white-space: nowrap;" title="Reset Filter">
                        ✕ Reset
                    </a>
                </div>
            </div>
        </form>
    </div>

    <!-- Data Table Card -->
    <div class="card" style="box-shadow: 0 4px 16px rgba(0,0,0,0.04); overflow: hidden; border: 1px solid #cbd5e1;">
        <div class="card-header" style="background: #f8fafc; padding: 1.15rem 1.5rem; display: flex; justify-content: space-between; align-items: center;">
            <div style="display: flex; align-items: center; gap: 0.65rem;">
                <h3 style="font-size: 1.15rem; font-weight: 800; color: #0f172a; margin: 0;">
                    Tabel Mutasi Saldo Pasien
                </h3>
                <span class="badge" style="background: #e2e8f0; color: #334155; font-size: 0.75rem; padding: 0.25rem 0.65rem;">
                    <?= count($deposits ?? []) ?> Transaksi
                </span>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table" style="margin: 0;">
                <thead>
                    <tr>
                        <th style="width: 50px; text-align: center;">No</th>
                        <th style="min-width: 150px;">Tanggal &amp; Waktu</th>
                        <th style="min-width: 180px;">Nama Pasien</th>
                        <th style="min-width: 150px;">Jenis Transaksi</th>
                        <th style="min-width: 140px; text-align: right;">Nominal Mutasi</th>
                        <th style="min-width: 170px;">Saldo (Sebelum &rarr; Sesudah)</th>
                        <th style="min-width: 140px;">Metode Pembayaran</th>
                        <th style="min-width: 200px;">Keterangan / Referensi</th>
                        <th style="min-width: 130px;">Petugas / Kasir</th>
                        <th style="min-width: 90px; text-align: center;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($deposits)): ?>
                        <tr>
                            <td colspan="10" style="text-align: center; padding: 3.5rem 1rem; color: #64748b; background: #ffffff;">
                                <div style="font-size: 2.5rem; margin-bottom: 0.5rem;">💳</div>
                                <div style="font-weight: 700; color: #0f172a; font-size: 1rem;">Tidak Ada Data Transaksi Deposit</div>
                                <div style="font-size: 0.85rem; margin-top: 0.25rem;">
                                    Belum ada transaksi deposit yang sesuai dengan filter yang dipilih.
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($deposits as $idx => $d): 
                            $isTopup = ($d['transaction_type'] === 'topup');
                        ?>
                            <tr>
                                <td style="text-align: center; color: #64748b; font-weight: 600;">
                                    <?= $idx + 1 ?>
                                </td>
                                <td>
                                    <div style="font-weight: 700; color: #0f172a; font-size: 0.88rem;">
                                        📅 <?= date('d M Y', strtotime($d['created_at'])) ?>
                                    </div>
                                    <div style="font-size: 0.78rem; color: #64748b; margin-top: 2px;">
                                        🕒 <?= date('H:i:s', strtotime($d['created_at'])) ?> WIB
                                    </div>
                                </td>
                                <td>
                                    <div style="font-weight: 800; color: #0f172a; font-size: 0.95rem;">
                                        <?= htmlspecialchars($d['patient_name']) ?>
                                    </div>
                                    <div style="font-size: 0.78rem; color: #64748b; margin-top: 2px;">
                                        📱 <?= htmlspecialchars($d['patient_phone']) ?>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($isTopup): ?>
                                        <span class="badge badge-available" style="padding: 0.35rem 0.65rem; font-weight: 800; font-size: 0.75rem;">
                                            ➕ TOP-UP SALDO
                                        </span>
                                    <?php elseif ($d['transaction_type'] === 'payment_deduction'): ?>
                                        <span class="badge badge-online" style="padding: 0.35rem 0.65rem; font-weight: 800; font-size: 0.75rem;">
                                            ➖ BAYAR DI KASIR
                                        </span>
                                    <?php else: ?>
                                        <span class="badge badge-break" style="padding: 0.35rem 0.65rem; font-weight: 800; font-size: 0.75rem;">
                                            <?= strtoupper($d['transaction_type']) ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align: right;">
                                    <div style="font-weight: 900; font-size: 1.05rem; color: <?= $isTopup ? '#059669' : '#0284c7' ?>;">
                                        <?= $isTopup ? '+' : '-' ?> Rp <?= number_format((float)$d['amount'], 0, ',', '.') ?>
                                    </div>
                                </td>
                                <td>
                                    <div style="font-size: 0.85rem; font-weight: 700; color: #334155;">
                                        Rp <?= number_format((float)$d['balance_before'], 0, ',', '.') ?>
                                        <span style="color: #94a3b8; font-weight: normal; margin: 0 4px;">&rarr;</span>
                                        <span style="color: #047857; font-weight: 800;">Rp <?= number_format((float)$d['balance_after'], 0, ',', '.') ?></span>
                                    </div>
                                </td>
                                <td>
                                    <span style="font-weight: 600; font-size: 0.84rem; background: #f8fafc; padding: 0.25rem 0.55rem; border-radius: 6px; border: 1px solid #e2e8f0; color: #1e293b;">
                                        <?= htmlspecialchars($d['payment_method'] ?? '-') ?>
                                    </span>
                                </td>
                                <td>
                                    <div style="font-size: 0.85rem; color: #1e293b;">
                                        <?= htmlspecialchars($d['notes'] ?? '-') ?>
                                    </div>
                                    <?php if (!empty($d['invoice_id']) && !empty($d['invoice_number'])): ?>
                                        <div style="margin-top: 0.25rem;">
                                            <a href="<?= \App\Config\App::baseUrl('/invoices/' . $d['invoice_id']) ?>" target="_blank" style="font-size: 0.78rem; font-weight: 800; color: #0284c7; text-decoration: none;">
                                                🧾 Lihat Nota: <?= htmlspecialchars($d['invoice_number']) ?> &rarr;
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div style="font-weight: 600; font-size: 0.85rem; color: #475569;">
                                        <?= htmlspecialchars($d['creator_name'] ?? 'Sistem') ?>
                                    </div>
                                </td>
                                <td style="text-align: center;">
                                    <?php if ($isTopup): ?>
                                        <a href="<?= \App\Config\App::baseUrl('/deposit/receipt/' . $d['id']) ?>" target="_blank" class="btn btn-xs btn-secondary" style="font-size: 0.75rem; padding: 0.3rem 0.6rem; font-weight: 700;" title="Cetak Kwitansi Bukti Top-Up">
                                            🖨️ Struk
                                        </a>
                                    <?php else: ?>
                                        <span style="color: #94a3b8; font-size: 0.8rem;">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const btn = document.getElementById('btnExportDepositDropdown');
    const menu = document.getElementById('exportDepositDropdownMenu');
    if (btn && menu) {
        btn.addEventListener('click', function(e) {
            e.stopPropagation();
            menu.style.display = (menu.style.display === 'none' || menu.style.display === '') ? 'block' : 'none';
        });
        document.addEventListener('click', function(e) {
            if (!menu.contains(e.target) && e.target !== btn) {
                menu.style.display = 'none';
            }
        });
    }
});
</script>
