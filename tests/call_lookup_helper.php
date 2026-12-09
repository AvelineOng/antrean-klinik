<?php
$phone = $argv[1] ?? '';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI'] = '/api/patients/lookup';
$_GET['phone'] = $phone;
require_once __DIR__ . '/../public/index.php';

