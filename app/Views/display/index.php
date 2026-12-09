<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="format-detection" content="telephone=no, date=no, address=no, email=no">
    <title><?= htmlspecialchars($title ?? 'Layar Monitor Antrean Pasien - TV Ruang Tunggu') ?></title>
    
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        :root {
            --primary: #059669;
            --primary-dark: #047857;
            --accent: #0284c7;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; }
        
        /* Bright Mode Styles (Default) */
        body.theme-light {
            background: #f1f5f9;
            color: #0f172a;
        }
        body.theme-light .tv-header {
            background: #ffffff;
            border-bottom: 2px solid #e2e8f0;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
        }
        body.theme-light .tv-title { color: #0f172a; }
        body.theme-light .tv-clock { color: #059669; }
        body.theme-light .tv-panel {
            background: #ffffff;
            border: 2px solid #e2e8f0;
            box-shadow: 0 10px 15px -3px rgba(0,0,0,0.05);
        }
        body.theme-light .tv-card-bed-empty {
            background: #ffffff;
            border: 2px dashed #cbd5e1;
        }
        body.theme-light .tv-card-bed-called {
            background: #fff1f2;
            border: 3px solid #f43f5e;
            box-shadow: 0 10px 25px -5px rgba(244,63,94,0.25);
        }
        body.theme-light .tv-card-bed-occupied {
            background: #f0fdf4;
            border: 2.5px solid #10b981;
            box-shadow: 0 8px 20px -4px rgba(16,185,129,0.18);
        }
        body.theme-light .tv-queue-card {
            background: #ffffff;
            border: 1.5px solid #e2e8f0;
            box-shadow: 0 2px 4px rgba(0,0,0,0.03);
        }
        body.theme-light .tv-queue-card:hover {
            border-color: #10b981;
            box-shadow: 0 4px 6px -1px rgba(16,185,129,0.1);
        }
        body.theme-light .tv-col-online { background: #f0f9ff; border: 1.5px solid #bae6fd; }
        body.theme-light .tv-col-walkin { background: #fffbeb; border: 1.5px solid #fde68a; }
        body.theme-light .tv-col-online-title { color: #0369a1; }
        body.theme-light .tv-col-walkin-title { color: #b45309; }
        body.theme-light .tv-spotlight-called {
            background: linear-gradient(135deg, #ffe4e6 0%, #fecdd3 100%);
            border: 2.5px solid #fb7185;
            color: #9f1239;
        }
        body.theme-light .tv-spotlight-idle {
            background: #f8fafc;
            border: 1.5px solid #e2e8f0;
            color: #475569;
        }

        /* Dark Mode Styles */
        body.theme-dark {
            background: #090d16;
            color: #f8fafc;
        }
        body.theme-dark .tv-header {
            background: #0f172a;
            border-bottom: 1px solid #1e293b;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.3);
        }
        body.theme-dark .tv-title { color: #ffffff; }
        body.theme-dark .tv-clock { color: #34d399; }
        body.theme-dark .tv-panel {
            background: #0f172a;
            border: 1px solid #1e293b;
        }
        body.theme-dark .tv-card-bed-empty {
            background: #0d1322;
            border: 2px dashed #1e293b;
        }
        body.theme-dark .tv-card-bed-called {
            background: #2a0b12;
            border: 2.5px solid #f43f5e;
            box-shadow: 0 10px 25px -5px rgba(244,63,94,0.35);
        }
        body.theme-dark .tv-card-bed-occupied {
            background: #06231a;
            border: 2px solid #059669;
            box-shadow: 0 8px 20px -4px rgba(5,150,105,0.25);
        }
        body.theme-dark .tv-queue-card {
            background: #0b1120;
            border: 1px solid #1e293b;
        }
        body.theme-dark .tv-col-online { background: rgba(14, 165, 233, 0.08); border: 1px solid rgba(56, 189, 248, 0.25); }
        body.theme-dark .tv-col-walkin { background: rgba(245, 158, 11, 0.08); border: 1px solid rgba(251, 191, 36, 0.25); }
        body.theme-dark .tv-col-online-title { color: #38bdf8; }
        body.theme-dark .tv-col-walkin-title { color: #fbbf24; }
        body.theme-dark .tv-spotlight-called {
            background: linear-gradient(135deg, #380d17 0%, #4c111e 100%);
            border: 2px solid #f43f5e;
            color: #fecdd3;
        }
        body.theme-dark .tv-spotlight-idle {
            background: #0d1322;
            border: 1px solid #1e293b;
            color: #94a3b8;
        }

        /* Pulse Calling Animation */
        .pulse-calling {
            animation: pulse-border 1.5s infinite;
        }
        @keyframes pulse-border {
            0% { box-shadow: 0 0 0 0 rgba(244, 63, 94, 0.7); }
            70% { box-shadow: 0 0 0 16px rgba(244, 63, 94, 0); }
            100% { box-shadow: 0 0 0 0 rgba(244, 63, 94, 0); }
        }

        /* Occupied Glow */
        .glow-occupied {
            box-shadow: 0 0 15px rgba(16, 185, 129, 0.15);
        }

        /* Marquee */
        .marquee-track {
            overflow: hidden;
            white-space: nowrap;
            background: #059669;
            color: #ffffff;
            padding: 0.65rem 0;
            border-top: 3px solid #047857;
            box-shadow: 0 -2px 10px rgba(0,0,0,0.05);
        }
        .marquee-text {
            display: inline-block;
            padding-left: 100%;
            animation: marquee 35s linear infinite;
            font-size: 1.1rem;
            font-weight: 700;
            letter-spacing: 0.02em;
        }
        @keyframes marquee {
            0% { transform: translate(0, 0); }
            100% { transform: translate(-100%, 0); }
        }
    </style>
</head>
<body class="theme-light flex flex-col justify-between min-h-screen">

    <!-- Top Header Bar (Elegan & Jelas untuk TV Monitor 1080p / 4K) -->
    <header class="tv-header px-4 lg:px-8 py-3 flex flex-col md:flex-row items-center justify-between gap-4 transition-colors">
        <div class="flex items-center gap-4">
            <img src="<?= \App\Config\App::asset('/images/logo.jpg') ?>" alt="Logo Klinik" class="w-14 h-14 rounded-full border-2 border-emerald-500 shadow-md object-cover flex-shrink-0">
            <div>
                <h1 class="tv-title text-2xl lg:text-3xl font-black tracking-tight"><?= htmlspecialchars($clinicName) ?></h1>
                <div class="flex items-center gap-2 mt-0.5 flex-wrap">
                    <span class="text-emerald-700 dark:text-emerald-400 font-bold text-sm">👩‍⚕️ Dokter Terapis: <?= htmlspecialchars($therapistName) ?></span>
                    <span class="text-slate-400">|</span>
                    <span class="bg-emerald-100 text-emerald-800 text-xs px-2.5 py-0.5 rounded-full font-extrabold border border-emerald-300">
                        ⚡ Monitor 8 Bed Terapi Akupunktur
                    </span>
                </div>
            </div>
        </div>

        <!-- Quick Summary Bed Badges & Clock -->
        <div class="flex items-center gap-4 flex-wrap justify-end">
            <div class="hidden xl:flex items-center gap-2 text-xs font-bold">
                <span class="px-3 py-1.5 rounded-xl bg-emerald-100 text-emerald-800 border border-emerald-300 flex items-center gap-1.5 shadow-sm">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-600 animate-ping"></span>
                    <strong id="badgeOccupiedCount"><?= $stats['occupied_rooms'] ?? 0 ?></strong> Di Kamar (Terapi)
                </span>
                <span class="px-3 py-1.5 rounded-xl bg-rose-100 text-rose-800 border border-rose-300 flex items-center gap-1.5 shadow-sm">
                    <span class="w-2.5 h-2.5 rounded-full bg-rose-600"></span>
                    <strong id="badgeCalledCount"><?= $stats['called_rooms'] ?? 0 ?></strong> Dipanggil
                </span>
                <span class="px-3 py-1.5 rounded-xl bg-slate-100 text-slate-700 border border-slate-300 flex items-center gap-1.5 shadow-sm">
                    <span class="w-2.5 h-2.5 rounded-full bg-slate-400"></span>
                    <strong id="badgeEmptyCount"><?= $stats['empty_rooms'] ?? 8 ?></strong> Bed Kosong
                </span>
            </div>

            <!-- Controls (Theme & Voice Audio) -->
            <div class="flex items-center gap-2">
                <button id="themeToggleBtn" onclick="toggleTheme()" class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-200 border border-slate-300 dark:border-slate-700 rounded-xl text-xs font-bold flex items-center gap-1.5 transition shadow-sm" title="Ubah Tema Tampilan">
                    <span id="themeIcon">☀️</span> <span id="themeText">Tema</span>
                </button>

                <button id="enableAudioBtn" onclick="enableAudio()" class="px-3.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-extrabold flex items-center gap-1.5 transition shadow-md">
                    🔊 <span id="audioBtnText">Suara Panggilan</span>
                </button>
            </div>

            <!-- Digital Clock & Date -->
            <div class="text-right pl-3 border-l-2 border-slate-200 dark:border-slate-700">
                <div id="liveClock" class="tv-clock text-2xl lg:text-3xl font-black tracking-widest font-mono">00:00:00</div>
                <div class="text-slate-500 text-[11px] font-bold uppercase tracking-wider"><?= htmlspecialchars($todayDate) ?></div>
            </div>
        </div>
    </header>

    <!-- Prominent Spotlight Announcement Bar -->
    <div class="px-4 lg:px-7 pt-4">
        <div id="callingSpotlight" class="rounded-2xl p-3.5 lg:p-4 transition-all duration-300 flex items-center justify-between gap-4 flex-nowrap <?= $latestCalled ? 'tv-spotlight-called pulse-calling' : 'tv-spotlight-idle' ?>">
            <div class="flex items-center gap-3.5 min-w-0 flex-1">
                <span id="spotlightIcon" class="text-3xl lg:text-4xl flex-shrink-0"><?= $latestCalled ? '📢' : '🌿' ?></span>
                <div class="min-w-0 flex-1">
                    <div id="spotlightTitle" class="font-black text-xs sm:text-sm lg:text-base uppercase tracking-wider flex items-center gap-2 truncate">
                        <?php if ($latestCalled): ?>
                            <span class="bg-rose-600 text-white px-2.5 py-0.5 rounded-full text-xs font-black animate-pulse flex-shrink-0">PANGGILAN AKTIF</span>
                            <span class="truncate">NOMOR ANTREAN DIPANGGIL ➔ SILAKAN MENUJU BED TINDAKAN</span>
                        <?php else: ?>
                            <span class="truncate">NOMOR ANTREAN &amp; STATUS BED TINDAKAN</span>
                        <?php endif; ?>
                    </div>
                    <div id="spotlightSubtitle" class="text-sm sm:text-base lg:text-lg font-bold mt-0.5 truncate text-slate-700 dark:text-slate-300">
                        <?php if ($latestCalled): ?>
                            Nomor Antrean <span class="font-mono text-xl sm:text-2xl text-rose-700 dark:text-rose-400 font-black underline"><?= htmlspecialchars($latestCalled['queue_number']) ?></span>: <strong><?= htmlspecialchars($latestCalled['patient_name']) ?></strong> ➔ Silakan Masuk ke <span class="text-emerald-700 dark:text-emerald-400 font-black">[<?= htmlspecialchars($latestCalled['room_name']) ?>]</span>
                        <?php else: ?>
                            Klinik menerapkan sistem 8 Bed Tindakan Akupunktur. Pasien yang dipanggil silakan langsung menuju nomor bed masing-masing.
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="flex items-center gap-2 text-xs font-extrabold flex-shrink-0">
                <span id="spotlightStatusTag" class="px-3 py-1 rounded-full border text-xs uppercase <?= $latestCalled ? 'bg-rose-600 text-white border-rose-700' : 'bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-300' ?>">
                    <?= $latestCalled ? 'SEDANG MEMANGGIL' : 'STANDBY' ?>
                </span>
            </div>
        </div>
    </div>

    <!-- Main TV Screen Content: 8 Beds Grid on Left (7 cols) + Waiting List on Right (5 cols) -->
    <main class="flex-1 p-4 lg:p-7 grid grid-cols-12 gap-5 lg:gap-6 items-stretch">
        
        <!-- LEFT 7 COLS: 8 TREATMENT BEDS & ROOM OCCUPANCY MONITOR -->
        <div class="col-span-12 lg:col-span-8 xl:col-span-8 flex flex-col">
            <div class="tv-panel rounded-3xl p-5 lg:p-6 flex-1 flex flex-col transition-all">
                
                <div class="flex items-center justify-between gap-3 pb-3 mb-4 border-b border-slate-200 dark:border-slate-800 flex-wrap">
                    <div class="flex items-center gap-3">
                        <span class="w-10 h-10 rounded-xl bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300 flex items-center justify-center font-bold text-xl flex-shrink-0">🛏️</span>
                        <div>
                            <h2 class="text-xl lg:text-2xl font-black tracking-tight text-slate-900 dark:text-white">STATUS 8 BED TINDAKAN</h2>
                            <p class="text-xs text-slate-500 font-semibold">Pantau siapa di bed mana, pasien yang masih tindakan di dalam, dan bed yang tersedia.</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-bold px-3 py-1 bg-emerald-50 dark:bg-emerald-950 text-emerald-700 dark:text-emerald-300 border border-emerald-300 dark:border-emerald-800 rounded-full">
                            Kapasitas: 8 Bed per Sesi
                        </span>
                    </div>
                </div>

                <!-- 8 Beds Grid (4 Cols x 2 Rows on Large Screens, 2 Cols on Tablet/Mobile) -->
                <div id="roomsGridContainer" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3.5 lg:gap-4 flex-1">
                    <?php foreach ($rooms as $rm): ?>
                        <?php
                            $st = $rm['status']; // 'empty', 'called', 'in_progress'
                            $p = $rm['patient'];
                            $displayName = $rm['display_name'] ?? \App\Services\SingleTherapistSchedulingService::formatBedDisplayName($rm['room_name'], $rm['room_id']);
                            
                            $cardClass = 'tv-card-bed-empty';
                            $badgeClass = 'bg-slate-100 text-slate-600 border-slate-300';
                            $badgeText = '🟢 KOSONG';
                            $pulseClass = '';

                            if ($st === 'called') {
                                $cardClass = 'tv-card-bed-called pulse-calling';
                                $badgeClass = 'bg-rose-600 text-white border-rose-700 animate-pulse';
                                $badgeText = '📢 DIPANGGIL';
                            } elseif ($st === 'in_progress') {
                                $cardClass = 'tv-card-bed-occupied glow-occupied';
                                $badgeClass = 'bg-emerald-600 text-white border-emerald-700';
                                $badgeText = '🔵 DI KAMAR';
                            }
                        ?>
                        <div class="bed-card <?= $cardClass ?> rounded-2xl p-3.5 flex flex-col justify-between transition-all duration-300 relative overflow-hidden" data-room-id="<?= $rm['room_id'] ?>">
                            <!-- Bed Header -->
                            <div class="flex items-center justify-between gap-2 pb-2 border-b border-slate-200/80 dark:border-slate-800">
                                <div class="flex items-center gap-2 min-w-0 flex-1">
                                    <span class="w-7 h-7 rounded-lg bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300 flex items-center justify-center font-bold text-xs flex-shrink-0">🛏️</span>
                                    <span class="font-mono font-black text-sm lg:text-base text-slate-900 dark:text-white tracking-tight truncate whitespace-nowrap" title="<?= htmlspecialchars($rm['room_name']) ?>"><?= htmlspecialchars($displayName) ?></span>
                                </div>
                                <span class="text-[10px] uppercase font-black px-2 py-0.5 rounded-full border shadow-sm flex-shrink-0 whitespace-nowrap <?= $badgeClass ?>">
                                    <?= $badgeText ?>
                                </span>
                            </div>

                            <!-- Bed Body (Patient Occupant Info) -->
                            <div class="my-auto py-3 text-center">
                                <?php if ($p): ?>
                                    <div class="font-mono text-4xl lg:text-5xl font-black tracking-tight <?= $st === 'called' ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-700 dark:text-emerald-400' ?>">
                                        <?= htmlspecialchars($p['queue_number']) ?>
                                    </div>
                                    <h4 class="font-black text-base lg:text-lg text-slate-900 dark:text-white mt-1 leading-snug truncate" title="<?= htmlspecialchars($p['patient_name']) ?>">
                                        <?= htmlspecialchars($p['patient_name']) ?>
                                    </h4>
                                    <div class="flex items-center justify-center gap-1.5 mt-1.5 flex-wrap">
                                        <span class="text-[11px] font-mono font-bold bg-white/80 dark:bg-black/30 px-2 py-0.5 rounded border border-slate-200 dark:border-slate-700">
                                            ⏰ <?= substr($p['start_time'], 0, 5) ?> - <?= substr($p['end_time'], 0, 5) ?>
                                        </span>
                                        <?php if ($p['registration_source'] === 'walk_in'): ?>
                                            <span class="text-[10px] bg-amber-100 text-amber-900 border border-amber-300 px-1.5 py-0.5 rounded font-extrabold">Walk-in</span>
                                        <?php elseif ($p['registration_source'] === 'whatsapp'): ?>
                                            <span class="text-[10px] bg-emerald-100 text-emerald-900 border border-emerald-300 px-1.5 py-0.5 rounded font-extrabold">WA</span>
                                        <?php else: ?>
                                            <span class="text-[10px] bg-sky-100 text-sky-900 border border-sky-300 px-1.5 py-0.5 rounded font-extrabold">Web</span>
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="py-2">
                                        <span class="text-3xl block text-slate-300 dark:text-slate-600 mb-1">🛏️</span>
                                        <div class="text-xs font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Bed Kosong</div>
                                        <div class="text-[11px] text-slate-400 dark:text-slate-500 mt-0.5">Siap digunakan</div>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Bed Footer Note -->
                            <div class="pt-2 border-t border-slate-200/60 dark:border-slate-800 text-[10px] font-bold text-center">
                                <?php if ($st === 'called'): ?>
                                    <span class="text-rose-600 dark:text-rose-400 font-extrabold animate-pulse">📢 Pasien Dipanggil Masuk</span>
                                <?php elseif ($st === 'in_progress'): ?>
                                    <span class="text-emerald-700 dark:text-emerald-400 font-extrabold">🩺 Masih di Kamar (Terapi)</span>
                                <?php else: ?>
                                    <span class="text-slate-400">Tersedia untuk Sesi</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Footer Summary Bar -->
                <div class="mt-4 pt-3 border-t border-slate-200 dark:border-slate-800 text-xs text-slate-500 font-bold flex items-center justify-between flex-wrap gap-2">
                    <span>⚡ Setiap bed dilengkapi lampu TDP inframerah & jarum steril filiform disposable</span>
                    <span class="text-emerald-700 dark:text-emerald-400">Dokter Spesialis Akupunktur Medik supervisi langsung</span>
                </div>

            </div>
        </div>

        <!-- RIGHT 4-5 COLS: WAITING LIST IN THE LOBBY (SPLIT ONLINE VS WALK-IN) -->
        <div class="col-span-12 lg:col-span-4 xl:col-span-4 flex flex-col">
            <div class="tv-panel rounded-3xl p-5 lg:p-6 flex-1 flex flex-col transition-all">
                
                <div class="flex items-center justify-between gap-3 pb-3 mb-4 border-b border-slate-200 dark:border-slate-800 flex-wrap">
                    <div class="flex items-center gap-2.5">
                        <span class="w-9 h-9 rounded-xl bg-sky-100 text-sky-800 dark:bg-sky-950 dark:text-sky-300 flex items-center justify-center font-bold text-lg flex-shrink-0">📋</span>
                        <div>
                            <h2 class="text-lg lg:text-xl font-black tracking-tight text-slate-900 dark:text-white">DAFTAR TUNGGU BERIKUTNYA</h2>
                            <p class="text-[11px] text-slate-500 font-semibold">Menunggu giliran di ruang tunggu</p>
                        </div>
                    </div>
                    <span id="waitingCount" class="bg-emerald-600 text-white text-xs px-3 py-1 rounded-full font-black shadow-sm whitespace-nowrap">
                        <?= count($waitingList) ?> Menunggu
                    </span>
                </div>

                <?php
                    $onlineList = array_values(array_filter($waitingList, fn($w) => ($w['registration_source'] ?? '') !== 'walk_in'));
                    $walkinList = array_values(array_filter($waitingList, fn($w) => ($w['registration_source'] ?? '') === 'walk_in'));

                    $renderQueueCard = function (array $w, string $variant): string {
                        $st = $w['appointment_status'] ?? 'waiting';
                        $stBadge = 'bg-amber-100 text-amber-900 border-amber-300';
                        $stText = '🟡 MENUNGGU';
                        if ($st === 'checked_in') {
                            $stBadge = 'bg-sky-100 text-sky-900 border-sky-300';
                            $stText = '🔵 TIBA';
                        } elseif ($st === 'booked') {
                            $stBadge = 'bg-slate-100 text-slate-800 border-slate-300';
                            $stText = '⚪ TERJADWAL';
                        }

                        $src = $w['registration_source'] ?? 'website';
                        if ($src === 'whatsapp') {
                            $chBadge = '<span class="text-[10px] bg-emerald-100 text-emerald-900 border border-emerald-300 px-1.5 py-0.5 rounded font-extrabold">WA</span>';
                        } elseif ($src === 'walk_in') {
                            $chBadge = '<span class="text-[10px] bg-amber-100 text-amber-900 border border-amber-300 px-1.5 py-0.5 rounded font-extrabold">Walk-In</span>';
                        } else {
                            $chBadge = '<span class="text-[10px] bg-sky-100 text-sky-900 border border-sky-300 px-1.5 py-0.5 rounded font-extrabold">Web</span>';
                        }

                        $numBoxClass = $variant === 'walkin'
                            ? 'bg-amber-100 border-2 border-amber-400 text-amber-950 dark:bg-amber-950 dark:text-amber-200'
                            : 'bg-sky-100 border-2 border-sky-400 text-sky-950 dark:bg-sky-950 dark:text-sky-200';

                        $qNum = htmlspecialchars($w['queue_number'] ?? 'Q');
                        $pName = htmlspecialchars($w['patient_name']);
                        $sTime = substr($w['start_time'], 0, 5);

                        return <<<HTML
                            <div class="tv-queue-card rounded-xl p-2.5 flex items-center justify-between gap-2.5 transition shadow-sm">
                                <div class="flex items-center gap-2.5 min-w-0 flex-1">
                                    <div class="{$numBoxClass} font-black font-mono text-base px-2.5 min-w-[65px] h-10 rounded-lg flex items-center justify-center shadow-sm flex-shrink-0 whitespace-nowrap">
                                        {$qNum}
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="font-black text-sm text-slate-900 dark:text-white leading-tight truncate" title="{$pName}">
                                            {$pName}
                                        </div>
                                        <div class="flex items-center gap-1.5 mt-0.5 flex-wrap">
                                            <span class="font-mono text-[11px] text-emerald-700 dark:text-emerald-400 font-bold whitespace-nowrap">
                                                ⏰ {$sTime} WIB
                                            </span>
                                            {$chBadge}
                                        </div>
                                    </div>
                                </div>
                                <span class="font-black px-2 py-0.5 rounded-full border text-[10px] uppercase tracking-wide whitespace-nowrap flex-shrink-0 {$stBadge}">
                                    {$stText}
                                </span>
                            </div>
                        HTML;
                    };
                ?>

                <!-- Split Container: Online vs Walk-in -->
                <div class="flex-1 flex flex-col gap-3 min-h-0">
                    <!-- Online Queue -->
                    <div class="tv-col-online rounded-2xl p-3 flex flex-col flex-1 min-h-[180px]">
                        <div class="flex items-center justify-between gap-2 pb-2 mb-2 border-b border-sky-200/70 dark:border-sky-800">
                            <span class="tv-col-online-title text-xs font-black tracking-tight flex items-center gap-1">
                                <span>🌐</span> ANTREAN ONLINE
                            </span>
                            <span id="onlineWaitingCount" class="bg-sky-600 text-white text-[10px] px-2 py-0.5 rounded-full font-black">
                                <?= count($onlineList) ?> Pasien
                            </span>
                        </div>
                        <div id="onlineWaitingContainer" class="flex-1 overflow-y-auto space-y-2 pr-0.5" style="max-height: 240px;">
                            <?php if (empty($onlineList)): ?>
                                <div class="text-center py-6 text-slate-400 text-xs font-bold">
                                    Belum ada antrean Online menunggu
                                </div>
                            <?php else: ?>
                                <?php foreach ($onlineList as $w): ?>
                                    <?= $renderQueueCard($w, 'online') ?>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Walk-in Queue -->
                    <div class="tv-col-walkin rounded-2xl p-3 flex flex-col flex-1 min-h-[160px]">
                        <div class="flex items-center justify-between gap-2 pb-2 mb-2 border-b border-amber-200/70 dark:border-amber-800">
                            <span class="tv-col-walkin-title text-xs font-black tracking-tight flex items-center gap-1">
                                <span>🚶</span> ANTREAN WALK-IN
                            </span>
                            <span id="walkinWaitingCount" class="bg-amber-600 text-white text-[10px] px-2 py-0.5 rounded-full font-black">
                                <?= count($walkinList) ?> Pasien
                            </span>
                        </div>
                        <div id="walkinWaitingContainer" class="flex-1 overflow-y-auto space-y-2 pr-0.5" style="max-height: 200px;">
                            <?php if (empty($walkinList)): ?>
                                <div class="text-center py-6 text-slate-400 text-xs font-bold">
                                    Belum ada antrean Walk-in menunggu
                                </div>
                            <?php else: ?>
                                <?php foreach ($walkinList as $w): ?>
                                    <?= $renderQueueCard($w, 'walkin') ?>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

            </div>
        </div>

    </main>

    <!-- Bottom Marquee Announcement -->
    <div class="marquee-track">
        <div class="marquee-text">
            🌿 Selamat Datang di <?= htmlspecialchars($clinicName) ?>. • Tersedia 8 Bed Terapi Akupunktur Medik modern & higienis. • Pasien yang dipanggil silakan langsung menuju nomor bed tindakan masing-masing. • Pendaftaran online dibuka 24 jam via Website & WhatsApp Chatbot resmi. Terima kasih atas kerja sama Anda. 🌿
        </div>
    </div>

    <!-- JavaScript: Live Polling Display Data, Voice TTS & Theme Toggle -->
    <script>
        let audioAllowed = false;
        let lastCalledKey = '<?= $latestCalled ? ($latestCalled['queue_number'] . '-' . $latestCalled['room_id']) : '' ?>';

        // 1. Theme Toggle (Terang / Gelap) with localStorage
        function initTheme() {
            const saved = localStorage.getItem('tv_theme') || 'light';
            setTheme(saved);
        }

        function setTheme(mode) {
            const body = document.body;
            const icon = document.getElementById('themeIcon');
            const txt = document.getElementById('themeText');
            if (mode === 'dark') {
                body.classList.remove('theme-light');
                body.classList.add('theme-dark');
                if (icon) icon.textContent = '🌙';
                if (txt) txt.textContent = 'Gelap';
            } else {
                body.classList.remove('theme-dark');
                body.classList.add('theme-light');
                if (icon) icon.textContent = '☀️';
                if (txt) txt.textContent = 'Terang';
            }
            localStorage.setItem('tv_theme', mode);
        }

        function toggleTheme() {
            const isDark = document.body.classList.contains('theme-dark');
            setTheme(isDark ? 'light' : 'dark');
        }

        initTheme();

        // 2. Digital Clock
        function updateClock() {
            const now = new Date();
            const h = String(now.getHours()).padStart(2, '0');
            const m = String(now.getMinutes()).padStart(2, '0');
            const s = String(now.getSeconds()).padStart(2, '0');
            document.getElementById('liveClock').textContent = `${h}:${m}:${s}`;
        }
        setInterval(updateClock, 1000);
        updateClock();

        // 3. Audio Chime & Speech Synthesis
        function enableAudio() {
            audioAllowed = true;
            document.getElementById('audioBtnText').textContent = 'Suara Aktif';
            document.getElementById('enableAudioBtn').classList.remove('bg-emerald-600');
            document.getElementById('enableAudioBtn').classList.add('bg-teal-700');
            playBellChime();
        }

        function playBellChime() {
            try {
                const ctx = new (window.AudioContext || window.webkitAudioContext)();
                if (ctx.state === 'suspended') ctx.resume();
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(587.33, ctx.currentTime); // D5
                osc.frequency.exponentialRampToValueAtTime(880, ctx.currentTime + 0.18); // A5
                gain.gain.setValueAtTime(0.25, ctx.currentTime);
                gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.85);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start();
                osc.stop(ctx.currentTime + 0.85);
            } catch (e) {
                console.error(e);
            }
        }

        function announceQueueWithRoom(queueNumber, patientName, roomName) {
            if (!audioAllowed) return;
            playBellChime();
            setTimeout(() => {
                if ('speechSynthesis' in window) {
                    window.speechSynthesis.cancel();
                    const cleanRoom = roomName || 'Bed 01';
                    const text = `Nomor antrean, ${queueNumber}. Pasien ${patientName}. Silakan menuju ke ${cleanRoom} untuk tindakan terapi.`;
                    const utterance = new SpeechSynthesisUtterance(text);
                    utterance.lang = 'id-ID';
                    utterance.rate = 0.9;
                    utterance.pitch = 1.0;
                    window.speechSynthesis.speak(utterance);
                }
            }, 800);
        }

        // Clean Bed Display Formatter for TV Cards
        function formatBedDisplayName(name, id) {
            if (!name) return `Bed ${String(id || 1).padStart(2, '0')}`;
            const idNum = String(id || 1).padStart(2, '0');
            const hasVip = /VIP/i.test(name);
            const bedMatch = name.match(/Bed\s*0?(\d+)/i);
            const parenMatch = name.match(/\(([^)]+)\)/);

            if (bedMatch) {
                const num = String(bedMatch[1]).padStart(2, '0');
                if (parenMatch) {
                    let alias = parenMatch[1].trim();
                    if (hasVip && !/VIP/i.test(alias)) alias = 'VIP ' + alias;
                    return `Bed ${num} • ${alias}`;
                }
                return hasVip ? `Bed ${num} • VIP` : `Bed ${num}`;
            }
            if (parenMatch) {
                let alias = parenMatch[1].trim();
                if (hasVip && !/VIP/i.test(alias)) alias = 'VIP ' + alias;
                return `Bed ${idNum} • ${alias}`;
            }
            if (hasVip) return `Bed ${idNum} • VIP`;
            return name.length > 16 ? `Bed ${idNum}` : name;
        }

        // Helper: Escape HTML
        function escapeHtml(str) {
            return String(str ?? '').replace(/[&<>"']/g, s => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
            }[s]));
        }

        // 4. Live Polling Display Data every 3.5 seconds
        async function fetchDisplayData() {
            try {
                const res = await fetch('<?= \App\Config\App::baseUrl('/api/display-data') ?>');
                if (!res.ok) return;
                const data = await res.json();
                if (!data.success) return;

                // Update Stats
                if (data.stats) {
                    const occEl = document.getElementById('badgeOccupiedCount');
                    const calEl = document.getElementById('badgeCalledCount');
                    const empEl = document.getElementById('badgeEmptyCount');
                    if (occEl) occEl.textContent = data.stats.occupied_rooms ?? 0;
                    if (calEl) calEl.textContent = data.stats.called_rooms ?? 0;
                    if (empEl) empEl.textContent = data.stats.empty_rooms ?? 8;
                }

                // Update Calling Spotlight Banner
                const spotlight = document.getElementById('callingSpotlight');
                const spotIcon = document.getElementById('spotlightIcon');
                const spotTitle = document.getElementById('spotlightTitle');
                const spotSub = document.getElementById('spotlightSubtitle');
                const spotTag = document.getElementById('spotlightStatusTag');

                const called = data.latest_called;

                if (called) {
                    spotlight.className = 'rounded-2xl p-3.5 lg:p-4 transition-all duration-300 flex items-center justify-between gap-4 flex-nowrap tv-spotlight-called pulse-calling';
                    spotIcon.textContent = '📢';
                    spotTitle.innerHTML = `<span class="bg-rose-600 text-white px-2.5 py-0.5 rounded-full text-xs font-black animate-pulse flex-shrink-0">PANGGILAN AKTIF</span> <span class="truncate">Pasien Silakan Masuk ke Kamar Tindakan</span>`;
                    spotSub.innerHTML = `Nomor Antrean <span class="font-mono text-xl sm:text-2xl text-rose-700 dark:text-rose-400 font-black underline">${escapeHtml(called.queue_number)}</span>: <strong>${escapeHtml(called.patient_name)}</strong> ➔ Silakan Masuk ke <span class="text-emerald-700 dark:text-emerald-400 font-black">[${escapeHtml(called.room_name)}]</span>`;
                    spotTag.textContent = 'SEDANG MEMANGGIL';
                    spotTag.className = 'px-3 py-1 rounded-full border text-xs uppercase bg-rose-600 text-white border-rose-700';

                    // Announce voice if this call is new
                    const currentKey = `${called.queue_number}-${called.room_id}`;
                    if (currentKey !== lastCalledKey) {
                        lastCalledKey = currentKey;
                        announceQueueWithRoom(called.queue_number, called.patient_name, called.room_name);
                    }
                } else {
                    spotlight.className = 'rounded-2xl p-3.5 lg:p-4 transition-all duration-300 flex items-center justify-between gap-4 flex-nowrap tv-spotlight-idle';
                    spotIcon.textContent = '🌿';
                    spotTitle.innerHTML = `<span class="truncate">NOMOR ANTREAN &amp; STATUS BED TINDAKAN</span>`;
                    spotSub.innerHTML = `Klinik menerapkan sistem 8 Bed Tindakan Akupunktur. Pasien yang dipanggil silakan langsung menuju nomor bed masing-masing.`;
                    spotTag.textContent = 'STANDBY';
                    spotTag.className = 'px-3 py-1 rounded-full border text-xs uppercase bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-300';
                }

                // Render 8 Rooms / Beds Grid
                const roomsContainer = document.getElementById('roomsGridContainer');
                if (roomsContainer && data.rooms) {
                    roomsContainer.innerHTML = data.rooms.map(rm => {
                        const st = rm.status; // 'empty', 'called', 'in_progress'
                        const p = rm.patient;

                        let cardClass = 'tv-card-bed-empty';
                        let badgeClass = 'bg-slate-100 text-slate-600 border-slate-300';
                        let badgeText = '🟢 KOSONG';

                        if (st === 'called') {
                            cardClass = 'tv-card-bed-called pulse-calling';
                            badgeClass = 'bg-rose-600 text-white border-rose-700 animate-pulse';
                            badgeText = '📢 DIPANGGIL';
                        } else if (st === 'in_progress') {
                            cardClass = 'tv-card-bed-occupied glow-occupied';
                            badgeClass = 'bg-emerald-600 text-white border-emerald-700';
                            badgeText = '🔵 DI KAMAR';
                        }

                        const rawLabel = rm.room_name || rm.room_code || 'Bed';
                        const bedLabel = rm.display_name || formatBedDisplayName(rawLabel, rm.room_id);

                        let bodyHtml = '';
                        if (p) {
                            let srcBadge = '<span class="text-[10px] bg-sky-100 text-sky-900 border border-sky-300 px-1.5 py-0.5 rounded font-extrabold">Web</span>';
                            if (p.registration_source === 'walk_in') {
                                srcBadge = '<span class="text-[10px] bg-amber-100 text-amber-900 border border-amber-300 px-1.5 py-0.5 rounded font-extrabold">Walk-in</span>';
                            } else if (p.registration_source === 'whatsapp') {
                                srcBadge = '<span class="text-[10px] bg-emerald-100 text-emerald-900 border border-emerald-300 px-1.5 py-0.5 rounded font-extrabold">WA</span>';
                            }

                            const numColor = st === 'called' ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-700 dark:text-emerald-400';

                            bodyHtml = `
                                <div class="font-mono text-3xl sm:text-4xl lg:text-5xl font-black tracking-tight ${numColor}">
                                    ${escapeHtml(p.queue_number)}
                                </div>
                                <h4 class="font-black text-sm sm:text-base lg:text-lg text-slate-900 dark:text-white mt-1 leading-snug truncate" title="${escapeHtml(p.patient_name)}">
                                    ${escapeHtml(p.patient_name)}
                                </h4>
                                <div class="flex items-center justify-center gap-1.5 mt-1.5 flex-wrap">
                                    <span class="text-[11px] font-mono font-bold bg-white/80 dark:bg-black/30 px-2 py-0.5 rounded border border-slate-200 dark:border-slate-700">
                                        ⏰ ${escapeHtml((p.start_time || '').substring(0, 5))} - ${escapeHtml((p.end_time || '').substring(0, 5))}
                                    </span>
                                    ${srcBadge}
                                </div>
                            `;
                        } else {
                            bodyHtml = `
                                <div class="py-2">
                                    <span class="text-3xl block text-slate-300 dark:text-slate-600 mb-1">🛏️</span>
                                    <div class="text-xs font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Bed Kosong</div>
                                    <div class="text-[11px] text-slate-400 dark:text-slate-500 mt-0.5">Siap digunakan</div>
                                </div>
                            `;
                        }

                        let footerNote = '<span class="text-slate-400">Tersedia untuk Sesi</span>';
                        if (st === 'called') {
                            footerNote = '<span class="text-rose-600 dark:text-rose-400 font-extrabold animate-pulse">📢 Pasien Dipanggil Masuk</span>';
                        } else if (st === 'in_progress') {
                            footerNote = '<span class="text-emerald-700 dark:text-emerald-400 font-extrabold">🩺 Masih di Kamar (Terapi)</span>';
                        }

                        return `
                            <div class="bed-card ${cardClass} rounded-2xl p-3.5 flex flex-col justify-between transition-all duration-300 relative overflow-hidden" data-room-id="${rm.room_id}">
                                <div class="flex items-center justify-between gap-2 pb-2 border-b border-slate-200/80 dark:border-slate-800">
                                    <div class="flex items-center gap-2 min-w-0 flex-1">
                                        <span class="w-7 h-7 rounded-lg bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300 flex items-center justify-center font-bold text-xs flex-shrink-0">🛏️</span>
                                        <span class="font-mono font-black text-sm lg:text-base text-slate-900 dark:text-white tracking-tight truncate whitespace-nowrap" title="${escapeHtml(rawLabel)}">${escapeHtml(bedLabel)}</span>
                                    </div>
                                    <span class="text-[10px] uppercase font-black px-2 py-0.5 rounded-full border shadow-sm flex-shrink-0 whitespace-nowrap ${badgeClass}">
                                        ${badgeText}
                                    </span>
                                </div>

                                <div class="my-auto py-3 text-center">
                                    ${bodyHtml}
                                </div>

                                <div class="pt-2 border-t border-slate-200/60 dark:border-slate-800 text-[10px] font-bold text-center">
                                    ${footerNote}
                                </div>
                            </div>
                        `;
                    }).join('');
                }

                // Render Waiting List (Online vs Walk-in)
                const list = data.waiting_list || [];
                const onlineItems = list.filter(item => (item.queue_type || item.registration_source) !== 'walk_in');
                const walkinItems = list.filter(item => (item.queue_type || item.registration_source) === 'walk_in');

                const waitingCountEl = document.getElementById('waitingCount');
                const onlineCountEl = document.getElementById('onlineWaitingCount');
                const walkinCountEl = document.getElementById('walkinWaitingCount');

                if (waitingCountEl) waitingCountEl.textContent = list.length + ' Menunggu';
                if (onlineCountEl) onlineCountEl.textContent = onlineItems.length + ' Pasien';
                if (walkinCountEl) walkinCountEl.textContent = walkinItems.length + ' Pasien';

                function renderWaitCard(item, variant) {
                    const st = item.appointment_status || 'waiting';
                    let stBadge = 'bg-amber-100 text-amber-900 border-amber-300';
                    let stText = '🟡 MENUNGGU';
                    if (st === 'checked_in') {
                        stBadge = 'bg-sky-100 text-sky-900 border-sky-300';
                        stText = '🔵 TIBA';
                    } else if (st === 'booked') {
                        stBadge = 'bg-slate-100 text-slate-800 border-slate-300';
                        stText = '⚪ TERJADWAL';
                    }

                    let chBadge = '<span class="text-[10px] bg-sky-100 text-sky-900 border border-sky-300 px-1.5 py-0.5 rounded font-extrabold">Web</span>';
                    const src = item.queue_type || item.registration_source;
                    if (src === 'whatsapp') {
                        chBadge = '<span class="text-[10px] bg-emerald-100 text-emerald-900 border border-emerald-300 px-1.5 py-0.5 rounded font-extrabold">WA</span>';
                    } else if (src === 'walk_in') {
                        chBadge = '<span class="text-[10px] bg-amber-100 text-amber-900 border border-amber-300 px-1.5 py-0.5 rounded font-extrabold">Walk-In</span>';
                    }

                    const numBoxClass = variant === 'walkin'
                        ? 'bg-amber-100 border-2 border-amber-400 text-amber-950 dark:bg-amber-950 dark:text-amber-200'
                        : 'bg-sky-100 border-2 border-sky-400 text-sky-950 dark:bg-sky-950 dark:text-sky-200';

                    return `
                        <div class="tv-queue-card rounded-xl p-2.5 flex items-center justify-between gap-2.5 transition shadow-sm">
                            <div class="flex items-center gap-2.5 min-w-0 flex-1">
                                <div class="${numBoxClass} font-black font-mono text-base px-2.5 min-w-[65px] h-10 rounded-lg flex items-center justify-center shadow-sm flex-shrink-0 whitespace-nowrap">
                                    ${escapeHtml(item.queue_number || 'Q')}
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="font-black text-sm text-slate-900 dark:text-white leading-tight truncate" title="${escapeHtml(item.patient_name)}">
                                        ${escapeHtml(item.patient_name)}
                                    </div>
                                    <div class="flex items-center gap-1.5 mt-0.5 flex-wrap">
                                        <span class="font-mono text-[11px] text-emerald-700 dark:text-emerald-400 font-bold whitespace-nowrap">
                                            ⏰ ${escapeHtml((item.start_time || '').substring(0, 5))} WIB
                                        </span>
                                        ${chBadge}
                                    </div>
                                </div>
                            </div>
                            <span class="font-black px-2 py-0.5 rounded-full border text-[10px] uppercase tracking-wide whitespace-nowrap flex-shrink-0 ${stBadge}">
                                ${stText}
                            </span>
                        </div>
                    `;
                }

                const onlineCont = document.getElementById('onlineWaitingContainer');
                const walkinCont = document.getElementById('walkinWaitingContainer');

                if (onlineCont) {
                    onlineCont.innerHTML = onlineItems.length === 0
                        ? `<div class="text-center py-6 text-slate-400 text-xs font-bold">Belum ada antrean Online menunggu</div>`
                        : onlineItems.map(item => renderWaitCard(item, 'online')).join('');
                }

                if (walkinCont) {
                    walkinCont.innerHTML = walkinItems.length === 0
                        ? `<div class="text-center py-6 text-slate-400 text-xs font-bold">Belum ada antrean Walk-in menunggu</div>`
                        : walkinItems.map(item => renderWaitCard(item, 'walkin')).join('');
                }

            } catch (err) {
                console.error("Display poll error:", err);
            }
        }

        setInterval(fetchDisplayData, 3500);
    </script>
</body>
</html>
