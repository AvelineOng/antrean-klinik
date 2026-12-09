<div class="container" style="padding-top: 1.5rem;">

    <!-- Hero Section -->
    <div class="card" style="margin-bottom: 2.5rem; background: linear-gradient(135deg, #ffffff 0%, #f0fdf4 100%); border-left: 6px solid #059669; padding: clamp(1.25rem, 4vw, 2.5rem);">
        <div style="display: flex; gap: clamp(1.5rem, 3vw, 2.5rem); align-items: center; flex-wrap: wrap;">
            <div style="flex: 1 1 280px; min-width: 0;">
                <div style="display: inline-flex; align-items: center; gap: 0.5rem; background: #dcfce7; color: #166534; padding: 0.35rem 0.85rem; border-radius: 9999px; font-size: 0.825rem; font-weight: 700; margin-bottom: 1rem;">
                    <span>✓</span> Praktik Akupunktur Medik & Pengobatan Komplementer
                </div>
                <h1 style="font-size: clamp(1.65rem, 4.5vw, 2.5rem); font-weight: 900; color: #0f172a; line-height: 1.25; margin-bottom: 1rem;">
                    Solusi Terapi Tusuk Jarum Modern yang Higienis, Terpercaya & Nyaman
                </h1>
                <p style="font-size: clamp(0.95rem, 2vw, 1.1rem); color: #475569; line-height: 1.6; margin-bottom: 1.75rem;">
                    Ditangani langsung oleh <strong><?= htmlspecialchars($therapist['name'] ?? 'dr. Lenny Tandya, Sp.Ak') ?></strong> dengan prinsip <em>Single Therapist Scheduling</em>: satu pasien dilayani secara privat dalam satu slot waktu eksklusif.
                </p>

                <!-- Dual Channel CTA Buttons -->
                <div style="display: flex; gap: 0.85rem; flex-wrap: wrap;">
                    <a href="<?= \App\Config\App::baseUrl('/booking') ?>" class="btn btn-primary" style="font-size: 1rem; padding: 0.85rem 1.5rem; flex: 1 1 240px;">
                        📅 Daftar Antrean Online (Website)
                    </a>
                    <button type="button" onclick="document.getElementById('waSimulatorToggle').click()" class="btn btn-wa" style="font-size: 1rem; padding: 0.85rem 1.5rem; flex: 1 1 240px;">
                        💬 Daftar via WhatsApp Bot
                    </button>
                </div>
            </div>

            <!-- Clinic Card Visual with Existing Clinic Logo -->
            <div style="width: 100%; max-width: 320px; margin: 0 auto; background: white; border: 1px solid #cbd5e1; border-radius: 20px; padding: 1.75rem; text-align: center; box-shadow: 0 10px 25px rgba(0,0,0,0.06);">
                <div style="width: 110px; height: 110px; border-radius: 50%; background: #ffffff; margin: 0 auto 1rem; overflow: hidden; border: 3px solid #059669; box-shadow: 0 4px 12px rgba(5,150,105,0.25); display: flex; align-items: center; justify-content: center;">
                    <img src="<?= \App\Config\App::asset('/images/logo.jpg') ?>" alt="Logo Klinik Dr. Lenny Tandya" style="width: 100%; height: 100%; object-fit: cover;">
                </div>
                <h3 style="font-size: 1.25rem; font-weight: 800; color: #0f172a; margin-bottom: 0.25rem;"><?= htmlspecialchars($therapist['name']) ?></h3>
                <div style="font-size: 0.825rem; color: #059669; font-weight: 700; margin-bottom: 0.75rem;"><?= htmlspecialchars($therapist['title']) ?></div>
                <div style="font-size: 0.8rem; color: #64748b; line-height: 1.4; border-top: 1px solid #e2e8f0; padding-top: 0.75rem; margin-bottom: 0.75rem;">
                    <?= htmlspecialchars($therapist['bio']) ?>
                </div>
                <a href="https://share.google/4oamPpCvvjChUsNUH" target="_blank" style="display: inline-flex; align-items: center; gap: 0.35rem; font-size: 0.78rem; color: #0284c7; font-weight: 700; text-decoration: none;">
                    📍 Buka Lokasi di Google Maps ↗
                </a>
            </div>
        </div>
    </div>

    <!-- Registration Process Steps -->
    <div style="margin-bottom: 3rem;">
        <div style="text-align: center; margin-bottom: 2rem;">
            <h2 style="font-size: 1.75rem; font-weight: 800; color: #0f172a;">Cara Mudah Mendaftar Antrean</h2>
            <p style="color: #64748b; font-size: 1rem;">Dua saluran pendaftaran terintegrasi dalam satu sistem jadwal anti double-booking</p>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1.5rem;">
            <div class="card" style="padding: 1.5rem; text-align: center;">
                <div style="width: 48px; height: 48px; border-radius: 50%; background: #dcfce7; color: #059669; font-weight: 800; font-size: 1.25rem; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem;">1</div>
                <h4 style="font-weight: 700; margin-bottom: 0.5rem;">Pilih Kanal</h4>
                <p style="font-size: 0.85rem; color: #64748b;">Daftar langsung melalui form di website atau chat dengan bot WhatsApp resmi kami.</p>
            </div>
            <div class="card" style="padding: 1.5rem; text-align: center;">
                <div style="width: 48px; height: 48px; border-radius: 50%; background: #dcfce7; color: #059669; font-weight: 800; font-size: 1.25rem; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem;">2</div>
                <h4 style="font-weight: 700; margin-bottom: 0.5rem;">Pilih Slot Waktu</h4>
                <p style="font-size: 0.85rem; color: #64748b;">Pilih tanggal dan slot jam terapi yang masih tersedia sesuai jadwal terapis.</p>
            </div>
            <div class="card" style="padding: 1.5rem; text-align: center;">
                <div style="width: 48px; height: 48px; border-radius: 50%; background: #dcfce7; color: #059669; font-weight: 800; font-size: 1.25rem; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem;">3</div>
                <h4 style="font-weight: 700; margin-bottom: 0.5rem;">Dapatkan Tiket & QR</h4>
                <p style="font-size: 0.85rem; color: #64748b;">Kode booking dan QR check-in dikirimkan langsung ke WhatsApp Anda.</p>
            </div>
            <div class="card" style="padding: 1.5rem; text-align: center;">
                <div style="width: 48px; height: 48px; border-radius: 50%; background: #dcfce7; color: #059669; font-weight: 800; font-size: 1.25rem; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem;">4</div>
                <h4 style="font-weight: 700; margin-bottom: 0.5rem;">Check-in & Terapi</h4>
                <p style="font-size: 0.85rem; color: #64748b;">Hadir 10 menit lebih awal, scan QR code kepada petugas, dan mulai terapi.</p>
            </div>
        </div>
    </div>

    <!-- Clinical Services -->
    <div style="margin-bottom: 3rem;">
        <div style="text-align: center; margin-bottom: 2rem;">
            <h2 style="font-size: 1.75rem; font-weight: 800; color: #0f172a;">Layanan Terapi Akupunktur Spesialis</h2>
            <p style="color: #64748b; font-size: 1rem;">Terapi komprehensif menggunakan jarum filiform steril sekali pakai</p>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1.5rem;">
            <?php foreach ($services as $srv): ?>
                <div class="card" style="border-top: 4px solid #059669;">
                    <div class="card-body">
                        <div style="font-weight: 800; font-size: 1.15rem; color: #0f172a; margin-bottom: 0.5rem;">
                            <?= htmlspecialchars($srv['service_name']) ?>
                        </div>
                        <p style="font-size: 0.9rem; color: #475569; line-height: 1.5; margin-bottom: 1.25rem;">
                            <?= htmlspecialchars($srv['description']) ?>
                        </p>
                        <div style="display: flex; align-items: center; border-top: 1px solid #e2e8f0; padding-top: 0.75rem;">
                            <span style="font-size: 0.825rem; color: #64748b;">⏱️ Durasi: <?= $srv['duration_minutes'] ?> Menit</span>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Patient Testimonials Section -->
    <?php
        $testimonials = [
            [
                'initials' => 'RS',
                'name' => 'Ratna Sari',
                'category' => 'Nyeri Pinggang & Saraf Kejepit',
                'quote' => 'Setelah 4 sesi terapi akupunktur bersama dr. Lenny dan dipantau progresnya rutin oleh fisioterapis, nyeri pinggang yang menjalar ke kaki berkurang drastis. Antreannya juga sangat tertib karena sistem 1 pasien per jam.',
                'bg' => '#dcfce7',
                'color' => '#065f46',
            ],
            [
                'initials' => 'HW',
                'name' => 'Hendra Wijaya',
                'category' => 'Insomnia & Relaksasi Saraf',
                'quote' => 'Daftar antrean lewat chatbot WhatsApp praktis sekali, tidak perlu menunggu lama di ruang tunggu. Penjelasan dokternya detail dan setelah beberapa kali sesi kualitas tidur saya jauh lebih nyenyak.',
                'bg' => '#e0f2fe',
                'color' => '#075985',
            ],
            [
                'initials' => 'MT',
                'name' => 'Melisa Tan',
                'category' => 'Rehabilitasi Bell\'s Palsy',
                'quote' => 'Pelayanan sangat privat, higienis, dan menenangkan. Perkembangan otot wajah saya dicatat dengan jelas di setiap sesi kontrol sehingga terasa sekali kemajuannya dari minggu ke minggu.',
                'bg' => '#fef3c7',
                'color' => '#92400e',
            ],
        ];
    ?>
    <div style="margin-bottom: 3rem;">
        <div style="text-align: center; margin-bottom: 2rem;">
            <span style="display: inline-block; background: #dcfce7; color: #166534; font-size: 0.78rem; font-weight: 800; padding: 0.25rem 0.75rem; border-radius: 999px; margin-bottom: 0.5rem;">
                ★ ULASAN PASIEN
            </span>
            <h2 style="font-size: 1.75rem; font-weight: 800; color: #0f172a;">Testimoni Pasien</h2>
            <p style="color: #64748b; font-size: 1rem;">Pengalaman pasien setelah menjalani terapi akupunktur medik dan pemulihan di klinik kami</p>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1.5rem;">
            <?php foreach ($testimonials as $t): ?>
                <div class="card" style="display: flex; flex-direction: column; justify-content: space-between; border-top: 4px solid #10b981;">
                    <div class="card-body" style="display: flex; flex-direction: column; gap: 0.85rem; height: 100%;">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <span style="color: #f59e0b; font-size: 1rem; letter-spacing: 0.1em;" aria-label="5 bintang">★★★★★</span>
                            <span style="font-size: 0.72rem; font-weight: 700; padding: 0.2rem 0.55rem; border-radius: 999px; background: <?= $t['bg'] ?>; color: <?= $t['color'] ?>;">
                                <?= htmlspecialchars($t['category']) ?>
                            </span>
                        </div>
                        <p style="font-size: 0.9rem; color: #334155; line-height: 1.6; font-style: italic; flex: 1;">
                            "<?= htmlspecialchars($t['quote']) ?>"
                        </p>
                        <div style="display: flex; align-items: center; gap: 0.7rem; border-top: 1px solid #e2e8f0; padding-top: 0.75rem;">
                            <div style="width: 38px; height: 38px; border-radius: 50%; background: <?= $t['bg'] ?>; color: <?= $t['color'] ?>; font-weight: 800; font-size: 0.85rem; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                <?= htmlspecialchars($t['initials']) ?>
                            </div>
                            <div>
                                <div style="font-weight: 800; font-size: 0.92rem; color: #0f172a;"><?= htmlspecialchars($t['name']) ?></div>
                                <div style="font-size: 0.75rem; color: #64748b;">Pasien Terverifikasi</div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

</div>

