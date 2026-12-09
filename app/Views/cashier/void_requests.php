<div style="max-width: 1240px; margin: 0 auto; margin-bottom: 3rem;">

    <!-- Header Banner -->
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.5rem;">
        <div>
            <div style="display: inline-flex; align-items: center; gap: 0.5rem; margin-bottom: 0.25rem;">
                <span style="font-size: 1.6rem;">⚠️</span>
                <h1 style="font-size: 1.6rem; font-weight: 900; color: #0f172a; margin: 0;">
                    Persetujuan Pembatalan Transaksi Kasir (Void Requests)
                </h1>
            </div>
            <p style="font-size: 0.9rem; color: #64748b; margin-top: 0.25rem; margin-bottom: 0;">
                Dual-Control Approval: Permohonan pembatalan nota dari kasir / resepsionis wajib disetujui (ACC) oleh Administrator sebelum transaksi dinyatakan void dan saldo dikembalikan.
            </p>
        </div>

        <div style="display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap;">
            <a href="<?= \App\Config\App::baseUrl('/admin/invoices') ?>" class="btn btn-sm btn-outline-primary" style="display: inline-flex; align-items: center; gap: 0.35rem; font-weight: 700;">
                <span>📜</span> Riwayat E-Nota
            </a>
            <a href="<?= \App\Config\App::baseUrl('/admin/services') ?>" class="btn btn-sm btn-outline-primary" style="display: inline-flex; align-items: center; gap: 0.35rem; font-weight: 700;">
                <span>🏷️</span> Master Tarif Kasir
            </a>
            <a href="<?= \App\Config\App::baseUrl('/admin/cashier') ?>" class="btn btn-sm btn-primary" style="display: inline-flex; align-items: center; gap: 0.4rem; font-weight: 700;">
                <span>➕</span> Buka Meja Kasir
            </a>
        </div>
    </div>

    <!-- Quick Stats Cards -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; margin-bottom: 1.5rem;">
        <div class="card" style="padding: 1.25rem; border-top: 4px solid #f59e0b; background: #fffbeb;">
            <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                <div>
                    <div style="font-size: 0.72rem; font-weight: 800; color: #b45309; text-transform: uppercase; letter-spacing: 0.5px;">Menunggu ACC Admin</div>
                    <div style="font-size: 1.85rem; font-weight: 900; color: #b45309; margin: 0.25rem 0;">
                        <?= (int) ($pendingCount ?? 0) ?>
                    </div>
                </div>
                <span style="font-size: 1.5rem;">⏳</span>
            </div>
            <div style="font-size: 0.78rem; color: #92400e;">Permohonan butuh tindakan review</div>
        </div>

        <div class="card" style="padding: 1.25rem; border-top: 4px solid #ef4444; background: #fef2f2;">
            <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                <div>
                    <div style="font-size: 0.72rem; font-weight: 800; color: #b91c1c; text-transform: uppercase; letter-spacing: 0.5px;">Disetujui / Void</div>
                    <div style="font-size: 1.85rem; font-weight: 900; color: #b91c1c; margin: 0.25rem 0;">
                        <?= (int) ($approvedCount ?? 0) ?>
                    </div>
                </div>
                <span style="font-size: 1.5rem;">❌</span>
            </div>
            <div style="font-size: 0.78rem; color: #991b1b;">Transaksi dibatalkan &amp; tidak masuk omzet</div>
        </div>

        <div class="card" style="padding: 1.25rem; border-top: 4px solid #64748b; background: #f8fafc;">
            <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                <div>
                    <div style="font-size: 0.72rem; font-weight: 800; color: #475569; text-transform: uppercase; letter-spacing: 0.5px;">Permohonan Ditolak</div>
                    <div style="font-size: 1.85rem; font-weight: 900; color: #475569; margin: 0.25rem 0;">
                        <?= (int) ($rejectedCount ?? 0) ?>
                    </div>
                </div>
                <span style="font-size: 1.5rem;">⚪</span>
            </div>
            <div style="font-size: 0.78rem; color: #64748b;">Transaksi tetap sah berstatus Lunas</div>
        </div>
    </div>

    <!-- Filter Status Tabs -->
    <div style="display: flex; gap: 0.5rem; margin-bottom: 1rem; border-bottom: 1px solid #e2e8f0; padding-bottom: 0.75rem; flex-wrap: wrap;">
        <?php 
            $currentStatus = $statusFilter ?? 'pending';
            $tabItems = [
                'pending'  => ['label' => '⏳ Menunggu ACC', 'badge' => $pendingCount, 'badgeColor' => '#ef4444'],
                'approved' => ['label' => '❌ Disetujui (Void)', 'badge' => $approvedCount, 'badgeColor' => '#64748b'],
                'rejected' => ['label' => '⚪ Ditolak', 'badge' => $rejectedCount, 'badgeColor' => '#64748b'],
                'all'      => ['label' => '📋 Semua Riwayat Void', 'badge' => null, 'badgeColor' => ''],
            ];
        ?>
        <?php foreach ($tabItems as $key => $tab): ?>
            <?php $isActiveTab = ($currentStatus === $key); ?>
            <a href="<?= \App\Config\App::baseUrl('/admin/cashier/void-requests?status=' . $key) ?>" 
               style="display: inline-flex; align-items: center; gap: 0.4rem; padding: 0.5rem 1rem; border-radius: 8px; font-size: 0.84rem; font-weight: 700; text-decoration: none; transition: all 0.15s ease; background: <?= $isActiveTab ? '#0284c7' : '#ffffff' ?>; color: <?= $isActiveTab ? '#ffffff' : '#475569' ?>; border: 1px solid <?= $isActiveTab ? '#0284c7' : '#cbd5e1' ?>;">
                <span><?= $tab['label'] ?></span>
                <?php if ($tab['badge'] !== null && $tab['badge'] > 0): ?>
                    <span style="background: <?= $isActiveTab ? '#ffffff' : $tab['badgeColor'] ?>; color: <?= $isActiveTab ? '#0284c7' : '#ffffff' ?>; font-size: 0.72rem; font-weight: 800; padding: 1px 6px; border-radius: 9999px;">
                        <?= $tab['badge'] ?>
                    </span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- Table Card -->
    <div class="card" style="padding: 0; overflow: hidden; border: 1px solid #e2e8f0; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
        <div class="table-responsive">
            <table class="table" style="margin-bottom: 0; min-width: 880px;">
                <thead>
                    <tr style="background: #f8fafc; font-size: 0.82rem; color: #475569;">
                        <th style="padding: 0.85rem 1rem;">No. E-Nota &amp; Tanggal</th>
                        <th>Pasien</th>
                        <th>Layanan / Item</th>
                        <th style="text-align: right;">Total Bayar</th>
                        <th>Metode</th>
                        <th>Pemohon &amp; Alasan</th>
                        <th style="text-align: center;">Status</th>
                        <th>Reviewer</th>
                        <th style="text-align: right; padding-right: 1rem;">Aksi</th>
                    </tr>
                </thead>
                <tbody style="font-size: 0.88rem;">
                    <?php if (empty($invoices)): ?>
                        <tr>
                            <td colspan="9" style="text-align: center; padding: 3rem; color: #94a3b8;">
                                <div style="font-size: 2rem; margin-bottom: 0.5rem;">🎉</div>
                                <div style="font-weight: 700; color: #64748b;">Tidak ada permohonan pembatalan pada filter ini.</div>
                                <div style="font-size: 0.8rem; margin-top: 0.25rem;">Semua transaksi kasir berjalan normal.</div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($invoices as $inv): ?>
                            <?php 
                                $status = $inv['cancellation_status'] ?? 'none';
                                $isCancelled = (($inv['payment_status'] ?? '') === 'cancelled');
                            ?>
                            <tr style="vertical-align: middle; border-bottom: 1px solid #f1f5f9;">
                                <td style="padding: 0.85rem 1rem;">
                                    <div style="font-weight: 800; font-family: monospace; color: #0f172a;">
                                        <a href="<?= \App\Config\App::baseUrl('/invoices/' . $inv['id']) ?>" target="_blank" style="color: #0284c7; text-decoration: none;">
                                            <?= htmlspecialchars($inv['invoice_number']) ?> ↗
                                        </a>
                                    </div>
                                    <div style="font-size: 0.75rem; color: #64748b; margin-top: 2px;">
                                        <?= date('d/m/Y H:i', strtotime($inv['created_at'])) ?>
                                    </div>
                                </td>

                                <td>
                                    <div style="font-weight: 700; color: #0f172a;"><?= htmlspecialchars($inv['patient_name'] ?? 'Pasien') ?></div>
                                    <div style="font-size: 0.75rem; color: #64748b;">📱 <?= htmlspecialchars($inv['patient_phone'] ?? '-') ?></div>
                                </td>

                                <td style="max-width: 220px;">
                                    <div style="font-size: 0.82rem; color: #334155; line-height: 1.35; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;" title="<?= htmlspecialchars($inv['items_summary'] ?? '-') ?>">
                                        <?= htmlspecialchars($inv['items_summary'] ?: '-') ?>
                                    </div>
                                </td>

                                <td style="text-align: right; font-weight: 900; color: <?= $isCancelled ? '#94a3b8; text-decoration: line-through;' : '#059669;' ?>">
                                    Rp <?= number_format((float) $inv['total_amount'], 0, ',', '.') ?>
                                </td>

                                <td>
                                    <span style="display: inline-block; padding: 2px 8px; border-radius: 6px; font-size: 0.75rem; font-weight: 700; background: #f1f5f9; color: #334155;">
                                        <?= htmlspecialchars(strtoupper($inv['payment_method'])) ?>
                                    </span>
                                    <?php if ((float)$inv['deposit_deducted'] > 0): ?>
                                        <div style="font-size: 0.7rem; color: #8b5cf6; font-weight: 700; margin-top: 2px;">
                                            Deposit: Rp <?= number_format((float)$inv['deposit_deducted'], 0, ',', '.') ?>
                                        </div>
                                    <?php endif; ?>
                                </td>

                                <td style="max-width: 220px;">
                                    <div style="font-size: 0.78rem; font-weight: 700; color: #0f172a;">
                                        👤 <?= htmlspecialchars($inv['cancel_requested_by_name'] ?: 'Petugas Kasir') ?>
                                    </div>
                                    <div style="font-size: 0.72rem; color: #64748b; margin-bottom: 3px;">
                                        <?= !empty($inv['cancel_requested_at']) ? date('d/m/Y H:i', strtotime($inv['cancel_requested_at'])) : '-' ?>
                                    </div>
                                    <div style="font-size: 0.8rem; background: #fffbeb; border: 1px solid #fef08a; padding: 3px 6px; border-radius: 4px; color: #854d0e; line-height: 1.3;">
                                        &ldquo;<?= htmlspecialchars($inv['cancel_reason'] ?: '-') ?>&rdquo;
                                    </div>
                                </td>

                                <td style="text-align: center;">
                                    <?php if ($status === 'pending'): ?>
                                        <span style="display: inline-block; background: #fef3c7; color: #b45309; font-weight: 800; font-size: 0.72rem; padding: 3px 8px; border-radius: 6px; border: 1px solid #fcd34d;">
                                            ⏳ MENUNGGU ACC
                                        </span>
                                    <?php elseif ($status === 'approved' || $isCancelled): ?>
                                        <span style="display: inline-block; background: #fee2e2; color: #b91c1c; font-weight: 800; font-size: 0.72rem; padding: 3px 8px; border-radius: 6px; border: 1px solid #fca5a5;">
                                            🔴 BATAL (VOID)
                                        </span>
                                    <?php elseif ($status === 'rejected'): ?>
                                        <span style="display: inline-block; background: #f1f5f9; color: #475569; font-weight: 800; font-size: 0.72rem; padding: 3px 8px; border-radius: 6px; border: 1px solid #cbd5e1;">
                                            ⚪ DITOLAK
                                        </span>
                                    <?php else: ?>
                                        <span style="display: inline-block; background: #ecfdf5; color: #059669; font-weight: 800; font-size: 0.72rem; padding: 3px 8px; border-radius: 6px; border: 1px solid #a7f3d0;">
                                            🟢 LUNAS
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <td style="font-size: 0.8rem; color: #475569;">
                                    <?php if (!empty($inv['cancel_reviewed_by_name'])): ?>
                                        <div style="font-weight: 700; color: #0f172a;">
                                            🛡️ <?= htmlspecialchars($inv['cancel_reviewed_by_name']) ?>
                                        </div>
                                        <div style="font-size: 0.72rem; color: #64748b;">
                                            <?= !empty($inv['cancel_reviewed_at']) ? date('d/m/Y H:i', strtotime($inv['cancel_reviewed_at'])) : '' ?>
                                        </div>
                                        <?php if (!empty($inv['cancel_review_notes'])): ?>
                                            <div style="font-size: 0.75rem; color: #64748b; font-style: italic; margin-top: 2px;">
                                                Catatan: <?= htmlspecialchars($inv['cancel_review_notes']) ?>
                                            </div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span style="color: #94a3b8;">-</span>
                                    <?php endif; ?>
                                </td>

                                <td style="text-align: right; padding-right: 1rem; white-space: nowrap;">
                                    <?php if ($status === 'pending'): ?>
                                        <button type="button" 
                                                class="btn btn-xs btn-primary btn-review-void" 
                                                data-id="<?= (int)$inv['id'] ?>"
                                                data-inv="<?= htmlspecialchars($inv['invoice_number']) ?>"
                                                data-patient="<?= htmlspecialchars($inv['patient_name'] ?? '') ?>"
                                                data-amount="Rp <?= number_format((float)$inv['total_amount'], 0, ',', '.') ?>"
                                                data-method="<?= htmlspecialchars(strtoupper($inv['payment_method'])) ?>"
                                                data-deposit="<?= (float) $inv['deposit_deducted'] ?>"
                                                data-requester="<?= htmlspecialchars($inv['cancel_requested_by_name'] ?: 'Petugas Kasir') ?>"
                                                data-reason="<?= htmlspecialchars($inv['cancel_reason'] ?: '-') ?>"
                                                style="font-weight: 800; padding: 4px 10px; background: #0284c7; border-color: #0284c7; color: #fff;">
                                            ⚖️ Review ACC / Tolak
                                        </button>
                                    <?php else: ?>
                                        <a href="<?= \App\Config\App::baseUrl('/invoices/' . $inv['id']) ?>" target="_blank" class="btn btn-xs btn-outline-secondary" style="font-weight: 600; padding: 3px 8px;">
                                            👁️ Lihat Nota
                                        </a>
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

<!-- Modal Dialog Review Void Request (Admin ACC / Tolak) -->
<div id="modalReviewVoid" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.6); z-index: 99999; align-items: center; justify-content: center; padding: 1rem;">
    <div style="background: #ffffff; border-radius: 12px; max-width: 520px; width: 100%; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.2); overflow: hidden; animation: modalFadeIn 0.15s ease-out;">
        <form method="POST" action="<?= \App\Config\App::baseUrl('/admin/cashier/cancel-review') ?>" id="formReviewVoid" style="margin: 0;">
            <input type="hidden" name="invoice_id" id="review_invoice_id" value="">
            <input type="hidden" name="decision" id="review_decision" value="approve">

            <div style="padding: 1.25rem; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; background: #f8fafc;">
                <div>
                    <h3 style="margin: 0; font-size: 1.1rem; font-weight: 800; color: #0f172a;">
                        ⚖️ Keputusan Pembatalan Transaksi Kasir
                    </h3>
                    <div style="font-size: 0.78rem; color: #64748b; margin-top: 2px;">
                        Tinjau permohonan void dari kasir sebelum memberikan persetujuan
                    </div>
                </div>
                <button type="button" onclick="closeModalReview()" style="background: transparent; border: none; font-size: 1.2rem; cursor: pointer; color: #94a3b8;">✕</button>
            </div>

            <div style="padding: 1.25rem;">
                <!-- Summary Box -->
                <div style="background: #f1f5f9; border-radius: 8px; padding: 0.85rem; margin-bottom: 1rem; font-size: 0.85rem;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.35rem;">
                        <span style="color: #64748b;">No. E-Nota:</span>
                        <strong style="color: #0f172a; font-family: monospace;" id="rv_inv_number">-</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.35rem;">
                        <span style="color: #64748b;">Nama Pasien:</span>
                        <strong style="color: #0f172a;" id="rv_patient">-</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.35rem;">
                        <span style="color: #64748b;">Total Tagihan:</span>
                        <strong style="color: #059669; font-size: 0.95rem;" id="rv_amount">-</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.35rem;">
                        <span style="color: #64748b;">Metode Bayar:</span>
                        <strong style="color: #0f172a;" id="rv_method">-</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.35rem;">
                        <span style="color: #64748b;">Pemohon Batal:</span>
                        <strong style="color: #0f172a;" id="rv_requester">-</strong>
                    </div>
                    <div style="margin-top: 0.5rem; padding-top: 0.5rem; border-top: 1px dashed #cbd5e1;">
                        <div style="color: #64748b; font-size: 0.78rem; font-weight: 700; margin-bottom: 2px;">Alasan dari Kasir:</div>
                        <div id="rv_reason" style="color: #854d0e; font-style: italic; background: #fffbeb; padding: 4px 8px; border-radius: 4px; border: 1px solid #fef08a;">
                            -
                        </div>
                    </div>
                </div>

                <!-- Refund Notice Banner (Shown if deposit was used) -->
                <div id="rv_deposit_alert" style="display: none; background: #f5f3ff; border: 1.5px solid #c4b5fd; border-radius: 8px; padding: 0.75rem; margin-bottom: 1rem; font-size: 0.8rem; color: #5b21b6;">
                    <strong>ℹ️ Otomatis Refund Deposit:</strong> Transaksi ini memotong deposit pasien sebesar <span id="rv_deposit_amt" style="font-weight: 800;">Rp 0</span>. Jika disetujui (ACC), sistem secara otomatis mengembalikan nominal tersebut ke saldo pasien dan mencatat mutasi pengembalian di buku besar deposit.
                </div>

                <div class="form-group" style="margin-bottom: 1rem;">
                    <label style="display: block; font-size: 0.8rem; font-weight: 700; color: #334155; margin-bottom: 0.35rem;">
                        Catatan Review Administrator (Opsional / Wajib jika Menolak):
                    </label>
                    <textarea name="review_notes" id="rv_review_notes" rows="2" class="form-control" placeholder="Contoh: Kesalahan input jenis layanan telah dikonfirmasi dan disetujui untuk diulang..." style="width: 100%; font-size: 0.85rem; padding: 0.5rem;"></textarea>
                </div>
            </div>

            <div style="padding: 1rem 1.25rem; background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; justify-content: flex-end; gap: 0.65rem;">
                <button type="button" onclick="closeModalReview()" class="btn btn-secondary" style="font-size: 0.84rem; font-weight: 600;">
                    Batal
                </button>
                <button type="button" onclick="submitDecision('reject')" class="btn btn-outline-danger" style="font-size: 0.84rem; font-weight: 700;">
                    ❌ Tolak Permohonan
                </button>
                <button type="button" onclick="submitDecision('approve')" class="btn btn-danger" style="font-size: 0.84rem; font-weight: 800; background: #dc2626; border-color: #dc2626; color: #fff;">
                    ✅ ACC &amp; Batal Transaksi (Void)
                </button>
            </div>
        </form>
    </div>
</div>

<style>
@keyframes modalFadeIn {
    from { opacity: 0; transform: scale(0.96); }
    to { opacity: 1; transform: scale(1); }
}
</style>

<script>
function closeModalReview() {
    document.getElementById('modalReviewVoid').style.display = 'none';
}

function submitDecision(decision) {
    const form = document.getElementById('formReviewVoid');
    const decisionInput = document.getElementById('review_decision');
    const notesInput = document.getElementById('rv_review_notes');

    decisionInput.value = decision;

    if (decision === 'reject') {
        if (!notesInput.value.trim()) {
            alert('Silakan tuliskan alasan penolakan pada kolom Catatan Review.');
            notesInput.focus();
            return;
        }
        if (!confirm('Apakah Anda yakin ingin MENOLAK permohonan pembatalan ini? Nota akan tetap sah berstatus Lunas.')) {
            return;
        }
    } else {
        if (!confirm('Apakah Anda yakin ingin MENYETUJUI (ACC) pembatalan transaksi ini?\n\nTransaksi akan diubah menjadi BATAL (VOID) dan tidak dihitung dalam omzet kasir.')) {
            return;
        }
    }

    form.submit();
}

document.addEventListener('DOMContentLoaded', function() {
    const reviewButtons = document.querySelectorAll('.btn-review-void');
    const modal = document.getElementById('modalReviewVoid');

    reviewButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            const invId = this.dataset.id;
            const invNum = this.dataset.inv;
            const patient = this.dataset.patient;
            const amount = this.dataset.amount;
            const method = this.dataset.method;
            const deposit = parseFloat(this.dataset.deposit || '0');
            const requester = this.dataset.requester;
            const reason = this.dataset.reason;

            document.getElementById('review_invoice_id').value = invId;
            document.getElementById('rv_inv_number').textContent = invNum;
            document.getElementById('rv_patient').textContent = patient;
            document.getElementById('rv_amount').textContent = amount;
            document.getElementById('rv_method').textContent = method;
            document.getElementById('rv_requester').textContent = requester;
            document.getElementById('rv_reason').textContent = `"${reason}"`;
            document.getElementById('rv_review_notes').value = '';

            const depAlert = document.getElementById('rv_deposit_alert');
            if (deposit > 0) {
                document.getElementById('rv_deposit_amt').textContent = 'Rp ' + deposit.toLocaleString('id-ID');
                depAlert.style.display = 'block';
            } else {
                depAlert.style.display = 'none';
            }

            modal.style.display = 'flex';
        });
    });

    modal.addEventListener('click', function(e) {
        if (e.target === modal) {
            closeModalReview();
        }
    });
});
</script>
