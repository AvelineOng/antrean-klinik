<div class="container" style="max-width: 480px; padding-top: 2rem;">

    <div class="card" style="box-shadow: 0 10px 25px rgba(0,0,0,0.08); border-top: 5px solid #059669;">
        <div class="card-body" style="padding: 2.25rem 2rem;">
            
            <div style="text-align: center; margin-bottom: 2rem;">
                <div style="width: 56px; height: 56px; border-radius: 14px; background: #dcfce7; color: #059669; font-size: 2rem; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 0.75rem;">
                    🩺
                </div>
                <h1 style="font-size: 1.5rem; font-weight: 800; color: #0f172a;">Masuk ke Sistem</h1>
                <p style="font-size: 0.875rem; color: #64748b; margin-top: 0.25rem;">
                    Sistem Antrean Klinik Akupunktur & WhatsApp Bot
                </p>
            </div>

            <?php if (isset($_GET['logout'])): ?>
                <div style="background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 8px; padding: 0.85rem 1rem; font-size: 0.875rem; color: #065f46; margin-bottom: 1.25rem; display: flex; align-items: center; gap: 0.65rem;">
                    <span style="font-size: 1.35rem; line-height: 1;">🛡️</span>
                    <div>
                        <strong style="color: #047857;">Sesi Berhasil Ditutup:</strong> Anda telah keluar dari sistem dengan aman. Silakan masukkan kredensial jika ingin masuk kembali.
                    </div>
                </div>
            <?php endif; ?>

            <form action="<?= \App\Config\App::baseUrl('/login') ?>" method="POST">
                <div class="form-group">
                    <label class="form-label" style="font-weight: 700; color: #1e293b;">Username, Email, atau No. WhatsApp</label>
                    <input type="text" name="email" id="login_email" class="form-control" placeholder="Username, email@klinik.com, atau 08xxxxxxxxxx" required autofocus autocomplete="username">
                </div>

                <div class="form-group">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.35rem;">
                        <label class="form-label" style="margin: 0; font-weight: 700; color: #1e293b;">Kata Sandi</label>
                    </div>
                    <div style="position: relative;">
                        <input type="password" name="password" id="login_password" class="form-control" placeholder="Ketik kata sandi Anda..." required style="padding-right: 42px;" autocomplete="current-password">
                        <button type="button" id="btnToggleLoginPass" onclick="toggleLoginPassword()" style="position: absolute; right: 8px; top: 50%; transform: translateY(-50%); background: none; border: none; font-size: 1.15rem; cursor: pointer; color: #64748b; padding: 4px; line-height: 1;" title="Lihat/Sembunyikan Kata Sandi">
                            👁️
                        </button>
                    </div>
                </div>

                <div style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px; padding: 0.75rem 0.85rem; font-size: 0.8rem; color: #166534; margin-bottom: 1.25rem; line-height: 1.45;">
                    💡 <strong>Pasien Terdaftar via WhatsApp / Kasir:</strong> Anda dapat langsung masuk menggunakan <strong>Nomor WhatsApp</strong> dan kata sandi default: <code>klinik123</code>.
                </div>

                <button type="submit" class="btn btn-primary btn-lg" style="width: 100%; margin-top: 0.25rem; font-size: 1rem; font-weight: 800; background: #059669; border-color: #059669; box-shadow: 0 4px 10px rgba(5,150,105,0.25);">
                    Masuk Sekarang &rarr;
                </button>
            </form>

            <div style="text-align: center; margin-top: 1.5rem; font-size: 0.875rem; color: #64748b;">
                Belum punya akun pasien? 
                <a href="<?= \App\Config\App::baseUrl('/register') ?>" style="color: #059669; font-weight: 700; text-decoration: none;">
                    Daftar di sini
                </a>
            </div>

        </div>
    </div>

</div>

<script>
function toggleLoginPassword() {
    var passInput = document.getElementById('login_password');
    var btn = document.getElementById('btnToggleLoginPass');
    if (!passInput) return;
    if (passInput.type === 'password') {
        passInput.type = 'text';
        if (btn) btn.textContent = '🔒';
    } else {
        passInput.type = 'password';
        if (btn) btn.textContent = '👁️';
    }
}

document.addEventListener('DOMContentLoaded', function() {
    var emailInput = document.getElementById('login_email');
    var passInput = document.getElementById('login_password');
    var loginForm = document.querySelector('form');

    function cleanEmailOrPhone(val) {
        if (!val) return '';
        // If it looks like a phone number (mostly digits), strip dashes/spaces/dots
        var digits = val.replace(/[^0-9]/g, '');
        if (digits.length >= 7 && !val.includes('@')) {
            return val.replace(/[\s\-\.]+/g, '');
        }
        return val.trim();
    }

    if (emailInput) {
        // Trim on blur
        emailInput.addEventListener('blur', function() {
            this.value = cleanEmailOrPhone(this.value);
        });

        // Trim on paste
        emailInput.addEventListener('paste', function() {
            var self = this;
            setTimeout(function() {
                self.value = cleanEmailOrPhone(self.value);
            }, 10);
        });
    }

    if (passInput) {
        passInput.addEventListener('blur', function() {
            this.value = this.value.trim();
        });
    }

    if (loginForm) {
        loginForm.addEventListener('submit', function() {
            if (emailInput) {
                emailInput.value = cleanEmailOrPhone(emailInput.value);
            }
            if (passInput) {
                passInput.value = passInput.value.trim();
            }
        });
    }
});
</script>

