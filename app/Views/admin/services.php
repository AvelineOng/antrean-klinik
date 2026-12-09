<div style="max-width: 1240px; margin: 0 auto; margin-bottom: 3rem;">

    <?php
        $dbCategories = array_unique(array_filter(array_map('trim', array_keys($grouped ?? []))));
        $standardCategories = [
            'Akupunktur',
            'Akupunktur Stroke & Fisio',
            'Akupunktur & Alat',
            'Fisioterapi',
            'Terapi Alat',
            'Terapi Komplementer',
            'Tanam Benang',
            'Konsultasi & Pemeriksaan',
        ];
        $modalCategories = array_values(array_unique(array_merge($dbCategories, $standardCategories)));
        sort($modalCategories, SORT_NATURAL | SORT_FLAG_CASE);
    ?>

    <!-- Flash Alerts handled by admin layout -->

    <!-- Header Banner -->
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.5rem;">
        <div>
            <h1 style="font-size: 1.6rem; font-weight: 900; color: #0f172a; margin: 0; display: flex; align-items: center; gap: 0.5rem;">
                <span>🏷️</span> Master Layanan &amp; Tarif Meja Kasir
            </h1>
            <p style="font-size: 0.9rem; color: #64748b; margin-top: 0.25rem;">
                Kelola daftar tindakan akupunktur, fisioterapi, alat terapi, dan tarif klik cepat untuk Meja Kasir &amp; E-Nota digital.
            </p>
        </div>
        <div style="display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap;">
            <a href="<?= \App\Config\App::baseUrl('/admin/invoices') ?>" class="btn btn-sm btn-secondary" style="font-weight: 600;">
                📜 Riwayat E-Nota
            </a>
            <a href="<?= \App\Config\App::baseUrl('/admin/cashier') ?>" class="btn btn-sm btn-outline-success" style="font-weight: 700;">
                🧾 Buka Meja Kasir
            </a>
            <button type="button" class="btn btn-sm btn-primary" onclick="openAddServiceModal()" style="font-weight: 700; display: inline-flex; align-items: center; gap: 0.35rem;">
                <span>➕</span> Tambah Layanan Baru
            </button>
        </div>
    </div>

    <!-- Quick Stats Cards -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; margin-bottom: 1.5rem;">
        <div class="card" style="padding: 1.25rem; border-top: 4px solid #059669;">
            <div style="font-size: 0.72rem; font-weight: 700; color: #64748b; text-transform: uppercase;">Total Master Layanan</div>
            <div style="font-size: 1.65rem; font-weight: 900; color: #059669; margin: 0.25rem 0;">
                <?= (int)$totalServices ?> Item
            </div>
            <div style="font-size: 0.78rem; color: #64748b;"><?= (int)$totalActive ?> item aktif muncul di Klik Cepat Kasir</div>
        </div>

        <div class="card" style="padding: 1.25rem; border-top: 4px solid #0284c7;">
            <div style="font-size: 0.72rem; font-weight: 700; color: #64748b; text-transform: uppercase;">Kategori Layanan</div>
            <div style="font-size: 1.65rem; font-weight: 900; color: #0284c7; margin: 0.25rem 0;">
                <?= count($grouped ?? []) ?> Kategori
            </div>
            <div style="font-size: 0.78rem; color: #64748b;">Stroke, Fisio, Alat, Komplementer</div>
        </div>

        <?php
            $prices = array_column($services ?? [], 'price');
            $minPrice = !empty($prices) ? min($prices) : 0;
            $maxPrice = !empty($prices) ? max($prices) : 0;
        ?>
        <div class="card" style="padding: 1.25rem; border-top: 4px solid #d97706;">
            <div style="font-size: 0.72rem; font-weight: 700; color: #64748b; text-transform: uppercase;">Rentang Tarif Kasir</div>
            <div style="font-size: 1.25rem; font-weight: 900; color: #d97706; margin: 0.45rem 0;">
                Rp <?= number_format($minPrice, 0, ',', '.') ?> &mdash; Rp <?= number_format($maxPrice, 0, ',', '.') ?>
            </div>
            <div style="font-size: 0.78rem; color: #64748b;">Tarif satuan terendah hingga tertinggi</div>
        </div>
    </div>

    <!-- Filter & Search Toolbar -->
    <div class="card" style="padding: 0.85rem 1.25rem; margin-bottom: 1.25rem; background: #ffffff; border: 1px solid #e2e8f0;">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
            <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap; flex: 1; max-width: 600px;">
                <input type="text" id="serviceSearchInput" class="form-control" placeholder="🔍 Cari nama layanan, kode (L/A/E/I), atau kategori..." onkeyup="filterServicesTable()" style="font-size: 0.85rem; padding: 0.45rem 0.85rem; height: 38px;">
            </div>
            <div style="display: flex; align-items: center; gap: 0.5rem;">
                <select id="categoryFilterSelect" class="form-control" onchange="filterServicesTable()" style="font-size: 0.85rem; padding: 0.45rem 0.75rem; height: 38px; width: auto; font-weight: 600;">
                    <option value="">-- Semua Kategori (<?= count($services ?? []) ?>) --</option>
                    <?php foreach ($grouped as $catName => $catItems): ?>
                        <option value="<?= htmlspecialchars($catName) ?>">
                            <?= htmlspecialchars($catName) ?> (<?= count($catItems) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <select id="statusFilterSelect" class="form-control" onchange="filterServicesTable()" style="font-size: 0.85rem; padding: 0.45rem 0.75rem; height: 38px; width: auto; font-weight: 600;">
                    <option value="">-- Semua Status --</option>
                    <option value="1">Aktif di Kasir</option>
                    <option value="0">Nonaktif</option>
                </select>
            </div>
        </div>
    </div>

    <!-- Services Table Card -->
    <div class="card" style="padding: 0; overflow: hidden; border: 1px solid #e2e8f0;">
        <div class="table-responsive">
            <table class="table" id="servicesTable" style="margin-bottom: 0;">
                <thead>
                    <tr style="background: #f8fafc; font-size: 0.82rem; text-transform: uppercase; color: #475569;">
                        <th style="width: 50px; text-align: center;">No.</th>
                        <th>Nama Layanan / Tindakan</th>
                        <th>Kategori</th>
                        <th style="text-align: center;">Terapis</th>
                        <th style="text-align: right;">Tarif / Harga Satuan</th>
                        <th style="text-align: center;">Durasi</th>
                        <th style="text-align: center;">Status Klik Cepat</th>
                        <th style="text-align: right; padding-right: 1.25rem;">Aksi</th>
                    </tr>
                </thead>
                <tbody id="servicesTableBody">
                    <?php if (empty($services)): ?>
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 2.5rem; color: #94a3b8;">
                                Belum ada data layanan di master tarif.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($services as $idx => $srv): ?>
                            <?php 
                                $isActive = (int) $srv['is_active'] === 1;
                                $categoryBadgeColors = [
                                    'Akupunktur Stroke & Fisio' => ['bg' => '#ecfdf5', 'color' => '#065f46', 'border' => '#a7f3d0'],
                                    'Akupunktur & Alat'          => ['bg' => '#eff6ff', 'color' => '#1e40af', 'border' => '#bfdbfe'],
                                    'Fisioterapi'                => ['bg' => '#f5f3ff', 'color' => '#5b21b6', 'border' => '#ddd6fe'],
                                    'Terapi Alat'                => ['bg' => '#fef3c7', 'color' => '#92400e', 'border' => '#fde68a'],
                                    'Terapi Komplementer'        => ['bg' => '#fdf2f8', 'color' => '#9d174d', 'border' => '#fbcfe8'],
                                ];
                                $catColor = $categoryBadgeColors[$srv['category']] ?? ['bg' => '#f1f5f9', 'color' => '#334155', 'border' => '#cbd5e1'];
                            ?>
                            <tr class="service-row" 
                                data-name="<?= htmlspecialchars(strtolower($srv['service_name'])) ?>"
                                data-category="<?= htmlspecialchars($srv['category'] ?? 'Umum') ?>"
                                data-code="<?= htmlspecialchars(strtolower($srv['therapist_code'] ?? '')) ?>"
                                data-status="<?= $isActive ? '1' : '0' ?>"
                                style="border-bottom: 1px solid #f1f5f9; <?= !$isActive ? 'background: #fbfbfb; opacity: 0.75;' : '' ?>">
                                
                                <td style="text-align: center; font-weight: 700; color: #64748b; font-size: 0.85rem;">
                                    <?= $srv['sort_order'] ?: ($idx + 1) ?>
                                </td>

                                <td>
                                    <div style="font-weight: 800; color: #0f172a; font-size: 0.95rem;">
                                        <?= htmlspecialchars($srv['service_name']) ?>
                                    </div>
                                    <?php if (!empty($srv['description'])): ?>
                                        <div style="font-size: 0.78rem; color: #64748b; margin-top: 2px;">
                                            <?= htmlspecialchars($srv['description']) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <span style="display: inline-block; padding: 3px 8px; border-radius: 6px; font-size: 0.75rem; font-weight: 700; background: <?= $catColor['bg'] ?>; color: <?= $catColor['color'] ?>; border: 1px solid <?= $catColor['border'] ?>;">
                                        <?= htmlspecialchars($srv['category'] ?? 'Umum') ?>
                                    </span>
                                </td>

                                <td style="text-align: center;">
                                    <?php if (!empty($srv['therapist_code'])): ?>
                                        <span style="display: inline-flex; align-items: center; justify-content: center; width: 26px; height: 26px; border-radius: 50%; background: #059669; color: white; font-weight: 900; font-size: 0.78rem;" title="Inisial Terapis: <?= htmlspecialchars($srv['therapist_code']) ?>">
                                            <?= htmlspecialchars($srv['therapist_code']) ?>
                                        </span>
                                    <?php else: ?>
                                        <span style="color: #94a3b8; font-size: 0.8rem;">-</span>
                                    <?php endif; ?>
                                </td>

                                <td style="text-align: right; font-weight: 900; font-size: 1.05rem; color: #059669; font-family: monospace;">
                                    Rp <?= number_format((float)$srv['price'], 0, ',', '.') ?>
                                </td>

                                <td style="text-align: center; font-size: 0.82rem; color: #64748b;">
                                    <?= (int) ($srv['duration_minutes'] ?? 60) ?> mnt
                                </td>

                                <td style="text-align: center;">
                                    <form method="POST" action="<?= \App\Config\App::baseUrl('/admin/services/toggle') ?>" style="margin: 0; display: inline;">
                                        <input type="hidden" name="id" value="<?= (int) $srv['id'] ?>">
                                        <?php if ($isActive): ?>
                                            <button type="submit" class="btn btn-xs btn-outline-success" style="font-size: 0.72rem; font-weight: 700; border-radius: 9999px; padding: 2px 10px;" title="Klik untuk menonaktifkan dari tombol kasir">
                                                🟢 Aktif di Kasir
                                            </button>
                                        <?php else: ?>
                                            <button type="submit" class="btn btn-xs btn-outline-secondary" style="font-size: 0.72rem; font-weight: 700; border-radius: 9999px; padding: 2px 10px; color: #94a3b8;" title="Klik untuk mengaktifkan kembali">
                                                ⚪ Nonaktif
                                            </button>
                                        <?php endif; ?>
                                    </form>
                                </td>

                                <td style="text-align: right; padding-right: 1.25rem;">
                                    <div style="display: inline-flex; gap: 0.35rem; align-items: center;">
                                        <button type="button" class="btn btn-xs btn-outline-primary" 
                                                onclick="openEditServiceModal(<?= htmlspecialchars(json_encode($srv), ENT_QUOTES, 'UTF-8') ?>)"
                                                style="padding: 3px 8px; font-weight: 700; font-size: 0.78rem;">
                                            ✏️ Edit
                                        </button>
                                        <form method="POST" action="<?= \App\Config\App::baseUrl('/admin/services/delete') ?>" style="margin: 0;" onsubmit="return confirm('Apakah Anda yakin ingin menghapus layanan &quot;<?= htmlspecialchars($srv['service_name']) ?>&quot;?');">
                                            <input type="hidden" name="id" value="<?= (int) $srv['id'] ?>">
                                            <button type="submit" class="btn btn-xs btn-outline-danger" style="padding: 3px 7px; font-weight: 700; font-size: 0.78rem;" title="Hapus Layanan">
                                                🗑️
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Tambah / Edit Layanan -->
<div id="serviceModal" class="modal-backdrop">
    <div class="modal-dialog" style="max-width: 520px;">
        <div style="background: #ffffff; border-radius: 12px; overflow: hidden; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.2);">
            
            <div style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; padding: 1.1rem 1.35rem; display: flex; justify-content: space-between; align-items: center;">
                <h3 id="modalServiceTitle" style="font-size: 1.1rem; font-weight: 900; color: #0f172a; margin: 0;">
                    ➕ Tambah Layanan Baru
                </h3>
                <button type="button" onclick="closeServiceModal()" style="border: none; background: transparent; font-size: 1.25rem; color: #64748b; cursor: pointer; padding: 0;">&times;</button>
            </div>

            <form action="<?= \App\Config\App::baseUrl('/admin/services/save') ?>" method="POST" id="formServiceModal">
                <input type="hidden" name="id" id="serviceIdInput" value="0">
                <div style="padding: 1.35rem;">
                    
                    <div class="form-group" style="margin-bottom: 1rem;">
                        <label class="form-label" style="font-weight: 700; font-size: 0.85rem; margin-bottom: 0.35rem;">Nama Layanan / Tindakan *</label>
                        <input type="text" name="service_name" id="serviceNameInput" class="form-control" placeholder="Contoh: Akp L stroke physio 1" required style="font-weight: 700;">
                        <small style="color: #64748b; font-size: 0.75rem;">Nama ini yang muncul di tombol Klik Cepat Meja Kasir dan cetakan E-Nota.</small>
                    </div>

                    <div class="grid-2" style="gap: 0.75rem; margin-bottom: 1rem;">
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label" style="font-weight: 700; font-size: 0.85rem; margin-bottom: 0.35rem;">Kategori Layanan *</label>
                            <select id="serviceCategorySelect" class="form-control" onchange="onCategorySelectChange(this)" style="font-weight: 700; cursor: pointer;">
                                <option value="">-- Pilih Kategori Layanan --</option>
                                <?php foreach ($modalCategories as $catOpt): ?>
                                    <option value="<?= htmlspecialchars($catOpt) ?>"><?= htmlspecialchars($catOpt) ?></option>
                                <?php endforeach; ?>
                                <option value="__NEW__" style="color: #0284c7; font-weight: 800;">➕ + Tambah Kategori Baru...</option>
                            </select>

                            <!-- Input khusus jika memilih '+ Tambah Kategori Baru...' -->
                            <div id="newCategoryWrapper" style="display: none; margin-top: 0.45rem;">
                                <input type="text" id="serviceNewCategoryInput" class="form-control" placeholder="Ketik nama kategori baru..." oninput="onNewCategoryInput(this)" style="border-color: #0284c7; background: #f0f9ff; font-weight: 700;">
                                <small style="color: #0369a1; font-size: 0.72rem;">Ketik kategori baru (contoh: Akupunktur Estetika). Otomatis tersimpan ke pilihan.</small>
                            </div>

                            <input type="hidden" name="category" id="serviceCategoryInput" required>
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label" style="font-weight: 700; font-size: 0.85rem; margin-bottom: 0.35rem;">Inisial Terapis (Opsional)</label>
                            <input type="text" name="therapist_code" id="serviceCodeInput" class="form-control" placeholder="L / A / E / I" maxlength="10" style="text-transform: uppercase;">
                            <small style="color: #64748b; font-size: 0.72rem;">Misal: L (dr. Lenny), A, E, I</small>
                        </div>
                    </div>

                    <div class="grid-2" style="gap: 0.75rem; margin-bottom: 1rem;">
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label" style="font-weight: 700; font-size: 0.85rem; margin-bottom: 0.35rem;">Tarif Satuan (Rp) *</label>
                            <input type="number" name="price" id="servicePriceInput" class="form-control" placeholder="270000" min="0" step="500" required style="font-weight: 800; font-size: 1.05rem; color: #059669;">
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label" style="font-weight: 700; font-size: 0.85rem; margin-bottom: 0.35rem;">Estimasi Durasi (Menit)</label>
                            <input type="number" name="duration_minutes" id="serviceDurationInput" class="form-control" value="60" min="5" step="5">
                        </div>
                    </div>

                    <div class="grid-2" style="gap: 0.75rem; margin-bottom: 1rem;">
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label" style="font-weight: 700; font-size: 0.85rem; margin-bottom: 0.35rem;">Urutan Tampilan</label>
                            <input type="number" name="sort_order" id="serviceSortOrderInput" class="form-control" value="1" min="0" step="1">
                            <small style="color: #64748b; font-size: 0.72rem;">Nomor urut tombol di meja kasir.</small>
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label" style="font-weight: 700; font-size: 0.85rem; margin-bottom: 0.35rem;">Status di Meja Kasir</label>
                            <select name="is_active" id="serviceIsActiveInput" class="form-control" style="font-weight: 700;">
                                <option value="1">🟢 Aktif (Tampil di Tombol)</option>
                                <option value="0">⚪ Nonaktif (Sembunyikan)</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group" style="margin-bottom: 0;">
                        <label class="form-label" style="font-weight: 700; font-size: 0.85rem; margin-bottom: 0.35rem;">Deskripsi / Keterangan Tindakan (Opsional)</label>
                        <textarea name="description" id="serviceDescriptionInput" class="form-control" rows="2" placeholder="Catatan singkat indikasi atau penjelasan tindakan..."></textarea>
                    </div>

                </div>
                
                <div style="background: #f8fafc; border-top: 1px solid #e2e8f0; padding: 0.85rem 1.35rem; display: flex; justify-content: flex-end; gap: 0.5rem;">
                    <button type="button" class="btn btn-sm btn-secondary" onclick="closeServiceModal()">Batal</button>
                    <button type="submit" class="btn btn-sm btn-primary" style="font-weight: 700; padding: 0.45rem 1.25rem;">
                        💾 Simpan Layanan
                    </button>
                </div>
            </form>

        </div>
    </div>
</div>

<script>
function onCategorySelectChange(sel) {
    const val = sel.value;
    const newWrap = document.getElementById('newCategoryWrapper');
    const newInp = document.getElementById('serviceNewCategoryInput');
    const hiddenCat = document.getElementById('serviceCategoryInput');

    if (val === '__NEW__') {
        newWrap.style.display = 'block';
        newInp.required = true;
        hiddenCat.value = newInp.value.trim();
        setTimeout(() => newInp.focus(), 100);
    } else {
        newWrap.style.display = 'none';
        newInp.required = false;
        hiddenCat.value = val;
    }
}

function onNewCategoryInput(inp) {
    document.getElementById('serviceCategoryInput').value = inp.value.trim();
}

function openAddServiceModal() {
    document.getElementById('modalServiceTitle').innerText = '➕ Tambah Layanan Baru';
    document.getElementById('serviceIdInput').value = '0';
    document.getElementById('serviceNameInput').value = '';

    // Reset Category Dropdown
    const catSel = document.getElementById('serviceCategorySelect');
    catSel.value = '';
    document.getElementById('newCategoryWrapper').style.display = 'none';
    document.getElementById('serviceNewCategoryInput').value = '';
    document.getElementById('serviceNewCategoryInput').required = false;
    document.getElementById('serviceCategoryInput').value = '';

    document.getElementById('serviceCodeInput').value = '';
    document.getElementById('servicePriceInput').value = '';
    document.getElementById('serviceDurationInput').value = '60';
    document.getElementById('serviceSortOrderInput').value = '<?= count($services ?? []) + 1 ?>';
    document.getElementById('serviceIsActiveInput').value = '1';
    document.getElementById('serviceDescriptionInput').value = '';

    document.getElementById('serviceModal').classList.add('active');
    setTimeout(() => document.getElementById('serviceNameInput').focus(), 150);
}

function openEditServiceModal(srv) {
    document.getElementById('modalServiceTitle').innerText = '✏️ Edit Layanan: ' + srv.service_name;
    document.getElementById('serviceIdInput').value = srv.id;
    document.getElementById('serviceNameInput').value = srv.service_name;

    const catSel = document.getElementById('serviceCategorySelect');
    const targetCat = (srv.category || 'Umum').trim();
    document.getElementById('newCategoryWrapper').style.display = 'none';
    document.getElementById('serviceNewCategoryInput').value = '';
    document.getElementById('serviceNewCategoryInput').required = false;
    document.getElementById('serviceCategoryInput').value = targetCat;

    // Check if category exists in select
    let found = false;
    for (let i = 0; i < catSel.options.length; i++) {
        if (catSel.options[i].value.toLowerCase() === targetCat.toLowerCase()) {
            catSel.selectedIndex = i;
            found = true;
            break;
        }
    }
    if (!found && targetCat !== '') {
        const opt = new Option(targetCat, targetCat, true, true);
        catSel.add(opt, catSel.options.length - 1); // add before __NEW__
        catSel.value = targetCat;
    }

    document.getElementById('serviceCodeInput').value = srv.therapist_code || '';
    document.getElementById('servicePriceInput').value = parseFloat(srv.price) || 0;
    document.getElementById('serviceDurationInput').value = srv.duration_minutes || 60;
    document.getElementById('serviceSortOrderInput').value = srv.sort_order || 0;
    document.getElementById('serviceIsActiveInput').value = (srv.is_active == 1) ? '1' : '0';
    document.getElementById('serviceDescriptionInput').value = srv.description || '';

    document.getElementById('serviceModal').classList.add('active');
    setTimeout(() => document.getElementById('servicePriceInput').focus(), 150);
}

document.getElementById('formServiceModal').addEventListener('submit', function(e) {
    const sel = document.getElementById('serviceCategorySelect');
    const hiddenCat = document.getElementById('serviceCategoryInput');
    const newInp = document.getElementById('serviceNewCategoryInput');

    if (sel.value === '__NEW__') {
        hiddenCat.value = newInp.value.trim();
    } else {
        hiddenCat.value = sel.value.trim();
    }

    if (!hiddenCat.value) {
        e.preventDefault();
        alert('Silakan pilih atau ketik Kategori Layanan terlebih dahulu.');
        sel.focus();
    }
});

function closeServiceModal() {
    document.getElementById('serviceModal').classList.remove('active');
}

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeServiceModal();
});

function filterServicesTable() {
    const q = document.getElementById('serviceSearchInput').value.toLowerCase().trim();
    const cat = document.getElementById('categoryFilterSelect').value;
    const stat = document.getElementById('statusFilterSelect').value;
    const rows = document.querySelectorAll('#servicesTableBody .service-row');

    rows.forEach(r => {
        const name = r.dataset.name || '';
        const category = r.dataset.category || '';
        const code = r.dataset.code || '';
        const status = r.dataset.status || '';

        const matchQ = (q === '') || name.includes(q) || category.toLowerCase().includes(q) || code.includes(q);
        const matchCat = (cat === '') || (category === cat);
        const matchStat = (stat === '') || (status === stat);

        if (matchQ && matchCat && matchStat) {
            r.style.display = '';
        } else {
            r.style.display = 'none';
        }
    });
}
</script>
