<?php
// modules/sales/fetch_batches.php
require_once __DIR__ . '/../../auth.php';

header('Content-Type: application/json');

$storeId = $_SESSION['store_id'] ?? 0;
$medicine_id = isset($_GET['medicine_id']) ? (int)$_GET['medicine_id'] : 0;

if ($storeId <= 0 || $medicine_id <= 0) {
    echo json_encode([]);
    exit;
}

$sql = "SELECT b.id, b.batch_no, b.expiry_date, b.quantity, b.mrp, b.selling_price,
               m.hsn_code, m.gst_percent
        FROM batches b
        JOIN medicines m ON m.id = b.medicine_id AND m.store_id = b.store_id
        WHERE b.store_id = ? AND b.medicine_id = ? AND b.quantity > 0
        ORDER BY expiry_date ASC";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    echo json_encode([]);
    exit;
}

$stmt->bind_param('ii', $storeId, $medicine_id);
$stmt->execute();
$res = $stmt->get_result();

$batches = [];
while ($row = $res->fetch_assoc()) {
    $batches[] = $row;
}
$stmt->close();

echo json_encode($batches);
