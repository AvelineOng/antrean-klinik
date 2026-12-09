<?php
    $activeMode = $creds['mode'] ?? 'simulation';
    $hasFonnteToken = !empty($creds['fonnte_token']);
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost:8000';
    $localWebhookUrl = "{$scheme}://{$host}" . \App\Config\App::baseUrl('/api/whatsapp/webhook');

    // Detect active ngrok tunnel dynamically
    $ngrokPublicUrl = null;
    foreach ([4040, 4041] as $port) {
        $ctx = stream_context_create(['http' => ['timeout' => 0.4]]);
        $tunnelsJson = @file_get_contents("http://127.0.0.1:{$port}/api/tunnels", false, $ctx);
        if ($tunnelsJson) {
            $tunnelData = json_decode($tunnelsJson, true);
            if (!empty($tunnelData['tunnels'][0]['public_url'])) {
                $ngrokPublicUrl = rtrim($tunnelData['tunnels'][0]['public_url'], '/') . '/api/whatsapp/webhook';
                break;
            }
        }
    }
    $effectiveWebhookUrl = $ngrokPublicUrl ?: $localWebhookUrl;
    $isLocalHost = in_array($host, ['localhost', '127.0.0.1', '::1', 'localhost:8000', '127.0.0.1:8000'], true) || str_starts_with($host, 'localhost:') || str_starts_with($host, '127.0.0.1:');
?>
<style>
    .wa-webhook-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; font-family: monospace; font-size: 0.85rem; }
    .wa-settings-grid { display: grid; grid-template-columns: 1fr 380px; gap: 2rem; margin-bottom: 2rem; align-items: start; }
    @media (max-width: 900px) {
        .wa-webhook-grid, .wa-settings-grid { grid-template-columns: 1fr; }
    }
    .wa-input-locked {
        background-color: #f8fafc !important;
        border-color: #e2e8f0 !important;
        color: #64748b !important;
        cursor: not-allowed !important;
    }
    .wa-input-locked:focus {
        box-shadow: none !important;
        border-color: #e2e8f0 !important;
    }
    .wa-input-unlocked {
        background-color: #ffffff !important;
        border-color: #3b82f6 !important;
        color: #0f172a !important;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.12) !important;
        transition: all 0.2s ease-in-out;
    }
</style>

<div class="container" style="max-width: 1100px;">
    
    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
        <div>
            <h1 style="font-size: 1.5rem; font-weight: 800; color: #0f172a;">Integrasi WhatsApp Cloud API & Chatbot (Fonnte / Meta)</h1>
            <p style="color: #64748b; font-size: 0.9rem;">
                Pilih menggunakan <strong>Fonnte</strong> (scan QR WhatsApp Web sekali, praktis) atau <strong>Meta Cloud API Resmi</strong>. Mode simulasi otomatis aktif jika token belum diisi.
            </p>
        </div>
        <div style="display: flex; gap: 0.5rem; align-items: center;">
            <?php if ($activeMode === 'fonnte' && $hasFonnteToken): ?>
                <span class="badge" style="background: #dcfce7; color: #166534; border: 1px solid #86efac; padding: 0.5rem 1rem; font-size: 0.85rem;">
                    🟢 FONNTE GATEWAY: AKTIF (LIVE)
                </span>
            <?php elseif ($activeMode === 'fonnte'): ?>
                <span class="badge" style="background: #fef3c7; color: #92400e; border: 1px solid #fde68a; padding: 0.5rem 1rem; font-size: 0.85rem;">
                    🟡 FONNTE DIPILIH (TOKEN KOSONG ➔ SIMULASI)
                </span>
            <?php elseif ($activeMode === 'live' || $activeMode === 'live_cloud_api'): ?>
                <span class="badge" style="background: #dcfce7; color: #166534; border: 1px solid #86efac; padding: 0.5rem 1rem; font-size: 0.85rem;">
                    🟢 META CLOUD API: LIVE CONNECTED
                </span>
            <?php else: ?>
                <span class="badge" style="background: #fef3c7; color: #92400e; border: 1px solid #fde68a; padding: 0.5rem 1rem; font-size: 0.85rem;">
                    🟡 SIMULATION MODE (DEV / DEMO)
                </span>
            <?php endif; ?>
        </div>
    </div>

    <!-- Webhook Quick Info Banner -->
    <div style="background: #0f172a; color: #f8fafc; border-radius: 12px; padding: 1.25rem 1.5rem; margin-bottom: 2rem; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 0.5rem;">
            <h3 style="font-size: 1.05rem; font-weight: 800; color: #34d399; margin: 0; display: flex; align-items: center; gap: 0.5rem;">
                <span>🔗</span> Alamat Webhook Chatbot (Fonnte &amp; Meta Cloud API)
            </h3>
            <?php if (!$isLocalHost): ?>
                <span class="badge" style="background: #14532d; color: #86efac; border: 1px solid #22c55e; font-size: 0.78rem; padding: 0.35rem 0.65rem;">
                    🟢 DOMAIN LIVE AKTIF (ONLINE)
                </span>
            <?php elseif ($ngrokPublicUrl): ?>
                <span class="badge" style="background: #14532d; color: #86efac; border: 1px solid #22c55e; font-size: 0.78rem; padding: 0.35rem 0.65rem;">
                    🟢 NGROK ONLINE AKTIF (PORT 8000)
                </span>
            <?php else: ?>
                <span class="badge" style="background: #78350f; color: #fde68a; border: 1px solid #f59e0b; font-size: 0.78rem; padding: 0.35rem 0.65rem;">
                    🟡 NGROK BELUM AKTIF (KHUSUS LOCALHOST)
                </span>
            <?php endif; ?>
        </div>

        <p style="font-size: 0.85rem; color: #94a3b8; margin-bottom: 0.75rem;">
            Salin Callback URL di bawah lalu tempelkan ke kolom <strong>Webhook URL</strong> di menu <strong>Device</strong> Dashboard Fonnte:
        </p>

        <div style="background: #1e293b; padding: 0.85rem 1.15rem; border-radius: 8px; border: 1px solid #334155; margin-bottom: 0.75rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem;">
            <div style="min-width: 250px; flex: 1;">
                <span style="color: #94a3b8; display: block; font-size: 0.72rem; text-transform: uppercase; font-weight: 700; margin-bottom: 0.2rem;">
                    <?= !$isLocalHost ? '🟢 Webhook URL Publik (Domain Hosting)' : ($ngrokPublicUrl ? '🟢 Webhook URL Publik Fonnte (Ngrok Aktif)' : 'Webhook URL Lokal') ?>
                </span>
                <span id="webhookUrlText" style="color: #38bdf8; font-weight: 800; font-size: 0.95rem; word-break: break-all; font-family: monospace;">
                    <?= htmlspecialchars($effectiveWebhookUrl) ?>
                </span>
            </div>
            <button type="button" class="btn btn-sm btn-primary" onclick="navigator.clipboard.writeText('<?= htmlspecialchars($effectiveWebhookUrl) ?>'); alert('Webhook URL berhasil disalin: <?= htmlspecialchars($effectiveWebhookUrl) ?>');" style="font-size: 0.82rem; padding: 0.4rem 0.85rem; font-weight: 700; display: inline-flex; align-items: center; gap: 0.35rem;">
                📋 Salin URL Webhook
            </button>
        </div>

        <div style="background: #0c4a6e; border: 1px solid #0284c7; border-radius: 8px; padding: 0.85rem 1rem;">
            <div style="font-weight: 800; color: #7dd3fc; font-size: 0.88rem; margin-bottom: 0.35rem; display: flex; align-items: center; gap: 0.4rem;">
                <span>💡</span> Cara Menggunakan Webhook di Fonnte:
            </div>
            <div style="font-size: 0.82rem; color: #f0f9ff; line-height: 1.55;">
                1. Buka <strong>Dashboard Fonnte &rarr; Device &rarr; klik ikon Edit (pensil)</strong> pada device WhatsApp Anda.<br>
                2. Tempelkan URL di atas ke kolom <strong>Webhook URL</strong>.<br>
                <?php if ($isLocalHost): ?>
                    3. Pastikan port Ngrok selalu mengarah ke port <strong>8000</strong> (perintah: <code>ngrok http 8000</code>).<br>
                <?php else: ?>
                    3. Karena website sudah online di domain publik Anda (<strong><?= htmlspecialchars($host) ?></strong>), Anda <strong>tidak perlu menjalankan Ngrok</strong>. Server Fonnte bisa langsung menghubungi web Anda secara otomatis.<br>
                <?php endif; ?>
                4. Klik <strong>Save</strong> di Fonnte. Chatbot akan langsung membalas WhatsApp secara instan!
            </div>
        </div>
    </div>

    <!-- Main Grid: Settings & Test Send -->
    <div class="wa-settings-grid">
        
        <!-- Left: API Credentials Configuration Form -->
        <div class="card" id="cardWhatsAppSettings">
            <div class="card-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
                <div style="display: flex; align-items: center; gap: 0.5rem;">
                    <h3 style="font-weight: 800; font-size: 1.1rem; margin: 0;">Pengaturan Koneksi WhatsApp</h3>
                    <span id="statusBadgeLock" class="badge" style="background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; font-weight: 700; font-size: 0.78rem;">
                        🔒 Terkunci (Mode Lihat)
                    </span>
                    <span id="statusBadgeEdit" class="badge" style="display: none; background: #fef3c7; color: #92400e; border: 1px solid #fcd34d; font-weight: 700; font-size: 0.78rem;">
                        ✏️ Mode Edit Aktif
                    </span>
                </div>
                <button type="button" id="btnToggleEditHeader" class="btn btn-sm btn-outline-primary" style="font-weight: 700; font-size: 0.82rem; padding: 0.35rem 0.85rem; border-radius: 6px; display: inline-flex; align-items: center; gap: 0.35rem;">
                    <i class="fas fa-edit"></i> <span>Buka Kunci & Edit</span>
                </button>
            </div>
            <form id="formWhatsAppSettings" action="<?= \App\Config\App::baseUrl('/admin/whatsapp-settings/save') ?>" method="POST">
                <div class="card-body">
                    
                    <!-- Alert Notice when Locked -->
                    <div id="noticeLocked" style="background: #f8fafc; border: 1px solid #e2e8f0; border-left: 4px solid #64748b; border-radius: 8px; padding: 0.85rem 1rem; margin-bottom: 1.25rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem;">
                        <div style="font-size: 0.84rem; color: #475569; line-height: 1.4;">
                            <strong style="color: #1e293b;">🔒 Pengaturan Terkunci:</strong> Kolom form diamankan agar token & pengaturan API tidak mudah terubah tanpa sengaja. Klik tombol <strong>Buka Kunci & Edit</strong> untuk mengubah pengaturan.
                        </div>
                        <button type="button" class="btn btn-sm btn-primary btn-unlock-action" style="font-weight: 700; font-size: 0.82rem; padding: 0.4rem 0.9rem; border-radius: 6px; white-space: nowrap;">
                            <i class="fas fa-lock-open me-1"></i> Buka Kunci & Edit
                        </button>
                    </div>

                    <!-- Alert Notice when Unlocked -->
                    <div id="noticeUnlocked" style="display: none; background: #ecfdf5; border: 1px solid #a7f3d0; border-left: 4px solid #10b981; border-radius: 8px; padding: 0.85rem 1rem; margin-bottom: 1.25rem;">
                        <div style="font-size: 0.84rem; color: #065f46; line-height: 1.4;">
                            <strong style="color: #047857;">🟢 Mode Edit Terbuka:</strong> Kolom pengaturan sekarang dapat diubah. Setelah selesai mengubah, tekan tombol <strong>Simpan Pengaturan WhatsApp</strong> di bawah, atau klik <strong>Batal</strong> untuk mengunci kembali.
                        </div>
                    </div>

                    <!-- Identitas Klinik pada Pesan WhatsApp -->
                    <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 1rem 1.25rem; margin-bottom: 1.5rem;">
                        <div style="font-weight: 800; color: #0f172a; font-size: 0.95rem; margin-bottom: 0.75rem; display: flex; align-items: center; gap: 0.4rem;">
                            <span>🏥</span> Identitas Klinik di Chatbot &amp; Notifikasi WhatsApp
                        </div>
                        <div class="grid-2" style="margin-bottom: 0.75rem;">
                            <div class="form-group" style="margin-bottom: 0.5rem;">
                                <label class="form-label">Nama Klinik (Tampil di Chatbot &amp; Konfirmasi) *</label>
                                <input type="text" name="clinic_name" class="form-control wa-setting-input wa-input-locked" readonly value="<?= htmlspecialchars($settings['clinic_name'] ?? 'Klinik Dr. Lenny Tandya') ?>" placeholder="Contoh: Klinik Dr. Lenny Tandya" required>
                                <small style="color: #64748b; font-size: 0.75rem; display: block; margin-top: 0.25rem;">
                                    Mengubah nama pada pesan sambutan <em>"Selamat datang di [Nama Klinik]!"</em> dan tiket antrean.
                                </small>
                            </div>
                            <div class="form-group" style="margin-bottom: 0.5rem;">
                                <label class="form-label">Nomor WhatsApp / Telepon Resmi Klinik *</label>
                                <input type="text" name="clinic_phone" class="form-control wa-setting-input wa-input-locked" readonly value="<?= htmlspecialchars($settings['clinic_phone'] ?? '+62 818-0388-1011') ?>" placeholder="Contoh: +62 818-0388-1011" required>
                                <small style="color: #64748b; font-size: 0.75rem; display: block; margin-top: 0.25rem;">
                                    Nomor WA resmi klinik yang terhubung ke Fonnte &amp; dicantumkan pada E-Nota serta link chat pasien.
                                </small>
                            </div>
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label">Alamat / Info Lokasi Klinik</label>
                            <input type="text" name="clinic_address" class="form-control wa-setting-input wa-input-locked" readonly value="<?= htmlspecialchars($settings['clinic_address'] ?? 'Jl. Rinjani No. 88, Malang') ?>" placeholder="Contoh: Jl. Rinjani No. 88, Malang">
                            <small style="color: #64748b; font-size: 0.75rem; display: block; margin-top: 0.25rem;">
                                Ditampilkan saat pasien menanyakan info layanan klinik melalui chatbot.
                            </small>
                        </div>
                    </div>

                    <div class="grid-2">
                        <div class="form-group">
                            <label class="form-label">Mode Operasional *</label>
                            <select name="whatsapp_mode" class="form-control wa-setting-input wa-input-locked" disabled required>
                                <option value="simulation" <?= $activeMode === 'simulation' ? 'selected' : '' ?>>Simulasi / Development (Tanpa Kirim Nyata)</option>
                                <option value="fonnte" <?= $activeMode === 'fonnte' ? 'selected' : '' ?>>Fonnte WhatsApp Gateway (Scan QR WA Web — Praktis)</option>
                                <option value="live" <?= ($activeMode === 'live' || $activeMode === 'live_cloud_api') ? 'selected' : '' ?>>Live Official Meta WhatsApp Cloud API</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Status Chatbot Otomatis *</label>
                            <select name="whatsapp_bot_active" class="form-control wa-setting-input wa-input-locked" disabled required>
                                <option value="1" <?= ($settings['whatsapp_bot_active'] ?? '1') === '1' ? 'selected' : '' ?>>Aktif (Merespons Pesan Masuk)</option>
                                <option value="0" <?= ($settings['whatsapp_bot_active'] ?? '1') === '0' ? 'selected' : '' ?>>Nonaktif (Semua Chat Dialihkan ke Petugas)</option>
                            </select>
                        </div>
                    </div>

                    <!-- Fonnte Configuration Section -->
                    <div style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 10px; padding: 1rem 1.25rem; margin-bottom: 1.5rem;">
                        <div style="font-weight: 800; color: #166534; font-size: 0.95rem; margin-bottom: 0.5rem; display: flex; align-items: center; gap: 0.4rem;">
                            <span>⚡</span> Konfigurasi Fonnte (Rekomendasi Praktis)
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label">Fonnte Device Token</label>
                            <input type="text" name="fonnte_token" class="form-control wa-setting-input wa-input-locked" readonly value="<?= htmlspecialchars($creds['fonnte_token'] ?? '') ?>" placeholder="Tempelkan Token Device dari dashboard fonnte.com">
                            <small style="color: #166534; font-size: 0.75rem; display: block; margin-top: 0.35rem;">
                                Buka <strong>fonnte.com &gt; Device &gt; Token</strong>, lalu salin ke kolom ini dan pilih Mode <strong>Fonnte WhatsApp Gateway</strong>.
                            </small>
                        </div>
                    </div>

                    <div style="font-weight: 700; color: #475569; font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.04em; margin-bottom: 1rem; border-bottom: 1px solid #e2e8f0; padding-bottom: 0.4rem;">
                        Konfigurasi Meta WhatsApp Cloud API (Opsional jika pakai Fonnte)
                    </div>

                    <div class="form-group">
                        <label class="form-label">WhatsApp Phone Number ID</label>
                        <input type="text" name="whatsapp_phone_number_id" class="form-control wa-setting-input wa-input-locked" readonly value="<?= htmlspecialchars($creds['phone_number_id'] ?? '') ?>" placeholder="Contoh: 108429381749201">
                        <small style="color: #64748b; font-size: 0.75rem;">Ditemukan di halaman Getting Started / Phone Numbers Meta App.</small>
                    </div>

                    <div class="form-group">
                        <label class="form-label">WhatsApp Business Account ID (WABA ID)</label>
                        <input type="text" name="whatsapp_business_account_id" class="form-control wa-setting-input wa-input-locked" readonly value="<?= htmlspecialchars($creds['business_account_id'] ?? '') ?>" placeholder="Contoh: 109283748291038">
                    </div>

                    <div class="form-group">
                        <label class="form-label">System User Permanent Access Token</label>
                        <textarea name="whatsapp_access_token" class="form-control wa-setting-input wa-input-locked" readonly rows="3" placeholder="EAAB... (Permanent Token dengan permission whatsapp_business_messaging)"><?= htmlspecialchars($creds['access_token'] ?? '') ?></textarea>
                        <small style="color: #64748b; font-size: 0.75rem;">Gunakan System User Token agar tidak kedaluwarsa dalam 24 jam.</small>
                    </div>

                    <div class="grid-2">
                        <div class="form-group">
                            <label class="form-label">Webhook Verify Token</label>
                            <input type="text" name="whatsapp_verify_token" class="form-control wa-setting-input wa-input-locked" readonly value="<?= htmlspecialchars($creds['verify_token'] ?? '') ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Meta App Secret (HMAC-SHA256)</label>
                            <input type="password" name="whatsapp_app_secret" class="form-control wa-setting-input wa-input-locked" readonly value="<?= htmlspecialchars($creds['app_secret'] ?? '') ?>" placeholder="App Secret untuk validasi X-Hub-Signature-256">
                        </div>
                    </div>

                    <div class="grid-2">
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label">Waktu Kirim Pengingat (Jam Sebelum Jadwal)</label>
                            <input type="number" name="reminder_hours_before" class="form-control wa-setting-input wa-input-locked" readonly value="<?= (int) ($settings['reminder_hours_before'] ?? 12) ?>" min="1" max="72">
                            <small style="color: #64748b; font-size: 0.75rem;">Default: 12 jam sebelum jadwal (slot 08:00 diingatkan jam 20:00 malam sebelumnya).</small>
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label">Batas Pasien Per Batch</label>
                            <input type="number" name="reminder_batch_limit" class="form-control wa-setting-input wa-input-locked" readonly value="<?= (int) ($settings['reminder_batch_limit'] ?? 8) ?>" min="1" max="50">
                            <small style="color: #64748b; font-size: 0.75rem;">Default: 8 pasien sesuai kuota slot online.</small>
                        </div>
                    </div>

                    <div class="form-group" style="margin-top: 1rem; margin-bottom: 0;">
                        <label class="form-label">Graph API Version</label>
                        <input type="text" name="whatsapp_api_version" class="form-control wa-setting-input wa-input-locked" readonly value="<?= htmlspecialchars($creds['api_version'] ?? 'v21.0') ?>" style="max-width: 150px;">
                    </div>

                </div>
                <div style="padding: 1rem 1.5rem; background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; justify-content: flex-end; align-items: center; gap: 0.75rem;">
                    <!-- When Locked: Shows Unlock Button -->
                    <div id="footerLockedActions">
                        <button type="button" class="btn btn-primary btn-unlock-action" style="font-weight: 700; padding: 0.55rem 1.25rem;">
                            <i class="fas fa-edit me-1"></i> Buka Kunci &amp; Edit Pengaturan
                        </button>
                    </div>

                    <!-- When Unlocked: Shows Save & Cancel Buttons -->
                    <div id="footerUnlockedActions" style="display: none; align-items: center; gap: 0.75rem;">
                        <button type="button" id="btnCancelEdit" class="btn btn-outline-secondary" style="font-weight: 600; padding: 0.55rem 1.15rem;">
                            ✕ Batal
                        </button>
                        <button type="submit" class="btn btn-primary" style="font-weight: 700; padding: 0.55rem 1.35rem; background: #16a34a; border-color: #16a34a;">
                            💾 Simpan Pengaturan WhatsApp
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Right: Test Outbound Message -->
        <div class="card">
            <div class="card-header">
                <h3 style="font-weight: 800; font-size: 1.1rem;">Uji Kirim Pesan WhatsApp</h3>
            </div>
            <form action="<?= \App\Config\App::baseUrl('/admin/whatsapp-test') ?>" method="POST">
                <div class="card-body">
                    <div class="form-group">
                        <label class="form-label">Nomor WhatsApp Penerima *</label>
                        <input type="text" name="test_phone" class="form-control" placeholder="6281234567890" value="6281234567802" required>
                        <small style="color: #64748b; font-size: 0.75rem;">Gunakan format kode negara (contoh: 628...)</small>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Teks Pesan Uji Coba *</label>
                        <textarea name="test_message" class="form-control" rows="4" required>Halo, ini adalah pesan uji coba dari Sistem Antrean Klinik Akupunktur Sehat Holistik.</textarea>
                    </div>

                    <button type="submit" class="btn btn-wa" style="width: 100%;">
                        🚀 Kirim Pesan Uji Coba
                    </button>
                </div>
            </form>
            <div style="padding: 1rem 1.5rem; background: #f8fafc; border-top: 1px solid #e2e8f0; font-size: 0.8rem; color: #64748b;">
                💡 <em>Jika sistem dalam mode simulasi, pengiriman akan dicatat ke database tanpa memotong kuota Meta API.</em>
            </div>
        </div>

    </div>

    <!-- Pengingat Jadwal Terapi WhatsApp (Appointment Reminders) -->
    <div class="card" style="margin-bottom: 2rem; border-top: 4px solid #0284c7;">
        <div class="card-header" style="background: #f0f9ff; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
            <div>
                <h3 style="font-weight: 800; font-size: 1.15rem; color: #0369a1; margin: 0; display: flex; align-items: center; gap: 0.4rem;">
                    <span>🔔</span> Pengingat Jadwal Terapi Pasien (WhatsApp Appointment Reminder)
                </h3>
                <p style="font-size: 0.82rem; color: #0284c7; margin: 0.2rem 0 0 0;">
                    Sistem pengingat otomatis per slot jadwal (H-<?= (int) $reminderHours ?> jam sebelum terapi) dengan proteksi anti-spam (hanya dikirim 1x per kunjungan).
                </p>
            </div>
            <div style="display: flex; gap: 0.5rem; align-items: center;">
                <span class="badge" style="background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; font-weight: 800; font-size: 0.78rem;">
                    ⏰ H-<?= (int) $reminderHours ?> Jam Sebelum Jadwal
                </span>
            </div>
        </div>

        <div class="card-body">
            <!-- 3 Feature Highlight Badges -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1rem; margin-bottom: 1.5rem;">
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 1rem;">
                    <div style="font-size: 0.78rem; font-weight: 800; color: #64748b; text-transform: uppercase;">Waktu Kirim Otomatis</div>
                    <div style="font-size: 1.1rem; font-weight: 900; color: #0f172a; margin-top: 0.2rem;">H-<?= (int) $reminderHours ?> Jam per Slot</div>
                    <div style="font-size: 0.78rem; color: #64748b; margin-top: 0.25rem;">Slot 08:00 pagi diingatkan jam 20:00 malam sebelumnya.</div>
                </div>
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 1rem;">
                    <div style="font-size: 0.78rem; font-weight: 800; color: #64748b; text-transform: uppercase;">Proteksi Anti-Spam</div>
                    <div style="font-size: 1.1rem; font-weight: 900; color: #059669; margin-top: 0.2rem;">Garansi 1x Kirim</div>
                    <div style="font-size: 0.78rem; color: #64748b; margin-top: 0.25rem;">Pasien tidak akan menerima pesan duplikat jika sudah pernah diingatkan.</div>
                </div>
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 1rem;">
                    <div style="font-size: 0.78rem; font-weight: 800; color: #64748b; text-transform: uppercase;">Terintegrasi Chatbot</div>
                    <div style="font-size: 1.1rem; font-weight: 900; color: #0284c7; margin-top: 0.2rem;">Balas Chat Langsung</div>
                    <div style="font-size: 0.78rem; color: #64748b; margin-top: 0.25rem;">Jika pasien membalas pesan pengingat, chatbot otomatis memandu menu.</div>
                </div>
            </div>

            <!-- cPanel Cron Job Configuration Box -->
            <div style="background: #fffbeb; border: 1px solid #fde68a; border-radius: 10px; padding: 1.25rem; margin-bottom: 1.5rem;">
                <div style="font-weight: 800; color: #92400e; font-size: 0.95rem; display: flex; align-items: center; gap: 0.4rem; margin-bottom: 0.35rem;">
                    <span>⚙️</span> Cara Memasang Otomatisasi di cPanel Cron Jobs (Hosting):
                </div>
                <p style="font-size: 0.84rem; color: #78350f; margin-bottom: 0.75rem; line-height: 1.5;">
                    Agar pengingat WhatsApp terkirim <strong>secara otomatis tepat pada jam jadwalnya</strong> (misal H-12 jam sebelum terapi) tanpa perlu membuka web atau klik tombol manual, masukkan salah satu perintah berikut di menu <strong>Cron Jobs</strong> pada cPanel Anda (pilih jadwal: <strong>Tiap 30 Menit</strong> atau <code>*/30 * * * *</code>):
                </p>
                
                <?php 
                    $fullCronUrl = "{$scheme}://{$host}" . \App\Config\App::baseUrl('/api/cron/reminders'); 
                    $fullCronDirectUrl = "{$scheme}://{$host}" . \App\Config\App::baseUrl('/cron_reminders.php?run=1');
                    $serverCronScript = (realpath(dirname(__DIR__, 3)) ? realpath(dirname(__DIR__, 3)) : ('/home/' . ($_ENV['DB_USERNAME'] ?? 'username') . '/public_html')) . '/cron_reminders.php';
                ?>
                <div style="margin-bottom: 0.75rem;">
                    <div style="font-size: 0.78rem; font-weight: 700; color: #92400e; margin-bottom: 0.25rem;">
                        👉 Pilihan 1 (Direkomendasikan via CURL URL Web):
                    </div>
                    <div style="display: flex; gap: 0.5rem; flex-wrap: wrap; align-items: center; margin-bottom: 0.4rem;">
                        <code style="background: #ffffff; border: 1px solid #fde68a; padding: 0.5rem 0.85rem; border-radius: 6px; font-size: 0.85rem; color: #0f172a; flex-grow: 1; user-select: all; font-family: monospace;">
                            curl -s "<?= htmlspecialchars($fullCronDirectUrl) ?>" > /dev/null 2>&1
                        </code>
                        <button type="button" class="btn btn-xs btn-outline-primary" onclick="navigator.clipboard.writeText('curl -s &quot;<?= htmlspecialchars($fullCronDirectUrl) ?>&quot; > /dev/null 2>&1'); alert('Perintah Cron berhasil disalin!');" style="font-size: 0.78rem; padding: 0.4rem 0.75rem;">
                            📋 Salin Perintah
                        </button>
                    </div>
                </div>

                <div>
                    <div style="font-size: 0.78rem; font-weight: 700; color: #92400e; margin-bottom: 0.25rem;">
                        👉 Pilihan 2 (Alternatif via PHP CLI cPanel):
                    </div>
                    <div style="display: flex; gap: 0.5rem; flex-wrap: wrap; align-items: center;">
                        <code style="background: #ffffff; border: 1px solid #fde68a; padding: 0.5rem 0.85rem; border-radius: 6px; font-size: 0.85rem; color: #0f172a; flex-grow: 1; user-select: all; font-family: monospace;">
                            /usr/local/bin/php <?= htmlspecialchars(str_replace('\\', '/', $serverCronScript)) ?> > /dev/null 2>&1
                        </code>
                        <button type="button" class="btn btn-xs btn-outline-primary" onclick="navigator.clipboard.writeText('/usr/local/bin/php <?= htmlspecialchars(str_replace('\\', '/', $serverCronScript)) ?> > /dev/null 2>&1'); alert('Perintah PHP CLI berhasil disalin!');" style="font-size: 0.78rem; padding: 0.4rem 0.75rem;">
                            📋 Salin Perintah
                        </button>
                    </div>
                </div>
            </div>

            <!-- Slot Timeline & Manual Trigger Bar -->
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem; margin-bottom: 1rem;">
                <form method="GET" action="<?= \App\Config\App::baseUrl('/admin/whatsapp-settings') ?>" style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                    <label style="font-size: 0.85rem; font-weight: 700; color: #334155;">Pilih Tanggal Jadwal Antrean:</label>
                    <input type="date" name="reminder_date" class="form-control" value="<?= htmlspecialchars($targetReminderDate ?? date('Y-m-d', strtotime('+1 day'))) ?>" style="width: 170px; font-size: 0.85rem; padding: 0.35rem 0.65rem;" onchange="this.form.submit()">
                    <button type="submit" class="btn btn-sm btn-secondary" style="font-size: 0.82rem;">Lihat Slot</button>
                </form>

                <form method="POST" action="<?= \App\Config\App::baseUrl('/admin/whatsapp/reminders/send') ?>" onsubmit="return confirm('Kirimkan pengingat WhatsApp ke seluruh pasien yang jadwalnya sudah jatuh tempo?');">
                    <input type="hidden" name="hours" value="<?= (int) $reminderHours ?>">
                    <input type="hidden" name="limit" value="<?= (int) $reminderLimit ?>">
                    <input type="hidden" name="target_date" value="<?= htmlspecialchars($targetReminderDate ?? '') ?>">
                    <button type="submit" class="btn btn-sm btn-primary" style="font-weight: 700; font-size: 0.85rem; display: inline-flex; align-items: center; gap: 0.35rem;">
                        <span>🔔</span> Kirim Pengingat Semua Slot Jatuh Tempo
                    </button>
                </form>
            </div>

            <!-- Slots Table -->
            <div style="overflow-x: auto; border: 1px solid #e2e8f0; border-radius: 10px;">
                <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.85rem;">
                    <thead>
                        <tr style="background: #f8fafc; border-bottom: 2px solid #e2e8f0; color: #475569; font-size: 0.78rem; text-transform: uppercase;">
                            <th style="padding: 0.75rem 1rem;">Slot Pelayanan</th>
                            <th style="padding: 0.75rem 1rem;">Jadwal Kirim Pengingat (H-<?= (int) $reminderHours ?>)</th>
                            <th style="padding: 0.75rem 1rem;">Status Pengingat</th>
                            <th style="padding: 0.75rem 1rem; text-align: center;">Pasien Online</th>
                            <th style="padding: 0.75rem 1rem; text-align: right;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                            $timelineSlots = $slotTimelineData['timeline'] ?? (isset($slotTimelineData[0]) ? $slotTimelineData : []);
                        ?>
                        <?php if (empty($timelineSlots)): ?>
                            <tr>
                                <td colspan="5" style="padding: 2rem; text-align: center; color: #94a3b8;">
                                    Tidak ada slot praktek pada tanggal ini (hari libur/tutup).
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($timelineSlots as $slot): ?>
                                <tr style="border-bottom: 1px solid #f1f5f9;">
                                    <td style="padding: 0.75rem 1rem;">
                                        <strong style="color: #0f172a; font-size: 0.9rem;"><?= htmlspecialchars($slot['time_range'] ?? ($slot['slot_start'] . ' - ' . $slot['slot_end'] . ' WIB')) ?></strong>
                                        <div style="font-size: 0.75rem; color: #64748b;">
                                            <?= htmlspecialchars($slot['formatted_date'] ?? ($slotTimelineData['formatted_date'] ?? $targetReminderDate)) ?>
                                        </div>
                                    </td>
                                    <td style="padding: 0.75rem 1rem;">
                                        <div style="font-weight: 700; color: #0284c7;"><?= htmlspecialchars($slot['reminder_scheduled_at']) ?> WIB</div>
                                        <div style="font-size: 0.74rem; color: #64748b;">(Jam <?= htmlspecialchars($slot['reminder_scheduled_hour']) ?> WIB)</div>
                                    </td>
                                    <td style="padding: 0.75rem 1rem;">
                                        <?php if (($slot['reminded_count'] ?? 0) > 0 && ($slot['pending_count'] ?? 0) === 0): ?>
                                            <span class="badge badge-available">✓ Selesai Diingatkan (<?= (int)$slot['reminded_count'] ?>)</span>
                                        <?php elseif (!empty($slot['is_due'])): ?>
                                            <span class="badge badge-booked">⏰ Jatuh Tempo (<?= (int)$slot['pending_count'] ?> Belum Diingatkan)</span>
                                        <?php elseif (($slot['online_booked'] ?? 0) === 0): ?>
                                            <span style="color: #94a3b8; font-size: 0.8rem;">Belum ada pendaftar</span>
                                        <?php else: ?>
                                            <span class="badge badge-online">⏳ Menunggu Jam <?= htmlspecialchars($slot['reminder_scheduled_hour']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="padding: 0.75rem 1rem; text-align: center;">
                                        <strong style="color: #059669;"><?= (int)($slot['online_booked'] ?? 0) ?></strong>
                                        <span style="font-size: 0.74rem; color: #64748b;">/ <?= (int) ($slot['quota_online'] ?? $quotaOnline ?? 8) ?> kuota</span>
                                    </td>
                                    <td style="padding: 0.75rem 1rem; text-align: right;">
                                        <?php if (($slot['pending_count'] ?? 0) > 0): ?>
                                            <form method="POST" action="<?= \App\Config\App::baseUrl('/admin/whatsapp/reminders/send') ?>" style="display: inline;" onsubmit="return confirm('Kirimkan pengingat ke <?= (int)$slot['pending_count'] ?> pasien pada slot <?= htmlspecialchars($slot['time_range'] ?? $slot['slot_start']) ?>?');">
                                                <input type="hidden" name="hours" value="<?= (int) $reminderHours ?>">
                                                <input type="hidden" name="limit" value="<?= (int) $reminderLimit ?>">
                                                <input type="hidden" name="target_date" value="<?= htmlspecialchars($targetReminderDate ?? '') ?>">
                                                <input type="hidden" name="target_slot_time" value="<?= htmlspecialchars($slot['slot_start']) ?>">
                                                <button type="submit" class="btn btn-xs btn-outline-success" style="font-size: 0.76rem; font-weight: 700; padding: 0.25rem 0.55rem;">
                                                    Kirim Slot Ini (<?= (int)$slot['pending_count'] ?>)
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <span style="font-size: 0.76rem; color: #94a3b8;">-</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Preview Format Pesan Pengingat -->
            <div style="margin-top: 1.25rem; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 1rem;">
                <div style="font-size: 0.8rem; font-weight: 800; color: #334155; margin-bottom: 0.4rem;">
                    📱 Pratinjau Teks Pesan Pengingat WhatsApp yang Diterima Pasien:
                </div>
                <div style="font-family: monospace; font-size: 0.8rem; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 6px; padding: 0.85rem; color: #0f172a; white-space: pre-wrap; line-height: 1.45;">
🔔 *PENGINGAT JADWAL TERAPI AKUPUNKTUR*

Halo Kak *[Nama Pasien]*,

Ini adalah pengingat ramah untuk jadwal terapi akupunktur Anda di *Klinik Dr. Lenny Tandya*:

📋 *No. Antrean:* A-01
🏷️ *Kode Booking:* `KL-20261120-001`
👨‍⚕️ *Dokter / Terapis:* dr. Lenny Tandya, Sp.Ak
📅 *Tanggal:* Jumat, 20 November 2026
⏰ *Jam Pelayanan:* 08:00 - 09:00 WIB

⚠️ *Panduan Penting Sebelum Tindakan:*
1. Pastikan tidak datang dalam kondisi perut kosong (sudah makan ringan 1-2 jam sebelumnya).
2. Kenakan pakaian longgar dan nyaman.
3. Hadir 10-15 menit sebelum jadwal untuk check-in kepada petugas.

_(Pesan pengingat ini hanya dikirim 1x. Jika ada perubahan jadwal, silakan balas pesan ini atau ketik 0 untuk Menu Utama.)_
                </div>
            </div>
        </div>
    </div>
    <div class="card" style="margin-bottom: 2rem;">
        <div class="card-header">
            <h3 style="font-weight: 800; font-size: 1.1rem;">Template Pesan Otomatis WhatsApp</h3>
            <span class="badge badge-online"><?= count($templates) ?> Template Tersedia</span>
        </div>
        <div class="card-body" style="padding: 0;">
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.875rem;">
                    <thead>
                        <tr style="background: #f8fafc; border-bottom: 2px solid #e2e8f0; color: #475569; font-size: 0.8rem; text-transform: uppercase;">
                            <th style="padding: 0.875rem 1.25rem;">Kode Template</th>
                            <th style="padding: 0.875rem 1.25rem;">Jenis Peristiwa (Trigger)</th>
                            <th style="padding: 0.875rem 1.25rem;">Isi Pesan Template</th>
                            <th style="padding: 0.875rem 1.25rem; text-align: center;">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($templates as $tmpl): ?>
                            <tr style="border-bottom: 1px solid #f1f5f9;">
                                <td style="padding: 0.875rem 1.25rem; font-weight: 700; font-family: monospace; color: #059669;">
                                    <?= htmlspecialchars($tmpl['template_key'] ?? $tmpl['template_code'] ?? '') ?>
                                </td>
                                <td style="padding: 0.875rem 1.25rem; font-weight: 600; color: #1e293b;">
                                    <?= htmlspecialchars($tmpl['template_name'] ?? '') ?>
                                </td>
                                <td style="padding: 0.875rem 1.25rem; color: #475569; white-space: pre-wrap; font-size: 0.8rem; max-width: 450px;">
                                    <?= htmlspecialchars($tmpl['body_content'] ?? $tmpl['content'] ?? '') ?>
                                </td>
                                <td style="padding: 0.875rem 1.25rem; text-align: center;">
                                    <span class="badge badge-available">Aktif</span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- WhatsApp Chat Handover / Takeover Panel -->
    <?php require __DIR__ . '/../partials/whatsapp_handover_panel.php'; ?>

    <!-- Recent Chat & Message Logs -->
    <div class="card">
        <div class="card-header">
            <h3 style="font-weight: 800; font-size: 1.1rem;">Log Riwayat Percakapan WhatsApp</h3>
            <span class="badge badge-online">50 Pesan Terakhir</span>
        </div>
        <div class="card-body" style="padding: 0;">
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.85rem;">
                    <thead>
                        <tr style="background: #f8fafc; border-bottom: 2px solid #e2e8f0; color: #475569; font-size: 0.75rem; text-transform: uppercase;">
                            <th style="padding: 0.75rem 1rem;">Waktu</th>
                            <th style="padding: 0.75rem 1rem;">Arah</th>
                            <th style="padding: 0.75rem 1rem;">Nomor Telepon</th>
                            <th style="padding: 0.75rem 1rem;">State Bot</th>
                            <th style="padding: 0.75rem 1rem;">Isi Pesan</th>
                            <th style="padding: 0.75rem 1rem; text-align: center;">Status Pengiriman</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($messages)): ?>
                            <tr>
                                <td colspan="6" style="padding: 2rem; text-align: center; color: #94a3b8;">Belum ada catatan log pesan WhatsApp.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($messages as $m): ?>
                                <tr style="border-bottom: 1px solid #f1f5f9;">
                                    <td style="padding: 0.75rem 1rem; color: #64748b; font-family: monospace; white-space: nowrap;">
                                        <?= htmlspecialchars($m['created_at']) ?>
                                    </td>
                                    <td style="padding: 0.75rem 1rem;">
                                        <?php if ($m['direction'] === 'inbound'): ?>
                                            <span class="badge badge-online">⬇️ Masuk</span>
                                        <?php else: ?>
                                            <span class="badge badge-available">⬆️ Keluar</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="padding: 0.75rem 1rem; font-family: monospace; font-weight: 600;">
                                        <?= htmlspecialchars($m['phone_number'] ?? $m['recipient_phone'] ?? '-') ?>
                                    </td>
                                    <td style="padding: 0.75rem 1rem; font-size: 0.75rem;">
                                        <code style="background: #f1f5f9; padding: 2px 6px; border-radius: 4px;"><?= htmlspecialchars($m['current_state'] ?? 'N/A') ?></code>
                                    </td>
                                    <td style="padding: 0.75rem 1rem; color: #334155; max-width: 380px; white-space: pre-wrap;">
                                        <?= htmlspecialchars($m['message_body'] ?? '') ?>
                                    </td>
                                    <td style="padding: 0.75rem 1rem; text-align: center;">
                                        <?php if ($m['status'] === 'sent' || $m['status'] === 'delivered'): ?>
                                            <span class="badge badge-available"><?= htmlspecialchars($m['status']) ?></span>
                                        <?php elseif ($m['status'] === 'simulated'): ?>
                                            <span class="badge badge-walkin">Simulated</span>
                                        <?php elseif ($m['status'] === 'failed'): ?>
                                            <span class="badge badge-booked">Failed</span>
                                        <?php else: ?>
                                            <span class="badge badge-break"><?= htmlspecialchars($m['status']) ?></span>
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

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('formWhatsAppSettings');
    if (!form) return;

    let isEditing = false;
    const inputs = form.querySelectorAll('.wa-setting-input');
    const noticeLocked = document.getElementById('noticeLocked');
    const noticeUnlocked = document.getElementById('noticeUnlocked');
    const statusBadgeLock = document.getElementById('statusBadgeLock');
    const statusBadgeEdit = document.getElementById('statusBadgeEdit');
    const btnToggleEditHeader = document.getElementById('btnToggleEditHeader');
    const footerLockedActions = document.getElementById('footerLockedActions');
    const footerUnlockedActions = document.getElementById('footerUnlockedActions');
    const btnCancelEdit = document.getElementById('btnCancelEdit');

    function setEditMode(enable) {
        isEditing = enable;
        inputs.forEach(el => {
            if (el.tagName === 'SELECT') {
                el.disabled = !enable;
            } else {
                el.readOnly = !enable;
            }
            if (enable) {
                el.classList.remove('wa-input-locked');
                el.classList.add('wa-input-unlocked');
            } else {
                el.classList.remove('wa-input-unlocked');
                el.classList.add('wa-input-locked');
            }
        });

        if (enable) {
            if (noticeLocked) noticeLocked.style.display = 'none';
            if (noticeUnlocked) noticeUnlocked.style.display = 'block';
            if (statusBadgeLock) statusBadgeLock.style.display = 'none';
            if (statusBadgeEdit) statusBadgeEdit.style.display = 'inline-block';
            if (footerLockedActions) footerLockedActions.style.display = 'none';
            if (footerUnlockedActions) footerUnlockedActions.style.display = 'flex';
            if (btnToggleEditHeader) {
                btnToggleEditHeader.innerHTML = '<i class="fas fa-lock"></i> <span>Kunci Kembali</span>';
                btnToggleEditHeader.classList.replace('btn-outline-primary', 'btn-outline-secondary');
            }
            const firstInput = form.querySelector('select[name="whatsapp_mode"]');
            if (firstInput) firstInput.focus();
        } else {
            if (noticeLocked) noticeLocked.style.display = 'flex';
            if (noticeUnlocked) noticeUnlocked.style.display = 'none';
            if (statusBadgeLock) statusBadgeLock.style.display = 'inline-block';
            if (statusBadgeEdit) statusBadgeEdit.style.display = 'none';
            if (footerLockedActions) footerLockedActions.style.display = 'block';
            if (footerUnlockedActions) footerUnlockedActions.style.display = 'none';
            if (btnToggleEditHeader) {
                btnToggleEditHeader.innerHTML = '<i class="fas fa-edit"></i> <span>Buka Kunci & Edit</span>';
                btnToggleEditHeader.classList.replace('btn-outline-secondary', 'btn-outline-primary');
            }
        }
    }

    document.querySelectorAll('.btn-unlock-action').forEach(btn => {
        btn.addEventListener('click', function () {
            setEditMode(true);
        });
    });

    if (btnToggleEditHeader) {
        btnToggleEditHeader.addEventListener('click', function () {
            setEditMode(!isEditing);
        });
    }

    if (btnCancelEdit) {
        btnCancelEdit.addEventListener('click', function () {
            form.reset();
            setEditMode(false);
        });
    }

    form.addEventListener('submit', function (e) {
        if (!isEditing) {
            e.preventDefault();
            alert('Form pengaturan masih dalam mode terkunci. Silakan klik tombol "Buka Kunci & Edit" terlebih dahulu.');
            return false;
        }
        // Pastikan select yang tadinya disabled diaktifkan agar datanya terkirim di POST
        inputs.forEach(el => {
            el.disabled = false;
        });
    });
});
</script>
