<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$modulesPos = strpos($scriptDir, '/modules');
$basePath = $modulesPos === false ? $scriptDir : substr($scriptDir, 0, $modulesPos);
$basePath = $basePath === '/' ? '' : rtrim($basePath, '/');

function app_url(string $path): string {
    global $basePath;
    return htmlspecialchars(($basePath === '' ? '' : $basePath) . '/' . ltrim($path, '/'));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Medical Store</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/2.0.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/responsive/3.0.2/css/responsive.bootstrap5.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/buttons/3.0.2/css/buttons.bootstrap5.min.css" rel="stylesheet">
    <script>
        document.documentElement.setAttribute('data-bs-theme', localStorage.getItem('medical_store_theme') || 'light');
    </script>
    <link href="<?= app_url('assets/css/app.css') ?>" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
</head>
<body>
<div class="app-shell">
    <?php include __DIR__ . '/sidebar.php'; ?>
    <main class="app-main">
        <?php include __DIR__ . '/navbar.php'; ?>
        <div class="content-wrap">

