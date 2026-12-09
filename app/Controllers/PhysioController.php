<?php
namespace App\Controllers;

use App\Config\App;
use App\Services\AuthService;
use App\Services\MedicalRecordService;
use App\Services\SingleTherapistSchedulingService;

class PhysioController
{
    public function index(): void
    {
        AuthService::requireRole(['fisio', 'admin']);
        $user = AuthService::user();

        $selectedDate = $_GET['date'] ?? date('Y-m-d');
        $search = trim((string) ($_GET['q'] ?? ''));
        $rmStatus = $_GET['rm_status'] ?? 'all';
        if (!in_array($rmStatus, ['all', 'filled', 'unfilled'], true)) {
            $rmStatus = 'all';
        }

        $patients = MedicalRecordService::getPatientDirectory($search, $rmStatus, 'fisio');
        $directorySummary = MedicalRecordService::getPatientRecordCountsSummary('fisio');
        $queueAppointments = MedicalRecordService::getQueueAppointmentsForDate($selectedDate);

        $selectedPatientId = (int) ($_GET['patient_id'] ?? 0);
        $selectedAppointmentId = (int) ($_GET['appointment_id'] ?? 0);
        if ($selectedPatientId <= 0 && !empty($queueAppointments)) {
            $selectedPatientId = (int) $queueAppointments[0]['patient_id'];
            if ($selectedAppointmentId <= 0) {
                $selectedAppointmentId = (int) $queueAppointments[0]['id'];
            }
        } elseif ($selectedPatientId <= 0 && !empty($patients)) {
            $selectedPatientId = (int) $patients[0]['id'];
        }

        $clinicalProfile = $selectedPatientId > 0
            ? MedicalRecordService::getPatientClinicalProfile($selectedPatientId)
            : null;

        $pdo = \App\Config\Database::getConnection();
        $physioStaff = $pdo->query("SELECT id, name, role FROM users WHERE role IN ('fisio', 'admin') ORDER BY (role = 'fisio') DESC, name ASC")->fetchAll(\PDO::FETCH_ASSOC);

        App::view('physio/index', [
            'title' => 'Rekam Medik Fisioterapi & Kontrol Perkembangan - Klinik Dr. Lenny Tandya',
            'user' => $user,
            'physioStaff' => $physioStaff,
            'selectedDate' => $selectedDate,
            'formattedDate' => SingleTherapistSchedulingService::formatIndonesianDate($selectedDate),
            'search' => $search,
            'rmStatus' => $rmStatus,
            'directorySummary' => $directorySummary,
            'patients' => $patients,
            'queueAppointments' => $queueAppointments,
            'selectedPatientId' => $selectedPatientId,
            'selectedAppointmentId' => $selectedAppointmentId,
            'clinicalProfile' => $clinicalProfile,
            'physioModalities' => MedicalRecordService::PHYSIO_MODALITIES,
            'progressLabels' => MedicalRecordService::PROGRESS_LABELS,
        ], 'admin');
    }

    public function save(): void
    {
        AuthService::requireRole(['fisio', 'admin']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            App::redirect('/fisio');
            return;
        }

        $user = AuthService::user();
        $patientId = (int) ($_POST['patient_id'] ?? 0);
        $physioUserId = !empty($_POST['physio_user_id']) ? (int) $_POST['physio_user_id'] : (int) $user['id'];
        $res = MedicalRecordService::savePhysiotherapyRecord($physioUserId, $_POST);

        if ($res['success']) {
            App::setFlash('success', $res['message']);
        } else {
            App::setFlash('error', $res['error']);
        }

        $query = [];
        if ($patientId > 0) $query['patient_id'] = $patientId;
        if (!empty($_POST['appointment_id'])) $query['appointment_id'] = (int) $_POST['appointment_id'];
        if (!empty($_POST['session_date'])) $query['date'] = $_POST['session_date'];
        App::redirect('/fisio' . (!empty($query) ? '?' . http_build_query($query) : ''));
    }

    public function delete(): void
    {
        AuthService::requireRole(['fisio', 'admin']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            App::redirect('/fisio');
            return;
        }

        $user = AuthService::user();
        $id = (int) ($_POST['record_id'] ?? 0);
        $patientId = (int) ($_POST['patient_id'] ?? 0);

        if (MedicalRecordService::deletePhysiotherapyRecord($id, (int) $user['id'])) {
            App::setFlash('success', 'Catatan kontrol perkembangan fisioterapi berhasil dihapus.');
        } else {
            App::setFlash('error', 'Data rekam medik fisioterapi tidak ditemukan.');
        }

        $query = [];
        if ($patientId > 0) $query['patient_id'] = $patientId;
        if (!empty($_POST['appointment_id'])) $query['appointment_id'] = (int) $_POST['appointment_id'];
        if (!empty($_POST['session_date'])) $query['date'] = $_POST['session_date'];
        App::redirect('/fisio' . (!empty($query) ? '?' . http_build_query($query) : ''));
    }
}

