<?php
namespace App\Controllers;

use App\Config\App;
use App\Config\Database;
use App\Models\Setting;
use App\Services\AuthService;
use App\Services\CashierService;
use PDO;

class CashierController
{
    /**
     * Cashier Register / POS View
     */
    public function index(string $role = 'admin'): void
    {
        AuthService::requireAnyRole(['admin', 'receptionist', 'petugas']);
        $user = AuthService::user();

        $patientId = (int) ($_GET['patient_id'] ?? 0);
        $appointmentId = (int) ($_GET['appointment_id'] ?? 0);

        $pdo = Database::getConnection();

        // Fetch Clinic Services
        $stmtServices = $pdo->query("SELECT * FROM clinic_services WHERE is_active = 1 ORDER BY id ASC");
        $services = $stmtServices->fetchAll(PDO::FETCH_ASSOC);

        // Pre-loaded Patient
        $preloadedPatient = null;
        if ($patientId > 0) {
            $stmtP = $pdo->prepare("SELECT * FROM patients WHERE id = ?");
            $stmtP->execute([$patientId]);
            $preloadedPatient = $stmtP->fetch(PDO::FETCH_ASSOC);
        } elseif ($appointmentId > 0) {
            $stmtA = $pdo->prepare("
                SELECT p.*, a.id as appt_id, a.booking_code, a.appointment_date, a.start_time, q.queue_number
                FROM appointments a
                JOIN patients p ON a.patient_id = p.id
                LEFT JOIN queues q ON a.id = q.appointment_id
                WHERE a.id = ?
            ");
            $stmtA->execute([$appointmentId]);
            $row = $stmtA->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $preloadedPatient = $row;
                $patientId = (int) $row['id'];
            }
        }

        // All patients for fast selector
        $stmtAll = $pdo->query("SELECT id, name, phone, deposit_balance, nik FROM patients ORDER BY name ASC");
        $patients = $stmtAll->fetchAll(PDO::FETCH_ASSOC);

        // Fetch today's clinical treatments (Dokter, Fisio, Asisten) for selected patient
        $todayTreatments = $patientId > 0 ? \App\Services\AssistantService::getTodayPatientTreatmentsSummary($patientId, date('Y-m-d')) : null;

        $layout = 'admin';

        App::view('cashier/index', [
            'title' => 'Meja Kasir & E-Nota - Klinik Dr. Lenny Tandya',
            'user' => $user,
            'services' => $services,
            'patients' => $patients,
            'preloadedPatient' => $preloadedPatient,
            'appointmentId' => $appointmentId,
            'todayTreatments' => $todayTreatments,
        ], $layout);
    }

    /**
     * Store and Process Invoice Checkout (POST /cashier/checkout)
     */
    public function checkout(): void
    {
        AuthService::requireAnyRole(['admin', 'receptionist', 'petugas']);
        $user = AuthService::user();

        // Support JSON or Form POST
        $raw = file_get_contents('php://input');
        $json = json_decode((string) $raw, true);

        $data = is_array($json) ? $json : $_POST;

        $data['cashier_id'] = $user['id'] ?? null;
        $data['cashier_name'] = $user['name'] ?? 'Kasir Klinik';

        // Parse items if passed as string JSON from form
        if (isset($data['items']) && is_string($data['items'])) {
            $data['items'] = json_decode($data['items'], true) ?: [];
        }

        $res = CashierService::createInvoice($data);

        $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || is_array($json);

        if ($isAjax) {
            App::json($res);
            return;
        }

        if ($res['success']) {
            App::setFlash('success', $res['message']);
            App::redirect('/invoices/' . $res['invoice_id']);
        } else {
            App::setFlash('error', $res['error']);
            $ref = $_SERVER['HTTP_REFERER'] ?? '/admin/cashier';
            App::redirect($ref);
        }
    }

    /**
     * Show Digital E-Nota Receipt (Print & Shareable)
     */
    public function showInvoice(int $id): void
    {
        AuthService::requireAnyRole(['admin', 'receptionist', 'petugas', 'dokter', 'fisio', 'patient']);
        $user = AuthService::user();

        $invoice = CashierService::getInvoice($id);
        if (!$invoice) {
            http_response_code(404);
            echo "404 Not Found: Data E-Nota tidak ditemukan.";
            exit;
        }

        // Patient can only view their own invoice
        if (($user['role'] ?? '') === 'patient') {
            $patId = (int) ($user['patient_id'] ?? 0);
            if ($patId > 0 && (int) $invoice['patient_id'] !== $patId) {
                http_response_code(403);
                echo "403 Forbidden: Anda tidak memiliki akses ke nota ini.";
                exit;
            }
        }

        $layout = in_array($user['role'] ?? '', ['admin', 'receptionist', 'petugas', 'dokter', 'fisio'], true)
            ? 'admin'
            : 'main';

        App::view('cashier/invoice_view', [
            'title' => 'E-Nota: ' . $invoice['invoice_number'],
            'invoice' => $invoice,
            'user' => $user
        ], $layout);
    }

    /**
     * Top-up Patient Deposit (POST /deposit/topup)
     */
    public function topupDeposit(): void
    {
        AuthService::requireAnyRole(['admin', 'receptionist', 'petugas']);
        $user = AuthService::user();

        $patientId = (int) ($_POST['patient_id'] ?? 0);
        $amount = (float) ($_POST['amount'] ?? 0);
        $paymentMethod = $_POST['payment_method'] ?? 'cash';
        $notes = $_POST['notes'] ?? null;

        $res = CashierService::topupDeposit(
            $patientId,
            $amount,
            $paymentMethod,
            $notes,
            (int) ($user['id'] ?? 0)
        );

        $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');

        if ($isAjax) {
            App::json($res);
            return;
        }

        if ($res['success']) {
            App::setFlash('success', $res['message']);
            if (!empty($_POST['redirect_to'])) {
                App::redirect($_POST['redirect_to']);
                return;
            }
            $role = $user['role'] ?? 'admin';
            $defaultHistory = ($role === 'receptionist' || $role === 'petugas') ? '/receptionist/deposit/history' : '/admin/deposit/history';
            App::redirect($defaultHistory);
            return;
        } else {
            App::setFlash('error', $res['error']);
            $ref = $_SERVER['HTTP_REFERER'] ?? '/admin/deposit';
            App::redirect($ref);
            return;
        }
    }

    /**
     * Get Patient Deposit Balance & History (GET /api/deposit/history?patient_id=X)
     */
    public function depositHistory(): void
    {
        AuthService::requireAnyRole(['admin', 'receptionist', 'petugas']);

        $patientId = (int) ($_GET['patient_id'] ?? 0);
        if ($patientId <= 0) {
            App::json(['success' => false, 'error' => 'Patient ID required.'], 400);
            return;
        }

        $balance = CashierService::getPatientDepositBalance($patientId);
        $history = CashierService::getPatientDepositHistory($patientId);

        App::json([
            'success' => true,
            'patient_id' => $patientId,
            'deposit_balance' => $balance,
            'deposit_balance_formatted' => 'Rp ' . number_format($balance, 0, ',', '.'),
            'history' => $history
        ]);
    }

    /**
     * Invoices History List (GET /admin/invoices)
     */
    public function history(): void
    {
        AuthService::requireAnyRole(['admin', 'receptionist']);
        $user = AuthService::user();
        $pdo = Database::getConnection();

        $selectedDate = $_GET['date'] ?? '';
        $startDate = $_GET['start_date'] ?? '';
        $endDate = $_GET['end_date'] ?? '';
        $search = $_GET['search'] ?? '';
        $method = $_GET['payment_method'] ?? '';
        $serviceId = !empty($_GET['service_id']) ? (int) $_GET['service_id'] : null;
        $cancellationStatus = $_GET['cancellation_status'] ?? '';
        $statusParam = $_GET['status'] ?? '';
        $paymentStatus = $_GET['payment_status'] ?? '';

        if ($cancellationStatus === 'unpaid' || $paymentStatus === 'unpaid' || $statusParam === 'unpaid') {
            $paymentStatus = 'unpaid';
            $cancellationStatus = '';
        }

        $filters = [
            'date' => $selectedDate,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'search' => $search,
            'payment_method' => $method,
            'service_id' => $serviceId,
            'cancellation_status' => $cancellationStatus,
            'payment_status' => $paymentStatus,
            'limit' => 200
        ];

        $invoices = CashierService::getInvoices($filters);

        // Fetch all clinic services for the filter dropdown
        $services = $pdo->query("SELECT id, service_name, category, price, is_active FROM clinic_services ORDER BY sort_order ASC, service_name ASC")->fetchAll(PDO::FETCH_ASSOC);

        // Daily/Date Summary Stats (use selected date filter if provided, otherwise today)
        $summaryDate = !empty($selectedDate) ? $selectedDate : date('Y-m-d');
        $todayInvoices = CashierService::getInvoices(['date' => $summaryDate, 'limit' => 500]);
        $todayGrossTotal = 0.0;
        $todayNetTotal = 0.0;
        $todayVoidTotal = 0.0;
        $todayDepositDeducted = 0.0;
        $todayCash = 0.0;
        $todayActiveCount = 0;
        $todayCancelledCount = 0;
        $todayPendingVoidCount = 0;
        $todayPendingVoidTotal = 0.0;
        foreach ($todayInvoices as $ti) {
            $tot = (float) ($ti['total_amount'] ?? 0);
            $todayGrossTotal += $tot;
            if (($ti['payment_status'] ?? 'paid') === 'cancelled' || ($ti['cancellation_status'] ?? '') === 'approved') {
                $todayCancelledCount++;
                $todayVoidTotal += $tot;
                continue;
            }
            if (($ti['cancellation_status'] ?? '') === 'pending') {
                $todayPendingVoidCount++;
                $todayPendingVoidTotal += $tot;
            }
            $todayActiveCount++;
            $todayNetTotal += $tot;
            $todayDepositDeducted += (float) ($ti['deposit_deducted'] ?? 0);
            if (($ti['payment_method'] ?? '') === 'cash') {
                $todayCash += $tot;
            }
        }
        $todayTotal = $todayNetTotal;

        $pendingVoidCount = CashierService::getPendingVoidCount();

        // Piutang / Hutang Pasien yang belum lunas
        $debtStats = $pdo->query("
            SELECT COALESCE(SUM(total_amount - amount_paid), 0) as total_debt,
                   COUNT(*) as count_debt
            FROM invoices
            WHERE payment_status = 'unpaid'
              AND (cancellation_status IS NULL OR cancellation_status != 'approved')
        ")->fetch(PDO::FETCH_ASSOC);
        $totalUnpaidDebt = (float) ($debtStats['total_debt'] ?? 0);
        $unpaidDebtCount = (int) ($debtStats['count_debt'] ?? 0);

        // Specific filtered service stats
        $filteredServiceStats = null;
        if ($serviceId > 0) {
            $stmtSrvStats = $pdo->prepare("
                SELECT COUNT(DISTINCT ii.invoice_id) as invoice_count,
                       COALESCE(SUM(ii.quantity), 0) as total_qty,
                       COALESCE(SUM(ii.subtotal), 0) as total_revenue,
                       cs.service_name, cs.category, cs.price
                FROM invoice_items ii
                JOIN clinic_services cs ON ii.service_id = cs.id
                JOIN invoices inv ON ii.invoice_id = inv.id
                WHERE cs.id = ?
            ");
            $stmtSrvStats->execute([$serviceId]);
            $filteredServiceStats = $stmtSrvStats->fetch(PDO::FETCH_ASSOC);
        }

        $layout = 'admin';

        App::view('cashier/history', [
            'title' => 'Riwayat Transaksi & E-Nota Kasir',
            'user' => $user,
            'invoices' => $invoices,
            'services' => $services,
            'filters' => $filters,
            'todayTotal' => $todayTotal,
            'todayNetTotal' => $todayNetTotal,
            'todayGrossTotal' => $todayGrossTotal,
            'todayVoidTotal' => $todayVoidTotal,
            'todayDepositDeducted' => $todayDepositDeducted,
            'todayCash' => $todayCash,
            'todayCount' => count($todayInvoices),
            'todayInvoices' => $todayInvoices,
            'todayActiveCount' => $todayActiveCount,
            'todayCancelledCount' => $todayCancelledCount,
            'todayPendingVoidCount' => $todayPendingVoidCount,
            'todayPendingVoidTotal' => $todayPendingVoidTotal,
            'summaryDate' => $summaryDate,
            'pendingVoidCount' => $pendingVoidCount,
            'totalUnpaidDebt' => $totalUnpaidDebt,
            'unpaidDebtCount' => $unpaidDebtCount,
            'filteredServiceStats' => $filteredServiceStats,
        ], $layout);
    }

    /**
     * Dedicated Page to Pay & Confirm Debt Payment (GET /invoices/{id}/pay)
     */
    public function payDebt(int $id): void
    {
        $user = AuthService::user();
        $invoice = CashierService::getInvoice($id);
        if (!$invoice) {
            http_response_code(404);
            echo "404 Not Found: Data E-Nota tidak ditemukan.";
            exit;
        }

        // Patient role check if logged in as patient
        if (($user['role'] ?? '') === 'patient') {
            $patId = (int) ($user['patient_id'] ?? 0);
            if ($patId > 0 && (int) $invoice['patient_id'] !== $patId) {
                http_response_code(403);
                echo "403 Forbidden: Anda tidak memiliki akses ke nota ini.";
                exit;
            }
        }

        $layout = in_array($user['role'] ?? '', ['admin', 'receptionist', 'petugas'], true) ? 'admin' : 'main';

        App::view('cashier/pay_debt', [
            'title' => 'Pembayaran & Konfirmasi Pelunasan: ' . $invoice['invoice_number'],
            'invoice' => $invoice,
            'user' => $user
        ], $layout);
    }

    /**
     * Submit Debt Payment Confirmation (POST /invoices/{id}/confirm-debt-payment)
     */
    public function confirmDebtPayment(int $id): void
    {
        $user = AuthService::user();

        $data = $_POST;
        if (!empty($user)) {
            if (in_array($user['role'] ?? '', ['admin', 'receptionist', 'petugas'], true)) {
                $data['cashier_id'] = $user['id'];
                $data['cashier_name'] = $user['name'] ?? 'Petugas Kasir';
            }
        }

        $file = $_FILES['proof_file'] ?? null;
        $res = CashierService::submitDebtPaymentConfirmation($id, $data, $file);

        $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');
        if ($isAjax) {
            App::json($res);
            return;
        }

        if ($res['success']) {
            App::setFlash('success', $res['message']);
        } else {
            App::setFlash('error', $res['error']);
        }

        App::redirect('/invoices/' . $id . '/pay');
    }

    /**
     * Review / Verify Debt Confirmation by Admin/Receptionist (POST /admin/cashier/verify-debt-confirmation)
     */
    public function verifyDebtConfirmation(): void
    {
        AuthService::requireAnyRole(['admin', 'receptionist']);
        $user = AuthService::user();

        $raw = file_get_contents('php://input');
        $json = json_decode((string) $raw, true);
        $data = is_array($json) ? $json : $_POST;

        $invoiceId = (int) ($data['invoice_id'] ?? 0);
        $decision = trim((string)($data['decision'] ?? 'approve'));
        $notes = trim((string)($data['review_notes'] ?? ''));

        $res = CashierService::verifyDebtConfirmation(
            $invoiceId,
            (int)($user['id'] ?? 0),
            $user['name'] ?? 'Admin',
            $decision,
            $notes
        );

        $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || is_array($json);
        if ($isAjax) {
            App::json($res);
            return;
        }

        if ($res['success']) {
            App::setFlash('success', $res['message']);
        } else {
            App::setFlash('error', $res['error']);
        }

        $ref = $_SERVER['HTTP_REFERER'] ?? '/admin/invoices';
        App::redirect($ref);
    }

    /**
     * Settle Debt for Unpaid Invoice (POST /invoices/{id}/settle-debt)
     */
    public function settleDebt(int $id): void
    {
        AuthService::requireAnyRole(['admin', 'receptionist', 'petugas']);
        $user = AuthService::user();

        $raw = file_get_contents('php://input');
        $json = json_decode((string) $raw, true);
        $data = is_array($json) ? $json : $_POST;

        $data['cashier_id'] = $user['id'] ?? null;
        $data['cashier_name'] = $user['name'] ?? 'Kasir Klinik';

        $res = CashierService::settleDebt($id, $data);

        $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || is_array($json);

        if ($isAjax) {
            App::json($res);
            return;
        }

        if ($res['success']) {
            App::setFlash('success', $res['message']);
        } else {
            App::setFlash('error', $res['error']);
        }
        App::redirect('/invoices/' . $id);
    }

    /**
     * Send WhatsApp Debt Reminder (POST /invoices/{id}/send-debt-reminder)
     */
    public function sendDebtReminder(int $id): void
    {
        AuthService::requireAnyRole(['admin', 'receptionist', 'petugas']);
        $res = CashierService::sendDebtReminder($id);
        App::json($res);
    }

    /**
     * Send E-Nota to Patient WhatsApp (POST /invoices/{id}/send-whatsapp)
     */
    public function sendWhatsAppReceipt(int $id): void
    {
        AuthService::requireAnyRole(['admin', 'receptionist', 'petugas']);
        $res = CashierService::sendReceiptWhatsApp($id);
        App::json($res);
    }

    /**
     * Dedicated Top-Up Saldo Deposit Pasien View
     */
    public function depositIndex(): void
    {
        AuthService::requireAnyRole(['admin', 'receptionist', 'petugas']);
        $user = AuthService::user();
        $pdo = Database::getConnection();

        $patientId = (int) ($_GET['patient_id'] ?? 0);

        // Preload patient if passed
        $preloadedPatient = null;
        if ($patientId > 0) {
            $stmtP = $pdo->prepare("SELECT * FROM patients WHERE id = ?");
            $stmtP->execute([$patientId]);
            $preloadedPatient = $stmtP->fetch(PDO::FETCH_ASSOC);
        }

        // All patients list for quick select
        $stmtAll = $pdo->query("SELECT id, name, phone, deposit_balance, nik FROM patients ORDER BY name ASC");
        $patients = $stmtAll->fetchAll(PDO::FETCH_ASSOC);

        // Deposit Stats
        $stats = CashierService::getDepositSummaryStats();

        // Recent 5 Top-Up transactions
        $recentTopups = CashierService::getAllDeposits(['type' => 'topup']);
        $recentTopups = array_slice($recentTopups, 0, 5);

        App::view('cashier/deposit_index', [
            'title' => 'Top-Up Saldo Pasien - Klinik Dr. Lenny Tandya',
            'user' => $user,
            'patients' => $patients,
            'preloadedPatient' => $preloadedPatient,
            'stats' => $stats,
            'recentTopups' => $recentTopups,
        ], 'admin');
    }

    /**
     * Dedicated Riwayat / Buku Besar Saldo Deposit Pasien View
     */
    public function depositHistoryPage(): void
    {
        AuthService::requireAnyRole(['admin', 'receptionist', 'petugas']);
        $user = AuthService::user();

        $filters = [
            'start_date' => $_GET['start_date'] ?? '',
            'end_date'   => $_GET['end_date'] ?? '',
            'type'       => $_GET['type'] ?? '',
            'search'     => trim($_GET['search'] ?? ''),
            'patient_id' => (int) ($_GET['patient_id'] ?? 0),
        ];

        $deposits = CashierService::getAllDeposits($filters);

        // Compute summary metrics for filtered results
        $totalTopup = 0.0;
        $totalDeducted = 0.0;
        foreach ($deposits as $d) {
            if ($d['transaction_type'] === 'topup') {
                $totalTopup += (float) $d['amount'];
            } elseif ($d['transaction_type'] === 'payment_deduction') {
                $totalDeducted += (float) $d['amount'];
            }
        }

        $overallStats = CashierService::getDepositSummaryStats();

        App::view('cashier/deposit_history', [
            'title' => 'Riwayat Buku Besar Saldo Deposit Pasien',
            'user' => $user,
            'deposits' => $deposits,
            'filters' => $filters,
            'totalTopup' => $totalTopup,
            'totalDeducted' => $totalDeducted,
            'overallStats' => $overallStats,
        ], 'admin');
    }

    /**
     * Show & Print Official Top-Up Deposit Receipt
     */
    public function showDepositReceipt(int $id): void
    {
        AuthService::requireAnyRole(['admin', 'receptionist', 'petugas', 'patient']);
        $user = AuthService::user();

        $deposit = CashierService::getDepositReceipt($id);
        if (!$deposit) {
            http_response_code(404);
            echo "404 Not Found: Data transaksi deposit tidak ditemukan.";
            exit;
        }

        if (($user['role'] ?? '') === 'patient') {
            $patId = (int) ($user['patient_id'] ?? 0);
            if ($patId > 0 && (int) $deposit['patient_id'] !== $patId) {
                http_response_code(403);
                echo "403 Forbidden: Anda tidak berhak melihat bukti transaksi ini.";
                exit;
            }
        }

        $layout = in_array($user['role'] ?? '', ['admin', 'receptionist', 'petugas'], true) ? 'admin' : 'main';

        App::view('cashier/deposit_receipt_view', [
            'title' => 'Kwitansi Deposit: DEP-' . str_pad((string)$deposit['id'], 6, '0', STR_PAD_LEFT),
            'deposit' => $deposit,
            'user' => $user,
        ], $layout);
    }

    /**
     * Quick Add Patient from Cashier (AJAX POST /cashier/quick-patient)
     */
    public function quickAddPatient(): void
    {
        AuthService::requireAnyRole(['admin', 'receptionist', 'petugas']);

        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $res = \App\Services\PatientService::createPatient($input);

        if (!$res['success']) {
            App::json(['success' => false, 'error' => $res['error'] ?? 'Gagal menambahkan pasien.'], 400);
            return;
        }

        App::json([
            'success' => true,
            'message' => "Pasien {$res['patient']['name']} berhasil ditambahkan dan akun login aktif!",
            'patient' => $res['patient'],
            'default_password' => $res['default_password'] ?? 'klinik123'
        ]);
    }

    /**
     * Export Riwayat E-Nota Kasir to Excel (.xls) or CSV (.csv)
     */
    public function exportInvoices(): void
    {
        AuthService::requireAnyRole(['admin', 'receptionist', 'petugas']);
        if (date_default_timezone_get() !== 'Asia/Jakarta') {
            date_default_timezone_set('Asia/Jakarta');
        }

        $format = strtolower($_GET['format'] ?? 'excel');
        if (!in_array($format, ['excel', 'csv', 'xls'], true)) {
            $format = 'excel';
        }

        $filters = [
            'date'           => $_GET['date'] ?? '',
            'start_date'     => $_GET['start_date'] ?? '',
            'end_date'       => $_GET['end_date'] ?? '',
            'search'         => trim($_GET['search'] ?? ''),
            'payment_method' => $_GET['payment_method'] ?? '',
            'service_id'     => !empty($_GET['service_id']) ? (int) $_GET['service_id'] : null,
            'limit'          => 5000
        ];

        $invoices = CashierService::getInvoices($filters);

        // Load items details for each invoice
        $pdo = Database::getConnection();
        $invoiceIds = array_column($invoices, 'id');
        if (!empty($invoiceIds)) {
            $inClause = implode(',', array_map('intval', $invoiceIds));
            $itemsStmt = $pdo->query("SELECT invoice_id, item_name, quantity, unit_price, subtotal FROM invoice_items WHERE invoice_id IN ({$inClause}) ORDER BY id ASC");
            $itemsByInvoice = [];
            while ($row = $itemsStmt->fetch(\PDO::FETCH_ASSOC)) {
                $itemsByInvoice[$row['invoice_id']][] = $row;
            }
            foreach ($invoices as &$inv) {
                $items = $itemsByInvoice[$inv['id']] ?? [];
                $itemSummaries = [];
                foreach ($items as $it) {
                    $itemSummaries[] = $it['item_name'] . ' (' . $it['quantity'] . 'x)';
                }
                $inv['items_summary'] = implode(', ', $itemSummaries);
            }
            unset($inv);
        }

        $filename = 'Laporan_ENota_Kasir_' . date('Ymd_His');

        if ($format === 'csv') {
            $this->outputInvoicesCsv($invoices, $filename);
        } else {
            $this->outputInvoicesExcel($invoices, $filename, $filters);
        }
    }

    protected function outputInvoicesCsv(array $invoices, string $filename): void
    {
        if (!headers_sent()) {
            header('Content-Type: text/csv; charset=UTF-8');
            header('Content-Disposition: attachment; filename="' . $filename . '.csv"');
        }
        $out = fopen('php://output', 'w');
        fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF)); // UTF-8 BOM
        fputcsv($out, [
            'No', 'No. E-Nota', 'Tanggal & Waktu Transaksi', 'Nama Pasien', 'No. WhatsApp',
            'Rincian Layanan / Item', 'Subtotal (Rp)', 'Diskon (Rp)', 'Total Tagihan (Rp)',
            'Metode Pembayaran', 'Tunai Diterima (Rp)', 'Kembalian (Rp)', 'Potong Deposit (Rp)',
            'Status', 'Catatan Transaksi'
        ]);

        $totalGross = 0.0;
        $totalVoid = 0.0;
        $totalNet = 0.0;
        $totalCash = 0.0;
        $totalDeposit = 0.0;
        $totalDiscount = 0.0;
        $activeCount = 0;
        $voidCount = 0;

        foreach ($invoices as $idx => $inv) {
            $isVoid = (($inv['payment_status'] ?? '') === 'cancelled' || ($inv['cancellation_status'] ?? '') === 'approved');
            $isPendingVoid = (($inv['cancellation_status'] ?? '') === 'pending');
            $tot = (float)($inv['total_amount'] ?? 0);
            $totalGross += $tot;

            $methodLabel = match($inv['payment_method']) {
                'deposit' => 'Potong Saldo Deposit',
                'cash' => 'Tunai (Cash)',
                'transfer' => 'Transfer Bank',
                'qris' => 'QRIS',
                'debit' => 'Kartu Debit',
                'free' => 'Gratis (Free)',
                'hutang' => 'Hutang (Belum Lunas)',
                default => strtoupper((string)$inv['payment_method'])
            };

            $discountVal = (float)($inv['discount'] ?? ($inv['discount_amount'] ?? 0));
            $paidVal = (float)($inv['amount_paid'] ?? ($inv['cash_received'] ?? 0));
            $changeVal = (float)($inv['change_amount'] ?? ($inv['cash_change'] ?? 0));
            $statusVal = $isVoid ? 'BATAL (VOID)' : ($isPendingVoid ? 'MENUNGGU ACC' : strtoupper($inv['payment_status'] ?? ($inv['status'] ?? 'PAID')));

            if ($isVoid) {
                $voidCount++;
                $totalVoid += $tot;
            } else {
                $activeCount++;
                $totalNet += $tot;
                if (($inv['payment_method'] ?? '') === 'cash') {
                    $totalCash += $paidVal;
                }
                $totalDeposit += (float)($inv['deposit_deducted'] ?? 0);
                $totalDiscount += $discountVal;
            }

            fputcsv($out, [
                $idx + 1,
                $inv['invoice_number'],
                $inv['created_at'],
                $inv['patient_name'] . ($isVoid ? ' (BATAL)' : ''),
                "'" . ($inv['patient_phone'] ?? '-'),
                $inv['items_summary'] ?? '-',
                (float)($inv['subtotal'] ?? 0),
                $discountVal,
                $tot,
                $methodLabel,
                $isVoid ? 0 : $paidVal,
                $isVoid ? 0 : $changeVal,
                (float)($inv['deposit_deducted'] ?? 0),
                $statusVal,
                $isVoid ? ('[BATAL/VOID: ' . ($inv['cancel_reason'] ?: 'Dibatalkan') . '] ' . ($inv['notes'] ?? '')) : ($inv['notes'] ?? '-')
            ]);
        }

        // Summary rows
        fputcsv($out, ['---', '---', '---', '---', '---', '---', '---', '---', '---', '---', '---', '---', '---', '---', '---']);
        fputcsv($out, ['', '', '', '', '', 'TOTAL KOTOR (GROSS - ' . count($invoices) . ' NOTA)', '', $totalDiscount, $totalGross, '', '', '', $totalDeposit, 'GROSS', 'Sebelum dikurangi void']);
        fputcsv($out, ['', '', '', '', '', 'TOTAL BATAL (VOID - ' . $voidCount . ' NOTA)', '', '', '-' . $totalVoid, '', '', '', '', 'VOID', 'Tidak masuk omset sah']);
        fputcsv($out, ['', '', '', '', '', 'TOTAL PENDAPATAN BERSIH (NET - ' . $activeCount . ' NOTA)', '', $totalDiscount, $totalNet, '', $totalCash, '', $totalDeposit, 'NET REVENUE', 'Pendapatan sah diterima']);

        fclose($out);
        if (PHP_SAPI !== 'cli') {
            exit;
        }
    }

    protected function outputInvoicesExcel(array $invoices, string $filename, array $filters = []): void
    {
        if (!headers_sent()) {
            header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
            header('Content-Disposition: attachment; filename="' . $filename . '.xls"');
            header('Pragma: no-cache');
            header('Expires: 0');
        }

        try {
            $clinicName = class_exists('\App\Models\Setting') ? Setting::get('clinic_name', 'Klinik Dr. Lenny Tandya') : 'Klinik Dr. Lenny Tandya';
        } catch (\Throwable $e) {
            $clinicName = 'Klinik Dr. Lenny Tandya';
        }

        $totalGross = 0.0;
        $totalVoid = 0.0;
        $totalNet = 0.0;
        $totalCash = 0.0;
        $totalDeposit = 0.0;
        $totalDiscount = 0.0;
        $activeCount = 0;
        $voidCount = 0;

        foreach ($invoices as $inv) {
            $isVoid = (($inv['payment_status'] ?? '') === 'cancelled' || ($inv['cancellation_status'] ?? '') === 'approved');
            $tot = (float) ($inv['total_amount'] ?? 0);
            $totalGross += $tot;

            if ($isVoid) {
                $voidCount++;
                $totalVoid += $tot;
            } else {
                $activeCount++;
                $totalNet += $tot;
                if (($inv['payment_method'] ?? '') === 'cash') {
                    $totalCash += (float) ($inv['amount_paid'] ?? ($inv['cash_received'] ?? $tot));
                }
                $totalDeposit += (float) ($inv['deposit_deducted'] ?? 0);
                $totalDiscount += (float) ($inv['discount'] ?? ($inv['discount_amount'] ?? 0));
            }
        }

        echo '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">';
        echo '<head><meta http-equiv="Content-Type" content="text/html; charset=UTF-8">';
        echo '<style>
            body { font-family: Calibri, Arial, sans-serif; font-size: 11pt; color: #0f172a; }
            table { border-collapse: collapse; width: 100%; margin-top: 10px; }
            th { background-color: #059669; color: #ffffff; font-weight: bold; border: 1px solid #cbd5e1; padding: 8px 10px; text-align: center; }
            td { border: 1px solid #e2e8f0; padding: 6px 8px; vertical-align: middle; }
            .num { mso-number-format:"\#\,\#\#0"; text-align: right; }
            .text { mso-number-format:"\@"; }
            .center { text-align: center; }
            .total-row { font-weight: bold; background-color: #ecfdf5; border-top: 2px solid #059669; }
        </style></head><body>';

        echo '<h2>' . htmlspecialchars($clinicName) . '</h2>';
        echo '<h3 style="margin-top: -5px; color: #047857;">LAPORAN RIWAYAT TRANSAKSI &amp; E-NOTA KASIR</h3>';
        echo '<p style="font-size: 10pt; color: #475569;">Dicetak pada: ' . date('d/m/Y H:i:s') . ' WIB | Total: ' . count($invoices) . ' Transaksi (Aktif: ' . $activeCount . ' | Batal: ' . $voidCount . ')</p>';
        echo '<table border="1">';
        echo '<thead><tr>
            <th>No</th>
            <th>No. E-Nota</th>
            <th>Waktu Transaksi</th>
            <th>Nama Pasien</th>
            <th>No. WhatsApp</th>
            <th>Rincian Layanan / Item</th>
            <th>Subtotal (Rp)</th>
            <th>Diskon (Rp)</th>
            <th>Total Tagihan (Rp)</th>
            <th>Metode Pembayaran</th>
            <th>Tunai Diterima (Rp)</th>
            <th>Kembalian (Rp)</th>
            <th>Potong Deposit (Rp)</th>
            <th>Status</th>
            <th>Catatan Kasir</th>
        </tr></thead><tbody>';

        foreach ($invoices as $idx => $inv) {
            $isVoid = (($inv['payment_status'] ?? '') === 'cancelled' || ($inv['cancellation_status'] ?? '') === 'approved');
            $isPendingVoid = (($inv['cancellation_status'] ?? '') === 'pending');

            $methodLabel = match($inv['payment_method']) {
                'deposit' => 'Potong Saldo Deposit',
                'cash' => 'Tunai (Cash)',
                'transfer' => 'Transfer Bank',
                'qris' => 'QRIS',
                'debit' => 'Kartu Debit',
                'free' => 'Gratis (Free)',
                'hutang' => 'Hutang (Belum Lunas)',
                default => strtoupper((string)$inv['payment_method'])
            };

            $discountVal = (float)($inv['discount'] ?? ($inv['discount_amount'] ?? 0));
            $paidVal = (float)($inv['amount_paid'] ?? ($inv['cash_received'] ?? 0));
            $changeVal = (float)($inv['change_amount'] ?? ($inv['cash_change'] ?? 0));
            $statusVal = $isVoid ? 'BATAL (VOID)' : ($isPendingVoid ? 'MENUNGGU ACC' : strtoupper($inv['payment_status'] ?? ($inv['status'] ?? 'PAID')));

            $rowStyle = $isVoid ? ' style="background-color: #fef2f2; color: #991b1b;"' : '';
            $numColor = $isVoid ? '#dc2626; text-decoration: line-through;' : '#047857;';

            echo '<tr' . $rowStyle . '>';
            echo '<td class="center">' . ($idx + 1) . '</td>';
            echo '<td class="text center" style="font-weight: bold;">' . htmlspecialchars($inv['invoice_number']) . '</td>';
            echo '<td class="center">' . htmlspecialchars(date('d/m/Y H:i', strtotime($inv['created_at']))) . '</td>';
            echo '<td>' . htmlspecialchars($inv['patient_name']) . ($isVoid ? ' <em>(BATAL)</em>' : '') . '</td>';
            echo '<td class="text center">' . htmlspecialchars((string)($inv['patient_phone'] ?? '-')) . '</td>';
            echo '<td>' . htmlspecialchars($inv['items_summary'] ?? '-') . '</td>';
            echo '<td class="num">' . (float)($inv['subtotal'] ?? 0) . '</td>';
            echo '<td class="num">' . $discountVal . '</td>';
            echo '<td class="num" style="font-weight: bold; color: ' . $numColor . '">' . (float)($inv['total_amount'] ?? 0) . '</td>';
            echo '<td class="center">' . htmlspecialchars($methodLabel) . '</td>';
            echo '<td class="num">' . ($isVoid ? 0 : $paidVal) . '</td>';
            echo '<td class="num">' . ($isVoid ? 0 : $changeVal) . '</td>';
            echo '<td class="num" style="color: #7c3aed;">' . (float)($inv['deposit_deducted'] ?? 0) . '</td>';
            echo '<td class="center" style="font-weight: bold; color: ' . ($isVoid ? '#dc2626' : '#15803d') . ';">' . htmlspecialchars($statusVal) . '</td>';
            echo '<td>' . htmlspecialchars($isVoid ? ('[BATAL/VOID: ' . ($inv['cancel_reason'] ?: 'Dibatalkan') . '] ' . ($inv['notes'] ?? '')) : ($inv['notes'] ?? '-')) . '</td>';
            echo '</tr>';
        }

        echo '<tr style="font-weight: bold; background-color: #f8fafc; border-top: 2px solid #cbd5e1;">';
        echo '<td colspan="6" style="text-align: right; color: #475569;">TOTAL TRANSAKSI KOTOR (GROSS - ' . count($invoices) . ' NOTA):</td>';
        echo '<td class="num">-</td>';
        echo '<td class="num">' . $totalDiscount . '</td>';
        echo '<td class="num" style="font-size: 11pt; color: #334155;">' . $totalGross . '</td>';
        echo '<td class="center">-</td>';
        echo '<td class="num">-</td>';
        echo '<td class="num">-</td>';
        echo '<td class="num">' . $totalDeposit . '</td>';
        echo '<td colspan="2" style="font-size: 9pt; color: #64748b;">Sebelum dikurangi void</td>';
        echo '</tr>';

        echo '<tr style="font-weight: bold; background-color: #fef2f2; color: #b91c1c;">';
        echo '<td colspan="6" style="text-align: right; color: #b91c1c;">TOTAL TRANSAKSI BATAL (VOID - ' . $voidCount . ' NOTA):</td>';
        echo '<td class="num">-</td>';
        echo '<td class="num">-</td>';
        echo '<td class="num" style="font-size: 11pt; color: #dc2626;">- ' . $totalVoid . '</td>';
        echo '<td class="center">-</td>';
        echo '<td class="num">-</td>';
        echo '<td class="num">-</td>';
        echo '<td class="num">-</td>';
        echo '<td colspan="2" style="font-size: 9pt; color: #b91c1c;">Tidak masuk omset sah klinik</td>';
        echo '</tr>';

        echo '<tr class="total-row" style="font-weight: bold; background-color: #ecfdf5; border-top: 2px solid #059669; border-bottom: 2px solid #059669;">';
        echo '<td colspan="6" style="text-align: right; font-size: 11pt; color: #065f46;">TOTAL PENDAPATAN BERSIH (NET - ' . $activeCount . ' NOTA):</td>';
        echo '<td class="num">-</td>';
        echo '<td class="num">' . $totalDiscount . '</td>';
        echo '<td class="num" style="font-size: 12pt; color: #047857;">' . $totalNet . '</td>';
        echo '<td class="center">-</td>';
        echo '<td class="num" style="font-size: 11pt; color: #0284c7;">' . $totalCash . '</td>';
        echo '<td class="num">-</td>';
        echo '<td class="num" style="font-size: 11pt; color: #7c3aed;">' . $totalDeposit . '</td>';
        echo '<td colspan="2" style="color: #065f46; font-size: 9pt;">Pendapatan Sah Diterima Klinik</td>';
        echo '</tr>';

        echo '</tbody></table></body></html>';
        if (PHP_SAPI !== 'cli') {
            exit;
        }
    }

    /**
     * Export Riwayat Buku Besar Saldo Deposit to Excel (.xls) or CSV (.csv)
     */
    public function exportDeposits(): void
    {
        AuthService::requireAnyRole(['admin', 'receptionist', 'petugas']);
        if (date_default_timezone_get() !== 'Asia/Jakarta') {
            date_default_timezone_set('Asia/Jakarta');
        }

        $format = strtolower($_GET['format'] ?? 'excel');
        if (!in_array($format, ['excel', 'csv', 'xls'], true)) {
            $format = 'excel';
        }

        $filters = [
            'start_date' => $_GET['start_date'] ?? '',
            'end_date'   => $_GET['end_date'] ?? '',
            'type'       => $_GET['type'] ?? '',
            'search'     => trim($_GET['search'] ?? ''),
            'patient_id' => (int) ($_GET['patient_id'] ?? 0),
            'limit'      => 5000
        ];

        $deposits = CashierService::getAllDeposits($filters);
        $filename = 'Laporan_Riwayat_Deposit_' . date('Ymd_His');

        if ($format === 'csv') {
            $this->outputDepositsCsv($deposits, $filename);
        } else {
            $this->outputDepositsExcel($deposits, $filename, $filters);
        }
    }

    protected function outputDepositsCsv(array $deposits, string $filename): void
    {
        if (!headers_sent()) {
            header('Content-Type: text/csv; charset=UTF-8');
            header('Content-Disposition: attachment; filename="' . $filename . '.csv"');
        }
        $out = fopen('php://output', 'w');
        fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF)); // UTF-8 BOM
        fputcsv($out, [
            'No', 'No. Mutasi', 'Tanggal & Waktu Transaksi', 'Nama Pasien', 'No. WhatsApp', 'NIK Pasien',
            'Jenis Mutasi', 'Nominal Transaksi (Rp)', 'Saldo Sebelum (Rp)', 'Saldo Sesudah (Rp)',
            'Metode Pembayaran', 'No. E-Nota Terkait', 'Petugas / Kasir', 'Catatan / Keterangan'
        ]);

        foreach ($deposits as $idx => $d) {
            $typeLabel = match($d['transaction_type']) {
                'topup' => 'Top-Up Saldo (Masuk)',
                'payment_deduction' => 'Pemakaian Kasir (Keluar)',
                'refund' => 'Refund / Pengembalian',
                default => strtoupper((string)$d['transaction_type'])
            };

            fputcsv($out, [
                $idx + 1,
                'DEP-' . str_pad((string)$d['id'], 6, '0', STR_PAD_LEFT),
                $d['created_at'],
                $d['patient_name'],
                "'" . ($d['patient_phone'] ?? '-'),
                "'" . ($d['patient_nik'] ?? '-'),
                $typeLabel,
                (float)$d['amount'],
                (float)$d['balance_before'],
                (float)$d['balance_after'],
                strtoupper($d['payment_method'] ?? '-'),
                $d['invoice_number'] ?? '-',
                $d['creator_name'] ?? 'Sistem',
                $d['notes'] ?? '-'
            ]);
        }
        fclose($out);
        if (PHP_SAPI !== 'cli') {
            exit;
        }
    }

    protected function outputDepositsExcel(array $deposits, string $filename, array $filters = []): void
    {
        if (!headers_sent()) {
            header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
            header('Content-Disposition: attachment; filename="' . $filename . '.xls"');
            header('Pragma: no-cache');
            header('Expires: 0');
        }

        try {
            $clinicName = class_exists('\App\Models\Setting') ? Setting::get('clinic_name', 'Klinik Dr. Lenny Tandya') : 'Klinik Dr. Lenny Tandya';
        } catch (\Throwable $e) {
            $clinicName = 'Klinik Dr. Lenny Tandya';
        }

        $totalTopup = 0.0;
        $totalDeducted = 0.0;
        foreach ($deposits as $d) {
            if ($d['transaction_type'] === 'topup') {
                $totalTopup += (float) $d['amount'];
            } elseif ($d['transaction_type'] === 'payment_deduction') {
                $totalDeducted += (float) $d['amount'];
            }
        }

        echo '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">';
        echo '<head><meta http-equiv="Content-Type" content="text/html; charset=UTF-8">';
        echo '<style>
            body { font-family: Calibri, Arial, sans-serif; font-size: 11pt; color: #0f172a; }
            table { border-collapse: collapse; width: 100%; margin-top: 10px; }
            th { background-color: #047857; color: #ffffff; font-weight: bold; border: 1px solid #cbd5e1; padding: 8px 10px; text-align: center; }
            td { border: 1px solid #e2e8f0; padding: 6px 8px; vertical-align: middle; }
            .num { mso-number-format:"\#\,\#\#0"; text-align: right; }
            .text { mso-number-format:"\@"; }
            .center { text-align: center; }
            .total-row { font-weight: bold; background-color: #ecfdf5; border-top: 2px solid #047857; }
        </style></head><body>';

        echo '<h2>' . htmlspecialchars($clinicName) . '</h2>';
        echo '<h3 style="margin-top: -5px; color: #047857;">BUKU BESAR &amp; RIWAYAT MUTASI SALDO DEPOSIT PASIEN</h3>';
        echo '<p style="font-size: 10pt; color: #475569;">Dicetak pada: ' . date('d/m/Y H:i:s') . ' WIB | Total Data: ' . count($deposits) . ' Transaksi Mutasi</p>';
        echo '<table border="1">';
        echo '<thead><tr>
            <th>No</th>
            <th>No. Mutasi</th>
            <th>Waktu Mutasi</th>
            <th>Nama Pasien</th>
            <th>No. WhatsApp</th>
            <th>NIK Pasien</th>
            <th>Jenis Mutasi</th>
            <th>Nominal Transaksi (Rp)</th>
            <th>Saldo Sebelum (Rp)</th>
            <th>Saldo Sesudah (Rp)</th>
            <th>Metode Top-Up</th>
            <th>No. E-Nota Terkait</th>
            <th>Petugas / Kasir</th>
            <th>Catatan / Keterangan</th>
        </tr></thead><tbody>';

        foreach ($deposits as $idx => $d) {
            $typeLabel = match($d['transaction_type']) {
                'topup' => 'TOP-UP SALDO (MASUK)',
                'payment_deduction' => 'PEMAKAIAN KASIR (KELUAR)',
                'refund' => 'REFUND / PENGEMBALIAN',
                default => strtoupper((string)$d['transaction_type'])
            };

            $nominalColor = ($d['transaction_type'] === 'topup') ? '#047857' : '#b91c1c';

            echo '<tr>';
            echo '<td class="center">' . ($idx + 1) . '</td>';
            echo '<td class="text center" style="font-weight: bold;">DEP-' . str_pad((string)$d['id'], 6, '0', STR_PAD_LEFT) . '</td>';
            echo '<td class="center">' . htmlspecialchars(date('d/m/Y H:i', strtotime($d['created_at']))) . '</td>';
            echo '<td style="font-weight: bold;">' . htmlspecialchars($d['patient_name']) . '</td>';
            echo '<td class="text center">' . htmlspecialchars($d['patient_phone'] ?? '-') . '</td>';
            echo '<td class="text center">' . htmlspecialchars($d['patient_nik'] ?? '-') . '</td>';
            echo '<td class="center" style="font-weight: 600;">' . htmlspecialchars($typeLabel) . '</td>';
            echo '<td class="num" style="font-weight: bold; color: ' . $nominalColor . ';">' . (float)$d['amount'] . '</td>';
            echo '<td class="num">' . (float)$d['balance_before'] . '</td>';
            echo '<td class="num" style="font-weight: bold;">' . (float)$d['balance_after'] . '</td>';
            echo '<td class="center">' . htmlspecialchars(strtoupper($d['payment_method'] ?? '-')) . '</td>';
            echo '<td class="text center">' . htmlspecialchars($d['invoice_number'] ?? '-') . '</td>';
            echo '<td>' . htmlspecialchars($d['creator_name'] ?? 'Sistem') . '</td>';
            echo '<td>' . htmlspecialchars($d['notes'] ?? '-') . '</td>';
            echo '</tr>';
        }

        echo '<tr class="total-row">';
        echo '<td colspan="7" style="text-align: right;">TOTAL TOP-UP MASUK:</td>';
        echo '<td class="num" style="color: #047857; font-size: 12pt;">' . $totalTopup . '</td>';
        echo '<td colspan="6">-</td>';
        echo '</tr>';
        echo '<tr class="total-row">';
        echo '<td colspan="7" style="text-align: right;">TOTAL PEMAKAIAN KASIR:</td>';
        echo '<td class="num" style="color: #b91c1c; font-size: 12pt;">' . $totalDeducted . '</td>';
        echo '<td colspan="6">-</td>';
        echo '</tr>';

        echo '</tbody></table></body></html>';
        if (PHP_SAPI !== 'cli') {
            exit;
        }
    }

    /**
     * Master Layanan & Tarif Kasir (GET /admin/services)
     */
    public function servicesIndex(): void
    {
        AuthService::requireRole('admin');
        $user = AuthService::user();
        $pdo = Database::getConnection();

        $stmt = $pdo->query("SELECT * FROM clinic_services ORDER BY sort_order ASC, id ASC");
        $services = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Group by category for quick overview
        $grouped = [];
        $totalActive = 0;
        foreach ($services as $srv) {
            $cat = !empty($srv['category']) ? $srv['category'] : 'Umum';
            $grouped[$cat][] = $srv;
            if ((int) $srv['is_active'] === 1) {
                $totalActive++;
            }
        }

        App::view('admin/services', [
            'title' => 'Master Layanan & Tarif Meja Kasir',
            'user' => $user,
            'services' => $services,
            'grouped' => $grouped,
            'totalServices' => count($services),
            'totalActive' => $totalActive,
        ], 'admin');
    }

    /**
     * Save / Update Master Layanan (POST /admin/services/save)
     */
    public function saveService(): void
    {
        AuthService::requireRole('admin');
        $pdo = Database::getConnection();

        $id = (int) ($_POST['id'] ?? ($_POST['service_id'] ?? 0));
        $name = trim($_POST['service_name'] ?? '');
        $category = trim($_POST['category'] ?? 'Umum');
        $therapistCode = trim($_POST['therapist_code'] ?? '');
        $therapistCode = $therapistCode !== '' ? strtoupper($therapistCode) : null;
        $price = (float) str_replace(['.', ','], ['', '.'], (string) ($_POST['price'] ?? '0'));
        $duration = (int) ($_POST['duration_minutes'] ?? 60);
        $description = trim($_POST['description'] ?? '');
        $isActive = isset($_POST['is_active']) ? (int) $_POST['is_active'] : 1;
        $sortOrder = (int) ($_POST['sort_order'] ?? 0);

        if ($name === '') {
            App::setFlash('error', 'Nama layanan / tindakan wajib diisi.');
            App::redirect('/admin/services');
            return;
        }

        if ($price < 0) {
            App::setFlash('error', 'Tarif nominal tidak boleh negatif.');
            App::redirect('/admin/services');
            return;
        }

        if ($id > 0) {
            $stmt = $pdo->prepare("
                UPDATE clinic_services
                SET service_name = ?, category = ?, therapist_code = ?, price = ?,
                    duration_minutes = ?, description = ?, is_active = ?, sort_order = ?, updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ");
            $stmt->execute([$name, $category, $therapistCode, $price, $duration, $description, $isActive, $sortOrder, $id]);
            App::setFlash('success', "Layanan \"{$name}\" berhasil diperbarui.");
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO clinic_services (service_name, category, therapist_code, price, duration_minutes, description, is_active, sort_order, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
            ");
            $stmt->execute([$name, $category, $therapistCode, $price, $duration, $description, $isActive, $sortOrder]);
            App::setFlash('success', "Layanan baru \"{$name}\" berhasil ditambahkan ke Meja Kasir.");
        }

        App::redirect('/admin/services');
    }

    /**
     * Toggle Active Status (POST /admin/services/toggle)
     */
    public function toggleService(): void
    {
        AuthService::requireRole('admin');
        $pdo = Database::getConnection();

        $id = (int) ($_POST['id'] ?? ($_POST['service_id'] ?? 0));
        if ($id > 0) {
            $pdo->prepare("UPDATE clinic_services SET is_active = CASE WHEN is_active = 1 THEN 0 ELSE 1 END, updated_at = CURRENT_TIMESTAMP WHERE id = ?")
                ->execute([$id]);
            
            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
                $status = (int) $pdo->query("SELECT is_active FROM clinic_services WHERE id = {$id}")->fetchColumn();
                App::json(['success' => true, 'is_active' => $status]);
                return;
            }
            App::setFlash('success', 'Status layanan berhasil diubah.');
        }

        App::redirect('/admin/services');
    }

    /**
     * Delete Service (POST /admin/services/delete)
     */
    public function deleteService(): void
    {
        AuthService::requireRole('admin');
        $pdo = Database::getConnection();

        $id = (int) ($_POST['id'] ?? ($_POST['service_id'] ?? 0));
        if ($id > 0) {
            $stmtName = $pdo->prepare("SELECT service_name FROM clinic_services WHERE id = ?");
            $stmtName->execute([$id]);
            $serviceName = $stmtName->fetchColumn() ?: 'Layanan';

            // Safe unlink from invoice_items so historical records keep full item_name and price
            $pdo->prepare("UPDATE invoice_items SET service_id = NULL WHERE service_id = ?")->execute([$id]);

            // Delete permanently from clinic_services
            $pdo->prepare("DELETE FROM clinic_services WHERE id = ?")->execute([$id]);
            App::setFlash('success', "Layanan \"{$serviceName}\" berhasil dihapus.");
        }

        App::redirect('/admin/services');
    }

    /**
     * Resepsionis / Kasir mengajukan permohonan pembatalan nota (POST /cashier/cancel-request)
     */
    public function requestCancel(): void
    {
        AuthService::requireAnyRole(['admin', 'receptionist', 'petugas']);
        $user = AuthService::user();
        $invoiceId = (int) ($_POST['invoice_id'] ?? 0);
        $reason = trim($_POST['reason'] ?? '');

        if ($invoiceId <= 0 || $reason === '') {
            App::setFlash('error', 'Nomor E-Nota dan alasan pembatalan wajib diisi.');
            $referer = $_SERVER['HTTP_REFERER'] ?? '/admin/invoices';
            App::redirect($referer);
            return;
        }

        $res = CashierService::requestCancellation(
            $invoiceId,
            (int) $user['id'],
            $user['name'] ?? 'Petugas Kasir',
            $reason
        );

        if ($res['success']) {
            App::setFlash('success', $res['message']);
        } else {
            App::setFlash('error', $res['error']);
        }

        $referer = $_SERVER['HTTP_REFERER'] ?? '/admin/invoices';
        App::redirect($referer);
    }

    /**
     * Admin me-review permohonan pembatalan (POST /admin/cashier/cancel-review)
     */
    public function reviewCancel(): void
    {
        AuthService::requireRole('admin');
        $user = AuthService::user();
        $invoiceId = (int) ($_POST['invoice_id'] ?? 0);
        $decision = strtolower(trim($_POST['decision'] ?? '')); // 'approve' or 'reject'
        $reviewNotes = trim($_POST['review_notes'] ?? '');

        if ($invoiceId <= 0 || !in_array($decision, ['approve', 'reject'], true)) {
            App::setFlash('error', 'Parameter persetujuan pembatalan tidak valid.');
            $referer = $_SERVER['HTTP_REFERER'] ?? '/admin/cashier/void-requests';
            App::redirect($referer);
            return;
        }

        $res = CashierService::reviewCancellation(
            $invoiceId,
            (int) $user['id'],
            $user['name'] ?? 'Administrator',
            $decision,
            $reviewNotes
        );

        if ($res['success']) {
            App::setFlash('success', $res['message']);
        } else {
            App::setFlash('error', $res['error']);
        }

        $referer = $_SERVER['HTTP_REFERER'] ?? '/admin/cashier/void-requests';
        App::redirect($referer);
    }

    /**
     * Admin melakukan pembatalan langsung (Instant Void) (POST /admin/cashier/direct-void)
     */
    public function directVoid(): void
    {
        AuthService::requireRole('admin');
        $user = AuthService::user();
        $invoiceId = (int) ($_POST['invoice_id'] ?? 0);
        $reason = trim($_POST['reason'] ?? '');

        if ($invoiceId <= 0 || $reason === '') {
            App::setFlash('error', 'Nomor E-Nota dan alasan pembatalan wajib diisi.');
            $referer = $_SERVER['HTTP_REFERER'] ?? '/admin/invoices';
            App::redirect($referer);
            return;
        }

        $res = CashierService::directAdminVoid(
            $invoiceId,
            (int) $user['id'],
            $user['name'] ?? 'Administrator',
            $reason
        );

        if ($res['success']) {
            App::setFlash('success', $res['message']);
        } else {
            App::setFlash('error', $res['error']);
        }

        $referer = $_SERVER['HTTP_REFERER'] ?? '/admin/invoices';
        App::redirect($referer);
    }

    /**
     * Halaman Khusus Persetujuan Pembatalan Transaksi Kasir (GET /admin/cashier/void-requests)
     */
    public function voidRequests(): void
    {
        AuthService::requireRole('admin');
        $user = AuthService::user();
        $pdo = Database::getConnection();

        $statusFilter = $_GET['status'] ?? 'pending'; // 'pending', 'approved', 'rejected', 'all'
        
        $params = [];
        $sql = "
            SELECT inv.*, p.name as patient_name, p.phone as patient_phone
            FROM invoices inv
            JOIN patients p ON inv.patient_id = p.id
            WHERE 1=1
        ";

        if ($statusFilter === 'pending') {
            $sql .= " AND inv.cancellation_status = 'pending'";
        } elseif ($statusFilter === 'approved') {
            $sql .= " AND inv.cancellation_status = 'approved'";
        } elseif ($statusFilter === 'rejected') {
            $sql .= " AND inv.cancellation_status = 'rejected'";
        } else {
            // all that had cancellation activity
            $sql .= " AND inv.cancellation_status != 'none'";
        }

        $sql .= " ORDER BY inv.id DESC LIMIT 300";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $invoices = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Fetch items summary for each invoice
        if (!empty($invoices)) {
            $invIds = array_column($invoices, 'id');
            $inClause = implode(',', array_map('intval', $invIds));
            try {
                $itemsStmt = $pdo->query("SELECT invoice_id, item_name FROM invoice_items WHERE invoice_id IN ({$inClause}) ORDER BY id ASC");
                $itemsByInv = [];
                while ($it = $itemsStmt->fetch(PDO::FETCH_ASSOC)) {
                    $itemsByInv[$it['invoice_id']][] = $it['item_name'];
                }
                foreach ($invoices as &$inv) {
                    $inv['items_summary'] = implode(', ', $itemsByInv[$inv['id']] ?? []);
                }
                unset($inv);
            } catch (\Throwable $e) {}
        }

        // Stats
        $pendingCount = (int) $pdo->query("SELECT COUNT(*) FROM invoices WHERE cancellation_status = 'pending'")->fetchColumn();
        $approvedCount = (int) $pdo->query("SELECT COUNT(*) FROM invoices WHERE cancellation_status = 'approved'")->fetchColumn();
        $rejectedCount = (int) $pdo->query("SELECT COUNT(*) FROM invoices WHERE cancellation_status = 'rejected'")->fetchColumn();

        App::view('cashier/void_requests', [
            'title' => 'Persetujuan Pembatalan Transaksi Kasir (Void Requests)',
            'user' => $user,
            'invoices' => $invoices,
            'statusFilter' => $statusFilter,
            'pendingCount' => $pendingCount,
            'approvedCount' => $approvedCount,
            'rejectedCount' => $rejectedCount,
        ], 'admin');
    }
}
