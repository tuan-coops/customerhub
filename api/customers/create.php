<?php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/customer-service.php';
require_once __DIR__ . '/../../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Phương thức không được hỗ trợ.', null, 405);
}
$customer = readCustomerInput(requestData());

try {
    $pdo = db();
    $admin = defaultAdmin($pdo);

    ensureCustomerUnique($pdo, $customer);

    // Thêm mới khách hàng bằng Prepared Statement
    $sql = 'INSERT INTO customers
            (customer_code, assigned_staff_id, full_name, phone_number, email, occupation,
             language_interest, learning_goal, current_level, preferred_schedule, learning_format,
             source, customer_type, status, note, created_by)
            VALUES
            (:code, :admin, :full_name, :phone, :email, :occupation,
             :language, :goal, :level, :schedule, :format,
             :source, :type, :status, :note, :created_by)';

    $statement = $pdo->prepare($sql);
    $statement->execute(array_merge(customerSqlParams($customer), [
        'code'      => generateCustomerCode($pdo),
        'admin'     => $admin['id'],
        'created_by'=> $admin['id'],
    ]));

    $newId = (int) $pdo->lastInsertId();
    logActivity(
        $pdo,
        $newId,
        (int) $admin['id'],
        'created',
        'Tạo hồ sơ khách hàng',
        "Admin {$admin['full_name']} tạo hồ sơ (Ngoại ngữ: {$customer['language_interest']}, Nguồn: {$customer['source']})"
    );

    jsonResponse(true, 'Thêm khách hàng thành công.', ['id' => $newId], 201);
} catch (Throwable $exception) {
    error_log($exception->getMessage());
    jsonResponse(false, 'Không thể thêm khách hàng.', null, 500);
}
