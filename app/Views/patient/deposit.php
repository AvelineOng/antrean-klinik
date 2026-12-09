<div class="container" style="padding-top: 1.5rem; padding-bottom: 3.5rem;">

    <!-- ======================================================== -->
    <!-- 1. HEADER BANNER                                         -->
    <!-- ======================================================== -->
    <div class="card" style="margin-bottom: 1.5rem; background: linear-gradient(135deg, #ffffff 0%, #fffbeb 100%); border: 1px solid #fde68a; border-left: 5px solid #d97706; padding: 1.5rem; box-shadow: 0 4px 14px rgba(217, 119, 6, 0.08);">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1.25rem;">
            <div style="display: flex; align-items: center; gap: 1rem;">
                <div style="width: 60px; height: 60px; border-radius: 50%; background: #fef3c7; color: #b45309; font-size: 2rem; display: flex; align-items: center; justify-content: center; flex-shrink: 0; box-shadow: 0 4px 10px rgba(217,119,6,0.2); border: 2px solid #fde68a;">
                    💰
                </div>
                <div>
                    <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap; margin-bottom: 0.25rem;">
                        <h1 style="font-size: 1.5rem; font-weight: 800; color: #78350f; margin: 0; line-height: 1.2;">
                            Buku Mutasi &amp; Riwayat Saldo Deposit
                        </h1>
                        <span class="badge" style="background: #fef3c7; color: #92400e; font-size: 0.72rem; padding: 0.25rem 0.6rem; border: 1px solid #fde68a; font-weight: 800;">
                            PASIEN: <?= htmlspecialchars($patient['name'] ?? ($user['name'] ?? 'Pasien')) ?>
                        </span>
                    </div>
                    <p style="font-size: 0.88rem; color: #92400e; margin: 0; opacity: 0.9;">
                        Transparansi lengkap catatan pengisian dana (top-up) serta pemotongan otomatis saat membayar layanan atau obat di klinik.
                    </p>
                </div>
            </div>
            <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
                <a href="<?= \App\Config\App::baseUrl('/patient/dashboard') ?>" class="btn btn-secondary" style="padding: 0.65rem 1.15rem; font-weight: 700;">
                    👤 Akun &amp; Rekam Medis
                </a>
                <a href="<?= \App\Config\App::baseUrl('/booking') ?>" class="btn btn-primary" style="padding: 0.65rem 1.25rem; font-weight: 700; box-shadow: 0 4px 10px rgba(5,150,105,0.25);">
                    📅 + Pendaftaran Baru
                </a>
            </div>
        </div>
    </div>

    <!-- ======================================================== -->
    <!-- 2. QUICK STATS SUMMARY CARDS                             -->
    <!-- ======================================================== -->
    <div class="grid-4" style="margin-bottom: 2rem;">
        <!-- Card 1: Saldo Aktif -->
        <div class="card" style="padding: 1.15rem 1.25rem; display: flex; align-items: center; gap: 1rem; border-left: 4px solid #d97706; box-shadow: 0 2px 6px rgba(0,0,0,0.03);">
            <div style="font-size: 2rem; background: #fef3c7; width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; border: 1px solid #fde68a; flex-shrink: 0;">💰</div>
            <div>
                <div style="font-size: 1.35rem; font-weight: 900; color: #b45309; line-height: 1.1;">
                    Rp <?= number_format((float)($patient['deposit_balance'] ?? 0), 0, ',', '.') ?>
                </div>
                <div style="font-size: 0.78rem; font-weight: 700; color: #78350f; text-transform: uppercase; margin-top: 0.25rem;">Sisa Saldo Deposit Aktif</div>
            </div>
        </div>

        <!-- Card 2: Total Top-Up -->
        <div class="card" style="padding: 1.15rem 1.25rem; display: flex; align-items: center; gap: 1rem; border-left: 4px solid #059669; box-shadow: 0 2px 6px rgba(0,0,0,0.03);">
            <div style="font-size: 2rem; background: #ecfdf5; width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; border: 1px solid #a7f3d0; flex-shrink: 0;">📈</div>
            <div>
                <div style="font-size: 1.35rem; font-weight: 900; color: #059669; line-height: 1.1;">
                    + Rp <?= number_format($totalDepositTopup ?? 0, 0, ',', '.') ?>
                </div>
                <div style="font-size: 0.78rem; font-weight: 700; color: #047857; text-transform: uppercase; margin-top: 0.25rem;">Total Top-Up Masuk</div>
            </div>
        </div>

        <!-- Card 3: Total Terpakai -->
        <div class="card" style="padding: 1.15rem 1.25rem; display: flex; align-items: center; gap: 1rem; border-left: 4px solid #dc2626; box-shadow: 0 2px 6px rgba(0,0,0,0.03);">
            <div style="font-size: 2rem; background: #fef2f2; width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; border: 1px solid #fecaca; flex-shrink: 0;">📉</div>
            <div>
                <div style="font-size: 1.35rem; font-weight: 900; color: #dc2626; line-height: 1.1;">
                    - Rp <?= number_format($totalDepositDeducted ?? 0, 0, ',', '.') ?>
                </div>
                <div style="font-size: 0.78rem; font-weight: 700; color: #991b1b; text-transform: uppercase; margin-top: 0.25rem;">Total Terpakai di Kasir</div>
            </div>
        </div>

        <!-- Card 4: Status Pemakaian -->
        <div class="card" style="padding: 1.15rem 1.25rem; display: flex; align-items: center; gap: 1rem; border-left: 4px solid #0284c7; box-shadow: 0 2px 6px rgba(0,0,0,0.03);">
            <div style="font-size: 2rem; background: #eff6ff; width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; border: 1px solid #bfdbfe; flex-shrink: 0;">💳</div>
            <div>
                <div style="font-size: 1.1rem; font-weight: 900; line-height: 1.1;">
                    <?php if (($totalDepositDeducted ?? 0) > 0): ?>
                        <span style="color: #059669;">✅ Pernah Dipakai</span>
                    <?php elseif (!empty($depositHistory)): ?>
                        <span style="color: #0284c7;">💎 Utuh (Belum Dipakai)</span>
                    <?php else: ?>
                        <span style="color: #64748b;">Belum Ada Saldo</span>
                    <?php endif; ?>
                </div>
                <div style="font-size: 0.78rem; font-weight: 700; color: #475569; text-transform: uppercase; margin-top: 0.25rem;">Status Pemakaian Saldo</div>
            </div>
        </div>
    </div>

    <!-- ======================================================== -->
    <!-- 3. MUTATION HISTORY TABLE CARD                           -->
    <!-- ======================================================== -->
    <div class="card" style="margin-bottom: 2rem; border-top: 4px solid #d97706; box-shadow: 0 6px 18px rgba(0,0,0,0.04); border-radius: 14px; overflow: hidden; border: 1px solid #cbd5e1; border-top: 4px solid #d97706;">
        <div class="card-header" style="background: #f8fafc; padding: 1.25rem 1.5rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; border-bottom: 1px solid #e2e8f0;">
            <div style="display: flex; align-items: center; gap: 0.65rem;">
                <h2 style="font-size: 1.2rem; font-weight: 800; color: #0f172a; margin: 0; display: flex; align-items: center; gap: 0.5rem;">
                    <span>📜</span> Daftar Mutasi Transaksi Saldo
                </h2>
                <span class="badge" style="background: #e2e8f0; color: #334155; font-size: 0.75rem; padding: 0.25rem 0.65rem; font-weight: 800;">
                    <?= count($depositHistory ?? []) ?> Transaksi
                </span>
            </div>

            <!-- Instant Client-Side Filter Tabs -->
            <div style="display: flex; gap: 0.35rem; background: #e2e8f0; padding: 0.25rem; border-radius: 8px; border: 1px solid #cbd5e1;">
                <button type="button" class="btn btn-xs filter-tab-btn active" onclick="filterTransactions('all', this)" style="padding: 0.35rem 0.75rem; font-weight: 700; border-radius: 6px; background: #0f172a; color: #ffffff;">
                    Semua (<?= count($depositHistory ?? []) ?>)
                </button>
                <button type="button" class="btn btn-xs filter-tab-btn" onclick="filterTransactions('topup', this)" style="padding: 0.35rem 0.75rem; font-weight: 700; border-radius: 6px; background: transparent; color: #475569; border: none;">
                    🟢 Top-Up Saja
                </button>
                <button type="button" class="btn btn-xs filter-tab-btn" onclick="filterTransactions('payment_deduction', this)" style="padding: 0.35rem 0.75rem; font-weight: 700; border-radius: 6px; background: transparent; color: #475569; border: none;">
                    🔴 Pemakaian Kasir
                </button>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table" id="depositTable" style="margin: 0;">
                <thead>
                    <tr>
                        <th style="min-width: 140px;">Tanggal &amp; Waktu</th>
                        <th style="min-width: 170px;">Status / Jenis Mutasi</th>
                        <th style="min-width: 240px;">Keterangan &amp; Transaksi</th>
                        <th style="min-width: 140px; text-align: right;">Nominal Mutasi</th>
                        <th style="min-width: 160px; text-align: right;">Sisa Saldo</th>
                        <th style="min-width: 120px; text-align: center;">Dokumen</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($depositHistory)): ?>
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 4rem 1rem; color: #64748b; background: #ffffff;">
                                <div style="font-size: 2.75rem; margin-bottom: 0.5rem;">💳</div>
                                <div style="font-weight: 800; color: #0f172a; font-size: 1.1rem;">Belum Ada Riwayat Mutasi Deposit</div>
                                <div style="font-size: 0.88rem; margin-top: 0.35rem; max-width: 480px; margin-left: auto; margin-right: auto; line-height: 1.5; color: #64748b;">
                                    Jika Anda melakukan pengisian saldo paket terapi atau tindakan akupunktur/fisioterapi di klinik, seluruh mutasi penambahan dan pemotongan otomatis akan tercatat rapi dan transparan di sini.
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($depositHistory as $dh): 
                            $isTopup = ($dh['transaction_type'] === 'topup');
                            $isDeduction = ($dh['transaction_type'] === 'payment_deduction');
                            $isRefund = ($dh['transaction_type'] === 'refund');
                            $typeClass = htmlspecialchars($dh['transaction_type']);
                        ?>
                            <tr class="tx-row" data-type="<?= $typeClass ?>" style="<?= $isDeduction ? 'background: #fffafa;' : '' ?>">
                                <!-- 1. Tanggal & Waktu -->
                                <td>
                                    <div style="font-weight: 800; color: #0f172a; font-size: 0.92rem;">
                                        📅 <?= date('d M Y', strtotime($dh['created_at'])) ?>
                                    </div>
                                    <div style="font-size: 0.8rem; color: #64748b; margin-top: 0.15rem;">
                                        ⏰ <?= date('H:i', strtotime($dh['created_at'])) ?> WIB
                                    </div>
                                </td>

                                <!-- 2. Status / Jenis Mutasi -->
                                <td>
                                    <?php if ($isTopup): ?>
                                        <span class="badge badge-available" style="font-size: 0.78rem; padding: 0.35rem 0.65rem; font-weight: 800;">
                                            🟢 TOP-UP SALDO
                                        </span>
                                        <div style="font-size: 0.76rem; color: #047857; margin-top: 0.25rem; font-weight: 700;">
                                            + Saldo Bertambah
                                        </div>
                                    <?php elseif ($isDeduction): ?>
                                        <span class="badge" style="background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; font-size: 0.78rem; padding: 0.35rem 0.65rem; font-weight: 800;">
                                            🔴 TERPAKAI DI KASIR
                                        </span>
                                        <div style="font-size: 0.76rem; color: #dc2626; margin-top: 0.25rem; font-weight: 700;">
                                            - Potong Saldo Layanan
                                        </div>
                                    <?php elseif ($isRefund): ?>
                                        <span class="badge badge-booked" style="font-size: 0.78rem; padding: 0.35rem 0.65rem; font-weight: 800;">
                                            ↩️ PENGEMBALIAN
                                        </span>
                                        <div style="font-size: 0.76rem; color: #b45309; margin-top: 0.25rem; font-weight: 700;">
                                            Refund Saldo
                                        </div>
                                    <?php else: ?>
                                        <span class="badge badge-secondary" style="font-size: 0.78rem; padding: 0.35rem 0.65rem; font-weight: 800;">
                                            ⚖️ PENYESUAIAN
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <!-- 3. Keterangan & Transaksi -->
                                <td>
                                    <div style="font-weight: 700; color: #0f172a; font-size: 0.92rem; line-height: 1.4;">
                                        <?= htmlspecialchars($dh['notes'] ?? ($isTopup ? 'Top-Up Saldo Deposit Klinik' : 'Pembayaran Layanan Medis / Obat')) ?>
                                    </div>
                                    <div style="font-size: 0.78rem; color: #64748b; margin-top: 0.25rem; display: flex; align-items: center; gap: 0.4rem; flex-wrap: wrap;">
                                        <?php if (!empty($dh['invoice_number'])): ?>
                                            <span style="font-family: monospace; font-weight: 800; color: #0284c7; background: #f0f9ff; padding: 0.15rem 0.45rem; border-radius: 4px; border: 1px solid #bae6fd;">
                                                E-Nota: <?= htmlspecialchars($dh['invoice_number']) ?>
                                            </span>
                                        <?php endif; ?>
                                        <?php if (!empty($dh['payment_method']) && $isTopup): ?>
                                            <span style="background: #f1f5f9; padding: 0.15rem 0.45rem; border-radius: 4px; font-weight: 600;">
                                                Metode: <?= htmlspecialchars($dh['payment_method']) ?>
                                            </span>
                                        <?php endif; ?>
                                        <?php if (!empty($dh['creator_name'])): ?>
                                            <span>• Petugas: <strong><?= htmlspecialchars($dh['creator_name']) ?></strong></span>
                                        <?php endif; ?>
                                    </div>
                                </td>

                                <!-- 4. Nominal Mutasi -->
                                <td style="text-align: right;">
                                    <?php if ($isTopup): ?>
                                        <div style="font-weight: 900; color: #059669; font-size: 1.05rem;">
                                            + Rp <?= number_format((float)$dh['amount'], 0, ',', '.') ?>
                                        </div>
                                    <?php elseif ($isDeduction): ?>
                                        <div style="font-weight: 900; color: #dc2626; font-size: 1.05rem;">
                                            - Rp <?= number_format((float)$dh['amount'], 0, ',', '.') ?>
                                        </div>
                                    <?php else: ?>
                                        <div style="font-weight: 900; color: #0f172a; font-size: 1.05rem;">
                                            Rp <?= number_format((float)$dh['amount'], 0, ',', '.') ?>
                                        </div>
                                    <?php endif; ?>
                                </td>

                                <!-- 5. Sisa Saldo Setelah Transaksi -->
                                <td style="text-align: right;">
                                    <div style="font-weight: 900; color: #0f172a; font-size: 1rem;">
                                        Rp <?= number_format((float)$dh['balance_after'], 0, ',', '.') ?>
                                    </div>
                                    <div style="font-size: 0.72rem; color: #64748b; margin-top: 0.15rem;">
                                        Sebelum: Rp <?= number_format((float)$dh['balance_before'], 0, ',', '.') ?>
                                    </div>
                                </td>

                                <!-- 6. Dokumen / Cetak Kwitansi & E-Nota -->
                                <td style="text-align: center;">
                                    <?php if ($isTopup): ?>
                                        <a href="<?= \App\Config\App::baseUrl('/deposit/receipt/' . $dh['id']) ?>" target="_blank" class="btn btn-xs btn-secondary" style="font-size: 0.74rem; padding: 0.25rem 0.55rem; font-weight: 700; white-space: nowrap;">
                                            🖨️ Kwitansi
                                        </a>
                                    <?php elseif ($isDeduction && !empty($dh['invoice_id'])): ?>
                                        <a href="<?= \App\Config\App::baseUrl('/invoices/' . $dh['invoice_id']) ?>" target="_blank" class="btn btn-xs btn-primary" style="font-size: 0.74rem; padding: 0.25rem 0.55rem; font-weight: 700; white-space: nowrap; background: #0284c7; border-color: #0284c7;">
                                            🧾 E-Nota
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

        <!-- Footer Catatan Transparansi -->
        <div style="background: #f8fafc; padding: 0.85rem 1.5rem; border-top: 1px solid #f1f5f9; font-size: 0.82rem; color: #64748b; display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
            <span>💡</span>
            <span><strong>Transparansi Saldo Deposit:</strong> Saldo deposit Anda dipotong secara otomatis di kasir hanya saat Anda checkout layanan terapi atau resep obat. Seluruh bukti kwitansi top-up dan E-Nota digital dapat Anda buka kapan saja.</span>
        </div>
    </div>

    <!-- ======================================================== -->
    <!-- 4. CARA KERJA SISTEM (FULL WIDTH EDUKASI)                 -->
    <!-- ======================================================== -->
    <div class="card" style="background: #ffffff; border: 1px solid #e2e8f0; border-left: 5px solid #059669; border-radius: 12px; padding: 1.35rem 1.5rem; box-shadow: 0 4px 15px rgba(0,0,0,0.03);">
        <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 1rem;">
            <span style="font-size: 1.35rem;">💡</span>
            <h3 style="font-size: 1.05rem; font-weight: 800; color: #1e293b; margin: 0;">
                Cara Kerja Sistem Saldo Deposit Pasien:
            </h3>
        </div>
        <div class="deposit-guide-grid" style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 1.25rem;">
            <div style="display: flex; gap: 0.85rem; align-items: flex-start; background: #f8fafc; border: 1px solid #f1f5f9; border-radius: 10px; padding: 1rem;">
                <div style="font-size: 1.35rem; background: #ecfdf5; border-radius: 8px; width: 42px; height: 42px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; border: 1px solid #a7f3d0;">💳</div>
                <div>
                    <strong style="font-size: 0.92rem; color: #0f172a; display: block; margin-bottom: 0.25rem;">Praktis &amp; Bebas Tunai</strong>
                    <span style="font-size: 0.83rem; color: #475569; line-height: 1.5;">Anda tidak perlu membawa uang tunai setiap kali kontrol terapi atau tindakan akupunktur. Cukup sebutkan nama ke petugas kasir.</span>
                </div>
            </div>
            <div style="display: flex; gap: 0.85rem; align-items: flex-start; background: #f8fafc; border: 1px solid #f1f5f9; border-radius: 10px; padding: 1rem;">
                <div style="font-size: 1.35rem; background: #eff6ff; border-radius: 8px; width: 42px; height: 42px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; border: 1px solid #bfdbfe;">⚡</div>
                <div>
                    <strong style="font-size: 0.92rem; color: #0f172a; display: block; margin-bottom: 0.25rem;">Potong Otomatis di Kasir</strong>
                    <span style="font-size: 0.83rem; color: #475569; line-height: 1.5;">Petugas kasir akan memotong saldo deposit Anda sesuai rincian tindakan medis atau obat yang Anda terima dan memberikan E-Nota resmi.</span>
                </div>
            </div>
            <div style="display: flex; gap: 0.85rem; align-items: flex-start; background: #f8fafc; border: 1px solid #f1f5f9; border-radius: 10px; padding: 1rem;">
                <div style="font-size: 1.35rem; background: #fffbeb; border-radius: 8px; width: 42px; height: 42px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; border: 1px solid #fde68a;">📖</div>
                <div>
                    <strong style="font-size: 0.92rem; color: #0f172a; display: block; margin-bottom: 0.25rem;">Transparan &amp; Tervalidasi</strong>
                    <span style="font-size: 0.83rem; color: #475569; line-height: 1.5;">Setiap transaksi langsung tercatat secara *real-time* di portal ini lengkap dengan kwitansi, nomor nota, dan nama petugas pelaksana.</span>
                </div>
            </div>
        </div>
    </div>

</div>

<!-- Filter Tab Script -->
<script>
function filterTransactions(type, btn) {
    document.querySelectorAll('.filter-tab-btn').forEach(b => {
        b.style.background = 'transparent';
        b.style.color = '#475569';
    });
    btn.style.background = '#0f172a';
    btn.style.color = '#ffffff';

    const rows = document.querySelectorAll('.tx-row');
    rows.forEach(r => {
        if (type === 'all') {
            r.style.display = '';
        } else if (r.getAttribute('data-type') === type) {
            r.style.display = '';
        } else {
            r.style.display = 'none';
        }
    });
}
</script>

<style>
@media (max-width: 992px) {
    .deposit-guide-grid {
        grid-template-columns: 1fr !important;
        gap: 0.85rem !important;
    }
}
</style>
