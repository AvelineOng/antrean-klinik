<?php
/**
 * Database Seeder for Acupuncture Clinic Queue System
 * Seeds Users (Admin, Receptionist, Patient), Therapist, Rooms, Schedules, Services, Settings, Templates
 */

function seedDatabase(PDO $pdo): void
{
    // 1. Seed Users (with hashed passwords using password_hash BCRYPT)
    $passHashAdmin = password_hash('admin123', PASSWORD_BCRYPT);
    $passHashPetugas = password_hash('petugas123', PASSWORD_BCRYPT);
    $passHashPasien = password_hash('pasien123', PASSWORD_BCRYPT);

    $checkUsers = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    if ($checkUsers == 0) {
        $stmtUser = $pdo->prepare("
            INSERT INTO users (name, email, password, role, phone, created_at, updated_at) 
            VALUES (?, ?, ?, ?, ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
        ");

        $stmtUser->execute(['Administrator Klinik', 'admin@klinik.com', $passHashAdmin, 'admin', '081234567890']);
        $adminUserId = $pdo->lastInsertId();

        $stmtUser->execute(['dr. Lenny Tandya, Sp.Ak', 'dokter@klinik.com', password_hash('dokter123', PASSWORD_BCRYPT), 'dokter', '081234567893']);
        $dokterUserId = $pdo->lastInsertId();

        $stmtUser->execute(['Bima Pratama, S.Ft', 'fisio@klinik.com', password_hash('fisio123', PASSWORD_BCRYPT), 'fisio', '081234567894']);

        $stmtUser->execute(['Rina Wijaya (Resepsionis)', 'petugas@klinik.com', $passHashPetugas, 'receptionist', '081234567891']);
        $receptionistUserId = $pdo->lastInsertId();

        $stmtUser->execute(['Budi Santoso (Pasien)', 'pasien@gmail.com', $passHashPasien, 'patient', '081234567801']);
        $patientUserId = $pdo->lastInsertId();

        // 2. Seed Patients
        $stmtPatient = $pdo->prepare("
            INSERT INTO patients (user_id, nik, name, phone, gender, birth_date, address, medical_history, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
        ");
        $stmtPatient->execute([
            $patientUserId, '3171012345670001', 'Budi Santoso', '081234567801', 'L', '1981-05-14',
            'Jl. Kebayoran Baru No. 12, Jakarta Selatan', 'Riwayat nyeri punggung bawah kronis sejak 2024'
        ]);
        $patientBudiId = $pdo->lastInsertId();

        $stmtPatient->execute([
            null, '3171012345670002', 'Siti Nurhaliza', '081234567802', 'P', '1988-11-20',
            'Jl. Cilandak Barat No. 45, Jakarta Selatan', 'Migrain berulang dan gangguan insomnia'
        ]);
        $patientSitiId = $pdo->lastInsertId();

        $stmtPatient->execute([
            null, '3171012345670003', 'Ahmad Fauzi', '081234567803', 'L', '1974-03-10',
            'Jl. Fatmawati No. 88, Jakarta Selatan', 'Rehabilitasi paska stroke ringan tangan kanan'
        ]);
        $patientAhmadId = $pdo->lastInsertId();

        // 3. Seed Single Therapist
        $stmtTherapist = $pdo->prepare("
            INSERT INTO therapists (user_id, name, title, sip_number, bio, is_active, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
        ");
        $stmtTherapist->execute([
            $dokterUserId,
            'dr. Lenny Tandya, Sp.Ak',
            'Dokter Spesialis Akupunktur Medik & Pengobatan Komplementer',
            'SIP.446/123/DISKES/2022',
            'Praktisi Akupunktur Medis berpengalaman lebih dari 12 tahun menangani terapi nyeri syaraf, pasca-stroke, insomnia, fertilitas, dan Bell\'s palsy dengan jarum steril sekali pakai.'
        ]);
        $therapistId = $pdo->lastInsertId();

        // 4. Seed Treatment Rooms (8 Beds)
        $rooms = [
            ['Bed 01 (Lotus)', 'BED-01', 'Bed elektrik ergonomis, lampu inframerah TDP, electro-acupuncture stimulator.'],
            ['Bed 02 (Bambu)', 'BED-02', 'Bed terapi empuk dengan pemanas matras, diffuser aromaterapi relaksasi, dan jarum steril filiform.'],
            ['Bed 03 (VIP Ginseng)', 'BED-03', 'Ruang privat eksklusif dengan smart reclining bed, musik relaksasi meditasi, dan HEPA filter ultraviolet.'],
            ['Bed 04 (Melati)', 'BED-04', 'Bed terapi akupunktur & komplementer steril higienis.'],
            ['Bed 05 (Lavender)', 'BED-05', 'Bed terapi akupunktur & komplementer steril higienis.'],
            ['Bed 06 (Cendana)', 'BED-06', 'Bed terapi akupunktur & komplementer steril higienis.'],
            ['Bed 07 (Kenanga)', 'BED-07', 'Bed terapi akupunktur & komplementer steril higienis.'],
            ['Bed 08 (Kemuning)', 'BED-08', 'Bed terapi akupunktur & komplementer steril higienis.'],
        ];
        $stmtRoom = $pdo->prepare("INSERT INTO treatment_rooms (room_name, room_code, description, capacity, is_active) VALUES (?, ?, ?, 1, 1)");
        foreach ($rooms as $r) {
            $stmtRoom->execute([$r[0], $r[1], $r[2]]);
        }

        // 5. Seed Clinic Schedules (Monday=1 through Saturday=6)
        $stmtSched = $pdo->prepare("
            INSERT INTO clinic_schedules (day_of_week, start_time, end_time, break_start, break_end, slot_interval_minutes, walkin_slots, is_active)
            VALUES (?, '08:00', '17:00', '12:00', '13:00', 60, '[\"14:00\",\"15:00\"]', 1)
        ");
        for ($day = 1; $day <= 6; $day++) {
            $stmtSched->execute([$day]);
        }
        // Sunday closed
        $stmtSchedClosed = $pdo->prepare("
            INSERT INTO clinic_schedules (day_of_week, start_time, end_time, break_start, break_end, slot_interval_minutes, walkin_slots, is_active)
            VALUES (0, '08:00', '12:00', '12:00', '13:00', 60, '[]', 0)
        ");
        $stmtSchedClosed->execute();

        // 6. Seed Clinic Services
        $services = [
            ['Akupunktur Nyeri Kronis & Saraf Kejepit (HNP)', 'Terapi tusuk jarum dikombinasikan dengan electro-stimulation dan infrared TDP untuk meredakan kompresi saraf dan spasme otot.', 60, 200000.00],
            ['Akupunktur Rehabilitasi Stroke & Bell\'s Palsy', 'Stimulasi titik akupunktur motorik dan meridian wajah untuk memulihkan fungsi sensorik serta motorik paska cedera saraf.', 60, 250000.00],
            ['Akupunktur Insomnia, Vertigo & Relaksasi Saraf', 'Menyeimbangkan sistem saraf otonom (simpatis-parasimpatis) untuk meningkatkan kualitas tidur dalam dan mengatasi pusing berputar.', 60, 175000.00],
            ['Akupunktur Fertilitas & Kesehatan Hormonal', 'Meningkatkan sirkulasi darah ke organ reproduksi dan menstabilkan regulasi poros hipotalamus-hipofisis-ovarium.', 60, 225000.00],
            ['Akupunktur Kesehatan Umum & Anti-Aging', 'Detoksifikasi meridian tubuh, melancarkan peredaran Qi (energi vital) dan darah untuk kebugaran tubuh menyeluruh.', 60, 150000.00],
        ];
        $stmtService = $pdo->prepare("INSERT INTO clinic_services (service_name, description, duration_minutes, price, is_active) VALUES (?, ?, ?, ?, 1)");
        foreach ($services as $s) {
            $stmtService->execute([$s[0], $s[1], $s[2], $s[3]]);
        }

        // 7. Seed Settings
        $settings = [
            'clinic_name' => 'Klinik Akupunktur Sehat Holistik',
            'clinic_address' => 'Jl. Terapi Medika No. 88, Kebayoran Baru, Jakarta Selatan',
            'clinic_phone' => '081234567890',
            'clinic_email' => 'info@klinikakupunktur.com',
            'therapist_name' => 'dr. Hendra Kusuma, Sp.Ak',
            'therapist_title' => 'Dokter Spesialis Akupunktur Medik',
            'operational_start' => '08:00',
            'operational_end' => '17:00',
            'slot_interval_minutes' => '60',
            'break_start' => '12:00',
            'break_end' => '13:00',
            'walkin_slots' => '["14:00","15:00"]',
            'walkin_release_hours' => '2',
            'max_advance_booking_days' => '14',
            
            // Meta WhatsApp Cloud API Official Configuration
            'whatsapp_mode' => 'simulation', // 'live_cloud_api' or 'simulation'
            'whatsapp_phone_number_id' => '104857692736184',
            'whatsapp_business_account_id' => '204859603928174',
            'whatsapp_access_token' => 'EAAGk38b...META_CLOUD_API_ACCESS_TOKEN',
            'whatsapp_verify_token' => 'KLINIK_AKUPUNKTUR_VERIFY_TOKEN_2026',
            'whatsapp_app_secret' => 'a9f8b7c6d5e4f3a2b1c0d9e8f7a6b5c4',
            'whatsapp_api_version' => 'v21.0',
            'whatsapp_bot_active' => '1',
            'whatsapp_human_handover' => '0',
            'whatsapp_admin_number' => '6281234567890',

            // Staff Attendance Geofence & Hours Configuration
            'clinic_latitude' => '-7.978000',
            'clinic_longitude' => '112.623000',
            'attendance_radius_meters' => '150',
            'attendance_work_start' => '08:00',
            'attendance_work_end' => '17:00',
            'attendance_strict_geofence' => '0',
        ];
        $stmtSetting = $pdo->prepare("INSERT INTO queue_settings (`key`, `value`, `description`) VALUES (?, ?, ?)");
        foreach ($settings as $k => $v) {
            $stmtSetting->execute([$k, $v, 'System Setting']);
        }

        // 8. Seed WhatsApp Message Templates
        $templates = [
            [
                'Konfirmasi Pendaftaran Booking',
                'booking_confirmation',
                'UTILITY',
                "Halo *{patient_name}*,\n\nPendaftaran tindakan akupunktur Anda di *{clinic_name}* telah BERHASIL dikonfirmasi:\n\n📋 *No. Antrean:* {queue_number}\n🏷️ *Kode Booking:* {booking_code}\n👨‍⚕️ *Terapis:* {therapist_name}\n📅 *Tanggal:* {date}\n⏰ *Jam:* {time} WIB\n🏥 *Ruangan:* {room_name}\n🔖 *Kanal:* {registration_source}\n\n⚠️ *Petunjuk Persiapan:*\n1. Jangan perut kosong (makan ringan 1-2 jam sebelum terapi).\n2. Kenakan pakaian longgar dan nyaman.\n3. Harap hadir 10-15 menit sebelum jadwal untuk check-in.\n\nTautan Cek Status / QR Check-in:\n{tracking_link}\n\nTerima kasih, semoga lekas sehat!"
            ],
            [
                'Pengingat Jadwal (H-1)',
                'appointment_reminder',
                'UTILITY',
                "Halo *{patient_name}*,\n\nMengingatkan kembali jadwal tindakan akupunktur Anda besok di *{clinic_name}*:\n\n📅 *Tanggal:* {date}\n⏰ *Jam:* {time} WIB\n🏥 *Ruangan:* {room_name}\n👨‍⚕️ *Terapis:* {therapist_name}\n\nKode Booking: *{booking_code}* (Antrean: *{queue_number}*).\nHarap hadir tepat waktu. Jika berhalangan hadir, silakan balas chat ini untuk pembatalan/reschedule."
            ],
            [
                'Panggilan Antrean ke Ruangan',
                'queue_called',
                'UTILITY',
                "📢 *PANGGILAN ANTREAN*\n\nPasien *{patient_name}* dengan nomor antrean *{queue_number}*, silakan menuju *{room_name}* sekarang. Dokter terapis *{therapist_name}* sudah siap melayani Anda."
            ],
            [
                'Pembatalan Jadwal',
                'booking_cancellation',
                'UTILITY',
                "Halo *{patient_name}*,\n\nJadwal booking akupunktur Anda *{booking_code}* pada tanggal {date} pukul {time} WIB telah *DIBATALKAN*.\n\nAlasan: {cancellation_reason}\n\nSlot telah dibuka kembali untuk pasien lain. Silakan mendaftar ulang di hari lain jika diperlukan. Terima kasih."
            ]
        ];
        $stmtTpl = $pdo->prepare("INSERT INTO whatsapp_message_templates (template_name, template_key, category, body_content, is_active) VALUES (?, ?, ?, ?, 1)");
        foreach ($templates as $t) {
            $stmtTpl->execute([$t[0], $t[1], $t[2], $t[3]]);
        }

        // 9. Seed Sample Appointments for Today & Tomorrow
        $today = date('Y-m-d');
        $tomorrow = date('Y-m-d', strtotime('+1 day'));

        $stmtAppt = $pdo->prepare("
            INSERT INTO appointments (
                patient_id, therapist_id, room_id, appointment_date, 
                start_time, end_time, booking_code, registration_source, 
                appointment_status, complaint, created_at, updated_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
        ");

        $stmtQueue = $pdo->prepare("
            INSERT INTO queues (appointment_id, queue_number, queue_date, status, created_at, updated_at)
            VALUES (?, ?, ?, ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
        ");

        $stmtWaMsg = $pdo->prepare("
            INSERT INTO whatsapp_messages (phone_number, direction, message_type, message_body, status, created_at)
            VALUES (?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
        ");

        // Booking 1: Budi Santoso - Today 09:00 - Room 1 (Website) - status 'confirmed'
        $stmtAppt->execute([$patientBudiId, $therapistId, 1, $today, '09:00', '10:00', 'KJ-001', 'website', 'confirmed', 'Nyeri pinggang bawah kronis']);
        $appt1Id = $pdo->lastInsertId();
        $stmtQueue->execute([$appt1Id, 'A-01', $today, 'waiting']);

        // Booking 2: Siti Nurhaliza - Today 10:00 - Room 2 (WhatsApp) - status 'in_progress'
        $stmtAppt->execute([$patientSitiId, $therapistId, 2, $today, '10:00', '11:00', 'KJ-002', 'whatsapp', 'in_progress', 'Migrain berulang dan insomnia']);
        $appt2Id = $pdo->lastInsertId();
        $stmtQueue->execute([$appt2Id, 'A-02', $today, 'in_progress']);

        // Booking 3: Ahmad Fauzi - Today 14:00 - Room 3 (Walk-in) - status 'waiting'
        $stmtAppt->execute([$patientAhmadId, $therapistId, 3, $today, '14:00', '15:00', 'KJ-003', 'walk_in', 'waiting', 'Rehabilitasi paska stroke tangan kanan']);
        $appt3Id = $pdo->lastInsertId();
        $stmtQueue->execute([$appt3Id, 'W-01', $today, 'waiting']);

        // Log sample WhatsApp messages
        $stmtWaMsg->execute(['081234567801', 'outbound', 'text', 'Pendaftaran Anda di Klinik Akupunktur berhasil! Kode: KJ-001 (A-01) jam 09:00 WIB.', 'delivered']);
        $stmtWaMsg->execute(['081234567802', 'inbound', 'text', '1', 'received']);
        $stmtWaMsg->execute(['081234567802', 'outbound', 'text', 'Pendaftaran Anda berhasil via WhatsApp! Kode: KJ-002 (A-02) jam 10:00 WIB.', 'delivered']);
    }
}

