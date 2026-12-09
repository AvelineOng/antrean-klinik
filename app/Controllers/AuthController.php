<?php
namespace App\Controllers;

use App\Config\App;
use App\Services\AuthService;

class AuthController
{
    private function redirectByRole(string $role): void
    {
        $routes = [
            'admin'        => '/admin',
            'dokter'       => '/dokter',
            'fisio'        => '/fisio',
            'asisten'      => '/asisten',
            'receptionist' => '/receptionist',
            'petugas'      => '/receptionist',
        ];
        App::redirect($routes[$role] ?? '/patient/dashboard');
    }

    public function showLogin(): void
    {
        if (AuthService::check()) {
            $user = AuthService::user();
            $this->redirectByRole($user['role'] ?? 'patient');
            return;
        }

        App::view('auth/login', [
            'title' => 'Login - Sistem Antrean Klinik Akupunktur'
        ], 'main');
    }

    public function login(): void
    {
        $email = trim($_POST['email'] ?? '');
        $password = trim($_POST['password'] ?? '');

        // If input does not contain @ and looks like a pure phone number, strip whitespace and punctuation
        $cleanDigits = preg_replace('/[^0-9]/', '', $email);
        if (!str_contains($email, '@') && strlen($cleanDigits) >= 6 && preg_match('/^[0-9\s\+\-\.]+$/', $email)) {
            $email = preg_replace('/[\s\-\.]+/', '', $email);
        }

        if (empty($email) || empty($password)) {
            App::setFlash('error', 'Username/Email/No. WhatsApp dan kata sandi wajib diisi.');
            App::redirect('/login');
            return;
        }

        $user = AuthService::login($email, $password);

        if (!$user) {
            App::setFlash('error', 'Username/Email/No. WhatsApp atau kata sandi salah.');
            App::redirect('/login');
            return;
        }

        App::setFlash('success', "Selamat datang kembali, {$user['name']}!");
        $this->redirectByRole($user['role'] ?? 'patient');
    }

    public function showRegister(): void
    {
        if (AuthService::check()) {
            App::redirect('/patient/dashboard');
            return;
        }

        App::view('auth/register', [
            'title' => 'Registrasi Pasien Baru - Klinik Akupunktur'
        ], 'main');
    }

    public function register(): void
    {
        $name = trim(preg_replace('/\s+/', ' ', $_POST['name'] ?? ''));
        $email = trim($_POST['email'] ?? '');
        $phone = preg_replace('/\s+/', '', trim($_POST['phone'] ?? ''));
        $nik = preg_replace('/\s+/', '', trim($_POST['nik'] ?? ''));
        $gender = $_POST['gender'] ?? 'L';
        $password = trim($_POST['password'] ?? '');
        $confirmPassword = trim($_POST['password_confirmation'] ?? '');

        if (empty($name) || empty($email) || empty($phone) || empty($password)) {
            App::setFlash('error', 'Semua kolom bertanda bintang wajib diisi.');
            App::redirect('/register');
            return;
        }

        if ($password !== $confirmPassword) {
            App::setFlash('error', 'Konfirmasi password tidak cocok.');
            App::redirect('/register');
            return;
        }

        if (strlen($password) < 6) {
            App::setFlash('error', 'Password minimal 6 karakter.');
            App::redirect('/register');
            return;
        }

        $res = AuthService::registerPatient([
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'nik' => $nik,
            'gender' => $gender,
            'password' => $password,
            'address' => trim($_POST['address'] ?? '')
        ]);

        if (!$res['success']) {
            App::setFlash('error', $res['error']);
            App::redirect('/register');
            return;
        }

        App::setFlash('success', 'Registrasi berhasil! Akun pasien Anda telah aktif.');
        App::redirect('/patient/dashboard');
    }

    public function logout(): void
    {
        AuthService::logout();
        if (PHP_SAPI !== 'cli' && !headers_sent()) {
            header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0, post-check=0, pre-check=0");
            header("Pragma: no-cache");
            header("Expires: Sat, 26 Jul 1997 05:00:00 GMT");
        }
        App::redirect('/login?logout=1');
    }
}

