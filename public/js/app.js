/**
 * Clinic Queue Management & Audio Voice Caller Client JS
 */
document.addEventListener('DOMContentLoaded', () => {

    // Helper to resolve app URL with subdirectory support (e.g. cPanel subdirectory hosting or root domain)
    function getAppUrl(path) {
        let base = '';
        if (typeof window.APP_BASE_URL === 'string') {
            base = window.APP_BASE_URL.trim().replace(/\/+$/, '');
        } else {
            // Auto-detect from loaded script tags only if APP_BASE_URL is not provided
            const scripts = document.querySelectorAll('script[src*="app.js"]');
            for (const s of scripts) {
                const src = s.getAttribute('src') || '';
                const idx = src.indexOf('/js/app.js');
                if (idx !== -1) {
                    base = src.substring(0, idx).replace(/\/+$/, '');
                    break;
                }
            }
        }
        const cleanPath = '/' + (path || '').replace(/^\/+/, '');
        return base + cleanPath;
    }
    window.getAppUrl = getAppUrl;

    // -------------------------------------------------------------
    // 0. Universal Responsive Sidebar & Navigation Toggle (Desktop, Laptop, Tablet, Mobile)
    // -------------------------------------------------------------
    const sidebarToggleBtn = document.getElementById('sidebarToggleBtn') || document.getElementById('mobileNavToggle');
    const mainNavLinks = document.getElementById('mainNavLinks');
    const appSidebar = document.getElementById('appSidebar');
    const appShell = document.querySelector('.app-shell');
    const sidebarBackdrop = document.getElementById('sidebarBackdrop');
    const sidebarCloseBtn = document.getElementById('sidebarCloseBtn');

    if (appSidebar && appShell) {
        const STORAGE_KEY = 'sidebar_collapsed_desktop';

        // Restore initial desktop collapsed state
        const restoreDesktopState = () => {
            if (window.innerWidth > 992) {
                const isCollapsed = localStorage.getItem(STORAGE_KEY) === '1';
                appShell.classList.toggle('sidebar-collapsed', isCollapsed);
                document.documentElement.classList.remove('sidebar-initially-collapsed');
            } else {
                appShell.classList.remove('sidebar-collapsed');
            }
        };

        restoreDesktopState();

        const toggleSidebar = () => {
            if (window.innerWidth > 992) {
                // Desktop / Laptop mode: toggle collapse width
                const willCollapse = !appShell.classList.contains('sidebar-collapsed');
                appShell.classList.toggle('sidebar-collapsed', willCollapse);
                try {
                    localStorage.setItem(STORAGE_KEY, willCollapse ? '1' : '0');
                } catch (e) {}
            } else {
                // Tablet / Mobile mode: toggle drawer open/close
                const willOpen = !appSidebar.classList.contains('open');
                setMobileSidebarOpen(willOpen);
            }
        };

        const setMobileSidebarOpen = (open) => {
            appSidebar.classList.toggle('open', open);
            if (sidebarBackdrop) sidebarBackdrop.classList.toggle('open', open);
            if (sidebarToggleBtn) {
                sidebarToggleBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
            }
            document.body.style.overflow = open ? 'hidden' : '';
        };

        if (sidebarToggleBtn && !sidebarToggleBtn.hasAttribute('onclick')) {
            sidebarToggleBtn.addEventListener('click', (e) => {
                e.preventDefault();
                toggleSidebar();
            });
        }

        if (sidebarCloseBtn && !sidebarCloseBtn.hasAttribute('onclick')) {
            sidebarCloseBtn.addEventListener('click', (e) => {
                e.preventDefault();
                if (window.innerWidth > 992) {
                    appShell.classList.add('sidebar-collapsed');
                    try {
                        localStorage.setItem(STORAGE_KEY, '1');
                    } catch (err) {}
                } else {
                    setMobileSidebarOpen(false);
                }
            });
        }

        if (sidebarBackdrop && !sidebarBackdrop.hasAttribute('onclick')) {
            sidebarBackdrop.addEventListener('click', () => setMobileSidebarOpen(false));
        }

        appSidebar.querySelectorAll('a.nav-link').forEach((link) => {
            link.addEventListener('click', () => {
                if (window.innerWidth <= 992) setMobileSidebarOpen(false);
            });
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && appSidebar.classList.contains('open')) {
                setMobileSidebarOpen(false);
            }
        });

        window.addEventListener('resize', () => {
            if (window.innerWidth > 992) {
                setMobileSidebarOpen(false);
                restoreDesktopState();
            } else {
                appShell.classList.remove('sidebar-collapsed');
            }
        });
    } else if (sidebarToggleBtn && mainNavLinks) {
        sidebarToggleBtn.addEventListener('click', () => {
            const isOpen = mainNavLinks.classList.toggle('open');
            sidebarToggleBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
    }

    // -------------------------------------------------------------
    // 1. Audio Chime & Speech Synthesis Engine
    // -------------------------------------------------------------
    let cachedVoices = [];
    if ('speechSynthesis' in window) {
        cachedVoices = window.speechSynthesis.getVoices();
        window.speechSynthesis.onvoiceschanged = () => {
            cachedVoices = window.speechSynthesis.getVoices();
        };
    }

    function playBellChime(callback) {
        try {
            const AudioCtx = window.AudioContext || window.webkitAudioContext;
            if (!AudioCtx) {
                if (callback) callback();
                return;
            }
            const ctx = new AudioCtx();
            if (ctx.state === 'suspended') {
                ctx.resume();
            }

            // Two-tone medical chime (D5 -> A5)
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = 'sine';
            osc.frequency.setValueAtTime(587.33, ctx.currentTime); // D5
            osc.frequency.exponentialRampToValueAtTime(880, ctx.currentTime + 0.18); // A5

            gain.gain.setValueAtTime(0.3, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.9);

            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start();
            osc.stop(ctx.currentTime + 0.9);

            setTimeout(() => {
                if (callback) callback();
            }, 750);
        } catch (e) {
            console.warn("Audio Context playback error:", e);
            if (callback) callback();
        }
    }

    function announcePatientVoice(queueNum, patientName) {
        playBellChime(() => {
            if (!('speechSynthesis' in window)) {
                alert(`Panggilan Antrean: ${queueNum} - ${patientName}`);
                return;
            }

            window.speechSynthesis.cancel(); // Stop previous utterance

            const text = `Nomor antrean, ${queueNum}. Pasien ${patientName}. Silakan masuk untuk tindakan terapi.`;
            const utterance = new SpeechSynthesisUtterance(text);
            utterance.lang = 'id-ID';
            utterance.rate = 0.9;
            utterance.pitch = 1.0;

            // Find Indonesian voice if possible
            const voices = cachedVoices.length ? cachedVoices : window.speechSynthesis.getVoices();
            const idVoice = voices.find(v => v.lang.startsWith('id') || v.lang.includes('ID') || v.name.toLowerCase().includes('indonesia'));
            if (idVoice) {
                utterance.voice = idVoice;
            }

            window.speechSynthesis.speak(utterance);
        });
    }

    // -------------------------------------------------------------
    // 2. Button "📢 Panggil" Event Listener
    // -------------------------------------------------------------
    document.querySelectorAll('.btn-voice-call').forEach(btn => {
        btn.addEventListener('click', async (e) => {
            e.preventDefault();
            const queue = btn.getAttribute('data-queue') || 'A-01';
            const patient = btn.getAttribute('data-patient') || 'Pasien';
            const apptId = btn.getAttribute('data-id');

            // Visual feedback on button
            const origHtml = btn.innerHTML;
            btn.innerHTML = '🔊 Memanggil...';
            btn.classList.add('btn-primary');
            btn.classList.remove('btn-secondary');

            // 1. Play Voice Callout directly on this device
            announcePatientVoice(queue, patient);

            // 2. Update status in Database to 'called' via AJAX if apptId is provided
            if (apptId) {
                try {
                    const formData = new URLSearchParams();
                    formData.append('appointment_id', apptId);
                    formData.append('status', 'called');
                    formData.append('notify_wa', '1');
                    formData.append('ajax', '1');

                    const res = await fetch(getAppUrl('/receptionist/update-status'), {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: formData
                    });
                    const resData = await res.json();
                    console.log('Antrean updated to called:', resData);

                    // Update badge on row if present
                    const row = btn.closest('tr');
                    if (row) {
                        const badge = row.querySelector('.badge');
                        if (badge) {
                            badge.textContent = 'CALLED';
                            badge.className = 'badge badge-walkin';
                        }
                    }
                } catch (err) {
                    console.warn('Status update sync error:', err);
                }
            }

            setTimeout(() => {
                btn.innerHTML = origHtml;
                btn.classList.remove('btn-primary');
                btn.classList.add('btn-secondary');
            }, 3000);
        });
    });

    // -------------------------------------------------------------
    // 3. Status Management Modal ("Kelola / Ubah Status")
    // -------------------------------------------------------------
    const statusModal = document.getElementById('statusModal');
    if (statusModal) {
        document.querySelectorAll('.btn-update-status').forEach(btn => {
            btn.addEventListener('click', () => {
                try {
                    const data = JSON.parse(btn.getAttribute('data-booking'));
                    const idInput = document.getElementById('modal_booking_id');
                    const nameEl = document.getElementById('modal_patient_name');
                    const codeEl = document.getElementById('modal_booking_code');
                    const slotEl = document.getElementById('modal_slot_time');
                    const selectEl = document.getElementById('modal_status_select');
                    const roomEl = document.getElementById('modal_room_id');

                    if (idInput) idInput.value = data.id || '';
                    if (nameEl) nameEl.textContent = data.patient_name || '-';
                    if (codeEl) codeEl.textContent = (data.queue_number || '') + ' (' + (data.booking_code || '') + ')';
                    if (slotEl) slotEl.textContent = data.slot_time || '-';
                    if (selectEl) selectEl.value = data.status || 'waiting';

                    if (roomEl) {
                        const occupied = data.occupied_in_slot || {};
                        Array.from(roomEl.options).forEach(opt => {
                            const optVal = parseInt(opt.value, 10);
                            const occ = occupied[optVal];
                            const padNum = optVal < 10 ? '0' + optVal : optVal;
                            if (occ && parseInt(occ.id, 10) !== parseInt(data.id, 10)) {
                                opt.disabled = true;
                                opt.textContent = `🛏️ Bed ${padNum} (⚠️ Terisi: ${occ.queue} - ${occ.name})`;
                            } else {
                                opt.disabled = false;
                                opt.textContent = `🛏️ Bed ${padNum} (Tersedia)`;
                            }
                        });
                        if (data.room_id) {
                            roomEl.value = data.room_id;
                        }
                    }

                    // Selalu nonaktifkan checklist notifikasi WhatsApp sebagai default
                    const notifyCheck = document.getElementById('notify_wa_check');
                    if (notifyCheck) {
                        notifyCheck.checked = false;
                    }

                    statusModal.classList.add('active');
                    statusModal.style.display = 'flex';
                } catch (err) {
                    console.error("Error opening status modal:", err);
                }
            });
        });

        document.querySelectorAll('.modal-close').forEach(closeBtn => {
            closeBtn.addEventListener('click', () => {
                statusModal.classList.remove('active');
                statusModal.style.display = 'none';
            });
        });

        statusModal.addEventListener('click', (e) => {
            if (e.target === statusModal) {
                statusModal.classList.remove('active');
                statusModal.style.display = 'none';
            }
        });
    }

    // -------------------------------------------------------------
    // 4. WhatsApp Chatbot Simulator Widget
    // -------------------------------------------------------------
    const toggleBtn = document.getElementById('waSimulatorToggle');
    const closeBtn = document.getElementById('waSimulatorClose');
    const resetBtn = document.getElementById('waSimulatorReset');
    const chatWindow = document.getElementById('waSimulatorWindow');
    const chatBody = document.getElementById('waSimulatorBody');
    const input = document.getElementById('waSimulatorInput');
    const sendBtn = document.getElementById('waSimulatorSend');
    const simModeLabel = document.getElementById('waSimModeLabel');
    const simSetNewPatientBtn = document.getElementById('waSimSetNewPatient');
    const simSetMemberBtn = document.getElementById('waSimSetMember');

    const MEMBER_DEMO_PHONE = '6287790834141'; // Cyntia Angeline
    const MEMBER_DEMO_NAME = 'Cyntia Angeline';

    function isMemberMode() {
        return sessionStorage.getItem('clinic_sim_mode') === 'member';
    }

    function getSimulatorPhone(forceNew = false) {
        if (isMemberMode()) {
            return MEMBER_DEMO_PHONE;
        }
        let p = sessionStorage.getItem('clinic_sim_phone');
        if (!p || forceNew || p === MEMBER_DEMO_PHONE) {
            // Generate clean unregistered phone (e.g. 62899xxxxxxx)
            p = '62899' + Math.floor(1000000 + Math.random() * 9000000);
            sessionStorage.setItem('clinic_sim_phone', p);
        }
        return p;
    }

    function getSimulatorProfileName() {
        if (isMemberMode()) {
            return MEMBER_DEMO_NAME;
        }
        return sessionStorage.getItem('clinic_sim_profile_name') || '';
    }

    function updateSimModeUi() {
        if (!simModeLabel) return;
        simModeLabel.innerHTML = `💬 <strong>Simulasi Chatbot WhatsApp Online</strong>`;
    }

    function resetSimulatorChat(welcomeSubtitle = 'Sesi baru telah aktif. Silakan pilih tombol di atas atau ketik angka <strong>1 - 6</strong>:') {
        if (chatBody) {
            const now = new Date();
            const timeStr = String(now.getHours()).padStart(2, '0') + ':' + String(now.getMinutes()).padStart(2, '0');
            chatBody.innerHTML = `
                <div class="wa-bubble wa-bubble-bot">
                    <div>Selamat datang di <strong>Klinik Akupunktur Medik!</strong></div>
                    <div style="margin-top: 0.35rem;">${welcomeSubtitle}</div>
                    <div style="margin-top: 0.35rem; font-size: 0.8rem; line-height: 1.55;">
                        1️⃣ Daftar antrean<br>
                        2️⃣ Cek jadwal tersedia<br>
                        3️⃣ Cek status antrean<br>
                        4️⃣ Pembatalan jadwal<br>
                        5️⃣ Informasi layanan<br>
                        6️⃣ Hubungi admin / petugas
                    </div>
                    <div class="wa-time">${timeStr}</div>
                </div>
            `;
        }
    }

    if (simSetNewPatientBtn) {
        simSetNewPatientBtn.addEventListener('click', () => {
            sessionStorage.setItem('clinic_sim_mode', 'new');
            sessionStorage.removeItem('clinic_sim_profile_name');
            getSimulatorPhone(true);
            updateSimModeUi();
            resetSimulatorChat('👤 <em>Anda kini menguji sebagai <strong>Pasien Baru</strong> (belum terdaftar di database). Saat tekan 1, chatbot akan menyuruh isi nama terlebih dahulu (tidak langsung muncul jadwal).</em>');
        });
    }

    if (simSetMemberBtn) {
        simSetMemberBtn.addEventListener('click', () => {
            sessionStorage.setItem('clinic_sim_mode', 'member');
            updateSimModeUi();
            resetSimulatorChat('⭐ <em>Anda kini menguji sebagai <strong>Member Terdaftar (Cyntia Angeline)</strong>. Saat tekan 1, chatbot langsung menyapa nama Anda dan langsung menyajikan jadwal.</em>');
        });
    }

    if (resetBtn) {
        resetBtn.addEventListener('click', () => {
            getSimulatorPhone(true);
            updateSimModeUi();
            resetSimulatorChat('Sesi baru telah di-reset. Silakan pilih menu di atas atau ketik angka <strong>1 - 6</strong>:');
        });
    }

    updateSimModeUi();

    if (toggleBtn && chatWindow) {
        toggleBtn.addEventListener('click', () => {
            const isVisible = chatWindow.classList.contains('open') || chatWindow.style.display === 'flex';
            if (isVisible) {
                chatWindow.classList.remove('open');
                chatWindow.style.display = 'none';
            } else {
                chatWindow.classList.add('open');
                chatWindow.style.display = 'flex';
                if (input) {
                    input.focus();
                    scrollChatBottom();
                }
            }
        });
    }

    if (closeBtn && chatWindow) {
        closeBtn.addEventListener('click', () => {
            chatWindow.classList.remove('open');
            chatWindow.style.display = 'none';
        });
    }

    document.querySelectorAll('.wa-chip').forEach(chip => {
        chip.addEventListener('click', () => {
            const cmd = chip.getAttribute('data-cmd');
            if (cmd) {
                sendWhatsAppMessage(cmd);
            }
        });
    });

    if (sendBtn && input) {
        sendBtn.addEventListener('click', () => {
            const txt = input.value.trim();
            if (txt) {
                sendWhatsAppMessage(txt);
                input.value = '';
            }
        });

        input.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                const txt = input.value.trim();
                if (txt) {
                    sendWhatsAppMessage(txt);
                    input.value = '';
                }
            }
        });
    }

    function scrollChatBottom() {
        if (chatBody) {
            chatBody.scrollTop = chatBody.scrollHeight;
        }
    }

    async function sendWhatsAppMessage(text) {
        if (!chatBody) return;

        const now = new Date();
        const timeStr = String(now.getHours()).padStart(2, '0') + ':' + String(now.getMinutes()).padStart(2, '0');

        const userBubble = document.createElement('div');
        userBubble.className = 'wa-bubble wa-bubble-user';
        const formattedUser = escapeHtml(text).replace(/\n/g, '<br>');
        userBubble.innerHTML = `<div>${formattedUser}</div><div class="wa-time">${timeStr}</div>`;
        chatBody.appendChild(userBubble);
        scrollChatBottom();

        try {
            const currentPhone = getSimulatorPhone();
            const profileName = getSimulatorProfileName();
            const res = await fetch(getAppUrl('/api/whatsapp-simulator'), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ message: text, phone: currentPhone, profile_name: profileName })
            });

            if (!res.ok) {
                throw new Error(`HTTP ${res.status}: Gagal memproses pesan`);
            }

            const data = await res.json();
            const botBubble = document.createElement('div');
            botBubble.className = 'wa-bubble wa-bubble-bot';

            if (data.reply) {
                let formatted = escapeHtml(data.reply)
                    .replace(/\*(.*?)\*/g, '<strong>$1</strong>')
                    .replace(/\n/g, '<br>');

                botBubble.innerHTML = `<div>${formatted}</div><div class="wa-time">${data.time || timeStr}</div>`;
            } else if (data.state === 'HUMAN_HANDOVER') {
                botBubble.innerHTML = `<div>💬 Percakapan sedang dalam mode <strong>Hubungi Admin / Petugas</strong>.</div><div style="margin-top:0.25rem;font-size:0.76rem;color:#64748b;">Klik tombol <strong>0️⃣ Menu</strong> atau ketik <strong>0</strong> / <strong>MENU</strong> untuk keluar &amp; kembali ke chatbot.</div><div class="wa-time">${data.time || timeStr}</div>`;
            } else {
                botBubble.innerHTML = `<div>Pesan diterima sistem.</div><div class="wa-time">${timeStr}</div>`;
            }

            chatBody.appendChild(botBubble);
            scrollChatBottom();
        } catch (err) {
            const errBubble = document.createElement('div');
            errBubble.className = 'wa-bubble wa-bubble-bot';
            errBubble.innerHTML = `<div style="color: #dc2626;">Gagal menghubungi server WhatsApp. Coba lagi.</div><div class="wa-time">${timeStr}</div>`;
            chatBody.appendChild(errBubble);
            scrollChatBottom();
        }
    }

    // -------------------------------------------------------------
    // 5. Patient Online Booking Slot Selection
    // -------------------------------------------------------------
    const slotCards = document.querySelectorAll('.slot-selectable');
    const inputStartTime = document.getElementById('selected_start_time');
    const slotBanner = document.getElementById('selected_slot_banner');
    const slotDisplay = document.getElementById('selected_slot_display');
    const noSlotNotice = document.getElementById('no_slot_notice');

    slotCards.forEach(card => {
        card.addEventListener('click', function(e) {
            e.preventDefault();
            const startTime = this.getAttribute('data-start-time');
            const timeRange = this.getAttribute('data-time-range') || (startTime + ' WIB');

            if (!startTime) return;

            if (inputStartTime) {
                inputStartTime.value = startTime;
            }

            slotCards.forEach(c => {
                c.classList.remove('selected');
                const indicator = c.querySelector('.slot-select-indicator');
                if (indicator) {
                    indicator.innerHTML = '<span>Klik untuk Memilih →</span>';
                    indicator.style.color = '#059669';
                }
            });

            this.classList.add('selected');
            const activeIndicator = this.querySelector('.slot-select-indicator');
            if (activeIndicator) {
                activeIndicator.innerHTML = '<span style="background: #059669; color: white; padding: 3px 12px; border-radius: 20px; font-weight: 800; font-size: 0.78rem; display: inline-flex; align-items: center; gap: 4px; box-shadow: 0 2px 6px rgba(5,150,105,0.3);">✓ Jam Terpilih</span>';
            }

            if (slotBanner && slotDisplay) {
                slotDisplay.textContent = timeRange + ' WIB';
                slotBanner.style.display = 'block';
            }
            if (noSlotNotice) {
                noSlotNotice.style.display = 'none';
            }
        });
    });

    function escapeHtml(string) {
        const entityMap = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;'
        };
        return String(string).replace(/[&<>"']/g, s => entityMap[s]);
    }
});
