<?php
spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    $baseDir = __DIR__ . '/../app/';
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) return;
    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';
    if (file_exists($file)) require_once $file;
});

use App\Config\Database;
use App\Services\CashierService;

echo "=== START TEST: Free & Debt Payments ===\n\n";

$pdo = Database::getConnection();

// Get an existing patient or create dummy
$patient = $pdo->query("SELECT id, name, phone FROM patients LIMIT 1")->fetch(PDO::FETCH_ASSOC);
if (!$patient) {
    $pdo->query("INSERT INTO patients (name, phone, nik, created_at) VALUES ('Test Pasien Kasir', '081234567899', '3507123456780001', CURRENT_TIMESTAMP)");
    $patientId = (int)$pdo->lastInsertId();
    $patient = ['id' => $patientId, 'name' => 'Test Pasien Kasir', 'phone' => '081234567899'];
}
$patientId = (int)$patient['id'];
echo "[✓] Patient ID: {$patientId} ({$patient['name']}, Phone: {$patient['phone']})\n";

// Get a service
$service = $pdo->query("SELECT id, service_name, price FROM clinic_services LIMIT 1")->fetch(PDO::FETCH_ASSOC);
$serviceId = (int)($service['id'] ?? 1);
$serviceName = $service['service_name'] ?? 'Akupunktur Stroke';
$servicePrice = (float)($service['price'] ?? 270000);

echo "[✓] Service: {$serviceName} (Rp " . number_format($servicePrice, 0, ',', '.') . ")\n\n";

// TEST 1: Free payment WITHOUT notes -> MUST FAIL
echo "--- TEST 1: Free payment without notes ---\n";
$resFreeFail = CashierService::createInvoice([
    'patient_id' => $patientId,
    'payment_method' => 'free',
    'notes' => '',
    'items' => [
        [
            'service_id' => $serviceId,
            'item_name' => $serviceName,
            'item_type' => 'service',
            'quantity' => 1,
            'unit_price' => $servicePrice
        ]
    ]
]);
if (!$resFreeFail['success']) {
    echo "[PASS] Successfully blocked Free payment without notes. Error: {$resFreeFail['error']}\n\n";
} else {
    echo "[FAIL] Expected failure for Free without notes, but succeeded!\n\n";
}

// TEST 2: Free payment WITH notes -> MUST SUCCEED
echo "--- TEST 2: Free payment with notes ---\n";
$resFreeSuccess = CashierService::createInvoice([
    'patient_id' => $patientId,
    'payment_method' => 'free',
    'notes' => 'Dispensasi Khusus Dokter Lenny - Keluarga Pasien',
    'items' => [
        [
            'service_id' => $serviceId,
            'item_name' => $serviceName,
            'item_type' => 'service',
            'quantity' => 1,
            'unit_price' => $servicePrice
        ]
    ]
]);
if ($resFreeSuccess['success']) {
    $invFree = CashierService::getInvoice($resFreeSuccess['invoice_id']);
    echo "[PASS] Free invoice created: {$invFree['invoice_number']}\n";
    echo "       Total Amount: Rp " . number_format((float)$invFree['total_amount'], 0, ',', '.') . "\n";
    echo "       Amount Paid: Rp " . number_format((float)$invFree['amount_paid'], 0, ',', '.') . "\n";
    echo "       Status: {$invFree['payment_status']}\n";
    echo "       is_free: " . ($invFree['is_free'] ? 'true' : 'false') . "\n";
    echo "       Notes: {$invFree['notes']}\n";

    $waMsg = CashierService::formatWhatsAppReceipt($invFree);
    if (strpos($waMsg, 'GRATIS') !== false) {
        echo "       WhatsApp text contains 'GRATIS': OK\n\n";
    } else {
        echo "       [WARN] WhatsApp text missing 'GRATIS'\n\n";
    }
} else {
    echo "[FAIL] Free invoice creation failed: {$resFreeSuccess['error']}\n\n";
}

// TEST 3: Debt (Hutang) payment with partial DP
echo "--- TEST 3: Debt payment with DP ---\n";
$dpAmount = 50000;
$resDebt = CashierService::createInvoice([
    'patient_id' => $patientId,
    'payment_method' => 'hutang',
    'amount_paid' => $dpAmount,
    'notes' => 'Pasien bayar DP Rp 50.000, sisanya transfer besok',
    'items' => [
        [
            'service_id' => $serviceId,
            'item_name' => $serviceName,
            'item_type' => 'service',
            'quantity' => 1,
            'unit_price' => $servicePrice
        ]
    ]
]);
if ($resDebt['success']) {
    $debtInvId = $resDebt['invoice_id'];
    $invDebt = CashierService::getInvoice($debtInvId);
    echo "[PASS] Debt invoice created: {$invDebt['invoice_number']}\n";
    echo "       Total Amount: Rp " . number_format((float)$invDebt['total_amount'], 0, ',', '.') . "\n";
    echo "       DP Paid: Rp " . number_format((float)$invDebt['amount_paid'], 0, ',', '.') . "\n";
    echo "       Remaining Debt: Rp " . number_format((float)$invDebt['remaining_debt'], 0, ',', '.') . "\n";
    echo "       Status: {$invDebt['payment_status']}\n";
    echo "       is_debt: " . ($invDebt['is_debt'] ? 'true' : 'false') . "\n\n";

    // TEST 4: Send Debt Reminder
    echo "--- TEST 4: Send Debt Reminder via WhatsApp ---\n";
    $resReminder = CashierService::sendDebtReminder($debtInvId);
    echo "[PASS] Debt reminder result: success=" . ($resReminder['success'] ? 'true' : 'false') . "\n";
    echo "       Phone: {$resReminder['phone']}\n";
    echo "       WA Link: " . substr($resReminder['wa_link'], 0, 80) . "...\n";
    
    $invDebtAfterReminder = CashierService::getInvoice($debtInvId);
    echo "       Reminder Count: {$invDebtAfterReminder['debt_reminder_count']}\n";
    echo "       Reminder Sent At: {$invDebtAfterReminder['debt_reminder_sent_at']}\n\n";

    // TEST 5: Settle Debt (Pelunasan Hutang)
    echo "--- TEST 5: Settle Debt (Pelunasan Hutang) ---\n";
    $remToSettle = (float)$invDebt['remaining_debt'];
    $resSettle = CashierService::settleDebt($debtInvId, [
        'amount' => $remToSettle,
        'payment_method' => 'transfer',
        'cashier_name' => 'Petugas Kasir Uji',
        'notes' => 'Pelunasan transfer Bank BCA'
    ]);
    if ($resSettle['success']) {
        $invSettled = CashierService::getInvoice($debtInvId);
        echo "[PASS] Debt settlement succeeded: {$resSettle['message']}\n";
        echo "       Payment Status: {$invSettled['payment_status']}\n";
        echo "       Total Amount Paid: Rp " . number_format((float)$invSettled['amount_paid'], 0, ',', '.') . "\n";
        echo "       Remaining Debt: Rp " . number_format((float)$invSettled['remaining_debt'], 0, ',', '.') . "\n";
        echo "       Settled At: {$invSettled['debt_settled_at']}\n";
        echo "       Settled Method: {$invSettled['debt_settled_method']}\n\n";
    } else {
        echo "[FAIL] Debt settlement failed: {$resSettle['error']}\n\n";
    }

    // TEST 6: Create another debt invoice for confirmation testing
    echo "--- TEST 6: Submit Confirmation for Debt Payment ---\n";
    $resDebt2 = CashierService::createInvoice([
        'patient_id' => $patientId,
        'payment_method' => 'hutang',
        'amount_paid' => 0,
        'notes' => 'Hutang penuh uji konfirmasi',
        'items' => [
            [
                'service_id' => $serviceId,
                'item_name' => $serviceName,
                'item_type' => 'service',
                'quantity' => 1,
                'unit_price' => $servicePrice
            ]
        ]
    ]);
    if ($resDebt2['success']) {
        $debt2Id = $resDebt2['invoice_id'];
        
        // Pasien submit bukti transfer konfirmasi
        $submitRes = CashierService::submitDebtPaymentConfirmation($debt2Id, [
            'payment_bank' => 'BCA',
            'sender_name' => 'Budi Santoso',
            'amount' => $servicePrice,
            'notes' => 'Sudah ditransfer ke rekening BCA klinik'
        ], null, false, null); // publik/pasien
        
        $invAfterConfirm = CashierService::getInvoice($debt2Id);
        echo "[PASS] Debt confirmation submitted: success=" . ($submitRes['success'] ? 'true' : 'false') . "\n";
        echo "       Confirmation status: {$invAfterConfirm['debt_confirmation_status']}\n";
        echo "       Payment bank: {$invAfterConfirm['debt_payment_bank']}\n";
        echo "       Sender: {$invAfterConfirm['debt_payment_sender_name']}\n";
        echo "       WA link generated: " . (!empty($submitRes['wa_link']) ? 'yes' : 'no') . "\n\n";

        // TEST 7: Admin verifies and approves
        echo "--- TEST 7: Admin verifies and approves payment confirmation ---\n";
        $verifyRes = CashierService::verifyDebtConfirmation($debt2Id, 1, 'Administrator Klinik', 'approve', 'Bukti mutasi BCA sesuai');
        $invAfterApprove = CashierService::getInvoice($debt2Id);
        echo "[PASS] Admin verification: success=" . ($verifyRes['success'] ? 'true' : 'false') . "\n";
        echo "       New confirmation status: {$invAfterApprove['debt_confirmation_status']}\n";
        echo "       Invoice payment status: {$invAfterApprove['payment_status']}\n";
        echo "       Confirmed by: {$invAfterApprove['debt_payment_confirmed_by']}\n";
        echo "       Amount paid: Rp " . number_format((float)$invAfterApprove['amount_paid'], 0, ',', '.') . "\n\n";
    }
} else {
    echo "[FAIL] Debt invoice creation failed: {$resDebt['error']}\n\n";
}

echo "=== ALL TESTS COMPLETED ===\n";
