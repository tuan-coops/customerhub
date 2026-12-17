<?php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/customer-service.php';
require_once __DIR__ . '/../../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Phương thức không được hỗ trợ.', null, 405);
}

$data = requestData();
$id = (int) ($data['id'] ?? 0);
if ($id < 1) {
    jsonResponse(false, 'Khách hàng không hợp lệ.', null, 422);
}
$customer = readCustomerInput($data);

try {
    $pdo = db();
    $admin = defaultAdmin($pdo);

    ensureCustomerUnique($pdo, $customer, $id);

    $existingStmt = $pdo->prepare('SELECT id, customer_type, status, full_name FROM customers WHERE id = :id');
    $existingStmt->execute(['id' => $id]);
    $currentCustomer = $existingStmt->fetch();
    if (!$currentCustomer) {
        jsonResponse(false, 'Không tìm thấy khách hàng.', null, 404);
    }

    // Cập nhật thông tin khách hàng bằng Prepared Statement
    $statement = $pdo->prepare(
        'UPDATE customers SET
            full_name = :full_name,
            phone_number = :phone,
            email = :email,
            occupation = :occupation,
            language_interest = :language,
            learning_goal = :goal,
            current_level = :level,
            preferred_schedule = :schedule,
            learning_format = :format,
            source = :source,
            customer_type = :type,
            status = :status,
            note = :note
         WHERE id = :id'
    );
    $statement->execute(array_merge(customerSqlParams($customer), [
        'id'        => $id,
    ]));

    if ($currentCustomer['customer_type'] !== $customer['customer_type']) {
        logActivity(
            $pdo,
            $id,
            (int) $admin['id'],
            'status_changed',
            'Thay đổi trạng thái tư vấn',
            'Chuyển trạng thái từ ' . customerTypeLabel($currentCustomer['customer_type']) . ' sang ' . customerTypeLabel($customer['customer_type']),
            $currentCustomer['customer_type'],
            $customer['customer_type']
        );
    } else {
        logActivity(
            $pdo,
            $id,
            (int) $admin['id'],
            'updated',
            'Cập nhật thông tin hồ sơ',
            "Admin {$admin['full_name']} đã cập nhật thông tin khách hàng"
        );
    }

    jsonResponse(true, 'Cập nhật thông tin khách hàng thành công.');
} catch (Throwable $exception) {
    error_log($exception->getMessage());
    jsonResponse(false, 'Không thể cập nhật khách hàng.', null, 500);
}
