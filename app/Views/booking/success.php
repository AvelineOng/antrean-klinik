<div class="container" style="max-width: 760px; padding-top: 1.5rem;">

    <div class="card" style="border-top: 6px solid #059669; box-shadow: 0 10px 30px rgba(0,0,0,0.08);">
        <div class="card-body" style="text-align: center; padding: 2.5rem 2rem;">
            
            <div style="width: 72px; height: 72px; border-radius: 50%; background: #dcfce7; color: #059669; display: inline-flex; align-items: center; justify-content: center; font-size: 2.5rem; margin-bottom: 1.25rem;">
                ✓
            </div>

            <h1 style="font-size: 1.85rem; font-weight: 900; color: #0f172a; margin-bottom: 0.5rem;">Pendaftaran Berhasil Dikonfirmasi!</h1>
            <p style="font-size: 1rem; color: #64748b; max-width: 520px; margin: 0 auto 2rem;">
                Terima kasih, <strong><?= htmlspecialchars($booking['patient_name']) ?></strong>. Jadwal tindakan akupunktur Anda telah tersimpan di sistem terapis.
            </p>

            <!-- Printable Ticket with QR Code -->
            <div id="printable-ticket" style="background: #f8fafc; border: 2px dashed #cbd5e1; border-radius: 16px; padding: 2rem; max-width: 520px; margin: 0 auto 2rem; text-align: left;">
                
                <div style="text-align: center; border-bottom: 2px solid #e2e8f0; padding-bottom: 1.25rem; margin-bottom: 1.5rem;">
                    <div style="font-size: 0.8rem; font-weight: 800; color: #64748b; text-transform: uppercase; letter-spacing: 0.05em;">NOMOR ANTREAN</div>
                    <div style="font-size: 3.75rem; font-weight: 900; color: #059669; line-height: 1; margin: 0.35rem 0;">
                        <?= htmlspecialchars($booking['queue_number']) ?>
                    </div>
                    <div style="font-size: 1.15rem; font-weight: 800; color: #0f172a;">
                        <?= htmlspecialchars($booking['booking_code']) ?>
                    </div>
                    <span class="badge badge-online" style="margin-top: 0.5rem;">
                        <?= strtoupper($booking['registration_source']) ?>
                    </span>
                </div>

                <!-- QR Code Box -->
                <div style="display: flex; justify-content: center; margin-bottom: 1.5rem;">
                    <div style="background: white; padding: 0.75rem; border-radius: 12px; border: 1px solid #cbd5e1; box-shadow: 0 2px 6px rgba(0,0,0,0.04);">
                        <?= $qrSvg ?>
                        <div style="font-size: 0.75rem; text-align: center; color: #64748b; margin-top: 0.35rem; font-weight: 600;">
                            QR Code Check-in
                        </div>
                    </div>
                </div>

                <!-- Appointment Details Grid -->
                <div class="grid-2" style="font-size: 0.95rem; row-gap: 1rem;">
                    <div>
                        <div style="color: #64748b; font-size: 0.8rem;">Tanggal Tindakan:</div>
                        <div style="font-weight: 800; color: #0f172a;"><?= htmlspecialchars($formattedDate) ?></div>
                    </div>
                    <div>
                        <div style="color: #64748b; font-size: 0.8rem;">Jam Pelayanan:</div>
                        <div style="font-weight: 800; color: #059669; font-size: 1.1rem;">
                            <?= substr($booking['start_time'], 0, 5) ?> - <?= substr($booking['end_time'], 0, 5) ?> WIB
                        </div>
                    </div>
                    <div>
                        <div style="color: #64748b; font-size: 0.8rem;">Dokter Terapis:</div>
                        <div style="font-weight: 800; color: #0f172a;"><?= htmlspecialchars($booking['therapist_name']) ?></div>
                    </div>
                </div>

                <?php if (!empty($booking['complaint'])): ?>
                    <div style="margin-top: 1.25rem; padding-top: 0.75rem; border-top: 1px dashed #cbd5e1; font-size: 0.85rem;">
                        <span style="color: #64748b;">Keluhan Medis:</span>
                        <div style="font-style: italic; color: #1e293b;"><?= htmlspecialchars($booking['complaint']) ?></div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Direct Action Buttons -->
            <div style="margin-bottom: 2rem; display: flex; justify-content: center; gap: 0.75rem; flex-wrap: wrap;">
                <a href="<?= htmlspecialchars($clickToChatUrl) ?>" target="_blank" class="btn btn-wa btn-lg">
                    💬 Buka / Simpan di WhatsApp
                </a>
                <button type="button" onclick="window.print()" class="btn btn-secondary btn-lg">
                    🖨️ Cetak Tiket
                </button>
            </div>

            <!-- Pre-acupuncture Instructions -->
            <div style="background: #fffbeb; border: 1px solid #fde68a; border-radius: 12px; padding: 1.25rem; text-align: left; margin-bottom: 2rem;">
                <h4 style="font-size: 0.95rem; font-weight: 800; color: #92400e; margin-bottom: 0.5rem;">
                    ⚠️ Petunjuk Persiapan Sebelum Tindakan Akupunktur:
                </h4>
                <ul style="font-size: 0.85rem; color: #78350f; padding-left: 1.25rem; line-height: 1.6;">
                    <li><strong>Jangan perut kosong:</strong> Santaplah makanan ringan 1-2 jam sebelum terapi untuk mencegah pusing atau lemas.</li>
                    <li><strong>Pakaian:</strong> Kenakan pakaian longgar dan nyaman yang mudah dilipat di bagian siku dan lutut.</li>
                    <li><strong>Waktu hadir:</strong> Harap hadir 10-15 menit sebelum jam tindakan untuk proses check-in kepada petugas.</li>
                </ul>
            </div>

            <div style="display: flex; justify-content: center; gap: 1rem;">
                <a href="<?= \App\Config\App::baseUrl('/booking/status?code=' . urlencode($booking['booking_code'])) ?>" class="btn btn-secondary">
                    🔍 Cek Status Antrean
                </a>
                <a href="<?= \App\Config\App::baseUrl('/booking') ?>" class="btn btn-primary">
                    + Booking Jadwal Lain
                </a>
            </div>

        </div>
    </div>

</div>

