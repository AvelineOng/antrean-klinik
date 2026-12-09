<div class="container" style="padding-top: 1.5rem; padding-bottom: 3.5rem;">

    <!-- ======================================================== -->
    <!-- 1. WELCOME & PATIENT PROFILE BANNER                      -->
    <!-- ======================================================== -->
    <div class="card" style="margin-bottom: 1.5rem; background: linear-gradient(135deg, #ffffff 0%, #f0fdf4 100%); border: 1px solid #bbf7d0; border-left: 5px solid #059669; padding: 1.5rem; box-shadow: 0 4px 14px rgba(5, 150, 105, 0.06);">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1.25rem;">
            <div style="display: flex; align-items: center; gap: 1rem;">
                <div style="width: 64px; height: 64px; border-radius: 50%; background: #dcfce7; color: #059669; font-size: 2.2rem; display: flex; align-items: center; justify-content: center; flex-shrink: 0; box-shadow: 0 4px 10px rgba(5,150,105,0.25); border: 2px solid #86efac;">
                    👤
                </div>
                <div>
                    <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap; margin-bottom: 0.35rem;">
                        <h1 style="font-size: 1.5rem; font-weight: 800; color: #0f172a; margin: 0; line-height: 1.2;">
                            Halo, <?= htmlspecialchars($user['name']) ?>!
                        </h1>
                        <span class="badge badge-available" style="font-size: 0.72rem; padding: 0.25rem 0.6rem;">
                            PASIEN TERDAFTAR
                        </span>
                    </div>
                    <div style="font-size: 0.88rem; color: #475569; display: flex; flex-wrap: wrap; align-items: center; gap: 0.85rem;">
                        <span>📱 WhatsApp: <strong style="color: #0f172a;"><?= htmlspecialchars($user['phone'] ?? ($patient['phone'] ?? '-')) ?></strong></span>
                        <?php if (!empty($patient['nik'])): ?>
                            <span style="color: #cbd5e1;">•</span>
                            <span>🪪 NIK: <strong style="font-family: monospace; color: #0f172a; background: #ffffff; padding: 0.15rem 0.45rem; border-radius: 4px; border: 1px solid #e2e8f0;"><?= htmlspecialchars($patient['nik']) ?></strong></span>
                        <?php endif; ?>
                        <span style="color: #cbd5e1;">•</span>
                        <span>✉️ Email: <strong style="color: #0f172a;"><?= htmlspecialchars($user['email']) ?></strong></span>
                    </div>
                </div>
            </div>
            <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
                <a href="<?= \App\Config\App::baseUrl('/patient/profile') ?>" class="btn btn-secondary" style="padding: 0.65rem 1.15rem; font-weight: 700; background: #ffffff; border: 1.5px solid #86efac; color: #166534; box-shadow: 0 2px 6px rgba(5,150,105,0.12);">
                    👤 Profil Pasien
                </a>
                <a href="<?= \App\Config\App::baseUrl('/booking') ?>" class="btn btn-primary" style="padding: 0.65rem 1.25rem; font-weight: 700; box-shadow: 0 4px 10px rgba(5,150,105,0.25);">
                    📅 + Pendaftaran Baru
                </a>
                <button type="button" onclick="document.getElementById('waSimulatorToggle')?.click()" class="btn btn-wa" style="padding: 0.65rem 1.15rem; font-weight: 700;">
                    💬 Chatbot WhatsApp
                </button>
            </div>
        </div>
    </div>

    <!-- ======================================================== -->
    <!-- 2. QUICK STATS CARDS                                     -->
    <!-- ======================================================== -->
    <div class="grid-4" style="margin-bottom: 2rem;">
        <!-- Card 1: Fisioterapi -->
        <div class="card" style="padding: 1.15rem 1.25rem; display: flex; align-items: center; gap: 1rem; border-left: 4px solid #0284c7; box-shadow: 0 2px 6px rgba(0,0,0,0.03);">
            <div style="font-size: 2rem; background: #eff6ff; width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; border: 1px solid #bfdbfe; flex-shrink: 0;">🦴</div>
            <div>
                <div style="font-size: 1.5rem; font-weight: 900; color: #0284c7; line-height: 1.1;"><?= count($physioRecords ?? []) ?></div>
                <div style="font-size: 0.8rem; font-weight: 700; color: #64748b; text-transform: uppercase; margin-top: 0.2rem;">Kontrol Fisioterapi</div>
            </div>
        </div>

        <!-- Card 2: Akupunktur -->
        <div class="card" style="padding: 1.15rem 1.25rem; display: flex; align-items: center; gap: 1rem; border-left: 4px solid #059669; box-shadow: 0 2px 6px rgba(0,0,0,0.03);">
            <div style="font-size: 2rem; background: #ecfdf5; width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; border: 1px solid #a7f3d0; flex-shrink: 0;">🩺</div>
            <div>
                <div style="font-size: 1.5rem; font-weight: 900; color: #059669; line-height: 1.1;"><?= count($acupRecords ?? []) ?></div>
                <div style="font-size: 0.8rem; font-weight: 700; color: #64748b; text-transform: uppercase; margin-top: 0.2rem;">Sesi Akupunktur</div>
            </div>
        </div>

        <!-- Card 3: Saldo Deposit -->
        <a href="<?= \App\Config\App::baseUrl('/patient/deposit') ?>" style="text-decoration: none; color: inherit; display: block;">
            <div class="card" style="padding: 1.15rem 1.25rem; display: flex; align-items: center; gap: 1rem; border-left: 4px solid #d97706; box-shadow: 0 2px 6px rgba(0,0,0,0.03); cursor: pointer; transition: transform 0.15s ease, box-shadow 0.15s ease;" onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 6px 14px rgba(217,119,6,0.15)';" onmouseout="this.style.transform='none'; this.style.boxShadow='0 2px 6px rgba(0,0,0,0.03)';">
                <div style="font-size: 2rem; background: #fef3c7; width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; border: 1px solid #fde68a; flex-shrink: 0;">💰</div>
                <div style="flex: 1; min-width: 0;">
                    <div style="font-size: 1.25rem; font-weight: 900; color: #b45309; line-height: 1.1;">Rp <?= number_format((float)($patient['deposit_balance'] ?? 0), 0, ',', '.') ?></div>
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-top: 0.25rem; flex-wrap: wrap; gap: 0.25rem;">
                        <span style="font-size: 0.78rem; font-weight: 700; color: #64748b; text-transform: uppercase;">Saldo Deposit</span>
                        <span style="font-size: 0.72rem; font-weight: 800; color: #b45309; background: #fef3c7; padding: 0.15rem 0.5rem; border-radius: 6px; border: 1px solid #fde68a;">Buka Mutasi &rarr;</span>
                    </div>
                </div>
            </div>
        </a>

        <!-- Card 4: Total Kunjungan -->
        <div class="card" style="padding: 1.15rem 1.25rem; display: flex; align-items: center; gap: 1rem; border-left: 4px solid #6366f1; box-shadow: 0 2px 6px rgba(0,0,0,0.03);">
            <div style="font-size: 2rem; background: #e0e7ff; width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; border: 1px solid #c7d2fe; flex-shrink: 0;">🎟️</div>
            <div>
                <div style="font-size: 1.5rem; font-weight: 900; color: #4338ca; line-height: 1.1;"><?= count($history ?? []) ?></div>
                <div style="font-size: 0.8rem; font-weight: 700; color: #64748b; text-transform: uppercase; margin-top: 0.2rem;">Total Kunjungan</div>
            </div>
        </div>
    </div>

    <!-- ======================================================== -->
    <!-- 3. ACTIVE BOOKING & CHECK-IN QR (IF AVAILABLE)            -->
    <!-- ======================================================== -->
    <?php if ($activeBooking): ?>
        <div class="card" style="margin-bottom: 2rem; border-top: 4px solid #059669; box-shadow: 0 6px 18px rgba(0,0,0,0.06);">
            <div class="card-header" style="background: #f0fdf4; display: flex; justify-content: space-between; align-items: center; padding: 1.15rem 1.5rem;">
                <h3 style="font-size: 1.2rem; font-weight: 800; color: #065f46; display: flex; align-items: center; gap: 0.5rem; margin: 0;">
                    <span>🎟️</span> Tiket Antrean &amp; Jadwal Aktif Anda
                </h3>
                <span class="badge badge-online" style="padding: 0.35rem 0.75rem;">
                    <?= htmlspecialchars(strtoupper(str_replace('_', ' ', $activeBooking['registration_source']))) ?>
                </span>
            </div>
            <div class="card-body" style="padding: 1.5rem;">
                <div class="patient-ticket-grid">
                    <div>
                        <div style="display: flex; align-items: baseline; gap: 1rem; margin-bottom: 1.25rem;">
                            <div style="font-size: 3rem; font-weight: 900; color: #059669; line-height: 1; letter-spacing: -0.02em;">
                                <?= htmlspecialchars($activeBooking['queue_number']) ?>
                            </div>
                            <div>
                                <span style="font-size: 0.78rem; color: #64748b; text-transform: uppercase; font-weight: 700; display: block; margin-bottom: 0.15rem;">Kode Booking Resmi:</span>
                                <div style="font-size: 1.35rem; font-weight: 800; color: #0f172a; font-family: monospace; letter-spacing: 0.05em;"><?= htmlspecialchars($activeBooking['booking_code']) ?></div>
                            </div>
                        </div>

                        <div class="grid-2" style="font-size: 0.95rem; margin-bottom: 1.5rem; background: #f8fafc; padding: 1rem 1.25rem; border-radius: 12px; border: 1px solid #e2e8f0;">
                            <div>
                                <div style="color: #64748b; font-size: 0.8rem; margin-bottom: 0.2rem;">Tanggal Kunjungan:</div>
                                <div style="font-weight: 700; color: #0f172a;">
                                    📅 <?= \App\Services\SingleTherapistSchedulingService::formatIndonesianDate($activeBooking['appointment_date']) ?>
                                </div>
                            </div>
                            <div>
                                <div style="color: #64748b; font-size: 0.8rem; margin-bottom: 0.2rem;">Jam Pelayanan Terjadwal:</div>
                                <div style="font-weight: 800; color: #059669; font-size: 1.1rem;">
                                    ⏰ <?= substr($activeBooking['start_time'], 0, 5) ?> - <?= substr($activeBooking['end_time'], 0, 5) ?> WIB
                                </div>
                            </div>
                            <div style="grid-column: 1 / -1; border-top: 1px dashed #cbd5e1; padding-top: 0.65rem; margin-top: 0.25rem;">
                                <div style="color: #64748b; font-size: 0.8rem; margin-bottom: 0.2rem;">Dokter / Terapis Pelaksana:</div>
                                <div style="font-weight: 700; color: #0f172a; display: flex; align-items: center; gap: 0.4rem;">
                                    🩺 <?= htmlspecialchars($activeBooking['therapist_name']) ?>
                                </div>
                            </div>
                        </div>

                        <div style="display: flex; align-items: center; gap: 1rem; flex-wrap: wrap;">
                            <span class="badge badge-available" style="padding: 0.5rem 1rem; font-size: 0.85rem; font-weight: 800;">
                                Status Antrean: <?= strtoupper($activeBooking['appointment_status']) ?>
                            </span>

                            <form action="<?= \App\Config\App::baseUrl('/booking/cancel') ?>" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan jadwal ini? Slot waktu akan dibuka kembali untuk pasien lain.');" style="display: inline;">
                                <input type="hidden" name="booking_code" value="<?= htmlspecialchars($activeBooking['booking_code']) ?>">
                                <input type="hidden" name="cancellation_reason" value="Dibatalkan oleh pasien melalui dashboard">
                                <button type="submit" class="btn btn-sm btn-danger" style="padding: 0.5rem 0.95rem; font-weight: 600;">
                                    ✕ Batalkan Booking
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- QR Code Card -->
                    <div style="background: #ffffff; border: 2px dashed #94a3b8; border-radius: 16px; padding: 1.25rem; text-align: center; box-shadow: 0 4px 10px rgba(0,0,0,0.03);">
                        <div style="font-size: 0.8rem; font-weight: 800; color: #334155; margin-bottom: 0.65rem; text-transform: uppercase; letter-spacing: 0.04em;">
                            QR Check-in Mandiri
                        </div>
                        <div style="display: flex; justify-content: center; margin-bottom: 0.65rem; background: #ffffff; padding: 0.5rem; border-radius: 10px;">
                            <?= $qrSvg ?>
                        </div>
                        <div style="font-size: 0.78rem; color: #64748b; line-height: 1.4;">
                            Tunjukkan QR ini ke meja resepsionis saat tiba di klinik untuk konfirmasi kehadiran.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- ======================================================== -->
    <!-- 3B. PATIENT PROFILE QUICK OVERVIEW CARD                  -->
    <!-- ======================================================== -->
    <div class="card" style="margin-bottom: 2rem; border-top: 4px solid #059669; box-shadow: 0 4px 14px rgba(0,0,0,0.04);">
        <div style="padding: 1.15rem 1.5rem; background: #f8fafc; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <div style="width: 38px; height: 38px; border-radius: 8px; background: #ecfdf5; color: #059669; font-size: 1.25rem; display: flex; align-items: center; justify-content: center; border: 1px solid #a7f3d0;">
                    🪪
                </div>
                <div>
                    <h3 style="font-size: 1.1rem; font-weight: 800; color: #0f172a; margin: 0;">
                        Profil &amp; Identitas Terdaftar Pasien
                    </h3>
                    <div style="font-size: 0.8rem; color: #64748b; margin-top: 0.15rem;">
                        No. Rekam Medis: <strong style="font-family: monospace; color: #059669;">RM-<?= str_pad((string)($patient['id'] ?? 0), 5, '0', STR_PAD_LEFT) ?></strong> • Terdaftar sejak: <?= !empty($patient['created_at']) ? date('d M Y', strtotime($patient['created_at'])) : date('d M Y') ?>
                    </div>
                </div>
            </div>
            <a href="<?= \App\Config\App::baseUrl('/patient/profile') ?>" class="btn btn-sm btn-primary" style="font-weight: 700; padding: 0.45rem 1rem; box-shadow: 0 2px 6px rgba(5,150,105,0.2);">
                ✏️ Edit &amp; Lengkapi Profil Pasien &rarr;
            </a>
        </div>
        <div style="padding: 1.25rem 1.5rem;">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; font-size: 0.88rem;">
                <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.75rem 0.95rem;">
                    <div style="color: #64748b; font-size: 0.72rem; text-transform: uppercase; font-weight: 700; margin-bottom: 0.2rem;">Nama Lengkap</div>
                    <div style="font-weight: 800; color: #0f172a; font-size: 0.98rem;"><?= htmlspecialchars($patient['name'] ?? ($user['name'] ?? '-')) ?></div>
                </div>
                <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.75rem 0.95rem;">
                    <div style="color: #64748b; font-size: 0.72rem; text-transform: uppercase; font-weight: 700; margin-bottom: 0.2rem;">Nomor WhatsApp / HP</div>
                    <div style="font-weight: 800; color: #059669; font-size: 0.98rem;">📱 <?= htmlspecialchars($patient['phone'] ?? ($user['phone'] ?? '-')) ?></div>
                </div>
                <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.75rem 0.95rem;">
                    <div style="color: #64748b; font-size: 0.72rem; text-transform: uppercase; font-weight: 700; margin-bottom: 0.2rem;">NIK KTP (16 Digit)</div>
                    <div style="font-weight: 800; color: #0f172a; font-family: monospace;">
                        <?= !empty($patient['nik']) ? htmlspecialchars($patient['nik']) : '<span style="color: #94a3b8; font-weight: normal; font-style: italic;">Belum diisi</span>' ?>
                    </div>
                </div>
                <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.75rem 0.95rem;">
                    <div style="color: #64748b; font-size: 0.72rem; text-transform: uppercase; font-weight: 700; margin-bottom: 0.2rem;">Jenis Kelamin</div>
                    <div style="font-weight: 800; color: #0f172a;">
                        <?= ($patient['gender'] ?? 'L') === 'P' ? '👩 Perempuan (P)' : '👨 Laki-laki (L)' ?>
                    </div>
                </div>
                <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.75rem 0.95rem;">
                    <div style="color: #64748b; font-size: 0.72rem; text-transform: uppercase; font-weight: 700; margin-bottom: 0.2rem;">Tanggal Lahir / Usia</div>
                    <div style="font-weight: 800; color: #0f172a;">
                        <?php if (!empty($patient['birth_date'])): ?>
                            🎂 <?= date('d M Y', strtotime($patient['birth_date'])) ?> 
                            <span style="color: #64748b; font-weight: normal; font-size: 0.8rem;">(<?= (new DateTime($patient['birth_date']))->diff(new DateTime())->y ?> th)</span>
                        <?php else: ?>
                            <span style="color: #94a3b8; font-weight: normal; font-style: italic;">Belum diisi</span>
                        <?php endif; ?>
                    </div>
                </div>
                <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.75rem 0.95rem;">
                    <div style="color: #64748b; font-size: 0.72rem; text-transform: uppercase; font-weight: 700; margin-bottom: 0.2rem;">Email Akun Login</div>
                    <div style="font-weight: 700; color: #0f172a; font-size: 0.88rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                        ✉️ <?= htmlspecialchars($user['email']) ?>
                    </div>
                </div>
                <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.75rem 0.95rem; grid-column: 1 / -1;">
                    <div style="color: #64748b; font-size: 0.72rem; text-transform: uppercase; font-weight: 700; margin-bottom: 0.2rem;">Alamat Domisili</div>
                    <div style="color: #334155; font-size: 0.88rem;">
                        🏠 <?= !empty($patient['address']) ? nl2br(htmlspecialchars($patient['address'])) : '<span style="color: #94a3b8; font-style: italic;">Alamat belum dicantumkan</span>' ?>
                    </div>
                </div>
                <?php if (!empty($patient['medical_history'])): ?>
                    <div style="background: #fffbeb; border: 1px solid #fef3c7; border-radius: 8px; padding: 0.75rem 0.95rem; grid-column: 1 / -1;">
                        <div style="color: #b45309; font-size: 0.72rem; text-transform: uppercase; font-weight: 700; margin-bottom: 0.2rem;">⚠️ Catatan Alergi / Riwayat Penyakit Dasar</div>
                        <div style="color: #78350f; font-size: 0.88rem;">
                            <?= nl2br(htmlspecialchars($patient['medical_history'])) ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- ======================================================== -->
    <!-- 4. READ-ONLY MEDICAL RECORD HISTORY (REKAM MEDIS PASIEN)  -->
    <!-- ======================================================== -->
    <div class="card" style="margin-bottom: 2.25rem; border-top: 4px solid #0284c7; box-shadow: 0 6px 18px rgba(0,0,0,0.04);">
        <div class="card-header" style="background: #f8fafc; padding: 1.25rem 1.5rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; border-bottom: 1px solid #e2e8f0;">
            <div>
                <div style="display: flex; align-items: center; gap: 0.65rem; flex-wrap: wrap;">
                    <h2 style="font-size: 1.25rem; font-weight: 800; color: #0f172a; margin: 0; display: flex; align-items: center; gap: 0.5rem;">
                        <span>📋</span> Riwayat Rekam Medis &amp; Terapi Pasien
                    </h2>
                    <span class="badge" style="background: #e2e8f0; color: #475569; font-size: 0.72rem; padding: 0.25rem 0.6rem; border: 1px solid #cbd5e1;">
                        🔒 Akses: Hanya Melihat Saja
                    </span>
                </div>
                <p style="font-size: 0.84rem; color: #64748b; margin: 0.35rem 0 0;">
                    Catatan perkembangan terapi resmi oleh Dokter Spesialis Akupunktur &amp; Fisioterapis Klinik Dr. Lenny Tandya.
                </p>
            </div>

            <!-- Segmented Pill Tabs -->
            <div style="display: flex; gap: 0.35rem; background: #e2e8f0; padding: 0.3rem; border-radius: 10px; border: 1px solid #cbd5e1;">
                <button type="button" 
                        id="tabBtnPatientPhysio" 
                        onclick="switchPatientTab('physio')" 
                        class="btn btn-sm" 
                        style="background: #0284c7; color: #ffffff; font-weight: 700; border-radius: 8px; padding: 0.45rem 0.95rem; box-shadow: 0 2px 4px rgba(2,132,199,0.25); transition: all 0.2s;">
                    🦴 Fisioterapi (<span id="physioTabCount"><?= count($physioRecords ?? []) ?></span>)
                </button>
                <button type="button" 
                        id="tabBtnPatientAcup" 
                        onclick="switchPatientTab('acup')" 
                        class="btn btn-sm" 
                        style="background: transparent; color: #475569; font-weight: 700; border-radius: 8px; padding: 0.45rem 0.95rem; border: none; transition: all 0.2s;">
                    🩺 Akupunktur (<span id="acupTabCount"><?= count($acupRecords ?? []) ?></span>)
                </button>
            </div>
        </div>

        <!-- Filter Toolbar Rekam Medis (Berdasarkan Tanggal & Sesi Kunjungan) -->
        <div style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; padding: 1rem 1.5rem;">
            <div style="display: flex; align-items: flex-end; justify-content: space-between; flex-wrap: wrap; gap: 0.85rem;">
                <div style="display: flex; align-items: flex-end; gap: 0.85rem; flex-wrap: wrap; flex: 1; min-width: 0;">
                    
                    <!-- 1. Dropdown Kunjungan -->
                    <div style="min-width: 250px; flex: 1; max-width: 400px;">
                        <label for="filterVisitSelect" style="display: flex; align-items: center; gap: 0.35rem; font-size: 0.78rem; font-weight: 700; color: #334155; text-transform: uppercase; margin-bottom: 0.3rem;">
                            <span>📅</span> Pilih Sesi / Kunjungan:
                        </label>
                        <select id="filterVisitSelect" class="form-control" style="font-size: 0.88rem; font-weight: 600; padding: 0.45rem 0.75rem; border-radius: 8px; border: 1.5px solid #cbd5e1; background: #ffffff;" onchange="onVisitSelectChange(this.value)">
                            <option value="">-- Semua Kunjungan &amp; Sesi Terapi --</option>
                            <?php foreach (($allVisitDates ?? []) as $vd): ?>
                                <option value="<?= htmlspecialchars($vd['date']) ?>">
                                    <?= htmlspecialchars($vd['label']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- 2. Date Picker Manual -->
                    <div style="min-width: 175px;">
                        <label for="filterClinicalDateInput" style="display: flex; align-items: center; gap: 0.35rem; font-size: 0.78rem; font-weight: 700; color: #334155; text-transform: uppercase; margin-bottom: 0.3rem;">
                            <span>📆</span> Cari Tanggal Spesifik:
                        </label>
                        <input type="date" id="filterClinicalDateInput" class="form-control" style="font-size: 0.88rem; font-weight: 600; padding: 0.45rem 0.75rem; border-radius: 8px; border: 1.5px solid #cbd5e1; background: #ffffff;" onchange="onDateInputChange(this.value)">
                    </div>

                    <!-- 3. Tombol Reset Filter -->
                    <div>
                        <button type="button" class="btn btn-sm btn-secondary" onclick="resetClinicalFilter()" style="font-weight: 700; padding: 0.45rem 0.85rem; border-radius: 8px; display: inline-flex; align-items: center; gap: 0.35rem;">
                            🔄 Reset Filter
                        </button>
                    </div>

                </div>

                <!-- Status Filter Active Badge -->
                <div id="filterStatusBadge" style="display: none; background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 8px; padding: 0.4rem 0.85rem; font-size: 0.82rem; color: #0284c7; font-weight: 700; align-items: center; gap: 0.4rem;">
                    <span>🔍</span> Menampilkan: <span id="filterActiveLabel">-</span>
                </div>
            </div>
        </div>

        <div class="card-body" style="padding: 1.5rem;">

            <!-- ================================================= -->
            <!-- TAB 1: KONTROL PERKEMBANGAN FISIOTERAPI           -->
            <!-- ================================================= -->
            <div id="patientTabContentPhysio">
                <?php if (empty($physioRecords)): ?>
                    <div style="text-align: center; padding: 3.5rem 1rem; color: #64748b; background: #f8fafc; border-radius: 12px; border: 1px dashed #cbd5e1;">
                        <div style="font-size: 2.75rem; margin-bottom: 0.65rem;">🦴</div>
                        <div style="font-weight: 800; font-size: 1.1rem; color: #0f172a;">Belum Ada Catatan Kontrol Fisioterapi</div>
                        <div style="font-size: 0.88rem; margin-top: 0.35rem; max-width: 460px; margin-left: auto; margin-right: auto; line-height: 1.5;">
                            Catatan intervensi fisik, evaluasi lingkup gerak sendi (ROM), dan program latihan mandiri di rumah akan tampil di sini setelah sesi fisioterapi selesai.
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Empty message if filtered date has 0 records on Physio -->
                    <div id="physioFilterEmpty" style="display: none; text-align: center; padding: 3rem 1rem; color: #64748b; background: #f8fafc; border-radius: 12px; border: 1px dashed #cbd5e1; margin-bottom: 1.25rem;">
                        <div style="font-size: 2.5rem; margin-bottom: 0.5rem;">🔍</div>
                        <div style="font-weight: 800; font-size: 1.05rem; color: #0f172a;">Tidak Ada Catatan Fisioterapi Pada Tanggal Ini</div>
                        <div style="font-size: 0.85rem; margin-top: 0.25rem; color: #64748b;">
                            Catatan mungkin tersedia pada tab <strong>Akupunktur</strong> atau silakan klik <button type="button" onclick="resetClinicalFilter()" style="background: none; border: none; color: #0284c7; font-weight: 700; cursor: pointer; text-decoration: underline;">Reset Filter</button> untuk melihat seluruh riwayat.
                        </div>
                    </div>

                    <div style="display: flex; flex-direction: column; gap: 1.5rem;">
                        <?php foreach ($physioRecords as $pr):
                            $statusLbl = $progressLabels[$pr['progress_status']] ?? $pr['progress_status'];
                            $statusBadge = ($pr['progress_status'] === 'membaik_signifikan') 
                                ? 'badge-available' 
                                : (($pr['progress_status'] === 'perlu_evaluasi') ? 'badge-booked' : 'badge-online');
                            $prDate = date('Y-m-d', strtotime($pr['session_date']));
                        ?>
                            <div class="physio-record-item" data-date="<?= $prDate ?>" style="border: 1px solid #cbd5e1; border-radius: 14px; background: #ffffff; box-shadow: 0 2px 8px rgba(15,23,42,0.04); overflow: hidden; border-left: 5px solid #0284c7;">
                                <!-- Session Header Strip -->
                                <div style="background: #f8fafc; padding: 1rem 1.25rem; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.65rem;">
                                    <div style="display: flex; align-items: center; gap: 0.65rem; flex-wrap: wrap;">
                                        <span style="font-weight: 900; color: #ffffff; background: #0284c7; padding: 0.3rem 0.75rem; border-radius: 8px; font-size: 0.92rem; box-shadow: 0 2px 4px rgba(2,132,199,0.25);">
                                            Sesi #<?= (int) $pr['session_number'] ?>
                                        </span>
                                        <span style="font-weight: 700; color: #0f172a; font-size: 0.95rem;">
                                            📅 <?= date('d M Y', strtotime($pr['session_date'])) ?>
                                        </span>
                                        <span style="background: #eff6ff; color: #0369a1; border: 1px solid #bfdbfe; font-weight: 800; font-size: 0.82rem; padding: 0.3rem 0.65rem; border-radius: 8px; display: inline-flex; align-items: center; gap: 0.35rem;">
                                            👨‍⚕️ Fisioterapis: <strong><?= htmlspecialchars($pr['physio_name'] ?? 'Bima Pratama, S.Ft') ?></strong>
                                        </span>
                                        <span class="badge <?= $statusBadge ?>" style="padding: 0.35rem 0.75rem;">
                                            <?= htmlspecialchars($statusLbl) ?>
                                        </span>
                                        <?php if ($pr['pain_score_before'] !== null || $pr['pain_score_after'] !== null): ?>
                                            <span class="badge badge-walkin" style="padding: 0.35rem 0.75rem;">
                                                Skala Nyeri (VAS): <strong><?= $pr['pain_score_before'] ?? '-' ?> &rarr; <?= $pr['pain_score_after'] ?? '-' ?></strong> / 10
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (!empty($pr['next_control_date'])): ?>
                                        <div style="font-size: 0.82rem; color: #0369a1; background: #e0f2fe; padding: 0.35rem 0.75rem; border-radius: 8px; border: 1px solid #bae6fd; font-weight: 700;">
                                            🎯 Target Kontrol: <strong><?= date('d M Y', strtotime($pr['next_control_date'])) ?></strong>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <!-- Session Details Body -->
                                <div style="padding: 1.25rem; display: grid; gap: 1rem; color: #1e293b;">
                                    <!-- 1. Tindakan / Latihan Fisio -->
                                    <div>
                                        <div style="font-weight: 700; color: #0284c7; font-size: 0.88rem; margin-bottom: 0.35rem; display: flex; align-items: center; gap: 0.35rem;">
                                            <span>⚡</span> Tindakan &amp; Terapi Fisioterapi di Klinik:
                                        </div>
                                        <div style="background: #f0f9ff; padding: 0.75rem 1rem; border-radius: 8px; border: 1px solid #bae6fd; font-size: 0.92rem; color: #0c4a6e; line-height: 1.5;">
                                            <?= nl2br(htmlspecialchars($pr['therapy_given'])) ?>
                                        </div>
                                    </div>

                                    <!-- 2. Evaluasi ROM & Kekuatan Otot -->
                                    <?php if (!empty($pr['rom_mmt_notes'])): ?>
                                        <div>
                                            <div style="font-weight: 700; color: #475569; font-size: 0.88rem; margin-bottom: 0.35rem; display: flex; align-items: center; gap: 0.35rem;">
                                                <span>📐</span> Evaluasi Lingkup Gerak Sendi (ROM) &amp; Kekuatan Otot:
                                            </div>
                                            <div style="background: #f8fafc; padding: 0.75rem 1rem; border-radius: 8px; border: 1px solid #e2e8f0; font-size: 0.92rem; color: #334155; line-height: 1.5;">
                                                <?= nl2br(htmlspecialchars($pr['rom_mmt_notes'])) ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>

                                    <!-- 3. Catatan Perkembangan Pasien -->
                                    <div>
                                        <div style="font-weight: 700; color: #059669; font-size: 0.88rem; margin-bottom: 0.35rem; display: flex; align-items: center; gap: 0.35rem;">
                                            <span>📈</span> Catatan Perkembangan Pasien:
                                        </div>
                                        <div style="background: #f0fdf4; padding: 0.75rem 1rem; border-radius: 8px; border: 1px solid #bbf7d0; font-size: 0.92rem; color: #166534; line-height: 1.5;">
                                            <?= nl2br(htmlspecialchars($pr['progress_notes'])) ?>
                                        </div>
                                    </div>

                                    <!-- 4. Home Exercise Program -->
                                    <?php if (!empty($pr['home_exercise_program'])): ?>
                                        <div>
                                            <div style="font-weight: 700; color: #b45309; font-size: 0.88rem; margin-bottom: 0.35rem; display: flex; align-items: center; gap: 0.35rem;">
                                                <span>🏃</span> Program Latihan Mandiri di Rumah (Home Exercise):
                                            </div>
                                            <div style="background: #fffbeb; padding: 0.85rem 1rem; border-radius: 8px; border: 1px solid #fde68a; font-size: 0.92rem; color: #92400e; line-height: 1.5;">
                                                <div style="margin-bottom: 0.45rem; font-weight: 600;">
                                                    <?= nl2br(htmlspecialchars($pr['home_exercise_program'])) ?>
                                                </div>
                                                <div style="font-size: 0.78rem; color: #b45309; opacity: 0.9; font-style: italic;">
                                                    💡 Lakukan latihan ini secara teratur di rumah sesuai anjuran fisioterapis untuk mempercepat proses pemulihan sendi dan otot Anda.
                                                </div>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- ================================================= -->
            <!-- TAB 2: TINDAKAN AKUPUNKTUR MEDIK                   -->
            <!-- ================================================= -->
            <div id="patientTabContentAcup" style="display: none;">
                <?php if (empty($acupRecords)): ?>
                    <div style="text-align: center; padding: 3.5rem 1rem; color: #64748b; background: #f8fafc; border-radius: 12px; border: 1px dashed #cbd5e1;">
                        <div style="font-size: 2.75rem; margin-bottom: 0.65rem;">🩺</div>
                        <div style="font-weight: 800; font-size: 1.1rem; color: #0f172a;">Belum Ada Catatan Tindakan Akupunktur</div>
                        <div style="font-size: 0.88rem; margin-top: 0.35rem; max-width: 460px; margin-left: auto; margin-right: auto; line-height: 1.5;">
                            Riwayat tindakan jarum akupunktur medis, diagnosa TCM, stimulasi elektroakupunktur, dan anjuran dokter akan tercatat secara otomatis di sini.
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Empty message if filtered date has 0 records on Acup -->
                    <div id="acupFilterEmpty" style="display: none; text-align: center; padding: 3rem 1rem; color: #64748b; background: #f8fafc; border-radius: 12px; border: 1px dashed #cbd5e1; margin-bottom: 1.25rem;">
                        <div style="font-size: 2.5rem; margin-bottom: 0.5rem;">🔍</div>
                        <div style="font-weight: 800; font-size: 1.05rem; color: #0f172a;">Tidak Ada Catatan Akupunktur Pada Tanggal Ini</div>
                        <div style="font-size: 0.85rem; margin-top: 0.25rem; color: #64748b;">
                            Catatan mungkin tersedia pada tab <strong>Fisioterapi</strong> atau silakan klik <button type="button" onclick="resetClinicalFilter()" style="background: none; border: none; color: #059669; font-weight: 700; cursor: pointer; text-decoration: underline;">Reset Filter</button> untuk melihat seluruh riwayat.
                        </div>
                    </div>

                    <div style="display: flex; flex-direction: column; gap: 1.5rem;">
                        <?php foreach ($acupRecords as $ar): 
                            $arDate = date('Y-m-d', strtotime($ar['visit_date']));
                        ?>
                            <div class="acup-record-item" data-date="<?= $arDate ?>" style="border: 1px solid #cbd5e1; border-radius: 14px; background: #ffffff; box-shadow: 0 2px 8px rgba(15,23,42,0.04); overflow: hidden; border-left: 5px solid #059669;">
                                <!-- Acupuncture Header Strip -->
                                <div style="background: #f8fafc; padding: 1rem 1.25rem; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.65rem;">
                                    <div style="display: flex; align-items: center; gap: 0.65rem; flex-wrap: wrap;">
                                        <span style="font-weight: 900; color: #ffffff; background: #059669; padding: 0.3rem 0.75rem; border-radius: 8px; font-size: 0.92rem; box-shadow: 0 2px 4px rgba(5,150,105,0.25);">
                                            Kunjungan Akupunktur
                                        </span>
                                        <span style="font-weight: 700; color: #0f172a; font-size: 0.95rem;">
                                            📅 <?= date('d M Y', strtotime($ar['visit_date'])) ?>
                                        </span>
                                        <span style="background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; font-weight: 800; font-size: 0.82rem; padding: 0.3rem 0.65rem; border-radius: 8px; display: inline-flex; align-items: center; gap: 0.35rem;">
                                            🩺 Dokter: <strong><?= htmlspecialchars($ar['doctor_name'] ?? 'dr. Lenny Tandya, Sp.Ak') ?></strong>
                                        </span>
                                        <span class="badge" style="background: #f1f5f9; color: #334155; font-size: 0.78rem; border: 1px solid #e2e8f0;">
                                            ⏱️ <?= (int)$ar['session_duration_minutes'] ?> Menit
                                        </span>
                                        <?php if ((int)$ar['needs_physiotherapy'] === 1): ?>
                                            <span class="badge badge-walkin" style="padding: 0.35rem 0.75rem;">
                                                🦴 Dirujuk ke Fisioterapi
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <!-- Acupuncture Details Body -->
                                <div style="padding: 1.25rem; display: grid; gap: 1rem; color: #1e293b;">
                                    <!-- Keluhan Utama -->
                                    <div>
                                        <div style="font-weight: 700; color: #475569; font-size: 0.85rem; text-transform: uppercase; margin-bottom: 0.35rem; display: flex; align-items: center; gap: 0.35rem;">
                                            <span>💬</span> Keluhan Utama:
                                        </div>
                                        <div style="font-weight: 700; color: #0f172a; font-size: 0.95rem; background: #f8fafc; padding: 0.75rem 1rem; border-radius: 8px; border: 1px solid #e2e8f0; line-height: 1.4;">
                                            <?= nl2br(htmlspecialchars($ar['chief_complaint'])) ?>
                                        </div>
                                    </div>

                                    <!-- Diagnosa TCM -->
                                    <?php if (!empty($ar['tcm_diagnosis'])): ?>
                                        <div>
                                            <div style="font-weight: 700; color: #6b21a8; font-size: 0.85rem; text-transform: uppercase; margin-bottom: 0.35rem; display: flex; align-items: center; gap: 0.35rem;">
                                                <span>🔬</span> Diagnosa Medis &amp; Sindrom TCM:
                                            </div>
                                            <div style="background: #faf5ff; padding: 0.75rem 1rem; border-radius: 8px; border: 1px solid #e9d5ff; font-size: 0.92rem; color: #581c87; line-height: 1.4;">
                                                <?= nl2br(htmlspecialchars($ar['tcm_diagnosis'])) ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>

                                    <!-- Titik & Tindakan Jarum -->
                                    <div>
                                        <div style="font-weight: 700; color: #059669; font-size: 0.88rem; margin-bottom: 0.35rem; display: flex; align-items: center; gap: 0.35rem;">
                                            <span>📍</span> Titik Akupunktur &amp; Tindakan Dokter:
                                        </div>
                                        <div style="background: #f0fdf4; padding: 0.75rem 1rem; border-radius: 8px; border: 1px solid #bbf7d0; font-size: 0.92rem; color: #166534; line-height: 1.5;">
                                            <div style="margin-bottom: 0.4rem;">
                                                <strong style="color: #065f46;">Titik Meridian:</strong>
                                                <span style="font-family: monospace; font-weight: 800; background: #ffffff; padding: 0.2rem 0.55rem; border-radius: 6px; border: 1px solid #a7f3d0; margin-left: 0.35rem; color: #047857;">
                                                    <?= htmlspecialchars($ar['acupuncture_points']) ?>
                                                </span>
                                            </div>
                                            <?php if (!empty($ar['actions_performed'])): ?>
                                                <div>
                                                    <strong style="color: #065f46;">Tindakan Jarum &amp; Stimulasi:</strong>
                                                    <div style="margin-top: 0.2rem; color: #14532d;">
                                                        <?= nl2br(htmlspecialchars($ar['actions_performed'])) ?>
                                                    </div>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <!-- Modalitas -->
                                    <?php if (!empty($ar['modalities'])): ?>
                                        <div>
                                            <div style="font-weight: 700; color: #475569; font-size: 0.88rem; margin-bottom: 0.35rem; display: flex; align-items: center; gap: 0.35rem;">
                                                <span>✨</span> Modalitas Terapi Pendukung:
                                            </div>
                                            <div style="background: #f8fafc; padding: 0.65rem 1rem; border-radius: 8px; border: 1px solid #e2e8f0; font-size: 0.92rem; color: #334155;">
                                                <?= htmlspecialchars($ar['modalities']) ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>

                                    <!-- Respon Pasien -->
                                    <?php if (!empty($ar['patient_response'])): ?>
                                        <div>
                                            <div style="font-weight: 700; color: #475569; font-size: 0.85rem; text-transform: uppercase; margin-bottom: 0.35rem; display: flex; align-items: center; gap: 0.35rem;">
                                                <span>👤</span> Respon &amp; Sensasi Pasien Setelah Terapi:
                                            </div>
                                            <div style="background: #f8fafc; padding: 0.65rem 1rem; border-radius: 8px; border: 1px solid #e2e8f0; font-size: 0.92rem; color: #334155; line-height: 1.4;">
                                                <?= nl2br(htmlspecialchars($ar['patient_response'])) ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>

                                    <!-- Rencana Tindak Lanjut -->
                                    <?php if (!empty($ar['follow_up_plan'])): ?>
                                        <div>
                                            <div style="font-weight: 700; color: #0284c7; font-size: 0.88rem; margin-bottom: 0.35rem; display: flex; align-items: center; gap: 0.35rem;">
                                                <span>📋</span> Anjuran Dokter &amp; Rencana Tindak Lanjut:
                                            </div>
                                            <div style="background: #eff6ff; padding: 0.75rem 1rem; border-radius: 8px; border: 1px solid #bfdbfe; font-size: 0.92rem; color: #1e40af; line-height: 1.5;">
                                                <?= nl2br(htmlspecialchars($ar['follow_up_plan'])) ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

        </div>
    </div>

    <!-- ======================================================== -->
    <!-- 5. VISIT & APPOINTMENT HISTORY (TABLE)                   -->
    <!-- ======================================================== -->
    <div class="card" style="box-shadow: 0 4px 16px rgba(0,0,0,0.04); overflow: hidden; border: 1px solid #cbd5e1;">
        <div class="card-header" style="background: #f8fafc; padding: 1.25rem 1.5rem; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #e2e8f0; flex-wrap: wrap; gap: 1rem;">
            <div style="display: flex; align-items: center; gap: 0.65rem;">
                <h3 style="font-size: 1.2rem; font-weight: 800; color: #0f172a; margin: 0; display: flex; align-items: center; gap: 0.5rem;">
                    <span>🎟️</span> Riwayat Kunjungan &amp; Tiket Antrean
                </h3>
                <span class="badge" style="background: #e2e8f0; color: #334155; font-size: 0.75rem; padding: 0.25rem 0.65rem;">
                    <span id="visitTableCount"><?= count($history ?? []) ?></span> Total Riwayat
                </span>
            </div>
            <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                <div style="display: flex; align-items: center; gap: 0.35rem;">
                    <label for="filterVisitTableDate" style="font-size: 0.78rem; font-weight: 700; color: #475569; margin: 0; white-space: nowrap;">📅 Filter Tanggal:</label>
                    <input type="date" id="filterVisitTableDate" class="form-control" style="font-size: 0.82rem; padding: 0.35rem 0.65rem; border-radius: 6px; width: 160px; background: #ffffff;" onchange="filterVisitTable(this.value)">
                </div>
                <button type="button" class="btn btn-xs btn-secondary" onclick="resetVisitTable()" style="padding: 0.4rem 0.65rem; font-weight: 700;">
                    Reset
                </button>
                <a href="<?= \App\Config\App::baseUrl('/booking') ?>" class="btn btn-sm btn-primary" style="font-weight: 700;">
                    + Daftar Antrean Baru
                </a>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table" style="margin: 0;">
                <thead>
                    <tr>
                        <th style="min-width: 170px;">Tanggal &amp; Jam</th>
                        <th style="min-width: 140px;">Kode Booking</th>
                        <th style="min-width: 120px; text-align: center;">No. Antrean</th>
                        <th style="min-width: 130px;">Kanal Pendaftaran</th>
                        <th style="min-width: 150px;">Status Kunjungan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($history)): ?>
                        <tr>
                            <td colspan="5" style="text-align: center; padding: 3.5rem 1rem; color: #64748b; background: #ffffff;">
                                <div style="font-size: 2.5rem; margin-bottom: 0.5rem;">📅</div>
                                <div style="font-weight: 700; color: #0f172a; font-size: 1rem;">Belum Ada Riwayat Kunjungan</div>
                                <div style="font-size: 0.85rem; margin-top: 0.25rem;">
                                    Silakan lakukan pendaftaran untuk menjadwalkan konsultasi akupunktur atau fisioterapi Anda.
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <tr id="visitTableFilteredEmpty" style="display: none;">
                            <td colspan="5" style="text-align: center; padding: 3rem 1rem; color: #64748b; background: #ffffff;">
                                <div style="font-size: 2.25rem; margin-bottom: 0.4rem;">🔍</div>
                                <div style="font-weight: 700; color: #0f172a; font-size: 0.95rem;">Tidak Ditemukan Kunjungan Pada Tanggal Terpilih</div>
                                <div style="font-size: 0.82rem; margin-top: 0.25rem; color: #64748b;">
                                    Klik <button type="button" onclick="resetVisitTable()" style="background: none; border: none; color: #059669; font-weight: 700; cursor: pointer; text-decoration: underline;">Reset</button> untuk menampilkan seluruh riwayat kunjungan.
                                </div>
                            </td>
                        </tr>
                        <?php foreach ($history as $h): 
                            $hDate = date('Y-m-d', strtotime($h['appointment_date']));
                        ?>
                            <tr class="visit-table-row" data-date="<?= $hDate ?>">
                                <td>
                                    <div style="font-weight: 800; color: #0f172a; font-size: 0.95rem; display: flex; align-items: center; gap: 0.35rem;">
                                        <span>📅</span> <?= date('d M Y', strtotime($h['appointment_date'])) ?>
                                    </div>
                                    <div style="font-size: 0.82rem; color: #059669; font-weight: 700; margin-top: 0.2rem; display: flex; align-items: center; gap: 0.3rem;">
                                        <span>⏰</span> <?= substr($h['start_time'], 0, 5) ?> - <?= substr($h['end_time'], 0, 5) ?> WIB
                                    </div>
                                </td>
                                <td>
                                    <span style="font-family: monospace; font-weight: 800; color: #0f172a; background: #f1f5f9; padding: 0.35rem 0.65rem; border-radius: 6px; border: 1px solid #cbd5e1; font-size: 0.9rem; letter-spacing: 0.05em;">
                                        <?= htmlspecialchars($h['booking_code']) ?>
                                    </span>
                                </td>
                                <td style="text-align: center;">
                                    <span style="color: #047857; font-size: 1.15rem; font-weight: 900; background: #ecfdf5; padding: 0.35rem 0.85rem; border-radius: 8px; border: 1px solid #a7f3d0; display: inline-block;">
                                        <?= htmlspecialchars($h['queue_number'] ?? '-') ?>
                                    </span>
                                </td>
                                <td>
                                    <?php 
                                        $source = $h['registration_source'] ?? 'website';
                                        $sourceBadge = 'badge-online';
                                        $sourceIcon = '🌐';
                                        if ($source === 'whatsapp') {
                                            $sourceBadge = 'badge-available';
                                            $sourceIcon = '📱';
                                        } elseif ($source === 'walk_in') {
                                            $sourceBadge = 'badge-walkin';
                                            $sourceIcon = '🚶';
                                        }
                                    ?>
                                    <span class="badge <?= $sourceBadge ?>" style="padding: 0.35rem 0.7rem; font-weight: 700;">
                                        <?= $sourceIcon ?> <?= strtoupper(str_replace('_', ' ', $source)) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php
                                        $s = $h['appointment_status'];
                                        if ($s === 'completed'):
                                    ?>
                                        <span class="badge badge-available" style="padding: 0.4rem 0.85rem; font-weight: 800;">
                                            ✅ SELESAI
                                        </span>
                                    <?php elseif ($s === 'cancelled'): ?>
                                        <span class="badge badge-booked" style="padding: 0.4rem 0.85rem; font-weight: 800;">
                                            ❌ DIBATALKAN
                                        </span>
                                    <?php elseif ($s === 'in_progress'): ?>
                                        <span class="badge badge-online" style="padding: 0.4rem 0.85rem; font-weight: 800;">
                                            🔵 SEDANG TINDAKAN
                                        </span>
                                    <?php elseif ($s === 'called'): ?>
                                        <span class="badge badge-walkin" style="padding: 0.4rem 0.85rem; font-weight: 800;">
                                            📢 DIPANGGIL
                                        </span>
                                    <?php elseif ($s === 'waiting' || $s === 'checked_in'): ?>
                                        <span class="badge badge-walkin" style="padding: 0.4rem 0.85rem; font-weight: 800;">
                                            ⏳ MENUNGGU
                                        </span>
                                    <?php else: ?>
                                        <span class="badge badge-break" style="padding: 0.4rem 0.85rem; font-weight: 800;">
                                            🟢 <?= strtoupper($s) ?>
                                        </span>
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

<!-- Interactive Tab Switch & Clinical Filtering Scripts -->
<script>
// ============================================
// 1. Interactive Tab Switch Script
// ============================================
function switchPatientTab(tab) {
    const btnPhysio = document.getElementById('tabBtnPatientPhysio');
    const btnAcup = document.getElementById('tabBtnPatientAcup');
    const contentPhysio = document.getElementById('patientTabContentPhysio');
    const contentAcup = document.getElementById('patientTabContentAcup');

    if (!btnPhysio || !btnAcup || !contentPhysio || !contentAcup) return;

    if (tab === 'physio') {
        contentPhysio.style.display = 'block';
        contentAcup.style.display = 'none';
        
        btnPhysio.style.background = '#0284c7';
        btnPhysio.style.color = '#ffffff';
        btnPhysio.style.boxShadow = '0 2px 4px rgba(2,132,199,0.25)';
        
        btnAcup.style.background = 'transparent';
        btnAcup.style.color = '#475569';
        btnAcup.style.boxShadow = 'none';
    } else {
        contentPhysio.style.display = 'none';
        contentAcup.style.display = 'block';
        
        btnAcup.style.background = '#059669';
        btnAcup.style.color = '#ffffff';
        btnAcup.style.boxShadow = '0 2px 4px rgba(5,150,105,0.25)';
        
        btnPhysio.style.background = 'transparent';
        btnPhysio.style.color = '#475569';
        btnPhysio.style.boxShadow = 'none';
    }
}

// ============================================
// 2. Interactive Clinical Records Filter (Date & Visit)
// ============================================
function applyClinicalFilter(dateStr) {
    const physioItems = document.querySelectorAll('.physio-record-item');
    const acupItems = document.querySelectorAll('.acup-record-item');

    let visiblePhysio = 0;
    physioItems.forEach(el => {
        const itemDate = el.getAttribute('data-date');
        if (!dateStr || itemDate === dateStr) {
            el.style.display = 'block';
            visiblePhysio++;
        } else {
            el.style.display = 'none';
        }
    });

    let visibleAcup = 0;
    acupItems.forEach(el => {
        const itemDate = el.getAttribute('data-date');
        if (!dateStr || itemDate === dateStr) {
            el.style.display = 'block';
            visibleAcup++;
        } else {
            el.style.display = 'none';
        }
    });

    // Update Tab count badges
    const badgePhysio = document.getElementById('physioTabCount');
    const badgeAcup = document.getElementById('acupTabCount');
    if (badgePhysio) badgePhysio.innerText = visiblePhysio;
    if (badgeAcup) badgeAcup.innerText = visibleAcup;

    // Show/hide empty state banners for filtered results
    const emptyPhysio = document.getElementById('physioFilterEmpty');
    const emptyAcup = document.getElementById('acupFilterEmpty');
    if (emptyPhysio) {
        emptyPhysio.style.display = (visiblePhysio === 0 && physioItems.length > 0) ? 'block' : 'none';
    }
    if (emptyAcup) {
        emptyAcup.style.display = (visibleAcup === 0 && acupItems.length > 0) ? 'block' : 'none';
    }

    // Update filter status badge
    const badge = document.getElementById('filterStatusBadge');
    const lbl = document.getElementById('filterActiveLabel');
    if (dateStr) {
        if (badge && lbl) {
            const parts = dateStr.split('-');
            const dObj = new Date(parts[0], parts[1] - 1, parts[2]);
            const formatted = dObj.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
            lbl.innerText = formatted;
            badge.style.display = 'inline-flex';
        }
    } else {
        if (badge) badge.style.display = 'none';
    }

    // Auto-switch tab if currently active tab has 0 but other has results
    const physioContent = document.getElementById('patientTabContentPhysio');
    const acupContent = document.getElementById('patientTabContentAcup');
    if (dateStr) {
        if (physioContent && physioContent.style.display !== 'none' && visiblePhysio === 0 && visibleAcup > 0) {
            switchPatientTab('acup');
        } else if (acupContent && acupContent.style.display !== 'none' && visibleAcup === 0 && visiblePhysio > 0) {
            switchPatientTab('physio');
        }
    }
}

function onVisitSelectChange(val) {
    const dateInput = document.getElementById('filterClinicalDateInput');
    if (dateInput) dateInput.value = val;
    applyClinicalFilter(val);
}

function onDateInputChange(val) {
    const select = document.getElementById('filterVisitSelect');
    if (select) select.value = val;
    applyClinicalFilter(val);
}

function resetClinicalFilter() {
    const select = document.getElementById('filterVisitSelect');
    const dateInput = document.getElementById('filterClinicalDateInput');
    if (select) select.value = '';
    if (dateInput) dateInput.value = '';
    applyClinicalFilter('');
}

// ============================================
// 3. Interactive Visit Table Filter (Date)
// ============================================
function filterVisitTable(dateStr) {
    const rows = document.querySelectorAll('.visit-table-row');
    const emptyRow = document.getElementById('visitTableFilteredEmpty');
    const countBadge = document.getElementById('visitTableCount');
    let visibleCount = 0;

    rows.forEach(r => {
        const rowDate = r.getAttribute('data-date');
        if (!dateStr || rowDate === dateStr) {
            r.style.display = '';
            visibleCount++;
        } else {
            r.style.display = 'none';
        }
    });

    if (countBadge) countBadge.innerText = visibleCount;
    if (emptyRow) {
        emptyRow.style.display = (visibleCount === 0 && rows.length > 0) ? '' : 'none';
    }
}

function resetVisitTable() {
    const input = document.getElementById('filterVisitTableDate');
    if (input) input.value = '';
    filterVisitTable('');
}
</script>
