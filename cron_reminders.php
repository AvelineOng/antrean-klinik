<?php
/**
 * Cron Job Script for Automatic WhatsApp Appointment Reminders
 * 
 * Recommended cPanel Cron Schedule (Every 30 minutes):
 * Every 30 min: curl -s https://yourdomain.com/api/cron/reminders > /dev/null 2>&1
 * Or CLI: /usr/local/bin/php /home/USERNAME/public_html/cron_reminders.php > /dev/null 2>&1
 */

if (php_sapi_name() !== 'cli' && empty($_GET['token']) && empty($_GET['run'])) {
    http_response_code(200);
    header('Content-Type: text/html; charset=utf-8');
    echo '<h3>Cron Job Script Pengingat WhatsApp Klinik</h3>';
    echo '<p>Untuk menjalankan secara manual via browser, tambahkan <code>?run=1</code> pada URL ini: <a href="?run=1">Jalankan Pengingat Sekarang</a></p>';
    exit;
}

date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/app/Config/Database.php';
require_once __DIR__ . '/app/Config/App.php';
require_once __DIR__ . '/app/Models/Setting.php';
require_once __DIR__ . '/app/Services/SingleTherapistSchedulingService.php';
require_once __DIR__ . '/app/Services/WhatsAppCloudApiService.php';
require_once __DIR__ . '/app/Services/AppointmentReminderService.php';

try {
    $res = \App\Services\AppointmentReminderService::sendUpcomingReminders();
    $output = "[" . date('Y-m-d H:i:s') . "] Reminder Cron Execution: " . json_encode($res, JSON_UNESCAPED_UNICODE) . "\n";
    echo $output;
} catch (\Throwable $e) {
    echo "[" . date('Y-m-d H:i:s') . "] ERROR: " . $e->getMessage() . "\n";
}
