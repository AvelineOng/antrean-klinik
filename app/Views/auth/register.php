<div class="container" style="max-width: 540px; padding-top: 2rem;">

    <div class="card" style="box-shadow: 0 10px 25px rgba(0,0,0,0.08); border-top: 5px solid #059669;">
        <div class="card-body" style="padding: 2.25rem 2rem;">
            
            <div style="text-align: center; margin-bottom: 1.5rem;">
                <h1 style="font-size: 1.5rem; font-weight: 800; color: #0f172a;">Registrasi Akun Pasien</h1>
                <p style="font-size: 0.875rem; color: #64748b; margin-top: 0.25rem;">
                    Daftar untuk memantau riwayat antrean, e-nota, rekam medis, dan saldo deposit Anda
                </p>
            </div>

            <div style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px; padding: 0.75rem 1rem; font-size: 0.825rem; color: #166534; margin-bottom: 1.5rem; line-height: 1.45;">
                🔗 <strong>Pernah Berobat / Booking via WhatsApp?</strong><br>
                Gunakan nomor WhatsApp yang sama saat mendaftar. Sistem otomatis menautkan akun login ini dengan riwayat rekam medis dan saldo deposit Anda yang sudah ada sebelumnya.
            </div>

            <form action="<?= \App\Config\App::baseUrl('/register') ?>" method="POST">
                <div class="form-group">
                    <label class="form-label">Nama Lengkap Pasien <span style="color: red;">*</span></label>
                    <input type="text" name="name" class="form-control" placeholder="Nama lengkap sesuai KTP" required>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Nomor WhatsApp <span style="color: red;">*</span></label>
                        <input type="tel" name="phone" class="form-control" placeholder="08xxxxxxxxxx" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">NIK (Opsional)</label>
                        <input type="text" name="nik" class="form-control" placeholder="16 digit NIK">
                    </div>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Alamat Email <span style="color: red;">*</span></label>
                        <input type="email" name="email" class="form-control" placeholder="email@contoh.com" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Jenis Kelamin</label>
                        <select name="gender" class="form-control">
                            <option value="L">Laki-laki</option>
                            <option value="P">Perempuan</option>
                        </select>
                    </div>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Kata Sandi <span style="color: red;">*</span></label>
                        <input type="password" name="password" class="form-control" placeholder="Minimal 6 karakter" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Ulangi Kata Sandi <span style="color: red;">*</span></label>
                        <input type="password" name="password_confirmation" class="form-control" placeholder="Ulangi kata sandi" required>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Alamat Domisili (Opsional)</label>
                    <textarea name="address" class="form-control" rows="2" placeholder="Alamat lengkap..."></textarea>
                </div>

                <button type="submit" class="btn btn-primary btn-lg" style="width: 100%; margin-top: 0.5rem; font-size: 1rem;">
                    Daftar Akun Pasien &rarr;
                </button>
            </form>

            <div style="text-align: center; margin-top: 1.5rem; font-size: 0.875rem; color: #64748b;">
                Sudah memiliki akun? 
                <a href="<?= \App\Config\App::baseUrl('/login') ?>" style="color: #059669; font-weight: 700; text-decoration: none;">
                    Masuk di sini
                </a>
            </div>

        </div>
    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var regForm = document.querySelector('form');
    var phoneInput = document.querySelector('input[name="phone"]');
    var emailInput = document.querySelector('input[name="email"]');
    var nikInput = document.querySelector('input[name="nik"]');

    if (phoneInput) {
        phoneInput.addEventListener('input', function() {
            this.value = this.value.replace(/[\s\-\.]+/g, '');
        });
        phoneInput.addEventListener('blur', function() {
            this.value = this.value.replace(/[\s\-\.]+/g, '');
        });
    }

    if (emailInput) {
        emailInput.addEventListener('blur', function() {
            this.value = this.value.trim();
        });
    }

    if (nikInput) {
        nikInput.addEventListener('input', function() {
            this.value = this.value.replace(/\s+/g, '');
        });
    }

    if (regForm) {
        regForm.addEventListener('submit', function() {
            if (phoneInput) phoneInput.value = phoneInput.value.replace(/[\s\-\.]+/g, '');
            if (emailInput) emailInput.value = emailInput.value.trim();
            if (nikInput) nikInput.value = nikInput.value.replace(/\s+/g, '');
            var pass = document.querySelector('input[name="password"]');
            var passConf = document.querySelector('input[name="password_confirmation"]');
            if (pass) pass.value = pass.value.trim();
            if (passConf) passConf.value = passConf.value.trim();
        });
    }
});
</script>

