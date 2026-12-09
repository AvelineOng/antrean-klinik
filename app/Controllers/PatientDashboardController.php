<?php
namespace App\Controllers;

use App\Config\App;
use App\Config\Database;
use App\Services\AuthService;
use App\Services\CashierService;
use App\Services\QrCodeService;
use App\Services\SingleTherapistSchedulingService;
use App\Services\MedicalRecordService;

class PatientDashboardController
{
    public function index(): void
    {
        AuthService::requireRole('patient');
        $user = AuthService::user();
        $pdo = Database::getConnection();

        // Fetch patient record
        $stmtPatient = $pdo->prepare("SELECT * FROM patients WHERE user_id = ? LIMIT 1");
        $stmtPatient->execute([$user['id']]);
        $patient = $stmtPatient->fetch();

        $activeBooking = null;
        $history = [];
        $qrSvg = null;
        $clinicalProfile = null;
        $acupRecords = [];
        $physioRecords = [];

        if ($patient) {
            // Get patient clinical profile (Acupuncture & Physiotherapy records)
            $clinicalProfile = \App\Services\MedicalRecordService::getPatientClinicalProfile((int) $patient['id']);
            $acupRecords = $clinicalProfile['acupuncture_records'] ?? [];
            $physioRecords = $clinicalProfile['physiotherapy_records'] ?? [];

            // Find active booking (booked, checked_in, waiting, called, in_progress)
            $stmtActive = $pdo->prepare("
                SELECT a.*, t.name as therapist_name, q.queue_number, q.status as queue_status
                FROM appointments a
                JOIN therapists t ON a.therapist_id = t.id
                LEFT JOIN queues q ON a.id = q.appointment_id
                WHERE a.patient_id = ? 
                AND a.appointment_status NOT IN ('completed', 'cancelled', 'no_show')
                AND a.appointment_date >= ?
                ORDER BY a.appointment_date ASC, a.start_time ASC
                LIMIT 1
            ");
            $stmtActive->execute([$patient['id'], date('Y-m-d')]);
            $activeBooking = $stmtActive->fetch();

            if ($activeBooking) {
                // Generate QR Code for check-in
                $qrSvg = QrCodeService::generateSvg($activeBooking['booking_code'], 160);
            }

            // Past visit history
            $stmtHistory = $pdo->prepare("
                SELECT a.*, q.queue_number
                FROM appointments a
                LEFT JOIN queues q ON a.id = q.appointment_id
                WHERE a.patient_id = ?
                ORDER BY a.appointment_date DESC, a.start_time DESC
                LIMIT 20
            ");
            $stmtHistory->execute([$patient['id']]);
            $history = $stmtHistory->fetchAll();

            // Deposit ledger / mutation history
            $depositHistory = CashierService::getPatientDepositHistory((int) $patient['id']);
            $totalDepositTopup = 0.0;
            $totalDepositDeducted = 0.0;
            foreach ($depositHistory as $dh) {
                if (($dh['transaction_type'] ?? '') === 'topup') {
                    $totalDepositTopup += (float) ($dh['amount'] ?? 0);
                } elseif (($dh['transaction_type'] ?? '') === 'payment_deduction') {
                    $totalDepositDeducted += (float) ($dh['amount'] ?? 0);
                }
            }

            // Prepare sorted list of distinct visit dates for clinical filtering
            $allVisitDates = [];
            foreach ($acupRecords as $ar) {
                $d = date('Y-m-d', strtotime($ar['visit_date']));
                $allVisitDates[$d] = [
                    'date' => $d,
                    'label' => date('d M Y', strtotime($d)) . ' — Kunjungan Akupunktur (dr. Lenny Tandya, Sp.Ak)',
                    'has_acup' => true,
                    'has_physio' => false,
                ];
            }
            foreach ($physioRecords as $pr) {
                $d = date('Y-m-d', strtotime($pr['session_date']));
                if (isset($allVisitDates[$d])) {
                    $allVisitDates[$d]['label'] = date('d M Y', strtotime($d)) . ' — Akupunktur & Sesi #' . $pr['session_number'] . ' Fisioterapi';
                    $allVisitDates[$d]['has_physio'] = true;
                } else {
                    $allVisitDates[$d] = [
                        'date' => $d,
                        'label' => date('d M Y', strtotime($d)) . ' — Sesi #' . $pr['session_number'] . ' Fisioterapi (Bima Pratama, S.Ft)',
                        'has_acup' => false,
                        'has_physio' => true,
                    ];
                }
            }
            krsort($allVisitDates);
        }

        App::view('patient/dashboard', [
            'title' => 'Dashboard Pasien - Klinik Dr. Lenny Tandya',
            'user' => $user,
            'patient' => $patient,
            'activeBooking' => $activeBooking,
            'qrSvg' => $qrSvg,
            'history' => $history,
            'clinicalProfile' => $clinicalProfile,
            'acupRecords' => $acupRecords,
            'physioRecords' => $physioRecords,
            'allVisitDates' => $allVisitDates ?? [],
            'depositHistory' => $depositHistory ?? [],
            'totalDepositTopup' => $totalDepositTopup ?? 0.0,
            'totalDepositDeducted' => $totalDepositDeducted ?? 0.0,
            'progressLabels' => MedicalRecordService::PROGRESS_LABELS,
        ], 'main');
    }

    /**
     * Dedicated Deposit Ledger & Mutation History for Patient
     */
    public function deposit(): void
    {
        AuthService::requireRole('patient');
        $user = AuthService::user();
        $pdo = Database::getConnection();

        // Fetch patient record
        $stmtPatient = $pdo->prepare("SELECT * FROM patients WHERE user_id = ? LIMIT 1");
        $stmtPatient->execute([$user['id']]);
        $patient = $stmtPatient->fetch();

        $depositHistory = [];
        $totalDepositTopup = 0.0;
        $totalDepositDeducted = 0.0;

        if ($patient) {
            $depositHistory = CashierService::getPatientDepositHistory((int) $patient['id']);
            foreach ($depositHistory as $dh) {
                if (($dh['transaction_type'] ?? '') === 'topup') {
                    $totalDepositTopup += (float) ($dh['amount'] ?? 0);
                } elseif (($dh['transaction_type'] ?? '') === 'payment_deduction') {
                    $totalDepositDeducted += (float) ($dh['amount'] ?? 0);
                }
            }
        }

        App::view('patient/deposit', [
            'title' => 'Mutasi Saldo Deposit - Klinik Dr. Lenny Tandya',
            'user' => $user,
            'patient' => $patient,
            'depositHistory' => $depositHistory,
            'totalDepositTopup' => $totalDepositTopup,
            'totalDepositDeducted' => $totalDepositDeducted,
        ], 'main');
    }

    /**
     * Dedicated Patient Profile View
     */
    public function profile(): void
    {
        AuthService::requireRole('patient');
        $user = AuthService::user();
        $pdo = Database::getConnection();

        // Fetch patient record
        $stmtPatient = $pdo->prepare("SELECT * FROM patients WHERE user_id = ? LIMIT 1");
        $stmtPatient->execute([$user['id']]);
        $patient = $stmtPatient->fetch();

        if (!$patient && !empty($user['phone'])) {
            $stmtByPhone = $pdo->prepare("SELECT * FROM patients WHERE phone = ? LIMIT 1");
            $stmtByPhone->execute([$user['phone']]);
            $patient = $stmtByPhone->fetch();
            if ($patient && empty($patient['user_id'])) {
                $pdo->prepare("UPDATE patients SET user_id = ? WHERE id = ?")->execute([$user['id'], $patient['id']]);
            }
        }

        $totalVisits = 0;
        $totalAcup = 0;
        $totalPhysio = 0;
        if ($patient) {
            $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE patient_id = ?");
            $stmtCount->execute([$patient['id']]);
            $totalVisits = (int) $stmtCount->fetchColumn();

            $clinicalProfile = MedicalRecordService::getPatientClinicalProfile((int) $patient['id']);
            $totalAcup = count($clinicalProfile['acupuncture_records'] ?? []);
            $totalPhysio = count($clinicalProfile['physiotherapy_records'] ?? []);
        }

        App::view('patient/profile', [
            'title' => 'Profil Pasien - Klinik Dr. Lenny Tandya',
            'user' => $user,
            'patient' => $patient,
            'totalVisits' => $totalVisits,
            'totalAcup' => $totalAcup,
            'totalPhysio' => $totalPhysio,
        ], 'main');
    }

    /**
     * Update Patient Profile and Credentials
     */
    public function updateProfile(): void
    {
        AuthService::requireRole('patient');
        $user = AuthService::user();
        $pdo = Database::getConnection();

        $name = trim($_POST['name'] ?? '');
        $phone = preg_replace('/[^0-9]/', '', (string)($_POST['phone'] ?? ''));
        $nik = trim($_POST['nik'] ?? '');
        $gender = in_array($_POST['gender'] ?? '', ['L', 'P']) ? $_POST['gender'] : 'L';
        $birthDate = !empty($_POST['birth_date']) ? $_POST['birth_date'] : null;
        $address = trim($_POST['address'] ?? '');
        $medicalHistory = trim($_POST['medical_history'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if (empty($name)) {
            App::setFlash('error', 'Nama lengkap wajib diisi.');
            App::redirect('/patient/profile');
            return;
        }

        if (empty($phone)) {
            App::setFlash('error', 'Nomor WhatsApp / HP wajib diisi.');
            App::redirect('/patient/profile');
            return;
        }

        // Standardize phone format to Indonesian 628...
        if (str_starts_with($phone, '08')) {
            $phone = '628' . substr($phone, 2);
        }

        // Validate email uniqueness if changed
        if (!empty($email) && $email !== ($user['email'] ?? '')) {
            $stmtCheckEmail = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1");
            $stmtCheckEmail->execute([$email, $user['id']]);
            if ($stmtCheckEmail->fetch()) {
                App::setFlash('error', 'Alamat email sudah digunakan oleh pengguna lain.');
                App::redirect('/patient/profile');
                return;
            }
        }

        // Validate password if filled
        if (!empty($newPassword)) {
            if (strlen($newPassword) < 6) {
                App::setFlash('error', 'Kata sandi baru minimal 6 karakter.');
                App::redirect('/patient/profile');
                return;
            }
            if ($newPassword !== $confirmPassword) {
                App::setFlash('error', 'Konfirmasi kata sandi tidak cocok.');
                App::redirect('/patient/profile');
                return;
            }
        }

        // Fetch or link patient record
        $stmtPatient = $pdo->prepare("SELECT * FROM patients WHERE user_id = ? LIMIT 1");
        $stmtPatient->execute([$user['id']]);
        $patient = $stmtPatient->fetch();

        if (!$patient && !empty($user['phone'])) {
            $stmtByPhone = $pdo->prepare("SELECT * FROM patients WHERE phone = ? LIMIT 1");
            $stmtByPhone->execute([$user['phone']]);
            $patient = $stmtByPhone->fetch();
        }

        if ($patient) {
            $stmtUpd = $pdo->prepare("
                UPDATE patients 
                SET user_id = ?, name = ?, phone = ?, nik = ?, gender = ?, birth_date = ?, address = ?, medical_history = ?, updated_at = NOW()
                WHERE id = ?
            ");
            $stmtUpd->execute([
                $user['id'],
                $name,
                $phone,
                $nik !== '' ? $nik : null,
                $gender,
                $birthDate ?: null,
                $address !== '' ? $address : null,
                $medicalHistory !== '' ? $medicalHistory : null,
                $patient['id']
            ]);
        } else {
            $stmtIns = $pdo->prepare("
                INSERT INTO patients (user_id, name, phone, nik, gender, birth_date, address, medical_history, deposit_balance, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0.00, NOW(), NOW())
            ");
            $stmtIns->execute([
                $user['id'],
                $name,
                $phone,
                $nik !== '' ? $nik : null,
                $gender,
                $birthDate ?: null,
                $address !== '' ? $address : null,
                $medicalHistory !== '' ? $medicalHistory : null
            ]);
        }

        // Update users table
        if (!empty($newPassword)) {
            $hash = password_hash($newPassword, PASSWORD_DEFAULT);
            if (!empty($email)) {
                $stmtUser = $pdo->prepare("UPDATE users SET name = ?, phone = ?, email = ?, password = ?, updated_at = NOW() WHERE id = ?");
                $stmtUser->execute([$name, $phone, $email, $hash, $user['id']]);
            } else {
                $stmtUser = $pdo->prepare("UPDATE users SET name = ?, phone = ?, password = ?, updated_at = NOW() WHERE id = ?");
                $stmtUser->execute([$name, $phone, $hash, $user['id']]);
            }
        } else {
            if (!empty($email)) {
                $stmtUser = $pdo->prepare("UPDATE users SET name = ?, phone = ?, email = ?, updated_at = NOW() WHERE id = ?");
                $stmtUser->execute([$name, $phone, $email, $user['id']]);
            } else {
                $stmtUser = $pdo->prepare("UPDATE users SET name = ?, phone = ?, updated_at = NOW() WHERE id = ?");
                $stmtUser->execute([$name, $phone, $user['id']]);
            }
        }

        // Update session
        $_SESSION['user']['name'] = $name;
        $_SESSION['user']['phone'] = $phone;
        if (!empty($email)) {
            $_SESSION['user']['email'] = $email;
        }

        App::setFlash('success', 'Profil pasien berhasil diperbarui!');
        App::redirect('/patient/profile');
    }
}

