<?php
require __DIR__ . '/../app/Config/App.php';
require __DIR__ . '/../app/Config/Database.php';

$pdo = \App\Config\Database::getConnection();

$res = $pdo->query("SELECT id, name, email FROM users WHERE name LIKE \"%'%\" OR email LIKE \"%'%\"")->fetchAll();
echo "Users with single quote: " . count($res) . "\n";
foreach ($res as $r) {
    echo $r['id'] . ': ' . $r['name'] . ' (' . $r['email'] . ")\n";
}

$all = $pdo->query("SELECT id, name, email, role FROM users LIMIT 10")->fetchAll();
foreach ($all as $u) {
    $json = json_encode($u);
    $html = htmlspecialchars($json, ENT_QUOTES, 'UTF-8');
    echo "ID {$u['id']} json: " . substr($html, 0, 40) . "...\n";
}
