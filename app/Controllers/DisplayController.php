<?php
namespace App\Controllers;

use App\Config\App;
use App\Models\Setting;
use App\Services\SingleTherapistSchedulingService;

class DisplayController
{
    /**
     * Waiting Room TV Monitor Display (Fullscreen)
     */
    public function index(): void
    {
        $today = date('Y-m-d');

        $clinicName = Setting::get('clinic_name', 'Klinik Akupunktur Sehat Holistik');
        $activeTherapist = SingleTherapistSchedulingService::getActiveTherapist($today);
        $therapistName = $activeTherapist['name'] ?? Setting::get('therapist_name', 'dr. Lenny Tandya, Sp.Ak');

        // Fetch Room & Bed Occupancy (8 beds/slots, who is in which room, who is still inside)
        $occupancyData = SingleTherapistSchedulingService::getRoomOccupancyForDisplay($today);

        // For backward-compatibility with older view properties if needed
        $latestCalled = $occupancyData['latest_called'];
        $inProgress = null;
        if ($latestCalled) {
            $inProgress = [
                'id' => $latestCalled['id'],
                'queue_number' => $latestCalled['queue_number'],
                'patient_name' => $latestCalled['patient_name'],
                'booking_code' => $latestCalled['booking_code'],
                'start_time' => $latestCalled['start_time'],
                'end_time' => $latestCalled['end_time'],
                'registration_source' => $latestCalled['registration_source'],
                'appointment_status' => 'called',
                'therapist_name' => $latestCalled['therapist_name'] ?: $therapistName,
                'room_name' => $latestCalled['room_name'] ?? 'Bed 01'
            ];
        } else {
            // Find any in_progress patient
            foreach ($occupancyData['rooms'] as $rm) {
                if ($rm['status'] === 'in_progress' && $rm['patient']) {
                    $inProgress = [
                        'id' => $rm['patient']['id'],
                        'queue_number' => $rm['patient']['queue_number'],
                        'patient_name' => $rm['patient']['patient_name'],
                        'booking_code' => $rm['patient']['booking_code'],
                        'start_time' => $rm['patient']['start_time'],
                        'end_time' => $rm['patient']['end_time'],
                        'registration_source' => $rm['patient']['registration_source'],
                        'appointment_status' => 'in_progress',
                        'therapist_name' => $rm['patient']['therapist_name'] ?: $therapistName,
                        'room_name' => $rm['room_name']
                    ];
                    break;
                }
            }
        }

        App::view('display/index', [
            'title' => 'Layar Monitor Antrean Pasien - ' . $clinicName,
            'clinicName' => $clinicName,
            'therapistName' => $therapistName,
            'todayDate' => SingleTherapistSchedulingService::formatIndonesianDate($today),
            'rooms' => $occupancyData['rooms'],
            'stats' => $occupancyData['stats'],
            'latestCalled' => $latestCalled,
            'inProgress' => $inProgress,
            'waitingList' => $occupancyData['waiting_list']
        ], null);
    }
}
