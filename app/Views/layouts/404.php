<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 - Halaman Tidak Ditemukan</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 min-h-screen flex items-center justify-center p-6">
    <div class="max-w-md w-full bg-white rounded-2xl p-8 border border-slate-200 shadow-xl text-center">
        <div class="w-16 h-16 bg-red-100 text-red-600 rounded-full flex items-center justify-center mx-auto text-3xl mb-4">
            ⚠️
        </div>
        <h1 class="text-2xl font-black text-slate-800 mb-2">Halaman Tidak Ditemukan</h1>
        <p class="text-slate-500 text-sm mb-6">
            Rute <code class="bg-slate-100 px-2 py-0.5 rounded text-rose-600 font-mono"><?= htmlspecialchars($path ?? '') ?></code> tidak tersedia di sistem.
        </p>
        <div class="space-y-2">
            <a href="<?= \App\Config\App::baseUrl('/') ?>" class="block w-full py-2.5 px-4 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-lg transition shadow">
                Kembali ke Beranda
            </a>
            <a href="<?= \App\Config\App::baseUrl('/booking') ?>" class="block w-full py-2 px-4 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold rounded-lg transition text-sm">
                Pendaftaran Pasien Online
            </a>
        </div>
    </div>
</body>
</html>

