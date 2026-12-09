<!-- Pop-up Modal: Detail Kontrol Fisioterapi Pasien -->
<div class="modal-backdrop" id="physioDetailModal" style="display: none; z-index: 1050;" onclick="if(event.target===this) closePhysioDetailModal();">
    <div class="modal-dialog" style="max-width: 680px; width: 95%; background: white; border-radius: 16px; overflow: hidden; box-shadow: 0 25px 50px -12px rgba(15, 23, 42, 0.35); max-height: 92vh; display: flex; flex-direction: column;">
        
        <!-- Header Modal -->
        <div style="background: linear-gradient(135deg, #0284c7, #0369a1); color: white; padding: 1.15rem 1.5rem; display: flex; align-items: center; justify-content: space-between; flex-shrink: 0;">
            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <div style="width: 2.5rem; height: 2.5rem; border-radius: 10px; background: rgba(255,255,255,0.2); display: flex; align-items: center; justify-content: center; font-size: 1.35rem;">
                    🦴
                </div>
                <div>
                    <h3 id="pdm_title" style="font-size: 1.15rem; font-weight: 800; color: #ffffff; margin: 0; line-height: 1.2;">
                        Detail Kontrol Fisioterapi Pasien
                    </h3>
                    <div id="pdm_subtitle" style="font-size: 0.82rem; color: #e0f2fe; margin-top: 0.2rem;">
                        Koordinasi Tim Medis &amp; Pemantauan Klinis
                    </div>
                </div>
            </div>
            <button type="button" onclick="closePhysioDetailModal()" style="background: rgba(255,255,255,0.18); border: none; color: white; width: 2.1rem; height: 2.1rem; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.15rem; cursor: pointer; transition: background 0.15s;" onmouseover="this.style.background='rgba(255,255,255,0.32)'" onmouseout="this.style.background='rgba(255,255,255,0.18)'" title="Tutup Pop-up">
                ✕
            </button>
        </div>

        <!-- Body Modal (Scrollable) -->
        <div style="padding: 1.35rem 1.5rem; overflow-y: auto; flex: 1; display: flex; flex-direction: column; gap: 1rem;">
            
            <!-- Banner Terapis & Progres -->
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 1rem 1.15rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.85rem;">
                <div style="display: flex; align-items: center; gap: 0.75rem;">
                    <div style="width: 2.5rem; height: 2.5rem; border-radius: 50%; background: #dbeafe; color: #1d4ed8; display: flex; align-items: center; justify-content: center; font-size: 1.25rem; font-weight: bold;">
                        👨‍⚕️
                    </div>
                    <div>
                        <div style="font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.05em; font-weight: 800; color: #64748b;">
                            Fisioterapis Pelaksana Sesi
                        </div>
                        <div id="pdm_physio_name" style="font-size: 1rem; font-weight: 800; color: #0f172a; margin-top: 0.1rem;">
                            Bima Pratama, S.Ft
                        </div>
                    </div>
                </div>
                <div style="text-align: right;">
                    <div style="font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.05em; font-weight: 800; color: #64748b;">
                        Status Perkembangan
                    </div>
                    <div style="margin-top: 0.25rem;">
                        <span id="pdm_status_badge" class="badge badge-available" style="font-size: 0.82rem; padding: 0.35rem 0.75rem;">
                            Ada Progres Positif
                        </span>
                    </div>
                </div>
            </div>

            <!-- Evaluasi Skala Nyeri VAS -->
            <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 1rem 1.15rem; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
                <div style="font-size: 0.76rem; font-weight: 800; color: #475569; text-transform: uppercase; letter-spacing: 0.04em; margin-bottom: 0.75rem; display: flex; align-items: center; gap: 0.4rem;">
                    <span>📊</span> Evaluasi Skala Nyeri Pasien (VAS / Visual Analogue Scale 0 - 10)
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.85rem;">
                    <div style="background: #fef2f2; border: 1px solid #fecaca; border-radius: 10px; padding: 0.85rem; text-align: center;">
                        <div style="font-size: 0.74rem; font-weight: 700; color: #991b1b; text-transform: uppercase;">
                            Sebelum Sesi Fisioterapi
                        </div>
                        <div id="pdm_vas_before" style="font-size: 1.65rem; font-weight: 900; color: #dc2626; margin-top: 0.25rem; line-height: 1;">
                            -
                        </div>
                        <div style="font-size: 0.72rem; color: #b91c1c; margin-top: 0.25rem;">Skor VAS Pra-Tindakan</div>
                    </div>
                    <div style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 10px; padding: 0.85rem; text-align: center;">
                        <div style="font-size: 0.74rem; font-weight: 700; color: #166534; text-transform: uppercase;">
                            Pasca Sesi Fisioterapi
                        </div>
                        <div id="pdm_vas_after" style="font-size: 1.65rem; font-weight: 900; color: #16a34a; margin-top: 0.25rem; line-height: 1;">
                            -
                        </div>
                        <div style="font-size: 0.72rem; color: #15803d; margin-top: 0.25rem;">Skor VAS Pasca-Tindakan</div>
                    </div>
                </div>
                <div id="pdm_vas_diff" style="margin-top: 0.75rem; padding: 0.5rem 0.75rem; background: #f8fafc; border-radius: 8px; font-size: 0.82rem; text-align: center; color: #334155; font-weight: 600;"></div>
            </div>

            <!-- Tindakan & Modalitas Terapi -->
            <div>
                <div style="font-size: 0.76rem; font-weight: 800; color: #475569; text-transform: uppercase; letter-spacing: 0.04em; margin-bottom: 0.4rem; display: flex; align-items: center; gap: 0.4rem;">
                    <span>⚡</span> Modalitas &amp; Intervensi Fisioterapi yang Dilakukan
                </div>
                <div id="pdm_therapy_given" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 0.85rem 1rem; font-size: 0.9rem; color: #0f172a; white-space: pre-wrap; line-height: 1.55;">
                    -
                </div>
            </div>

            <!-- ROM & MMT -->
            <div id="pdm_rom_container">
                <div style="font-size: 0.76rem; font-weight: 800; color: #475569; text-transform: uppercase; letter-spacing: 0.04em; margin-bottom: 0.4rem; display: flex; align-items: center; gap: 0.4rem;">
                    <span>📐</span> Evaluasi Lingkup Gerak Sendi (ROM) &amp; Kekuatan Otot (MMT)
                </div>
                <div id="pdm_rom_notes" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 0.85rem 1rem; font-size: 0.9rem; color: #0f172a; white-space: pre-wrap; line-height: 1.55;">
                    -
                </div>
            </div>

            <!-- Catatan Kontrol Perkembangan -->
            <div>
                <div style="font-size: 0.76rem; font-weight: 800; color: #475569; text-transform: uppercase; letter-spacing: 0.04em; margin-bottom: 0.4rem; display: flex; align-items: center; gap: 0.4rem;">
                    <span>📝</span> Catatan Kontrol Perkembangan Pasien Setelah Fisioterapi
                </div>
                <div id="pdm_progress_notes" style="background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 10px; padding: 0.85rem 1rem; font-size: 0.9rem; color: #1e3a8a; white-space: pre-wrap; line-height: 1.55;">
                    -
                </div>
            </div>

            <!-- Program Latihan Mandiri di Rumah -->
            <div id="pdm_exercise_container">
                <div style="font-size: 0.76rem; font-weight: 800; color: #475569; text-transform: uppercase; letter-spacing: 0.04em; margin-bottom: 0.4rem; display: flex; align-items: center; gap: 0.4rem;">
                    <span>🏠</span> Program Latihan Mandiri di Rumah (Home Exercise Program)
                </div>
                <div id="pdm_home_exercise" style="background: #fefce8; border: 1px solid #fef08a; border-radius: 10px; padding: 0.85rem 1rem; font-size: 0.9rem; color: #854d0e; white-space: pre-wrap; line-height: 1.55;">
                    -
                </div>
            </div>

            <!-- Rencana Kontrol & Tautan Akupunktur -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.85rem;">
                <div id="pdm_next_control_box" style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 10px; padding: 0.85rem 1rem;">
                    <div style="font-size: 0.72rem; color: #166534; font-weight: 800; text-transform: uppercase; letter-spacing: 0.04em;">
                        🎯 Rencana Kontrol Fisioterapi Berikutnya
                    </div>
                    <div id="pdm_next_control" style="font-size: 0.95rem; font-weight: 800; color: #15803d; margin-top: 0.25rem;">
                        -
                    </div>
                </div>
                <div id="pdm_linked_acup_box" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 0.85rem 1rem;">
                    <div style="font-size: 0.72rem; color: #64748b; font-weight: 800; text-transform: uppercase; letter-spacing: 0.04em;">
                        📍 Tautan Rekam Medik Akupunktur
                    </div>
                    <div id="pdm_linked_acup" style="font-size: 0.9rem; font-weight: 700; color: #0284c7; margin-top: 0.25rem;">
                        -
                    </div>
                </div>
            </div>

        </div>

        <!-- Footer Modal -->
        <div style="padding: 1rem 1.5rem; background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; justify-content: flex-end; gap: 0.75rem; flex-shrink: 0;">
            <button type="button" class="btn btn-secondary" onclick="closePhysioDetailModal()" style="font-weight: 700; padding: 0.5rem 1.25rem;">
                Tutup Pop-up
            </button>
        </div>

    </div>
</div>

<script>
window.physioProgressLabels = window.physioProgressLabels || {
    'membaik_signifikan': 'Membaik Signifikan',
    'ada_progres': 'Ada Progres Positif',
    'stabil': 'Kondisi Stabil',
    'perlu_evaluasi': 'Perlu Evaluasi Ulang Dokter'
};

function openPhysioDetailModal(pr) {
    if (!pr) return;
    const modal = document.getElementById('physioDetailModal');
    if (!modal) return;

    // Title & Subtitle
    const sessionNum = pr.session_number || '1';
    document.getElementById('pdm_title').textContent = 'Detail Kontrol Fisioterapi Pasien (Sesi #' + sessionNum + ')';

    let dateFormatted = pr.session_date || '-';
    if (pr.session_date) {
        try {
            const parts = pr.session_date.split('-');
            if (parts.length === 3) {
                const d = new Date(parts[0], parts[1] - 1, parts[2]);
                dateFormatted = d.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
            }
        } catch(e) {}
    }
    document.getElementById('pdm_subtitle').textContent = 'Tanggal Sesi: ' + dateFormatted + ' • Sesi Fisioterapi Ke-' + sessionNum;
    document.getElementById('pdm_physio_name').textContent = pr.physio_name || 'Bima Pratama, S.Ft';

    // Status Badge
    const stKey = pr.progress_status || 'ada_progres';
    const stLabel = window.physioProgressLabels[stKey] || stKey;
    const badgeEl = document.getElementById('pdm_status_badge');
    badgeEl.textContent = stLabel;
    badgeEl.className = 'badge ' + (stKey === 'membaik_signifikan' ? 'badge-available' : (stKey === 'perlu_evaluasi' ? 'badge-booked' : 'badge-online'));

    // VAS Scores
    const vBefore = (pr.pain_score_before !== null && pr.pain_score_before !== undefined && pr.pain_score_before !== '') ? Number(pr.pain_score_before) : null;
    const vAfter = (pr.pain_score_after !== null && pr.pain_score_after !== undefined && pr.pain_score_after !== '') ? Number(pr.pain_score_after) : null;

    document.getElementById('pdm_vas_before').textContent = (vBefore !== null ? vBefore + ' / 10' : '-');
    document.getElementById('pdm_vas_after').textContent = (vAfter !== null ? vAfter + ' / 10' : '-');

    const diffEl = document.getElementById('pdm_vas_diff');
    if (vBefore !== null && vAfter !== null) {
        const diff = vBefore - vAfter;
        if (diff > 0) {
            diffEl.innerHTML = '✨ <strong>Perkembangan Positif:</strong> Nyeri berhasil berkurang <span style="color: #16a34a; font-weight: 800;">' + diff + ' poin</span> setelah sesi fisioterapi ini (' + vBefore + ' &rarr; ' + vAfter + ').';
        } else if (diff === 0) {
            diffEl.innerHTML = '⚖️ <strong>Tingkat Nyeri Stabil:</strong> Skor nyeri sebelum dan pasca sesi tetap di angka <strong>' + vAfter + ' / 10</strong>.';
        } else {
            diffEl.innerHTML = '⚠️ <strong>Catatan Klinis:</strong> Nyeri terpantau meningkat ' + Math.abs(diff) + ' poin (' + vBefore + ' &rarr; ' + vAfter + '). Dianjurkan koordinasi dengan dokter.';
        }
        diffEl.style.display = 'block';
    } else {
        diffEl.style.display = 'none';
    }

    // Modalitas
    document.getElementById('pdm_therapy_given').textContent = pr.therapy_given || 'Tidak ada catatan modalitas.';

    // ROM & MMT
    const romContainer = document.getElementById('pdm_rom_container');
    const romEl = document.getElementById('pdm_rom_notes');
    if (pr.rom_mmt_notes && pr.rom_mmt_notes.trim()) {
        romContainer.style.display = 'block';
        romEl.textContent = pr.rom_mmt_notes;
    } else {
        romContainer.style.display = 'none';
    }

    // Progress Notes
    document.getElementById('pdm_progress_notes').textContent = pr.progress_notes || 'Tidak ada catatan perkembangan spesifik.';

    // Home Exercise
    const exContainer = document.getElementById('pdm_exercise_container');
    const exEl = document.getElementById('pdm_home_exercise');
    if (pr.home_exercise_program && pr.home_exercise_program.trim()) {
        exContainer.style.display = 'block';
        exEl.textContent = pr.home_exercise_program;
    } else {
        exContainer.style.display = 'none';
    }

    // Next Control Date
    const ncEl = document.getElementById('pdm_next_control');
    if (pr.next_control_date) {
        let ncStr = pr.next_control_date;
        try {
            const parts = ncStr.split('-');
            if (parts.length === 3) {
                const d = new Date(parts[0], parts[1] - 1, parts[2]);
                ncStr = d.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
            }
        } catch(e) {}
        ncEl.textContent = ncStr;
    } else {
        ncEl.textContent = 'Belum Dijadwalkan';
    }

    // Linked Acup
    const laEl = document.getElementById('pdm_linked_acup');
    if (pr.linked_acup_date || pr.linked_acup_points) {
        let laText = (pr.linked_acup_date ? 'Sesi ' + pr.linked_acup_date : '') + (pr.linked_acup_points ? ' • Titik: ' + pr.linked_acup_points : '');
        laEl.textContent = laText;
    } else {
        laEl.textContent = 'Tanpa Tautan Sesi Akupunktur';
    }

    // Show Modal
    modal.classList.add('active');
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function closePhysioDetailModal() {
    const modal = document.getElementById('physioDetailModal');
    if (modal) {
        modal.classList.remove('active');
        modal.style.display = 'none';
    }
    document.body.style.overflow = '';
}

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closePhysioDetailModal();
    }
});
</script>
