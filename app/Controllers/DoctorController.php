<?php
namespace App\Controllers;

use App\Config\App;
use App\Services\AssistantService;
use App\Services\AuthService;
use App\Services\MedicalRecordService;
use App\Services\SingleTherapistSchedulingService;

class DoctorController
{
    public function index(): void
    {
        AuthService::requireRole(['dokter', 'admin']);
        $user = AuthService::user();

        $selectedDate = $_GET['date'] ?? date('Y-m-d');
        $search = trim((string) ($_GET['q'] ?? ''));
        $rmStatus = $_GET['rm_status'] ?? 'all';
        if (!in_array($rmStatus, ['all', 'filled', 'unfilled'], true)) {
            $rmStatus = 'all';
        }

        $patients = MedicalRecordService::getPatientDirectory($search, $rmStatus, 'dokter');
        $directorySummary = MedicalRecordService::getPatientRecordCountsSummary('dokter');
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

        $assistantRecord = $selectedPatientId > 0
            ? AssistantService::getRecordForAppointmentOrPatient($selectedAppointmentId, $selectedPatientId, $selectedDate)
            : null;

        App::view('doctor/index', [
            'title' => 'Rekam Medik Akupunktur (Dokter) - Klinik Dr. Lenny Tandya',
            'user' => $user,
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
            'assistantRecord' => $assistantRecord,
            'modalitiesList' => MedicalRecordService::ACUPUNCTURE_MODALITIES,
            'progressLabels' => MedicalRecordService::PROGRESS_LABELS,
        ], 'admin');
    }

    public function save(): void
    {
        AuthService::requireRole(['dokter', 'admin']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            App::redirect('/dokter');
            return;
        }

        $user = AuthService::user();
        $patientId = (int) ($_POST['patient_id'] ?? 0);
        $res = MedicalRecordService::saveAcupunctureRecord((int) $user['id'], $_POST);

        if ($res['success']) {
            App::setFlash('success', $res['message']);
        } else {
            App::setFlash('error', $res['error']);
        }

        $query = [];
        if ($patientId > 0) $query['patient_id'] = $patientId;
        if (!empty($_POST['appointment_id'])) $query['appointment_id'] = (int) $_POST['appointment_id'];
        if (!empty($_POST['visit_date'])) $query['date'] = $_POST['visit_date'];
        App::redirect('/dokter' . (!empty($query) ? '?' . http_build_query($query) : ''));
    }

    public function delete(): void
    {
        AuthService::requireRole(['dokter', 'admin']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            App::redirect('/dokter');
            return;
        }

        $user = AuthService::user();
        $id = (int) ($_POST['record_id'] ?? 0);
        $patientId = (int) ($_POST['patient_id'] ?? 0);

        if (MedicalRecordService::deleteAcupunctureRecord($id, (int) $user['id'])) {
            App::setFlash('success', 'Catatan rekam medik akupunktur berhasil dihapus.');
        } else {
            App::setFlash('error', 'Data rekam medik tidak ditemukan.');
        }

        $query = [];
        if ($patientId > 0) $query['patient_id'] = $patientId;
        if (!empty($_POST['appointment_id'])) $query['appointment_id'] = (int) $_POST['appointment_id'];
        if (!empty($_POST['visit_date'])) $query['date'] = $_POST['visit_date'];
        App::redirect('/dokter' . (!empty($query) ? '?' . http_build_query($query) : ''));
    }
}

