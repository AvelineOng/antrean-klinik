<?php
echo "=== TESTING PATIENT LOOKUP API ===\n";

function callLookupApi(string $phone): array {
    $helper = __DIR__ . '/call_lookup_helper.php';
    $cmd = 'php ' . escapeshellarg($helper) . ' ' . escapeshellarg($phone);
    $output = shell_exec($cmd);
    if (preg_match('/\{[\s\S]*\}/', (string)$output, $matches)) {
        return json_decode($matches[0], true) ?: [];
    }
    return ['raw' => $output];
}

// 1. Look up existing patient Cyntia Angeline (stored as 6287790834141) using local format 087790834141
$res1 = callLookupApi('087790834141');
echo "1. Lookup '087790834141': ";
if (($res1['found'] ?? false) && ($res1['patient']['name'] ?? '') === 'Cyntia Angeline') {
    echo "PASSED! Found: {$res1['patient']['name']} ({$res1['patient']['phone']})\n";
} else {
    echo "FAILED! " . json_encode($res1) . "\n";
    exit(1);
}

// 2. Look up with international format +62 877-9083-4141
$res2 = callLookupApi('+62 877-9083-4141');
echo "2. Lookup '+62 877-9083-4141': ";
if (($res2['found'] ?? false) && ($res2['patient']['name'] ?? '') === 'Cyntia Angeline') {
    echo "PASSED! Found: {$res2['patient']['name']}\n";
} else {
    echo "FAILED! " . json_encode($res2) . "\n";
    exit(1);
}

// 3. Look up Budi Santoso (081234567801)
$res3 = callLookupApi('081234567801');
echo "3. Lookup Budi Santoso '081234567801': ";
if (($res3['found'] ?? false) && ($res3['patient']['name'] ?? '') === 'Budi Santoso') {
    echo "PASSED! Found: {$res3['patient']['name']}\n";
} else {
    echo "FAILED! " . json_encode($res3) . "\n";
    exit(1);
}

// 4. Look up unknown phone
$res4 = callLookupApi('089999999999');
echo "4. Lookup unknown phone '089999999999': ";
if (($res4['success'] ?? false) && ($res4['found'] ?? true) === false) {
    echo "PASSED! Correctly reports not found.\n";
} else {
    echo "FAILED! " . json_encode($res4) . "\n";
    exit(1);
}

// 5. Short phone
$res5 = callLookupApi('123');
echo "5. Lookup short phone '123': ";
if (($res5['success'] ?? true) === false) {
    echo "PASSED! Correctly rejected short phone (< 6 digits).\n";
} else {
    echo "FAILED! " . json_encode($res5) . "\n";
    exit(1);
}

echo "🎉 ALL 5 PATIENT LOOKUP API TESTS PASSED FLAWLESSLY!\n";
