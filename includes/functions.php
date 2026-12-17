<?php

declare(strict_types=1);

require_once __DIR__ . '/customer-options.php';

// Chuẩn hóa mọi phản hồi API theo cấu trúc: success, message và data.
function jsonResponse(bool $success, string $message = '', mixed $data = null, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');

    $response = ['success' => $success, 'message' => $message];
    if ($data !== null) {
        $response['data'] = $data;
    }

    echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// Đọc được cả JSON body lẫn FormData ($_POST).
function requestData(): array
{
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (str_contains($contentType, 'application/json')) {
        $payload = json_decode(file_get_contents('php://input'), true);
        return is_array($payload) ? $payload : [];
    }

    return $_POST;
}

function clean(?string $value): string
{
    return trim((string) $value);
}

function validateMaxLengths(array $fields): void
{
    foreach ($fields as $field) {
        [$label, $value, $maxLength] = $field;
        if (mb_strlen((string) $value, 'UTF-8') > $maxLength) {
            jsonResponse(false, "{$label} không được dài quá {$maxLength} ký tự.", null, 422);
        }
    }
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function defaultAdmin(PDO $pdo): array
{
    $admin = $pdo->query(
        "SELECT id, full_name FROM users WHERE role = 'admin' AND status = 'active' ORDER BY id LIMIT 1"
    )->fetch();

    if (!$admin) {
        throw new RuntimeException('Chưa có tài khoản quản trị hoạt động.');
    }

    return $admin;
}

// Sinh mã theo mẫu KH + YYYYMM + số thứ tự 4 chữ số.
function generateCustomerCode(PDO $pdo): string
{
    $prefix = 'KH' . date('Ym');
    $statement = $pdo->prepare('SELECT customer_code FROM customers WHERE customer_code LIKE :prefix ORDER BY id DESC LIMIT 1');
    $statement->execute(['prefix' => $prefix . '%']);
    $lastCode = $statement->fetchColumn();
    $sequence = $lastCode ? ((int) substr((string) $lastCode, -4)) + 1 : 1;

    return $prefix . str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
}

function customerTypeLabel(?string $type): string
{
    return customerTypeOptions()[(string) $type] ?? (string) $type;
}

// Ghi một sự kiện vào Timeline vòng đời của khách hàng.
function logActivity(
    PDO $pdo,
    int $customerId,
    ?int $userId,
    string $activityType,
    string $title,
    ?string $description = null,
    ?string $oldValue = null,
    ?string $newValue = null
): void {
    try {
        $stmt = $pdo->prepare(
            'INSERT INTO customer_activities (customer_id, user_id, activity_type, title, description, old_value, new_value)
             VALUES (:customer_id, :user_id, :type, :title, :description, :old_val, :new_val)'
        );
        $stmt->execute([
            'customer_id' => $customerId,
            'user_id' => $userId,
            'type' => $activityType,
            'title' => $title,
            'description' => $description,
            'old_val' => $oldValue,
            'new_val' => $newValue,
        ]);
    } catch (Throwable $e) {
        // Ghi log lỗi nội bộ, không làm gián đoạn luồng chính
        error_log('logActivity error: ' . $e->getMessage());
    }
}

