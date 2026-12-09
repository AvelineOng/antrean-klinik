<?php
namespace App\Controllers;

use App\Config\App;
use App\Services\AssistantService;
use App\Services\AuthService;
use App\Services\MedicalRecordService;
use App\Services\SingleTherapistSchedulingService;

class AssistantController
{
    /**
     * Assistant Clinical Workstation (Triage, Vital Signs, Equipment Prep)
     */
    public function index(): void
    {
        AuthService::requireRole(['asisten', 'admin']);
        $user = AuthService::user();

        $selectedDate = $_GET['date'] ?? date('Y-m-d');
        $search = trim((string) ($_GET['q'] ?? ''));
        $rmStatus = $_GET['rm_status'] ?? 'all';
        if (!in_array($rmStatus, ['all', 'filled', 'unfilled'], true)) {
            $rmStatus = 'all';
        }

        // Ensure database table & demo user
        AssistantService::ensureTableSchema();

        $patients = MedicalRecordService::getPatientDirectory($search, $rmStatus, 'asisten');
        $directorySummary = MedicalRecordService::getPatientRecordCountsSummary('asisten');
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

        // Fetch patient profile & past clinical history
        $clinicalProfile = $selectedPatientId > 0
            ? MedicalRecordService::getPatientClinicalProfile($selectedPatientId)
            : null;

        // Fetch multi-assistant activity logs for current patient today
        $assistantLogs = $selectedPatientId > 0
            ? AssistantService::getActivityLogsForPatient($selectedPatientId, $selectedDate)
            : [];

        $pdo = \App\Config\Database::getConnection();
        $assistantStaff = $pdo->query("SELECT id, name, role FROM users WHERE role IN ('asisten', 'admin') ORDER BY name ASC")->fetchAll(\PDO::FETCH_ASSOC);

        App::view('asisten/index', [
            'title'                 => 'Catatan Tindakan Asisten Medis - Klinik Dr. Lenny Tandya',
            'user'                  => $user,
            'selectedDate'          => $selectedDate,
            'formattedDate'         => SingleTherapistSchedulingService::formatIndonesianDate($selectedDate),
            'search'                => $search,
            'rmStatus'              => $rmStatus,
            'directorySummary'      => $directorySummary,
            'patients'              => $patients,
            'queueAppointments'     => $queueAppointments,
            'selectedPatientId'     => $selectedPatientId,
            'selectedAppointmentId' => $selectedAppointmentId,
            'clinicalProfile'       => $clinicalProfile,
            'assistantLogs'         => $assistantLogs,
            'assistantStaff'        => $assistantStaff,
            'assistantActions'      => AssistantService::ASSISTANT_ACTIONS,
        ], 'admin');
    }

    /**
     * Save Assistant Triage & Equipment Prep Record
     */
    public function save(): void
    {
        AuthService::requireRole(['asisten', 'admin']);
        $user = AuthService::user();

        $res = AssistantService::saveRecord($_POST, (int) $user['id']);

        if ($res['success']) {
            App::setFlash('success', '✓ ' . $res['message']);
        } else {
            App::setFlash('error', '✕ ' . ($res['error'] ?? 'Gagal menyimpan data asisten medis.'));
        }

        $date = $_POST['record_date'] ?? date('Y-m-d');
        $patientId = (int) ($_POST['patient_id'] ?? 0);
        $apptId = (int) ($_POST['appointment_id'] ?? 0);

        $redirectUrl = '/asisten?date=' . $date;
        if ($patientId > 0) {
            $redirectUrl .= '&patient_id=' . $patientId;
        }
        if ($apptId > 0) {
            $redirectUrl .= '&appointment_id=' . $apptId;
        }
        if ($res['success']) {
            $redirectUrl .= '&saved=1';
        }

        App::redirect($redirectUrl);
    }

    /**
     * Personal Log History for Logged-in Assistant
     */
    public function history(): void
    {
        AuthService::requireRole(['asisten', 'admin']);
        $user = AuthService::user();

        // Check if date filter is explicitly submitted
        $filterActive = !empty($_GET['start_date']) || !empty($_GET['end_date']);
        $startDate = !empty($_GET['start_date']) ? trim($_GET['start_date']) : null;
        $endDate = !empty($_GET['end_date']) ? trim($_GET['end_date']) : null;

        // Strictly filter by logged-in assistant's ID
        $assistantId = ($user['role'] === 'asisten') ? (int) $user['id'] : null;

        $logs = AssistantService::getAssistantActivityHistory($assistantId, $startDate, $endDate, 250);

        App::view('asisten/history', [
            'title'        => 'Riwayat Log Tindakan Asisten Medis - Klinik Dr. Lenny Tandya',
            'user'         => $user,
            'startDate'    => $startDate ?? '',
            'endDate'      => $endDate ?? '',
            'filterActive' => $filterActive,
            'logs'         => $logs,
        ], 'admin');
    }

    /**
     * Save quick activity note from assistant workstation
     */
    public function saveActivityNote(): void
    {
        AuthService::requireRole(['asisten', 'admin']);
        $user = AuthService::user();

        $patientId = (int) ($_POST['patient_id'] ?? 0);
        $appointmentId = !empty($_POST['appointment_id']) ? (int) $_POST['appointment_id'] : null;
        $assistantUserId = !empty($_POST['assistant_user_id']) ? (int) $_POST['assistant_user_id'] : (int) $user['id'];
        $notes = trim((string) ($_POST['activity_notes'] ?? ''));
        $title = trim((string) ($_POST['activity_title'] ?? 'Catatan Tindakan'));
        $date = !empty($_POST['activity_date']) ? $_POST['activity_date'] : date('Y-m-d');
        $time = !empty($_POST['activity_time']) ? $_POST['activity_time'] : date('H:i:s');
        $serviceId = !empty($_POST['service_id']) ? (int) $_POST['service_id'] : null;

        $redirectUrl = $_POST['redirect_back'] ?? ("/asisten?date={$date}&patient_id={$patientId}" . ($appointmentId ? "&appointment_id={$appointmentId}" : ''));

        // Handle multi-select checkboxes for assistant actions
        $selectedActions = $_POST['assistant_actions'] ?? [];
        if (is_array($selectedActions) && !empty($selectedActions)) {
            $actionsStr = implode(', ', array_filter(array_map('trim', $selectedActions)));
            if (empty($title) || $title === 'Catatan Tindakan') {
                $title = $actionsStr;
            } elseif (!str_contains($title, $actionsStr)) {
                $title = $actionsStr . ' — ' . $title;
            }
            if ($notes === '') {
                $actionDescs = [];
                foreach ($selectedActions as $act) {
                    $actionDescs[] = AssistantService::ASSISTANT_ACTIONS[$act] ?? $act;
                }
                $notes = implode("\n", $actionDescs);
            }
        }

        if ($patientId <= 0 || $notes === '') {
            App::setFlash('error', 'Catatan kegiatan atau tindakan asisten medis wajib diisi.');
            App::redirect($redirectUrl);
            return;
        }

        $res = AssistantService::addActivityLog($patientId, $appointmentId, $assistantUserId, $notes, $title, $date, $time, $serviceId);

        if ($res['success']) {
            App::setFlash('success', '✓ Catatan kegiatan tindakan asisten medis berhasil ditambahkan.');
        } else {
            App::setFlash('error', '✕ ' . ($res['error'] ?? 'Gagal menyimpan catatan kegiatan.'));
        }

        App::redirect($redirectUrl);
    }

    /**
     * Delete activity note from assistant workstation
     */
    public function deleteActivityNote(): void
    {
        AuthService::requireRole(['admin']);
        $user = AuthService::user();

        $id = (int) ($_POST['log_id'] ?? 0);
        $patientId = (int) ($_POST['patient_id'] ?? 0);
        $date = $_POST['date'] ?? date('Y-m-d');
        $isAdmin = ($user['role'] === 'admin');

        if (!$isAdmin) {
            App::setFlash('error', 'Catatan tindakan asisten tidak dapat dihapus demi integritas rekam medis.');
            $redirectUrl = $_POST['redirect_back'] ?? ("/asisten?date={$date}&patient_id={$patientId}");
            App::redirect($redirectUrl);
            return;
        }

        if (AssistantService::deleteActivityLog($id, (int) $user['id'], true)) {
            App::setFlash('success', '✓ Catatan kegiatan asisten medis berhasil dihapus oleh Administrator.');
        } else {
            App::setFlash('error', 'Gagal menghapus catatan kegiatan.');
        }

        $redirectUrl = $_POST['redirect_back'] ?? ("/asisten?date={$date}&patient_id={$patientId}");
        App::redirect($redirectUrl);
    }
}
