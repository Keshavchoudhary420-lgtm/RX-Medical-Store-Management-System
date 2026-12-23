<?php

function h(?string $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function money_fmt(float $value): string {
    return 'Rs. ' . number_format($value, 2);
}

function clean_text(string $key, int $max = 255): string {
    $value = trim((string)($_POST[$key] ?? ''));
    return substr($value, 0, $max);
}

function clean_decimal(string $key, float $default = 0.0): float {
    $value = trim((string)($_POST[$key] ?? ''));
    return is_numeric($value) ? (float)$value : $default;
}

function clean_int(string $key, int $default = 0): int {
    $value = trim((string)($_POST[$key] ?? ''));
    return ctype_digit($value) ? (int)$value : $default;
}

function valid_date_or_null(string $value): ?string {
    if ($value === '') {
        return null;
    }
    $date = DateTime::createFromFormat('Y-m-d', $value);
    return ($date && $date->format('Y-m-d') === $value) ? $value : null;
}

function next_store_code(mysqli $conn, string $table, string $column, int $storeId, string $prefix): string {
    $allowed = [
        'suppliers' => ['supplier_code'],
        'customers' => ['customer_code'],
        'purchases' => ['purchase_no'],
    ];

    if (!isset($allowed[$table]) || !in_array($column, $allowed[$table], true)) {
        throw new InvalidArgumentException('Invalid sequence target.');
    }

    $stmt = $conn->prepare("SELECT $column FROM $table WHERE store_id = ? ORDER BY id DESC LIMIT 1");
    $lastNumber = 0;
    if ($stmt) {
        $stmt->bind_param('i', $storeId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        if ($row && preg_match('/(\d+)$/', (string)$row[$column], $matches)) {
            $lastNumber = (int)$matches[1];
        }
        $stmt->close();
    }

    return $prefix . '-' . str_pad((string)($lastNumber + 1), 5, '0', STR_PAD_LEFT);
}

function redirect_to(string $url): void {
    header('Location: ' . $url);
    exit;
}

function status_badge(string $status): string {
    $status = strtolower($status);
    $class = match ($status) {
        'active', 'paid' => 'success',
        'partial' => 'warning',
        'cancelled', 'inactive' => 'secondary',
        'returned' => 'info',
        default => 'danger',
    };
    return '<span class="badge text-bg-' . $class . '">' . h(ucfirst($status)) . '</span>';
}

function supplier_purchase_stats(mysqli $conn, int $supplierId, int $storeId): array {
    $stmt = $conn->prepare(
        "SELECT COUNT(*) AS purchase_count,
                IFNULL(SUM(grand_total), 0) AS total_purchase,
                MAX(purchase_date) AS last_purchase_date
         FROM purchases
         WHERE supplier_id = ? AND store_id = ? AND deleted_at IS NULL"
    );
    $stmt->bind_param('ii', $supplierId, $storeId);
    $stmt->execute();
    $stats = $stmt->get_result()->fetch_assoc() ?: [];
    $stmt->close();
    return $stats;
}

function customer_sales_stats(mysqli $conn, int $customerId, int $storeId): array {
    $stmt = $conn->prepare(
        "SELECT COUNT(*) AS sale_count,
                IFNULL(SUM(total_amount), 0) AS total_sales,
                MAX(bill_date) AS last_sale_date
         FROM sales
         WHERE customer_id = ? AND store_id = ?"
    );
    $stmt->bind_param('ii', $customerId, $storeId);
    $stmt->execute();
    $stats = $stmt->get_result()->fetch_assoc() ?: [];
    $stmt->close();
    return $stats;
}
