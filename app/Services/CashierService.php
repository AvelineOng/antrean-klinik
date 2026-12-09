<?php
namespace App\Services;

use App\Config\Database;
use App\Models\Setting;
use PDO;

class CashierService
{
    /**
     * Get patient's current deposit balance
     */
    public static function getPatientDepositBalance(int $patientId): float
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT deposit_balance FROM patients WHERE id = ?");
        $stmt->execute([$patientId]);
        $val = $stmt->fetchColumn();
        return $val !== false ? (float) $val : 0.00;
    }

    /**
     * Top-up patient deposit balance
     */
    public static function topupDeposit(int $patientId, float $amount, string $paymentMethod = 'cash', ?string $notes = null, ?int $userId = null): array
    {
        if ($amount <= 0) {
            return ['success' => false, 'error' => 'Nominal deposit harus lebih dari Rp 0.'];
        }

        $pdo = Database::getConnection();
        $pdo->beginTransaction();

        try {
            // Lock patient row for update (MySQL row lock)
            $isMysql = ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql');
            $lockSql = $isMysql ? ' FOR UPDATE' : '';
            $stmtLock = $pdo->prepare("SELECT id, name, phone, deposit_balance FROM patients WHERE id = ?{$lockSql}");
            $stmtLock->execute([$patientId]);
            $patient = $stmtLock->fetch();

            if (!$patient) {
                $pdo->rollBack();
                return ['success' => false, 'error' => 'Data pasien tidak ditemukan.'];
            }

            $balanceBefore = (float) $patient['deposit_balance'];
            $balanceAfter = $balanceBefore + $amount;

            // Update patient balance
            $stmtUpd = $pdo->prepare("UPDATE patients SET deposit_balance = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
            $stmtUpd->execute([$balanceAfter, $patientId]);

            // Insert deposit ledger record
            $stmtIns = $pdo->prepare("
                INSERT INTO patient_deposits (
                    patient_id, transaction_type, amount, balance_before, balance_after,
                    payment_method, notes, created_by, created_at
                ) VALUES (?, 'topup', ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
            ");
            $cleanNotes = trim((string) $notes);
            $stmtIns->execute([
                $patientId,
                $amount,
                $balanceBefore,
                $balanceAfter,
                $paymentMethod,
                $cleanNotes !== '' ? $cleanNotes : 'Top-up saldo deposit klinik',
                $userId
            ]);
            $depositId = (int) $pdo->lastInsertId();

            $pdo->commit();

            return [
                'success' => true,
                'deposit_id' => $depositId,
                'patient_name' => $patient['name'],
                'patient_phone' => $patient['phone'],
                'amount' => $amount,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'new_balance' => $balanceAfter,
                'message' => 'Saldo deposit sebesar Rp ' . number_format($amount, 0, ',', '.') . ' berhasil ditambahkan.'
            ];
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return ['success' => false, 'error' => 'Gagal memproses top-up deposit: ' . $e->getMessage()];
        }
    }

    /**
     * Get patient deposit ledger history
     */
    public static function getPatientDepositHistory(int $patientId): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("
            SELECT d.*, u.name as creator_name, inv.invoice_number
            FROM patient_deposits d
            LEFT JOIN users u ON d.created_by = u.id
            LEFT JOIN invoices inv ON d.invoice_id = inv.id
            WHERE d.patient_id = ?
            ORDER BY d.id DESC
        ");
        $stmt->execute([$patientId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get all deposit ledger records with optional filters
     */
    public static function getAllDeposits(array $filters = []): array
    {
        $pdo = Database::getConnection();
        $conditions = ["1=1"];
        $params = [];

        if (!empty($filters['start_date'])) {
            $conditions[] = "DATE(d.created_at) >= ?";
            $params[] = $filters['start_date'];
        }
        if (!empty($filters['end_date'])) {
            $conditions[] = "DATE(d.created_at) <= ?";
            $params[] = $filters['end_date'];
        }
        if (!empty($filters['type']) && in_array($filters['type'], ['topup', 'payment_deduction', 'refund', 'adjustment'])) {
            $conditions[] = "d.transaction_type = ?";
            $params[] = $filters['type'];
        }
        if (!empty($filters['patient_id'])) {
            $conditions[] = "d.patient_id = ?";
            $params[] = (int) $filters['patient_id'];
        }
        if (!empty($filters['search'])) {
            $search = '%' . trim($filters['search']) . '%';
            $conditions[] = "(p.name LIKE ? OR p.phone LIKE ? OR p.nik LIKE ? OR d.notes LIKE ?)";
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
        }

        $whereClause = implode(" AND ", $conditions);
        $limit = isset($filters['limit']) ? max(1, (int) $filters['limit']) : 500;
        $sql = "
            SELECT d.*, 
                   p.name as patient_name, p.phone as patient_phone, p.nik as patient_nik, p.deposit_balance as current_patient_balance,
                   u.name as creator_name,
                   inv.invoice_number, inv.total_amount as invoice_total
            FROM patient_deposits d
            JOIN patients p ON d.patient_id = p.id
            LEFT JOIN users u ON d.created_by = u.id
            LEFT JOIN invoices inv ON d.invoice_id = inv.id
            WHERE {$whereClause}
            ORDER BY d.id DESC
            LIMIT {$limit}
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get single deposit transaction receipt detail
     */
    public static function getDepositReceipt(int $depositId): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("
            SELECT d.*, 
                   p.name as patient_name, p.phone as patient_phone, p.nik as patient_nik, p.address as patient_address,
                   p.deposit_balance as current_patient_balance,
                   u.name as creator_name,
                   inv.invoice_number
            FROM patient_deposits d
            JOIN patients p ON d.patient_id = p.id
            LEFT JOIN users u ON d.created_by = u.id
            LEFT JOIN invoices inv ON d.invoice_id = inv.id
            WHERE d.id = ?
            LIMIT 1
        ");
        $stmt->execute([$depositId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Get overall deposit statistics
     */
    public static function getDepositSummaryStats(): array
    {
        $pdo = Database::getConnection();
        
        // Total saldo tersimpan di seluruh pasien
        $totalBalance = (float) $pdo->query("SELECT COALESCE(SUM(deposit_balance), 0) FROM patients")->fetchColumn();
        
        // Jumlah pasien dengan saldo deposit aktif > 0
        $activePatientsCount = (int) $pdo->query("SELECT COUNT(*) FROM patients WHERE deposit_balance > 0")->fetchColumn();
        
        // Total top-up hari ini
        $todayTopup = (float) $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM patient_deposits WHERE transaction_type = 'topup' AND DATE(created_at) = CURRENT_DATE")->fetchColumn();
        
        // Total pemakaian deposit hari ini
        $todayDeducted = (float) $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM patient_deposits WHERE transaction_type = 'payment_deduction' AND DATE(created_at) = CURRENT_DATE")->fetchColumn();

        return [
            'total_balance' => $totalBalance,
            'active_patients_count' => $activePatientsCount,
            'today_topup' => $todayTopup,
            'today_deducted' => $todayDeducted,
        ];
    }

    /**
     * Generate unique sequential Invoice Number: NOTA-YYYYMMDD-XXXX
     */
    public static function generateInvoiceNumber(): string
    {
        $pdo = Database::getConnection();
        $todayPrefix = 'NOTA-' . date('Ymd') . '-';

        $stmt = $pdo->prepare("
            SELECT invoice_number FROM invoices 
            WHERE invoice_number LIKE ? 
            ORDER BY id DESC LIMIT 1
        ");
        $stmt->execute([$todayPrefix . '%']);
        $lastCode = $stmt->fetchColumn();

        if ($lastCode) {
            $lastSeq = (int) substr($lastCode, -4);
            $nextSeq = $lastSeq + 1;
        } else {
            $nextSeq = 1;
        }

        return $todayPrefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Create Invoice & Process Payment (Cashier Checkout)
     */
    public static function createInvoice(array $data): array
    {
        $patientId = (int) ($data['patient_id'] ?? 0);
        $appointmentId = !empty($data['appointment_id']) ? (int) $data['appointment_id'] : null;
        $items = $data['items'] ?? [];
        $rawMethod = strtolower(trim((string) ($data['payment_method'] ?? 'cash')));
        if ($rawMethod === 'tunai') $rawMethod = 'cash';
        $paymentMethod = $rawMethod;
        $discount = max(0, (float) ($data['discount'] ?? 0));
        $amountPaid = max(0, (float) ($data['amount_paid'] ?? 0));
        $notes = trim((string) ($data['notes'] ?? ''));
        $cashierId = !empty($data['cashier_id']) ? (int) $data['cashier_id'] : null;
        $cashierName = trim((string) ($data['cashier_name'] ?? 'Kasir'));

        if ($patientId <= 0) {
            return ['success' => false, 'error' => 'Silakan pilih pasien yang akan membayar.'];
        }

        if (empty($items) || !is_array($items)) {
            return ['success' => false, 'error' => 'Daftar item tagihan tidak boleh kosong.'];
        }

        // Validate items and calculate subtotal
        $subtotal = 0.0;
        $validItems = [];
        foreach ($items as $it) {
            $itemName = trim((string) ($it['item_name'] ?? ''));
            $qty = max(1, (int) ($it['quantity'] ?? 1));
            $unitPrice = max(0, (float) ($it['unit_price'] ?? 0));
            $itemSubtotal = $qty * $unitPrice;

            if ($itemName === '') {
                continue;
            }

            $validItems[] = [
                'service_id' => !empty($it['service_id']) ? (int) $it['service_id'] : null,
                'item_name' => $itemName,
                'item_type' => $it['item_type'] ?? 'service',
                'quantity' => $qty,
                'unit_price' => $unitPrice,
                'subtotal' => $itemSubtotal,
            ];

            $subtotal += $itemSubtotal;
        }

        if (empty($validItems)) {
            return ['success' => false, 'error' => 'Minimal 1 item tagihan yang valid diperlukan.'];
        }

        $totalAmount = max(0, $subtotal - $discount);
        $pdo = Database::getConnection();
        $pdo->beginTransaction();

        try {
            // Lock patient row for balance validation (MySQL row lock)
            $isMysql = ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql');
            $lockSql = $isMysql ? ' FOR UPDATE' : '';
            $stmtPat = $pdo->prepare("SELECT id, name, phone, deposit_balance FROM patients WHERE id = ?{$lockSql}");
            $stmtPat->execute([$patientId]);
            $patient = $stmtPat->fetch();

            if (!$patient) {
                $pdo->rollBack();
                return ['success' => false, 'error' => 'Data pasien tidak ditemukan.'];
            }

            $depositDeducted = 0.0;
            $changeAmount = 0.0;
            $balanceBefore = (float) $patient['deposit_balance'];
            $balanceAfter = $balanceBefore;

        // Handle Payment Method
        $paymentStatus = 'paid';

        if ($paymentMethod === 'free') {
            if ($notes === '') {
                $pdo->rollBack();
                return [
                    'success' => false,
                    'error' => 'Untuk metode pembayaran Free (Gratis), Keterangan / Alasan Gratis wajib diisi!'
                ];
            }
            $discount = $subtotal;
            $totalAmount = 0.0;
            $amountPaid = 0.0;
            $changeAmount = 0.0;
            $depositDeducted = 0.0;
            $paymentStatus = 'paid';
        } elseif ($paymentMethod === 'hutang') {
            $totalAmount = max(0, $subtotal - $discount);
            // Cashier can enter partial DP / payment or 0
            $amountPaid = min($totalAmount, max(0, (float) ($data['amount_paid'] ?? 0)));
            $changeAmount = 0.0;
            $depositDeducted = 0.0;
            $paymentStatus = ($amountPaid >= $totalAmount && $totalAmount > 0) ? 'paid' : 'unpaid';
        } elseif ($paymentMethod === 'deposit') {
            if ($balanceBefore < $totalAmount) {
                $pdo->rollBack();
                return [
                    'success' => false,
                    'error' => 'Saldo deposit pasien tidak mencukupi (Saldo saat ini: Rp ' . number_format($balanceBefore, 0, ',', '.') . ', total tagihan: Rp ' . number_format($totalAmount, 0, ',', '.') . '). Silakan lakukan Top-Up deposit terlebih dahulu atau pilih metode bayar lain.'
                ];
            }

            $depositDeducted = $totalAmount;
            $amountPaid = $totalAmount;
            $changeAmount = 0.0;
            $balanceAfter = $balanceBefore - $totalAmount;

            // Deduct patient's deposit balance
            $stmtUpd = $pdo->prepare("UPDATE patients SET deposit_balance = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
            $stmtUpd->execute([$balanceAfter, $patientId]);
        } elseif ($paymentMethod === 'cash') {
            if ($amountPaid < $totalAmount) {
                $pdo->rollBack();
                return [
                    'success' => false,
                    'error' => 'Uang tunai yang dibayarkan (Rp ' . number_format($amountPaid, 0, ',', '.') . ') kurang dari total tagihan (Rp ' . number_format($totalAmount, 0, ',', '.') . ').'
                ];
            }
            $changeAmount = $amountPaid - $totalAmount;
        } else {
            // transfer, qris, debit
            $amountPaid = $totalAmount;
            $changeAmount = 0.0;
        }

        // Create Invoice
        $invoiceNumber = self::generateInvoiceNumber();
        $invoiceDate = date('Y-m-d');

        $stmtInv = $pdo->prepare("
            INSERT INTO invoices (
                invoice_number, patient_id, appointment_id, invoice_date,
                subtotal, discount, total_amount, payment_method, deposit_deducted,
                amount_paid, change_amount, payment_status, notes, cashier_id, cashier_name,
                created_at, updated_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
        ");
        $stmtInv->execute([
            $invoiceNumber,
            $patientId,
            $appointmentId,
            $invoiceDate,
            $subtotal,
            $discount,
            $totalAmount,
            $paymentMethod,
            $depositDeducted,
            $amountPaid,
            $changeAmount,
            $paymentStatus,
            $notes !== '' ? $notes : null,
            $cashierId,
            $cashierName
        ]);
            $invoiceId = (int) $pdo->lastInsertId();

            // Insert Invoice Items
            $stmtItem = $pdo->prepare("
                INSERT INTO invoice_items (
                    invoice_id, service_id, item_name, item_type, quantity, unit_price, subtotal, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
            ");
            foreach ($validItems as $it) {
                $stmtItem->execute([
                    $invoiceId,
                    $it['service_id'],
                    $it['item_name'],
                    $it['item_type'],
                    $it['quantity'],
                    $it['unit_price'],
                    $it['subtotal']
                ]);
            }

            // If deposit deduction occurred, insert deposit ledger
            if ($paymentMethod === 'deposit') {
                $stmtDep = $pdo->prepare("
                    INSERT INTO patient_deposits (
                        patient_id, transaction_type, amount, balance_before, balance_after,
                        invoice_id, payment_method, notes, created_by, created_at
                    ) VALUES (?, 'payment_deduction', ?, ?, ?, ?, 'deposit', ?, ?, CURRENT_TIMESTAMP)
                ");
                $stmtDep->execute([
                    $patientId,
                    $totalAmount,
                    $balanceBefore,
                    $balanceAfter,
                    $invoiceId,
                    "Pembayaran E-Nota: {$invoiceNumber}",
                    $cashierId
                ]);
            }

            // If appointment is attached, mark appointment as finished/paid if needed
            if ($appointmentId > 0) {
                $pdo->prepare("UPDATE appointments SET updated_at = CURRENT_TIMESTAMP WHERE id = ?")->execute([$appointmentId]);
            }

            $pdo->commit();

            $fullInvoice = self::getInvoice($invoiceId);

            return [
                'success' => true,
                'invoice_id' => $invoiceId,
                'invoice_number' => $invoiceNumber,
                'total_amount' => $totalAmount,
                'payment_method' => $paymentMethod,
                'deposit_balance_after' => $balanceAfter,
                'invoice' => $fullInvoice,
                'message' => "E-Nota {$invoiceNumber} berhasil diterbitkan."
            ];
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return ['success' => false, 'error' => 'Gagal memproses transaksi kasir: ' . $e->getMessage()];
        }
    }

    /**
     * Get single Invoice detail with items and patient info
     */
    public static function getInvoice(int $id): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("
            SELECT inv.*, 
                   p.name as patient_name, p.phone as patient_phone, p.nik as patient_nik, 
                   p.address as patient_address, p.deposit_balance as current_deposit_balance,
                   u.name as creator_cashier_name,
                   a.queue_number, a.booking_code
            FROM invoices inv
            JOIN patients p ON inv.patient_id = p.id
            LEFT JOIN users u ON inv.cashier_id = u.id
            LEFT JOIN (
                SELECT appt.id, q.queue_number, appt.booking_code 
                FROM appointments appt 
                LEFT JOIN queues q ON appt.id = q.appointment_id
            ) a ON inv.appointment_id = a.id
            WHERE inv.id = ?
        ");
        $stmt->execute([$id]);
        $inv = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$inv) {
            return null;
        }

        // Fetch Items
        $stmtItems = $pdo->prepare("SELECT * FROM invoice_items WHERE invoice_id = ? ORDER BY id ASC");
        $stmtItems->execute([$id]);
        $inv['items'] = $stmtItems->fetchAll(PDO::FETCH_ASSOC);
        $inv['remaining_deposit'] = (float) ($inv['current_deposit_balance'] ?? 0);

        $totalAmount = (float) ($inv['total_amount'] ?? 0);
        $amountPaid = (float) ($inv['amount_paid'] ?? 0);
        $remainingDebt = max(0, $totalAmount - $amountPaid);
        $inv['remaining_debt'] = $remainingDebt;
        $inv['is_debt'] = ($inv['payment_method'] === 'hutang' || ($inv['payment_status'] ?? '') === 'unpaid');
        $inv['is_free'] = ($inv['payment_method'] === 'free');

        return $inv;
    }

    /**
     * Get Invoice List with Filters
     */
    public static function getInvoices(array $filters = []): array
    {
        $pdo = Database::getConnection();
        $sql = "
            SELECT inv.*, p.name as patient_name, p.phone as patient_phone
            FROM invoices inv
            JOIN patients p ON inv.patient_id = p.id
            WHERE 1=1
        ";
        $params = [];

        if (!empty($filters['date'])) {
            $sql .= " AND inv.invoice_date = ?";
            $params[] = $filters['date'];
        }
        if (!empty($filters['start_date'])) {
            $sql .= " AND inv.invoice_date >= ?";
            $params[] = $filters['start_date'];
        }
        if (!empty($filters['end_date'])) {
            $sql .= " AND inv.invoice_date <= ?";
            $params[] = $filters['end_date'];
        }
        if (!empty($filters['search'])) {
            $s = '%' . trim($filters['search']) . '%';
            $sql .= " AND (inv.invoice_number LIKE ? OR p.name LIKE ? OR p.phone LIKE ? OR EXISTS (SELECT 1 FROM invoice_items ii WHERE ii.invoice_id = inv.id AND ii.item_name LIKE ?))";
            $params[] = $s;
            $params[] = $s;
            $params[] = $s;
            $params[] = $s;
        }
        if (!empty($filters['payment_method'])) {
            $sql .= " AND inv.payment_method = ?";
            $params[] = $filters['payment_method'];
        }
        if (!empty($filters['payment_status'])) {
            $sql .= " AND inv.payment_status = ?";
            $params[] = $filters['payment_status'];
        }
        if (!empty($filters['cancellation_status'])) {
            $sql .= " AND inv.cancellation_status = ?";
            $params[] = $filters['cancellation_status'];
        }
        if (!empty($filters['service_id'])) {
            $sql .= " AND EXISTS (SELECT 1 FROM invoice_items ii WHERE ii.invoice_id = inv.id AND (ii.service_id = ? OR ii.item_name = (SELECT service_name FROM clinic_services WHERE id = ?)))";
            $params[] = (int) $filters['service_id'];
            $params[] = (int) $filters['service_id'];
        }
        if (!empty($filters['service_name'])) {
            $sql .= " AND EXISTS (SELECT 1 FROM invoice_items ii WHERE ii.invoice_id = inv.id AND ii.item_name LIKE ?)";
            $params[] = '%' . trim($filters['service_name']) . '%';
        }

        $sql .= " ORDER BY inv.id DESC";

        $limit = isset($filters['limit']) ? (int) $filters['limit'] : 100;
        $sql .= " LIMIT " . max(1, $limit);

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $invoices = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (!empty($invoices)) {
            $invIds = array_column($invoices, 'id');
            $inClause = implode(',', array_map('intval', $invIds));
            try {
                $itemsStmt = $pdo->query("SELECT invoice_id, item_name, quantity, unit_price, subtotal FROM invoice_items WHERE invoice_id IN ({$inClause}) ORDER BY id ASC");
                $itemsByInv = [];
                while ($it = $itemsStmt->fetch(PDO::FETCH_ASSOC)) {
                    $itemsByInv[$it['invoice_id']][] = $it['item_name'];
                }
                foreach ($invoices as &$inv) {
                    $names = $itemsByInv[$inv['id']] ?? [];
                    $inv['items_summary'] = implode(', ', $names);
                    $inv['items_list'] = $names;
                }
                unset($inv);
            } catch (\Throwable $e) {}
        }

        return $invoices;
    }

    /**
     * Format E-Nota text for WhatsApp message
     */
    public static function formatWhatsAppReceipt(array $invoice): string
    {
        $clinicName = Setting::get('clinic_name', 'Klinik Dr. Lenny Tandya');
        $clinicPhone = Setting::get('clinic_phone', '+62 818-0388-1011');
        $clinicAddress = Setting::get('clinic_address', 'Jl. Terapi Medika No. 88, Jakarta Selatan');

        $methodLabels = [
            'deposit'  => 'Potong Saldo Deposit',
            'cash'     => 'Tunai (Cash)',
            'transfer' => 'Transfer Bank',
            'qris'     => 'QRIS',
            'debit'    => 'Kartu Debit / EDC',
            'free'     => '🎁 Gratis (Free / Bebas Biaya)',
            'hutang'   => '⏳ Hutang (Belum Lunas / Piutang)',
        ];
        $methodStr = $methodLabels[$invoice['payment_method']] ?? strtoupper($invoice['payment_method']);
        $dateFormatted = date('d/m/Y H:i', strtotime($invoice['created_at'])) . ' WIB';

        $msg = "🧾 *BUKTI PEMBAYARAN / E-NOTA KLINIK*\n";
        $msg .= "*{$clinicName}*\n";
        $msg .= "_{$clinicAddress}_\n";
        $msg .= "Telp/WA: {$clinicPhone}\n";
        $msg .= "----------------------------------------\n";
        $msg .= "• *No. Nota:* `{$invoice['invoice_number']}`\n";
        $msg .= "• *Waktu:* {$dateFormatted}\n";
        $msg .= "• *Pasien:* {$invoice['patient_name']}\n";
        $msg .= "• *Kasir:* " . ($invoice['cashier_name'] ?: 'Petugas Klinik') . "\n";
        if (!empty($invoice['booking_code'])) {
            $msg .= "• *Kode Booking:* {$invoice['booking_code']}\n";
        }
        $msg .= "----------------------------------------\n";
        $msg .= "*RINCIAN TRANSAKSI:*\n";

        foreach ($invoice['items'] as $idx => $item) {
            $n = $idx + 1;
            $qty = $item['quantity'];
            $priceStr = 'Rp ' . number_format((float) $item['unit_price'], 0, ',', '.');
            $subStr = 'Rp ' . number_format((float) $item['subtotal'], 0, ',', '.');
            $msg .= "{$n}. *{$item['item_name']}*\n";
            $msg .= "   {$qty} x {$priceStr} = *{$subStr}*\n";
        }

        $msg .= "----------------------------------------\n";
        $msg .= "• Subtotal: Rp " . number_format((float) $invoice['subtotal'], 0, ',', '.') . "\n";
        if ((float) $invoice['discount'] > 0) {
            $msg .= "• Diskon: -Rp " . number_format((float) $invoice['discount'], 0, ',', '.') . "\n";
        }
        $msg .= "• *TOTAL BAYAR: Rp " . number_format((float) $invoice['total_amount'], 0, ',', '.') . "*\n";
        $msg .= "• Metode Bayar: *{$methodStr}*\n";

        if ($invoice['payment_method'] === 'cash') {
            $msg .= "• Tunai Diterima: Rp " . number_format((float) $invoice['amount_paid'], 0, ',', '.') . "\n";
            $msg .= "• Kembalian: Rp " . number_format((float) $invoice['change_amount'], 0, ',', '.') . "\n";
        } elseif ($invoice['payment_method'] === 'deposit') {
            $currBal = (float) ($invoice['current_deposit_balance'] ?? 0);
            $msg .= "• *Sisa Saldo Deposit:* Rp " . number_format($currBal, 0, ',', '.') . "\n";
        } elseif ($invoice['payment_method'] === 'free') {
            $msg .= "• *Status Bebas Biaya:* 100% Gratis (Dispensasi)\n";
            if (!empty($invoice['notes'])) {
                $msg .= "• *Keterangan Alasan:* {$invoice['notes']}\n";
            }
        } elseif ($invoice['payment_method'] === 'hutang') {
            $paid = (float) ($invoice['amount_paid'] ?? 0);
            $tot = (float) ($invoice['total_amount'] ?? 0);
            $rem = max(0, $tot - $paid);
            $msg .= "• Nominal Dibayar (DP): Rp " . number_format($paid, 0, ',', '.') . "\n";
            $msg .= "• *SISA HUTANG: Rp " . number_format($rem, 0, ',', '.') . "*\n";
        }

        $msg .= "----------------------------------------\n";
        $isVoid = (($invoice['payment_status'] ?? '') === 'cancelled' || ($invoice['cancellation_status'] ?? '') === 'approved');
        $isPendingVoid = (($invoice['cancellation_status'] ?? '') === 'pending');

        if ($isVoid) {
            $msg .= "🔴 *STATUS: TRANSAKSI TELAH DIBATALKAN (VOID)*\n";
            if (!empty($invoice['cancel_reason'])) {
                $msg .= "• *Alasan Batal:* {$invoice['cancel_reason']}\n";
            }
            if (!empty($invoice['cancel_reviewed_by_name'])) {
                $msg .= "• *Disetujui Void oleh:* {$invoice['cancel_reviewed_by_name']}\n";
            }
            $msg .= "\n⚠️ _Nota ini sudah tidak berlaku sebagai bukti pembayaran sah._\n\n";
        } elseif ($isPendingVoid) {
            $msg .= "⏳ *STATUS: PERMOHONAN BATAL (MENUNGGU ACC ADMIN)*\n\n";
        } elseif ($invoice['payment_method'] === 'free') {
            $msg .= "🎁 *STATUS: GRATIS (BEBAS BIAYA)*\n\n";
        } elseif (($invoice['payment_status'] ?? '') === 'unpaid' || $invoice['payment_method'] === 'hutang') {
            if (($invoice['payment_status'] ?? '') === 'unpaid') {
                $tot = (float) ($invoice['total_amount'] ?? 0);
                $paid = (float) ($invoice['amount_paid'] ?? 0);
                $rem = max(0, $tot - $paid);
                $msg .= "⏳ *STATUS: BELUM LUNAS (HUTANG)*\n";
                $msg .= "⚠️ _Sisa tagihan sebesar Rp " . number_format($rem, 0, ',', '.') . " dapat dilunasi di kasir klinik atau transfer bank._\n\n";
            } else {
                $msg .= "✅ *STATUS: TELAH LUNAS (Hutang Telah Dilunasi)*\n";
                if (!empty($invoice['debt_settled_at'])) {
                    $msg .= "• *Waktu Pelunasan:* " . date('d/m/Y H:i', strtotime($invoice['debt_settled_at'])) . " WIB\n";
                }
                if (!empty($invoice['debt_settled_method'])) {
                    $msg .= "• *Metode Pelunasan:* " . strtoupper($invoice['debt_settled_method']) . "\n";
                }
                $msg .= "\n";
            }
        } else {
            $msg .= "✅ _Status Pembayaran: LUNAS_\n\n";
        }

        $msg .= "Terima kasih atas kunjungan Anda ke *{$clinicName}*. Semoga sehat selalu! 🙏";

        return $msg;
    }

    /**
     * Send E-Nota WhatsApp Receipt to Patient
     */
    public static function sendReceiptWhatsApp(int $invoiceId): array
    {
        $inv = self::getInvoice($invoiceId);
        if (!$inv) {
            return ['success' => false, 'error' => 'Data E-Nota tidak ditemukan.'];
        }

        $patientPhone = $inv['patient_phone'];
        if (empty($patientPhone)) {
            return ['success' => false, 'error' => 'Nomor WhatsApp pasien tidak tersedia.'];
        }

        $msg = self::formatWhatsAppReceipt($inv);
        $res = WhatsAppCloudApiService::sendTextMessage($patientPhone, $msg);

        // Generate wa.me fallback link
        $cleanPhone = WhatsAppCloudApiService::normalizePhoneNumber($patientPhone);
        $waLink = "https://wa.me/{$cleanPhone}?text=" . rawurlencode($msg);

        return [
            'success' => $res['success'] ?? true,
            'whatsapp_status' => $res['status'] ?? 'sent',
            'phone' => $patientPhone,
            'message' => $msg,
            'wa_link' => $waLink,
            'note' => $res['note'] ?? 'E-Nota berhasil dikirim ke WhatsApp pasien.'
        ];
    }

    /**
     * Settle an unpaid debt invoice (Pelunasan Hutang)
     */
    public static function settleDebt(int $invoiceId, array $data): array
    {
        $inv = self::getInvoice($invoiceId);
        if (!$inv) {
            return ['success' => false, 'error' => 'Data E-Nota tidak ditemukan.'];
        }

        if (($inv['payment_status'] ?? '') === 'cancelled') {
            return ['success' => false, 'error' => 'Transaksi ini sudah berstatus BATAL (VOID) dan tidak dapat dilunasi.'];
        }

        if (($inv['payment_status'] ?? '') === 'paid') {
            return ['success' => false, 'error' => 'Transaksi ini sudah berstatus LUNAS.'];
        }

        $totalAmount = (float) ($inv['total_amount'] ?? 0);
        $alreadyPaid = (float) ($inv['amount_paid'] ?? 0);
        $remainingDebt = max(0, $totalAmount - $alreadyPaid);

        $settleAmount = isset($data['amount']) ? (float)$data['amount'] : $remainingDebt;
        if ($settleAmount <= 0) {
            $settleAmount = $remainingDebt;
        }

        $method = strtolower(trim((string)($data['payment_method'] ?? 'cash')));
        if ($method === 'tunai') $method = 'cash';
        $cashierId = !empty($data['cashier_id']) ? (int)$data['cashier_id'] : null;
        $cashierName = trim((string)($data['cashier_name'] ?? 'Kasir Klinik'));
        $settleNotes = trim((string)($data['notes'] ?? ''));

        $pdo = Database::getConnection();
        $pdo->beginTransaction();

        try {
            $patientId = (int)$inv['patient_id'];
            $isMysql = ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql');
            $lockSql = $isMysql ? ' FOR UPDATE' : '';
            $stmtPat = $pdo->prepare("SELECT id, name, deposit_balance FROM patients WHERE id = ?{$lockSql}");
            $stmtPat->execute([$patientId]);
            $pat = $stmtPat->fetch(PDO::FETCH_ASSOC);

            if ($method === 'deposit') {
                $currBal = (float)($pat['deposit_balance'] ?? 0);
                if ($currBal < $settleAmount) {
                    $pdo->rollBack();
                    return [
                        'success' => false,
                        'error' => 'Saldo deposit pasien tidak mencukupi untuk pelunasan hutang (Saldo: Rp ' . number_format($currBal, 0, ',', '.') . ', Butuh: Rp ' . number_format($settleAmount, 0, ',', '.') . ').'
                    ];
                }

                $newBal = $currBal - $settleAmount;
                $pdo->prepare("UPDATE patients SET deposit_balance = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?")
                    ->execute([$newBal, $patientId]);

                $stmtDep = $pdo->prepare("
                    INSERT INTO patient_deposits (
                        patient_id, transaction_type, amount, balance_before, balance_after,
                        invoice_id, payment_method, notes, created_by, created_at
                    ) VALUES (?, 'payment_deduction', ?, ?, ?, ?, 'deposit', ?, ?, CURRENT_TIMESTAMP)
                ");
                $stmtDep->execute([
                    $patientId,
                    $settleAmount,
                    $currBal,
                    $newBal,
                    $invoiceId,
                    "Pelunasan Hutang E-Nota: {$inv['invoice_number']}",
                    $cashierId
                ]);
            }

            $newAmountPaid = $alreadyPaid + $settleAmount;
            $newStatus = ($newAmountPaid >= $totalAmount) ? 'paid' : 'unpaid';

            $combinedNotes = $inv['notes'] ? $inv['notes'] . " | " : "";
            $combinedNotes .= "Pelunasan Rp " . number_format($settleAmount, 0, ',', '.') . " via " . strtoupper($method) . " oleh {$cashierName}" . ($settleNotes ? " ({$settleNotes})" : "");

            $stmtUpd = $pdo->prepare("
                UPDATE invoices
                SET amount_paid = ?,
                    payment_status = ?,
                    debt_settled_at = CURRENT_TIMESTAMP,
                    debt_settled_by = ?,
                    debt_settled_by_name = ?,
                    debt_settled_method = ?,
                    notes = ?,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ");
            $stmtUpd->execute([
                $newAmountPaid,
                $newStatus,
                $cashierId,
                $cashierName,
                $method,
                $combinedNotes,
                $invoiceId
            ]);

            $pdo->commit();

            return [
                'success' => true,
                'message' => "Pelunasan hutang untuk Nota {$inv['invoice_number']} berhasil disimpan." . ($newStatus === 'paid' ? " Status kini LUNAS." : " Sisa hutang: Rp " . number_format(max(0, $totalAmount - $newAmountPaid), 0, ',', '.')),
                'invoice' => self::getInvoice($invoiceId)
            ];
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return ['success' => false, 'error' => 'Gagal mencatat pelunasan hutang: ' . $e->getMessage()];
        }
    }

    /**
     * Send debt reminder WhatsApp message to patient
     */
    public static function sendDebtReminder(int $invoiceId, ?string $customMsg = null): array
    {
        $inv = self::getInvoice($invoiceId);
        if (!$inv) {
            return ['success' => false, 'error' => 'Data E-Nota tidak ditemukan.'];
        }

        $patientPhone = $inv['patient_phone'] ?? '';
        if (empty($patientPhone)) {
            return ['success' => false, 'error' => 'Nomor WhatsApp pasien tidak tersedia.'];
        }

        if (($inv['payment_status'] ?? '') === 'cancelled') {
            return ['success' => false, 'error' => 'Nota ini sudah dibatalkan (void).'];
        }

        $totalAmount = (float) ($inv['total_amount'] ?? 0);
        $amountPaid = (float) ($inv['amount_paid'] ?? 0);
        $remainingDebt = max(0, $totalAmount - $amountPaid);

        if ($remainingDebt <= 0 && ($inv['payment_status'] ?? '') === 'paid') {
            return ['success' => false, 'error' => 'Tagihan nota ini sudah LUNAS, tidak ada sisa hutang.'];
        }

        $clinicName = Setting::get('clinic_name', 'Klinik Dr. Lenny Tandya');
        $clinicPhone = Setting::get('clinic_phone', '+62 818-0388-1011');
        $clinicAddress = Setting::get('clinic_address', 'Jl. Terapi Medika No. 88, Jakarta Selatan');
        $bcaAcc = Setting::get('bank_bca_account', '8290-123-456 a.n. Klinik Dr. Lenny Tandya');
        $mandiriAcc = Setting::get('bank_mandiri_account', '142-00-9876543-2 a.n. Klinik Dr. Lenny Tandya');

        $baseUrl = \App\Config\App::baseUrl('');
        $baseUrl = rtrim($baseUrl, '/');
        $invoiceUrl = $baseUrl . '/invoices/' . $inv['id'];
        $payDebtUrl = $baseUrl . '/invoices/' . $inv['id'] . '/pay';

        $dateFormatted = date('d/m/Y', strtotime($inv['created_at']));
        $itemNames = !empty($inv['items']) ? implode(', ', array_column($inv['items'], 'item_name')) : 'Layanan Terapi';

        if (!empty($customMsg)) {
            $msg = $customMsg;
        } else {
            $msg = "🏥 *PENGINGAT SISA TAGIHAN / HUTANG PELAYANAN*\n";
            $msg .= "*{$clinicName}*\n";
            $msg .= "_{$clinicAddress}_\n";
            $msg .= "Telp/WA: {$clinicPhone}\n";
            $msg .= "----------------------------------------\n";
            $msg .= "Yth. Bapak/Ibu *{$inv['patient_name']}*,\n\n";
            $msg .= "Semoga senantiasa dalam keadaan sehat dan bugar. 🙏\n\n";
            $msg .= "Kami dari bagian administrasi *{$clinicName}* ingin menyampaikan informasi sisa tagihan atas kunjungan medis Anda:\n\n";
            $msg .= "• *No. E-Nota:* `{$inv['invoice_number']}`\n";
            $msg .= "• *Tanggal Kunjungan:* {$dateFormatted}\n";
            $msg .= "• *Layanan / Tindakan:* {$itemNames}\n";
            $msg .= "• *Total Tagihan:* Rp " . number_format($totalAmount, 0, ',', '.') . "\n";
            $msg .= "• *Telah Dibayar (DP):* Rp " . number_format($amountPaid, 0, ',', '.') . "\n";
            $msg .= "• *SISA HUTANG:* *Rp " . number_format($remainingDebt, 0, ',', '.') . "*\n";
            $msg .= "----------------------------------------\n";
            $msg .= "👉 *Halaman Bayar & Konfirmasi Pelunasan Hutang:* \n{$payDebtUrl}\n\n";
            $msg .= "📄 *Lihat Bukti E-Nota Digital:* \n{$invoiceUrl}\n\n";
            $msg .= "Mohon kirimkan konfirmasi bukti transfer jika telah melakukan pembayaran. Apabila sudah dilunasi sebelumnya, mohon abaikan pesan pengingat ini.\n\n";
            $msg .= "Terima kasih atas kerja sama dan kepercayaan Anda kepada kami. Salam sehat selalu! 🙏";
        }

        $res = WhatsAppCloudApiService::sendTextMessage($patientPhone, $msg);

        // Update reminder count & timestamp in database
        $pdo = Database::getConnection();
        $pdo->prepare("
            UPDATE invoices 
            SET debt_reminder_sent_at = CURRENT_TIMESTAMP,
                debt_reminder_count = COALESCE(debt_reminder_count, 0) + 1,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = ?
        ")->execute([$invoiceId]);

        $cleanPhone = WhatsAppCloudApiService::normalizePhoneNumber($patientPhone);
        $waLink = "https://wa.me/{$cleanPhone}?text=" . rawurlencode($msg);

        return [
            'success' => $res['success'] ?? true,
            'whatsapp_status' => $res['status'] ?? 'sent',
            'phone' => $patientPhone,
            'remaining_debt' => $remainingDebt,
            'message' => $msg,
            'wa_link' => $waLink,
            'note' => $res['note'] ?? 'Pengingat hutang berhasil dikirim ke WhatsApp pasien.'
        ];
    }

    /**
     * Submit Debt Payment Confirmation (by Patient or Cashier)
     */
    public static function submitDebtPaymentConfirmation(int $invoiceId, array $data, ?array $file = null): array
    {
        $inv = self::getInvoice($invoiceId);
        if (!$inv) {
            return ['success' => false, 'error' => 'Data E-Nota tidak ditemukan.'];
        }

        if (($inv['payment_status'] ?? '') === 'cancelled') {
            return ['success' => false, 'error' => 'Transaksi ini sudah berstatus BATAL (VOID).'];
        }

        if (($inv['payment_status'] ?? '') === 'paid') {
            return ['success' => false, 'error' => 'Tagihan nota ini sudah berstatus LUNAS.'];
        }

        $totalAmount = (float)($inv['total_amount'] ?? 0);
        $amountPaid = (float)($inv['amount_paid'] ?? 0);
        $remainingDebt = max(0, $totalAmount - $amountPaid);

        $confirmedAmount = isset($data['amount_paid']) ? (float)$data['amount_paid'] : $remainingDebt;
        if ($confirmedAmount <= 0) {
            $confirmedAmount = $remainingDebt;
        }

        $bank = trim((string)($data['payment_bank'] ?? 'BCA'));
        $senderName = trim((string)($data['sender_name'] ?? $inv['patient_name']));
        $confirmedBy = trim((string)($data['confirmed_by'] ?? ($data['cashier_name'] ?? $inv['patient_name'])));
        $notes = trim((string)($data['notes'] ?? ''));
        $isInstantSettle = !empty($data['instant_settle']);

        // Handle File Upload if provided
        $proofPath = $inv['debt_payment_proof'] ?? null;
        if ($file && !empty($file['tmp_name']) && is_uploaded_file($file['tmp_name'])) {
            $uploadDir = __DIR__ . '/../../public/uploads/debt_proofs';
            if (!is_dir($uploadDir)) {
                @mkdir($uploadDir, 0755, true);
            }

            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];
            if (!in_array($ext, $allowed, true)) {
                return ['success' => false, 'error' => 'Format bukti transfer tidak didukung. Harap upload gambar (JPG, PNG, WEBP) atau PDF.'];
            }

            $safeFileName = 'proof_' . $invoiceId . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            $dest = $uploadDir . '/' . $safeFileName;
            if (move_uploaded_file($file['tmp_name'], $dest)) {
                $proofPath = '/uploads/debt_proofs/' . $safeFileName;
            }
        }

        // If Cashier wants to directly settle (instant settle)
        if ($isInstantSettle) {
            $settleRes = self::settleDebt($invoiceId, [
                'amount' => $confirmedAmount,
                'payment_method' => strtolower($bank),
                'cashier_id' => $data['cashier_id'] ?? null,
                'cashier_name' => $confirmedBy,
                'notes' => "Konfirmasi Pelunasan: {$notes}"
            ]);

            if ($settleRes['success']) {
                $pdo = Database::getConnection();
                $pdo->prepare("
                    UPDATE invoices 
                    SET debt_payment_proof = ?,
                        debt_payment_confirmed_at = CURRENT_TIMESTAMP,
                        debt_payment_confirmed_by = ?,
                        debt_payment_bank = ?,
                        debt_payment_sender_name = ?,
                        debt_confirmation_notes = ?,
                        debt_confirmation_status = 'verified'
                    WHERE id = ?
                ")->execute([$proofPath, $confirmedBy, $bank, $senderName, $notes, $invoiceId]);

                return [
                    'success' => true,
                    'message' => 'Pelunasan hutang berhasil diverifikasi & status E-Nota kini LUNAS.',
                    'invoice' => self::getInvoice($invoiceId)
                ];
            } else {
                return $settleRes;
            }
        }

        // Otherwise record as pending confirmation
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("
            UPDATE invoices
            SET debt_payment_proof = ?,
                debt_payment_confirmed_at = CURRENT_TIMESTAMP,
                debt_payment_confirmed_by = ?,
                debt_payment_bank = ?,
                debt_payment_sender_name = ?,
                debt_confirmation_notes = ?,
                debt_confirmation_status = 'pending',
                updated_at = CURRENT_TIMESTAMP
            WHERE id = ?
        ");
        $stmt->execute([$proofPath, $confirmedBy, $bank, $senderName, $notes, $invoiceId]);

        // Build clinic WA text link for patient
        $clinicPhone = Setting::get('clinic_phone', '+62 818-0388-1011');
        $cleanClinicPhone = WhatsAppCloudApiService::normalizePhoneNumber($clinicPhone);
        $waConfirmMsg = "Halo Admin Klinik Dr. Lenny Tandya,\n\nSaya telah melakukan pembayaran pelunasan hutang untuk:\n• *No. E-Nota:* `{$inv['invoice_number']}`\n• *Nama Pasien:* {$inv['patient_name']}\n• *Nominal:* Rp " . number_format($confirmedAmount, 0, ',', '.') . "\n• *Bank Tujuan:* {$bank}\n• *Nama Pengirim:* {$senderName}\n\nMohon diverifikasi. Terima kasih! 🙏";
        $waClinicLink = "https://wa.me/{$cleanClinicPhone}?text=" . rawurlencode($waConfirmMsg);

        return [
            'success' => true,
            'message' => 'Konfirmasi pembayaran berhasil dikirimkan. Petugas kasir klinik akan segera memverifikasi pembayaran Anda.',
            'wa_clinic_link' => $waClinicLink,
            'invoice' => self::getInvoice($invoiceId)
        ];
    }

    /**
     * Verify / Review Debt Payment Confirmation by Admin/Cashier
     */
    public static function verifyDebtConfirmation(int $invoiceId, int $adminId, string $adminName, string $decision, string $reviewNotes = ''): array
    {
        $inv = self::getInvoice($invoiceId);
        if (!$inv) {
            return ['success' => false, 'error' => 'Data E-Nota tidak ditemukan.'];
        }

        $decision = strtolower(trim($decision));
        $pdo = Database::getConnection();

        if ($decision === 'reject') {
            $stmt = $pdo->prepare("
                UPDATE invoices 
                SET debt_confirmation_status = 'rejected',
                    notes = CONCAT(COALESCE(notes, ''), ' | Konfirmasi pembayaran ditolak: ', ?),
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ");
            $stmt->execute([$reviewNotes ?: 'Bukti transfer tidak sesuai', $invoiceId]);

            return [
                'success' => true,
                'message' => "Konfirmasi pembayaran untuk Nota {$inv['invoice_number']} telah DITOLAK."
            ];
        }

        // Approve -> Call settleDebt
        $remainingDebt = max(0, (float)$inv['total_amount'] - (float)$inv['amount_paid']);
        $settleMethod = !empty($inv['debt_payment_bank']) ? strtolower($inv['debt_payment_bank']) : 'transfer';

        $res = self::settleDebt($invoiceId, [
            'amount' => $remainingDebt,
            'payment_method' => $settleMethod,
            'cashier_id' => $adminId,
            'cashier_name' => $adminName,
            'notes' => "ACC Konfirmasi: {$reviewNotes}"
        ]);

        if ($res['success']) {
            $pdo->prepare("
                UPDATE invoices 
                SET debt_confirmation_status = 'verified',
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ")->execute([$invoiceId]);
        }

        return $res;
    }

    /**
     * Get all clinic services
     */
    public static function getAllServices(bool $activeOnly = false): array
    {
        $pdo = Database::getConnection();
        $sql = "SELECT * FROM clinic_services";
        if ($activeOnly) {
            $sql .= " WHERE is_active = 1";
        }
        $sql .= " ORDER BY sort_order ASC, id ASC";
        return $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get clinic service by ID
     */
    public static function getServiceById(int $id): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM clinic_services WHERE id = ?");
        $stmt->execute([$id]);
        $res = $stmt->fetch(PDO::FETCH_ASSOC);
        return $res ?: null;
    }

    /**
     * Request Invoice Cancellation / Void by Receptionist/Cashier
     */
    public static function requestCancellation(int $invoiceId, int $userId, string $userName, string $reason): array
    {
        $reason = trim($reason);
        if ($reason === '') {
            return ['success' => false, 'error' => 'Alasan pembatalan transaksi wajib diisi.'];
        }

        $inv = self::getInvoice($invoiceId);
        if (!$inv) {
            return ['success' => false, 'error' => 'Data E-Nota tidak ditemukan.'];
        }

        if (($inv['payment_status'] ?? '') === 'cancelled') {
            return ['success' => false, 'error' => 'Transaksi ini sudah berstatus BATAL (VOID).'];
        }

        if (($inv['cancellation_status'] ?? 'none') === 'pending') {
            return ['success' => false, 'error' => 'Permohonan pembatalan untuk nota ini sudah diajukan dan sedang menunggu persetujuan Admin.'];
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("
            UPDATE invoices
            SET cancellation_status = 'pending',
                cancel_reason = ?,
                cancel_requested_by = ?,
                cancel_requested_by_name = ?,
                cancel_requested_at = CURRENT_TIMESTAMP,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = ?
        ");
        $stmt->execute([$reason, $userId, $userName, $invoiceId]);

        return [
            'success' => true,
            'message' => "Permohonan pembatalan untuk Nota {$inv['invoice_number']} berhasil diajukan ke Admin."
        ];
    }

    /**
     * Review Invoice Cancellation Request by Admin (Approve / Reject)
     */
    public static function reviewCancellation(int $invoiceId, int $adminId, string $adminName, string $decision, string $reviewNotes = ''): array
    {
        $inv = self::getInvoice($invoiceId);
        if (!$inv) {
            return ['success' => false, 'error' => 'Data E-Nota tidak ditemukan.'];
        }

        $decision = strtolower(trim($decision));
        if (!in_array($decision, ['approve', 'reject'], true)) {
            return ['success' => false, 'error' => 'Keputusan review tidak valid.'];
        }

        $pdo = Database::getConnection();

        if ($decision === 'reject') {
            $stmt = $pdo->prepare("
                UPDATE invoices
                SET cancellation_status = 'rejected',
                    cancel_reviewed_by = ?,
                    cancel_reviewed_by_name = ?,
                    cancel_reviewed_at = CURRENT_TIMESTAMP,
                    cancel_review_notes = ?,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ");
            $stmt->execute([$adminId, $adminName, trim($reviewNotes), $invoiceId]);

            return [
                'success' => true,
                'message' => "Permohonan pembatalan Nota {$inv['invoice_number']} telah DITOLAK oleh Admin."
            ];
        }

        // Approve (ACC / VOID)
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("
                UPDATE invoices
                SET payment_status = 'cancelled',
                    cancellation_status = 'approved',
                    cancel_reviewed_by = ?,
                    cancel_reviewed_by_name = ?,
                    cancel_reviewed_at = CURRENT_TIMESTAMP,
                    cancel_review_notes = ?,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ");
            $stmt->execute([$adminId, $adminName, trim($reviewNotes), $invoiceId]);

            // Handle Deposit Refund if applicable
            $depositRefund = (float)($inv['deposit_deducted'] ?? 0);
            if ($depositRefund <= 0 && strtolower((string)$inv['payment_method']) === 'deposit') {
                $depositRefund = (float)($inv['total_amount'] ?? 0);
            }

            if ($depositRefund > 0) {
                $patientId = (int)$inv['patient_id'];
                $isMysql = ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql');
                $lockSql = $isMysql ? ' FOR UPDATE' : '';
                $stmtPat = $pdo->prepare("SELECT id, name, deposit_balance FROM patients WHERE id = ?{$lockSql}");
                $stmtPat->execute([$patientId]);
                $pat = $stmtPat->fetch();

                if ($pat) {
                    $balBefore = (float)$pat['deposit_balance'];
                    $balAfter = $balBefore + $depositRefund;

                    $pdo->prepare("UPDATE patients SET deposit_balance = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?")
                        ->execute([$balAfter, $patientId]);

                    $reasonText = !empty($inv['cancel_reason']) ? $inv['cancel_reason'] : (!empty($reviewNotes) ? $reviewNotes : 'Pembatalan transaksi');
                    $stmtDep = $pdo->prepare("
                        INSERT INTO patient_deposits (
                            patient_id, transaction_type, amount, balance_before, balance_after,
                            invoice_id, payment_method, notes, created_by, created_at
                        ) VALUES (?, 'refund', ?, ?, ?, ?, 'deposit', ?, ?, CURRENT_TIMESTAMP)
                    ");
                    $stmtDep->execute([
                        $patientId,
                        $depositRefund,
                        $balBefore,
                        $balAfter,
                        $invoiceId,
                        "Pengembalian Saldo Deposit (Refund Void E-Nota #{$inv['invoice_number']}): {$reasonText}",
                        $adminId
                    ]);
                }
            }

            $pdo->commit();

            return [
                'success' => true,
                'message' => "Transaksi Nota {$inv['invoice_number']} berhasil DISETUJUI BATAL (VOID)" . ($depositRefund > 0 ? " dan saldo deposit Rp " . number_format($depositRefund, 0, ',', '.') . " telah dikembalikan otomatis ke pasien." : ".")
            ];
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return ['success' => false, 'error' => 'Gagal memproses pembatalan: ' . $e->getMessage()];
        }
    }

    /**
     * Direct Instant Void by Admin
     */
    public static function directAdminVoid(int $invoiceId, int $adminId, string $adminName, string $reason): array
    {
        $reason = trim($reason);
        if ($reason === '') {
            return ['success' => false, 'error' => 'Alasan pembatalan transaksi wajib diisi.'];
        }

        $inv = self::getInvoice($invoiceId);
        if (!$inv) {
            return ['success' => false, 'error' => 'Data E-Nota tidak ditemukan.'];
        }

        if (($inv['payment_status'] ?? '') === 'cancelled') {
            return ['success' => false, 'error' => 'Transaksi ini sudah berstatus BATAL (VOID).'];
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("
            UPDATE invoices
            SET cancel_reason = ?,
                cancel_requested_by = ?,
                cancel_requested_by_name = ?,
                cancel_requested_at = CURRENT_TIMESTAMP
            WHERE id = ?
        ");
        $stmt->execute([$reason, $adminId, $adminName, $invoiceId]);

        return self::reviewCancellation($invoiceId, $adminId, $adminName, 'approve', "Direct Void oleh Admin: {$reason}");
    }

    /**
     * Get count of pending void requests
     */
    public static function getPendingVoidCount(): int
    {
        try {
            $pdo = Database::getConnection();
            return (int) $pdo->query("SELECT COUNT(*) FROM invoices WHERE cancellation_status = 'pending' AND payment_status != 'cancelled'")->fetchColumn();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /**
     * Get count of unpaid debt invoices
     */
    public static function getUnpaidDebtCount(): int
    {
        try {
            $pdo = Database::getConnection();
            return (int) $pdo->query("
                SELECT COUNT(*) FROM invoices 
                WHERE payment_status = 'unpaid' 
                  AND (cancellation_status IS NULL OR cancellation_status != 'approved')
            ")->fetchColumn();
        } catch (\Throwable $e) {
            return 0;
        }
    }
}
