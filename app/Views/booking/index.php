<div class="container" style="max-width: 1140px; padding-top: 1rem;">

    <!-- Clinic & Therapist Hero Card -->
    <div class="card" style="margin-bottom: 2rem; background: linear-gradient(135deg, #ffffff 0%, #f0fdf4 100%); border-left: 5px solid #059669; padding: 1.5rem;">
        <div style="display: flex; gap: 1.5rem; align-items: center; flex-wrap: wrap;">
            <img src="<?= \App\Config\App::asset('/images/logo.jpg') ?>" alt="Logo Klinik Dr. Lenny Tandya" style="width: 76px; height: 76px; border-radius: 50%; object-fit: cover; border: 2px solid #059669; box-shadow: 0 4px 10px rgba(5,150,105,0.2); flex-shrink: 0;">
            <div style="flex: 1; min-width: 280px;">
                <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                    <h2 style="font-size: 1.35rem; font-weight: 800; color: #0f172a;"><?= htmlspecialchars($therapistName) ?></h2>
                    <?php if (!empty($therapistTitle)): ?>
                        <span class="badge badge-available"><?= htmlspecialchars($therapistTitle) ?></span>
                    <?php endif; ?>
                    <span class="badge badge-online">Single Therapist Clinic</span>
                </div>
                <p style="font-size: 0.9rem; color: #64748b; margin: 0.35rem 0 0.5rem;">
                    Praktik Dokter Spesialis Akupunktur Medik &amp; Terapi Tusuk Jarum Steril Sekali Pakai. Durasi pelayanan <strong><?= htmlspecialchars($intervalMin) ?> menit</strong> per pasien.
                </p>
                <div style="display: flex; gap: 1.5rem; font-size: 0.85rem; color: #059669; font-weight: 600; flex-wrap: wrap;">
                    <span>📍 <?= htmlspecialchars($clinicName) ?></span>
                    <span>⏰ Jam Praktek: <?= htmlspecialchars($opStart ?? '08:00') ?> - <?= htmlspecialchars($opEnd ?? '17:00') ?> WIB</span>
                    <span>☕ Istirahat: <?= htmlspecialchars($breakStart ?? '12:00') ?> - <?= htmlspecialchars($breakEnd ?? '13:00') ?> WIB</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Rule Notice -->
    <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 1rem 1.25rem; margin-bottom: 1.5rem; display: flex; gap: 0.75rem; align-items: flex-start;">
        <span style="font-size: 1.25rem;">ℹ️</span>
        <div style="font-size: 0.875rem; color: #475569;">
            <strong style="color: #0f172a;">Ketentuan Kapasitas &amp; Pendaftaran:</strong>
            Setiap jam pelayanan memiliki kuota online sebanyak <strong><?= (int) ($quotaOnline ?? 8) ?> pasien</strong>. <em>Demi pemerataan pelayanan, setiap pasien hanya diperbolehkan mendaftar <strong>1 kali dalam 1 hari</strong>.</em>
        </div>
    </div>

    <?php if (!empty($existingUserBooking)): ?>
        <div style="background: #fffbeb; border: 1.5px solid #f59e0b; border-radius: 12px; padding: 1.15rem 1.35rem; margin-bottom: 2rem; display: flex; gap: 0.85rem; align-items: flex-start; box-shadow: 0 4px 12px rgba(245, 158, 11, 0.1);">
            <span style="font-size: 1.6rem; line-height: 1;">⚠️</span>
            <div style="flex: 1; font-size: 0.9rem; color: #92400e; line-height: 1.5;">
                <strong style="font-size: 1rem; color: #78350f; display: block; margin-bottom: 0.25rem;">Anda Sudah Terdaftar pada Tanggal Ini:</strong>
                Anda sudah memiliki jadwal antrean aktif pada <strong><?= htmlspecialchars($formattedDate) ?></strong> pukul <strong><?= substr($existingUserBooking['start_time'], 0, 5) ?> - <?= substr($existingUserBooking['end_time'], 0, 5) ?> WIB</strong><?= !empty($existingUserBooking['queue_number']) ? ' (No. Antrean: <strong>' . htmlspecialchars($existingUserBooking['queue_number']) . '</strong>)' : '' ?> dengan Kode Booking: <code><?= htmlspecialchars($existingUserBooking['booking_code']) ?></code>.
                <div style="margin-top: 0.4rem; font-size: 0.82rem; color: #b45309;">
                    📌 <em>Kebijakan klinik membatasi maksimal 1 pendaftaran per pasien dalam satu hari untuk memastikan pemerataan kuota pelayanan bagi seluruh pasien.</em>
                </div>
                <div style="margin-top: 0.75rem;">
                    <a href="<?= \App\Config\App::baseUrl('/patient/dashboard') ?>" class="btn btn-sm btn-primary" style="background: #d97706; border-color: #d97706; font-weight: 700; padding: 0.4rem 0.85rem;">
                        Lihat E-Tiket di Dashboard Pasien &rarr;
                    </a>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <form action="<?= \App\Config\App::baseUrl('/booking/store') ?>" method="POST" id="bookingForm">
        <input type="hidden" name="start_time" id="selected_start_time" required>

        <div class="booking-grid-layout">
            
            <!-- LEFT COLUMN: Date & Time Slots -->
            <div>
                
                <!-- STEP 1: Date Selection -->
                <div class="card" style="margin-bottom: 1.5rem;">
                    <div class="card-header">
                        <h3 style="font-size: 1.1rem; font-weight: 800; display: flex; align-items: center; gap: 0.5rem;">
                            <span style="background: #059669; color: white; width: 26px; height: 26px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 0.85rem;">1</span>
                            Pilih Tanggal Kunjungan
                        </h3>
                    </div>
                    <div class="card-body">
                        <div style="display: flex; gap: 1rem; align-items: center; flex-wrap: wrap;">
                            <div style="flex: 1; min-width: 220px;">
                                <input type="date" name="booking_date" id="booking_date" class="form-control" 
                                       value="<?= htmlspecialchars($selectedDate) ?>" 
                                       min="<?= date('Y-m-d') ?>" 
                                       max="<?= date('Y-m-d', strtotime('+14 days')) ?>"
                                       onchange="window.location.href = '<?= \App\Config\App::baseUrl('/booking?date=') ?>' + this.value;">
                            </div>
                            <div style="display: flex; gap: 0.5rem;">
                                <a href="<?= \App\Config\App::baseUrl('/booking?date=' . date('Y-m-d')) ?>" class="btn btn-sm <?= $selectedDate === date('Y-m-d') ? 'btn-primary' : 'btn-secondary' ?>">Hari Ini</a>
                                <a href="<?= \App\Config\App::baseUrl('/booking?date=' . date('Y-m-d', strtotime('+1 day'))) ?>" class="btn btn-sm <?= $selectedDate === date('Y-m-d', strtotime('+1 day')) ? 'btn-primary' : 'btn-secondary' ?>">Besok</a>
                                <a href="<?= \App\Config\App::baseUrl('/booking?date=' . date('Y-m-d', strtotime('+2 days'))) ?>" class="btn btn-sm <?= $selectedDate === date('Y-m-d', strtotime('+2 days')) ? 'btn-primary' : 'btn-secondary' ?>"><?= date('d M', strtotime('+2 days')) ?></a>
                            </div>
                        </div>
                        <div style="margin-top: 0.75rem; font-size: 0.875rem; color: #64748b;">
                            Menampilkan jadwal untuk: <strong style="color: #059669;"><?= htmlspecialchars($formattedDate) ?></strong>
                        </div>
                    </div>
                </div>

                <!-- STEP 2: Time Slots -->
                <div class="card" style="margin-bottom: 1.5rem;">
                    <div class="card-header" style="flex-wrap: wrap; gap: 0.5rem;">
                        <h3 style="font-size: 1.1rem; font-weight: 800; display: flex; align-items: center; gap: 0.5rem;">
                            <span style="background: #059669; color: white; width: 26px; height: 26px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 0.85rem;">2</span>
                            Pilih Jam Pelayanan Terapis
                        </h3>
                        <div style="display: flex; gap: 0.4rem; font-size: 0.75rem; flex-wrap: wrap;">
                            <span class="badge badge-available">Tersedia (Sisa Kuota)</span>
                            <span class="badge badge-booked">Penuh</span>
                            <span class="badge badge-walkin">Khusus Walk-In</span>
                            <span class="badge badge-break">Istirahat</span>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="slots-grid">
                            <?php foreach ($slots as $slot): ?>
                                <?php
                                    $isSelectable = false;
                                    $cardClass = 'slot-card';
                                    $hint = '';
                                    $onlineRem = $slot['effective_online_remaining'] ?? ($slot['online_remaining'] ?? 0);
                                    $onlineMax = $slot['quota_online'] ?? 8;
                                    $onlineBooked = $slot['online_booked'] ?? 0;

                                    if ($slot['is_past']) {
                                        $cardClass .= ' break disabled';
                                        $hint = 'Waktu telah lewat';
                                    } elseif ($slot['status'] === 'break') {
                                        $cardClass .= ' break disabled';
                                        $hint = 'Istirahat Makan & Sholat Terapis';
                                    } elseif ($slot['status'] === 'booked' || $onlineRem <= 0) {
                                        $cardClass .= ' booked disabled';
                                        $hint = "Kuota online jam ini sudah penuh ({$onlineBooked}/{$onlineMax} terisi).";
                                    } elseif ($slot['status'] === 'walkin_reserved') {
                                        $cardClass .= ' walkin-reserved disabled';
                                        $hint = "Khusus Walk-in di tempat. Terbuka otomatis untuk online pada H-{$walkinReleaseHours} jam sebelum slot.";
                                    } elseif ($slot['status'] === 'walkin_released') {
                                        $isSelectable = true;
                                        $cardClass .= ' available slot-selectable';
                                        $hint = "Slot walk-in dibuka untuk pendaftaran online! Sisa {$onlineRem} slot.";
                                    } else {
                                        $isSelectable = true;
                                        $cardClass .= ' available slot-selectable';
                                        $hint = "Tersedia sisa {$onlineRem} dari {$onlineMax} slot online ({$onlineBooked} terisi)";
                                    }
                                ?>

                                <div class="<?= $cardClass ?>" 
                                     data-start-time="<?= $slot['start_time'] ?>" 
                                     data-time-range="<?= $slot['time_range'] ?>"
                                     style="<?= $isSelectable ? 'cursor: pointer;' : 'cursor: not-allowed;' ?>">
                                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                                        <div style="font-weight: 800; font-size: 1.15rem; color: #0f172a;">
                                            <?= $slot['start_time'] ?> - <?= $slot['end_time'] ?> <span style="font-size: 0.75rem; font-weight: normal; color: #64748b;">WIB</span>
                                        </div>
                                        <?php if ($slot['is_past']): ?>
                                            <span class="badge badge-break">Lewat</span>
                                        <?php elseif ($slot['status'] === 'break'): ?>
                                            <span class="badge badge-break">Istirahat</span>
                                        <?php elseif ($slot['status'] === 'booked' || $onlineRem <= 0): ?>
                                            <span class="badge badge-booked">Penuh</span>
                                        <?php elseif ($slot['status'] === 'walkin_reserved'): ?>
                                            <span class="badge badge-walkin">Walk-in</span>
                                        <?php elseif ($slot['status'] === 'walkin_released'): ?>
                                            <span class="badge badge-online">Rilis (Sisa <?= $onlineRem ?>)</span>
                                        <?php else: ?>
                                            <span class="badge badge-available">Sisa <?= $onlineRem ?> Slot</span>
                                        <?php endif; ?>
                                    </div>
                                    <div style="font-size: 0.8rem; color: #64748b; line-height: 1.35;">
                                        <?= htmlspecialchars($hint) ?>
                                    </div>
                                    <?php if ($isSelectable): ?>
                                        <div class="slot-select-indicator" style="margin-top: 0.75rem; font-size: 0.825rem; font-weight: 700; color: #059669; text-align: right; display: flex; align-items: center; justify-content: flex-end; gap: 0.35rem;">
                                            <span>Klik untuk Memilih →</span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

            </div>

            <!-- RIGHT COLUMN: Patient Information Form -->
            <div class="booking-sidebar">
                <div class="card booking-sticky-card">
                    <div class="card-header" style="background: #f0fdf4;">
                        <h3 style="font-size: 1.1rem; font-weight: 800; color: #065f46;">Data Identitas Pasien</h3>
                    </div>
                    <div class="card-body">
                        
                        <!-- Selected Time Slot Banner -->
                        <div id="selected_slot_banner" style="display: none; background: #ecfdf5; border: 2px solid #059669; border-radius: 10px; padding: 0.85rem 1rem; margin-bottom: 1.25rem; box-shadow: 0 4px 12px rgba(5,150,105,0.15);">
                            <div style="font-size: 0.72rem; color: #065f46; text-transform: uppercase; font-weight: 800; display: flex; align-items: center; justify-content: space-between;">
                                <span>⏰ JAM LAYANAN TERPILIH</span>
                                <span class="badge badge-online" style="font-size: 0.7rem; padding: 2px 8px;">TERKUNCI</span>
                            </div>
                            <div id="selected_slot_display" style="font-size: 1.35rem; font-weight: 900; color: #059669; margin-top: 0.25rem;">-</div>
                            <div style="font-size: 0.75rem; color: #047857; margin-top: 0.25rem;">
                                Sesi dokter terapis untuk jam ini telah dikunci untuk pendaftaran Anda.
                            </div>
                        </div>

                        <!-- Slot Notice when none selected -->
                        <div id="no_slot_notice" style="background: #fffbeb; border: 1px dashed #f59e0b; border-radius: 8px; padding: 0.75rem; margin-bottom: 1.25rem; font-size: 0.825rem; color: #92400e; display: flex; align-items: center; gap: 0.5rem;">
                            <span style="font-size: 1.25rem;">👈</span>
                            <div><strong>Langkah 2:</strong> Silakan klik salah satu kotak jam yang tersedia di sebelah kiri.</div>
                        </div>

                        <?php $isUserLoggedIn = !empty($currentUser); ?>

                        <?php if ($isUserLoggedIn): ?>
                            <!-- Verified Logged In Patient Banner -->
                            <div style="background: #f0fdf4; border: 1.5px solid #86efac; border-radius: 8px; padding: 0.75rem 0.9rem; margin-bottom: 1rem;">
                                <div style="display: flex; align-items: center; justify-content: space-between;">
                                    <span style="font-weight: 800; color: #166534; font-size: 0.84rem; display: flex; align-items: center; gap: 0.4rem;">
                                        <span style="background: #16a34a; color: white; width: 18px; height: 18px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 0.7rem;">✓</span>
                                        Data Akun Pasien Terverifikasi
                                    </span>
                                    <span class="badge" style="background: #dcfce7; color: #15803d; border: 1px solid #86efac; font-size: 0.68rem; font-weight: 700;">🔒 DATA TERKUNCI</span>
                                </div>
                                <div style="font-size: 0.76rem; color: #166534; margin-top: 0.35rem; line-height: 1.35;">
                                    Halo <strong><?= htmlspecialchars($currentUser['name'] ?? '') ?></strong>, nomor WhatsApp dan nama lengkap Anda dikunci otomatis sesuai akun login untuk memastikan riwayat rekam medis dan antrean terhubung dengan aman.
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- 1. Nomor WhatsApp / HP Pasien (Kunci Member) -->
                        <div class="form-group" style="position: relative;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.35rem;">
                                <label class="form-label" style="margin-bottom: 0;">Nomor WhatsApp / HP Pasien <span style="color: red;">*</span></label>
                                <?php if ($isUserLoggedIn): ?>
                                    <span class="badge" style="background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; font-size: 0.7rem; padding: 2px 8px; border-radius: 999px;">🔒 Terkunci Sesuai Akun</span>
                                <?php else: ?>
                                    <span id="phone_lookup_badge" style="display: none; font-size: 0.7rem; font-weight: 700; padding: 2px 8px; border-radius: 999px;"></span>
                                <?php endif; ?>
                            </div>
                            <div style="position: relative;">
                                <input type="tel" name="patient_phone" id="patient_phone" class="form-control" 
                                    value="<?= htmlspecialchars($currentUser['phone'] ?? '') ?>" 
                                    <?= $isUserLoggedIn ? 'readonly style="background-color: #f8fafc; color: #334155; font-weight: 700; cursor: not-allowed; border-color: #cbd5e1;"' : '' ?> 
                                    placeholder="Contoh: 081234567890" required autocomplete="tel">
                                <?php if (!$isUserLoggedIn): ?>
                                    <span id="phone_lookup_spinner" style="display: none; position: absolute; right: 12px; top: 50%; transform: translateY(-50%); font-size: 0.85rem;">⏳</span>
                                <?php endif; ?>
                            </div>
                            <div id="phone_lookup_hint" style="font-size: 0.75rem; color: #64748b; margin-top: 0.25rem;">
                                <?= $isUserLoggedIn ? '🔒 Nomor WhatsApp terhubung langsung dengan akun login Anda.' : '📱 Masukkan nomor WhatsApp. Jika sudah pernah berobat/terdaftar, nama & data akan otomatis terisi.' ?>
                            </div>
                        </div>

                        <?php if (!$isUserLoggedIn): ?>
                            <!-- Member Found Alert Box -->
                            <div id="member_found_box" style="display: none; background: #ecfdf5; border: 1.5px solid #10b981; border-radius: 8px; padding: 0.75rem 0.9rem; margin-bottom: 1rem;">
                                <div style="display: flex; align-items: center; justify-content: space-between;">
                                    <span style="font-weight: 800; color: #065f46; font-size: 0.84rem; display: flex; align-items: center; gap: 0.4rem;">
                                        <span style="background: #059669; color: white; width: 18px; height: 18px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 0.7rem;">✓</span>
                                        Data Pasien Terdaftar Ditemukan!
                                    </span>
                                    <span class="badge badge-online" style="font-size: 0.68rem;">MEMBER</span>
                                </div>
                                <div style="font-size: 0.76rem; color: #047857; margin-top: 0.35rem; line-height: 1.35;">
                                    Halo <strong id="member_name_preview">-</strong>, data nomor dan nama Anda terdaftar pada sistem klinik dan dikunci otomatis demi keamanan rekam medis.
                                </div>
                            </div>

                            <!-- New Patient Info Box -->
                            <div id="new_patient_box" style="display: none; background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 8px; padding: 0.65rem 0.85rem; margin-bottom: 1rem;">
                                <span style="font-size: 0.76rem; color: #475569;">
                                    ℹ️ <strong>Pasien Baru:</strong> Nomor belum terdaftar. Silakan lengkapi nama di bawah untuk pendaftaran pertama kali.
                                </span>
                            </div>
                        <?php endif; ?>

                        <div class="form-group">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.35rem;">
                                <label class="form-label" style="margin-bottom: 0;">Nama Lengkap Pasien <span style="color: red;">*</span></label>
                                <?php if ($isUserLoggedIn): ?>
                                    <span class="badge" style="background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; font-size: 0.7rem; padding: 2px 8px; border-radius: 999px;">🔒 Terkunci Sesuai Akun</span>
                                <?php else: ?>
                                    <span id="name_locked_badge" style="display: none; background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; font-size: 0.7rem; padding: 2px 8px; border-radius: 999px;">🔒 Terkunci (Member)</span>
                                <?php endif; ?>
                            </div>
                            <input type="text" name="patient_name" id="patient_name" class="form-control" 
                                value="<?= htmlspecialchars($currentUser['name'] ?? '') ?>" 
                                <?= $isUserLoggedIn ? 'readonly style="background-color: #f8fafc; color: #334155; font-weight: 700; cursor: not-allowed; border-color: #cbd5e1;"' : '' ?> 
                                placeholder="Contoh: Budi Santoso" required>
                        </div>

                        <div class="grid-2">
                            <div class="form-group">
                                <label class="form-label">Jenis Kelamin</label>
                                <select name="patient_gender" id="patient_gender" class="form-control">
                                    <option value="L">Laki-laki</option>
                                    <option value="P">Perempuan</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">NIK (Opsional)</label>
                                <input type="text" name="patient_nik" id="patient_nik" class="form-control" placeholder="16 digit NIK">
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Keluhan / Gejala Utama</label>
                            <textarea name="complaint" class="form-control" rows="3" placeholder="Contoh: Nyeri pinggang bawah kronis, kram otot, migrain, susah tidur..."></textarea>
                        </div>

                        <!-- WhatsApp Notice -->
                        <div style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px; padding: 0.85rem; margin-bottom: 1.25rem; font-size: 0.8rem; color: #166534; display: flex; gap: 0.5rem; align-items: flex-start;">
                            <span style="font-size: 1.1rem;">📲</span>
                            <div>
                                <strong>Integrasi WhatsApp Aktif:</strong>
                                Setelah mendaftar, kode booking dan QR check-in akan otomatis tercatat dan dapat diverifikasi via WhatsApp.
                            </div>
                        </div>

                        <?php if (!empty($existingUserBooking)): ?>
                            <button type="button" class="btn btn-secondary btn-lg" style="width: 100%; cursor: not-allowed; opacity: 0.8; font-weight: 800; background: #94a3b8; border-color: #94a3b8; color: white;" disabled title="Setiap pasien hanya diperbolehkan mendaftar 1 kali per hari">
                                ⛔ Anda Sudah Terdaftar di Tanggal Ini
                            </button>
                        <?php else: ?>
                            <button type="submit" id="submit_booking_btn" class="btn btn-primary btn-lg" style="width: 100%;">
                                Konfirmasi Booking Akupunktur
                            </button>
                        <?php endif; ?>

                    </div>
                </div>
            </div>

        </div>
    </form>

</div>

<!-- Booking Slot Selection Interactive Script -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const slotCards = document.querySelectorAll('.slot-selectable');
    const inputStartTime = document.getElementById('selected_start_time');
    const slotBanner = document.getElementById('selected_slot_banner');
    const slotDisplay = document.getElementById('selected_slot_display');
    const noSlotNotice = document.getElementById('no_slot_notice');
    const bookingForm = document.getElementById('bookingForm');

    // 1. Time Slot Selection Handler
    slotCards.forEach(card => {
        card.addEventListener('click', function(e) {
            e.preventDefault();
            const startTime = this.getAttribute('data-start-time');
            const timeRange = this.getAttribute('data-time-range') || (startTime + ' WIB');

            if (!startTime) return;

            // Update hidden input
            if (inputStartTime) {
                inputStartTime.value = startTime;
            }

            // Reset all slot cards styling
            slotCards.forEach(c => {
                c.classList.remove('selected');
                const indicator = c.querySelector('.slot-select-indicator');
                if (indicator) {
                    indicator.innerHTML = '<span>Klik untuk Memilih →</span>';
                    indicator.style.color = '#059669';
                }
            });

            // Mark this card as selected
            this.classList.add('selected');
            const activeIndicator = this.querySelector('.slot-select-indicator');
            if (activeIndicator) {
                activeIndicator.innerHTML = '<span style="background: #059669; color: white; padding: 3px 12px; border-radius: 20px; font-weight: 800; font-size: 0.78rem; display: inline-flex; align-items: center; gap: 4px; box-shadow: 0 2px 6px rgba(5,150,105,0.3);">✓ Jam Terpilih</span>';
            }

            // Show selected banner in sidebar
            if (slotBanner && slotDisplay) {
                slotDisplay.textContent = timeRange + ' WIB';
                slotBanner.style.display = 'block';
            }
            if (noSlotNotice) {
                noSlotNotice.style.display = 'none';
            }

            // Subtle animation feedback
            this.style.transition = 'transform 0.15s ease';
            this.style.transform = 'scale(1.02)';
            setTimeout(() => {
                this.style.transform = 'none';
            }, 180);
        });
    });

    // 2. Form Validation on Submit
    if (bookingForm) {
        bookingForm.addEventListener('submit', function(e) {
            if (!inputStartTime || !inputStartTime.value.trim()) {
                e.preventDefault();
                alert('Silakan pilih salah satu jam pelayanan terapis pada Langkah 2 terlebih dahulu.');
                const step2 = document.querySelector('.slots-grid');
                if (step2) {
                    step2.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    step2.style.outline = '3px solid #f59e0b';
                    step2.style.borderRadius = '12px';
                    setTimeout(() => {
                        step2.style.outline = 'none';
                    }, 2500);
                }
                return false;
            }
        });
    }

    // 3. Auto-Lookup Patient by Phone Number (Member Autofill)
    const phoneInput = document.getElementById('patient_phone');
    const nameInput = document.getElementById('patient_name');
    const genderSelect = document.getElementById('patient_gender');
    const nikInput = document.getElementById('patient_nik');
    const lookupSpinner = document.getElementById('phone_lookup_spinner');
    const memberFoundBox = document.getElementById('member_found_box');
    const memberNamePreview = document.getElementById('member_name_preview');
    const newPatientBox = document.getElementById('new_patient_box');
    const phoneLookupBadge = document.getElementById('phone_lookup_badge');
    const phoneLookupHint = document.getElementById('phone_lookup_hint');

    const isUserLoggedIn = <?= !empty($currentUser) ? 'true' : 'false' ?>;
    let lookupTimeout = null;
    let lastCheckedDigits = '';

    function checkPatientPhone() {
        if (!phoneInput || isUserLoggedIn) return;
        const val = phoneInput.value.trim();
        const digits = val.replace(/\D/g, '');

        const nameBadge = document.getElementById('name_locked_badge');

        if (digits.length < 8) {
            if (memberFoundBox) memberFoundBox.style.display = 'none';
            if (newPatientBox) newPatientBox.style.display = 'none';
            if (phoneLookupBadge) phoneLookupBadge.style.display = 'none';
            if (nameBadge) nameBadge.style.display = 'none';
            if (nameInput) {
                nameInput.readOnly = false;
                nameInput.style.backgroundColor = '';
                nameInput.style.color = '';
                nameInput.style.fontWeight = '';
                nameInput.style.cursor = '';
            }
            if (phoneLookupHint) {
                phoneLookupHint.innerHTML = '📱 Masukkan nomor WhatsApp. Jika sudah pernah berobat/terdaftar, nama & data akan otomatis terisi.';
            }
            return;
        }

        if (digits === lastCheckedDigits) {
            return;
        }
        lastCheckedDigits = digits;

        const submitBtn = document.getElementById('submit_booking_btn');

        if (lookupSpinner) lookupSpinner.style.display = 'inline-block';

        fetch('<?= \App\Config\App::baseUrl('/api/patients/lookup') ?>?phone=' + encodeURIComponent(digits) + '&date=<?= $selectedDate ?>')
            .then(res => res.json())
            .then(data => {
                if (lookupSpinner) lookupSpinner.style.display = 'none';
                if (data.success && data.found && data.patient) {
                    const p = data.patient;
                    if (nameInput) {
                        nameInput.value = p.name || '';
                        nameInput.readOnly = true;
                        nameInput.style.backgroundColor = '#f8fafc';
                        nameInput.style.color = '#334155';
                        nameInput.style.fontWeight = '700';
                        nameInput.style.cursor = 'not-allowed';
                    }
                    if (nameBadge) nameBadge.style.display = 'inline-block';

                    if (genderSelect && p.gender) {
                        genderSelect.value = p.gender;
                    }
                    if (nikInput && p.nik) {
                        nikInput.value = p.nik;
                    }

                    if (memberNamePreview) memberNamePreview.textContent = p.name;
                    if (memberFoundBox) memberFoundBox.style.display = 'block';
                    if (newPatientBox) newPatientBox.style.display = 'none';
                    if (phoneLookupBadge) {
                        phoneLookupBadge.style.display = 'inline-block';
                        phoneLookupBadge.style.background = '#dcfce7';
                        phoneLookupBadge.style.color = '#166534';
                        phoneLookupBadge.textContent = '✓ Member Terdaftar';
                    }
                    
                    if (data.existing_booking) {
                        const eb = data.existing_booking;
                        const timeStr = eb.start_time ? eb.start_time.substr(0, 5) + ' WIB' : '';
                        const qNum = eb.queue_number ? ' (No. Antrean: ' + eb.queue_number + ')' : '';
                        if (phoneLookupHint) {
                            phoneLookupHint.innerHTML = '⚠️ <strong style="color: #b45309;">Pasien ' + p.name + ' sudah terdaftar pada tanggal ini:</strong> Jam ' + timeStr + qNum + '. Sesuai ketentuan, setiap pasien hanya boleh mendaftar 1 kali per hari.';
                        }
                        if (submitBtn) {
                            submitBtn.disabled = true;
                            submitBtn.style.opacity = '0.6';
                            submitBtn.style.cursor = 'not-allowed';
                            submitBtn.textContent = '⛔ Pasien Sudah Terdaftar di Tanggal Ini';
                        }
                    } else {
                        if (phoneLookupHint) {
                            phoneLookupHint.innerHTML = '✅ <strong style="color: #065f46;">Data member ditemukan!</strong> Nomor dan nama terkunci otomatis sesuai rekam medis.';
                        }
                        if (submitBtn) {
                            submitBtn.disabled = false;
                            submitBtn.style.opacity = '';
                            submitBtn.style.cursor = '';
                            submitBtn.textContent = 'Konfirmasi Booking Akupunktur';
                        }
                    }
                } else {
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.style.opacity = '';
                        submitBtn.style.cursor = '';
                        submitBtn.textContent = 'Konfirmasi Booking Akupunktur';
                    }
                    if (memberFoundBox) memberFoundBox.style.display = 'none';
                    if (nameBadge) nameBadge.style.display = 'none';
                    if (nameInput) {
                        nameInput.readOnly = false;
                        nameInput.style.backgroundColor = '';
                        nameInput.style.color = '';
                        nameInput.style.fontWeight = '';
                        nameInput.style.cursor = '';
                    }

                    if (digits.length >= 10 && newPatientBox) {
                        newPatientBox.style.display = 'block';
                    }
                    if (phoneLookupBadge && digits.length >= 10) {
                        phoneLookupBadge.style.display = 'inline-block';
                        phoneLookupBadge.style.background = '#f1f5f9';
                        phoneLookupBadge.style.color = '#475569';
                        phoneLookupBadge.textContent = 'Pasien Baru';
                    }
                    if (phoneLookupHint && digits.length >= 10) {
                        phoneLookupHint.innerHTML = 'ℹ️ Nomor belum pernah terdaftar. Silakan lengkapi nama di bawah.';
                    }
                }
            })
            .catch(() => {
                if (lookupSpinner) lookupSpinner.style.display = 'none';
            });
    }

    if (phoneInput && !isUserLoggedIn) {
        phoneInput.addEventListener('input', function() {
            clearTimeout(lookupTimeout);
            lookupTimeout = setTimeout(checkPatientPhone, 400);
        });

        phoneInput.addEventListener('blur', function() {
            clearTimeout(lookupTimeout);
            checkPatientPhone();
        });

        // Trigger on page load if phone already has a value (e.g., from login or back navigation)
        if (phoneInput.value.replace(/\D/g, '').length >= 8) {
            checkPatientPhone();
        }
    }
});
</script>

