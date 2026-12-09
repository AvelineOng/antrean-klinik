<?php
namespace App\Controllers;

use App\Config\App;
use App\Config\Database;
use App\Models\Setting;
use App\Services\SingleTherapistSchedulingService;

class LandingController
{
    public function index(): void
    {
        $pdo = Database::getConnection();
        $services = $pdo->query("SELECT * FROM clinic_services WHERE is_active = 1 ORDER BY id ASC")->fetchAll();
        $therapist = SingleTherapistSchedulingService::getActiveTherapist(date('Y-m-d'));

        $clinicName = Setting::get('clinic_name', 'Klinik Akupunktur Sehat Holistik');
        $clinicPhone = Setting::get('clinic_phone', '+62 818-0388-1011');
        $opStart = Setting::get('operational_start', '08:00');
        $opEnd = Setting::get('operational_end', '17:00');

        App::view('landing/index', [
            'clinicName' => $clinicName,
            'clinicPhone' => $clinicPhone,
            'opStart' => $opStart,
            'opEnd' => $opEnd,
            'therapist' => $therapist,
            'services' => $services
        ], 'main');
    }
}

