<?php
session_start();
require_once __DIR__ . '/config_master.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['store_id'])) {
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    $modulesPos = strpos($scriptDir, '/modules');
    $basePath = $modulesPos === false ? $scriptDir : substr($scriptDir, 0, $modulesPos);
    $basePath = $basePath === '/' ? '' : rtrim($basePath, '/');

    header('Location: ' . ($basePath === '' ? '' : $basePath) . '/login.php');
    exit;
}

// CSRF helpers (jo pehle add kiye the)
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function get_csrf_token(): string {
    return $_SESSION['csrf_token'] ?? '';
}

function validate_csrf_token(?string $token): bool {
    if (!$token || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}
