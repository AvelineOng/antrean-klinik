<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="format-detection" content="telephone=no, date=no, address=no, email=no">
    <title><?= htmlspecialchars($title ?? 'Klinik Dr. Lenny Tandya - Akupunktur & Terapi Medik Malang') ?></title>
    
    <!-- Primary SEO Meta Tags -->
    <meta name="title" content="<?= htmlspecialchars($title ?? 'Klinik Dr. Lenny Tandya - Akupunktur & Terapi Medik Malang') ?>">
    <meta name="description" content="Klinik Akupunktur & Terapi Medik Dr. Lenny Tandya di Kota Malang. Layanan terapi tusuk jarum medis modern dan fisioterapi dengan sistem 1 pasien 1 jam. Reservasi jadwal online & WhatsApp bot.">
    <meta name="keywords" content="klinik akupunktur malang, akupunktur malang, fisioterapi malang, dr lenny tandya, terapi tusuk jarum malang, dokter spesialis akupunktur malang, klinik rinjani malang, akupuntur malang">
    <meta name="author" content="dr. Lenny Tandya, Sp.Ak">
    <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1">
    <link rel="canonical" href="https://rinjaniakupukturdanfisiomalang.com<?= htmlspecialchars(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH)) ?>">

    <!-- Open Graph / Facebook / WhatsApp Share Preview -->
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Klinik Dr. Lenny Tandya">
    <meta property="og:url" content="https://rinjaniakupukturdanfisiomalang.com<?= htmlspecialchars(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH)) ?>">
    <meta property="og:title" content="<?= htmlspecialchars($title ?? 'Klinik Dr. Lenny Tandya - Akupunktur & Terapi Medik Malang') ?>">
    <meta property="og:description" content="Layanan terapi tusuk jarum medis dan fisioterapi profesional di Kota Malang bersama dr. Lenny Tandya, Sp.Ak. Sistem reservasi antrean 1 pasien 1 jam.">
    <meta property="og:image" content="<?= \App\Config\App::asset('/images/logo.jpg') ?>">
    <meta property="og:locale" content="id_ID">

    <!-- Favicon & Apple Touch Icon -->
    <link rel="icon" type="image/jpeg" href="<?= \App\Config\App::asset('/images/logo.jpg') ?>">
    <link rel="apple-touch-icon" href="<?= \App\Config\App::asset('/images/logo.jpg') ?>">

    <!-- Structured Data (JSON-LD) for Google Search Rich Results -->
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "MedicalClinic",
      "name": "Klinik Dr. Lenny Tandya - Akupunktur & Terapi Medik",
      "url": "https://rinjaniakupukturdanfisiomalang.com",
      "logo": "https://rinjaniakupukturdanfisiomalang.com/images/logo.jpg",
      "image": "https://rinjaniakupukturdanfisiomalang.com/images/logo.jpg",
      "description": "Klinik spesialis akupunktur medik dan fisioterapi di Kota Malang oleh dr. Lenny Tandya, Sp.Ak.",
      "telephone": "+62341577006",
      "address": {
        "@type": "PostalAddress",
        "streetAddress": "Jl. Rinjani No. 16, Oro-oro Dowo, Kec. Klojen",
        "addressLocality": "Malang",
        "addressRegion": "Jawa Timur",
        "postalCode": "65119",
        "addressCountry": "ID"
      },
      "geo": {
        "@type": "GeoCoordinates",
        "latitude": -7.9717,
        "longitude": 112.6288
      },
      "hasMap": "https://share.google/4oamPpCvvjChUsNUH",
      "openingHoursSpecification": [
        {
          "@type": "OpeningHoursSpecification",
          "dayOfWeek": ["Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday"],
          "opens": "08:00",
          "closes": "17:00"
        }
      ],
      "medicalSpecialty": ["Acupuncture", "Physiotherapy"],
      "priceRange": "$$"
    }
    </script>
    
    <!-- Tailwind CSS CDN for instant modern utility classes -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        clinic: {
                            50: '#f0fdf4',
                            100: '#dcfce7',
                            200: '#bbf7d0',
                            500: '#10b981',
                            600: '#059669',
                            700: '#047857',
                            800: '#065f46',
                            900: '#064e3b'
                        }
                    }
                }
            }
        }
    </script>

    <!-- Embedded Medical Healthcare Styling (100% Immune to 404s) -->
    <style>
        :root {
            --primary: #059669;
            --primary-hover: #047857;
            --primary-light: #dcfce7;
            --bg-main: #f8fafc;
            --surface: #ffffff;
            --text-main: #0f172a;
            --text-muted: #64748b;
            --border: #e2e8f0;
            --radius-md: 10px;
            --radius-lg: 16px;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; }
        body { background-color: var(--bg-main); color: var(--text-main); min-height: 100vh; display: flex; flex-direction: column; }
        .container { width: 100%; max-width: 1200px; margin: 0 auto; padding: 0 1.25rem; }
        
        /* Navbar */
        .navbar { background: #ffffff; border-bottom: 1px solid var(--border); position: sticky; top: 0; z-index: 50; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
        .nav-inner { display: flex; align-items: center; justify-content: space-between; height: 4.5rem; }
        .brand { display: flex; align-items: center; gap: 0.75rem; text-decoration: none; color: var(--text-main); font-weight: 800; font-size: 1.2rem; }
        .brand-icon { width: 2.75rem; height: 2.75rem; background: linear-gradient(135deg, #059669, #0284c7); border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.35rem; color: white; box-shadow: 0 2px 6px rgba(5,150,105,0.3); }
        .nav-links { display: flex; align-items: center; gap: 1.25rem; list-style: none; }
        .nav-link { text-decoration: none; color: var(--text-muted); font-weight: 600; font-size: 0.925rem; padding: 0.5rem 0.75rem; border-radius: 8px; transition: all 0.2s; }
        .nav-link:hover, .nav-link.active { color: var(--primary); background: var(--primary-light); }

        /* Cards & Buttons */
        .card { background: #ffffff; border-radius: var(--radius-lg); border: 1px solid var(--border); box-shadow: 0 1px 3px rgba(0,0,0,0.05); overflow: hidden; transition: box-shadow 0.2s; }
        .card-header { padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between; }
        .card-body { padding: 1.5rem; }
        .btn { display: inline-flex; align-items: center; justify-content: center; gap: 0.5rem; font-weight: 600; font-size: 0.925rem; padding: 0.625rem 1.25rem; border-radius: 8px; border: 1px solid transparent; cursor: pointer; text-decoration: none; transition: all 0.2s; }
        .btn-primary { background: #059669; color: white; box-shadow: 0 2px 4px rgba(5,150,105,0.25); }
        .btn-primary:hover { background: #047857; color: white; }
        .btn-secondary { background: white; border-color: #cbd5e1; color: #1e293b; }
        .btn-secondary:hover { background: #f1f5f9; }
        .btn-wa { background: #25d366; color: white; box-shadow: 0 2px 6px rgba(37,211,102,0.3); }
        .btn-wa:hover { background: #1ebc59; color: white; }
        .btn-warning { background: #d97706; color: white; }
        .btn-danger { background: #dc2626; color: white; }
        .btn-sm { padding: 0.35rem 0.75rem; font-size: 0.825rem; border-radius: 6px; }

        /* Badges */
        .badge { display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.25rem 0.65rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; }
        .badge-available { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
        .badge-booked { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
        .badge-walkin { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; }
        .badge-break { background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; }
        .badge-online { background: #e0e7ff; color: #3730a3; border: 1px solid #c7d2fe; }

        /* Form Controls */
        .form-group { margin-bottom: 1.25rem; }
        .form-label { display: block; font-size: 0.875rem; font-weight: 600; margin-bottom: 0.35rem; color: #1e293b; }
        .form-control { width: 100%; padding: 0.625rem 0.875rem; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.95rem; color: #0f172a; background: white; transition: border-color 0.15s, box-shadow 0.15s; }
        .form-control:focus { outline: none; border-color: #059669; box-shadow: 0 0 0 3px rgba(5,150,105,0.15); }
        .grid-2 { display: grid; grid-template-columns: repeat(2, 1fr); gap: 1rem; }
        @media (max-width: 768px) { .grid-2 { grid-template-columns: 1fr; } }

        /* Slots Grid */
        .slots-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 1rem; }
        .slot-card { border: 2px solid #e2e8f0; border-radius: 12px; padding: 1rem; background: white; transition: all 0.2s; position: relative; }
        .slot-card.available:hover { border-color: #059669; transform: translateY(-2px); box-shadow: 0 4px 10px rgba(0,0,0,0.06); cursor: pointer; }
        .slot-card.selected { border-color: #059669 !important; background: #ecfdf5 !important; box-shadow: 0 0 0 3px rgba(5,150,105,0.3) !important; transform: translateY(-2px); }
        .room-option { border: 2px solid #e2e8f0; border-radius: 12px; padding: 1rem; cursor: pointer; display: block; transition: all 0.2s; background: white; }
        .room-option:hover { border-color: #059669; }
        .room-option.active, .room-option:has(input[type="radio"]:checked) { border-color: #059669 !important; background: #f0fdf4 !important; box-shadow: 0 0 0 2px rgba(5,150,105,0.25) !important; }
        .slot-card.booked { background: #fff5f5; border-color: #fed7d7; opacity: 0.95; }
        .slot-card.break { background: #f8fafc; border-color: #e2e8f0; opacity: 0.7; }
        .slot-card.walkin-reserved { background: #fffbeb; border-color: #fde68a; }

        /* Alert Boxes */
        .alert { padding: 1rem 1.25rem; border-radius: 10px; margin-bottom: 1.5rem; display: flex; align-items: flex-start; gap: 0.75rem; font-size: 0.925rem; }
        .alert-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; }
        .alert-error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; }
        .alert-warning { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; }

        /* WhatsApp Simulator Floating Widget */
        .wa-widget { position: fixed; bottom: 1.5rem; right: 1.5rem; z-index: 99; }
        .wa-toggle-btn { width: 3.75rem; height: 3.75rem; border-radius: 50%; background: #25d366; color: white; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 14px rgba(37,211,102,0.45); border: none; cursor: pointer; transition: transform 0.2s; }
        .wa-toggle-btn:hover { transform: scale(1.08); }
        .wa-chat-window { position: absolute; bottom: 4.5rem; right: 0; width: 380px; max-width: calc(100vw - 2rem); height: min(600px, calc(100vh - 6.5rem)); background: #efeae2; border-radius: 16px; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.2); display: none; flex-direction: column; overflow: hidden; border: 1px solid rgba(0,0,0,0.1); }
        .wa-chat-window.open { display: flex; }
        .wa-chat-header { background: #075e54; color: white; padding: 0.75rem 1rem; display: flex; align-items: center; justify-content: space-between; flex-shrink: 0; }
        .wa-chat-body { flex: 1; min-height: 0; padding: 0.85rem; overflow-y: auto; display: flex; flex-direction: column; gap: 0.65rem; }
        .wa-bubble { max-width: 88%; padding: 0.55rem 0.8rem; border-radius: 10px; font-size: 0.83rem; line-height: 1.45; overflow-wrap: anywhere; white-space: normal; }
        .wa-bubble-bot { background: white; align-self: flex-start; border-top-left-radius: 2px; box-shadow: 0 1px 2px rgba(0,0,0,0.08); color: #111b21; }
        .wa-bubble-user { background: #d9fdd3; align-self: flex-end; border-top-right-radius: 2px; box-shadow: 0 1px 2px rgba(0,0,0,0.08); color: #111b21; }
        .wa-bubble .wa-time { font-size: 0.68rem; color: #667781; text-align: right; margin-top: 0.25rem; }
        .wa-chat-footer { background: #f0f2f5; padding: 0.6rem 0.75rem; display: flex; align-items: center; gap: 0.5rem; flex-shrink: 0; }
        .wa-quick-chips { padding: 0.45rem 0.65rem; background: #f0f2f5; border-bottom: 1px solid #e2e8f0; display: flex; flex-wrap: wrap; gap: 0.35rem; flex-shrink: 0; }
        .wa-chip { background: white; border: 1px solid #cbd5e1; border-radius: 999px; padding: 0.2rem 0.55rem; font-size: 0.72rem; font-weight: 600; color: #075e54; cursor: pointer; white-space: nowrap; line-height: 1.3; }
        .wa-chip:hover { background: #ecfdf5; border-color: #10b981; }

        /* Mobile Navigation & Responsive Layouts (Public Landing Page) */
        .mobile-nav-toggle {
            display: none !important;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 0.45rem 0.75rem;
            cursor: pointer;
            color: #0f172a;
            font-size: 1.35rem;
            line-height: 1;
            transition: all 0.2s;
        }
        .mobile-nav-toggle:hover {
            background: #f1f5f9;
            border-color: #059669;
        }

        @media (max-width: 992px) {
            .mobile-nav-toggle { display: flex !important; align-items: center; justify-content: center; }
            .nav-inner { height: auto; min-height: 4.25rem; padding: 0.65rem 1.25rem !important; flex-wrap: wrap; box-sizing: border-box; }
            .brand { font-size: 1rem; max-width: calc(100% - 55px); }
            .brand img { width: 2.4rem !important; height: 2.4rem !important; }
            .nav-links {
                display: none;
                width: 100%;
                flex-direction: column;
                align-items: stretch;
                gap: 0.5rem;
                padding: 1rem 0 0.5rem;
                border-top: 1px solid #e2e8f0;
                margin-top: 0.5rem;
            }
            .nav-links.open {
                display: flex !important;
            }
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

        @media (max-width: 480px) {
            .container { padding-left: 1rem !important; padding-right: 1rem !important; }
            .nav-inner { padding: 0.6rem 1rem !important; }
            .brand { gap: 0.55rem; font-size: 0.95rem; }
            .brand img { width: 2.25rem !important; height: 2.25rem !important; }
        }

        /* Booking Grid Responsive */
        .booking-grid-layout {
            display: grid;
            grid-template-columns: 1fr 380px;
            gap: 2rem;
            align-items: start;
        }
        @media (max-width: 960px) {
            .booking-grid-layout {
                grid-template-columns: 1fr !important;
                gap: 1.5rem !important;
            }
            .booking-grid-layout .card[style*="position: sticky"] {
                position: static !important;
            }
        }

        /* Patient & Ticket Status Grids */
        .ticket-status-grid, .patient-ticket-grid {
            display: grid;
            grid-template-columns: 1fr 180px;
            gap: 1.5rem;
            align-items: center;
        }
        @media (max-width: 768px) {
            .ticket-status-grid, .patient-ticket-grid {
                grid-template-columns: 1fr !important;
                gap: 1.25rem !important;
            }
            .ticket-status-grid > div:last-child, .patient-ticket-grid > div:last-child {
                max-width: 240px;
                margin: 0 auto;
                width: 100%;
            }
        }

        /* Responsive Slots Grid */
        .slots-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 0.85rem;
        }
        @media (max-width: 480px) {
            .slots-grid {
                grid-template-columns: 1fr;
            }
        }

        /* Tables & Data Displays */
        .table-responsive {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        .table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
            font-size: 0.9rem;
        }
        .table th {
            background: #f8fafc;
            padding: 0.85rem 1.25rem;
            font-weight: 700;
            color: #475569;
            font-size: 0.82rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            border-bottom: 2px solid #e2e8f0;
            white-space: nowrap;
        }
        .table td {
            padding: 0.95rem 1.25rem;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
            color: #1e293b;
        }
        .table tbody tr:hover td {
            background: #f8fafc;
        }
        .grid-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1rem; }
        .grid-4 { display: grid; grid-template-columns: repeat(4, 1fr); gap: 1rem; }
        @media (max-width: 992px) {
            .grid-3, .grid-4 { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 640px) {
            .grid-2, .grid-3, .grid-4 { grid-template-columns: 1fr; }
        }

        /* WhatsApp Floating Chat on Mobile */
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
    <!-- Header & Navigation Bar (Public Site) -->
    <header class="navbar">
        <div class="container nav-inner">
            <a href="<?= \App\Config\App::baseUrl('/') ?>" class="brand">
                <img src="<?= \App\Config\App::asset('/images/logo.jpg') ?>" alt="Logo Klinik" style="width: 2.85rem; height: 2.85rem; border-radius: 50%; object-fit: cover; box-shadow: 0 2px 6px rgba(5,150,105,0.25); border: 2px solid #059669; flex-shrink: 0;">
                <div>
                    <div>Klinik Dr. Lenny Tandya</div>
                    <div style="font-size: 0.72rem; font-weight: normal; color: var(--text-muted);">Spesialis Akupunktur Medik • Single Therapist</div>
                </div>
            </a>

            <!-- Mobile Hamburger Toggle Button -->
            <button type="button" class="mobile-nav-toggle" id="mobileNavToggle" aria-label="Buka Menu Navigasi">
                ☰
            </button>

            <nav>
                <ul class="nav-links" id="mainNavLinks">
                    <li><a href="<?= \App\Config\App::baseUrl('/') ?>" class="nav-link">Beranda</a></li>
                    <li><a href="<?= \App\Config\App::baseUrl('/booking') ?>" class="nav-link">Pendaftaran Online</a></li>
                    <li><a href="<?= \App\Config\App::baseUrl('/booking/status') ?>" class="nav-link">Cek Antrean</a></li>
                    <li><a href="<?= \App\Config\App::baseUrl('/display') ?>" target="_blank" class="nav-link" style="color: #0284c7;">📺 TV Antrean ↗</a></li>
                    <?php $currentUser = \App\Services\AuthService::user(); ?>
                    <?php if ($currentUser): ?>
                        <?php
                            $panelUrl = match ($currentUser['role'] ?? '') {
                                'admin' => '/admin/dashboard',
                                'receptionist' => '/receptionist/dashboard',
                                'dokter' => '/doctor',
                                'fisio' => '/physio',
                                'asisten' => '/asisten',
                                'cashier' => '/cashier',
                                'patient' => '/patient/dashboard',
                                default => '/admin/dashboard',
                            };
                        ?>
                        <li><a href="<?= \App\Config\App::baseUrl($panelUrl) ?>" class="btn btn-sm btn-primary">Panel Saya &rarr;</a></li>
                        <li><a href="<?= \App\Config\App::baseUrl('/logout') ?>" class="btn btn-sm btn-secondary" style="color: #dc2626;">Keluar</a></li>
                    <?php else: ?>
                        <li><a href="<?= \App\Config\App::baseUrl('/login') ?>" class="btn btn-sm btn-secondary">Masuk</a></li>
                        <li><a href="<?= \App\Config\App::baseUrl('/register') ?>" class="btn btn-sm btn-primary">Daftar Akun</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </header>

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

        <?php if (\App\Config\App::hasFlash('booking_error')): ?>
            <div class="alert alert-warning" style="border-left: 5px solid #d97706;">
                <span style="font-size: 1.5rem;">⚠️</span>
                <div>
                    <div style="font-weight: 700; margin-bottom: 0.25rem;">Jadwal Tidak Tersedia</div>
                    <div><?= \App\Config\App::getFlash('booking_error') ?></div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Main Content -->
    <main style="flex: 1; padding-bottom: 3rem;">
        <?= $content ?>
    </main>

    <!-- Footer -->
    <footer style="background: white; border-top: 1px solid var(--border); padding: 2.5rem 0; margin-top: auto;">
        <div class="container" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1.5rem;">
            <div style="display: flex; align-items: center; gap: 1rem;">
                <img src="<?= \App\Config\App::asset('/images/logo.jpg') ?>" alt="Logo Klinik" style="width: 3.25rem; height: 3.25rem; border-radius: 50%; object-fit: cover; border: 2px solid #059669; flex-shrink: 0;">
                <div>
                    <div style="font-weight: 800; font-size: 1.15rem; color: var(--text-main);">Klinik Dr. Lenny Tandya</div>
                    <div style="font-size: 0.85rem; color: var(--text-muted); max-width: 480px; margin-top: 0.25rem;">
                        📍 Jl. Rinjani No. 16, Oro-oro Dowo, Kec. Klojen, Kota Malang, Jawa Timur • Telp: (0341) 577006
                    </div>
                    <div style="margin-top: 0.25rem;">
                        <a href="https://share.google/4oamPpCvvjChUsNUH" target="_blank" style="color: #0284c7; text-decoration: none; font-size: 0.8rem; font-weight: 700;">
                            🗺️ Buka Lokasi di Google Maps ↗
                        </a>
                    </div>
                </div>
            </div>
            <div style="font-size: 0.85rem; color: var(--text-muted); text-align: right;">
                <div>Dokter Spesialis Akupunktur: <strong>dr. Lenny Tandya, Sp.Ak</strong></div>
                <div>Jam Operasional: <strong>08:00 - 17:00 WIB</strong> (Istirahat: 12:00 - 13:00)</div>
                <?php if (empty($currentUser)): ?>
                <div style="margin-top: 0.5rem;">
                    <a href="<?= \App\Config\App::baseUrl('/login') ?>" style="color: var(--primary); text-decoration: none; font-weight: 600;">Login Petugas / Admin &rarr;</a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </footer>

    <!-- Interactive WhatsApp Bot Simulator Widget -->
    <div class="wa-widget" id="whatsappSimulator">
        <div class="wa-chat-window" id="waSimulatorWindow">
            <div class="wa-chat-header">
                <div style="display: flex; align-items: center; gap: 0.65rem;">
                    <div style="width: 2.25rem; height: 2.25rem; border-radius: 50%; background: #25d366; display: flex; align-items: center; justify-content: center; font-weight: bold; color: white;">
                        🩺
                    </div>
                    <div>
                        <div style="font-weight: 700; font-size: 0.925rem;">Klinik Akupunktur Bot</div>
                        <div style="font-size: 0.72rem; opacity: 0.85;">WhatsApp Cloud API • Online</div>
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
                <button type="button" class="wa-chip" data-cmd="4">4️⃣ Batal</button>
                <button type="button" class="wa-chip" data-cmd="5">5️⃣ Info</button>
                <button type="button" class="wa-chip" data-cmd="6">6️⃣ Admin</button>
                <button type="button" class="wa-chip" data-cmd="0">0️⃣ Menu</button>
            </div>

            <div class="wa-chat-body" id="waSimulatorBody">
                <div class="wa-bubble wa-bubble-bot">
                    <div>Selamat datang di <strong><?= htmlspecialchars(\App\Models\Setting::get('clinic_name', 'Klinik Akupunktur Medik')) ?></strong>!</div>
                    <div style="margin-top: 0.35rem;">Silakan pilih tombol di atas atau ketik angka <strong style="white-space: nowrap;">1 - 6</strong>:</div>
                    <div style="margin-top: 0.35rem; font-size: 0.8rem; line-height: 1.55;">
                        1️⃣ Daftar antrean<br>
                        2️⃣ Cek jadwal tersedia<br>
                        3️⃣ Cek status antrean<br>
                        4️⃣ Pembatalan jadwal<br>
                        5️⃣ Informasi layanan<br>
                        6️⃣ Hubungi admin / petugas
                    </div>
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

        <button type="button" class="wa-toggle-btn" id="waSimulatorToggle" title="Buka WhatsApp Chatbot">
            <svg viewBox="0 0 24 24" width="28" height="28" stroke="currentColor" stroke-width="2" fill="none" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"></path>
            </svg>
        </button>
    </div>

    <!-- Interactive Scripts -->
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

