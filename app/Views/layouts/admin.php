<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="format-detection" content="telephone=no, date=no, address=no, email=no">
    <title><?= htmlspecialchars($title ?? 'Panel Kontrol Klinik Akupunktur') ?></title>

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Embedded Medical Healthcare Styling -->
    <style>
        :root {
            --primary: #059669;
            --primary-hover: #047857;
            --primary-light: #dcfce7;
            --bg-main: #f1f5f9;
            --surface: #ffffff;
            --text-main: #0f172a;
            --text-muted: #64748b;
            --border: #e2e8f0;
            --radius-md: 10px;
            --radius-lg: 16px;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; }
        body { background-color: var(--bg-main); color: var(--text-main); min-height: 100vh; display: flex; flex-direction: column; }
        .container { width: 100%; max-width: 1240px; margin: 0 auto; padding: 0 1.25rem; }
        /* Left Sidebar & Responsive styles live in public/css/sidebar.css */

        /* Anti-phone dialer protection on mobile dropdowns */
        .patient-search-dropdown-item,
        .patient-dropdown-item,
        .clinical-search-item {
            user-select: none !important;
            -webkit-user-select: none !important;
            -webkit-touch-callout: none !important;
            touch-action: manipulation !important;
            -webkit-tap-highlight-color: transparent !important;
        }
        .patient-search-dropdown-item *,
        .patient-dropdown-item *,
        .clinical-search-item * {
            pointer-events: none !important;
            user-select: none !important;
            -webkit-user-select: none !important;
            -webkit-touch-callout: none !important;
        }

        /* Cards & Buttons */
        .card { background: #ffffff; border-radius: var(--radius-lg); border: 1px solid var(--border); box-shadow: 0 1px 3px rgba(0,0,0,0.05); overflow: hidden; }
        .card-header { padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between; }
        .card-body { padding: 1.5rem; }
        .btn { display: inline-flex; align-items: center; justify-content: center; gap: 0.45rem; font-weight: 600; font-size: 0.9rem; padding: 0.55rem 1.15rem; border-radius: 8px; border: 1px solid transparent; cursor: pointer; text-decoration: none; transition: all 0.2s; }
        .btn-primary { background: #059669; color: white; box-shadow: 0 2px 4px rgba(5,150,105,0.25); }
        .btn-primary:hover { background: #047857; color: white; }
        .btn-secondary { background: white; border-color: #cbd5e1; color: #1e293b; }
        .btn-secondary:hover { background: #f1f5f9; }
        .btn-warning { background: #d97706; color: white; }
        .btn-danger { background: #dc2626; color: white; }
        .btn-wa { background: #25d366; color: white; }
        .btn-outline { background: white; border: 1px solid #cbd5e1; color: #334155; }
        .btn-outline:hover { background: #f8fafc; border-color: #94a3b8; color: #0f172a; }
        .btn-outline-success { background: white; border: 1.5px solid #059669; color: #059669; font-weight: 700; }
        .btn-outline-success:hover { background: #ecfdf5; border-color: #047857; color: #047857; }
        .btn-outline-primary { background: white; border: 1.5px solid #0284c7; color: #0284c7; font-weight: 700; }
        .btn-outline-primary:hover { background: #e0f2fe; border-color: #0369a1; color: #0369a1; }
        .btn-outline-secondary { background: white; border: 1px solid #cbd5e1; color: #475569; }
        .btn-outline-secondary:hover { background: #f1f5f9; border-color: #94a3b8; color: #0f172a; }
        .btn-outline-danger { background: white; border: 1px solid #dc2626; color: #dc2626; }
        .btn-outline-danger:hover { background: #fef2f2; border-color: #b91c1c; color: #b91c1c; }
        .btn-sm { padding: 0.35rem 0.75rem; font-size: 0.825rem; border-radius: 6px; }
        .btn-xs { padding: 0.2rem 0.5rem; font-size: 0.75rem; border-radius: 4px; }

        /* Badges */
        .badge { display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.25rem 0.65rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; white-space: nowrap; flex-shrink: 0; }
        .badge-available { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
        .badge-booked { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
        .badge-walkin { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; }
        .badge-break { background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; }
        .badge-online { background: #e0e7ff; color: #3730a3; border: 1px solid #c7d2fe; }

        /* Tables & Forms */
        .table-responsive { overflow-x: auto; }
        .table { width: 100%; border-collapse: collapse; text-align: left; font-size: 0.9rem; }
        .table th { background: #f8fafc; padding: 0.75rem 1rem; font-weight: 700; color: #64748b; border-bottom: 2px solid #e2e8f0; }
        .table td { padding: 0.85rem 1rem; border-bottom: 1px solid #e2e8f0; vertical-align: middle; }
        .table tr:hover td { background: #f8fafc; }
        .form-group { margin-bottom: 1.25rem; }
        .form-label { display: block; font-size: 0.875rem; font-weight: 600; margin-bottom: 0.35rem; color: #1e293b; }
        .form-control { width: 100%; padding: 0.625rem 0.875rem; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.95rem; color: #0f172a; background: white; }
        .form-control:focus { outline: none; border-color: #059669; box-shadow: 0 0 0 3px rgba(5,150,105,0.15); }
        .grid-2 { display: grid; grid-template-columns: repeat(2, 1fr); gap: 1rem; }
        .grid-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1rem; }
        .grid-4 { display: grid; grid-template-columns: repeat(4, 1fr); gap: 1rem; }
        @media (max-width: 850px) { .grid-2, .grid-3, .grid-4 { grid-template-columns: 1fr; } }

        /* Modals */
        .modal-backdrop { position: fixed; inset: 0; background: rgba(15,23,42,0.6); backdrop-filter: blur(4px); z-index: 100; display: none; align-items: center; justify-content: center; padding: 1rem; }
        .modal-backdrop.active { display: flex; }
        .modal-dialog { background: white; border-radius: var(--radius-lg); max-width: 540px; width: 100%; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.2); overflow: hidden; }

        /* WhatsApp Simulator Widget */
        .wa-widget { position: fixed; bottom: 1.5rem; right: 1.5rem; z-index: 99; }
        .wa-toggle-btn { width: 3.75rem; height: 3.75rem; border-radius: 50%; background: #25d366; color: white; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 14px rgba(37,211,102,0.45); border: none; cursor: pointer; }
        .wa-chat-window { position: absolute; bottom: 4.5rem; right: 0; width: 360px; max-width: calc(100vw - 2rem); height: 530px; background: #efeae2; border-radius: 16px; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.2); display: none; flex-direction: column; overflow: hidden; border: 1px solid rgba(0,0,0,0.1); }
        .wa-chat-window.open { display: flex; }
        .wa-chat-header { background: #075e54; color: white; padding: 0.85rem 1rem; display: flex; align-items: center; justify-content: space-between; }
        .wa-chat-body { flex: 1; padding: 1rem; overflow-y: auto; display: flex; flex-direction: column; gap: 0.75rem; }
        .wa-bubble { max-width: 82%; padding: 0.6rem 0.85rem; border-radius: 8px; font-size: 0.85rem; line-height: 1.4; word-wrap: break-word; white-space: pre-wrap; }
        .wa-bubble-bot { background: white; align-self: flex-start; border-top-left-radius: 0; box-shadow: 0 1px 1px rgba(0,0,0,0.1); color: #111b21; }
        .wa-bubble-user { background: #d9fdd3; align-self: flex-end; border-top-right-radius: 0; box-shadow: 0 1px 1px rgba(0,0,0,0.1); color: #111b21; }
        .wa-bubble .wa-time { font-size: 0.68rem; color: #667781; text-align: right; margin-top: 0.2rem; }
        .wa-chat-footer { background: #f0f2f5; padding: 0.625rem 0.75rem; display: flex; align-items: center; gap: 0.5rem; }
        .wa-quick-chips { padding: 0.4rem 0.75rem; background: #f0f2f5; display: flex; gap: 0.4rem; overflow-x: auto; }
        .wa-chip { background: white; border: 1px solid #cbd5e1; border-radius: 12px; padding: 0.2rem 0.6rem; font-size: 0.75rem; font-weight: 600; color: #075e54; cursor: pointer; white-space: nowrap; }

        /* Alerts */
        .alert { padding: 1rem 1.25rem; border-radius: 10px; margin-bottom: 1.5rem; display: flex; align-items: flex-start; gap: 0.75rem; font-size: 0.925rem; }
        .alert-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; }
        .alert-error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; }

        /* Responsive table & layout helpers (sidebar drawer styles in public/css/sidebar.css) */
        @media (max-width: 992px) {
            .nav-links li { width: 100%; }
            .nav-link {
                display: block;
                padding: 0.65rem 1rem;
                border-radius: 8px;
                background: #f8fafc;
                font-size: 0.95rem;
            }
            .nav-links .btn {
                width: 100%;
                padding: 0.75rem 1rem;
                font-size: 0.95rem;
            }
        }

        .receptionist-grid-layout {
            display: grid;
            grid-template-columns: 420px 1fr;
            gap: 1.5rem;
            align-items: start;
        }
        @media (max-width: 1024px) {
            .receptionist-grid-layout {
                grid-template-columns: 1fr !important;
            }
        }

        @media (max-width: 480px) {
            .wa-widget {
                bottom: 1rem;
                right: 1rem;
            }
            .wa-toggle-btn {
                width: 3.25rem;
                height: 3.25rem;
            }
            .wa-chat-window {
                position: fixed;
                bottom: 4.75rem;
                left: 0.75rem;
                right: 0.75rem;
                width: auto;
                max-width: none;
                height: min(490px, calc(100vh - 6rem));
            }
        }
    </style>
    <link rel="stylesheet" href="<?= \App\Config\App::asset('/css/sidebar.css?v=' . (@filemtime(dirname(__DIR__, 2) . '/public/css/sidebar.css') ?: time())) ?>">

    <script>
        window.APP_BASE_URL = "<?= rtrim(\App\Config\App::baseUrl(), '/') ?>";
        try {
            if (window.innerWidth > 992 && localStorage.getItem('sidebar_collapsed_desktop') === '1') {
                document.documentElement.classList.add('sidebar-initially-collapsed');
            }
        } catch (e) {}
    </script>
</head>
<body>

    <?php
        $staffUser = \App\Services\AuthService::user();
        $staffRole = $staffUser['role'] ?? 'petugas';
    ?>
    <div class="app-shell">
        <?php require __DIR__ . '/_sidebar.php'; ?>
        <div class="main-wrapper">
            <?php require __DIR__ . '/_mobile_topbar.php'; ?>

    <!-- Flash Alerts -->
    <div class="container" style="margin-top: 1.5rem;">
        <?php if (\App\Config\App::hasFlash('success')): ?>
            <div class="alert alert-success">
                <span style="font-size: 1.25rem;">✓</span>
                <div><?= htmlspecialchars(\App\Config\App::getFlash('success')) ?></div>
            </div>
        <?php endif; ?>

        <?php if (\App\Config\App::hasFlash('error')): ?>
            <div class="alert alert-error">
                <span style="font-size: 1.25rem;">✕</span>
                <div><?= htmlspecialchars(\App\Config\App::getFlash('error')) ?></div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Main Content -->
    <main class="container main-content" style="padding-bottom: 5rem;">
        <?= $content ?>
    </main>
        </div><!-- /.main-wrapper -->
    </div><!-- /.app-shell -->

    <?php if (in_array($staffRole, ['admin', 'receptionist'], true)): ?>
    <!-- Global Update Status Modal -->
    <div class="modal-backdrop" id="statusModal">
        <div class="modal-dialog">
            <form action="<?= \App\Config\App::baseUrl('/receptionist/update-status') ?>" method="POST">
                <div class="card-header">
                    <h3 style="font-size: 1.15rem; font-weight: 700;">Kelola Status Antrean Pasien</h3>
                    <button type="button" class="modal-close" style="background: none; border: none; font-size: 1.5rem; cursor: pointer; color: var(--text-muted);">&times;</button>
                </div>
                <div class="card-body">
                    <input type="hidden" name="appointment_id" id="modal_booking_id">
                    <input type="hidden" name="date" value="<?= htmlspecialchars($_GET['date'] ?? date('Y-m-d')) ?>">

                    <div style="background: #f8fafc; border: 1px solid var(--border); border-radius: 8px; padding: 1rem; margin-bottom: 1.25rem;">
                        <div style="font-size: 0.8rem; color: var(--text-muted);">Pasien:</div>
                        <div id="modal_patient_name" style="font-size: 1.15rem; font-weight: 800; color: var(--text-main);">-</div>
                        <div style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.25rem;">
                            No. Antrean: <span id="modal_booking_code" style="font-weight: 700; color: var(--primary);">-</span> • Slot: <span id="modal_slot_time" style="font-weight: 600;">-</span>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Ruang / Bed Tindakan:</label>
                        <select name="room_id" id="modal_room_id" class="form-control">
                            <?php 
                            $dbRoomsList = \App\Config\Database::getConnection()->query("SELECT id, room_name, room_code FROM treatment_rooms WHERE is_active = 1 ORDER BY id ASC")->fetchAll();
                            foreach ($dbRoomsList as $dr): ?>
                                <option value="<?= $dr['id'] ?>">🛏️ <?= htmlspecialchars($dr['room_name']) ?> (<?= htmlspecialchars($dr['room_code']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Status Antrean Baru:</label>
                        <select name="status" id="modal_status_select" class="form-control" required>
                            <option value="booked">🟢 Booked (Menunggu Jadwal)</option>
                            <option value="checked_in">🟡 Checked-in (Pasien Tiba di Klinik)</option>
                            <option value="waiting">🟡 Waiting (Di Ruang Tunggu)</option>
                            <option value="called">📢 Called (Sedang Dipanggil ke Bed)</option>
                            <option value="in_progress">🔵 In Progress (Sedang Terapi di Kamar)</option>
                            <option value="completed">✅ Completed (Selesai Tindakan)</option>
                            <option value="cancelled">❌ Cancelled (Batalkan Jadwal)</option>
                            <option value="no_show">⚠️ No Show (Pasien Tidak Hadir)</option>
                        </select>
                    </div>

                    <div class="form-group" id="cancellation_reason_group" style="display: none;">
                        <label class="form-label">Alasan Pembatalan:</label>
                        <textarea name="cancellation_reason" class="form-control" rows="2" placeholder="Alasan pembatalan..."></textarea>
                    </div>

                    <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.75rem 1rem; display: flex; align-items: center; gap: 0.65rem;">
                        <input type="checkbox" name="notify_wa" id="notify_wa_check" value="1" style="width: 1.15rem; height: 1.15rem; accent-color: #25d366; cursor: pointer;">
                        <label for="notify_wa_check" style="font-size: 0.875rem; font-weight: 600; color: #475569; cursor: pointer; margin: 0;">
                            Kirim Notifikasi Otomatis ke WhatsApp Pasien
                        </label>
                    </div>
                </div>
                <div class="card-footer" style="padding: 1rem 1.5rem; background: #f8fafc; border-top: 1px solid var(--border); display: flex; justify-content: flex-end; gap: 0.75rem;">
                    <button type="button" class="btn btn-secondary modal-close">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Status</button>
                </div>
            </form>
        </div>
    </div>

    <!-- WhatsApp Chatbot Simulator Widget -->
    <div class="wa-widget" id="whatsappSimulator">
        <div class="wa-chat-window" id="waSimulatorWindow">
            <div class="wa-chat-header">
                <div style="display: flex; align-items: center; gap: 0.65rem;">
                    <div style="width: 2.25rem; height: 2.25rem; border-radius: 50%; background: #25d366; display: flex; align-items: center; justify-content: center; font-weight: bold; color: white;">
                        🩺
                    </div>
                    <div>
                        <div style="font-weight: 700; font-size: 0.925rem;">WhatsApp Chatbot Tester</div>
                        <div style="font-size: 0.72rem; opacity: 0.85;">Meta Cloud API State Machine</div>
                    </div>
                </div>
                <div style="display: flex; align-items: center; gap: 0.5rem;">
                    <button type="button" id="waSimulatorReset" title="Mulai Ulang Percakapan (Sesi Baru)" style="background: none; border: none; color: white; cursor: pointer; font-size: 1.15rem;">🔄</button>
                    <button type="button" id="waSimulatorClose" style="background: none; border: none; color: white; cursor: pointer; font-size: 1.25rem;">✕</button>
                </div>
            </div>

            <div id="waSimModeBar" style="background: #128c7e; padding: 0.35rem 0.75rem; display: flex; align-items: center; justify-content: space-between; font-size: 0.72rem; color: #e2fcd8; border-bottom: 1px solid rgba(255,255,255,0.15);">
                <span id="waSimModeLabel">💬 <strong>Simulasi Chatbot WhatsApp Online</strong></span>
                <span style="font-size: 0.68rem; opacity: 0.85;">Pendaftaran Mandiri</span>
            </div>

            <div class="wa-quick-chips">
                <button type="button" class="wa-chip" data-cmd="1">1️⃣ Daftar</button>
                <button type="button" class="wa-chip" data-cmd="2">2️⃣ Jadwal</button>
                <button type="button" class="wa-chip" data-cmd="3">3️⃣ Status</button>
                <button type="button" class="wa-chip" data-cmd="0">0️⃣ Menu</button>
            </div>

            <div class="wa-chat-body" id="waSimulatorBody">
                <div class="wa-bubble wa-bubble-bot">
                    <div>Selamat datang di <strong>Klinik Tusuk Jarum!</strong></div>
                    <div style="margin-top: 0.35rem;">Silakan uji alur percakapan chatbot resmi di sini.</div>
                    <div class="wa-time"><?= date('H:i') ?></div>
                </div>
            </div>

            <div class="wa-chat-footer">
                <input type="text" id="waSimulatorInput" class="form-control" style="font-size: 0.85rem; padding: 0.45rem 0.75rem; border-radius: 20px;" placeholder="Ketik pesan WhatsApp...">
                <button type="button" id="waSimulatorSend" class="btn btn-sm btn-wa" style="border-radius: 50%; width: 2.25rem; height: 2.25rem; padding: 0;">
                    ➤
                </button>
            </div>
        </div>

        <button type="button" class="wa-toggle-btn" id="waSimulatorToggle" title="Buka WhatsApp Simulator">
            <svg viewBox="0 0 24 24" width="28" height="28" stroke="currentColor" stroke-width="2" fill="none" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"></path>
            </svg>
        </button>
    </div>
    <?php endif; ?>

    <!-- Global Physiotherapy Detail Pop-up Modal -->
    <?php require __DIR__ . '/_physio_detail_modal.php'; ?>

    <script src="<?= \App\Config\App::asset('/js/app.js?v=' . time()) ?>"></script>
    <script>
    // Strict Anti-BFCache & Logout Guard
    window.addEventListener('pageshow', function(e) {
        if (e.persisted || (window.performance && window.performance.navigation && window.performance.navigation.type === 2)) {
            window.location.reload();
        }
    });
    </script>
</body>
</html>

