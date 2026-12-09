<style>
@media (max-width: 640px) {
    .printable-receipt {
        padding: 1.15rem !important;
        border-radius: 12px !important;
    }
}
</style>

<div style="padding-top: 1rem; padding-bottom: 3rem; max-width: 680px; margin: 0 auto;">

    <?php
        $rolePrefix = (($user['role'] ?? 'admin') === 'admin') ? '/admin' : '/receptionist';
        $depositCode = 'DEP-' . date('Ymd', strtotime($deposit['created_at'])) . '-' . str_pad((string)$deposit['id'], 4, '0', STR_PAD_LEFT);
    ?>

    <!-- Action Bar (Hidden on print) -->
    <div class="no-print" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem;">
        <a href="<?= \App\Config\App::baseUrl($rolePrefix . '/deposit/history') ?>" class="btn btn-secondary" style="font-weight: 700;">
            &larr; Kembali ke Riwayat Deposit
        </a>
        <div style="display: flex; gap: 0.5rem;">
            <button type="button" onclick="window.print()" class="btn btn-primary" style="font-weight: 700; box-shadow: 0 4px 10px rgba(5,150,105,0.25);">
                🖨️ Cetak Kwitansi
            </button>
        </div>
    </div>

    <!-- Printable Receipt Card -->
    <div class="card printable-receipt" style="background: #ffffff; border: 2px solid #cbd5e1; border-radius: 16px; padding: 2rem; box-shadow: 0 6px 20px rgba(0,0,0,0.06);">
        
        <!-- Header -->
        <div style="text-align: center; border-bottom: 2px dashed #cbd5e1; padding-bottom: 1.25rem; margin-bottom: 1.25rem;">
            <img src="<?= \App\Config\App::asset('/images/logo.jpg') ?>" alt="Logo Klinik" style="width: 55px; height: 55px; border-radius: 50%; object-fit: cover; border: 2px solid #059669; margin-bottom: 0.5rem;">
            <h2 style="font-size: 1.35rem; font-weight: 900; color: #0f172a; margin: 0;">
                KLINIK DR. LENNY TANDYA
            </h2>
            <div style="font-size: 0.82rem; color: #64748b; margin-top: 0.2rem;">
                Spesialis Akupunktur &amp; Terapi Medik • Single Therapist
            </div>
            <div style="font-size: 0.78rem; color: #64748b; margin-top: 0.15rem;">
                Jl. Rinjani No. 16, Oro-oro Dowo, Klojen, Kota Malang • Telp: (0341) 577006
            </div>
            <div style="display: inline-block; background: #ecfdf5; border: 1px solid #86efac; color: #047857; font-weight: 800; font-size: 0.85rem; padding: 0.35rem 1rem; border-radius: 20px; margin-top: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em;">
                Kwitansi Tanda Terima Top-Up Saldo
            </div>
        </div>

        <!-- Receipt Metadata -->
        <div style="display: flex; justify-content: space-between; align-items: flex-start; font-size: 0.88rem; margin-bottom: 1.25rem; line-height: 1.6;">
            <div>
                <div style="color: #64748b;">No. Kwitansi:</div>
                <div style="font-weight: 800; font-family: monospace; color: #0f172a; font-size: 1.05rem;"><?= htmlspecialchars($depositCode) ?></div>
                <div style="color: #64748b; margin-top: 0.35rem;">Tanggal &amp; Waktu:</div>
                <div style="font-weight: 700; color: #0f172a;"><?= date('d F Y, H:i', strtotime($deposit['created_at'])) ?> WIB</div>
            </div>
            <div style="text-align: right;">
                <div style="color: #64748b;">Diterima Dari Pasien:</div>
                <div style="font-weight: 800; color: #0f172a; font-size: 1.1rem;"><?= htmlspecialchars($deposit['patient_name']) ?></div>
                <div style="font-size: 0.82rem; color: #475569;">📱 <?= htmlspecialchars($deposit['patient_phone']) ?></div>
                <?php if (!empty($deposit['patient_nik'])): ?>
                    <div style="font-size: 0.78rem; color: #64748b;">NIK: <?= htmlspecialchars($deposit['patient_nik']) ?></div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Amount Box -->
        <div style="background: #f0fdf4; border: 2px solid #86efac; border-radius: 12px; padding: 1.25rem; text-align: center; margin-bottom: 1.25rem;">
            <div style="font-size: 0.8rem; font-weight: 700; color: #047857; text-transform: uppercase; letter-spacing: 0.05em;">
                Jumlah Top-Up Deposit Diterima:
            </div>
            <div style="font-size: 2.25rem; font-weight: 900; color: #047857; line-height: 1.2; margin: 0.25rem 0;">
                Rp <?= number_format((float)$deposit['amount'], 0, ',', '.') ?>
            </div>
            <div style="font-size: 0.84rem; color: #475569; font-weight: 600; margin-top: 0.35rem;">
                Metode Pembayaran: <span style="color: #0f172a; font-weight: 800;"><?= htmlspecialchars($deposit['payment_method'] ?? 'Transfer Bank') ?></span>
            </div>
            <?php if (!empty($deposit['notes'])): ?>
                <div style="font-size: 0.8rem; color: #64748b; margin-top: 0.25rem;">
                    Catatan: <em>"<?= htmlspecialchars($deposit['notes']) ?>"</em>
                </div>
            <?php endif; ?>
        </div>

        <!-- Balance Ledger Table -->
        <div style="border: 1px solid #e2e8f0; border-radius: 10px; overflow: hidden; margin-bottom: 1.5rem;">
            <table class="table" style="margin: 0; font-size: 0.88rem;">
                <tbody>
                    <tr>
                        <td style="color: #64748b; padding: 0.65rem 1rem;">Saldo Deposit Sebelum:</td>
                        <td style="text-align: right; font-weight: 700; color: #475569; padding: 0.65rem 1rem;">
                            Rp <?= number_format((float)$deposit['balance_before'], 0, ',', '.') ?>
                        </td>
                    </tr>
                    <tr style="background: #f0fdf4;">
                        <td style="color: #059669; font-weight: 700; padding: 0.65rem 1rem;">Nominal Top-Up:</td>
                        <td style="text-align: right; font-weight: 800; color: #059669; padding: 0.65rem 1rem;">
                            + Rp <?= number_format((float)$deposit['amount'], 0, ',', '.') ?>
                        </td>
                    </tr>
                    <tr style="border-top: 2px solid #cbd5e1; background: #ffffff;">
                        <td style="color: #0f172a; font-weight: 800; font-size: 0.95rem; padding: 0.75rem 1rem;">Saldo Deposit Tersedia Sekarang:</td>
                        <td style="text-align: right; font-weight: 900; font-size: 1.15rem; color: #047857; padding: 0.75rem 1rem;">
                            Rp <?= number_format((float)$deposit['balance_after'], 0, ',', '.') ?>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Signatures & Notes -->
        <div style="display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 1rem; margin-top: 2rem; font-size: 0.85rem;">
            <div style="text-align: center; flex: 1; min-width: 130px;">
                <div style="color: #64748b; margin-bottom: 3.5rem;">Pasien / Penyetor,</div>
                <div style="font-weight: 700; color: #0f172a; border-top: 1px dashed #cbd5e1; padding-top: 0.25rem;">
                    <?= htmlspecialchars($deposit['patient_name']) ?>
                </div>
            </div>
            <div style="text-align: center; flex: 1; min-width: 130px;">
                <div style="color: #64748b; margin-bottom: 3.5rem;">Petugas Kasir Klinik,</div>
                <div style="font-weight: 700; color: #0f172a; border-top: 1px dashed #cbd5e1; padding-top: 0.25rem;">
                    <?= htmlspecialchars($deposit['creator_name'] ?? 'Kasir Klinik') ?>
                </div>
            </div>
        </div>

        <!-- Receipt Footer Note -->
        <div style="margin-top: 2rem; padding-top: 1rem; border-top: 1px dashed #e2e8f0; text-align: center; font-size: 0.75rem; color: #94a3b8; line-height: 1.5;">
            Kwitansi ini adalah bukti sah penerimaan saldo deposit di Klinik Dr. Lenny Tandya.<br>
            Saldo deposit dapat dipergunakan sewaktu-waktu untuk pembayaran terapi dan tindakan medis tanpa masa kedaluwarsa.
        </div>

    </div>

</div>

<style>
@media print {
    body { background: white !important; }
    .no-print, .sidebar, .sidebar-backdrop, .mobile-topbar, .wa-widget, footer { display: none !important; }
    .main-wrapper { margin-left: 0 !important; width: 100% !important; padding: 0 !important; }
    .container { max-width: 100% !important; padding: 0 !important; }
    .printable-receipt { border: 1px solid #000 !important; box-shadow: none !important; border-radius: 0 !important; }
}
</style>
