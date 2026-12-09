<div style="max-width: 1240px; margin: 0 auto; margin-bottom: 3rem;">

    <!-- Header Banner -->
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.5rem;">
        <div>
            <h1 style="font-size: 1.6rem; font-weight: 900; color: #0f172a; margin: 0;">
                📜 Riwayat Transaksi &amp; E-Nota Kasir
            </h1>
            <p style="font-size: 0.9rem; color: #64748b; margin-top: 0.25rem;">
                Daftar seluruh transaksi pembayaran kasir, penggunaan saldo deposit, dan arsip E-Nota digital pasien.
            </p>
        </div>
        <?php 
            $rolePrefix = (($user['role'] ?? 'admin') === 'admin') ? '/admin' : '/receptionist'; 
            $filterExportParams = array_filter([
                'search' => $filters['search'] ?? '',
                'date' => $filters['date'] ?? '',
                'payment_method' => $filters['payment_method'] ?? '',
                'service_id' => $filters['service_id'] ?? ''
            ], fn($v) => $v !== null && $v !== '');
            $filterExportQuery = !empty($filterExportParams) ? '&' . http_build_query($filterExportParams) : '';
            $exportInvoiceExcelUrl = \App\Config\App::baseUrl($rolePrefix . '/invoices/export?format=excel' . $filterExportQuery);
            $exportInvoiceCsvUrl   = \App\Config\App::baseUrl($rolePrefix . '/invoices/export?format=csv' . $filterExportQuery);
            $exportInvoiceAllUrl   = \App\Config\App::baseUrl($rolePrefix . '/invoices/export?format=excel');
        ?>
        <div class="header-action-group" style="display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap;">
            <?php if (($user['role'] ?? '') === 'admin'): ?>
                <a href="<?= \App\Config\App::baseUrl('/admin/cashier/void-requests') ?>" class="btn btn-sm btn-outline-danger" style="display: inline-flex; align-items: center; gap: 0.35rem; font-weight: 700;">
                    <span>⚠️</span> Persetujuan Batal
                    <?php if (($pendingVoidCount ?? 0) > 0): ?>
                        <span style="background: #ef4444; color: #fff; font-size: 0.7rem; font-weight: 800; padding: 1px 6px; border-radius: 9999px;">
                            <?= $pendingVoidCount ?>
                        </span>
                    <?php endif; ?>
                </a>
                <a href="<?= \App\Config\App::baseUrl('/admin/services') ?>" class="btn btn-sm btn-outline-primary" style="display: inline-flex; align-items: center; gap: 0.35rem; font-weight: 700;">
                    <span>🏷️</span> Master Tarif
                </a>
            <?php endif; ?>
            <!-- Dropdown Pilihan Ekspor Data -->
            <div class="dropdown" style="position: relative; display: inline-block;">
                <button type="button" id="btnExportInvoiceDropdown" class="btn btn-sm btn-outline-success" style="display: inline-flex; align-items: center; gap: 0.35rem; font-weight: 700; cursor: pointer;">
                    <span>📥</span> Ekspor Data ▾
                </button>
                <div id="exportInvoiceDropdownMenu" style="display: none; position: absolute; right: 0; top: 115%; background: #ffffff; min-width: 230px; box-shadow: 0 10px 25px rgba(0,0,0,0.15); border: 1px solid #cbd5e1; border-radius: 8px; z-index: 9999; overflow: hidden; padding: 0.35rem 0;">
                    <div style="padding: 0.4rem 0.85rem; font-size: 0.72rem; font-weight: 800; color: #64748b; text-transform: uppercase; background: #f8fafc; border-bottom: 1px solid #e2e8f0;">
                        Pilihan Format Ekspor
                    </div>
                    <a href="<?= $exportInvoiceExcelUrl ?>" style="display: flex; align-items: center; justify-content: space-between; padding: 0.6rem 0.85rem; font-size: 0.82rem; font-weight: 700; color: #047857; text-decoration: none; border-bottom: 1px solid #f1f5f9;">
                        <span>📊 Ekspor Excel (.xls)</span>
                        <span style="font-size: 0.68rem; color: #64748b; font-weight: 600;">Sesuai Filter</span>
                    </a>
                    <a href="<?= $exportInvoiceCsvUrl ?>" style="display: flex; align-items: center; justify-content: space-between; padding: 0.6rem 0.85rem; font-size: 0.82rem; font-weight: 700; color: #0284c7; text-decoration: none; border-bottom: 1px solid #f1f5f9;">
                        <span>📄 Ekspor CSV (.csv)</span>
                        <span style="font-size: 0.68rem; color: #64748b; font-weight: 600;">Sesuai Filter</span>
                    </a>
                    <a href="<?= $exportInvoiceAllUrl ?>" style="display: flex; align-items: center; justify-content: space-between; padding: 0.6rem 0.85rem; font-size: 0.82rem; font-weight: 700; color: #334155; text-decoration: none;">
                        <span>🌐 Ekspor Semua Nota</span>
                        <span style="font-size: 0.68rem; color: #64748b; font-weight: 600;">Semua Arsip</span>
                    </a>
                </div>
            </div>

            <a href="<?= \App\Config\App::baseUrl($rolePrefix . '/deposit') ?>" class="btn btn-sm btn-outline-success" style="display: inline-flex; align-items: center; gap: 0.35rem; font-weight: 700;">
                <span>💰</span> Top-Up Saldo
            </a>
            <a href="<?= \App\Config\App::baseUrl($rolePrefix . '/deposit/history') ?>" class="btn btn-sm btn-secondary" style="display: inline-flex; align-items: center; gap: 0.35rem; font-weight: 600;">
                <span>📋</span> Riwayat Deposit
            </a>
            <a href="<?= \App\Config\App::baseUrl($rolePrefix . '/cashier') ?>" class="btn btn-sm btn-primary" style="display: inline-flex; align-items: center; gap: 0.4rem; font-weight: 700;">
                <span>➕</span> Buka Meja Kasir Baru
            </a>
        </div>
    </div>

    <!-- Quick Stats Cards (Date Summary) -->
    <?php
        $isFilteredDate = (!empty($filters['date']) && $filters['date'] !== date('Y-m-d'));
        $statsDateLabel = $isFilteredDate ? 'Tgl ' . date('d/m/Y', strtotime($filters['date'])) : 'Hari Ini';
    ?>
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 1.5rem;">
        <!-- Card 1: Total Pendapatan Bersih (Net) -->
        <div class="card" style="padding: 1.25rem; border-top: 4px solid #059669; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.04);">
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <div style="font-size: 0.72rem; font-weight: 800; color: #047857; text-transform: uppercase; letter-spacing: 0.3px;">Pendapatan Bersih (Net)</div>
                <span class="badge" style="background: #dcfce7; color: #15803d; font-size: 0.65rem; font-weight: 800;">SAH MASUK</span>
            </div>
            <div style="font-size: 1.65rem; font-weight: 900; color: #059669; margin: 0.35rem 0 0.2rem 0;">
                Rp <?= number_format($todayNetTotal ?? 0, 0, ',', '.') ?>
            </div>
            <div style="font-size: 0.78rem; color: #64748b;">
                <strong><?= (int)($todayActiveCount ?? 0) ?> E-Nota Aktif</strong> <?= strtolower($statsDateLabel) ?>
            </div>
            <div style="font-size: 0.7rem; color: #94a3b8; margin-top: 3px;">
                Total Kotor: Rp <?= number_format($todayGrossTotal ?? 0, 0, ',', '.') ?> (<?= (int)($todayCount ?? 0) ?> Nota)
            </div>
        </div>

        <!-- Card 2: Total Transaksi Batal (VOID) -->
        <div class="card" style="padding: 1.25rem; border-top: 4px solid #ef4444; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.04); background: <?= (!empty($todayCancelledCount) && $todayCancelledCount > 0) ? '#fffbfb' : '#ffffff' ?>;">
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <div style="font-size: 0.72rem; font-weight: 800; color: #b91c1c; text-transform: uppercase; letter-spacing: 0.3px;">Total Batal (VOID)</div>
                <?php if (!empty($todayCancelledCount) && $todayCancelledCount > 0): ?>
                    <span class="badge" style="background: #fee2e2; color: #b91c1c; font-size: 0.65rem; font-weight: 800; border: 1px solid #fca5a5;">DI-ACC VOID</span>
                <?php else: ?>
                    <span class="badge" style="background: #f1f5f9; color: #64748b; font-size: 0.65rem;">0 VOID</span>
                <?php endif; ?>
            </div>
            <div style="font-size: 1.65rem; font-weight: 900; color: #dc2626; margin: 0.35rem 0 0.2rem 0;">
                Rp <?= number_format($todayVoidTotal ?? 0, 0, ',', '.') ?>
            </div>
            <div style="font-size: 0.78rem; color: #991b1b; font-weight: 700;">
                <?= (int)($todayCancelledCount ?? 0) ?> E-Nota Dibatalkan <?= strtolower($statsDateLabel) ?>
            </div>
            <?php if (!empty($todayPendingVoidCount) && $todayPendingVoidCount > 0): ?>
                <div style="margin-top: 0.35rem; font-size: 0.7rem; color: #b45309; background: #fffbeb; border: 1px solid #fde68a; border-radius: 4px; padding: 2px 6px; font-weight: 700; display: inline-block;">
                    ⏳ + <?= (int)$todayPendingVoidCount ?> nota (Rp <?= number_format($todayPendingVoidTotal ?? 0, 0, ',', '.') ?>) menunggu ACC
                </div>
            <?php else: ?>
                <div style="font-size: 0.7rem; color: #94a3b8; margin-top: 3px;">
                    Sudah dikurangkan dari omset sah
                </div>
            <?php endif; ?>
        </div>

        <!-- Card 3: Pembayaran Tunai (Cash) -->
        <div class="card" style="padding: 1.25rem; border-top: 4px solid #0284c7; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.04);">
            <div style="font-size: 0.72rem; font-weight: 800; color: #0369a1; text-transform: uppercase; letter-spacing: 0.3px;">Pembayaran Tunai (Cash)</div>
            <div style="font-size: 1.65rem; font-weight: 900; color: #0284c7; margin: 0.35rem 0 0.2rem 0;">
                Rp <?= number_format($todayCash ?? 0, 0, ',', '.') ?>
            </div>
            <div style="font-size: 0.78rem; color: #64748b;">Diterima kasir tunai bersih <?= strtolower($statsDateLabel) ?></div>
            <div style="font-size: 0.7rem; color: #94a3b8; margin-top: 3px;">Fisik kas tunai aktif</div>
        </div>

        <!-- Card 4: Potong Saldo Deposit Pasien -->
        <div class="card" style="padding: 1.25rem; border-top: 4px solid #8b5cf6; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.04);">
            <div style="font-size: 0.72rem; font-weight: 800; color: #6d28d9; text-transform: uppercase; letter-spacing: 0.3px;">Potong Deposit Pasien</div>
            <div style="font-size: 1.65rem; font-weight: 900; color: #8b5cf6; margin: 0.35rem 0 0.2rem 0;">
                Rp <?= number_format($todayDepositDeducted ?? 0, 0, ',', '.') ?>
            </div>
            <div style="font-size: 0.78rem; color: #64748b;">Pengurangan deposit <?= strtolower($statsDateLabel) ?></div>
            <div style="font-size: 0.7rem; color: #94a3b8; margin-top: 3px;">Non-tunai (saldo pasien)</div>
        </div>

        <!-- Card 5: Total Piutang / Hutang Pasien -->
        <a href="<?= \App\Config\App::baseUrl($rolePrefix . '/invoices?status=unpaid') ?>" class="card" style="padding: 1.25rem; border-top: 4px solid #f59e0b; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.04); text-decoration: none; cursor: pointer; transition: transform 0.15s, box-shadow 0.15s;" title="Klik untuk memfilter dan menampilkan semua E-Nota belum lunas (Hutang)">
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <div style="font-size: 0.72rem; font-weight: 800; color: #b45309; text-transform: uppercase; letter-spacing: 0.3px;">Piutang / Hutang</div>
                <span class="badge" style="background: #fef3c7; color: #92400e; font-size: 0.65rem; font-weight: 800;">BELUM LUNAS</span>
            </div>
            <div style="font-size: 1.65rem; font-weight: 900; color: #d97706; margin: 0.35rem 0 0.2rem 0;">
                Rp <?= number_format($totalUnpaidDebt ?? 0, 0, ',', '.') ?>
            </div>
            <div style="font-size: 0.78rem; color: #b45309; font-weight: 700;">
                <?= (int)($unpaidDebtCount ?? 0) ?> E-Nota belum lunas &bull; Lihat &rarr;
            </div>
            <div style="font-size: 0.7rem; color: #94a3b8; margin-top: 3px;">Tagihan tertunda</div>
        </a>
    </div>

    <!-- Filter Card Compact Horizontal -->
    <div class="card" style="padding: 0.75rem 1rem; margin-bottom: 1rem; background: #ffffff; border: 1px solid #e2e8f0;">
        <form method="GET" action="<?= \App\Config\App::baseUrl($rolePrefix . '/invoices') ?>" style="margin: 0;">
            <div style="display: flex; align-items: flex-end; gap: 0.65rem; flex-wrap: wrap;">
                <div style="flex: 1; min-width: 180px;">
                    <label class="form-label" style="font-size: 0.75rem; margin-bottom: 0.2rem; font-weight: 700; color: #475569; display: block;">Cari No. Nota / Pasien / HP</label>
                    <input type="text" name="search" class="form-control" placeholder="cth: NOTA-2026, nama pasien, dll..." value="<?= htmlspecialchars($filters['search'] ?? '') ?>" style="font-size: 0.84rem; padding: 0.42rem 0.75rem; height: 36px;">
                </div>

                <div style="width: 220px; min-width: 180px;">
                    <label class="form-label" style="font-size: 0.75rem; margin-bottom: 0.2rem; font-weight: 700; color: #475569; display: block;">Layanan / Tindakan Terapi</label>
                    <select name="service_id" class="form-control" style="font-weight: 600; font-size: 0.84rem; padding: 0.42rem 0.55rem; height: 36px;">
                        <option value="">-- Semua Layanan / Tindakan --</option>
                        <?php foreach ($services ?? [] as $srv): ?>
                            <option value="<?= (int) $srv['id'] ?>" <?= ((int) ($filters['service_id'] ?? 0) === (int) $srv['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($srv['service_name']) ?> (Rp <?= number_format((float)$srv['price'], 0, ',', '.') ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div style="width: 140px; min-width: 125px;">
                    <label class="form-label" style="font-size: 0.75rem; margin-bottom: 0.2rem; font-weight: 700; color: #475569; display: block;">Tanggal Nota</label>
                    <input type="date" name="date" class="form-control" value="<?= htmlspecialchars($filters['date'] ?? '') ?>" style="font-size: 0.84rem; padding: 0.42rem 0.55rem; height: 36px;">
                </div>

                <div style="width: 165px; min-width: 145px;">
                    <label class="form-label" style="font-size: 0.75rem; margin-bottom: 0.2rem; font-weight: 700; color: #475569; display: block;">Metode Pembayaran</label>
                    <select name="payment_method" class="form-control" style="font-weight: 600; font-size: 0.84rem; padding: 0.42rem 0.55rem; height: 36px;">
                        <option value="">-- Semua Metode --</option>
                        <option value="deposit" <?= ($filters['payment_method'] ?? '') === 'deposit' ? 'selected' : '' ?>>💳 Potong Deposit</option>
                        <option value="cash" <?= ($filters['payment_method'] ?? '') === 'cash' ? 'selected' : '' ?>>💵 Tunai (Cash)</option>
                        <option value="transfer" <?= ($filters['payment_method'] ?? '') === 'transfer' ? 'selected' : '' ?>>📱 Transfer</option>
                        <option value="qris" <?= ($filters['payment_method'] ?? '') === 'qris' ? 'selected' : '' ?>>📲 QRIS</option>
                        <option value="debit" <?= ($filters['payment_method'] ?? '') === 'debit' ? 'selected' : '' ?>>💳 Kartu Debit</option>
                        <option value="hutang" <?= ($filters['payment_method'] ?? '') === 'hutang' ? 'selected' : '' ?>>⏳ Hutang (Belum Lunas)</option>
                        <option value="free" <?= ($filters['payment_method'] ?? '') === 'free' ? 'selected' : '' ?>>🎁 Gratis (Free)</option>
                    </select>
                </div>

                <div style="width: 175px; min-width: 145px;">
                    <label class="form-label" style="font-size: 0.75rem; margin-bottom: 0.2rem; font-weight: 700; color: #475569; display: block;">Status Transaksi</label>
                    <select name="cancellation_status" class="form-control" style="font-weight: 600; font-size: 0.84rem; padding: 0.42rem 0.55rem; height: 36px;">
                        <option value="">-- Semua Status --</option>
                        <option value="none" <?= (($filters['cancellation_status'] ?? '') === 'none' && ($filters['payment_status'] ?? '') !== 'unpaid') ? 'selected' : '' ?>>🟢 Lunas Normal</option>
                        <option value="unpaid" <?= (($filters['payment_status'] ?? '') === 'unpaid' || ($filters['cancellation_status'] ?? '') === 'unpaid') ? 'selected' : '' ?>>⏳ Belum Lunas (Hutang)</option>
                        <option value="pending" <?= ($filters['cancellation_status'] ?? '') === 'pending' ? 'selected' : '' ?>>⏳ Menunggu ACC</option>
                        <option value="approved" <?= ($filters['cancellation_status'] ?? '') === 'approved' ? 'selected' : '' ?>>🔴 Batal (Void)</option>
                        <option value="rejected" <?= ($filters['cancellation_status'] ?? '') === 'rejected' ? 'selected' : '' ?>>⚪ Ditolak</option>
                    </select>
                </div>

                <div style="display: flex; gap: 0.35rem; align-items: flex-end; flex-shrink: 0;">
                    <button type="submit" class="btn btn-primary" style="padding: 0.42rem 0.95rem; font-size: 0.84rem; font-weight: 700; height: 36px; white-space: nowrap;">🔍 Filter</button>
                    <a href="<?= $exportInvoiceExcelUrl ?>" class="btn btn-outline-success" style="padding: 0.42rem 0.85rem; font-size: 0.84rem; font-weight: 700; height: 36px; white-space: nowrap; display: inline-flex; align-items: center; gap: 0.35rem;" title="Unduh data riwayat nota hasil filter ini ke format Microsoft Excel">
                        📊 Ekspor Excel
                    </a>
                    <?php if (!empty($filters['search']) || !empty($filters['date']) || !empty($filters['payment_method']) || !empty($filters['service_id']) || !empty($filters['cancellation_status'])): ?>
                        <a href="<?= \App\Config\App::baseUrl($rolePrefix . '/invoices') ?>" class="btn btn-secondary" style="padding: 0.42rem 0.75rem; font-size: 0.84rem; height: 36px; white-space: nowrap;" title="Reset Filter">✕ Reset</a>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>

    <!-- Active Filter Service Highlight Banner -->
    <?php if (!empty($filteredServiceStats) && !empty($filteredServiceStats['service_name'])): ?>
        <div style="background: #ecfdf5; border: 1.5px solid #10b981; border-radius: 10px; padding: 0.85rem 1.25rem; margin-bottom: 1.25rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem; box-shadow: 0 1px 3px rgba(16,185,129,0.15);">
            <div>
                <div style="font-size: 0.72rem; font-weight: 800; color: #065f46; text-transform: uppercase; letter-spacing: 0.5px;">
                    🎯 Ringkasan Filter Layanan / Tindakan Khusus
                </div>
                <div style="font-size: 1.15rem; font-weight: 900; color: #047857; margin-top: 2px;">
                    <?= htmlspecialchars($filteredServiceStats['service_name']) ?>
                    <span style="font-size: 0.82rem; font-weight: 700; color: #475569; margin-left: 4px;">
                        (Kategori: <?= htmlspecialchars($filteredServiceStats['category'] ?? 'Umum') ?> &bull; Tarif: Rp <?= number_format((float)$filteredServiceStats['price'], 0, ',', '.') ?>)
                    </span>
                </div>
            </div>
            <div style="display: flex; gap: 1.25rem; align-items: center; flex-wrap: wrap;">
                <div style="text-align: right;">
                    <div style="font-size: 0.7rem; font-weight: 700; color: #64748b; text-transform: uppercase;">Total Transaksi</div>
                    <div style="font-size: 1.25rem; font-weight: 900; color: #0f172a;"><?= (int) $filteredServiceStats['invoice_count'] ?> E-Nota</div>
                </div>
                <div style="text-align: right;">
                    <div style="font-size: 0.7rem; font-weight: 700; color: #64748b; text-transform: uppercase;">Total Tindakan Diberikan</div>
                    <div style="font-size: 1.25rem; font-weight: 900; color: #0f172a;"><?= (int) $filteredServiceStats['total_qty'] ?> Kali</div>
                </div>
                <div style="text-align: right;">
                    <div style="font-size: 0.7rem; font-weight: 700; color: #64748b; text-transform: uppercase;">Total Pendapatan Layanan</div>
                    <div style="font-size: 1.25rem; font-weight: 900; color: #059669;">Rp <?= number_format((float) $filteredServiceStats['total_revenue'], 0, ',', '.') ?></div>
                </div>
                <a href="<?= \App\Config\App::baseUrl($rolePrefix . '/invoices') ?>" class="btn btn-xs btn-outline-danger" style="font-weight: 700; padding: 4px 10px; border-radius: 6px;">
                    ✕ Hapus Filter Layanan
                </a>
            </div>
        </div>
    <?php endif; ?>

    <!-- Active Filter Unpaid Debt Highlight Banner -->
    <?php if (($filters['payment_status'] ?? '') === 'unpaid'): ?>
        <div style="background: #fffbeb; border: 1.5px solid #f59e0b; border-radius: 12px; padding: 0.85rem 1.25rem; margin-bottom: 1.25rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem; box-shadow: 0 1px 3px rgba(245, 158, 11, 0.15);">
            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <span style="font-size: 1.6rem; line-height: 1;">💳</span>
                <div>
                    <div style="font-size: 0.95rem; font-weight: 800; color: #92400e; display: flex; align-items: center; gap: 0.4rem;">
                        <span>DAFTAR E-NOTA BELUM LUNAS (PIUTANG PASIEN)</span>
                        <span style="background: #d97706; color: white; font-size: 0.72rem; padding: 2px 7px; border-radius: 9999px;">
                            <?= count($invoices) ?> Nota
                        </span>
                    </div>
                    <div style="font-size: 0.8rem; color: #78350f; margin-top: 2px;">
                        Menampilkan semua tagihan pasien dengan status hutang / belum lunas. Klik tombol <strong>"Bayar Hutang"</strong> untuk mencatat pelunasan atau mengecek bukti transfer pasien.
                    </div>
                </div>
            </div>
            <div>
                <a href="<?= \App\Config\App::baseUrl($rolePrefix . '/invoices') ?>" class="btn btn-sm btn-outline-warning" style="font-weight: 700; background: white; color: #b45309; border-color: #f59e0b;">
                    Tampilkan Semua Nota ↗
                </a>
            </div>
        </div>
    <?php endif; ?>

    <!-- Table Card -->
    <div class="card" style="padding: 0; overflow: hidden;">
        <div class="table-responsive">
            <table class="table" style="margin-bottom: 0; min-width: 780px;">
                <thead>
                    <tr style="background: #f8fafc; font-size: 0.82rem;">
                        <th style="padding: 0.85rem 1rem;">No. E-Nota</th>
                        <th>Waktu Transaksi</th>
                        <th>Nama Pasien</th>
                        <th style="min-width: 180px;">Layanan / Tindakan Terapi</th>
                        <th style="text-align: right;">Total Bayar</th>
                        <th>Metode Bayar</th>
                        <th>Kasir</th>
                        <th style="text-align: center;">Status</th>
                        <th style="text-align: center; width: 135px; min-width: 125px;">Aksi</th>
                    </tr>
                </thead>
                <tbody style="font-size: 0.88rem;">
                    <?php if (empty($invoices)): ?>
                        <tr>
                            <td colspan="9" style="text-align: center; padding: 2.5rem; color: #94a3b8;">
                                Tidak ada data E-Nota yang sesuai kriteria filter.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($invoices as $inv): ?>
                            <?php 
                                $methodBadges = [
                                    'deposit'  => ['bg' => '#ecfdf5', 'color' => '#065f46', 'label' => '💳 Potong Deposit'],
                                    'cash'     => ['bg' => '#f0f9ff', 'color' => '#0369a1', 'label' => '💵 Tunai'],
                                    'transfer' => ['bg' => '#f5f3ff', 'color' => '#6d28d9', 'label' => '📱 Transfer'],
                                    'qris'     => ['bg' => '#fef3c7', 'color' => '#92400e', 'label' => '📲 QRIS'],
                                    'debit'    => ['bg' => '#f1f5f9', 'color' => '#334155', 'label' => '💳 Debit'],
                                    'free'     => ['bg' => '#ecfdf5', 'color' => '#047857', 'label' => '🎁 Gratis'],
                                    'hutang'   => ['bg' => '#fffbeb', 'color' => '#b45309', 'label' => '⏳ Hutang'],
                                ];
                                $mb = $methodBadges[$inv['payment_method']] ?? ['bg' => '#f1f5f9', 'color' => '#334155', 'label' => strtoupper($inv['payment_method'])];
                                $pStatus = $inv['payment_status'] ?? 'paid';
                                $cStatus = $inv['cancellation_status'] ?? 'none';
                                $remDebt = max(0, (float)$inv['total_amount'] - (float)$inv['amount_paid']);
                            ?>
                            <tr style="vertical-align: middle;">
                                <td style="padding: 0.85rem 1rem; font-weight: 800; font-family: monospace; color: #0f172a;">
                                    <a href="<?= \App\Config\App::baseUrl('/invoices/' . $inv['id']) ?>" style="color: #0284c7; text-decoration: none;">
                                        <?= htmlspecialchars($inv['invoice_number']) ?>
                                    </a>
                                </td>
                                <td style="color: #64748b; font-size: 0.82rem;">
                                    <?= date('d/m/Y H:i', strtotime($inv['created_at'])) ?>
                                </td>
                                <td>
                                    <div style="font-weight: 700; color: #0f172a;"><?= htmlspecialchars($inv['patient_name']) ?></div>
                                    <div style="font-size: 0.75rem; color: #64748b;">📱 <?= htmlspecialchars((string)($inv['patient_phone'] ?? '-')) ?></div>
                                </td>
                                <td>
                                    <?php if (!empty($inv['items_list'])): ?>
                                        <div style="display: flex; flex-wrap: wrap; gap: 4px;">
                                            <?php foreach ($inv['items_list'] as $itName): ?>
                                                <?php
                                                    $isMatch = (!empty($filteredServiceStats) && stripos($itName, $filteredServiceStats['service_name']) !== false);
                                                ?>
                                                <span style="display: inline-block; padding: 2px 7px; border-radius: 4px; font-size: 0.75rem; font-weight: 700; background: <?= $isMatch ? '#dcfce7' : '#f1f5f9' ?>; color: <?= $isMatch ? '#166534' : '#334155' ?>; border: 1px solid <?= $isMatch ? '#86efac' : '#cbd5e1' ?>;">
                                                    <?= htmlspecialchars($itName) ?>
                                                </span>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php else: ?>
                                        <span style="color: #94a3b8; font-size: 0.8rem;">-</span>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align: right; font-weight: 900; color: <?= ($pStatus === 'cancelled') ? '#94a3b8; text-decoration: line-through;' : '#059669;' ?>">
                                    <?php if ($inv['payment_method'] === 'free'): ?>
                                        <span style="color: #059669;">Rp 0</span>
                                        <div style="font-size: 0.7rem; color: #047857; font-weight: 700;">(Gratis/Free)</div>
                                    <?php else: ?>
                                        Rp <?= number_format((float) $inv['total_amount'], 0, ',', '.') ?>
                                        <?php if ($pStatus === 'unpaid' && $remDebt > 0): ?>
                                            <div style="font-size: 0.72rem; color: #dc2626; font-weight: 800;">
                                                Sisa: Rp <?= number_format($remDebt, 0, ',', '.') ?>
                                            </div>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span style="display: inline-block; padding: 2px 8px; border-radius: 6px; font-size: 0.75rem; font-weight: 700; background: <?= $mb['bg'] ?>; color: <?= $mb['color'] ?>;">
                                        <?= $mb['label'] ?>
                                    </span>
                                </td>
                                <td style="color: #475569; font-size: 0.82rem;">
                                    <?= htmlspecialchars($inv['cashier_name'] ?: '-') ?>
                                </td>
                                <td style="text-align: center;">
                                    <?php if ($pStatus === 'cancelled' || $cStatus === 'approved'): ?>
                                        <span style="display: inline-block; background: #fee2e2; color: #b91c1c; font-weight: 800; font-size: 0.72rem; padding: 2px 7px; border-radius: 4px; border: 1px solid #fca5a5;" title="Alasan Batal: <?= htmlspecialchars($inv['cancel_reason'] ?? '-') ?>">
                                            🔴 BATAL (VOID)
                                        </span>
                                    <?php elseif ($cStatus === 'pending'): ?>
                                        <span style="display: inline-block; background: #fef3c7; color: #b45309; font-weight: 800; font-size: 0.72rem; padding: 2px 7px; border-radius: 4px; border: 1px solid #fcd34d;" title="Alasan: <?= htmlspecialchars($inv['cancel_reason'] ?? '-') ?>">
                                            ⏳ Menunggu ACC
                                        </span>
                                    <?php elseif ($pStatus === 'unpaid'): ?>
                                        <span style="display: inline-block; background: #fef2f2; color: #b91c1c; font-weight: 800; font-size: 0.72rem; padding: 2px 7px; border-radius: 4px; border: 1px solid #fca5a5;" title="Sisa Hutang: Rp <?= number_format($remDebt, 0, ',', '.') ?>">
                                            ⚠️ BELUM LUNAS
                                        </span>
                                        <?php if (($inv['debt_confirmation_status'] ?? 'none') === 'pending'): ?>
                                            <a href="<?= \App\Config\App::baseUrl('/invoices/' . $inv['id'] . '/pay') ?>" style="display: inline-block; background: #eff6ff; color: #1d4ed8; font-weight: 800; font-size: 0.68rem; padding: 2px 6px; border-radius: 4px; border: 1px solid #bfdbfe; margin-top: 3px; text-decoration: none;" title="Pasien telah mengupload bukti transfer! Klik untuk verifikasi">
                                                ⏳ Ada Bukti Bayar ↗
                                            </a>
                                        <?php endif; ?>
                                    <?php elseif ($inv['payment_method'] === 'free'): ?>
                                        <span style="display: inline-block; background: #ecfdf5; color: #047857; font-weight: 800; font-size: 0.72rem; padding: 2px 7px; border-radius: 4px; border: 1px solid #a7f3d0;" title="Alasan: <?= htmlspecialchars($inv['notes'] ?? '-') ?>">
                                            🎁 GRATIS
                                        </span>
                                    <?php elseif ($inv['payment_method'] === 'hutang' && $pStatus === 'paid'): ?>
                                        <span style="display: inline-block; background: #f0fdf4; color: #166534; font-weight: 800; font-size: 0.72rem; padding: 2px 7px; border-radius: 4px; border: 1px solid #86efac;" title="Hutang telah dilunasi">
                                            ✅ LUNAS (Hutang)
                                        </span>
                                    <?php elseif ($cStatus === 'rejected'): ?>
                                        <span style="display: inline-block; background: #f1f5f9; color: #475569; font-weight: 800; font-size: 0.72rem; padding: 2px 7px; border-radius: 4px; border: 1px solid #cbd5e1;" title="Ditolak: <?= htmlspecialchars($inv['cancel_review_notes'] ?? '-') ?>">
                                            ⚪ Lunas (Ditolak)
                                        </span>
                                    <?php else: ?>
                                        <span style="display: inline-block; background: #ecfdf5; color: #059669; font-weight: 800; font-size: 0.72rem; padding: 2px 7px; border-radius: 4px; border: 1px solid #a7f3d0;">
                                            🟢 LUNAS
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align: center; vertical-align: middle; padding: 0.5rem; width: 135px; min-width: 125px;">
                                    <div style="display: flex; flex-direction: column; gap: 4px; align-items: stretch; width: 100%;">
                                        <a href="<?= \App\Config\App::baseUrl('/invoices/' . $inv['id']) ?>" class="btn btn-xs btn-outline-primary" style="font-weight: 700; padding: 4px 6px; font-size: 0.72rem; justify-content: center; display: flex; align-items: center; gap: 4px; width: 100%;">
                                            <span>👁️</span> <span>E-Nota</span>
                                        </a>
                                        <?php if ($pStatus === 'unpaid' && $pStatus !== 'cancelled' && $cStatus !== 'approved'): ?>
                                            <a href="<?= \App\Config\App::baseUrl('/invoices/' . $inv['id'] . '/pay') ?>" 
                                               class="btn btn-xs btn-primary" 
                                               style="font-weight: 800; padding: 4px 6px; background: #0284c7; border-color: #0284c7; font-size: 0.72rem; justify-content: center; display: flex; align-items: center; gap: 4px; width: 100%;" 
                                               title="Buka Halaman Pembayaran & Konfirmasi Pelunasan Hutang">
                                                <span>💳</span> <span>Bayar Hutang</span>
                                            </a>
                                            <button type="button" 
                                                    class="btn btn-xs btn-outline-warning" 
                                                    onclick="quickSendDebtReminder(<?= (int)$inv['id'] ?>, this)" 
                                                    style="font-weight: 700; padding: 4px 6px; color: #b45309; border-color: #f59e0b; font-size: 0.72rem; justify-content: center; display: flex; align-items: center; gap: 4px; width: 100%;" 
                                                    title="Kirim Pengingat Tagihan Sisa Hutang ke WhatsApp Pasien">
                                                <span>📲</span> <span>Ingatkan WA</span>
                                            </button>
                                        <?php endif; ?>
                                        <?php if ($pStatus !== 'cancelled' && $cStatus !== 'approved'): ?>
                                            <?php if (($user['role'] ?? '') === 'admin'): ?>
                                                <?php if ($cStatus === 'pending'): ?>
                                                    <button type="button" 
                                                            class="btn btn-xs btn-primary btn-review-void-trigger"
                                                            data-id="<?= (int)$inv['id'] ?>"
                                                            data-inv="<?= htmlspecialchars($inv['invoice_number']) ?>"
                                                            data-patient="<?= htmlspecialchars($inv['patient_name']) ?>"
                                                            data-amount="Rp <?= number_format((float)$inv['total_amount'], 0, ',', '.') ?>"
                                                            data-method="<?= htmlspecialchars(strtoupper($inv['payment_method'])) ?>"
                                                            data-deposit="<?= (float) $inv['deposit_deducted'] ?>"
                                                            data-requester="<?= htmlspecialchars($inv['cancel_requested_by_name'] ?: 'Petugas Kasir') ?>"
                                                            data-reason="<?= htmlspecialchars($inv['cancel_reason'] ?: '-') ?>"
                                                            style="font-weight: 800; padding: 4px 6px; font-size: 0.72rem; justify-content: center; display: flex; align-items: center; gap: 4px; width: 100%;">
                                                        <span>⚖️</span> <span>ACC / Tolak</span>
                                                    </button>
                                                <?php else: ?>
                                                    <button type="button" 
                                                            class="btn btn-xs btn-outline-danger btn-direct-void-trigger"
                                                            data-id="<?= (int)$inv['id'] ?>"
                                                            data-inv="<?= htmlspecialchars($inv['invoice_number']) ?>"
                                                            data-patient="<?= htmlspecialchars($inv['patient_name']) ?>"
                                                            data-amount="Rp <?= number_format((float)$inv['total_amount'], 0, ',', '.') ?>"
                                                            data-method="<?= htmlspecialchars(strtoupper($inv['payment_method'])) ?>"
                                                            data-deposit="<?= (float) $inv['deposit_deducted'] ?>"
                                                            style="font-weight: 700; padding: 4px 6px; font-size: 0.72rem; justify-content: center; display: flex; align-items: center; gap: 4px; width: 100%;">
                                                        <span>⚠️</span> <span>Void</span>
                                                    </button>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <?php if ($cStatus === 'pending'): ?>
                                                    <span style="font-size: 0.7rem; color: #b45309; font-weight: 700; text-align: center; padding: 2px;">
                                                        ⏳ Menunggu ACC
                                                    </span>
                                                <?php else: ?>
                                                    <button type="button" 
                                                            class="btn btn-xs btn-outline-warning btn-request-cancel-trigger"
                                                            data-id="<?= (int)$inv['id'] ?>"
                                                            data-inv="<?= htmlspecialchars($inv['invoice_number']) ?>"
                                                            data-patient="<?= htmlspecialchars($inv['patient_name']) ?>"
                                                            data-amount="Rp <?= number_format((float)$inv['total_amount'], 0, ',', '.') ?>"
                                                            data-method="<?= htmlspecialchars(strtoupper($inv['payment_method'])) ?>"
                                                            data-deposit="<?= (float) $inv['deposit_deducted'] ?>"
                                                            style="font-weight: 700; padding: 4px 6px; color: #b45309; border-color: #f59e0b; font-size: 0.72rem; justify-content: center; display: flex; align-items: center; gap: 4px; width: 100%;">
                                                        <span>⚠️</span> <span>Ajukan Batal</span>
                                                    </button>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<!-- Modal Resepsionis: Permohonan Batal (Request Void) -->
<div id="modalRequestCancel" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.6); z-index: 99999; align-items: center; justify-content: center; padding: 1rem;">
    <div style="background: #ffffff; border-radius: 12px; max-width: 480px; width: 100%; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.2); overflow: hidden;">
        <form method="POST" action="<?= \App\Config\App::baseUrl('/cashier/cancel-request') ?>" style="margin: 0;">
            <input type="hidden" name="invoice_id" id="req_invoice_id" value="">

            <div style="padding: 1.25rem; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; background: #fffbeb;">
                <div>
                    <h3 style="margin: 0; font-size: 1.05rem; font-weight: 800; color: #92400e;">
                        ⚠️ Ajukan Pembatalan Nota (Void)
                    </h3>
                    <div style="font-size: 0.78rem; color: #b45309; margin-top: 2px;">
                        Permohonan ini akan diteruskan ke Admin untuk di-ACC
                    </div>
                </div>
                <button type="button" onclick="closeModal('modalRequestCancel')" style="background: transparent; border: none; font-size: 1.2rem; cursor: pointer; color: #94a3b8;">✕</button>
            </div>

            <div style="padding: 1.25rem;">
                <div style="background: #f8fafc; border-radius: 8px; padding: 0.75rem; margin-bottom: 1rem; font-size: 0.82rem; border: 1px solid #e2e8f0;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.25rem;">
                        <span style="color: #64748b;">No. E-Nota:</span>
                        <strong style="color: #0f172a; font-family: monospace;" id="req_inv_num">-</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.25rem;">
                        <span style="color: #64748b;">Pasien:</span>
                        <strong style="color: #0f172a;" id="req_patient">-</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span style="color: #64748b;">Total Bayar:</span>
                        <strong style="color: #059669;" id="req_amount">-</strong>
                    </div>
                </div>

                <div class="form-group" style="margin-bottom: 0.5rem;">
                    <label style="display: block; font-size: 0.8rem; font-weight: 700; color: #334155; margin-bottom: 0.35rem;">
                        Alasan Pembatalan Transaksi <span style="color: #ef4444;">*</span>:
                    </label>
                    <textarea name="reason" rows="3" class="form-control" placeholder="Contoh: Pasien keliru memilih paket layanan, transaksi akan diulang dengan tarif yang benar..." required style="width: 100%; font-size: 0.85rem; padding: 0.5rem;"></textarea>
                    <div style="font-size: 0.72rem; color: #64748b; margin-top: 0.35rem;">
                        Tuliskan alasan jelas agar Admin dapat segera meninjau dan menyetujui.
                    </div>
                </div>
            </div>

            <div style="padding: 1rem 1.25rem; background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; justify-content: flex-end; gap: 0.5rem;">
                <button type="button" onclick="closeModal('modalRequestCancel')" class="btn btn-secondary" style="font-size: 0.84rem;">Batal</button>
                <button type="submit" class="btn btn-warning" style="font-size: 0.84rem; font-weight: 800; background: #f59e0b; border-color: #f59e0b; color: #fff;">
                    🚀 Kirim Permohonan ke Admin
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Admin: Direct Void (Pembatalan Langsung) -->
<div id="modalDirectVoid" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.6); z-index: 99999; align-items: center; justify-content: center; padding: 1rem;">
    <div style="background: #ffffff; border-radius: 12px; max-width: 480px; width: 100%; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.2); overflow: hidden;">
        <form method="POST" action="<?= \App\Config\App::baseUrl('/admin/cashier/direct-void') ?>" style="margin: 0;" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan (VOID) nota ini secara langsung?');">
            <input type="hidden" name="invoice_id" id="dv_invoice_id" value="">

            <div style="padding: 1.25rem; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; background: #fef2f2;">
                <div>
                    <h3 style="margin: 0; font-size: 1.05rem; font-weight: 800; color: #b91c1c;">
                        ⚠️ Pembatalan Langsung (Direct Void Admin)
                    </h3>
                    <div style="font-size: 0.78rem; color: #ef4444; margin-top: 2px;">
                        Transaksi akan segera dibatalkan tanpa menunggu permohonan
                    </div>
                </div>
                <button type="button" onclick="closeModal('modalDirectVoid')" style="background: transparent; border: none; font-size: 1.2rem; cursor: pointer; color: #94a3b8;">✕</button>
            </div>

            <div style="padding: 1.25rem;">
                <div style="background: #f8fafc; border-radius: 8px; padding: 0.75rem; margin-bottom: 1rem; font-size: 0.82rem; border: 1px solid #e2e8f0;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.25rem;">
                        <span style="color: #64748b;">No. E-Nota:</span>
                        <strong style="color: #0f172a; font-family: monospace;" id="dv_inv_num">-</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.25rem;">
                        <span style="color: #64748b;">Pasien:</span>
                        <strong style="color: #0f172a;" id="dv_patient">-</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span style="color: #64748b;">Total Bayar:</span>
                        <strong style="color: #059669;" id="dv_amount">-</strong>
                    </div>
                </div>

                <div id="dv_deposit_alert" style="display: none; background: #f5f3ff; border: 1.5px solid #c4b5fd; border-radius: 8px; padding: 0.65rem 0.85rem; margin-bottom: 1rem; font-size: 0.78rem; color: #5b21b6;">
                    <strong>ℹ️ Saldo Deposit:</strong> Transaksi menggunakan saldo deposit <span id="dv_deposit_amt" style="font-weight: 800;">Rp 0</span>. Saldo ini akan otomatis dikembalikan ke pasien.
                </div>

                <div class="form-group" style="margin-bottom: 0.5rem;">
                    <label style="display: block; font-size: 0.8rem; font-weight: 700; color: #334155; margin-bottom: 0.35rem;">
                        Alasan Void Transaksi <span style="color: #ef4444;">*</span>:
                    </label>
                    <textarea name="reason" rows="2" class="form-control" placeholder="Contoh: Kesalahan input kasir, transaksi dibatalkan..." required style="width: 100%; font-size: 0.85rem; padding: 0.5rem;"></textarea>
                </div>
            </div>

            <div style="padding: 1rem 1.25rem; background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; justify-content: flex-end; gap: 0.5rem;">
                <button type="button" onclick="closeModal('modalDirectVoid')" class="btn btn-secondary" style="font-size: 0.84rem;">Batal</button>
                <button type="submit" class="btn btn-danger" style="font-size: 0.84rem; font-weight: 800; background: #dc2626; border-color: #dc2626; color: #fff;">
                    🔴 Eksekusi Void Sekarang
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Admin: Quick Review Void -->
<div id="modalReviewVoidHistory" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.6); z-index: 99999; align-items: center; justify-content: center; padding: 1rem;">
    <div style="background: #ffffff; border-radius: 12px; max-width: 500px; width: 100%; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.2); overflow: hidden;">
        <form method="POST" action="<?= \App\Config\App::baseUrl('/admin/cashier/cancel-review') ?>" id="formReviewVoidHistory" style="margin: 0;">
            <input type="hidden" name="invoice_id" id="qrv_invoice_id" value="">
            <input type="hidden" name="decision" id="qrv_decision" value="approve">

            <div style="padding: 1.25rem; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; background: #f8fafc;">
                <div>
                    <h3 style="margin: 0; font-size: 1.05rem; font-weight: 800; color: #0f172a;">
                        ⚖️ Review Permohonan Batal
                    </h3>
                    <div style="font-size: 0.78rem; color: #64748b; margin-top: 2px;">
                        Tinjau permohonan pembatalan dari kasir
                    </div>
                </div>
                <button type="button" onclick="closeModal('modalReviewVoidHistory')" style="background: transparent; border: none; font-size: 1.2rem; cursor: pointer; color: #94a3b8;">✕</button>
            </div>

            <div style="padding: 1.25rem;">
                <div style="background: #f1f5f9; border-radius: 8px; padding: 0.85rem; margin-bottom: 1rem; font-size: 0.82rem;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.25rem;">
                        <span style="color: #64748b;">No. E-Nota:</span>
                        <strong style="color: #0f172a; font-family: monospace;" id="qrv_inv_num">-</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.25rem;">
                        <span style="color: #64748b;">Pasien:</span>
                        <strong style="color: #0f172a;" id="qrv_patient">-</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.25rem;">
                        <span style="color: #64748b;">Total Bayar:</span>
                        <strong style="color: #059669;" id="qrv_amount">-</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.25rem;">
                        <span style="color: #64748b;">Pemohon:</span>
                        <strong style="color: #0f172a;" id="qrv_requester">-</strong>
                    </div>
                    <div style="margin-top: 0.5rem; padding-top: 0.5rem; border-top: 1px dashed #cbd5e1;">
                        <div style="color: #64748b; font-size: 0.75rem; font-weight: 700; margin-bottom: 2px;">Alasan Kasir:</div>
                        <div id="qrv_reason" style="color: #854d0e; font-style: italic; background: #fffbeb; padding: 4px 8px; border-radius: 4px; border: 1px solid #fef08a;">
                            -
                        </div>
                    </div>
                </div>

                <div id="qrv_deposit_alert" style="display: none; background: #f5f3ff; border: 1.5px solid #c4b5fd; border-radius: 8px; padding: 0.65rem 0.85rem; margin-bottom: 1rem; font-size: 0.78rem; color: #5b21b6;">
                    <strong>ℹ️ Auto-Refund Deposit:</strong> Transaksi menggunakan saldo deposit <span id="qrv_deposit_amt" style="font-weight: 800;">Rp 0</span>. Jika di-ACC, saldo otomatis dikembalikan ke pasien.
                </div>

                <div class="form-group" style="margin-bottom: 0.5rem;">
                    <label style="display: block; font-size: 0.8rem; font-weight: 700; color: #334155; margin-bottom: 0.35rem;">
                        Catatan Review (Opsional / Wajib jika Menolak):
                    </label>
                    <textarea name="review_notes" id="qrv_notes" rows="2" class="form-control" placeholder="Tuliskan catatan persetujuan / alasan penolakan..." style="width: 100%; font-size: 0.85rem; padding: 0.5rem;"></textarea>
                </div>
            </div>

            <div style="padding: 1rem 1.25rem; background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; justify-content: flex-end; gap: 0.5rem;">
                <button type="button" onclick="closeModal('modalReviewVoidHistory')" class="btn btn-secondary" style="font-size: 0.84rem;">Batal</button>
                <button type="button" onclick="submitQuickDecision('reject')" class="btn btn-outline-danger" style="font-size: 0.84rem; font-weight: 700;">
                    ❌ Tolak
                </button>
                <button type="button" onclick="submitQuickDecision('approve')" class="btn btn-danger" style="font-size: 0.84rem; font-weight: 800; background: #dc2626; border-color: #dc2626; color: #fff;">
                    ✅ ACC &amp; Void
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function closeModal(id) {
    const el = document.getElementById(id);
    if (el) el.style.display = 'none';
}

function submitQuickDecision(decision) {
    const form = document.getElementById('formReviewVoidHistory');
    const decisionInput = document.getElementById('qrv_decision');
    const notesInput = document.getElementById('qrv_notes');

    decisionInput.value = decision;
    if (decision === 'reject') {
        if (!notesInput.value.trim()) {
            alert('Silakan tuliskan alasan penolakan pada kolom Catatan Review.');
            notesInput.focus();
            return;
        }
        if (!confirm('Apakah Anda yakin ingin MENOLAK permohonan pembatalan ini?')) return;
    } else {
        if (!confirm('Apakah Anda yakin ingin MENYETUJUI (ACC) pembatalan transaksi ini?')) return;
    }

    form.submit();
}

document.addEventListener('DOMContentLoaded', function() {
    // Export dropdown
    const btnExp = document.getElementById('btnExportInvoiceDropdown');
    const menuExp = document.getElementById('exportInvoiceDropdownMenu');
    if (btnExp && menuExp) {
        btnExp.addEventListener('click', function(e) {
            e.stopPropagation();
            menuExp.style.display = (menuExp.style.display === 'none' || menuExp.style.display === '') ? 'block' : 'none';
        });
        document.addEventListener('click', function(e) {
            if (!menuExp.contains(e.target) && e.target !== btnExp) {
                menuExp.style.display = 'none';
            }
        });
    }

    // Modal Request Cancel Trigger (Receptionist)
    document.querySelectorAll('.btn-request-cancel-trigger').forEach(btn => {
        btn.addEventListener('click', function() {
            document.getElementById('req_invoice_id').value = this.dataset.id;
            document.getElementById('req_inv_num').textContent = this.dataset.inv;
            document.getElementById('req_patient').textContent = this.dataset.patient;
            document.getElementById('req_amount').textContent = this.dataset.amount;
            document.getElementById('modalRequestCancel').style.display = 'flex';
        });
    });

    // Modal Direct Void Trigger (Admin)
    document.querySelectorAll('.btn-direct-void-trigger').forEach(btn => {
        btn.addEventListener('click', function() {
            document.getElementById('dv_invoice_id').value = this.dataset.id;
            document.getElementById('dv_inv_num').textContent = this.dataset.inv;
            document.getElementById('dv_patient').textContent = this.dataset.patient;
            document.getElementById('dv_amount').textContent = this.dataset.amount;

            const dep = parseFloat(this.dataset.deposit || '0');
            const alertBox = document.getElementById('dv_deposit_alert');
            if (dep > 0) {
                document.getElementById('dv_deposit_amt').textContent = 'Rp ' + dep.toLocaleString('id-ID');
                alertBox.style.display = 'block';
            } else {
                alertBox.style.display = 'none';
            }
            document.getElementById('modalDirectVoid').style.display = 'flex';
        });
    });

    // Modal Review Void Trigger (Admin Quick ACC)
    document.querySelectorAll('.btn-review-void-trigger').forEach(btn => {
        btn.addEventListener('click', function() {
            document.getElementById('qrv_invoice_id').value = this.dataset.id;
            document.getElementById('qrv_inv_num').textContent = this.dataset.inv;
            document.getElementById('qrv_patient').textContent = this.dataset.patient;
            document.getElementById('qrv_amount').textContent = this.dataset.amount;
            document.getElementById('qrv_requester').textContent = this.dataset.requester;
            document.getElementById('qrv_reason').textContent = `"${this.dataset.reason}"`;
            document.getElementById('qrv_notes').value = '';

            const dep = parseFloat(this.dataset.deposit || '0');
            const alertBox = document.getElementById('qrv_deposit_alert');
            if (dep > 0) {
                document.getElementById('qrv_deposit_amt').textContent = 'Rp ' + dep.toLocaleString('id-ID');
                alertBox.style.display = 'block';
            } else {
                alertBox.style.display = 'none';
            }
            document.getElementById('modalReviewVoidHistory').style.display = 'flex';
        });
    });

    // Close modals on clicking background backdrop
    ['modalRequestCancel', 'modalDirectVoid', 'modalReviewVoidHistory'].forEach(id => {
        const m = document.getElementById(id);
        if (m) {
            m.addEventListener('click', function(e) {
                if (e.target === m) closeModal(id);
            });
        }
    });
});

function quickSendDebtReminder(invId, btn) {
    if (!confirm('Kirim pesan pengingat hutang ke nomor WhatsApp pasien ini?')) {
        return;
    }
    const originalText = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '⏳...';

    fetch('<?= \App\Config\App::baseUrl('/invoices/') ?>' + invId + '/send-debt-reminder', {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(r => r.json())
    .then(data => {
        btn.disabled = false;
        btn.innerHTML = originalText;
        if (data.success) {
            alert('✅ Pengingat hutang berhasil dikirim ke WhatsApp ' + data.phone + '!');
            if (data.wa_link) {
                window.open(data.wa_link, '_blank');
            }
        } else {
            alert('⚠️ ' + (data.error || 'Gagal mengirim pengingat.'));
            if (data.wa_link) {
                window.open(data.wa_link, '_blank');
            }
        }
    })
    .catch(err => {
        btn.disabled = false;
        btn.innerHTML = originalText;
        alert('Gagal menghubungi server: ' + err.message);
    });
}
</script>
