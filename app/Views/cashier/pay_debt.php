<?php
    $isVoid = (($invoice['payment_status'] ?? '') === 'cancelled' || ($invoice['cancellation_status'] ?? '') === 'approved');
    $isPaid = (($invoice['payment_status'] ?? '') === 'paid');
    $remainingDebt = max(0, (float)($invoice['total_amount'] ?? 0) - (float)($invoice['amount_paid'] ?? 0));
    $confStatus = $invoice['debt_confirmation_status'] ?? 'none';
    $isStaff = in_array($user['role'] ?? '', ['admin', 'receptionist', 'petugas'], true);
?>

<style>
    .pay-card {
        background: #ffffff;
        border-radius: 16px;
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.08), 0 8px 10px -6px rgba(0, 0, 0, 0.04);
        max-width: 720px;
        margin: 0 auto;
        padding: 2rem;
        border: 1px solid #e2e8f0;
    }
    @media (max-width: 640px) {
        .pay-card {
            padding: 1.25rem !important;
            border-radius: 12px;
        }
    }
</style>

<div style="max-width: 900px; margin: 0 auto; margin-bottom: 3rem;">

    <!-- Top Navigation Bar -->
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem; margin-bottom: 1.5rem;">
        <div style="display: flex; gap: 0.5rem; align-items: center;">
            <a href="<?= \App\Config\App::baseUrl('/invoices/' . $invoice['id']) ?>" class="btn btn-secondary btn-sm" style="display: inline-flex; align-items: center; gap: 0.35rem;">
                <span>⬅️</span> Lihat E-Nota
            </a>
            <?php if ($isStaff): ?>
                <a href="<?= \App\Config\App::baseUrl('/admin/invoices') ?>" class="btn btn-outline-secondary btn-sm">
                    📜 Riwayat E-Nota
                </a>
            <?php endif; ?>
        </div>
        <div style="font-size: 0.85rem; color: #64748b; font-weight: 700;">
            No. Nota: <span style="font-family: monospace; color: #0f172a;"><?= htmlspecialchars($invoice['invoice_number']) ?></span>
        </div>
    </div>

    <?php if ($flash = \App\Config\App::getFlash('success')): ?>
        <div class="alert alert-success" style="margin-bottom: 1.25rem; border-radius: 10px; font-weight: 600;">
            ✅ <?= htmlspecialchars($flash) ?>
        </div>
    <?php endif; ?>
    <?php if ($flashErr = \App\Config\App::getFlash('error')): ?>
        <div class="alert alert-danger" style="margin-bottom: 1.25rem; border-radius: 10px; font-weight: 600;">
            ⚠️ <?= htmlspecialchars($flashErr) ?>
        </div>
    <?php endif; ?>

    <!-- MAIN PAYMENT CARD -->
    <div class="pay-card">

        <!-- Clinic Header -->
        <div style="display: flex; align-items: center; gap: 1rem; border-bottom: 2px solid #f1f5f9; padding-bottom: 1.25rem; margin-bottom: 1.5rem;">
            <img src="<?= \App\Config\App::asset('/images/logo.jpg') ?>" alt="Logo Klinik" style="width: 54px; height: 54px; border-radius: 12px; object-fit: cover; border: 1.5px solid #cbd5e1;">
            <div>
                <div style="font-size: 1.25rem; font-weight: 900; color: #0f172a; line-height: 1.2;">
                    <?= htmlspecialchars(\App\Models\Setting::get('clinic_name', 'Klinik Dr. Lenny Tandya')) ?>
                </div>
                <div style="font-size: 0.82rem; font-weight: 700; color: #059669;">
                    Halaman Pembayaran &amp; Konfirmasi Pelunasan Hutang
                </div>
                <div style="font-size: 0.75rem; color: #64748b; margin-top: 2px;">
                    <?= htmlspecialchars(\App\Models\Setting::get('clinic_address', 'Jl. Rinjani No.16, Oro-oro Dowo, Kec. Klojen, Kota Malang, Jawa Timur 65119')) ?> &bull; WA: <?= htmlspecialchars(\App\Models\Setting::get('clinic_phone', '+62 818-0388-1011')) ?>
                </div>
            </div>
        </div>

        <?php if ($isPaid): ?>
            <!-- ALREADY PAID BANNER -->
            <div style="background: #ecfdf5; border: 2px solid #10b981; border-radius: 12px; padding: 1.5rem; text-align: center; margin-bottom: 1.5rem;">
                <div style="font-size: 2.5rem; margin-bottom: 0.5rem;">🎉</div>
                <div style="font-size: 1.25rem; font-weight: 900; color: #065f46;">
                    TAGIHAN INI TELAH SELESAI DILUNASI!
                </div>
                <div style="font-size: 0.88rem; color: #047857; margin-top: 0.35rem;">
                    Terima kasih atas pembayaran Anda. Seluruh kewajiban pembayaran E-Nota ini telah tercatat LUNAS.
                </div>
                <?php if (!empty($invoice['debt_settled_at'])): ?>
                    <div style="font-size: 0.78rem; color: #64748b; margin-top: 0.5rem;">
                        Dilunasi pada <?= date('d/m/Y H:i', strtotime($invoice['debt_settled_at'])) ?> WIB 
                        via <?= strtoupper($invoice['debt_settled_method'] ?: 'Tunai') ?>
                    </div>
                <?php endif; ?>
                <div style="margin-top: 1.25rem;">
                    <a href="<?= \App\Config\App::baseUrl('/invoices/' . $invoice['id']) ?>" class="btn btn-primary btn-sm" style="font-weight: 700;">
                        👁️ Buka Dokumen E-Nota Digital
                    </a>
                </div>
            </div>
        <?php elseif ($isVoid): ?>
            <!-- VOID BANNER -->
            <div style="background: #fef2f2; border: 2px solid #ef4444; border-radius: 12px; padding: 1.25rem; text-align: center; color: #991b1b; margin-bottom: 1.5rem;">
                <div style="font-size: 1.15rem; font-weight: 900;">🔴 TRANSAKSI INI TELAH DIBATALKAN (VOID)</div>
                <div style="font-size: 0.82rem; margin-top: 0.35rem;">Nota ini sudah tidak aktif dan tidak memerlukan pelunasan.</div>
            </div>
        <?php else: ?>

            <!-- OUTSTANDING DEBT HIGHLIGHT BOX -->
            <div style="background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%); border: 2px solid #f59e0b; border-radius: 14px; padding: 1.25rem 1.5rem; margin-bottom: 1.75rem; box-shadow: 0 4px 6px -1px rgba(245, 158, 11, 0.1);">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 0.75rem;">
                    <div>
                        <span style="display: inline-block; background: #dc2626; color: white; font-size: 0.72rem; font-weight: 900; padding: 2px 8px; border-radius: 9999px; text-transform: uppercase; letter-spacing: 0.5px;">
                            ⏳ Belum Lunas (Hutang)
                        </span>
                        <div style="font-size: 1.1rem; font-weight: 900; color: #0f172a; margin-top: 0.35rem;">
                            <?= htmlspecialchars($invoice['patient_name']) ?>
                        </div>
                        <div style="font-size: 0.8rem; color: #64748b;">
                            📱 <?= htmlspecialchars($invoice['patient_phone'] ?: '-') ?> &bull; Tanggal Layanan: <?= date('d/m/Y', strtotime($invoice['created_at'])) ?>
                        </div>
                    </div>
                    <div style="text-align: right;">
                        <div style="font-size: 0.76rem; font-weight: 700; color: #92400e; text-transform: uppercase;">
                            Sisa Hutang Yang Harus Dibayar:
                        </div>
                        <div style="font-size: 1.75rem; font-weight: 900; color: #dc2626; line-height: 1.1; margin-top: 2px;">
                            Rp <?= number_format($remainingDebt, 0, ',', '.') ?>
                        </div>
                        <div style="font-size: 0.74rem; color: #64748b; margin-top: 2px;">
                            Total Tagihan: Rp <?= number_format((float)$invoice['total_amount'], 0, ',', '.') ?> (Sudah Bayar DP: Rp <?= number_format((float)$invoice['amount_paid'], 0, ',', '.') ?>)
                        </div>
                    </div>
                </div>

                <!-- Treatment Items summary -->
                <?php if (!empty($invoice['items'])): ?>
                    <div style="margin-top: 0.85rem; padding-top: 0.75rem; border-top: 1px dashed #fcd34d; font-size: 0.8rem; color: #78350f;">
                        <strong>Tindakan / Layanan:</strong>
                        <?= implode(', ', array_map(fn($it) => htmlspecialchars($it['item_name']) . ' (' . (int)$it['quantity'] . 'x)', $invoice['items'])) ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- PENDING CONFIRMATION ALERT (If already submitted) -->
            <?php if ($confStatus === 'pending'): ?>
                <div style="background: #eff6ff; border: 2px solid #3b82f6; border-radius: 12px; padding: 1rem 1.25rem; margin-bottom: 1.75rem; color: #1e40af;">
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
                        <div>
                            <div style="display: flex; align-items: center; gap: 0.4rem; font-weight: 800; font-size: 0.95rem;">
                                <span>⏳</span> Konfirmasi Pembayaran Sedang Menunggu Verifikasi
                            </div>
                            <div style="font-size: 0.82rem; margin-top: 0.35rem; color: #1e3a8a;">
                                Dikirim pada: <strong><?= date('d/m/Y H:i', strtotime($invoice['debt_payment_confirmed_at'])) ?> WIB</strong> &bull;
                                Bank: <strong><?= htmlspecialchars($invoice['debt_payment_bank'] ?: 'Transfer') ?></strong> &bull;
                                Pengirim: <strong><?= htmlspecialchars($invoice['debt_payment_sender_name'] ?: '-') ?></strong>
                                <?php if (!empty($invoice['debt_confirmation_notes'])): ?>
                                    <div style="font-style: italic; margin-top: 2px;">Catatan: &ldquo;<?= htmlspecialchars($invoice['debt_confirmation_notes']) ?>&rdquo;</div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php if (!empty($invoice['debt_payment_proof'])): ?>
                            <a href="<?= \App\Config\App::baseUrl($invoice['debt_payment_proof']) ?>" target="_blank" class="btn btn-xs btn-outline-primary" style="font-weight: 700; padding: 4px 10px; background: white;">
                                🖼️ Lihat Bukti Transfer
                            </a>
                        <?php endif; ?>
                    </div>

                    <?php if ($isStaff): ?>
                        <div style="margin-top: 0.85rem; padding-top: 0.75rem; border-top: 1px dashed #bfdbfe; display: flex; gap: 0.5rem; justify-content: flex-end;">
                            <form method="POST" action="<?= \App\Config\App::baseUrl('/admin/cashier/verify-debt-confirmation') ?>" style="margin: 0; display: inline-flex; gap: 0.4rem;">
                                <input type="hidden" name="invoice_id" value="<?= (int)$invoice['id'] ?>">
                                <input type="hidden" name="decision" value="reject">
                                <button type="submit" class="btn btn-xs btn-outline-danger" onclick="return confirm('Tolak konfirmasi pembayaran ini?')" style="font-weight: 700; padding: 4px 10px;">
                                    ✕ Tolak
                                </button>
                            </form>
                            <form method="POST" action="<?= \App\Config\App::baseUrl('/admin/cashier/verify-debt-confirmation') ?>" style="margin: 0; display: inline-flex; gap: 0.4rem;">
                                <input type="hidden" name="invoice_id" value="<?= (int)$invoice['id'] ?>">
                                <input type="hidden" name="decision" value="approve">
                                <button type="submit" class="btn btn-xs btn-success" onclick="return confirm('ACC dan nyatakan nota ini LUNAS?')" style="font-weight: 800; padding: 4px 12px;">
                                    ✅ ACC Pelunasan (Nyatakan Lunas)
                                </button>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <!-- PAYMENT CONFIRMATION FORM -->
            <div>
                <h4 style="font-size: 1rem; font-weight: 900; color: #0f172a; margin-top: 0; margin-bottom: 0.4rem; display: flex; align-items: center; gap: 0.4rem;">
                    <span>📝</span> Form Konfirmasi Pembayaran Pelunasan
                </h4>
                <p style="font-size: 0.8rem; color: #64748b; margin-top: 0; margin-bottom: 1.25rem;">
                    Silakan isi rincian transfer atau pembayaran di bawah ini dan unggah foto bukti bayar agar segera diverifikasi oleh petugas kasir kami.
                </p>

                <form method="POST" action="<?= \App\Config\App::baseUrl('/invoices/' . $invoice['id'] . '/confirm-debt-payment') ?>" enctype="multipart/form-data" id="debtPayForm">
                    <input type="hidden" name="patient_name" value="<?= htmlspecialchars($invoice['patient_name']) ?>">

                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1rem; margin-bottom: 1rem;">
                        <div>
                            <label class="form-label" style="font-size: 0.82rem; font-weight: 700; color: #334155;">
                                Nominal Yang Ditransfer / Dibayar (Rp) *
                            </label>
                            <input type="number" name="amount_paid" class="form-control" required min="1" max="<?= $remainingDebt ?>" value="<?= $remainingDebt ?>" style="font-size: 1.15rem; font-weight: 900; color: #059669; padding: 0.5rem 0.75rem;">
                            <div style="font-size: 0.72rem; color: #64748b; margin-top: 2px;">
                                Default: Sisa hutang penuh (Rp <?= number_format($remainingDebt, 0, ',', '.') ?>)
                            </div>
                        </div>

                        <div>
                            <label class="form-label" style="font-size: 0.82rem; font-weight: 700; color: #334155;">
                                Metode Pembayaran *
                            </label>
                            <select name="payment_bank" class="form-control" required style="font-weight: 700; padding: 0.5rem 0.75rem;">
                                <option value="Transfer">📱 Transfer Bank</option>
                                <option value="QRIS">📲 QRIS</option>
                                <option value="cash">💵 Tunai Langsung di Kasir</option>
                                <?php if ((float)($invoice['current_deposit_balance'] ?? 0) >= $remainingDebt): ?>
                                    <option value="deposit">💰 Potong Saldo Deposit Pasien (Sedia: Rp <?= number_format((float)$invoice['current_deposit_balance'], 0, ',', '.') ?>)</option>
                                <?php endif; ?>
                            </select>
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1rem; margin-bottom: 1rem;">
                        <div>
                            <label class="form-label" style="font-size: 0.82rem; font-weight: 700; color: #334155;">
                                Nama Pemilik Rekening / Pengirim *
                            </label>
                            <input type="text" name="sender_name" class="form-control" required value="<?= htmlspecialchars($invoice['patient_name']) ?>" placeholder="cth: Budi Santoso" style="font-weight: 600;">
                        </div>

                        <div>
                            <label class="form-label" style="font-size: 0.82rem; font-weight: 700; color: #334155;">
                                Upload Foto Bukti Transfer / Struk Bayar (Opsional)
                            </label>
                            <input type="file" name="proof_file" id="proofFileInput" accept="image/*,application/pdf" class="form-control" onchange="previewProofImage(this)" style="font-size: 0.8rem;">
                        </div>
                    </div>

                    <!-- Image Preview container -->
                    <div id="proofPreviewBox" style="display: none; margin-bottom: 1rem; text-align: center; background: #f8fafc; border: 1.5px dashed #cbd5e1; border-radius: 10px; padding: 0.75rem;">
                        <div style="font-size: 0.75rem; font-weight: 700; color: #475569; margin-bottom: 0.4rem;">Pratinjau Bukti Transfer:</div>
                        <img id="proofPreviewImg" src="" alt="Pratinjau Bukti" style="max-height: 220px; border-radius: 8px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);">
                    </div>

                    <div style="margin-bottom: 1.5rem;">
                        <label class="form-label" style="font-size: 0.82rem; font-weight: 700; color: #334155;">
                            Catatan / Keterangan Tambahan (Opsional)
                        </label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="cth: Transfer dari m-BCA jam 10.30 atas nama Budi..."></textarea>
                    </div>

                    <!-- Submit Buttons Group -->
                    <div style="display: flex; gap: 0.75rem; flex-wrap: wrap; justify-content: flex-end; align-items: center;">
                        <?php if ($isStaff): ?>
                            <!-- Staff can either save confirmation or instantly settle as Lunas -->
                            <button type="submit" name="instant_settle" value="1" class="btn btn-success" style="font-weight: 800; padding: 0.65rem 1.25rem; font-size: 0.95rem; display: inline-flex; align-items: center; gap: 0.4rem; box-shadow: 0 2px 6px rgba(5,150,105,0.25);">
                                <span>✅</span> Verifikasi &amp; Nyatakan Lunas Langsung
                            </button>
                            <button type="submit" name="save_only" value="1" class="btn btn-secondary" style="font-weight: 700; padding: 0.65rem 1rem; font-size: 0.9rem;">
                                <span>💾</span> Simpan Bukti Saja (Pending)
                            </button>
                        <?php else: ?>
                            <!-- Patient submits confirmation -->
                            <button type="submit" class="btn btn-primary" style="font-weight: 800; padding: 0.7rem 1.5rem; font-size: 0.98rem; display: inline-flex; align-items: center; gap: 0.4rem; box-shadow: 0 2px 6px rgba(2,132,199,0.25);">
                                <span>📤</span> Kirim Konfirmasi Pembayaran
                            </button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

        <?php endif; ?>

        <!-- Footer / Contact -->
        <div style="border-top: 2px dashed #e2e8f0; margin-top: 2rem; padding-top: 1rem; text-align: center; color: #64748b; font-size: 0.8rem;">
            <div>Pusat Informasi &amp; Bantuan Pembayaran: <strong><?= htmlspecialchars(\App\Models\Setting::get('clinic_name', 'Klinik Dr. Lenny Tandya')) ?></strong></div>
            <div style="font-size: 0.75rem; color: #94a3b8; margin-top: 2px;">
                Jika memerlukan konfirmasi manual via WhatsApp, hubungi <a href="https://wa.me/<?= \App\Services\WhatsAppCloudApiService::normalizePhoneNumber(\App\Models\Setting::get('clinic_phone', '+62 818-0388-1011')) ?>" target="_blank" style="color: #059669; font-weight: 700; text-decoration: underline;">Petugas Kasir Kami ↗</a>
            </div>
        </div>

    </div>

</div>

<script>
function previewProofImage(input) {
    const box = document.getElementById('proofPreviewBox');
    const img = document.getElementById('proofPreviewImg');
    if (input.files && input.files[0]) {
        const file = input.files[0];
        if (file.type.match('image.*')) {
            const reader = new FileReader();
            reader.onload = function(e) {
                img.src = e.target.result;
                box.style.display = 'block';
            };
            reader.readAsDataURL(file);
        } else {
            box.style.display = 'none';
        }
    } else {
        box.style.display = 'none';
    }
}
</script>
