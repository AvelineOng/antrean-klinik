<?php
/**
 * Script untuk membuat arsip deploy cPanel: cpanel_antrean_klinik.zip
 */
$root = realpath(__DIR__ . '/..');
$zipFile = $root . '/cpanel_antrean_klinik.zip';
$tmpZip = $root . '/cpanel_antrean_klinik.tmp.zip';

if (file_exists($tmpZip)) {
    @unlink($tmpZip);
}

$zip = new ZipArchive();
if ($zip->open($tmpZip, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    die("Gagal membuka zip\n");
}

$excludedDirs = ['.git', 'tests', 'tools', '.gemini', '.system_generated', 'scratch', 'node_modules'];
$excludedFiles = ['antrean_klinik_deploy.zip', 'cpanel_antrean_klinik.zip', 'cpanel_antrean_klinik.tmp.zip', '.DS_Store', 'Thumbs.db'];

$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($root, RecursiveDirectoryIterator::SKIP_DOTS),
    RecursiveIteratorIterator::SELF_FIRST
);

$count = 0;
$hasEnv = false;
foreach ($iterator as $item) {
    $relativePath = str_replace('\\', '/', substr($item->getPathname(), strlen($root) + 1));
    $parts = explode('/', $relativePath);
    
    // Check excluded dir
    $skip = false;
    foreach ($excludedDirs as $ex) {
        if ($parts[0] === $ex) {
            $skip = true;
            break;
        }
    }
    if ($skip) continue;
    
    // Check excluded file
    if ($item->isFile() && in_array(strtolower(basename($relativePath)), array_map('strtolower', $excludedFiles))) {
        continue;
    }
    
    if ($item->isDir()) {
        $zip->addEmptyDir($relativePath . '/');
    } else if ($item->isFile()) {
        $zip->addFile($item->getPathname(), $relativePath);
        if ($relativePath === '.env') {
            $hasEnv = true;
        }
        $count++;
    }
}

// Pastikan file .env selalu dimasukkan jika ada di root project
if (!$hasEnv && file_exists($root . '/.env')) {
    $zip->addFile($root . '/.env', '.env');
    $count++;
    $hasEnv = true;
}

$zip->close();

if (file_exists($zipFile)) {
    @unlink($zipFile);
}
rename($tmpZip, $zipFile);

echo "Berhasil membuat file ZIP: {$zipFile}\n";
echo "Total file dimasukkan: {$count} file\n";
echo "Status .env: " . ($hasEnv ? "TERMASUK (.env terbaru dimasukkan ke root zip)" : "Tidak ada file .env") . "\n";
echo "Ukuran file: " . number_format(filesize($zipFile) / (1024 * 1024), 2) . " MB (" . number_format(filesize($zipFile)) . " bytes)\n";
