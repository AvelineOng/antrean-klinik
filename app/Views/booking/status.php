<div class="container" style="max-width: 960px; padding-top: 1.5rem; padding-bottom: 3rem;">

    <!-- Header Section -->
    <div style="text-align: center; margin-bottom: 2rem;">
        <span class="badge badge-online" style="font-size: 0.85rem; padding: 0.4rem 1rem; margin-bottom: 0.5rem;">
            🔍 Pelacakan Status Real-Time
        </span>
        <h1 style="font-size: 2rem; font-weight: 900; color: #0f172a; margin-bottom: 0.5rem;">
            Cek Status Pendaftaran & Antrean
        </h1>
        <p style="color: #64748b; font-size: 1rem; max-width: 600px; margin: 0 auto;">
            Pantau posisi antrean, jadwal dokter, ruangan tindakan, dan QR Code check-in Anda secara langsung.
        </p>
    </div>

    <!-- Search Form Card -->
    <div class="card" style="margin-bottom: 2rem; border-top: 4px solid #059669; box-shadow: 0 10px 25px rgba(0,0,0,0.06);">
        <div class="card-body" style="padding: 2rem;">
            <form action="<?= \App\Config\App::baseUrl('/booking/status') ?>" method="GET">
                <label for="code" style="display: block; font-weight: 700; color: #1e293b; margin-bottom: 0.5rem; font-size: 1rem;">
                    Masukkan Kode Booking atau Nomor WhatsApp:
                </label>
                <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
                    <div style="flex: 1; min-width: 260px; position: relative;">
                        <input 
                            type="text" 
                            name="code" 
                            id="code" 
                            value="<?= htmlspecialchars($code) ?>" 
                            placeholder="Contoh: KJ-001 atau 081234567801" 
                            required 
                            class="form-control" 
                            style="font-size: 1.05rem; padding: 0.85rem 1.25rem; font-weight: 600; letter-spacing: 0.02em;"
                        >
                    </div>
                    <button type="submit" class="btn btn-primary" style="padding: 0.85rem 2rem; font-size: 1.05rem; font-weight: 700; display: inline-flex; align-items: center; gap: 0.5rem;">
                        <span>🔍</span> Cari Antrean
                    </button>
                    <?php if (!empty($code)): ?>
                        <a href="<?= \App\Config\App::baseUrl('/booking/status') ?>" class="btn btn-secondary" style="padding: 0.85rem 1.25rem;">
                            Reset
                        </a>
                    <?php endif; ?>
                </div>
                <div style="font-size: 0.825rem; color: #64748b; margin-top: 0.75rem;">
                    💡 Tips: Anda dapat memasukkan kode booking unik (misal: <code>KJ-001</code>) atau nomor HP/WhatsApp yang digunakan saat mendaftar.
                </div>
            </form>
        </div>
    </div>

    <!-- Search Results Section -->
    <?php if (!empty($code)): ?>
        <?php if (empty($results)): ?>
            <!-- Not Found State -->
            <div class="card" style="text-align: center; padding: 3rem 1.5rem; border: 2px dashed #cbd5e1; background: #f8fafc; border-radius: 16px;">
                <div style="font-size: 3rem; margin-bottom: 1rem;">🔎</div>
                <h3 style="font-size: 1.35rem; font-weight: 800; color: #1e293b; margin-bottom: 0.5rem;">
                    Data Booking Tidak Ditemukan
                </h3>
                <p style="color: #64748b; font-size: 0.95rem; max-width: 480px; margin: 0 auto 1.5rem;">
                    Tidak ditemukan pendaftaran aktif dengan kata kunci <strong>"<?= htmlspecialchars($code) ?>"</strong>. Pastikan kode booking atau nomor WhatsApp sudah sesuai.
                </p>
                <div style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap;">
                    <a href="<?= \App\Config\App::baseUrl('/booking') ?>" class="btn btn-primary">
                        📅 Buat Pendaftaran Baru
                    </a>
                    <button type="button" onclick="document.getElementById('waSimulatorToggle').click()" class="btn btn-wa">
                        💬 Chatbot WhatsApp Klinik
                    </button>
                </div>
            </div>
        <?php else: ?>
            <!-- Results Found -->
            <div style="margin-bottom: 1.5rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
                <h2 style="font-size: 1.25rem; font-weight: 800; color: #0f172a;">
                    Ditemukan <?= count($results) ?> Riwayat Pendaftaran
                </h2>
                <span style="font-size: 0.85rem; color: #64748b;">
                    Pencarian: <strong><?= htmlspecialchars($code) ?></strong>
                </span>
            </div>

            <div style="display: flex; flex-direction: column; gap: 1.5rem;">
                <?php foreach ($results as $item): ?>
                    <?php 
                        $qrSvg = \App\Services\QrCodeService::generateSvg($item['booking_code'], 130);
                        $formattedDate = \App\Services\SingleTherapistSchedulingService::formatIndonesianDate($item['appointment_date']);
                        $isToday = ($item['appointment_date'] === date('Y-m-d'));
                        
                        $statusBadgeClass = 'badge-available';
                        $statusLabel = 'TERJADWAL';
                        $statusDesc = 'Jadwal Anda telah tercatat di sistem.';

                        $qStatus = $item['queue_status'] ?? $item['appointment_status'];
                        if ($item['appointment_status'] === 'cancelled') {
                            $statusBadgeClass = 'badge-break';
                            $statusLabel = 'DIBATALKAN';
                            $statusDesc = 'Pendaftaran ini telah dibatalkan.';
                        } elseif ($item['appointment_status'] === 'completed' || $qStatus === 'completed') {
                            $statusBadgeClass = 'badge-available';
                            $statusLabel = 'SELESAI DILAYANI';
                            $statusDesc = 'Tindakan terapi akupunktur telah selesai.';
                        } elseif ($qStatus === 'in_progress') {
                            $statusBadgeClass = 'badge-booked';
                            $statusLabel = 'SEDANG DILAYANI';
                            $statusDesc = 'Pasien saat ini sedang dalam sesi tindakan terapi.';
                        } elseif ($qStatus === 'called') {
                            $statusBadgeClass = 'badge-booked';
                            $statusLabel = '📢 SEDANG DIPANGGIL';
                            $statusDesc = 'Silakan segera menuju area tindakan / meja resepsionis.';
                        } elseif ($qStatus === 'waiting' || $item['checked_in_at']) {
                            $statusBadgeClass = 'badge-walkin';
                            $statusLabel = 'SUDAH CHECK-IN / MENUNGGU';
                            $statusDesc = 'Pasien telah tiba di klinik dan siap dilayani sesuai urutan.';
                        }
                    ?>
                    <div class="card" style="box-shadow: 0 4px 20px rgba(0,0,0,0.06); border-radius: 16px; overflow: hidden; border-left: 6px solid <?= ($statusLabel === 'DIBATALKAN') ? '#94a3b8' : '#059669' ?>;">
                        <div class="card-header" style="background: #f8fafc; padding: 1rem 1.5rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
                            <div style="display: flex; align-items: center; gap: 0.75rem;">
                                <span style="font-weight: 800; font-size: 1.1rem; color: #0f172a;">
                                    <?= htmlspecialchars($item['booking_code']) ?>
                                </span>
                                <span class="badge badge-online" style="text-transform: uppercase;">
                                    <?= htmlspecialchars($item['registration_source']) ?>
                                </span>
                                <?php if ($isToday): ?>
                                    <span class="badge" style="background: #fef08a; color: #854d0e; font-weight: 800;">
                                        ⚡ HARI INI
                                    </span>
                                <?php endif; ?>
                            </div>
                            <div>
                                <span class="badge <?= $statusBadgeClass ?>" style="font-size: 0.85rem; padding: 0.35rem 0.85rem; font-weight: 800;">
                                    <?= $statusLabel ?>
                                </span>
                            </div>
                        </div>

                        <div class="card-body" style="padding: 1.5rem;">
                            <div class="ticket-status-grid">
                                <div>
                                    <!-- Queue Number & Patient Name -->
                                    <div style="display: flex; align-items: baseline; gap: 1rem; margin-bottom: 1.25rem;">
                                        <div>
                                            <div style="font-size: 0.75rem; text-transform: uppercase; font-weight: 700; color: #64748b;">Nomor Antrean</div>
                                            <div style="font-size: 2.75rem; font-weight: 900; color: #059669; line-height: 1;">
                                                <?= htmlspecialchars($item['queue_number'] ?? '-') ?>
                                            </div>
                                        </div>
                                        <div>
                                            <div style="font-size: 0.75rem; text-transform: uppercase; font-weight: 700; color: #64748b;">Nama Pasien</div>
                                            <div style="font-size: 1.35rem; font-weight: 800; color: #0f172a;">
                                                <?= htmlspecialchars($item['patient_name']) ?>
                                            </div>
                                            <div style="font-size: 0.85rem; color: #64748b;">
                                                WhatsApp: <strong><?= htmlspecialchars($item['patient_phone']) ?></strong>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Appointment Details Grid -->
                                    <div class="grid-2" style="font-size: 0.95rem; row-gap: 0.75rem; background: #f8fafc; padding: 1rem; border-radius: 12px; margin-bottom: 1rem;">
                                        <div>
                                            <div style="color: #64748b; font-size: 0.8rem;">Tanggal Pelayanan:</div>
                                            <div style="font-weight: 800; color: #0f172a;"><?= htmlspecialchars($formattedDate) ?></div>
                                        </div>
                                        <div>
                                            <div style="color: #64748b; font-size: 0.8rem;">Jam Tindakan:</div>
                                            <div style="font-weight: 800; color: #059669; font-size: 1.05rem;">
                                                <?= substr($item['start_time'], 0, 5) ?> - <?= substr($item['end_time'], 0, 5) ?> WIB
                                            </div>
                                        </div>
                                        <div>
                                            <div style="color: #64748b; font-size: 0.8rem;">Dokter Spesialis:</div>
                                            <div style="font-weight: 800; color: #0f172a;"><?= htmlspecialchars($item['therapist_name']) ?></div>
                                        </div>
                                    </div>

                                    <div style="font-size: 0.85rem; color: #475569; margin-bottom: 1rem;">
                                        ℹ️ <em><?= htmlspecialchars($statusDesc) ?></em>
                                    </div>

                                    <!-- Action Buttons -->
                                    <div style="display: flex; gap: 0.75rem; align-items: center; flex-wrap: wrap;">
                                        <?php if (!in_array($item['appointment_status'], ['completed', 'cancelled'])): ?>
                                            <form action="<?= \App\Config\App::baseUrl('/booking/cancel') ?>" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan pendaftaran ini? Slot waktu akan dilepaskan untuk pasien lain.');" style="display: inline;">
                                                <input type="hidden" name="booking_code" value="<?= htmlspecialchars($item['booking_code']) ?>">
                                                <input type="hidden" name="cancellation_reason" value="Dibatalkan mandiri oleh pasien">
                                                <button type="submit" class="btn btn-sm btn-danger">
                                                    ✕ Batalkan Booking
                                                </button>
                                            </form>
                                        <?php endif; ?>

                                        <a href="<?= \App\Config\App::baseUrl('/display') ?>" target="_blank" class="btn btn-sm btn-secondary">
                                            📺 Lihat Layar Monitor TV ↗
                                        </a>
                                    </div>
                                </div>

                                <!-- QR Code Box -->
                                <div style="text-align: center; background: #ffffff; border: 2px dashed #cbd5e1; border-radius: 12px; padding: 1rem;">
                                    <div style="font-size: 0.75rem; font-weight: 800; color: #475569; text-transform: uppercase; margin-bottom: 0.35rem;">
                                        QR Check-In
                                    </div>
                                    <div style="display: flex; justify-content: center; margin-bottom: 0.35rem;">
                                        <?= $qrSvg ?>
                                    </div>
                                    <div style="font-size: 0.72rem; color: #64748b; line-height: 1.2;">
                                        Tunjukkan kepada resepsionis
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <!-- Quick Guidance When Not Searched Yet -->
        <div class="grid-3" style="gap: 1.5rem; margin-top: 1rem;">
            <div class="card" style="padding: 1.5rem; text-align: center;">
                <div style="font-size: 2.25rem; margin-bottom: 0.75rem;">🎫</div>
                <h3 style="font-size: 1.1rem; font-weight: 800; margin-bottom: 0.5rem; color: #0f172a;">Gunakan Kode Booking</h3>
                <p style="font-size: 0.85rem; color: #64748b; line-height: 1.5;">
                    Kode booking didapatkan setelah Anda mendaftar melalui website atau WhatsApp, contoh format: <strong>KJ-001</strong>.
                </p>
            </div>

            <div class="card" style="padding: 1.5rem; text-align: center;">
                <div style="font-size: 2.25rem; margin-bottom: 0.75rem;">📱</div>
                <h3 style="font-size: 1.1rem; font-weight: 800; margin-bottom: 0.5rem; color: #0f172a;">Gunakan Nomor WhatsApp</h3>
                <p style="font-size: 0.85rem; color: #64748b; line-height: 1.5;">
                    Cukup masukkan nomor ponsel WhatsApp yang didaftarkan untuk melihat seluruh riwayat antrean Anda.
                </p>
            </div>

            <div class="card" style="padding: 1.5rem; text-align: center;">
                <div style="font-size: 2.25rem; margin-bottom: 0.75rem;">⚡</div>
                <h3 style="font-size: 1.1rem; font-weight: 800; margin-bottom: 0.5rem; color: #0f172a;">Check-in Mandiri Cepat</h3>
                <p style="font-size: 0.85rem; color: #64748b; line-height: 1.5;">
                    Dapatkan QR Code check-in langsung di layar ini dan tunjukkan kepada petugas saat tiba di klinik.
                </p>
            </div>
        </div>
    <?php endif; ?>

</div>

