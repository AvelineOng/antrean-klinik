<div style="max-width: 1280px; margin: 0 auto; margin-bottom: 3rem;">

    <!-- Header Banner -->
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.5rem;">
        <div>
            <h1 style="font-size: 1.6rem; font-weight: 900; color: #0f172a; margin: 0;">
                🧾 Meja Kasir &amp; E-Nota Digital
            </h1>
            <p style="font-size: 0.9rem; color: #64748b; margin-top: 0.25rem;">
                Proses pembayaran layanan terapi, obat/produk, potong saldo deposit pasien, serta cetak dan kirim E-Nota instan ke WhatsApp.
            </p>
        </div>
        <?php $rolePrefix = (($user['role'] ?? 'admin') === 'admin') ? '/admin' : '/receptionist'; ?>
        <div class="header-action-group">
            <a href="<?= \App\Config\App::baseUrl($rolePrefix . '/deposit') ?>" class="btn btn-sm btn-outline-success" style="display: inline-flex; align-items: center; gap: 0.35rem; font-weight: 700;">
                <span>💰</span> Top-Up Saldo Pasien
            </a>
            <a href="<?= \App\Config\App::baseUrl($rolePrefix . '/deposit/history') ?>" class="btn btn-sm btn-secondary" style="display: inline-flex; align-items: center; gap: 0.35rem; font-weight: 600;">
                <span>📋</span> Riwayat Deposit
            </a>
            <a href="<?= \App\Config\App::baseUrl($rolePrefix . '/invoices') ?>" class="btn btn-sm btn-secondary" style="display: inline-flex; align-items: center; gap: 0.35rem;">
                <span>📜</span> Riwayat E-Nota
            </a>
        </div>
    </div>

    <?php if ($flash = \App\Config\App::getFlash('success')): ?>
        <div class="alert alert-success" style="margin-bottom: 1.25rem;"><?= htmlspecialchars($flash) ?></div>
    <?php endif; ?>
    <?php if ($flash = \App\Config\App::getFlash('error')): ?>
        <div class="alert alert-danger" style="margin-bottom: 1.25rem;"><?= htmlspecialchars($flash) ?></div>
    <?php endif; ?>

    <form id="cashierForm" method="POST" action="<?= \App\Config\App::baseUrl('/cashier/checkout') ?>">
        <input type="hidden" name="patient_id" id="formPatientId" value="<?= (int) ($preloadedPatient['id'] ?? 0) ?>">
        <input type="hidden" name="appointment_id" id="formAppointmentId" value="<?= (int) ($appointmentId ?: ($preloadedPatient['appt_id'] ?? 0)) ?>">
        <input type="hidden" name="items" id="formItemsJson" value="[]">

        <div class="cashier-grid-layout">
            
            <!-- LEFT COLUMN: Patient Selector & Billing Items -->
            <div style="min-width: 0; max-width: 100%; width: 100%; box-sizing: border-box; position: relative; z-index: 30;">
                <!-- 1. Patient Selector Card -->
                <div class="card patient-selector-card" style="padding: 1.25rem; margin-bottom: 1.25rem; border-top: 4px solid #059669; overflow: visible !important; position: relative; z-index: 20;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
                        <h3 style="font-size: 1.05rem; font-weight: 800; color: #0f172a; margin: 0; display: flex; align-items: center; gap: 0.4rem;">
                            <span>👤</span> 1. Pilih Pasien yang Membayar
                        </h3>
                        <span style="font-size: 0.78rem; color: #64748b;">Wajib dipilih</span>
                    </div>

                    <div class="patient-select-row" style="position: relative; display: flex; gap: 0.5rem; align-items: stretch; z-index: 55;">
                        <!-- Live Search Combobox Pasien -->
                        <div class="patient-search-combobox" style="position: relative; flex: 1; min-width: 0; z-index: 60;">
                            <div style="position: relative; display: flex; align-items: center;">
                                <span style="position: absolute; left: 0.85rem; color: #94a3b8; font-size: 1rem; pointer-events: none; z-index: 2;">🔍</span>
                                <input type="text" 
                                       id="patientSearchInput" 
                                       class="form-control" 
                                       placeholder="Ketik nama pasien, nomor WhatsApp, atau NIK..." 
                                       autocomplete="off"
                                       style="padding-left: 2.45rem; padding-right: 2.2rem; font-weight: 600; width: 100%; border: 1.5px solid #cbd5e1; border-radius: 8px; height: 42px; background: #ffffff;"
                                       value="<?= !empty($preloadedPatient) ? htmlspecialchars($preloadedPatient['name'] . ' (' . $preloadedPatient['phone'] . ')') : '' ?>"
                                       onfocus="this.select(); showPatientSearchDropdown();" 
                                       onclick="showPatientSearchDropdown()"
                                       oninput="filterPatientList(this.value)"
                                       onkeydown="handlePatientSearchKeydown(event)">
                                <button type="button" 
                                        id="btnClearPatientSearch" 
                                        onclick="clearPatientSelection()" 
                                        style="position: absolute; right: 0.65rem; background: #e2e8f0; border: none; border-radius: 50%; width: 22px; height: 22px; display: <?= !empty($preloadedPatient) ? 'flex' : 'none' ?>; align-items: center; justify-content: center; font-size: 0.75rem; color: #475569; cursor: pointer; z-index: 2;" 
                                        title="Hapus / Ganti Pasien">✕</button>
                            </div>

                            <!-- Floating Dropdown Hasil Pencarian -->
                            <div id="patientDropdownList" 
                                 class="patient-search-dropdown" 
                                 style="display: none; position: absolute; top: calc(100% + 6px); left: 0; right: 0; background: white; border: 2px solid #059669; border-radius: 10px; max-height: 320px; overflow-y: auto; z-index: 9999; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.25), 0 10px 10px -5px rgba(0, 0, 0, 0.1);">
                            </div>
                        </div>

                        <!-- Quick Add Patient Trigger Button -->
                        <button type="button" class="btn btn-sm btn-secondary" onclick="openQuickPatientModal()" style="font-weight: 700; height: 42px; display: inline-flex; align-items: center; justify-content: center; gap: 0.35rem; white-space: nowrap;" title="Daftarkan Pasien Baru Langsung di Kasir">
                            ➕ Pasien Baru
                        </button>
                    </div>

                    <!-- Selected Patient Live Profile Card -->
                    <div id="patientInfoBox" style="margin-top: 1rem; padding: 1rem; background: #f8fafc; border: 1.5px dashed #cbd5e1; border-radius: 10px; display: <?= !empty($preloadedPatient) ? 'block' : 'none' ?>;">
                        <div class="patient-info-inner">
                            <div>
                                <div id="displayPatientName" style="font-size: 1.1rem; font-weight: 800; color: #0f172a;">
                                    <?= htmlspecialchars($preloadedPatient['name'] ?? '-') ?>
                                </div>
                                <div id="displayPatientPhone" style="font-size: 0.82rem; color: #64748b; margin-top: 2px;">
                                    📱 <?= htmlspecialchars($preloadedPatient['phone'] ?? '-') ?>
                                    <?php if (!empty($preloadedPatient['booking_code'])): ?>
                                        &bull; <span style="font-weight: 700; color: #059669;">No Antrean: <?= htmlspecialchars($preloadedPatient['queue_number'] ?? '-') ?> (<?= htmlspecialchars($preloadedPatient['booking_code']) ?>)</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="patient-info-deposit">
                                <div style="font-size: 0.72rem; font-weight: 700; color: #64748b; text-transform: uppercase;">Saldo Deposit Pasien</div>
                                <div id="displayPatientDeposit" style="font-size: 1.25rem; font-weight: 900; color: #059669;">
                                    Rp <?= number_format((float)($preloadedPatient['deposit_balance'] ?? 0), 0, ',', '.') ?>
                                </div>
                                <button type="button" class="btn btn-xs btn-outline-success" onclick="openTopupModal(selectedPatientId, selectedPatientName)" style="padding: 2px 8px; font-size: 0.7rem; font-weight: 700; margin-top: 3px;">
                                    + Tambah Saldo
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2. Billing Items Table Card -->
                <div class="card" style="padding: 1.25rem; margin-bottom: 1.25rem; position: relative; z-index: 10;">
                    <div class="card-header-flex" style="margin-bottom: 1rem;">
                        <h3 style="font-size: 1.05rem; font-weight: 800; color: #0f172a; margin: 0; display: flex; align-items: center; gap: 0.4rem;">
                            <span>📋</span> 2. Rincian Item Layanan &amp; Obat
                        </h3>
                        <div>
                            <button type="button" class="btn btn-sm btn-secondary" onclick="addCustomItemRow()" style="font-weight: 600;">
                                ➕ Item / Produk Kustom
                            </button>
                        </div>
                    </div>

                    <!-- Quick Add Services Chips (Master Tarif Kasir) -->
                    <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 0.85rem 1rem; margin-bottom: 1.25rem;">
                        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 0.65rem;">
                            <div style="font-size: 0.75rem; font-weight: 800; color: #334155; text-transform: uppercase; display: flex; align-items: center; gap: 0.35rem;">
                                <span>⚡</span> KLIK CEPAT LAYANAN &amp; TINDAKAN TERAPI
                                <span class="badge badge-online" style="font-size: 0.68rem; padding: 1px 6px;"><?= count($services) ?> Master Tarif</span>
                            </div>
                            <div style="display: flex; align-items: center; gap: 0.4rem;">
                                <?php if (($user['role'] ?? '') === 'admin'): ?>
                                    <a href="<?= \App\Config\App::baseUrl('/admin/services') ?>" target="_blank" class="btn btn-xs btn-outline-primary" style="font-size: 0.72rem; font-weight: 700; padding: 2px 7px;" title="Kelola / Tambah Master Layanan & Tarif">
                                        ⚙️ Kelola Master Tarif
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Live Filter & Category Chips -->
                        <div style="display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap; margin-bottom: 0.65rem;">
                            <input type="text" id="quickServiceFilterInput" class="form-control" placeholder="🔍 Cari cepat tombol layanan (mis: stroke, bekam, alat, fisio, laser)..." onkeyup="filterQuickChips()" style="font-size: 0.8rem; padding: 0.3rem 0.65rem; height: 32px; max-width: 380px;">
                            <div class="category-pills" style="display: flex; gap: 0.3rem; overflow-x: auto; flex-wrap: wrap;">
                                <button type="button" class="btn btn-xs btn-primary active-cat-pill" onclick="filterChipCategory('all', this)" style="border-radius: 9999px; padding: 2px 9px; font-size: 0.72rem; font-weight: 700;">
                                    Semua
                                </button>
                                <?php
                                    $allCategories = array_unique(array_filter(array_column($services, 'category')));
                                    foreach ($allCategories as $cName):
                                ?>
                                    <button type="button" class="btn btn-xs btn-outline-secondary cat-pill-btn" onclick="filterChipCategory('<?= htmlspecialchars($cName, ENT_QUOTES) ?>', this)" style="border-radius: 9999px; padding: 2px 9px; font-size: 0.72rem; font-weight: 600;">
                                        <?= htmlspecialchars($cName) ?>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="quick-chips-container" id="quickChipsContainer" style="display: flex; flex-wrap: wrap; gap: 0.4rem; max-height: 190px; overflow-y: auto; padding: 2px;">
                            <?php foreach ($services as $srv): ?>
                                <button type="button" class="btn btn-xs btn-outline-secondary quick-service-chip" 
                                        data-name="<?= htmlspecialchars(strtolower($srv['service_name'])) ?>"
                                        data-cat="<?= htmlspecialchars($srv['category'] ?? 'Umum') ?>"
                                        data-code="<?= htmlspecialchars(strtolower($srv['therapist_code'] ?? '')) ?>"
                                        onclick="addPresetService(<?= htmlspecialchars(json_encode([
                                            'id' => (int) $srv['id'],
                                            'name' => $srv['service_name'],
                                            'price' => (float) $srv['price']
                                        ]), ENT_QUOTES, 'UTF-8') ?>)"
                                        style="font-size: 0.78rem; padding: 0.3rem 0.6rem; border-radius: 6px; font-weight: 600; text-align: left; background: white; border-color: #cbd5e1;">
                                    <?php if (!empty($srv['therapist_code'])): ?>
                                        <span style="display: inline-block; padding: 0 4px; border-radius: 3px; background: #059669; color: white; font-size: 0.68rem; font-weight: 800; margin-right: 3px;"><?= htmlspecialchars($srv['therapist_code']) ?></span>
                                    <?php endif; ?>
                                    <span style="font-weight: 700; color: #0f172a;">+ <?= htmlspecialchars($srv['service_name']) ?></span>
                                    <span style="color: #059669; font-weight: 800; margin-left: 3px;">(Rp <?= number_format((float)$srv['price'], 0, ',', '.') ?>)</span>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Items Table -->
                    <div class="table-responsive">
                        <table class="table" id="itemsTable" style="margin-bottom: 0;">
                            <thead>
                                <tr style="background: #f1f5f9; font-size: 0.8rem;">
                                    <th style="width: 45%;">Nama Layanan / Obat / Produk</th>
                                    <th style="width: 15%; text-align: center;">Qty</th>
                                    <th style="width: 20%; text-align: right;">Harga Satuan</th>
                                    <th style="width: 20%; text-align: right;">Subtotal</th>
                                    <th style="width: 40px; text-align: center;"></th>
                                </tr>
                            </thead>
                            <tbody id="itemsTableBody">
                                <!-- Dynamic Rows -->
                            </tbody>
                        </table>
                    </div>

                    <div id="emptyItemsAlert" style="text-align: center; padding: 2rem; color: #94a3b8; font-size: 0.9rem;">
                        Belum ada item tagihan. Klik salah satu layanan di atas atau klik <strong>"+ Item / Produk Kustom"</strong>.
                    </div>
                </div>

                <!-- Notes Card -->
                <div class="card" id="notesCardBox" style="padding: 1rem; transition: all 0.2s;">
                    <label class="form-label" id="labelInvoiceNotes" style="font-size: 0.85rem; font-weight: 700; color: #475569;">
                        Catatan Transaksi / Keterangan E-Nota (Opsional):
                    </label>
                    <textarea name="notes" id="invoiceNotes" class="form-control" rows="2" placeholder="cth: Kontrol sesi ke-2, sudah termasuk obat herbal racikan..."></textarea>
                </div>
            </div>

            <!-- RIGHT COLUMN: Payment Summary & Checkout -->
            <div style="min-width: 0; max-width: 100%; width: 100%; box-sizing: border-box;">
                <div class="card cashier-sticky-card" style="padding: 1.25rem; border-top: 4px solid #0284c7; box-shadow: 0 10px 25px -5px rgba(0,0,0,0.06);">
                    <h3 style="font-size: 1.1rem; font-weight: 900; color: #0f172a; margin-top: 0; margin-bottom: 1rem; display: flex; align-items: center; gap: 0.4rem;">
                        <span>💳</span> 3. Ringkasan &amp; Pembayaran
                    </h3>

                    <!-- Calculation Box -->
                    <div style="background: #f8fafc; border-radius: 10px; padding: 1rem; margin-bottom: 1.25rem;">
                        <div style="display: flex; justify-content: space-between; font-size: 0.9rem; color: #64748b; margin-bottom: 0.5rem;">
                            <span>Subtotal Tagihan:</span>
                            <span id="labelSubtotal" style="font-weight: 700; color: #0f172a;">Rp 0</span>
                        </div>
                        <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.9rem; color: #64748b; margin-bottom: 0.5rem;">
                            <span>Diskon / Potongan:</span>
                            <div style="display: flex; align-items: center; gap: 4px;">
                                <span>Rp</span>
                                <input type="number" name="discount" id="inputDiscount" value="0" min="0" step="any" 
                                       style="width: 100px; text-align: right; padding: 3px 6px; font-weight: 700; border: 1px solid #cbd5e1; border-radius: 4px;"
                                       oninput="calculateTotals()">
                            </div>
                        </div>
                        <div style="border-top: 1.5px dashed #cbd5e1; margin: 0.75rem 0;"></div>
                        <div style="display: flex; justify-content: space-between; align-items: baseline;">
                            <span style="font-weight: 800; font-size: 1rem; color: #0f172a;">TOTAL BAYAR:</span>
                            <span id="labelTotalAmount" style="font-weight: 900; font-size: 1.5rem; color: #059669;">Rp 0</span>
                        </div>
                    </div>

                    <!-- Payment Method Selector -->
                    <div style="margin-bottom: 0.85rem;">
                        <label class="form-label" style="font-size: 0.82rem; font-weight: 700; color: #334155; margin-bottom: 0.35rem;">
                            Metode Pembayaran:
                        </label>
                        <div class="payment-methods-grid">
                            
                            <!-- 1. CASH OPTION -->
                            <label id="optCash" style="display: flex; align-items: center; gap: 0.4rem; padding: 0.4rem 0.6rem; border: 1.5px solid #0284c7; background: #f0f9ff; border-radius: 8px; cursor: pointer; font-size: 0.82rem; font-weight: 700; color: #0f172a; transition: all 0.15s;">
                                <input type="radio" name="payment_method" value="cash" checked onchange="onPaymentMethodChange(this.value)">
                                <span>💵 Tunai (Cash)</span>
                            </label>

                            <!-- 2. TRANSFER OPTION -->
                            <label id="optTransfer" style="display: flex; align-items: center; gap: 0.4rem; padding: 0.4rem 0.6rem; border: 1.5px solid #cbd5e1; border-radius: 8px; cursor: pointer; font-size: 0.82rem; font-weight: 700; color: #0f172a; transition: all 0.15s;">
                                <input type="radio" name="payment_method" value="transfer" onchange="onPaymentMethodChange(this.value)">
                                <span>📱 Transfer</span>
                            </label>

                            <!-- 3. QRIS OPTION -->
                            <label id="optQris" style="display: flex; align-items: center; gap: 0.4rem; padding: 0.4rem 0.6rem; border: 1.5px solid #cbd5e1; border-radius: 8px; cursor: pointer; font-size: 0.82rem; font-weight: 700; color: #0f172a; transition: all 0.15s;">
                                <input type="radio" name="payment_method" value="qris" onchange="onPaymentMethodChange(this.value)">
                                <span>📲 QRIS</span>
                            </label>

                            <!-- 4. DEBIT OPTION -->
                            <label id="optDebit" style="display: flex; align-items: center; gap: 0.4rem; padding: 0.4rem 0.6rem; border: 1.5px solid #cbd5e1; border-radius: 8px; cursor: pointer; font-size: 0.82rem; font-weight: 700; color: #0f172a; transition: all 0.15s;">
                                <input type="radio" name="payment_method" value="debit" onchange="onPaymentMethodChange(this.value)">
                                <span>💳 Kartu Debit</span>
                            </label>

                            <!-- 5. HUTANG (BELUM LUNAS) OPTION -->
                            <label id="optHutang" style="display: flex; align-items: center; gap: 0.4rem; padding: 0.4rem 0.6rem; border: 1.5px solid #cbd5e1; border-radius: 8px; cursor: pointer; font-size: 0.82rem; font-weight: 700; color: #0f172a; transition: all 0.15s;">
                                <input type="radio" name="payment_method" value="hutang" onchange="onPaymentMethodChange(this.value)">
                                <span>⏳ Hutang (Belum Lunas)</span>
                            </label>

                            <!-- 6. FREE / GRATIS OPTION -->
                            <label id="optFree" style="display: flex; align-items: center; gap: 0.4rem; padding: 0.4rem 0.6rem; border: 1.5px solid #cbd5e1; border-radius: 8px; cursor: pointer; font-size: 0.82rem; font-weight: 700; color: #0f172a; transition: all 0.15s;">
                                <input type="radio" name="payment_method" value="free" onchange="onPaymentMethodChange(this.value)">
                                <span>🎁 Gratis (Free)</span>
                            </label>

                            <!-- 7. DEPOSIT OPTION (Full Width Across 2 Cols) -->
                            <label id="optDeposit" style="grid-column: 1 / -1; display: flex; align-items: center; justify-content: space-between; gap: 0.4rem; padding: 0.45rem 0.65rem; border: 1.5px solid #cbd5e1; border-radius: 8px; cursor: pointer; font-size: 0.82rem; font-weight: 700; color: #0f172a; transition: all 0.15s;">
                                <div style="display: flex; align-items: center; gap: 0.4rem;">
                                    <input type="radio" name="payment_method" value="deposit" onchange="onPaymentMethodChange(this.value)">
                                    <span>💰 Potong Saldo Deposit</span>
                                </div>
                                <span id="depositMethodBadge" style="font-size: 0.72rem; font-weight: 800; color: #059669; background: #ecfdf5; padding: 0.15rem 0.4rem; border-radius: 6px; border: 1px solid #a7f3d0;">Sedia: Rp 0</span>
                            </label>
                        </div>
                    </div>

                    <!-- Cash Input Details (Only shown if method = cash) -->
                    <div id="cashDetailsBox" style="margin-bottom: 0.85rem; background: #fff; border: 1px solid #bae6fd; border-radius: 8px; padding: 0.65rem 0.75rem;">
                        <label class="form-label" style="font-size: 0.76rem; font-weight: 700; color: #0369a1; margin-bottom: 0.2rem;">
                            Uang Tunai Diterima:
                        </label>
                        <div style="display: flex; gap: 0.35rem; align-items: center; margin-bottom: 0.35rem;">
                            <span style="font-weight: 800; color: #0f172a; font-size: 0.9rem;">Rp</span>
                            <input type="number" name="amount_paid" id="inputCashPaid" value="0" min="0" step="any" class="form-control" 
                                   style="font-size: 0.95rem; font-weight: 800; color: #0f172a; padding: 0.35rem 0.55rem;" oninput="calculateChange()">
                        </div>
                        <div class="quick-amount-group" style="margin-bottom: 0.4rem;">
                            <button type="button" class="btn btn-xs btn-secondary" onclick="quickCash('exact')" style="font-weight: 600;">Uang Pas</button>
                            <button type="button" class="btn btn-xs btn-secondary" onclick="quickCash(50000)" style="font-weight: 600;">50.000</button>
                            <button type="button" class="btn btn-xs btn-secondary" onclick="quickCash(100000)" style="font-weight: 600;">100.000</button>
                            <button type="button" class="btn btn-xs btn-secondary" onclick="quickCash(200000)" style="font-weight: 600;">200.000</button>
                            <button type="button" class="btn btn-xs btn-secondary" onclick="quickCash(500000)" style="font-weight: 600;">500.000</button>
                        </div>
                        <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.82rem; padding-top: 0.25rem; border-top: 1px dashed #e2e8f0;">
                            <span style="font-weight: 700; color: #475569;">Kembalian:</span>
                            <span id="labelChangeAmount" style="font-size: 0.95rem; font-weight: 900; color: #0284c7;">Rp 0</span>
                        </div>
                    </div>

                    <!-- Debt Details Box (Only shown if method = hutang) -->
                    <div id="debtDetailsBox" style="display: none; margin-bottom: 0.85rem; background: #fffbeb; border: 1.5px solid #fde68a; border-radius: 8px; padding: 0.65rem 0.75rem;">
                        <div style="font-size: 0.78rem; font-weight: 800; color: #b45309; margin-bottom: 0.35rem; display: flex; align-items: center; gap: 0.35rem;">
                            <span>⏳</span> Pembayaran Hutang / Piutang Pasien
                        </div>
                        <label class="form-label" style="font-size: 0.76rem; font-weight: 700; color: #92400e; margin-bottom: 0.2rem;">
                            Uang Muka / Dibayar Sekarang (DP):
                        </label>
                        <div style="display: flex; gap: 0.35rem; align-items: center; margin-bottom: 0.35rem;">
                            <span style="font-weight: 800; color: #0f172a; font-size: 0.9rem;">Rp</span>
                            <input type="number" id="inputDebtPaid" value="0" min="0" step="any" class="form-control" 
                                   style="font-size: 0.95rem; font-weight: 800; color: #0f172a; padding: 0.35rem 0.55rem;" oninput="calculateDebtRemaining()">
                        </div>
                        <div class="quick-amount-group" style="margin-bottom: 0.4rem;">
                            <button type="button" class="btn btn-xs btn-secondary" onclick="quickDebt(0)" style="font-weight: 600;">Rp 0 (Hutang Penuh)</button>
                            <button type="button" class="btn btn-xs btn-secondary" onclick="quickDebt(50000)" style="font-weight: 600;">50.000</button>
                            <button type="button" class="btn btn-xs btn-secondary" onclick="quickDebt(100000)" style="font-weight: 600;">100.000</button>
                            <button type="button" class="btn btn-xs btn-secondary" onclick="quickDebt(200000)" style="font-weight: 600;">200.000</button>
                        </div>
                        <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.82rem; padding-top: 0.25rem; border-top: 1px dashed #fcd34d;">
                            <span style="font-weight: 700; color: #92400e;">Sisa Hutang Pasien:</span>
                            <span id="labelDebtRemaining" style="font-size: 0.95rem; font-weight: 900; color: #dc2626;">Rp 0</span>
                        </div>
                        <div style="font-size: 0.7rem; color: #b45309; margin-top: 0.35rem; line-height: 1.35;">
                            * Nota otomatis tercatat Belum Lunas dan dapat dikirimkan pengingat tagihan via WhatsApp.
                        </div>
                    </div>

                    <!-- Free Details Box (Only shown if method = free) -->
                    <div id="freeDetailsBox" style="display: none; margin-bottom: 0.85rem; background: #ecfdf5; border: 1.5px solid #a7f3d0; border-radius: 8px; padding: 0.65rem 0.75rem;">
                        <div style="font-size: 0.78rem; font-weight: 800; color: #065f46; margin-bottom: 0.25rem; display: flex; align-items: center; gap: 0.35rem;">
                            <span>🎁</span> Pembayaran Bebas Biaya (100% Free)
                        </div>
                        <div style="font-size: 0.74rem; color: #047857; margin-bottom: 0.35rem;">
                            Total tagihan otomatis menjadi <strong>Rp 0</strong> (Dispensasi penuh).
                        </div>
                        <div style="font-size: 0.72rem; color: #b91c1c; font-weight: 700;">
                            ⚠️ Wajib mengisi alasan gratis pada Catatan Transaksi di samping.
                        </div>
                    </div>

                    <!-- Deposit Deduction Summary (Shown if method = deposit) -->
                    <div id="depositDetailsBox" style="display: none; margin-bottom: 0.85rem; background: #ecfdf5; border: 1.5px solid #a7f3d0; border-radius: 8px; padding: 0.65rem 0.75rem;">
                        <div style="font-size: 0.78rem; font-weight: 800; color: #065f46; margin-bottom: 0.3rem;">
                            Rincian Pemotongan Saldo Deposit:
                        </div>
                        <div style="display: flex; justify-content: space-between; font-size: 0.78rem; color: #065f46; margin-bottom: 0.15rem;">
                            <span>Saldo Sekarang:</span>
                            <span id="depBoxBalanceBefore" style="font-weight: 700;">Rp 0</span>
                        </div>
                        <div style="display: flex; justify-content: space-between; font-size: 0.78rem; color: #dc2626; margin-bottom: 0.15rem;">
                            <span>Dipotong Tagihan:</span>
                            <span id="depBoxDeduction" style="font-weight: 700;">-Rp 0</span>
                        </div>
                        <div style="border-top: 1px dashed #a7f3d0; margin: 0.3rem 0;"></div>
                        <div style="display: flex; justify-content: space-between; font-size: 0.82rem; font-weight: 800; color: #065f46;">
                            <span>Sisa Saldo Nanti:</span>
                            <span id="depBoxBalanceAfter">Rp 0</span>
                        </div>
                    </div>

                    <!-- Submit Button (Compact & Sleek) -->
                    <button type="submit" id="btnSubmitCheckout" class="btn btn-primary btn-sm" style="width: 100%; padding: 0.55rem 0.85rem; font-size: 0.88rem; font-weight: 700; justify-content: center; border-radius: 7px; box-shadow: 0 2px 6px rgba(5,150,105,0.2);">
                        💳 Proses &amp; Terbitkan E-Nota
                    </button>
                    <div style="text-align: center; font-size: 0.7rem; color: #94a3b8; margin-top: 0.35rem;">
                        E-Nota otomatis terbit &amp; dapat langsung dikirim ke WhatsApp pasien.
                    </div>
                </div>
            </div>

        </div>
    </form>
</div>

<!-- MODAL TOP-UP SALDO DEPOSIT -->
<div id="topupModal" style="display: none; position: fixed; inset: 0; background: rgba(15,23,42,0.6); z-index: 1000; align-items: center; justify-content: center; padding: 1rem;">
    <div style="background: white; border-radius: 14px; max-width: 480px; width: 100%; padding: 1.5rem; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.2);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem;">
            <h3 style="margin: 0; font-size: 1.15rem; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 0.4rem;">
                <span>💰</span> Top-Up Saldo Deposit Pasien
            </h3>
            <button type="button" onclick="closeTopupModal()" style="border: none; background: none; font-size: 1.3rem; cursor: pointer; color: #94a3b8;">✕</button>
        </div>

        <form method="POST" action="<?= \App\Config\App::baseUrl('/deposit/topup') ?>" id="topupForm">
            <input type="hidden" name="patient_id" id="modalPatientId" value="0">
            <input type="hidden" name="redirect_to" id="modalRedirectTo" value="<?= $rolePrefix ?>/cashier">

            <div style="margin-bottom: 1rem;">
                <label class="form-label">Nama Pasien *</label>
                <input type="text" id="modalPatientName" class="form-control" readonly style="background: #f8fafc; font-weight: 700;">
            </div>

            <div style="margin-bottom: 1rem;">
                <label class="form-label">Nominal Top-Up Deposit (Rp) *</label>
                <input type="number" name="amount" id="modalAmount" class="form-control" required min="1000" step="any" placeholder="Contoh: 2000000" style="font-size: 1.2rem; font-weight: 900; color: #059669;">
                <div class="quick-amount-group" style="margin-top: 0.5rem;">
                    <button type="button" class="btn btn-xs btn-outline-secondary" onclick="setModalAmount(500000)">500 Rb</button>
                    <button type="button" class="btn btn-xs btn-outline-secondary" onclick="setModalAmount(1000000)">1 Juta</button>
                    <button type="button" class="btn btn-xs btn-outline-secondary" onclick="setModalAmount(2000000)">2 Juta</button>
                    <button type="button" class="btn btn-xs btn-outline-secondary" onclick="setModalAmount(3000000)">3 Juta</button>
                    <button type="button" class="btn btn-xs btn-outline-secondary" onclick="setModalAmount(5000000)">5 Juta</button>
                </div>
            </div>

            <div style="margin-bottom: 1rem;">
                <label class="form-label">Metode Pembayaran Deposit *</label>
                <select name="payment_method" class="form-control" required style="font-weight: 600;">
                    <option value="transfer">📱 Transfer Bank (BCA / Mandiri)</option>
                    <option value="cash">💵 Tunai (Cash)</option>
                    <option value="qris">📲 QRIS</option>
                    <option value="debit">💳 Kartu Debit / EDC</option>
                </select>
            </div>

            <div style="margin-bottom: 1.25rem;">
                <label class="form-label">Catatan / Referensi (Opsional)</label>
                <input type="text" name="notes" class="form-control" placeholder="cth: Transfer Bank BCA an Ibu Siti">
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 0.5rem;">
                <button type="button" class="btn btn-secondary" onclick="closeTopupModal()">Batal</button>
                <button type="submit" class="btn btn-primary" style="font-weight: 700;">
                    💾 Simpan Top-Up Deposit
                </button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL QUICK ADD PASIEN BARU (AJAX) -->
<div id="quickPatientModal" style="display: none; position: fixed; inset: 0; background: rgba(15,23,42,0.6); z-index: 1060; align-items: center; justify-content: center; padding: 1rem;">
    <div style="background: white; border-radius: 14px; max-width: 540px; width: 100%; max-height: 90vh; overflow-y: auto; padding: 1.5rem; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.2); animation: popIn 0.2s ease;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; border-bottom: 1px solid #e2e8f0; padding-bottom: 0.75rem;">
            <div>
                <h3 style="margin: 0; font-size: 1.15rem; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 0.4rem;">
                    <span>➕</span> Tambah Pasien Baru Cepat
                </h3>
                <div style="font-size: 0.78rem; color: #64748b; margin-top: 2px;">
                    Pasien otomatis dibuatkan akun login terintegrasi.
                </div>
            </div>
            <button type="button" onclick="closeQuickPatientModal()" style="border: none; background: none; font-size: 1.3rem; cursor: pointer; color: #94a3b8;">✕</button>
        </div>

        <div id="quickPatientAlert" style="display: none; padding: 0.65rem 0.85rem; border-radius: 8px; font-size: 0.82rem; margin-bottom: 1rem; background: #fee2e2; color: #991b1b; border: 1px solid #fecaca;"></div>

        <form id="quickPatientForm" onsubmit="submitQuickPatient(event)">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.85rem; margin-bottom: 1rem;">
                <div style="grid-column: span 2;">
                    <label class="form-label" style="font-weight: 700; font-size: 0.82rem; margin-bottom: 0.25rem;">Nama Lengkap Pasien *</label>
                    <input type="text" name="name" id="qpName" class="form-control" placeholder="Contoh: Siti Rahma" required>
                </div>

                <div>
                    <label class="form-label" style="font-weight: 700; font-size: 0.82rem; margin-bottom: 0.25rem;">Nomor WhatsApp / HP</label>
                    <input type="text" name="phone" id="qpPhone" class="form-control" placeholder="081234567890">
                    <small style="color: #64748b; font-size: 0.7rem;">Bisa 1 nomor sama keluarga (Ibu/Anak). Kosongkan jika lansia tanpa HP (isi NIK).</small>
                </div>

                <div>
                    <label class="form-label" style="font-weight: 700; font-size: 0.82rem; margin-bottom: 0.25rem;">Jenis Kelamin *</label>
                    <select name="gender" id="qpGender" class="form-control" required style="font-weight: 600;">
                        <option value="L">👨 Laki-laki (L)</option>
                        <option value="P" selected>👩 Perempuan (P)</option>
                    </select>
                </div>

                <div>
                    <label class="form-label" style="font-weight: 700; font-size: 0.82rem; margin-bottom: 0.25rem;">NIK KTP (16 Digit)</label>
                    <input type="text" name="nik" id="qpNik" class="form-control" placeholder="16 digit angka" maxlength="16">
                </div>

                <div>
                    <label class="form-label" style="font-weight: 700; font-size: 0.82rem; margin-bottom: 0.25rem;">Tanggal Lahir</label>
                    <input type="date" name="birth_date" id="qpBirthDate" class="form-control">
                </div>

                <div style="grid-column: span 2;">
                    <label class="form-label" style="font-weight: 700; font-size: 0.82rem; margin-bottom: 0.25rem;">Alamat Domisili (Opsional)</label>
                    <input type="text" name="address" id="qpAddress" class="form-control" placeholder="Kota / Alamat singkat">
                </div>

                <!-- Info Akun Login Otomatis -->
                <div style="grid-column: span 2; background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px; padding: 0.75rem;">
                    <div style="font-size: 0.8rem; font-weight: 800; color: #166534; display: flex; align-items: center; gap: 0.35rem; margin-bottom: 0.25rem;">
                        <span>🔑</span> Akun Pasien Otomatis Dibuat
                    </div>
                    <div style="font-size: 0.74rem; color: #15803d; line-height: 1.4;">
                        Pasien langsung dapat login ke dashboard antrean &amp; rekam medis dengan No. HP terdaftar. Password default: <span style="font-family: monospace; font-weight: 800; background: #dcfce7; padding: 1px 5px; border-radius: 4px;">klinik123</span>
                    </div>
                </div>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 0.5rem; border-top: 1px solid #e2e8f0; padding-top: 0.85rem;">
                <button type="button" class="btn btn-secondary" onclick="closeQuickPatientModal()">Batal</button>
                <button type="submit" id="btnSubmitQuickPatient" class="btn btn-primary" style="font-weight: 700; background: #059669; border-color: #059669;">
                    💾 Daftarkan &amp; Pilih Pasien
                </button>
            </div>
        </form>
    </div>
</div>

<script>
let cashierItems = [];
let selectedPatientId = <?= (int) ($preloadedPatient['id'] ?? 0) ?>;
let selectedPatientName = "<?= htmlspecialchars($preloadedPatient['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>";
let selectedPatientDeposit = <?= (float) ($preloadedPatient['deposit_balance'] ?? 0) ?>;
let currentPaymentMethod = 'cash';

// Dataset Pasien Lengkap untuk Live Searching Combobox
let allPatients = <?= json_encode($patients, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

function showPatientSearchDropdown() {
    const list = document.getElementById('patientDropdownList');
    if (!list) return;
    const inp = document.getElementById('patientSearchInput');
    const q = inp ? inp.value.trim() : '';
    // If input matches currently selected patient, show full list on click so user can pick someone else
    if (selectedPatientId > 0 && selectedPatientName && q.includes(selectedPatientName)) {
        filterPatientList('');
    } else {
        filterPatientList(q);
    }
}

function filterPatientList(query) {
    const list = document.getElementById('patientDropdownList');
    if (!list) return;

    const q = (query || '').toLowerCase().trim();
    let matches = [];

    if (q === '') {
        matches = allPatients.slice(0, 30);
    } else {
        matches = allPatients.filter(p => {
            const nameMatch = (p.name || '').toLowerCase().includes(q);
            const rawPhone = (p.phone || '').replace(/[^0-9]/g, '');
            const rawQ = q.replace(/[^0-9]/g, '');
            const phoneMatch = rawQ !== '' && rawPhone.includes(rawQ);
            const nikMatch = p.nik ? p.nik.includes(q) : false;
            return nameMatch || phoneMatch || nikMatch;
        }).slice(0, 80);
    }

    if (matches.length === 0) {
        list.innerHTML = `
            <div style="padding: 1.25rem; text-align: center; color: #64748b; font-size: 0.85rem;">
                <div style="font-size: 1.25rem; margin-bottom: 0.25rem;">🔍</div>
                <div>Tidak ada pasien dengan kata kunci "<b>${escapeHtml(query)}</b>"</div>
                <div style="margin-top: 0.65rem;">
                    <button type="button" class="btn btn-xs btn-primary" onclick="openQuickPatientModal('${escapeHtml(query)}')">
                        ➕ Daftarkan Pasien Baru Ini
                    </button>
                </div>
            </div>
        `;
    } else {
        let html = '';
        matches.forEach(p => {
            const initial = (p.name || 'P').charAt(0).toUpperCase();
            const depBal = parseFloat(p.deposit_balance || 0);
            const isDepPositive = depBal > 0;
            const isSelected = selectedPatientId === parseInt(p.id, 10);
            
            html += `
                <div class="patient-dropdown-item" 
                     onclick="selectPatientById(${p.id})" 
                     style="padding: 0.65rem 0.85rem; border-bottom: 1px solid #f1f5f9; cursor: pointer; display: flex; justify-content: space-between; align-items: center; background: ${isSelected ? '#ecfdf5' : 'white'}; transition: background 0.15s ease;"
                     onmouseover="this.style.background='#f0fdf4'" 
                     onmouseout="this.style.background='${isSelected ? '#ecfdf5' : 'white'}'">
                    <div style="display: flex; align-items: center; gap: 0.65rem; min-width: 0;">
                        <div style="width: 2.1rem; height: 2.1rem; border-radius: 50%; background: #059669; color: white; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 0.88rem; flex-shrink: 0;">
                            ${escapeHtml(initial)}
                        </div>
                        <div style="min-width: 0;">
                            <div style="font-weight: 800; color: #0f172a; font-size: 0.92rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                ${escapeHtml(p.name)}
                            </div>
                            <div style="font-size: 0.78rem; color: #64748b; margin-top: 0.1rem; pointer-events: none;">
                                <span style="pointer-events: none;" x-ms-format-detection="none">📱 ${escapeHtml(p.phone || '-')}</span> ${p.nik ? `<span style="pointer-events: none;">&bull; NIK: ${escapeHtml(p.nik)}</span>` : ''}
                            </div>
                        </div>
                    </div>
                    <div style="text-align: right; flex-shrink: 0; margin-left: 0.5rem;">
                        <span style="font-size: 0.76rem; font-weight: 800; color: ${isDepPositive ? '#047857' : '#64748b'}; background: ${isDepPositive ? '#ecfdf5' : '#f8fafc'}; padding: 0.2rem 0.45rem; border-radius: 6px; border: 1px solid ${isDepPositive ? '#a7f3d0' : '#e2e8f0'};">
                            Saldo: ${formatRupiah(depBal)}
                        </span>
                    </div>
                </div>
            `;
        });
        list.innerHTML = html;
    }
    list.style.display = 'block';
}

function handlePatientSearchKeydown(e) {
    if (e.key === 'Escape') {
        const list = document.getElementById('patientDropdownList');
        if (list) list.style.display = 'none';
    } else if (e.key === 'Enter') {
        e.preventDefault();
        const list = document.getElementById('patientDropdownList');
        const firstItem = list ? list.querySelector('.patient-dropdown-item') : null;
        if (firstItem) {
            firstItem.click();
        }
    }
}

function selectPatientById(patientId) {
    const id = parseInt(patientId, 10);
    const p = allPatients.find(x => parseInt(x.id, 10) === id);
    if (p) {
        selectPatient(p);
    }
}

function selectPatient(p) {
    selectedPatientId = parseInt(p.id, 10);
    selectedPatientName = p.name || '';
    selectedPatientDeposit = parseFloat(p.deposit_balance || 0);

    document.getElementById('formPatientId').value = selectedPatientId;
    document.getElementById('patientSearchInput').value = p.name + ' (' + (p.phone || '-') + ')';
    
    const clearBtn = document.getElementById('btnClearPatientSearch');
    if (clearBtn) clearBtn.style.display = 'flex';

    const list = document.getElementById('patientDropdownList');
    if (list) list.style.display = 'none';

    document.getElementById('displayPatientName').textContent = p.name;
    document.getElementById('displayPatientPhone').textContent = '📱 ' + (p.phone || '-');
    document.getElementById('displayPatientDeposit').textContent = formatRupiah(selectedPatientDeposit);
    document.getElementById('patientInfoBox').style.display = 'block';

    updateDepositDisplay();
    calculateTotals();
}

function clearPatientSelection() {
    selectedPatientId = 0;
    selectedPatientName = '';
    selectedPatientDeposit = 0;

    document.getElementById('formPatientId').value = 0;
    const inp = document.getElementById('patientSearchInput');
    inp.value = '';
    
    const clearBtn = document.getElementById('btnClearPatientSearch');
    if (clearBtn) clearBtn.style.display = 'none';

    document.getElementById('patientInfoBox').style.display = 'none';

    updateDepositDisplay();
    calculateTotals();

    showPatientSearchDropdown();
    inp.focus();
}

// Click outside combobox to close dropdown
document.addEventListener('click', function(e) {
    const combobox = document.querySelector('.patient-search-combobox');
    if (combobox && !combobox.contains(e.target)) {
        const list = document.getElementById('patientDropdownList');
        if (list) list.style.display = 'none';
    }
});

// Quick Add Patient Modal
function openQuickPatientModal(suggestedName = '') {
    const modal = document.getElementById('quickPatientModal');
    const form = document.getElementById('quickPatientForm');
    const alertBox = document.getElementById('quickPatientAlert');
    if (alertBox) alertBox.style.display = 'none';
    if (form) {
        form.reset();
        if (suggestedName && typeof suggestedName === 'string') {
            document.getElementById('qpName').value = suggestedName;
        }
    }
    if (modal) modal.style.display = 'flex';
    setTimeout(() => {
        const target = (suggestedName ? document.getElementById('qpPhone') : document.getElementById('qpName'));
        if (target) target.focus();
    }, 100);
}

function closeQuickPatientModal() {
    const modal = document.getElementById('quickPatientModal');
    if (modal) modal.style.display = 'none';
}

async function submitQuickPatient(e) {
    e.preventDefault();
    const form = document.getElementById('quickPatientForm');
    const submitBtn = document.getElementById('btnSubmitQuickPatient');
    const alertBox = document.getElementById('quickPatientAlert');
    alertBox.style.display = 'none';

    const payload = {
        name: form.name.value.trim(),
        phone: form.phone.value.trim(),
        gender: form.gender.value,
        nik: form.nik.value.trim(),
        birth_date: form.birth_date.value,
        address: form.address.value.trim()
    };

    if (!payload.name) {
        alertBox.textContent = 'Nama lengkap pasien wajib diisi.';
        alertBox.style.display = 'block';
        return;
    }

    if (!payload.phone && !payload.nik) {
        alertBox.textContent = 'Wajib mengisi salah satu: Nomor WhatsApp/HP atau NIK (untuk lansia tanpa HP).';
        alertBox.style.display = 'block';
        return;
    }

    submitBtn.disabled = true;
    submitBtn.textContent = '⏳ Menyimpan...';

    try {
        const resp = await fetch('<?= \App\Config\App::baseUrl('/cashier/quick-patient') ?>', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify(payload)
        });

        const res = await resp.json();
        if (!res.success) {
            alertBox.textContent = res.error || 'Gagal menambahkan pasien.';
            alertBox.style.display = 'block';
            submitBtn.disabled = false;
            submitBtn.textContent = '💾 Daftarkan & Pilih Pasien';
            return;
        }

        const newPatient = res.patient;
        allPatients.unshift(newPatient);
        selectPatient(newPatient);
        closeQuickPatientModal();

        alert(`✅ Pasien "${newPatient.name}" berhasil didaftarkan!\n\n🔑 Akun Login Terintegrasi Aktif:\n• Username/No. HP: ${newPatient.phone}\n• Password Default: ${res.default_password || 'klinik123'}\n\nPasien sudah otomatis dipilih di Meja Kasir.`);
    } catch (err) {
        alertBox.textContent = 'Koneksi gagal atau terjadi kesalahan server.';
        alertBox.style.display = 'block';
    } finally {
        submitBtn.disabled = false;
        submitBtn.textContent = '💾 Daftarkan & Pilih Pasien';
    }
}

function updateDepositDisplay() {
    const badge = document.getElementById('depositMethodBadge');
    badge.textContent = 'Sedia: ' + formatRupiah(selectedPatientDeposit);

    const depBefore = document.getElementById('depBoxBalanceBefore');
    depBefore.textContent = formatRupiah(selectedPatientDeposit);

    calculateTotals();
}

function addPresetService(service) {
    cashierItems.push({
        service_id: service.id,
        item_name: service.name,
        item_type: 'service',
        quantity: 1,
        unit_price: service.price,
        subtotal: service.price
    });
    renderItemsTable();
}

function addCustomItemRow() {
    cashierItems.push({
        service_id: null,
        item_name: '',
        item_type: 'custom',
        quantity: 1,
        unit_price: 50000,
        subtotal: 50000
    });
    renderItemsTable();
}

function removeItem(index) {
    cashierItems.splice(index, 1);
    renderItemsTable();
}

function updateItemQty(index, qty) {
    qty = parseInt(qty, 10);
    if (isNaN(qty) || qty < 1) qty = 1;
    cashierItems[index].quantity = qty;
    cashierItems[index].subtotal = qty * cashierItems[index].unit_price;
    renderItemsTable();
}

function updateItemPrice(index, price) {
    price = parseFloat(price);
    if (isNaN(price) || price < 0) price = 0;
    cashierItems[index].unit_price = price;
    cashierItems[index].subtotal = cashierItems[index].quantity * price;
    renderItemsTable();
}

function updateItemName(index, name) {
    cashierItems[index].item_name = name;
    document.getElementById('formItemsJson').value = JSON.stringify(cashierItems);
}

function renderItemsTable() {
    const tbody = document.getElementById('itemsTableBody');
    const emptyAlert = document.getElementById('emptyItemsAlert');

    if (cashierItems.length === 0) {
        tbody.innerHTML = '';
        emptyAlert.style.display = 'block';
    } else {
        emptyAlert.style.display = 'none';
        let html = '';
        cashierItems.forEach((it, idx) => {
            const isPreset = it.service_id !== null;
            html += `
                <tr style="vertical-align: middle;">
                    <td>
                        ${isPreset 
                            ? `<span style="font-weight: 700; color: #0f172a;">${escapeHtml(it.item_name)}</span>` 
                            : `<input type="text" class="form-control" style="font-size: 0.85rem; padding: 0.35rem 0.55rem; font-weight: 600;" 
                                      placeholder="Nama Item / Obat / Produk" value="${escapeHtml(it.item_name)}" 
                                      oninput="updateItemName(${idx}, this.value)">`
                        }
                    </td>
                    <td style="text-align: center;">
                        <input type="number" class="form-control" style="width: 65px; text-align: center; padding: 0.35rem 0.2rem; font-weight: 700;" 
                               min="1" value="${it.quantity}" onchange="updateItemQty(${idx}, this.value)">
                    </td>
                    <td style="text-align: right;">
                        <input type="number" class="form-control" style="width: 110px; text-align: right; padding: 0.35rem 0.4rem; font-weight: 700;" 
                               min="0" step="any" value="${it.unit_price}" onchange="updateItemPrice(${idx}, this.value)">
                    </td>
                    <td style="text-align: right; font-weight: 800; color: #059669;">
                        ${formatRupiah(it.subtotal)}
                    </td>
                    <td style="text-align: center;">
                        <button type="button" class="btn btn-xs btn-outline-danger" onclick="removeItem(${idx})" title="Hapus Item" style="padding: 2px 7px;">
                            ✕
                        </button>
                    </td>
                </tr>
            `;
        });
        tbody.innerHTML = html;
    }

    document.getElementById('formItemsJson').value = JSON.stringify(cashierItems);
    calculateTotals();
}

function calculateTotals() {
    let subtotal = 0;
    cashierItems.forEach(it => subtotal += (it.subtotal || 0));

    const discountInput = document.getElementById('inputDiscount');
    let discount = parseFloat(discountInput.value) || 0;
    if (discount < 0) discount = 0;
    if (discount > subtotal) discount = subtotal;

    let totalAmount = Math.max(0, subtotal - discount);

    document.getElementById('labelSubtotal').textContent = formatRupiah(subtotal);

    if (currentPaymentMethod === 'free') {
        document.getElementById('labelTotalAmount').innerHTML = '<span style="color: #059669;">Rp 0</span> <span style="font-size: 0.72rem; color: #047857; font-weight: 700; background: #ecfdf5; padding: 2px 6px; border-radius: 4px; border: 1px solid #a7f3d0;">Dispensasi 100%</span>';
    } else {
        document.getElementById('labelTotalAmount').textContent = formatRupiah(totalAmount);
    }

    // Update deposit deduction preview
    const depDeduction = document.getElementById('depBoxDeduction');
    const depAfter = document.getElementById('depBoxBalanceAfter');
    depDeduction.textContent = '-' + formatRupiah(totalAmount);
    const remDeposit = selectedPatientDeposit - totalAmount;
    depAfter.textContent = formatRupiah(remDeposit);
    depAfter.style.color = remDeposit >= 0 ? '#059669' : '#dc2626';

    const depWarning = document.getElementById('depositWarningText');
    if (currentPaymentMethod === 'deposit') {
        if (selectedPatientDeposit < totalAmount) {
            depWarning.innerHTML = `<span style="color: #dc2626; font-weight: 700;">⚠️ Saldo deposit kurang Rp ${formatRupiah(totalAmount - selectedPatientDeposit)}</span>`;
        } else {
            depWarning.innerHTML = `<span style="color: #059669; font-weight: 700;">✓ Saldo mencukupi (Sisa Rp ${formatRupiah(remDeposit)})</span>`;
        }
    }

    calculateChange();
    calculateDebtRemaining();
}

function onPaymentMethodChange(method) {
    currentPaymentMethod = method;
    const cashBox = document.getElementById('cashDetailsBox');
    const depBox = document.getElementById('depositDetailsBox');
    const debtBox = document.getElementById('debtDetailsBox');
    const freeBox = document.getElementById('freeDetailsBox');
    const btnSubmit = document.getElementById('btnSubmitCheckout');
    const notesBox = document.getElementById('notesCardBox');
    const labelNotes = document.getElementById('labelInvoiceNotes');
    const invoiceNotes = document.getElementById('invoiceNotes');

    ['optDeposit', 'optCash', 'optTransfer', 'optQris', 'optDebit', 'optHutang', 'optFree'].forEach(id => {
        const el = document.getElementById(id);
        if (el) {
            el.style.borderColor = '#cbd5e1';
            el.style.background = '#fff';
        }
    });

    // Reset notes styling
    if (labelNotes) labelNotes.innerHTML = 'Catatan Transaksi / Keterangan E-Nota (Opsional):';
    if (notesBox) {
        notesBox.style.border = '';
        notesBox.style.background = '';
    }
    if (invoiceNotes) {
        invoiceNotes.placeholder = 'cth: Kontrol sesi ke-2, sudah termasuk obat herbal racikan...';
    }

    // Default button style
    if (btnSubmit) {
        btnSubmit.innerHTML = '💳 Proses &amp; Terbitkan E-Nota';
        btnSubmit.style.background = '';
    }

    if (method === 'cash') {
        if (cashBox) cashBox.style.display = 'block';
        if (depBox) depBox.style.display = 'none';
        if (debtBox) debtBox.style.display = 'none';
        if (freeBox) freeBox.style.display = 'none';
        document.getElementById('optCash').style.borderColor = '#0284c7';
        document.getElementById('optCash').style.background = '#f0f9ff';
    } else if (method === 'deposit') {
        if (cashBox) cashBox.style.display = 'none';
        if (depBox) depBox.style.display = 'block';
        if (debtBox) debtBox.style.display = 'none';
        if (freeBox) freeBox.style.display = 'none';
        document.getElementById('optDeposit').style.borderColor = '#059669';
        document.getElementById('optDeposit').style.background = '#ecfdf5';
    } else if (method === 'hutang') {
        if (cashBox) cashBox.style.display = 'none';
        if (depBox) depBox.style.display = 'none';
        if (debtBox) debtBox.style.display = 'block';
        if (freeBox) freeBox.style.display = 'none';
        document.getElementById('optHutang').style.borderColor = '#d97706';
        document.getElementById('optHutang').style.background = '#fffbeb';
        if (btnSubmit) {
            btnSubmit.innerHTML = '⏳ Terbitkan E-Nota (Hutang / Belum Lunas)';
            btnSubmit.style.background = '#d97706';
        }
        calculateDebtRemaining();
    } else if (method === 'free') {
        if (cashBox) cashBox.style.display = 'none';
        if (depBox) depBox.style.display = 'none';
        if (debtBox) debtBox.style.display = 'none';
        if (freeBox) freeBox.style.display = 'block';
        document.getElementById('optFree').style.borderColor = '#059669';
        document.getElementById('optFree').style.background = '#ecfdf5';
        if (btnSubmit) {
            btnSubmit.innerHTML = '🎁 Terbitkan E-Nota (Gratis / Bebas Biaya)';
            btnSubmit.style.background = '#059669';
        }
        if (labelNotes) {
            labelNotes.innerHTML = '<span style="color: #b91c1c; font-weight: 800;">Catatan / Alasan Free (WAJIB DIISI) *:</span>';
        }
        if (notesBox) {
            notesBox.style.border = '2px solid #059669';
            notesBox.style.background = '#f0fdf4';
        }
        if (invoiceNotes) {
            invoiceNotes.placeholder = 'Wajib diisi: cth Dispensasi Khusus Dokter Lenny, Keluarga Pasien, Promo Bakti Sosial, dsb...';
            invoiceNotes.focus();
        }
    } else {
        if (cashBox) cashBox.style.display = 'none';
        if (depBox) depBox.style.display = 'none';
        if (debtBox) debtBox.style.display = 'none';
        if (freeBox) freeBox.style.display = 'none';
        const activeLabel = document.getElementById('opt' + method.charAt(0).toUpperCase() + method.slice(1));
        if (activeLabel) {
            activeLabel.style.borderColor = '#0284c7';
            activeLabel.style.background = '#f0f9ff';
        }
    }

    calculateTotals();
}

function calculateDebtRemaining() {
    let subtotal = 0;
    cashierItems.forEach(it => subtotal += (it.subtotal || 0));
    let discount = parseFloat(document.getElementById('inputDiscount')?.value) || 0;
    const totalAmount = Math.max(0, subtotal - discount);

    const debtPaidInput = document.getElementById('inputDebtPaid');
    const debtPaid = parseFloat(debtPaidInput?.value) || 0;
    const remaining = Math.max(0, totalAmount - debtPaid);

    const labelRemaining = document.getElementById('labelDebtRemaining');
    if (labelRemaining) {
        labelRemaining.textContent = formatRupiah(remaining);
    }
    // sync to hidden/cash input
    const cashInp = document.getElementById('inputCashPaid');
    if (cashInp && currentPaymentMethod === 'hutang') {
        cashInp.value = debtPaid;
    }
}

function quickDebt(val) {
    const debtPaidInput = document.getElementById('inputDebtPaid');
    if (debtPaidInput) {
        debtPaidInput.value = val;
    }
    calculateDebtRemaining();
}

function calculateChange() {
    let subtotal = 0;
    cashierItems.forEach(it => subtotal += (it.subtotal || 0));
    let discount = parseFloat(document.getElementById('inputDiscount').value) || 0;
    const totalAmount = Math.max(0, subtotal - discount);

    const paidInput = document.getElementById('inputCashPaid');
    const paid = parseFloat(paidInput.value) || 0;
    const change = Math.max(0, paid - totalAmount);

    document.getElementById('labelChangeAmount').textContent = formatRupiah(change);
}

function quickCash(val) {
    let subtotal = 0;
    cashierItems.forEach(it => subtotal += (it.subtotal || 0));
    let discount = parseFloat(document.getElementById('inputDiscount').value) || 0;
    const totalAmount = Math.max(0, subtotal - discount);

    if (val === 'exact') {
        document.getElementById('inputCashPaid').value = totalAmount;
    } else {
        document.getElementById('inputCashPaid').value = val;
    }
    calculateChange();
}

function openTopupModal(patientId, patientName) {
    if (!patientId || patientId <= 0) {
        alert('Silakan pilih pasien terlebih dahulu.');
        return;
    }
    document.getElementById('modalPatientId').value = patientId;
    document.getElementById('modalPatientName').value = patientName || selectedPatientName;
    document.getElementById('modalAmount').value = '2000000';
    const redirectInput = document.getElementById('modalRedirectTo');
    if (redirectInput) {
        redirectInput.value = '<?= $rolePrefix ?>/cashier?patient_id=' + patientId;
    }
    document.getElementById('topupModal').style.display = 'flex';
}

function closeTopupModal() {
    document.getElementById('topupModal').style.display = 'none';
}

function setModalAmount(val) {
    document.getElementById('modalAmount').value = val;
}

function formatRupiah(val) {
    return 'Rp ' + Math.round(val).toLocaleString('id-ID');
}

function escapeHtml(text) {
    if (!text) return '';
    return text.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
}

let currentSelectedCategory = 'all';

function filterQuickChips() {
    const q = (document.getElementById('quickServiceFilterInput')?.value || '').toLowerCase().trim();
    const chips = document.querySelectorAll('#quickChipsContainer .quick-service-chip');

    chips.forEach(chip => {
        const name = chip.dataset.name || '';
        const cat = chip.dataset.cat || '';
        const code = chip.dataset.code || '';

        const matchQ = (q === '') || name.includes(q) || cat.toLowerCase().includes(q) || code.includes(q);
        const matchCat = (currentSelectedCategory === 'all') || (cat === currentSelectedCategory);

        if (matchQ && matchCat) {
            chip.style.display = 'inline-block';
        } else {
            chip.style.display = 'none';
        }
    });
}

function filterChipCategory(cat, btn) {
    currentSelectedCategory = cat;
    document.querySelectorAll('.category-pills button').forEach(b => {
        b.classList.remove('btn-primary');
        b.classList.add('btn-outline-secondary');
    });
    btn.classList.remove('btn-outline-secondary');
    btn.classList.add('btn-primary');
    filterQuickChips();
}

// Initial default item
<?php if (!empty($services[0])): ?>
addPresetService(<?= json_encode([
    'id' => (int) $services[0]['id'],
    'name' => $services[0]['service_name'],
    'price' => (float) $services[0]['price']
]) ?>);
<?php endif; ?>

// Auto-validate before submit
document.getElementById('cashierForm').addEventListener('submit', function(e) {
    if (!selectedPatientId || selectedPatientId <= 0) {
        e.preventDefault();
        alert('Mohon pilih Pasien yang melakukan pembayaran terlebih dahulu.');
        return;
    }
    if (cashierItems.length === 0) {
        e.preventDefault();
        alert('Mohon masukkan minimal 1 item layanan atau obat pada kasir.');
        return;
    }
    let subtotal = 0;
    cashierItems.forEach(it => subtotal += (it.subtotal || 0));
    let discount = parseFloat(document.getElementById('inputDiscount').value) || 0;
    const totalAmount = Math.max(0, subtotal - discount);

    if (currentPaymentMethod === 'deposit') {
        if (selectedPatientDeposit < totalAmount) {
            e.preventDefault();
            alert('Saldo deposit pasien tidak mencukupi (Saldo: ' + formatRupiah(selectedPatientDeposit) + ', Total: ' + formatRupiah(totalAmount) + '). Silakan lakukan Top-Up Saldo terlebih dahulu.');
            return;
        }
    } else if (currentPaymentMethod === 'cash') {
        const cashPaid = parseFloat(document.getElementById('inputCashPaid').value) || 0;
        if (cashPaid < totalAmount) {
            e.preventDefault();
            alert('Uang tunai yang dibayarkan kurang dari total tagihan.');
            return;
        }
    } else if (currentPaymentMethod === 'free') {
        const notesVal = (document.getElementById('invoiceNotes')?.value || '').trim();
        if (notesVal === '') {
            e.preventDefault();
            alert('Untuk metode pembayaran Free (Gratis), Keterangan / Alasan Gratis WAJIB diisi pada kolom Catatan Transaksi (misal: Dispensasi Dokter Lenny, Keluarga Pasien, Promo Bakti Sosial, dsb)!');
            const notesEl = document.getElementById('invoiceNotes');
            if (notesEl) {
                notesEl.focus();
                notesEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
            return;
        }
    } else if (currentPaymentMethod === 'hutang') {
        const debtPaid = parseFloat(document.getElementById('inputDebtPaid')?.value) || 0;
        document.getElementById('inputCashPaid').value = debtPaid;
    }
});
</script>

