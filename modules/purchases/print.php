<?php
require_once __DIR__ . '/../../auth.php';
$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: list.php');
    exit;
}
$_GET['id'] = $id;
$autoPrint = true;
include __DIR__ . '/view.php';
