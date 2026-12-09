<style>
    .invoice-card {
        background: #ffffff;
        border-radius: 16px;
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.08), 0 8px 10px -6px rgba(0, 0, 0, 0.04);
        max-width: 680px;
        margin: 0 auto;
        padding: 2.25rem;
        border: 1px solid #e2e8f0;
        position: relative;
    }
    .invoice-stamp {
        position: absolute;
        top: 2rem;
        right: 2.25rem;
        border: 3px dashed #059669;
        color: #059669;
        font-weight: 900;
        font-size: 1.15rem;
        padding: 0.35rem 1rem;
        border-radius: 8px;
        transform: rotate(-6deg);
        letter-spacing: 2px;
        text-transform: uppercase;
    }
    .invoice-stamp.stamp-void {
        border-color: #dc2626 !important;
        color: #dc2626 !important;
        background: rgba(254, 226, 226, 0.7) !important;
    }
    .invoice-stamp.stamp-pending {
        border-color: #d97706 !important;
        color: #d97706 !important;
        background: rgba(254, 243, 199, 0.7) !important;
    }
    .invoice-stamp.stamp-free {
        border-color: #059669 !important;
        color: #059669 !important;
        background: rgba(236, 253, 245, 0.85) !important;
    }
    .invoice-stamp.stamp-debt {
        border-color: #dc2626 !important;
        color: #dc2626 !important;
        background: rgba(254, 226, 226, 0.85) !important;
    }
    .invoice-stamp.stamp-settled {
        border-color: #0284c7 !important;
        color: #0284c7 !important;
        background: rgba(240, 249, 255, 0.85) !important;
    }
    .watermark-void {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%) rotate(-25deg);
        font-size: 4.5rem;
        font-weight: 900;
        color: rgba(220, 38, 38, 0.12);
        border: 6px dashed rgba(220, 38, 38, 0.2);
        padding: 0.5rem 2rem;
        border-radius: 16px;
        letter-spacing: 6px;
        text-transform: uppercase;
        pointer-events: none;
        z-index: 10;
        user-select: none;
        white-space: nowrap;
    }
    .invoice-meta-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1rem;
    }
    @media (max-width: 640px) {
        .invoice-card {
            padding: 1.15rem !important;
            border-radius: 12px;
        }
        .invoice-stamp {
            position: static !important;
            display: inline-block !important;
            margin-bottom: 0.75rem !important;
            font-size: 0.9rem !important;
            padding: 0.2rem 0.65rem !important;
            transform: none !important;
        }
        .invoice-meta-grid {
            grid-template-columns: 1fr !important;
            gap: 0.75rem !important;
        }
    }
    @media print {
        body {
            background: #ffffff !important;
            padding: 0 !important;
            margin: 0 !important;
        }
        .sidebar, .navbar, .header, .no-print, nav, footer, button, .btn {
            display: none !important;
        }
        .invoice-card {
            box-shadow: none !important;
            border: none !important;
            max-width: 100% !important;
            padding: 0 !important;
            margin: 0 !important;
        }
        .container {
            max-width: 100% !important;
            padding: 0 !important;
            margin: 0 !important;
        }
    }
</style>

<div style="max-width: 900px; margin: 0 auto; margin-bottom: 3rem;">

    <?php 
        $isVoid = (($invoice['payment_status'] ?? '') === 'cancelled' || ($invoice['cancellation_status'] ?? '') === 'approved');
        $isPendingVoid = (($invoice['cancellation_status'] ?? '') === 'pending');
        $isFree = (($invoice['payment_method'] ?? '') === 'free');
        $isDebt = (($invoice['payment_method'] ?? '') === 'hutang' || ($invoice['payment_status'] ?? '') === 'unpaid');
        $isUnpaidDebt = ($isDebt && ($invoice['payment_status'] ?? '') === 'unpaid');
        $isSettledDebt = ($isDebt && ($invoice['payment_status'] ?? '') === 'paid');
        $remainingDebt = max(0, (float)($invoice['total_amount'] ?? 0) - (float)($invoice['amount_paid'] ?? 0));
    ?>

    <!-- Action Bar (Hidden on print) -->
    <div class="no-print" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem; margin-bottom: 1.5rem;">
        <a href="<?= \App\Config\App::baseUrl('/admin/cashier') ?>" class="btn btn-secondary btn-sm" style="display: inline-flex; align-items: center; gap: 0.35rem;">
            <span>⬅️</span> Ke Meja Kasir
        </a>
        <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
            <?php if ($isVoid): ?>
                <button type="button" class="btn btn-sm btn-outline-danger" id="btnSendWa" onclick="sendInvoiceWhatsApp(<?= (int)$invoice['id'] ?>)" style="display: inline-flex; align-items: center; gap: 0.4rem; font-weight: 700;">
                    <span>📲</span> Kirim Info Batal (Void) ke WhatsApp
                </button>
            <?php else: ?>
                <button type="button" class="btn btn-sm btn-outline-success" id="btnSendWa" onclick="sendInvoiceWhatsApp(<?= (int)$invoice['id'] ?>)" style="display: inline-flex; align-items: center; gap: 0.4rem; font-weight: 700;">
                    <span>📲</span> Kirim E-Nota ke WhatsApp
                </button>
            <?php endif; ?>

            <?php if ($isUnpaidDebt && !$isVoid): ?>
                <button type="button" class="btn btn-sm btn-outline-warning" id="btnSendDebtReminder" onclick="sendDebtReminder(<?= (int)$invoice['id'] ?>)" style="display: inline-flex; align-items: center; gap: 0.4rem; font-weight: 700; color: #b45309; border-color: #f59e0b;">
                    <span>📲</span> Kirim Pengingat Hutang (WA)
                </button>
                <button type="button" class="btn btn-sm btn-success" onclick="openSettleModal()" style="display: inline-flex; align-items: center; gap: 0.4rem; font-weight: 800;">
                    <span>💰</span> Pelunasan Hutang
                </button>
            <?php endif; ?>

            <button type="button" class="btn btn-sm btn-primary" onclick="window.print()" style="display: inline-flex; align-items: center; gap: 0.4rem; font-weight: 700;">
                <span>🖨️</span> Cetak E-Nota
            </button>
            <a href="<?= \App\Config\App::baseUrl('/admin/invoices') ?>" class="btn btn-sm btn-secondary">
                Daftar E-Nota
            </a>
        </div>
    </div>

    <?php if ($flash = \App\Config\App::getFlash('success')): ?>
        <div class="alert alert-success no-print" style="margin-bottom: 1.25rem;"><?= htmlspecialchars($flash) ?></div>
    <?php endif; ?>

    <div id="waStatusAlert" class="alert alert-success no-print" style="display: none; margin-bottom: 1.25rem;"></div>

    <!-- DIGITAL E-NOTA CARD -->
    <div class="invoice-card" id="printableInvoice">
        <?php if ($isVoid): ?>
            <div class="invoice-stamp stamp-void">BATAL (VOID)</div>
            <div class="watermark-void">BATAL (VOID)</div>
        <?php elseif ($isPendingVoid): ?>
            <div class="invoice-stamp stamp-pending">MENUNGGU ACC</div>
        <?php elseif ($isFree): ?>
            <div class="invoice-stamp stamp-free">GRATIS (FREE)</div>
        <?php elseif ($isUnpaidDebt): ?>
            <div class="invoice-stamp stamp-debt">BELUM LUNAS</div>
        <?php elseif ($isSettledDebt): ?>
            <div class="invoice-stamp stamp-settled">HUTANG LUNAS</div>
        <?php else: ?>
            <div class="invoice-stamp">LUNAS</div>
        <?php endif; ?>

        <!-- Free / Debt Alert Banners -->
        <?php if ($isFree): ?>
            <div style="background: #ecfdf5; border: 2px solid #10b981; border-radius: 10px; padding: 0.85rem 1.15rem; margin-bottom: 1.5rem; color: #065f46; position: relative; z-index: 2;">
                <div style="display: flex; align-items: center; gap: 0.5rem; font-weight: 800; font-size: 0.95rem;">
                    <span>🎁</span> E-NOTA PEMBAYARAN BEBAS BIAYA (100% GRATIS)
                </div>
                <div style="font-size: 0.82rem; margin-top: 0.35rem; color: #047857;">
                    <strong>Keterangan / Alasan Gratis:</strong> &ldquo;<?= htmlspecialchars($invoice['notes'] ?: 'Dispensasi Khusus') ?>&rdquo;
                </div>
            </div>
        <?php elseif ($isUnpaidDebt): ?>
            <div style="background: #fffbeb; border: 2px solid #f59e0b; border-radius: 10px; padding: 0.85rem 1.15rem; margin-bottom: 1.5rem; color: #92400e; position: relative; z-index: 2;">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.6rem;">
                    <div>
                        <div style="display: flex; align-items: center; gap: 0.5rem; font-weight: 800; font-size: 0.95rem; color: #b45309;">
                            <span>⏳</span> STATUS TRANSAKSI: BELUM LUNAS (HUTANG PASIEN)
                        </div>
                        <div style="font-size: 0.84rem; margin-top: 0.35rem; color: #78350f;">
                            Total Tagihan: <strong>Rp <?= number_format((float)$invoice['total_amount'], 0, ',', '.') ?></strong> &bull; 
                            Telah Dibayar (DP): <strong>Rp <?= number_format((float)$invoice['amount_paid'], 0, ',', '.') ?></strong> &bull; 
                            <span style="color: #dc2626; font-weight: 800; font-size: 0.95rem;">Sisa Hutang: Rp <?= number_format($remainingDebt, 0, ',', '.') ?></span>
                            <?php if (!empty($invoice['debt_reminder_count'])): ?>
                                <div style="font-size: 0.75rem; color: #92400e; margin-top: 3px;">
                                    📲 Pengingat WA telah dikirim <?= (int)$invoice['debt_reminder_count'] ?> kali (terakhir: <?= date('d/m/Y H:i', strtotime($invoice['debt_reminder_sent_at'])) ?> WIB)
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="no-print" style="display: flex; gap: 0.4rem; flex-wrap: wrap;">
                        <a href="<?= \App\Config\App::baseUrl('/invoices/' . $invoice['id'] . '/pay') ?>" class="btn btn-sm btn-primary" style="font-weight: 800; display: inline-flex; align-items: center; gap: 0.35rem; background: #0284c7; border-color: #0284c7;" title="Halaman Pembayaran & Konfirmasi Transfer Hutang">
                            <span>💳</span> Bayar / Konfirmasi Hutang ↗
                        </a>
                        <button type="button" class="btn btn-sm btn-outline-warning" onclick="sendDebtReminder(<?= (int)$invoice['id'] ?>)" style="font-weight: 700; color: #b45309; border-color: #f59e0b; background: white;">
                            <span>📲</span> Ingatkan WA
                        </button>
                        <button type="button" class="btn btn-sm btn-success" onclick="openSettleModal()" style="font-weight: 800;">
                            <span>💰</span> Lunasi Hutang
                        </button>
                    </div>
                </div>
            </div>
        <?php elseif ($isSettledDebt): ?>
            <div style="background: #f0fdf4; border: 2px solid #86efac; border-radius: 10px; padding: 0.85rem 1.15rem; margin-bottom: 1.5rem; color: #166534; position: relative; z-index: 2;">
                <div style="display: flex; align-items: center; gap: 0.5rem; font-weight: 800; font-size: 0.95rem;">
                    <span>✅</span> HUTANG TRANSAKSI INI TELAH SELESAI DILUNASI
                </div>
                <div style="font-size: 0.82rem; margin-top: 0.35rem;">
                    Dilunasi pada <?= date('d/m/Y H:i', strtotime($invoice['debt_settled_at'])) ?> WIB 
                    via <strong><?= strtoupper($invoice['debt_settled_method'] ?: 'Tunai') ?></strong> 
                    oleh <strong><?= htmlspecialchars($invoice['debt_settled_by_name'] ?: 'Kasir Klinik') ?></strong>.
                </div>
            </div>
        <?php endif; ?>

        <!-- Void / Pending Alert Banner -->
        <?php if ($isVoid): ?>
            <div style="background: #fef2f2; border: 2px solid #ef4444; border-radius: 10px; padding: 0.85rem 1.15rem; margin-bottom: 1.5rem; color: #991b1b; position: relative; z-index: 2;">
                <div style="display: flex; align-items: center; gap: 0.5rem; font-weight: 800; font-size: 0.95rem;">
                    <span>🔴</span> TRANSAKSI RESMI DIBATALKAN (VOID)
                </div>
                <div style="font-size: 0.82rem; margin-top: 0.35rem; line-height: 1.45; color: #7f1d1d;">
                    <strong>Alasan Pembatalan:</strong> &ldquo;<?= htmlspecialchars($invoice['cancel_reason'] ?: '-') ?>&rdquo;<br/>
                    <?php if (!empty($invoice['cancel_requested_by_name'])): ?>
                        <span>Diajukan oleh: <strong><?= htmlspecialchars($invoice['cancel_requested_by_name']) ?></strong></span>
                    <?php endif; ?>
                    <?php if (!empty($invoice['cancel_reviewed_by_name'])): ?>
                        &bull; <span>Disetujui Void oleh: <strong><?= htmlspecialchars($invoice['cancel_reviewed_by_name']) ?></strong></span>
                        <?php if (!empty($invoice['cancel_reviewed_at'])): ?>
                            <span>pada <?= date('d/m/Y H:i', strtotime($invoice['cancel_reviewed_at'])) ?> WIB</span>
                        <?php endif; ?>
                    <?php endif; ?>
                    <?php if (!empty($invoice['cancel_review_notes'])): ?>
                        <div style="font-style: italic; margin-top: 0.25rem;">Catatan Review Admin: <?= htmlspecialchars($invoice['cancel_review_notes']) ?></div>
                    <?php endif; ?>
                </div>
            </div>
        <?php elseif ($isPendingVoid): ?>
            <div style="background: #fffbeb; border: 2px solid #f59e0b; border-radius: 10px; padding: 0.85rem 1.15rem; margin-bottom: 1.5rem; color: #92400e; position: relative; z-index: 2;">
                <div style="display: flex; align-items: center; gap: 0.5rem; font-weight: 800; font-size: 0.95rem;">
                    <span>⏳</span> PERMOHONAN PEMBATALAN TRANSAKSI (MENUNGGU ACC ADMIN)
                </div>
                <div style="font-size: 0.82rem; margin-top: 0.35rem;">
                    <strong>Alasan Kasir:</strong> &ldquo;<?= htmlspecialchars($invoice['cancel_reason'] ?: '-') ?>&rdquo;
                    (Diajukan oleh: <?= htmlspecialchars($invoice['cancel_requested_by_name'] ?: 'Petugas Kasir') ?>)
                </div>
            </div>
        <?php endif; ?>

        <!-- Clinic Header -->
        <div style="display: flex; align-items: center; gap: 1rem; border-bottom: 2px solid #f1f5f9; padding-bottom: 1.25rem; margin-bottom: 1.5rem;">
            <img src="<?= \App\Config\App::asset('/images/logo.jpg') ?>" alt="Logo Klinik" style="width: 58px; height: 58px; border-radius: 12px; object-fit: cover; border: 1.5px solid #cbd5e1;">
            <div>
                <div style="font-size: 1.35rem; font-weight: 900; color: #0f172a; line-height: 1.2;">
                    <?= htmlspecialchars(\App\Models\Setting::get('clinic_name', 'Klinik Dr. Lenny Tandya')) ?>
                </div>
                <div style="font-size: 0.85rem; font-weight: 700; color: #059669;">
                    Layanan Akupunktur Medik &amp; Terapi Holistik
                </div>
                <div style="font-size: 0.78rem; color: #64748b; margin-top: 2px;">
                    <?= htmlspecialchars(\App\Models\Setting::get('clinic_address', 'Jl. Rinjani No.16, Oro-oro Dowo, Kec. Klojen, Kota Malang, Jawa Timur 65119')) ?> &bull; Telp/WA: <?= htmlspecialchars(\App\Models\Setting::get('clinic_phone', '+62 818-0388-1011')) ?>
                </div>
            </div>
        </div>

        <!-- Receipt Meta Information -->
        <div class="invoice-meta-grid" style="margin-bottom: 1.5rem; background: #f8fafc; border-radius: 10px; padding: 1rem; font-size: 0.85rem;">
            <div>
                <div style="color: #64748b; font-size: 0.75rem; text-transform: uppercase; font-weight: 700;">Nomor E-Nota:</div>
                <div style="font-size: 1.05rem; font-weight: 900; color: #0f172a; font-family: monospace;">
                    <?= htmlspecialchars($invoice['invoice_number']) ?>
                </div>

                <div style="color: #64748b; font-size: 0.75rem; text-transform: uppercase; font-weight: 700; margin-top: 0.5rem;">Waktu Pembayaran:</div>
                <div style="font-weight: 700; color: #334155;">
                    <?= date('d/m/Y H:i', strtotime($invoice['created_at'])) ?> WIB
                </div>
            </div>

            <div>
                <div style="color: #64748b; font-size: 0.75rem; text-transform: uppercase; font-weight: 700;">Nama Pasien:</div>
                <div style="font-size: 1rem; font-weight: 800; color: #0f172a;">
                    <?= htmlspecialchars($invoice['patient_name']) ?>
                </div>
                <div style="color: #475569; font-size: 0.8rem;">
                    📱 <?= htmlspecialchars($invoice['patient_phone']) ?>
                </div>

                <div style="color: #64748b; font-size: 0.75rem; text-transform: uppercase; font-weight: 700; margin-top: 0.5rem;">Kasir / Petugas:</div>
                <div style="font-weight: 700; color: #334155;">
                    <?= htmlspecialchars($invoice['cashier_name'] ?: 'Petugas Klinik') ?>
                </div>
            </div>
        </div>

        <!-- Transaction Items Table -->
        <table style="width: 100%; border-collapse: collapse; margin-bottom: 1.5rem; font-size: 0.88rem;">
            <thead>
                <tr style="border-bottom: 2px solid #e2e8f0; text-align: left; color: #64748b; font-size: 0.78rem; text-transform: uppercase;">
                    <th style="padding: 0.5rem 0;">Item Layanan / Obat</th>
                    <th style="padding: 0.5rem; text-align: center;">Qty</th>
                    <th style="padding: 0.5rem; text-align: right;">Harga</th>
                    <th style="padding: 0.5rem 0; text-align: right;">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($invoice['items'] as $idx => $it): ?>
                    <tr style="border-bottom: 1px solid #f1f5f9;">
                        <td style="padding: 0.65rem 0; font-weight: 700; color: #0f172a;">
                            <?= htmlspecialchars($it['item_name']) ?>
                            <div style="font-size: 0.72rem; color: #94a3b8; font-weight: normal;">
                                <?= $it['item_type'] === 'service' ? 'Tindakan Terapi' : ($it['item_type'] === 'product' ? 'Produk / Obat' : 'Layanan Tambahan') ?>
                            </div>
                        </td>
                        <td style="padding: 0.65rem; text-align: center; color: #334155;">
                            <?= (int) $it['quantity'] ?>
                        </td>
                        <td style="padding: 0.65rem; text-align: right; color: #334155;">
                            Rp <?= number_format((float) $it['unit_price'], 0, ',', '.') ?>
                        </td>
                        <td style="padding: 0.65rem 0; text-align: right; font-weight: 800; color: #0f172a;">
                            Rp <?= number_format((float) $it['subtotal'], 0, ',', '.') ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Summary & Totals -->
        <div style="display: flex; justify-content: flex-end; margin-bottom: 1.5rem;">
            <div style="width: 100%; max-width: 320px; font-size: 0.88rem;">
                <div style="display: flex; justify-content: space-between; margin-bottom: 0.35rem; color: #64748b;">
                    <span>Subtotal:</span>
                    <span style="font-weight: 700; color: #0f172a;">Rp <?= number_format((float) $invoice['subtotal'], 0, ',', '.') ?></span>
                </div>

                <?php if ((float) $invoice['discount'] > 0): ?>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.35rem; color: #dc2626;">
                        <span>Diskon / Potongan:</span>
                        <span style="font-weight: 700;">-Rp <?= number_format((float) $invoice['discount'], 0, ',', '.') ?></span>
                    </div>
                <?php endif; ?>

                <div style="border-top: 2px solid #e2e8f0; margin: 0.5rem 0;"></div>

                <div style="display: flex; justify-content: space-between; font-size: 1.15rem; font-weight: 900; color: #0f172a; margin-bottom: 0.5rem;">
                    <span>TOTAL BAYAR:</span>
                    <?php if ($isVoid): ?>
                        <span style="color: #94a3b8; text-decoration: line-through;">
                            Rp <?= number_format((float) $invoice['total_amount'], 0, ',', '.') ?>
                            <span style="font-size: 0.78rem; color: #dc2626; text-decoration: none; display: inline-block; margin-left: 4px; font-weight: 900;">(BATAL / VOID)</span>
                        </span>
                    <?php elseif ($isFree): ?>
                        <span style="color: #059669;">Rp 0 <span style="font-size: 0.72rem; color: #047857; font-weight: 700; background: #ecfdf5; padding: 2px 6px; border-radius: 4px; border: 1px solid #a7f3d0;">Dispensasi 100%</span></span>
                    <?php else: ?>
                        <span style="color: #059669;">Rp <?= number_format((float) $invoice['total_amount'], 0, ',', '.') ?></span>
                    <?php endif; ?>
                </div>

                <!-- Payment Method Breakdown -->
                <?php 
                    $methodLabels = [
                        'deposit'  => '💳 Potong Saldo Deposit Pasien',
                        'cash'     => '💵 Tunai (Cash)',
                        'transfer' => '📱 Transfer Bank',
                        'qris'     => '📲 QRIS',
                        'debit'    => '💳 Kartu Debit / EDC',
                        'free'     => '🎁 Bebas Biaya (100% Gratis)',
                        'hutang'   => '⏳ Hutang (Belum Lunas / Piutang)',
                    ];
                ?>
                <div style="background: #f8fafc; border-radius: 8px; padding: 0.65rem; border: 1px solid #e2e8f0; font-size: 0.82rem;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.2rem;">
                        <span style="color: #64748b;">Metode Bayar:</span>
                        <span style="font-weight: 800; color: #0f172a;"><?= $methodLabels[$invoice['payment_method']] ?? strtoupper($invoice['payment_method']) ?></span>
                    </div>

                    <?php if ($invoice['payment_method'] === 'cash'): ?>
                        <div style="display: flex; justify-content: space-between; color: #64748b; margin-top: 0.2rem;">
                            <span>Tunai Diterima:</span>
                            <span>Rp <?= number_format((float) $invoice['amount_paid'], 0, ',', '.') ?></span>
                        </div>
                        <div style="display: flex; justify-content: space-between; color: #0284c7; font-weight: 800; margin-top: 0.2rem;">
                            <span>Kembalian:</span>
                            <span>Rp <?= number_format((float) $invoice['change_amount'], 0, ',', '.') ?></span>
                        </div>
                    <?php elseif ($invoice['payment_method'] === 'deposit'): ?>
                        <div style="display: flex; justify-content: space-between; color: #059669; font-weight: 800; margin-top: 0.2rem;">
                            <span>Dipotong dari Saldo:</span>
                            <span>-Rp <?= number_format((float) $invoice['deposit_deducted'], 0, ',', '.') ?></span>
                        </div>
                        <div style="display: flex; justify-content: space-between; color: #059669; font-weight: 800; margin-top: 0.2rem; border-top: 1px dashed #cbd5e1; padding-top: 0.2rem;">
                            <span>Sisa Saldo Deposit Sekarang:</span>
                            <span>Rp <?= number_format((float) $invoice['current_deposit_balance'], 0, ',', '.') ?></span>
                        </div>
                    <?php elseif ($invoice['payment_method'] === 'free'): ?>
                        <div style="display: flex; justify-content: space-between; color: #059669; font-weight: 800; margin-top: 0.2rem;">
                            <span>Status Biaya:</span>
                            <span>100% Gratis (Dispensasi)</span>
                        </div>
                        <?php if (!empty($invoice['notes'])): ?>
                            <div style="color: #047857; font-size: 0.78rem; margin-top: 0.25rem;">
                                <strong>Alasan:</strong> <?= htmlspecialchars($invoice['notes']) ?>
                            </div>
                        <?php endif; ?>
                    <?php elseif ($isDebt): ?>
                        <div style="display: flex; justify-content: space-between; color: #64748b; margin-top: 0.2rem;">
                            <span>Nominal Dibayar (DP):</span>
                            <span>Rp <?= number_format((float) $invoice['amount_paid'], 0, ',', '.') ?></span>
                        </div>
                        <div style="display: flex; justify-content: space-between; color: <?= $isUnpaidDebt ? '#dc2626' : '#059669' ?>; font-weight: 800; margin-top: 0.2rem; border-top: 1px dashed #cbd5e1; padding-top: 0.2rem;">
                            <span><?= $isUnpaidDebt ? 'Sisa Hutang:' : 'Status Pelunasan:' ?></span>
                            <span><?= $isUnpaidDebt ? 'Rp ' . number_format($remainingDebt, 0, ',', '.') : '✅ LUNAS' ?></span>
                        </div>
                        <?php if ($isSettledDebt && !empty($invoice['debt_settled_at'])): ?>
                            <div style="font-size: 0.72rem; color: #059669; margin-top: 2px;">
                                Dilunasi: <?= date('d/m/Y H:i', strtotime($invoice['debt_settled_at'])) ?> (<?= strtoupper($invoice['debt_settled_method'] ?: 'Tunai') ?>)
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <?php if (!empty($invoice['notes']) && $invoice['payment_method'] !== 'free'): ?>
            <div style="margin-bottom: 1.5rem; padding: 0.75rem; background: #fffbeb; border-radius: 8px; border: 1px solid #fef3c7; font-size: 0.82rem; color: #92400e;">
                <strong>Catatan:</strong> <?= htmlspecialchars($invoice['notes']) ?>
            </div>
        <?php endif; ?>

        <!-- Footer / Thank you note -->
        <div style="border-top: 2px dashed #e2e8f0; padding-top: 1rem; text-align: center; color: #64748b; font-size: 0.82rem;">
            <?php if ($isVoid): ?>
                <div style="color: #dc2626; font-weight: 800; font-size: 0.85rem; margin-bottom: 4px;">⚠️ TRANSAKSI TELAH RESMI DIBATALKAN (VOID) &bull; DOKUMEN INI TIDAK BERLAKU SEBAGAI BUKTI PEMBAYARAN SAH</div>
            <?php else: ?>
                <div>Terima kasih atas kunjungan Anda ke <strong><?= htmlspecialchars(\App\Models\Setting::get('clinic_name', 'Klinik Dr. Lenny Tandya')) ?></strong>.</div>
                <div style="font-size: 0.75rem; color: #94a3b8; margin-top: 2px;">Semoga lekas pulih, sehat dan bugar selalu!</div>
            <?php endif; ?>
            <div style="font-size: 0.68rem; color: #cbd5e1; margin-top: 6px; font-family: monospace;">E-Nota Dokumen Resmi &bull; ID: <?= (int)$invoice['id'] ?> &bull; <?= htmlspecialchars($invoice['invoice_number']) ?></div>
        </div>
    </div>

</div>

<!-- Modal Pelunasan Hutang -->
<div id="settleModal" style="display: none; position: fixed; inset: 0; background: rgba(15,23,42,0.6); z-index: 1000; align-items: center; justify-content: center; padding: 1rem;">
    <div style="background: white; border-radius: 14px; max-width: 480px; width: 100%; padding: 1.5rem; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.2);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem;">
            <h3 style="margin: 0; font-size: 1.15rem; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 0.4rem;">
                <span>💰</span> Pelunasan Hutang Pasien
            </h3>
            <button type="button" onclick="closeSettleModal()" style="border: none; background: none; font-size: 1.3rem; cursor: pointer; color: #94a3b8;">✕</button>
        </div>

        <form method="POST" action="<?= \App\Config\App::baseUrl('/invoices/' . $invoice['id'] . '/settle-debt') ?>" id="settleForm">
            <div style="background: #f8fafc; border-radius: 8px; padding: 0.85rem; margin-bottom: 1rem; font-size: 0.85rem; border: 1px solid #e2e8f0;">
                <div>No. E-Nota: <strong><?= htmlspecialchars($invoice['invoice_number']) ?></strong></div>
                <div>Nama Pasien: <strong><?= htmlspecialchars($invoice['patient_name']) ?></strong></div>
                <div style="margin-top: 6px; color: #dc2626; font-weight: 900; font-size: 1rem;">
                    Sisa Hutang: Rp <?= number_format($remainingDebt, 0, ',', '.') ?>
                </div>
            </div>

            <div style="margin-bottom: 1rem;">
                <label class="form-label" style="font-weight: 700; font-size: 0.82rem;">Nominal Pelunasan (Rp) *</label>
                <input type="number" name="amount" id="inputSettleAmount" class="form-control" required min="1" max="<?= $remainingDebt ?>" value="<?= $remainingDebt ?>" style="font-size: 1.15rem; font-weight: 900; color: #059669;">
            </div>

            <div style="margin-bottom: 1rem;">
                <label class="form-label" style="font-weight: 700; font-size: 0.82rem;">Metode Pelunasan *</label>
                <select name="payment_method" class="form-control" required style="font-weight: 700;">
                    <option value="cash">💵 Tunai (Cash)</option>
                    <option value="transfer">📱 Transfer Bank (BCA / Mandiri)</option>
                    <option value="qris">📲 QRIS</option>
                    <option value="deposit">💰 Potong Saldo Deposit Pasien (Sedia: Rp <?= number_format((float)($invoice['current_deposit_balance'] ?? 0), 0, ',', '.') ?>)</option>
                </select>
            </div>

            <div style="margin-bottom: 1.25rem;">
                <label class="form-label" style="font-weight: 700; font-size: 0.82rem;">Catatan Pelunasan (Opsional)</label>
                <input type="text" name="notes" class="form-control" placeholder="cth: Lunas via transfer m-BCA jam 10.00">
            </div>

            <div style="display: flex; gap: 0.5rem; justify-content: flex-end;">
                <button type="button" class="btn btn-secondary" onclick="closeSettleModal()">Batal</button>
                <button type="submit" class="btn btn-primary" style="font-weight: 800;">💾 Simpan Pelunasan</button>
            </div>
        </form>
    </div>
</div>

<script>
function sendInvoiceWhatsApp(invoiceId) {
    const btn = document.getElementById('btnSendWa');
    const alertBox = document.getElementById('waStatusAlert');
    btn.disabled = true;
    btn.innerHTML = '<span>⏳</span> Mengirim...';

    fetch('<?= \App\Config\App::baseUrl('/invoices/') ?>' + invoiceId + '/send-whatsapp', {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(r => r.json())
    .then(data => {
        btn.disabled = false;
        btn.innerHTML = '<span>📲</span> Kirim E-Nota ke WhatsApp';

        if (data.success) {
            alertBox.className = 'alert alert-success no-print';
            alertBox.innerHTML = `✅ <strong>E-Nota Berhasil Dikirim!</strong><br/>Pesan nota pembayaran telah diteruskan ke WhatsApp pasien (<code>${data.phone}</code>).<br/><a href="${data.wa_link}" target="_blank" style="font-weight: 700; color: #047857; text-decoration: underline; margin-top: 4px; display: inline-block;">Buka WhatsApp Web / Chat Langsung ↗</a>`;
            alertBox.style.display = 'block';
        } else {
            alertBox.className = 'alert alert-danger no-print';
            alertBox.innerHTML = `⚠️ <strong>Pemberitahuan:</strong> ${data.error || 'Gagal mengirim otomatis via API.'}<br/><a href="${data.wa_link || '#'}" target="_blank" style="font-weight: 700; text-decoration: underline; margin-top: 4px; display: inline-block;">Kirim Manual via WhatsApp ↗</a>`;
            alertBox.style.display = 'block';
        }
    })
    .catch(err => {
        btn.disabled = false;
        btn.innerHTML = '<span>📲</span> Kirim E-Nota ke WhatsApp';
        alert('Gagal menghubungi server: ' + err.message);
    });
}

function sendDebtReminder(invoiceId) {
    const btn = document.getElementById('btnSendDebtReminder');
    const alertBox = document.getElementById('waStatusAlert');
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<span>⏳</span> Mengirim...';
    }

    fetch('<?= \App\Config\App::baseUrl('/invoices/') ?>' + invoiceId + '/send-debt-reminder', {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(r => r.json())
    .then(data => {
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = '<span>📲</span> Kirim Pengingat Hutang (WA)';
        }

        if (data.success) {
            alertBox.className = 'alert alert-success no-print';
            alertBox.innerHTML = `✅ <strong>Pengingat Hutang Berhasil Dikirim!</strong><br/>Pesan pengingat tagihan ramah telah dikirim ke nomor WhatsApp pasien (<code>${data.phone}</code>).<br/><a href="${data.wa_link}" target="_blank" style="font-weight: 700; color: #047857; text-decoration: underline; margin-top: 4px; display: inline-block;">Buka Chat WhatsApp Pasien ↗</a>`;
            alertBox.style.display = 'block';
            alertBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
        } else {
            alertBox.className = 'alert alert-danger no-print';
            alertBox.innerHTML = `⚠️ <strong>Pemberitahuan:</strong> ${data.error || 'Gagal mengirim otomatis via API.'}<br/><a href="${data.wa_link || '#'}" target="_blank" style="font-weight: 700; text-decoration: underline; margin-top: 4px; display: inline-block;">Kirim Manual via WhatsApp ↗</a>`;
            alertBox.style.display = 'block';
        }
    })
    .catch(err => {
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = '<span>📲</span> Kirim Pengingat Hutang (WA)';
        }
        alert('Gagal menghubungi server: ' + err.message);
    });
}

function openSettleModal() {
    document.getElementById('settleModal').style.display = 'flex';
}

function closeSettleModal() {
    document.getElementById('settleModal').style.display = 'none';
}
</script>

